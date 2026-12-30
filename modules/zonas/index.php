<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Administrador', 'Operador']);
$db = getDB();
$isAdmin = ($_SESSION['user_role'] ?? '') === 'Administrador';

$sectores = $db->query("SELECT id_sector, nombre_sector FROM sector WHERE estado='ACTIVO' ORDER BY nombre_sector")->fetchAll();
$errorTabla = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$isAdmin) { setFlash('danger','Solo el Administrador puede modificar.'); header('Location: '.BASE_URL.'/modules/zonas/index.php'); exit; }
    $accion = $_POST['accion'] ?? '';
    try {
        if ($accion === 'guardar') {
            $id = (int)($_POST['id_zona'] ?? 0);
            $idSector = (int)($_POST['id_sector'] ?? 0);
            $nombre = trim($_POST['nombre'] ?? '');
            $dias = trim($_POST['dias'] ?? '');
            $hi = trim($_POST['hora_inicio'] ?? '');
            $hf = trim($_POST['hora_fin'] ?? '');
            $estado = $_POST['estado'] ?? 'ACTIVO';
            if ($idSector<=0 || $nombre==='') setFlash('danger','Sector y nombre son obligatorios.');
            elseif (!in_array($estado,['ACTIVO','INACTIVO'],true)) setFlash('danger','Estado inválido.');
            else {
                $hi = $hi !== '' ? $hi.':00' : null;
                $hf = $hf !== '' ? $hf.':00' : null;
                if ($id>0) {
                    $st=$db->prepare("UPDATE zona_abastecimiento SET id_sector=?,nombre=?,dias=?,hora_inicio=?,hora_fin=?,estado=? WHERE id_zona=?");
                    $st->execute([$idSector,$nombre,$dias?:null,$hi,$hf,$estado,$id]);
                    setFlash('success','Zona/horario actualizada.');
                } else {
                    $st=$db->prepare("INSERT INTO zona_abastecimiento (id_sector,nombre,dias,hora_inicio,hora_fin,estado) VALUES (?,?,?,?,?,?)");
                    $st->execute([$idSector,$nombre,$dias?:null,$hi,$hf,$estado]);
                    setFlash('success','Zona/horario registrada.');
                }
            }
        } elseif ($accion === 'estado') {
            $id=(int)($_POST['id_zona'] ?? 0); $nuevo=$_POST['nuevo'] ?? 'ACTIVO';
            if ($id>0 && in_array($nuevo,['ACTIVO','INACTIVO'],true)) { $db->prepare("UPDATE zona_abastecimiento SET estado=? WHERE id_zona=?")->execute([$nuevo,$id]); setFlash('success','Estado actualizado.'); }
        }
    } catch (Throwable $e) { setFlash('danger','Error: '.$e->getMessage()); }
    header('Location: '.BASE_URL.'/modules/zonas/index.php'); exit;
}

$editar = null;
if (isset($_GET['editar'])) {
    try { $st=$db->prepare("SELECT * FROM zona_abastecimiento WHERE id_zona=?"); $st->execute([(int)$_GET['editar']]); $editar=$st->fetch() ?: null; } catch (Throwable $e) {}
}
$zonas = [];
try {
    $zonas = $db->query("SELECT z.*, s.nombre_sector FROM zona_abastecimiento z JOIN sector s ON s.id_sector=z.id_sector ORDER BY s.nombre_sector, z.nombre")->fetchAll();
} catch (Throwable $e) { $errorTabla = $e->getMessage(); }

require_once __DIR__ . '/../../includes/header.php';
?>
<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Zonas y horarios de abastecimiento</h1>
        <p class="text-gray-500">Horario referencial por sector/zona (ciudad de Pampas). No implica cobro; es informativo para la ciudadanía.</p>
    </div>
</div>

<?php if ($errorTabla): ?>
<div class="bg-yellow-50 border border-yellow-200 text-yellow-800 rounded-lg p-4 mb-6 text-sm"><strong>Falta la tabla.</strong> Ejecute <code>database/migration_integral_pampas.sql</code>. <div class="text-xs mt-1"><?php echo sanitize($errorTabla); ?></div></div>
<?php endif; ?>

