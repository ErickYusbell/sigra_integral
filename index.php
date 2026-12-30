<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
if (($_SESSION['user_role'] ?? '') === 'Campo') {
    header('Location: ' . BASE_URL . '/modules/viajes/index.php');
    exit;
}
require_once __DIR__ . '/includes/header.php';

$db = getDB();
$alertasSistema = sistemaAlertas($db);
$procesosDiarios = $GLOBALS['sigra_procesos_diarios'] ?? null;

$filtro_sector = (int)($_GET['sector'] ?? 0);
$fecha_inicio = trim($_GET['fecha_inicio'] ?? '');
$fecha_fin = trim($_GET['fecha_fin'] ?? '');

$condViajes = [];
$paramsViajes = [];
if ($fecha_inicio !== '') {
    $condViajes[] = "DATE(COALESCE(v.hora_carga, v.hora_salida)) >= ?";
    $paramsViajes[] = $fecha_inicio;
}
if ($fecha_fin !== '') {
    $condViajes[] = "DATE(COALESCE(v.hora_carga, v.hora_salida)) <= ?";
    $paramsViajes[] = $fecha_fin;
}
if ($filtro_sector > 0) {
    $condViajes[] = "(v.id_sector = ? OR EXISTS (
        SELECT 1 FROM programacion_via pv
        JOIN via vi ON vi.id_via = pv.id_via
        WHERE pv.id_programacion = p.id_programacion AND vi.id_sector = ?
    ))";
    $paramsViajes[] = $filtro_sector;
    $paramsViajes[] = $filtro_sector;
}
$whereViajes = $condViajes ? 'WHERE ' . implode(' AND ', $condViajes) : '';

