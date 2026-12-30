<?php
// SIGRA: carga el catalogo de calles del mapa (OpenStreetMap) con sector asignado.
// Solo incluye el casco urbano de Pampas: descarta la red rural del recuadro,
// los pueblos vecinos, lo que queda al este de la Av. Alameda de los Heroes
// (limite con Daniel Hernandez) y lo que cae fuera del perimetro del area
// urbana trazado desde el Plano de Desarrollo Urbano 2006-2015; agrupa los
// tramos de una misma calle por barrio (sector) en una sola entrada.
// Uso:
//   C:\xampp\php\php.exe database\importar_calles_mapa.php            (simulacion)
//   C:\xampp\php\php.exe database\importar_calles_mapa.php --aplicar  (escribe en calle_mapa)
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Solo por linea de comandos.');
}

require_once __DIR__ . '/../config/database.php';

$aplicar = in_array('--aplicar', $argv ?? [], true);
$db = getDB();

$geoPath = __DIR__ . '/../assets/data/calles-pampas.geojson';
$geo = json_decode((string)file_get_contents($geoPath), true);
if (!is_array($geo) || !isset($geo['features'])) {
    exit("No se pudo leer el GeoJSON de calles.\n");
}

$limitePath = __DIR__ . '/../assets/data/limite-distrital-pampas.geojson';
$limite = json_decode((string)file_get_contents($limitePath), true);
$lineaLimite = $limite['features'][0]['geometry']['coordinates'] ?? null;
if (!is_array($lineaLimite) || count($lineaLimite) < 2) {
    exit("No se pudo leer el limite distrital de Pampas.\n");
}

$perimetroPath = __DIR__ . '/../assets/data/perimetro-urbano-pampas.geojson';
$perimetroGeo = json_decode((string)file_get_contents($perimetroPath), true);
$perimetro = $perimetroGeo['features'][0]['geometry']['coordinates'][0] ?? null;
if (!is_array($perimetro) || count($perimetro) < 3) {
    exit("No se pudo leer el perimetro urbano de Pampas.\n");
}

$acentos = ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
            'Á' => 'a', 'É' => 'e', 'Í' => 'i', 'Ó' => 'o', 'Ú' => 'u', 'Ü' => 'u', 'Ñ' => 'n'];
$ordinales = ['1ro' => '1', 'primero' => '1', '2do' => '2', 'segundo' => '2', '3ro' => '3', 'tercero' => '3',
              '4to' => '4', 'cuarto' => '4', '9no' => '9', 'noveno' => '9'];
$prefijos = '/^(calle|avenida|av|jiron|jr|pasaje|psje|prolongacion|prol|prolog|carretera)\s+/';
$alias = ['horacio zeballos' => 'horacio zevallos', 'manuela abad' => 'manuel abad'];

function normNombre(string $texto): string {
    global $acentos;
    $t = strtr(mb_strtolower($texto), $acentos);
    $t = preg_replace('/[.,;:()]/', ' ', $t);
    return trim(preg_replace('/\s+/', ' ', $t));
}

function tipoCalle(?string $nombre): ?string {
    $n = normNombre((string)$nombre);
    if (preg_match('/^(jiron|jr)\s+/', $n)) { return 'JIRON'; }
    if (preg_match('/^(avenida|av)\s+/', $n)) { return 'AVENIDA'; }
    if (preg_match('/^(pasaje|psje)\s+/', $n)) { return 'PASAJE'; }
    if (preg_match('/^(prolongacion|prol|prolog)\s+/', $n)) { return 'PROLONGACION'; }
    if (preg_match('/^calle\s+/', $n)) { return 'CALLE'; }
    return $n === '' ? null : 'OTRO';
}