<?php if ($isAdmin): ?>
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-8">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50"><h2 class="font-bold text-gray-700"><i class="fa-solid fa-clock mr-2 text-blue-600"></i><?php echo $editar ? 'Editar zona/horario' : 'Nueva zona/horario'; ?></h2></div>
    <form method="POST" class="p-6">
        <input type="hidden" name="accion" value="guardar">
        <input type="hidden" name="id_zona" value="<?php echo (int)($editar['id_zona'] ?? 0); ?>">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Sector *</label>
                <select name="id_sector" required class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5">
                    <option value="">Seleccione</option>
                    <?php foreach($sectores as $s): ?><option value="<?php echo (int)$s['id_sector']; ?>" <?php echo ((int)($editar['id_sector']??0)===(int)$s['id_sector'])?'selected':''; ?>><?php echo sanitize($s['nombre_sector']); ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Zona / nombre *</label>
                <input type="text" name="nombre" required maxlength="100" value="<?php echo sanitize($editar['nombre'] ?? ''); ?>" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5" placeholder="Ej. Zona alta / Sector centro">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Días</label>
                <input type="text" name="dias" maxlength="50" value="<?php echo sanitize($editar['dias'] ?? ''); ?>" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5" placeholder="Ej. LUN-MIE-VIE">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Hora inicio</label>
                <input type="time" name="hora_inicio" value="<?php echo sanitize(!empty($editar['hora_inicio']) ? substr($editar['hora_inicio'],0,5) : ''); ?>" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Hora fin</label>
                <input type="time" name="hora_fin" value="<?php echo sanitize(!empty($editar['hora_fin']) ? substr($editar['hora_fin'],0,5) : ''); ?>" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Estado</label>
                <select name="estado" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5"><option value="ACTIVO" <?php echo (($editar['estado']??'ACTIVO')==='ACTIVO')?'selected':''; ?>>ACTIVO</option><option value="INACTIVO" <?php echo (($editar['estado']??'')==='INACTIVO')?'selected':''; ?>>INACTIVO</option></select>
            </div>
        </div>
        <div class="mt-6 flex justify-end gap-3">
            <?php if ($editar): ?><a href="<?php echo BASE_URL; ?>/modules/zonas/index.php" class="bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-bold py-2.5 px-6 rounded-lg">Cancelar</a><?php endif; ?>
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2.5 px-6 rounded-lg shadow-sm"><i class="fa-solid fa-floppy-disk mr-2"></i><?php echo $editar ? 'Guardar cambios' : 'Registrar'; ?></button>
        </div>
    </form>
</div>
<?php endif; ?>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50"><h2 class="font-bold text-gray-700">Horarios registrados</h2></div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold"><tr><th class="px-6 py-3">Sector</th><th class="px-6 py-3">Zona</th><th class="px-6 py-3">Días</th><th class="px-6 py-3">Horario</th><th class="px-6 py-3">Estado</th><?php if($isAdmin): ?><th class="px-6 py-3 text-right">Acciones</th><?php endif; ?></tr></thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($zonas)): ?><tr><td colspan="6" class="px-6 py-10 text-center text-gray-400">No hay horarios registrados.</td></tr><?php endif; ?>
                <?php foreach ($zonas as $z): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-3 font-medium text-gray-700"><?php echo sanitize($z['nombre_sector']); ?></td>
                    <td class="px-6 py-3 text-gray-700"><?php echo sanitize($z['nombre']); ?></td>
                    <td class="px-6 py-3 text-gray-600"><?php echo sanitize($z['dias'] ?: '-'); ?></td>
                    <td class="px-6 py-3 text-gray-600"><?php echo ($z['hora_inicio'] && $z['hora_fin']) ? sanitize(substr($z['hora_inicio'],0,5).' - '.substr($z['hora_fin'],0,5)) : '-'; ?></td>
                    <td class="px-6 py-3"><span class="px-2 py-1 rounded text-xs font-bold <?php echo $z['estado']==='ACTIVO'?'bg-green-100 text-green-700':'bg-gray-100 text-gray-600'; ?>"><?php echo sanitize($z['estado']); ?></span></td>
                    <?php if($isAdmin): ?><td class="px-6 py-3 text-right whitespace-nowrap">
                        <a href="<?php echo BASE_URL; ?>/modules/zonas/index.php?editar=<?php echo (int)$z['id_zona']; ?>" class="text-blue-600 text-xs font-semibold mr-2">Editar</a>
                        <form method="POST" class="inline"><input type="hidden" name="accion" value="estado"><input type="hidden" name="id_zona" value="<?php echo (int)$z['id_zona']; ?>"><input type="hidden" name="nuevo" value="<?php echo $z['estado']==='ACTIVO'?'INACTIVO':'ACTIVO'; ?>"><button class="text-gray-500 text-xs font-semibold"><?php echo $z['estado']==='ACTIVO'?'Desactivar':'Activar'; ?></button></form>
                    </td><?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>