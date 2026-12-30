<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Administrador','Operador','JEFE_AGUA','LECTORISTA','ATENCION','CONSULTA']);
requirePermission('medicion','ver');
$db = getDB();

$estadoFiltro = in_array($_GET['estado'] ?? '', ['PENDIENTE','ATENDIDO','CERRADO'], true) ? $_GET['estado'] : 'PENDIENTE';
$idSectorFiltro = (int)($_GET['sector'] ?? 0);

$idsSector = userSectorIds();
if ($idsSector !== null && !in_array($idSectorFiltro, $idsSector, true)) {
    $idSectorFiltro = 0;
}

$sectores = $db->query("SELECT id_sector, nombre_sector FROM sector WHERE estado='ACTIVO' ORDER BY nombre_sector")->fetchAll();

$where = ['a.estado = ?'];
$params = [$estadoFiltro];
if ($idSectorFiltro > 0) {
    $where[] = 'a.id_sector = ?';
    $params[] = $idSectorFiltro;
}
if ($idsSector !== null && count($idsSector) > 0) {
    $marc = implode(',', array_fill(0, count($idsSector), '?'));
    $where[] = "a.id_sector IN ({$marc})";
    $params = array_merge($params, $idsSector);
}
$whereSql = 'WHERE ' . implode(' AND ', $where);

$alertas = $db->prepare("
    SELECT a.*, m.numero_serie, ps.codigo_suministro, s.nombre_sector, u.nombres AS usuario_nombre
    FROM alerta_medicion a
    LEFT JOIN medidor m ON m.id_medidor = a.id_medidor
    LEFT JOIN padron_suministro ps ON ps.id_suministro = m.id_suministro
    LEFT JOIN sector s ON s.id_sector = a.id_sector
    LEFT JOIN usuario u ON u.id_usuario = a.atendido_por
    $whereSql
    ORDER BY a.fecha DESC LIMIT 300
");
$alertas->execute($params);
$alertas = $alertas->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $idAl = (int)($_POST['id_alerta'] ?? 0);
    try {
        if ($accion === 'atender') {
            $motivo = trim($_POST['motivo'] ?? '');
            $db->prepare("UPDATE alerta_medicion SET estado='ATENDIDO', atendido_por=?, fecha_atencion=NOW(), motivo_cierre=? WHERE id_alerta=?")
                ->execute([(int)($_SESSION['user_id'] ?? 0), $motivo, $idAl]);
            setFlash('success','Alerta marcada como atendida.');
        } elseif ($accion === 'cerrar') {
            $motivo = trim($_POST['motivo'] ?? '');
            $db->prepare("UPDATE alerta_medicion SET estado='CERRADO', atendido_por=?, fecha_atencion=NOW(), motivo_cierre=? WHERE id_alerta=?")
                ->execute([(int)($_SESSION['user_id'] ?? 0), $motivo, $idAl]);
            setFlash('success','Alerta cerrada.');
        }
        header('Location: '.BASE_URL.'/modules/alertas/index.php?estado='.$estadoFiltro.($idSectorFiltro>0?'&sector='.$idSectorFiltro:'')); exit;
    } catch (Throwable $e) { setFlash('danger','Error: '.$e->getMessage()); }
}

require_once __DIR__ . '/../../includes/header.php';
?>
<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Alertas de medición</h1>
        <p class="text-gray-500">Alertas generadas automáticamente cuando una lectura validada supera un umbral definido.</p>
    </div>
    <a href="<?php echo BASE_URL; ?>/modules/umbrales/index.php" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg font-bold text-sm flex items-center"><i class="fa-solid fa-sliders mr-2"></i> Gestionar umbrales</a>
</div>

