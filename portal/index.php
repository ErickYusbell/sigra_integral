<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
$db = getDB();
$cssVer = filemtime(__DIR__ . '/assets/css/portal.css');

$avisos = avisosVigentes($db, null, 4);

$viasPorSector = [];
foreach ($db->query("
    SELECT v.id_via, v.tipo_via, v.nombre_via, s.nombre_sector
    FROM via v
    JOIN sector s ON s.id_sector = v.id_sector
    WHERE v.estado = 'ACTIVO'
    ORDER BY s.nombre_sector, v.nombre_via
") as $v) {
    $viasPorSector[$v['nombre_sector']][] = $v;
}
$sectoresAtendidos = implode(', ', array_keys($viasPorSector));

$programaciones = $db->query("
    SELECT p.id_programacion, p.fecha_programacion, p.turno, p.estado, ca.placa,
           GROUP_CONCAT(DISTINCT s.nombre_sector ORDER BY s.nombre_sector SEPARATOR ', ') AS sectores,
           GROUP_CONCAT(CONCAT(vi.id_via, '~', vi.tipo_via, '~', vi.nombre_via, '~',
                               COALESCE(TIME_FORMAT(pv.hora_programada, '%H:%i'), ''))
                        ORDER BY pv.orden, vi.nombre_via SEPARATOR '||') AS vias
    FROM programacion p
    JOIN camion ca ON ca.id_camion = p.id_camion
    LEFT JOIN programacion_via pv ON pv.id_programacion = p.id_programacion
    LEFT JOIN via vi ON vi.id_via = pv.id_via
    LEFT JOIN sector s ON s.id_sector = vi.id_sector
    WHERE p.fecha_programacion >= CURDATE()
      AND p.estado IN ('PUBLICADA', 'EN_EJECUCION', 'CANCELADA')
    GROUP BY p.id_programacion, p.fecha_programacion, p.turno, p.estado, ca.placa
    ORDER BY p.fecha_programacion, FIELD(p.turno, 'MANANA', 'TARDE'), p.id_programacion
    LIMIT 60
")->fetchAll();

$progPorFecha = [];
foreach ($programaciones as $p) {
    $progPorFecha[$p['fecha_programacion']][] = $p;
}

$cortes = [];
$estadoPorSector = [];
try {
    $cortes = $db->query("
        SELECT c.*, i.nombre AS infraestructura,
               GROUP_CONCAT(DISTINCT s.nombre_sector ORDER BY s.nombre_sector SEPARATOR ', ') AS sectores,
               GROUP_CONCAT(DISTINCT s.id_sector ORDER BY s.id_sector SEPARATOR ',') AS sector_ids
        FROM corte_servicio c
        LEFT JOIN infraestructura i ON i.id_infraestructura = c.id_infraestructura
        LEFT JOIN corte_sector cs ON cs.id_corte = c.id_corte
        LEFT JOIN sector s ON s.id_sector = cs.id_sector
        WHERE c.estado IN ('PROGRAMADO','ACTIVO')
        GROUP BY c.id_corte
        ORDER BY c.estado='ACTIVO' DESC, c.fecha_inicio ASC
        LIMIT 20
    ")->fetchAll();
    foreach ($cortes as $c) {
        foreach (array_filter(explode(',', (string)$c['sector_ids'])) as $sid) {
            $sid = (int)$sid;
            if (!isset($estadoPorSector[$sid]) || $c['estado'] === 'ACTIVO') {
                $estadoPorSector[$sid] = $c;
            }
        }
    }
} catch (Throwable $e) {
    $cortes = []; // migracion aun no aplicada
}

$sectoresEstado = $db->query("SELECT id_sector, nombre_sector FROM sector WHERE estado='ACTIVO' ORDER BY nombre_sector")->fetchAll();

$zonas = [];
try { $zonas = $db->query("SELECT z.*, s.nombre_sector FROM zona_abastecimiento z JOIN sector s ON s.id_sector=z.id_sector WHERE z.estado='ACTIVO' ORDER BY s.nombre_sector, z.nombre")->fetchAll(); } catch (Throwable $e) { $zonas = []; }

$díasSemana = ['Domingo', 'Lunes', 'Martes', 'Miercoles', 'Jueves', 'Viernes', 'Sabado'];
$hoyISO = date('Y-m-d');
$mananaISO = date('Y-m-d', strtotime('+1 day'));
$etiquetaFecha = function (string $fecha) use ($díasSemana, $hoyISO, $mananaISO): string {
    if ($fecha === $hoyISO) { return 'Hoy'; }
    if ($fecha === $mananaISO) { return 'Manana'; }
    return $díasSemana[(int)date('w', strtotime($fecha))];
};
?>
<?php portalHead([
    'titulo' => 'Mi calle',
    'descripcion' => 'Consulte el estado del servicio de agua potable en su calle: cortes, avisos y programación de cisternas en Pampas.',
]); ?>
        <section class="portal-hero">
            <p class="eyebrow">Consulta rápida</p>
            <h1>¿Cuál es el estado del servicio en mi calle?</h1>
            <p class="hero-text">Elija su sector y su calle para ver el estado del servicio, cortes, avisos y reparto por cisterna cuando haya contingencia.</p>

            <div id="ultima-calle" class="last-street" hidden>
                <i class="fa-solid fa-clock-rotate-left"></i>
                <span>Su última consulta: <a id="ultima-calle-link" href="#"></a></span>
            </div>

            <form method="GET" action="<?php echo BASE_URL; ?>/portal/via.php" class="hero-form">
                <div class="form-group">
                    <label for="id">Sector y calle</label>
                    <select id="id" name="id" class="form-control" required>
                        <option value="">Seleccione su calle</option>
                        <?php foreach ($viasPorSector as $sector => $vias): ?>
                        <optgroup label="<?php echo sanitize($sector); ?>">
                            <?php foreach ($vias as $v): ?>
                            <option value="<?php echo (int)$v['id_via']; ?>"><?php echo sanitize(nombreViaCompleto($v)); ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-lg">Ver mi calle</button>
            </form>

            <div class="hero-actions">
                <a href="<?php echo BASE_URL; ?>/portal/mapa.php"><i class="fa-solid fa-map-location-dot"></i> Mapa de vías</a>
                <a href="<?php echo BASE_URL; ?>/portal/consulta.php"><i class="fa-solid fa-file-signature"></i> Registrar un reclamo</a>
            </div>
        </section>

        <div class="portal-card">
            <div class="portal-card-header">
                <h2><i class="fa-solid fa-signal" style="color:#b9852a; margin-right:7px;"></i>Estado del servicio por sector <span style="font-size:0.75rem; color:#6b7280; font-weight:500; margin-left:8px;">Ciudad de Pampas (gestión municipal, sin cobro por consumo)</span></h2>
            </div>
            <div class="portal-card-body">
                <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:12px;">
                    <?php foreach ($sectoresEstado as $s): $sid=(int)$s['id_sector']; $c=$estadoPorSector[$sid] ?? null; $hayCorte = (bool)$c; $cisterna = $hayCorte && !empty($c['activa_cisterna']); ?>
                    <div style="border:1px solid <?php echo $hayCorte ? ($cisterna ? '#f0d9a8' : '#f2caca') : '#d7e8d7'; ?>; background:<?php echo $hayCorte ? ($cisterna ? '#fffaf0' : '#fff7f7') : '#f7fbf7'; ?>; border-radius:8px; padding:14px;">
                        <div style="font-weight:700; color:#1f2937; margin-bottom:6px;"><?php echo sanitize($s['nombre_sector']); ?></div>
                        <?php if (!$hayCorte): ?>
                            <div style="font-size:0.9rem; color:#2f6b3a;"><i class="fa-solid fa-circle-check" style="margin-right:6px;"></i>Servicio normal</div>
                            <div style="font-size:0.78rem; color:#6b7280; margin-top:4px;">Sin cortes registrados.</div>
                        <?php else: ?>
                            <div style="font-size:0.9rem; color:<?php echo $cisterna ? '#9a6700' : '#b42318'; ?>; font-weight:600;">
                                <i class="fa-solid <?php echo $cisterna ? 'fa-truck-droplet' : 'fa-triangle-exclamation'; ?>" style="margin-right:6px;"></i>
                                <?php echo $cisterna ? 'Corte + cisterna' : ($c['estado']==='ACTIVO' ? 'Corte activo' : 'Corte programado'); ?>
                            </div>
                            <div style="font-size:0.78rem; color:#6b7280; margin-top:4px;"><?php echo sanitize(mb_strimwidth($c['motivo'],0,70,'...')); ?></div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                    <?php if (empty($sectoresEstado)): ?>
                    <p class="prog-empty">No hay sectores registrados.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if ($cortes): ?>
        <div class="portal-card">
            <div class="portal-card-header">
                <h2><i class="fa-solid fa-triangle-exclamation" style="color:#c0392b; margin-right:7px;"></i>Cortes y contingencias</h2>
            </div>
            <div class="portal-card-body">
                <?php foreach ($cortes as $c): $cisterna = !empty($c['activa_cisterna']); ?>
                <div style="border-left:4px solid <?php echo $cisterna ? '#d4a017' : '#c0392b'; ?>; background:#faf9f6; padding:14px 16px; border-radius:4px; margin-bottom:12px;">
                    <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap; margin-bottom:6px;">
                        <span class="badge <?php echo $c['estado']==='ACTIVO' ? 'badge-danger' : 'badge-warning'; ?>"><?php echo sanitize($c['estado']); ?></span>
                        <span class="badge badge-info"><?php echo sanitize($c['tipo']); ?></span>
                        <?php if ($cisterna): ?><span class="badge" style="background:#fff3cd;color:#8a5a00;">Contingencia por cisterna</span><?php endif; ?>
                    </div>
                    <p style="margin:0; font-weight:600; color:#1f2937;"><?php echo sanitize($c['motivo']); ?></p>
                    <p style="margin:6px 0 0; font-size:0.84rem; color:#5f5d55;">
                        <i class="fa-solid fa-location-dot" style="margin-right:4px;"></i><?php echo sanitize($c['sectores'] ?: 'Sectores por confirmar'); ?>
                        &nbsp;|&nbsp; Inicio: <?php echo formatDateTime($c['fecha_inicio']); ?>
                        <?php if (!empty($c['fecha_fin_estimada'])): ?>&nbsp;|&nbsp; Reposición estimada: <?php echo formatDateTime($c['fecha_fin_estimada']); ?><?php endif; ?>
                    </p>
                    <?php if (!empty($c['comunicado'])): ?><p style="margin:8px 0 0; font-size:0.86rem; color:#374151; white-space:pre-line;"><?php echo sanitize($c['comunicado']); ?></p><?php endif; ?>
                    <?php if ($cisterna): ?><p style="margin:8px 0 0; font-size:0.84rem;"><a href="<?php echo BASE_URL; ?>/portal/programacion.php" style="color:#244e58; font-weight:600;">Ver programacion de cisternas</a></p><?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="portal-card">
            <div class="portal-card-header">
                <h2>Programación de cisternas (contingencia) <a class="header-extra" href="<?php echo BASE_URL; ?>/portal/programacion.php">Ver detalle por dia</a></h2>
            </div>
            <div class="portal-card-body">
                <?php if ($progPorFecha): ?>
                <?php foreach ($progPorFecha as $fecha => $items): ?>
                <div class="prog-date">
                    <h3><?php echo $etiquetaFecha($fecha); ?> - <?php echo date('d/m/Y', strtotime($fecha)); ?></h3>
                    <?php foreach ($items as $p): ?>
                    <div class="prog-item">
                        <div class="prog-item-head">
                            <span class="turno"><?php echo $p['turno'] === 'MANANA' ? 'Turno mañana' : 'Turno tarde'; ?></span>
                            <span><i class="fa-solid fa-truck" style="color:#b9852a; margin-right:5px;"></i><?php echo sanitize($p['placa']); ?></span>
                            <span><i class="fa-solid fa-location-dot" style="color:#b9852a; margin-right:5px;"></i><?php echo sanitize($p['sectores'] ?: 'Sin sector'); ?></span>
                            <?php if ($p['estado'] === 'CANCELADA'): ?>
                            <span class="badge badge-danger">Cancelada</span>
                            <?php elseif ($p['estado'] === 'EN_EJECUCION'): ?>
                            <span class="badge badge-warning">En ejecución</span>
                            <?php else: ?>
                            <span class="badge badge-info">Programada</span>
                            <?php endif; ?>
                        </div>
                        <?php if ($p['vias']): ?>
                        <div class="prog-vias">
                            <?php foreach (explode('||', $p['vias']) as $parte): ?>
                            <?php $datosVia = explode('~', $parte); if (count($datosVia) < 2) { continue; } ?>
                            <a href="<?php echo BASE_URL; ?>/portal/via.php?id=<?php echo (int)$datosVia[0]; ?>">
                                <?php echo sanitize(nombreViaCompleto($datosVia[1] ?? '', $datosVia[2] ?? '')); ?>
                                <?php if (!empty($datosVia[3])): ?> - <?php echo sanitize($datosVia[3]); ?><?php endif; ?>
                            </a>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endforeach; ?>
                <?php else: ?>
                <p class="prog-empty">No hay reparto por cisterna programado por ahora. Cuando exista un corte o escasez, aquí se mostrará la contingencia.</p>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($zonas): ?>
        <div class="portal-card">
            <div class="portal-card-header">
                <h2><i class="fa-solid fa-clock" style="color:#b9852a; margin-right:7px;"></i>Horarios referenciales por zona/sector</h2>
            </div>
            <div class="portal-card-body">
                <div class="portal-table-wrap"><table class="portal-table"><thead><tr><th>Sector</th><th>Zona</th><th>Días</th><th>Horario</th></tr></thead><tbody>
                <?php foreach ($zonas as $z): ?><tr><td><?php echo sanitize($z['nombre_sector']); ?></td><td><?php echo sanitize($z['nombre']); ?></td><td><?php echo sanitize($z['dias'] ?: '-'); ?></td><td><?php echo ($z['hora_inicio'] && $z['hora_fin']) ? sanitize(substr($z['hora_inicio'],0,5).' - '.substr($z['hora_fin'],0,5)) : 'Por confirmar'; ?></td></tr><?php endforeach; ?>
                </tbody></table></div>
                <p style="margin-top:10px; font-size:0.8rem; color:#6b7280;">Horario informativo (sujeto a cortes/mantenimiento). El servicio es gestionado por la MPT; no implica cobro por consumo.</p>
            </div>
        </div>
        <?php endif; ?>
        <?php if ($avisos): ?>
        <div class="portal-card">
            <div class="portal-card-header">
                <h2><i class="fa-solid fa-bullhorn" style="color:#b9852a; margin-right:7px;"></i>Avisos vigentes</h2>
            </div>
            <div class="portal-card-body">
                <?php foreach ($avisos as $a): ?>
                <div style="border-left:3px solid #b9852a; background:#fbf7ee; padding:12px 14px; border-radius:4px; margin-bottom:10px;">
                    <p style="margin:0; white-space:pre-line;"><?php echo sanitize($a['texto']); ?></p>
                    <p style="margin:6px 0 0; font-size:0.8rem; color:#5f5d55;">
                        <?php echo $a['nombre_sector'] ? sanitize($a['nombre_sector']) : 'Todos los sectores'; ?>
                        - <?php echo formatDateTime($a['fecha_publicacion']); ?>
                    </p>
                </div>
                <?php endforeach; ?>
                <a href="<?php echo BASE_URL; ?>/portal/avisos.php" class="btn btn-secondary">Ver todos los avisos</a>
            </div>
        </div>
        <?php endif; ?>

        <div class="info-box">
            <h3><i class="fa-solid fa-map-location-dot" style="color:#b9852a; margin-right:6px;"></i>Sectores de la ciudad de Pampas</h3>
            <p><?php echo sanitize($sectoresAtendidos !== '' ? $sectoresAtendidos : 'Información de sectores en actualización'); ?>.</p>
            <p style="margin-top:6px;">Si su calle no aparece en la lista, registrela mediante un <a href="<?php echo BASE_URL; ?>/portal/consulta.php">reclamo</a>.</p>
        </div>
    <script>
    (function () {
        try {
            var ultima = JSON.parse(localStorage.getItem('sigraUltimaCalle') || 'null');
            if (!ultima || !ultima.id || !ultima.nombre) return;
            var enlace = document.getElementById('ultima-calle-link');
            enlace.textContent = ultima.nombre;
            enlace.href = '<?php echo BASE_URL; ?>/portal/via.php?id=' + encodeURIComponent(ultima.id);
            document.getElementById('ultima-calle').hidden = false;
            var select = document.getElementById('id');
            if (select) {
                for (var i = 0; i < select.options.length; i++) {
                    if (select.options[i].value === String(ultima.id)) { select.selectedIndex = i; break; }
                }
            }
        } catch (e) {}
    })();
    </script>
<?php portalFoot(); ?>
