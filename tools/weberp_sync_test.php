<?php
// Prueba de conexión/sincronización SIGRA -> webERP (CLI o navegador)
// Uso CLI: C:\xampp\php\php.exe C:\xampp\htdocs\sigra_integral\tools\weberp_sync_test.php
require_once __DIR__ . '/../includes/weberp/sync.php';
header('Content-Type: text/plain; charset=utf-8');
[$ok, $msg] = weberp_ready();
echo "conexion: " . ($ok ? 'OK' : 'FALLO') . PHP_EOL;
echo "detalle: " . $msg . PHP_EOL;
if ($ok && php_sapi_name() === 'cli' && in_array('--sync', $argv ?? [], true)) {
    $res = weberp_sync_all();
    echo "sync: " . json_encode($res, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL;
}
?>