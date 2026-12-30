<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Administrador','Operador','JEFE_AGUA','LECTORISTA','ATENCION']);
requirePermission('medicion','ver');
$db = getDB();
$isAdmin = ($_SESSION['user_role'] ?? '') === 'Administrador';
$errorTabla = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isAdmin) {
    $accion = $_POST['accion'] ?? '';
    try {
        if ($accion === 'guardar_suministro') {
            $id = (int)($_POST['id_suministro'] ?? 0);
            $codigo = trim($_POST['codigo_suministro'] ?? '');
            $titular = trim($_POST['titular'] ?? '');
            $dni = trim($_POST['dni'] ?? '');
            $dir = trim($_POST['direccion'] ?? '');
            $idVia = (int)($_POST['id_via'] ?? 0) ?: null;
            $estado = $_POST['estado'] ?? 'ACTIVO';
            $fecha = trim($_POST['fecha_alta'] ?? '') ?: null;
            if ($codigo==='' || $titular==='') setFlash('danger','Código y titular son obligatorios.');
            else {
                if ($id>0) {
                    $st=$db->prepare("UPDATE padron_suministro SET codigo_suministro=?, titular=?, dni=?, direccion=?, id_via=?, estado=?, fecha_alta=? WHERE id_suministro=?");
                    $st->execute([$codigo,$titular,$dni?:null,$dir?:null,$idVia,$estado,$fecha,$id]);
                    setFlash('success','Suministro actualizado.');
                } else {
                    $st=$db->prepare("INSERT INTO padron_suministro (codigo_suministro,titular,dni,direccion,id_via,estado,fecha_alta) VALUES (?,?,?,?,?,?,?)");
                    $st->execute([$codigo,$titular,$dni?:null,$dir?:null,$idVia,$estado,$fecha]);
                    setFlash('success','Suministro registrado.');
                }
            }
        } elseif ($accion === 'guardar_medidor') {
            $idSum = (int)($_POST['id_suministro'] ?? 0);
            $serie = trim($_POST['numero_serie'] ?? '');
            $marca = trim($_POST['marca'] ?? '');
            $diam = (int)($_POST['diametro_mm'] ?? 0) ?: null;
            $lectIni = (float)($_POST['lectura_inicial'] ?? 0);
            $fechaInst = trim($_POST['fecha_instalacion'] ?? '') ?: null;
            if ($idSum<=0 || $serie==='') setFlash('danger','Suministro y serie son obligatorios.');
            else {
                $st=$db->prepare("INSERT INTO medidor (id_suministro,numero_serie,marca,diametro_mm,estado,fecha_instalacion,lectura_inicial) VALUES (?,?,?,?, 'INSTALADO', ?, ?)");
                $st->execute([$idSum,$serie,$marca?:null,$diam,$fechaInst,$lectIni]);
                setFlash('success','Medidor asignado (simulado/real).');
            }
        } elseif ($accion === 'simular_lectura') {
            $idMed = (int)($_POST['id_medidor'] ?? 0);
            $fecha = trim($_POST['fecha_lectura'] ?? date('Y-m-d'));
            $lectura = (float)($_POST['lectura_m3'] ?? 0);
            $obs = trim($_POST['observacion'] ?? '');
            if ($idMed<=0) setFlash('danger','Medidor inválido.');
            else {
                $prev = $db->prepare("SELECT lectura_m3 FROM lectura_medidor WHERE id_medidor=? AND fecha_lectura < ? ORDER BY fecha_lectura DESC LIMIT 1");
                $prev->execute([$idMed,$fecha]);
                $prevVal = $prev->fetchColumn();
                if ($prevVal === false) { $st0=$db->prepare("SELECT lectura_inicial FROM medidor WHERE id_medidor=?"); $st0->execute([$idMed]); $prevVal=$st0->fetchColumn() ?: 0; }
                $consumo = max(0, round($lectura - (float)$prevVal, 2));
                $st=$db->prepare("INSERT INTO lectura_medidor (id_medidor,fecha_lectura,lectura_m3,consumo_m3,observacion,fuente,estado_validacion,registrado_por)
                    VALUES (?,?,?,?,?,'SIMULADA','PENDIENTE',?)
                    ON DUPLICATE KEY UPDATE lectura_m3=VALUES(lectura_m3), consumo_m3=VALUES(consumo_m3), observacion=VALUES(observacion), fuente='SIMULADA', estado_validacion='PENDIENTE', registrado_por=VALUES(registrado_por)");
                $st->execute([$idMed,$fecha,$lectura,$consumo,$obs?:null,(int)($_SESSION['user_id']??0)]);
                setFlash('success','Lectura registrada. Consumo calculado: '.$consumo.' m³.');
            }
        }
    } catch (Throwable $e) { setFlash('danger','Error: '.$e->getMessage()); }
    header('Location: '.BASE_URL.'/modules/medidores/index.php'); exit;
}

$editar = null;
if (isset($_GET['editar'])) { try { $st=$db->prepare("SELECT * FROM padron_suministro WHERE id_suministro=?"); $st->execute([(int)$_GET['editar']]); $editar=$st->fetch()?:null; } catch(Throwable $e){} }

$idsSec = userSectorIds();
[$whereVia, $paramsVia] = alcanceSectorWhere($db, 's');
$sqlVia = "SELECT v.id_via, v.tipo_via, v.nombre_via, s.nombre_sector FROM via v JOIN sector s ON s.id_sector=v.id_sector WHERE v.estado='ACTIVO'";
if ($whereVia !== '') {
    $sqlVia .= ' ' . $whereVia;
}
$stmtVia = $db->prepare($sqlVia);
$stmtVia->execute($paramsVia);
$vias = $stmtVia->fetchAll();

$rows = [];$medidores=[];
try {
    [$whereRow, $paramsRow] = alcanceSectorWhere($db, 's');
    $sqlRow = "SELECT ps.*, v.tipo_via, v.nombre_via, s.nombre_sector, m.id_medidor, m.numero_serie, m.estado AS estado_medidor,
            (SELECT l.lectura_m3 FROM lectura_medidor l WHERE l.id_medidor=m.id_medidor ORDER BY l.fecha_lectura DESC LIMIT 1) AS ultima_lectura,
            (SELECT l.consumo_m3 FROM lectura_medidor l WHERE l.id_medidor=m.id_medidor ORDER BY l.fecha_lectura DESC LIMIT 1) AS ultimo_consumo,
            (SELECT l.fecha_lectura FROM lectura_medidor l WHERE l.id_medidor=m.id_medidor ORDER BY l.fecha_lectura DESC LIMIT 1) AS fecha_ultima
        FROM padron_suministro ps
        LEFT JOIN via v ON v.id_via=ps.id_via
        LEFT JOIN sector s ON s.id_sector=v.id_sector
        LEFT JOIN medidor m ON m.id_suministro=ps.id_suministro AND m.estado='INSTALADO'";
    if ($whereRow !== '') {
        $sqlRow .= ' ' . $whereRow;
    }
    $sqlRow .= " ORDER BY ps.codigo_suministro";
    $stmtRow = $db->prepare($sqlRow);
    $stmtRow->execute($paramsRow);
    $rows = $stmtRow->fetchAll();

    $sqlMed = "SELECT m.id_medidor, m.numero_serie, ps.codigo_suministro, ps.titular FROM medidor m JOIN padron_suministro ps ON ps.id_suministro=m.id_suministro LEFT JOIN via v ON v.id_via=ps.id_via LEFT JOIN sector s ON s.id_sector=v.id_sector WHERE m.estado='INSTALADO'";
    // filtrar medidores por sector de la vía del suministro
    if ($idsSec !== null && count($idsSec) > 0) {
        $marc = implode(',', array_fill(0, count($idsSec), '?'));
        $sqlMed .= " AND s.id_sector IN ({$marc})";
        $stmtMed = $db->prepare($sqlMed);
        $stmtMed->execute($idsSec);
    } else {
        $stmtMed = $db->query($sqlMed);
    }
    $medidores = $stmtMed->fetchAll();
} catch (Throwable $e) { $errorTabla = $e->getMessage(); }

require_once __DIR__ . '/../../includes/header.php';
?>
<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Padrón de conexiones y medidores</h1>
        <p class="text-gray-500">Ciudad de Pampas. Medición <strong>informativa</strong> (sin cobro). Permite simular lecturas como referencia tipo Electrocentro.</p>
    </div>
    <span class="text-xs font-semibold bg-blue-50 text-blue-700 px-3 py-2 rounded-lg"><?php echo count($rows); ?> suministro(s)</span>
</div>

<?php if ($errorTabla): ?>
<div class="bg-yellow-50 border border-yellow-200 text-yellow-800 rounded-lg p-4 mb-6 text-sm"><strong>Faltan tablas de padrón/medidores.</strong> Ejecute la migración/creación de tablas de medidores. <div class="text-xs mt-1"><?php echo sanitize($errorTabla); ?></div></div>
<?php endif; ?>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-8">
    <div class="xl:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-5 border-b border-gray-100 bg-gray-50/50"><h2 class="font-bold text-gray-700"><i class="fa-solid fa-house-user mr-2 text-blue-600"></i><?php echo $editar ? 'Editar suministro' : 'Nuevo suministro'; ?></h2></div>
        <form method="POST" class="p-6">
            <input type="hidden" name="accion" value="guardar_suministro">
            <input type="hidden" name="id_suministro" value="<?php echo (int)($editar['id_suministro'] ?? 0); ?>">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div><label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Código suministro *</label><input name="codigo_suministro" required value="<?php echo sanitize($editar['codigo_suministro'] ?? ''); ?>" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5" placeholder="PAM-001001"></div>
                <div class="md:col-span-2"><label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Titular *</label><input name="titular" required value="<?php echo sanitize($editar['titular'] ?? ''); ?>" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5"></div>
                <div><label class="block text-xs font-semibold text-gray-400 uppercase mb-1">DNI</label><input name="dni" value="<?php echo sanitize($editar['dni'] ?? ''); ?>" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5"></div>
                <div class="md:col-span-2"><label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Dirección</label><input name="direccion" value="<?php echo sanitize($editar['direccion'] ?? ''); ?>" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5"></div>
                <div class="md:col-span-2"><label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Vía / sector</label><select name="id_via" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5"><option value="">--</option><?php foreach($vias as $v): ?><option value="<?php echo (int)$v['id_via']; ?>" <?php echo ((int)($editar['id_via']??0)===(int)$v['id_via'])?'selected':''; ?>><?php echo sanitize($v['nombre_sector'].' - '.$v['tipo_via'].' '.$v['nombre_via']); ?></option><?php endforeach; ?></select></div>
                <div><label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Estado</label><select name="estado" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5"><?php foreach(['ACTIVO','CORTADO','SUSPENDIDO'] as $e): ?><option value="<?php echo $e; ?>" <?php echo (($editar['estado']??'ACTIVO')===$e)?'selected':''; ?>><?php echo $e; ?></option><?php endforeach; ?></select></div>
                <div><label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Fecha alta</label><input type="date" name="fecha_alta" value="<?php echo sanitize($editar['fecha_alta'] ?? ''); ?>" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5"></div>
            </div>
            <div class="mt-5 flex justify-end gap-3"><?php if($editar): ?><a href="<?php echo BASE_URL; ?>/modules/medidores/index.php" class="bg-gray-100 text-gray-600 text-sm font-bold py-2.5 px-5 rounded-lg">Cancelar</a><?php endif; ?><button class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2.5 px-5 rounded-lg">Guardar suministro</button></div>
        </form>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-5 border-b border-gray-100 bg-gray-50/50"><h2 class="font-bold text-gray-700"><i class="fa-solid fa-gauge-high mr-2 text-amber-600"></i>Asignar medidor / lectura</h2></div>
        <div class="p-5 space-y-5">
            <form method="POST" class="space-y-3">
                <input type="hidden" name="accion" value="guardar_medidor">
                <div><label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Suministro (ID)</label><input name="id_suministro" type="number" min="1" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5" placeholder="ID suministro"></div>
                <div><label class="block text-xs font-semibold text-gray-400 uppercase mb-1">N° serie medidor</label><input name="numero_serie" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5" placeholder="MTR-PAMP-..."></div>
                <div class="grid grid-cols-2 gap-2"><input name="marca" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5" placeholder="Marca"><input name="diametro_mm" type="number" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5" placeholder="Ø mm"></div>
                <div class="grid grid-cols-2 gap-2"><input type="date" name="fecha_instalacion" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5"><input name="lectura_inicial" type="number" step="0.01" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5" placeholder="Lectura inicial m³"></div>
                <button class="w-full bg-amber-500 hover:bg-amber-600 text-white text-sm font-bold py-2.5 rounded-lg">Asignar medidor</button>
            </form>
            <hr class="border-gray-100">
            <form method="POST" class="space-y-3">
                <input type="hidden" name="accion" value="simular_lectura">
                <div><label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Medidor</label><select name="id_medidor" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5"><?php foreach($medidores as $m): ?><option value="<?php echo (int)$m['id_medidor']; ?>"><?php echo sanitize($m['codigo_suministro'].' - '.$m['numero_serie'].' ('.$m['titular'].')'); ?></option><?php endforeach; ?><?php if(empty($medidores)): ?><option value="">Sin medidores</option><?php endif; ?></select></div>
                <div class="grid grid-cols-2 gap-2"><input type="date" name="fecha_lectura" value="<?php echo date('Y-m-d'); ?>" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5"><input name="lectura_m3" type="number" step="0.01" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5" placeholder="Lectura m³"></div>
                <input name="observacion" class="w-full bg-gray-50 border border-gray-200 text-sm rounded-lg p-2.5" placeholder="Observación (opcional)">
                <button class="w-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2.5 rounded-lg">Registrar lectura (simulada)</button>
            </form>
            <p class="text-[11px] text-gray-400">Consumo = lectura actual - lectura anterior. Datos simulados para demostración (sin cobro).</p>
        </div>
    </div>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex justify-between items-center"><h2 class="font-bold text-gray-700">Padrón / estado de medidores</h2><a href="<?php echo BASE_URL; ?>/portal/consumo.php" class="text-xs font-semibold text-blue-600 hover:underline" target="_blank">Ver portal de consumo</a></div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold"><tr><th class="px-4 py-3">ID</th><th class="px-4 py-3">Suministro</th><th class="px-4 py-3">Titular / dirección</th><th class="px-4 py-3">Medidor</th><th class="px-4 py-3">Última lectura</th><th class="px-4 py-3">Consumo</th><th class="px-4 py-3">Estado</th><th class="px-4 py-3"></th></tr></thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($rows)): ?><tr><td colspan="8" class="px-6 py-10 text-center text-gray-400">Sin suministros registrados.</td></tr><?php endif; ?>
                <?php foreach($rows as $r): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 text-gray-400 text-xs">#<?php echo (int)$r['id_suministro']; ?></td>
                    <td class="px-4 py-3 font-semibold text-gray-800"><?php echo sanitize($r['codigo_suministro']); ?><div class="text-xs text-gray-400 font-normal"><?php echo sanitize(($r['nombre_sector']? $r['nombre_sector'].' - ':'').($r['nombre_via']? $r['tipo_via'].' '.$r['nombre_via']:'Sin vía')); ?></div></td>
                    <td class="px-4 py-3 text-gray-700"><?php echo sanitize($r['titular']); ?><div class="text-xs text-gray-400"><?php echo sanitize($r['direccion'] ?: '-'); ?></div></td>
                    <td class="px-4 py-3 text-gray-600"><?php echo $r['numero_serie'] ? sanitize($r['numero_serie']) : '<span class="text-amber-600 text-xs font-semibold">Sin medidor</span>'; ?></td>
                    <td class="px-4 py-3 text-gray-600"><?php echo $r['fecha_ultima'] ? sanitize(formatDate($r['fecha_ultima']).' ('.number_format((float)$r['ultima_lectura'],2).' m³)') : '-'; ?></td>
                    <td class="px-4 py-3 font-semibold text-blue-700"><?php echo $r['ultimo_consumo']!==null ? number_format((float)$r['ultimo_consumo'],2).' m³' : '-'; ?></td>
                    <td class="px-4 py-3"><span class="px-2 py-1 rounded text-xs font-bold <?php echo $r['estado']==='ACTIVO'?'bg-green-100 text-green-700':'bg-red-100 text-red-700'; ?>"><?php echo sanitize($r['estado']); ?></span></td>
                    <td class="px-4 py-3 text-right"><a class="text-blue-600 text-xs font-semibold mr-2" href="<?php echo BASE_URL; ?>/modules/medidores/index.php?editar=<?php echo (int)$r['id_suministro']; ?>">Editar</a><?php if($r['numero_serie']): ?><a class="text-gray-600 text-xs font-semibold" href="<?php echo BASE_URL; ?>/modules/medidores/ver.php?id=<?php echo (int)$r['id_medidor']; ?>">Historial</a><?php endif; ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>