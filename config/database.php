<?php
// Configuracion de base de datos SIGRA
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'sigra_integral_db');
define('DB_USER', getenv('DB_USER') ?: 'sigra_user');
define('DB_PASS', getenv('DB_PASS') ?: 'sigra123');
define('DB_CHARSET', getenv('DB_CHARSET') ?: 'utf8mb4');

function sigraNewPDO(): PDO {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 5,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    // Contexto de auditoria (RN-06)
    $uid = (int)($_SESSION['user_id'] ?? 0);
    $pdo->exec('SET @usuario_id = ' . $uid);
    return $pdo;
}

function sigraIsMySqlUp(): bool {
    $conn = @fsockopen(DB_HOST, 3306, $errno, $errstr, 0.5);
    if (is_resource($conn)) { fclose($conn); return true; }
    return false;
}

function sigraTryStartMySql(): void {
    // Auto-arranque best-effort en entorno XAMPP (Windows)
    static $attempted = false;
    if ($attempted) return;
    $attempted = true;
    $mysqld = 'C:\\xampp\\mysql\\bin\\mysqld.exe';
    $ini    = 'C:\\xampp\\mysql\\bin\\my.ini';
    if (!is_file($mysqld)) return;
    // No iniciar si ya hay uno escuchando
    if (sigraIsMySqlUp()) return;
    $cmd = 'start "" /B "' . $mysqld . '" --defaults-file="' . $ini . '" --standalone';
    @pclose(@popen($cmd, 'r'));
}

function getDB(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) {
        try {
            $pdo->query('SELECT 1');
            return $pdo;
        } catch (Throwable $e) {
            $pdo = null; // conexion muerta -> reconectar
        }
    }

    $last = null;
    for ($i = 0; $i < 4; $i++) {
        try {
            $pdo = sigraNewPDO();
            return $pdo;
        } catch (Throwable $e) {
            $last = $e;
            $pdo = null;
            // Si MySQL esta caido, intentar levantarlo (una vez) y esperar
            if (!sigraIsMySqlUp()) {
                sigraTryStartMySql();
            }
            if ($i < 3) { usleep($i === 0 ? 300000 : 800000); } // 0.3s, 0.8s, 0.8s
        }
    }
    throw $last;
}
?>
