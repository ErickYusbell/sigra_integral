<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Administrador', 'Operador', 'ATENCION', 'JEFE_AGUA', 'CONSULTA']);
requirePermission('reclamos','ver');
require_once __DIR__ . '/../../includes/header.php';
$db = getDB();

$puedeEditar = in_array($_SESSION['user_role'], ['Administrador', 'Operador'], true);

$estados = ['PENDIENTE', 'EN_PROCESO', 'ATENDIDO', 'CERRADO', 'RECHAZADO', 'DERIVADO'];
$canales = ['PORTAL' => 'Portal', 'TELEFONO' => 'Teléfono', 'PRESENCIAL' => 'Presencial'];

$estadoFilter = in_array($_GET['estado'] ?? '', $estados, true) ? $_GET['estado'] : '';
$canalFilter = array_key_exists($_GET['canal'] ?? '', $canales) ? $_GET['canal'] : '';
$prioridadFilter = in_array($_GET['prioridad'] ?? '', ['BAJA','MEDIA','ALTA','CRITICA'], true) ? $_GET['prioridad'] : '';
$texto = trim((string)($_GET['q'] ?? ''));

$where = [];
$params = [];
if ($estadoFilter !== '') {
    $where[] = 'r.estado = ?';
    $params[] = $estadoFilter;
}
if ($canalFilter !== '') {
    $where[] = 'r.canal = ?';
    $params[] = $canalFilter;
}
if ($prioridadFilter !== '') {
    $where[] = 'r.prioridad = ?';
    $params[] = $prioridadFilter;
}
if ($texto !== '') {
    $where[] = '(r.codigo_seguimiento LIKE ? OR vi.nombre_via LIKE ?)';
    $params[] = '%' . $texto . '%';
    $params[] = '%' . $texto . '%';
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
[$whereSec, $paramsSec] = alcanceSectorWhere($db, 's');
if ($whereSec !== '') {
    if ($whereSql !== '') {
        $whereSql .= ' ' . $whereSec;
        $params = array_merge($params, $paramsSec);
    } else {
        $whereSql = 'WHERE ' . substr($whereSec, 4);
        $params = $paramsSec;
    }
}

$sql = "SELECT r.*, v.nombre_via, v.tipo_via, s.nombre_sector,
               t.nombre AS tipo_nombre, ro.codigo_seguimiento AS codigo_original
        FROM reclamo r
        JOIN via v ON r.id_via = v.id_via
        JOIN sector s ON v.id_sector = s.id_sector
        LEFT JOIN tipo_reclamo t ON t.id_tipo = r.id_tipo
        LEFT JOIN reclamo ro ON ro.id_reclamo = r.id_reclamo_original
        $whereSql
        ORDER BY r.fecha_reclamo DESC
        LIMIT 300";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$reclamos = $stmt->fetchAll();
?>

<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Gestión de Reclamos</h1>
        <p class="text-gray-500">Atención y seguimiento de reclamos ciudadanos con respuesta pública.</p>
    </div>
    <?php if ($puedeEditar): ?>
    <a href="<?php echo BASE_URL; ?>/modules/reclamos/crear.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-bold text-sm shadow-sm flex items-center">
        <i class="fa-solid fa-plus mr-2"></i> Nuevo Reclamo
    </a>
    <?php else: ?>
    <span class="text-xs font-semibold text-gray-500 bg-gray-100 px-3 py-2 rounded-lg"><i class="fa-solid fa-lock mr-2"></i>Solo lectura</span>
    <?php endif; ?>
</div>

<div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6">
    <form method="GET" class="flex flex-wrap items-end gap-3">
        <div>
            <label for="estado" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Estado</label>
            <select name="estado" id="estado" class="bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2">
                <option value="">Todos</option>
                <?php foreach ($estados as $e): ?>
                <option value="<?php echo $e; ?>" <?php echo $estadoFilter === $e ? 'selected' : ''; ?>><?php echo estadoReclamoEtiqueta($e); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="canal" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Canal</label>
            <select name="canal" id="canal" class="bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2">
                <option value="">Todos</option>
                <?php foreach ($canales as $k => $label): ?>
                <option value="<?php echo $k; ?>" <?php echo $canalFilter === $k ? 'selected' : ''; ?>><?php echo $label; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="min-w-[120px]">
            <label for="prioridad" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Prioridad</label>
            <select name="prioridad" id="prioridad" class="bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2">
                <option value="">Todas</option>
                <option value="CRITICA" <?php echo $prioridadFilter === 'CRITICA' ? 'selected' : ''; ?>>Crítica</option>
                <option value="ALTA" <?php echo $prioridadFilter === 'ALTA' ? 'selected' : ''; ?>>Alta</option>
                <option value="MEDIA" <?php echo $prioridadFilter === 'MEDIA' ? 'selected' : ''; ?>>Media</option>
                <option value="BAJA" <?php echo $prioridadFilter === 'BAJA' ? 'selected' : ''; ?>>Baja</option>
            </select>
        </div>
        <div class="flex-1 min-w-[180px]">
            <label for="q" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Código o vía</label>
            <input type="search" name="q" id="q" value="<?php echo sanitize($texto); ?>" placeholder="Ej. AB12-CD34"
                   class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2">
        </div>
        <button type="submit" class="bg-gray-800 hover:bg-gray-900 text-white text-sm font-bold py-2 px-4 rounded-lg"><i class="fa-solid fa-filter mr-2"></i>Filtrar</button>
        <a href="index.php" class="text-xs font-medium text-gray-400 hover:text-blue-600 py-2">Limpiar</a>
    </form>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between">
        <h2 class="font-bold text-gray-700 flex items-center">
            <i class="fa-solid fa-circle-exclamation mr-2 text-red-600"></i> Reclamos registrados
        </h2>
        <span class="text-xs font-semibold text-gray-400 uppercase"><?php echo count($reclamos); ?> resultado(s)</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold">
                <tr>
                    <th class="px-5 py-3">Código</th>
                    <th class="px-5 py-3">Fecha</th>
                    <th class="px-5 py-3">Ubicación</th>
                    <th class="px-5 py-3">Tipo</th>
                    <th class="px-5 py-3">Canal</th>
                    <th class="px-5 py-3 text-center">Prioridad</th>
                    <th class="px-5 py-3 text-center">SLA</th>
                    <th class="px-5 py-3 text-center">Estado</th>
                    <th class="px-5 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (!$reclamos): ?>
                <tr><td colspan="7" class="px-6 py-10 text-center text-gray-400 italic">No hay reclamos para los filtros seleccionados.</td></tr>
                <?php endif; ?>
                <?php foreach ($reclamos as $r): ?>
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-5 py-4">
                        <span class="font-mono font-bold text-gray-800"><?php echo sanitize(codigoSeguimientoFormatear($r['codigo_seguimiento'])); ?></span>
                        <?php if ($r['codigo_original']): ?>
                        <span class="block text-xs text-purple-600 mt-1"><i class="fa-solid fa-clone mr-1"></i>Duplicado de <?php echo sanitize(codigoSeguimientoFormatear($r['codigo_original'])); ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="px-5 py-4 text-gray-600 text-xs"><?php echo formatDateTime($r['fecha_reclamo']); ?></td>
                    <td class="px-5 py-4">
                        <span class="block text-xs text-gray-400 uppercase font-bold"><?php echo sanitize($r['nombre_sector']); ?></span>
                        <span class="font-medium text-gray-700"><?php echo sanitize($r['tipo_via'] . ' ' . $r['nombre_via']); ?></span>
                        <span class="block text-gray-500 text-xs mt-1 max-w-xs truncate" title="<?php echo sanitize($r['descripcion']); ?>"><?php echo sanitize(mb_substr($r['descripcion'], 0, 80)); ?></span>
                    </td>
                    <td class="px-5 py-4 text-gray-600 text-xs"><?php echo sanitize($r['tipo_nombre'] ?? 'Sin clasificar'); ?></td>
                    <td class="px-5 py-4">
                        <span class="text-xs font-semibold text-gray-600"><?php echo $canales[$r['canal']] ?? sanitize($r['canal']); ?></span>
                        <?php if (!empty($r['telefono_contacto'])): ?>
                        <span class="block text-xs text-gray-400"><i class="fa-solid fa-phone mr-1"></i><?php echo sanitize($r['telefono_contacto']); ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="px-5 py-4 text-center">
                        <span class="px-2 py-1 rounded-full text-xs font-bold
                            <?php echo match($r['prioridad'] ?? 'MEDIA') {
                                'CRITICA' => 'bg-red-100 text-red-700',
                                'ALTA'    => 'bg-orange-100 text-orange-700',
                                'MEDIA'   => 'bg-amber-100 text-amber-700',
                                'BAJA'    => 'bg-green-100 text-green-700',
                                default   => 'bg-gray-100 text-gray-600',
                            }; ?>"><?php echo strtoupper($r['prioridad'] ?? 'MEDIA'); ?></span>
                    </td>
                    <td class="px-5 py-4 text-center">
                        <?php
                        $sla = slaReclamo($r['prioridad'] ?? 'MEDIA', $r['fecha_reclamo'], $r['estado']);
                        ?>
                        <span class="px-2 py-1 rounded-full text-xs font-bold <?php echo $sla['color']; ?>">
                            <?php echo $sla['label']; ?>
                            <?php if ($sla['min_restantes'] !== null): ?>
                            <br><span class="text-[10px] opacity-70"><?php echo $sla['min_restantes']; ?> min</span>
                            <?php endif; ?>
                        </span>
                    </td>
                    <td class="px-5 py-4 text-center">
                        <span class="px-2 py-1 rounded-full text-xs font-bold <?php echo estadoBadge($r['estado']); ?>"><?php echo estadoReclamoEtiqueta($r['estado']); ?></span>
                    </td>
                    <td class="px-5 py-4 text-right">
                        <?php if ($puedeEditar): ?>
                        <a href="<?php echo BASE_URL; ?>/modules/reclamos/editar.php?id=<?php echo (int)$r['id_reclamo']; ?>" class="text-blue-600 hover:text-blue-800 p-2" title="Atender reclamo"><i class="fa-solid fa-pen-to-square"></i></a>
                        <?php else: ?>
                        <span class="text-gray-300"><i class="fa-solid fa-lock"></i></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
