<?php
/**
 * Endpoint del asistente interno del panel.
 *
 * Solo responde a sesiones iniciadas. Entrada: q (texto libre).
 * Salida: JSON { ok, respuesta, sugerencias[], datos{} }
 */

ob_start();

require_once __DIR__ . '/../includes/functions.php';

// Limpiar cualquier salida previa (BOM o espacios de archivos incluidos)
while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function asistenteApiSalida(int $codigo, array $cuerpo): void
{
    http_response_code($codigo);
    echo json_encode($cuerpo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (empty($_SESSION['user_id'])) {
    asistenteApiSalida(401, [
        'ok' => false,
        'respuesta' => 'Tu sesión expiró. Vuelve a iniciar sesión para usar el asistente.',
        'sugerencias' => [],
        'datos' => [],
    ]);
}

$pregunta = trim((string)($_POST['q'] ?? $_GET['q'] ?? ''));
$pregunta = mb_substr($pregunta, 0, 300);

try {
    $db = getDB();

    // Mismo mecanismo de límite que el portal: 30 consultas por minuto por IP
    if (!portalPermitir($db, 'ASISTENTE', 30, 60)) {
        asistenteApiSalida(429, [
            'ok' => false,
            'respuesta' => 'Has hecho muchas consultas seguidas. Espera un momento y vuelve a intentarlo.',
            'sugerencias' => [],
            'datos' => [],
        ]);
    }

    require_once __DIR__ . '/../includes/asistente_admin.php';

    $resultado = asistenteAdminResponder($db, $pregunta);

    asistenteApiSalida(200, [
        'ok' => true,
        'respuesta' => $resultado['respuesta'],
        'sugerencias' => $resultado['sugerencias'] ?? [],
        'datos' => $resultado['datos'] ?? [],
    ]);
} catch (Throwable $e) {
    error_log('Asistente interno: ' . $e->getMessage());
    asistenteApiSalida(500, [
        'ok' => false,
        'respuesta' => 'No pude completar la consulta. Inténtalo de nuevo o revisa los datos de la sección.',
        'sugerencias' => ['Panorama general'],
        'datos' => [],
    ]);
}
