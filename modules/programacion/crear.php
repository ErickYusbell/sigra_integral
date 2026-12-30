<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Operador']);
require_once __DIR__ . '/_datos.php';

$db = getDB();
$errores = [];
$prog = ['fecha_programacion' => date('Y-m-d'), 'turno' => 'MANANA', 'tipo' => 'REGULAR'];
$viasProg = [];
$corteOrigen = null;
$idCorteOrigen = (int)($_GET['corte'] ?? $_POST['id_corte_origen'] ?? 0);
if ($idCorteOrigen > 0) {
    try {
        $st = $db->prepare("SELECT c.*, GROUP_CONCAT(DISTINCT s.nombre_sector ORDER BY s.nombre_sector SEPARATOR ', ') AS sectores FROM corte_servicio c LEFT JOIN corte_sector cs ON cs.id_corte=c.id_corte LEFT JOIN sector s ON s.id_sector=cs.id_sector WHERE c.id_corte=? GROUP BY c.id_corte");
        $st->execute([$idCorteOrigen]);
        $corteOrigen = $st->fetch() ?: null;
        if ($corteOrigen && $_SERVER['REQUEST_METHOD'] !== 'POST') {
            $prog['tipo'] = 'EXTRAORDINARIA';
            $prog['motivo'] = 'Contingencia por corte #' . $idCorteOrigen . ': ' . ($corteOrigen['motivo'] ?? '');
            $prog['solicitante'] = 'Servicio de agua / corte';
            $prog['observacion'] = 'Generado desde corte de servicio' . (!empty($corteOrigen['sectores']) ? ' (sectores: '.$corteOrigen['sectores'].')' : '') . '.';
            $fechaCorte = substr((string)($corteOrigen['fecha_inicio'] ?? ''), 0, 10);
            if ($fechaCorte) $prog['fecha_programacion'] = $fechaCorte;
        }
    } catch (Throwable $e) { $corteOrigen = null; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos = progPreparar($db, $_POST, $errores);

    if ($datos) {
        try {
            $db->beginTransaction();
            $stmt = $db->prepare("
                INSERT INTO programacion
                    (id_usuario, fecha_programacion, turno, tipo, estado, id_cuadrilla, id_camion,
                     id_responsable_registro, solicitante, motivo, observacion)
                VALUES (?, ?, ?, ?, 'BORRADOR', ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $_SESSION['user_id'],
                $datos['fecha'],
                $datos['turno'],
                $datos['tipo'],
                $datos['idCuadrilla'],
                $datos['idCamion'],
                $datos['idResponsable'],
                $datos['solicitante'],
                $datos['motivo'],
                $datos['observacion'],
            ]);
            $idProg = (int)$db->lastInsertId();

            $stmtVia = $db->prepare("INSERT INTO programacion_via (id_programacion, id_via, orden, hora_programada) VALUES (?, ?, ?, ?)");
            $orden = 0;
            foreach ($datos['vias'] as $idVia => $hora) {
                $stmtVia->execute([$idProg, $idVia, ++$orden, $hora]);
            }

            $db->commit();

            auditLog('programacion', $idProg, 'INSERT', null, [
                'fecha' => $datos['fecha'],
                'turno' => $datos['turno'],
                'tipo' => $datos['tipo'],
                'cuadrilla' => $datos['idCuadrilla'],
                'camion' => $datos['idCamion'],
                'responsable' => $datos['idResponsable'],
                'vias' => array_keys($datos['vias']),
            ]);

            setFlash('success', 'Programación #' . $idProg . ' creada en borrador. Publíquela cuando esté lista.');
            header('Location: ' . BASE_URL . '/modules/programacion/ver.php?id=' . $idProg);
            exit;
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $errores[] = 'No se pudo guardar la programación: ' . $e->getMessage();
        }
    }

    $prog = [
        'fecha_programacion' => $_POST['fecha_programacion'] ?? date('Y-m-d'),
        'turno' => $_POST['turno'] ?? 'MANANA',
        'tipo' => $_POST['tipo'] ?? 'REGULAR',
        'id_cuadrilla' => (int)($_POST['id_cuadrilla'] ?? 0),
        'id_camion' => (int)($_POST['id_camion'] ?? 0),
        'id_responsable_registro' => (int)($_POST['id_responsable_registro'] ?? 0),
        'solicitante' => $_POST['solicitante'] ?? '',
        'motivo' => $_POST['motivo'] ?? '',
        'observacion' => $_POST['observacion'] ?? '',
    ];

    $idsVias = (array)($_POST['id_via'] ?? []);
    $horas = (array)($_POST['hora_programada'] ?? []);
    foreach ($idsVias as $i => $idVia) {
        if ((int)$idVia > 0) {
            $viasProg[] = ['id_via' => (int)$idVia, 'hora_programada' => $horas[$i] ?? ''];
        }
    }
}

$cuadrillas = progCuadrillas($db);
$vias = progVias($db);
$camiones = progCamiones($db);

require_once __DIR__ . '/../../includes/header.php';
?>

<?php if ($corteOrigen): ?>
<div class="mb-6 bg-amber-50 border border-amber-200 text-amber-800 rounded-xl p-4 text-sm">
    <p class="font-semibold"><i class="fa-solid fa-truck-droplet mr-2"></i>Contingencia por corte #<?php echo (int)$corteOrigen['id_corte']; ?></p>
    <p class="mt-1">Motivo: <?php echo sanitize($corteOrigen['motivo'] ?? ''); ?>. Sectores: <?php echo sanitize($corteOrigen['sectores'] ?: 'no especificados'); ?>. Se prellenó una programación extraordinaria (revise fecha/turno/cuadrilla/vías).</p>
</div>
<?php endif; ?>

<div class="mb-8">
    <a href="<?php echo BASE_URL; ?>/modules/programacion/index.php" class="text-sm font-semibold text-blue-600 hover:text-blue-800"><i class="fa-solid fa-arrow-left mr-2"></i>Volver a programación</a>
    <h1 class="text-3xl font-bold text-gray-800 mt-3">Nueva programación</h1>
    <p class="text-gray-500">Programe las vías de una jornada con su cuadrilla, camión y responsable de registro.</p>
</div>

<?php
$modo = 'crear';
$formAction = BASE_URL . '/modules/programacion/crear.php';
$cancelUrl = BASE_URL . '/modules/programacion/index.php';
require __DIR__ . '/_form.php';
?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
