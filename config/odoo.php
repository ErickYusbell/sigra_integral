<?php
// Conexion SIGRA -> Odoo (DESACTIVADO - se uso webERP como ERP/CRM)
// define('ODOO_ENABLED', true);  // desactivado en favor de webERP
define('ODOO_ENABLED', false);
define('ODOO_URL', 'http://localhost:8069');
define('ODOO_DB', 'sigra_odoo');
define('ODOO_USER', 'admin');
define('ODOO_PASSWORD', 'admin');
define('ODOO_TIMEOUT', 20);

function odooConfig(): array {
    return [
        'enabled' => ODOO_ENABLED,
        'url' => rtrim(ODOO_URL, '/'),
        'db' => ODOO_DB,
        'user' => ODOO_USER,
        'password' => ODOO_PASSWORD,
        'timeout' => ODOO_TIMEOUT,
    ];
}
?>