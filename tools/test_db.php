<?php
require_once __DIR__ . '/../config/database.php';
header('Content-Type: text/plain; charset=utf-8');
$pdo = getDB();
echo "Conexion BD: OK (" . DB_NAME . ")\n";
$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
echo "Tablas: " . count($tables) . "\n";
$empty = []; $bad = [];
$rows = [];
foreach ($tables as $t) {
    try {
        $chk = $pdo->query("CHECK TABLE `$t`")->fetchAll(PDO::FETCH_ASSOC);
        $msgs = implode(',', array_column($chk, 'Msg_text'));
        if (stripos($msgs, 'OK') === false) $bad[] = "$t: $msgs";
        $c = (int)$pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
        $rows[$t] = $c;
        if ($c === 0) $empty[] = $t;
    } catch (Throwable $e) { $bad[] = "$t: EXC " . $e->getMessage(); }
}
echo "Tablas con error: " . count($bad) . "\n"; foreach ($bad as $b) echo "  - $b\n";
echo "Tablas vacias: " . count($empty) . "\n"; foreach ($empty as $e) echo "  - $e\n";
arsort($rows);
echo "Top filas:\n";
$i = 0; foreach ($rows as $t => $c) { if ($i++ >= 15) break; echo "  $t = $c\n"; }
// Integridad referencial: claves foraneas definidas
$fk = $pdo->query("SELECT TABLE_NAME, CONSTRAINT_NAME, REFERENCED_TABLE_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL")->fetchAll(PDO::FETCH_ASSOC);
echo "FK definidas: " . count($fk) . "\n";
