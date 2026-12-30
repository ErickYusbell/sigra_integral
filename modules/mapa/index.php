<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/mapa.php';
requireLogin();
requireRole(['Administrador', 'Operador', 'Campo', 'Consulta']);

$db = getDB();
$fecha = date('Y-m-d');
$viasMapa = mapaViasEstado($db, $fecha);
$puedeEditar = in_array($_SESSION['user_role'], ['Administrador', 'Operador'], true);

$sectores = [];
$conteo = ['EN_PROCESO' => 0, 'COMPLETA' => 0, 'PARCIAL' => 0, 'SIN_CIERRE' => 0, 'PENDIENTE' => 0, 'NO_PROGRAMADA' => 0];
foreach ($viasMapa as $v) {
    $sectores[$v['id_sector']] = $v['nombre_sector'];
    $conteo[$v['estado']] = ($conteo[$v['estado']] ?? 0) + 1;
}
asort($sectores);

$viasJs = [];
foreach ($viasMapa as $v) {
    $viasJs[] = [
        'id' => (int)$v['id_via'],
        'nombre' => $v['nombre_via'],
        'sector' => $v['nombre_sector'],
        'sector_id' => (int)$v['id_sector'],
        'estado' => $v['estado'],
        'color' => $v['color'],
        'etiqueta' => mapaEtiquetaEstado($v['estado']),
        'hora' => $v['hora_programada'] ? substr($v['hora_programada'], 0, 5) : null,
        'geometria' => $v['geometria'],
        'enlace' => $v['id_programacion']
            ? BASE_URL . '/modules/viajes/operar.php?id_programacion=' . (int)$v['id_programacion'] . '&via=' . (int)$v['id_programacion_via']
            : null,
        'enlace_texto' => 'Abrir jornada',
    ];
}

