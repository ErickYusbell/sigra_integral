<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Administrador', 'Operador']);
$db = getDB();
$isAdmin = ($_SESSION['user_role'] ?? '') === 'Administrador';

$tipos = ['CAPTACION' => 'Captación', 'PTAP' => 'PTAP', 'RESERVORIO' => 'Reservorio', 'LINEA' => 'Línea', 'VALVULA' => 'Válvula', 'OTRO' => 'Otro'];
$estados = ['OPERATIVO', 'MANTENIMIENTO', 'FUERA_SERVICIO'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$isAdmin) {
        setFlash('danger', 'Solo el Administrador puede modificar infraestructura.');
        header('Location: ' . BASE_URL . '/modules/infraestructura/index.php');
        exit;
    }
    $accion = $_POST['accion'] ?? '';
    try {
        if ($accion === 'guardar') {
            $id = (int)($_POST['id_infraestructura'] ?? 0);
            $tipo = $_POST['tipo'] ?? 'OTRO';
            $nombre = trim($_POST['nombre'] ?? '');
            $ubicacion = trim($_POST['ubicacion'] ?? '');
            $sectorRef = trim($_POST['sector_referencia'] ?? '');
            $capacidad = trim($_POST['capacidad'] ?? '');
            $caudal = trim($_POST['caudal'] ?? '');
            $estado = $_POST['estado'] ?? 'OPERATIVO';
            $fuente = trim($_POST['fuente_dato'] ?? '');
            $obs = trim($_POST['observacion'] ?? '');
            // Campos de fuente técnica
            $utmEste = trim($_POST['utm_este'] ?? '');
            $utmNorte = trim($_POST['utm_norte'] ?? '');
            $utmZona = trim($_POST['utm_zona'] ?? '');
            $altitud = trim($_POST['altitud_msnn'] ?? '');
            $caudalAut = trim($_POST['caudal_autorizado_ls'] ?? '');
            $caudalEstiaje = trim($_POST['caudal_estiaje_ls'] ?? '');
            $volumenAnual = trim($_POST['volumen_anual_m3'] ?? '');
            $regimenHoras = trim($_POST['regimen_horas_dia'] ?? '');
            $capacidadM3 = trim($_POST['capacidad_m3'] ?? '');
            $areaM2 = trim($_POST['area_m2'] ?? '');
            $tratamiento = trim($_POST['tratamiento_requerido'] ?? '');
            $obsCalidad = trim($_POST['observacion_calidad'] ?? '');
            $situacionLegal = trim($_POST['situacion_legal'] ?? '');
            if ($nombre === '' || !isset($tipos[$tipo])) {
                setFlash('danger', 'Nombre y tipo son obligatorios.');
            } elseif (!in_array($estado, $estados, true)) {
                setFlash('danger', 'Estado no válido.');
            } elseif ($id > 0) {
                $stmt = $db->prepare("UPDATE infraestructura SET tipo=?, nombre=?, ubicacion=?, sector_referencia=?, capacidad=?, caudal=?, estado=?, fuente_dato=?, observacion=?, utm_este=?, utm_norte=?, utm_zona=?, altitud_msnn=?, caudal_autorizado_ls=?, caudal_estiaje_ls=?, volumen_anual_m3=?, regimen_horas_dia=?, capacidad_m3=?, area_m2=?, tratamiento_requerido=?, observacion_calidad=?, situacion_legal=? WHERE id_infraestructura=?");
                $stmt->execute([
                    $tipo,$nombre,$ubicacion?:null,$sectorRef?:null,$capacidad?:null,$caudal?:null,$estado,$fuente?:null,$obs?:null,
                    $utmEste?:null,$utmNorte?:null,$utmZona?:null,$altitud?:null,$caudalAut?:null,$caudalEstiaje?:null,
                    $volumenAnual?:null,$regimenHoras?:null,$capacidadM3?:null,$areaM2?:null,$tratamiento?:null,
                    $obsCalidad?:null,$situacionLegal?:null,$id
                ]);
                setFlash('success', 'Infraestructura actualizada.');
            } else {
                $stmt = $db->prepare("INSERT INTO infraestructura (tipo,nombre,ubicacion,sector_referencia,capacidad,caudal,estado,fuente_dato,observacion,utm_este,utm_norte,utm_zona,altitud_msnn,caudal_autorizado_ls,caudal_estiaje_ls,volumen_anual_m3,regimen_horas_dia,capacidad_m3,area_m2,tratamiento_requerido,observacion_calidad,situacion_legal) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
                $stmt->execute([
                    $tipo,$nombre,$ubicacion?:null,$sectorRef?:null,$capacidad?:null,$caudal?:null,$estado,$fuente?:null,$obs?:null,
                    $utmEste?:null,$utmNorte?:null,$utmZona?:null,$altitud?:null,$caudalAut?:null,$caudalEstiaje?:null,
                    $volumenAnual?:null,$regimenHoras?:null,$capacidadM3?:null,$areaM2?:null,$tratamiento?:null,
                    $obsCalidad?:null,$situacionLegal?:null
                ]);
                setFlash('success', 'Infraestructura registrada.');
            }
        }
    } catch (Throwable $e) {
        setFlash('danger', 'Error: ' . $e->getMessage());
    }
    header('Location: ' . BASE_URL . '/modules/infraestructura/index.php');
    exit;
}

