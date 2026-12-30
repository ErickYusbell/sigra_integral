<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Administrador','Operador','JEFE_AGUA','CONSULTA']);
requirePermission('medicion','ver');
$db = getDB();

$periodo = trim($_GET['periodo'] ?? date('Y-m'));
$idSector = (int)($_GET['sector'] ?? 0);

$idsSector = userSectorIds();
if ($idsSector !== null && $idSector > 0 && !in_array($idSector, $idsSector, true)) {
    $idSector = 0;
}

$sectores = $db->query("SELECT id_sector, nombre_sector FROM sector WHERE estado='ACTIVO' ORDER BY nombre_sector")->fetchAll();

$balances = [];
if ($idSector > 0) {
    $balances[] = calcularBalanceSector($db, $idSector, $periodo);
    generarBalanceSector($db, $idSector, $periodo);
    $dec = decisionOperativaSector($db, $idSector, $periodo);
} else {
    foreach ($sectores as $s) {
        $b = calcularBalanceSector($db, (int)$s['id_sector'], $periodo);
        $b['nombre_sector'] = $s['nombre_sector'];
        $balances[] = $b;
        generarBalanceSector($db, (int)$s['id_sector'], $periodo);
    }
    usort($balances, fn($a,$b) => $b['perdida_pct'] <=> $a['perdida_pct']);
    $dec = null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $idSector > 0) {
    $accion = $_POST['accion'] ?? '';
    if ($accion === 'regenerar') {
        generarBalanceSector($db, $idSector, $periodo);
        decisionOperativaSector($db, $idSector, $periodo);
        setFlash('success','Balance y decisión regenerados.');
        header('Location: '.BASE_URL.'/modules/balance/index.php?periodo='.$periodo.'&sector='.$idSector); exit;
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>
<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Balance sectorial (medición)</h1>
        <p class="text-gray-500">Ingreso vs medido por sector. Detecta pérdidas de red y consumo anómalo.</p>
    </div>
    <a href="<?php echo BASE_URL; ?>/modules/medidores/index.php" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg font-bold text-sm flex items-center"><i class="fa-solid fa-arrow-left mr-2"></i> Volver a medidores</a>
</div>

<div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6">
    <form method="GET" class="flex flex-wrap items-end gap-3">
        <div>
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Periodo (YYYY-MM)</label>
            <input type="month" name="periodo" value="<?php echo sanitize($periodo); ?>" class="bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2">
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Sector</label>
            <select name="sector" class="bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2">
                <option value="">Todos los sectores</option>
                <?php foreach ($sectores as $s): ?>
                <option value="<?php echo (int)$s['id_sector']; ?>" <?php echo $idSector===(int)$s['id_sector']?'selected':''; ?>><?php echo sanitize($s['nombre_sector']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="bg-gray-800 hover:bg-gray-900 text-white text-sm font-bold py-2 px-4 rounded-lg"><i class="fa-solid fa-filter mr-2"></i> Ver balance</button>
        <?php if ($idSector > 0): ?>
        <form method="POST" class="inline" onsubmit="return confirm('¿Regenerar balance y decisión operativa?');">
            <input type="hidden" name="accion" value="regenerar">
            <input type="hidden" name="periodo" value="<?php echo sanitize($periodo); ?>">
            <input type="hidden" name="sector" value="<?php echo $idSector; ?>">
            <button class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2 px-4 rounded-lg"><i class="fa-solid fa-rotate mr-2"></i> Regenerar</button>
        </form>
        <?php endif; ?>
    </form>
</div>

<?php if ($idSector > 0 && $dec): ?>
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <p class="text-xs text-gray-400 uppercase font-semibold">Decisión operativa</p>
        <p class="text-lg font-bold text-gray-800 mt-1"><?php echo sanitize($dec['decision']); ?></p>
        <p class="text-sm text-gray-600 mt-2"><?php echo sanitize($dec['accion']); ?></p>
        <p class="mt-2 text-xs font-bold <?php echo $dec['prioridad']==='ALTA'?'text-red-700':($dec['prioridad']==='MEDIA'?'text-amber-700':'text-green-700'); ?>">Prioridad: <?php echo sanitize($dec['prioridad']); ?> · Alertas pendientes: <?php echo $dec['alertas_pendientes']; ?></p>
    </div>
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <p class="text-xs text-gray-400 uppercase font-semibold">Pérdida del sector</p>
        <p class="text-2xl font-bold <?php echo $dec['perdida_pct'] > 30 ? 'text-red-700':($dec['perdida_pct'] > 15 ? 'text-amber-700':'text-green-700'); ?>"><?php echo number_format($dec['perdida_pct'],1); ?>%</p>
        <p class="text-sm text-gray-600 mt-1"><?php echo number_format($dec['volumen_medido_m3'] ?? 0,2); ?> m³ medidos de <?php echo number_format($dec['volumen_ingresado_m3'] ?? 0,2); ?> m³ ingresados</p>
    </div>
</div>
<?php endif; ?>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex justify-between items-center">
        <h2 class="font-bold text-gray-700"><i class="fa-solid fa-chart-pie mr-2 text-blue-600"></i> Balance por sector</h2>
        <span class="text-xs font-semibold text-gray-400 uppercase"><?php echo count($balances); ?> sector(es)</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold">
                <tr>
                    <th class="px-6 py-3">Sector</th><th class="px-6 py-3 text-right">Ingresado (m³)</th><th class="px-6 py-3 text-right">Medido (m³)</th><th class="px-6 py-3 text-right">Pérdida (m³)</th><th class="px-6 py-3 text-center">Pérdida %</th><th class="px-6 py-3 text-center">Estado</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($balances)): ?>
                <tr><td colspan="6" class="px-6 py-10 text-center text-gray-400">Sin datos de balance para este periodo.</td></tr>
                <?php endif; ?>
                <?php foreach ($balances as $b): $est = $b['perdida_pct'] > 30 ? ['bg-red-100 text-red-700','CRÍTICA'] : ($b['perdida_pct'] > 15 ? ['bg-amber-100 text-amber-700','ADVERTENCIA'] : ['bg-green-100 text-green-700','NORMAL']); ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 font-medium text-gray-700"><?php echo sanitize($b['nombre_sector'] ?? 'Sector #'.(int)$b['id_sector']); ?></td>
                    <td class="px-6 py-4 text-right text-gray-700"><?php echo number_format((float)($b['volumen_ingresado_m3'] ?? 0),2); ?></td>
                    <td class="px-6 py-4 text-right text-gray-700"><?php echo number_format((float)($b['volumen_medido_m3'] ?? 0),2); ?></td>
                    <td class="px-6 py-4 text-right text-gray-700"><?php echo number_format((float)($b['perdida_m3'] ?? 0),2); ?></td>
                    <td class="px-6 py-4 text-center"><span class="px-2 py-1 rounded-full text-xs font-bold <?php echo $est[0]; ?>"><?php echo number_format((float)$b['perdida_pct'],1); ?>%</span></td>
                    <td class="px-6 py-4 text-center"><span class="text-xs font-bold text-gray-600"><?php echo $est[1]; ?></span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>