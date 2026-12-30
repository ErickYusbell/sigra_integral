<?php
// Prueba de conexión/sincronización SIGRA -> Odoo (CLI o navegador, solo visión)
// Uso CLI: C:\xampp\php\php.exe C:\xampp\htdocs\sigra\tools\odoo_sync_test.php
require_once __DIR__ . '/../includes/odoo/sync.php';
header('Content-Type: text/plain; charset=utf-8');
[$ok, $msg] = odoo_enabled_ready();
echo "conexion: " . ($ok ? 'OK' : 'FALLO') . PHP_EOL;
echo "detalle: " . $msg . PHP_EOL;
if ($ok && php_sapi_name() === 'cli' && in_array('--sync', $argv ?? [], true)) {
    $res = odoo_sync_all();
    echo "sync: " . json_encode($res, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL;
}
?>
