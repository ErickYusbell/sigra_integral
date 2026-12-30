<?php
/**
 * Asistente interno del panel SIGRA.
 *
 * Interpreta la pregunta del personal con reglas y la responde consultando
 * la base de datos. No usa servicios externos ni modelos de lenguaje: solo
 * lee datos reales, por lo que no puede inventar cifras.
 *
 * Uso: asistenteAdminResponder($db, 'reclamos vencidos');
 */

require_once __DIR__ . '/functions.php';

// ---------------------------------------------------------------- utilidades

function asistenteAdminNorm(string $s): string
{
    $s = mb_strtolower(trim($s), 'UTF-8');
    $s = strtr($s, [
        'á' => 'a', 'á' => 'a', 'á' => 'a', 'á' => 'a',
        'é' => 'e', 'é' => 'e', 'é' => 'e', 'é' => 'e',
        'í' => 'i', 'í' => 'i', 'í' => 'i', 'í' => 'i',
        'ó' => 'o', 'ó' => 'o', 'ó' => 'o', 'ó' => 'o',
        'ú' => 'u', 'ú' => 'u', 'ü' => 'u', 'ú' => 'u',
        'ñ' => 'n', 'c' => 'c',
    ]);
    $s = preg_replace('/[^a-z0-9ñ ]+/', ' ', $s);
    return trim(preg_replace('/\s+/', ' ', $s));
}

function asistenteAdminTokens(string $s): array
{
    $vacias = [
        'jr', 'jiron', 'av', 'avenida', 'calle', 'pasaje', 'psje', 'prolongacion',
        'prol', 'ca', 'de', 'del', 'la', 'el', 'los', 'las', 'y', 'en', 'por', 'para',
        'que', 'cual', 'cuanto', 'cuantos', 'cuanta', 'cuantas', 'como', 'donde',
        'esta', 'hay', 'mi', 'su', 'un', 'una', 'del', 'al', 'con', 'sin', 'mas',
        'dame', 'muestra', 'lista', 'ver', 'quiero', 'saber', 'hoy', 'ayer',
    ];
    $tokens = explode(' ', asistenteAdminNorm($s));
    return array_values(array_filter(
        $tokens,
        fn($t) => $t !== '' && mb_strlen($t) >= 2 && !in_array($t, $vacias, true)
    ));
}

/** ¿El texto contiene alguna de las palabras clave? */
function asistenteAdminDice(string $texto, array $claves): bool
{
    foreach ($claves as $clave) {
        $clave = asistenteAdminNorm($clave);
        if ($clave !== '' && str_contains($texto, $clave)) {
            return true;
        }
    }
    return false;
}

function asistenteAdminParam(PDO $db, string $clave, int $defecto): int
{
    try {
        $st = $db->prepare("SELECT valor FROM parametro WHERE clave = ?");
        $st->execute([$clave]);
        $v = $st->fetchColumn();
        return ($v !== false && is_numeric($v)) ? (int)$v : $defecto;
    } catch (Throwable $e) {
        return $defecto;
    }
}

function asistenteAdminNombreVia(?string $tipo, ?string $nombre): string
{
    $tipo = trim((string)$tipo);
    $nombre = trim((string)$nombre);
    if ($nombre === '') {
        return $tipo !== '' ? $tipo : 'vía sin nombre';
    }
    $n = asistenteAdminNorm($nombre);
    $t = asistenteAdminNorm($tipo);

    // Si el nombre ya trae el tipo escrito o abreviado ("Jr. Horacio Zeballos"),
    // no se duplica ("Jiron Jr. Horacio Zeballos").
    $abreviaturas = [
        'jiron' => ['jr', 'jiron'],
        'avenida' => ['av', 'avda', 'avenida'],
        'calle' => ['calle', 'cl'],
        'pasaje' => ['psje', 'pasaje', 'pj'],
        'prolongacion' => ['prol', 'prolongacion'],
        'carretera' => ['carretera', 'crta'],
    ];
    $primerToken = explode(' ', $n)[0] ?? '';
    $aceptados = $abreviaturas[$t] ?? ($t !== '' ? [$t] : []);
    if ($t !== '' && (in_array($primerToken, $aceptados, true) || str_starts_with($n, $t))) {
        return mb_strtoupper(mb_substr($nombre, 0, 1)) . mb_substr($nombre, 1);
    }
    return $tipo !== ''
        ? mb_strtoupper(mb_substr($tipo, 0, 1)) . mb_substr($tipo, 1) . ' ' . $nombre
        : $nombre;
}

function asistenteAdminFecha(?string $f): string
{
    return empty($f) ? '-' : date('d/m/Y', strtotime($f));
}

function asistenteAdminBullets(array $lineas): string
{
    return implode("\n", array_map(fn($l) => '• ' . $l, $lineas));
}

// ------------------------------------------------------- búsqueda de nombres

