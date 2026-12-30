<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Administrador','ADMIN_TI','JEFE_AGUA','OPERADOR','CONSULTA']);
requirePermission('derechos_agua','ver');
$db=getDB();
$err=null;
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['accion'] ?? '')==='guardar') {
    requirePermission('derechos_agua','crear');
    try {
        $stmt=$db->prepare("INSERT INTO derecho_agua (id_infraestructura,tipo,numero_documento,entidad_emisora,fecha_emision,fecha_vencimiento,caudal_autorizado_ls,volumen_anual_m3,estado,observacion,dato_simulado)
            VALUES (?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([
            ($_POST['id_infraestructura']?:null) ?: null,
            $_POST['tipo'] ?? 'ACREDITACION',
            trim($_POST['numero_documento'] ?? '') ?: null,
            trim($_POST['entidad_emisora'] ?? 'ANA') ?: 'ANA',
            $_POST['fecha_emision'] ?: null,
            $_POST['fecha_vencimiento'] ?: null,
            $_POST['caudal_autorizado_ls'] !== '' ? $_POST['caudal_autorizado_ls'] : null,
            $_POST['volumen_anual_m3'] !== '' ? $_POST['volumen_anual_m3'] : null,
            $_POST['estado'] ?? 'POR_CONFIRMAR',
            trim($_POST['observacion'] ?? '') ?: null,
            isset($_POST['dato_simulado']) ? 1 : 0,
        ]);
        audit_event('derechos_agua','crear','derecho_agua',$db->lastInsertId(),['numero'=>$_POST['numero_documento']??'']);
        setFlash('success','Derecho de agua registrado.'); header('Location: '.BASE_URL.'/modules/derechos_agua/index.php'); exit;
    } catch(Throwable $e){ $err=$e->getMessage(); }
}
$infra=[];$rows=[]; $contactos=[]; $fuentes=[];
try {
    $infra=$db->query("SELECT id_infraestructura,nombre,tipo FROM infraestructura ORDER BY tipo,nombre")->fetchAll();
    $rows=$db->query("SELECT * FROM v_derechos_agua ORDER BY (situacion_calculada='VENCIDO') DESC, (situacion_calculada='POR_VENCER') DESC, fecha_vencimiento IS NULL, fecha_vencimiento ASC")->fetchAll();
    $contactos=$db->query("SELECT * FROM contacto_externo WHERE tipo IN ('ANA','DIRIGENTE') AND estado='ACTIVO' ORDER BY tipo,entidad")->fetchAll();
    $fuentes=$db->query("SELECT id_infraestructura,nombre,tipo,caudal_autorizado_ls,caudal_estiaje_ls,utm_este,utm_norte,utm_zona,situacion_legal,fuente_dato,observacion_calidad FROM infraestructura WHERE tipo IN ('CAPTACION','RESERVORIO','PLANTA') ORDER BY tipo,nombre")->fetchAll();
} catch(Throwable $e){ $err=$e->getMessage(); }
require_once __DIR__ . '/../../includes/header.php';
function badgeDer($s){ $m=['VIGENTE'=>'bg-green-100 text-green-700','POR_VENCER'=>'bg-amber-100 text-amber-800','VENCIDO'=>'bg-red-100 text-red-700','EN_TRAMITE'=>'bg-blue-100 text-blue-700','POR_CONFIRMAR'=>'bg-gray-100 text-gray-600','NO_OBTENIDO'=>'bg-red-100 text-red-700']; return $m[$s] ?? 'bg-gray-100 text-gray-600'; }
?>
<div class="mb-8"><h1 class="text-3xl font-bold text-gray-800">Derechos de agua y fuentes</h1><p class="text-gray-500">Acreditaciones/licencias ANA, vigencia y datos técnicos de fuentes (captación). Datos por confirmar con MPT/ANA.</p></div>
<?php if($err): ?><div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-4 mb-6 text-sm"><?php echo sanitize($err); ?></div><?php endif; ?>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-6">
  <div class="xl:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50"><h2 class="font-bold text-gray-700">Derechos / licencias</h2></div>
    <div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold"><tr><th class="px-4 py-3">Fuente</th><th class="px-4 py-3">Tipo / N°</th><th class="px-4 py-3">Entidad</th><th class="px-4 py-3">Vence</th><th class="px-4 py-3">Caudal (L/s)</th><th class="px-4 py-3">Situación</th></tr></thead><tbody class="divide-y divide-gray-100">
      <?php if(empty($rows)): ?><tr><td colspan="6" class="px-6 py-8 text-center text-gray-400">Sin derechos registrados. Use el formulario para registrar (marcar como simulado si aplica).</td></tr><?php endif; ?>
      <?php foreach($rows as $r): $sit=$r['situacion_calculada']; ?>
      <tr class="hover:bg-gray-50"><td class="px-4 py-3 font-medium text-gray-800"><?php echo sanitize($r['infraestructura_nombre'] ?: '-'); ?><?php if($r['dato_simulado']): ?><span class="ml-1 text-[10px] px-1.5 py-0.5 rounded bg-amber-100 text-amber-700">SIM</span><?php endif; ?></td><td class="px-4 py-3 text-gray-600"><?php echo sanitize($r['tipo']); ?><div class="text-xs text-gray-400"><?php echo sanitize($r['numero_documento'] ?: 'S/N'); ?></div></td><td class="px-4 py-3 text-gray-600"><?php echo sanitize($r['entidad_emisora'] ?: '-'); ?></td><td class="px-4 py-3 text-gray-600"><?php echo $r['fecha_vencimiento'] ? formatDate($r['fecha_vencimiento']) : '<span class="text-gray-400">Por confirmar</span>'; ?><?php if($r['dias_restantes']!==null): ?><div class="text-xs text-gray-400"><?php echo (int)$r['dias_restantes']; ?> días</div><?php endif; ?></td><td class="px-4 py-3 text-gray-600"><?php echo $r['caudal_autorizado_ls']!==null ? number_format((float)$r['caudal_autorizado_ls'],2) : '-'; ?></td><td class="px-4 py-3"><span class="px-2 py-1 rounded text-xs font-bold <?php echo badgeDer($sit); ?>"><?php echo sanitize($sit); ?></span></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
  </div>

  <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
    <h2 class="font-bold text-gray-700 mb-4">Registrar derecho</h2>
    <form method="POST" class="space-y-3 text-sm">
      <input type="hidden" name="accion" value="guardar">
      <div><label class="block text-xs font-semibold text-gray-500 mb-1">Fuente / infraestructura</label><select name="id_infraestructura" class="w-full border border-gray-200 rounded-lg p-2"><option value="">(sin vincular)</option><?php foreach($infra as $i): ?><option value="<?php echo (int)$i['id_infraestructura']; ?>"><?php echo sanitize($i['tipo'].' - '.$i['nombre']); ?></option><?php endforeach; ?></select></div>
      <div class="grid grid-cols-2 gap-2"><div><label class="block text-xs font-semibold text-gray-500 mb-1">Tipo</label><select name="tipo" class="w-full border border-gray-200 rounded-lg p-2"><?php foreach(['ACREDITACION','LICENCIA','AUTORIZACION_OBRA','OTRO'] as $t): ?><option><?php echo $t; ?></option><?php endforeach; ?></select></div><div><label class="block text-xs font-semibold text-gray-500 mb-1">Estado</label><select name="estado" class="w-full border border-gray-200 rounded-lg p-2"><?php foreach(['POR_CONFIRMAR','EN_TRAMITE','VIGENTE','POR_VENCER','VENCIDO','NO_OBTENIDO'] as $t): ?><option><?php echo $t; ?></option><?php endforeach; ?></select></div></div>
      <div><label class="block text-xs font-semibold text-gray-500 mb-1">N° documento</label><input name="numero_documento" class="w-full border border-gray-200 rounded-lg p-2"></div>
      <div><label class="block text-xs font-semibold text-gray-500 mb-1">Entidad emisora</label><input name="entidad_emisora" value="ANA" class="w-full border border-gray-200 rounded-lg p-2"></div>
      <div class="grid grid-cols-2 gap-2"><div><label class="block text-xs font-semibold text-gray-500 mb-1">Emisión</label><input type="date" name="fecha_emision" class="w-full border border-gray-200 rounded-lg p-2"></div><div><label class="block text-xs font-semibold text-gray-500 mb-1">Vencimiento</label><input type="date" name="fecha_vencimiento" class="w-full border border-gray-200 rounded-lg p-2"></div></div>
      <div class="grid grid-cols-2 gap-2"><div><label class="block text-xs font-semibold text-gray-500 mb-1">Caudal aut. (L/s)</label><input type="number" step="0.001" name="caudal_autorizado_ls" class="w-full border border-gray-200 rounded-lg p-2"></div><div><label class="block text-xs font-semibold text-gray-500 mb-1">Vol. anual (m³)</label><input type="number" step="0.01" name="volumen_anual_m3" class="w-full border border-gray-200 rounded-lg p-2"></div></div>
      <div><label class="block text-xs font-semibold text-gray-500 mb-1">Observación</label><textarea name="observacion" rows="2" class="w-full border border-gray-200 rounded-lg p-2"></textarea></div>
      <label class="flex items-center gap-2 text-xs text-gray-600"><input type="checkbox" name="dato_simulado" value="1" checked> Dato simulado/demostración</label>
      <button class="w-full bg-blue-700 hover:bg-blue-800 text-white font-semibold py-2.5 rounded-lg">Guardar</button>
    </form>
  </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
  <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50"><h2 class="font-bold text-gray-700">Fuentes y datos técnicos</h2></div>
    <div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold"><tr><th class="px-4 py-3">Fuente</th><th class="px-4 py-3">Caudal aut.</th><th class="px-4 py-3">Caudal estiaje</th><th class="px-4 py-3">UTM</th><th class="px-4 py-3">Situación legal</th></tr></thead><tbody class="divide-y divide-gray-100">
      <?php foreach($fuentes as $f): ?><tr><td class="px-4 py-3 font-medium text-gray-800"><?php echo sanitize($f['tipo'].' - '.$f['nombre']); ?><div class="text-xs text-gray-400"><?php echo sanitize($f['fuente_dato'] ?: 'fuente: por confirmar'); ?></div></td><td class="px-4 py-3"><?php echo $f['caudal_autorizado_ls']!==null ? number_format((float)$f['caudal_autorizado_ls'],2).' L/s' : '-'; ?></td><td class="px-4 py-3"><?php echo $f['caudal_estiaje_ls']!==null ? number_format((float)$f['caudal_estiaje_ls'],2).' L/s' : '-'; ?></td><td class="px-4 py-3 text-xs text-gray-500"><?php echo $f['utm_este']? sanitize($f['utm_zona'].' '.$f['utm_este'].', '.$f['utm_norte']) : '-'; ?></td><td class="px-4 py-3"><span class="px-2 py-1 rounded text-xs font-bold <?php echo badgeDer($f['situacion_legal'] ?: 'POR_CONFIRMAR'); ?>"><?php echo sanitize($f['situacion_legal'] ?: 'POR_CONFIRMAR'); ?></span></td></tr><?php endforeach; ?>
      <?php if(empty($fuentes)): ?><tr><td colspan="5" class="px-6 py-8 text-center text-gray-400">Sin fuentes registradas.</td></tr><?php endif; ?>
    </tbody></table></div>
  </div>
  <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex justify-between items-center"><h2 class="font-bold text-gray-700">Contactos externos (ANA / dirigentes)</h2><a href="<?php echo BASE_URL; ?>/modules/contactos/index.php" class="text-sm text-blue-600 font-semibold">Gestionar</a></div>
    <div class="p-5 space-y-3">
      <?php if(empty($contactos)): ?><p class="text-sm text-gray-400">Sin contactos ANA/dirigentes. Regístrelos para coordinación de sequía/acreditación.</p><?php endif; ?>
      <?php foreach($contactos as $c): ?><div class="border border-gray-100 rounded-lg p-3"><p class="font-semibold text-gray-800 text-sm"><?php echo sanitize($c['entidad']); ?> <span class="text-xs text-gray-400">(<?php echo sanitize($c['tipo']); ?>)</span></p><p class="text-sm text-gray-600"><?php echo sanitize(trim(($c['nombre']??'').' '.($c['cargo']??''))); ?></p><p class="text-xs text-gray-500"><?php echo sanitize($c['telefono'] ?: ''); ?> <?php echo sanitize($c['email'] ?: ''); ?></p></div><?php endforeach; ?>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