function claveNombre(string $nombre): string {
    global $prefijos, $ordinales, $alias;
    $t = normNombre($nombre);
    while (preg_match($prefijos, $t)) {
        $t = preg_replace($prefijos, '', $t);
    }
    $partes = array_map(fn($p) => $ordinales[$p] ?? $p, explode(' ', $t));
    $clave = trim(implode(' ', array_filter($partes, 'strlen')));
    return $alias[$clave] ?? $clave;
}

function clavesCalle(string $nombre): array {
    $base = claveNombre($nombre);
    if ($base === '') { return []; }
    if (strpos($base, ' - ') !== false) {
        return array_values(array_filter(array_map('claveNombre', explode(' - ', $base)), 'strlen'));
    }
    return [$base];
}

/** Clave inequivoca: distingue "Jirón San Cristóbal" de "Avenida San Cristóbal". */
function claveCanonica(string $nombre): ?string {
    $tipo = tipoCalle($nombre);
    $clave = claveNombre($nombre);
    if ($tipo === null || $clave === '') { return null; }
    return $tipo . '|' . $clave;
}

$LIMITE_MEDIANA_M = 450.0; // distancia mediana maxima para considerar el tramo dentro de un sector
$LIMITE_MUESTRA_M = 500.0; // distancia maxima de cada muestra al sector
$LIMITE_MIN_PIEZA_M = 5.0; // longitud minima de un trozo tras el recorte distrital

// --- Limite distrital: al este de la Av. Alameda de los Heroes es otro distrito ---
$maxLon = max(array_column($lineaLimite, 0)) + 1.0;
$poligonoEste = $lineaLimite;
$poligonoEste[] = [$maxLon, end($lineaLimite)[1]];
$poligonoEste[] = [$maxLon, $lineaLimite[0][1]];

function puntoAlEste(array $p, array $poligono): bool {
    $n = count($poligono);
    $dentro = false;
    for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
        $xi = $poligono[$i][0]; $yi = $poligono[$i][1];
        $xj = $poligono[$j][0]; $yj = $poligono[$j][1];
        $cruza = (($yi > $p[1]) !== ($yj > $p[1]))
            && ($p[0] < ($xj - $xi) * ($p[1] - $yi) / ($yj - $yi) + $xi);
        if ($cruza) { $dentro = !$dentro; }
    }
    return $dentro;
}

/** Primer parametro t donde el segmento p+t(q-p) corta el borde del poligono. */
function corteParametro(array $p, array $q, array $poligono): ?float {
    $rx = $q[0] - $p[0]; $ry = $q[1] - $p[1];
    $ts = [];
    $n = count($poligono);
    for ($i = 0; $i < $n; $i++) {
        $a = $poligono[$i];
        $b = $poligono[($i + 1) % $n];
        $sx = $b[0] - $a[0]; $sy = $b[1] - $a[1];
        $den = $rx * $sy - $ry * $sx;
        if (abs($den) < 1e-13) { continue; }
        $t = (($a[0] - $p[0]) * $sy - ($a[1] - $p[1]) * $sx) / $den;
        $u = (($a[0] - $p[0]) * $ry - ($a[1] - $p[1]) * $rx) / $den;
        if ($t >= -1e-9 && $t <= 1 + 1e-9 && $u >= -1e-9 && $u <= 1 + 1e-9) {
            $ts[] = max(0.0, min(1.0, $t));
        }
    }
    if (!$ts) { return null; }
    sort($ts);
    return $ts[0];
}