function asistenteAdminBuscarSector(PDO $db, array $tokens): ?array
{
    if (!$tokens) {
        return null;
    }
    $mejor = null;
    $mejorPuntaje = 0;
    foreach ($db->query("SELECT id_sector, nombre_sector, estado FROM sector")->fetchAll() as $s) {
        $tokensSector = asistenteAdminTokens((string)$s['nombre_sector']);
        if (!$tokensSector) {
            continue;
        }
        $coincidencias = 0;
        foreach ($tokensSector as $ts) {
            foreach ($tokens as $tp) {
                // Coincidencia exacta o plural/derivado inmediato (evita que
                // "clima" active "Lima" o "horario" active "Horacio").
                if ($ts === $tp || (mb_strlen($ts) >= 5 && str_starts_with($tp, $ts))) {
                    $coincidencias++;
                    break;
                }
            }
        }
        if ($coincidencias > 0 && $coincidencias === count($tokensSector) && $coincidencias > $mejorPuntaje) {
            $mejorPuntaje = $coincidencias;
            $mejor = $s;
        }
    }
    return $mejor;
}

function asistenteAdminBuscarVia(PDO $db, array $tokens): ?array
{
    if (!$tokens) {
        return null;
    }
    $alias = [];
    try {
        foreach ($db->query("SELECT id_via, alias FROM via_alias")->fetchAll() as $a) {
            $alias[(int)$a['id_via']][] = $a['alias'];
        }
    } catch (Throwable $e) {
        $alias = [];
    }

    $mejor = null;
    $mejorPuntaje = 0;
    $vias = $db->query(
        "SELECT v.id_via, v.id_sector, v.tipo_via, v.nombre_via, v.estado,
                v.viviendas_aprox, s.nombre_sector
           FROM via v
           LEFT JOIN sector s ON s.id_sector = v.id_sector"
    )->fetchAll();

    foreach ($vias as $v) {
        $candidatos = array_merge([$v['nombre_via']], $alias[(int)$v['id_via']] ?? []);
        foreach ($candidatos as $nombre) {
            $tokensVia = asistenteAdminTokens((string)$nombre);
            if (!$tokensVia) {
                continue;
            }
            $coincidencias = 0;
            foreach ($tokensVia as $tv) {
                foreach ($tokens as $tp) {
                    if ($tv === $tp || (mb_strlen($tv) >= 5 && str_starts_with($tp, $tv))) {
                        $coincidencias++;
                        break;
                    }
                }
            }
            $puntaje = $coincidencias * 100 + count($tokensVia);
            if ($coincidencias > 0 && $puntaje > $mejorPuntaje) {
                $mejorPuntaje = $puntaje;
                $mejor = $v;
                $mejor['coincidencias'] = $coincidencias;
                $mejor['tokens_via'] = count($tokensVia);
            }
        }
    }

    if ($mejor && $mejor['coincidencias'] < $mejor['tokens_via'] && $mejor['coincidencias'] < 2) {
        return null;
    }
    return $mejor;
}

// ------------------------------------------------------------ respuestas

function asistenteAdminResumen(PDO $db): array
{
    $una = fn(string $sql) => (int)$db->query($sql)->fetchColumn();

    $sectores = $una("SELECT COUNT(*) FROM sector WHERE estado = 'ACTIVO'");
    $vias = $una("SELECT COUNT(*) FROM via WHERE estado = 'ACTIVO'");
    $suministros = $una("SELECT COUNT(*) FROM padron_suministro");
    $medidores = $una("SELECT COUNT(*) FROM medidor WHERE estado = 'INSTALADO'");

    $abiertos = $una("SELECT COUNT(*) FROM reclamo WHERE estado IN ('PENDIENTE','EN_PROCESO','DERIVADO')");
    $plazo = asistenteAdminParam($db, 'plazo_atencion_reclamo_dias', 3);
    $vencidos = (int)$db->query(
        "SELECT COUNT(*) FROM reclamo
          WHERE estado IN ('PENDIENTE','EN_PROCESO','DERIVADO')
            AND fecha_reclamo < (CURDATE() - INTERVAL {$plazo} DAY)"
    )->fetchColumn();

    $cortes = (int)$db->query(
        "SELECT COUNT(*) FROM corte_servicio WHERE fecha_fin_real IS NULL"
    )->fetchColumn();

    $progHoy = (int)$db->query(
        "SELECT COUNT(*) FROM programacion WHERE fecha_programacion = CURDATE()"
    )->fetchColumn();
    $enCurso = $una("SELECT COUNT(*) FROM viaje WHERE estado = 'EN_CURSO'");

    $lecturas = $una("SELECT COUNT(*) FROM lectura_medidor WHERE estado_validacion = 'PENDIENTE'");

    $bajoMinimo = (int)$db->query(
        "SELECT COUNT(*) FROM material WHERE estado = 'ACTIVO' AND stock_actual <= stock_minimo"
    )->fetchColumn();

    $incidentes = $una("SELECT COUNT(*) FROM incidente WHERE estado <> 'CERRADO'");

    $avisos = 0;
    try {
        $avisos = count(avisosVigentes($db, null, 50));
    } catch (Throwable $e) {
        $avisos = 0;
    }

    $camiones = [];
    foreach ($db->query("SELECT estado, COUNT(*) c FROM camion GROUP BY estado") as $c) {
        $camiones[] = (int)$c['c'] . ' ' . strtolower(str_replace('_', ' ', $c['estado']));
    }

    $lineas = [
        "Sectores activos: {$sectores} · Vías activas: {$vias}",
        "Suministros empadronados: {$suministros} · Medidores instalados: {$medidores}",
        "Reclamos abiertos: {$abiertos}" . ($vencidos > 0 ? " ({$vencidos} fuera de plazo de {$plazo} días)" : ' (ninguno fuera de plazo)'),
        "Cortes sin cierre: {$cortes}",
        "Programaciones para hoy: {$progHoy} · Viajes en curso: {$enCurso}",
        "Lecturas pendientes de validación: {$lecturas}",
        "Materiales bajo mínimo: {$bajoMinimo}",
        "Incidentes abiertos: {$incidentes} · Avisos vigentes: {$avisos}",
        "Camiones: " . ($camiones ? implode(' · ', $camiones) : 'sin registros'),
    ];

    return [
        'respuesta' => "Panorama del sistema al " . date('d/m/Y') . ":\n\n" . asistenteAdminBullets($lineas)
            . "\n\nPuedo profundizar en cualquiera de esos puntos, o en un sector o calle concreta.",
        'sugerencias' => ['Reclamos abiertos', 'Lecturas pendientes', 'Cortes activos'],
        'datos' => compact('sectores', 'vias', 'abiertos', 'vencidos', 'cortes', 'progHoy', 'enCurso', 'lecturas'),
    ];
}

