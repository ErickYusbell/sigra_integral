<?php
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['Administrador']);
require_once __DIR__ . '/../../includes/header.php';
$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM usuario WHERE id_usuario = ?");
$stmt->execute([$id]);
$usuario = $stmt->fetch();

if (!$usuario) {
    setFlash('danger', 'Usuario no encontrado.');
    header('Location: ' . BASE_URL . '/modules/usuarios/index.php');
    exit;
}

$roles = $db->query("SELECT id_rol, nombre_rol FROM rol ORDER BY nombre_rol")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_rol = (int)($_POST['id_rol'] ?? 0);
    $username = sanitize($_POST['username'] ?? '');
    $nombres = sanitize($_POST['nombres'] ?? '');
    $apellidos = sanitize($_POST['apellidos'] ?? '');
    $estado = sanitize($_POST['estado'] ?? 'ACTIVO');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($nombres) || empty($apellidos) || $id_rol === 0) {
        setFlash('danger', 'Todos los campos son obligatorios.');
    } else {
        try {
            if (!empty($password)) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("UPDATE usuario SET id_rol = ?, username = ?, password_hash = ?, nombres = ?, apellidos = ?, estado = ? WHERE id_usuario = ?");
                $stmt->execute([$id_rol, $username, $hash, $nombres, $apellidos, $estado, $id]);
            } else {
                $stmt = $db->prepare("UPDATE usuario SET id_rol = ?, username = ?, nombres = ?, apellidos = ?, estado = ? WHERE id_usuario = ?");
                $stmt->execute([$id_rol, $username, $nombres, $apellidos, $estado, $id]);
            }
            setFlash('success', 'Usuario actualizado correctamente.');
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
        <h1 class="text-3xl font-bold text-gray-800">Editar Usuario</h1>
        <p class="text-gray-500">Actualice los datos de <span class="font-semibold text-blue-600"><?php echo sanitize($usuario['username']); ?></span>.</p>
    </div>
    <a href="<?php echo BASE_URL; ?>/modules/usuarios/index.php" class="bg-gray-100 hover:bg-gray-200 text-gray-600 px-4 py-2 rounded-lg font-bold text-sm transition-colors flex items-center self-start md:self-auto">
        <i class="fa-solid fa-arrow-left mr-2"></i> Volver al Listado
    </a>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between">
        <h2 class="font-bold text-gray-700 flex items-center">
            <i class="fa-solid fa-user-pen mr-2 text-blue-600"></i> Datos del Usuario
        </h2>
        <span class="text-xs font-semibold text-gray-400 font-mono">#<?php echo $usuario['id_usuario']; ?></span>
    </div>

    <form method="POST">
        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label for="id_rol" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Rol *</label>
                <select id="id_rol" name="id_rol" required class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5">
                    <?php foreach ($roles as $r): ?>
                    <option value="<?php echo $r['id_rol']; ?>" <?php echo $usuario['id_rol'] == $r['id_rol'] ? 'selected' : ''; ?>>
                        <?php echo sanitize($r['nombre_rol']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="username" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Nombre de Usuario *</label>
                <input type="text" id="username" name="username" required value="<?php echo sanitize($usuario['username']); ?>"
                       class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5">
            </div>
            <div>
                <label for="password" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Nueva Contraseña</label>
                <input type="password" id="password" name="password" placeholder="Dejar vacío para no cambiar"
                       class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5">
                <p class="mt-2 text-xs text-gray-400">
                    <i class="fa-solid fa-circle-info mr-1"></i>
                    Deje este campo vacío para conservar la contraseña actual.
                </p>
            </div>
            <div>
                <label for="estado" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Estado</label>
                <select id="estado" name="estado" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5">
                    <option value="ACTIVO" <?php echo $usuario['estado'] === 'ACTIVO' ? 'selected' : ''; ?>>ACTIVO</option>
                    <option value="INACTIVO" <?php echo $usuario['estado'] === 'INACTIVO' ? 'selected' : ''; ?>>INACTIVO</option>
                </select>
            </div>
            <div>
                <label for="nombres" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Nombres *</label>
                <input type="text" id="nombres" name="nombres" required value="<?php echo sanitize($usuario['nombres']); ?>"
                       class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5">
            </div>
            <div>
                <label for="apellidos" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Apellidos *</label>
                <input type="text" id="apellidos" name="apellidos" required value="<?php echo sanitize($usuario['apellidos']); ?>"
                       class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5">
            </div>
        </div>

        <div class="px-6 py-4 bg-gray-50/50 border-t border-gray-100 flex justify-end gap-3">
            <a href="<?php echo BASE_URL; ?>/modules/usuarios/index.php" class="bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-bold py-2.5 px-6 rounded-lg transition-colors">Cancelar</a>
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2.5 px-6 rounded-lg transition-colors shadow-sm">
                <i class="fa-solid fa-floppy-disk mr-2"></i> Actualizar Usuario
            </button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
