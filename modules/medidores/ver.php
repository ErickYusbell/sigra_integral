<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Administrador','Operador','JEFE_AGUA','LECTORISTA','ATENCION','CONSULTA']);
requirePermission('medicion','ver');
$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$med = null; $lecturas = []; $error=null;
try {
    $st=$db->prepare("SELECT m.*, ps.codigo_suministro, ps.titular, ps.direccion, ps.estado AS estado_suministro, v.tipo_via, v.nombre_via, s.nombre_sector
        FROM medidor m JOIN padron_suministro ps ON ps.id_suministro=m.id_suministro
        LEFT JOIN via v ON v.id_via=ps.id_via LEFT JOIN sector s ON s.id_sector=v.id_sector WHERE m.id_medidor=?");
    $st->execute([$id]); $med=$st->fetch();
    if ($med) {
        if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['validar_lectura'])) {
            $idL=(int)$_POST['id_lectura']; $accion=(string)($_POST['accion_val'] ?? '');
            $stL=$db->prepare('SELECT * FROM lectura_medidor WHERE id_lectura=? AND id_medidor=?'); $stL->execute([$idL,$id]); $lec=$stL->fetch();
            if ($lec) {
                $uid = (int)($_SESSION['user_id'] ?? 0);
                $regPor = (int)($lec['registrado_por'] ?? 0);
                if ($accion==='validar' && $regPor && $regPor === $uid) { setFlash('danger','Quien registra no puede validar la misma lectura (separación de funciones).'); header('Location: '.BASE_URL.'/modules/medidores/ver.php?id='.$id); exit; }
                if ($accion==='validar' && hasPermission('medicion','validar')) {
                    $db->prepare("UPDATE lectura_medidor SET estado_validacion='VALIDADA', validado_por=?, fecha_validacion=NOW() WHERE id_lectura=?")->execute([$uid,$idL]);
                    audit_event('medicion','validar_lectura','lectura_medidor',$idL);
                    // Generar alerta automática si supera umbral (§6)
                    $lec = $db->prepare("SELECT lectura_m3, consumo_m3, fecha_lectura FROM lectura_medidor WHERE id_lectura=?")->execute([$idL])->fetch();
                    if ($lec && $lec['consumo_m3'] !== null) {
                        generarAlertaMedicion($db, $id, (float)$lec['lectura_m3'], (float)$lec['consumo_m3'], $lec['fecha_lectura']);
                    }
                    setFlash('success','Lectura validada.');
                }
                elseif ($accion==='observar' && hasPermission('medicion','validar')) { $db->prepare("UPDATE lectura_medidor SET estado_validacion='OBSERVADA', validado_por=?, fecha_validacion=NOW() WHERE id_lectura=?")->execute([$uid,$idL]); audit_event('medicion','observar_lectura','lectura_medidor',$idL); setFlash('success','Lectura marcada como observada.'); }
                elseif ($accion==='anular' && hasPermission('medicion','anular')) { $db->prepare("UPDATE lectura_medidor SET estado_validacion='ANULADA', validado_por=?, fecha_validacion=NOW() WHERE id_lectura=?")->execute([$uid,$idL]); audit_event('medicion','anular_lectura','lectura_medidor',$idL); setFlash('success','Lectura anulada.'); }
                else { setFlash('danger','Sin permiso para esa acción.'); }
                header('Location: '.BASE_URL.'/modules/medidores/ver.php?id='.$id); exit;
            }
        }
        $st2=$db->prepare("SELECT * FROM lectura_medidor WHERE id_medidor=? ORDER BY fecha_lectura DESC LIMIT 24"); $st2->execute([$id]); $lecturas=$st2->fetchAll();
    }
} catch(Throwable $e){ $error=$e->getMessage(); }

require_once __DIR__ . '/../../includes/header.php';
?>
<div class="mb-8">
    <a href="<?php echo BASE_URL; ?>/modules/medidores/index.php" class="text-sm text-blue-600 font-semibold"><i class="fa-solid fa-arrow-left mr-1"></i>Volver al padrón</a>
    <h1 class="text-3xl font-bold text-gray-800 mt-2">Historial de medidor</h1>
    <p class="text-gray-500">Lecturas y consumo (informativo, sin cobro). Modo demostración/simulación.</p>
