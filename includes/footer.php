    </div>
    <?php require_once __DIR__ . '/asistente_widget.php'; ?>
    <footer class="bg-white border-t py-4 px-4 lg:px-8 text-center text-xs text-gray-400 shrink-0">
        &copy; <?php echo date('Y'); ?> <span class="font-semibold text-gray-600">SIGRA MPT</span> - Sistema de Información Gerencial para el Reparto de Agua Potable.
    </footer>
    <script>
    (function () {
        var boton = document.getElementById('sidebar-toggle');
        var panel = document.getElementById('sidebar');
        var fondo = document.getElementById('sidebar-backdrop');
        if (!boton || !panel) { return; }

        function abrir() {
            panel.classList.remove('-translate-x-full');
            fondo.classList.remove('hidden');
            boton.setAttribute('aria-expanded', 'true');
        }
        function cerrar() {
            panel.classList.add('-translate-x-full');
            fondo.classList.add('hidden');
            boton.setAttribute('aria-expanded', 'false');
        }

        boton.addEventListener('click', function () {
            panel.classList.contains('-translate-x-full') ? abrir() : cerrar();
        });
        fondo.addEventListener('click', cerrar);
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { cerrar(); }
        });
        panel.querySelectorAll('a').forEach(function (enlace) {
            enlace.addEventListener('click', cerrar);
        });
    })();
    </script>
</body>
</html>