/** Devuelve las piezas de una linea que quedan al oeste del limite. */
function recortarAlOeste(array $coords, array $poligono): array {
    global $LIMITE_MIN_PIEZA_M;
    $piezas = [];
    $actual = [];
    for ($i = 0, $n = count($coords); $i < $n - 1; $i++) {
        $p = [(float)$coords[$i][0], (float)$coords[$i][1]];
        $q = [(float)$coords[$i + 1][0], (float)$coords[$i + 1][1]];
        $t = corteParametro($p, $q, $poligono);
        $tramos = $t === null ? [[0.0, 1.0]] : [[0.0, $t], [$t, 1.0]];
        foreach ($tramos as [$t1, $t2]) {
            if ($t2 - $t1 < 1e-12) { continue; }
            $a = [$p[0] + ($q[0] - $p[0]) * $t1, $p[1] + ($q[1] - $p[1]) * $t1];
            $b = [$p[0] + ($q[0] - $p[0]) * $t2, $p[1] + ($q[1] - $p[1]) * $t2];
            $medio = [($a[0] + $b[0]) / 2, ($a[1] + $b[1]) / 2];
            if (puntoAlEste($medio, $poligono)) {
                if (count($actual) >= 2) { $piezas[] = $actual; }
                $actual = [];
                continue;
            }
            $ultimo = $actual ? end($actual) : null;
            if ($ultimo === null || abs($ultimo[0] - $a[0]) > 1e-9 || abs($ultimo[1] - $a[1]) > 1e-9) {
                if (count($actual) >= 2) { $piezas[] = $actual; }
                $actual = [$a];
            }
            $actual[] = $b;
        }
    }
    if (count($actual) >= 2) { $piezas[] = $actual; }
    return array_values(array_filter($piezas, fn($pz) => longitudLinea($pz) >= $LIMITE_MIN_PIEZA_M));
}

/** Devuelve las piezas de una linea que quedan dentro del perimetro urbano. */
function recortarAlPerimetro(array $coords, array $poligono): array {
    global $LIMITE_MIN_PIEZA_M;
    $piezas = [];
    $actual = [];
    for ($i = 0, $n = count($coords); $i < $n - 1; $i++) {
        $p = [(float)$coords[$i][0], (float)$coords[$i][1]];
        $q = [(float)$coords[$i + 1][0], (float)$coords[$i + 1][1]];
        $t = corteParametro($p, $q, $poligono);
        $tramos = $t === null ? [[0.0, 1.0]] : [[0.0, $t], [$t, 1.0]];
        foreach ($tramos as [$t1, $t2]) {
            if ($t2 - $t1 < 1e-12) { continue; }
            $a = [$p[0] + ($q[0] - $p[0]) * $t1, $p[1] + ($q[1] - $p[1]) * $t1];
            $b = [$p[0] + ($q[0] - $p[0]) * $t2, $p[1] + ($q[1] - $p[1]) * $t2];
            $medio = [($a[0] + $b[0]) / 2, ($a[1] + $b[1]) / 2];
            if (!puntoAlEste($medio, $poligono)) {
                if (count($actual) >= 2) { $piezas[] = $actual; }
                $actual = [];
                continue;
            }
            $ultimo = $actual ? end($actual) : null;
            if ($ultimo === null || abs($ultimo[0] - $a[0]) > 1e-9 || abs($ultimo[1] - $a[1]) > 1e-9) {
                if (count($actual) >= 2) { $piezas[] = $actual; }
                $actual = [$a];
            }
            $actual[] = $b;
        }
    }
    if (count($actual) >= 2) { $piezas[] = $actual; }
    return array_values(array_filter($piezas, fn($pz) => longitudLinea($pz) >= $LIMITE_MIN_PIEZA_M));
}

// --- Casco urbano: malla de calles con viviendas conectada a la plaza ---
// El recuadro OSM trae carreteras rurales y pueblos vecinos; solo se conserva
// lo que pertenece a la mancha urbana conectada al centro de Pampas.
$URBANO_CELDA = 0.0005; // ~55 m por celda
$URBANO_SEMILLA = [-74.8684404, -12.3987428]; // nodo OSM 2016453926 "Pampas"
$URBANO_RADIO_M = 1500.0; // radio del casco compacto: deja fuera Viñas y los caserios
$URBANO_CALLES = ['residential' => true, 'pedestrian' => true, 'service' => true, 'living_street' => true];

