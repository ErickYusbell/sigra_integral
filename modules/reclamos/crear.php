<?php
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['Administrador', 'Operador']);
$db = getDB();

$vias = $db->query("SELECT v.id_via, v.tipo_via, v.nombre_via, s.nombre_sector
                    FROM via v JOIN sector s ON v.id_sector = s.id_sector
                    WHERE v.estado = 'ACTIVO'
                    ORDER BY s.nombre_sector, v.nombre_via")->fetchAll();
$tipos = $db->query("SELECT id_tipo, nombre FROM tipo_reclamo WHERE activo = 1 ORDER BY nombre")->fetchAll();
$ciudadanos = $db->query("SELECT id_ciudadano, dni, nombres, telefono, direccion FROM ciudadano WHERE estado = 'ACTIVO' ORDER BY nombres LIMIT 200")->fetchAll();
$conexiones = $db->query("SELECT c.id_conexion, c.codigo_conexion, c.direccion, ci.nombres AS ciudadano FROM conexion_agua c JOIN ciudadano ci ON ci.id_ciudadano = c.id_ciudadano WHERE c.estado = 'ACTIVO' ORDER BY c.codigo_conexion LIMIT 200")->fetchAll();

$form = [
    'id_via' => 0,
    'id_tipo' => 0,
    'id_ciudadano' => 0,
    'id_conexion' => 0,
    'canal' => 'PRESENCIAL',
    'descripcion' => '',
    'nombre_contacto' => '',
    'telefono_contacto' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['id_via'] = (int)($_POST['id_via'] ?? 0);
    $form['id_tipo'] = (int)($_POST['id_tipo'] ?? 0);
    $form['id_ciudadano'] = (int)($_POST['id_ciudadano'] ?? 0);
    $form['id_conexion'] = (int)($_POST['id_conexion'] ?? 0);
    $form['canal'] = in_array($_POST['canal'] ?? '', ['PRESENCIAL', 'TELEFONO'], true) ? $_POST['canal'] : 'PRESENCIAL';
    $form['descripcion'] = trim($_POST['descripcion'] ?? '');
    $form['nombre_contacto'] = trim($_POST['nombre_contacto'] ?? '');
    $form['telefono_contacto'] = trim($_POST['telefono_contacto'] ?? '');

    if ($form['id_via'] <= 0 || $form['descripcion'] === '') {
        setFlash('danger', 'Vía y descripción son obligatorios.');
    } elseif ($form['id_tipo'] <= 0) {
        setFlash('danger', 'Seleccione el tipo de reclamo.');
    } else {
        try {
            $db->beginTransaction();
            $codigo = generarCodigoSeguimiento($db);
            $stmt = $db->prepare("INSERT INTO reclamo
                (codigo_seguimiento, id_via, id_tipo, id_ciudadano, id_conexion, id_usuario, canal, fecha_reclamo, descripcion,
                 nombre_contacto, telefono_contacto, estado, version)
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?, ?, 'PENDIENTE', 1)");
            $stmt->execute([
                $codigo,
                $form['id_via'],
                $form['id_tipo'],
                $form['id_ciudadano'] > 0 ? $form['id_ciudadano'] : null,
                $form['id_conexion'] > 0 ? $form['id_conexion'] : null,
                $_SESSION['user_id'],
                $form['canal'],
                $form['descripcion'],
                $form['nombre_contacto'] !== '' ? $form['nombre_contacto'] : null,
                $form['telefono_contacto'] !== '' ? $form['telefono_contacto'] : null,
            ]);
            $idReclamo = (int)$db->lastInsertId();
            $db->prepare("INSERT INTO reclamo_estado (id_reclamo, estado, fecha_hora, id_usuario, observacion)
                          VALUES (?, 'PENDIENTE', NOW(), ?, 'Registro interno')")
               ->execute([$idReclamo, $_SESSION['user_id']]);
            $db->commit();

            auditLog('reclamo', $idReclamo, 'INSERT', null, ['codigo' => $codigo, 'canal' => $form['canal']]);
            setFlash('success', 'Reclamo registrado con código de seguimiento ' . codigoSeguimientoFormatear($codigo) . '.');
            header('Location: ' . BASE_URL . '/modules/reclamos/index.php');
            exit;
        } catch (Throwable $e) {
            if ($db->inTransaction()) { $db->rollBack(); }
            setFlash('danger', 'Error al registrar: ' . $e->getMessage());
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Nuevo Reclamo</h1>
        <p class="text-gray-500">Registre un reclamo recibido por teléfono o en oficina y entregue su código de seguimiento.</p>
    </div>
    <a href="<?php echo BASE_URL; ?>/modules/reclamos/index.php" class="bg-gray-100 hover:bg-gray-200 text-gray-600 px-4 py-2 rounded-lg font-bold text-sm flex items-center self-start md:self-auto">
        <i class="fa-solid fa-arrow-left mr-2"></i> Volver al listado
    </a>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50">
        <h2 class="font-bold text-gray-700 flex items-center">
            <i class="fa-solid fa-comment-dots mr-2 text-blue-600"></i> Datos del reclamo
        </h2>
    </div>

    <form method="POST">
        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="md:col-span-2">
                <label for="id_via" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Vía donde se presenta el reclamo *</label>
                <select id="id_via" name="id_via" required class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                    <option value="">Seleccione una vía</option>
                    <?php foreach ($vias as $v): ?>
                    <option value="<?php echo (int)$v['id_via']; ?>" <?php echo $form['id_via'] === (int)$v['id_via'] ? 'selected' : ''; ?>>
                        <?php echo sanitize($v['nombre_sector'] . ' - ' . $v['tipo_via'] . ' ' . $v['nombre_via']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="id_tipo" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Tipo de reclamo *</label>
                <select id="id_tipo" name="id_tipo" required class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                    <option value="">Seleccione el tipo</option>
                    <?php foreach ($tipos as $t): ?>
                    <option value="<?php echo (int)$t['id_tipo']; ?>" <?php echo $form['id_tipo'] === (int)$t['id_tipo'] ? 'selected' : ''; ?>><?php echo sanitize($t['nombre']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="canal" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Canal de recepción *</label>
                <select id="canal" name="canal" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                    <option value="PRESENCIAL" <?php echo $form['canal'] === 'PRESENCIAL' ? 'selected' : ''; ?>>Presencial (oficina)</option>
                    <option value="TELEFONO" <?php echo $form['canal'] === 'TELEFONO' ? 'selected' : ''; ?>>Teléfono</option>
                </select>
            </div>
            <div class="md:col-span-2">
                <label for="descripcion" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Descripción del reclamo *</label>
                <textarea id="descripcion" name="descripcion" rows="4" required maxlength="2000" placeholder="Describa el problema reportado por el vecino"
                          class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5 resize-y"><?php echo sanitize($form['descripcion']); ?></textarea>
            </div>

            <!-- Vinculación ciudadano / conexión de agua -->
            <div class="md:col-span-2">
                <label for="id_ciudadano" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Ciudadano (opcional)</label>
                <select id="id_ciudadano" name="id_ciudadano" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                    <option value="">Sin ciudadano</option>
                    <?php foreach ($ciudadanos as $c): ?>
                    <option value="<?php echo (int)$c['id_ciudadano']; ?>" <?php echo $form['id_ciudadano'] === (int)$c['id_ciudadano'] ? 'selected' : ''; ?>>
                        <?php echo sanitize($c['nombres'] . ' - DNI ' . $c['dni']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <p class="mt-1 text-xs text-gray-400">Vincular a un ciudadano registrado en el padrón.</p>
            </div>
            <div>
                <label for="id_conexion" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Conexión de agua (opcional)</label>
                <select id="id_conexion" name="id_conexion" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                    <option value="">Sin conexión</option>
                    <?php foreach ($conexiones as $cx): ?>
                    <option value="<?php echo (int)$cx['id_conexion']; ?>" <?php echo $form['id_conexion'] === (int)$cx['id_conexion'] ? 'selected' : ''; ?>>
                        <?php echo sanitize($cx['codigo_conexion'] . ' - ' . $cx['direccion'] . ' (' . $cx['ciudadano'] . ')'); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <p class="mt-1 text-xs text-gray-400">Vincular a una conexión de agua existente.</p>
            </div>
            <div>
                <label for="nombre_contacto" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Nombre de contacto (opcional)</label>
                <input type="text" id="nombre_contacto" name="nombre_contacto" maxlength="120" value="<?php echo sanitize($form['nombre_contacto']); ?>"
                       class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
            </div>
            <div>
                <label for="telefono_contacto" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Teléfono de contacto (opcional)</label>
                <input type="tel" id="telefono_contacto" name="telefono_contacto" maxlength="20" value="<?php echo sanitize($form['telefono_contacto']); ?>"
                       class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                <p class="mt-2 text-xs text-gray-400"><i class="fa-solid fa-circle-info mr-1"></i> Solo para comunicar el resultado. El código de seguimiento se genera automáticamente.</p>
            </div>
        </div>

        <div class="px-6 py-4 bg-gray-50/50 border-t border-gray-100 flex justify-end gap-3">
            <a href="<?php echo BASE_URL; ?>/modules/reclamos/index.php" class="bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-bold py-2.5 px-6 rounded-lg">Cancelar</a>
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2.5 px-6 rounded-lg shadow-sm">
                <i class="fa-solid fa-floppy-disk mr-2"></i> Registrar reclamo
            </button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
