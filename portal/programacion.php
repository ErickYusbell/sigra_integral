<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
$db = getDB();

$fecha = sanitize($_GET['fecha'] ?? date('Y-m-d'));
$estadosPublicos = "('PUBLICADA','EN_EJECUCION','CERRADA')";

$stmt = $db->prepare("
    SELECT p.id_programacion, p.turno, p.tipo, p.estado,
           c.nombre AS cuadrilla, ca.placa, ca.capacidad_litros
    FROM programacion p
    LEFT JOIN cuadrilla c ON c.id_cuadrilla = p.id_cuadrilla
    JOIN camion ca ON ca.id_camion = p.id_camion
    WHERE p.fecha_programacion = ?
      AND p.estado IN $estadosPublicos
    ORDER BY FIELD(p.turno, 'MANANA', 'TARDE'), p.id_programacion
");
$stmt->execute([$fecha]);
$progList = $stmt->fetchAll();

$viasPorProg = [];
if ($progList) {
    $stmt = $db->prepare("
        SELECT pv.id_programacion, pv.orden, pv.hora_programada, pv.id_via,
               vi.tipo_via, vi.nombre_via, s.nombre_sector
        FROM programacion_via pv
        JOIN via vi ON vi.id_via = pv.id_via
        JOIN sector s ON s.id_sector = vi.id_sector
        JOIN programacion p ON p.id_programacion = pv.id_programacion
        WHERE p.fecha_programacion = ?
          AND p.estado IN $estadosPublicos
        ORDER BY pv.id_programacion, pv.orden
    ");
    $stmt->execute([$fecha]);
    foreach ($stmt as $v) {
        $viasPorProg[(int)$v['id_programacion']][] = $v;
    }
}

$díasConProg = $db->query("
    SELECT DISTINCT fecha_programacion FROM programacion
    WHERE fecha_programacion >= CURDATE() AND estado IN $estadosPublicos
    ORDER BY fecha_programacion LIMIT 14
")->fetchAll(PDO::FETCH_COLUMN);
?>
<?php portalHead([
    'titulo' => 'Programación de cisternas',
    'descripcion' => 'Cronograma del reparto de agua por cisternas en la ciudad de Pampas.',
]); ?>
<?php portalPageHeader('Programación de cisternas', 'Cronograma del reparto por cisternas para los próximos días.'); ?>
        <div class="portal-card">
            <div class="portal-card-body">
                <form method="GET" style="display:flex; gap:10px; align-items:end; flex-wrap:wrap;">
                    <div class="form-group" style="margin-bottom:0; flex:1; min-width:200px;">
                        <label>Seleccione una fecha</label>
                        <input type="date" name="fecha" class="form-control" value="<?php echo sanitize($fecha); ?>">
                    </div>
                    <button type="submit" class="btn btn-primary">Ver Programación</button>
                </form>
                <?php if (count($díasConProg) > 0): ?>
                <div style="margin-top:15px;">
                    <p style="font-size:0.85rem; color:#5f5d55; margin-bottom:8px;">Fechas con programación:</p>
                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                        <?php foreach ($díasConProg as $d): ?>
                        <a href="?fecha=<?php echo $d; ?>" class="btn btn-sm <?php echo $d === $fecha ? 'btn-primary' : 'btn-secondary'; ?>" style="padding:4px 10px; font-size:0.8rem;">
                            <?php echo date('d/m', strtotime($d)); ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="portal-card">
            <div class="portal-card-header">
                <h2>Programación del <?php echo date('d/m/Y', strtotime($fecha)); ?></h2>
            </div>
            <div class="portal-card-body">
                <?php if (count($progList) > 0): ?>
                <div class="portal-table-wrap">
                <table class="portal-table">
                    <thead>
                        <tr>
                            <th>Turno</th>
                            <th>Vías y Horarios</th>
                            <th>Cuadrilla</th>
                            <th>Camión</th>
                            <th>Capacidad</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($progList as $p): ?>
                        <tr>
                            <td>
                                <span class="badge badge-<?php echo $p['turno'] === 'MANANA' ? 'primary' : 'warning'; ?>">
                                    <?php echo $p['turno'] === 'MANANA' ? 'Mañana' : 'Tarde'; ?>
                                </span>
                            </td>
                            <td>
                                <?php $viasProg = $viasPorProg[(int)$p['id_programacion']] ?? []; ?>
                                <?php if ($viasProg): ?>
                                    <?php foreach ($viasProg as $v): ?>
                                    <div style="margin-bottom:4px;">
                                        <strong><?php echo date('H:i', strtotime($v['hora_programada'])); ?></strong>
                                        á€” <a href="<?php echo BASE_URL; ?>/portal/via.php?id=<?php echo (int)$v['id_via']; ?>" style="color:#12333b;"><?php echo sanitize(nombreViaCompleto($v)); ?></a>
                                        <span style="color:#8c8a80; font-size:0.85rem;">(<?php echo sanitize($v['nombre_sector']); ?>)</span>
                                    </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <span style="color:#8c8a80;">Vías por confirmar</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo sanitize($p['cuadrilla'] ?? 'Por asignar'); ?></td>
                            <td><?php echo sanitize($p['placa']); ?></td>
                            <td><?php echo number_format((float)$p['capacidad_litros'], 0, '.', ','); ?> L</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
                <?php else: ?>
                <p style="text-align:center; color:#5f5d55; padding:30px;">No hay programación publicada para esta fecha.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="info-box">
            <h3><i class="fa-solid fa-circle-info" style="color:#b9852a; margin-right:6px;"></i>Información importante</h3>
            <p>La programación puede cambiar por contingencias. Siga los avisos por redes sociales y perifoneo para confirmar horarios. El reparto se realiza por sectores: Chalampampa, Pampas Centro, Yacuraquina y Pampa Hermosa.</p>
        </div>
    <?php portalFoot(); ?>
