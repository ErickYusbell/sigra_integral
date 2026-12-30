<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Administrador','ADMIN_TI','JEFE_AGUA','OPERADOR','ALMACEN','MANTENIMIENTO','CONSULTA']);
requirePermission('almacen','ver');
$db=getDB(); $err=null;
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $acc=$_POST['accion'] ?? '';
    try {
        if ($acc==='material') {
            requirePermission('almacen','crear');
            $db->prepare("INSERT INTO material (nombre,unidad,stock_actual,stock_minimo,costo_referencial,estado) VALUES (?,?,?,?,?,?)")
               ->execute([trim($_POST['nombre']??''), trim($_POST['unidad']??'UND')?:'UND', (float)($_POST['stock_actual']??0), (float)($_POST['stock_minimo']??0), $_POST['costo_referencial']!==''?$_POST['costo_referencial']:null, 'ACTIVO']);
            audit_event('almacen','crear_material','material',$db->lastInsertId(),['nombre'=>$_POST['nombre']??'']);
            setFlash('success','Material registrado.');
        } elseif ($acc==='mov') {
            requirePermission('almacen','crear');
            $idMat=(int)$_POST['id_material']; $tipo=$_POST['tipo']??'ENTRADA'; $cant=(float)$_POST['cantidad'];
            if ($cant <= 0) throw new RuntimeException('Cantidad inválida.');
            $delta = ($tipo==='SALIDA') ? -$cant : $cant;
            $st=$db->prepare("SELECT stock_actual,nombre FROM material WHERE id_material=?"); $st->execute([$idMat]); $m=$st->fetch();
            if(!$m) throw new RuntimeException('Material no encontrado.');
            if ($tipo==='SALIDA' && (float)$m['stock_actual'] < $cant) throw new RuntimeException('Stock insuficiente.');
            $db->prepare("INSERT INTO movimiento_almacen (id_material,tipo,cantidad,id_ot,motivo,registrado_por) VALUES (?,?,?,?,?,?)")
               ->execute([$idMat,$tipo,$cant, ($_POST['id_ot']?:null)?:null, trim($_POST['motivo']??'')?:null, currentUserId()]);
            $db->prepare("UPDATE material SET stock_actual = stock_actual + ? WHERE id_material=?")->execute([$delta,$idMat]);
            audit_event('almacen','movimiento','material',$idMat,['tipo'=>$tipo,'cantidad'=>$cant]);
            setFlash('success','Movimiento registrado.');
        }
        header('Location: '.BASE_URL.'/modules/almacen/index.php'); exit;
    } catch(Throwable $e){ $err=$e->getMessage(); }
}
$materiales=[];$movs=[];$ots=[];
try {
    $materiales=$db->query("SELECT * FROM material ORDER BY estado DESC, nombre")->fetchAll();
    $movs=$db->query("SELECT mv.*, m.nombre AS material, m.unidad, ot.codigo AS ot_codigo FROM movimiento_almacen mv JOIN material m ON m.id_material=mv.id_material LEFT JOIN orden_trabajo ot ON ot.id_ot=mv.id_ot ORDER BY mv.fecha DESC LIMIT 100")->fetchAll();
    $ots=$db->query("SELECT id_ot,codigo,estado FROM orden_trabajo WHERE estado NOT IN ('CERRADA','CANCELADA') ORDER BY fecha_creacion DESC LIMIT 100")->fetchAll();
} catch(Throwable $e){ $err=$e->getMessage(); }
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="mb-8"><h1 class="text-3xl font-bold text-gray-800">Almacén y materiales</h1><p class="text-gray-500">Stock de materiales/repuestos. Costo referencial interno (sin cobro al usuario).</p></div>
<?php if($err): ?><div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-4 mb-6 text-sm"><?php echo sanitize($err); ?></div><?php endif; ?>
<div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-6">
  <div class="xl:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50"><h2 class="font-bold text-gray-700">Materiales</h2></div>
    <div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold"><tr><th class="px-4 py-3">Material</th><th class="px-4 py-3">Stock</th><th class="px-4 py-3">Mínimo</th><th class="px-4 py-3">Costo ref.</th><th class="px-4 py-3">Estado</th></tr></thead><tbody class="divide-y divide-gray-100">
      <?php if(empty($materiales)): ?><tr><td colspan="5" class="px-6 py-8 text-center text-gray-400">Sin materiales.</td></tr><?php endif; ?>
      <?php foreach($materiales as $m): $bajo = (float)$m['stock_actual'] <= (float)$m['stock_minimo']; ?>
      <tr class="hover:bg-gray-50"><td class="px-4 py-3 font-medium text-gray-800"><?php echo sanitize($m['nombre']); ?><div class="text-xs text-gray-400"><?php echo sanitize($m['unidad']); ?></div></td><td class="px-4 py-3 font-semibold <?php echo $bajo?'text-red-600':'text-gray-800'; ?>"><?php echo number_format((float)$m['stock_actual'],2); ?></td><td class="px-4 py-3 text-gray-600"><?php echo number_format((float)$m['stock_minimo'],2); ?></td><td class="px-4 py-3 text-gray-600"><?php echo $m['costo_referencial']!==null ? 'S/ '.number_format((float)$m['costo_referencial'],2) : '-'; ?></td><td class="px-4 py-3"><?php if($bajo): ?><span class="px-2 py-1 rounded text-xs font-bold bg-red-100 text-red-700">BAJO</span><?php else: ?><span class="px-2 py-1 rounded text-xs font-bold bg-green-100 text-green-700">OK</span><?php endif; ?></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
  </div>
  <div class="space-y-6">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
      <h2 class="font-bold text-gray-700 mb-3">Nuevo material</h2>
      <form method="POST" class="space-y-2 text-sm"><input type="hidden" name="accion" value="material">
        <input name="nombre" required placeholder="Nombre" class="w-full border border-gray-200 rounded-lg p-2">
        <div class="grid grid-cols-2 gap-2"><input name="unidad" placeholder="Unidad (UND)" class="border border-gray-200 rounded-lg p-2"><input name="costo_referencial" type="number" step="0.01" placeholder="Costo ref." class="border border-gray-200 rounded-lg p-2"></div>
        <div class="grid grid-cols-2 gap-2"><input name="stock_actual" type="number" step="0.01" placeholder="Stock actual" class="border border-gray-200 rounded-lg p-2"><input name="stock_minimo" type="number" step="0.01" placeholder="Stock mínimo" class="border border-gray-200 rounded-lg p-2"></div>
        <button class="w-full bg-blue-700 hover:bg-blue-800 text-white font-semibold py-2 rounded-lg">Guardar</button>
      </form>
    </div>
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
      <h2 class="font-bold text-gray-700 mb-3">Movimiento</h2>
      <form method="POST" class="space-y-2 text-sm"><input type="hidden" name="accion" value="mov">
        <select name="id_material" class="w-full border border-gray-200 rounded-lg p-2" required><option value="">Material...</option><?php foreach($materiales as $m): ?><option value="<?php echo (int)$m['id_material']; ?>"><?php echo sanitize($m['nombre']); ?> (<?php echo number_format((float)$m['stock_actual'],2); ?>)</option><?php endforeach; ?></select>
        <div class="grid grid-cols-2 gap-2"><select name="tipo" class="border border-gray-200 rounded-lg p-2"><?php foreach(['ENTRADA','SALIDA','AJUSTE'] as $t): ?><option><?php echo $t; ?></option><?php endforeach; ?></select><input name="cantidad" type="number" step="0.01" min="0.01" required placeholder="Cantidad" class="border border-gray-200 rounded-lg p-2"></div>
        <select name="id_ot" class="w-full border border-gray-200 rounded-lg p-2"><option value="">(sin OT)</option><?php foreach($ots as $o): ?><option value="<?php echo (int)$o['id_ot']; ?>"><?php echo sanitize($o['codigo'].' - '.$o['estado']); ?></option><?php endforeach; ?></select>
        <input name="motivo" placeholder="Motivo" class="w-full border border-gray-200 rounded-lg p-2">
        <button class="w-full bg-amber-600 hover:bg-amber-700 text-white font-semibold py-2 rounded-lg">Registrar</button>
      </form>
    </div>
  </div>