function celdaUrbana(float $lon, float $lat): string {
    global $URBANO_CELDA, $URBANO_SEMILLA;
    return (int)floor(($lon - $URBANO_SEMILLA[0]) / $URBANO_CELDA) . ',' . (int)floor(($lat - $URBANO_SEMILLA[1]) / $URBANO_CELDA);
}

/** Malla de celdas ocupadas por calles con viviendas, unida al centro de Pampas. */
function mascaraUrbana(array $features): array {
    global $URBANO_CALLES;
    $malla = [];
    foreach ($features as $f) {
        if (!isset($URBANO_CALLES[$f['properties']['highway'] ?? ''])) { continue; }
        $g = $f['geometry'] ?? null;
        if (!$g) { continue; }
        $lineas = ($g['type'] ?? '') === 'LineString' ? [$g['coordinates']] : ($g['coordinates'] ?? []);
        foreach ($lineas as $linea) {
            for ($i = 1, $n = count($linea); $i < $n; $i++) {
                $a = $linea[$i - 1]; $b = $linea[$i];
                $largo = distanciaM((float)$a[0], (float)$a[1], (float)$b[0], (float)$b[1]);
                $pasos = max(1, (int)ceil($largo / 20));
                for ($s = 0; $s <= $pasos; $s++) {
                    $t = $s / $pasos;
                    $malla[celdaUrbana((float)$a[0] + ((float)$b[0] - (float)$a[0]) * $t,
                                       (float)$a[1] + ((float)$b[1] - (float)$a[1]) * $t)] = true;
                }
            }
        }
    }
    if (!$malla) { return []; }

    $semilla = celdaUrbana($GLOBALS['URBANO_SEMILLA'][0], $GLOBALS['URBANO_SEMILLA'][1]);
    if (!isset($malla[$semilla])) {
        $mejor = null; $mejorDist = INF;
        [$sx, $sy] = array_map('intval', explode(',', $semilla));
        foreach ($malla as $clave => $_) {
            [$cx, $cy] = array_map('intval', explode(',', $clave));
            $d = hypot($cx - $sx, $cy - $sy);
            if ($d < $mejorDist) { $mejorDist = $d; $mejor = $clave; }
        }
        $semilla = $mejor;
    }

    $componente = [$semilla => true];
    $cola = [$semilla];
    while ($cola) {
        [$x, $y] = array_map('intval', explode(',', array_pop($cola)));
        for ($dx = -1; $dx <= 1; $dx++) {
            for ($dy = -1; $dy <= 1; $dy++) {
                $clave = ($x + $dx) . ',' . ($y + $dy);
                if (isset($malla[$clave]) && !isset($componente[$clave])) {
                    $componente[$clave] = true;
                    $cola[] = $clave;
                }
            }
        }
    }

    // Dilatar una celda para no cortar las ultimas cuadras ni las avenidas.
    $mascara = $componente;
    foreach ($componente as $clave => $_) {
        [$x, $y] = array_map('intval', explode(',', $clave));
        for ($dx = -1; $dx <= 1; $dx++) {
            for ($dy = -1; $dy <= 1; $dy++) {
                $mascara[($x + $dx) . ',' . ($y + $dy)] = true;
            }
        }
    }

    // Casco compacto: la red conectada puede alargarse por una carretera hasta
    // un caserio; se corta a un radio razonable desde la plaza.
    global $URBANO_RADIO_M, $URBANO_CELDA, $URBANO_SEMILLA;
    foreach ($mascara as $clave => $_) {
        [$x, $y] = array_map('intval', explode(',', $clave));
        $lon = $URBANO_SEMILLA[0] + ($x + 0.5) * $URBANO_CELDA;
        $lat = $URBANO_SEMILLA[1] + ($y + 0.5) * $URBANO_CELDA;
        if (distanciaM($lon, $lat, $URBANO_SEMILLA[0], $URBANO_SEMILLA[1]) > $URBANO_RADIO_M) {
            unset($mascara[$clave]);
        }
    }
    return $mascara;
}

