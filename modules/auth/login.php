<?php
require_once __DIR__ . '/../../includes/functions.php';

if (isset($_SESSION['user_id'])) { header('Location: ' . BASE_URL . '/index.php'); exit; }

$error = '';
$aviso = '';
if (isset($_GET['expirada'])) $aviso = 'Su sesión se cerró por inactividad. Vuelva a ingresar.';
elseif (isset($_GET['sesion'])) $aviso = 'Su sesión ya no es válida (otro inicio de sesión o usuario inactivo). Vuelva a ingresar.';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $db = getDB();
    $ip = substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45);
    $intentosMax = max(1, (int)param('intentos_acceso_fallidos', 5));
    $bloqueoMin = max(1, (int)param('bloqueo_acceso_min', 15));

    if (empty($username) || empty($password)) {
        $error = 'Ingrese usuario y contraseña.';
    } else {
        $stmt = $db->prepare("SELECT COUNT(*) FROM acceso_intento ai WHERE ai.username = ? AND ai.ip = ? AND ai.exitoso = 0
              AND ai.fecha_hora > DATE_SUB(NOW(), INTERVAL ? MINUTE)
              AND ai.fecha_hora > COALESCE((SELECT MAX(s.fecha_hora) FROM acceso_intento s WHERE s.username = ? AND s.exitoso = 1),'1970-01-01')");
        $stmt->execute([$username, $ip, $bloqueoMin, $username]);
        $fallidos = (int)$stmt->fetchColumn();

        $stmtU = $db->prepare("SELECT u.*, r.nombre_rol FROM usuario u JOIN rol r ON u.id_rol = r.id_rol WHERE u.username = ? LIMIT 1");
        $stmtU->execute([$username]);
        $user = $stmtU->fetch();

        if ($user && !empty($user['bloqueado_hasta']) && strtotime($user['bloqueado_hasta']) > time()) {
            $error = 'Cuenta bloqueada temporalmente por intentos fallidos. Intente más tarde o contacte al Administrador.';
        } elseif ($fallidos >= $intentosMax) {
            if ($user) { $db->prepare("UPDATE usuario SET bloqueado_hasta = DATE_ADD(NOW(), INTERVAL ? MINUTE) WHERE id_usuario = ?")->execute([$bloqueoMin, (int)$user['id_usuario']]); }
            $error = 'Demasiados intentos fallidos. Espere ' . $bloqueoMin . ' minutos o contacte al Administrador.';
        } else {
            if ($user && $user['estado'] !== 'ACTIVO') {
                $error = 'Usuario inactivo/suspendido. Contacte al Administrador.';
            } elseif ($user && password_verify($password, $user['password_hash'])) {
                $token = bin2hex(random_bytes(32));
                $db->prepare("UPDATE usuario SET sesion_token = ?, ultimo_acceso = NOW(), intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id_usuario = ?")->execute([$token, $user['id_usuario']]);
                $db->prepare("INSERT INTO acceso_intento (username, ip, exitoso, fecha_hora) VALUES (?, ?, 1, NOW())")->execute([$username, $ip]);
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id_usuario'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['nombres'] = $user['nombres'];
                $_SESSION['apellidos'] = $user['apellidos'];
                $_SESSION['user_role'] = $user['nombre_rol'];
                $_SESSION['role_name'] = $user['nombre_rol'];
                $_SESSION['id_personal'] = $user['id_personal'] ?? null;
                $_SESSION['sesion_token'] = $token;
                $_SESSION['last_activity'] = time();
                $_SESSION['debe_cambiar_clave'] = !empty($user['debe_cambiar_clave']);
                audit_event('auth','login','usuario',$user['id_usuario'],['username'=>$username]);
                if (!empty($user['debe_cambiar_clave'])) header('Location: ' . BASE_URL . '/modules/usuarios/cambiar_clave.php?obligatorio=1');
                else header('Location: ' . BASE_URL . '/index.php');
                exit;
            }
            $db->prepare("INSERT INTO acceso_intento (username, ip, exitoso, fecha_hora) VALUES (?, ?, 0, NOW())")->execute([$username, $ip]);
            if ($user) {
                $db->prepare("UPDATE usuario SET intentos_fallidos = COALESCE(intentos_fallidos,0)+1, bloqueado_hasta = CASE WHEN COALESCE(intentos_fallidos,0)+1 >= ? THEN DATE_ADD(NOW(), INTERVAL ? MINUTE) ELSE bloqueado_hasta END WHERE id_usuario=?")
                   ->execute([$intentosMax,$bloqueoMin,(int)$user['id_usuario']]);
            }
            $restantes = max(0, $intentosMax - $fallidos - 1);
            $error = 'Usuario o contraseña incorrectos.' . ($restantes > 0 && $restantes <= 2 ? ' Le quedan ' . $restantes . ' intento(s).' : '');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión | SIGRA Pampas</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="<?php echo BASE_URL; ?>/assets/js/tailwind-config.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@500;600;700&family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/theme.css">
</head>
<body>
    <div class="min-h-screen flex items-center justify-center p-4 py-10">
        <div class="w-full max-w-5xl bg-white rounded-xl shadow-xl border border-gray-200 overflow-hidden grid grid-cols-1 lg:grid-cols-2">
            <div class="hidden lg:flex flex-col justify-between bg-blue-950 text-white p-10 relative overflow-hidden">
                <i class="fa-solid fa-droplet absolute -right-16 -bottom-20 text-[260px] leading-none text-white/[0.035]"></i>
                <div class="relative">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 rounded-md bg-yellow-500 flex items-center justify-center"><i class="fa-solid fa-droplet text-blue-950 text-lg"></i></div>
                        <div>
                            <h1 class="brand-wordmark text-xl font-bold text-white leading-none">SIGRA</h1>
                            <p class="text-[10px] text-blue-300 uppercase font-semibold tracking-[0.18em] mt-1.5">MPT · Agua potable</p>
                        </div>
                    </div>
                    <div class="w-10 h-0.5 bg-yellow-500 mt-10 mb-6"></div>
                    <h2 class="text-3xl font-bold leading-tight text-white">Sistema Integral de Gestión<br>del Servicio de Agua<br>Potable</h2>
                    <p class="mt-4 text-blue-200 text-sm leading-relaxed">Municipalidad Provincial de Tayacaja - Pampas, Huancavelica</p>
                </div>
                <div class="relative mt-12 space-y-3 text-sm text-blue-200 border-t border-white/10 pt-6">
                    <p class="flex items-center"><i class="fa-solid fa-check text-yellow-500 mr-3 w-4 text-xs"></i> Estado del servicio y cortes por sector</p>
                    <p class="flex items-center"><i class="fa-solid fa-check text-yellow-500 mr-3 w-4 text-xs"></i> Contingencia por cisterna y control operativo</p>
                    <p class="flex items-center"><i class="fa-solid fa-check text-yellow-500 mr-3 w-4 text-xs"></i> Medición, reclamos y trazabilidad</p>
                </div>
            </div>
            <div class="p-8 sm:p-12 flex flex-col justify-center">
                <div class="lg:hidden mb-8 flex items-center gap-3">
                    <div class="w-10 h-10 rounded-md bg-blue-950 flex items-center justify-center"><i class="fa-solid fa-droplet text-yellow-500 text-base"></i></div>
                    <div><h1 class="brand-wordmark text-lg font-bold text-blue-950">SIGRA</h1><p class="text-[10px] text-gray-400 uppercase font-semibold tracking-[0.16em] mt-1">MPT · Agua potable</p></div>
                </div>
                <div class="mb-8"><h2 class="text-2xl font-bold text-gray-800">Iniciar sesión</h2><p class="text-gray-500 text-sm mt-1">Ingrese sus credenciales para acceder al panel.</p></div>
                <?php if ($aviso): ?><div class="mb-6 flex items-start gap-3 bg-amber-50 border border-amber-200 text-amber-800 text-sm rounded-lg p-3.5"><i class="fa-solid fa-clock-rotate-left mt-0.5"></i><span><?php echo sanitize($aviso); ?></span></div><?php endif; ?>
                <?php if ($error): ?><div class="mb-6 flex items-start gap-3 bg-red-50 border border-red-200 text-red-700 text-sm rounded-lg p-3.5"><i class="fa-solid fa-circle-exclamation mt-0.5"></i><span><?php echo sanitize($error); ?></span></div><?php endif; ?>
                <form method="POST" action="" class="space-y-5">
                    <div>
                        <label for="username" class="block text-[11px] font-semibold text-gray-500 uppercase tracking-[0.08em] mb-1.5">Usuario</label>
                        <div class="relative"><span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400"><i class="fa-solid fa-user text-xs"></i></span>
                        <input type="text" id="username" name="username" required autofocus placeholder="Nombre de usuario" class="w-full bg-white border border-gray-300 text-gray-800 text-sm rounded-md focus:ring-blue-600 focus:border-blue-600 block pl-9 p-2.5"></div>
                    </div>
                    <div>
                        <label for="password" class="block text-[11px] font-semibold text-gray-500 uppercase tracking-[0.08em] mb-1.5">Contraseña</label>
                        <div class="relative"><span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400"><i class="fa-solid fa-lock text-xs"></i></span>
                        <input type="password" id="password" name="password" required placeholder="••••••••" class="w-full bg-white border border-gray-300 text-gray-800 text-sm rounded-md focus:ring-blue-600 focus:border-blue-600 block pl-9 p-2.5"></div>
                    </div>
                    <button type="submit" class="w-full bg-blue-800 hover:bg-blue-900 text-white text-sm font-semibold py-2.5 px-6 rounded-md transition-colors"><i class="fa-solid fa-right-to-bracket mr-2"></i> Ingresar</button>
                </form>
                <div class="mt-8 pt-6 border-t border-gray-200">
                    <p class="text-[10px] text-gray-400 uppercase font-semibold tracking-[0.12em] mb-2">Credenciales de demostración</p>
                    <div class="flex flex-wrap gap-2 text-xs">
                        <span class="inline-flex items-center gap-1.5 bg-gray-50 border border-gray-200 text-gray-600 rounded px-2.5 py-1.5"><i class="fa-solid fa-user-shield text-blue-700"></i> <code>admin / admin123</code></span>
                        <span class="inline-flex items-center gap-1.5 bg-gray-50 border border-gray-200 text-gray-600 rounded px-2.5 py-1.5"><i class="fa-solid fa-user text-blue-700"></i> <code>operador1 / operador123</code></span>
                    </div>
                </div>
                <p class="mt-6 text-center text-[11px] text-gray-400"><?php echo date('Y'); ?> Municipalidad Provincial de Tayacaja<br>Sistema Integral de Gestión del Servicio de Agua Potable</p>
            </div>
        </div>
    </div>
</body>
</html>
