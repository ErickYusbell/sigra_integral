/* Mapa de calles (portal ciudadano y panel interno).
   Dibuja la red vial de Pampas desde el catalogo de calles (© OpenStreetMap),
   colorea las vías de SIGRA segun su estado e ilumina las calles del sector
   seleccionado. Requiere Leaflet. */
(function () {
    var cfg = window.SIGRA_MAPA || window.SIGRA_PORTAL || {};
    var BASE = cfg.base || '';
    var GEO_URL = cfg.geoUrl || (BASE + '/assets/data/calles-pampas.geojson');
    var CENTRO = cfg.centro || [-12.395, -74.867];
    var PLANO_URL = BASE + '/assets/img/plano-pampas-2006-2015.png';
    var PLANO_LIMITES = [[-12.412790, -74.881512], [-12.386283, -74.859604]];
    var PERIMETRO_URL = BASE + '/assets/data/perimetro-urbano-pampas.geojson';

    var ORD = { '1ro': '1', primero: '1', '2do': '2', segundo: '2', '3ro': '3', tercero: '3', '4to': '4', cuarto: '4', '9no': '9', noveno: '9' };
    var PREFIJOS = /^(calle|avenida|av|jiron|jr|pasaje|psje|prolongacion|prol|prolog|carretera)\s+/;
    var ALIAS = {
        'horacio zeballos': 'horacio zevallos',
        'manuela abad': 'manuel abad'
    };

    var cache = null;

    function norm(texto) {
        return String(texto == null ? '' : texto).toLowerCase()
            .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .replace(/[.,;:()]/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();
    }

    function clave(nombre) {
        var t = norm(nombre);
        while (PREFIJOS.test(t)) {
            t = t.replace(PREFIJOS, '');
        }
        return t.split(' ').map(function (p) { return ORD[p] || p; }).filter(Boolean).join(' ');
    }

    function clavesDe(nombre) {
        var base = clave(nombre);
        if (ALIAS[base]) {
            return [ALIAS[base]];
        }
        if (base.indexOf(' - ') !== -1) {
            return base.split(' - ').map(clave).filter(Boolean);
        }
        return base ? [base] : [];
    }

    function esc(t) {
        return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function puntosGeo(f) {
        var g = (f && f.geometry) || {};
        var out = [];
        function add(c) { if (c && c.length >= 2) { out.push([c[1], c[0]]); } }
        if (g.type === 'LineString') {
            g.coordinates.forEach(add);
        } else if (g.type === 'MultiLineString') {
            g.coordinates.forEach(function (linea) { linea.forEach(add); });
        }
        return out;
    }

    function cargarGeo() {
        if (!cache) {
            cache = fetch(GEO_URL).then(function (r) {
                if (!r.ok) { throw new Error('geojson'); }
                return r.json();
            });
        }
        return cache;
    }

    function indexar(geo) {
        var idx = {};
        geo.features.forEach(function (f) {
            var nombre = f.properties && f.properties.name;
            if (!nombre) { return; }
            var k = clave(nombre);
            if (!k) { return; }
            (idx[k] = idx[k] || []).push(f);
        });
        return idx;
    }

    function buscar(idx, nombre) {
        var out = [];
        clavesDe(nombre).forEach(function (k) {
            if (idx[k]) {
                out = out.concat(idx[k]);
            }
        });
        return out.filter(function (f, i) { return out.indexOf(f) === i; });
    }

    window.sigraClaveCalle = clave;
    window.sigraCargarCalles = cargarGeo;

    window.sigraMapaCalles = function (opciones) {
        var el = document.getElementById(opciones.id);
        if (!el) { return null; }

        function nota(texto, visible) {
            if (!opciones.nota) { return; }
            var n = document.getElementById(opciones.nota);
            if (!n) { return; }
            if (texto) { n.textContent = texto; }
            n.hidden = !visible;
            if (opciones.notaCaja) {
                var caja = document.getElementById(opciones.notaCaja);
                if (caja) { caja.classList.toggle('hidden', !visible); }
            }
        }

        if (!window.L) {
            nota('El mapa interactivo no está disponible en este navegador. La programación sigue en la lista.', true);
            el.style.display = 'none';
            return null;
        }

        var mapa = L.map(el, { scrollWheelZoom: !!opciones.scroll }).setView(CENTRO, 14);

        var capaOSM = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: 'Mapa base © OpenStreetMap'
        }).addTo(mapa);

        mapa.createPane('plano');
        mapa.getPane('plano').style.zIndex = 250;
        mapa.getPane('plano').style.pointerEvents = 'none';

        var capaPlano = L.imageOverlay(PLANO_URL, PLANO_LIMITES, {
            pane: 'plano',
            opacity: 0.9,
            attribution: 'Plano de Desarrollo Urbano de Pampas 2006-2015'
        });
        capaPlano.on('error', function () {
            nota('No se pudo cargar el plano de referencia. El mapa base de OpenStreetMap sigue disponible.', true);
        });

        L.control.layers({
            'Calles (OpenStreetMap)': capaOSM,
            'Plano 2006-2015': capaPlano
        }, null, { position: 'topright', collapsed: true }).addTo(mapa);

        fetch(PERIMETRO_URL).then(function (r) {
            return r.ok ? r.json() : null;
        }).then(function (geo) {
            if (!geo || !geo.features) { return; }
            L.geoJSON(geo, {
                style: { color: '#8a5f16', weight: 1.5, opacity: 0.5, dashArray: '6 5', fill: false },
                interactive: false
            }).addTo(mapa);
        }).catch(function () {});

        var capaBase = L.layerGroup().addTo(mapa);
        var capaSector = L.layerGroup().addTo(mapa);
        var capaEstado = L.layerGroup().addTo(mapa);
        var capaFoco = L.layerGroup().addTo(mapa);
        var datos = null;
        var sectorPendiente = null;
        var planoActivo = false;

        function estiloOtras() {
            return planoActivo
                ? { color: '#1f5b66', weight: 2, opacity: 0.85 }
                : { color: '#d5d9d6', weight: 1.5, opacity: 0.9 };
        }

        function estiloCalle() {
            return planoActivo
                ? { color: '#2b616c', weight: 3, opacity: 0.9 }
                : { color: '#b3c0c2', weight: 2.5, opacity: 1 };
        }

        function repintarBase() {
            capaBase.eachLayer(function (l) {
                if (!l.setStyle || !l._tono) { return; }
                l.setStyle(l._tono === 'otras' ? estiloOtras() : estiloCalle());
            });
        }

        var planoCentro = L.latLng(
            (PLANO_LIMITES[0][0] + PLANO_LIMITES[1][0]) / 2,
            (PLANO_LIMITES[0][1] + PLANO_LIMITES[1][1]) / 2
        );

        capaPlano.on('add', function () {
            planoActivo = true;
            repintarBase();
            if (mapa.getZoom() < 15) {
                mapa.setView(planoCentro, 15);
            }
        });
        capaPlano.on('remove', function () { planoActivo = false; repintarBase(); });

        function pintarBase(geo) {
            geo.features.forEach(function (f) {
                if (f.properties && f.properties.name) { return; }
                var otras = L.geoJSON(f, { style: estiloOtras(), interactive: false });
                otras._tono = 'otras';
                otras.addTo(capaBase);
            });
            geo.features.forEach(function (f) {
                var p = f.properties || {};
                if (!p.name) { return; }
                var linea = L.geoJSON(f, { style: estiloCalle() });
                linea._tono = 'calle';
                var sectorTxt = p.sector ? esc(p.sector) : 'Sin sector';
                linea.bindTooltip(esc(p.etiqueta || p.name) + '<br><span style="font-size:11px;color:#64748b">' + sectorTxt + '</span>', { sticky: true });
                linea.addTo(capaBase);
            });
        }

        function pintarEstado(vias, avisar) {
            capaEstado.clearLayers();
            if (!datos || !vias) { return; }
            var sinTrazo = [];
            vias.forEach(function (v) {
                var hits = buscar(datos.idx, v.nombre);
                if (!hits.length) { sinTrazo.push(v.nombre); return; }
                hits.forEach(function (f) {
                    var linea = L.geoJSON(f, { style: { color: v.color, weight: 4.5, opacity: 0.9 } });
                    var enlace = v.enlace
                        ? '<br><a href="' + esc(v.enlace) + '">' + esc(v.enlace_texto || 'Ver detalle') + '</a>'
                        : '';
                    linea.bindPopup(
                        '<strong>' + esc(v.nombre) + '</strong><br>' +
                        esc(v.sector) + '<br>' +
                        esc(v.etiqueta) + (v.hora ? ' · ' + esc(v.hora) : '') + enlace
                    );
                    linea.addTo(capaEstado);
                });
            });
            if (avisar && opciones.alResumir) {
                opciones.alResumir({ sinTrazo: sinTrazo });
            }
        }

        function pintarSector(idSector) {
            sectorPendiente = idSector ? String(idSector) : null;
            capaSector.clearLayers();
            if (!datos || !sectorPendiente) { return 0; }
            var total = 0;
            datos.geo.features.forEach(function (f) {
                var p = f.properties || {};
                if (p.sector_id == null || String(p.sector_id) !== sectorPendiente) { return; }
                total++;
                L.geoJSON(f, {
                    style: { color: '#2b616c', weight: 13, opacity: 0.16, lineCap: 'round', lineJoin: 'round' },
                    interactive: false
                }).addTo(capaSector);
                L.geoJSON(f, {
                    style: { color: '#2b616c', weight: 3, opacity: 0.95, lineCap: 'round', lineJoin: 'round' },
                    interactive: false
                }).addTo(capaSector);
            });
            return total;
        }

        function resaltar(nombre) {
            capaFoco.clearLayers();
            if (!datos || !nombre) { return false; }
            var hits = buscar(datos.idx, nombre);
            if (!hits.length) {
                nota('No se encontró el trazo de esta calle en el mapa base. La programación sigue disponible en la lista.', true);
                return false;
            }
            nota('', false);
            var puntos = [];
            hits.forEach(function (f) {
                L.geoJSON(f, {
                    style: { color: '#b9852a', weight: 16, opacity: 0.22, lineCap: 'round', lineJoin: 'round' },
                    interactive: false
                }).addTo(capaFoco);
                var linea = L.geoJSON(f, {
                    style: { color: '#b9852a', weight: 6, opacity: 1, lineCap: 'round', lineJoin: 'round' }
                });
                linea.bindTooltip(opciones.focoTexto || 'Calle buscada', { sticky: true });
                linea.addTo(capaFoco);
                puntosGeo(f).forEach(function (c) { puntos.push(c); });
            });
            if (puntos.length) {
                L.circleMarker(puntos[Math.floor(puntos.length / 2)], {
                    radius: 7, color: '#8a5f16', weight: 2, fillColor: '#b9852a', fillOpacity: 1
                }).addTo(capaFoco);
                mapa.fitBounds(L.latLngBounds(puntos).pad(0.25));
            }
            return true;
        }

        cargarGeo().then(function (geo) {
            datos = { idx: indexar(geo), geo: geo };
            pintarBase(geo);
            pintarSector(sectorPendiente);
            pintarEstado(opciones.vias, true);
            resaltar(opciones.seleccion);
        }).catch(function () {
            nota('No se pudo cargar el trazo de las calles. La programación sigue disponible en la lista.', true);
        });

        setTimeout(function () { mapa.invalidateSize(); }, 250);

        return {
            mapa: mapa,
            refrescar: function (vias) {
                if (datos) { pintarEstado(vias); }
            },
            sector: pintarSector,
            resaltar: resaltar
        };
    };
})();
