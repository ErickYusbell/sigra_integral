<?php
/**
 * Asistente interno flotante.
 *
 * Se incluye desde includes/footer.php para que aparezca en todas las
 * pantallas del panel, sin una pestaña propia.
 */

if (empty($_SESSION['user_id'])) {
    return;
}
?>
<style>
    #sigra-ia { position: fixed; inset: 0; pointer-events: none; z-index: 9998; }
    #sigra-ia * { box-sizing: border-box; }

    #sigra-ia-boton {
        position: absolute; right: 24px; bottom: 24px; width: 56px; height: 56px;
        border: none; border-radius: 50%; cursor: pointer; pointer-events: auto;
        background: linear-gradient(145deg, #1d4ed8, #1e3a8a);
        color: #fff; font-size: 20px; display: flex; align-items: center; justify-content: center;
        box-shadow: 0 10px 24px rgba(30, 58, 138, .32);
        transition: transform .15s ease, box-shadow .15s ease;
    }
    #sigra-ia-boton:hover { transform: translateY(-2px); box-shadow: 0 14px 28px rgba(30, 58, 138, .4); }
    #sigra-ia-boton .sigra-ia-cerrar-icono { display: none; }
    #sigra-ia.abierto #sigra-ia-boton .sigra-ia-abrir-icono { display: none; }
    #sigra-ia.abierto #sigra-ia-boton .sigra-ia-cerrar-icono { display: inline; }

    #sigra-ia-panel {
        position: absolute; top: 0; right: 0; bottom: 0; width: 400px; max-width: 100%;
        background: #fff; display: flex; flex-direction: column;
        box-shadow: -18px 0 40px rgba(15, 23, 42, .18);
        transform: translateX(102%); transition: transform .22s ease;
        pointer-events: auto;
    }
    #sigra-ia.abierto #sigra-ia-panel { transform: translateX(0); }

    .sigra-ia-cab { padding: 16px 16px 14px; background: linear-gradient(135deg, #12333b, #1e3a8a); color: #fff;
        display: flex; align-items: flex-start; gap: 12px; }
    .sigra-ia-cab h2 { margin: 0; font-size: 14px; font-weight: 700; letter-spacing: .01em; }
    .sigra-ia-cab p { margin: 2px 0 0; font-size: 11px; color: #c7d2fe; }
    .sigra-ia-cerrar { margin-left: auto; background: rgba(255,255,255,.12); border: none; color: #fff;
        width: 30px; height: 30px; border-radius: 8px; cursor: pointer; font-size: 13px; }
    .sigra-ia-cerrar:hover { background: rgba(255,255,255,.22); }

    .sigra-ia-cuerpo { flex: 1; overflow-y: auto; padding: 16px; background: #f8fafc; display: flex;
        flex-direction: column; gap: 10px; }

    .sigra-ia-msg { max-width: 88%; padding: 10px 12px; border-radius: 12px; font-size: 12.5px;
        line-height: 1.55; white-space: pre-wrap; word-break: break-word; }
    .sigra-ia-msg.bot { align-self: flex-start; background: #fff; color: #1f2937;
        border: 1px solid #e5e7eb; border-bottom-left-radius: 4px; }
    .sigra-ia-msg.usuario { align-self: flex-end; background: #1d4ed8; color: #fff;
        border-bottom-right-radius: 4px; }
    .sigra-ia-msg.error { border-color: #fecaca; background: #fef2f2; color: #991b1b; }

    .sigra-ia-escribiendo { align-self: flex-start; display: flex; gap: 4px; padding: 12px;
        background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; }
    .sigra-ia-escribiendo span { width: 6px; height: 6px; border-radius: 50%; background: #93c5fd;
        animation: sigraIaPulso 1s infinite ease-in-out; }
    .sigra-ia-escribiendo span:nth-child(2) { animation-delay: .15s; }
    .sigra-ia-escribiendo span:nth-child(3) { animation-delay: .3s; }
    @keyframes sigraIaPulso { 0%, 80%, 100% { opacity: .3; transform: scale(.85); } 40% { opacity: 1; transform: scale(1); } }

    .sigra-ia-chips { display: flex; flex-wrap: wrap; gap: 6px; padding: 0 16px 10px; background: #f8fafc; }
    .sigra-ia-chip { border: 1px solid #cbd5e1; background: #fff; color: #334155; font-size: 11px;
        padding: 5px 9px; border-radius: 999px; cursor: pointer; }
    .sigra-ia-chip:hover { border-color: #1d4ed8; color: #1d4ed8; }

    .sigra-ia-pie { border-top: 1px solid #e5e7eb; padding: 10px 12px; background: #fff; }
    .sigra-ia-form { display: flex; align-items: flex-end; gap: 8px; }
    .sigra-ia-form textarea {
        flex: 1; resize: none; border: 1px solid #d1d5db; border-radius: 10px; padding: 9px 11px;
        font-size: 12.5px; font-family: inherit; line-height: 1.45; max-height: 96px; color: #1f2937;
    }
    .sigra-ia-form textarea:focus { outline: none; border-color: #1d4ed8; box-shadow: 0 0 0 3px rgba(29,78,216,.12); }
    .sigra-ia-enviar { border: none; background: #1d4ed8; color: #fff; width: 38px; height: 38px;
        border-radius: 10px; cursor: pointer; font-size: 14px; flex: 0 0 auto; }
    .sigra-ia-enviar:disabled { background: #93c5fd; cursor: not-allowed; }
    .sigra-ia-nota { margin: 7px 0 0; font-size: 10px; color: #94a3b8; text-align: center; }

    @media (max-width: 640px) {
        #sigra-ia-panel { width: 100%; }
        #sigra-ia-boton { right: 16px; bottom: 16px; }
    }
</style>

<div id="sigra-ia" data-endpoint="<?php echo BASE_URL; ?>/modules/asistente_api.php">
    <button type="button" id="sigra-ia-boton" aria-label="Abrir asistente" aria-expanded="false" aria-controls="sigra-ia-panel">
        <i class="fa-solid fa-comments sigra-ia-abrir-icono"></i>
        <i class="fa-solid fa-xmark sigra-ia-cerrar-icono"></i>
    </button>

    <aside id="sigra-ia-panel" aria-label="Asistente SIGRA" aria-hidden="true">
        <div class="sigra-ia-cab">
            <i class="fa-solid fa-wand-magic-sparkles" style="margin-top:2px;"></i>
            <div>
                <h2>Asistente SIGRA</h2>
                <p>Consulta los datos del sistema</p>
            </div>
            <button type="button" class="sigra-ia-cerrar" id="sigra-ia-cerrar" aria-label="Cerrar asistente">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="sigra-ia-cuerpo" id="sigra-ia-mensajes"></div>
        <div class="sigra-ia-chips" id="sigra-ia-chips"></div>
        <div class="sigra-ia-pie">
            <form class="sigra-ia-form" id="sigra-ia-form">
                <textarea id="sigra-ia-texto" rows="1" placeholder="Ej: reclamos vencidos, jr Puno, stock bajo…" maxlength="300"></textarea>
                <button type="submit" class="sigra-ia-enviar" id="sigra-ia-enviar" aria-label="Enviar consulta">
                    <i class="fa-solid fa-paper-plane"></i>
                </button>
            </form>
            <p class="sigra-ia-nota">Responde solo con datos registrados en SIGRA</p>
        </div>
    </aside>
</div>

<script>
(function () {
    var raiz = document.getElementById('sigra-ia');
    if (!raiz) { return; }

    var endpoint = raiz.dataset.endpoint;
    var boton = document.getElementById('sigra-ia-boton');
    var cerrar = document.getElementById('sigra-ia-cerrar');
    var panel = document.getElementById('sigra-ia-panel');
    var cuerpo = document.getElementById('sigra-ia-mensajes');
    var chips = document.getElementById('sigra-ia-chips');
    var form = document.getElementById('sigra-ia-form');
    var texto = document.getElementById('sigra-ia-texto');
    var enviar = document.getElementById('sigra-ia-enviar');
    var clave = 'sigra_asistente_historial';
    var ocupado = false;

    var bienvenida = 'Hola <?php echo addslashes(explode(" ", (string)($_SESSION["nombres"] ?? "equipo"))[0]); ?>. '
        + 'Soy tu apoyo para revisar la operación: reclamos, cortes, lecturas, cisternas, stock, flota, o una calle o sector. '
        + 'Pregúntame lo que necesites, o usa los atajos de abajo.';

    function guardar() {
        try {
            var datos = [];
            cuerpo.querySelectorAll('.sigra-ia-msg').forEach(function (m) {
                datos.push({ rol: m.classList.contains('usuario') ? 'usuario' : 'bot', texto: m.textContent });
            });
            sessionStorage.setItem(clave, JSON.stringify(datos.slice(-40)));
        } catch (e) { /* sin almacenamiento disponible */ }
    }

    function burbuja(rol, contenido, esError) {
        var div = document.createElement('div');
        div.className = 'sigra-ia-msg ' + (rol === 'usuario' ? 'usuario' : 'bot') + (esError ? ' error' : '');
        div.textContent = contenido;
        cuerpo.appendChild(div);
        cuerpo.scrollTop = cuerpo.scrollHeight;
        return div;
    }

    function pintarChips(lista) {
        chips.innerHTML = '';
        (lista || []).forEach(function (s) {
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'sigra-ia-chip';
            b.textContent = s;
            b.addEventListener('click', function () { texto.value = s; enviarTexto(); });
            chips.appendChild(b);
        });
    }

    function escribir(contenido) {
        var div = document.createElement('div');
        div.className = 'sigra-ia-escribiendo';
        div.innerHTML = '<span></span><span></span><span></span>';
        cuerpo.appendChild(div);
        cuerpo.scrollTop = cuerpo.scrollHeight;
        return div;
    }

    function abrir() {
        raiz.classList.add('abierto');
        panel.setAttribute('aria-hidden', 'false');
        boton.setAttribute('aria-expanded', 'true');
        setTimeout(function () { texto.focus(); }, 150);
        cuerpo.scrollTop = cuerpo.scrollHeight;
    }

    function alternar() {
        if (raiz.classList.contains('abierto')) {
            raiz.classList.remove('abierto');
            panel.setAttribute('aria-hidden', 'true');
            boton.setAttribute('aria-expanded', 'false');
        } else {
            abrir();
        }
    }

    function enviarTexto() {
        var pregunta = texto.value.trim();
        if (!pregunta || ocupado) { return; }

        burbuja('usuario', pregunta);
        texto.value = '';
        texto.style.height = 'auto';
        ocupado = true;
        enviar.disabled = true;
        chips.innerHTML = '';
        var cargando = escribir();

        var fd = new FormData();
        fd.append('q', pregunta);

        fetch(endpoint, { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function (r) { return r.json().catch(function () { return null; }); })
            .then(function (data) {
                cargando.remove();
                if (!data) {
                    burbuja('bot', 'El asistente no respondió correctamente. Revisa la consola del servidor.', true);
                    pintarChips(['Panorama general']);
                    return;
                }
                burbuja('bot', data.respuesta || 'Sin respuesta.', !data.ok);
                pintarChips(data.sugerencias && data.sugerencias.length ? data.sugerencias : ['Panorama general']);
            })
            .catch(function () {
                cargando.remove();
                burbuja('bot', 'No pude conectar con el servidor. Verifica tu conexión e inténtalo otra vez.', true);
                pintarChips(['Panorama general']);
            })
            .finally(function () {
                ocupado = false;
                enviar.disabled = false;
                guardar();
                texto.focus();
            });
    }

    // Restaurar la conversación al navegar entre pantallas
    var guardado = null;
    try { guardado = JSON.parse(sessionStorage.getItem(clave) || 'null'); } catch (e) { guardado = null; }
    if (guardado && guardado.length) {
        guardado.forEach(function (m) { burbuja(m.rol, m.texto); });
        pintarChips(['Panorama general', 'Reclamos abiertos', 'Cisternas de hoy']);
    } else {
        burbuja('bot', bienvenida);
        pintarChips(['Panorama general', 'Reclamos vencidos', 'Cisternas de hoy', 'Stock bajo']);
    }

    boton.addEventListener('click', alternar);
    cerrar.addEventListener('click', alternar);

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        enviarTexto();
    });

    texto.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            enviarTexto();
        }
    });

    texto.addEventListener('input', function () {
        texto.style.height = 'auto';
        texto.style.height = Math.min(texto.scrollHeight, 96) + 'px';
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && raiz.classList.contains('abierto')) {
            alternar();
        }
    });
})();
</script>
