<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Administrador', 'Operador', 'Consulta']);
require_once __DIR__ . '/../../includes/header.php';
$db = getDB();

$fechaDesde = sanitize($_GET['desde'] ?? '');
$fechaHasta = sanitize($_GET['hasta'] ?? '');
$sectorFilter = (int)($_GET['sector'] ?? 0);

$condBase = [];
$paramsBase = [];
if ($fechaDesde !== '') { $condBase[] = "p.fecha_programacion >= ?"; $paramsBase[] = $fechaDesde; }
if ($fechaHasta !== '') { $condBase[] = "p.fecha_programacion <= ?"; $paramsBase[] = $fechaHasta; }

// Filtro por vía programada (sector resuelto vía programacion_via → via)
$condVias = $condBase;
$paramsVias = $paramsBase;
if ($sectorFilter > 0) {
    $condVias[] = "vi.id_sector = ?";
    $paramsVias[] = $sectorFilter;
}
$whereVias = $condVias ? 'WHERE ' . implode(' AND ', $condVias) : '';

// Filtro por viaje (sector legacy en programacion o resuelto por sus vías)
$condViajes = $condBase;
$paramsViajes = $paramsBase;
if ($sectorFilter > 0) {
    $condViajes[] = "(p.id_sector = ? OR EXISTS (
        SELECT 1 FROM programacion_via pv2
        JOIN via vi2 ON vi2.id_via = pv2.id_via
        WHERE pv2.id_programacion = p.id_programacion AND vi2.id_sector = ?
    ))";
    $paramsViajes[] = $sectorFilter;
    $paramsViajes[] = $sectorFilter;
}
$whereViajes = $condViajes ? 'WHERE ' . implode(' AND ', $condViajes) : '';

