<?php
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['Administrador', 'Operador']);
require_once __DIR__ . '/../../includes/header.php';
$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM via WHERE id_via = ?");
$stmt->execute([$id]);
$via = $stmt->fetch();

if (!$via) {
    setFlash('danger', 'Vía no encontrada.');
    header('Location: ' . BASE_URL . '/modules/vias/index.php');
    exit;
}

$sectores = $db->query("SELECT id_sector, nombre_sector FROM sector WHERE estado = 'ACTIVO' ORDER BY nombre_sector")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_sector = (int)($_POST['id_sector'] ?? 0);
    $tipo_via = sanitize($_POST['tipo_via'] ?? '');
    $nombre_via = sanitize($_POST['nombre_via'] ?? '');
    $estado = sanitize($_POST['estado'] ?? 'ACTIVO');

    if (empty($nombre_via) || $id_sector === 0) {
        setFlash('danger', 'Sector y nombre de la vía son obligatorios.');
    } else {
        try {
            $stmt = $db->prepare("UPDATE via SET id_sector = ?, tipo_via = ?, nombre_via = ?, estado = ? WHERE id_via = ?");
            $stmt->execute([$id_sector, $tipo_via, $nombre_via, $estado, $id]);
            setFlash('success', 'Vía actualizada correctamente.');
            header('Location: ' . BASE_URL . '/modules/vias/index.php');
            exit;
        } catch (PDOException $e) {
            setFlash('danger', 'Error: ' . $e->getMessage());
        }
    }
}
?>

<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Editar Vía</h1>
        <p class="text-gray-500">Actualice los datos de <span class="font-semibold text-blue-600"><?php echo sanitize($via['nombre_via']); ?></span>.</p>
    </div>
    <a href="<?php echo BASE_URL; ?>/modules/vias/index.php" class="bg-gray-100 hover:bg-gray-200 text-gray-600 px-4 py-2 rounded-lg font-bold text-sm transition-colors flex items-center self-start md:self-auto">
        <i class="fa-solid fa-arrow-left mr-2"></i> Volver al Listado
    </a>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between">
        <h2 class="font-bold text-gray-700 flex items-center">
            <i class="fa-solid fa-road mr-2 text-blue-600"></i> Datos de la Vía
        </h2>
        <span class="text-xs font-semibold text-gray-400 font-mono">#<?php echo $via['id_via']; ?></span>
    </div>

    <form method="POST">
        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label for="id_sector" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Sector *</label>
                <select id="id_sector" name="id_sector" required class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5">
                    <?php foreach ($sectores as $s): ?>
                    <option value="<?php echo $s['id_sector']; ?>" <?php echo $via['id_sector'] == $s['id_sector'] ? 'selected' : ''; ?>>
                        <?php echo sanitize($s['nombre_sector']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="tipo_via" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Tipo de Vía *</label>
                <select id="tipo_via" name="tipo_via" required class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5">
                    <?php foreach (['CALLE','AVENIDA','JIRON','PASAJE','PROLONGACION','OTRO'] as $t): ?>
                    <option value="<?php echo $t; ?>" <?php echo $via['tipo_via'] === $t ? 'selected' : ''; ?>><?php echo $t; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="md:col-span-2">
                <label for="nombre_via" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Nombre de la Vía *</label>
                <input type="text" id="nombre_via" name="nombre_via" required value="<?php echo sanitize($via['nombre_via']); ?>"
                       class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5">
            </div>
            <div>
                <label for="estado" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Estado</label>
                <select id="estado" name="estado" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5">
                    <option value="ACTIVO" <?php echo $via['estado'] === 'ACTIVO' ? 'selected' : ''; ?>>ACTIVO</option>
                    <option value="INACTIVO" <?php echo $via['estado'] === 'INACTIVO' ? 'selected' : ''; ?>>INACTIVO</option>
                </select>
            </div>
        </div>

        <div class="px-6 py-4 bg-gray-50/50 border-t border-gray-100 flex justify-between items-center">
            <a href="<?php echo BASE_URL; ?>/modules/vias/index.php?delete=<?php echo $via['id_via']; ?>" onclick="return confirm('¿Eliminar esta vía? Esta acción no se puede deshacer.')" class="text-red-600 hover:text-red-800 text-sm font-medium transition-colors">
                <i class="fa-solid fa-trash-can mr-1"></i> Eliminar
            </a>
            <div class="flex gap-3">
                <a href="<?php echo BASE_URL; ?>/modules/vias/index.php" class="bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-bold py-2.5 px-6 rounded-lg transition-colors">Cancelar</a>
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2.5 px-6 rounded-lg transition-colors shadow-sm">
                    <i class="fa-solid fa-floppy-disk mr-2"></i> Actualizar
                </button>
            </div>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
