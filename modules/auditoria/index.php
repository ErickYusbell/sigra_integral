<?php
require_once __DIR__ . "/../../includes/functions.php";
requireLogin();
requireRole(["Administrador","ADMIN_TI","JEFE_AGUA","CONSULTA"]);
$db=getDB();
$rows=[];
try { $rows=$db->query("SELECT a.*, u.username FROM auditoria_evento a LEFT JOIN usuario u ON u.id_usuario=a.id_usuario ORDER BY a.fecha DESC, a.id_evento DESC LIMIT 300")->fetchAll(); } catch(Throwable $e){ $err=$e->getMessage(); }
require_once __DIR__ . "/../../includes/header.php";
?>
<div class="mb-8"><h1 class="text-3xl font-bold text-gray-800">Auditoría</h1><p class="text-gray-500">Registro de acciones del sistema (quién, qué, cuándo).</p></div>
<?php if(!empty($err)): ?><div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-4 mb-6 text-sm"><?php echo sanitize($err); ?></div><?php endif; ?>
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
<div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold"><tr><th class="px-4 py-3">Fecha</th><th class="px-4 py-3">Usuario</th><th class="px-4 py-3">Módulo</th><th class="px-4 py-3">Acción</th><th class="px-4 py-3">Entidad</th><th class="px-4 py-3">ID</th><th class="px-4 py-3">Detalle</th></tr></thead><tbody class="divide-y divide-gray-100">
<?php if(empty($rows)): ?><tr><td colspan="7" class="px-6 py-10 text-center text-gray-400">Sin eventos.</td></tr><?php endif; ?>
<?php foreach($rows as $r): ?><tr class="hover:bg-gray-50"><td class="px-4 py-3 text-gray-600 whitespace-nowrap"><?php echo sanitize($r["fecha"]); ?></td><td class="px-4 py-3"><?php echo sanitize($r["username"] ?? "sistema"); ?></td><td class="px-4 py-3"><?php echo sanitize($r["modulo"]); ?></td><td class="px-4 py-3 font-semibold text-gray-700"><?php echo sanitize($r["accion"]); ?></td><td class="px-4 py-3 text-gray-500"><?php echo sanitize($r["entidad"] ?? "-"); ?></td><td class="px-4 py-3 text-gray-500"><?php echo sanitize($r["id_entidad"] ?? "-"); ?></td><td class="px-4 py-3 text-xs text-gray-500 max-w-md truncate" title="<?php echo sanitize($r["detalle"] ?? ""); ?>"><?php echo sanitize($r["detalle"] ?? ""); ?></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php require_once __DIR__ . "/../../includes/footer.php"; ?>
