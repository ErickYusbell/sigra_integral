<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Administrador', 'Operador', 'Campo']);
require_once __DIR__ . '/_datos.php';

$db = getDB();
$rol = $_SESSION['user_role'];
$esCampo = $rol === 'Campo';
$esOperador = $rol === 'Operador';
$alcance = viajeAlcance($db);

$fecha = $_GET['fecha'] ?? date('Y-m-d');
if ($fecha === 'todos') {
    $fecha = '';
}
$estadoViaje = $_GET['estado'] ?? '';
$idCuadrilla = (int)($_GET['cuadrilla'] ?? 0);

$filtrosProg = [];
$paramsProg = [];
if ($fecha !== '') {
    $filtrosProg[] = 'p.fecha_programacion = ?';
    $paramsProg[] = $fecha;
}
if ($alcance !== null) {
    if (!$alcance) {
        $filtrosProg[] = '1 = 0';
    } else {
        $filtrosProg[] = 'p.id_cuadrilla IN (' . implode(',', array_fill(0, count($alcance), '?')) . ')';
        $paramsProg = array_merge($paramsProg, $alcance);
    }
}
$filtrosProg[] = "p.estado IN ('PUBLICADA','EN_EJECUCION','CERRADA')";
$whereProg = 'WHERE ' . implode(' AND ', $filtrosProg);