/** Deja solo los trozos de una linea que caen dentro del casco urbano. */
function recortarAlCasco(array $coords, array $mascara): array {
    global $LIMITE_MIN_PIEZA_M;
    $piezas = [];
    $actual = [];
    for ($i = 0, $n = count($coords); $i < $n - 1; $i++) {
        $p = [(float)$coords[$i][0], (float)$coords[$i][1]];
        $q = [(float)$coords[$i + 1][0], (float)$coords[$i + 1][1]];
        $largo = distanciaM($p[0], $p[1], $q[0], $q[1]);
        $pasos = max(1, (int)ceil($largo / 10));
        for ($s = 0; $s < $pasos; $s++) {
            $t1 = $s / $pasos; $t2 = ($s + 1) / $pasos;
            $a = [$p[0] + ($q[0] - $p[0]) * $t1, $p[1] + ($q[1] - $p[1]) * $t1];
            $b = [$p[0] + ($q[0] - $p[0]) * $t2, $p[1] + ($q[1] - $p[1]) * $t2];
            $medio = [($a[0] + $b[0]) / 2, ($a[1] + $b[1]) / 2];
            if (!isset($mascara[celdaUrbana($medio[0], $medio[1])])) {
                if (count($actual) >= 2) { $piezas[] = $actual; }
                $actual = [];
                continue;
            }
            $ultimo = $actual ? end($actual) : null;
            if ($ultimo === null || abs($ultimo[0] - $a[0]) > 1e-9 || abs($ultimo[1] - $a[1]) > 1e-9) {
                if (count($actual) >= 2) { $piezas[] = $actual; }
                $actual = [$a];
            }
            $actual[] = $b;
        }
    }
    if (count($actual) >= 2) { $piezas[] = $actual; }
    return array_values(array_filter($piezas, fn($pz) => longitudLinea($pz) >= $LIMITE_MIN_PIEZA_M));
}