$stmt = $db->prepare("
    SELECT COUNT(*) AS total,
           COALESCE(SUM(v.volumen_cargado), 0) AS cargado,
           COALESCE(SUM(v.volumen_entregado), 0) AS entregado,
           COALESCE(SUM(v.estado = 'EN_CURSO'), 0) AS en_curso
    FROM viaje v
    JOIN programacion p ON p.id_programacion = v.id_programacion
    $whereViajes
");
$stmt->execute($paramsViajes);
$kpiViajes = $stmt->fetch();

$stmt = $db->prepare("
    SELECT COUNT(*) AS total,
           COALESCE(SUM(a.estado = 'COMPLETA'), 0) AS completas,
           COALESCE(SUM(a.estado IN ('PARCIAL','SIN_CIERRE')), 0) AS pendientes,
           COALESCE(SUM(a.fuera_de_horario = 1), 0) AS fuera_horario
    FROM atencion_via a
    JOIN (SELECT id_programacion_via, MAX(id_atencion) AS mid
          FROM atencion_via GROUP BY id_programacion_via) ult ON ult.mid = a.id_atencion
    JOIN viaje v ON v.id_viaje = a.id_viaje
    JOIN programacion p ON p.id_programacion = v.id_programacion
    $whereViajes
");
$stmt->execute($paramsViajes);
$kpiAtenciones = $stmt->fetch();
$pctCompletas = (int)$kpiAtenciones['total'] > 0
    ? round(((int)$kpiAtenciones['completas'] / (int)$kpiAtenciones['total']) * 100, 1)
    : 0;

$condReclamos = [];
$paramsReclamos = [];
$condReclamos[] = 'r.id_reclamo_original IS NULL';
if ($filtro_sector > 0) {
    $condReclamos[] = 'vi.id_sector = ?';
    $paramsReclamos[] = $filtro_sector;
}
if ($fecha_inicio !== '') {
    $condReclamos[] = 'DATE(r.fecha_reclamo) >= ?';
    $paramsReclamos[] = $fecha_inicio;
}
if ($fecha_fin !== '') {
    $condReclamos[] = 'DATE(r.fecha_reclamo) <= ?';
    $paramsReclamos[] = $fecha_fin;
}
$whereReclamos = $condReclamos ? 'WHERE ' . implode(' AND ', $condReclamos) : '';

$stmt = $db->prepare("
    SELECT COUNT(*) AS total,
           COALESCE(SUM(r.estado = 'PENDIENTE'), 0) AS pendientes
    FROM reclamo r
    JOIN via vi ON vi.id_via = r.id_via
    $whereReclamos
");
$stmt->execute($paramsReclamos);
$kpiReclamos = $stmt->fetch();

$condProg = [];
$paramsProg = [];
if ($fecha_inicio !== '') {
    $condProg[] = 'p.fecha_programacion >= ?';
    $paramsProg[] = $fecha_inicio;
}
if ($fecha_fin !== '') {
    $condProg[] = 'p.fecha_programacion <= ?';
    $paramsProg[] = $fecha_fin;
}
$whereProg = $condProg ? 'WHERE ' . implode(' AND ', $condProg) : '';
$stmt = $db->prepare("SELECT COUNT(*) FROM programacion p $whereProg");
$stmt->execute($paramsProg);
$totalProgramaciones = $stmt->fetchColumn();

$totalSectores = $db->query("SELECT COUNT(*) FROM sector WHERE estado = 'ACTIVO'")->fetchColumn();

$whereSectorViaje = '';
$paramsSectorViaje = [];
if ($fecha_inicio !== '') {
    $whereSectorViaje .= " AND DATE(COALESCE(v.hora_carga, v.hora_salida)) >= ?";
    $paramsSectorViaje[] = $fecha_inicio;
}
if ($fecha_fin !== '') {
    $whereSectorViaje .= " AND DATE(COALESCE(v.hora_carga, v.hora_salida)) <= ?";
    $paramsSectorViaje[] = $fecha_fin;
}

$stmt = $db->prepare("
    SELECT s.id_sector, s.nombre_sector,
        (SELECT COUNT(DISTINCT v.id_viaje)
           FROM viaje v
           JOIN programacion p ON p.id_programacion = v.id_programacion
          WHERE (v.id_sector = s.id_sector OR EXISTS (
                    SELECT 1 FROM programacion_via pv
                    JOIN via vi ON vi.id_via = pv.id_via
                    WHERE pv.id_programacion = p.id_programacion AND vi.id_sector = s.id_sector))
                $whereSectorViaje) AS total
    FROM sector s
    WHERE s.estado = 'ACTIVO'
    ORDER BY s.nombre_sector
");
$stmt->execute($paramsSectorViaje);
$viajesPorSector = $stmt->fetchAll();

$stmt = $db->prepare("
    SELECT vi.id_sector, a.estado
    FROM atencion_via a
    JOIN (SELECT id_programacion_via, MAX(id_atencion) AS mid
          FROM atencion_via GROUP BY id_programacion_via) ult ON ult.mid = a.id_atencion
    JOIN programacion_via pv ON pv.id_programacion_via = a.id_programacion_via
    JOIN via vi ON vi.id_via = pv.id_via
    JOIN viaje v ON v.id_viaje = a.id_viaje
    WHERE 1=1 $whereSectorViaje
");
$stmt->execute($paramsSectorViaje);
$atencionesPorSector = [];
foreach ($stmt as $r) {
    $idSec = (int)$r['id_sector'];
    if (!isset($atencionesPorSector[$idSec])) {
        $atencionesPorSector[$idSec] = ['atenciones' => 0, 'completas' => 0];
    }
    $atencionesPorSector[$idSec]['atenciones']++;
    if ($r['estado'] === 'COMPLETA') { $atencionesPorSector[$idSec]['completas']++; }
}

$stmt = $db->prepare("
    SELECT r.id_reclamo, r.fecha_reclamo, r.descripcion, r.estado,
           vi.nombre_via, vi.tipo_via, s.nombre_sector
    FROM reclamo r
    JOIN via vi ON vi.id_via = r.id_via
    JOIN sector s ON s.id_sector = vi.id_sector
    $whereReclamos
    ORDER BY r.fecha_reclamo DESC
    LIMIT 8
");
$stmt->execute($paramsReclamos);
$reclamosRecientes = $stmt->fetchAll();

$sectoresList = $db->query("SELECT id_sector, nombre_sector FROM sector WHERE estado = 'ACTIVO' ORDER BY nombre_sector")->fetchAll();
?>

<?php
// --- Integral Pampas: cortes/contingencias ---
$kpiCortes = ['activos'=>0,'programados'=>0,'con_cisterna'=>0,'sectores'=>0];
$cortesActivos = [];
try {
    $row = $db->query("SELECT SUM(estado='ACTIVO') activos, SUM(estado='PROGRAMADO') programados, SUM(estado IN ('ACTIVO','PROGRAMADO') AND activa_cisterna=1) con_cisterna FROM corte_servicio WHERE estado IN ('ACTIVO','PROGRAMADO')")->fetch();
    if ($row) $kpiCortes = array_merge($kpiCortes, $row);
    $row2 = $db->query("SELECT COUNT(DISTINCT cs.id_sector) n FROM corte_sector cs JOIN corte_servicio c ON c.id_corte=cs.id_corte WHERE c.estado IN ('ACTIVO','PROGRAMADO')")->fetch();
    $kpiCortes['sectores'] = (int)($row2['n'] ?? 0);
    $cortesActivos = $db->query("SELECT c.*, GROUP_CONCAT(DISTINCT s.nombre_sector ORDER BY s.nombre_sector SEPARATOR ', ') AS sectores FROM corte_servicio c LEFT JOIN corte_sector cs ON cs.id_corte=c.id_corte LEFT JOIN sector s ON s.id_sector=cs.id_sector WHERE c.estado IN ('ACTIVO','PROGRAMADO') GROUP BY c.id_corte ORDER BY c.estado='ACTIVO' DESC, c.fecha_inicio ASC LIMIT 6")->fetchAll();
} catch (Throwable $e) { /* migracion pendiente */ }
?>

<div class="mb-8">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold text-gray-800">Dashboard de Control</h1>
            <p class="text-gray-500">Bienvenido, <span class="font-semibold text-blue-600"><?php echo sanitize($_SESSION['nombres']); ?></span>. Resumen integral del servicio de agua potable en la ciudad de Pampas (cortes y contingencia por cisterna).</p>
        </div>

        <form method="GET" class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 flex flex-wrap items-end gap-4">
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Sector</label>
                <select name="sector" class="bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2">
                    <option value="">Todos los sectores</option>
                    <?php foreach ($sectoresList as $s): ?>
                        <option value="<?php echo $s['id_sector']; ?>" <?php echo $filtro_sector === (int)$s['id_sector'] ? 'selected' : ''; ?>>
                            <?php echo sanitize($s['nombre_sector']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Desde</label>
                <input type="date" name="fecha_inicio" value="<?php echo sanitize($fecha_inicio); ?>" class="bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Hasta</label>
                <input type="date" name="fecha_fin" value="<?php echo sanitize($fecha_fin); ?>" class="bg-gray-50 border border-gray-200 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2 px-4 rounded-lg transition-colors shadow-sm">
                    <i class="fa-solid fa-filter mr-2"></i> Filtrar
                </button>
                <a href="index.php" class="bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-bold py-2 px-4 rounded-lg transition-colors">
                    <i class="fa-solid fa-rotate-right mr-2"></i> Limpiar
                </a>
            </div>
        </form>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-8">
    <div class="kpi-card kpi-red">
        <div class="kpi-icon"><i class="fa-solid fa-circle-exclamation"></i></div>
        <div>
            <p class="kpi-label">Reclamos pendientes</p>
            <p class="kpi-value"><?php echo (int)$kpiReclamos['pendientes']; ?> / <?php echo (int)$kpiReclamos['total']; ?></p>
            <p class="kpi-note">Pendientes del total</p>
        </div>
    </div>

    <div class="kpi-card kpi-gold">
        <div class="kpi-icon"><i class="fa-solid fa-calendar-day"></i></div>
        <div>
            <p class="kpi-label">Programaciones</p>
            <p class="kpi-value"><?php echo (int)$totalProgramaciones; ?></p>
            <p class="kpi-note">Jornadas del periodo</p>
        </div>
    </div>

    <div class="kpi-card kpi-green">
        <div class="kpi-icon"><i class="fa-solid fa-circle-check"></i></div>
        <div>
            <p class="kpi-label">Vías completas</p>
            <p class="kpi-value"><?php echo $pctCompletas; ?>%</p>
            <p class="kpi-note">Cobertura programada</p>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <div class="kpi-card kpi-red">
        <div class="kpi-icon"><i class="fa-solid fa-triangle-exclamation"></i></div>
        <div>
            <p class="kpi-label">Cortes activos</p>
            <p class="kpi-value"><?php echo (int)$kpiCortes['activos']; ?></p>
            <p class="kpi-note">Servicio afectado ahora</p>
        </div>
    </div>
    <div class="kpi-card kpi-gold">
        <div class="kpi-icon"><i class="fa-solid fa-clock"></i></div>
        <div>
            <p class="kpi-label">Cortes programados</p>
            <p class="kpi-value"><?php echo (int)$kpiCortes['programados']; ?></p>
            <p class="kpi-note">Próximas intervenciones</p>
        </div>
    </div>
    <div class="kpi-card kpi-blue">
        <div class="kpi-icon"><i class="fa-solid fa-truck-droplet"></i></div>
        <div>
            <p class="kpi-label">Contingencia cisterna</p>
            <p class="kpi-value"><?php echo (int)$kpiCortes['con_cisterna']; ?></p>
            <p class="kpi-note">Cortes con reparto por cisterna</p>
        </div>
    </div>
    <div class="kpi-card kpi-green">
        <div class="kpi-icon"><i class="fa-solid fa-map-location-dot"></i></div>
        <div>
            <p class="kpi-label">Sectores afectados</p>
            <p class="kpi-value"><?php echo (int)$kpiCortes['sectores']; ?></p>
            <p class="kpi-note">Sectores con corte/escasez</p>
        </div>
    </div>
</div>

<?php if ($cortesActivos): ?>
<div class="mb-8 bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 flex justify-between items-center">
        <div>
            <h2 class="font-bold text-gray-800"><i class="fa-solid fa-triangle-exclamation text-red-500 mr-2"></i>Cortes y contingencias (Pampas ciudad)</h2>
            <p class="text-xs text-gray-400">La cisterna se activa como contingencia ante déficit/escasez o emergencia.</p>
        </div>
        <a href="<?php echo BASE_URL; ?>/modules/cortes/index.php" class="text-xs font-semibold text-blue-600 hover:underline">Gestionar cortes</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold"><tr>
                <th class="px-6 py-3">Tipo / motivo</th><th class="px-6 py-3">Sectores</th><th class="px-6 py-3">Inicio</th><th class="px-6 py-3">Estado</th><th class="px-6 py-3">Contingencia</th>
            </tr></thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($cortesActivos as $c): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-3"><div class="font-medium text-gray-700"><?php echo sanitize($c['tipo']); ?></div><div class="text-xs text-gray-500"><?php echo sanitize($c['motivo']); ?></div></td>
                    <td class="px-6 py-3 text-gray-600"><?php echo sanitize($c['sectores'] ?: 'Sin sector específico'); ?></td>
                    <td class="px-6 py-3 text-gray-600"><?php echo formatDateTime($c['fecha_inicio']); ?></td>
                    <td class="px-6 py-3"><span class="px-2 py-1 rounded-full text-xs font-bold <?php echo $c['estado']==='ACTIVO' ? 'bg-red-100 text-red-700' : 'bg-blue-100 text-blue-700'; ?>"><?php echo sanitize($c['estado']); ?></span></td>
                    <td class="px-6 py-3"><?php if (!empty($c['activa_cisterna'])): ?><span class="px-2 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800">CISTERNA</span> <a class="text-xs text-blue-600 ml-2" href="<?php echo BASE_URL; ?>/modules/programacion/crear.php?corte=<?php echo (int)$c['id_corte']; ?>">Programar</a><?php else: ?><span class="text-gray-400 text-xs">-</span><?php endif; ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<?php if ((int)$kpiAtenciones['fuera_horario'] > 0 || (int)$kpiAtenciones['pendientes'] > 0): ?>
<div class="mb-8 bg-amber-50 border border-amber-200 text-amber-800 rounded-xl p-4 text-sm flex items-start gap-3">
    <i class="fa-solid fa-triangle-exclamation mt-0.5"></i>
    <div>
        <p class="font-semibold">Alertas operativas</p>
        <p>
            <?php echo (int)$kpiAtenciones['fuera_horario']; ?> atención(es) fuera de horario
            · <?php echo (int)$kpiAtenciones['pendientes']; ?> vía(s) parcial(es) o sin cierre
            · <?php echo (int)$kpiViajes['en_curso']; ?> viaje(s) en curso.
        </p>
    </div>
</div>
<?php endif; ?>

<?php if ($procesosDiarios): ?>
<div class="mb-6 bg-blue-50 border border-blue-100 text-blue-800 rounded-xl p-4 text-sm flex items-start gap-3">
    <i class="fa-solid fa-gears mt-0.5"></i>
    <div>
        <p class="font-semibold">Procesos diarios ejecutados</p>
        <p>
            <?php echo (int)$procesosDiarios['sin_cierre']; ?> vía(s) marcadas SIN_CIERRE
            · <?php echo (int)$procesosDiarios['camiones']; ?> camión(es) con estado actualizado por autorización
            · <?php echo (int)$procesosDiarios['contactos']; ?> contacto(s) depurados por retención
            · <?php echo (int)($procesosDiarios['etl_atenciones'] ?? 0); ?> atención(es) sincronizadas al data mart.
        </p>
    </div>
</div>
<?php endif; ?>

<?php if ($alertasSistema): ?>
<?php
$totalAlertas = 0;
foreach ($alertasSistema as $g) { $totalAlertas += count($g['items']); }
?>
<div class="mb-8">
    <div class="flex items-center justify-between mb-4">
        <div>
            <h2 class="text-lg font-bold text-gray-800"><i class="fa-solid fa-bell text-red-500 mr-2"></i>Alertas del sistema</h2>
            <p class="text-xs text-gray-400">Retrasos, posible incidente, vencimientos y reclamos fuera de plazo.</p>
        </div>
        <span class="text-xs font-bold bg-red-100 text-red-700 px-3 py-1.5 rounded-full"><?php echo $totalAlertas; ?> alerta(s)</span>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        <?php foreach ($alertasSistema as $g): ?>
        <?php
        $colores = [
            'danger' => ['borde' => 'border-red-200', 'cabecera' => 'bg-red-50 text-red-800', 'icono' => 'text-red-600', 'badge' => 'bg-red-100 text-red-700'],
            'warning' => ['borde' => 'border-amber-200', 'cabecera' => 'bg-amber-50 text-amber-800', 'icono' => 'text-amber-600', 'badge' => 'bg-amber-100 text-amber-700'],
            'info' => ['borde' => 'border-blue-200', 'cabecera' => 'bg-blue-50 text-blue-800', 'icono' => 'text-blue-600', 'badge' => 'bg-blue-100 text-blue-700'],
        ];
        $color = $colores[$g['severidad']] ?? $colores['info'];
        ?>
        <div class="bg-white rounded-xl shadow-sm border <?php echo $color['borde']; ?> overflow-hidden">
            <div class="px-4 py-3 <?php echo $color['cabecera']; ?> flex items-center justify-between">
                <p class="text-sm font-bold"><i class="fa-solid <?php echo $g['icono']; ?> mr-2"></i><?php echo sanitize($g['titulo']); ?></p>
                <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-white/70"><?php echo count($g['items']); ?></span>
            </div>
            <ul class="divide-y divide-gray-100 text-xs">
                <?php foreach (array_slice($g['items'], 0, 6) as $item): ?>
                <li>
                    <a href="<?php echo $item['url']; ?>" class="flex items-start px-4 py-2.5 hover:bg-gray-50 text-gray-600">
                        <i class="fa-solid fa-chevron-right text-[9px] mt-1 mr-2 <?php echo $color['icono']; ?>"></i>
                        <span><?php echo sanitize($item['texto']); ?></span>
                    </a>
                </li>
                <?php endforeach; ?>
                <?php if (count($g['items']) > 6): ?>
                <li class="px-4 py-2 text-gray-400 italic">y <?php echo count($g['items']) - 6; ?> más…</li>
                <?php endif; ?>
            </ul>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-8">
    <div class="lg:col-span-1 bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-5 border-b border-gray-100 flex justify-between items-center">
            <h2 class="font-bold text-gray-800">Atención por Sector</h2>
            <i class="fa-solid fa-chart-pie text-gray-400"></i>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold">
                    <tr>
                        <th class="px-6 py-3">Sector</th>
                        <th class="px-6 py-3 text-center">Viajes</th>
                        <th class="px-6 py-3 text-center">Vías</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($viajesPorSector as $v): ?>
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-4 font-medium text-gray-700"><?php echo sanitize($v['nombre_sector']); ?></td>
                        <td class="px-6 py-4 text-center text-gray-600"><?php echo (int)$v['total']; ?></td>
                        <td class="px-6 py-4 text-center">
                            <?php
                            $atenSec = $atencionesPorSector[(int)$v['id_sector']] ?? ['atenciones' => 0, 'completas' => 0];
                            $pct = $atenSec['atenciones'] > 0 ? round(($atenSec['completas'] / $atenSec['atenciones']) * 100, 1) : 0;
                            $color = $pct >= 80 ? 'bg-green-100 text-green-700' : ($pct >= 50 ? 'bg-yellow-100 text-yellow-700' : 'bg-red-100 text-red-700');
                            ?>
                            <span class="px-2 py-1 rounded-full text-xs font-bold <?php echo $color; ?>">
                                <?php echo $atenSec['atenciones'] > 0 ? $pct . '%' : '—'; ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 flex justify-between items-center">
        <h2 class="font-bold text-gray-800">Gestión de Reclamos Críticos</h2>
        <a href="<?php echo BASE_URL; ?>/modules/reclamos/index.php" class="text-xs font-semibold text-blue-600 hover:underline">Ver todos los reclamos</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
        <thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold">
            <tr>
                <th class="px-6 py-3">ID</th>
                <th class="px-6 py-3">Fecha</th>
                <th class="px-6 py-3">Ubicación</th>
                <th class="px-6 py-3">Detalle</th>
                <th class="px-6 py-3 text-center">Estado</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            <?php foreach ($reclamosRecientes as $r): ?>
            <tr class="hover:bg-gray-50 transition-colors">
                <td class="px-6 py-4 text-gray-400 font-mono text-xs">#<?php echo (int)$r['id_reclamo']; ?></td>
                <td class="px-6 py-4 text-gray-600"><?php echo formatDateTime($r['fecha_reclamo']); ?></td>
                <td class="px-6 py-4 font-medium text-gray-700"><?php echo sanitize($r['tipo_via'] . ' ' . $r['nombre_via']) . ' (' . sanitize($r['nombre_sector']) . ')'; ?></td>
                <td class="px-6 py-4 text-gray-600"><?php echo sanitize(mb_substr($r['descripcion'], 0, 70)); ?>...</td>
                <td class="px-6 py-4 text-center">
                    <span class="px-2 py-1 rounded-full text-xs font-bold <?php echo estadoBadge($r['estado']); ?>"><?php echo sanitize($r['estado']); ?></span>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$reclamosRecientes): ?>
            <tr><td colspan="5" class="px-6 py-8 text-center text-gray-400">Sin reclamos para los filtros seleccionados.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
