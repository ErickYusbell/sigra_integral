<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/sistema.php';
requireLogin();
requireRole(['Administrador', 'Operador', 'Consulta']);

$db = getDB();
$puedeEscribir = $_SESSION['user_role'] === 'Operador';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $puedeEscribir) {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'autorizacion') {
        $idCamion = (int)($_POST['id_camion'] ?? 0);
        $resolucion = trim($_POST['numero_resolucion'] ?? '');
        $emision = trim($_POST['fecha_emision'] ?? '');
        $vencimiento = trim($_POST['fecha_vencimiento'] ?? '');

        $fechaValida = fn($f) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $f) === 1;
        if ($idCamion <= 0 || $resolucion === '' || !$fechaValida($emision) || !$fechaValida($vencimiento) || $vencimiento < $emision) {
            setFlash('danger', 'Verifique camión, número de resolución y fechas (el vencimiento no puede ser anterior a la emisión).');
        } else {
            $stmt = $db->prepare("INSERT INTO autorizacion_camion (id_camion, numero_resolucion, fecha_emision, fecha_vencimiento, registrado_por, fecha_registro) VALUES (?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$idCamion, mb_substr($resolucion, 0, 60), $emision, $vencimiento, $_SESSION['user_id']]);
            $idAut = (int)$db->lastInsertId();
            sistemaAuditar('autorizacion_camion', $idAut, 'INSERT', null, ['camion' => $idCamion, 'resolucion' => $resolucion, 'emision' => $emision, 'vencimiento' => $vencimiento]);
            $cambios = actualizarCamionesNoAptos($db);
            setFlash('success', 'Autorización sanitaria registrada.' . ($cambios ? ' Estado de flota actualizado: ' . implode(', ', $cambios) . '.' : ''));
        }
    } elseif ($accion === 'limpieza') {
        $idCamion = (int)($_POST['id_camion'] ?? 0);
        $fecha = trim($_POST['fecha'] ?? '');
        $tipo = $_POST['tipo'] ?? 'INTERNA';
        $responsable = trim($_POST['responsable'] ?? '');
        $observacion = trim($_POST['observacion'] ?? '');

        if (!in_array($tipo, ['INTERNA', 'EXTERNA', 'DESINFECCION'], true)) { $tipo = 'INTERNA'; }
        if ($idCamion <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) || $responsable === '') {
            setFlash('danger', 'Verifique camión, fecha y responsable de la limpieza.');
        } else {
            $stmt = $db->prepare("INSERT INTO registro_limpieza (id_camion, fecha, tipo, responsable, observacion, registrado_por, fecha_registro) VALUES (?, ?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$idCamion, $fecha, $tipo, mb_substr($responsable, 0, 100), $observacion !== '' ? mb_substr($observacion, 0, 255) : null, $_SESSION['user_id']]);
            $idLimpieza = (int)$db->lastInsertId();
            sistemaAuditar('registro_limpieza', $idLimpieza, 'INSERT', null, ['camion' => $idCamion, 'fecha' => $fecha, 'tipo' => $tipo]);
            setFlash('success', 'Registro de limpieza guardado.');
        }
    }

    header('Location: ' . BASE_URL . '/modules/camiones/sanitario.php');
    exit;
}

$flota = camionesSanitarios($db);