$editar = null;
if (isset($_GET['editar'])) {
    $stmt = $db->prepare("SELECT * FROM infraestructura WHERE id_infraestructura = ?");
    $stmt->execute([(int)$_GET['editar']]);
    $editar = $stmt->fetch() ?: null;
}

$items = [];
try {
    $items = $db->query("SELECT * FROM infraestructura ORDER BY FIELD(tipo,'CAPTACION','PTAP','RESERVORIO','LINEA','VALVULA','OTRO'), nombre")->fetchAll();
} catch (Throwable $e) {
    $items = [];
    $errorTabla = $e->getMessage();
}

require_once __DIR__ . '/../../includes/header.php';
?>
<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Infraestructura hídrica</h1>
        <p class="text-gray-500">Captación, PTAP, reservorios y activos del servicio de agua potable (ciudad de Pampas).</p>
    </div>
    <?php if (!$isAdmin): ?><span class="text-xs font-semibold text-gray-500 bg-gray-100 px-3 py-2 rounded-lg"><i class="fa-solid fa-lock mr-2"></i>Solo lectura</span><?php endif; ?>
</div>

<?php if (!empty($errorTabla)): ?>
<div class="bg-yellow-50 border border-yellow-200 text-yellow-800 rounded-lg p-4 mb-6 text-sm">
    <strong>Falta la tabla de infraestructura.</strong> Ejecute <code>database/migration_integral_pampas.sql</code> en la BD.
    <div class="text-xs mt-1 text-yellow-700"><?php echo sanitize($errorTabla); ?></div>
</div>
<?php endif; ?>

