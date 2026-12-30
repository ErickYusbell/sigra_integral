<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/../includes/mapa.php';

$db = getDB();
$cssVer = filemtime(__DIR__ . '/assets/css/portal.css');
$jsVer = filemtime(__DIR__ . '/../assets/js/mapa-calles.js');
$geoVer = mapaCallesVersion($db);
$fecha = date('Y-m-d');
$vias = mapaViasEstado($db, $fecha);

$estados = ['EN_PROCESO', 'COMPLETA', 'PARCIAL', 'SIN_CIERRE', 'PENDIENTE', 'NO_PROGRAMADA'];
$conteo = array_fill_keys($estados, 0);
$sectores = [];
foreach ($vias as $v) {
    $conteo[$v['estado']] = ($conteo[$v['estado']] ?? 0) + 1;
    $sectores[$v['id_sector']] = $v['nombre_sector'];
}
asort($sectores);

$badges = [
    'EN_PROCESO' => 'badge-info',
    'COMPLETA' => 'badge-success',
    'PARCIAL' => 'badge-warning',
    'SIN_CIERRE' => 'badge-danger',
    'PENDIENTE' => 'badge-primary',
    'NO_PROGRAMADA' => 'badge',
];

$viasMapa = [];
foreach ($vias as $v) {
    $viasMapa[] = [
        'id' => (int)$v['id_via'],
        'nombre' => nombreViaCompleto($v),
        'sector' => $v['nombre_sector'],
        'sector_id' => (int)$v['id_sector'],
        'estado' => $v['estado'],
        'color' => $v['color'],
        'etiqueta' => mapaEtiquetaEstado($v['estado']),
        'hora' => $v['hora_programada'] ? substr($v['hora_programada'], 0, 5) : null,
        'enlace' => BASE_URL . '/portal/via.php?id=' . (int)$v['id_via'],
        'enlace_texto' => 'Ver mi calle',
    ];
}

