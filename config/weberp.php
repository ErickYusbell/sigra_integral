<?php
// Conexion SIGRA -> webERP (ERP/CRM de apoyo)
// webERP instalado en C:\xampp\htdocs\weberp, BD 'miempresa', localhost:3306
define('WEBERP_ENABLED', true);
define('WEBERP_URL', 'http://localhost/weberp');
define('WEBERP_DB_HOST', 'localhost');
define('WEBERP_DB_PORT', 3306);
define('WEBERP_DB_NAME', 'miempresa');
define('WEBERP_DB_USER', 'root');
define('WEBERP_DB_PASS', '');
define('WEBERP_TIMEOUT', 20);

function weberpConfig(): array {
    return [
        'enabled' => WEBERP_ENABLED,
        'url' => rtrim(WEBERP_URL, '/'),
        'host' => WEBERP_DB_HOST,
        'port' => WEBERP_DB_PORT,
        'db' => WEBERP_DB_NAME,
        'user' => WEBERP_DB_USER,
        'password' => WEBERP_DB_PASS,
        'timeout' => WEBERP_TIMEOUT,
    ];
}
?>