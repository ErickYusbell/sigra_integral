<?php
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['Administrador']);
require_once __DIR__ . '/../../includes/header.php';
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = sanitize($_POST['nombre_sector'] ?? '');
    $desc = sanitize($_POST['descripcion'] ?? '');
    $estado = sanitize($_POST['estado'] ?? 'ACTIVO');

    if (empty($nombre)) {
        setFlash('danger', 'El nombre del sector es obligatorio.');
    } else {
        try {
            $stmt = $db->prepare("INSERT INTO sector (nombre_sector, descripcion, estado) VALUES (?, ?, ?)");
            $stmt->execute([$nombre, $desc, $estado]);
            setFlash('success', 'Sector creado correctamente.');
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
        <h1 class="text-3xl font-bold text-gray-800">Nuevo Sector</h1>
        <p class="text-gray-500">Registro de un nuevo sector de reparto del casco urbano de Pampas.</p>
    </div>
    <a href="<?php echo BASE_URL; ?>/modules/sectores/index.php" class="bg-gray-100 hover:bg-gray-200 text-gray-600 px-4 py-2 rounded-lg font-bold text-sm transition-colors flex items-center self-start md:self-auto">
        <i class="fa-solid fa-arrow-left mr-2"></i> Volver al Listado
    </a>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50">
        <h2 class="font-bold text-gray-700 flex items-center">
            <i class="fa-solid fa-map-location-dot mr-2 text-blue-600"></i> Datos del Sector
        </h2>
    </div>

    <form method="POST">
        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="md:col-span-2">
                <label for="nombre_sector" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Nombre del Sector *</label>
                <input type="text" id="nombre_sector" name="nombre_sector" required placeholder="Ej: CHALAMPAMPA"
                       class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5">
            </div>
            <div class="md:col-span-2">
                <label for="descripcion" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Descripción</label>
                <textarea id="descripcion" name="descripcion" rows="3" placeholder="Descripción del sector"
                          class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5 resize-y"></textarea>
            </div>
            <div>
                <label for="estado" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Estado</label>
                <select id="estado" name="estado" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5">
                    <option value="ACTIVO">ACTIVO</option>
                    <option value="INACTIVO">INACTIVO</option>
                </select>
            </div>
        </div>

        <div class="px-6 py-4 bg-gray-50/50 border-t border-gray-100 flex justify-end gap-3">
            <a href="<?php echo BASE_URL; ?>/modules/sectores/index.php" class="bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-bold py-2.5 px-6 rounded-lg transition-colors">Cancelar</a>
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2.5 px-6 rounded-lg transition-colors shadow-sm">
                <i class="fa-solid fa-floppy-disk mr-2"></i> Guardar
            </button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
