<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Administrador','ADMIN_TI','JEFE_AGUA','OPERADOR','CALIDAD','CONSULTA']);
requirePermission('calidad','ver');
$db=getDB(); $err=null;
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['accion']??'')==='guardar') {
    requirePermission('calidad','crear');
    try {
        $stmt=$db->prepare("INSERT INTO control_calidad (fecha,id_infraestructura,punto,cloro_mg_l,turbidez_ntu,ph,coliformes_nmp,fierro_mg_l,conforme,observacion,registrado_por,dato_simulado)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([
            $_POST['fecha'] ?: date('Y-m-d H:i:s'),
            $_POST['id_infraestructura']?:null ?: null,
            trim($_POST['punto'] ?? 'Punto de control'),
            $_POST['cloro_mg_l']!==''?$_POST['cloro_mg_l']:null,
            $_POST['turbidez_ntu']!==''?$_POST['turbidez_ntu']:null,
            $_POST['ph']!==''?$_POST['ph']:null,
            $_POST['coliformes_nmp']!==''?$_POST['coliformes_nmp']:null,
            $_POST['fierro_mg_l']!==''?$_POST['fierro_mg_l']:null,
            isset($_POST['conforme']) ? 1 : 0,
            trim($_POST['observacion']??'')?:null,
            currentUserId(),
            isset($_POST['dato_simulado'])?1:0,
        ]);
        audit_event('calidad','registrar_control','control_calidad',$db->lastInsertId(),['punto'=>$_POST['punto']??'']);
        setFlash('success','Control de calidad registrado.'); header('Location: '.BASE_URL.'/modules/calidad/index.php'); exit;
    } catch(Throwable $e){ $err=$e->getMessage(); }
}
$infra=[];$rows=[];
try {
    $infra=$db->query("SELECT id_infraestructura,nombre,tipo FROM infraestructura ORDER BY tipo,nombre")->fetchAll();
    $rows=$db->query("SELECT c.*, i.nombre AS infra FROM control_calidad c LEFT JOIN infraestructura i ON i.id_infraestructura=c.id_infraestructura ORDER BY c.fecha DESC LIMIT 100")->fetchAll();
} catch(Throwable $e){ $err=$e->getMessage(); }
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="mb-8"><h1 class="text-3xl font-bold text-gray-800">Control de calidad del agua</h1><p class="text-gray-500">Registro de cloro residual, turbidez, pH, coliformes y hierro (informativo/operativo). Datos simulados mientras no haya laboratorio.</p></div>
<?php if($err): ?><div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-4 mb-6 text-sm"><?php echo sanitize($err); ?></div><?php endif; ?>
<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
  <div class="xl:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50"><h2 class="font-bold text-gray-700">Controles registrados</h2></div>
    <div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold"><tr><th class="px-4 py-3">Fecha</th><th class="px-4 py-3">Punto</th><th class="px-4 py-3">Cloro</th><th class="px-4 py-3">Turbidez</th><th class="px-4 py-3">pH</th><th class="px-4 py-3">Resultado</th></tr></thead><tbody class="divide-y divide-gray-100">
      <?php if(empty($rows)): ?><tr><td colspan="6" class="px-6 py-8 text-center text-gray-400">Sin controles.</td></tr><?php endif; ?>
      <?php foreach($rows as $r): ?>
      <tr class="hover:bg-gray-50"><td class="px-4 py-3 text-gray-600"><?php echo sanitize($r['fecha']); ?></td><td class="px-4 py-3 font-medium text-gray-800"><?php echo sanitize($r['punto']); ?><div class="text-xs text-gray-400"><?php echo sanitize($r['infra'] ?: ''); ?></div><?php if($r['dato_simulado']): ?><span class="text-[10px] px-1.5 py-0.5 rounded bg-amber-100 text-amber-700">SIM</span><?php endif; ?></td><td class="px-4 py-3"><?php echo $r['cloro_mg_l']!==null ? number_format((float)$r['cloro_mg_l'],2).' mg/L' : '-'; ?></td><td class="px-4 py-3"><?php echo $r['turbidez_ntu']!==null ? number_format((float)$r['turbidez_ntu'],2).' NTU' : '-'; ?></td><td class="px-4 py-3"><?php echo $r['ph']!==null ? number_format((float)$r['ph'],2) : '-'; ?></td><td class="px-4 py-3"><?php if($r['conforme']===null): ?><span class="text-gray-400">-</span><?php elseif($r['conforme']): ?><span class="px-2 py-1 rounded text-xs font-bold bg-green-100 text-green-700">CONFORME</span><?php else: ?><span class="px-2 py-1 rounded text-xs font-bold bg-red-100 text-red-700">NO CONFORME</span><?php endif; ?></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
  </div>
  <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
    <h2 class="font-bold text-gray-700 mb-4">Nuevo control</h2>
    <form method="POST" class="space-y-3 text-sm">
      <input type="hidden" name="accion" value="guardar">
      <div><label class="block text-xs font-semibold text-gray-500 mb-1">Fecha/hora</label><input type="datetime-local" name="fecha" value="<?php echo date('Y-m-d\TH:i'); ?>" class="w-full border border-gray-200 rounded-lg p-2"></div>
      <div><label class="block text-xs font-semibold text-gray-500 mb-1">Infraestructura</label><select name="id_infraestructura" class="w-full border border-gray-200 rounded-lg p-2"><option value="">(general)</option><?php foreach($infra as $i): ?><option value="<?php echo (int)$i['id_infraestructura']; ?>"><?php echo sanitize($i['tipo'].' - '.$i['nombre']); ?></option><?php endforeach; ?></select></div>
      <div><label class="block text-xs font-semibold text-gray-500 mb-1">Punto de muestreo *</label><input name="punto" required class="w-full border border-gray-200 rounded-lg p-2" placeholder="Ej: Salida PTAP / Red Jr. X"></div>
      <div class="grid grid-cols-2 gap-2"><div><label class="block text-xs font-semibold text-gray-500 mb-1">Cloro (mg/L)</label><input type="number" step="0.001" name="cloro_mg_l" class="w-full border border-gray-200 rounded-lg p-2"></div><div><label class="block text-xs font-semibold text-gray-500 mb-1">Turbidez (NTU)</label><input type="number" step="0.001" name="turbidez_ntu" class="w-full border border-gray-200 rounded-lg p-2"></div></div>
      <div class="grid grid-cols-2 gap-2"><div><label class="block text-xs font-semibold text-gray-500 mb-1">pH</label><input type="number" step="0.01" name="ph" class="w-full border border-gray-200 rounded-lg p-2"></div><div><label class="block text-xs font-semibold text-gray-500 mb-1">Hierro (mg/L)</label><input type="number" step="0.001" name="fierro_mg_l" class="w-full border border-gray-200 rounded-lg p-2"></div></div>
      <div><label class="block text-xs font-semibold text-gray-500 mb-1">Coliformes (NMP)</label><input type="number" step="0.01" name="coliformes_nmp" class="w-full border border-gray-200 rounded-lg p-2"></div>
      <label class="flex items-center gap-2 text-xs text-gray-600"><input type="checkbox" name="conforme" value="1" checked> Conforme</label>
      <label class="flex items-center gap-2 text-xs text-gray-600"><input type="checkbox" name="dato_simulado" value="1" checked> Dato simulado/demostración</label>
      <div><label class="block text-xs font-semibold text-gray-500 mb-1">Observación</label><textarea name="observacion" rows="2" class="w-full border border-gray-200 rounded-lg p-2"></textarea></div>
      <button class="w-full bg-blue-700 hover:bg-blue-800 text-white font-semibold py-2.5 rounded-lg">Guardar</button>
    </form>
  </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
