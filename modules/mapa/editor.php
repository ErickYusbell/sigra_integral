<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/mapa.php';
requireLogin();
requireRole(['Administrador', 'Operador']);

$db = getDB();
$idVia = (int)($_GET['id'] ?? $_POST['id_via'] ?? 0);
$mensaje = null;

$viasOpciones = $db->query("
    SELECT v.id_via, v.nombre_via, v.tipo_via, v.geometria, s.nombre_sector
    FROM via v JOIN sector s ON s.id_sector = v.id_sector
    WHERE v.estado = 'ACTIVO'
    ORDER BY s.nombre_sector, v.nombre_via
")->fetchAll();

if (!$idVia && $viasOpciones) {
    foreach ($viasOpciones as $v) {
        if (!$v['geometria']) { $idVia = (int)$v['id_via']; break; }
    }
    $idVia = $idVia ?: (int)$viasOpciones[0]['id_via'];
}

$stmt = $db->prepare("
    SELECT v.*, s.nombre_sector
    FROM via v JOIN sector s ON s.id_sector = v.id_sector
    WHERE v.id_via = ?
");
$stmt->execute([$idVia]);
$via = $stmt->fetch();

if (!$via) {
    setFlash('danger', 'Seleccione una vía válida.');
    header('Location: ' . BASE_URL . '/modules/mapa/index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? 'guardar';

    if ($accion === 'limpiar') {
        $db->prepare("UPDATE via SET geometria = NULL WHERE id_via = ?")->execute([$idVia]);
        auditLog('via', $idVia, 'UPDATE', ['geometria' => 'presente'], ['geometria' => null]);
        setFlash('success', 'Trazo eliminado para ' . $via['tipo_via'] . ' ' . $via['nombre_via'] . '.');
        header('Location: ' . BASE_URL . '/modules/mapa/editor.php?id=' . $idVia);
        exit;
    }

    $entrada = trim((string)($_POST['geometria'] ?? ''));
    $geo = mapaGeometriaValida($entrada);
    if ($entrada === '') {
        setFlash('danger', 'Dibuje al menos dos puntos sobre el mapa antes de guardar.');
    } elseif ($geo === null) {
        setFlash('danger', 'El trazo no es válido: use entre 2 y 200 puntos dentro del ámbito de Pampas.');
    } else {
        $json = json_encode($geo);
        $antes = $via['geometria'] ? 'presente' : null;
        $db->prepare("UPDATE via SET geometria = ? WHERE id_via = ?")->execute([$json, $idVia]);
        auditLog('via', $idVia, 'UPDATE', ['geometria' => $antes], ['geometria' => 'actualizada', 'puntos' => count($geo['coordinates'])]);
        setFlash('success', 'Trazo guardado (' . count($geo['coordinates']) . ' puntos).');
    }
    header('Location: ' . BASE_URL . '/modules/mapa/editor.php?id=' . $idVia);
    exit;
}

$geoActual = mapaGeometriaValida($via['geometria']);
$totalConTrazo = 0;
foreach ($viasOpciones as $v) {
    if (mapaGeometriaValida($v['geometria'])) { $totalConTrazo++; }
}

$usarMapa = true;
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Editor de trazos</h1>
        <p class="text-gray-500">Dibuje la calle con clics sobre el mapa. Los trazos son propios y quedan guardados en el padrón (RF-01, RNF-13).</p>
    </div>
    <a href="<?php echo BASE_URL; ?>/modules/mapa/index.php" class="bg-gray-100 hover:bg-gray-200 text-gray-600 px-4 py-2 rounded-lg font-bold text-sm">
        <i class="fa-solid fa-map mr-2"></i> Ver mapa
    </a>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
    <div class="xl:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div id="mapa-editor" class="w-full bg-gray-100" style="height: 540px;"></div>
        <div id="mapa-error" class="hidden p-4 text-sm text-amber-800 bg-amber-50 border-t border-amber-200">
            <i class="fa-solid fa-triangle-exclamation mr-2"></i> No se pudo cargar el mapa. Use “Importador CSV” o edite el GeoJSON por otra vía.
        </div>
    </div>

    <div class="space-y-5">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-5 border-b border-gray-100 bg-gray-50/50">
                <h2 class="font-bold text-gray-700"><i class="fa-solid fa-route mr-2 text-blue-600"></i>Vía a dibujar</h2>
            </div>
            <form method="GET" class="p-5">
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Vía</label>
                <select name="id" onchange="this.form.submit()" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                    <?php foreach ($viasOpciones as $v): ?>
                    <option value="<?php echo (int)$v['id_via']; ?>" <?php echo (int)$v['id_via'] === $idVia ? 'selected' : ''; ?>>
                        <?php echo sanitize($v['nombre_sector'] . ' · ' . $v['tipo_via'] . ' ' . $v['nombre_via']); ?><?php echo $v['geometria'] ? ' (con trazo)' : ''; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </form>
            <div class="px-5 pb-5 text-sm">
                <p class="font-bold text-gray-800"><?php echo sanitize($via['tipo_via'] . ' ' . $via['nombre_via']); ?></p>
                <p class="text-gray-500"><?php echo sanitize($via['nombre_sector']); ?></p>
                <div class="mt-2 flex flex-wrap gap-2 text-[11px] font-bold">
                    <span class="<?php echo $via['prioridad'] === 'ALTA' ? 'bg-amber-100 text-amber-700' : 'bg-gray-100 text-gray-600'; ?> px-2 py-1 rounded-full">Prioridad <?php echo sanitize($via['prioridad']); ?></span>
                    <span class="<?php echo $geoActual ? 'bg-green-100 text-green-700' : 'bg-red-50 text-red-600'; ?> px-2 py-1 rounded-full"><?php echo $geoActual ? 'Con trazo (' . count($geoActual['coordinates']) . ' puntos)' : 'Sin trazo'; ?></span>
                    <span class="bg-gray-100 text-gray-600 px-2 py-1 rounded-full"><?php echo $totalConTrazo; ?>/<?php echo count($viasOpciones); ?> vías dibujadas</span>
                </div>
            </div>
        </div>

        <form method="POST" id="form-trazo" class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-5 border-b border-gray-100 bg-gray-50/50">
                <h2 class="font-bold text-gray-700"><i class="fa-solid fa-pen-ruler mr-2 text-blue-600"></i>Trazo</h2>
                <p class="text-xs text-gray-400 mt-1">Haga clic para agregar puntos en el sentido de la calle.</p>
            </div>
            <div class="p-5 space-y-3">
                <input type="hidden" name="id_via" value="<?php echo $idVia; ?>">
                <input type="hidden" name="geometria" id="geometria" value="<?php echo $geoActual ? sanitize(json_encode($geoActual)) : ''; ?>">
                <div class="flex items-center justify-between text-xs">
                    <span class="text-gray-500">Puntos dibujados</span>
                    <span id="contador-puntos" class="font-bold text-gray-800"><?php echo $geoActual ? count($geoActual['coordinates']) : 0; ?></span>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" id="btn-deshacer" class="bg-gray-100 hover:bg-gray-200 text-gray-600 text-xs font-bold py-2 rounded-lg"><i class="fa-solid fa-rotate-left mr-1"></i> Deshacer</button>
                    <button type="button" id="btn-limpiar" class="bg-gray-100 hover:bg-gray-200 text-gray-600 text-xs font-bold py-2 rounded-lg"><i class="fa-solid fa-eraser mr-1"></i> Limpiar</button>
                </div>
                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2.5 rounded-lg shadow-sm">
                    <i class="fa-solid fa-floppy-disk mr-2"></i> Guardar trazo
                </button>
                <?php if ($geoActual): ?>
                <button type="submit" name="accion" value="limpiar" formnovalidate
                        onclick="return confirm('¿Eliminar el trazo registrado de esta vía?');"
                        class="w-full bg-red-50 hover:bg-red-100 text-red-600 text-xs font-bold py-2 rounded-lg">
                    <i class="fa-solid fa-trash-can mr-1"></i> Eliminar trazo guardado
                </button>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
    const actual = <?php echo json_encode($geoActual); ?>;
    const err = document.getElementById('mapa-error');
    if (typeof L === 'undefined') {
        err.classList.remove('hidden');
        return;
    }

    const centro = actual && actual.coordinates.length
        ? [actual.coordinates[0][1], actual.coordinates[0][0]]
        : [-12.3985, -74.8680];
    const map = L.map('mapa-editor').setView(centro, actual ? 17 : 15);
    const tiles = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);
    tiles.on('tileerror', function () { err.classList.remove('hidden'); });

    let puntos = actual ? actual.coordinates.map(p => [p[1], p[0]]) : [];
    let linea = null;
    const marcadores = L.layerGroup().addTo(map);

    function pintar(ajustar) {
        marcadores.clearLayers();
        if (linea) { map.removeLayer(linea); linea = null; }
        puntos.forEach((p, i) => {
            L.circleMarker(p, { radius: 5, color: '#1f5b66', fillColor: '#ffffff', fillOpacity: 1, weight: 2 })
                .addTo(marcadores)
                .bindTooltip(String(i + 1), { permanent: false });
        });
        if (puntos.length >= 2) {
            linea = L.polyline(puntos, { color: '#1f5b66', weight: 6, lineCap: 'round' }).addTo(map);
            if (ajustar) { map.fitBounds(linea.getBounds(), { padding: [30, 30], maxZoom: 18 }); }
        }
        document.getElementById('contador-puntos').textContent = puntos.length;
        document.getElementById('geometria').value = puntos.length >= 2
            ? JSON.stringify({ type: 'LineString', coordinates: puntos.map(p => [Number(p[1].toFixed(6)), Number(p[0].toFixed(6))]) })
            : '';
    }

    map.on('click', function (e) {
        puntos.push([e.latlng.lat, e.latlng.lng]);
        pintar(false);
    });

    document.getElementById('btn-deshacer').addEventListener('click', function () {
        puntos.pop();
        pintar(false);
    });
    document.getElementById('btn-limpiar').addEventListener('click', function () {
        puntos = [];
        pintar(false);
    });

    pintar(Boolean(actual));
})();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