</div>
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
  <div class="p-5 border-b border-gray-100 bg-gray-50/50"><h2 class="font-bold text-gray-700">Movimientos recientes</h2></div>
  <div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold"><tr><th class="px-4 py-3">Fecha</th><th class="px-4 py-3">Material</th><th class="px-4 py-3">Tipo</th><th class="px-4 py-3">Cantidad</th><th class="px-4 py-3">OT</th><th class="px-4 py-3">Motivo</th></tr></thead><tbody class="divide-y divide-gray-100">
    <?php if(empty($movs)): ?><tr><td colspan="6" class="px-6 py-8 text-center text-gray-400">Sin movimientos.</td></tr><?php endif; ?>
    <?php foreach($movs as $v): ?><tr><td class="px-4 py-3 text-gray-600"><?php echo sanitize($v['fecha']); ?></td><td class="px-4 py-3 text-gray-800"><?php echo sanitize($v['material']); ?></td><td class="px-4 py-3"><span class="px-2 py-1 rounded text-xs font-bold <?php echo $v['tipo']==='ENTRADA'?'bg-green-100 text-green-700':($v['tipo']==='SALIDA'?'bg-red-100 text-red-700':'bg-gray-100 text-gray-700'); ?>"><?php echo sanitize($v['tipo']); ?></span></td><td class="px-4 py-3 font-medium"><?php echo number_format((float)$v['cantidad'],2).' '.sanitize($v['unidad']); ?></td><td class="px-4 py-3 text-gray-500"><?php echo sanitize($v['ot_codigo'] ?: '-'); ?></td><td class="px-4 py-3 text-gray-500"><?php echo sanitize($v['motivo'] ?: '-'); ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