$stmt = $db->prepare("
    SELECT p.id_programacion, p.fecha_programacion, p.turno, p.estado, c.nombre AS cuadrilla, ca.placa,
           (SELECT COUNT(*) FROM programacion_via pv WHERE pv.id_programacion = p.id_programacion) AS total_vias,
           (SELECT COUNT(DISTINCT a.id_programacion_via)
              FROM atencion_via a
              JOIN programacion_via pv ON pv.id_programacion_via = a.id_programacion_via
             WHERE pv.id_programacion = p.id_programacion AND a.estado = 'COMPLETA') AS vias_completas,
           (SELECT COUNT(*) FROM viaje v WHERE v.id_programacion = p.id_programacion) AS total_viajes,
           (SELECT COUNT(*) FROM viaje v WHERE v.id_programacion = p.id_programacion AND v.estado = 'EN_CURSO') AS viaje_abierto
    FROM programacion p
    LEFT JOIN cuadrilla c ON c.id_cuadrilla = p.id_cuadrilla
    LEFT JOIN camion ca ON ca.id_camion = p.id_camion
    $whereProg
    ORDER BY p.fecha_programacion DESC, p.turno DESC
    LIMIT 60
");
$stmt->execute($paramsProg);
$programaciones = $stmt->fetchAll();

$filtrosViaje = [];
$paramsViaje = [];
if ($fecha !== '') {
    $filtrosViaje[] = 'DATE(v.hora_carga) = ?';
    $paramsViaje[] = $fecha;
}
if (in_array($estadoViaje, ['EN_CURSO', 'CERRADO'], true)) {
    $filtrosViaje[] = 'v.estado = ?';
    $paramsViaje[] = $estadoViaje;
}
if ($idCuadrilla > 0) {
    $filtrosViaje[] = 'p.id_cuadrilla = ?';
    $paramsViaje[] = $idCuadrilla;
}
if ($alcance !== null) {
    if (!$alcance) {
        $filtrosViaje[] = '1 = 0';
    } else {
        $filtrosViaje[] = 'p.id_cuadrilla IN (' . implode(',', array_fill(0, count($alcance), '?')) . ')';
        $paramsViaje = array_merge($paramsViaje, $alcance);
    }
}
$whereViaje = $filtrosViaje ? 'WHERE ' . implode(' AND ', $filtrosViaje) : '';

$stmt = $db->prepare("
    SELECT v.*, pc.nombre AS punto_nombre, p.fecha_programacion, p.turno, p.estado AS prog_estado,
           c.nombre AS cuadrilla, ca.placa,
           (SELECT COUNT(*) FROM atencion_via a WHERE a.id_viaje = v.id_viaje) AS atenciones
    FROM viaje v
    JOIN programacion p ON p.id_programacion = v.id_programacion
    LEFT JOIN cuadrilla c ON c.id_cuadrilla = p.id_cuadrilla
    LEFT JOIN camion ca ON ca.id_camion = p.id_camion
    LEFT JOIN punto_carga pc ON pc.id_punto_carga = v.id_punto_carga
    $whereViaje
    ORDER BY v.id_viaje DESC
    LIMIT 200
");
$stmt->execute($paramsViaje);
$viajes = $stmt->fetchAll();

$stmt = $db->prepare("
    SELECT COUNT(*) AS viajes,
           COALESCE(SUM(v.volumen_cargado), 0) AS cargado,
           COALESCE(SUM(v.volumen_entregado), 0) AS entregado,
           COALESCE(SUM(v.estado = 'EN_CURSO'), 0) AS en_curso
    FROM viaje v
    JOIN programacion p ON p.id_programacion = v.id_programacion
    $whereViaje
");
$stmt->execute($paramsViaje);
$stats = $stmt->fetch();

$cuadrillasFiltro = [];
if (!$esCampo) {
    $cuadrillasFiltro = $db->query("SELECT id_cuadrilla, nombre FROM cuadrilla ORDER BY nombre")->fetchAll();
}

$jornadaHoy = null;
$viasHoy = [];
$pendientesHoy = 0;
$fechaJornada = $fecha !== '' ? $fecha : date('Y-m-d');
if ($esCampo && $alcance) {
    $marcas = implode(',', array_fill(0, count($alcance), '?'));
    $stmt = $db->prepare("
        SELECT p.id_programacion, p.fecha_programacion, p.turno, c.nombre AS cuadrilla, ca.placa
        FROM programacion p
        LEFT JOIN cuadrilla c ON c.id_cuadrilla = p.id_cuadrilla
        LEFT JOIN camion ca ON ca.id_camion = p.id_camion
        WHERE p.fecha_programacion = ?
          AND p.estado IN ('PUBLICADA','EN_EJECUCION')
          AND p.id_cuadrilla IN ($marcas)
        ORDER BY FIELD(p.turno, 'MANANA', 'TARDE'), p.id_programacion
        LIMIT 1
    ");
    $stmt->execute(array_merge([$fechaJornada], $alcance));
    $jornadaHoy = $stmt->fetch() ?: null;

    if ($jornadaHoy) {
        $stmt = $db->prepare("
            SELECT pv.id_programacion_via, pv.orden, pv.hora_programada,
                   vi.tipo_via, vi.nombre_via, s.nombre_sector,
                   (SELECT a.estado FROM atencion_via a
                     WHERE a.id_programacion_via = pv.id_programacion_via
                     ORDER BY a.id_atencion DESC LIMIT 1) AS ult_estado,
                   (SELECT COUNT(*) FROM atencion_via a
                     WHERE a.id_programacion_via = pv.id_programacion_via AND a.estado = 'EN_PROCESO') AS en_proceso
            FROM programacion_via pv
            JOIN via vi ON vi.id_via = pv.id_via
            JOIN sector s ON s.id_sector = vi.id_sector
            WHERE pv.id_programacion = ?
            ORDER BY pv.orden
        ");
        $stmt->execute([(int)$jornadaHoy['id_programacion']]);
        $viasHoy = $stmt->fetchAll();
        foreach ($viasHoy as $v) {
            if ($v['ult_estado'] !== 'COMPLETA') {
                $pendientesHoy++;
            }
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<?php if ($esCampo): ?>
<div class="mb-5">
    <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-gray-400">Mi jornada</p>
    <h1 class="text-2xl lg:text-3xl font-bold text-gray-800">Hola, <?php echo sanitize(strtok($_SESSION['nombres'], ' ')); ?></h1>
    <p class="text-sm text-gray-500 mt-1">
        <?php if ($jornadaHoy): ?>
        <?php echo formatDate($jornadaHoy['fecha_programacion']); ?> · Turno <?php echo shiftLabel($jornadaHoy['turno']); ?>
        · <?php echo sanitize($jornadaHoy['cuadrilla'] ?? 'Sin cuadrilla'); ?> · <?php echo sanitize($jornadaHoy['placa'] ?? 'Sin camión'); ?>
        <?php elseif ($fechaJornada !== date('Y-m-d')): ?>
        No hay jornada activa para <?php echo formatDate($fechaJornada); ?>.
        <?php else: ?>
        Sin jornada activa para hoy. Revise abajo sus jornadas recientes.
        <?php endif; ?>
    </p>
</div>

<div class="campo-acciones mb-6">
    <a class="principal" href="<?php echo BASE_URL; ?>/modules/viajes/crear.php">
        <i class="fa-solid fa-droplet"></i> Cargar cisterna
    </a>
    <a href="<?php echo BASE_URL; ?>/modules/mapa/index.php">
        <i class="fa-solid fa-map-location-dot"></i> Mapa
    </a>
    <a href="<?php echo BASE_URL; ?>/modules/incidentes/index.php">
        <i class="fa-solid fa-car-burst"></i> Incidente
    </a>
</div>

<?php if ($jornadaHoy): ?>
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-6">
    <div class="px-4 py-3 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between">
        <h2 class="font-bold text-gray-700 text-sm"><i class="fa-solid fa-road mr-2 text-blue-600"></i><?php echo $fechaJornada === date('Y-m-d') ? 'Vías de hoy' : 'Vías del ' . formatDate($fechaJornada); ?></h2>
        <span class="text-xs font-semibold <?php echo $pendientesHoy > 0 ? 'text-amber-600' : 'text-green-700'; ?>">
            <?php echo $pendientesHoy > 0 ? $pendientesHoy . ' pendiente(s)' : 'Jornada atendida'; ?>
        </span>
    </div>
    <?php foreach ($viasHoy as $v): ?>
    <?php
    $hecha = ($v['ult_estado'] ?? '') === 'COMPLETA';
    $enProceso = (int)$v['en_proceso'] > 0;
    ?>
    <div class="campo-via">
        <div class="min-w-0">
            <p class="truncate"><?php echo sanitize($v['nombre_via']); ?></p>
            <span>
                <?php echo sanitize($v['nombre_sector']); ?> · <?php echo substr($v['hora_programada'], 0, 5); ?>
                <?php echo $enProceso ? ' · en proceso' : ''; ?>
            </span>
        </div>
        <?php if ($hecha): ?>
        <span class="campo-btn hecho" title="Atendida"><i class="fa-solid fa-check"></i></span>
        <?php else: ?>
        <a class="campo-btn" href="<?php echo BASE_URL; ?>/modules/viajes/operar.php?id_programacion=<?php echo (int)$jornadaHoy['id_programacion']; ?>&via=<?php echo (int)$v['id_programacion_via']; ?>">
            <?php echo $enProceso ? 'Terminar' : 'Atender'; ?>
        </a>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
    <?php if (!$viasHoy): ?>
    <p class="px-4 py-6 text-center text-sm text-gray-400">La jornada no tiene vías programadas.</p>
    <?php endif; ?>
</div>
<?php endif; ?>
<?php else: ?>
<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Viajes y cargas</h1>
        <p class="text-gray-500">Control del ciclo de carga, entrega y cierre por jornada.</p>
    </div>
    <?php if ($esOperador): ?>
    <a href="<?php echo BASE_URL; ?>/modules/viajes/crear.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-bold text-sm shadow-sm flex items-center">
        <i class="fa-solid fa-droplet mr-2"></i> Registrar carga
    </a>
    <?php else: ?>
    <span class="text-xs font-semibold text-gray-500 bg-gray-100 px-3 py-2 rounded-lg"><i class="fa-solid fa-lock mr-2"></i>Solo lectura</span>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php if ($esCampo && !$alcance): ?>
<div class="mb-6 bg-amber-50 border border-amber-200 text-amber-800 rounded-xl p-4 text-sm">
    <p class="font-semibold"><i class="fa-solid fa-user-slash mr-2"></i>Su usuario no está vinculado a una cuadrilla</p>
    <p class="mt-1">Pida al Administrador que asocie su cuenta con su ficha de personal de campo.</p>
</div>
<?php endif; ?>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4">
        <p class="text-xs text-gray-400 uppercase font-semibold">Cargas</p>
        <p class="text-2xl font-bold text-gray-800"><?php echo (int)$stats['viajes']; ?></p>
        <p class="text-[11px] text-gray-400"><?php echo $fecha !== '' ? formatDate($fecha) : 'Todos los días'; ?></p>
    </div>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4">
        <p class="text-xs text-gray-400 uppercase font-semibold">Litros cargados</p>
        <p class="text-2xl font-bold text-blue-700"><?php echo number_format((float)$stats['cargado'], 0); ?></p>
    </div>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4">
        <p class="text-xs text-gray-400 uppercase font-semibold">Litros entregados</p>
        <p class="text-2xl font-bold text-green-700"><?php echo number_format((float)$stats['entregado'], 0); ?></p>
    </div>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4">
        <p class="text-xs text-gray-400 uppercase font-semibold">Viajes en curso</p>
        <p class="text-2xl font-bold text-amber-600"><?php echo (int)$stats['en_curso']; ?></p>
    </div>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-6">
    <form method="GET" class="p-5 grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
        <div>
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Fecha</label>
            <input type="date" name="fecha" value="<?php echo sanitize($fecha); ?>" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Estado del viaje</label>
            <select name="estado" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                <option value="">Todos</option>
                <option value="EN_CURSO" <?php echo $estadoViaje === 'EN_CURSO' ? 'selected' : ''; ?>>En curso</option>
                <option value="CERRADO" <?php echo $estadoViaje === 'CERRADO' ? 'selected' : ''; ?>>Cerrado</option>
            </select>
        </div>
        <?php if (!$esCampo): ?>
        <div>
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Cuadrilla</label>
            <select name="cuadrilla" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                <option value="">Todas</option>
                <?php foreach ($cuadrillasFiltro as $c): ?>
                <option value="<?php echo (int)$c['id_cuadrilla']; ?>" <?php echo $idCuadrilla === (int)$c['id_cuadrilla'] ? 'selected' : ''; ?>><?php echo sanitize($c['nombre']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        <div class="flex gap-2">
            <button type="submit" class="bg-gray-800 hover:bg-gray-900 text-white text-sm font-bold py-2.5 px-5 rounded-lg"><i class="fa-solid fa-filter mr-2"></i> Filtrar</button>
            <a href="?fecha=todos" class="bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-bold py-2.5 px-4 rounded-lg">Ver todos</a>
        </div>
    </form>
</div>

<div class="mb-8">
    <h2 class="text-lg font-bold text-gray-800 mb-3"><i class="fa-solid fa-calendar-day mr-2 text-blue-600"></i>Jornadas <?php echo $fecha !== '' ? 'del ' . formatDate($fecha) : 'recientes'; ?></h2>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <?php foreach ($programaciones as $p): ?>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="font-bold text-gray-800"><?php echo formatDate($p['fecha_programacion']); ?> · <?php echo shiftLabel($p['turno']); ?></p>
                        <p class="text-sm text-gray-500"><?php echo sanitize($p['cuadrilla'] ?? 'Sin cuadrilla'); ?> · <?php echo sanitize($p['placa'] ?? 'Sin camión'); ?></p>
                    </div>
                    <div class="flex flex-col items-end gap-1">
                        <span class="px-2 py-1 rounded-full text-xs font-bold <?php echo estadoBadge($p['estado']); ?>"><?php echo sanitize($p['estado']); ?></span>
                        <?php if ((int)$p['viaje_abierto'] > 0): ?>
                        <span class="px-2 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-700">Viaje en curso</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="mt-4 grid grid-cols-3 gap-2 text-center">
                    <div class="bg-gray-50 rounded-lg p-2">
                        <p class="text-[10px] text-gray-400 uppercase font-semibold">Vías</p>
                        <p class="font-bold text-gray-800"><?php echo (int)$p['total_vias']; ?></p>
                    </div>
                    <div class="bg-gray-50 rounded-lg p-2">
                        <p class="text-[10px] text-gray-400 uppercase font-semibold">Completas</p>
                        <p class="font-bold text-green-700"><?php echo (int)$p['vias_completas']; ?></p>
                    </div>
                    <div class="bg-gray-50 rounded-lg p-2">
                        <p class="text-[10px] text-gray-400 uppercase font-semibold">Viajes</p>
                        <p class="font-bold text-gray-800"><?php echo (int)$p['total_viajes']; ?></p>
                    </div>
                </div>
            </div>
            <div class="px-5 py-3 bg-gray-50/60 border-t border-gray-100 flex justify-between items-center">
                <a href="<?php echo BASE_URL; ?>/modules/programacion/ver.php?id=<?php echo (int)$p['id_programacion']; ?>" class="text-sm text-gray-500 hover:text-gray-700"><i class="fa-solid fa-eye mr-1"></i> Ver programación</a>
                <?php if (in_array($p['estado'], ['PUBLICADA', 'EN_EJECUCION'], true)): ?>
                <a href="<?php echo BASE_URL; ?>/modules/viajes/operar.php?id_programacion=<?php echo (int)$p['id_programacion']; ?>" class="text-sm font-semibold text-blue-600 hover:text-blue-800"><i class="fa-solid fa-truck-ramp-box mr-1"></i> <?php echo (int)$p['viaje_abierto'] > 0 ? 'Operar' : 'Registrar carga'; ?></a>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
        <?php if (!$programaciones): ?>
        <div class="bg-white rounded-xl border border-gray-100 p-8 text-center text-gray-400 lg:col-span-2">
            No hay jornadas para los filtros seleccionados.
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50">
        <h2 class="font-bold text-gray-700"><i class="fa-solid fa-truck-ramp-box mr-2 text-blue-600"></i>Viajes registrados (<?php echo count($viajes); ?>)</h2>
    </div>
    <div class="overflow-x-auto <?php echo $esCampo ? 'hidden lg:block' : ''; ?>">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold">
                <tr>
                    <th class="px-5 py-3">Viaje</th>
                    <th class="px-5 py-3">Jornada</th>
                    <th class="px-5 py-3">Cuadrilla / Camión</th>
                    <th class="px-5 py-3">Punto de carga</th>
                    <th class="px-5 py-3">Carga / Cierre</th>
                    <th class="px-5 py-3 text-right">Cargado</th>
                    <th class="px-5 py-3 text-right">Entregado</th>
                    <th class="px-5 py-3 text-center">Estado</th>
                    <th class="px-5 py-3 text-right">Acción</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($viajes as $v): ?>
                <tr class="hover:bg-gray-50/60">
                    <td class="px-5 py-4 font-mono text-xs text-gray-500">#<?php echo (int)$v['id_viaje']; ?></td>
                    <td class="px-5 py-4">
                        <p class="font-semibold text-gray-800"><?php echo formatDate($v['fecha_programacion']); ?> · <?php echo shiftLabel($v['turno']); ?></p>
                        <p class="text-[11px] text-gray-400"><?php echo (int)$v['atenciones']; ?> atención(es)</p>
                    </td>
                    <td class="px-5 py-4 text-gray-600">
                        <p><?php echo sanitize($v['cuadrilla'] ?? 'Sin cuadrilla'); ?></p>
                        <p class="text-xs text-gray-400"><?php echo sanitize($v['placa'] ?? 'Sin camión'); ?></p>
                    </td>
                    <td class="px-5 py-4 text-gray-600"><?php echo sanitize($v['punto_nombre'] ?? '-'); ?></td>
                    <td class="px-5 py-4 text-gray-600">
                        <p><?php echo formatDateTime($v['hora_carga']); ?></p>
                        <p class="text-xs text-gray-400"><?php echo $v['hora_cierre'] ? formatDateTime($v['hora_cierre']) : 'sin cierre'; ?></p>
                    </td>
                    <td class="px-5 py-4 text-right font-semibold text-gray-800"><?php echo $v['volumen_cargado'] !== null ? number_format((float)$v['volumen_cargado'], 0) . ' L' : '-'; ?></td>
                    <td class="px-5 py-4 text-right text-gray-700"><?php echo $v['volumen_entregado'] !== null ? number_format((float)$v['volumen_entregado'], 0) . ' L' : '-'; ?></td>
                    <td class="px-5 py-4 text-center"><span class="px-2 py-1 rounded-full text-xs font-bold <?php echo estadoBadge($v['estado']); ?>"><?php echo sanitize($v['estado']); ?></span></td>
                    <td class="px-5 py-4 text-right">
                        <a href="<?php echo BASE_URL; ?>/modules/viajes/operar.php?id_programacion=<?php echo (int)$v['id_programacion']; ?>" class="text-blue-600 hover:text-blue-800 p-2" title="Abrir jornada"><i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$viajes): ?>
                <tr><td colspan="9" class="px-5 py-8 text-center text-gray-400">No hay viajes para los filtros seleccionados.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($esCampo): ?>
    <div class="lg:hidden divide-y divide-gray-100">
        <?php foreach ($viajes as $v): ?>
        <a href="<?php echo BASE_URL; ?>/modules/viajes/operar.php?id_programacion=<?php echo (int)$v['id_programacion']; ?>" class="block px-4 py-3 hover:bg-gray-50">
            <div class="flex items-center justify-between gap-2">
                <p class="font-semibold text-gray-800 text-sm">
                    #<?php echo (int)$v['id_viaje']; ?> ·
                    <?php echo $v['volumen_cargado'] !== null ? number_format((float)$v['volumen_cargado'], 0) . ' L' : 'sin carga'; ?>
                </p>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold <?php echo estadoBadge($v['estado']); ?>"><?php echo sanitize($v['estado']); ?></span>
            </div>
            <p class="text-xs text-gray-400 mt-1">
                <?php echo formatDate($v['fecha_programacion']); ?> · <?php echo shiftLabel($v['turno']); ?>
                · entregado <?php echo $v['volumen_entregado'] !== null ? number_format((float)$v['volumen_entregado'], 0) . ' L' : '-' ?>
            </p>
        </a>
        <?php endforeach; ?>
        <?php if (!$viajes): ?>
        <p class="px-4 py-6 text-center text-sm text-gray-400">No hay viajes para los filtros seleccionados.</p>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
