<?php
echo "PHP Version: " . PHP_VERSION . "\n";
echo "PHP Binary: " . PHP_BINDIR . "\n";
echo "PHP Config File: " . (php_ini_loaded_file() ?: 'none') . "\n";
echo "Extension Dir: " . (ini_get('extension_dir') ?: 'none') . "\n";
echo "PDO MySQL Loaded: " . (extension_loaded('pdo_mysql') ? 'YES' : 'NO') . "\n";
echo "PDO Drivers: " . implode(', ', pdo_drivers()) . "\n";
echo "MySQL Socket Test: ";
$connected = @fsockopen('localhost', 3306, $errno, $errstr, 2);
if ($connected) {
    echo "REACHABLE\n";
    fclose($connected);
} else {
    echo "NOT REACHABLE (errno: $errno, errstr: $errstr)\n";
}