<div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6">
    <form method="GET" class="flex flex-wrap items-end gap-3">
        <div>
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Estado</label>
            <select name="estado" class="bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2">
                <option value="PENDIENTE" <?php echo $estadoFiltro==='PENDIENTE'?'selected':''; ?>>Pendientes</option>
                <option value="ATENDIDO" <?php echo $estadoFiltro==='ATENDIDO'?'selected':''; ?>>Atendidas</option>
                <option value="CERRADO" <?php echo $estadoFiltro==='CERRADO'?'selected':''; ?>>Cerradas</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Sector</label>
            <select name="sector" class="bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2">
                <option value="">Todos</option>
                <?php foreach ($sectores as $s): ?>
                <option value="<?php echo (int)$s['id_sector']; ?>" <?php echo $idSectorFiltro===(int)$s['id_sector']?'selected':''; ?>><?php echo sanitize($s['nombre_sector']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="bg-gray-800 hover:bg-gray-900 text-white text-sm font-bold py-2 px-4 rounded-lg"><i class="fa-solid fa-filter mr-2"></i> Filtrar</button>
    </form>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex justify-between items-center">
        <h2 class="font-bold text-gray-700"><i class="fa-solid fa-bell mr-2 text-red-500"></i> Alertas registradas</h2>
        <span class="text-xs font-semibold text-gray-400 uppercase"><?php echo count($alertas); ?> registro(s)</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold">
                <tr>
                    <th class="px-6 py-3">Fecha</th><th class="px-6 py-3">Medidor / Suministro</th><th class="px-6 py-3">Sector</th><th class="px-6 py-3 text-center">Tipo</th><th class="px-6 py-3 text-center">Severidad</th><th class="px-6 py-3 text-center">Estado</th><th class="px-6 py-3">Mensaje</th><th class="px-6 py-3 text-right">Acción</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($alertas)): ?>
                <tr><td colspan="8" class="px-6 py-10 text-center text-gray-400">Sin alertas para los filtros seleccionados.</td></tr>
                <?php endif; ?>
                <?php foreach ($alertas as $a): $badge = ['PENDIENTE'=>'bg-amber-100 text-amber-800','ATENDIDO'=>'bg-blue-100 text-blue-700','CERRADO'=>'bg-green-100 text-green-700'][$a['estado']] ?? 'bg-gray-100 text-gray-600'; $sBadge = ['BAJA'=>'bg-green-100 text-green-700','MEDIA'=>'bg-amber-100 text-amber-700','ALTA'=>'bg-orange-100 text-orange-700','CRITICA'=>'bg-red-100 text-red-700'][$a['severidad']] ?? 'bg-gray-100 text-gray-600'; ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-3 text-gray-600 text-xs font-medium"><?php echo formatDateTime($a['fecha']); ?></td>
                    <td class="px-6 py-3"><span class="font-medium text-gray-700"><?php echo sanitize($a['numero_serie'] ?: 'N/D'); ?></span><div class="text-xs text-gray-400"><?php echo sanitize($a['codigo_suministro'] ?: '-'); ?></div></td>
                    <td class="px-6 py-3 text-gray-600"><?php echo sanitize($a['nombre_sector'] ?: '-'); ?></td>
                    <td class="px-6 py-3 text-center text-gray-700 text-xs font-semibold"><?php echo sanitize($a['tipo']); ?></td>
                    <td class="px-6 py-3 text-center"><span class="px-2 py-1 rounded-full text-xs font-bold <?php echo $sBadge; ?>"><?php echo sanitize($a['severidad']); ?></span></td>
                    <td class="px-6 py-3 text-center"><span class="px-2 py-1 rounded-full text-xs font-bold <?php echo $badge; ?>"><?php echo sanitize($a['estado']); ?></span></td>
                    <td class="px-6 py-3 text-gray-700 max-w-xs truncate" title="<?php echo sanitize($a['mensaje']); ?>"><?php echo sanitize(mb_substr($a['mensaje'], 0, 90)); ?>...</td>
                    <td class="px-6 py-4 text-right">
                        <?php if ($a['estado'] === 'PENDIENTE'): ?>
                        <form method="POST" class="inline-flex gap-1" onsubmit="return confirm('¿Marcar como atendida?');">
                            <input type="hidden" name="accion" value="atender"><input type="hidden" name="id_alerta" value="<?php echo (int)$a['id_alerta']; ?>">
                            <input name="motivo" class="text-xs border border-gray-200 rounded px-1 py-1" placeholder="motivo">
                            <button class="text-xs px-2 py-1 rounded bg-blue-600 text-white hover:bg-blue-700">Atender</button>
                        </form>
                        <?php elseif ($a['estado'] === 'ATENDIDO'): ?>
                        <form method="POST" class="inline-flex gap-1" onsubmit="return confirm('¿Cerrar alerta?');">
                            <input type="hidden" name="accion" value="cerrar"><input type="hidden" name="id_alerta" value="<?php echo (int)$a['id_alerta']; ?>">
                            <input name="motivo" class="text-xs border border-gray-200 rounded px-1 py-1" placeholder="motivo cierre">
                            <button class="text-xs px-2 py-1 rounded bg-green-600 text-white hover:bg-green-700">Cerrar</button>
                        </form>
                        <?php else: ?>
                        <span class="text-xs text-gray-400">-</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>