</div>
<?php if ($error): ?><div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-4 mb-6 text-sm"><?php echo sanitize($error); ?></div><?php endif; ?>
<?php if (!$med): ?>
<div class="bg-white rounded-xl border border-gray-100 p-8 text-center text-gray-500">Medidor no encontrado.</div>
<?php else: ?>
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="bg-white rounded-xl border border-gray-100 p-5"><p class="text-xs text-gray-400 uppercase font-semibold">Suministro</p><p class="text-lg font-bold text-gray-800 mt-1"><?php echo sanitize($med['codigo_suministro']); ?></p><p class="text-sm text-gray-600"><?php echo sanitize($med['titular']); ?></p><p class="text-xs text-gray-400 mt-1"><?php echo sanitize(($med['nombre_sector']? $med['nombre_sector'].' - ':'').($med['tipo_via']? $med['tipo_via'].' '.$med['nombre_via'] : ($med['direccion']?:''))); ?></p></div>
    <div class="bg-white rounded-xl border border-gray-100 p-5"><p class="text-xs text-gray-400 uppercase font-semibold">Medidor</p><p class="text-lg font-bold text-gray-800 mt-1"><?php echo sanitize($med['numero_serie']); ?></p><p class="text-sm text-gray-600"><?php echo sanitize($med['marca'] ?: '-'); ?> · Ø <?php echo sanitize($med['diametro_mm'] ? $med['diametro_mm'].' mm' : '-'); ?></p><p class="text-xs text-gray-400 mt-1">Instalación: <?php echo sanitize($med['fecha_instalacion'] ? formatDate($med['fecha_instalacion']) : '-'); ?></p></div>
    <div class="bg-white rounded-xl border border-gray-100 p-5"><p class="text-xs text-gray-400 uppercase font-semibold">Último consumo</p><?php $u=$lecturas[0] ?? null; ?><p class="text-2xl font-bold text-blue-700 mt-1"><?php echo $u && $u['consumo_m3']!==null ? number_format((float)$u['consumo_m3'],2).' m³' : '-'; ?></p><p class="text-xs text-gray-400 mt-1"><?php echo $u ? 'Lectura '.formatDate($u['fecha_lectura']).' · '.number_format((float)$u['lectura_m3'],2).' m³' : 'Sin lecturas'; ?></p></div>
</div>
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50"><h2 class="font-bold text-gray-700">Lecturas</h2><p class="text-xs text-gray-400 mt-1">Flujo: PENDIENTE → VALIDADA/OBSERVADA/ANULADA. Quien registra no puede validar la misma lectura.</p></div>
    <div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold"><tr><th class="px-6 py-3">Fecha</th><th class="px-6 py-3">Lectura (m³)</th><th class="px-6 py-3">Consumo (m³)</th><th class="px-6 py-3">Estado</th><th class="px-6 py-3">Fuente</th><th class="px-6 py-3">Observación</th><th class="px-6 py-3">Acción</th></tr></thead><tbody class="divide-y divide-gray-100">
        <?php if (empty($lecturas)): ?><tr><td colspan="7" class="px-6 py-10 text-center text-gray-400">Sin lecturas registradas.</td></tr><?php endif; ?>
        <?php foreach($lecturas as $l): $ev=$l['estado_validacion'] ?? 'PENDIENTE'; $badge = ['PENDIENTE'=>'bg-amber-100 text-amber-800','VALIDADA'=>'bg-green-100 text-green-700','OBSERVADA'=>'bg-orange-100 text-orange-700','ANULADA'=>'bg-gray-200 text-gray-600'][$ev] ?? 'bg-gray-100 text-gray-600'; ?>
        <tr class="hover:bg-gray-50"><td class="px-6 py-3 text-gray-700"><?php echo formatDate($l['fecha_lectura']); ?></td><td class="px-6 py-3 text-gray-700 font-medium"><?php echo number_format((float)$l['lectura_m3'],2); ?></td><td class="px-6 py-3 font-semibold text-blue-700"><?php echo $l['consumo_m3']!==null ? number_format((float)$l['consumo_m3'],2) : '-'; ?></td><td class="px-6 py-3"><span class="px-2 py-1 rounded text-xs font-bold <?php echo $badge; ?>"><?php echo sanitize($ev); ?></span></td><td class="px-6 py-3"><span class="px-2 py-1 rounded text-xs font-bold <?php echo $l['fuente']==='SIMULADA'?'bg-amber-100 text-amber-800':'bg-green-100 text-green-700'; ?>"><?php echo sanitize($l['fuente']); ?></span></td><td class="px-6 py-3 text-gray-500"><?php echo sanitize($l['observacion'] ?: '-'); ?></td>
        <td class="px-6 py-3"><?php if ($ev==='PENDIENTE' && hasPermission('medicion','validar')): ?>
            <form method="POST" class="inline-flex gap-1 flex-wrap">
                <input type="hidden" name="validar_lectura" value="1"><input type="hidden" name="id_lectura" value="<?php echo (int)$l['id_lectura']; ?>">
                <button name="accion_val" value="validar" class="text-xs px-2 py-1 rounded bg-green-600 text-white hover:bg-green-700">Validar</button>
                <button name="accion_val" value="observar" class="text-xs px-2 py-1 rounded bg-orange-500 text-white hover:bg-orange-600">Observar</button>
                <?php if (hasPermission('medicion','anular')): ?><button name="accion_val" value="anular" class="text-xs px-2 py-1 rounded bg-gray-500 text-white hover:bg-gray-600" onclick="return confirm('¿Anular lectura?')">Anular</button><?php endif; ?>
            </form>
        <?php else: ?><span class="text-xs text-gray-400">-</span><?php endif; ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
</div>
<?php endif; ?>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>