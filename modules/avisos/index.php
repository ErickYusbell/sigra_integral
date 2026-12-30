<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Administrador', 'Operador']);
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id_aviso'] ?? 0);
    $accion = $_POST['accion'] ?? '';
    if ($id > 0 && in_array($accion, ['activar', 'desactivar'], true)) {
        $nuevo = $accion === 'activar' ? 'ACTIVO' : 'INACTIVO';
        $stmt = $db->prepare("UPDATE aviso SET estado = ? WHERE id_aviso = ?");
        $stmt->execute([$nuevo, $id]);
        auditLog('aviso', $id, 'UPDATE', null, ['estado' => $nuevo]);
        setFlash('success', $nuevo === 'ACTIVO' ? 'Aviso reactivado. Ya es visible en el portal.' : 'Aviso desactivado. Ya no se muestra en el portal.');
    } else {
        setFlash('danger', 'Acción no válida.');
    }
    header('Location: ' . BASE_URL . '/modules/avisos/index.php');
    exit;
}

require_once __DIR__ . '/../../includes/header.php';

$filtro = $_GET['filtro'] ?? 'vigentes';
$q = trim((string)($_GET['q'] ?? ''));

$cond = [];
$params = [];
switch ($filtro) {
    case 'vencidos':
        $cond[] = "a.estado = 'ACTIVO' AND a.vigente_hasta IS NOT NULL AND a.vigente_hasta < CURDATE()";
        break;
    case 'inactivos':
        $cond[] = "a.estado = 'INACTIVO'";
        break;
    case 'todos':
        break;
    default:
        $filtro = 'vigentes';
        $cond[] = "a.estado = 'ACTIVO' AND a.fecha_publicacion <= NOW()
                    AND (a.vigente_hasta IS NULL OR a.vigente_hasta >= CURDATE())";
}
if ($q !== '') {
    $cond[] = "(a.texto LIKE ? OR a.motivo LIKE ?)";
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
$where = $cond ? 'WHERE ' . implode(' AND ', $cond) : '';

$stmt = $db->prepare("
    SELECT a.*, s.nombre_sector, u.nombres AS usuario
    FROM aviso a
    LEFT JOIN sector s ON s.id_sector = a.id_sector
    LEFT JOIN usuario u ON u.id_usuario = a.id_usuario
    $where
    ORDER BY a.estado ASC, a.fecha_publicacion DESC, a.id_aviso DESC
    LIMIT 200
");
$stmt->execute($params);
$avisos = $stmt->fetchAll();

$conteos = $db->query("
    SELECT
        SUM(estado = 'ACTIVO' AND fecha_publicacion <= NOW() AND (vigente_hasta IS NULL OR vigente_hasta >= CURDATE())) AS vigentes,
        SUM(estado = 'ACTIVO' AND vigente_hasta IS NOT NULL AND vigente_hasta < CURDATE()) AS vencidos,
        SUM(estado = 'INACTIVO') AS inactivos
    FROM aviso
")->fetch();
?>

<div class="mb-8 flex justify-between items-center">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Avisos a la Ciudadanía</h1>
        <p class="text-gray-500">Comunicados de cambios de horario, suspensiones y contingencias del reparto (RF-21).</p>
    </div>
    <a href="<?php echo BASE_URL; ?>/modules/avisos/editar.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-bold text-sm transition-colors shadow-sm flex items-center">
        <i class="fa-solid fa-bullhorn mr-2"></i> Nuevo Aviso
    </a>
</div>

<div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6 flex flex-wrap items-center gap-4">
    <form method="GET" class="flex flex-wrap items-center gap-3">
        <select name="filtro" class="bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 p-2" onchange="this.form.submit()">
            <option value="vigentes" <?php echo $filtro === 'vigentes' ? 'selected' : ''; ?>>Vigentes (<?php echo (int)$conteos['vigentes']; ?>)</option>
            <option value="vencidos" <?php echo $filtro === 'vencidos' ? 'selected' : ''; ?>>Vencidos (<?php echo (int)$conteos['vencidos']; ?>)</option>
            <option value="inactivos" <?php echo $filtro === 'inactivos' ? 'selected' : ''; ?>>Inactivos (<?php echo (int)$conteos['inactivos']; ?>)</option>
            <option value="todos" <?php echo $filtro === 'todos' ? 'selected' : ''; ?>>Todos</option>
        </select>
        <input type="search" name="q" value="<?php echo sanitize($q); ?>" placeholder="Buscar texto o motivo..." class="bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2 w-64">
        <button type="submit" class="bg-gray-800 hover:bg-gray-900 text-white px-4 py-2 rounded-lg text-sm font-semibold">Buscar</button>
        <?php if ($q !== ''): ?>
        <a href="<?php echo BASE_URL; ?>/modules/avisos/index.php?filtro=<?php echo urlencode($filtro); ?>" class="text-xs text-gray-400 hover:text-blue-600">Limpiar búsqueda</a>
        <?php endif; ?>
    </form>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between">
        <h2 class="font-bold text-gray-700 flex items-center">
            <i class="fa-solid fa-bullhorn mr-2 text-blue-600"></i> Listado de Avisos
        </h2>
        <a href="<?php echo BASE_URL; ?>/portal/avisos.php" target="_blank" class="text-xs font-semibold text-blue-600 hover:text-blue-800">
            <i class="fa-solid fa-arrow-up-right-from-square mr-1"></i> Ver portal público
        </a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold">
                <tr>
                    <th class="px-6 py-3">ID</th>
                    <th class="px-6 py-3">Comunicado</th>
                    <th class="px-6 py-3">Alcance</th>
                    <th class="px-6 py-3">Publicación</th>
                    <th class="px-6 py-3">Vigencia</th>
                    <th class="px-6 py-3 text-center">Estado</th>
                    <th class="px-6 py-3">Registrado por</th>
                    <th class="px-6 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (!$avisos): ?>
                <tr><td colspan="8" class="px-6 py-10 text-center text-gray-400 italic">No hay avisos para los filtros seleccionados.</td></tr>
                <?php endif; ?>
                <?php foreach ($avisos as $a): ?>
                <?php
                $vigente = $a['estado'] === 'ACTIVO'
                    && strtotime($a['fecha_publicacion']) <= time()
                    && (empty($a['vigente_hasta']) || $a['vigente_hasta'] >= date('Y-m-d'));
                if ($a['estado'] === 'INACTIVO') {
                    $estadoTexto = 'Inactivo';
                    $estadoClase = 'bg-gray-100 text-gray-600';
                } elseif ($vigente) {
                    $estadoTexto = 'Vigente';
                    $estadoClase = 'bg-green-100 text-green-700';
                } elseif (!empty($a['vigente_hasta']) && $a['vigente_hasta'] < date('Y-m-d')) {
                    $estadoTexto = 'Vencido';
                    $estadoClase = 'bg-amber-100 text-amber-700';
                } else {
                    $estadoTexto = 'Programado';
                    $estadoClase = 'bg-blue-100 text-blue-700';
                }
                ?>
                <tr class="hover:bg-gray-50 transition-colors align-top">
                    <td class="px-6 py-4 text-gray-400 font-mono text-xs">#<?php echo (int)$a['id_aviso']; ?></td>
                    <td class="px-6 py-4 text-gray-700 max-w-lg">
                        <p class="line-clamp-2"><?php echo sanitize($a['texto']); ?></p>
                        <?php if (!empty($a['motivo'])): ?>
                        <span class="inline-block mt-1 text-xs font-semibold text-gray-400 uppercase"><?php echo sanitize($a['motivo']); ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="px-6 py-4">
                        <?php if ($a['nombre_sector']): ?>
                        <span class="px-2 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-700"><?php echo sanitize($a['nombre_sector']); ?></span>
                        <?php else: ?>
                        <span class="px-2 py-1 rounded-full text-xs font-bold bg-purple-100 text-purple-700">Todos los sectores</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-6 py-4 text-gray-600 text-xs"><?php echo formatDateTime($a['fecha_publicacion']); ?></td>
                    <td class="px-6 py-4 text-gray-600 text-xs"><?php echo $a['vigente_hasta'] ? 'Hasta ' . formatDate($a['vigente_hasta']) : 'Sin límite'; ?></td>
                    <td class="px-6 py-4 text-center">
                        <span class="px-2 py-1 rounded-full text-xs font-bold <?php echo $estadoClase; ?>"><?php echo $estadoTexto; ?></span>
                    </td>
                    <td class="px-6 py-4 text-gray-500 text-xs"><?php echo sanitize($a['usuario'] ?? '—'); ?></td>
                    <td class="px-6 py-4 text-right whitespace-nowrap">
                        <a href="<?php echo BASE_URL; ?>/modules/avisos/editar.php?id=<?php echo (int)$a['id_aviso']; ?>" class="text-blue-600 hover:text-blue-800 p-2 transition-colors" title="Editar">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </a>
                        <form method="POST" class="inline" onsubmit="return confirm('<?php echo $a['estado'] === 'ACTIVO' ? '¿Desactivar este aviso? Dejará de mostrarse en el portal.' : '¿Reactivar este aviso?'; ?>')">
                            <input type="hidden" name="id_aviso" value="<?php echo (int)$a['id_aviso']; ?>">
                            <input type="hidden" name="accion" value="<?php echo $a['estado'] === 'ACTIVO' ? 'desactivar' : 'activar'; ?>">
                            <button type="submit" class="<?php echo $a['estado'] === 'ACTIVO' ? 'text-amber-600 hover:text-amber-800' : 'text-green-600 hover:text-green-800'; ?> p-2 transition-colors" title="<?php echo $a['estado'] === 'ACTIVO' ? 'Desactivar' : 'Reactivar'; ?>">
                                <i class="fa-solid <?php echo $a['estado'] === 'ACTIVO' ? 'fa-eye-slash' : 'fa-eye'; ?>"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="mt-6 bg-blue-50 border border-blue-100 rounded-xl p-5 text-sm text-blue-900">
    <p class="font-semibold mb-1"><i class="fa-solid fa-circle-info mr-2"></i>Recordatorio (RN-17 / RN-29)</p>
    <p>Todo cambio de horario o cancelación de una programación publicada debe comunicarse mediante un aviso. El sistema genera automáticamente un aviso al cancelar una programación publicada.</p>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
