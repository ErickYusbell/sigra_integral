<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/_datos.php';
require_once __DIR__ . '/../viajes/_datos.php';
requireLogin();
requireRole(['Administrador', 'Operador', 'Consulta', 'Campo']);
$db = getDB();
$esOperador = $_SESSION['user_role'] === 'Operador';
$puedeOperar = in_array($_SESSION['user_role'], ['Administrador', 'Operador', 'Campo'], true);

$id = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare("
    SELECT p.*, c.nombre AS cuadrilla_nombre, ca.placa, ca.capacidad_litros,
           pr.nombres AS resp_nombres, pr.apellidos AS resp_apellidos,
           u.nombres AS creador_nombres, u.apellidos AS creador_apellidos
    FROM programacion p
    LEFT JOIN cuadrilla c ON c.id_cuadrilla = p.id_cuadrilla
    LEFT JOIN camion ca ON ca.id_camion = p.id_camion
    LEFT JOIN personal_campo pr ON pr.id_personal = p.id_responsable_registro
    LEFT JOIN usuario u ON u.id_usuario = p.id_usuario
    WHERE p.id_programacion = ?
");
$stmt->execute([$id]);
$prog = $stmt->fetch();

if ($prog && !viajeAlcanceValida(viajeAlcance($db), $prog)) {
    setFlash('danger', 'No tiene acceso a esta programación.');
    header('Location: ' . BASE_URL . '/modules/programacion/index.php');
    exit;
}

$vias = [];
$atenciones = [];
$viajes = [];

if ($prog) {
    $stmt = $db->prepare("
        SELECT pv.id_programacion_via, pv.orden, pv.hora_programada,
               v.id_via, v.nombre_via, v.tipo_via, s.nombre_sector
        FROM programacion_via pv
        JOIN via v ON v.id_via = pv.id_via
        JOIN sector s ON s.id_sector = v.id_sector
        WHERE pv.id_programacion = ?
        ORDER BY pv.orden
    ");
    $stmt->execute([$id]);
    $vias = $stmt->fetchAll();

    if ($vias) {
        $marcadores = implode(',', array_fill(0, count($vias), '?'));
        $params = array_map(fn($v) => (int)$v['id_programacion_via'], $vias);
        $stmt = $db->prepare("
            SELECT a.*, vj.id_viaje, vj.volumen_cargado, vj.hora_carga, vj.estado AS viaje_estado
            FROM atencion_via a
            JOIN viaje vj ON vj.id_viaje = a.id_viaje
            WHERE a.id_programacion_via IN ($marcadores)
            ORDER BY a.id_atencion DESC
        ");
        $stmt->execute($params);
        foreach ($stmt as $a) {
            $pvId = (int)$a['id_programacion_via'];
            if (!isset($atenciones[$pvId])) {
                $atenciones[$pvId] = $a;
            }
        }
    }

    $stmt = $db->prepare("
        SELECT v.*, pc.nombre AS punto_carga_nombre,
               u.nombres AS reg_nombres, u.apellidos AS reg_apellidos
        FROM viaje v
        LEFT JOIN punto_carga pc ON pc.id_punto_carga = v.id_punto_carga
        LEFT JOIN usuario u ON u.id_usuario = v.registrado_por
        WHERE v.id_programacion = ?
        ORDER BY v.id_viaje
    ");
    $stmt->execute([$id]);
    $viajes = $stmt->fetchAll();
}

require_once __DIR__ . '/../../includes/header.php';
?>

<?php if (!$prog): ?>
<div class="bg-red-50 border border-red-200 text-red-700 rounded-xl p-6">Programación no encontrada.</div>
<?php else: ?>

<div class="mb-6">
    <a href="<?php echo BASE_URL; ?>/modules/programacion/index.php" class="text-sm font-semibold text-blue-600 hover:text-blue-800"><i class="fa-solid fa-arrow-left mr-2"></i>Volver al listado</a>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-6">
    <div class="p-6 flex flex-col lg:flex-row lg:items-start justify-between gap-6">
        <div>
            <div class="flex items-center gap-3 flex-wrap">
                <h1 class="text-2xl font-bold text-gray-800">Programación #<?php echo (int)$prog['id_programacion']; ?></h1>
                <span class="px-2 py-1 rounded-full text-xs font-bold <?php echo estadoBadge($prog['estado']); ?>"><?php echo sanitize($prog['estado']); ?></span>
                <span class="px-2 py-1 rounded-full text-xs font-bold bg-gray-100 text-gray-600"><?php echo $prog['tipo'] === 'EXTRAORDINARIA' ? 'Extraordinaria' : 'Regular'; ?></span>
            </div>
            <p class="text-gray-500 mt-2">
                <?php echo formatDate($prog['fecha_programacion']); ?> · Turno <?php echo shiftLabel($prog['turno']); ?> · v<?php echo (int)$prog['version']; ?>
            </p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-2 mt-4 text-sm">
                <p class="text-gray-500">Cuadrilla: <strong class="text-gray-800"><?php echo $prog['cuadrilla_nombre'] ? sanitize($prog['cuadrilla_nombre']) : 'Sin asignar'; ?></strong></p>
                <p class="text-gray-500">Camión: <strong class="text-gray-800"><?php echo $prog['placa'] ? sanitize($prog['placa']) . ' (' . number_format((float)$prog['capacidad_litros'], 0) . ' L)' : 'Sin asignar'; ?></strong></p>
                <p class="text-gray-500">Responsable de registro: <strong class="text-gray-800"><?php echo $prog['resp_nombres'] ? sanitize($prog['resp_nombres'] . ' ' . $prog['resp_apellidos']) : 'Sin asignar'; ?></strong></p>
                <p class="text-gray-500">Creada por: <strong class="text-gray-800"><?php echo sanitize(trim(($prog['creador_nombres'] ?? '') . ' ' . ($prog['creador_apellidos'] ?? ''))); ?></strong></p>
                <?php if ($prog['tipo'] === 'EXTRAORDINARIA'): ?>
                <p class="text-gray-500">Solicitante: <strong class="text-gray-800"><?php echo sanitize($prog['solicitante'] ?? '-'); ?></strong></p>
                <p class="text-gray-500">Motivo: <strong class="text-gray-800"><?php echo sanitize($prog['motivo'] ?? '-'); ?></strong></p>
                <?php endif; ?>
                <?php if ($prog['observacion']): ?>
                <p class="text-gray-500 sm:col-span-2">Observación: <strong class="text-gray-800"><?php echo sanitize($prog['observacion']); ?></strong></p>
                <?php endif; ?>
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            <?php if ($esOperador && $prog['estado'] === 'BORRADOR'): ?>
            <a href="<?php echo BASE_URL; ?>/modules/programacion/editar.php?id=<?php echo (int)$prog['id_programacion']; ?>" class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-bold py-2 px-4 rounded-lg"><i class="fa-solid fa-pen mr-2"></i>Editar</a>
            <form method="POST" action="<?php echo BASE_URL; ?>/modules/programacion/accion.php">
                <input type="hidden" name="accion" value="publicar">
                <input type="hidden" name="id_programacion" value="<?php echo (int)$prog['id_programacion']; ?>">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2 px-4 rounded-lg"><i class="fa-solid fa-bullhorn mr-2"></i>Publicar</button>
            </form>
            <?php endif; ?>
            <?php if ($esOperador && $prog['estado'] === 'PUBLICADA'): ?>
            <form method="POST" action="<?php echo BASE_URL; ?>/modules/programacion/accion.php">
                <input type="hidden" name="accion" value="iniciar">
                <input type="hidden" name="id_programacion" value="<?php echo (int)$prog['id_programacion']; ?>">
                <button type="submit" class="bg-amber-500 hover:bg-amber-600 text-white text-sm font-bold py-2 px-4 rounded-lg"><i class="fa-solid fa-play mr-2"></i>Iniciar ejecución</button>
            </form>
            <?php endif; ?>
            <?php if ($esOperador && $prog['estado'] === 'EN_EJECUCION'): ?>
            <form method="POST" action="<?php echo BASE_URL; ?>/modules/programacion/accion.php" onsubmit="return confirm('¿Cerrar la jornada? Verifique que no queden viajes ni atenciones abiertas.');">
                <input type="hidden" name="accion" value="cerrar">
                <input type="hidden" name="id_programacion" value="<?php echo (int)$prog['id_programacion']; ?>">
                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white text-sm font-bold py-2 px-4 rounded-lg"><i class="fa-solid fa-flag-checkered mr-2"></i>Cerrar jornada</button>
            </form>
            <?php endif; ?>
            <?php if ($esOperador && in_array($prog['estado'], ['BORRADOR', 'PUBLICADA'], true)): ?>
            <button type="button" id="abrir-cancelar" class="bg-red-50 hover:bg-red-100 text-red-700 text-sm font-bold py-2 px-4 rounded-lg border border-red-200"><i class="fa-solid fa-ban mr-2"></i>Cancelar</button>
            <?php endif; ?>
            <?php if ($puedeOperar && in_array($prog['estado'], ['PUBLICADA', 'EN_EJECUCION'], true)): ?>
            <a href="<?php echo BASE_URL; ?>/modules/viajes/operar.php?id_programacion=<?php echo (int)$prog['id_programacion']; ?>" class="bg-gray-800 hover:bg-gray-900 text-white text-sm font-bold py-2 px-4 rounded-lg"><i class="fa-solid fa-truck-ramp-box mr-2"></i>Operar vías</a>
            <?php endif; ?>
        </div>
    </div>
    <?php if ($prog['estado'] === 'BORRADOR'): ?>
    <div class="px-6 py-3 bg-gray-50 border-t border-gray-100 text-xs text-gray-500">
        <i class="fa-solid fa-circle-info mr-1"></i> Este borrador aún no se publica ni es visible para la ciudadanía.
    </div>
    <?php endif; ?>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-6">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50">
        <h2 class="font-bold text-gray-700"><i class="fa-solid fa-road mr-2 text-blue-600"></i>Vías programadas (<?php echo count($vias); ?>)</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold">
                <tr>
                    <th class="px-5 py-3 w-12">#</th>
                    <th class="px-5 py-3">Vía</th>
                    <th class="px-5 py-3">Sector</th>
                    <th class="px-5 py-3">Hora programada</th>
                    <th class="px-5 py-3">Última atención</th>
                    <th class="px-5 py-3 text-right">Volumen</th>
                    <?php if (in_array($prog['estado'], ['PUBLICADA', 'EN_EJECUCION'], true)): ?>
                    <th class="px-5 py-3 text-right">Operar</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($vias as $v): ?>
                <?php $at = $atenciones[(int)$v['id_programacion_via']] ?? null; ?>
                <tr class="hover:bg-gray-50/60">
                    <td class="px-5 py-4 text-gray-400 font-mono text-xs"><?php echo (int)$v['orden']; ?></td>
                    <td class="px-5 py-4 font-semibold text-gray-800"><?php echo sanitize(progNombreVia($v)); ?></td>
                    <td class="px-5 py-4 text-gray-600"><?php echo sanitize($v['nombre_sector']); ?></td>
                    <td class="px-5 py-4 font-mono text-gray-700"><?php echo substr($v['hora_programada'], 0, 5); ?></td>
                    <td class="px-5 py-4">
                        <?php if ($at): ?>
                        <span class="px-2 py-1 rounded-full text-xs font-bold <?php echo estadoBadge($at['estado']); ?>"><?php echo sanitize($at['estado']); ?></span>
                        <span class="text-xs text-gray-500 ml-2">
                            <?php echo formatDateTime($at['hora_inicio_real']); ?>
                            <?php echo $at['hora_fin'] ? ' → ' . formatDateTime($at['hora_fin']) : ''; ?>
                        </span>
                        <?php if ((int)$at['fuera_de_horario'] === 1): ?>
                        <span class="ml-2 text-[11px] font-semibold text-orange-600"><i class="fa-solid fa-clock"></i> Fuera de horario</span>
                        <?php endif; ?>
                        <p class="text-[11px] text-gray-400 mt-1">Viaje #<?php echo (int)$at['id_viaje']; ?></p>
                        <?php else: ?>
                        <span class="text-xs text-gray-400">Sin atención registrada</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-5 py-4 text-right text-gray-700">
                        <?php echo $at && $at['volumen_entregado'] !== null ? number_format((float)$at['volumen_entregado'], 0) . ' L' : '-'; ?>
                    </td>
                    <?php if (in_array($prog['estado'], ['PUBLICADA', 'EN_EJECUCION'], true)): ?>
                    <td class="px-5 py-4 text-right">
                        <?php if ($puedeOperar): ?>
                        <a href="<?php echo BASE_URL; ?>/modules/viajes/operar.php?id_programacion=<?php echo (int)$prog['id_programacion']; ?>&via=<?php echo (int)$v['id_programacion_via']; ?>" class="text-blue-600 hover:text-blue-800 p-2" title="Operar esta vía"><i class="fa-solid fa-play"></i></a>
                        <?php else: ?>
                        <span class="text-gray-300"><i class="fa-solid fa-lock"></i></span>
                        <?php endif; ?>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
                <?php if (!$vias): ?>
                <tr><td colspan="7" class="px-5 py-8 text-center text-gray-400">La programación no tiene vías.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50">
        <h2 class="font-bold text-gray-700"><i class="fa-solid fa-truck-ramp-box mr-2 text-blue-600"></i>Viajes de la jornada (<?php echo count($viajes); ?>)</h2>
        <p class="text-xs text-gray-400 mt-1">Cada carga de cisterna abre un viaje; al recargar se cierra el actual y se abre uno nuevo (RN-12).</p>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold">
                <tr>
                    <th class="px-5 py-3">Viaje</th>
                    <th class="px-5 py-3">Punto de carga</th>
                    <th class="px-5 py-3">Hora de carga</th>
                    <th class="px-5 py-3">Hora de cierre</th>
                    <th class="px-5 py-3 text-right">Volumen cargado</th>
                    <th class="px-5 py-3 text-center">Estado</th>
                    <th class="px-5 py-3">Registrado por</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($viajes as $v): ?>
                <tr class="hover:bg-gray-50/60">
                    <td class="px-5 py-4 font-mono text-xs text-gray-500">#<?php echo (int)$v['id_viaje']; ?></td>
                    <td class="px-5 py-4 text-gray-700"><?php echo $v['punto_carga_nombre'] ? sanitize($v['punto_carga_nombre']) : '-'; ?></td>
                    <td class="px-5 py-4 text-gray-600"><?php echo formatDateTime($v['hora_carga']); ?></td>
                    <td class="px-5 py-4 text-gray-600"><?php echo formatDateTime($v['hora_cierre']); ?></td>
                    <td class="px-5 py-4 text-right font-semibold text-gray-800"><?php echo $v['volumen_cargado'] !== null ? number_format((float)$v['volumen_cargado'], 0) . ' L' : '-'; ?></td>
                    <td class="px-5 py-4 text-center"><span class="px-2 py-1 rounded-full text-xs font-bold <?php echo estadoBadge($v['estado']); ?>"><?php echo sanitize($v['estado']); ?></span></td>
                    <td class="px-5 py-4 text-gray-600"><?php echo trim(($v['reg_nombres'] ?? '') . ' ' . ($v['reg_apellidos'] ?? '')) !== '' ? sanitize(trim($v['reg_nombres'] . ' ' . $v['reg_apellidos'])) : '-'; ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$viajes): ?>
                <tr><td colspan="7" class="px-5 py-8 text-center text-gray-400">Aún no se registran viajes para esta jornada.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($esOperador && in_array($prog['estado'], ['BORRADOR', 'PUBLICADA'], true)): ?>
<div id="modal-cancelar" class="hidden fixed inset-0 bg-black/40 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl max-w-md w-full p-6">
        <h3 class="text-lg font-bold text-gray-800 mb-1"><i class="fa-solid fa-ban text-red-500 mr-2"></i>Cancelar programación</h3>
        <p class="text-sm text-gray-500 mb-4">La cancelación exige un motivo y queda registrada en auditoría (RN-29).</p>
        <form method="POST" action="<?php echo BASE_URL; ?>/modules/programacion/accion.php">
            <input type="hidden" name="accion" value="cancelar">
            <input type="hidden" name="id_programacion" value="<?php echo (int)$prog['id_programacion']; ?>">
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
document.getElementById('abrir-cancelar').addEventListener('click', () => modalCancelar.classList.remove('hidden'));
document.getElementById('cerrar-modal-cancelar').addEventListener('click', () => modalCancelar.classList.add('hidden'));
modalCancelar.addEventListener('click', e => {
    if (e.target === modalCancelar) modalCancelar.classList.add('hidden');
});
</script>
<?php endif; ?>

<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