function asistenteAdminReclamos(PDO $db, ?int $idSector, ?int $idVia, ?string $nombreSector = null): array
{
    $plazo = asistenteAdminParam($db, 'plazo_atencion_reclamo_dias', 3);
    $where = [];
    $params = [];
    if ($idSector) {
        $where[] = 'v.id_sector = ?';
        $params[] = $idSector;
    }
    if ($idVia) {
        $where[] = 'r.id_via = ?';
        $params[] = $idVia;
    }
    $filtro = $where ? ' AND ' . implode(' AND ', $where) : '';

    $porEstado = $db->query("SELECT estado, COUNT(*) c FROM reclamo GROUP BY estado ORDER BY c DESC")->fetchAll();
    $total = 0;
    $lineasEstado = [];
    foreach ($porEstado as $e) {
        $lineasEstado[] = $e['estado'] . ': ' . (int)$e['c'];
        $total += (int)$e['c'];
    }

    $sql = "SELECT r.codigo_seguimiento, r.estado, r.fecha_reclamo, r.prioridad,
                   v.tipo_via, v.nombre_via, t.nombre AS tipo, s.nombre_sector
              FROM reclamo r
              LEFT JOIN via v ON v.id_via = r.id_via
              LEFT JOIN tipo_reclamo t ON t.id_tipo = r.id_tipo
              LEFT JOIN sector s ON s.id_sector = v.id_sector
             WHERE r.estado IN ('PENDIENTE','EN_PROCESO','DERIVADO'){$filtro}
             ORDER BY r.fecha_reclamo ASC
             LIMIT 6";
    $st = $db->prepare($sql);
    $st->execute($params);
    $abiertos = $st->fetchAll();

    $st = $db->prepare(
        "SELECT COUNT(*) FROM reclamo r LEFT JOIN via v ON v.id_via = r.id_via
          WHERE r.estado IN ('PENDIENTE','EN_PROCESO','DERIVADO'){$filtro}"
    );
    $st->execute($params);
    $totalAbiertos = (int)$st->fetchColumn();

    $sqlVenc = "SELECT COUNT(*) FROM reclamo r LEFT JOIN via v ON v.id_via = r.id_via
                 WHERE r.estado IN ('PENDIENTE','EN_PROCESO','DERIVADO')
                   AND r.fecha_reclamo < (CURDATE() - INTERVAL {$plazo} DAY){$filtro}";
    $st = $db->prepare($sqlVenc);
    $st->execute($params);
    $vencidos = (int)$st->fetchColumn();

    $titulo = $idVia
        ? 'en la vía consultada'
        : ($idSector ? 'del sector ' . ($nombreSector ?: ('#' . $idSector)) : 'en todo el sistema');
    $partes = ["Reclamos {$titulo} (total histórico: {$total})"];
    if ($lineasEstado) {
        $partes[] = asistenteAdminBullets($lineasEstado);
    }
    $partes[] = "{$totalAbiertos} " . ($totalAbiertos === 1 ? 'abierto' : 'abiertos')
        . ($vencidos > 0
            ? ", de los cuales {$vencidos} " . ($vencidos === 1 ? 'supera' : 'superan') . " el plazo de {$plazo} días."
            : ', todos dentro de plazo.');

    if ($abiertos) {
        $lista = [];
        foreach ($abiertos as $r) {
            $dias = (int)floor((time() - strtotime($r['fecha_reclamo'])) / 86400);
            $calle = asistenteAdminNombreVia($r['tipo_via'] ?? null, $r['nombre_via'] ?? null);
            $lista[] = "{$r['codigo_seguimiento']} · {$calle} · {$r['tipo']} · {$r['estado']} · {$dias} día(s)";
        }
        $partes[] = "Los más antiguos:\n" . asistenteAdminBullets($lista);
    } else {
        $partes[] = 'No hay reclamos abiertos con ese criterio.';
    }

    return [
        'respuesta' => implode("\n\n", $partes),
        'sugerencias' => ['Reclamos vencidos', 'Panorama general', 'Reclamos del sector'],
        'datos' => ['abiertos' => $totalAbiertos, 'vencidos' => $vencidos],
    ];
}

