<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Administrador', 'Operador', 'Consulta']);
require_once __DIR__ . '/../../includes/header.php';
$db = getDB();

if (isset($_GET['delete']) && $_SESSION['user_role'] === 'Administrador') {
    $id = (int)$_GET['delete'];
    try {
        $stmt = $db->prepare("DELETE FROM via WHERE id_via = ?");
        $stmt->execute([$id]);
        setFlash('success', 'Vía eliminada correctamente.');
    } catch (PDOException $e) {
        setFlash('danger', 'No se puede eliminar: la vía tiene reclamos asociados.');
    }
    header('Location: ' . BASE_URL . '/modules/vias/index.php');
    exit;
}

$sectorFilter = (int)($_GET['sector'] ?? 0);
$idsSector = userSectorIds();
if ($idsSector !== null && $sectorFilter > 0 && !in_array($sectorFilter, $idsSector, true)) {
    $sectorFilter = 0;
}

[$whereSec, $paramsSec] = alcanceSectorWhere($db, 'v');

$sql = "SELECT v.*, s.nombre_sector FROM via v JOIN sector s ON v.id_sector = s.id_sector";
$params = [];
$conds = [];
if ($sectorFilter > 0) {
    $conds[] = "v.id_sector = ?";
    $params[] = $sectorFilter;
}
if ($whereSec !== '') {
    $conds[] = substr($whereSec, 4); // quitar el 'AND ' inicial
    $params = array_merge($params, $paramsSec);
}
if ($conds) {
    $sql .= " WHERE " . implode(' AND ', $conds);
}
$sql .= " ORDER BY s.nombre_sector, v.tipo_via, v.nombre_via";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$vias = $stmt->fetchAll();

// Filtrar lista de sectores del filtro según alcance
$todosSectores = $db->query("SELECT id_sector, nombre_sector FROM sector WHERE estado = 'ACTIVO' ORDER by nombre_sector")->fetchAll();
$sectores = [];
foreach ($todosSectores as $s) {
    if ($idsSector === null || in_array((int)$s['id_sector'], $idsSector, true)) {
        $sectores[] = $s;
    }
}
?>

<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Vías del Sistema</h1>
        <p class="text-gray-500">Padrón de calles, avenidas y pasajes del casco urbano de Pampas.</p>
    </div>
    <?php if (in_array($_SESSION['user_role'], ['Administrador', 'Operador'], true)): ?>
    <a href="<?php echo BASE_URL; ?>/modules/vias/crear.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-bold text-sm transition-colors shadow-sm flex items-center w-fit">
        <i class="fa-solid fa-plus mr-2"></i> Nueva Vía
    </a>
    <?php endif; ?>
</div>

<!-- Filtros -->
<div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-8 flex items-center gap-4">
    <form method="GET" class="flex items-center gap-3">
        <label for="sector" class="text-xs font-semibold text-gray-400 uppercase">Filtrar por sector:</label>
        <select name="sector" id="sector" class="bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2" onchange="this.form.submit()">
            <option value="0">Todos los sectores</option>
            <?php foreach ($sectores as $s): ?>
            <option value="<?php echo $s['id_sector']; ?>" <?php echo $sectorFilter == $s['id_sector'] ? 'selected' : ''; ?>>
                <?php echo sanitize($s['nombre_sector']); ?>
            </option>
            <?php endforeach; ?>
        </select>
    </form>
    <span class="text-xs text-gray-400 ml-auto">Total: <span class="font-bold text-gray-600"><?php echo count($vias); ?> vías</span></span>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50">
        <h2 class="font-bold text-gray-700 flex items-center">
            <i class="fa-solid fa-road mr-2 text-blue-600"></i> Listado de Vías Registradas
        </h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold">
                <tr>
                    <th class="px-6 py-3">ID</th>
                    <th class="px-6 py-3">Sector</th>
                    <th class="px-6 py-3">Tipo</th>
                    <th class="px-6 py-3">Nombre de la Vía</th>
                    <th class="px-6 py-3 text-center">Estado</th>
                    <th class="px-6 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($vias as $v): ?>
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-6 py-4 text-gray-400 font-mono text-xs">#<?php echo $v['id_via']; ?></td>
                    <td class="px-6 py-4 font-medium text-gray-700"><?php echo sanitize($v['nombre_sector']); ?></td>
                    <td class="px-6 py-4">
                        <span class="px-2 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-700">
                            <?php echo $v['tipo_via']; ?>
                        </span>
                    </td>
                    <td class="px-6 py-4 text-gray-800 font-semibold"><?php echo sanitize($v['nombre_via']); ?></td>
                    <td class="px-6 py-4 text-center">
                        <?php if ($v['estado'] === 'ACTIVO'): ?>
                            <span class="px-2 py-1 rounded-full text-xs font-bold bg-green-100 text-green-700">Activo</span>
                        <?php else: ?>
                            <span class="px-2 py-1 rounded-full text-xs font-bold bg-gray-100 text-gray-500">Inactivo</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-6 py-4 text-right space-x-2">
                        <?php if (in_array($_SESSION['user_role'], ['Administrador', 'Operador'], true)): ?>
                        <a href="<?php echo BASE_URL; ?>/modules/vias/editar.php?id=<?php echo $v['id_via']; ?>" class="text-blue-600 hover:text-blue-800 p-2 transition-colors" title="Editar">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </a>
                        <?php endif; ?>
                        <?php if ($_SESSION['user_role'] === 'Administrador'): ?>
                        <a href="<?php echo BASE_URL; ?>/modules/vias/index.php?delete=<?php echo $v['id_via']; ?>" class="text-red-600 hover:text-red-800 p-2 transition-colors" title="Eliminar" onclick="return confirm('¿Eliminar esta vía?')">
                            <i class="fa-solid fa-trash-can"></i>
                        </a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>