$jsVer = filemtime(__DIR__ . '/../../assets/js/mapa-calles.js');
$geoVer = mapaCallesVersion($db);
$usarMapa = true;
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Mapa de vías</h1>
        <p class="text-gray-500">Estado del reparto de hoy, <?php echo formatDate($fecha); ?>. Red vial completa y búsqueda por calle.</p>
    </div>
    <div class="flex flex-wrap gap-2 text-[11px] font-bold">
        <span class="bg-blue-100 text-blue-700 px-2.5 py-1.5 rounded-full"><?php echo $conteo['EN_PROCESO']; ?> atendiendo</span>
        <span class="bg-purple-100 text-purple-700 px-2.5 py-1.5 rounded-full"><?php echo $conteo['PENDIENTE']; ?> programadas</span>
        <span class="bg-green-100 text-green-700 px-2.5 py-1.5 rounded-full"><?php echo $conteo['COMPLETA']; ?> atendidas</span>
        <span class="bg-amber-100 text-amber-700 px-2.5 py-1.5 rounded-full"><?php echo $conteo['PARCIAL']; ?> parciales</span>
        <span class="bg-red-100 text-red-700 px-2.5 py-1.5 rounded-full"><?php echo $conteo['SIN_CIERRE']; ?> sin cierre</span>
    </div>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-6">
    <div class="p-4 border-b border-gray-100 bg-gray-50/50">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
            <div>
                <label class="block text-[11px] font-semibold text-gray-400 uppercase mb-1">Sector</label>
                <select id="f-sector" class="w-full bg-white border border-gray-200 text-gray-700 text-sm rounded-lg p-2">
                    <option value="">Todos</option>
                    <?php foreach ($sectores as $idSec => $nombreSec): ?>
                    <option value="<?php echo (int)$idSec; ?>"><?php echo sanitize($nombreSec); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-gray-400 uppercase mb-1">Estado</label>
                <select id="f-estado" class="w-full bg-white border border-gray-200 text-gray-700 text-sm rounded-lg p-2">
                    <option value="">Todos</option>
                    <option value="EN_PROCESO">Atendiendo ahora</option>
                    <option value="PENDIENTE">Programada</option>
                    <option value="COMPLETA">Atendida</option>
                    <option value="PARCIAL">Parcial</option>
                    <option value="SIN_CIERRE">Sin cierre</option>
                    <option value="NO_PROGRAMADA">No programada hoy</option>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-gray-400 uppercase mb-1">Buscar calle</label>
                <input type="search" id="f-buscar" list="lista-vias" placeholder="Jr. Bolognesi"
                       class="w-full bg-white border border-gray-200 text-gray-700 text-sm rounded-lg p-2">
                <datalist id="lista-vias"></datalist>
            </div>
            <div class="flex gap-2">
                <button type="button" id="btn-ubicar" class="flex-1 bg-gray-800 hover:bg-gray-900 text-white text-sm font-bold py-2.5 px-4 rounded-lg min-h-[42px]">
                    <i class="fa-solid fa-location-crosshairs mr-2"></i>Ubicar
                </button>
                <button type="button" id="btn-limpiar" class="bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-bold py-2.5 px-4 rounded-lg min-h-[42px]">
                    Limpiar
                </button>
            </div>
        </div>
        <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2 text-[11px] text-gray-500">
            <span class="flex items-center"><span class="w-4 h-1.5 rounded bg-[#1f5b66] mr-1.5"></span>Atendiendo</span>
            <span class="flex items-center"><span class="w-4 h-1.5 rounded bg-[#4a5d6b] mr-1.5"></span>Programada</span>
            <span class="flex items-center"><span class="w-4 h-1.5 rounded bg-[#2f6244] mr-1.5"></span>Atendida</span>
            <span class="flex items-center"><span class="w-4 h-1.5 rounded bg-[#b9852a] mr-1.5"></span>Parcial</span>
            <span class="flex items-center"><span class="w-4 h-1.5 rounded bg-[#99322b] mr-1.5"></span>Sin cierre</span>
            <span class="flex items-center"><span class="w-4 h-1.5 rounded bg-[#8c8a80] mr-1.5"></span>Sin reparto hoy</span>
            <span class="flex items-center"><span class="w-4 h-1.5 rounded bg-[#b3c0c2] mr-1.5"></span>Otras calles</span>
            <span class="flex items-center"><span class="w-4 h-1.5 rounded mr-1.5" style="background:#2b616c;opacity:.85"></span>Sector seleccionado</span>
        </div>
    </div>

    <div id="mapa-nota" class="hidden mx-4 mt-4 bg-amber-50 border border-amber-200 text-amber-800 rounded-lg p-3 text-sm">
        <i class="fa-solid fa-triangle-exclamation mr-2"></i>
        <span id="mapa-nota-texto"></span>
    </div>
    <div id="mapa" class="w-full bg-gray-100 h-[380px] sm:h-[520px]"></div>
    <div id="mapa-sin-trazo" hidden class="px-4 py-3 text-xs text-gray-500 border-t border-gray-100"></div>
    <div class="px-4 py-3 text-xs text-gray-400 border-t border-gray-100">
        Red vial urbana de Pampas: © OpenStreetMap. El botón de capas (arriba a la derecha) permite cambiar el fondo al Plano de Desarrollo Urbano 2006-2015, referencia de los límites del área urbana. Solo se muestra el casco urbano y sus barrios; se excluyen las carreteras rurales, los pueblos vecinos y las calles al este de la Av. Alameda de los Héroes (otro distrito). Las avenidas largas se muestran con su barrio, estimado por cercanía a las vías registradas.
        <?php if ($puedeEditar): ?>
        <a href="<?php echo BASE_URL; ?>/modules/mapa/editor.php" class="font-semibold text-blue-600 hover:underline">Ajustar trazos dibujados</a>.
        <?php endif; ?>
    </div>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between">
        <h2 class="font-bold text-gray-700"><i class="fa-solid fa-road mr-2 text-blue-600"></i>Vías de hoy</h2>
        <span id="contador-vias" class="text-xs font-semibold text-gray-500"><?php echo count($viasMapa); ?> vía(s)</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold">
                <tr>
                    <th class="px-5 py-3">Vía</th>
                    <th class="px-5 py-3">Sector</th>
                    <th class="px-5 py-3">Hora / turno</th>
                    <th class="px-5 py-3 text-center">Estado</th>
                    <th class="px-5 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($viasMapa as $v): ?>
                <tr class="hover:bg-gray-50/60 fila-via"
                    data-via="<?php echo (int)$v['id_via']; ?>"
                    data-nombre="<?php echo sanitize($v['nombre_via']); ?>"
                    data-sector="<?php echo (int)$v['id_sector']; ?>"
                    data-estado="<?php echo $v['estado']; ?>">
                    <td class="px-5 py-3 font-semibold text-gray-800">
                        <?php if ($v['prioridad'] === 'ALTA'): ?><i class="fa-solid fa-star text-amber-400 mr-1 text-xs" title="Prioridad alta"></i><?php endif; ?>
                        <button type="button" class="text-left hover:text-blue-700 fila-ubicar" data-nombre="<?php echo sanitize($v['nombre_via']); ?>">
                            <?php echo sanitize($v['nombre_via']); ?>
                        </button>
                    </td>
                    <td class="px-5 py-3 text-gray-600"><?php echo sanitize($v['nombre_sector']); ?></td>
                    <td class="px-5 py-3 text-gray-600">
                        <?php if ($v['hora_programada']): ?>
                            <?php echo substr($v['hora_programada'], 0, 5); ?> · <?php echo shiftLabel($v['turno']); ?>
                        <?php else: ?>
                            <span class="text-gray-400">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-5 py-3 text-center">
                        <span class="px-2 py-1 rounded-full text-[11px] font-bold <?php echo mapaBadgeEstado($v['estado']); ?>"><?php echo sanitize(mapaEtiquetaEstado($v['estado'])); ?></span>
                    </td>
                    <td class="px-5 py-3 text-right whitespace-nowrap">
                        <?php if ($v['id_programacion']): ?>
                        <a href="<?php echo BASE_URL; ?>/modules/viajes/operar.php?id_programacion=<?php echo (int)$v['id_programacion']; ?>&via=<?php echo (int)$v['id_programacion_via']; ?>" class="text-xs font-bold text-blue-600 hover:underline">Ver jornada</a>
                        <?php endif; ?>
                        <?php if ($puedeEditar): ?>
                        <a href="<?php echo BASE_URL; ?>/modules/mapa/editor.php?id=<?php echo (int)$v['id_via']; ?>" class="text-xs font-bold text-gray-500 hover:text-gray-800 ml-3">Trazo</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$viasMapa): ?>
                <tr><td colspan="5" class="px-5 py-10 text-center text-gray-400 italic">No hay vías activas registradas.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