function asistenteAdminCortes(PDO $db, ?int $idSector): array
{
    $sql = "SELECT c.id_corte, c.tipo, c.motivo, c.estado, c.fecha_inicio, c.fecha_fin_estimada,
                   GROUP_CONCAT(DISTINCT s.nombre_sector ORDER BY s.nombre_sector SEPARATOR ', ') AS sectores
              FROM corte_servicio c
              LEFT JOIN corte_sector cs ON cs.id_corte = c.id_corte
              LEFT JOIN sector s ON s.id_sector = cs.id_sector
             WHERE c.fecha_fin_real IS NULL";
    $params = [];
    if ($idSector) {
        $sql .= " AND cs.id_sector = ?";
        $params[] = $idSector;
    }
    $sql .= " GROUP BY c.id_corte ORDER BY c.fecha_inicio DESC LIMIT 8";

    $st = $db->prepare($sql);
    $st->execute($params);
    $cortes = $st->fetchAll();

    $total = (int)$db->query("SELECT COUNT(*) FROM corte_servicio")->fetchColumn();

    if (!$cortes) {
        return [
            'respuesta' => "No hay cortes activos" . ($idSector ? ' en ese sector' : '') . ".\n\n"
                . "Registro histórico de cortes: {$total}.\n"
                . "Cuando se registre un corte sin fecha de cierre aparecerá aquí, con sus sectores afectados.",
            'sugerencias' => ['Panorama general', 'Reclamos abiertos', 'Cisternas de hoy'],
            'datos' => ['activos' => 0, 'total' => $total],
        ];
    }

    $lista = [];
    foreach ($cortes as $c) {
        $inicio = asistenteAdminFecha($c['fecha_inicio']);
        $horas = $c['fecha_inicio'] ? round((time() - strtotime($c['fecha_inicio'])) / 3600, 1) : null;
        $lista[] = "#{$c['id_corte']} {$c['tipo']} · " . ($c['sectores'] ?: 'sin sector asignado')
            . " · desde {$inicio}" . ($horas !== null ? " ({$horas} h)" : '')
            . ($c['motivo'] ? " · {$c['motivo']}" : '');
    }

    return [
        'respuesta' => count($cortes) . " corte(s) sin cierre:\n\n" . asistenteAdminBullets($lista)
            . "\n\nRecuerda que un corte queda activo hasta que se registra su fecha de fin real.",
        'sugerencias' => ['Reclamos abiertos', 'Avisos vigentes', 'Cisternas de hoy'],
        'datos' => ['activos' => count($cortes)],
    ];
}