<?php if ($isAdmin): ?>
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-8">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50">
        <h2 class="font-bold text-gray-700 flex items-center"><i class="fa-solid fa-water mr-2 text-blue-600"></i> <?php echo $editar ? 'Editar infraestructura' : 'Nueva infraestructura'; ?></h2>
    </div>
    <form method="POST" class="p-6">
        <input type="hidden" name="accion" value="guardar">
        <input type="hidden" name="id_infraestructura" value="<?php echo (int)($editar['id_infraestructura'] ?? 0); ?>">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Tipo *</label>
                <select name="tipo" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                    <?php foreach ($tipos as $k=>$v): ?><option value="<?php echo $k; ?>" <?php echo (($editar['tipo'] ?? '')===$k)?'selected':''; ?>><?php echo $v; ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Nombre *</label>
                <input type="text" name="nombre" required maxlength="120" value="<?php echo sanitize($editar['nombre'] ?? ''); ?>" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5" placeholder="Ej. Reservorio Chalampampa">
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Ubicación</label>
                <input type="text" name="ubicacion" maxlength="200" value="<?php echo sanitize($editar['ubicacion'] ?? ''); ?>" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Sector / referencia</label>
                <input type="text" name="sector_referencia" maxlength="100" value="<?php echo sanitize($editar['sector_referencia'] ?? ''); ?>" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Capacidad</label>
                <input type="text" name="capacidad" maxlength="60" value="<?php echo sanitize($editar['capacidad'] ?? ''); ?>" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5" placeholder="Ej. 150 m3">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Caudal</label>
                <input type="text" name="caudal" maxlength="60" value="<?php echo sanitize($editar['caudal'] ?? ''); ?>" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5" placeholder="Ej. 5 l/s">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Estado</label>
                <select name="estado" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                    <?php foreach ($estados as $e): ?><option value="<?php echo $e; ?>" <?php echo (($editar['estado'] ?? 'OPERATIVO')===$e)?'selected':''; ?>><?php echo str_replace('_',' ',$e); ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Fuente de dato</label>
                <input type="text" name="fuente_dato" maxlength="200" value="<?php echo sanitize($editar['fuente_dato'] ?? ''); ?>" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5" placeholder="Ej. MPT saneamiento físico legal 2025">
            </div>
        </div>

        <!-- Datos técnicos de fuente -->
        <div class="mt-6 p-4 bg-amber-50 border border-amber-200 rounded-lg">
            <h3 class="text-xs font-bold text-amber-800 uppercase mb-3 flex items-center"><i class="fa-solid fa-faucet-drip mr-2"></i> Datos técnicos de fuente (captación / PTAP)</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div><label class="block text-xs font-semibold text-gray-400 uppercase mb-1">UTM Este</label><input type="text" name="utm_este" maxlength="30" value="<?php echo sanitize($editar['utm_este'] ?? ''); ?>" class="w-full bg-white border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5"></div>
                <div><label class="block text-xs font-semibold text-gray-400 uppercase mb-1">UTM Norte</label><input type="text" name="utm_norte" maxlength="30" value="<?php echo sanitize($editar['utm_norte'] ?? ''); ?>" class="w-full bg-white border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5"></div>
                <div><label class="block text-xs font-semibold text-gray-400 uppercase mb-1">UTM Zona</label><input type="text" name="utm_zona" maxlength="10" value="<?php echo sanitize($editar['utm_zona'] ?? ''); ?>" class="w-full bg-white border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5"></div>
                <div><label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Altitud msnn (m)</label><input type="text" name="altitud_msnn" maxlength="10" value="<?php echo sanitize($editar['altitud_msnn'] ?? ''); ?>" class="w-full bg-white border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5"></div>
                <div><label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Caudal autorizado (l/s)</label><input type="text" name="caudal_autorizado_ls" maxlength="20" value="<?php echo sanitize($editar['caudal_autorizado_ls'] ?? ''); ?>" class="w-full bg-white border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5"></div>
                <div><label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Caudal estiaje (l/s)</label><input type="text" name="caudal_estiaje_ls" maxlength="20" value="<?php echo sanitize($editar['caudal_estiaje_ls'] ?? ''); ?>" class="w-full bg-white border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5"></div>
                <div><label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Volumen anual (m³)</label><input type="text" name="volumen_anual_m3" maxlength="20" value="<?php echo sanitize($editar['volumen_anual_m3'] ?? ''); ?>" class="w-full bg-white border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5"></div>
                <div><label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Régimen horas/día</label><input type="text" name="regimen_horas_dia" maxlength="10" value="<?php echo sanitize($editar['regimen_horas_dia'] ?? ''); ?>" class="w-full bg-white border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5"></div>
                <div><label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Capacidad (m³)</label><input type="text" name="capacidad_m3" maxlength="20" value="<?php echo sanitize($editar['capacidad_m3'] ?? ''); ?>" class="w-full bg-white border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5"></div>
                <div><label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Área (m²)</label><input type="text" name="area_m2" maxlength="20" value="<?php echo sanitize($editar['area_m2'] ?? ''); ?>" class="w-full bg-white border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5"></div>
                <div class="md:col-span-3"><label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Tratamiento requerido</label><input type="text" name="tratamiento_requerido" maxlength="100" value="<?php echo sanitize($editar['tratamiento_requerido'] ?? ''); ?>" class="w-full bg-white border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5"></div>
                <div class="md:col-span-3"><label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Observación calidad</label><input type="text" name="observacion_calidad" maxlength="200" value="<?php echo sanitize($editar['observacion_calidad'] ?? ''); ?>" class="w-full bg-white border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5"></div>
                <div class="md:col-span-3"><label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Situación legal</label><input type="text" name="situacion_legal" maxlength="100" value="<?php echo sanitize($editar['situacion_legal'] ?? ''); ?>" class="w-full bg-white border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5"></div>
            </div>
        </div>

        <div class="md:col-span-3">
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Observación</label>
            <textarea name="observacion" rows="2" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5"><?php echo sanitize($editar['observacion'] ?? ''); ?></textarea>
        </div>
        </div>
        <div class="mt-6 flex justify-end gap-3">
            <?php if ($editar): ?><a href="<?php echo BASE_URL; ?>/modules/infraestructura/index.php" class="bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-bold py-2.5 px-6 rounded-lg">Cancelar</a><?php endif; ?>
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2.5 px-6 rounded-lg shadow-sm"><i class="fa-solid fa-floppy-disk mr-2"></i> <?php echo $editar ? 'Guardar cambios' : 'Registrar'; ?></button>
        </div>
    </form>