// --- 1. Autoridad: sector que ya tiene cada calle en la tabla `via` ---
$vias = $db->query("
    SELECT v.id_via, v.id_sector, v.tipo_via, v.nombre_via
    FROM via v
    WHERE v.estado = 'ACTIVO'
    ORDER BY v.id_via
")->fetchAll(PDO::FETCH_ASSOC);

$autoridad = [];   // clave canonica => [sector, via]
$conflictos = [];
foreach ($vias as $v) {
    foreach (clavesCalle($v['tipo_via'] . ' ' . $v['nombre_via']) as $c) {
        $llave = tipoCalle($v['tipo_via'] . ' ' . $v['nombre_via']) . '|' . $c;
        if (isset($autoridad[$llave]) && $autoridad[$llave][0] !== (int)$v['id_sector']) {
            $conflictos[] = $llave;
            continue;
        }
        $autoridad[$llave] ??= [(int)$v['id_sector'], (int)$v['id_via']];
    }
}

// --- 2. Anclas geograficas: vertices de las calles SIGRA dentro del distrito ---
$anclas = [];      // id_sector => [[lng, lat], ...]
$fijas = [];       // indice feature => [sector, via]
foreach ($geo['features'] as $i => $f) {
    $nombre = $f['properties']['name'] ?? null;
    if (!$nombre || ($f['geometry']['type'] ?? '') !== 'LineString') { continue; }
    $llave = claveCanonica($nombre);
    if ($llave === null || !isset($autoridad[$llave])) { continue; }
    [$sector, $via] = $autoridad[$llave];
    $fijas[$i] = [$sector, $via];
    foreach (recortarAlOeste($f['geometry']['coordinates'], $poligonoEste) as $pieza) {
        foreach ($pieza as $c) {
            $anclas[$sector][] = [(float)$c[0], (float)$c[1]];
        }
    }
}

function distanciaM(float $lng1, float $lat1, float $lng2, float $lat2): float {
    $dx = ($lng1 - $lng2) * 111320.0 * cos(deg2rad($lat1));
    $dy = ($lat1 - $lat2) * 110574.0;
    return sqrt($dx * $dx + $dy * $dy);
}

function longitudLinea(array $coords): float {
    $total = 0.0;
    for ($i = 1, $n = count($coords); $i < $n; $i++) {
        $total += distanciaM((float)$coords[$i - 1][0], (float)$coords[$i - 1][1],
                             (float)$coords[$i][0], (float)$coords[$i][1]);
    }
    return $total;
}

/** Vota el sector de un tramo muestreando puntos a lo largo de la linea. */
function votarSector(array $coords, array $anclas): array {
    global $LIMITE_MEDIANA_M, $LIMITE_MUESTRA_M;
    $n = count($coords);
    $muestras = [];
    $grupo = max(1, (int)floor(($n - 1) / 16));
    for ($i = 0; $i < $n; $i += $grupo) {
        $muestras[] = [(float)$coords[$i][0], (float)$coords[$i][1]];
    }
    $ultimo = [(float)$coords[$n - 1][0], (float)$coords[$n - 1][1]];
    if (end($muestras) !== $ultimo) { $muestras[] = $ultimo; }

    $distancias = [];
    $cercanos = 0;
    $pesos = [];
    foreach ($muestras as $m) {
        $mejorSector = null;
        $mejorDist = INF;
        foreach ($anclas as $sector => $puntos) {
            foreach ($puntos as $p) {
                $d = distanciaM($m[0], $m[1], $p[0], $p[1]);
                if ($d < $mejorDist) {
                    $mejorDist = $d;
                    $mejorSector = (int)$sector;
                }
            }
        }
        $distancias[] = $mejorDist;
        if ($mejorDist <= $LIMITE_MUESTRA_M) {
            $cercanos++;
            if ($mejorSector !== null) {
                $pesos[$mejorSector] = ($pesos[$mejorSector] ?? 0) + 1 / (1 + $mejorDist / 150);
            }
        }
    }
    sort($distancias);
    $mediana = $distancias[(int)floor(count($distancias) / 2)];

    $dentro = $cercanos / max(1, count($muestras));
    if (!$pesos || $mediana > $LIMITE_MEDIANA_M || $dentro < 0.75) {
        return [null, $mediana];
    }
    arsort($pesos);
    return [array_key_first($pesos), $mediana];
}

// --- 3. Clasificacion y agrupacion por calle + barrio ---
$mascara = mascaraUrbana($geo['features']);
if (!$mascara) {
    exit("No se pudo delimitar el casco urbano de Pampas.\n");
}

$grupos = [];
$sectoresPorClave = [];
$descartados = 0;
$fueraCasco = 0;
$fueraPerimetro = 0;
$recortados = 0;
$leidos = 0;

foreach ($geo['features'] as $i => $f) {
    if (($f['geometry']['type'] ?? '') !== 'LineString') { continue; }
    $leidos++;
    $nombre = $f['properties']['name'] ?? null;
    $highway = $f['properties']['highway'] ?? null;
    $coords = $f['geometry']['coordinates'];

    $piezas = recortarAlOeste($coords, $poligonoEste);
    if (!$piezas) { $descartados++; continue; }

    // La Av. Alameda de los Heroes ya pertenece al distrito vecino.
    if ($nombre !== null && claveNombre($nombre) === 'alameda de los heroes') {
        $descartados++;
        continue;
    }

    // Fuera del perimetro urbano del plano (malecones rurales, caserios como
    // Confraternidad Huaribamba y tramos que cruzan el rio) no se dibujan.
    $enPerimetro = [];
    foreach ($piezas as $pz) {
        foreach (recortarAlPerimetro($pz, $perimetro) as $recorte) {
            $enPerimetro[] = $recorte;
        }
    }
    if (!$enPerimetro) { $fueraPerimetro++; continue; }
    $piezas = $enPerimetro;

    // Fuera del casco urbano quedan carreteras rurales y pueblos vecinos.
    $enCasco = [];
    foreach ($piezas as $pz) {
        foreach (recortarAlCasco($pz, $mascara) as $recorte) {
            $enCasco[] = $recorte;
        }
    }
    if (!$enCasco) { $fueraCasco++; continue; }
    $piezas = $enCasco;

    $largoFinal = 0.0;
    foreach ($piezas as $pz) { $largoFinal += longitudLinea($pz); }
    $recortada = $largoFinal < 0.85 * longitudLinea($coords);
    if ($recortada) { $recortados++; }

    if (isset($fijas[$i])) {
        [$sector, $via] = $fijas[$i];
        $origen = 'SIGRA';
        $dist = 0.0;
    } else {
        $base = $piezas[0];
        foreach ($piezas as $pz) {
            if (count($pz) > count($base)) { $base = $pz; }
        }
        [$sector, $dist] = votarSector($base, $anclas);
        $origen = $sector === null ? null : 'ESTIMADO';
    }

    $clave = $nombre !== null ? claveCanonica($nombre) : null;
    $llaveGrupo = $nombre !== null
        ? 'N|' . $clave . '|' . ($sector ?? 'x')
        : 'U|' . ($sector ?? 'x') . '|' . ($highway ?? 'x');

    if (!isset($grupos[$llaveGrupo])) {
        $grupos[$llaveGrupo] = [
            'nombre' => $nombre,
            'clave' => $nombre !== null ? claveNombre($nombre) : null,
            'clave_canonica' => $clave,
            'tipo_via' => $nombre !== null ? tipoCalle($nombre) : null,
            'highway' => $highway,
            'id_sector' => $sector,
            'origen_sector' => $origen,
            'distancias' => [],
            'lineas' => [],
            'longitud' => 0.0,
            'tramos' => 0,
            'recortada' => false,
        ];
    }

    $g = &$grupos[$llaveGrupo];
    if ($g['highway'] === null && $highway !== null) { $g['highway'] = $highway; }
    if ($g['origen_sector'] !== 'SIGRA' && $origen === 'SIGRA') {
        $g['origen_sector'] = 'SIGRA';
        $g['id_sector'] = $sector;
        $g['distancias'] = [];
    }
    if ($sector !== null) { $g['distancias'][] = $dist; }
    foreach ($piezas as $pz) {
        $g['lineas'][] = $pz;
        $g['longitud'] += longitudLinea($pz);
    }
    $g['tramos']++;
    $g['recortada'] = $g['recortada'] || $recortada;
    unset($g);

    if ($nombre !== null && $sector !== null) {
        $sectoresPorClave[$clave][$sector] = true;
    }
}

// Etiqueta visible: avenidas largas, tramos recortados y calles con tramos en
// mas de un barrio se muestran como "Avenida X (Barrio Y)".
$nombresSector = $db->query("SELECT id_sector, nombre_sector FROM sector")->fetchAll(PDO::FETCH_KEY_PAIR);
$filas = [];
$etiquetadas = [];
$resumen = ['SIGRA' => 0, 'ESTIMADO' => 0, 'SIN_SECTOR' => 0];
$porSector = [];

foreach ($grupos as $g) {
    $sector = $g['id_sector'];
    $etiqueta = $g['nombre'];

    if ($g['nombre'] !== null && $sector !== null) {
        $multi = count($sectoresPorClave[$g['clave_canonica']] ?? []) > 1;
        $larga = $g['tipo_via'] === 'AVENIDA' && $g['longitud'] >= 300.0;
        if ($larga || $multi || $g['recortada']) {
            $barrio = mb_convert_case(mb_strtolower((string)$nombresSector[$sector]), MB_CASE_TITLE, 'UTF-8');
            $etiqueta = $g['nombre'] . ' (' . $barrio . ')';
            $etiquetadas[] = $etiqueta;
        }
    }

    $origen = $sector === null ? null : ($g['origen_sector'] ?: 'ESTIMADO');
    $resumen[$origen ?? 'SIN_SECTOR']++;
    if ($sector !== null) {
        $porSector[$sector] = ($porSector[$sector] ?? 0) + 1;
    }

    $dist = 0.0;
    if ($g['distancias']) {
        $d = $g['distancias'];
        sort($d);
        $dist = $d[(int)floor(count($d) / 2)];
    }

    $geometria = count($g['lineas']) === 1
        ? ['type' => 'LineString', 'coordinates' => $g['lineas'][0]]
        : ['type' => 'MultiLineString', 'coordinates' => $g['lineas']];

    $filas[] = [
        'nombre' => $g['nombre'],
        'etiqueta' => $etiqueta,
        'clave' => $g['clave'],
        'tipo_via' => $g['tipo_via'],
        'highway' => $g['highway'],
        'id_sector' => $sector,
        'origen_sector' => $origen,
        'dist_sector_m' => $sector === null ? null : round($dist, 1),
        'tramos' => $g['tramos'],
        'geometria' => json_encode($geometria, JSON_UNESCAPED_UNICODE),
    ];
}

// --- 4. Reporte ---
$conNombre = count(array_filter($filas, fn($f) => $f['nombre'] !== null));
echo "Tramos OSM leidos: {$leidos}\n";
echo "Tramos descartados por el limite distrital: {$descartados}\n";
echo "Tramos descartados por el perimetro urbano del plano: {$fueraPerimetro}\n";
echo "Tramos descartados por estar fuera del casco urbano: {$fueraCasco}\n";
echo "Tramos recortados: {$recortados}\n";
echo "Entradas en el catalogo: " . count($filas) . " ({$conNombre} calles con nombre agrupadas por barrio)\n";
echo "Origen sector -> SIGRA: {$resumen['SIGRA']}, ESTIMADO: {$resumen['ESTIMADO']}, sin sector: {$resumen['SIN_SECTOR']}\n";
foreach ($porSector as $s => $n) {
    echo "  Sector {$nombresSector[$s]} ({$s}): {$n} calles/tramos\n";
}
if ($conflictos) {
    echo "Aviso: claves de via con mas de un sector: " . implode(', ', array_unique($conflictos)) . "\n";
}
if ($etiquetadas) {
    sort($etiquetadas);
    echo "\nCalles etiquetadas con su barrio (" . count($etiquetadas) . "):\n";
    foreach (array_slice($etiquetadas, 0, 40) as $e) {
        echo "  {$e}\n";
    }
}

if (!$aplicar) {
    echo "\nSimulacion. Ejecute con --aplicar para escribir en calle_mapa.\n";
    exit(0);
}

// --- 5. Escritura ---
try {
    $db->query("SELECT 1 FROM calle_mapa LIMIT 1");
} catch (PDOException $e) {
    exit("Falta la tabla calle_mapa. Ejecute database/migration_calles_mapa.sql\n");
}
try {
    $db->query("SELECT etiqueta FROM calle_mapa LIMIT 1");
} catch (PDOException $e) {
    exit("Falta la columna etiqueta. Ejecute database/migration_calles_mapa_limite.sql\n");
}

$db->beginTransaction();
$db->exec("DELETE FROM calle_mapa");
$stmt = $db->prepare("
    INSERT INTO calle_mapa (nombre, etiqueta, clave, tipo_via, highway, id_sector, origen_sector, dist_sector_m, geometria)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
");
foreach ($filas as $f) {
    $stmt->execute([
        $f['nombre'], $f['etiqueta'], $f['clave'], $f['tipo_via'], $f['highway'],
        $f['id_sector'], $f['origen_sector'], $f['dist_sector_m'], $f['geometria'],
    ]);
}
$db->commit();

$total = (int)$db->query("SELECT COUNT(*) FROM calle_mapa")->fetchColumn();
echo "\nListo: {$total} entradas guardadas en calle_mapa.\n";
