<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Administrador', 'Operador', 'ATENCION', 'JEFE_AGUA']);
requirePermission('reclamos','ver');
$db = getDB();
$id = (int)($_GET['id'] ?? $_POST['id_reclamo'] ?? 0);

$stmt = $db->prepare("SELECT r.*, v.nombre_via, v.tipo_via, s.id_sector, s.nombre_sector,
                             t.nombre AS tipo_nombre
                      FROM reclamo r
                      JOIN via v ON r.id_via = v.id_via
                      JOIN sector s ON v.id_sector = s.id_sector
                      LEFT JOIN tipo_reclamo t ON t.id_tipo = r.id_tipo
                      WHERE r.id_reclamo = ?");
$stmt->execute([$id]);
$reclamo = $stmt->fetch();

if (!$reclamo) {
    setFlash('danger', 'Reclamo no encontrado.');
    header('Location: ' . BASE_URL . '/modules/reclamos/index.php');
    exit;
}

$tipos = $db->query("SELECT id_tipo, nombre FROM tipo_reclamo WHERE activo = 1 ORDER BY nombre")->fetchAll();
$viajes = $db->query("
    SELECT vj.id_viaje, COALESCE(vj.hora_carga, vj.hora_salida) AS fecha,
           vj.volumen_cargado, vj.volumen_entregado, ca.placa,
           (SELECT GROUP_CONCAT(DISTINCT s2.nombre_sector ORDER BY s2.nombre_sector SEPARATOR ', ')
              FROM programacion_via pv
              JOIN via vi2 ON vi2.id_via = pv.id_via
              JOIN sector s2 ON s2.id_sector = vi2.id_sector
             WHERE pv.id_programacion = vj.id_programacion) AS sectores
    FROM viaje vj
    JOIN programacion p ON p.id_programacion = vj.id_programacion
    JOIN camion ca ON ca.id_camion = p.id_camion
    ORDER BY vj.id_viaje DESC
    LIMIT 150
")->fetchAll();
$otros = $db->prepare("
    SELECT r.id_reclamo, r.codigo_seguimiento, r.fecha_reclamo, v.tipo_via, v.nombre_via
    FROM reclamo r JOIN via v ON v.id_via = r.id_via
    WHERE r.id_reclamo <> ?
    ORDER BY r.fecha_reclamo DESC
    LIMIT 200
");
$otros->execute([$id]);
$otros = $otros->fetchAll();

$historial = $db->prepare("
    SELECT re.*, u.nombres, u.apellidos
    FROM reclamo_estado re
    LEFT JOIN usuario u ON u.id_usuario = re.id_usuario
    WHERE re.id_reclamo = ?
    ORDER BY re.fecha_hora, re.id_reclamo_estado
");
$historial->execute([$id]);
$historial = $historial->fetchAll();

$estadosValidos = ['PENDIENTE', 'EN_PROCESO', 'ATENDIDO', 'CERRADO', 'RECHAZADO', 'DERIVADO'];
$canales = ['PORTAL' => 'Portal', 'TELEFONO' => 'Teléfono', 'PRESENCIAL' => 'Presencial'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $estado = in_array($_POST['estado'] ?? '', $estadosValidos, true) ? $_POST['estado'] : '';
    $idTipo = (int)($_POST['id_tipo'] ?? 0);
    $accion = trim($_POST['accion_realizada'] ?? '');
    $responsable = trim($_POST['responsable_accion'] ?? '');
    $respuesta = trim($_POST['respuesta_publica'] ?? '');
    $area = trim($_POST['area_derivada'] ?? '');
    $idOriginal = (int)($_POST['id_reclamo_original'] ?? 0);
    $idViajeRes = (int)($_POST['id_viaje_res'] ?? 0);
    $version = (int)($_POST['version'] ?? 0);

    $errores = [];
    if ($estado === '') { $errores[] = 'Seleccione un estado válido.'; }
    if ($idTipo <= 0) { $errores[] = 'Seleccione el tipo de reclamo.'; }
    if ($idOriginal === $id) { $errores[] = 'Un reclamo no puede ser duplicado de sí mismo.'; }
    if ($idOriginal > 0) {
        $stmt = $db->prepare("SELECT 1 FROM reclamo WHERE id_reclamo = ?");
        $stmt->execute([$idOriginal]);
        if (!$stmt->fetchColumn()) { $errores[] = 'El reclamo original seleccionado no existe.'; }
    }
    $validacion = validateClaimClosure($estado, $accion, $responsable, $respuesta, $area);
    if (!$validacion['status']) { $errores[] = $validacion['message']; }

    if ($version !== (int)$reclamo['version']) {
        setFlash('danger', 'El reclamo cambió mientras lo editaba (RN-31). Vuelva a cargarlo e intente de nuevo.');
        header('Location: ' . BASE_URL . '/modules/reclamos/editar.php?id=' . $id);
        exit;
    }

    if ($errores) {
        foreach ($errores as $error) { setFlash('danger', $error); }
    } else {
        try {
            $terminal = in_array($estado, ['ATENDIDO', 'CERRADO', 'RECHAZADO', 'DERIVADO'], true);
            $fechaCierre = $terminal ? ($reclamo['fecha_cierre'] ?: date('Y-m-d H:i:s')) : null;

            $fechaAtencion = $reclamo['fecha_atencion'] ?? null;
            $fechaRespuesta = $reclamo['fecha_respuesta'] ?? null;
            if (in_array($estado, ['EN_PROCESO','ATENDIDO','CERRADO','DERIVADO'], true) && empty($fechaAtencion)) $fechaAtencion = date('Y-m-d H:i:s');
            if ($respuesta !== '' && empty($fechaRespuesta)) $fechaRespuesta = date('Y-m-d H:i:s');
            $prioridad = in_array($_POST['prioridad'] ?? ($reclamo['prioridad'] ?? 'MEDIA'), ['BAJA','MEDIA','ALTA','CRITICA'], true) ? ($_POST['prioridad'] ?? ($reclamo['prioridad'] ?? 'MEDIA')) : 'MEDIA';
            $encuestaCal = $_POST['encuesta_calificacion'] ?? null;
            $encuestaCal = ($encuestaCal !== '' && is_numeric($encuestaCal) && $encuestaCal >= 1 && $encuestaCal <= 5) ? (int)$encuestaCal : null;
            $encuestaCom = trim($_POST['encuesta_comentario'] ?? '');
            $stmt = $db->prepare("UPDATE reclamo
                SET estado = ?, id_tipo = ?, accion_realizada = ?, solucion = ?, responsable_accion = ?,
                    respuesta_publica = ?, area_derivada = ?, id_reclamo_original = ?, id_viaje_res = ?,
                    fecha_cierre = ?, fecha_atencion=?, fecha_respuesta=?, prioridad=?,
                    encuesta_calificacion = ?, encuesta_comentario = ?, version = version + 1
                WHERE id_reclamo = ? AND version = ?");
            $stmt->execute([
                $estado,
                $idTipo,
                $accion !== '' ? $accion : null,
                $accion !== '' ? $accion : null,
                $responsable !== '' ? $responsable : null,
                $respuesta !== '' ? $respuesta : null,
                $area !== '' ? $area : null,
                $idOriginal > 0 ? $idOriginal : null,
                $idViajeRes > 0 ? $idViajeRes : null,
                $fechaCierre,
                $fechaAtencion,
                $fechaRespuesta,
                $prioridad,
                $encuestaCal,
                $encuestaCom !== '' ? $encuestaCom : null,
                $id,
                $version,
            ]);
            if ($stmt->rowCount() === 0) {
                throw new RuntimeException('El reclamo cambió mientras lo editaba (RN-31).');
            }

            if ($estado !== $reclamo['estado']) {
                $db->prepare("INSERT INTO reclamo_estado (id_reclamo, estado, fecha_hora, id_usuario, observacion)
                              VALUES (?, ?, NOW(), ?, ?)")
                   ->execute([$id, $estado, $_SESSION['user_id'], mb_substr($respuesta !== '' ? $respuesta : $accion, 0, 255)]);
            }

            auditLog('reclamo', $id, 'UPDATE', ['estado' => $reclamo['estado'], 'version' => (int)$reclamo['version']], [
                'estado' => $estado,
                'tipo' => $idTipo,
                'respuesta_publica' => $respuesta,
                'duplicado_de' => $idOriginal ?: null,
            ]);
            setFlash('success', 'Reclamo actualizado. Estado: ' . estadoReclamoEtiqueta($estado) . '.');
            header('Location: ' . BASE_URL . '/modules/reclamos/editar.php?id=' . $id);
            exit;
        } catch (Throwable $e) {
            setFlash('danger', 'No se pudo actualizar: ' . $e->getMessage());
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Reclamo <?php echo sanitize(codigoSeguimientoFormatear($reclamo['codigo_seguimiento'])); ?></h1>
        <p class="text-gray-500">Registre la atención, la respuesta pública y el vínculo con reclamos duplicados.</p>
    </div>
    <a href="<?php echo BASE_URL; ?>/modules/reclamos/index.php" class="bg-gray-100 hover:bg-gray-200 text-gray-600 px-4 py-2 rounded-lg font-bold text-sm flex items-center self-start md:self-auto">
        <i class="fa-solid fa-arrow-left mr-2"></i> Volver al listado
    </a>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <div class="xl:col-span-2 space-y-6">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between">
                <h2 class="font-bold text-gray-700 flex items-center"><i class="fa-solid fa-circle-info mr-2 text-blue-600"></i> Datos registrados</h2>
                <span class="px-2 py-1 rounded-full text-xs font-bold <?php echo estadoBadge($reclamo['estado']); ?>"><?php echo estadoReclamoEtiqueta($reclamo['estado']); ?></span>
                <?php
                $sla = slaReclamo($reclamo['prioridad'] ?? 'MEDIA', $reclamo['fecha_reclamo'], $reclamo['estado']);
                if ($sla['estado'] !== 'RESUELTO'):
                ?>
                <span class="px-2 py-1 rounded-full text-xs font-bold <?php echo $sla['color']; ?>" title="SLA: <?php echo $sla['label']; ?>">
                    <i class="fa-solid fa-clock mr-1"></i><?php echo $sla['label']; ?>
                    <?php if ($sla['min_restantes'] !== null): ?>
                        <span class="text-[10px] opacity-80 ml-1">(<?php echo $sla['min_restantes']; ?> min restantes)</span>
                    <?php endif; ?>
                </span>
                <?php endif; ?>
            </div>
            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-5 text-sm">
                <div>
                    <span class="block text-xs font-semibold text-gray-400 uppercase mb-1">Código de seguimiento</span>
                    <p class="font-mono font-bold text-gray-800 bg-gray-50 border border-gray-200 rounded-lg p-2.5"><?php echo sanitize(codigoSeguimientoFormatear($reclamo['codigo_seguimiento'])); ?></p>
                </div>
                <div>
                    <span class="block text-xs font-semibold text-gray-400 uppercase mb-1">Canal</span>
                    <p class="text-gray-700 bg-gray-50 border border-gray-200 rounded-lg p-2.5"><?php echo $canales[$reclamo['canal']] ?? sanitize($reclamo['canal']); ?></p>
                </div>
                <div>
                    <span class="block text-xs font-semibold text-gray-400 uppercase mb-1">Vía y sector</span>
                    <p class="text-gray-700 bg-gray-50 border border-gray-200 rounded-lg p-2.5"><?php echo sanitize($reclamo['tipo_via'] . ' ' . $reclamo['nombre_via'] . ' · ' . $reclamo['nombre_sector']); ?></p>
                </div>
                <div>
                    <span class="block text-xs font-semibold text-gray-400 uppercase mb-1">Tipo</span>
                    <p class="text-gray-700 bg-gray-50 border border-gray-200 rounded-lg p-2.5"><?php echo sanitize($reclamo['tipo_nombre'] ?? 'Sin clasificar'); ?></p>
                </div>
                <div>
                    <span class="block text-xs font-semibold text-gray-400 uppercase mb-1">Fecha del reclamo</span>
                    <p class="text-gray-700 bg-gray-50 border border-gray-200 rounded-lg p-2.5"><?php echo formatDateTime($reclamo['fecha_reclamo']); ?></p>
                </div>
                <div>
                    <span class="block text-xs font-semibold text-gray-400 uppercase mb-1">Fecha de cierre</span>
                    <p class="text-gray-700 bg-gray-50 border border-gray-200 rounded-lg p-2.5"><?php echo $reclamo['fecha_cierre'] ? formatDateTime($reclamo['fecha_cierre']) : '—'; ?></p>
                </div>
                <div class="md:col-span-2">
                    <span class="block text-xs font-semibold text-gray-400 uppercase mb-1">Descripción</span>
                    <p class="text-gray-700 bg-gray-50 border border-gray-200 rounded-lg p-2.5 whitespace-pre-line"><?php echo sanitize($reclamo['descripcion']); ?></p>
                </div>
                <?php if ($reclamo['nombre_contacto'] || $reclamo['telefono_contacto']): ?>
                <div class="md:col-span-2">
                    <span class="block text-xs font-semibold text-gray-400 uppercase mb-1">Contacto (no público)</span>
                    <p class="text-gray-700 bg-gray-50 border border-gray-200 rounded-lg p-2.5">
                        <?php echo sanitize(trim(($reclamo['nombre_contacto'] ?? '') . ' ' . ($reclamo['telefono_contacto'] ?? ''))); ?>
                    </p>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-5 border-b border-gray-100 bg-gray-50/50">
                <h2 class="font-bold text-gray-700 flex items-center"><i class="fa-solid fa-screwdriver-wrench mr-2 text-blue-600"></i> Gestión del reclamo</h2>
            </div>
            <form method="POST">
                <input type="hidden" name="id_reclamo" value="<?php echo (int)$reclamo['id_reclamo']; ?>">
                <input type="hidden" name="version" value="<?php echo (int)$reclamo['version']; ?>">
                <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label for="estado" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Estado *</label>
                        <select id="estado" name="estado" required class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                            <?php foreach ($estadosValidos as $e): ?>
                            <option value="<?php echo $e; ?>" <?php echo $reclamo['estado'] === $e ? 'selected' : ''; ?>><?php echo estadoReclamoEtiqueta($e); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="id_tipo" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Tipo *</label>
                        <select id="id_tipo" name="id_tipo" required class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                            <option value="">Seleccione el tipo</option>
                            <?php foreach ($tipos as $t): ?>
                            <option value="<?php echo (int)$t['id_tipo']; ?>" <?php echo (int)$reclamo['id_tipo'] === (int)$t['id_tipo'] ? 'selected' : ''; ?>><?php echo sanitize($t['nombre']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="prioridad" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Prioridad</label>
                        <select id="prioridad" name="prioridad" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                            <?php foreach (['BAJA','MEDIA','ALTA','CRITICA'] as $pr): ?>
                            <option value="<?php echo $pr; ?>" <?php echo ($reclamo['prioridad'] ?? 'MEDIA') === $pr ? 'selected' : ''; ?>><?php echo $pr; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="responsable_accion" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Responsable de la acción</label>
                        <input type="text" id="responsable_accion" name="responsable_accion" maxlength="120" value="<?php echo sanitize($reclamo['responsable_accion'] ?? ''); ?>"
                               class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5"
                               placeholder="Persona u oficina que atendió">
                        <p class="mt-1 text-xs text-gray-400">Obligatorio para ATENDIDO o CERRADO (RN-04).</p>
                    </div>
                    <div>
                        <label for="area_derivada" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Área de derivación</label>
                        <input type="text" id="area_derivada" name="area_derivada" maxlength="100" value="<?php echo sanitize($reclamo['area_derivada'] ?? ''); ?>"
                               class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5"
                               placeholder="Ej. Obras Públicas">
                        <p class="mt-1 text-xs text-gray-400">Obligatorio si el estado es DERIVADO.</p>
                    </div>
                    <div class="md:col-span-2">
                        <label for="accion_realizada" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Acción realizada</label>
                        <textarea id="accion_realizada" name="accion_realizada" rows="3" maxlength="2000"
                                  class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5 resize-y"
                                  placeholder="Detalle de la acción efectuada"><?php echo sanitize($reclamo['accion_realizada'] ?? $reclamo['solucion'] ?? ''); ?></textarea>
                    </div>
                    <div class="md:col-span-2">
                        <label for="respuesta_publica" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Respuesta pública</label>
                        <textarea id="respuesta_publica" name="respuesta_publica" rows="3" maxlength="2000"
                                  class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5 resize-y"
                                  placeholder="Texto que verá el ciudadano al consultar su código"><?php echo sanitize($reclamo['respuesta_publica'] ?? ''); ?></textarea>
                        <p class="mt-1 text-xs text-gray-400">Obligatoria para CERRADO, RECHAZADO y DERIVADO. Nunca escriba datos personales.</p>
                    </div>
                    <div>
                        <label for="id_viaje_res" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Viaje de resolución (opcional)</label>
                        <select id="id_viaje_res" name="id_viaje_res" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                            <option value="">Sin viaje asociado</option>
                            <?php foreach ($viajes as $vj): ?>
                            <option value="<?php echo (int)$vj['id_viaje']; ?>" <?php echo (int)($reclamo['id_viaje_res'] ?? 0) === (int)$vj['id_viaje'] ? 'selected' : ''; ?>>
                                #<?php echo (int)$vj['id_viaje']; ?> · <?php echo sanitize(formatDateTime($vj['fecha']) . ' · ' . ($vj['sectores'] ?? 'Sin sector') . ' · ' . $vj['placa']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="id_reclamo_original" class="block text-xs font-semibold text-gray-400 uppercase mb-1">Duplicado de (opcional)</label>
                        <select id="id_reclamo_original" name="id_reclamo_original" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                            <option value="">No es duplicado</option>
                            <?php foreach ($otros as $o): ?>
                            <option value="<?php echo (int)$o['id_reclamo']; ?>" <?php echo (int)($reclamo['id_reclamo_original'] ?? 0) === (int)$o['id_reclamo'] ? 'selected' : ''; ?>>
                                <?php echo sanitize(codigoSeguimientoFormatear($o['codigo_seguimiento']) . ' · ' . formatDate($o['fecha_reclamo']) . ' · ' . $o['tipo_via'] . ' ' . $o['nombre_via']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="mt-1 text-xs text-gray-400">RN-16: un duplicado se cuenta una sola vez en los indicadores.</p>
                    </div>
                </div>

                <?php if ($reclamo['estado'] === 'CERRADO'): ?>
                <div class="md:col-span-2">
                    <div class="bg-indigo-50 border border-indigo-200 rounded-lg p-5">
                        <h3 class="text-xs font-bold text-indigo-800 uppercase mb-3 flex items-center">
                            <i class="fa-solid fa-star mr-2"></i> Encuesta de satisfacción del ciudadano
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Calificación (1-5)</label>
                                <select name="encuesta_calificacion" class="w-full bg-white border border-indigo-200 text-gray-700 text-sm rounded-lg p-2.5">
                                    <option value="">Sin calificar</option>
                                    <?php for ($i = 5; $i >= 1; $i--): ?>
                                    <option value="<?php echo $i; ?>" <?php echo (($reclamo['encuesta_calificacion'] ?? 0) == $i) ? 'selected' : ''; ?>><?php echo $i; ?> estrella<?php echo $i > 1 ? 's' : ''; ?></option>
                                    <?php endfor; ?>
                                </select>
                                <p class="mt-1 text-xs text-gray-400">1 = Muy insatisfecho · 5 = Muy satisfecho</p>
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Comentario del ciudadano</label>
                                <textarea name="encuesta_comentario" rows="2" maxlength="1000" class="w-full bg-white border border-indigo-200 text-gray-700 text-sm rounded-lg p-2.5 resize-y"><?php echo sanitize($reclamo['encuesta_comentario'] ?? ''); ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <div class="px-6 py-4 bg-gray-50/50 border-t border-gray-100 flex justify-end gap-3">
                    <a href="<?php echo BASE_URL; ?>/modules/reclamos/index.php" class="bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-bold py-2.5 px-6 rounded-lg">Cancelar</a>
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2.5 px-6 rounded-lg shadow-sm">
                        <i class="fa-solid fa-floppy-disk mr-2"></i> Actualizar reclamo
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="space-y-6">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-5 border-b border-gray-100 bg-gray-50/50">
                <h2 class="font-bold text-gray-700 flex items-center"><i class="fa-solid fa-clock-rotate-left mr-2 text-blue-600"></i> Historial de estados</h2>
            </div>
            <div class="p-5">
                <?php if ($historial): ?>
                <ol class="relative border-l border-gray-200 ml-2 space-y-5">
                    <?php foreach ($historial as $h): ?>
                    <li class="ml-4">
                        <span class="absolute -left-2 mt-1.5 w-3.5 h-3.5 rounded-full <?php echo $h['estado'] === 'CERRADO' ? 'bg-green-500' : ($h['estado'] === 'RECHAZADO' ? 'bg-red-500' : 'bg-blue-500'); ?>"></span>
                        <p class="text-sm font-semibold text-gray-800"><?php echo estadoReclamoEtiqueta($h['estado']); ?></p>
                        <p class="text-xs text-gray-500"><?php echo formatDateTime($h['fecha_hora']); ?> · <?php echo sanitize(trim(($h['nombres'] ?? 'Sistema') . ' ' . ($h['apellidos'] ?? ''))); ?></p>
                        <?php if ($h['observacion']): ?>
                        <p class="text-xs text-gray-500 mt-1 italic"><?php echo sanitize($h['observacion']); ?></p>
                        <?php endif; ?>
                    </li>
                    <?php endforeach; ?>
                </ol>
                <?php else: ?>
                <p class="text-sm text-gray-400 italic">Sin historial registrado.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="bg-blue-50 border border-blue-100 rounded-xl p-5 text-sm text-blue-800">
            <p class="font-bold mb-2"><i class="fa-solid fa-circle-info mr-2"></i>Flujo recomendado</p>
            <p class="text-xs leading-relaxed">Pendiente → En proceso (clasificar) → Atendido (acción + responsable) → Cerrado (respuesta pública). Si no corresponde al reparto, use Derivado indicando el área. Si el reclamo no es válido, use Rechazado con una respuesta pública.</p>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