function asistenteAdminLecturas(PDO $db): array
{
    $total = (int)$db->query("SELECT COUNT(*) FROM lectura_medidor")->fetchColumn();
    $pendientes = (int)$db->query("SELECT COUNT(*) FROM lectura_medidor WHERE estado_validacion = 'PENDIENTE'")->fetchColumn();
    $validadas = (int)$db->query("SELECT COUNT(*) FROM lectura_medidor WHERE estado_validacion = 'VALIDADO'")->fetchColumn();
    $mes = $db->query(
        "SELECT COUNT(*) c, AVG(consumo_m3) prom
           FROM lectura_medidor
          WHERE DATE_FORMAT(fecha_lectura, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')"
    )->fetch();
    $ultima = $db->query("SELECT MAX(fecha_lectura) FROM lectura_medidor")->fetchColumn();
    $medidores = (int)$db->query("SELECT COUNT(*) FROM medidor WHERE estado = 'INSTALADO'")->fetchColumn();

    $lineas = [
        "Medidores instalados: {$medidores}",
        "Lecturas registradas: {$total} (pendientes de validación: {$pendientes}, validadas: {$validadas})",
        "Este mes: " . (int)$mes['c'] . " lecturas, consumo promedio " . ($mes['prom'] !== null ? round((float)$mes['prom'], 2) . " m³" : 'sin datos'),
        "Última lectura registrada: " . asistenteAdminFecha($ultima ?: null),
    ];

    $respuesta = asistenteAdminBullets($lineas);
    if ($pendientes > 0) {
        $respuesta .= "\n\nHay {$pendientes} lecturas esperando validación. Recuerda que quien registra una lectura no puede validarla.";
    }

    return [
        'respuesta' => $respuesta,
        'sugerencias' => ['Panorama general', 'Reclamos abiertos', 'Materiales bajo mínimo'],
        'datos' => compact('total', 'pendientes', 'validadas'),
    ];
}

function asistenteAdminCisternas(PDO $db, ?int $idSector): array
{
    $filtro = $idSector ? ' AND p.id_sector = ' . (int)$idSector : '';

    $hoy = (int)$db->query(
        "SELECT COUNT(*) FROM programacion p WHERE p.fecha_programacion = CURDATE(){$filtro}"
    )->fetchColumn();
    $enCurso = (int)$db->query("SELECT COUNT(*) FROM viaje WHERE estado = 'EN_CURSO'")->fetchColumn();
    $volumen = (float)$db->query(
        "SELECT COALESCE(SUM(v.volumen_entregado), 0)
           FROM viaje v JOIN programacion p ON p.id_programacion = v.id_programacion
          WHERE p.fecha_programacion = CURDATE(){$filtro}"
    )->fetchColumn();

    $st = $db->prepare(
        "SELECT p.fecha_programacion, p.turno, p.estado, s.nombre_sector, c.placa
           FROM programacion p
           LEFT JOIN sector s ON s.id_sector = p.id_sector
           LEFT JOIN camion c ON c.id_camion = p.id_camion
          WHERE p.fecha_programacion BETWEEN CURDATE() AND (CURDATE() + INTERVAL 7 DAY)
            {$filtro}
          ORDER BY p.fecha_programacion ASC, p.turno ASC
          LIMIT 6"
    );
    $st->execute();
    $proximas = $st->fetchAll();

    $lineas = [
        "Programaciones para hoy: {$hoy}",
        "Viajes en curso: {$enCurso}",
        "Volumen entregado hoy: " . number_format($volumen, 2) . " m³",
    ];

    $texto = asistenteAdminBullets($lineas);
    if ($proximas) {
        $lista = [];
        foreach ($proximas as $p) {
            $lista[] = asistenteAdminFecha($p['fecha_programacion']) . " · turno {$p['turno']} · "
                . ($p['nombre_sector'] ?: 'sin sector') . " · " . ($p['placa'] ?: 'sin camión')
                . " · {$p['estado']}";
        }
        $texto .= "\n\nPróximas programaciones:\n" . asistenteAdminBullets($lista);
    } else {
        $texto .= "\n\nNo hay programaciones en los próximos 7 días" . ($idSector ? ' para ese sector' : '') . '.';
    }

    return [
        'respuesta' => $texto,
        'sugerencias' => ['Viajes de hoy', 'Reclamos abiertos', 'Panorama general'],
        'datos' => compact('hoy', 'enCurso', 'volumen'),
    ];
}

function asistenteAdminStock(PDO $db): array
{
    $bajos = $db->query(
        "SELECT nombre, unidad, stock_actual, stock_minimo
           FROM material
          WHERE estado = 'ACTIVO' AND stock_actual <= stock_minimo
          ORDER BY (stock_actual - stock_minimo) ASC"
    )->fetchAll();
    $total = (int)$db->query("SELECT COUNT(*) FROM material WHERE estado = 'ACTIVO'")->fetchColumn();

    if (!$bajos) {
        $texto = $total === 0
            ? 'El catálogo de materiales está vacío: no hay artículos registrados que controlar.'
            : "No hay materiales en o bajo el stock mínimo. Materiales activos en catálogo: {$total}.";
        return [
            'respuesta' => $texto,
            'sugerencias' => ['Panorama general', 'Incidentes abiertos', 'Reclamos abiertos'],
            'datos' => ['bajos' => 0, 'total' => $total],
        ];
    }

    $lista = array_map(
        fn($m) => "{$m['nombre']}: {$m['stock_actual']} {$m['unidad']} (mínimo {$m['stock_minimo']})",
        $bajos
    );

    return [
        'respuesta' => count($bajos) . " material(es) en o bajo el mínimo:\n\n" . asistenteAdminBullets($lista),
        'sugerencias' => ['Panorama general', 'Incidentes abiertos', 'Cisternas de hoy'],
        'datos' => ['bajos' => count($bajos), 'total' => $total],
    ];
}

function asistenteAdminIncidentes(PDO $db): array
{
    $abiertos = $db->query(
        "SELECT id_incidente, tipo, gravedad, estado, fecha_hora, descripcion
           FROM incidente
          WHERE estado <> 'CERRADO'
          ORDER BY fecha_hora DESC
          LIMIT 8"
    )->fetchAll();

    if (!$abiertos) {
        return [
            'respuesta' => 'No hay incidentes abiertos en este momento.',
            'sugerencias' => ['Panorama general', 'Reclamos abiertos', 'Cortes activos'],
            'datos' => ['abiertos' => 0],
        ];
    }

    $lista = array_map(
        fn($i) => "#{$i['id_incidente']} {$i['tipo']} · gravedad {$i['gravedad']} · {$i['estado']} · "
            . asistenteAdminFecha($i['fecha_hora']) . ($i['descripcion'] ? ' · ' . mb_substr($i['descripcion'], 0, 70) : ''),
        $abiertos
    );

    return [
        'respuesta' => count($abiertos) . " incidente(s) abierto(s):\n\n" . asistenteAdminBullets($lista),
        'sugerencias' => ['Panorama general', 'Cortes activos', 'Materiales bajo mínimo'],
        'datos' => ['abiertos' => count($abiertos)],
    ];
}

function asistenteAdminAvisos(PDO $db, ?int $idSector): array
{
    $avisos = avisosVigentes($db, $idSector, 6);
    if (!$avisos) {
        return [
            'respuesta' => 'No hay avisos vigentes' . ($idSector ? ' para ese sector' : '') . '.',
            'sugerencias' => ['Panorama general', 'Cisternas de hoy', 'Reclamos abiertos'],
            'datos' => ['vigentes' => 0],
        ];
    }

    $lista = array_map(
        fn($a) => ($a['nombre_sector'] ?: 'General') . ' · vence ' . asistenteAdminFecha($a['vigente_hasta'])
            . ' · ' . mb_substr(preg_replace('/\s+/', ' ', (string)$a['texto']), 0, 90),
        $avisos
    );

    return [
        'respuesta' => count($avisos) . " aviso(s) vigente(s):\n\n" . asistenteAdminBullets($lista),
        'sugerencias' => ['Avisos del portal', 'Cisternas de hoy', 'Panorama general'],
        'datos' => ['vigentes' => count($avisos)],
    ];
}

function asistenteAdminFlota(PDO $db): array
{
    $camiones = $db->query("SELECT placa, capacidad_litros, estado FROM camion ORDER BY placa")->fetchAll();
    $personal = (int)$db->query("SELECT COUNT(*) FROM personal_campo WHERE estado = 'ACTIVO'")->fetchColumn();
    $cuadrillas = (int)$db->query("SELECT COUNT(*) FROM cuadrilla WHERE estado = 'ACTIVO'")->fetchColumn();

    $lista = [];
    foreach ($camiones as $c) {
        $lista[] = "{$c['placa']} · {$c['capacidad_litros']} L · {$c['estado']}";
    }

    $texto = "Personal de campo activo: {$personal}\nCuadrillas activas: {$cuadrillas}\n\n"
        . "Camiones:\n" . ($lista ? asistenteAdminBullets($lista) : '• sin registros');

    return [
        'respuesta' => $texto,
        'sugerencias' => ['Cisternas de hoy', 'Viajes en curso', 'Panorama general'],
        'datos' => ['camiones' => count($camiones), 'personal' => $personal, 'cuadrillas' => $cuadrillas],
    ];
}

function asistenteAdminWeberp(PDO $db): array
{
    $porEntidad = [];
    try {
        foreach ($db->query("SELECT entidad, COUNT(*) c FROM weberp_sync_log WHERE resultado='OK' GROUP BY entidad ORDER BY entidad") as $r) {
            $porEntidad[] = $r['entidad'] . ': ' . (int)$r['c'];
        }
    } catch (Throwable $e) {
        return [
            'respuesta' => 'No pude leer la tabla de sincronización de webERP.',
            'sugerencias' => ['Panorama general'],
            'datos' => [],
        ];
    }

    if (!$porEntidad) {
        return [
            'respuesta' => 'Todavía no hay registros sincronizados con webERP. Abre Integración webERP y ejecuta la sincronización.',
            'sugerencias' => ['Panorama general'],
            'datos' => [],
        ];
    }

    $ultima = 'sin datos';
    try {
        $st = $db->query("SELECT MAX(fecha) FROM weberp_sync_log");
        $f = $st->fetchColumn();
        if ($f) {
            $ultima = date('d/m/Y H:i', strtotime($f));
        }
    } catch (Throwable $e) {
        $ultima = 'historial no disponible';
    }

    return [
        'respuesta' => "Registros sincronizados con webERP:\n\n" . asistenteAdminBullets($porEntidad)
            . "\n\nÚltima sincronización: {$ultima}",
        'sugerencias' => ['Panorama general', 'Cisternas de hoy'],
        'datos' => ['entidades' => count($porEntidad)],
    ];
}

function asistenteAdminOdoo(PDO $db): array
{
    $porEntidad = [];
    try {
        foreach ($db->query("SELECT entidad, COUNT(*) c FROM odoo_sync_map GROUP BY entidad ORDER BY entidad") as $r) {
            $porEntidad[] = $r['entidad'] . ': ' . (int)$r['c'];
        }
    } catch (Throwable $e) {
        return [
            'respuesta' => 'No pude leer la tabla de sincronización de Odoo.',
            'sugerencias' => ['Panorama general'],
            'datos' => [],
        ];
    }

    if (!$porEntidad) {
        return [
            'respuesta' => 'Todavía no hay registros sincronizados con Odoo. Abre Integración Odoo y ejecuta la sincronización.',
            'sugerencias' => ['Panorama general'],
            'datos' => [],
        ];
    }

    $ultima = 'sin datos';
    try {
        $st = $db->query("SELECT MAX(fecha) FROM odoo_sync_log");
        $f = $st->fetchColumn();
        if ($f) {
            $ultima = date('d/m/Y H:i', strtotime($f));
        }
    } catch (Throwable $e) {
        $ultima = 'historial no disponible';
    }

    return [
        'respuesta' => "Registros enlazados con Odoo:\n\n" . asistenteAdminBullets($porEntidad)
            . "\n\nÚltima sincronización: {$ultima}",
        'sugerencias' => ['Panorama general', 'Cisternas de hoy'],
        'datos' => ['entidades' => count($porEntidad)],
    ];
}

function asistenteAdminVia(PDO $db, array $via): array
{
    $idVia = (int)$via['id_via'];
    $nombre = asistenteAdminNombreVia($via['tipo_via'] ?? null, $via['nombre_via'] ?? null);

    $abiertos = (int)$db->query(
        "SELECT COUNT(*) FROM reclamo WHERE id_via = {$idVia} AND estado IN ('PENDIENTE','EN_PROCESO','DERIVADO')"
    )->fetchColumn();

    $cortes = (int)$db->query(
        "SELECT COUNT(*) FROM corte_servicio c
           JOIN corte_sector cs ON cs.id_corte = c.id_corte
          WHERE cs.id_sector = " . (int)$via['id_sector'] . " AND c.fecha_fin_real IS NULL"
    )->fetchColumn();

    $ultimaEntrega = $db->query(
        "SELECT MAX(a.hora_fin) FROM atencion_via a
           JOIN programacion_via pv ON pv.id_programacion_via = a.id_programacion_via
          WHERE pv.id_via = {$idVia}"
    )->fetchColumn();

    $lineas = [
        "Sector: " . ($via['nombre_sector'] ?: 'sin sector'),
        "Estado de la vía: " . ($via['estado'] === 'ACTIVO' ? 'ACTIVA (habilitada)' : $via['estado']),
        "Viviendas aproximadas: " . ($via['viviendas_aprox'] !== null ? (int)$via['viviendas_aprox'] : 'sin dato'),
        "Reclamos abiertos: {$abiertos}",
        "Cortes activos en su sector: {$cortes}",
        "Última atención con cisterna: " . ($ultimaEntrega ? date('d/m/Y H:i', strtotime($ultimaEntrega)) : 'sin registros'),
    ];

    return [
        'respuesta' => "{$nombre}\n\n" . asistenteAdminBullets($lineas),
        'sugerencias' => ['Reclamos de esta vía', 'Cisternas de hoy', 'Panorama general'],
        'datos' => ['id_via' => $idVia, 'abiertos' => $abiertos],
    ];
}

function asistenteAdminSector(PDO $db, array $sector): array
{
    $id = (int)$sector['id_sector'];
    $vias = (int)$db->query("SELECT COUNT(*) FROM via WHERE id_sector = {$id} AND estado = 'ACTIVO'")->fetchColumn();
    $viviendas = (int)$db->query("SELECT COALESCE(SUM(viviendas_aprox), 0) FROM via WHERE id_sector = {$id}")->fetchColumn();
    $viviendasTexto = $viviendas > 0 ? (string)$viviendas : 'sin dato';
    $abiertos = (int)$db->query(
        "SELECT COUNT(*) FROM reclamo r JOIN via v ON v.id_via = r.id_via
          WHERE v.id_sector = {$id} AND r.estado IN ('PENDIENTE','EN_PROCESO','DERIVADO')"
    )->fetchColumn();
    $proximas = (int)$db->query(
        "SELECT COUNT(*) FROM programacion
          WHERE id_sector = {$id}
            AND fecha_programacion BETWEEN CURDATE() AND (CURDATE() + INTERVAL 7 DAY)"
    )->fetchColumn();
    $cortes = (int)$db->query(
        "SELECT COUNT(*) FROM corte_servicio c
           JOIN corte_sector cs ON cs.id_corte = c.id_corte
          WHERE cs.id_sector = {$id} AND c.fecha_fin_real IS NULL"
    )->fetchColumn();

    $lineas = [
        "Vías activas: {$vias}",
        "Viviendas aproximadas: {$viviendasTexto}",
        "Reclamos abiertos: {$abiertos}",
        "Cortes activos: {$cortes}",
        "Programaciones en los próximos 7 días: {$proximas}",
    ];

    return [
        'respuesta' => "Sector " . $sector['nombre_sector'] . "\n\n" . asistenteAdminBullets($lineas),
        'sugerencias' => ['Reclamos del sector', 'Vías del sector', 'Cisternas del sector'],
        'datos' => ['id_sector' => $id, 'abiertos' => $abiertos],
    ];
}

function asistenteAdminAyuda(): array
{
    return [
        'respuesta' => "Soy el asistente interno de SIGRA. Respondo con datos reales de la base, sin inventar cifras.\n\n"
            . asistenteAdminBullets([
                'Panorama general del sistema',
                'Reclamos abiertos, vencidos o de un sector',
                'Cortes activos y sectores afectados',
                'Lecturas pendientes de validación y consumo',
                'Cisternas: programación de hoy y próximos días',
                'Materiales en o bajo el stock mínimo',
                'Incidentes abiertos y avisos vigentes',
                'Flota: camiones, personal, cuadrillas',
                'Estado de la sincronización con Odoo',
                'Una calle o un sector concreto',
            ])
            . "\n\nEscríbelo como se te ocurra: «reclamos vencidos», «jr Puno», «stock bajo», «cisternas de hoy».",
        'sugerencias' => ['Panorama general', 'Reclamos vencidos', 'Lecturas pendientes'],
        'datos' => [],
    ];
}

// ------------------------------------------------------------- enrutador

function asistenteAdminResponder(PDO $db, string $pregunta): array
{
    $texto = asistenteAdminNorm($pregunta);
    if ($texto === '') {
        return asistenteAdminAyuda();
    }

    $tokens = asistenteAdminTokens($pregunta);
    $via = asistenteAdminBuscarVia($db, $tokens);
    $sector = asistenteAdminBuscarSector($db, $tokens);
    $idSector = $sector ? (int)$sector['id_sector'] : null;
    $idVia = $via ? (int)$via['id_via'] : null;

    if (asistenteAdminDice($texto, ['reclamo', 'queja', 'reclamos'])) {
        return asistenteAdminReclamos($db, $idSector, $idVia, $sector['nombre_sector'] ?? null);
    }
    if (asistenteAdminDice($texto, ['corte', 'cortes', 'sin agua'])) {
        return asistenteAdminCortes($db, $idSector);
    }
    if (asistenteAdminDice($texto, ['lectura', 'lecturas', 'medidor', 'medidores', 'consumo'])) {
        return asistenteAdminLecturas($db);
    }
    if (asistenteAdminDice($texto, ['cisterna', 'cisternas', 'viaje', 'viajes', 'programacion', 'reparto', 'ruta'])) {
        return asistenteAdminCisternas($db, $idSector);
    }
    if (asistenteAdminDice($texto, ['stock', 'almacen', 'material', 'materiales', 'inventario'])) {
        return asistenteAdminStock($db);
    }
    if (asistenteAdminDice($texto, ['incidente', 'incidentes'])) {
        return asistenteAdminIncidentes($db);
    }
    if (asistenteAdminDice($texto, ['aviso', 'avisos', 'comunicado'])) {
        return asistenteAdminAvisos($db, $idSector);
    }
    if (asistenteAdminDice($texto, ['camion', 'camiones', 'flota', 'personal', 'cuadrilla', 'cuadrillas', 'conductor'])) {
        return asistenteAdminFlota($db);
    }
    if (asistenteAdminDice($texto, ['weberp', 'erp'])) {
        return asistenteAdminWeberp($db);
    }
    if (asistenteAdminDice($texto, ['odoo', 'sincronizacion', 'integracion'])) {
        return asistenteAdminOdoo($db);
    }
    if (asistenteAdminDice($texto, ['resumen', 'panorama', 'general', 'todo', 'estado del sistema', 'como va', 'como esta'])) {
        return asistenteAdminResumen($db);
    }
    if ($via) {
        return asistenteAdminVia($db, $via);
    }
    if ($sector) {
        return asistenteAdminSector($db, $sector);
    }
    if (asistenteAdminDice($texto, ['ayuda', 'que puedes', 'que sabes', 'opciones', 'como funciona', 'hola'])) {
        return asistenteAdminAyuda();
    }

    return [
        'respuesta' => "No encontré una consulta clara en «{$pregunta}».\n\n"
            . "Puedo responder sobre reclamos, cortes, lecturas, cisternas, stock, incidentes, avisos, flota, Odoo, "
            . "o sobre una calle y un sector. Si preguntabas por una calle, escríbela tal como figura en el padrón.",
        'sugerencias' => ['Panorama general', 'Reclamos abiertos', 'Stock bajo'],
        'datos' => [],
    ];
}
