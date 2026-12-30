<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Administrador','ADMIN_TI','JEFE_AGUA','OPERADOR','MANTENIMIENTO','CONSULTA']);
requirePermission('orden_trabajo','ver');
$db=getDB(); $err=null;
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['accion']??'')==='crear') {
    requirePermission('orden_trabajo','crear');
    try {
        $stmt=$db->prepare("INSERT INTO orden_trabajo (codigo,tipo,prioridad,estado,descripcion,id_infraestructura,id_sector,solicitante_id,asignado_a,fecha_programada) VALUES (?,?,?,?,?,?,?,?,?,?)");
        $codigo = 'OT-'.date('Ymd-His').'-'.rand(10,99);
        $asignado = trim($_POST['asignado_a'] ?? '');
        $stmt->execute([$codigo,$_POST['tipo']??'CORRECTIVO',$_POST['prioridad']??'MEDIA','CREADA',trim($_POST['descripcion']??''), ($_POST['id_infraestructura'] ?? null) ?: null, ($_POST['id_sector'] ?? null) ?: null, currentUserId(), $asignado !== '' ? mb_substr($asignado, 0, 120) : null, ($_POST['fecha_programada'] ?? null) ?: null]);
        $id=$db->lastInsertId();
        audit_event('ot','crear','orden_trabajo',$id,['codigo'=>$codigo]);
        setFlash('success','OT creada: '.$codigo); header('Location: '.BASE_URL.'/modules/ot/index.php'); exit;
    } catch(Throwable $e){ $err=$e->getMessage(); }
}
if (isset($_GET['accion'], $_GET['id'])) {
    $id=(int)$_GET['id']; $acc=$_GET['accion'];
    try {
        $st=$db->prepare("SELECT * FROM orden_trabajo WHERE id_ot=?"); $st->execute([$id]); $ot=$st->fetch();
        if ($ot) {
            if ($acc==='aprobar' && hasPermission('orden_trabajo','aprobar')) { $db->prepare("UPDATE orden_trabajo SET estado='APROBADA' WHERE id_ot=?")->execute([$id]); audit_event('ot','aprobar','orden_trabajo',$id); setFlash('success','OT aprobada.'); }
            elseif ($acc==='ejecutar' && hasPermission('orden_trabajo','ejecutar')) { $db->prepare("UPDATE orden_trabajo SET estado='EN_EJECUCION' WHERE id_ot=?")->execute([$id]); audit_event('ot','ejecutar','orden_trabajo',$id); setFlash('success','OT en ejecución.'); }
            elseif ($acc==='cerrar' && hasPermission('orden_trabajo','cerrar')) { $db->prepare("UPDATE orden_trabajo SET estado='CERRADA', fecha_cierre=NOW(), cierre_observacion=? WHERE id_ot=?")->execute(['Cierre operativo',(int)$id]); audit_event('ot','cerrar','orden_trabajo',$id); setFlash('success','OT cerrada.'); }
            else { setFlash('danger','Sin permiso o acción inválida.'); }
        }
    } catch(Throwable $e){ setFlash('danger',$e->getMessage()); }
    header('Location: '.BASE_URL.'/modules/ot/index.php'); exit;
}
$rows=[];$infra=[];$sectores=[];$personalTareas=[];
try {
    $rows=$db->query("SELECT ot.*, i.nombre AS infra, s.nombre_sector FROM orden_trabajo ot LEFT JOIN infraestructura i ON i.id_infraestructura=ot.id_infraestructura LEFT JOIN sector s ON s.id_sector=ot.id_sector ORDER BY FIELD(ot.estado,'EN_EJECUCION','ASIGNADA','APROBADA','CREADA','CERRADA','CANCELADA'), ot.fecha_creacion DESC LIMIT 200")->fetchAll();
    $infra=$db->query("SELECT id_infraestructura,nombre,tipo FROM infraestructura ORDER BY tipo,nombre")->fetchAll();
    $sectores=$db->query("SELECT id_sector,nombre_sector FROM sector ORDER BY nombre_sector")->fetchAll();
    $personalTareas=$db->query("SELECT id_personal, nombres, apellidos, cargo_habitual FROM personal_campo WHERE estado='ACTIVO' ORDER BY cargo_habitual, apellidos, nombres")->fetchAll();
} catch(Throwable $e){ $err=$e->getMessage(); }
require_once __DIR__ . '/../../includes/header.php';
function badgeOT($e){ return ['CREADA'=>'bg-gray-100 text-gray-700','APROBADA'=>'bg-blue-100 text-blue-700','ASIGNADA'=>'bg-indigo-100 text-indigo-700','EN_EJECUCION'=>'bg-amber-100 text-amber-800','CERRADA'=>'bg-green-100 text-green-700','CANCELADA'=>'bg-red-100 text-red-700'][$e] ?? 'bg-gray-100 text-gray-600'; }
?>
<div class="mb-8"><h1 class="text-3xl font-bold text-gray-800">Órdenes de trabajo</h1><p class="text-gray-500">Mantenimiento correctivo/preventivo/emergencia. Vinculable a infraestructura y sector.</p></div>
<?php if($err): ?><div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-4 mb-6 text-sm"><?php echo sanitize($err); ?></div><?php endif; ?>
<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
  <div class="xl:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold"><tr><th class="px-4 py-3">Código</th><th class="px-4 py-3">Tipo/Prior.</th><th class="px-4 py-3">Descripción</th><th class="px-4 py-3">Ubicación</th><th class="px-4 py-3">Estado</th><th class="px-4 py-3">Acciones</th></tr></thead><tbody class="divide-y divide-gray-100">
      <?php if(empty($rows)): ?><tr><td colspan="6" class="px-6 py-8 text-center text-gray-400">Sin órdenes de trabajo.</td></tr><?php endif; ?>
      <?php foreach($rows as $r): ?><tr class="hover:bg-gray-50"><td class="px-4 py-3 font-medium text-gray-800"><?php echo sanitize($r['codigo']); ?><div class="text-xs text-gray-400"><?php echo formatDateTime($r['fecha_creacion']); ?></div></td><td class="px-4 py-3 text-xs text-gray-600"><?php echo sanitize($r['tipo']); ?><div class="font-semibold"><?php echo sanitize($r['prioridad']); ?></div></td><td class="px-4 py-3 text-gray-600"><?php echo sanitize($r['descripcion']); ?><?php if($r['asignado_a']): ?><div class="text-xs text-gray-400">Asignado: <?php echo sanitize($r['asignado_a']); ?></div><?php endif; ?></td><td class="px-4 py-3 text-gray-600 text-xs"><?php echo sanitize($r['infra'] ?: '-'); ?><div><?php echo sanitize($r['nombre_sector'] ?: ''); ?></div></td><td class="px-4 py-3"><span class="px-2 py-1 rounded text-xs font-bold <?php echo badgeOT($r['estado']); ?>"><?php echo sanitize($r['estado']); ?></span></td><td class="px-4 py-3 text-xs whitespace-nowrap">
        <?php if($r['estado']==='CREADA' && hasPermission('orden_trabajo','aprobar')): ?><a class="text-blue-600 font-semibold mr-2" href="?accion=aprobar&id=<?php echo (int)$r['id_ot']; ?>">Aprobar</a><?php endif; ?>
        <?php if(in_array($r['estado'],['CREADA','APROBADA','ASIGNADA'],true) && hasPermission('orden_trabajo','ejecutar')): ?><a class="text-amber-700 font-semibold mr-2" href="?accion=ejecutar&id=<?php echo (int)$r['id_ot']; ?>">Ejecutar</a><?php endif; ?>
        <?php if($r['estado']!=='CERRADA' && $r['estado']!=='CANCELADA' && hasPermission('orden_trabajo','cerrar')): ?><a class="text-green-700 font-semibold" href="?accion=cerrar&id=<?php echo (int)$r['id_ot']; ?>" onclick="return confirm('¿Cerrar OT?')">Cerrar</a><?php endif; ?>
      </td></tr><?php endforeach; ?>
    </tbody></table></div>
  </div>
  <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
    <h2 class="font-bold text-gray-700 mb-4">Nueva OT</h2>
    <form method="POST" class="space-y-3 text-sm">
      <input type="hidden" name="accion" value="crear">
      <div class="grid grid-cols-2 gap-2"><div><label class="block text-xs font-semibold text-gray-500 mb-1">Tipo</label><select name="tipo" class="w-full border border-gray-200 rounded-lg p-2"><?php foreach(['CORRECTIVO','PREVENTIVO','EMERGENCIA'] as $t): ?><option><?php echo $t; ?></option><?php endforeach; ?></select></div><div><label class="block text-xs font-semibold text-gray-500 mb-1">Prioridad</label><select name="prioridad" class="w-full border border-gray-200 rounded-lg p-2"><?php foreach(['BAJA','MEDIA','ALTA','CRITICA'] as $t): ?><option <?php echo $t==='MEDIA'?'selected':''; ?>><?php echo $t; ?></option><?php endforeach; ?></select></div></div>
      <div><label class="block text-xs font-semibold text-gray-500 mb-1">Descripción *</label><textarea name="descripcion" required rows="3" class="w-full border border-gray-200 rounded-lg p-2"></textarea></div>
      <div><label class="block text-xs font-semibold text-gray-500 mb-1">Infraestructura</label><select name="id_infraestructura" class="w-full border border-gray-200 rounded-lg p-2"><option value="">(ninguna)</option><?php foreach($infra as $i): ?><option value="<?php echo (int)$i['id_infraestructura']; ?>"><?php echo sanitize($i['tipo'].' - '.$i['nombre']); ?></option><?php endforeach; ?></select></div>
      <div><label class="block text-xs font-semibold text-gray-500 mb-1">Sector</label><select name="id_sector" class="w-full border border-gray-200 rounded-lg p-2"><option value="">(ninguno)</option><?php foreach($sectores as $s): ?><option value="<?php echo (int)$s['id_sector']; ?>"><?php echo sanitize($s['nombre_sector']); ?></option><?php endforeach; ?></select></div>
      <div><label class="block text-xs font-semibold text-gray-500 mb-1">Asignado a (personal por tarea)</label><select name="asignado_a" class="w-full border border-gray-200 rounded-lg p-2"><option value="">(sin asignar)</option><?php $grupoActual=null; foreach($personalTareas as $pt): $g=cargosPersonal()[$pt['cargo_habitual']]['grupo'] ?? 'Otros'; $t=cargoPersonalLabel($pt['cargo_habitual']); if($g!==$grupoActual){ if($grupoActual!==null) echo '</optgroup>'; echo '<optgroup label="'.sanitize($g).'">'; $grupoActual=$g; } $nombreTxt=trim($pt['nombres'].' '.$pt['apellidos']); ?><option value="<?php echo sanitize(mb_substr($nombreTxt,0,120)); ?>"><?php echo sanitize($nombreTxt.' — '.$t); ?></option><?php endforeach; if($grupoActual!==null) echo '</optgroup>'; ?></select></div>
      <div><label class="block text-xs font-semibold text-gray-500 mb-1">Fecha programada</label><input type="date" name="fecha_programada" class="w-full border border-gray-200 rounded-lg p-2"></div>
      <button class="w-full bg-blue-700 hover:bg-blue-800 text-white font-semibold py-2.5 rounded-lg">Crear OT</button>
      <p class="text-[11px] text-gray-400">Costo/stock se registra en Almacén. Sin cobro a usuarios.</p>
    </form>
  </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
