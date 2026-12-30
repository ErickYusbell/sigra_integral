<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Administrador','ADMIN_TI','JEFE_AGUA','ATENCION']);
$db=getDB(); $err=null;
if ($_SERVER['REQUEST_METHOD']==='POST') {
    try {
        $stmt=$db->prepare("INSERT INTO contacto_externo (entidad,nombre,cargo,telefono,email,tipo,observacion,estado) VALUES (?,?,?,?,?,?,?,?)");
        $stmt->execute([trim($_POST['entidad']??''), trim($_POST['nombre']??'')?:null, trim($_POST['cargo']??'')?:null, trim($_POST['telefono']??'')?:null, trim($_POST['email']??'')?:null, $_POST['tipo']??'OTRO', trim($_POST['observacion']??'')?:null, 'ACTIVO']);
        audit_event('contactos','crear','contacto_externo',$db->lastInsertId(),['entidad'=>$_POST['entidad']??'']);
        setFlash('success','Contacto registrado.'); header('Location: '.BASE_URL.'/modules/contactos/index.php'); exit;
    } catch(Throwable $e){ $err=$e->getMessage(); }
}
$rows=[]; try{ $rows=$db->query("SELECT * FROM contacto_externo ORDER BY tipo, entidad")->fetchAll(); } catch(Throwable $e){ $err=$e->getMessage(); }
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="mb-8"><h1 class="text-3xl font-bold text-gray-800">Contactos externos</h1><p class="text-gray-500">ANA, Electrocentro, contratistas, DIRESA, Defensa Civil, dirigentes, etc.</p></div>
<?php if($err): ?><div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-4 mb-6 text-sm"><?php echo sanitize($err); ?></div><?php endif; ?>
<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
  <div class="xl:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold"><tr><th class="px-4 py-3">Tipo</th><th class="px-4 py-3">Entidad</th><th class="px-4 py-3">Contacto</th><th class="px-4 py-3">Teléfono / Email</th><th class="px-4 py-3">Estado</th></tr></thead><tbody class="divide-y divide-gray-100">
      <?php if(empty($rows)): ?><tr><td colspan="5" class="px-6 py-8 text-center text-gray-400">Sin contactos.</td></tr><?php endif; ?>
      <?php foreach($rows as $r): ?><tr><td class="px-4 py-3"><span class="px-2 py-1 rounded text-xs font-bold bg-blue-50 text-blue-700"><?php echo sanitize($r['tipo']); ?></span></td><td class="px-4 py-3 font-medium text-gray-800"><?php echo sanitize($r['entidad']); ?></td><td class="px-4 py-3 text-gray-600"><?php echo sanitize(trim(($r['nombre']??'').' '.($r['cargo']? '('.$r['cargo'].')':''))); ?></td><td class="px-4 py-3 text-gray-600 text-xs"><?php echo sanitize($r['telefono'] ?: '-'); ?><div><?php echo sanitize($r['email'] ?: ''); ?></div></td><td class="px-4 py-3 text-gray-500"><?php echo sanitize($r['estado']); ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
  </div>
  <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
    <h2 class="font-bold text-gray-700 mb-4">Nuevo contacto</h2>
    <form method="POST" class="space-y-3 text-sm">
      <div><label class="block text-xs font-semibold text-gray-500 mb-1">Tipo</label><select name="tipo" class="w-full border border-gray-200 rounded-lg p-2"><?php foreach(['ANA','ELECTROCENTRO','CONTRATISTA','DIRESA','DEFENSA_CIVIL','SUNASS','DIRIGENTE','OTRO'] as $t): ?><option><?php echo $t; ?></option><?php endforeach; ?></select></div>
      <div><label class="block text-xs font-semibold text-gray-500 mb-1">Entidad *</label><input name="entidad" required class="w-full border border-gray-200 rounded-lg p-2"></div>
      <div><label class="block text-xs font-semibold text-gray-500 mb-1">Nombre</label><input name="nombre" class="w-full border border-gray-200 rounded-lg p-2"></div>
      <div><label class="block text-xs font-semibold text-gray-500 mb-1">Cargo</label><input name="cargo" class="w-full border border-gray-200 rounded-lg p-2"></div>
      <div><label class="block text-xs font-semibold text-gray-500 mb-1">Teléfono</label><input name="telefono" class="w-full border border-gray-200 rounded-lg p-2"></div>
      <div><label class="block text-xs font-semibold text-gray-500 mb-1">Email</label><input name="email" type="email" class="w-full border border-gray-200 rounded-lg p-2"></div>
      <div><label class="block text-xs font-semibold text-gray-500 mb-1">Observación</label><textarea name="observacion" rows="2" class="w-full border border-gray-200 rounded-lg p-2"></textarea></div>
      <button class="w-full bg-blue-700 hover:bg-blue-800 text-white font-semibold py-2.5 rounded-lg">Guardar</button>
    </form>
  </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
