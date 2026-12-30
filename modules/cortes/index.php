<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Administrador', 'Operador']);
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id_corte'] ?? 0);
    $accion = $_POST['accion'] ?? '';
    $nuevo = ['activar'=>'ACTIVO','cerrar'=>'CERRADO','cancelar'=>'CANCELADO'][$accion] ?? null;
    if ($id > 0 && $nuevo) {
        try {
            $extra = $nuevo === 'CERRADO' ? ', fecha_fin_real = COALESCE(fecha_fin_real, NOW())' : '';
            $stmt = $db->prepare("UPDATE corte_servicio SET estado = ? $extra WHERE id_corte = ?");
            $stmt->execute([$nuevo, $id]);
            setFlash('success', 'Corte actualizado a estado ' . $nuevo . '.');
        } catch (Throwable $e) {
            setFlash('danger', 'No se pudo actualizar (¿ejecutó la migración?): ' . $e->getMessage());
        }
    }
    header('Location: ' . BASE_URL . '/modules/cortes/index.php');
    exit;
}

$filtro = $_GET['filtro'] ?? 'activos';
$cond = "1=1";
if ($filtro === 'activos') $cond = "c.estado IN ('PROGRAMADO','ACTIVO')";
elseif ($filtro === 'cerrados') $cond = "c.estado IN ('CERRADO','CANCELADO')";

