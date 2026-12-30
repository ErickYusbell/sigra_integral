<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
$db = getDB();

$codigoInput = codigoSeguimientoNormalizar($_POST['codigo'] ?? $_GET['codigo'] ?? '');
$maxIntentos = (int)param('portal_consultas_por_minuto', 5);

$reclamo = null;
$mensajeError = '';
$buscado = $codigoInput !== '';

if ($buscado) {
    if (!portalPermitir($db, 'CONSULTA', $maxIntentos, 60)) {
        $mensajeError = 'Demasiados intentos de consulta. Espere un minuto y vuelva a intentarlo.';
    } elseif (strlen($codigoInput) === 8) {
        $stmt = $db->prepare("
            SELECT r.codigo_seguimiento, r.fecha_reclamo, r.estado, r.respuesta_publica,
                   r.area_derivada, r.fecha_cierre,
                   v.tipo_via, v.nombre_via, s.nombre_sector,
                   t.nombre AS tipo_nombre
            FROM reclamo r
            JOIN via v ON v.id_via = r.id_via
            JOIN sector s ON s.id_sector = v.id_sector
            LEFT JOIN tipo_reclamo t ON t.id_tipo = r.id_tipo
            WHERE r.codigo_seguimiento = ?
        ");
        $stmt->execute([$codigoInput]);
        $reclamo = $stmt->fetch();
    }

    if (!$reclamo && $mensajeError === '') {
        // RN-32: un código inexistente y uno vencido dan la misma respuesta
        $mensajeError = 'No encontramos un reclamo con ese código. Verifique que esté bien escrito e intente nuevamente.';
    }
}
?>
<?php portalHead([
    'titulo' => 'Consultar estado de un reclamo',
    'descripcion' => 'Consulte con su código de seguimiento cómo avanza su reclamo ante la municipalidad.',
]); ?>
<?php portalPageHeader('Consultar estado de un reclamo', 'Ingrese su código de seguimiento para conocer el avance de su reclamo.'); ?>
        <nav class="portal-tabs">
            <a href="<?php echo BASE_URL; ?>/portal/consulta.php">Registrar reclamo</a>
            <a href="<?php echo BASE_URL; ?>/portal/consulta_estado.php" class="active">Consultar estado</a>
        </nav>
        <div class="portal-card">
            <div class="portal-card-header">
                <h2>Buscar Reclamo</h2>
            </div>
            <div class="portal-card-body">
                <form method="POST" style="display:flex; gap:10px; align-items:end; flex-wrap:wrap;">
                    <div class="form-group" style="margin-bottom:0; flex:1; min-width:220px;">
                        <label for="codigo">Código de seguimiento</label>
                        <input type="text" id="codigo" name="codigo" class="form-control" maxlength="9"
                               value="<?php echo sanitize(codigoSeguimientoFormatear($codigoInput)); ?>"
                               placeholder="Ej. AB12-CD34" autocomplete="off" required
                               style="font-family:monospace; font-size:1.2rem; letter-spacing:1px;">
                    </div>
                    <button type="submit" class="btn btn-primary">Buscar</button>
                </form>
                <p style="font-size:0.85rem; color:#5f5d55; margin-top:12px;">El código se muestra al registrar el reclamo. Sin él no es posible recuperar el reclamo.</p>
            </div>
        </div>

        <?php if ($mensajeError): ?>
        <div class="alert alert-danger"><?php echo sanitize($mensajeError); ?></div>
        <?php endif; ?>

        <?php if ($reclamo): ?>
        <div class="portal-card">
            <div class="portal-card-header">
                <h2>Reclamo <?php echo sanitize(codigoSeguimientoFormatear($reclamo['codigo_seguimiento'])); ?></h2>
            </div>
            <div class="portal-card-body">
                <?php
                $badge = match ($reclamo['estado']) {
                    'PENDIENTE', 'RECHAZADO' => 'danger',
                    'EN_PROCESO' => 'warning',
                    'ATENDIDO' => 'info',
                    'CERRADO' => 'success',
                    'DERIVADO' => 'primary',
                    default => 'secondary',
                };
                ?>
                <div class="portal-table-wrap">
                <table class="portal-table">
                    <tr>
                        <th style="width:220px;">Campo</th>
                        <th>Detalle</th>
                    </tr>
                    <tr>
                        <td><strong>Código</strong></td>
                        <td style="font-family:monospace; font-weight:bold;"><?php echo sanitize(codigoSeguimientoFormatear($reclamo['codigo_seguimiento'])); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Fecha de registro</strong></td>
                        <td><?php echo formatDateTime($reclamo['fecha_reclamo']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Vía</strong></td>
                        <td><?php echo sanitize(nombreViaCompleto($reclamo) . ' · ' . $reclamo['nombre_sector']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Tipo</strong></td>
                        <td><?php echo sanitize($reclamo['tipo_nombre'] ?? 'Sin clasificar'); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Estado</strong></td>
                        <td><span class="badge badge-<?php echo $badge; ?>"><?php echo estadoReclamoEtiqueta($reclamo['estado']); ?></span></td>
                    </tr>
                    <?php if ($reclamo['fecha_cierre']): ?>
                    <tr>
                        <td><strong>Fecha de atención</strong></td>
                        <td><?php echo formatDateTime($reclamo['fecha_cierre']); ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($reclamo['estado'] === 'DERIVADO' && $reclamo['area_derivada']): ?>
                    <tr>
                        <td><strong>Área que atiende</strong></td>
                        <td><?php echo sanitize($reclamo['area_derivada']); ?></td>
                    </tr>
                    <?php endif; ?>
                    <tr>
                        <td><strong>Respuesta pública</strong></td>
                        <td>
                            <?php if ($reclamo['respuesta_publica']): ?>
                                <span style="white-space:pre-line;"><?php echo sanitize($reclamo['respuesta_publica']); ?></span>
                            <?php elseif ($reclamo['estado'] === 'CERRADO'): ?>
                                <em>El reclamo está cerrado. No se registró una respuesta pública.</em>
                            <?php else: ?>
                                <em>Su reclamo está siendo atendido. Vuelva a consultar más adelante.</em>
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>
                </div>
                <p style="font-size:0.8rem; color:#5f5d55; margin-top:12px;">Por seguridad, esta consulta no muestra datos personales ni la descripción interna del reclamo.</p>
            </div>
        </div>
        <?php endif; ?>

        <div class="info-box">
            <h3><i class="fa-solid fa-circle-info" style="color:#b9852a; margin-right:6px;"></i>¿No encuentra su código?</h3>
            <p>Revise la captura de pantalla o el papel donde lo anotó al registrar el reclamo. Si lo perdió, puede acercarse a la Subgerencia de Servicios de Agua Potable o registrar un nuevo reclamo.</p>
        </div>
    <?php portalFoot(); ?>
