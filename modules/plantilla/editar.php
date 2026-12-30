<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Administrador', 'Operador']);
require_once __DIR__ . '/../programacion/_datos.php';

$db = getDB();
$id = (int)($_GET['id'] ?? $_POST['id_plantilla'] ?? 0);
$fila = [
    'id_via' => 0,
    'dia_semana' => 1,
    'turno' => 'MANANA',
    'hora' => '08:00:00',
    'id_cuadrilla' => 0,
    'activo' => 1,
];
$errores = [];

if ($id > 0) {
    $stmt = $db->prepare("SELECT * FROM plantilla_via WHERE id_plantilla = ?");
    $stmt->execute([$id]);
    $existente = $stmt->fetch();
    if (!$existente) {
        setFlash('danger', 'Fila de plantilla no encontrada.');
        header('Location: ' . BASE_URL . '/modules/plantilla/index.php');
        exit;
    }
    $fila = $existente;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fila = [
        'id_via' => (int)($_POST['id_via'] ?? 0),
        'dia_semana' => (int)($_POST['dia_semana'] ?? 0),
        'turno' => $_POST['turno'] ?? '',
        'hora' => trim((string)($_POST['hora'] ?? '')),
        'id_cuadrilla' => (int)($_POST['id_cuadrilla'] ?? 0),
        'activo' => isset($_POST['activo']) ? 1 : 0,
    ];

    if ($fila['id_via'] <= 0) {
        $errores[] = 'Seleccione una vía.';
    }
    if ($fila['dia_semana'] < 1 || $fila['dia_semana'] > 7) {
        $errores[] = 'Seleccione un día de la semana.';
    }
    if (!in_array($fila['turno'], ['MANANA', 'TARDE'], true)) {
        $errores[] = 'Seleccione un turno válido.';
    }
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $fila['hora'])) {
        $errores[] = 'Indique una hora válida.';
    }
    if ($fila['id_cuadrilla'] <= 0) {
        $errores[] = 'Seleccione la cuadrilla habitual.';
    }

    if (!$errores) {
        $stmt = $db->prepare("
            SELECT COUNT(*) FROM plantilla_via
            WHERE id_via = ? AND dia_semana = ? AND turno = ? AND id_plantilla <> ?
        ");
        $stmt->execute([$fila['id_via'], $fila['dia_semana'], $fila['turno'], $id]);
        if ((int)$stmt->fetchColumn() > 0) {
            $errores[] = 'Esa vía ya tiene una fila para el mismo día y turno.';
        }
    }

    if (!$errores) {
        $hora = strlen($fila['hora']) === 5 ? $fila['hora'] . ':00' : $fila['hora'];
        if ($id > 0) {
            $stmt = $db->prepare("
                UPDATE plantilla_via
                   SET id_via = ?, dia_semana = ?, turno = ?, hora = ?, id_cuadrilla = ?, activo = ?
                 WHERE id_plantilla = ?
            ");
            $stmt->execute([$fila['id_via'], $fila['dia_semana'], $fila['turno'], $hora, $fila['id_cuadrilla'], $fila['activo'], $id]);
            auditLog('plantilla_via', $id, 'UPDATE', $existente, [
                'id_via' => $fila['id_via'],
                'dia_semana' => $fila['dia_semana'],
                'turno' => $fila['turno'],
                'hora' => $hora,
                'id_cuadrilla' => $fila['id_cuadrilla'],
                'activo' => $fila['activo'],
            ]);
            setFlash('success', 'Fila de plantilla actualizada.');
        } else {
            $stmt = $db->prepare("INSERT INTO plantilla_via (id_via, dia_semana, turno, hora, id_cuadrilla, activo) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$fila['id_via'], $fila['dia_semana'], $fila['turno'], $hora, $fila['id_cuadrilla'], $fila['activo']]);
            $nuevoId = (int)$db->lastInsertId();
            auditLog('plantilla_via', $nuevoId, 'INSERT', null, [
                'id_via' => $fila['id_via'],
                'dia_semana' => $fila['dia_semana'],
                'turno' => $fila['turno'],
                'hora' => $hora,
                'id_cuadrilla' => $fila['id_cuadrilla'],
            ]);
            setFlash('success', 'Fila de plantilla agregada.');
        }
        header('Location: ' . BASE_URL . '/modules/plantilla/index.php');
        exit;
    }
}

$vias = progVias($db);
$cuadrillas = progCuadrillas($db);
$días = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-8">
    <a href="<?php echo BASE_URL; ?>/modules/plantilla/index.php" class="text-sm font-semibold text-blue-600 hover:text-blue-800"><i class="fa-solid fa-arrow-left mr-2"></i>Volver a la plantilla</a>
    <h1 class="text-3xl font-bold text-gray-800 mt-3"><?php echo $id > 0 ? 'Editar fila de plantilla' : 'Nueva fila de plantilla'; ?></h1>
    <p class="text-gray-500">Defina el día, turno, hora y cuadrilla habitual de una vía.</p>
</div>

<?php if ($errores): ?>
<div class="mb-6 bg-red-50 border border-red-200 text-red-700 rounded-xl p-4 text-sm">
    <ul class="list-disc list-inside space-y-1">
        <?php foreach ($errores as $e): ?><li><?php echo sanitize($e); ?></li><?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50">
        <h2 class="font-bold text-gray-700"><i class="fa-solid fa-calendar-week mr-2 text-blue-600"></i>Datos de la fila</h2>
    </div>
    <form method="POST" class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="md:col-span-2">
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Vía *</label>
            <select name="id_via" required class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                <?php echo progOpcionesVias($vias, (int)$fila['id_via']); ?>
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Día de la semana *</label>
            <select name="dia_semana" required class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                <?php foreach ($días as $num => $nombre): ?>
                <option value="<?php echo $num; ?>" <?php echo (int)$fila['dia_semana'] === $num ? 'selected' : ''; ?>><?php echo $nombre; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Turno *</label>
            <select name="turno" required class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                <option value="MANANA" <?php echo $fila['turno'] === 'MANANA' ? 'selected' : ''; ?>>Mañana</option>
                <option value="TARDE" <?php echo $fila['turno'] === 'TARDE' ? 'selected' : ''; ?>>Tarde</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Hora programada *</label>
            <input type="time" name="hora" required value="<?php echo substr($fila['hora'], 0, 5); ?>"
                   class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Cuadrilla habitual *</label>
            <select name="id_cuadrilla" required class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                <option value="">Seleccione</option>
                <?php foreach ($cuadrillas as $c): ?>
                <option value="<?php echo (int)$c['id_cuadrilla']; ?>" <?php echo (int)$fila['id_cuadrilla'] === (int)$c['id_cuadrilla'] ? 'selected' : ''; ?>>
                    <?php echo sanitize($c['nombre'] . ($c['placa'] ? ' · ' . $c['placa'] : '')); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="md:col-span-2 flex items-center gap-2">
            <input type="checkbox" name="activo" id="activo" <?php echo (int)$fila['activo'] === 1 ? 'checked' : ''; ?> class="h-4 w-4 text-blue-600 rounded">
            <label for="activo" class="text-sm text-gray-700">Fila activa (se usa al generar programaciones)</label>
        </div>
        <div class="md:col-span-2 flex justify-end gap-3">
            <a href="<?php echo BASE_URL; ?>/modules/plantilla/index.php" class="bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-bold py-2.5 px-6 rounded-lg">Cancelar</a>
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2.5 px-6 rounded-lg shadow-sm">
                <i class="fa-solid fa-floppy-disk mr-2"></i>Guardar
            </button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
