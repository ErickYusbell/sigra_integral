<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Administrador','ADMIN_TI','JEFE_AGUA']);
require_once __DIR__ . '/../../includes/weberp/sync.php';

$db = getDB();
$res = null; $err = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    try {
        if ($accion === 'probar') {
            [$ok, $msg] = weberp_ready();
            if ($ok) { setFlash('success', $msg); audit_event('weberp','probar_conexion','weberp',null,['ok'=>true]); }
            else { setFlash('danger', $msg); }
        } elseif ($accion === 'sync') {
            $res = weberp_sync_all();
            $total = 0; $okc = 0;
            foreach ($res as $k => $v) {
                if (!is_array($v)) continue;
                foreach ($v as $r) {
                    if (isset($r['ok'])) { $total++; if ($r['ok']) $okc++; }
                }
            }
            if ($total > 0 && $okc === $total) {
                setFlash('success', "Sincronización SIGRA → webERP ejecutada ($okc/$total OK).");
            } else {
                setFlash('warning', "Sincronización parcial: $okc/$total OK.");
            }
            audit_event('weberp','sync_all','weberp',null,$res);
        }
        header('Location: '.BASE_URL.'/modules/weberp/index.php'); exit;
    } catch (Throwable $e) { $err = $e->getMessage(); }
}

$logs = [];
$mapCount = 0;
try { $mapCount = (int)$db->query("SELECT COUNT(*) FROM weberp_sync_log")->fetchColumn(); } catch(Throwable $e) {}
try { $logs = $db->query("SELECT * FROM weberp_sync_log ORDER BY id DESC LIMIT 30")->fetchAll(); } catch(Throwable $e) {}

$cfg = weberpConfig();
$enabled = !empty($cfg['enabled']);

require_once __DIR__ . '/../../includes/header.php';
?>
<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
  <div>
    <h1 class="text-3xl font-bold text-gray-800">Integración webERP (ERP/CRM)</h1>
    <p class="text-gray-500">Sincronización unidireccional SIGRA → webERP (BD miempresa, sync directa).</p>
  </div>
</div>
<?php if($err): ?><div class="mb-6 bg-red-50 border border-red-200 text-red-700 text-sm rounded-lg p-3.5"><?php echo sanitize($err); ?></div><?php endif; ?>

<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
  <div class="bg-white rounded-xl border border-gray-100 p-5"><p class="text-xs text-gray-400 uppercase font-semibold">Estado</p><p class="mt-2 text-lg font-bold <?php echo $enabled?'text-green-700':'text-amber-700'; ?>"><?php echo $enabled?'HABILITADO':'DESHABILITADO'; ?></p><p class="text-xs text-gray-500 mt-1">BD: <?php echo sanitize($cfg['db']); ?> · <?php echo sanitize($cfg['url']); ?></p></div>
  <div class="bg-white rounded-xl border border-gray-100 p-5"><p class="text-xs text-gray-400 uppercase font-semibold">Registros sincronizados</p><p class="mt-2 text-2xl font-bold text-gray-800"><?php echo $mapCount; ?></p><p class="text-xs text-gray-500 mt-1">entradas en weberp_sync_log</p></div>
  <div class="bg-white rounded-xl border border-gray-100 p-5"><p class="text-xs text-gray-400 uppercase font-semibold">Entidades</p><p class="mt-2 text-lg font-bold text-gray-800">ciudadano, personal, camiones</p><p class="text-xs text-gray-500 mt-1">sync directa a BD</p></div>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 mb-6">
  <h2 class="font-bold text-gray-700 mb-3">Acciones</h2>
  <div class="flex flex-wrap gap-3">
    <form method="POST"><input type="hidden" name="accion" value="probar"><button class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-semibold py-2.5 px-4 rounded-lg"><i class="fa-solid fa-plug mr-2"></i>Probar conexión</button></form>
    <form method="POST" onsubmit="return confirm('Esto enviará/actualizará datos de SIGRA en webERP. ¿Continuar?');"><input type="hidden" name="accion" value="sync"><button class="bg-blue-700 hover:bg-blue-800 text-white text-sm font-semibold py-2.5 px-4 rounded-lg"><i class="fa-solid fa-rotate mr-2"></i>Sincronizar ahora (SIGRA → webERP)</button></form>
  </div>
  <p class="text-xs text-gray-500 mt-4">Sincroniza: ciudadanos (debtorsmaster), personal de campo (employees), camiones (fixedassets). Conexión directa a la BD miempresa de webERP (localhost). Requiere MySQL activo y config/weberp.php habilitado.</p>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
  <div class="p-5 border-b border-gray-100 bg-gray-50/50"><h2 class="font-bold text-gray-700">Log de sincronización</h2></div>
  <div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold"><tr><th class="px-4 py-3">Fecha</th><th class="px-4 py-3">Dirección</th><th class="px-4 py-3">Entidad</th><th class="px-4 py-3">Resultado</th><th class="px-4 py-3">Detalle</th></tr></thead><tbody class="divide-y divide-gray-100">
    <?php if(empty($logs)): ?><tr><td colspan="5" class="px-6 py-8 text-center text-gray-400">Sin registros aún.</td></tr><?php endif; ?>
    <?php foreach($logs as $l): ?><tr><td class="px-4 py-3 text-gray-600"><?php echo sanitize($l['fecha']); ?></td><td class="px-4 py-3"><?php echo sanitize($l['direccion']); ?></td><td class="px-4 py-3"><?php echo sanitize($l['entidad'] ?? '-'); ?></td><td class="px-4 py-3"><?php echo sanitize($l['resultado']); ?></td><td class="px-4 py-3 text-xs text-gray-500"><?php echo sanitize(mb_strimwidth((string)($l['detalle'] ?? ''),0,180,'...')); ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>