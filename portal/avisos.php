<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
$db = getDB();

$idSector = (int)($_GET['sector'] ?? 0);
$sectores = $db->query("SELECT id_sector, nombre_sector FROM sector WHERE estado = 'ACTIVO' ORDER BY nombre_sector")->fetchAll();

$vigentes = avisosVigentes($db, $idSector > 0 ? $idSector : null, 50);

$sqlRecientes = "SELECT a.*, s.nombre_sector
                 FROM aviso a
                 LEFT JOIN sector s ON s.id_sector = a.id_sector
                 WHERE a.estado = 'ACTIVO'
                   AND a.vigente_hasta IS NOT NULL
                   AND a.vigente_hasta < CURDATE()
                   AND a.vigente_hasta >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
$paramsRecientes = [];
if ($idSector > 0) {
    $sqlRecientes .= " AND (a.id_sector IS NULL OR a.id_sector = ?)";
    $paramsRecientes[] = $idSector;
}
$sqlRecientes .= " ORDER BY a.vigente_hasta DESC LIMIT 20";
$stmt = $db->prepare($sqlRecientes);
$stmt->execute($paramsRecientes);
$recientes = $stmt->fetchAll();

$sectorNombre = '';
foreach ($sectores as $s) {
    if ((int)$s['id_sector'] === $idSector) { $sectorNombre = $s['nombre_sector']; break; }
}
?>
<?php portalHead([
    'titulo' => 'Avisos a la ciudadanía',
    'descripcion' => 'Comunicados oficiales sobre cortes, horarios y contingencias del servicio de agua potable en Pampas.',
]); ?>
<?php portalPageHeader('Avisos a la ciudadanía', 'Comunicados oficiales sobre cortes, horarios y contingencias del servicio.'); ?>
        <div class="portal-card">
            <div class="portal-card-body">
                <form method="GET" style="display:flex; gap:10px; align-items:end; flex-wrap:wrap;">
                    <div class="form-group" style="margin-bottom:0; flex:1; min-width:240px;">
                        <label for="sector">Filtrar por sector</label>
                        <select id="sector" name="sector" class="form-control">
                            <option value="0">Todos los sectores y avisos generales</option>
                            <?php foreach ($sectores as $s): ?>
                            <option value="<?php echo (int)$s['id_sector']; ?>" <?php echo $idSector === (int)$s['id_sector'] ? 'selected' : ''; ?>><?php echo sanitize($s['nombre_sector']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">Filtrar</button>
                </form>
            </div>
        </div>

        <div class="portal-card">
            <div class="portal-card-header">
                <h2>Avisos vigentes<?php echo $sectorNombre !== '' ? ' · ' . sanitize($sectorNombre) : ''; ?></h2>
            </div>
            <div class="portal-card-body">
                <?php if (!$vigentes): ?>
                <div class="alert alert-info">No hay avisos vigentes en este momento.</div>
                <?php endif; ?>
                <?php foreach ($vigentes as $a): ?>
                <div style="border-left:3px solid #12333b; background:#faf9f6; padding:14px 16px; border-radius:4px; margin-bottom:12px;">
                    <p style="margin:0; white-space:pre-line;"><?php echo sanitize($a['texto']); ?></p>
                    <p style="margin:8px 0 0; font-size:0.8rem; color:#5f5d55;">
                        <?php if ($a['nombre_sector']): ?>
                        <span class="badge badge-primary"><?php echo sanitize($a['nombre_sector']); ?></span>
                        <?php else: ?>
                        <span class="badge badge-info">Todos los sectores</span>
                        <?php endif; ?>
                        <?php if ($a['motivo']): ?> · <?php echo sanitize($a['motivo']); ?><?php endif; ?>
                        · Publicado <?php echo formatDateTime($a['fecha_publicacion']); ?>
                        <?php if ($a['vigente_hasta']): ?> · Vigente hasta <?php echo formatDate($a['vigente_hasta']); ?><?php endif; ?>
                    </p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if ($recientes): ?>
        <div class="portal-card">
            <div class="portal-card-header">
                <h2>Avisos recientes (últimos 30 días)</h2>
            </div>
            <div class="portal-card-body">
                <div class="portal-table-wrap">
                <table class="portal-table">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Sector</th>
                            <th>Comunicado</th>
                            <th>Vigencia</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recientes as $a): ?>
                        <tr>
                            <td><?php echo formatDate($a['fecha_publicacion']); ?></td>
                            <td><?php echo $a['nombre_sector'] ? sanitize($a['nombre_sector']) : 'Todos'; ?></td>
                            <td><?php echo sanitize($a['texto']); ?></td>
                            <td><span class="badge badge-warning">Vencido <?php echo formatDate($a['vigente_hasta']); ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="portal-card">
            <div class="portal-card-header">
                <h2>¿Su calle fue afectada?</h2>
            </div>
            <div class="portal-card-body">
                <p>Puede registrar un reclamo indicando su calle y el problema presentado. Recibirá un código de seguimiento para consultar la atención sin exponer sus datos.</p>
                <div style="margin-top:12px; display:flex; gap:10px; flex-wrap:wrap;">
                    <a href="<?php echo BASE_URL; ?>/portal/consulta.php" class="btn btn-primary">Registrar Reclamo</a>
                    <a href="<?php echo BASE_URL; ?>/portal/consulta_estado.php" class="btn btn-success">Consultar Estado</a>
                </div>
            </div>
        </div>
    <?php portalFoot(); ?>