// ---- Vías programadas por cada dimensión ----
$stmt = $db->prepare("
    SELECT vi.id_sector, p.id_cuadrilla, p.id_camion,
           COUNT(DISTINCT pv.id_programacion_via) AS vias_prog
    FROM programacion_via pv
    JOIN via vi ON vi.id_via = pv.id_via
    JOIN programacion p ON p.id_programacion = pv.id_programacion
    $whereVias
    GROUP BY vi.id_sector, p.id_cuadrilla, p.id_camion
");
$stmt->execute($paramsVias);
$viasProg = ['sector' => [], 'cuadrilla' => [], 'camion' => []];
foreach ($stmt as $r) {
    $claves = ['sector' => (int)$r['id_sector'], 'cuadrilla' => (int)$r['id_cuadrilla'], 'camion' => (int)$r['id_camion']];
    foreach ($claves as $tipo => $key) {
        $viasProg[$tipo][$key] = ($viasProg[$tipo][$key] ?? 0) + (int)$r['vias_prog'];
    }
}

// ---- Última atención registrada por vía (estado vigente) ----
$stmt = $db->prepare("
    SELECT vi.id_sector, p.id_cuadrilla, p.id_camion,
           a.estado, a.fuera_de_horario, a.hora_inicio_real, a.hora_fin
    FROM atencion_via a
    JOIN (SELECT id_programacion_via, MAX(id_atencion) AS mid
          FROM atencion_via GROUP BY id_programacion_via) ult ON ult.mid = a.id_atencion
    JOIN programacion_via pv ON pv.id_programacion_via = a.id_programacion_via
    JOIN via vi ON vi.id_via = pv.id_via
    JOIN programacion p ON p.id_programacion = pv.id_programacion
    $whereVias
");
$stmt->execute($paramsVias);
$stats = ['sector' => [], 'cuadrilla' => [], 'camion' => []];
$inicial = ['completas' => 0, 'parciales' => 0, 'fuera' => 0, 'tiempos' => []];
foreach ($stmt as $r) {
    $durMin = null;
    if ($r['estado'] === 'COMPLETA' && $r['hora_inicio_real'] && $r['hora_fin']) {
        $durMin = (strtotime($r['hora_fin']) - strtotime($r['hora_inicio_real'])) / 60;
    }
    $claves = ['sector' => (int)$r['id_sector'], 'cuadrilla' => (int)$r['id_cuadrilla'], 'camion' => (int)$r['id_camion']];
    foreach ($claves as $tipo => $key) {
        if (!isset($stats[$tipo][$key])) { $stats[$tipo][$key] = $inicial; }
        if ($r['estado'] === 'COMPLETA') {
            $stats[$tipo][$key]['completas']++;
            if ($durMin !== null) { $stats[$tipo][$key]['tiempos'][] = $durMin; }
        } elseif (in_array($r['estado'], ['PARCIAL', 'SIN_CIERRE'], true)) {
            $stats[$tipo][$key]['parciales']++;
        }
        if ((int)$r['fuera_de_horario'] === 1) { $stats[$tipo][$key]['fuera']++; }
    }
}

// ---- Volumen entregado por vía (todas las atenciones) ----
$stmt = $db->prepare("
    SELECT vi.id_sector, p.id_cuadrilla, p.id_camion,
           COALESCE(SUM(a.volumen_entregado), 0) AS volumen
    FROM atencion_via a
    JOIN programacion_via pv ON pv.id_programacion_via = a.id_programacion_via
    JOIN via vi ON vi.id_via = pv.id_via
    JOIN programacion p ON p.id_programacion = pv.id_programacion
    $whereVias
    GROUP BY vi.id_sector, p.id_cuadrilla, p.id_camion
");
$stmt->execute($paramsVias);
$volumen = ['sector' => [], 'cuadrilla' => [], 'camion' => []];
foreach ($stmt as $r) {
    $claves = ['sector' => (int)$r['id_sector'], 'cuadrilla' => (int)$r['id_cuadrilla'], 'camion' => (int)$r['id_camion']];
    foreach ($claves as $tipo => $key) {
        $volumen[$tipo][$key] = ($volumen[$tipo][$key] ?? 0) + (float)$r['volumen'];
    }
}

// ---- Cargas (viajes) por cuadrilla y camión ----
$stmt = $db->prepare("
    SELECT p.id_cuadrilla, p.id_camion,
           COUNT(v.id_viaje) AS cargas,
           COALESCE(SUM(v.volumen_cargado), 0) AS cargado,
           COALESCE(SUM(v.volumen_entregado), 0) AS entregado
    FROM programacion p
    JOIN viaje v ON v.id_programacion = p.id_programacion
    $whereViajes
    GROUP BY p.id_cuadrilla, p.id_camion
");
$stmt->execute($paramsViajes);
$cargas = ['cuadrilla' => [], 'camion' => []];
$totalCargas = 0;
$totalCargado = 0.0;
$totalEntregado = 0.0;
foreach ($stmt as $r) {
    $claves = ['cuadrilla' => (int)$r['id_cuadrilla'], 'camion' => (int)$r['id_camion']];
    foreach ($claves as $tipo => $key) {
        if (!isset($cargas[$tipo][$key])) { $cargas[$tipo][$key] = ['cargas' => 0, 'cargado' => 0.0, 'entregado' => 0.0]; }
        $cargas[$tipo][$key]['cargas'] += (int)$r['cargas'];
        $cargas[$tipo][$key]['cargado'] += (float)$r['cargado'];
        $cargas[$tipo][$key]['entregado'] += (float)$r['entregado'];
    }
    $totalCargas += (int)$r['cargas'];
    $totalCargado += (float)$r['cargado'];
    $totalEntregado += (float)$r['entregado'];
}

$totalViasProg = array_sum($viasProg['sector']);
$totalCompletas = 0;
foreach ($stats['sector'] as $s) { $totalCompletas += $s['completas']; }
$pctVias = $totalViasProg > 0 ? round(($totalCompletas / $totalViasProg) * 100, 1) : 0;

// ---- Reclamos por estado ----
$sqlReclamos = "SELECT r.estado, COUNT(*) AS total
    FROM reclamo r
    JOIN via vi ON r.id_via = vi.id_via
    WHERE r.id_reclamo_original IS NULL";
$paramsReclamos = [];
if ($fechaDesde !== '') { $sqlReclamos .= " AND DATE(r.fecha_reclamo) >= ?"; $paramsReclamos[] = $fechaDesde; }
if ($fechaHasta !== '') { $sqlReclamos .= " AND DATE(r.fecha_reclamo) <= ?"; $paramsReclamos[] = $fechaHasta; }
if ($sectorFilter > 0) { $sqlReclamos .= " AND vi.id_sector = ?"; $paramsReclamos[] = $sectorFilter; }
$sqlReclamos .= " GROUP BY r.estado ORDER BY r.estado";
$stmt = $db->prepare($sqlReclamos);
$stmt->execute($paramsReclamos);
$reporteReclamos = $stmt->fetchAll();

$totalReclamos = 0;
foreach ($reporteReclamos as $r) { $totalReclamos += (int)$r['total']; }

$sectores = $db->query("SELECT id_sector, nombre_sector FROM sector WHERE estado = 'ACTIVO' ORDER BY nombre_sector")->fetchAll();
$camiones = $db->query("SELECT id_camion, placa, capacidad_litros FROM camion ORDER BY placa")->fetchAll();
$cuadrillas = $db->query("SELECT id_cuadrilla, nombre FROM cuadrilla ORDER BY nombre")->fetchAll();

$fmtPct = fn($completas, $total) => $total > 0 ? round(($completas / $total) * 100, 1) : 0.0;
$badgePct = fn($pct) => $pct >= 80 ? 'bg-green-100 text-green-700' : ($pct >= 50 ? 'bg-yellow-100 text-yellow-700' : 'bg-red-100 text-red-700');
$tiempoProm = function (array $st) {
    if (empty($st['tiempos'])) { return null; }
    return round(array_sum($st['tiempos']) / count($st['tiempos']), 1);
};
$statsVacio = $inicial;
?>

<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Reportes Gerenciales</h1>
        <p class="text-gray-500">Indicadores operativos por sector, cuadrilla y camión cisterna.</p>
    </div>
    <button type="button" onclick="window.print()" class="bg-gray-100 hover:bg-gray-200 text-gray-600 px-4 py-2 rounded-lg font-bold text-sm transition-colors flex items-center self-start md:self-auto">
        <i class="fa-solid fa-print mr-2"></i> Imprimir
    </button>
</div>

<div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100 mb-8">
    <form method="GET" class="flex flex-wrap items-end gap-4">
        <div>
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Desde</label>
            <input type="date" name="desde" value="<?php echo sanitize($fechaDesde); ?>" class="bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2">
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Hasta</label>
            <input type="date" name="hasta" value="<?php echo sanitize($fechaHasta); ?>" class="bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2">
        </div>
        <div class="min-w-[220px]">
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Sector</label>
            <select name="sector" class="bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2">
                <option value="0">Todos los sectores</option>
                <?php foreach ($sectores as $s): ?>
                <option value="<?php echo $s['id_sector']; ?>" <?php echo $sectorFilter == $s['id_sector'] ? 'selected' : ''; ?>><?php echo sanitize($s['nombre_sector']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2 px-4 rounded-lg transition-colors shadow-sm">
                <i class="fa-solid fa-filter mr-2"></i> Filtrar
            </button>
            <a href="<?php echo BASE_URL; ?>/modules/reportes/index.php" class="bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-bold py-2 px-4 rounded-lg transition-colors">
                <i class="fa-solid fa-rotate-right mr-2"></i> Limpiar
            </a>
        </div>
    </form>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <div class="kpi-card">
        <div class="kpi-icon"><i class="fa-solid fa-truck-fast"></i></div>
        <div>
            <p class="kpi-label">Cargas registradas</p>
            <p class="kpi-value"><?php echo $totalCargas; ?></p>
            <p class="kpi-note">Viajes del periodo</p>
        </div>
    </div>

    <div class="kpi-card">
        <div class="kpi-icon"><i class="fa-solid fa-water"></i></div>
        <div>
            <p class="kpi-label">Litros cargados</p>
            <p class="kpi-value"><?php echo number_format($totalCargado, 0, '.', ','); ?></p>
            <p class="kpi-note">Volumen despachado</p>
        </div>
    </div>

    <div class="kpi-card kpi-green">
        <div class="kpi-icon"><i class="fa-solid fa-droplet"></i></div>
        <div>
            <p class="kpi-label">Litros entregados</p>
            <p class="kpi-value"><?php echo number_format($totalEntregado, 0, '.', ','); ?></p>
            <p class="kpi-note">Volumen en vías</p>
        </div>
    </div>

    <div class="kpi-card kpi-gold">
        <div class="kpi-icon"><i class="fa-solid fa-circle-check"></i></div>
        <div>
            <p class="kpi-label">Vías completas</p>
            <p class="kpi-value"><?php echo $pctVias; ?>%</p>
            <p class="kpi-note"><?php echo $totalCompletas; ?> de <?php echo $totalViasProg; ?> programadas</p>
        </div>
    </div>
</div>

<!-- Reporte por sector -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-8">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between">
        <h2 class="font-bold text-gray-700 flex items-center">
            <i class="fa-solid fa-map-location-dot mr-2 text-blue-600"></i> Cumplimiento por Sector
        </h2>
        <span class="text-xs font-semibold text-gray-400 uppercase"><?php echo count($sectores); ?> sectores</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold">
                <tr>
                    <th class="px-6 py-3">Sector</th>
                    <th class="px-6 py-3 text-center">Vías Progr.</th>
                    <th class="px-6 py-3 text-center">Completas</th>
                    <th class="px-6 py-3 text-center">Parciales</th>
                    <th class="px-6 py-3 text-center">% Cumpl.</th>
                    <th class="px-6 py-3 text-center">Fuera Horario</th>
                    <th class="px-6 py-3 text-right">Volumen (L)</th>
                    <th class="px-6 py-3 text-right">Tiempo Prom. (min)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($sectores)): ?>
                <tr><td colspan="8" class="px-6 py-8 text-center text-gray-400 italic">No hay sectores activos.</td></tr>
                <?php endif; ?>
                <?php foreach ($sectores as $s):
                    $idS = (int)$s['id_sector'];
                    $st = $stats['sector'][$idS] ?? $statsVacio;
                    $vp = $viasProg['sector'][$idS] ?? 0;
                    $pct = $fmtPct($st['completas'], $vp);
                    $tProm = $tiempoProm($st);
                ?>
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-6 py-4 font-semibold text-gray-800"><?php echo sanitize($s['nombre_sector']); ?></td>
                    <td class="px-6 py-4 text-center text-gray-700"><?php echo $vp; ?></td>
                    <td class="px-6 py-4 text-center text-green-700 font-semibold"><?php echo $st['completas']; ?></td>
                    <td class="px-6 py-4 text-center text-yellow-700"><?php echo $st['parciales']; ?></td>
                    <td class="px-6 py-4 text-center">
                        <span class="px-2 py-1 rounded-full text-xs font-bold <?php echo $badgePct($pct); ?>"><?php echo $pct; ?>%</span>
                    </td>
                    <td class="px-6 py-4 text-center text-gray-700"><?php echo $st['fuera']; ?></td>
                    <td class="px-6 py-4 text-right font-medium text-gray-700"><?php echo number_format($volumen['sector'][$idS] ?? 0, 0, '.', ','); ?></td>
                    <td class="px-6 py-4 text-right text-gray-500"><?php echo $tProm !== null ? $tProm : '—'; ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Reporte por cuadrilla -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-8">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between">
        <h2 class="font-bold text-gray-700 flex items-center">
            <i class="fa-solid fa-people-group mr-2 text-blue-600"></i> Desempeño por Cuadrilla
        </h2>
        <span class="text-xs font-semibold text-gray-400 uppercase"><?php echo count($cuadrillas); ?> cuadrillas</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold">
                <tr>
                    <th class="px-6 py-3">Cuadrilla</th>
                    <th class="px-6 py-3 text-center">Cargas</th>
                    <th class="px-6 py-3 text-center">Vías Progr.</th>
                    <th class="px-6 py-3 text-center">Completas</th>
                    <th class="px-6 py-3 text-center">% Cumpl.</th>
                    <th class="px-6 py-3 text-right">Litros Cargados</th>
                    <th class="px-6 py-3 text-right">Litros Entregados</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($cuadrillas)): ?>
                <tr><td colspan="7" class="px-6 py-8 text-center text-gray-400 italic">No hay cuadrillas registradas.</td></tr>
                <?php endif; ?>
                <?php foreach ($cuadrillas as $c):
                    $idC = (int)$c['id_cuadrilla'];
                    $st = $stats['cuadrilla'][$idC] ?? $statsVacio;
                    $vp = $viasProg['cuadrilla'][$idC] ?? 0;
                    $car = $cargas['cuadrilla'][$idC] ?? ['cargas' => 0, 'cargado' => 0, 'entregado' => 0];
                    $pct = $fmtPct($st['completas'], $vp);
                ?>
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-6 py-4 font-semibold text-gray-800"><?php echo sanitize($c['nombre']); ?></td>
                    <td class="px-6 py-4 text-center text-gray-700"><?php echo $car['cargas']; ?></td>
                    <td class="px-6 py-4 text-center text-gray-700"><?php echo $vp; ?></td>
                    <td class="px-6 py-4 text-center text-green-700 font-semibold"><?php echo $st['completas']; ?></td>
                    <td class="px-6 py-4 text-center">
                        <span class="px-2 py-1 rounded-full text-xs font-bold <?php echo $badgePct($pct); ?>"><?php echo $pct; ?>%</span>
                    </td>
                    <td class="px-6 py-4 text-right text-gray-700"><?php echo number_format($car['cargado'], 0, '.', ','); ?></td>
                    <td class="px-6 py-4 text-right font-medium text-gray-700"><?php echo number_format($car['entregado'], 0, '.', ','); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Reporte por camión -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-8">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between">
        <h2 class="font-bold text-gray-700 flex items-center">
            <i class="fa-solid fa-truck-moving mr-2 text-blue-600"></i> Reporte por Camión Cisterna
        </h2>
        <span class="text-xs font-semibold text-gray-400 uppercase"><?php echo count($camiones); ?> unidades</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold">
                <tr>
                    <th class="px-6 py-3">Placa</th>
                    <th class="px-6 py-3 text-right">Capacidad (L)</th>
                    <th class="px-6 py-3 text-center">Cargas</th>
                    <th class="px-6 py-3 text-center">Vías Progr.</th>
                    <th class="px-6 py-3 text-center">Completas</th>
                    <th class="px-6 py-3 text-center">% Cumpl.</th>
                    <th class="px-6 py-3 text-right">Cargado (L)</th>
                    <th class="px-6 py-3 text-right">Entregado (L)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($camiones)): ?>
                <tr><td colspan="8" class="px-6 py-8 text-center text-gray-400 italic">No hay camiones registrados.</td></tr>
                <?php endif; ?>
                <?php foreach ($camiones as $c):
                    $idCam = (int)$c['id_camion'];
                    $st = $stats['camion'][$idCam] ?? $statsVacio;
                    $vp = $viasProg['camion'][$idCam] ?? 0;
                    $car = $cargas['camion'][$idCam] ?? ['cargas' => 0, 'cargado' => 0, 'entregado' => 0];
                    $pct = $fmtPct($st['completas'], $vp);
                ?>
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-6 py-4 font-semibold text-gray-800 font-mono"><?php echo sanitize($c['placa']); ?></td>
                    <td class="px-6 py-4 text-right text-gray-700"><?php echo number_format((float)$c['capacidad_litros'], 0, '.', ','); ?></td>
                    <td class="px-6 py-4 text-center text-gray-700"><?php echo $car['cargas']; ?></td>
                    <td class="px-6 py-4 text-center text-gray-700"><?php echo $vp; ?></td>
                    <td class="px-6 py-4 text-center text-green-700 font-semibold"><?php echo $st['completas']; ?></td>
                    <td class="px-6 py-4 text-center">
                        <span class="px-2 py-1 rounded-full text-xs font-bold <?php echo $badgePct($pct); ?>"><?php echo $pct; ?>%</span>
                    </td>
                    <td class="px-6 py-4 text-right text-gray-700"><?php echo number_format($car['cargado'], 0, '.', ','); ?></td>
                    <td class="px-6 py-4 text-right font-medium text-gray-700"><?php echo number_format($car['entregado'], 0, '.', ','); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Reporte de reclamos -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between">
        <h2 class="font-bold text-gray-700 flex items-center">
            <i class="fa-solid fa-circle-exclamation mr-2 text-red-600"></i> Reporte de Reclamos por Estado
        </h2>
        <span class="text-xs font-semibold text-gray-400 uppercase"><?php echo $totalReclamos; ?> reclamos</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold">
                <tr>
                    <th class="px-6 py-3">Estado</th>
                    <th class="px-6 py-3 text-center">Total</th>
                    <th class="px-6 py-3 text-right">% del Total</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($reporteReclamos)): ?>
                <tr><td colspan="3" class="px-6 py-8 text-center text-gray-400 italic">No hay datos para los filtros seleccionados.</td></tr>
                <?php endif; ?>
                <?php foreach ($reporteReclamos as $r): ?>
                <?php
                $badge = match($r['estado']) {
                    'PENDIENTE' => 'bg-red-100 text-red-700',
                    'EN_PROCESO' => 'bg-yellow-100 text-yellow-700',
                    'ATENDIDO' => 'bg-blue-100 text-blue-700',
                    'CERRADO' => 'bg-green-100 text-green-700',
                    'RECHAZADO' => 'bg-red-100 text-red-700',
                    'DERIVADO' => 'bg-purple-100 text-purple-700',
                    default => 'bg-gray-100 text-gray-700'
                };
                $pct = $totalReclamos > 0 ? round(($r['total'] / $totalReclamos) * 100, 1) : 0;
                ?>
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-6 py-4">
                        <span class="px-2 py-1 rounded-full text-xs font-bold <?php echo $badge; ?>"><?php echo sanitize(estadoReclamoEtiqueta($r['estado'])); ?></span>
                    </td>
                    <td class="px-6 py-4 text-center font-semibold text-gray-800"><?php echo (int)$r['total']; ?></td>
                    <td class="px-6 py-4 text-right text-gray-500"><?php echo $pct; ?>%</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
