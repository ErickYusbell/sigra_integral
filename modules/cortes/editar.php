<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Administrador', 'Operador']);
$db = getDB();

$sectores = $db->query("SELECT id_sector, nombre_sector FROM sector WHERE estado='ACTIVO' ORDER BY nombre_sector")->fetchAll();
$infra = [];
try { $infra = $db->query("SELECT id_infraestructura, nombre, tipo FROM infraestructura ORDER BY nombre")->fetchAll(); } catch (Throwable $e) { $infra = []; }

$id = (int)($_GET['id'] ?? $_POST['id_corte'] ?? 0);
$corte = ['id_corte'=>0,'tipo'=>'PROGRAMADO','motivo'=>'','fecha_inicio'=>date('Y-m-d\TH:i'),'fecha_fin_estimada'=>'','fecha_fin_real'=>'','estado'=>'PENDIENTE_APROBACION','id_infraestructura'=>null,'activa_cisterna'=>0,'comunicado'=>''];
$sectoresSel = [];
$esEdicion = false;
if ($id > 0) {
    try {
        $stmt = $db->prepare("SELECT * FROM corte_servicio WHERE id_corte=?");
        $stmt->execute([$id]);
        $fila = $stmt->fetch();
        if ($fila) {
            $corte = $fila; $esEdicion = true;
            $corte['fecha_inicio'] = date('Y-m-d\TH:i', strtotime($corte['fecha_inicio']));
            if (!empty($corte['fecha_fin_estimada'])) $corte['fecha_fin_estimada'] = date('Y-m-d\TH:i', strtotime($corte['fecha_fin_estimada']));
            if (!empty($corte['fecha_fin_real'])) $corte['fecha_fin_real'] = date('Y-m-d\TH:i', strtotime($corte['fecha_fin_real']));
            $st2=$db->prepare("SELECT id_sector FROM corte_sector WHERE id_corte=?"); $st2->execute([$id]);
            $sectoresSel = array_map('intval', $st2->fetchAll(PDO::FETCH_COLUMN));
        }
    } catch (Throwable $e) { /* tabla puede no existir aun */ }
}

