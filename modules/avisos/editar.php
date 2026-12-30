<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Administrador', 'Operador']);
$db = getDB();

$id = (int)($_GET['id'] ?? $_POST['id_aviso'] ?? 0);
$aviso = [
    'id_sector' => 0,
    'texto' => '',
    'motivo' => '',
    'fecha_publicacion' => date('Y-m-d H:i:s'),
    'vigente_hasta' => '',
    'estado' => 'ACTIVO',
];
$esEdicion = false;

if ($id > 0) {
    $stmt = $db->prepare("SELECT * FROM aviso WHERE id_aviso = ?");
    $stmt->execute([$id]);
    $fila = $stmt->fetch();
    if (!$fila) {
        setFlash('danger', 'Aviso no encontrado.');
        header('Location: ' . BASE_URL . '/modules/avisos/index.php');
        exit;
    }
    $aviso = $fila;
    $esEdicion = true;
}

$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idSector = (int)($_POST['id_sector'] ?? 0);
    $texto = trim((string)($_POST['texto'] ?? ''));
    $motivo = trim((string)($_POST['motivo'] ?? ''));
    $fechaPublicacionRaw = trim((string)($_POST['fecha_publicacion'] ?? ''));
    $vigenteHasta = trim((string)($_POST['vigente_hasta'] ?? ''));
    $estado = $_POST['estado'] ?? 'ACTIVO';

    $fechaPublicacion = $fechaPublicacionRaw;
    if ($fechaPublicacionRaw !== '') {
        $dt = DateTime::createFromFormat('Y-m-d\TH:i', $fechaPublicacionRaw)
            ?: DateTime::createFromFormat('Y-m-d H:i:s', $fechaPublicacionRaw)
            ?: DateTime::createFromFormat('Y-m-d H:i', $fechaPublicacionRaw);
        if (!$dt) {
            $errores[] = 'La fecha de publicación no es válida.';
        } else {
            $fechaPublicacion = $dt->format('Y-m-d H:i:s');
        }
    } else {
        $errores[] = 'Indique la fecha de publicación.';
    }

    $textoLen = mb_strlen($texto);
    if ($textoLen < 10) {
        $errores[] = 'El comunicado debe tener al menos 10 caracteres.';
    } elseif ($textoLen > 2000) {
        $errores[] = 'El comunicado no debe superar los 2000 caracteres.';
    }
    if (mb_strlen($motivo) > 120) {
        $errores[] = 'El motivo no debe superar los 120 caracteres.';
    }
    if ($vigenteHasta !== '') {
        $dtVig = DateTime::createFromFormat('Y-m-d', $vigenteHasta);
        if (!$dtVig) {
            $errores[] = 'La fecha de vigencia no es válida.';
        } elseif (!empty($fechaPublicacion) && $vigenteHasta < substr($fechaPublicacion, 0, 10)) {
            $errores[] = 'La vigencia no puede terminar antes de la publicación.';
        }
    }
    if (!in_array($estado, ['ACTIVO', 'INACTIVO'], true)) {
        $errores[] = 'El estado seleccionado no es válido.';
    }
    if ($idSector > 0) {
        $stmt = $db->prepare("SELECT COUNT(*) FROM sector WHERE id_sector = ?");
        $stmt->execute([$idSector]);
        if ((int)$stmt->fetchColumn() === 0) {
            $errores[] = 'El sector seleccionado no existe.';
        }
    }

    if (!$errores) {
        $params = [
            $idSector > 0 ? $idSector : null,
            mb_substr($texto, 0, 2000),
            $motivo !== '' ? mb_substr($motivo, 0, 120) : null,
            $fechaPublicacion,
            $vigenteHasta !== '' ? $vigenteHasta : null,
            $estado,
            $_SESSION['user_id'] ?? null,
        ];
        if ($esEdicion) {
            $stmt = $db->prepare("UPDATE aviso SET id_sector = ?, texto = ?, motivo = ?, fecha_publicacion = ?, vigente_hasta = ?, estado = ? WHERE id_aviso = ?");
            $stmt->execute([$params[0], $params[1], $params[2], $params[3], $params[4], $params[5], $id]);
            auditLog('aviso', $id, 'UPDATE', $aviso, [
                'id_sector' => $params[0], 'texto' => $params[1], 'motivo' => $params[2],
                'fecha_publicacion' => $params[3], 'vigente_hasta' => $params[4], 'estado' => $params[5],
            ]);
            setFlash('success', 'Aviso actualizado.');
        } else {
            $stmt = $db->prepare("INSERT INTO aviso (id_sector, texto, motivo, fecha_publicacion, vigente_hasta, estado, id_usuario) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute($params);
            $nuevoId = (int)$db->lastInsertId();
            auditLog('aviso', $nuevoId, 'INSERT', null, [
                'id_sector' => $params[0], 'texto' => $params[1], 'motivo' => $params[2],
                'fecha_publicacion' => $params[3], 'vigente_hasta' => $params[4], 'estado' => $params[5],
            ]);
            setFlash('success', 'Aviso publicado en el portal ciudadano.');
        }
        header('Location: ' . BASE_URL . '/modules/avisos/index.php');
        exit;
    }

    $aviso = [
        'id_sector' => $idSector,
        'texto' => $texto,
        'motivo' => $motivo,
        'fecha_publicacion' => $fechaPublicacion,
        'vigente_hasta' => $vigenteHasta,
        'estado' => $estado,
    ];
}

require_once __DIR__ . '/../../includes/header.php';

