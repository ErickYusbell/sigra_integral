<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/sistema.php';
require_once __DIR__ . '/../../includes/dw.php';
requireLogin();
requireRole(['Administrador', 'Operador', 'Consulta']);

$db = getDB();
$dw = getDW();
$esAdmin = $_SESSION['user_role'] === 'Administrador';
$etlMensaje = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $esAdmin && ($_POST['accion'] ?? '') === 'etl') {
    try {
        $resumen = dwEjecutarETL($db);
        setFlash('success', 'Data mart sincronizado: ' . $resumen['atenciones'] . ' atenciones y ' . $resumen['reclamos'] . ' reclamos.');
    } catch (Throwable $e) {
        setFlash('danger', 'No se pudo sincronizar el data mart: ' . $e->getMessage());
    }
    header('Location: ' . BASE_URL . '/modules/indicadores/index.php');
    exit;
}

$desde = trim($_GET['desde'] ?? '');
$hasta = trim($_GET['hasta'] ?? '');
$fechaOk = fn($f) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $f) === 1;
if (!$fechaOk($desde)) { $desde = date('Y-m-d', strtotime('-30 days')); }
if (!$fechaOk($hasta)) { $hasta = date('Y-m-d'); }
if ($desde > $hasta) { [$desde, $hasta] = [$hasta, $desde]; }

// Primer acceso del día: el data mart puede estar vacío aunque existan atenciones
try {
    $hayHechos = (int)$dw->query("SELECT COUNT(*) FROM fact_atencion_via")->fetchColumn();
    $hayOperacion = (int)$db->query("SELECT COUNT(*) FROM atencion_via")->fetchColumn();
    if ($hayHechos === 0 && $hayOperacion > 0) {
        $r = dwEjecutarETL($db);
        $etlMensaje = 'Data mart inicializado con ' . $r['atenciones'] . ' atenciones.';
    }
} catch (Throwable $e) {
    $etlMensaje = 'Data mart no disponible: ' . $e->getMessage();
}

