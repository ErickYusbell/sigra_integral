<?php
// SIGRA v2 - Fase 2: backfill de codigos de seguimiento e historial de reclamos.
// Uso: C:\xampp\php\php.exe database\migrate_phase2_data.php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Solo por linea de comandos.');
}

require_once __DIR__ . '/../config/database.php';

$db = getDB();

$abc = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
$generarCodigo = function () use ($db, $abc): string {
    for ($intento = 0; $intento < 50; $intento++) {
        $codigo = '';
        for ($i = 0; $i < 8; $i++) {
            $codigo .= $abc[random_int(0, strlen($abc) - 1)];
        }
        $stmt = $db->prepare("SELECT 1 FROM reclamo WHERE codigo_seguimiento = ?");
        $stmt->execute([$codigo]);
        if (!$stmt->fetchColumn()) {
            return $codigo;
        }
    }
    throw new RuntimeException('No se pudo generar un codigo unico.');
};

$pendientes = $db->query("SELECT id_reclamo FROM reclamo WHERE codigo_seguimiento IS NULL OR codigo_seguimiento = ''")->fetchAll(PDO::FETCH_COLUMN);
$stmtCodigo = $db->prepare("UPDATE reclamo SET codigo_seguimiento = ?, canal = COALESCE(canal, 'PRESENCIAL'), version = GREATEST(version, 1) WHERE id_reclamo = ?");
foreach ($pendientes as $id) {
    $stmtCodigo->execute([$generarCodigo(), (int)$id]);
}

$reclamos = $db->query("SELECT * FROM reclamo ORDER BY id_reclamo")->fetchAll();
$stmtExiste = $db->prepare("SELECT COUNT(*) FROM reclamo_estado WHERE id_reclamo = ?");
$stmtHist = $db->prepare("INSERT INTO reclamo_estado (id_reclamo, estado, fecha_hora, id_usuario, observacion) VALUES (?, ?, ?, ?, ?)");

$historiales = 0;
foreach ($reclamos as $r) {
    $stmtExiste->execute([(int)$r['id_reclamo']]);
    if ((int)$stmtExiste->fetchColumn() > 0) {
        continue;
    }

    $stmtHist->execute([
        (int)$r['id_reclamo'],
        'PENDIENTE',
        $r['fecha_reclamo'],
        $r['id_usuario'] ?: null,
        'Estado inicial (migracion Fase 2)',
    ]);
    $historiales++;

    if ($r['estado'] !== 'PENDIENTE') {
        $stmtHist->execute([
            (int)$r['id_reclamo'],
            $r['estado'],
            $r['fecha_cierre'] ?: $r['fecha_reclamo'],
            $r['id_usuario'] ?: null,
            'Estado actual (migracion Fase 2)',
        ]);
        $historiales++;
    }
}

echo "Codigos generados: " . count($pendientes) . PHP_EOL;
echo "Filas de historial creadas: {$historiales}" . PHP_EOL;
echo "Reclamos sin codigo: " . $db->query("SELECT COUNT(*) FROM reclamo WHERE codigo_seguimiento IS NULL OR codigo_seguimiento = ''")->fetchColumn() . PHP_EOL;
echo "Codigos duplicados: " . $db->query("SELECT COUNT(*) FROM (SELECT codigo_seguimiento FROM reclamo GROUP BY codigo_seguimiento HAVING COUNT(*) > 1) t")->fetchColumn() . PHP_EOL;
