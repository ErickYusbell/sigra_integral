<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Administrador', 'Operador', 'Consulta', 'Campo']);
require_once __DIR__ . '/../viajes/_datos.php';
$db = getDB();
$esOperador = $_SESSION['user_role'] === 'Operador';
$alcance = viajeAlcance($db);

$fecha = trim($_GET['fecha'] ?? '');
$turno = $_GET['turno'] ?? '';
$estado = $_GET['estado'] ?? '';
$idCuadrilla = (int)($_GET['cuadrilla'] ?? 0);

$where = [];
$params = [];
if ($fecha !== '') {
    $where[] = 'p.fecha_programacion = ?';
    $params[] = $fecha;
}
if (in_array($turno, ['MANANA', 'TARDE'], true)) {
    $where[] = 'p.turno = ?';
    $params[] = $turno;
}
if (in_array($estado, ['BORRADOR', 'PUBLICADA', 'EN_EJECUCION', 'CERRADA', 'CANCELADA'], true)) {
    $where[] = 'p.estado = ?';
    $params[] = $estado;
}
if ($idCuadrilla > 0) {
    $where[] = 'p.id_cuadrilla = ?';
    $params[] = $idCuadrilla;
}
if ($alcance !== null) {
    if (!$alcance) {
        $where[] = '1 = 0';
    } else {
        $where[] = 'p.id_cuadrilla IN (' . implode(',', array_fill(0, count($alcance), '?')) . ')';
        foreach ($alcance as $idCu) { $params[] = $idCu; }
    }
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $db->prepare("
    SELECT COUNT(*) AS total,
           COALESCE(SUM(p.estado = 'BORRADOR'), 0) AS borradores,
           COALESCE(SUM(p.estado IN ('PUBLICADA','EN_EJECUCION')), 0) AS activas,
           COALESCE(SUM(p.estado = 'CERRADA'), 0) AS cerradas
    FROM programacion p $whereSql
");
$stmt->execute($params);
$stats = $stmt->fetch();

$stmt = $db->prepare("
    SELECT p.*, c.nombre AS cuadrilla_nombre, ca.placa,
           pr.nombres AS resp_nombres, pr.apellidos AS resp_apellidos,
           (SELECT COUNT(*) FROM programacion_via pv WHERE pv.id_programacion = p.id_programacion) AS total_vias,
           (SELECT COUNT(*) FROM viaje v WHERE v.id_programacion = p.id_programacion) AS total_viajes
    FROM programacion p
    LEFT JOIN cuadrilla c ON c.id_cuadrilla = p.id_cuadrilla
    LEFT JOIN camion ca ON ca.id_camion = p.id_camion
    LEFT JOIN personal_campo pr ON pr.id_personal = p.id_responsable_registro
    $whereSql
    ORDER BY p.fecha_programacion DESC, p.turno, p.id_programacion DESC
    LIMIT 200
");
$stmt->execute($params);
$programaciones = $stmt->fetchAll();

$cuadrillas = $db->query("SELECT id_cuadrilla, nombre FROM cuadrilla ORDER BY nombre")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Programación por vía</h1>
        <p class="text-gray-500">Jornadas de reparto con cuadrilla, camión, responsable y hora por calle.</p>
    </div>
    <div class="flex items-center gap-3">
        <?php if (!$esOperador): ?>
        <span class="text-xs font-semibold text-gray-500 bg-gray-100 px-3 py-2 rounded-lg"><i class="fa-solid fa-lock mr-2"></i>Solo lectura</span>
        <?php else: ?>
        <a href="<?php echo BASE_URL; ?>/modules/programacion/crear.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-bold text-sm shadow-sm flex items-center">
            <i class="fa-solid fa-plus mr-2"></i> Nueva programación
        </a>
        <?php endif; ?>
    </div>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4">
        <p class="text-xs text-gray-400 uppercase font-semibold">Programaciones</p>
        <p class="text-2xl font-bold text-gray-800"><?php echo (int)$stats['total']; ?></p>
    </div>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4">
        <p class="text-xs text-gray-400 uppercase font-semibold">Borradores</p>
        <p class="text-2xl font-bold text-gray-600"><?php echo (int)$stats['borradores']; ?></p>
    </div>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4">
        <p class="text-xs text-gray-400 uppercase font-semibold">Vigentes</p>
        <p class="text-2xl font-bold text-blue-700"><?php echo (int)$stats['activas']; ?></p>
    </div>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4">
        <p class="text-xs text-gray-400 uppercase font-semibold">Cerradas</p>
        <p class="text-2xl font-bold text-green-700"><?php echo (int)$stats['cerradas']; ?></p>
    </div>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-6">
    <form method="GET" class="p-5 grid grid-cols-1 md:grid-cols-5 gap-4 items-end">
        <div>
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Fecha</label>
            <input type="date" name="fecha" value="<?php echo sanitize($fecha); ?>" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Turno</label>
            <select name="turno" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                <option value="">Todos</option>
                <option value="MANANA" <?php echo $turno === 'MANANA' ? 'selected' : ''; ?>>Mañana</option>
                <option value="TARDE" <?php echo $turno === 'TARDE' ? 'selected' : ''; ?>>Tarde</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Estado</label>
            <select name="estado" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                <option value="">Todos</option>
                <?php foreach (['BORRADOR', 'PUBLICADA', 'EN_EJECUCION', 'CERRADA', 'CANCELADA'] as $e): ?>
                <option value="<?php echo $e; ?>" <?php echo $estado === $e ? 'selected' : ''; ?>><?php echo ucfirst(strtolower(str_replace('_', ' ', $e))); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Cuadrilla</label>
            <select name="cuadrilla" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                <option value="">Todas</option>
                <?php foreach ($cuadrillas as $c): ?>
                <option value="<?php echo (int)$c['id_cuadrilla']; ?>" <?php echo $idCuadrilla === (int)$c['id_cuadrilla'] ? 'selected' : ''; ?>><?php echo sanitize($c['nombre']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="bg-gray-800 hover:bg-gray-900 text-white text-sm font-bold py-2.5 px-5 rounded-lg"><i class="fa-solid fa-filter mr-2"></i> Filtrar</button>
            <a href="<?php echo BASE_URL; ?>/modules/programacion/index.php" class="bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-bold py-2.5 px-4 rounded-lg">Limpiar</a>
        </div>
    </form>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold">
                <tr>
                    <th class="px-5 py-3">Fecha / Turno</th>
                    <th class="px-5 py-3">Cuadrilla / Camión</th>
                    <th class="px-5 py-3">Responsable</th>
                    <th class="px-5 py-3 text-center">Vías</th>
                    <th class="px-5 py-3 text-center">Estado</th>
                    <th class="px-5 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($programaciones as $p): ?>
                <tr class="hover:bg-gray-50/60 align-top">
                    <td class="px-5 py-4">
                        <p class="font-bold text-gray-800"><?php echo formatDate($p['fecha_programacion']); ?></p>
                        <p class="text-xs text-gray-500"><?php echo shiftLabel($p['turno']); ?> · <?php echo $p['tipo'] === 'EXTRAORDINARIA' ? 'Extraordinaria' : 'Regular'; ?></p>
                        <p class="text-[11px] text-gray-400 mt-1">#<?php echo (int)$p['id_programacion']; ?> · v<?php echo (int)$p['version']; ?></p>
                    </td>
                    <td class="px-5 py-4">
                        <p class="font-semibold text-gray-700"><?php echo $p['cuadrilla_nombre'] ? sanitize($p['cuadrilla_nombre']) : 'Sin cuadrilla'; ?></p>
                        <p class="text-xs text-gray-500"><?php echo $p['placa'] ? sanitize($p['placa']) : 'Sin camión'; ?></p>
                    </td>
                    <td class="px-5 py-4 text-gray-600">
                        <?php echo $p['resp_nombres'] ? sanitize($p['resp_nombres'] . ' ' . $p['resp_apellidos']) : '<span class="text-gray-400">Sin asignar</span>'; ?>
                    </td>
                    <td class="px-5 py-4 text-center">
                        <p class="font-bold text-gray-800"><?php echo (int)$p['total_vias']; ?></p>
                        <p class="text-[11px] text-gray-400"><?php echo (int)$p['total_viajes']; ?> viaje(s)</p>
                    </td>
                    <td class="px-5 py-4 text-center">
                        <span class="px-2 py-1 rounded-full text-xs font-bold <?php echo estadoBadge($p['estado']); ?>"><?php echo sanitize($p['estado']); ?></span>
                    </td>
                    <td class="px-5 py-4">
                        <div class="flex flex-wrap justify-end gap-1">
                            <a href="<?php echo BASE_URL; ?>/modules/programacion/ver.php?id=<?php echo (int)$p['id_programacion']; ?>" class="text-blue-600 hover:text-blue-800 p-2" title="Ver detalle"><i class="fa-solid fa-eye"></i></a>
                            <?php if ($esOperador && $p['estado'] === 'BORRADOR'): ?>
                            <a href="<?php echo BASE_URL; ?>/modules/programacion/editar.php?id=<?php echo (int)$p['id_programacion']; ?>" class="text-gray-500 hover:text-gray-700 p-2" title="Editar"><i class="fa-solid fa-pen"></i></a>
                            <form method="POST" action="<?php echo BASE_URL; ?>/modules/programacion/accion.php" class="inline">
                                <input type="hidden" name="accion" value="publicar">
                                <input type="hidden" name="id_programacion" value="<?php echo (int)$p['id_programacion']; ?>">
                                <button type="submit" class="text-blue-600 hover:text-blue-800 p-2" title="Publicar"><i class="fa-solid fa-bullhorn"></i></button>
                            </form>
                            <?php endif; ?>
                            <?php if ($esOperador && $p['estado'] === 'PUBLICADA'): ?>
                            <form method="POST" action="<?php echo BASE_URL; ?>/modules/programacion/accion.php" class="inline">
                                <input type="hidden" name="accion" value="iniciar">
                                <input type="hidden" name="id_programacion" value="<?php echo (int)$p['id_programacion']; ?>">
                                <button type="submit" class="text-amber-600 hover:text-amber-800 p-2" title="Iniciar ejecución"><i class="fa-solid fa-play"></i></button>
                            </form>
                            <?php endif; ?>
                            <?php if ($esOperador && $p['estado'] === 'EN_EJECUCION'): ?>
                            <form method="POST" action="<?php echo BASE_URL; ?>/modules/programacion/accion.php" class="inline">
                                <input type="hidden" name="accion" value="cerrar">
                                <input type="hidden" name="id_programacion" value="<?php echo (int)$p['id_programacion']; ?>">
                                <button type="submit" class="text-green-600 hover:text-green-800 p-2" title="Cerrar jornada"><i class="fa-solid fa-flag-checkered"></i></button>
                            </form>
                            <?php endif; ?>
                            <?php if ($esOperador && in_array($p['estado'], ['BORRADOR', 'PUBLICADA'], true)): ?>
                            <button type="button" class="text-red-500 hover:text-red-700 p-2 abrir-cancelar" data-id="<?php echo (int)$p['id_programacion']; ?>" title="Cancelar"><i class="fa-solid fa-ban"></i></button>
                            <?php endif; ?>
                            <?php if ($esOperador && $p['estado'] === 'BORRADOR' && (int)$p['total_viajes'] === 0): ?>
                            <form method="POST" action="<?php echo BASE_URL; ?>/modules/programacion/accion.php" class="inline" onsubmit="return confirm('¿Eliminar esta programación en borrador?');">
                                <input type="hidden" name="accion" value="eliminar">
                                <input type="hidden" name="id_programacion" value="<?php echo (int)$p['id_programacion']; ?>">
                                <button type="submit" class="text-gray-400 hover:text-red-600 p-2" title="Eliminar"><i class="fa-solid fa-trash"></i></button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$programaciones): ?>
                <tr><td colspan="6" class="px-5 py-10 text-center text-gray-400">No hay programaciones con los filtros seleccionados.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($esOperador): ?>
<div id="modal-cancelar" class="hidden fixed inset-0 bg-black/40 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl max-w-md w-full p-6">
        <h3 class="text-lg font-bold text-gray-800 mb-1"><i class="fa-solid fa-ban text-red-500 mr-2"></i>Cancelar programación</h3>
        <p class="text-sm text-gray-500 mb-4">La cancelación exige un motivo y queda registrada en auditoría (RN-29).</p>
        <form method="POST" action="<?php echo BASE_URL; ?>/modules/programacion/accion.php">
            <input type="hidden" name="accion" value="cancelar">
            <input type="hidden" name="id_programacion" id="cancelar-id" value="0">
            <textarea name="motivo_cancelacion" rows="3" required maxlength="200" placeholder="Motivo de la cancelación"
                      class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5 mb-4"></textarea>
            <div class="flex justify-end gap-3">
                <button type="button" id="cerrar-modal-cancelar" class="bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-bold py-2 px-4 rounded-lg">Volver</button>
                <button type="submit" class="bg-red-600 hover:bg-red-700 text-white text-sm font-bold py-2 px-4 rounded-lg">Cancelar programación</button>
            </div>
        </form>
    </div>
</div>
<script>
const modalCancelar = document.getElementById('modal-cancelar');
document.querySelectorAll('.abrir-cancelar').forEach(btn => {
    btn.addEventListener('click', () => {
        document.getElementById('cancelar-id').value = btn.dataset.id;
        modalCancelar.classList.remove('hidden');
    });
});
document.getElementById('cerrar-modal-cancelar').addEventListener('click', () => modalCancelar.classList.add('hidden'));
modalCancelar.addEventListener('click', e => {
    if (e.target === modalCancelar) modalCancelar.classList.add('hidden');
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