$idDestacar = (int)($_GET['via'] ?? 0);
$destacada = null;
$viaDestacada = null;
if ($idDestacar > 0) {
    foreach ($vias as $v) {
        if ((int)$v['id_via'] === $idDestacar) {
            $destacada = nombreViaCompleto($v);
            $viaDestacada = $v;
            break;
        }
    }
}
?>
<?php portalHead([
    'titulo' => 'Mapa de vías',
    'descripcion' => 'Ubique su calle en el mapa de Pampas y consulte el estado del reparto de agua.',
    'head' => '<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">',
]); ?>
<?php portalPageHeader('Mapa de vías', 'Ubique su calle y consulte el estado del reparto.'); ?>

        <?php if ($viaDestacada): ?>
        <div class="info-box">
            <h3><i class="fa-solid fa-road" style="color:#b9852a; margin-right:6px;"></i><?php echo sanitize($destacada); ?></h3>
            <p>La calle consultada está resaltada en ocre dentro del mapa. <a href="<?php echo BASE_URL; ?>/portal/via.php?id=<?php echo (int)$viaDestacada['id_via']; ?>">Ver su programación</a>.</p>
        </div>
        <?php else: ?>
        <div class="info-box">
            <h3><i class="fa-solid fa-circle-info" style="color:#b9852a; margin-right:6px;"></i>Estado del reparto de hoy</h3>
            <p>El mapa dibuja la red de calles de Pampas y colorea las vías según el estado del reparto del <?php echo formatDate($fecha); ?>. Puede filtrar por sector o por estado; la lista inferior conserva toda la información.</p>
        </div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-box">
                <div class="number"><?php echo (int)$conteo['EN_PROCESO']; ?></div>
                <div class="label">Atendiendo ahora</div>
            </div>
            <div class="stat-box">
                <div class="number"><?php echo (int)$conteo['COMPLETA']; ?></div>
                <div class="label">Vías atendidas</div>
            </div>
            <div class="stat-box">
                <div class="number"><?php echo (int)$conteo['PENDIENTE']; ?></div>
                <div class="label">Programadas</div>
            </div>
            <div class="stat-box">
                <div class="number"><?php echo (int)($conteo['PARCIAL'] + $conteo['SIN_CIERRE']); ?></div>
                <div class="label">Con incidencia</div>
            </div>
        </div>

        <div class="portal-card">
            <div class="portal-card-header">
                <h2>Mapa de vías - <?php echo formatDate($fecha); ?></h2>
            </div>
            <div class="portal-card-body">
                <div class="mapa-toolbar">
                    <div>
                        <label for="filtroSector">Sector</label>
                        <select id="filtroSector">
                            <option value="">Todos los sectores</option>
                            <?php foreach ($sectores as $id => $nombre): ?>
                            <option value="<?php echo (int)$id; ?>"><?php echo sanitize($nombre); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="filtroEstado">Estado</label>
                        <select id="filtroEstado">
                            <option value="">Todos los estados</option>
                            <?php foreach ($estados as $e): ?>
                            <option value="<?php echo $e; ?>"><?php echo sanitize(mapaEtiquetaEstado($e)); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="aviso-mapa" id="avisoMapa" hidden></div>
                <div id="mapa-publico"></div>

                <div class="leyenda">
                    <?php foreach ($estados as $e): ?>
                    <span><i style="background:<?php echo mapaColorEstado($e); ?>"></i><?php echo sanitize(mapaEtiquetaEstado($e)); ?></span>
                    <?php endforeach; ?>
                    <span><i style="background:#2b616c;opacity:.85"></i>Sector seleccionado</span>
                </div>
                <p class="mapa-leyenda">Red vial urbana de Pampas: © OpenStreetMap. Mediante el botón de capas puede cambiar el fondo al Plano de Desarrollo Urbano 2006-2015. Solo se muestra el casco urbano y sus barrios. Al elegir un sector se iluminan sus calles; las avenidas largas se muestran con su barrio, estimado por cercanía a las vías registradas.</p>
            </div>
        </div>

        <div class="portal-card">
            <div class="portal-card-header">
                <h2>Listado de vías</h2>
            </div>
            <div class="portal-card-body">
                <div class="portal-table-wrap">
                <table class="portal-table" id="tablaVias">
                    <thead>
                        <tr>
                            <th>Vía</th>
                            <th>Sector</th>
                            <th>Hora</th>
                            <th>Estado</th>
                            <th>Detalle</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($vias as $v): ?>
                        <tr data-sector="<?php echo (int)$v['id_sector']; ?>" data-estado="<?php echo $v['estado']; ?>">
                            <td><strong><?php echo sanitize(nombreViaCompleto($v)); ?></strong></td>
                            <td><?php echo sanitize($v['nombre_sector']); ?></td>
                            <td><?php echo $v['hora_programada'] ? substr($v['hora_programada'], 0, 5) : '—'; ?></td>
                            <td><span class="badge <?php echo $badges[$v['estado']] ?? 'badge'; ?>"><?php echo sanitize(mapaEtiquetaEstado($v['estado'])); ?></span></td>
                            <td><a href="<?php echo BASE_URL; ?>/portal/via.php?id=<?php echo (int)$v['id_via']; ?>">Ver mi calle</a></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
                <?php if (!$vias): ?>
                <p style="text-align:center; color:#5f5d55; padding:20px;">No hay vías activas registradas.</p>
                <?php endif; ?>
            </div>
        </div>
    <script>
    window.SIGRA_PORTAL = {
        base: <?php echo json_encode(BASE_URL); ?>,
        geoUrl: <?php echo json_encode(BASE_URL . '/portal/calles_mapa.php?v=' . $geoVer); ?>
    };
    </script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="<?php echo BASE_URL; ?>/assets/js/mapa-calles.js?v=<?php echo $jsVer; ?>"></script>
    <script>
    (function () {
        var viasMapa = <?php echo json_encode($viasMapa, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP); ?>;
        var destacada = <?php echo json_encode($destacada, JSON_UNESCAPED_UNICODE); ?>;
        var filtroSector = document.getElementById('filtroSector');
        var filtroEstado = document.getElementById('filtroEstado');
        var filas = Array.prototype.slice.call(document.querySelectorAll('#tablaVias tbody tr'));

        var api = window.sigraMapaCalles({
            id: 'mapa-publico',
            nota: 'avisoMapa',
            vias: viasMapa,
            seleccion: destacada
        });

        function visibles() {
            return viasMapa.filter(function (v) {
                var okSector = !filtroSector.value || String(v.sector_id) === String(filtroSector.value);
                var okEstado = !filtroEstado.value || v.estado === filtroEstado.value;
                return okSector && okEstado;
            });
        }

        function dibujar() {
            filas.forEach(function (fila) {
                var okSector = !filtroSector.value || fila.getAttribute('data-sector') === String(filtroSector.value);
                var okEstado = !filtroEstado.value || fila.getAttribute('data-estado') === filtroEstado.value;
                fila.style.display = (okSector && okEstado) ? '' : 'none';
            });
            if (api) {
                api.refrescar(visibles());
                api.sector(filtroSector.value || null);
            }
        }

        filtroSector.addEventListener('change', dibujar);
        filtroEstado.addEventListener('change', dibujar);
    })();
    </script>
<?php portalFoot(); ?>
