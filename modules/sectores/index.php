<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Administrador', 'Operador']);
require_once __DIR__ . '/../../includes/header.php';
$db = getDB();

// Handle delete
if (isset($_GET['delete']) && $_SESSION['user_role'] === 'Administrador') {
    $id = (int)$_GET['delete'];
    try {
        $stmt = $db->prepare("DELETE FROM sector WHERE id_sector = ?");
        $stmt->execute([$id]);
        setFlash('success', 'Sector eliminado correctamente.');
    } catch (PDOException $e) {
        setFlash('danger', 'No se puede eliminar: el sector tiene vías o programaciones asociadas.');
    }
    header('Location: ' . BASE_URL . '/modules/sectores/index.php');
    exit;
}

[$whereSec, $paramsSec] = alcanceSectorWhere($db, 's');
$sectores = $db->prepare("SELECT s.*, COUNT(v.id_via) AS total_vias FROM sector s LEFT JOIN via v ON s.id_sector = v.id_sector WHERE 1=1 {$whereSec} GROUP BY s.id_sector ORDER BY s.nombre_sector");
$sectores->execute($paramsSec);
$sectores = $sectores->fetchAll();
?>

<div class="mb-8 flex justify-between items-center">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Sectores de Reparto</h1>
        <p class="text-gray-500">Gestión del padrón de sectores del casco urbano de Pampas.</p>
    </div>
    <?php if ($_SESSION['user_role'] === 'Administrador'): ?>
    <a href="<?php echo BASE_URL; ?>/modules/sectores/crear.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-bold text-sm transition-colors shadow-sm flex items-center">
        <i class="fa-solid fa-plus mr-2"></i> Nuevo Sector
    </a>
    <?php endif; ?>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50">
        <h2 class="font-bold text-gray-700 flex items-center">
            <i class="fa-solid fa-list-check mr-2 text-blue-600"></i> Listado de Sectores Activos
        </h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold">
                <tr>
                    <th class="px-6 py-3">ID</th>
                    <th class="px-6 py-3">Nombre del Sector</th>
                    <th class="px-6 py-3">Descripción</th>
                    <th class="px-6 py-3 text-center">Vías Asociadas</th>
                    <th class="px-6 py-3 text-center">Estado</th>
                    <th class="px-6 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($sectores as $s): ?>
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-6 py-4 text-gray-400 font-mono text-xs">#<?php echo $s['id_sector']; ?></td>
                    <td class="px-6 py-4 font-semibold text-gray-800"><?php echo sanitize($s['nombre_sector']); ?></td>
                    <td class="px-6 py-4 text-gray-600 italic"><?php echo sanitize($s['descripcion'] ?? 'Sin descripción'); ?></td>
                    <td class="px-6 py-4 text-center">
                        <span class="bg-blue-100 text-blue-700 px-2 py-1 rounded-full text-xs font-bold">
                            <?php echo $s['total_vias']; ?> Vías
                        </span>
                    </td>
                    <td class="px-6 py-4 text-center">
                        <?php if ($s['estado'] === 'ACTIVO'): ?>
                            <span class="px-2 py-1 rounded-full text-xs font-bold bg-green-100 text-green-700">Activo</span>
                        <?php else: ?>
                            <span class="px-2 py-1 rounded-full text-xs font-bold bg-gray-100 text-gray-500">Inactivo</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-6 py-4 text-right space-x-2">
                        <a href="<?php echo BASE_URL; ?>/modules/sectores/editar.php?id=<?php echo $s['id_sector']; ?>" class="text-blue-600 hover:text-blue-800 p-2 transition-colors" title="Editar">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </a>
                        <?php if ($_SESSION['user_role'] === 'Administrador'): ?>
                        <a href="<?php echo BASE_URL; ?>/modules/sectores/index.php?delete=<?php echo $s['id_sector']; ?>" class="text-red-600 hover:text-red-800 p-2 transition-colors" title="Eliminar" onclick="return confirm('¿Está seguro de eliminar este sector? Esta acción no se puede deshacer.')">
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