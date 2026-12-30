<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Operador']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/modules/programacion/index.php');
    exit;
}

$db = getDB();
$accion = $_POST['accion'] ?? '';
$id = (int)($_POST['id_programacion'] ?? 0);

$stmt = $db->prepare("SELECT * FROM programacion WHERE id_programacion = ?");
$stmt->execute([$id]);
$prog = $stmt->fetch();

if (!$prog) {
    setFlash('danger', 'Programación no encontrada.');
    header('Location: ' . BASE_URL . '/modules/programacion/index.php');
    exit;
}

$destino = BASE_URL . '/modules/programacion/ver.php?id=' . $id;

try {
    switch ($accion) {
        case 'publicar':
            if ($prog['estado'] !== 'BORRADOR') {
                setFlash('danger', 'Solo se publica una programación en borrador.');
                break;
            }
            $stmt = $db->prepare("SELECT COUNT(*) FROM programacion_via WHERE id_programacion = ?");
            $stmt->execute([$id]);
            if ((int)$stmt->fetchColumn() === 0) {
                setFlash('danger', 'Agregue al menos una vía antes de publicar.');
                break;
            }
            $stmt = $db->prepare("SELECT id_via FROM programacion_via WHERE id_programacion = ?");
            $stmt->execute([$id]);
            $idsVias = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
            $cruce = validarProgramacion($db, $prog['fecha_programacion'], $prog['turno'], (int)$prog['id_cuadrilla'], (int)$prog['id_camion'], $idsVias, $id);
            if ($cruce) {
                setFlash('danger', $cruce);
                break;
            }
            $db->prepare("UPDATE programacion SET estado = 'PUBLICADA' WHERE id_programacion = ?")->execute([$id]);
            auditLog('programacion', $id, 'UPDATE', ['estado' => 'BORRADOR'], ['estado' => 'PUBLICADA']);
            setFlash('success', 'Programación publicada. Ya es visible para la ciudadanía.');
            break;

        case 'iniciar':
            if ($prog['estado'] !== 'PUBLICADA') {
                setFlash('danger', 'Solo se inicia la ejecución de una programación publicada.');
                break;
            }
            $db->prepare("UPDATE programacion SET estado = 'EN_EJECUCION' WHERE id_programacion = ?")->execute([$id]);
            auditLog('programacion', $id, 'UPDATE', ['estado' => 'PUBLICADA'], ['estado' => 'EN_EJECUCION']);
            setFlash('success', 'Programación en ejecución.');
            break;

        case 'cerrar':
            if ($prog['estado'] !== 'EN_EJECUCION') {
                setFlash('danger', 'Solo se cierra una programación en ejecución.');
                break;
            }
            $stmt = $db->prepare("SELECT COUNT(*) FROM viaje WHERE id_programacion = ? AND estado = 'EN_CURSO'");
            $stmt->execute([$id]);
            $viajesAbiertos = (int)$stmt->fetchColumn();

            $stmt = $db->prepare("
                SELECT COUNT(*) FROM atencion_via a
                JOIN programacion_via pv ON pv.id_programacion_via = a.id_programacion_via
                WHERE pv.id_programacion = ? AND a.estado = 'EN_PROCESO'
            ");
            $stmt->execute([$id]);
            $atencionesAbiertas = (int)$stmt->fetchColumn();

            if ($viajesAbiertos > 0 || $atencionesAbiertas > 0) {
                setFlash('danger', 'No se puede cerrar: hay ' . $viajesAbiertos . ' viaje(s) y ' . $atencionesAbiertas . ' atención(es) abiertas.');
                break;
            }
            $db->prepare("UPDATE programacion SET estado = 'CERRADA' WHERE id_programacion = ?")->execute([$id]);
            auditLog('programacion', $id, 'UPDATE', ['estado' => 'EN_EJECUCION'], ['estado' => 'CERRADA']);
            setFlash('success', 'Programación cerrada.');
            break;

        case 'cancelar':
            if (!in_array($prog['estado'], ['BORRADOR', 'PUBLICADA'], true)) {
                setFlash('danger', 'Solo se cancela una programación en borrador o publicada.');
                break;
            }
            $motivo = trim($_POST['motivo_cancelacion'] ?? '');
            if ($motivo === '') {
                setFlash('danger', 'Indique el motivo de la cancelación (RN-29).');
                break;
            }
            $observacion = trim(($prog['observacion'] ?? '') . ' | Cancelación: ' . $motivo);
            $db->prepare("UPDATE programacion SET estado = 'CANCELADA', observacion = ? WHERE id_programacion = ?")
               ->execute([mb_substr($observacion, 0, 255), $id]);
            auditLog('programacion', $id, 'UPDATE', ['estado' => $prog['estado']], ['estado' => 'CANCELADA', 'motivo' => $motivo]);

            if ($prog['estado'] === 'PUBLICADA') {
                $stmt = $db->prepare("
                    SELECT DISTINCT s.id_sector
                    FROM programacion_via pv
                    JOIN via vi ON vi.id_via = pv.id_via
                    JOIN sector s ON s.id_sector = vi.id_sector
                    WHERE pv.id_programacion = ?
                ");
                $stmt->execute([$id]);
                $sectoresAfectados = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

                $fechaTxt = date('d/m/Y', strtotime($prog['fecha_programacion']));
                $turnoTxt = $prog['turno'] === 'MANANA' ? 'mañana' : 'tarde';
                $textoAviso = "Se comunica la cancelación del reparto programado para el {$fechaTxt} (turno {$turnoTxt}). Motivo: {$motivo}. Disculpe las molestias.";
                $vigenteHasta = date('Y-m-d', strtotime($prog['fecha_programacion'] . ' +1 day'));

                if ($sectoresAfectados) {
                    foreach ($sectoresAfectados as $idSector) {
                        crearAviso($db, $idSector, $textoAviso, 'Cancelación de programación', $vigenteHasta, $_SESSION['user_id'] ?? null);
                    }
                } else {
                    crearAviso($db, null, $textoAviso, 'Cancelación de programación', $vigenteHasta, $_SESSION['user_id'] ?? null);
                }
                setFlash('success', 'Programación cancelada y aviso publicado a la ciudadanía (RN-17).');
            } else {
                setFlash('success', 'Programación cancelada.');
            }
            break;

        case 'eliminar':
            if ($prog['estado'] !== 'BORRADOR') {
                setFlash('danger', 'Solo se elimina una programación en borrador.');
                break;
            }
            $stmt = $db->prepare("SELECT COUNT(*) FROM viaje WHERE id_programacion = ?");
            $stmt->execute([$id]);
            if ((int)$stmt->fetchColumn() > 0) {
                setFlash('danger', 'La programación ya tiene viajes registrados y no se puede eliminar.');
                break;
            }
            $db->prepare("DELETE FROM programacion WHERE id_programacion = ?")->execute([$id]);
            auditLog('programacion', $id, 'DELETE', ['fecha' => $prog['fecha_programacion'], 'turno' => $prog['turno']], null);
            setFlash('success', 'Programación eliminada.');
            $destino = BASE_URL . '/modules/programacion/index.php';
            break;

        default:
            setFlash('danger', 'Acción no reconocida.');
    }
} catch (Throwable $e) {
    setFlash('danger', 'Error: ' . $e->getMessage());
}

header('Location: ' . $destino);
exit;
