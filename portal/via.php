<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/../includes/mapa.php';
$db = getDB();
$cssVer = filemtime(__DIR__ . '/assets/css/portal.css');
$jsVer = filemtime(__DIR__ . '/../assets/js/mapa-calles.js');

$idVia = (int)($_GET['id'] ?? 0);
$fechaFiltro = trim((string)($_GET['fecha'] ?? ''));
if ($fechaFiltro !== '') {
    $valida = DateTime::createFromFormat('Y-m-d', $fechaFiltro);
    if (!$valida || $valida->format('Y-m-d') !== $fechaFiltro) {
        $fechaFiltro = '';
    }
}

$via = null;
$programaciones = [];
$ultimo = null;
$avisos = [];
$corteSector = null;
$zonasSector = [];

if ($idVia > 0) {
    $stmt = $db->prepare("SELECT v.*, s.nombre_sector FROM via v JOIN sector s ON s.id_sector = v.id_sector
                          WHERE v.id_via = ? AND v.estado = 'ACTIVO'");
    $stmt->execute([$idVia]);
    $via = $stmt->fetch();
    $idVia = $via ? (int)$via['id_via'] : 0;
}

if ($via) {
    $stmt = $db->prepare("
        SELECT pv.id_programacion_via, p.fecha_programacion, p.turno, pv.hora_programada,
               p.estado AS prog_estado, a.estado AS at_estado,
               a.hora_inicio_real, a.hora_fin, a.fuera_de_horario
        FROM programacion_via pv
        JOIN programacion p ON p.id_programacion = pv.id_programacion
        LEFT JOIN atencion_via a ON a.id_atencion = (
            SELECT MAX(a2.id_atencion) FROM atencion_via a2
            WHERE a2.id_programacion_via = pv.id_programacion_via
        )
        WHERE pv.id_via = ?
          AND p.fecha_programacion >= CURDATE()
          AND p.estado IN ('PUBLICADA', 'EN_EJECUCION', 'CANCELADA')
        ORDER BY p.fecha_programacion, FIELD(p.turno, 'MANANA', 'TARDE'), pv.hora_programada
    ");
    $stmt->execute([$idVia]);
    $programaciones = $stmt->fetchAll();

    $stmt = $db->prepare("
        SELECT p.fecha_programacion, a.estado, a.hora_inicio_real, a.hora_fin, a.volumen_entregado
        FROM atencion_via a
        JOIN programacion_via pv ON pv.id_programacion_via = a.id_programacion_via
        JOIN programacion p ON p.id_programacion = pv.id_programacion
        WHERE pv.id_via = ? AND a.estado IN ('COMPLETA','PARCIAL')
        ORDER BY p.fecha_programacion DESC, a.id_atencion DESC
        LIMIT 1
    ");
    $stmt->execute([$idVia]);
    $ultimo = $stmt->fetch();

    $avisos = avisosVigentes($db, (int)$via['id_sector'], 10);

    $corteSector = null;
    try {
        $st = $db->prepare("SELECT c.*, i.nombre AS infraestructura FROM corte_servicio c LEFT JOIN infraestructura i ON i.id_infraestructura=c.id_infraestructura LEFT JOIN corte_sector cs ON cs.id_corte=c.id_corte WHERE cs.id_sector=? AND c.estado IN ('PROGRAMADO','ACTIVO') ORDER BY c.estado='ACTIVO' DESC, c.fecha_inicio ASC LIMIT 1");
        $st->execute([(int)$via['id_sector']]);
        $corteSector = $st->fetch() ?: null;
    } catch (Throwable $e) { $corteSector = null; }

    $zonasSector = [];
    try {
        $stz = $db->prepare("SELECT nombre,dias,hora_inicio,hora_fin FROM zona_abastecimiento WHERE id_sector=? AND estado='ACTIVO' ORDER BY nombre");
        $stz->execute([(int)$via['id_sector']]);
        $zonasSector = $stz->fetchAll();
    } catch (Throwable $e) { $zonasSector = []; }
}

$programacionesFiltradas = $fechaFiltro === ''
    ? $programaciones
    : array_values(array_filter($programaciones, function (array $p) use ($fechaFiltro): bool {
        return $p['fecha_programacion'] === $fechaFiltro;
    }));

$viasPorSector = [];
foreach ($db->query("
    SELECT v.id_via, v.tipo_via, v.nombre_via, s.nombre_sector
    FROM via v JOIN sector s ON s.id_sector = v.id_sector
    WHERE v.estado = 'ACTIVO'
    ORDER BY s.nombre_sector, v.nombre_via
") as $v) {
    $viasPorSector[$v['nombre_sector']][] = $v;
}

$días = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];

$estadoFicha = function (array $fila): array {
    if ($fila['prog_estado'] === 'CANCELADA') { return ['Cancelada', 'badge-danger']; }
    $at = $fila['at_estado'];
    if ($at === 'EN_PROCESO') { return ['Atendiendo ahora', 'badge-primary']; }
    if ($at === 'COMPLETA') { return ['Atendida', 'badge-success']; }
    if (in_array($at, ['PARCIAL', 'SIN_CIERRE'], true)) { return ['Atención parcial', 'badge-warning']; }
    if ($fila['prog_estado'] === 'EN_EJECUCION') { return ['En ejecución', 'badge-warning']; }
    return ['Programada', 'badge-info'];
};

$geoVer = mapaCallesVersion($db);
?>
<?php portalHead([
    'titulo' => 'Mi calle',
    'descripcion' => 'Estado del servicio, programación de cisternas y avisos para su calle.',
    'head' => ($via ? '<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">' : ''),
]); ?>
<?php portalPageHeader('Mi calle', 'Estado del servicio y programación para su calle.'); ?>
        <div class="portal-card">
            <div class="portal-card-header">
                <h2>Buscar mi calle</h2>
            </div>
            <div class="portal-card-body">
                <form method="GET" style="display:flex; gap:10px; align-items:end; flex-wrap:wrap;">
                    <div class="form-group" style="margin-bottom:0; flex:1; min-width:240px;">
                        <label for="id">Sector y calle</label>
                        <select id="id" name="id" class="form-control" required>
                            <option value="">Seleccione su calle</option>
                            <?php foreach ($viasPorSector as $sector => $vias): ?>
                            <optgroup label="<?php echo sanitize($sector); ?>">
                                <?php foreach ($vias as $v): ?>
                                <option value="<?php echo (int)$v['id_via']; ?>" <?php echo $idVia === (int)$v['id_via'] ? 'selected' : ''; ?>><?php echo sanitize(nombreViaCompleto($v)); ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">Ver mi calle</button>
                    <a href="<?php echo BASE_URL; ?>/portal/index.php" class="btn btn-secondary">Programación general</a>
                </form>
            </div>
        </div>

        <?php if ($via): ?>
        <div class="portal-card">
            <div class="portal-card-header">
                <h2><i class="fa-solid fa-signal" style="color:#b9852a; margin-right:7px;"></i>Estado del servicio (sector <?php echo sanitize($via['nombre_sector']); ?>)</h2>
            </div>
            <div class="portal-card-body">
                <?php if (!$corteSector): ?>
                <div style="border-left:4px solid #2f855a; background:#f4fbf6; padding:14px 16px; border-radius:4px;">
                    <p style="margin:0; font-weight:700; color:#276749;"><i class="fa-solid fa-circle-check" style="margin-right:6px;"></i>Servicio normal</p>
                    <p style="margin:6px 0 0; font-size:0.85rem; color:#5f5d55;">No hay cortes registrados para este sector. Si hay escasez, el reparto por cisterna se publicará aquí.</p>
                </div>
                <?php else: $cisterna = !empty($corteSector['activa_cisterna']); ?>
                <div style="border-left:4px solid <?php echo $cisterna ? '#d4a017' : '#c0392b'; ?>; background:#fffaf5; padding:14px 16px; border-radius:4px;">
                    <p style="margin:0; font-weight:700; color:#1f2937;">
                        <span class="badge <?php echo $corteSector['estado']==='ACTIVO' ? 'badge-danger' : 'badge-warning'; ?>"><?php echo sanitize($corteSector['estado']); ?></span>
                        <span class="badge badge-info" style="margin-left:6px;"><?php echo sanitize($corteSector['tipo']); ?></span>
                        <?php if ($cisterna): ?><span class="badge" style="margin-left:6px; background:#fff3cd; color:#8a5a00;">Contingencia por cisterna</span><?php endif; ?>
                    </p>
                    <p style="margin:10px 0 0; font-weight:600;"><?php echo sanitize($corteSector['motivo']); ?></p>
                    <p style="margin:6px 0 0; font-size:0.85rem; color:#5f5d55;">Inicio: <?php echo formatDateTime($corteSector['fecha_inicio']); ?><?php if (!empty($corteSector['fecha_fin_estimada'])): ?> · Reposición estimada: <?php echo formatDateTime($corteSector['fecha_fin_estimada']); ?><?php endif; ?></p>
                    <?php if (!empty($corteSector['comunicado'])): ?><p style="margin:8px 0 0; font-size:0.86rem; white-space:pre-line;"><?php echo sanitize($corteSector['comunicado']); ?></p><?php endif; ?>
                    <?php if ($cisterna): ?><p style="margin:10px 0 0; font-size:0.85rem;"><a href="<?php echo BASE_URL; ?>/portal/programacion.php" style="color:#244e58; font-weight:600;">Ver programación de cisternas</a></p><?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($zonasSector): ?>
        <div class="portal-card">
            <div class="portal-card-header"><h2><i class="fa-solid fa-clock" style="color:#b9852a; margin-right:7px;"></i>Horario referencial del sector</h2></div>
            <div class="portal-card-body">
                <div class="portal-table-wrap"><table class="portal-table"><thead><tr><th>Zona</th><th>Días</th><th>Horario</th></tr></thead><tbody>
                <?php foreach ($zonasSector as $z): ?><tr><td><?php echo sanitize($z['nombre']); ?></td><td><?php echo sanitize($z['dias'] ?: '-'); ?></td><td><?php echo ($z['hora_inicio'] && $z['hora_fin']) ? sanitize(substr($z['hora_inicio'],0,5).' - '.substr($z['hora_fin'],0,5)) : 'Por confirmar'; ?></td></tr><?php endforeach; ?>
                </tbody></table></div>
                <p style="margin-top:8px; font-size:0.8rem; color:#6b7280;">Horario informativo, sujeto a cortes/mantenimiento. Servicio municipal (sin cobro por consumo).</p>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!$via): ?>
        <div class="portal-card">
            <div class="portal-card-header">
                <h2>Calles con reparto</h2>
            </div>
            <div class="portal-card-body">
                <?php foreach ($viasPorSector as $sector => $vias): ?>
                <h3 style="color:#12333b; font-size:1rem; margin:16px 0 8px;"><?php echo sanitize($sector); ?></h3>
                <div style="display:flex; flex-wrap:wrap; gap:8px;">
                    <?php foreach ($vias as $v): ?>
                    <a href="?id=<?php echo (int)$v['id_via']; ?>" class="btn btn-secondary" style="padding:6px 12px; font-size:0.85rem;"><?php echo sanitize(nombreViaCompleto($v)); ?></a>
                    <?php endforeach; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php else: ?>
        <div class="portal-card">
            <div class="portal-card-header">
                <h2><?php echo sanitize(nombreViaCompleto($via)); ?> · <?php echo sanitize($via['nombre_sector']); ?></h2>
            </div>
            <div class="portal-card-body">
                <div style="display:flex; gap:10px; flex-wrap:wrap;">
                    <a href="<?php echo BASE_URL; ?>/portal/consulta.php?id_via=<?php echo (int)$via['id_via']; ?>" class="btn btn-primary">Reclamar por esta calle</a>
                    <a href="<?php echo BASE_URL; ?>/portal/mapa.php?via=<?php echo (int)$via['id_via']; ?>" class="btn btn-secondary"><i class="fa-solid fa-map-location-dot" style="margin-right:5px;"></i>Ver mapa completo</a>
                </div>
            </div>
        </div>

        <div class="portal-card">
            <div class="portal-card-header">
                <h2>Ubicación de la calle</h2>
            </div>
            <div class="portal-card-body">
                <div id="mapa-calle" class="mapa-calle"></div>
                <p class="mapa-nota" id="nota-mapa-calle" hidden></p>
                <p class="mapa-leyenda"><i></i>Su calle resaltada en ocre · Fondo: red vial de Pampas (© OpenStreetMap)</p>
            </div>
        </div>

        <div class="portal-card">
            <div class="portal-card-header">
                <h2>Programación desde hoy
                    <span class="header-extra"><?php echo count($programacionesFiltradas); ?> reparto<?php echo count($programacionesFiltradas) === 1 ? '' : 's'; ?></span>
                </h2>
            </div>
            <div class="portal-card-body">
                <form method="GET" class="filtro-fecha">
                    <input type="hidden" name="id" value="<?php echo (int)$via['id_via']; ?>">
                    <div class="form-group">
                        <label for="fecha">Filtrar por fecha (opcional)</label>
                        <input type="date" id="fecha" name="fecha" class="form-control"
                               value="<?php echo sanitize($fechaFiltro); ?>"
                               min="<?php echo date('Y-m-d'); ?>"
                               onchange="this.form.submit()">
                    </div>
                    <button type="submit" class="btn btn-secondary">Filtrar</button>
                    <?php if ($fechaFiltro): ?>
                    <a href="?id=<?php echo (int)$via['id_via']; ?>" class="btn btn-secondary">Quitar filtro</a>
                    <?php endif; ?>
                </form>

                <?php if ($programacionesFiltradas): ?>
                <div class="portal-table-wrap">
                <table class="portal-table">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Turno</th>
                            <th>Hora programada</th>
                            <th>Estado</th>
                            <th>Hora real</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($programacionesFiltradas as $p): ?>
                        <?php [$textoEstado, $claseEstado] = $estadoFicha($p); ?>
                        <tr>
                            <td>
                                <strong><?php echo $días[(int)date('w', strtotime($p['fecha_programacion']))]; ?></strong>
                                <?php echo date('d/m/Y', strtotime($p['fecha_programacion'])); ?>
                            </td>
                            <td><?php echo $p['turno'] === 'MANANA' ? 'Mañana' : 'Tarde'; ?></td>
                            <td><strong><?php echo date('H:i', strtotime($p['hora_programada'])); ?></strong></td>
                            <td>
                                <span class="badge <?php echo $claseEstado; ?>"><?php echo $textoEstado; ?></span>
                                <?php if ((int)$p['fuera_de_horario'] === 1): ?>
                                <span style="display:block; font-size:0.8rem; color:#8a5f16; margin-top:4px;">Inicio fuera de horario</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($p['hora_inicio_real']): ?>
                                    <?php echo date('H:i', strtotime($p['hora_inicio_real'])); ?><?php echo $p['hora_fin'] ? ' — ' . date('H:i', strtotime($p['hora_fin'])) : ''; ?>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
                <?php elseif ($fechaFiltro !== ''): ?>
                <div class="alert alert-info">No hay reparto programado para el <?php echo date('d/m/Y', strtotime($fechaFiltro)); ?> en esta calle.</div>
                <?php else: ?>
                <div class="alert alert-info">No hay reparto programado desde hoy para esta calle.</div>
                <?php endif; ?>
            </div>
        </div>

        <div class="portal-card">
            <div class="portal-card-header">
                <h2>Último reparto por cisterna (contingencia)</h2>
            </div>
            <div class="portal-card-body">
                <?php if ($ultimo): ?>
                <p><strong><?php echo formatDate($ultimo['fecha_programacion']); ?></strong> ·
                   <?php echo $ultimo['estado'] === 'COMPLETA' ? 'Atención completa' : 'Atención parcial'; ?>
                   <?php if ($ultimo['hora_inicio_real']): ?>
                   · inició <?php echo date('H:i', strtotime($ultimo['hora_inicio_real'])); ?>
                   <?php endif; ?>
                </p>
                <?php else: ?>
                <p style="color:#5f5d55;">No hay atenciones por cisterna registradas para esta calle.</p>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($avisos): ?>
        <div class="portal-card">
            <div class="portal-card-header">
                <h2><i class="fa-solid fa-bullhorn" style="color:#b9852a; margin-right:7px;"></i>Avisos para esta calle</h2>
            </div>
            <div class="portal-card-body">
                <?php foreach ($avisos as $a): ?>
                <div style="border-left:3px solid #12333b; background:#faf9f6; padding:12px 14px; border-radius:4px; margin-bottom:10px;">
                    <p style="margin:0; white-space:pre-line;"><?php echo sanitize($a['texto']); ?></p>
                    <p style="margin:6px 0 0; font-size:0.8rem; color:#5f5d55;">
                        <?php echo formatDateTime($a['fecha_publicacion']); ?>
                        <?php if ($a['vigente_hasta']): ?> · vigente hasta <?php echo formatDate($a['vigente_hasta']); ?><?php endif; ?>
                    </p>
                </div>
                <?php endforeach; ?>
                <a href="<?php echo BASE_URL; ?>/portal/avisos.php" class="btn btn-secondary">Ver todos los avisos</a>
            </div>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    <?php if ($via): ?>
    <script>
    window.SIGRA_PORTAL = {
        base: <?php echo json_encode(BASE_URL); ?>,
        geoUrl: <?php echo json_encode(BASE_URL . '/portal/calles_mapa.php?v=' . $geoVer); ?>
    };
    try {
        localStorage.setItem('sigraUltimaCalle', JSON.stringify({
            id: <?php echo (int)$via['id_via']; ?>,
            nombre: <?php echo json_encode(nombreViaCompleto($via), JSON_UNESCAPED_UNICODE); ?>
        }));
    } catch (e) {}
    </script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="<?php echo BASE_URL; ?>/assets/js/mapa-calles.js?v=<?php echo $jsVer; ?>"></script>
    <script>
    (function () {
        window.sigraMapaCalles({
            id: 'mapa-calle',
            nota: 'nota-mapa-calle',
            seleccion: <?php echo json_encode(nombreViaCompleto($via), JSON_UNESCAPED_UNICODE); ?>
        });
    })();
    </script>
    <?php endif; ?>
<?php portalFoot(); ?>