$errores = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $corte['tipo'] = $_POST['tipo'] ?? 'PROGRAMADO';
    $corte['motivo'] = trim($_POST['motivo'] ?? '');
    $corte['fecha_inicio'] = trim($_POST['fecha_inicio'] ?? '');
    $corte['fecha_fin_estimada'] = trim($_POST['fecha_fin_estimada'] ?? '');
    $corte['fecha_fin_real'] = trim($_POST['fecha_fin_real'] ?? '');
    $corte['estado'] = $_POST['estado'] ?? 'PROGRAMADO';
    $corte['id_infraestructura'] = (int)($_POST['id_infraestructura'] ?? 0) ?: null;
    $corte['activa_cisterna'] = isset($_POST['activa_cisterna']) ? 1 : 0;
    $corte['comunicado'] = trim($_POST['comunicado'] ?? '');
    $sectoresSel = array_map('intval', $_POST['sectores'] ?? []);

    if (!in_array($corte['tipo'], ['PROGRAMADO','EMERGENCIA','MANTENIMIENTO','ESCASEZ'], true)) $errores[]='Tipo inválido.';
    if ($corte['motivo']==='' || mb_strlen($corte['motivo'])<5) $errores[]='Ingrese el motivo (mínimo 5 caracteres).';
    if ($corte['fecha_inicio']==='') $errores[]='La fecha de inicio es obligatoria.';
    if (!in_array($corte['estado'], ['PROGRAMADO','ACTIVO','CERRADO','CANCELADO'], true)) $errores[]='Estado inválido.';

    if (!$errores) {
        try {
            $ini = date('Y-m-d H:i:s', strtotime($corte['fecha_inicio']));
            $finEst = $corte['fecha_fin_estimada'] ? date('Y-m-d H:i:s', strtotime($corte['fecha_fin_estimada'])) : null;
            $finReal = $corte['fecha_fin_real'] ? date('Y-m-d H:i:s', strtotime($corte['fecha_fin_real'])) : null;
            // regla: emergencia se registra ACTIVO/PROGRAMADO de inmediato (se ratifica después); corte programado queda pendiente de aprobación
            $estadoGuardar = $corte['estado'];
            if (!$esEdicion && $corte['tipo'] === 'EMERGENCIA' && $estadoGuardar === 'PENDIENTE_APROBACION') {
                $estadoGuardar = 'ACTIVO';
            }
            if ($esEdicion) {
                $stmt=$db->prepare("UPDATE corte_servicio SET tipo=?,motivo=?,fecha_inicio=?,fecha_fin_estimada=?,fecha_fin_real=?,estado=?,id_infraestructura=?,activa_cisterna=?,comunicado=? WHERE id_corte=?");
                $stmt->execute([$corte['tipo'],$corte['motivo'],$ini,$finEst,$finReal,$estadoGuardar,$corte['id_infraestructura'],$corte['activa_cisterna'],$corte['comunicado']?:null,$id]);
                audit_event('cortes','actualizar','corte_servicio',$id,['estado'=>$estadoGuardar,'tipo'=>$corte['tipo']]);
            } else {
                $stmt=$db->prepare("INSERT INTO corte_servicio (tipo,motivo,fecha_inicio,fecha_fin_estimada,fecha_fin_real,estado,id_infraestructura,activa_cisterna,comunicado,registrado_por) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
                $stmt->execute([$corte['tipo'],$corte['motivo'],$ini,$finEst,$finReal,$estadoGuardar,$corte['id_infraestructura'],$corte['activa_cisterna'],$corte['comunicado']?:null,$_SESSION['user_id']??null]);
                $id = (int)$db->lastInsertId();
                audit_event('cortes','crear','corte_servicio',$id,['estado'=>$estadoGuardar,'tipo'=>$corte['tipo']]);
            }
            $db->prepare("DELETE FROM corte_sector WHERE id_corte=?")->execute([$id]);
            $ins=$db->prepare("INSERT IGNORE INTO corte_sector (id_corte,id_sector) VALUES (?,?)");
            foreach ($sectoresSel as $sid) { if ($sid>0) $ins->execute([$id,$sid]); }
            setFlash('success', $esEdicion ? 'Corte actualizado.' : 'Corte registrado.');
            header('Location: '.BASE_URL.'/modules/cortes/index.php'); exit;
        } catch (Throwable $e) {
            $errores[] = 'No se pudo guardar: '.$e->getMessage();
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>
<div class="mb-8">
    <a href="<?php echo BASE_URL; ?>/modules/cortes/index.php" class="text-sm text-blue-600 hover:text-blue-800 font-semibold"><i class="fa-solid fa-arrow-left mr-1"></i>Volver a cortes</a>
    <h1 class="text-3xl font-bold text-gray-800 mt-2"><?php echo $esEdicion ? 'Editar corte' : 'Registrar corte'; ?></h1>
    <p class="text-gray-500">Cortes programados/emergencia por sector (ciudad de Pampas). Si hay escasez, marque “Activa cisterna”.</p>
</div>

<?php if ($errores): ?>
<div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-4 mb-6 text-sm"><ul class="list-disc pl-5"><?php foreach($errores as $er): ?><li><?php echo sanitize($er); ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
<form method="POST" class="p-6">
    <input type="hidden" name="id_corte" value="<?php echo (int)$id; ?>">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div>
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Tipo *</label>
            <select name="tipo" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5">
                <?php foreach (['PROGRAMADO'=>'Programado','EMERGENCIA'=>'Emergencia','MANTENIMIENTO'=>'Mantenimiento','ESCASEZ'=>'Escasez/deficit'] as $k=>$v): ?>
                <option value="<?php echo $k; ?>" <?php echo $corte['tipo']===$k?'selected':''; ?>><?php echo $v; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Estado *</label>
            <select name="estado" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5">
                <?php foreach (['PENDIENTE_APROBACION'=>'Pendiente aprobación','PROGRAMADO'=>'Programado (aprobado)','ACTIVO'=>'Activo','CERRADO'=>'Cerrado','CANCELADO'=>'Cancelado','RECHAZADO'=>'Rechazado'] as $k=>$v): ?><option value="<?php echo $k; ?>" <?php echo $corte['estado']===$k?'selected':''; ?>><?php echo $v; ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="md:col-span-2">
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Motivo *</label>
            <input type="text" name="motivo" required maxlength="255" value="<?php echo sanitize($corte['motivo']); ?>" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5" placeholder="Ej. Mantenimiento de red / déficit hídrico estacional">
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Inicio *</label>
            <input type="datetime-local" name="fecha_inicio" required value="<?php echo sanitize($corte['fecha_inicio']); ?>" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5">
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Fin estimado</label>
            <input type="datetime-local" name="fecha_fin_estimada" value="<?php echo sanitize($corte['fecha_fin_estimada'] ?? ''); ?>" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5">
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Fin real (al cerrar)</label>
            <input type="datetime-local" name="fecha_fin_real" value="<?php echo sanitize($corte['fecha_fin_real'] ?? ''); ?>" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5">
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Infraestructura relacionada</label>
            <select name="id_infraestructura" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5">
                <option value="">-- Ninguna / no especificada --</option>
                <?php foreach ($infra as $i): ?><option value="<?php echo (int)$i['id_infraestructura']; ?>" <?php echo ((int)($corte['id_infraestructura']??0)===(int)$i['id_infraestructura'])?'selected':''; ?>><?php echo sanitize($i['nombre'].' ('.$i['tipo'].')'); ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="md:col-span-2">
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-2">Sectores afectados</label>
            <div class="grid grid-cols-2 md:grid-cols-3 gap-2 bg-gray-50 border border-gray-200 rounded-lg p-3">
                <?php foreach ($sectores as $s): $sid=(int)$s['id_sector']; ?>
                <label class="flex items-center gap-2 text-sm text-gray-700"><input type="checkbox" name="sectores[]" value="<?php echo $sid; ?>" <?php echo in_array($sid,$sectoresSel,true)?'checked':''; ?> class="rounded border-gray-300 text-blue-600"> <?php echo sanitize($s['nombre_sector']); ?></label>
                <?php endforeach; ?>
                <?php if (empty($sectores)): ?><span class="text-sm text-gray-400">No hay sectores activos.</span><?php endif; ?>
            </div>
        </div>
                <div class="md:col-span-2">
            <label class="flex items-center gap-2 text-sm font-semibold text-gray-700"><input type="checkbox" name="activa_cisterna" value="1" <?php echo !empty($corte['activa_cisterna'])?'checked':''; ?> class="rounded border-gray-300 text-blue-600"> Activa contingencia por cisterna (déficit/escasez)</label>
            <p class="text-xs text-gray-400 mt-1">Marcar cuando el corte/escasez requiera reparto por camión cisterna.</p>
        </div>
        <div class="md:col-span-2">
            <label class="flex items-center gap-2 text-sm font-semibold text-gray-700"><input type="checkbox" name="publicar_aviso" value="1" <?php echo $esEdicion ? '' : 'checked'; ?> class="rounded border-gray-300 text-blue-600"> Publicar aviso en el portal ciudadano</label>
            <p class="text-xs text-gray-400 mt-1">Crea un aviso visible para los sectores afectados (o para todos si no selecciona sectores).</p>
        </div>
        <div class="md:col-span-2">
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Comunicado / detalle para portal</label>
            <textarea name="comunicado" rows="3" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5" placeholder="Mensaje visible para la ciudadanía"><?php echo sanitize($corte['comunicado'] ?? ''); ?></textarea>
        </div>
    </div>
    <div class="mt-6 flex justify-end gap-3">
        <a href="<?php echo BASE_URL; ?>/modules/cortes/index.php" class="bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-bold py-2.5 px-6 rounded-lg">Cancelar</a>
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2.5 px-6 rounded-lg shadow-sm"><i class="fa-solid fa-floppy-disk mr-2"></i> Guardar corte</button>
    </div>
</form>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
