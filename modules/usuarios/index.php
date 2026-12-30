<?php
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['Administrador']);
require_once __DIR__ . '/../../includes/header.php';
$db = getDB();

if (isset($_GET['baja']) && isAdminRole()) {
    $id = (int)$_GET['baja'];
    if ($id === (int)$_SESSION['user_id']) {
        setFlash('danger', 'No puede dar de baja su propio usuario.');
    } else {
        try {
            $stmt = $db->prepare("UPDATE usuario SET estado='BAJA', sesion_token=NULL WHERE id_usuario = ?");
            $stmt->execute([$id]);
            audit_event('usuarios','baja','usuario',$id);
            setFlash('success', 'Usuario dado de baja (baja lógica).');
        } catch (PDOException $e) {
            setFlash('danger', 'Error al dar de baja: ' . $e->getMessage());
        }
    }
    header('Location: ' . BASE_URL . '/modules/usuarios/index.php');
    exit;
}

$usuarios = $db->query("
    SELECT u.*, r.nombre_rol FROM usuario u JOIN rol r ON u.id_rol = r.id_rol ORDER BY u.id_usuario
")->fetchAll();

$totalUsuarios = count($usuarios);
$totalActivos = 0;
foreach ($usuarios as $u) { if ($u['estado'] === 'ACTIVO') { $totalActivos++; } }
?>

<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Gestión de Usuarios</h1>
        <p class="text-gray-500">Administración de usuarios y roles del sistema.</p>
    </div>
    <a href="<?php echo BASE_URL; ?>/modules/usuarios/crear.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-bold text-sm transition-colors shadow-sm flex items-center self-start md:self-auto">
        <i class="fa-solid fa-user-plus mr-2"></i> Nuevo Usuario
    </a>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 flex items-center">
        <div class="w-12 h-12 bg-blue-100 text-blue-600 rounded-lg flex items-center justify-center mr-4">
            <i class="fa-solid fa-users text-xl"></i>
        </div>
        <div>
            <div class="text-2xl font-bold text-gray-800"><?php echo $totalUsuarios; ?></div>
            <div class="text-xs font-medium text-gray-400 uppercase tracking-wider">Usuarios Registrados</div>
        </div>
    </div>
    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 flex items-center">
        <div class="w-12 h-12 bg-green-100 text-green-600 rounded-lg flex items-center justify-center mr-4">
            <i class="fa-solid fa-user-check text-xl"></i>
        </div>
        <div>
            <div class="text-2xl font-bold text-gray-800"><?php echo $totalActivos; ?></div>
            <div class="text-xs font-medium text-gray-400 uppercase tracking-wider">Usuarios Activos</div>
        </div>
    </div>
    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 flex items-center">
        <div class="w-12 h-12 bg-yellow-100 text-yellow-600 rounded-lg flex items-center justify-center mr-4">
            <i class="fa-solid fa-user-shield text-xl"></i>
        </div>
        <div>
            <div class="text-2xl font-bold text-gray-800"><?php echo sanitize($_SESSION['role_name']); ?></div>
            <div class="text-xs font-medium text-gray-400 uppercase tracking-wider">Sesión Actual</div>
        </div>
    </div>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between">
        <h2 class="font-bold text-gray-700 flex items-center">
            <i class="fa-solid fa-users-gear mr-2 text-blue-600"></i> Cuentas del Sistema
        </h2>
        <span class="text-xs font-semibold text-gray-400 uppercase"><?php echo $totalUsuarios; ?> cuentas</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold">
                <tr>
                    <th class="px-6 py-3">ID</th>
                    <th class="px-6 py-3">Usuario</th>
                    <th class="px-6 py-3">Nombres</th>
                    <th class="px-6 py-3">Apellidos</th>
                    <th class="px-6 py-3">Rol</th>
                    <th class="px-6 py-3 text-center">Estado</th>
                    <th class="px-6 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($usuarios as $u): ?>
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-6 py-4 text-gray-400 font-mono text-xs">#<?php echo $u['id_usuario']; ?></td>
                    <td class="px-6 py-4 font-semibold text-gray-800">
                        <?php echo sanitize($u['username']); ?>
                        <?php if ((int)$u['id_usuario'] === (int)$_SESSION['user_id']): ?>
                            <span class="ml-2 px-2 py-0.5 rounded-full text-[10px] font-bold bg-yellow-100 text-yellow-700 uppercase">Tú</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-6 py-4 text-gray-600"><?php echo sanitize($u['nombres']); ?></td>
                    <td class="px-6 py-4 text-gray-600"><?php echo sanitize($u['apellidos']); ?></td>
                    <td class="px-6 py-4">
                        <?php
                        $rolBadge = match($u['nombre_rol']) {
                            'Administrador' => 'bg-blue-100 text-blue-700',
                            'Operador' => 'bg-purple-100 text-purple-700',
                            'Consulta' => 'bg-gray-100 text-gray-700',
                            default => 'bg-gray-100 text-gray-700'
                        };
                        ?>
                        <span class="px-2 py-1 rounded-full text-xs font-bold <?php echo $rolBadge; ?>"><?php echo sanitize($u['nombre_rol']); ?></span>
                    </td>
                    <td class="px-6 py-4 text-center">
                        <span class="px-2 py-1 rounded-full text-xs font-bold <?php echo $u['estado'] === 'ACTIVO' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500'; ?>">
                            <?php echo $u['estado'] === 'ACTIVO' ? 'Activo' : 'Inactivo'; ?>
                        </span>
                    </td>
                    <td class="px-6 py-4 text-right space-x-2">
                        <a href="<?php echo BASE_URL; ?>/modules/usuarios/editar.php?id=<?php echo $u['id_usuario']; ?>" class="text-blue-600 hover:text-blue-800 p-2 transition-colors" title="Editar">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </a>
                        <?php if ((int)$u['id_usuario'] !== (int)$_SESSION['user_id']): ?>
                        <a href="<?php echo BASE_URL; ?>/modules/usuarios/index.php?baja=<?php echo $u['id_usuario']; ?>" class="text-red-600 hover:text-red-800 p-2 transition-colors" title="Eliminar" onclick="return confirm('¿Dar de baja este usuario? (baja lógica)')">
                            <i class="fa-solid fa-user-slash-can"></i>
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

