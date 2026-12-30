<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Administrador','Operador','JEFE_AGUA','LECTORISTA','ATENCION','CONSULTA']);
requirePermission('medicion','ver');
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    try {
        if ($accion === 'guardar') {
            $id = (int)($_POST['id_umbral'] ?? 0);
            $nombre = trim($_POST['nombre'] ?? '');
            $tipo = trim($_POST['tipo'] ?? '');
            $temporada = trim($_POST['temporada'] ?? '');
            $vmin = (float)($_POST['valor_min'] ?? 0);
            $vmax = (float)($_POST['valor_max'] ?? 0);
            $activo = isset($_POST['activo']) ? 1 : 0;
            $obs = trim($_POST['observacion'] ?? '');
            $sev = $_POST['severidad'] ?? 'BAJA';
            if ($nombre === '' || $tipo === '' || $vmax < $vmin) {
                setFlash('danger', 'Datos inválidos.');
            } elseif ($id > 0) {
                $db->prepare("UPDATE umbral_alerta SET nombre=?, tipo=?, temporada=?, valor_min=?, valor_max=?, activo=?, observacion=?, severidad=? WHERE id_umbral=?")
                    ->execute([$nombre,$tipo,$temporada,$vmin,$vmax,$activo,$obs,$sev,$id]);
                setFlash('success','Umbral actualizado.');
            } else {
                $db->prepare("INSERT INTO umbral_alerta (nombre, tipo, temporada, valor_min, valor_max, activo, observacion, severidad) VALUES (?,?,?,?,?,?,?,?)")
                    ->execute([$nombre,$tipo,$temporada,$vmin,$vmax,$activo,$obs,$sev]);
                setFlash('success','Umbral registrado.');
            }
        } elseif ($accion === 'eliminar') {
            $id = (int)($_POST['id_umbral'] ?? 0);
            $db->prepare("DELETE FROM umbral_alerta WHERE id_umbral = ?")->execute([$id]);
            setFlash('success','Umbral eliminado.');
        }
        header('Location: '.BASE_URL.'/modules/umbrales/index.php'); exit;
    } catch (Throwable $e) { setFlash('danger','Error: '.$e->getMessage()); }
}

$editar = null;
if (isset($_GET['editar'])) {
    $st = $db->prepare("SELECT * FROM umbral_alerta WHERE id_umbral = ?");
    $st->execute([(int)$_GET['editar']]);
    $editar = $st->fetch() ?: null;
}

$umbrales = $db->query("SELECT * FROM umbral_alerta ORDER BY tipo, temporada, nombre")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>
<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Umbrales de alerta (medición)</h1>
        <p class="text-gray-500">Definen los límites de consumo que disparan una alerta automática al validar una lectura.</p>
    </div>
    <a href="<?php echo BASE_URL; ?>/modules/medidores/index.php" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg font-bold text-sm flex items-center"><i class="fa-solid fa-arrow-left mr-2"></i> Volver a medidores</a>
</div>

<?php if ($editar): ?>
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-8">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50"><h2 class="font-bold text-gray-700">Editar umbral</h2></div>
    <form method="POST" class="p-6">
        <input type="hidden" name="accion" value="guardar">
        <input type="hidden" name="id_umbral" value="<?php echo (int)$editar['id_umbral']; ?>">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div><label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Nombre</label><input name="nombre" required value="<?php echo sanitize($editar['nombre']); ?>" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5"></div>
            <div><label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Tipo</label><input name="tipo" required value="<?php echo sanitize($editar['tipo']); ?>" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5" placeholder="DOMICILIARIO"></div>
            <div><label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Temporada</label><input name="temporada" value="<?php echo sanitize($editar['temporada']); ?>" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5" placeholder="Verano/Invierno"></div>
            <div><label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Severidad</label><select name="severidad" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5"><option value="BAJA" <?php echo $editar['severidad']==='BAJA'?'selected':''; ?>>Baja</option><option value="MEDIA" <?php echo $editar['severidad']==='MEDIA'?'selected':''; ?>>Media</option><option value="ALTA" <?php echo $editar['severidad']==='ALTA'?'selected':''; ?>>Alta</option><option value="CRITICA" <?php echo $editar['severidad']==='CRITICA'?'selected':''; ?>>Crítica</option></select></div>
            <div><label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Valor mín (m³)</label><input name="valor_min" type="number" step="0.01" required value="<?php echo sanitize($editar['valor_min']); ?>" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5"></div>
            <div><label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Valor máx (m³)</label><input name="valor_max" type="number" step="0.01" required value="<?php echo sanitize($editar['valor_max']); ?>" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5"></div>
            <div class="md:col-span-2"><label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Observación</label><input name="observacion" value="<?php echo sanitize($editar['observacion']); ?>" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5"></div>
            <div><label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Activo</label><select name="activo" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5"><option value="1" <?php echo $editar['activo']?'selected':''; ?>>Sí</option><option value="0" <?php echo !$editar['activo']?'selected':''; ?>>No</option></select></div>
        </div>
        <div class="mt-5 flex justify-end gap-3">
            <a href="<?php echo BASE_URL; ?>/modules/umbrales/index.php" class="bg-gray-100 text-gray-600 text-sm font-bold py-2.5 px-5 rounded-lg">Cancelar</a>
            <button class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2.5 px-5 rounded-lg">Guardar umbral</button>
        </div>
    </form>
