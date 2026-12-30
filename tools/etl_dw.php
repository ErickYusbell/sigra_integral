<?php
// ETL nocturno del data mart. Programar con el Programador de tareas de Windows:
// C:\xampp\php\php.exe C:\xampp\htdocs\sigra\tools\etl_dw.php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Este script solo se ejecuta por línea de comandos.');
}

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/sistema.php';
require_once __DIR__ . '/../includes/dw.php';

try {
    $db = getDB();
    $resumen = dwEjecutarETL($db);
    sistemaRegistrarProceso($db, 'etl_cli', json_encode($resumen, JSON_UNESCAPED_UNICODE));
    echo '[' . date('Y-m-d H:i:s') . '] ETL OK: '
        . $resumen['atenciones'] . ' atenciones, '
        . $resumen['reclamos'] . ' reclamos, '
        . $resumen['días'] . ' días, '
        . $resumen['sectores'] . ' sectores.' . PHP_EOL;
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, '[' . date('Y-m-d H:i:s') . '] ETL ERROR: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
