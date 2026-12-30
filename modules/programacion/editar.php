<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Operador']);
require_once __DIR__ . '/_datos.php';

$db = getDB();
$id = (int)($_GET['id'] ?? $_POST['id_programacion'] ?? 0);
$errores = [];

$stmt = $db->prepare("
    SELECT p.*, c.nombre AS cuadrilla_nombre, ca.placa
    FROM programacion p
    LEFT JOIN cuadrilla c ON c.id_cuadrilla = p.id_cuadrilla
    LEFT JOIN camion ca ON ca.id_camion = p.id_camion
    WHERE p.id_programacion = ?
");
$stmt->execute([$id]);
$prog = $stmt->fetch();

if (!$prog) {
    setFlash('danger', 'Programación no encontrada.');
    header('Location: ' . BASE_URL . '/modules/programacion/index.php');
    exit;
}

if ($prog['estado'] !== 'BORRADOR') {
    setFlash('danger', 'Solo se puede editar una programación en estado BORRADOR (RN-29).');
    header('Location: ' . BASE_URL . '/modules/programacion/ver.php?id=' . $id);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos = progPreparar($db, $_POST, $errores, $id);

    if ($datos) {
        try {
            $db->beginTransaction();

            $antes = [
                'fecha' => $prog['fecha_programacion'],
                'turno' => $prog['turno'],
                'tipo' => $prog['tipo'],
                'cuadrilla' => $prog['id_cuadrilla'],
                'camion' => $prog['id_camion'],
                'responsable' => $prog['id_responsable_registro'],
                'estado' => $prog['estado'],
                'version' => $prog['version'],
            ];

            $stmtUpd = $db->prepare("
                UPDATE programacion
                   SET fecha_programacion = ?, turno = ?, tipo = ?, id_cuadrilla = ?, id_camion = ?,
                       id_responsable_registro = ?, solicitante = ?, motivo = ?, observacion = ?,
                       version = version + 1
                 WHERE id_programacion = ? AND estado = 'BORRADOR'
            ");
            $stmtUpd->execute([
                $datos['fecha'],
                $datos['turno'],
                $datos['tipo'],
                $datos['idCuadrilla'],
                $datos['idCamion'],
                $datos['idResponsable'],
                $datos['solicitante'],
                $datos['motivo'],
                $datos['observacion'],
                $id,
            ]);

            $db->prepare("DELETE FROM programacion_via WHERE id_programacion = ?")->execute([$id]);
            $stmtVia = $db->prepare("INSERT INTO programacion_via (id_programacion, id_via, orden, hora_programada) VALUES (?, ?, ?, ?)");
            $orden = 0;
            foreach ($datos['vias'] as $idVia => $hora) {
                $stmtVia->execute([$id, $idVia, ++$orden, $hora]);
            }

            $db->commit();

            auditLog('programacion', $id, 'UPDATE', $antes, [
                'fecha' => $datos['fecha'],
                'turno' => $datos['turno'],
                'tipo' => $datos['tipo'],
                'cuadrilla' => $datos['idCuadrilla'],
                'camion' => $datos['idCamion'],
                'responsable' => $datos['idResponsable'],
                'vias' => array_keys($datos['vias']),
                'version' => (int)$prog['version'] + 1,
            ]);

            setFlash('success', 'Programación actualizada.');
            header('Location: ' . BASE_URL . '/modules/programacion/ver.php?id=' . $id);
            exit;
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $errores[] = 'No se pudo actualizar la programación: ' . $e->getMessage();
        }
    }

    $prog = array_merge($prog, [
        'fecha_programacion' => $_POST['fecha_programacion'] ?? $prog['fecha_programacion'],
        'turno' => $_POST['turno'] ?? $prog['turno'],
        'tipo' => $_POST['tipo'] ?? $prog['tipo'],
        'id_cuadrilla' => (int)($_POST['id_cuadrilla'] ?? $prog['id_cuadrilla']),
        'id_camion' => (int)($_POST['id_camion'] ?? $prog['id_camion']),
        'id_responsable_registro' => (int)($_POST['id_responsable_registro'] ?? $prog['id_responsable_registro']),
        'solicitante' => $_POST['solicitante'] ?? $prog['solicitante'],
        'motivo' => $_POST['motivo'] ?? $prog['motivo'],
        'observacion' => $_POST['observacion'] ?? $prog['observacion'],
    ]);

    $viasProg = [];
    $idsVias = (array)($_POST['id_via'] ?? []);
    $horas = (array)($_POST['hora_programada'] ?? []);
    foreach ($idsVias as $i => $idVia) {
        if ((int)$idVia > 0) {
            $viasProg[] = ['id_via' => (int)$idVia, 'hora_programada' => $horas[$i] ?? ''];
        }
    }
} else {
    $stmt = $db->prepare("SELECT id_via, hora_programada FROM programacion_via WHERE id_programacion = ? ORDER BY orden");
    $stmt->execute([$id]);
    $viasProg = $stmt->fetchAll();
}

if (empty($viasProg)) {
    $viasProg = [['id_via' => 0, 'hora_programada' => '']];
}

$cuadrillas = progCuadrillas($db);
$vias = progVias($db);
$camiones = progCamiones($db);

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-8">
    <a href="<?php echo BASE_URL; ?>/modules/programacion/ver.php?id=<?php echo $id; ?>" class="text-sm font-semibold text-blue-600 hover:text-blue-800"><i class="fa-solid fa-arrow-left mr-2"></i>Volver al detalle</a>
    <h1 class="text-3xl font-bold text-gray-800 mt-3">Editar programación #<?php echo $id; ?></h1>
    <p class="text-gray-500">Solo los borradores se editan libremente (RN-29). Versión actual: v<?php echo (int)$prog['version']; ?>.</p>
</div>

<?php
$modo = 'editar';
$formAction = BASE_URL . '/modules/programacion/editar.php?id=' . $id;
$cancelUrl = BASE_URL . '/modules/programacion/ver.php?id=' . $id;
require __DIR__ . '/_form.php';
?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
