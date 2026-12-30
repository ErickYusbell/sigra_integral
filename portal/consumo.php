<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
$db = getDB();
$codigo = trim($_GET['codigo'] ?? '');
$codigo = preg_replace('/[^A-Za-z0-9\-]/', '', $codigo);
$resultado = null; $lecturas = []; $error='';

if ($codigo !== '') {
    try {
        $st = $db->prepare("SELECT ps.*, v.tipo_via, v.nombre_via, s.nombre_sector, m.id_medidor, m.numero_serie, m.marca, m.estado AS estado_medidor
            FROM padron_suministro ps
            LEFT JOIN via v ON v.id_via=ps.id_via LEFT JOIN sector s ON s.id_sector=v.id_sector
            LEFT JOIN medidor m ON m.id_suministro=ps.id_suministro AND m.estado='INSTALADO'
            WHERE ps.codigo_suministro = ? LIMIT 1");
        $st->execute([$codigo]);
        $resultado = $st->fetch();
        if (!$resultado) { $error = 'No se encontró un suministro con ese código.'; }
        elseif ($resultado['id_medidor']) {
            $st2=$db->prepare("SELECT fecha_lectura, lectura_m3, consumo_m3, fuente FROM lectura_medidor WHERE id_medidor=? ORDER BY fecha_lectura DESC LIMIT 12");
            $st2->execute([(int)$resultado['id_medidor']]); $lecturas = $st2->fetchAll();
        }
    } catch (Throwable $e) { $error = 'No se pudo consultar en este momento.'; }
}
$ultimo = $lecturas[0] ?? null;
$promedio = null;
if ($lecturas) { $sum=0; $n=0; foreach($lecturas as $l){ if($l['consumo_m3']!==null){$sum+=(float)$l['consumo_m3']; $n++;}} $promedio=$n? round($sum/$n,2):null; }
?>
<?php portalHead([
    'titulo' => 'Consulta de consumo',
    'descripcion' => 'Consulta informativa del consumo por código de suministro. Uso interno.',
]); ?>
<?php portalPageHeader('Consulta de consumo', 'Consulta informativa por código de suministro. Uso interno.'); ?>
        <div class="portal-card" style="border-left:4px solid #b9852a;">
            <div class="portal-card-body"><strong>Vista de demostración interna.</strong> La consulta por suministro/medidor muestra datos simulados y es de uso interno (no pública para ciudadanos). El servicio es municipal y <strong>no hay cobro por consumo</strong>. Para ciudadanía usar el estado por sector/calle.</div></div>
        <div class="portal-card">
            <div class="portal-card-header"><h2><i class="fa-solid fa-magnifying-glass" style="color:#b9852a; margin-right:7px;"></i>Consultar suministro</h2></div>
            <div class="portal-card-body">
                <form method="GET" action="<?php echo BASE_URL; ?>/portal/consumo.php" style="display:flex; gap:12px; flex-wrap:wrap; align-items:end;">
                    <div class="form-group" style="flex:1; min-width:220px; margin:0;">
                        <label for="codigo">Código de suministro</label>
                        <input id="codigo" name="codigo" class="form-control" value="<?php echo sanitize($codigo); ?>" placeholder="Ej. PAM-001001" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Consultar</button>
                </form>
                <p style="margin-top:10px; font-size:0.82rem; color:#6b7280;">Demostración tipo consulta de recibo/consumo: muestra lecturas y m³ consumidos. <strong>No genera cobro</strong> (el servicio es municipal).</p>
            </div>
        </div>

        <?php if ($error): ?><div class="alert alert-danger"><?php echo sanitize($error); ?></div><?php endif; ?>

        <?php if ($resultado): ?>
        <div class="portal-card">
            <div class="portal-card-header"><h2>Resultado del suministro <?php echo sanitize($resultado['codigo_suministro']); ?></h2></div>
            <div class="portal-card-body">
                <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:14px; margin-bottom:16px;">
                    <div style="background:#f7fbf7; border:1px solid #d7e8d7; border-radius:8px; padding:14px;"><div style="font-size:0.75rem; color:#6b7280; text-transform:uppercase; font-weight:700;">Titular</div><div style="font-weight:700; color:#1f2937; margin-top:4px;"><?php echo sanitize($resultado['titular']); ?></div><div style="font-size:0.82rem; color:#5f5d55; margin-top:4px;"><?php echo sanitize(($resultado['nombre_sector']? $resultado['nombre_sector'].' - ':'').($resultado['nombre_via']? nombreViaCompleto($resultado) : ($resultado['direccion']?:'Dirección no registrada'))); ?></div></div>
                    <div style="background:#f7f9fc; border:1px solid #dbe5f2; border-radius:8px; padding:14px;"><div style="font-size:0.75rem; color:#6b7280; text-transform:uppercase; font-weight:700;">Medidor</div><div style="font-weight:700; color:#1f2937; margin-top:4px;"><?php echo $resultado['numero_serie'] ? sanitize($resultado['numero_serie']) : 'Sin medidor asignado'; ?></div><div style="font-size:0.82rem; color:#5f5d55; margin-top:4px;">Estado: <?php echo sanitize($resultado['estado']); ?></div></div>
                    <div style="background:#fffaf0; border:1px solid #f0e2bf; border-radius:8px; padding:14px;"><div style="font-size:0.75rem; color:#6b7280; text-transform:uppercase; font-weight:700;">Último consumo</div><div style="font-weight:800; color:#8a5a00; margin-top:4px; font-size:1.5rem;"><?php echo $ultimo && $ultimo['consumo_m3']!==null ? number_format((float)$ultimo['consumo_m3'],2).' m³' : '—'; ?></div><div style="font-size:0.82rem; color:#5f5d55; margin-top:4px;"><?php echo $ultimo ? 'Periodo: '.formatDate($ultimo['fecha_lectura']) : 'Sin lecturas'; ?></div></div>
                    <div style="background:#f8fafc; border:1px solid #e5e7eb; border-radius:8px; padding:14px;"><div style="font-size:0.75rem; color:#6b7280; text-transform:uppercase; font-weight:700;">Promedio (últimas lecturas)</div><div style="font-weight:800; color:#244e58; margin-top:4px; font-size:1.5rem;"><?php echo $promedio!==null ? number_format($promedio,2).' m³' : '—'; ?></div><div style="font-size:0.82rem; color:#5f5d55; margin-top:4px;">Referencia informativa</div></div>
                </div>

                <div style="border:1px solid #e5e7eb; border-radius:10px; padding:16px; margin-bottom:16px; background:#fcfcfa;">
                    <div style="display:flex; justify-content:space-between; gap:10px; flex-wrap:wrap; align-items:center; margin-bottom:10px;">
                        <h3 style="margin:0; font-size:1rem; color:#1f2937;"><i class="fa-solid fa-file-invoice" style="color:#b9852a; margin-right:6px;"></i>Comprobante informativo (sin cobro)</h3>
                        <span class="badge" style="background:#e8f5e9;color:#2f6b3a;">SERVICIO MUNICIPAL - S/ 0.00</span>
                    </div>
                    <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:10px; font-size:0.86rem; color:#4b5563;">
                        <div><strong>Suministro:</strong> <?php echo sanitize($resultado['codigo_suministro']); ?></div>
                        <div><strong>Periodo:</strong> <?php echo $ultimo ? date('m/Y', strtotime($ultimo['fecha_lectura'])) : '-'; ?></div>
                        <div><strong>Lectura actual:</strong> <?php echo $ultimo ? number_format((float)$ultimo['lectura_m3'],2).' m³' : '-'; ?></div>
                        <div><strong>Consumo del periodo:</strong> <?php echo $ultimo && $ultimo['consumo_m3']!==null ? number_format((float)$ultimo['consumo_m3'],2).' m³' : '-'; ?></div>
                        <div><strong>Importe por consumo:</strong> S/ 0.00</div>
                        <div><strong>Motivo:</strong> Agua gestionada por la MPT (no cobro por m³)</div>
                    </div>
                    <p style="margin:10px 0 0; font-size:0.78rem; color:#6b7280;">Este comprobante es solo referencial para control/seguimiento de consumo. No constituye deuda ni factura de cobro.</p>
                </div>
                <?php if ($lecturas): ?>
                <div class="portal-table-wrap">
                    <table class="portal-table">
                        <thead><tr><th>Fecha de lectura</th><th>Lectura (m³)</th><th>Consumo (m³)</th><th>Fuente</th></tr></thead>
                        <tbody>
                        <?php foreach($lecturas as $l): ?>
                            <tr>
                                <td><?php echo formatDate($l['fecha_lectura']); ?></td>
                                <td><?php echo number_format((float)$l['lectura_m3'],2); ?></td>
                                <td><strong><?php echo $l['consumo_m3']!==null ? number_format((float)$l['consumo_m3'],2) : '-'; ?></strong></td>
                                <td><?php echo $l['fuente']==='SIMULADA' ? '<span class="badge badge-warning">Simulada</span>' : '<span class="badge badge-success">Real</span>'; ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php elseif ($resultado['id_medidor']): ?>
                    <p class="prog-empty">Este medidor aún no tiene lecturas registradas.</p>
                <?php else: ?>
                    <div class="alert alert-danger">Este suministro no tiene medidor asignado. La medición por hogar es una propuesta piloto (informativa, sin cobro).</div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="info-box">
            <h3><i class="fa-solid fa-circle-info" style="color:#b9852a; margin-right:6px;"></i>Sobre esta consulta</h3>
            <p>Esta pantalla es una demostración del módulo de medición para la ciudad de Pampas: permite ver consumo por suministro/medidor de forma <strong>informativa</strong>, similar a una consulta de recibo, pero <strong>sin cobro</strong> (gestión municipal del agua).</p>
        </div>
    <?php portalFoot(); ?>
