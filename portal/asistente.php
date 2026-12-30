<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
$cssVer = filemtime(__DIR__ . '/assets/css/portal.css');
?>
<?php portalHead([
    'titulo' => 'Asistente de consultas',
    'descripcion' => 'Pregunte por su calle, su sector, los cortes o la llegada de la cisterna.',
]); ?>
<?php portalPageHeader('Asistente de consultas', 'Pregunte por su calle, su sector, los cortes o la cisterna.'); ?>
        <div class="portal-card">
            <h2 style="margin-top:0;">Pregúntame por tu calle</h2>
            <p style="color:#5f5d55;font-size:.9rem;margin-top:4px;">
                Puedo decirte si tu calle está habilitada, si hay corte en tu sector,
                cuándo pasa la cisterna y qué horario tiene tu zona.
            </p>

            <div class="bot-hilo" id="hilo">
                <div class="bot-msg bot">Hola. Dime el nombre de tu calle o de tu sector y te digo cómo está el servicio.
Por ejemplo: «¿está habilitada la Jr. Puno?»</div>
            </div>

            <form class="bot-form" id="formBot" autocomplete="off">
                <input type="text" id="pregunta" name="q" maxlength="300" placeholder="Escribe tu pregunta..." aria-label="Tu pregunta" required>
                <button type="submit" id="btnEnviar"><i class="fa-solid fa-paper-plane"></i></button>
            </form>

            <div class="bot-chips" id="chips">
                <button type="button" class="bot-chip">¿Está habilitada la Jr. Puno?</button>
                <button type="button" class="bot-chip">¿Cuándo llega la cisterna?</button>
                <button type="button" class="bot-chip">¿Qué horario tiene mi sector?</button>
                <button type="button" class="bot-chip">¿Hay algún aviso hoy?</button>
            </div>

            <p style="font-size:.78rem;color:#8b8779;margin-top:16px;">
                El asistente responde con la información registrada por la municipalidad.
                No pide ni muestra datos personales. Si necesitas registrar un reclamo,
                usa la sección <a href="<?php echo BASE_URL; ?>/portal/consulta.php">Reclamos</a>.
            </p>
        </div>
<script>
(function () {
    var hilo = document.getElementById('hilo');
    var form = document.getElementById('formBot');
    var input = document.getElementById('pregunta');
    var btn = document.getElementById('btnEnviar');

    function agregar(texto, quien) {
        var div = document.createElement('div');
        div.className = 'bot-msg ' + quien;
        div.textContent = texto;
        hilo.appendChild(div);
        hilo.scrollTop = hilo.scrollHeight;
        div.scrollIntoView({ block: 'nearest' });
    }

    function preguntar(texto) {
        if (!texto) return;
        agregar(texto, 'user');
        input.value = '';
        btn.disabled = true;

        var datos = new FormData();
        datos.append('q', texto);

        fetch('<?php echo BASE_URL; ?>/portal/asistente_api.php', {
            method: 'POST',
            body: datos,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            agregar(data.respuesta || 'No pude obtener una respuesta.', 'bot');
        })
        .catch(function () {
            agregar('No pude conectarme en este momento. Intenta otra vez.', 'bot');
        })
        .then(function () {
            btn.disabled = false;
            input.focus();
        });
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        preguntar(input.value.trim());
    });

    Array.prototype.forEach.call(document.querySelectorAll('.bot-chip'), function (chip) {
        chip.addEventListener('click', function () { preguntar(chip.textContent.trim()); });
    });
})();
</script>
<?php portalFoot(); ?>
