<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Administrador', 'Operador', 'Consulta']);
require_once __DIR__ . '/../../includes/dw.php';

$dw = getDW();
$desde = trim($_GET['desde'] ?? '');
$hasta = trim($_GET['hasta'] ?? '');
$fechaOk = fn($f) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $f) === 1;
if (!$fechaOk($desde)) { $desde = date('Y-m-d', strtotime('-30 days')); }
if (!$fechaOk($hasta)) { $hasta = date('Y-m-d'); }
if ($desde > $hasta) { [$desde, $hasta] = [$hasta, $desde]; }

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="indicadores_' . str_replace('-', '', $desde) . '_' . str_replace('-', '', $hasta) . '.csv"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");

$fila = function (array $datos) use ($out) {
    fputcsv($out, $datos, ';');
};

$fila(['INDICADORES SIGRA', $desde, 'a', $hasta]);
$fila([]);

$stmt = $dw->prepare("
    SELECT COUNT(*) AS total, COALESCE(SUM(f.fuera_de_horario = 0), 0) AS puntuales,
           COALESCE(SUM(f.estado = 'COMPLETA'), 0) AS completas,
           COALESCE(SUM(f.estado IN ('PARCIAL','SIN_CIERRE')), 0) AS pendientes,
           COALESCE(SUM(f.volumen_entregado), 0) AS volumen
    FROM fact_atencion_via f JOIN dim_tiempo t ON t.id_tiempo = f.id_tiempo
    WHERE t.fecha BETWEEN ? AND ?
");
$stmt->execute([$desde, $hasta]);
$k = $stmt->fetch();
$total = (int)$k['total'];
$fila(['Resumen de atenciones']);
$fila(['Atenciones', $total]);
$fila(['Puntualidad %', $total > 0 ? round(((int)$k['puntuales'] / $total) * 100, 1) : 0]);
$fila(['Cobertura completa %', $total > 0 ? round(((int)$k['completas'] / $total) * 100, 1) : 0]);
$fila(['Parciales o sin cierre', (int)$k['pendientes']]);
$fila(['Volumen entregado (L)', (float)$k['volumen']]);
$fila([]);

$stmt = $dw->prepare("
    SELECT COUNT(*) AS total, COALESCE(SUM(f.estado = 'CERRADO'), 0) AS cerrados,
           COALESCE(SUM(f.es_duplicado = 1), 0) AS duplicados, AVG(f.dias_de_respuesta) AS días
    FROM fact_reclamo f JOIN dim_tiempo t ON t.id_tiempo = f.id_tiempo
    WHERE t.fecha BETWEEN ? AND ?
");
$stmt->execute([$desde, $hasta]);
$r = $stmt->fetch();
$fila(['Reclamos']);
$fila(['Total', (int)$r['total']]);
$fila(['Cerrados', (int)$r['cerrados']]);
$fila(['Duplicados', (int)$r['duplicados']]);
$fila(['Días promedio de respuesta', $r['días'] !== null ? round((float)$r['días'], 1) : '']);
$fila([]);

$stmt = $dw->prepare("
    SELECT s.nombre_sector, COUNT(f.id_atencion) AS atenciones,
           COALESCE(SUM(f.estado = 'COMPLETA'), 0) AS completas,
           COALESCE(SUM(f.volumen_entregado), 0) AS volumen
    FROM fact_atencion_via f
    JOIN dim_tiempo t ON t.id_tiempo = f.id_tiempo
    JOIN dim_sector s ON s.id_sector = f.id_sector
    WHERE t.fecha BETWEEN ? AND ?
    GROUP BY s.id_sector, s.nombre_sector
    ORDER BY s.nombre_sector
");
$stmt->execute([$desde, $hasta]);
$fila(['Sector', 'Atenciones', 'Completas', 'Volumen (L)']);
foreach ($stmt as $s) {
    $fila([$s['nombre_sector'], (int)$s['atenciones'], (int)$s['completas'], (float)$s['volumen']]);
}
$fila([]);

$stmt = $dw->prepare("
    SELECT c.placa, COUNT(f.id_atencion) AS atenciones, COALESCE(SUM(f.volumen_entregado), 0) AS volumen
    FROM fact_atencion_via f
    JOIN dim_tiempo t ON t.id_tiempo = f.id_tiempo
    LEFT JOIN dim_camion c ON c.id_camion = f.id_camion
    WHERE t.fecha BETWEEN ? AND ?
    GROUP BY c.placa
    ORDER BY volumen DESC
");
$stmt->execute([$desde, $hasta]);
$fila(['Camión', 'Atenciones', 'Volumen (L)']);
foreach ($stmt as $c) {
    $fila([$c['placa'] ?? 'Sin camión', (int)$c['atenciones'], (float)$c['volumen']]);
}

fclose($out);
exit;