$sectores = $db->query("SELECT id_sector, nombre_sector FROM sector WHERE estado = 'ACTIVO' ORDER BY nombre_sector")->fetchAll();
$fechaInput = $aviso['fecha_publicacion'] ? date('Y-m-d\TH:i', strtotime($aviso['fecha_publicacion'])) : date('Y-m-d\TH:i');
?>

<div class="mb-8">
    <a href="<?php echo BASE_URL; ?>/modules/avisos/index.php" class="text-sm text-gray-500 hover:text-blue-600"><i class="fa-solid fa-arrow-left mr-1"></i> Volver a avisos</a>
    <h1 class="text-3xl font-bold text-gray-800 mt-2"><?php echo $esEdicion ? 'Editar Aviso' : 'Nuevo Aviso'; ?></h1>
    <p class="text-gray-500">Comunicado público sobre el servicio de reparto de agua potable.</p>
</div>

<?php if ($errores): ?>
<div class="mb-6 p-4 rounded-lg bg-red-50 border border-red-200 text-red-800">
    <p class="font-semibold mb-2"><i class="fa-solid fa-triangle-exclamation mr-2"></i>Corrija lo siguiente:</p>
    <ul class="list-disc list-inside text-sm space-y-1">
        <?php foreach ($errores as $e): ?><li><?php echo sanitize($e); ?></li><?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<form method="POST" class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 max-w-3xl">
    <input type="hidden" name="id_aviso" value="<?php echo $id; ?>">

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div>
            <label for="id_sector" class="block text-sm font-semibold text-gray-700 mb-1">Alcance</label>
            <select name="id_sector" id="id_sector" class="w-full bg-gray-50 border border-gray-200 rounded-lg p-2.5 text-sm">
                <option value="0">Todos los sectores (aviso general)</option>
                <?php foreach ($sectores as $s): ?>
                <option value="<?php echo (int)$s['id_sector']; ?>" <?php echo (int)$aviso['id_sector'] === (int)$s['id_sector'] ? 'selected' : ''; ?>><?php echo sanitize($s['nombre_sector']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="motivo" class="block text-sm font-semibold text-gray-700 mb-1">Motivo</label>
            <input type="text" name="motivo" id="motivo" list="motivos" maxlength="120" value="<?php echo sanitize($aviso['motivo'] ?? ''); ?>" class="w-full bg-gray-50 border border-gray-200 rounded-lg p-2.5 text-sm" placeholder="Cambio de horario, suspensión...">
            <datalist id="motivos">
                <option value="Cambio de horario"></option>
                <option value="Suspensión temporal"></option>
                <option value="Cancelación de programación"></option>
                <option value="Mantenimiento de camión"></option>
                <option value="Falta de agua en punto de carga"></option>
                <option value="Emergencia"></option>
            </datalist>
        </div>
        <div>
            <label for="fecha_publicacion" class="block text-sm font-semibold text-gray-700 mb-1">Fecha y hora de publicación</label>
            <input type="datetime-local" name="fecha_publicacion" id="fecha_publicacion" required value="<?php echo sanitize($fechaInput); ?>" class="w-full bg-gray-50 border border-gray-200 rounded-lg p-2.5 text-sm">
            <p class="text-xs text-gray-400 mt-1">Si indica una fecha futura, el aviso se mostrará recién desde ese momento.</p>
        </div>
        <div>
            <label for="vigente_hasta" class="block text-sm font-semibold text-gray-700 mb-1">Vigente hasta</label>
            <input type="date" name="vigente_hasta" id="vigente_hasta" value="<?php echo sanitize($aviso['vigente_hasta'] ?? ''); ?>" class="w-full bg-gray-50 border border-gray-200 rounded-lg p-2.5 text-sm">
            <p class="text-xs text-gray-400 mt-1">Opcional. Sin fecha, el aviso queda vigente hasta desactivarlo.</p>
        </div>
    </div>

    <div class="mt-5">
        <label for="texto" class="block text-sm font-semibold text-gray-700 mb-1">Comunicado</label>
        <textarea name="texto" id="texto" rows="6" required minlength="10" maxlength="2000" class="w-full bg-gray-50 border border-gray-200 rounded-lg p-3 text-sm" placeholder="Ej.: Se informa a los vecinos de la Av. principal que el reparto del turno tarde se adelanta a las 14:00 por mantenimiento del camión."><?php echo sanitize($aviso['texto']); ?></textarea>
        <p class="text-xs text-gray-400 mt-1">Entre 10 y 2000 caracteres. No incluyan datos personales de terceros.</p>
    </div>

    <div class="mt-5">
        <label for="estado" class="block text-sm font-semibold text-gray-700 mb-1">Estado</label>
        <select name="estado" id="estado" class="w-full md:w-1/2 bg-gray-50 border border-gray-200 rounded-lg p-2.5 text-sm">
            <option value="ACTIVO" <?php echo $aviso['estado'] === 'ACTIVO' ? 'selected' : ''; ?>>Activo (visible en el portal)</option>
            <option value="INACTIVO" <?php echo $aviso['estado'] === 'INACTIVO' ? 'selected' : ''; ?>>Inactivo (oculto)</option>
        </select>
    </div>

    <div class="mt-8 flex items-center gap-3">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-lg font-bold text-sm transition-colors shadow-sm">
            <i class="fa-solid fa-floppy-disk mr-2"></i> <?php echo $esEdicion ? 'Guardar cambios' : 'Publicar aviso'; ?>
        </button>
        <a href="<?php echo BASE_URL; ?>/modules/avisos/index.php" class="text-sm text-gray-500 hover:text-gray-700">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
