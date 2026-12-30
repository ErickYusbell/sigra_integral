<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Operador', 'Campo']);
require_once __DIR__ . '/_datos.php';

$db = getDB();
$alcance = viajeAlcance($db);
$errores = [];

$idProg = (int)($_GET['id_programacion'] ?? $_POST['id_programacion'] ?? 0);

$programaciones = [];
if ($alcance === null) {
    $programaciones = $db->query("
        SELECT p.id_programacion, p.fecha_programacion, p.turno, c.nombre AS cuadrilla, ca.placa,
               (SELECT COUNT(*) FROM viaje v WHERE v.id_programacion = p.id_programacion AND v.estado = 'EN_CURSO') AS abiertos
        FROM programacion p
        LEFT JOIN cuadrilla c ON c.id_cuadrilla = p.id_cuadrilla
        LEFT JOIN camion ca ON ca.id_camion = p.id_camion
        WHERE p.estado IN ('PUBLICADA','EN_EJECUCION')
          AND p.fecha_programacion >= CURDATE() - INTERVAL 1 DAY
        ORDER BY p.fecha_programacion, p.turno
    ")->fetchAll();
} elseif ($alcance) {
    $marcadores = implode(',', array_fill(0, count($alcance), '?'));
    $stmt = $db->prepare("
        SELECT p.id_programacion, p.fecha_programacion, p.turno, c.nombre AS cuadrilla, ca.placa,
               (SELECT COUNT(*) FROM viaje v WHERE v.id_programacion = p.id_programacion AND v.estado = 'EN_CURSO') AS abiertos
        FROM programacion p
        LEFT JOIN cuadrilla c ON c.id_cuadrilla = p.id_cuadrilla
        LEFT JOIN camion ca ON ca.id_camion = p.id_camion
        WHERE p.estado IN ('PUBLICADA','EN_EJECUCION')
          AND p.fecha_programacion >= CURDATE() - INTERVAL 1 DAY
          AND p.id_cuadrilla IN ($marcadores)
        ORDER BY p.fecha_programacion, p.turno
    ");
    $stmt->execute($alcance);
    $programaciones = $stmt->fetchAll();
}

$prog = null;
if ($idProg > 0) {
    $stmt = $db->prepare("
        SELECT p.*, c.nombre AS cuadrilla_nombre, ca.placa, ca.capacidad_litros
        FROM programacion p
        LEFT JOIN cuadrilla c ON c.id_cuadrilla = p.id_cuadrilla
        LEFT JOIN camion ca ON ca.id_camion = p.id_camion
        WHERE p.id_programacion = ?
    ");
    $stmt->execute([$idProg]);
    $prog = $stmt->fetch();

    if (!$prog) {
        setFlash('danger', 'Programación no encontrada.');
        header('Location: ' . BASE_URL . '/modules/viajes/index.php');
        exit;
    }
    if ($alcance !== null && !viajeAlcanceValida($alcance, $prog)) {
        setFlash('danger', 'No tiene acceso a la jornada de otra cuadrilla.');
        header('Location: ' . BASE_URL . '/modules/viajes/index.php');
        exit;
    }
    if (!in_array($prog['estado'], ['PUBLICADA', 'EN_EJECUCION'], true)) {
        setFlash('danger', 'Solo se registra carga en una programación publicada o en ejecución (RN-01).');
        header('Location: ' . BASE_URL . '/modules/programacion/ver.php?id=' . $idProg);
        exit;
    }
}

$puntosCarga = $db->query("SELECT id_punto_carga, nombre FROM punto_carga WHERE estado = 'DISPONIBLE' ORDER BY nombre")->fetchAll();

$volumenPost = $_POST['volumen_cargado'] ?? '';
$puntoPost = (int)($_POST['id_punto_carga'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $volumen = (float)str_replace(',', '.', (string)$volumenPost);

    if (!$prog) {
        $errores[] = 'Seleccione la programación de la jornada.';
    }
    if ($puntoPost === 0) {
        $errores[] = 'Seleccione el punto de carga.';
    } else {
        $stmt = $db->prepare("SELECT estado FROM punto_carga WHERE id_punto_carga = ?");
        $stmt->execute([$puntoPost]);
        $estadoPunto = $stmt->fetchColumn();
        if ($estadoPunto === false) {
            $errores[] = 'El punto de carga no existe.';
        } elseif ($estadoPunto !== 'DISPONIBLE') {
            $errores[] = 'El punto de carga no tiene agua disponible (RN-28).';
        }
    }
    if ($volumen <= 0) {
        $errores[] = 'Indique el volumen cargado en litros.';
    } elseif ($prog && $volumen > (float)$prog['capacidad_litros']) {
        $errores[] = 'El volumen cargado (' . number_format($volumen, 0) . ' L) supera la capacidad del camión ('
                   . number_format((float)$prog['capacidad_litros'], 0) . ' L) (RN-26).';
    }

    if (!$errores && $prog) {
        try {
            $db->beginTransaction();

            $stmt = $db->prepare("SELECT estado FROM programacion WHERE id_programacion = ? FOR UPDATE");
            $stmt->execute([$idProg]);
            $estadoActual = $stmt->fetchColumn();
            if (!in_array($estadoActual, ['PUBLICADA', 'EN_EJECUCION'], true)) {
                throw new RuntimeException('La programación ya no admite nuevos viajes.');
            }

            $stmt = $db->prepare("SELECT id_viaje FROM viaje WHERE id_programacion = ? AND estado = 'EN_CURSO' LIMIT 1");
            $stmt->execute([$idProg]);
            if ($stmt->fetchColumn()) {
                throw new RuntimeException('Ya hay un viaje en curso. Ciérrelo o recargue antes de abrir otro (RN-12).');
            }

            $stmt = $db->prepare("
                INSERT INTO viaje (id_programacion, id_punto_carga, hora_carga, volumen_cargado, estado, registrado_por)
                VALUES (?, ?, NOW(), ?, 'EN_CURSO', ?)
            ");
            $stmt->execute([$idProg, $puntoPost, $volumen, $_SESSION['user_id']]);
            $idViaje = (int)$db->lastInsertId();

            viajeActivarProgramacion($db, $idProg);
            $db->commit();

            auditLog('viaje', $idViaje, 'INSERT', null, [
                'id_programacion' => $idProg,
                'id_punto_carga' => $puntoPost,
                'volumen_cargado' => $volumen,
            ]);

            setFlash('success', 'Carga registrada. Viaje #' . $idViaje . ' en curso.');
            header('Location: ' . BASE_URL . '/modules/viajes/operar.php?id_programacion=' . $idProg);
            exit;
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $errores[] = $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-8">
    <a href="<?php echo BASE_URL; ?>/modules/viajes/index.php" class="text-sm font-semibold text-blue-600 hover:text-blue-800"><i class="fa-solid fa-arrow-left mr-2"></i>Volver a viajes</a>
    <h1 class="text-3xl font-bold text-gray-800 mt-3">Registrar carga de cisterna</h1>
    <p class="text-gray-500">Cada carga abre un viaje dentro de la jornada programada (RN-12).</p>
</div>

<?php if ($errores): ?>
<div class="mb-6 bg-red-50 border border-red-200 text-red-800 rounded-xl p-4 text-sm">
    <p class="font-semibold mb-1"><i class="fa-solid fa-triangle-exclamation mr-2"></i>No se registró la carga</p>
    <ul class="list-disc list-inside space-y-1">
        <?php foreach ($errores as $e): ?><li><?php echo sanitize($e); ?></li><?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<?php if ($alcance !== null && !$alcance): ?>
<div class="bg-amber-50 border border-amber-200 text-amber-800 rounded-xl p-5 text-sm">
    <p class="font-semibold"><i class="fa-solid fa-user-slash mr-2"></i>Su usuario no está vinculado a una cuadrilla</p>
    <p class="mt-1">Pida al Administrador que asocie su cuenta con su ficha de personal de campo.</p>
</div>
<?php elseif ($puntosCarga === []): ?>
<div class="bg-amber-50 border border-amber-200 text-amber-800 rounded-xl p-5 text-sm">
    <p class="font-semibold"><i class="fa-solid fa-faucet mr-2"></i>No hay puntos de carga disponibles</p>
    <p class="mt-1">El Operador debe habilitar un punto de carga con agua antes de registrar viajes (RN-28).</p>
</div>
<?php else: ?>

<?php if (!$prog): ?>
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-6">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50">
        <h2 class="font-bold text-gray-700"><i class="fa-solid fa-list-check mr-2 text-blue-600"></i>Jornadas disponibles</h2>
    </div>
    <?php if ($programaciones): ?>
    <div class="divide-y divide-gray-100">
        <?php foreach ($programaciones as $p): ?>
        <div class="px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <p class="font-semibold text-gray-800"><?php echo formatDate($p['fecha_programacion']); ?> · <?php echo shiftLabel($p['turno']); ?></p>
                <p class="text-sm text-gray-500"><?php echo sanitize($p['cuadrilla'] ?? 'Sin cuadrilla'); ?> · <?php echo sanitize($p['placa'] ?? 'Sin camión'); ?></p>
            </div>
            <div class="flex items-center gap-3">
                <?php if ((int)$p['abiertos'] > 0): ?>
                <span class="text-xs font-semibold bg-amber-100 text-amber-700 px-2 py-1 rounded-full">Viaje en curso</span>
                <?php endif; ?>
                <a href="?id_programacion=<?php echo (int)$p['id_programacion']; ?>" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2 px-4 rounded-lg">Seleccionar</a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <p class="p-6 text-sm text-gray-500">No hay jornadas publicadas o en ejecución para registrar carga.</p>
    <?php endif; ?>
</div>
<?php else: ?>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50">
        <h2 class="font-bold text-gray-700">Jornada #<?php echo (int)$prog['id_programacion']; ?></h2>
        <p class="text-sm text-gray-500 mt-1">
            <?php echo formatDate($prog['fecha_programacion']); ?> · <?php echo shiftLabel($prog['turno']); ?>
            · <?php echo sanitize($prog['cuadrilla_nombre'] ?? 'Sin cuadrilla'); ?>
            · <?php echo sanitize($prog['placa'] ?? 'Sin camión'); ?>
            · Capacidad <?php echo number_format((float)$prog['capacidad_litros'], 0); ?> L
        </p>
    </div>
    <form method="POST" class="p-6">
        <input type="hidden" name="id_programacion" value="<?php echo (int)$idProg; ?>">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Punto de carga *</label>
                <select name="id_punto_carga" required class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                    <option value="">Seleccione</option>
                    <?php foreach ($puntosCarga as $pc): ?>
                    <option value="<?php echo (int)$pc['id_punto_carga']; ?>" <?php echo $puntoPost === (int)$pc['id_punto_carga'] ? 'selected' : ''; ?>>
                        <?php echo sanitize($pc['nombre']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Volumen cargado (L) *</label>
                <input type="number" name="volumen_cargado" step="0.01" min="0.01" max="<?php echo (float)$prog['capacidad_litros']; ?>"
                       value="<?php echo sanitize((string)$volumenPost); ?>" required
                       class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                <p class="mt-1 text-[11px] text-gray-400">No puede superar la capacidad del camión (RN-26).</p>
            </div>
        </div>
        <p class="mt-4 text-xs text-gray-400"><i class="fa-solid fa-clock mr-1"></i>La hora de carga la registra el servidor (America/Lima).</p>
        <div class="mt-6 flex justify-end gap-3">
            <a href="<?php echo BASE_URL; ?>/modules/viajes/crear.php" class="bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-bold py-2.5 px-5 rounded-lg">Cambiar jornada</a>
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2.5 px-6 rounded-lg shadow-sm">
                <i class="fa-solid fa-droplet mr-2"></i> Registrar carga
            </button>
        </div>
    </form>
</div>
<?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