window.SIGRA_MAPA = {
    base: <?php echo json_encode(BASE_URL); ?>,
    geoUrl: <?php echo json_encode(BASE_URL . '/portal/calles_mapa.php?v=' . $geoVer); ?>
};
</script>
<script src="<?php echo BASE_URL; ?>/assets/js/mapa-calles.js?v=<?php echo $jsVer; ?>"></script>
<script>
(function () {
    var VIAS = <?php echo json_encode($viasJs, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    var FILAS = Array.prototype.slice.call(document.querySelectorAll('.fila-via'));
    var fSector = document.getElementById('f-sector');
    var fEstado = document.getElementById('f-estado');
    var fBuscar = document.getElementById('f-buscar');
    var contador = document.getElementById('contador-vias');
    var notaCaja = document.getElementById('mapa-nota');
    var notaTexto = document.getElementById('mapa-nota-texto');

    function normaliza(t) {
        return window.sigraClaveCalle ? window.sigraClaveCalle(t) : String(t || '').toLowerCase().trim();
    }

    function aviso(texto) {
        if (!texto) { notaCaja.classList.add('hidden'); return; }
        notaTexto.textContent = texto;
        notaCaja.classList.remove('hidden');
    }

    var api = window.sigraMapaCalles({
        id: 'mapa',
        scroll: true,
        focoTexto: 'Calle ubicada',
        nota: 'mapa-nota-texto',
        notaCaja: 'mapa-nota',
        vias: VIAS,
        alResumir: function (r) {
            var caja = document.getElementById('mapa-sin-trazo');
            if (!r.sinTrazo.length) { caja.hidden = true; return; }
            var lista = r.sinTrazo.slice(0, 6).join(', ');
            caja.textContent = r.sinTrazo.length + ' vía(s) de SIGRA no tienen trazo en el mapa (fuera del casco urbano o sin coincidencia con OpenStreetMap): '
                + lista + (r.sinTrazo.length > 6 ? '…' : '') + '. Se listan abajo.';
            caja.hidden = false;
        }
    });

    if (!api) {
        aviso('El mapa interactivo no está disponible en este navegador. La lista de vías sigue operativa.');
    }

    function claveBuscada() {
        return normaliza(fBuscar.value);
    }

    function pasa(v) {
        var sector = fSector.value;
        var estado = fEstado.value;
        var texto = claveBuscada();
        var okSector = !sector || String(v.sector_id) === sector;
        var okEstado = !estado || v.estado === estado;
        var okTexto = !texto || normaliza(v.nombre).indexOf(texto) !== -1;
        return okSector && okEstado && okTexto;
    }

    function pintar() {
        var visibles = VIAS.filter(pasa);
        var callesSector = 0;
        if (api) {
            api.refrescar(visibles);
            callesSector = api.sector(fSector.value || null);
        }
        FILAS.forEach(function (fila) {
            var mostrar = visibles.some(function (v) { return String(v.id) === fila.dataset.via; });
            fila.style.display = mostrar ? '' : 'none';
        });
        contador.textContent = visibles.length + ' vía(s)'
            + (fSector.value ? ' · ' + callesSector + ' calles del sector en el mapa' : '');
    }

    function ubicar(nombre) {
        var original = nombre || fBuscar.value;
        var texto = normaliza(original);
        if (!texto) { return; }
        var encontradas = VIAS.filter(function (v) { return normaliza(v.nombre).indexOf(texto) !== -1; });
        if (encontradas.length) {
            aviso('');
            fBuscar.value = encontradas[0].nombre;
            pintar();
            if (api) { api.resaltar(encontradas[0].nombre); }
            return;
        }
        var enMapa = api ? api.resaltar(original) : false;
        if (!enMapa) {
            aviso('No hay una calle con ese nombre en el mapa.');
            return;
        }
        aviso('Esa calle está en el mapa, pero no figura como vía de reparto registrada.');
        pintar();
    }

    if (window.sigraCargarCalles) {
        window.sigraCargarCalles().then(function (geo) {
            var nombres = {};
            geo.features.forEach(function (f) {
                var n = f.properties && f.properties.name;
                if (n) { nombres[n] = true; }
            });
            var lista = document.getElementById('lista-vias');
            if (!lista) { return; }
            lista.innerHTML = '';
            Object.keys(nombres).sort().forEach(function (n) {
                var op = document.createElement('option');
                op.value = n;
                lista.appendChild(op);
            });
        });
    }

    fSector.addEventListener('change', pintar);
    fEstado.addEventListener('change', pintar);
    fBuscar.addEventListener('input', function () { aviso(''); pintar(); });
    fBuscar.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); ubicar(); }
    });
    document.getElementById('btn-ubicar').addEventListener('click', function () { ubicar(); });
    document.getElementById('btn-limpiar').addEventListener('click', function () {
        fSector.value = '';
        fEstado.value = '';
        fBuscar.value = '';
        aviso('');
        pintar();
    });
    FILAS.forEach(function (fila) {
        var boton = fila.querySelector('.fila-ubicar');
        if (boton) {
            boton.addEventListener('click', function () { ubicar(boton.dataset.nombre); });
        }
    });
})();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