</div>
<?php endif; ?>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex justify-between items-center">
        <h2 class="font-bold text-gray-700"><i class="fa-solid fa-triangle-exclamation mr-2 text-amber-600"></i> Umbrales registrados</h2>
        <a href="?editar=0" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-bold text-sm shadow-sm flex items-center"><i class="fa-solid fa-plus mr-2"></i> Nuevo umbral</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold">
                <tr>
                    <th class="px-6 py-3">ID</th><th class="px-6 py-3">Nombre</th><th class="px-6 py-3">Tipo</th><th class="px-6 py-3">Temporada</th><th class="px-6 py-3">Rango (m³)</th><th class="px-6 py-3 text-center">Severidad</th><th class="px-6 py-3 text-center">Activo</th><th class="px-6 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($umbrales)): ?>
                <tr><td colspan="8" class="px-6 py-10 text-center text-gray-400">Sin umbrales registrados.</td></tr>
                <?php endif; ?>
                <?php foreach ($umbrales as $u): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 font-mono text-xs text-gray-400">#<?php echo (int)$u['id_umbral']; ?></td>
                    <td class="px-6 py-4 font-medium text-gray-700"><?php echo sanitize($u['nombre']); ?></td>
                    <td class="px-6 py-4 text-gray-600 text-xs"><?php echo sanitize($u['tipo']); ?></td>
                    <td class="px-6 py-4 text-gray-600 text-xs"><?php echo sanitize($u['temporada'] ?: '-'); ?></td>
                    <td class="px-6 py-4 font-semibold text-gray-800"><?php echo number_format((float)$u['valor_min'],2); ?> - <?php echo number_format((float)$u['valor_max'],2); ?></td>
                    <td class="px-6 py-4 text-center"><span class="px-2 py-1 rounded-full text-xs font-bold <?php echo $u['severidad']==='CRITICA'?'bg-red-100 text-red-700':($u['severidad']==='ALTA'?'bg-orange-100 text-orange-700':($u['severidad']==='MEDIA'?'bg-amber-100 text-amber-700':'bg-green-100 text-green-700')); ?>"><?php echo sanitize($u['severidad']); ?></span></td>
                    <td class="px-6 py-4 text-center"><span class="px-2 py-1 rounded-full text-xs font-bold <?php echo $u['activo']?'bg-green-100 text-green-700':'bg-gray-100 text-gray-600'; ?>"><?php echo $u['activo']?'Sí':'No'; ?></span></td>
                    <td class="px-6 py-4 text-right">
                        <a href="?editar=<?php echo (int)$u['id_umbral']; ?>" class="text-blue-600 hover:text-blue-800 p-2" title="Editar"><i class="fa-solid fa-pen"></i></a>
                        <form method="POST" class="inline" onsubmit="return confirm('¿Eliminar este umbral?');">
                            <input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id_umbral" value="<?php echo (int)$u['id_umbral']; ?>">
                            <button class="text-red-600 hover:text-red-800 p-2" title="Eliminar"><i class="fa-solid fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>