$historicoAut = $db->query("
    SELECT a.*, c.placa, u.nombres, u.apellidos
    FROM autorizacion_camion a
    JOIN camion c ON c.id_camion = a.id_camion
    LEFT JOIN usuario u ON u.id_usuario = a.registrado_por
    ORDER BY a.fecha_vencimiento DESC, a.id_autorizacion DESC
    LIMIT 50
")->fetchAll();
$autPorCamion = [];
foreach ($historicoAut as $a) {
    $autPorCamion[(int)$a['id_camion']][] = $a;
}

$historicoLimpieza = $db->query("
    SELECT l.*, c.placa, u.nombres, u.apellidos
    FROM registro_limpieza l
    JOIN camion c ON c.id_camion = l.id_camion
    LEFT JOIN usuario u ON u.id_usuario = l.registrado_por
    ORDER BY l.fecha DESC, l.id_limpieza DESC
    LIMIT 50
")->fetchAll();
$limpiezaPorCamion = [];
foreach ($historicoLimpieza as $l) {
    $limpiezaPorCamion[(int)$l['id_camion']][] = $l;
}

$totalVencidas = 0;
$totalPorVencer = 0;
$totalSinAuth = 0;
$totalLimpiezaPendiente = 0;
foreach ($flota as $c) {
    if ($c['vencimiento'] === null) { $totalSinAuth++; }
    elseif ($c['vencida']) { $totalVencidas++; }
    elseif ($c['por_vencer']) { $totalPorVencer++; }
    if ($c['limpieza_vencida']) { $totalLimpiezaPendiente++; }
}

$etiquetasTipo = ['INTERNA' => 'Interna', 'EXTERNA' => 'Externa', 'DESINFECCION' => 'Desinfección'];
$avisoDias = (int)param('aviso_vencimiento_sanitario_dias', 30);
$limpiezaDias = (int)param('limpieza_cada_dias', 7);

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Control sanitario de la flota</h1>
        <p class="text-gray-500">Autorización sanitaria y limpieza de cisternas. El sistema bloquea camiones con autorización vencida (RN-28, RF-22).</p>
    </div>
    <div class="flex flex-wrap gap-2 text-xs font-semibold">
        <span class="bg-red-100 text-red-700 px-3 py-2 rounded-lg"><?php echo $totalVencidas; ?> vencida(s)</span>
        <span class="bg-amber-100 text-amber-700 px-3 py-2 rounded-lg"><?php echo $totalPorVencer; ?> por vencer</span>
        <span class="bg-gray-100 text-gray-600 px-3 py-2 rounded-lg"><?php echo $totalSinAuth; ?> sin autorización</span>
        <span class="bg-orange-100 text-orange-700 px-3 py-2 rounded-lg"><?php echo $totalLimpiezaPendiente; ?> limpieza pendiente</span>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-2 gap-8 mb-8">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-5 border-b border-gray-100 bg-gray-50/50">
            <h2 class="font-bold text-gray-700"><i class="fa-solid fa-file-shield mr-2 text-blue-600"></i>Situación por camión</h2>
            <p class="text-xs text-gray-400 mt-1">Aviso <?php echo $avisoDias; ?> días antes del vencimiento · limpieza cada <?php echo $limpiezaDias; ?> días.</p>
        </div>
        <div class="divide-y divide-gray-100">
            <?php foreach ($flota as $c): ?>
            <div class="p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="font-bold text-gray-800"><i class="fa-solid fa-truck mr-2 text-gray-400"></i><?php echo sanitize($c['placa']); ?>
                            <span class="ml-2 px-2 py-0.5 rounded-full text-[11px] font-bold <?php echo $c['estado'] === 'DISPONIBLE' ? 'bg-green-100 text-green-700' : ($c['estado'] === 'NO_APTO' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700'); ?>"><?php echo sanitize($c['estado']); ?></span>
                        </p>
                        <p class="text-xs text-gray-500 mt-1">Capacidad <?php echo number_format((float)$c['capacidad_litros'], 0, '.', ','); ?> L</p>
                    </div>
                    <?php if ($c['vencida']): ?>
                    <span class="bg-red-100 text-red-700 text-[11px] font-bold px-2 py-1 rounded"><i class="fa-solid fa-circle-xmark mr-1"></i>No apto</span>
                    <?php elseif ($c['por_vencer']): ?>
                    <span class="bg-amber-100 text-amber-700 text-[11px] font-bold px-2 py-1 rounded"><i class="fa-solid fa-clock mr-1"></i>Por vencer</span>
                    <?php elseif ($c['vencimiento'] === null): ?>
                    <span class="bg-gray-100 text-gray-600 text-[11px] font-bold px-2 py-1 rounded"><i class="fa-solid fa-circle-question mr-1"></i>Sin autorización</span>
                    <?php else: ?>
                    <span class="bg-green-100 text-green-700 text-[11px] font-bold px-2 py-1 rounded"><i class="fa-solid fa-circle-check mr-1"></i>Vigente</span>
                    <?php endif; ?>
                </div>

                <div class="grid grid-cols-2 gap-3 mt-3 text-xs">
                    <div class="bg-gray-50 rounded-lg p-2.5">
                        <p class="text-gray-400 uppercase font-semibold">Autorización</p>
                        <p class="text-gray-700 font-semibold mt-0.5"><?php echo sanitize($c['resolucion'] ?? 'Sin resolución'); ?></p>
                        <p class="text-gray-500"><?php echo $c['vencimiento'] ? 'Vence ' . formatDate($c['vencimiento']) : 'No registrada'; ?></p>
                        <?php if ($c['dias_restantes'] !== null): ?>
                        <p class="<?php echo $c['vencida'] ? 'text-red-600' : ($c['por_vencer'] ? 'text-amber-600' : 'text-green-600'); ?> font-semibold">
                            <?php echo $c['vencida'] ? 'Vencida hace ' . abs((int)$c['dias_restantes']) . ' día(s)' : 'Faltan ' . (int)$c['dias_restantes'] . ' día(s)'; ?>
                        </p>
                        <?php endif; ?>
                    </div>
                    <div class="bg-gray-50 rounded-lg p-2.5">
                        <p class="text-gray-400 uppercase font-semibold">Limpieza</p>
                        <p class="text-gray-700 font-semibold mt-0.5"><?php echo $c['ultima_limpieza'] ? formatDate($c['ultima_limpieza']) : 'Sin registro'; ?></p>
                        <?php if ($c['dias_limpieza'] !== null): ?>
                        <p class="<?php echo $c['limpieza_vencida'] ? 'text-orange-600' : 'text-green-600'; ?> font-semibold">
                            <?php echo $c['limpieza_vencida'] ? 'Hace ' . (int)$c['dias_limpieza'] . ' día(s)' : 'Al día'; ?>
                        </p>
                        <?php endif; ?>
                        <p class="text-gray-500"><?php echo (int)$c['total_limpiezas']; ?> registro(s)</p>
                    </div>
                </div>

                <details class="mt-3 text-xs">
                    <summary class="cursor-pointer font-bold text-blue-600 hover:underline">Historial (<?php echo (int)$c['total_autorizaciones']; ?> autorizaciones · <?php echo (int)$c['total_limpiezas']; ?> limpiezas)</summary>
                    <div class="mt-2 space-y-3">
                        <div>
                            <p class="font-semibold text-gray-500 uppercase text-[10px] mb-1">Autorizaciones</p>
                            <?php if (!empty($autPorCamion[(int)$c['id_camion']])): ?>
                            <ul class="space-y-1">
                                <?php foreach ($autPorCamion[(int)$c['id_camion']] as $a): ?>
                                <li class="text-gray-600"><?php echo sanitize($a['numero_resolucion']); ?> · <?php echo formatDate($a['fecha_emision']); ?> → <?php echo formatDate($a['fecha_vencimiento']); ?><?php echo $a['nombres'] ? ' · ' . sanitize($a['nombres'] . ' ' . $a['apellidos']) : ''; ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <?php else: ?>
                            <p class="text-gray-400 italic">Sin autorizaciones.</p>
                            <?php endif; ?>
                        </div>
                        <div>
                            <p class="font-semibold text-gray-500 uppercase text-[10px] mb-1">Limpiezas</p>
                            <?php if (!empty($limpiezaPorCamion[(int)$c['id_camion']])): ?>
                            <ul class="space-y-1">
                                <?php foreach ($limpiezaPorCamion[(int)$c['id_camion']] as $l): ?>
                                <li class="text-gray-600"><?php echo formatDate($l['fecha']); ?> · <?php echo $etiquetasTipo[$l['tipo']]; ?> · <?php echo sanitize($l['responsable']); ?><?php echo $l['observacion'] ? ' · ' . sanitize($l['observacion']) : ''; ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <?php else: ?>
                            <p class="text-gray-400 italic">Sin limpiezas registradas.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </details>
            </div>
            <?php endforeach; ?>
            <?php if (!$flota): ?>
            <p class="p-8 text-center text-gray-400 italic">No hay camiones registrados.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="space-y-8">
        <?php if ($puedeEscribir): ?>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-5 border-b border-gray-100 bg-gray-50/50">
                <h2 class="font-bold text-gray-700"><i class="fa-solid fa-file-circle-plus mr-2 text-blue-600"></i>Registrar autorización sanitaria</h2>
            </div>
            <form method="POST" class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <input type="hidden" name="accion" value="autorizacion">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Camión</label>
                    <select name="id_camion" required class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                        <option value="">Seleccione…</option>
                        <?php foreach ($flota as $c): ?>
                        <option value="<?php echo (int)$c['id_camion']; ?>"><?php echo sanitize($c['placa']); ?> · <?php echo sanitize($c['estado']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Número de resolución</label>
                    <input type="text" name="numero_resolucion" maxlength="60" required placeholder="Ej. RA-2026-045" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Emisión</label>
                    <input type="date" name="fecha_emision" required value="<?php echo date('Y-m-d'); ?>" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Vencimiento</label>
                    <input type="date" name="fecha_vencimiento" required value="<?php echo date('Y-m-d', strtotime('+1 year')); ?>" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                </div>
                <div class="sm:col-span-2">
                    <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2.5 px-4 rounded-lg shadow-sm">
                        <i class="fa-solid fa-floppy-disk mr-2"></i> Guardar autorización
                    </button>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-5 border-b border-gray-100 bg-gray-50/50">
                <h2 class="font-bold text-gray-700"><i class="fa-solid fa-soap mr-2 text-blue-600"></i>Registrar limpieza</h2>
            </div>
            <form method="POST" class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <input type="hidden" name="accion" value="limpieza">
                <div>
                    <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Camión</label>
                    <select name="id_camion" required class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                        <option value="">Seleccione…</option>
                        <?php foreach ($flota as $c): ?>
                        <option value="<?php echo (int)$c['id_camion']; ?>"><?php echo sanitize($c['placa']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Fecha</label>
                    <input type="date" name="fecha" required max="<?php echo date('Y-m-d'); ?>" value="<?php echo date('Y-m-d'); ?>" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Tipo</label>
                    <select name="tipo" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                        <option value="INTERNA">Interna</option>
                        <option value="EXTERNA">Externa</option>
                        <option value="DESINFECCION">Desinfección</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Responsable</label>
                    <input type="text" name="responsable" maxlength="100" required class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Observación</label>
                    <input type="text" name="observacion" maxlength="255" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                </div>
                <div class="sm:col-span-2">
                    <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2.5 px-4 rounded-lg shadow-sm">
                        <i class="fa-solid fa-floppy-disk mr-2"></i> Guardar limpieza
                    </button>
                </div>
            </form>
        </div>
        <?php else: ?>
        <div class="bg-blue-50 border border-blue-100 rounded-xl p-5 text-sm text-blue-800">
            <p class="font-semibold"><i class="fa-solid fa-lock mr-2"></i>Solo lectura</p>
            <p class="mt-1 text-blue-700">El registro de autorizaciones y limpiezas lo realiza el Operador. El Administrador mantiene los maestros de camiones.</p>
        </div>
        <?php endif; ?>

        <div class="bg-amber-50 border border-amber-200 rounded-xl p-5 text-sm text-amber-800">
            <p class="font-semibold"><i class="fa-solid fa-triangle-exclamation mr-2"></i>Bloqueo automático</p>
            <p class="mt-1">Al registrar una autorización vencida, el sistema marca el camión como <strong>NO_APTO</strong> y no permite programarlo. Al renovarla vuelve a <strong>DISPONIBLE</strong> si no estaba en mantenimiento.</p>
            <a href="<?php echo BASE_URL; ?>/modules/camiones/index.php" class="inline-flex items-center mt-2 font-bold text-amber-900 hover:underline">
                <i class="fa-solid fa-arrow-right mr-2"></i>Volver a camiones
            </a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
