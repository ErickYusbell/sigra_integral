<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/sistema.php';
requireLogin();
requireRole(['Administrador']);

$db = getDB();

$tipos = [
    'sectores' => [
        'titulo' => 'Sectores',
        'columnas' => ['nombre_sector', 'descripcion'],
        'ejemplo' => ['Pampas Centro', 'Casco urbano'],
    ],
    'vias' => [
        'titulo' => 'Vías',
        'columnas' => ['sector', 'tipo_via', 'nombre_via', 'prioridad', 'viviendas_aprox'],
        'ejemplo' => ['Pampas Centro', 'JIRON', 'Jr. Lima', 'NORMAL', '120'],
    ],
    'camiones' => [
        'titulo' => 'Camiones',
        'columnas' => ['placa', 'capacidad_litros'],
        'ejemplo' => ['W1A-482', '10000'],
    ],
    'personal' => [
        'titulo' => 'Personal de campo',
        'columnas' => ['dni', 'nombres', 'apellidos', 'telefono', 'cargo_habitual', 'cuadrilla'],
        'ejemplo' => ['12345678', 'Juan', 'Pérez', '987654321', 'CHOFER', 'Cuadrilla Edwin Ramirez Soto'],
    ],
];

// Plantillas CSV
if (isset($_GET['plantilla']) && isset($tipos[$_GET['plantilla']])) {
    $tipo = $_GET['plantilla'];
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="plantilla_' . $tipo . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $tipos[$tipo]['columnas'], ';');
    fputcsv($out, $tipos[$tipo]['ejemplo'], ';');
    fclose($out);
    exit;
}

