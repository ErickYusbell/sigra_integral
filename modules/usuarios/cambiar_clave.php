<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
$db = getDB();
$obligatorio = isset($_GET['obligatorio']);
$msg = '';$err='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $actual = $_POST['actual'] ?? '';
  $nueva = $_POST['nueva'] ?? '';
  $nueva2 = $_POST['nueva2'] ?? '';
  $st=$db->prepare("SELECT password_hash FROM usuario WHERE id_usuario=?");
  $st->execute([$_SESSION['user_id']]);
  $u=$st->fetch();
  if(!$u || !password_verify($actual, $u['password_hash'])) $err='La contraseña actual no es correcta.';
  elseif(strlen($nueva) < 8) $err='La nueva contraseña debe tener al menos 8 caracteres.';
  elseif($nueva !== $nueva2) $err='La confirmación no coincide.';
  else {
    $db->prepare("UPDATE usuario SET password_hash=?, debe_cambiar_clave=0 WHERE id_usuario=?")->execute([password_hash($nueva, PASSWORD_DEFAULT), $_SESSION['user_id']]);
    $_SESSION['debe_cambiar_clave']=false;
    audit_event('usuarios','cambiar_clave','usuario',$_SESSION['user_id']);
    setFlash('success','Contraseña actualizada.');
    header('Location: '.BASE_URL.'/index.php'); exit;
  }
}
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="max-w-xl mx-auto">
  <h1 class="text-2xl font-bold text-gray-800 mb-2">Cambiar contraseña</h1>
  <p class="text-gray-500 mb-6"><?php echo $obligatorio ? 'Debe cambiar su contraseña para continuar (primer ingreso / restablecimiento).' : 'Actualice su contraseña.'; ?></p>
  <?php if($err): ?><div class="mb-4 bg-red-50 border border-red-200 text-red-700 text-sm rounded-lg p-3"><?php echo sanitize($err); ?></div><?php endif; ?>
  <form method="POST" class="bg-white rounded-xl border border-gray-100 shadow-sm p-6 space-y-4">
    <div><label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Contraseña actual</label><input type="password" name="actual" required class="w-full border border-gray-300 rounded-md p-2.5 text-sm"></div>
    <div><label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Nueva contraseña</label><input type="password" name="nueva" required minlength="8" class="w-full border border-gray-300 rounded-md p-2.5 text-sm"></div>
    <div><label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Confirmar nueva contraseña</label><input type="password" name="nueva2" required minlength="8" class="w-full border border-gray-300 rounded-md p-2.5 text-sm"></div>
    <button class="bg-blue-700 hover:bg-blue-800 text-white text-sm font-semibold py-2.5 px-5 rounded-md">Guardar</button>
  </form>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