$stmt = $dw->prepare("
    SELECT COUNT(*) AS total,
           COALESCE(SUM(f.fuera_de_horario = 0), 0) AS puntuales,
           COALESCE(SUM(f.estado = 'COMPLETA'), 0) AS completas,
           COALESCE(SUM(f.estado IN ('PARCIAL','SIN_CIERRE')), 0) AS pendientes,
           COALESCE(SUM(f.volumen_entregado), 0) AS volumen
    FROM fact_atencion_via f
    JOIN dim_tiempo t ON t.id_tiempo = f.id_tiempo
    WHERE t.fecha BETWEEN ? AND ?
");
$stmt->execute([$desde, $hasta]);
$kpiAtenciones = $stmt->fetch();

$stmt = $dw->prepare("
    SELECT COUNT(*) AS total,
           COALESCE(SUM(f.estado = 'CERRADO'), 0) AS cerrados,
           COALESCE(SUM(f.es_duplicado = 1), 0) AS duplicados,
           AVG(f.dias_de_respuesta) AS días_respuesta
    FROM fact_reclamo f
    JOIN dim_tiempo t ON t.id_tiempo = f.id_tiempo
    WHERE t.fecha BETWEEN ? AND ?
");
$stmt->execute([$desde, $hasta]);
$kpiReclamos = $stmt->fetch();

$totalAtenciones = (int)$kpiAtenciones['total'];
$pctPuntual = $totalAtenciones > 0 ? round(((int)$kpiAtenciones['puntuales'] / $totalAtenciones) * 100, 1) : 0;
$pctCompletas = $totalAtenciones > 0 ? round(((int)$kpiAtenciones['completas'] / $totalAtenciones) * 100, 1) : 0;
$totalReclamos = (int)$kpiReclamos['total'];
$pctCerrados = $totalReclamos > 0 ? round(((int)$kpiReclamos['cerrados'] / $totalReclamos) * 100, 1) : 0;
$díasRespuesta = $kpiReclamos['días_respuesta'] !== null ? round((float)$kpiReclamos['días_respuesta'], 1) : null;

$stmt = $db->prepare("
    SELECT AVG(viajes) AS promedio
    FROM (
        SELECT COUNT(v.id_viaje) AS viajes
        FROM programacion p
        LEFT JOIN viaje v ON v.id_programacion = p.id_programacion
        WHERE p.fecha_programacion BETWEEN ? AND ? AND p.estado <> 'CANCELADA'
        GROUP BY p.id_programacion
    ) x
");
$stmt->execute([$desde, $hasta]);
$promedioRecargas = $stmt->fetchColumn();

$stmt = $dw->prepare("
    SELECT s.id_sector, s.nombre_sector,
           COUNT(f.id_atencion) AS atenciones,
           COALESCE(SUM(f.estado = 'COMPLETA'), 0) AS completas,
           COALESCE(SUM(f.volumen_entregado), 0) AS volumen
    FROM fact_atencion_via f
    JOIN dim_tiempo t ON t.id_tiempo = f.id_tiempo
    JOIN dim_sector s ON s.id_sector = f.id_sector
    WHERE t.fecha BETWEEN ? AND ?
    GROUP BY s.id_sector, s.nombre_sector
    ORDER BY volumen DESC
");
$stmt->execute([$desde, $hasta]);
$porSector = $stmt->fetchAll();

$stmt = $dw->prepare("
    SELECT c.id_camion, c.placa,
           COUNT(f.id_atencion) AS atenciones,
           COALESCE(SUM(f.volumen_entregado), 0) AS volumen
    FROM fact_atencion_via f
    JOIN dim_tiempo t ON t.id_tiempo = f.id_tiempo
    LEFT JOIN dim_camion c ON c.id_camion = f.id_camion
    WHERE t.fecha BETWEEN ? AND ?
    GROUP BY c.id_camion, c.placa
    ORDER BY volumen DESC
    LIMIT 10
");
$stmt->execute([$desde, $hasta]);
$porCamion = $stmt->fetchAll();

$díasSinAtencion = (int)param('dias_sin_atencion_alerta', 7);
$limiteAtencion = date('Y-m-d', strtotime($hasta . ' -' . $díasSinAtencion . ' days'));
$stmt = $dw->prepare("
    SELECT s.id_sector, s.nombre_sector, MAX(t.fecha) AS ultima
    FROM dim_sector s
    LEFT JOIN dim_via v ON v.id_sector = s.id_sector
    LEFT JOIN fact_atencion_via f ON f.id_via = v.id_via
    LEFT JOIN dim_tiempo t ON t.id_tiempo = f.id_tiempo AND t.fecha BETWEEN ? AND ?
    GROUP BY s.id_sector, s.nombre_sector
    HAVING MAX(t.fecha) IS NULL OR MAX(t.fecha) < ?
    ORDER BY MAX(t.fecha) IS NULL DESC, MAX(t.fecha)
");
$stmt->execute([$desde, $hasta, $limiteAtencion]);
$sectoresSinAtencion = $stmt->fetchAll();

$stmt = $dw->prepare("
    SELECT COALESCE(tr.nombre, 'Sin tipo') AS tipo, COUNT(*) AS total
    FROM fact_reclamo f
    JOIN dim_tiempo t ON t.id_tiempo = f.id_tiempo
    LEFT JOIN dim_tipo_reclamo tr ON tr.id_tipo = f.id_tipo
    WHERE t.fecha BETWEEN ? AND ? AND f.es_duplicado = 0
    GROUP BY tr.nombre
    ORDER BY total DESC
    LIMIT 8
");
$stmt->execute([$desde, $hasta]);
$reclamosPorTipo = $stmt->fetchAll();

$stmt = $db->prepare("
    SELECT a.motivo_parcial, COUNT(*) AS total
    FROM atencion_via a
    JOIN viaje v ON v.id_viaje = a.id_viaje
    JOIN programacion p ON p.id_programacion = v.id_programacion
    WHERE p.fecha_programacion BETWEEN ? AND ? AND a.estado = 'PARCIAL'
    GROUP BY a.motivo_parcial
    ORDER BY total DESC
");
$stmt->execute([$desde, $hasta]);
$parcialesPorMotivo = $stmt->fetchAll();

$maxVolumenSector = 0.0;
foreach ($porSector as $s) { $maxVolumenSector = max($maxVolumenSector, (float)$s['volumen']); }
$maxVolumenCamion = 0.0;
foreach ($porCamion as $c) { $maxVolumenCamion = max($maxVolumenCamion, (float)$c['volumen']); }

$etiquetasMotivo = ['SIN_AGUA' => 'Sin agua', 'AVERIA' => 'Avería', 'OTRO' => 'Otro'];

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Indicadores</h1>
        <p class="text-gray-500">Puntualidad, cobertura, equidad y reclamos desde el data mart <span class="font-mono text-xs bg-gray-100 px-1.5 py-0.5 rounded">sigra_dw</span>.</p>
    </div>
    <div class="flex flex-wrap items-end gap-3">
        <form method="GET" class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 flex flex-wrap items-end gap-3">
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Desde</label>
                <input type="date" name="desde" value="<?php echo sanitize($desde); ?>" class="bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Hasta</label>
                <input type="date" name="hasta" value="<?php echo sanitize($hasta); ?>" class="bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2">
            </div>
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2 px-4 rounded-lg"><i class="fa-solid fa-filter mr-1"></i> Aplicar</button>
            <a href="<?php echo BASE_URL; ?>/modules/indicadores/export.php?desde=<?php echo urlencode($desde); ?>&hasta=<?php echo urlencode($hasta); ?>"
               class="bg-green-600 hover:bg-green-700 text-white text-sm font-bold py-2 px-4 rounded-lg"><i class="fa-solid fa-file-csv mr-1"></i> CSV</a>
        </form>
        <?php if ($esAdmin): ?>
        <form method="POST" class="bg-white p-4 rounded-xl shadow-sm border border-gray-100">
            <input type="hidden" name="accion" value="etl">
            <button type="submit" class="bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-bold py-2 px-4 rounded-lg" title="Sincronizar el data mart ahora">
                <i class="fa-solid fa-rotate mr-1"></i> ETL
            </button>
        </form>
        <?php endif; ?>
    </div>
</div>

<?php if ($etlMensaje): ?>
<div class="mb-6 bg-blue-50 border border-blue-100 text-blue-800 rounded-xl p-4 text-sm flex items-start gap-3">
    <i class="fa-solid fa-database mt-0.5"></i><span><?php echo sanitize($etlMensaje); ?></span>
</div>
<?php endif; ?>

<div class="grid grid-cols-1 md:grid-cols-3 xl:grid-cols-6 gap-5 mb-8">
    <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
        <p class="text-xs font-semibold text-gray-400 uppercase">Puntualidad</p>
        <p class="text-2xl font-bold <?php echo $pctPuntual >= 80 ? 'text-green-600' : ($pctPuntual >= 60 ? 'text-amber-600' : 'text-red-600'); ?> mt-1"><?php echo $pctPuntual; ?>%</p>
        <p class="text-[11px] text-gray-400 mt-1"><?php echo (int)$kpiAtenciones['puntuales']; ?> de <?php echo $totalAtenciones; ?> atenciones</p>
    </div>
    <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
        <p class="text-xs font-semibold text-gray-400 uppercase">Cobertura completa</p>
        <p class="text-2xl font-bold <?php echo $pctCompletas >= 80 ? 'text-green-600' : ($pctCompletas >= 60 ? 'text-amber-600' : 'text-red-600'); ?> mt-1"><?php echo $pctCompletas; ?>%</p>
        <p class="text-[11px] text-gray-400 mt-1"><?php echo (int)$kpiAtenciones['completas']; ?> vías completas</p>
    </div>
    <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
        <p class="text-xs font-semibold text-gray-400 uppercase">Volumen entregado</p>
        <p class="text-2xl font-bold text-gray-800 mt-1"><?php echo number_format((float)$kpiAtenciones['volumen'], 0, '.', ','); ?> L</p>
        <p class="text-[11px] text-gray-400 mt-1">Periodo seleccionado</p>
    </div>
    <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
        <p class="text-xs font-semibold text-gray-400 uppercase">Recargas por jornada</p>
        <p class="text-2xl font-bold text-gray-800 mt-1"><?php echo $promedioRecargas !== false && $promedioRecargas !== null ? number_format((float)$promedioRecargas, 1, '.', ',') : '—'; ?></p>
        <p class="text-[11px] text-gray-400 mt-1">Promedio de viajes por programación</p>
    </div>
    <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
        <p class="text-xs font-semibold text-gray-400 uppercase">Reclamos cerrados</p>
        <p class="text-2xl font-bold text-gray-800 mt-1"><?php echo $pctCerrados; ?>%</p>
        <p class="text-[11px] text-gray-400 mt-1"><?php echo (int)$kpiReclamos['cerrados']; ?> de <?php echo $totalReclamos; ?> reclamos</p>
    </div>
    <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
        <p class="text-xs font-semibold text-gray-400 uppercase">Respuesta a reclamos</p>
        <p class="text-2xl font-bold text-gray-800 mt-1"><?php echo $díasRespuesta !== null ? $díasRespuesta . ' d' : '—'; ?></p>
        <p class="text-[11px] text-gray-400 mt-1">Tiempo medio de cierre</p>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-2 gap-8 mb-8">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between">
            <h2 class="font-bold text-gray-700"><i class="fa-solid fa-chart-column mr-2 text-blue-600"></i>Volumen por sector</h2>
            <span class="text-xs text-gray-400"><?php echo count($porSector); ?> sector(es)</span>
        </div>
        <div class="p-5 space-y-3">
            <?php foreach ($porSector as $s): ?>
            <?php $ancho = $maxVolumenSector > 0 ? round(((float)$s['volumen'] / $maxVolumenSector) * 100) : 0; ?>
            <div>
                <div class="flex items-center justify-between text-xs mb-1">
                    <span class="font-semibold text-gray-700"><?php echo sanitize($s['nombre_sector']); ?></span>
                    <span class="text-gray-500"><?php echo number_format((float)$s['volumen'], 0, '.', ','); ?> L · <?php echo (int)$s['atenciones']; ?> atención(es)</span>
                </div>
                <div class="w-full bg-gray-100 rounded-full h-2.5">
                    <div class="bg-blue-500 h-2.5 rounded-full" style="width: <?php echo $ancho; ?>%"></div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if (!$porSector): ?>
            <p class="text-sm text-gray-400 italic">Sin atenciones en el periodo seleccionado.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between">
            <h2 class="font-bold text-gray-700"><i class="fa-solid fa-truck mr-2 text-blue-600"></i>Volumen por camión</h2>
            <span class="text-xs text-gray-400">Top <?php echo count($porCamion); ?></span>
        </div>
        <div class="p-5 space-y-3">
            <?php foreach ($porCamion as $c): ?>
            <?php $ancho = $maxVolumenCamion > 0 ? round(((float)$c['volumen'] / $maxVolumenCamion) * 100) : 0; ?>
            <div>
                <div class="flex items-center justify-between text-xs mb-1">
                    <span class="font-mono font-bold text-gray-700"><?php echo sanitize($c['placa'] ?? 'Sin camión'); ?></span>
                    <span class="text-gray-500"><?php echo number_format((float)$c['volumen'], 0, '.', ','); ?> L · <?php echo (int)$c['atenciones']; ?> atención(es)</span>
                </div>
                <div class="w-full bg-gray-100 rounded-full h-2.5">
                    <div class="bg-emerald-500 h-2.5 rounded-full" style="width: <?php echo $ancho; ?>%"></div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if (!$porCamion): ?>
            <p class="text-sm text-gray-400 italic">Sin atenciones en el periodo seleccionado.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-5 border-b border-gray-100 bg-gray-50/50">
            <h2 class="font-bold text-gray-700"><i class="fa-solid fa-scale-balanced mr-2 text-amber-600"></i>Equidad: sectores sin atención</h2>
            <p class="text-xs text-gray-400 mt-1">Sin atenciones desde hace más de <?php echo $díasSinAtencion; ?> días.</p>
        </div>
        <ul class="divide-y divide-gray-100 text-sm">
            <?php foreach ($sectoresSinAtencion as $s): ?>
            <li class="px-5 py-3 flex items-center justify-between">
                <span class="text-gray-700"><?php echo sanitize($s['nombre_sector']); ?></span>
                <span class="text-xs <?php echo $s['ultima'] === null ? 'text-red-600 font-bold' : 'text-gray-500'; ?>">
                    <?php echo $s['ultima'] ? 'Última: ' . formatDate($s['ultima']) : 'Sin registro'; ?>
                </span>
            </li>
            <?php endforeach; ?>
            <?php if (!$sectoresSinAtencion): ?>
            <li class="px-5 py-8 text-center text-gray-400 italic">Todos los sectores tuvieron atención reciente.</li>
            <?php endif; ?>
        </ul>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-5 border-b border-gray-100 bg-gray-50/50">
            <h2 class="font-bold text-gray-700"><i class="fa-solid fa-circle-exclamation mr-2 text-red-600"></i>Reclamos por tipo</h2>
            <p class="text-xs text-gray-400 mt-1">Sin duplicados del periodo.</p>
        </div>
        <ul class="divide-y divide-gray-100 text-sm">
            <?php foreach ($reclamosPorTipo as $r): ?>
            <li class="px-5 py-3 flex items-center justify-between">
                <span class="text-gray-700"><?php echo sanitize($r['tipo']); ?></span>
                <span class="text-xs font-bold text-gray-600 bg-gray-100 px-2 py-0.5 rounded-full"><?php echo (int)$r['total']; ?></span>
            </li>
            <?php endforeach; ?>
            <?php if (!$reclamosPorTipo): ?>
            <li class="px-5 py-8 text-center text-gray-400 italic">Sin reclamos en el periodo.</li>
            <?php endif; ?>
        </ul>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-5 border-b border-gray-100 bg-gray-50/50">
            <h2 class="font-bold text-gray-700"><i class="fa-solid fa-droplet mr-2 text-sky-600"></i>Vías parciales por motivo</h2>
            <p class="text-xs text-gray-400 mt-1">Atenciones de hoy y del periodo operativo.</p>
        </div>
        <ul class="divide-y divide-gray-100 text-sm">
            <?php foreach ($parcialesPorMotivo as $p): ?>
            <li class="px-5 py-3 flex items-center justify-between">
                <span class="text-gray-700"><?php echo sanitize($etiquetasMotivo[$p['motivo_parcial']] ?? 'Sin motivo'); ?></span>
                <span class="text-xs font-bold text-gray-600 bg-gray-100 px-2 py-0.5 rounded-full"><?php echo (int)$p['total']; ?></span>
            </li>
            <?php endforeach; ?>
            <?php if (!$parcialesPorMotivo): ?>
            <li class="px-5 py-8 text-center text-gray-400 italic">Sin vías parciales en el periodo.</li>
            <?php endif; ?>
        </ul>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
