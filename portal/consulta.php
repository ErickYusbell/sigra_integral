<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
$db = getDB();

$vias = $db->query("
    SELECT v.id_via, v.tipo_via, v.nombre_via, s.nombre_sector
    FROM via v JOIN sector s ON v.id_sector = s.id_sector
    WHERE v.estado = 'ACTIVO'
    ORDER BY s.nombre_sector, v.nombre_via
")->fetchAll();
$tipos = $db->query("SELECT id_tipo, nombre FROM tipo_reclamo WHERE activo = 1 ORDER BY nombre")->fetchAll();

$esperaMinima = (int)param('portal_espera_minima_seg', 3);
$maxReclamos = (int)param('portal_reclamos_por_10min', 3);
$token = portalFormularioToken();

$idViaSeleccionada = (int)($_GET['id_via'] ?? $_POST['id_via'] ?? 0);
$idTipoSeleccionado = (int)($_POST['id_tipo'] ?? 0);
$descripcion = trim($_POST['descripcion'] ?? '');
$telefono = trim($_POST['telefono'] ?? '');

$codigoGenerado = null;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $honeypot = trim($_POST['sitio_web'] ?? '');
    $tokenPost = $_POST['form_token'] ?? '';

    if ($honeypot !== '') {
        $error = 'No pudimos procesar el formulario. Intente nuevamente.';
    } elseif (!portalFormularioValido($tokenPost, $esperaMinima)) {
        $error = 'El formulario expiró o se envió demasiado rápido. Recargue la página e intente otra vez.';
    } elseif (!portalPermitir($db, 'RECLAMO', $maxReclamos, 600)) {
        $error = 'Se registraron demasiados reclamos desde su conexión. Espere unos minutos e intente nuevamente.';
    } elseif ($idViaSeleccionada <= 0 || $idTipoSeleccionado <= 0 || mb_strlen($descripcion) < 5) {
        $error = 'Seleccione la vía, el tipo de reclamo y escriba una descripción de al menos 5 caracteres.';
    } elseif (mb_strlen($descripcion) > 2000 || mb_strlen($telefono) > 20) {
        $error = 'La descripción o el teléfono exceden la longitud permitida.';
    } else {
        try {
            $stmt = $db->prepare("SELECT 1 FROM via WHERE id_via = ? AND estado = 'ACTIVO'");
            $stmt->execute([$idViaSeleccionada]);
            $viaValida = (bool)$stmt->fetchColumn();

            $stmt = $db->prepare("SELECT 1 FROM tipo_reclamo WHERE id_tipo = ? AND activo = 1");
            $stmt->execute([$idTipoSeleccionado]);
            $tipoValido = (bool)$stmt->fetchColumn();

            if (!$viaValida || !$tipoValido) {
                $error = 'La vía o el tipo de reclamo seleccionado no es válido.';
            } else {
                $db->beginTransaction();
                $codigo = generarCodigoSeguimiento($db);
                $stmt = $db->prepare("INSERT INTO reclamo
                    (codigo_seguimiento, id_via, id_tipo, id_usuario, canal, fecha_reclamo, descripcion,
                     telefono_contacto, estado, version)
                    VALUES (?, ?, ?, NULL, 'PORTAL', NOW(), ?, ?, 'PENDIENTE', 1)");
                $stmt->execute([
                    $codigo,
                    $idViaSeleccionada,
                    $idTipoSeleccionado,
                    $descripcion,
                    $telefono !== '' ? $telefono : null,
                ]);
                $idNuevo = (int)$db->lastInsertId();
                $db->prepare("INSERT INTO reclamo_estado (id_reclamo, estado, fecha_hora, observacion)
                              VALUES (?, 'PENDIENTE', NOW(), 'Registro por portal ciudadano')")
                   ->execute([$idNuevo]);
                $db->commit();

                $codigoGenerado = $codigo;
                $descripcion = '';
                $telefono = '';
                $idTipoSeleccionado = 0;
            }
        } catch (Throwable $e) {
            if ($db->inTransaction()) { $db->rollBack(); }
            $error = 'No se pudo registrar el reclamo. Intente nuevamente en unos minutos.';
        }
    }
}
?>
<?php portalHead([
    'titulo' => 'Reclamos',
    'descripcion' => 'Registre un reclamo por el servicio de agua potable y reciba un código para seguir su atención.',
]); ?>
<?php portalPageHeader('Reclamos', 'Registre un problema con el servicio y reciba un código para seguir su atención.'); ?>
        <nav class="portal-tabs">
            <a href="<?php echo BASE_URL; ?>/portal/consulta.php" class="active">Registrar reclamo</a>
            <a href="<?php echo BASE_URL; ?>/portal/consulta_estado.php">Consultar estado</a>
        </nav>

        <?php if ($codigoGenerado): ?>
        <div class="alert alert-success">
            <strong><i class="fa-solid fa-circle-check" style="margin-right:6px;"></i>Reclamo registrado correctamente.</strong><br>
            Guarde su código de seguimiento:
            <div style="font-family:monospace; font-size:1.9rem; font-weight:bold; letter-spacing:2px; margin:12px 0; color:#12333b;">
                <?php echo sanitize(codigoSeguimientoFormatear($codigoGenerado)); ?>
            </div>
            Es la única forma de consultar su reclamo. Anótelo o tome una captura de pantalla.
            <div style="margin-top:12px;">
                <a href="<?php echo BASE_URL; ?>/portal/consulta_estado.php?codigo=<?php echo urlencode(codigoSeguimientoFormatear($codigoGenerado)); ?>" class="btn btn-primary">Consultar estado ahora</a>
                <a href="<?php echo BASE_URL; ?>/portal/consulta.php" class="btn btn-secondary" style="margin-left:8px;">Registrar otro reclamo</a>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo sanitize($error); ?></div>
        <?php endif; ?>

        <?php if (!$codigoGenerado): ?>
        <div class="portal-card">
            <div class="portal-card-header">
                <h2>Formulario de Reclamo</h2>
            </div>
            <div class="portal-card-body">
                <div class="info-box" style="margin-top:0; margin-bottom:18px;">
                    <p><strong>No es necesario dar su nombre ni DNI.</strong> Solo se pide la calle, el tipo de problema y una descripción. El teléfono es opcional y se usa únicamente para comunicar la respuesta.</p>
                </div>
                <form method="POST" autocomplete="off">
                    <input type="hidden" name="form_token" value="<?php echo sanitize($token); ?>">
                    <div style="position:absolute; left:-5000px;" aria-hidden="true">
                        <label for="sitio_web">No completar</label>
                        <input type="text" id="sitio_web" name="sitio_web" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="form-group">
                        <label for="id_via">Vía donde se presenta el problema *</label>
                        <select id="id_via" name="id_via" class="form-control" required>
                            <option value="">Seleccione su vía</option>
                            <?php
                            $sectorActual = '';
                            foreach ($vias as $v):
                                if ($v['nombre_sector'] !== $sectorActual):
                                    if ($sectorActual !== '') { echo '</optgroup>'; }
                                    echo '<optgroup label="' . sanitize($v['nombre_sector']) . '">';
                                    $sectorActual = $v['nombre_sector'];
                                endif;
                            ?>
                            <option value="<?php echo (int)$v['id_via']; ?>" <?php echo $idViaSeleccionada === (int)$v['id_via'] ? 'selected' : ''; ?>>
                                <?php echo sanitize(nombreViaCompleto($v)); ?>
                            </option>
                            <?php endforeach; ?>
                            <?php if ($sectorActual !== '') { echo '</optgroup>'; } ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="id_tipo">Tipo de problema *</label>
                        <select id="id_tipo" name="id_tipo" class="form-control" required>
                            <option value="">Seleccione el tipo</option>
                            <?php foreach ($tipos as $t): ?>
                            <option value="<?php echo (int)$t['id_tipo']; ?>" <?php echo $idTipoSeleccionado === (int)$t['id_tipo'] ? 'selected' : ''; ?>><?php echo sanitize($t['nombre']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="descripcion">Descripción del problema *</label>
                        <textarea id="descripcion" name="descripcion" class="form-control" required rows="4" maxlength="2000"
                                  placeholder="Describa lo ocurrido: no llegó el agua, poca presión, horario incumplido, etc."><?php echo sanitize($descripcion); ?></textarea>
                        <p style="font-size:0.8rem; color:#5f5d55; margin-top:5px;">No escriba nombres, DNI ni datos personales.</p>
                    </div>

                    <div class="form-group">
                        <label for="telefono">Teléfono de contacto (opcional)</label>
                        <input type="tel" id="telefono" name="telefono" class="form-control" maxlength="20" value="<?php echo sanitize($telefono); ?>" placeholder="Ej. 987654321">
                    </div>

                    <p style="font-size:0.8rem; color:#5f5d55; margin-bottom:12px;">Al enviar, el sistema le mostrará un código de seguimiento. Sin ese código no es posible recuperar el reclamo.</p>
                    <button type="submit" class="btn btn-success">Enviar Reclamo</button>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <div class="info-box">
            <h3><i class="fa-solid fa-circle-info" style="color:#b9852a; margin-right:6px;"></i>Información</h3>
            <p>Su reclamo será atendido por la Subgerencia de Servicios de Agua Potable y Saneamiento. Puede seguir su estado con el código de seguimiento las veces que necesite.</p>
            <p style="margin-top:8px;"><strong>Privacidad:</strong> la descripción y su teléfono no se publican. La respuesta pública se muestra solo al consultar con el código.</p>
        </div>
    <?php portalFoot(); ?>