</div>
<?php endif; ?>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between">
        <h2 class="font-bold text-gray-700"><i class="fa-solid fa-database mr-2 text-blue-600"></i>Activos registrados</h2>
        <span class="text-xs font-semibold text-gray-500"><?php echo count($items); ?> en total</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold">
                <tr><th class="px-6 py-3">Tipo</th><th class="px-6 py-3">Nombre</th><th class="px-6 py-3">Ubicación</th><th class="px-6 py-3">Capacidad / Caudal</th><th class="px-6 py-3">Estado</th><?php if ($isAdmin): ?><th class="px-6 py-3 text-right">Acciones</th><?php endif; ?></tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($items)): ?>
                <tr><td colspan="6" class="px-6 py-10 text-center text-gray-400">No hay infraestructura registrada.</td></tr>
                <?php endif; ?>
                <?php foreach ($items as $it): ?>
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-6 py-3"><span class="text-xs font-bold px-2 py-1 rounded bg-blue-50 text-blue-700"><?php echo sanitize($tipos[$it['tipo']] ?? $it['tipo']); ?></span></td>
                    <td class="px-6 py-3 font-semibold text-gray-800"><?php echo sanitize($it['nombre']); ?><div class="text-xs text-gray-400 font-normal"><?php echo sanitize($it['sector_referencia'] ?? ''); ?></div></td>
                    <td class="px-6 py-3 text-gray-600"><?php echo sanitize($it['ubicacion'] ?? '-'); ?></td>
                    <td class="px-6 py-3 text-gray-600"><?php echo sanitize(trim(($it['capacidad'] ?? '') . (($it['capacidad'] && $it['caudal']) ? ' / ' : '') . ($it['caudal'] ?? '')) ?: '-'); ?></td>
                    <td class="px-6 py-3"><?php $ok = ($it['estado'] ?? '') === 'OPERATIVO'; ?><span class="px-2 py-1 rounded text-xs font-bold <?php echo $ok ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>"><?php echo sanitize(str_replace('_',' ',$it['estado'])); ?></span></td>
                    <?php if ($isAdmin): ?><td class="px-6 py-3 text-right"><a href="<?php echo BASE_URL; ?>/modules/infraestructura/index.php?editar=<?php echo (int)$it['id_infraestructura']; ?>" class="text-blue-600 hover:text-blue-800 text-xs font-semibold"><i class="fa-solid fa-pen mr-1"></i>Editar</a></td><?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