$cortes = [];
$errorTabla = null;
try {
    $stmt = $db->query("
        SELECT c.*, i.nombre AS infraestructura,
               GROUP_CONCAT(s.nombre_sector ORDER BY s.nombre_sector SEPARATOR ', ') AS sectores
        FROM corte_servicio c
        LEFT JOIN infraestructura i ON i.id_infraestructura = c.id_infraestructura
        LEFT JOIN corte_sector cs ON cs.id_corte = c.id_corte
        LEFT JOIN sector s ON s.id_sector = cs.id_sector
        WHERE $cond
        GROUP BY c.id_corte
        ORDER BY c.estado IN ('ACTIVO','PROGRAMADO') DESC, c.fecha_inicio DESC
        LIMIT 200
    ");
    $cortes = $stmt->fetchAll();
} catch (Throwable $e) {
    $errorTabla = $e->getMessage();
}

require_once __DIR__ . '/../../includes/header.php';
?>
<div class="mb-8 flex justify-between items-center">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Cortes y estado del servicio</h1>
        <p class="text-gray-500">Cortes programados/emergencia por sector en la ciudad de Pampas. La cisterna se activa como contingencia.</p>
    </div>
    <a href="<?php echo BASE_URL; ?>/modules/cortes/editar.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-bold text-sm shadow-sm"><i class="fa-solid fa-plus mr-2"></i>Nuevo corte</a>
</div>

<?php if ($errorTabla): ?>
<div class="bg-yellow-50 border border-yellow-200 text-yellow-800 rounded-lg p-4 mb-6 text-sm">
    <strong>Falta la tabla de cortes.</strong> Ejecute <code>database/migration_integral_pampas.sql</code> en la BD.
    <div class="text-xs mt-1 text-yellow-700"><?php echo sanitize($errorTabla); ?></div>
</div>
<?php endif; ?>

<div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6 flex items-center gap-3">
    <span class="text-sm text-gray-500">Ver:</span>
    <a href="?filtro=activos" class="px-3 py-1.5 rounded text-sm font-semibold <?php echo $filtro==='activos'?'bg-blue-600 text-white':'bg-gray-100 text-gray-600'; ?>">Activos / programados</a>
    <a href="?filtro=cerrados" class="px-3 py-1.5 rounded text-sm font-semibold <?php echo $filtro==='cerrados'?'bg-blue-600 text-white':'bg-gray-100 text-gray-600'; ?>">Cerrados / cancelados</a>
    <a href="?filtro=todos" class="px-3 py-1.5 rounded text-sm font-semibold <?php echo $filtro==='todos'?'bg-blue-600 text-white':'bg-gray-100 text-gray-600'; ?>">Todos</a>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold">
                <tr>
                    <th class="px-5 py-3">Tipo / motivo</th>
                    <th class="px-5 py-3">Sectores</th>
                    <th class="px-5 py-3">Inicio</th>
                    <th class="px-5 py-3">Fin estimado/real</th>
                    <th class="px-5 py-3">Contingencia</th>
                    <th class="px-5 py-3">Estado</th>
                    <th class="px-5 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($cortes)): ?>
                <tr><td colspan="7" class="px-6 py-10 text-center text-gray-400">No hay cortes registrados.</td></tr>
                <?php endif; ?>
                <?php foreach ($cortes as $c): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-5 py-3">
                        <div class="font-semibold text-gray-800"><?php echo sanitize($c['tipo']); ?></div>
                        <div class="text-xs text-gray-500"><?php echo sanitize($c['motivo']); ?></div>
                        <?php if (!empty($c['infraestructura'])): ?><div class="text-xs text-blue-600 mt-1"><i class="fa-solid fa-water mr-1"></i><?php echo sanitize($c['infraestructura']); ?></div><?php endif; ?>
                    </td>
                    <td class="px-5 py-3 text-gray-600"><?php echo sanitize($c['sectores'] ?: 'Sin sector específico'); ?></td>
                    <td class="px-5 py-3 text-gray-600 whitespace-nowrap"><?php echo formatDateTime($c['fecha_inicio']); ?></td>
                    <td class="px-5 py-3 text-gray-600 whitespace-nowrap"><?php echo sanitize(($c['fecha_fin_real'] ? 'Real: '.formatDateTime($c['fecha_fin_real']) : ($c['fecha_fin_estimada'] ? 'Est.: '.formatDateTime($c['fecha_fin_estimada']) : '-'))); ?></td>
                    <td class="px-5 py-3"><?php if (!empty($c['activa_cisterna'])): ?><span class="px-2 py-1 rounded text-xs font-bold bg-amber-100 text-amber-800">CISTERNA</span> <a class="ml-2 text-xs text-blue-600 font-semibold" href="<?php echo BASE_URL; ?>/modules/programacion/crear.php?corte=<?php echo (int)$c['id_corte']; ?>">Programar</a><?php else: ?><span class="text-gray-400 text-xs">-</span><?php endif; ?></td>
                    <td class="px-5 py-3"><?php $st=$c['estado']; $cls=['PROGRAMADO'=>'bg-blue-100 text-blue-700','ACTIVO'=>'bg-red-100 text-red-700','CERRADO'=>'bg-green-100 text-green-700','CANCELADO'=>'bg-gray-100 text-gray-600'][$st] ?? 'bg-gray-100 text-gray-600'; ?><span class="px-2 py-1 rounded text-xs font-bold <?php echo $cls; ?>"><?php echo sanitize($st); ?></span></td>
                    <td class="px-5 py-3 text-right whitespace-nowrap">
                        <a href="<?php echo BASE_URL; ?>/modules/cortes/editar.php?id=<?php echo (int)$c['id_corte']; ?>" class="text-blue-600 hover:text-blue-800 text-xs font-semibold mr-2">Editar</a>
                        <form method="POST" class="inline">
                            <input type="hidden" name="id_corte" value="<?php echo (int)$c['id_corte']; ?>">
                            <?php if ($st==='PENDIENTE_APROBACION' && ($_SESSION['user_role'] ?? '')==='Administrador'): ?>
                                <button name="accion" value="aprobar" class="text-green-700 text-xs font-semibold mr-2" onclick="return confirm('¿Aprobar este corte?')">Aprobar</button>
                                <button name="accion" value="rechazar" class="text-rose-600 text-xs font-semibold mr-2" onclick="return confirm('¿Rechazar este corte?')">Rechazar</button>
                            <?php endif; ?>
                            <?php if (in_array($st,['PROGRAMADO'],true)): ?><button name="accion" value="activar" class="text-red-600 text-xs font-semibold mr-2" onclick="return confirm('¿Marcar corte como ACTIVO?')">Activar</button><?php endif; ?>
                            <?php if (in_array($st,['PENDIENTE_APROBACION','PROGRAMADO','ACTIVO'],true)): ?><button name="accion" value="cerrar" class="text-green-700 text-xs font-semibold mr-2" onclick="return confirm('¿Cerrar este corte?')">Cerrar</button><?php endif; ?>
                            <?php if (in_array($st,['PENDIENTE_APROBACION','PROGRAMADO','ACTIVO'],true)): ?><button name="accion" value="cancelar" class="text-gray-500 text-xs font-semibold" onclick="return confirm('¿Cancelar este corte?')">Cancelar</button><?php endif; ?>
                            <?php if (!empty($c['activa_cisterna']) && in_array($st,['PROGRAMADO','ACTIVO'],true)): ?>
                                <a href="<?php echo BASE_URL; ?>/modules/programacion/crear.php?corte=<?php echo (int)$c['id_corte']; ?>" class="text-amber-700 hover:text-amber-900 font-semibold text-xs ml-2">Programar</a>
                            <?php endif; ?>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
