<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Administrador', 'Operador', 'Campo']);
require_once __DIR__ . '/_datos.php';
require_once __DIR__ . '/../programacion/_datos.php';

$db = getDB();
$idProg = (int)($_GET['id_programacion'] ?? $_POST['id_programacion'] ?? 0);
$focoVia = (int)($_GET['via'] ?? 0);

$stmt = $db->prepare("
    SELECT p.*, c.nombre AS cuadrilla_nombre, ca.placa, ca.capacidad_litros,
           pr.nombres AS resp_nombres, pr.apellidos AS resp_apellidos
    FROM programacion p
    LEFT JOIN cuadrilla c ON c.id_cuadrilla = p.id_cuadrilla
    LEFT JOIN camion ca ON ca.id_camion = p.id_camion
    LEFT JOIN personal_campo pr ON pr.id_personal = p.id_responsable_registro
    WHERE p.id_programacion = ?
");
$stmt->execute([$idProg]);
$prog = $stmt->fetch();

if (!$prog) {
    setFlash('danger', 'Programación no encontrada.');
    header('Location: ' . BASE_URL . '/modules/viajes/index.php');
    exit;
}

$alcance = viajeAlcance($db);
if (!viajeAlcanceValida($alcance, $prog)) {
    setFlash('danger', 'No tiene acceso a la jornada de otra cuadrilla.');
    header('Location: ' . BASE_URL . '/modules/viajes/index.php');
    exit;
}

if ($prog['estado'] === 'BORRADOR') {
    setFlash('danger', 'La programación aún está en borrador. Publíquela antes de operar.');
    header('Location: ' . BASE_URL . '/modules/programacion/ver.php?id=' . $idProg);
    exit;
}

$estadoOperable = in_array($prog['estado'], ['PUBLICADA', 'EN_EJECUCION'], true);
$puedeEscribir = viajeRolEscribe() && $estadoOperable;

$tolerancia = (int)param('tolerancia_puntualidad_min', 15);
$duracionMinima = (int)param('duracion_minima_via_min', 5);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$puedeEscribir) {
        setFlash('danger', 'No tiene permisos para operar esta jornada.');
        header('Location: ' . BASE_URL . '/modules/viajes/operar.php?id_programacion=' . $idProg);
        exit;
    }

    $accion = $_POST['accion'] ?? '';
    $destino = BASE_URL . '/modules/viajes/operar.php?id_programacion=' . $idProg;

    try {
        switch ($accion) {
            case 'crear_viaje':
                $idPunto = (int)($_POST['id_punto_carga'] ?? 0);
                $volumen = (float)str_replace(',', '.', (string)($_POST['volumen_cargado'] ?? '0'));

                $stmt = $db->prepare("SELECT estado FROM punto_carga WHERE id_punto_carga = ?");
                $stmt->execute([$idPunto]);
                $estadoPunto = $stmt->fetchColumn();
                if ($estadoPunto === false || $estadoPunto !== 'DISPONIBLE') {
                    throw new RuntimeException('Seleccione un punto de carga con agua disponible (RN-28).');
                }
                if ($volumen <= 0) {
                    throw new RuntimeException('Indique el volumen cargado.');
                }
                if ($volumen > (float)$prog['capacidad_litros']) {
                    throw new RuntimeException('El volumen supera la capacidad del camión (RN-26).');
                }

                $db->beginTransaction();
                $stmt = $db->prepare("SELECT id_viaje FROM viaje WHERE id_programacion = ? AND estado = 'EN_CURSO' LIMIT 1 FOR UPDATE");
                $stmt->execute([$idProg]);
                if ($stmt->fetchColumn()) {
                    throw new RuntimeException('Ya hay un viaje en curso.');
                }
                $stmt = $db->prepare("INSERT INTO viaje (id_programacion, id_punto_carga, hora_carga, volumen_cargado, estado, registrado_por) VALUES (?, ?, NOW(), ?, 'EN_CURSO', ?)");
                $stmt->execute([$idProg, $idPunto, $volumen, $_SESSION['user_id']]);
                $idViaje = (int)$db->lastInsertId();
                viajeActivarProgramacion($db, $idProg);
                $db->commit();
                auditLog('viaje', $idViaje, 'INSERT', null, ['id_programacion' => $idProg, 'volumen_cargado' => $volumen]);
                setFlash('success', 'Carga registrada. Viaje #' . $idViaje . ' en curso.');
                break;

            case 'iniciar_atencion':
                $idPv = (int)($_POST['id_programacion_via'] ?? 0);
                $motivo = trim((string)($_POST['motivo_retraso'] ?? ''));

                $stmt = $db->prepare("
                    SELECT pv.id_programacion_via, pv.hora_programada, p.fecha_programacion
                    FROM programacion_via pv
                    JOIN programacion p ON p.id_programacion = pv.id_programacion
                    WHERE pv.id_programacion_via = ? AND pv.id_programacion = ?
                ");
                $stmt->execute([$idPv, $idProg]);
                $pv = $stmt->fetch();
                if (!$pv) {
                    throw new RuntimeException('La vía no pertenece a esta jornada.');
                }

                $viaje = viajeAbierto($db, $idProg);
                if (!$viaje) {
                    throw new RuntimeException('No se puede iniciar una vía sin carga registrada (RN-09).');
                }

                $stmt = $db->prepare("SELECT estado, id_atencion FROM atencion_via WHERE id_programacion_via = ? ORDER BY id_atencion DESC LIMIT 1");
                $stmt->execute([$idPv]);
                $ultima = $stmt->fetch();
                if ($ultima && $ultima['estado'] === 'EN_PROCESO') {
                    throw new RuntimeException('La vía ya tiene una atención en proceso.');
                }
                if ($ultima && $ultima['estado'] === 'COMPLETA') {
                    throw new RuntimeException('La vía ya fue completada en esta jornada.');
                }

                // RN-35: al iniciar otra vía, la anterior sin cierre queda marcada
                $stmt = $db->prepare("
                    UPDATE atencion_via a
                    JOIN viaje v ON v.id_viaje = a.id_viaje
                       SET a.estado = 'SIN_CIERRE'
                     WHERE v.id_programacion = ? AND v.estado = 'EN_CURSO'
                       AND a.estado = 'EN_PROCESO' AND a.id_programacion_via <> ?
                ");
                $stmt->execute([$idProg, $idPv]);
                if ($stmt->rowCount() > 0) {
                    auditLog('atencion_via', 0, 'UPDATE', null, ['motivo' => 'RN-35 inicio de otra vía', 'programacion' => $idProg, 'atenciones' => $stmt->rowCount()]);
                }

                $programada = new DateTime($pv['fecha_programacion'] . ' ' . $pv['hora_programada']);
                $ahora = new DateTime();
                $retraso = (int)round(($ahora->getTimestamp() - $programada->getTimestamp()) / 60);
                $fueraHorario = $retraso > $tolerancia ? 1 : 0;
                if ($fueraHorario && $motivo === '') {
                    throw new RuntimeException('La vía excede la tolerancia de ' . $tolerancia . ' min: indique el motivo del retraso (RN-10).');
                }

                $stmt = $db->prepare("
                    INSERT INTO atencion_via
                        (id_viaje, id_programacion_via, hora_inicio_real, estado, fuera_de_horario,
                         motivo_retraso, registrado_por, es_registro_tardio, hora_registro)
                    VALUES (?, ?, NOW(), 'EN_PROCESO', ?, ?, ?, 0, NOW())
                ");
                $stmt->execute([$viaje['id_viaje'], $idPv, $fueraHorario, $motivo !== '' ? $motivo : null, $_SESSION['user_id']]);
                $idAtencion = (int)$db->lastInsertId();

                viajeActivarProgramacion($db, $idProg);
                auditLog('atencion_via', $idAtencion, 'INSERT', null, [
                    'id_viaje' => (int)$viaje['id_viaje'],
                    'id_programacion_via' => $idPv,
                    'fuera_de_horario' => $fueraHorario,
                ]);
                setFlash('success', 'Atención iniciada' . ($fueraHorario ? ' (fuera de horario).' : '.'));
                break;

            case 'finalizar_atencion':
                $idAtencion = (int)($_POST['id_atencion'] ?? 0);
                $estado = $_POST['estado_atencion'] ?? '';
                $volumen = (float)str_replace(',', '.', (string)($_POST['volumen_entregado'] ?? '0'));
                $motivoParcial = $_POST['motivo_parcial'] ?? '';

                $stmt = $db->prepare("
                    SELECT a.*, vj.id_programacion, vj.volumen_cargado
                    FROM atencion_via a
                    JOIN viaje vj ON vj.id_viaje = a.id_viaje
                    WHERE a.id_atencion = ? AND vj.id_programacion = ?
                ");
                $stmt->execute([$idAtencion, $idProg]);
                $atencion = $stmt->fetch();
                if (!$atencion) {
                    throw new RuntimeException('Atención no encontrada en esta jornada.');
                }
                if ($atencion['estado'] !== 'EN_PROCESO') {
                    throw new RuntimeException('La atención ya fue finalizada.');
                }
                if (!in_array($estado, ['COMPLETA', 'PARCIAL'], true)) {
                    throw new RuntimeException('Seleccione el resultado de la atención.');
                }
                if ($volumen < 0) {
                    throw new RuntimeException('El volumen entregado no puede ser negativo.');
                }
                if ($estado === 'COMPLETA' && $volumen <= 0) {
                    throw new RuntimeException('Una vía COMPLETA no puede tener volumen cero (RN-27).');
                }
                if ($estado === 'PARCIAL' && !in_array($motivoParcial, ['SIN_AGUA', 'AVERIA', 'OTRO'], true)) {
                    throw new RuntimeException('Indique el motivo de la atención parcial (RN-11).');
                }

                $stmt = $db->prepare("SELECT TIMESTAMPDIFF(MINUTE, ?, NOW())");
                $stmt->execute([$atencion['hora_inicio_real']]);
                $duracion = (int)$stmt->fetchColumn();
                if ($duracion < $duracionMinima) {
                    throw new RuntimeException('La atención duró ' . $duracion . ' min; el mínimo es ' . $duracionMinima . ' min (RN-27).');
                }

                $entregadoPrevio = viajeEntregado($db, (int)$atencion['id_viaje']);
                $restante = (float)$atencion['volumen_cargado'] - $entregadoPrevio;
                if ($volumen > $restante + 0.001) {
                    throw new RuntimeException('El volumen entregado excede lo cargado disponible en este viaje ('
                        . number_format(max(0, $restante), 0) . ' L) (RN-26).');
                }

                $stmt = $db->prepare("
                    UPDATE atencion_via
                       SET hora_fin = NOW(), volumen_entregado = ?, estado = ?, motivo_parcial = ?
                     WHERE id_atencion = ? AND estado = 'EN_PROCESO'
                ");
                $stmt->execute([
                    $volumen,
                    $estado,
                    $estado === 'PARCIAL' ? $motivoParcial : null,
                    $idAtencion,
                ]);

                $totalViaje = viajeEntregado($db, (int)$atencion['id_viaje']);
                $db->prepare("UPDATE viaje SET volumen_entregado = ? WHERE id_viaje = ?")
                   ->execute([$totalViaje, (int)$atencion['id_viaje']]);

                auditLog('atencion_via', $idAtencion, 'UPDATE', ['estado' => 'EN_PROCESO'], [
                    'estado' => $estado,
                    'volumen_entregado' => $volumen,
                    'motivo_parcial' => $estado === 'PARCIAL' ? $motivoParcial : null,
                ]);
                setFlash('success', 'Atención ' . strtolower($estado) . ' registrada.');
                break;

            case 'recargar_viaje':
                $viaje = viajeAbierto($db, $idProg);
                if (!$viaje) {
                    throw new RuntimeException('No hay un viaje en curso para recargar.');
                }
                $idPunto = (int)($_POST['id_punto_carga'] ?? 0);
                $volumen = (float)str_replace(',', '.', (string)($_POST['volumen_cargado'] ?? '0'));

                $stmt = $db->prepare("SELECT estado FROM punto_carga WHERE id_punto_carga = ?");
                $stmt->execute([$idPunto]);
                $estadoPunto = $stmt->fetchColumn();
                if ($estadoPunto === false || $estadoPunto !== 'DISPONIBLE') {
                    throw new RuntimeException('Seleccione un punto de carga con agua disponible (RN-28).');
                }
                if ($volumen <= 0) {
                    throw new RuntimeException('Indique el volumen de la nueva carga.');
                }
                if ($volumen > (float)$prog['capacidad_litros']) {
                    throw new RuntimeException('El volumen supera la capacidad del camión (RN-26).');
                }

                $stmt = $db->prepare("SELECT COUNT(*) FROM atencion_via WHERE id_viaje = ? AND estado = 'EN_PROCESO'");
                $stmt->execute([(int)$viaje['id_viaje']]);
                if ((int)$stmt->fetchColumn() > 0) {
                    throw new RuntimeException('Finalice la atención en proceso antes de recargar (RN-12).');
                }

                [$vias, $atenciones] = viajeViasConAtencion($db, $idProg);
                $todasCompletas = 1;
                foreach ($vias as $v) {
                    $at = $atenciones[(int)$v['id_programacion_via']] ?? null;
                    if (!$at || $at['estado'] !== 'COMPLETA') {
                        $todasCompletas = 0;
                        break;
                    }
                }

                $db->beginTransaction();
                $entregado = viajeEntregado($db, (int)$viaje['id_viaje']);
                $db->prepare("
                    UPDATE viaje
                       SET hora_cierre = NOW(), hora_llegada = NOW(), estado = 'CERRADO',
                           volumen_entregado = ?, atendido = ?
                     WHERE id_viaje = ?
                ")->execute([$entregado, $todasCompletas, (int)$viaje['id_viaje']]);

                $stmt = $db->prepare("INSERT INTO viaje (id_programacion, id_punto_carga, hora_carga, volumen_cargado, estado, registrado_por) VALUES (?, ?, NOW(), ?, 'EN_CURSO', ?)");
                $stmt->execute([$idProg, $idPunto, $volumen, $_SESSION['user_id']]);
                $idNuevo = (int)$db->lastInsertId();
                $db->commit();

                auditLog('viaje', (int)$viaje['id_viaje'], 'UPDATE', ['estado' => 'EN_CURSO'], ['estado' => 'CERRADO']);
                auditLog('viaje', $idNuevo, 'INSERT', null, ['id_programacion' => $idProg, 'volumen_cargado' => $volumen, 'recarga_de' => (int)$viaje['id_viaje']]);
                setFlash('success', 'Viaje #' . $viaje['id_viaje'] . ' cerrado. Nuevo viaje #' . $idNuevo . ' en curso.');
                break;

            case 'cerrar_viaje':
                $viaje = viajeAbierto($db, $idProg);
                if (!$viaje) {
                    throw new RuntimeException('No hay un viaje en curso para cerrar.');
                }

                $stmt = $db->prepare("UPDATE atencion_via SET estado = 'SIN_CIERRE' WHERE id_viaje = ? AND estado = 'EN_PROCESO'");
                $stmt->execute([(int)$viaje['id_viaje']]);
                $marcadas = $stmt->rowCount();

                [$vias, $atenciones] = viajeViasConAtencion($db, $idProg);
                $todasCompletas = 1;
                foreach ($vias as $v) {
                    $at = $atenciones[(int)$v['id_programacion_via']] ?? null;
                    if (!$at || $at['estado'] !== 'COMPLETA') {
                        $todasCompletas = 0;
                        break;
                    }
                }

                $entregado = viajeEntregado($db, (int)$viaje['id_viaje']);
                $db->prepare("
                    UPDATE viaje
                       SET hora_cierre = NOW(), hora_llegada = NOW(), estado = 'CERRADO',
                           volumen_entregado = ?, atendido = ?
                     WHERE id_viaje = ?
                ")->execute([$entregado, $todasCompletas, (int)$viaje['id_viaje']]);

                auditLog('viaje', (int)$viaje['id_viaje'], 'UPDATE', ['estado' => 'EN_CURSO'], [
                    'estado' => 'CERRADO',
                    'atenciones_sin_cierre' => $marcadas,
                ]);
                setFlash('success', 'Viaje #' . $viaje['id_viaje'] . ' cerrado.'
                    . ($marcadas > 0 ? ' ' . $marcadas . ' atención(es) quedaron SIN_CIERRE.' : ''));
                break;

            default:
                throw new RuntimeException('Acción no reconocida.');
        }
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        setFlash('danger', $e->getMessage());
    }

    header('Location: ' . $destino);
    exit;
}

$viajeActual = viajeAbierto($db, $idProg);
[$vias, $atenciones] = viajeViasConAtencion($db, $idProg);

$entregadoActual = $viajeActual ? viajeEntregado($db, (int)$viajeActual['id_viaje']) : 0;
$restanteActual = $viajeActual ? max(0, (float)$viajeActual['volumen_cargado'] - $entregadoActual) : 0;

$puntosCarga = $db->query("SELECT id_punto_carga, nombre, estado FROM punto_carga ORDER BY nombre")->fetchAll();
$puntosDisponibles = array_values(array_filter($puntosCarga, fn($p) => $p['estado'] === 'DISPONIBLE'));
$nombrePuntoActual = 'N/D';
if ($viajeActual) {
    foreach ($puntosCarga as $pc) {
        if ((int)$pc['id_punto_carga'] === (int)$viajeActual['id_punto_carga']) {
            $nombrePuntoActual = $pc['nombre'];
            break;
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
    ORDER BY v.id_viaje DESC
");
$stmt->execute([$idProg]);
$viajesJornada = $stmt->fetchAll();

$ahora = new DateTime();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-4">
    <?php if (($_SESSION['user_role'] ?? '') === 'Campo'): ?>
    <a href="<?php echo BASE_URL; ?>/modules/viajes/index.php" class="inline-flex items-center min-h-[42px] text-sm font-semibold text-blue-600 hover:text-blue-800"><i class="fa-solid fa-arrow-left mr-2"></i>Mi jornada</a>
    <?php else: ?>
    <a href="<?php echo BASE_URL; ?>/modules/programacion/ver.php?id=<?php echo $idProg; ?>" class="text-sm font-semibold text-blue-600 hover:text-blue-800"><i class="fa-solid fa-arrow-left mr-2"></i>Volver a la programación</a>
    <?php endif; ?>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-6">
    <div class="p-4 lg:p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-3 flex-wrap">
                <h1 class="text-2xl font-bold text-gray-800">Jornada #<?php echo $idProg; ?></h1>
                <span class="px-2 py-1 rounded-full text-xs font-bold <?php echo estadoBadge($prog['estado']); ?>"><?php echo sanitize($prog['estado']); ?></span>
                <?php if ($viajeActual): ?>
                <span class="px-2 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-700"><i class="fa-solid fa-truck mr-1"></i>Viaje #<?php echo (int)$viajeActual['id_viaje']; ?> en curso</span>
                <?php else: ?>
                <span class="px-2 py-1 rounded-full text-xs font-bold bg-gray-100 text-gray-600">Sin viaje en curso</span>
                <?php endif; ?>
            </div>
            <p class="text-gray-500 mt-2">
                <?php echo formatDate($prog['fecha_programacion']); ?> · Turno <?php echo shiftLabel($prog['turno']); ?>
                · <?php echo sanitize($prog['cuadrilla_nombre'] ?? 'Sin cuadrilla'); ?>
                · <?php echo sanitize($prog['placa'] ?? 'Sin camión'); ?>
            </p>
            <p class="text-xs text-gray-400 mt-1">
                Responsable: <?php echo $prog['resp_nombres'] ? sanitize($prog['resp_nombres'] . ' ' . $prog['resp_apellidos']) : 'sin asignar'; ?>
                · Tolerancia <?php echo $tolerancia; ?> min · Duración mínima <?php echo $duracionMinima; ?> min
            </p>
        </div>
        <?php if (!$puedeEscribir): ?>
        <span class="text-xs font-semibold text-gray-500 bg-gray-100 px-3 py-2 rounded-lg"><i class="fa-solid fa-lock mr-2"></i><?php echo $estadoOperable ? 'Solo lectura' : 'Jornada no operable'; ?></span>
        <?php endif; ?>
    </div>
</div>

<?php if (!$estadoOperable): ?>
<div class="mb-6 bg-amber-50 border border-amber-200 text-amber-800 rounded-xl p-4 text-sm">
    <i class="fa-solid fa-circle-info mr-2"></i>La jornada está en estado <?php echo sanitize($prog['estado']); ?>; solo se opera si está PUBLICADA o EN_EJECUCION (RN-29).
</div>
<?php endif; ?>

<?php if ($viajeActual): ?>
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4">
        <p class="text-xs text-gray-400 uppercase font-semibold">Cargado</p>
        <p class="text-2xl font-bold text-gray-800"><?php echo number_format((float)$viajeActual['volumen_cargado'], 0); ?> L</p>
        <p class="text-[11px] text-gray-400"><?php echo formatDateTime($viajeActual['hora_carga']); ?></p>
    </div>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4">
        <p class="text-xs text-gray-400 uppercase font-semibold">Entregado en el viaje</p>
        <p class="text-2xl font-bold text-blue-700"><?php echo number_format($entregadoActual, 0); ?> L</p>
    </div>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4">
        <p class="text-xs text-gray-400 uppercase font-semibold">Disponible</p>
        <p class="text-2xl font-bold text-green-700"><?php echo number_format($restanteActual, 0); ?> L</p>
    </div>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4 flex flex-col justify-between">
        <p class="text-xs text-gray-400 uppercase font-semibold">Punto de carga</p>
        <p class="text-sm font-semibold text-gray-800"><?php echo sanitize($nombrePuntoActual); ?></p>
    </div>
</div>

<?php if ($puedeEscribir): ?>
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 mb-6 flex flex-wrap items-center gap-3">
    <button type="button" id="abrir-recarga" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2 px-4 rounded-lg"><i class="fa-solid fa-rotate mr-2"></i>Recargar cisterna</button>
    <form method="POST" onsubmit="return confirm('¿Cerrar el viaje? Las atenciones abiertas quedarán marcadas SIN_CIERRE.');">
        <input type="hidden" name="accion" value="cerrar_viaje">
        <button type="submit" class="bg-gray-800 hover:bg-gray-900 text-white text-sm font-bold py-2 px-4 rounded-lg"><i class="fa-solid fa-flag-checkered mr-2"></i>Cerrar viaje</button>
    </form>
    <p class="text-xs text-gray-400">La recarga exige que no haya atenciones en proceso (RN-12).</p>
</div>
<?php endif; ?>
<?php elseif ($puedeEscribir && $puntosDisponibles): ?>
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-6">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50">
        <h2 class="font-bold text-gray-700"><i class="fa-solid fa-droplet mr-2 text-blue-600"></i>Registrar carga inicial</h2>
        <p class="text-xs text-gray-400 mt-1">No se puede iniciar una vía sin carga registrada (RN-09).</p>
    </div>
    <form method="POST" class="p-6 grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
        <input type="hidden" name="accion" value="crear_viaje">
        <div>
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Punto de carga *</label>
            <select name="id_punto_carga" required class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                <option value="">Seleccione</option>
                <?php foreach ($puntosDisponibles as $pc): ?>
                <option value="<?php echo (int)$pc['id_punto_carga']; ?>"><?php echo sanitize($pc['nombre']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Volumen cargado (L) *</label>
            <input type="number" name="volumen_cargado" step="0.01" min="0.01" max="<?php echo (float)$prog['capacidad_litros']; ?>" required
                   class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
        </div>
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2.5 px-5 rounded-lg"><i class="fa-solid fa-plus mr-2"></i>Registrar carga</button>
    </form>
</div>
<?php endif; ?>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-6">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50">
        <h2 class="font-bold text-gray-700"><i class="fa-solid fa-road mr-2 text-blue-600"></i>Atención por vía</h2>
        <p class="text-xs text-gray-400 mt-1">Inicie cada vía al llegar y finalícela al terminar. Si se acaba el agua, recargue y continúe con las vías pendientes.</p>
    </div>
    <div class="divide-y divide-gray-100">
        <?php foreach ($vias as $v): ?>
        <?php
        $pvId = (int)$v['id_programacion_via'];
        $at = $atenciones[$pvId] ?? null;
        $estadoVia = viajeEstadoVia($at);
        $programada = new DateTime($prog['fecha_programacion'] . ' ' . $v['hora_programada']);
        $retrasoMin = (int)round(($ahora->getTimestamp() - $programada->getTimestamp()) / 60);
        $fueraAhora = $retrasoMin > $tolerancia;
        $resaltar = $focoVia === $pvId;
        ?>
        <div class="p-5 <?php echo $resaltar ? 'bg-blue-50/50' : ''; ?>">
            <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                <div class="flex-1">
                    <div class="flex items-center gap-3 flex-wrap">
                        <span class="text-xs font-mono text-gray-400"><?php echo (int)$v['orden']; ?></span>
                        <p class="font-bold text-gray-800"><?php echo sanitize(progNombreVia($v)); ?></p>
                        <span class="px-2 py-0.5 rounded-full text-xs font-bold <?php echo estadoBadge($estadoVia === 'PENDIENTE' ? 'BORRADOR' : $estadoVia); ?>"><?php echo $estadoVia === 'PENDIENTE' ? 'Pendiente' : sanitize($estadoVia); ?></span>
                        <?php if ($v['prioridad'] === 'ALTA'): ?>
                        <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-red-50 text-red-600">Prioridad alta</span>
                        <?php endif; ?>
                    </div>
                    <p class="text-sm text-gray-500 mt-1">
                        <?php echo sanitize($v['nombre_sector']); ?> · Programada <?php echo substr($v['hora_programada'], 0, 5); ?>
                        <?php if ($estadoVia === 'PENDIENTE' || $estadoVia === 'PARCIAL' || $estadoVia === 'SIN_CIERRE'): ?>
                            <?php if ($retrasoMin > 0): ?>
                            · <span class="<?php echo $fueraAhora ? 'text-orange-600 font-semibold' : 'text-gray-400'; ?>"><?php echo $retrasoMin; ?> min de retraso</span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </p>
                    <?php if ($at): ?>
                    <p class="text-xs text-gray-500 mt-2">
                        Inicio real: <?php echo formatDateTime($at['hora_inicio_real']); ?>
                        <?php echo $at['hora_fin'] ? ' · Fin: ' . formatDateTime($at['hora_fin']) : ''; ?>
                        <?php echo $at['volumen_entregado'] !== null ? ' · Entregado: ' . number_format((float)$at['volumen_entregado'], 0) . ' L' : ''; ?>
                        · Viaje #<?php echo (int)$at['id_viaje']; ?>
                    </p>
                    <?php if ($at['motivo_retraso']): ?>
                    <p class="text-xs text-orange-600 mt-1"><i class="fa-solid fa-clock mr-1"></i>Motivo del retraso: <?php echo sanitize($at['motivo_retraso']); ?></p>
                    <?php endif; ?>
                    <?php if ((int)$at['fuera_de_horario'] === 1): ?>
                    <p class="text-xs text-orange-600 mt-1"><i class="fa-solid fa-triangle-exclamation mr-1"></i>Fuera de horario (RN-10)</p>
                    <?php endif; ?>
                    <?php if ($at['motivo_parcial']): ?>
                    <p class="text-xs text-orange-600 mt-1">Motivo parcial: <?php echo sanitize($at['motivo_parcial']); ?></p>
                    <?php endif; ?>
                    <?php endif; ?>
                </div>

                <div class="lg:w-96">
                    <?php if (!$puedeEscribir): ?>
                        <?php if ($estadoVia === 'EN_PROCESO'): ?>
                        <p class="text-xs text-gray-400 text-right">Atención en proceso</p>
                        <?php endif; ?>
                    <?php elseif ($estadoVia === 'EN_PROCESO' && $at): ?>
                    <details class="bg-gray-50 rounded-lg border border-gray-200" <?php echo $resaltar ? 'open' : ''; ?>>
                        <summary class="cursor-pointer px-4 py-2.5 text-sm font-bold text-gray-700"><i class="fa-solid fa-square-check mr-2 text-green-600"></i>Finalizar atención</summary>
                        <form method="POST" class="p-4 space-y-3">
                            <input type="hidden" name="accion" value="finalizar_atencion">
                            <input type="hidden" name="id_atencion" value="<?php echo (int)$at['id_atencion']; ?>">
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[11px] font-semibold text-gray-400 uppercase mb-1">Resultado</label>
                                    <select name="estado_atencion" required class="w-full bg-white border border-gray-200 text-sm rounded-lg p-2">
                                        <option value="COMPLETA">Completa</option>
                                        <option value="PARCIAL">Parcial</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-gray-400 uppercase mb-1">Volumen (L)</label>
                                    <input type="number" name="volumen_entregado" step="0.01" min="0" max="<?php echo number_format($restanteActual, 2, '.', ''); ?>" value="<?php echo number_format($restanteActual, 2, '.', ''); ?>" required
                                           class="w-full bg-white border border-gray-200 text-sm rounded-lg p-2">
                                </div>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-gray-400 uppercase mb-1">Motivo si es parcial</label>
                                <select name="motivo_parcial" class="w-full bg-white border border-gray-200 text-sm rounded-lg p-2">
                                    <option value="">No aplica</option>
                                    <option value="SIN_AGUA">Sin agua</option>
                                    <option value="AVERIA">Avería</option>
                                    <option value="OTRO">Otro</option>
                                </select>
                            </div>
                            <button type="submit" class="w-full bg-green-600 hover:bg-green-700 text-white text-sm font-bold py-2 rounded-lg">Registrar cierre de vía</button>
                        </form>
                    </details>
                    <?php elseif (viajePuedeIniciar($at)): ?>
                    <details class="bg-gray-50 rounded-lg border border-gray-200" <?php echo $resaltar ? 'open' : ''; ?>>
                        <summary class="cursor-pointer px-4 py-2.5 text-sm font-bold text-gray-700"><i class="fa-solid fa-play mr-2 text-blue-600"></i><?php echo $at ? 'Retomar atención' : 'Iniciar atención'; ?></summary>
                        <form method="POST" class="p-4 space-y-3">
                            <input type="hidden" name="accion" value="iniciar_atencion">
                            <input type="hidden" name="id_programacion_via" value="<?php echo $pvId; ?>">
                            <div>
                                <label class="block text-[11px] font-semibold text-gray-400 uppercase mb-1">Motivo del retraso <?php echo $fueraAhora ? '(obligatorio)' : '(si aplica)'; ?></label>
                                <input type="text" name="motivo_retraso" maxlength="255" <?php echo $fueraAhora ? 'required' : ''; ?>
                                       placeholder="<?php echo $fueraAhora ? 'Retraso mayor a ' . $tolerancia . ' min' : 'Opcional'; ?>"
                                       class="w-full bg-white border border-gray-200 text-sm rounded-lg p-2">
                            </div>
                            <?php if (!$viajeActual): ?>
                            <p class="text-xs text-amber-600"><i class="fa-solid fa-triangle-exclamation mr-1"></i>Registre primero la carga del viaje (RN-09).</p>
                            <?php endif; ?>
                            <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2 rounded-lg" <?php echo $viajeActual ? '' : 'disabled'; ?>>Confirmar inicio</button>
                        </form>
                    </details>
                    <?php else: ?>
                    <p class="text-xs text-green-600 text-right font-semibold"><i class="fa-solid fa-circle-check mr-1"></i>Completada</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php if (!$vias): ?>
        <p class="p-6 text-sm text-gray-400">La jornada no tiene vías programadas.</p>
        <?php endif; ?>
    </div>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50">
        <h2 class="font-bold text-gray-700"><i class="fa-solid fa-clock-rotate-left mr-2 text-blue-600"></i>Viajes de la jornada</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold">
                <tr>
                    <th class="px-5 py-3">Viaje</th>
                    <th class="px-5 py-3">Carga</th>
                    <th class="px-5 py-3">Cierre</th>
                    <th class="px-5 py-3 text-right">Cargado</th>
                    <th class="px-5 py-3 text-right">Entregado</th>
                    <th class="px-5 py-3 text-center">Estado</th>
                    <th class="px-5 py-3">Registrado por</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($viajesJornada as $v): ?>
                <tr class="hover:bg-gray-50/60 <?php echo $viajeActual && (int)$viajeActual['id_viaje'] === (int)$v['id_viaje'] ? 'bg-amber-50/40' : ''; ?>">
                    <td class="px-5 py-4 font-mono text-xs text-gray-500">#<?php echo (int)$v['id_viaje']; ?></td>
                    <td class="px-5 py-4 text-gray-600"><?php echo formatDateTime($v['hora_carga']); ?></td>
                    <td class="px-5 py-4 text-gray-600"><?php echo formatDateTime($v['hora_cierre']); ?></td>
                    <td class="px-5 py-4 text-right font-semibold text-gray-800"><?php echo $v['volumen_cargado'] !== null ? number_format((float)$v['volumen_cargado'], 0) . ' L' : '-'; ?></td>
                    <td class="px-5 py-4 text-right text-gray-700"><?php echo $v['volumen_entregado'] !== null ? number_format((float)$v['volumen_entregado'], 0) . ' L' : '-'; ?></td>
                    <td class="px-5 py-4 text-center"><span class="px-2 py-1 rounded-full text-xs font-bold <?php echo estadoBadge($v['estado']); ?>"><?php echo sanitize($v['estado']); ?></span></td>
                    <td class="px-5 py-4 text-gray-600"><?php echo trim(($v['reg_nombres'] ?? '') . ' ' . ($v['reg_apellidos'] ?? '')) !== '' ? sanitize(trim($v['reg_nombres'] . ' ' . $v['reg_apellidos'])) : '-'; ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$viajesJornada): ?>
                <tr><td colspan="7" class="px-5 py-8 text-center text-gray-400">Aún no hay viajes registrados.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($puedeEscribir && $viajeActual): ?>
<div id="modal-recarga" class="hidden fixed inset-0 bg-black/40 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl max-w-md w-full p-6">
        <h3 class="text-lg font-bold text-gray-800 mb-1"><i class="fa-solid fa-rotate text-blue-600 mr-2"></i>Recargar cisterna</h3>
        <p class="text-sm text-gray-500 mb-4">Se cierra el viaje #<?php echo (int)$viajeActual['id_viaje']; ?> y se abre uno nuevo en la misma jornada (RN-12).</p>
        <form method="POST" class="space-y-4">
            <input type="hidden" name="accion" value="recargar_viaje">
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Punto de carga *</label>
                <select name="id_punto_carga" required class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                    <?php foreach ($puntosDisponibles as $pc): ?>
                    <option value="<?php echo (int)$pc['id_punto_carga']; ?>" <?php echo (int)$pc['id_punto_carga'] === (int)$viajeActual['id_punto_carga'] ? 'selected' : ''; ?>>
                        <?php echo sanitize($pc['nombre']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Volumen de la nueva carga (L) *</label>
                <input type="number" name="volumen_cargado" step="0.01" min="0.01" max="<?php echo (float)$prog['capacidad_litros']; ?>"
                       value="<?php echo number_format((float)$prog['capacidad_litros'], 2, '.', ''); ?>" required
                       class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
            </div>
            <div class="flex justify-end gap-3">
                <button type="button" id="cerrar-recarga" class="bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-bold py-2 px-4 rounded-lg">Volver</button>
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2 px-4 rounded-lg">Confirmar recarga</button>
            </div>
        </form>
    </div>
</div>
<script>
const modalRecarga = document.getElementById('modal-recarga');
document.getElementById('abrir-recarga').addEventListener('click', () => modalRecarga.classList.remove('hidden'));
document.getElementById('cerrar-recarga').addEventListener('click', () => modalRecarga.classList.add('hidden'));
modalRecarga.addEventListener('click', e => {
    if (e.target === modalRecarga) modalRecarga.classList.add('hidden');
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
