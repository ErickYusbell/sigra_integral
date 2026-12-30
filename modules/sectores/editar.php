<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Administrador']);
require_once __DIR__ . '/../../includes/header.php';
$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM sector WHERE id_sector = ?");
$stmt->execute([$id]);
$sector = $stmt->fetch();

if (!$sector) {
    setFlash('danger', 'Sector no encontrado.');
    header('Location: ' . BASE_URL . '/modules/sectores/index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = sanitize($_POST['nombre_sector'] ?? '');
    $desc = sanitize($_POST['descripcion'] ?? '');
    $estado = sanitize($_POST['estado'] ?? 'ACTIVO');

    if (empty($nombre)) {
        setFlash('danger', 'El nombre del sector es obligatorio.');
    } else {
        try {
            $stmt = $db->prepare("UPDATE sector SET nombre_sector = ?, descripcion = ?, estado = ? WHERE id_sector = ?");
            $stmt->execute([$nombre, $desc, $estado, $id]);
            setFlash('success', 'Sector actualizado correctamente.');
            header('Location: ' . BASE_URL . '/modules/sectores/index.php');
            exit;
        } catch (PDOException $e) {
            setFlash('danger', 'Error: ' . $e->getMessage());
        }
    }
}
?>

<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Editar Sector</h1>
        <p class="text-gray-500">Actualice los datos del sector <span class="font-semibold text-blue-600"><?php echo sanitize($sector['nombre_sector']); ?></span>.</p>
    </div>
    <a href="<?php echo BASE_URL; ?>/modules/sectores/index.php" class="bg-gray-100 hover:bg-gray-200 text-gray-600 px-4 py-2 rounded-lg font-bold text-sm transition-colors flex items-center self-start md:self-auto">
        <i class="fa-solid fa-arrow-left mr-2"></i> Volver al Listado
    </a>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between">
        <h2 class="font-bold text-gray-700 flex items-center">
            <i class="fa-solid fa-map-location-dot mr-2 text-blue-600"></i> Datos del Sector
        </h2>
        <span class="text-xs font-semibold text-gray-400 font-mono">#<?php echo $sector['id_sector']; ?></span>
    </div>

    <form method="POST">
        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="md:col-span-2">
                <label for="nombre_sector" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Nombre del Sector *</label>
                <input type="text" id="nombre_sector" name="nombre_sector" required value="<?php echo sanitize($sector['nombre_sector']); ?>"
                       class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5">
            </div>
            <div class="md:col-span-2">
                <label for="descripcion" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Descripción</label>
                <textarea id="descripcion" name="descripcion" rows="3"
                          class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5 resize-y"><?php echo sanitize($sector['descripcion'] ?? ''); ?></textarea>
            </div>
            <div>
                <label for="estado" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Estado</label>
                <select id="estado" name="estado" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5">
                    <option value="ACTIVO" <?php echo $sector['estado'] === 'ACTIVO' ? 'selected' : ''; ?>>ACTIVO</option>
                    <option value="INACTIVO" <?php echo $sector['estado'] === 'INACTIVO' ? 'selected' : ''; ?>>INACTIVO</option>
                </select>
            </div>
        </div>

        <div class="px-6 py-4 bg-gray-50/50 border-t border-gray-100 flex justify-between items-center">
            <a href="<?php echo BASE_URL; ?>/modules/sectores/index.php?delete=<?php echo $sector['id_sector']; ?>" onclick="return confirm('¿Eliminar este sector? Esta acción no se puede deshacer.')" class="text-red-600 hover:text-red-800 text-sm font-medium transition-colors">
                <i class="fa-solid fa-trash-can mr-1"></i> Eliminar
            </a>
            <div class="flex gap-3">
                <a href="<?php echo BASE_URL; ?>/modules/sectores/index.php" class="bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-bold py-2.5 px-6 rounded-lg transition-colors">Cancelar</a>
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2.5 px-6 rounded-lg transition-colors shadow-sm">
                    <i class="fa-solid fa-floppy-disk mr-2"></i> Actualizar
                </button>
            </div>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