$reporte = null;
$resumen = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipo = $_POST['tipo'] ?? '';
    $soloValidar = isset($_POST['solo_validar']);
    $reporte = [];

    if (!isset($tipos[$tipo])) {
        setFlash('danger', 'Seleccione un tipo de datos válido.');
    } elseif (!isset($_FILES['archivo']) || $_FILES['archivo']['error'] !== UPLOAD_ERR_OK) {
        setFlash('danger', 'Adjunte un archivo CSV válido.');
    } elseif ($_FILES['archivo']['size'] > 2 * 1024 * 1024) {
        setFlash('danger', 'El archivo supera el límite de 2 MB.');
    } else {
        $fh = fopen($_FILES['archivo']['tmp_name'], 'r');
        $primera = fgets($fh);
        rewind($fh);
        if ($primera === false) {
            setFlash('danger', 'El archivo está vacío.');
        } else {
            $delim = substr_count($primera, ';') >= substr_count($primera, ',') ? ';' : ',';
            $cabecera = fgetcsv($fh, 0, $delim);
            if ($cabecera && isset($cabecera[0])) {
                $cabecera[0] = preg_replace('/^\xEF\xBB\xBF/', '', $cabecera[0]);
            }
            $mapa = [];
            foreach ((array)$cabecera as $i => $col) {
                $clave = strtolower(trim((string)$col));
                $mapa[$clave] = $i;
            }
            $faltantes = array_diff($tipos[$tipo]['columnas'], array_keys($mapa));
            $requeridas = array_slice($tipos[$tipo]['columnas'], 0, $tipo === 'sectores' ? 1 : ($tipo === 'personal' ? 3 : 1));
            $faltantesReq = array_diff($requeridas, array_keys($mapa));

            if ($faltantesReq) {
                setFlash('danger', 'Faltan columnas obligatorias: ' . implode(', ', $faltantesReq) . '.');
            } else {
                $cuadrillasPorNombre = [];
                foreach ($db->query("SELECT id_cuadrilla, nombre FROM cuadrilla") as $c) {
                    $cuadrillasPorNombre[mb_strtolower($c['nombre'])] = (int)$c['id_cuadrilla'];
                }
                $sectoresPorNombre = [];
                foreach ($db->query("SELECT id_sector, nombre_sector FROM sector") as $s) {
                    $sectoresPorNombre[mb_strtolower($s['nombre_sector'])] = (int)$s['id_sector'];
                }

                $creados = 0; $actualizados = 0; $omitidos = 0; $errores = 0;
                $linea = 1;

                if (!$soloValidar) {
                    $db->beginTransaction();
                }

                while (($fila = fgetcsv($fh, 0, $delim)) !== false) {
                    $linea++;
                    if ($fila === [null] || (count($fila) === 1 && trim((string)$fila[0]) === '')) {
                        continue;
                    }
                    $valor = fn(string $col) => isset($mapa[$col], $fila[$mapa[$col]]) ? trim((string)$fila[$mapa[$col]]) : '';
                    $registro = ['linea' => $linea, 'ref' => '', 'estado' => '', 'mensaje' => ''];

                    try {
                        if ($tipo === 'sectores') {
                            $nombre = $valor('nombre_sector');
                            $descripcion = $valor('descripcion');
                            $registro['ref'] = $nombre;
                            if ($nombre === '' || mb_strlen($nombre) > 50) {
                                throw new RuntimeException('El nombre del sector es obligatorio (máx. 50).');
                            }
                            $clave = mb_strtolower($nombre);
                            if (isset($sectoresPorNombre[$clave])) {
                                if ($soloValidar) {
                                    $registro['estado'] = 'VALIDO'; $registro['mensaje'] = 'Ya existe; se actualizará la descripción.';
                                } else {
                                    $db->prepare("UPDATE sector SET descripcion = COALESCE(NULLIF(?, ''), descripcion) WHERE id_sector = ?")
                                       ->execute([$descripcion, $sectoresPorNombre[$clave]]);
                                    $registro['estado'] = 'ACTUALIZADO'; $actualizados++;
                                }
                            } elseif ($soloValidar) {
                                $registro['estado'] = 'VALIDO'; $registro['mensaje'] = 'Se creará.';
                            } else {
                                $db->prepare("INSERT INTO sector (nombre_sector, descripcion, estado) VALUES (?, ?, 'ACTIVO')")
                                   ->execute([$nombre, $descripcion !== '' ? $descripcion : null]);
                                $sectoresPorNombre[$clave] = (int)$db->lastInsertId();
                                $registro['estado'] = 'CREADO'; $creados++;
                            }
                        } elseif ($tipo === 'vias') {
                            $sector = $valor('sector');
                            $tipoVia = mb_strtoupper($valor('tipo_via'));
                            $nombre = $valor('nombre_via');
                            $prioridad = mb_strtoupper($valor('prioridad')) ?: 'NORMAL';
                            $viviendas = $valor('viviendas_aprox');
                            $registro['ref'] = $sector . ' / ' . $nombre;

                            if (!isset($sectoresPorNombre[mb_strtolower($sector)])) {
                                throw new RuntimeException('El sector "' . $sector . '" no existe.');
                            }
                            if (!in_array($tipoVia, ['CALLE', 'AVENIDA', 'JIRON', 'PASAJE', 'PROLONGACION', 'OTRO'], true)) {
                                throw new RuntimeException('Tipo de vía no válido: ' . $tipoVia . '.');
                            }
                            if ($nombre === '') {
                                throw new RuntimeException('El nombre de la vía es obligatorio.');
                            }
                            if (!in_array($prioridad, ['ALTA', 'NORMAL'], true)) {
                                throw new RuntimeException('Prioridad no válida (ALTA/NORMAL).');
                            }
                            if ($viviendas !== '' && (!ctype_digit($viviendas) || (int)$viviendas < 0)) {
                                throw new RuntimeException('Viviendas aproximadas debe ser un entero.');
                            }
                            $idSector = $sectoresPorNombre[mb_strtolower($sector)];
                            $stmt = $db->prepare("SELECT id_via FROM via WHERE id_sector = ? AND tipo_via = ? AND LOWER(nombre_via) = LOWER(?)");
                            $stmt->execute([$idSector, $tipoVia, $nombre]);
                            if ($stmt->fetchColumn()) {
                                $registro['estado'] = 'OMITIDO'; $registro['mensaje'] = 'La vía ya existe en ese sector.';
                                $omitidos++;
                            } elseif ($soloValidar) {
                                $registro['estado'] = 'VALIDO'; $registro['mensaje'] = 'Se creará.';
                            } else {
                                $db->prepare("INSERT INTO via (id_sector, tipo_via, nombre_via, prioridad, viviendas_aprox, estado) VALUES (?, ?, ?, ?, ?, 'ACTIVO')")
                                   ->execute([$idSector, $tipoVia, $nombre, $prioridad, $viviendas !== '' ? (int)$viviendas : null]);
                                $registro['estado'] = 'CREADO'; $creados++;
                            }
                        } elseif ($tipo === 'camiones') {
                            $placa = mb_strtoupper($valor('placa'));
                            $capacidad = (float)str_replace(',', '.', $valor('capacidad_litros'));
                            $registro['ref'] = $placa;
                            if ($placa === '' || mb_strlen($placa) > 10) {
                                throw new RuntimeException('La placa es obligatoria (máx. 10).');
                            }
                            if ($capacidad <= 0) {
                                throw new RuntimeException('La capacidad debe ser mayor a cero.');
                            }
                            $stmt = $db->prepare("SELECT id_camion FROM camion WHERE placa = ?");
                            $stmt->execute([$placa]);
                            $idCamion = $stmt->fetchColumn();
                            if ($idCamion) {
                                if ($soloValidar) {
                                    $registro['estado'] = 'VALIDO'; $registro['mensaje'] = 'Ya existe; se actualizará la capacidad.';
                                } else {
                                    $db->prepare("UPDATE camion SET capacidad_litros = ? WHERE id_camion = ?")->execute([$capacidad, $idCamion]);
                                    $registro['estado'] = 'ACTUALIZADO'; $actualizados++;
                                }
                            } elseif ($soloValidar) {
                                $registro['estado'] = 'VALIDO'; $registro['mensaje'] = 'Se creará como DISPONIBLE.';
                            } else {
                                $db->prepare("INSERT INTO camion (placa, capacidad_litros, estado) VALUES (?, ?, 'DISPONIBLE')")
                                   ->execute([$placa, $capacidad]);
                                $registro['estado'] = 'CREADO'; $creados++;
                            }
                        } else {
                            $dni = $valor('dni');
                            $nombres = $valor('nombres');
                            $apellidos = $valor('apellidos');
                            $telefono = preg_replace('/\D/', '', $valor('telefono'));
                            $cargo = mb_strtoupper($valor('cargo_habitual')) ?: 'AYUDANTE';
                            $cuadrilla = $valor('cuadrilla');
                            $registro['ref'] = $dni . ' ' . $nombres . ' ' . $apellidos;

                            if (!preg_match('/^\d{8}$/', $dni)) {
                                throw new RuntimeException('El DNI debe tener 8 dígitos.');
                            }
                            if ($nombres === '' || $apellidos === '') {
                                throw new RuntimeException('Nombres y apellidos son obligatorios.');
                            }
                            if ($telefono !== '' && !preg_match('/^\d{9}$/', $telefono)) {
                                throw new RuntimeException('El teléfono debe tener 9 dígitos.');
                            }
                            if (!array_key_exists($cargo, cargosPersonal())) {
                                throw new RuntimeException('Cargo no válido (' . implode('/', array_keys(cargosPersonal())) . ').');
                            }
                            if ($cuadrilla !== '' && !in_array($cargo, cargosCisterna(), true)) {
                                throw new RuntimeException('Solo choferes y ayudantes de cisterna se asignan a una cuadrilla.');
                            }
                            $idCuadrilla = null;
                            if ($cuadrilla !== '') {
                                $idCuadrilla = $cuadrillasPorNombre[mb_strtolower($cuadrilla)] ?? null;
                                if (!$idCuadrilla) {
                                    throw new RuntimeException('La cuadrilla "' . $cuadrilla . '" no existe.');
                                }
                            }

                            $stmt = $db->prepare("SELECT id_personal FROM personal_campo WHERE dni = ?");
                            $stmt->execute([$dni]);
                            $idPersonal = $stmt->fetchColumn();

                            if ($soloValidar) {
                                $registro['estado'] = 'VALIDO';
                                $registro['mensaje'] = $idPersonal ? 'Ya existe; se actualizarán sus datos.' : 'Se creará.';
                            } else {
                                if ($idPersonal) {
                                    $db->prepare("UPDATE personal_campo SET nombres = ?, apellidos = ?, telefono = ?, cargo_habitual = ? WHERE id_personal = ?")
                                       ->execute([$nombres, $apellidos, $telefono !== '' ? $telefono : null, $cargo, $idPersonal]);
                                    $registro['estado'] = 'ACTUALIZADO'; $actualizados++;
                                } else {
                                    $db->prepare("INSERT INTO personal_campo (dni, nombres, apellidos, telefono, cargo_habitual, estado) VALUES (?, ?, ?, ?, ?, 'ACTIVO')")
                                       ->execute([$dni, $nombres, $apellidos, $telefono !== '' ? $telefono : null, $cargo]);
                                    $idPersonal = (int)$db->lastInsertId();
                                    $registro['estado'] = 'CREADO'; $creados++;
                                }
                                if ($idCuadrilla) {
                                    $db->prepare("INSERT IGNORE INTO cuadrilla_miembro (id_cuadrilla, id_personal, cargo, es_responsable, es_suplente) VALUES (?, ?, ?, 0, 0)")
                                       ->execute([$idCuadrilla, (int)$idPersonal, $cargo]);
                                }
                            }
                        }
                    } catch (Throwable $e) {
                        $registro['estado'] = 'ERROR';
                        $registro['mensaje'] = $e->getMessage();
                        $errores++;
                    }
                    $reporte[] = $registro;
                }

                if (!$soloValidar) {
                    $db->commit();
                    auditLog('importacion', 0, 'INSERT', null, [
                        'tipo' => $tipo,
                        'archivo' => $_FILES['archivo']['name'],
                        'creados' => $creados,
                        'actualizados' => $actualizados,
                        'omitidos' => $omitidos,
                        'errores' => $errores,
                    ]);
                }

                $resumen = [
                    'tipo' => $tipos[$tipo]['titulo'],
                    'solo_validar' => $soloValidar,
                    'creados' => $creados,
                    'actualizados' => $actualizados,
                    'omitidos' => $omitidos,
                    'errores' => $errores,
                ];
            }
        }
        fclose($fh);
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-800">Importador de datos iniciales</h1>
    <p class="text-gray-500">Carga masiva del padrón desde CSV (RF-23): sectores, vías, camiones y personal de campo. Cada fila se valida y se reporta.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-8">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-5 border-b border-gray-100 bg-gray-50/50">
            <h2 class="font-bold text-gray-700"><i class="fa-solid fa-file-upload mr-2 text-blue-600"></i>Subir archivo</h2>
        </div>
        <form method="POST" enctype="multipart/form-data" class="p-5 space-y-4">
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Tipo de datos</label>
                <select name="tipo" required class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                    <?php foreach ($tipos as $clave => $t): ?>
                    <option value="<?php echo $clave; ?>"><?php echo $t['titulo']; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Archivo CSV</label>
                <input type="file" name="archivo" accept=".csv,text/csv" required
                       class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5 file:mr-3 file:py-1 file:px-3 file:rounded file:border-0 file:bg-blue-50 file:text-blue-700 file:text-xs file:font-bold">
                <p class="text-[11px] text-gray-400 mt-1">UTF-8, separador «;» o «,», máx. 2 MB.</p>
            </div>
            <label class="inline-flex items-center text-xs font-semibold text-gray-600 bg-gray-50 border border-gray-200 rounded-lg px-3 py-2.5 w-full">
                <input type="checkbox" name="solo_validar" value="1" class="mr-2">
                Solo validar (no guardar)
            </label>
            <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2.5 px-4 rounded-lg shadow-sm">
                <i class="fa-solid fa-play mr-2"></i> Procesar
            </button>
        </form>
    </div>

    <div class="lg:col-span-2 space-y-5">
        <?php foreach ($tipos as $clave => $t): ?>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <div class="flex items-center justify-between mb-2">
                <h3 class="font-bold text-gray-700 text-sm"><?php echo $t['titulo']; ?></h3>
                <a href="?plantilla=<?php echo $clave; ?>" class="text-xs font-bold text-blue-600 hover:underline"><i class="fa-solid fa-download mr-1"></i>Plantilla CSV</a>
            </div>
            <p class="text-xs text-gray-500 font-mono bg-gray-50 border border-gray-100 rounded p-2"><?php echo implode(';', $t['columnas']); ?></p>
            <p class="text-[11px] text-gray-400 mt-1">Ejemplo: <?php echo implode(' | ', $t['ejemplo']); ?></p>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php if ($resumen): ?>
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-8">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex flex-wrap items-center justify-between gap-3">
        <h2 class="font-bold text-gray-700"><i class="fa-solid fa-list-check mr-2 text-blue-600"></i>Reporte de importación · <?php echo sanitize($resumen['tipo']); ?><?php echo $resumen['solo_validar'] ? ' (solo validación)' : ''; ?></h2>
        <div class="flex flex-wrap gap-2 text-xs font-bold">
            <span class="bg-green-100 text-green-700 px-2.5 py-1 rounded-full"><?php echo $resumen['creados']; ?> creados</span>
            <span class="bg-blue-100 text-blue-700 px-2.5 py-1 rounded-full"><?php echo $resumen['actualizados']; ?> actualizados</span>
            <span class="bg-amber-100 text-amber-700 px-2.5 py-1 rounded-full"><?php echo $resumen['omitidos']; ?> omitidos</span>
            <span class="bg-red-100 text-red-700 px-2.5 py-1 rounded-full"><?php echo $resumen['errores']; ?> errores</span>
        </div>
    </div>
    <div class="overflow-x-auto max-h-96">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold sticky top-0">
                <tr>
                    <th class="px-5 py-3">Línea</th>
                    <th class="px-5 py-3">Registro</th>
                    <th class="px-5 py-3">Resultado</th>
                    <th class="px-5 py-3">Detalle</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($reporte as $r): ?>
                <tr class="hover:bg-gray-50/60">
                    <td class="px-5 py-2.5 text-gray-400 font-mono text-xs"><?php echo (int)$r['linea']; ?></td>
                    <td class="px-5 py-2.5 text-gray-700"><?php echo sanitize($r['ref']); ?></td>
                    <td class="px-5 py-2.5">
                        <?php
                        $clases = [
                            'CREADO' => 'bg-green-100 text-green-700',
                            'ACTUALIZADO' => 'bg-blue-100 text-blue-700',
                            'OMITIDO' => 'bg-amber-100 text-amber-700',
                            'VALIDO' => 'bg-emerald-100 text-emerald-700',
                            'ERROR' => 'bg-red-100 text-red-700',
                        ];
                        ?>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold <?php echo $clases[$r['estado']] ?? 'bg-gray-100 text-gray-600'; ?>"><?php echo $r['estado']; ?></span>
                    </td>
                    <td class="px-5 py-2.5 text-gray-600 text-xs"><?php echo sanitize($r['mensaje']); ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$reporte): ?>
                <tr><td colspan="4" class="px-5 py-8 text-center text-gray-400 italic">El archivo no tenía filas de datos.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<div class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-sm text-amber-800">
    <i class="fa-solid fa-circle-info mr-2"></i>
    La importación no modifica programaciones ni viajes. Las vías repetidas se omiten; sectores, camiones y personal se actualizan por su clave natural.
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
