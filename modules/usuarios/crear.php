<?php
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['Administrador']);
require_once __DIR__ . '/../../includes/header.php';
$db = getDB();

$roles = $db->query("SELECT id_rol, nombre_rol FROM rol ORDER BY nombre_rol")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_rol = (int)($_POST['id_rol'] ?? 0);
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $nombres = sanitize($_POST['nombres'] ?? '');
    $apellidos = sanitize($_POST['apellidos'] ?? '');
    $estado = sanitize($_POST['estado'] ?? 'ACTIVO');

    if (empty($username) || empty($password) || empty($nombres) || empty($apellidos) || $id_rol === 0) {
        setFlash('danger', 'Todos los campos son obligatorios.');
    } else {
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO usuario (id_rol, username, password_hash, nombres, apellidos, estado) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$id_rol, $username, $hash, $nombres, $apellidos, $estado]);
            setFlash('success', 'Usuario creado correctamente.');
            header('Location: ' . BASE_URL . '/modules/usuarios/index.php');
            exit;
        } catch (PDOException $e) {
            setFlash('danger', 'Error: ' . $e->getMessage());
        }
    }
}
?>

<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Nuevo Usuario</h1>
        <p class="text-gray-500">Cree una cuenta de acceso al sistema y asígnele un rol.</p>
    </div>
    <a href="<?php echo BASE_URL; ?>/modules/usuarios/index.php" class="bg-gray-100 hover:bg-gray-200 text-gray-600 px-4 py-2 rounded-lg font-bold text-sm transition-colors flex items-center self-start md:self-auto">
        <i class="fa-solid fa-arrow-left mr-2"></i> Volver al Listado
    </a>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50">
        <h2 class="font-bold text-gray-700 flex items-center">
            <i class="fa-solid fa-user-plus mr-2 text-blue-600"></i> Datos del Usuario
        </h2>
    </div>

    <form method="POST">
        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label for="id_rol" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Rol *</label>
                <select id="id_rol" name="id_rol" required class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5">
                    <option value="">Seleccione un rol</option>
                    <?php foreach ($roles as $r): ?>
                    <option value="<?php echo $r['id_rol']; ?>"><?php echo sanitize($r['nombre_rol']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="username" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Nombre de Usuario *</label>
                <input type="text" id="username" name="username" required placeholder="Ej: operador2"
                       class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5">
            </div>
            <div>
                <label for="password" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Contraseña *</label>
                <input type="password" id="password" name="password" required placeholder="Contraseña de acceso"
                       class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5">
            </div>
            <div>
                <label for="estado" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Estado</label>
                <select id="estado" name="estado" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5">
                    <option value="ACTIVO">ACTIVO</option>
                    <option value="INACTIVO">INACTIVO</option>
                </select>
            </div>
            <div>
                <label for="nombres" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Nombres *</label>
                <input type="text" id="nombres" name="nombres" required placeholder="Nombres"
                       class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5">
            </div>
            <div>
                <label for="apellidos" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Apellidos *</label>
                <input type="text" id="apellidos" name="apellidos" required placeholder="Apellidos"
                       class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5">
            </div>
        </div>

        <div class="px-6 py-4 bg-gray-50/50 border-t border-gray-100 flex justify-end gap-3">
            <a href="<?php echo BASE_URL; ?>/modules/usuarios/index.php" class="bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-bold py-2.5 px-6 rounded-lg transition-colors">Cancelar</a>
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2.5 px-6 rounded-lg transition-colors shadow-sm">
                <i class="fa-solid fa-floppy-disk mr-2"></i> Crear Usuario
            </button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
