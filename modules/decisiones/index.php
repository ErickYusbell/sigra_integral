<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Administrador','Operador','JEFE_AGUA','CONSULTA']);
requirePermission('medicion','ver');
$db = getDB();

$periodo = trim($_GET['periodo'] ?? date('Y-m'));

$idsSector = userSectorIds();
$where = [];
$params = [];
if ($idsSector !== null && count($idsSector) > 0) {
    $marc = implode(',', array_fill(0, count($idsSector), '?'));
    $where[] = "d.id_sector IN ({$marc})";
    $params = array_merge($params, $idsSector);
}
if ($periodo !== '') {
    $where[] = 'd.periodo = ?';
    $params[] = $periodo;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$decisiones = $db->prepare("
    SELECT d.*, s.nombre_sector, u.nombres AS generado_por_nombre
    FROM decision_operativa d
    JOIN sector s ON s.id_sector = d.id_sector
    LEFT JOIN usuario u ON u.id_usuario = d.generado_por
    $whereSql
    ORDER BY d.fecha_generacion DESC LIMIT 300
");
$decisiones->execute($params);
$decisiones = $decisiones->fetchAll();

$sectores = $db->query("SELECT id_sector, nombre_sector FROM sector WHERE estado='ACTIVO' ORDER BY nombre_sector")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>
<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Decisiones operativas</h1>
        <p class="text-gray-500">Acciones recomendadas por el sistema según balance sectorial y alertas de medición.</p>
    </div>
    <a href="<?php echo BASE_URL; ?>/modules/balance/index.php" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg font-bold text-sm flex items-center"><i class="fa-solid fa-arrow-left mr-2"></i> Volver a balance</a>
</div>

<div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6">
    <form method="GET" class="flex flex-wrap items-end gap-3">
        <div>
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Periodo</label>
            <input type="month" name="periodo" value="<?php echo sanitize($periodo); ?>" class="bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2">
        </div>
        <button type="submit" class="bg-gray-800 hover:bg-gray-900 text-white text-sm font-bold py-2 px-4 rounded-lg"><i class="fa-solid fa-filter mr-2"></i> Filtrar</button>
    </form>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex justify-between items-center">
        <h2 class="font-bold text-gray-700"><i class="fa-solid fa-screwdriver-wrench mr-2 text-blue-600"></i> Decisiones generadas</h2>
        <span class="text-xs font-semibold text-gray-400 uppercase"><?php echo count($decisiones); ?> registro(s)</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold">
                <tr>
                    <th class="px-6 py-3">Fecha</th><th class="px-6 py-3">Sector</th><th class="px-6 py-3 text-center">Decisión</th><th class="px-6 py-3 text-center">Prioridad</th><th class="px-6 py-3">Acción recomendada</th><th class="px-6 py-3 text-right">Pérdida %</th><th class="px-6 py-3">Generado por</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($decisiones)): ?>
                <tr><td colspan="7" class="px-6 py-10 text-center text-gray-400">Sin decisiones operativas registradas.</td></tr>
                <?php endif; ?>
                <?php foreach ($decisiones as $d): $dbadge = ['INTERVENCION'=>'bg-red-100 text-red-700','MONITOR_REFORZADO'=>'bg-amber-100 text-amber-700','NINGUNA'=>'bg-green-100 text-green-700'][$d['decision']] ?? 'bg-gray-100 text-gray-600'; $pbadge = ['ALTA'=>'bg-red-100 text-red-700','MEDIA'=>'bg-amber-100 text-amber-700','BAJA'=>'bg-green-100 text-green-700'][$d['prioridad']] ?? 'bg-gray-100 text-gray-600'; ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-3 text-gray-600 text-xs font-medium"><?php echo formatDateTime($d['fecha_generacion']); ?></td>
                    <td class="px-6 py-4 text-gray-700"><?php echo sanitize($d['nombre_sector']); ?></td>
                    <td class="px-6 py-3 text-center"><span class="px-2 py-1 rounded-full text-xs font-bold <?php echo $dbadge; ?>"><?php echo sanitize($d['decision']); ?></span></td>
                    <td class="px-6 py-3 text-center"><span class="px-2 py-1 rounded-full text-xs font-bold <?php echo $pbadge; ?>"><?php echo sanitize($d['prioridad']); ?></span></td>
                    <td class="px-6 py-4 text-gray-700 max-w-xs truncate" title="<?php echo sanitize($d['accion']); ?>"><?php echo sanitize(mb_substr($d['accion'], 0, 80)); ?>...</td>
                    <td class="px-6 py-4 text-right font-semibold text-gray-800"><?php echo number_format((float)$d['perdida_pct'],1); ?>%</td>
                    <td class="px-6 py-4 text-gray-600 text-xs"><?php echo sanitize($d['generado_por_nombre'] ?: 'Sistema'); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>