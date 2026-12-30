<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Administrador', 'Operador']);
$db = getDB();
$isAdmin = $_SESSION['user_role'] === 'Administrador';

$verId = (int)($_GET['ver'] ?? 0);
$editar = null;
if (isset($_GET['editar'])) {
    $stmt = $db->prepare("SELECT * FROM cuadrilla WHERE id_cuadrilla = ?");
    $stmt->execute([(int)$_GET['editar']]);
    $editar = $stmt->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$isAdmin) {
        setFlash('danger', 'Solo el Administrador puede modificar los maestros.');
        header('Location: ' . BASE_URL . '/modules/cuadrillas/index.php');
        exit;
    }

    $accion = $_POST['accion'] ?? '';
    $destino = BASE_URL . '/modules/cuadrillas/index.php';

    try {
        if ($accion === 'guardar') {
            $id = (int)($_POST['id_cuadrilla'] ?? 0);
            $nombre = trim($_POST['nombre'] ?? '');
            $idCamion = (int)($_POST['id_camion_habitual'] ?? 0);
            $modalidad = $_POST['modalidad_registro'] ?? 'APP';
            $estado = $_POST['estado'] ?? 'ACTIVA';

            if ($nombre === '') {
                setFlash('danger', 'El nombre de la cuadrilla es obligatorio.');
            } elseif (!in_array($modalidad, ['APP', 'FICHA'], true) || !in_array($estado, ['ACTIVA', 'INACTIVA'], true)) {
                setFlash('danger', 'Modalidad o estado no válido.');
            } else {
                $idCamion = $idCamion > 0 ? $idCamion : null;
                if ($id > 0) {
                    $stmt = $db->prepare("UPDATE cuadrilla SET nombre = ?, id_camion_habitual = ?, modalidad_registro = ?, estado = ? WHERE id_cuadrilla = ?");
                    $stmt->execute([$nombre, $idCamion, $modalidad, $estado, $id]);
                    $destino .= '?ver=' . $id;
                    setFlash('success', 'Cuadrilla actualizada.');
                } else {
                    $stmt = $db->prepare("INSERT INTO cuadrilla (nombre, id_camion_habitual, modalidad_registro, estado) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$nombre, $idCamion, $modalidad, $estado]);
                    $destino .= '?ver=' . (int)$db->lastInsertId();
                    setFlash('success', 'Cuadrilla creada. Agregue a sus integrantes.');
                }
            }
        } elseif ($accion === 'miembro_guardar') {
            $cid = (int)($_POST['id_cuadrilla'] ?? 0);
            $pid = (int)($_POST['id_personal'] ?? 0);
            $cargo = $_POST['cargo'] ?? 'AYUDANTE';
            $resp = isset($_POST['es_responsable']) ? 1 : 0;
            $supl = isset($_POST['es_suplente']) ? 1 : 0;

            if ($cid === 0 || $pid === 0) {
                setFlash('danger', 'Seleccione la cuadrilla y el integrante.');
            } elseif ($resp && $supl) {
                setFlash('danger', 'Un mismo integrante no puede ser responsable y suplente a la vez.');
            } elseif (!in_array($cargo, cargosCisterna(), true)) {
                setFlash('danger', 'Cargo no válido.');
            } else {
                $stmt = $db->prepare("SELECT cargo_habitual FROM personal_campo WHERE id_personal = ? AND estado = 'ACTIVO'");
                $stmt->execute([$pid]);
                $cargoPersona = $stmt->fetchColumn();
                if (!$cargoPersona) {
                    setFlash('danger', 'El integrante seleccionado no está activo.');
                    header('Location: ' . $destino . '?ver=' . $cid);
                    exit;
                }
                if (!in_array($cargoPersona, cargosCisterna(), true)) {
                    setFlash('danger', 'Solo choferes y ayudantes de cisterna integran las cuadrillas. El personal de otras tareas se registra en Personal.');
                    header('Location: ' . $destino . '?ver=' . $cid);
                    exit;
                }
                if ($resp) {
                    $db->prepare("UPDATE cuadrilla_miembro SET es_responsable = 0 WHERE id_cuadrilla = ?")->execute([$cid]);
                }
                if ($supl) {
                    $db->prepare("UPDATE cuadrilla_miembro SET es_suplente = 0 WHERE id_cuadrilla = ?")->execute([$cid]);
                }
                $stmt = $db->prepare("INSERT INTO cuadrilla_miembro (id_cuadrilla, id_personal, cargo, es_responsable, es_suplente) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE cargo = VALUES(cargo), es_responsable = VALUES(es_responsable), es_suplente = VALUES(es_suplente)");
                $stmt->execute([$cid, $pid, $cargo, $resp, $supl]);
                setFlash('success', 'Integrante asignado a la cuadrilla.');
            }
            $destino .= '?ver=' . $cid;
        } elseif ($accion === 'miembro_quitar') {
            $cid = (int)($_POST['id_cuadrilla'] ?? 0);
            $pid = (int)($_POST['id_personal'] ?? 0);
            $db->prepare("DELETE FROM cuadrilla_miembro WHERE id_cuadrilla = ? AND id_personal = ?")->execute([$cid, $pid]);
            setFlash('success', 'Integrante retirado de la cuadrilla.');
            $destino .= '?ver=' . $cid;
        }
    } catch (PDOException $e) {
        setFlash('danger', 'Error: ' . $e->getMessage());
    }

    header('Location: ' . $destino);
    exit;
}

$camiones = $db->query("SELECT id_camion, placa, capacidad_litros, estado FROM camion ORDER BY placa")->fetchAll();

$cuadrillas = $db->query("
    SELECT c.*, ca.placa,
           (SELECT COUNT(*) FROM cuadrilla_miembro m WHERE m.id_cuadrilla = c.id_cuadrilla) AS miembros,
           (SELECT CONCAT(p.nombres, ' ', p.apellidos)
              FROM cuadrilla_miembro m JOIN personal_campo p ON p.id_personal = m.id_personal
             WHERE m.id_cuadrilla = c.id_cuadrilla AND m.es_responsable = 1 LIMIT 1) AS responsable
    FROM cuadrilla c
    LEFT JOIN camion ca ON ca.id_camion = c.id_camion_habitual
    ORDER BY c.nombre
")->fetchAll();

$detalle = null;
$miembros = [];
$disponibles = [];
if ($verId > 0) {
    $stmt = $db->prepare("SELECT c.*, ca.placa, ca.capacidad_litros FROM cuadrilla c LEFT JOIN camion ca ON ca.id_camion = c.id_camion_habitual WHERE c.id_cuadrilla = ?");
    $stmt->execute([$verId]);
    $detalle = $stmt->fetch();

    if ($detalle) {
        $stmt = $db->prepare("
            SELECT m.*, p.dni, p.nombres, p.apellidos, p.estado, p.cargo_habitual
            FROM cuadrilla_miembro m
            JOIN personal_campo p ON p.id_personal = m.id_personal
            WHERE m.id_cuadrilla = ?
            ORDER BY m.es_responsable DESC, m.es_suplente DESC, p.apellidos, p.nombres
        ");
        $stmt->execute([$verId]);
        $miembros = $stmt->fetchAll();

        $stmt = $db->prepare("
            SELECT * FROM personal_campo
            WHERE estado = 'ACTIVO'
              AND cargo_habitual IN ('CHOFER', 'AYUDANTE')
              AND id_personal NOT IN (SELECT id_personal FROM cuadrilla_miembro WHERE id_cuadrilla = ?)
            ORDER BY apellidos, nombres
        ");
        $stmt->execute([$verId]);
        $disponibles = $stmt->fetchAll();
    }
}

$sinResponsable = $detalle && !array_filter($miembros, fn($m) => (int)$m['es_responsable'] === 1);

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Cuadrillas de cisterna</h1>
        <p class="text-gray-500">Solo choferes y ayudantes de cisterna por camión. El personal de otras tareas (operación, calidad, lecturas, almacén, atención y gestión) está en <a href="<?php echo BASE_URL; ?>/modules/personal/index.php" class="text-blue-600 font-semibold">Personal</a>.</p>
    </div>
    <?php if (!$isAdmin): ?>
    <span class="text-xs font-semibold text-gray-500 bg-gray-100 px-3 py-2 rounded-lg"><i class="fa-solid fa-lock mr-2"></i>Solo lectura</span>
    <?php endif; ?>
</div>

<?php if ($isAdmin && !$verId): ?>
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-8">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50">
        <h2 class="font-bold text-gray-700 flex items-center">
            <i class="fa-solid fa-people-group mr-2 text-blue-600"></i> <?php echo $editar ? 'Editar cuadrilla' : 'Nueva cuadrilla'; ?>
        </h2>
    </div>
    <form method="POST" class="p-6">
        <input type="hidden" name="accion" value="guardar">
        <input type="hidden" name="id_cuadrilla" value="<?php echo $editar['id_cuadrilla'] ?? 0; ?>">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Nombre *</label>
                <input type="text" name="nombre" maxlength="60" required value="<?php echo sanitize($editar['nombre'] ?? ''); ?>"
                       placeholder="Ej. Cuadrilla Norte"
                       class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Camión habitual</label>
                <select name="id_camion_habitual" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                    <option value="">Sin asignar</option>
                    <?php foreach ($camiones as $c): ?>
                    <option value="<?php echo $c['id_camion']; ?>" <?php echo (int)($editar['id_camion_habitual'] ?? 0) === (int)$c['id_camion'] ? 'selected' : ''; ?>>
                        <?php echo sanitize($c['placa']); ?> (<?php echo number_format($c['capacidad_litros'], 0); ?> L)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Modalidad de registro</label>
                <select name="modalidad_registro" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                    <option value="APP" <?php echo ($editar['modalidad_registro'] ?? 'APP') === 'APP' ? 'selected' : ''; ?>>Aplicación (APP)</option>
                    <option value="FICHA" <?php echo ($editar['modalidad_registro'] ?? '') === 'FICHA' ? 'selected' : ''; ?>>Ficha en papel</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Estado</label>
                <select name="estado" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                    <option value="ACTIVA" <?php echo ($editar['estado'] ?? 'ACTIVA') === 'ACTIVA' ? 'selected' : ''; ?>>Activa</option>
                    <option value="INACTIVA" <?php echo ($editar['estado'] ?? '') === 'INACTIVA' ? 'selected' : ''; ?>>Inactiva</option>
                </select>
            </div>
        </div>
        <div class="mt-6 flex justify-end gap-3">
            <?php if ($editar): ?>
            <a href="<?php echo BASE_URL; ?>/modules/cuadrillas/index.php" class="bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-bold py-2.5 px-6 rounded-lg">Cancelar</a>
            <?php endif; ?>
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2.5 px-6 rounded-lg shadow-sm">
                <i class="fa-solid fa-floppy-disk mr-2"></i> <?php echo $editar ? 'Guardar cambios' : 'Crear cuadrilla'; ?>
            </button>
        </div>
    </form>
</div>
<?php endif; ?>

<?php if ($verId > 0): ?>
    <?php if (!$detalle): ?>
    <div class="bg-red-50 border border-red-200 text-red-700 rounded-xl p-6">Cuadrilla no encontrada.</div>
    <?php else: ?>
    <div class="mb-6">
        <a href="<?php echo BASE_URL; ?>/modules/cuadrillas/index.php" class="text-sm font-semibold text-blue-600 hover:text-blue-800"><i class="fa-solid fa-arrow-left mr-2"></i>Volver al listado</a>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-8">
        <div class="p-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-800"><?php echo sanitize($detalle['nombre']); ?></h2>
                <p class="text-sm text-gray-500 mt-1">
                    Camión habitual: <strong><?php echo $detalle['placa'] ? sanitize($detalle['placa']) : 'sin asignar'; ?></strong>
                    · Modalidad: <strong><?php echo $detalle['modalidad_registro'] === 'APP' ? 'APP' : 'Ficha'; ?></strong>
                    · Estado: <span class="px-2 py-0.5 rounded-full text-xs font-bold <?php echo estadoBadge($detalle['estado']); ?>"><?php echo sanitize($detalle['estado']); ?></span>
                </p>
            </div>
            <?php if ($isAdmin): ?>
            <a href="?editar=<?php echo $detalle['id_cuadrilla']; ?>" class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-bold py-2 px-4 rounded-lg"><i class="fa-solid fa-pen mr-2"></i>Editar datos</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if (count($miembros) < 3 || $sinResponsable): ?>
    <div class="mb-6 bg-amber-50 border border-amber-200 text-amber-800 rounded-xl p-4 text-sm flex items-start gap-3">
        <i class="fa-solid fa-triangle-exclamation mt-0.5"></i>
        <div>
            <p class="font-semibold">Composición incompleta (RN-21 / RN-22)</p>
            <p>Una cuadrilla activa debe tener 3 integrantes y un responsable de registro identificado.
            Actualmente tiene <?php echo count($miembros); ?> integrante(s)<?php echo $sinResponsable ? ' y ningún responsable' : ''; ?>.</p>
        </div>
    </div>
    <?php endif; ?>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-8">
        <div class="p-5 border-b border-gray-100 bg-gray-50/50">
            <h3 class="font-bold text-gray-700"><i class="fa-solid fa-users mr-2 text-blue-600"></i>Integrantes</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold">
                    <tr>
                        <th class="px-6 py-3">Integrante</th>
                        <th class="px-6 py-3">DNI</th>
                        <th class="px-6 py-3">Cargo en cuadrilla</th>
                        <th class="px-6 py-3">Rol</th>
                        <th class="px-6 py-3">Estado</th>
                        <?php if ($isAdmin): ?><th class="px-6 py-3 text-right">Acciones</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($miembros as $m): ?>
                    <tr class="hover:bg-gray-50/60">
                        <td class="px-6 py-4 font-semibold text-gray-800"><?php echo sanitize($m['apellidos'] . ', ' . $m['nombres']); ?></td>
                        <td class="px-6 py-4 font-mono text-xs text-gray-500"><?php echo sanitize($m['dni']); ?></td>
                        <td class="px-6 py-4 text-gray-600"><?php echo $m['cargo'] === 'CHOFER' ? 'Chofer' : 'Ayudante'; ?></td>
                        <td class="px-6 py-4">
                            <?php if ((int)$m['es_responsable'] === 1): ?>
                            <span class="px-2 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-700">Responsable</span>
                            <?php elseif ((int)$m['es_suplente'] === 1): ?>
                            <span class="px-2 py-1 rounded-full text-xs font-bold bg-purple-100 text-purple-700">Suplente</span>
                            <?php else: ?>
                            <span class="text-xs text-gray-400">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4"><span class="px-2 py-1 rounded-full text-xs font-bold <?php echo estadoBadge($m['estado']); ?>"><?php echo sanitize($m['estado']); ?></span></td>
                        <?php if ($isAdmin): ?>
                        <td class="px-6 py-4 text-right">
                            <form method="POST" class="inline" onsubmit="return confirm('¿Retirar a este integrante de la cuadrilla?');">
                                <input type="hidden" name="accion" value="miembro_quitar">
                                <input type="hidden" name="id_cuadrilla" value="<?php echo $detalle['id_cuadrilla']; ?>">
                                <input type="hidden" name="id_personal" value="<?php echo $m['id_personal']; ?>">
                                <button type="submit" class="text-red-600 hover:text-red-800 p-2" title="Retirar"><i class="fa-solid fa-user-minus"></i></button>
                            </form>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (!$miembros): ?>
                    <tr><td colspan="6" class="px-6 py-8 text-center text-gray-400">La cuadrilla aún no tiene integrantes.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($isAdmin): ?>
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-5 border-b border-gray-100 bg-gray-50/50">
            <h3 class="font-bold text-gray-700"><i class="fa-solid fa-user-plus mr-2 text-blue-600"></i>Asignar integrante</h3>
        </div>
        <?php if ($disponibles): ?>
        <form method="POST" class="p-6">
            <input type="hidden" name="accion" value="miembro_guardar">
            <input type="hidden" name="id_cuadrilla" value="<?php echo $detalle['id_cuadrilla']; ?>">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Integrante *</label>
                    <select name="id_personal" required class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                        <option value="">Seleccione</option>
                        <?php foreach ($disponibles as $p): ?>
                        <option value="<?php echo $p['id_personal']; ?>"><?php echo sanitize($p['apellidos'] . ', ' . $p['nombres'] . ' (' . $p['cargo_habitual'] . ')'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Cargo en la cuadrilla</label>
                    <select name="cargo" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                        <option value="AYUDANTE">Ayudante</option>
                        <option value="CHOFER">Chofer</option>
                    </select>
                </div>
                <div class="flex items-end gap-6 pb-1">
                    <label class="inline-flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                        <input type="checkbox" name="es_responsable" value="1" class="w-4 h-4 rounded border-gray-300">
                        Responsable de registro
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                        <input type="checkbox" name="es_suplente" value="1" class="w-4 h-4 rounded border-gray-300">
                        Suplente
                    </label>
                </div>
            </div>
            <p class="mt-3 text-xs text-gray-400"><i class="fa-solid fa-circle-info mr-1"></i>Al marcar responsable o suplente se reemplaza al anterior en esa cuadrilla.</p>
            <div class="mt-6 flex justify-end">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2.5 px-6 rounded-lg shadow-sm">
                    <i class="fa-solid fa-plus mr-2"></i> Asignar a la cuadrilla
                </button>
            </div>
        </form>
        <?php else: ?>
        <p class="p-6 text-sm text-gray-500">No hay choferes ni ayudantes activos disponibles. <a href="<?php echo BASE_URL; ?>/modules/personal/index.php" class="text-blue-600 font-semibold">Registre personal de cisterna primero</a>.</p>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>

<?php else: ?>
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <?php foreach ($cuadrillas as $c): ?>
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-6">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-gray-800"><?php echo sanitize($c['nombre']); ?></h2>
                    <p class="text-sm text-gray-500 mt-1">
                        Camión: <strong><?php echo $c['placa'] ? sanitize($c['placa']) : 'sin asignar'; ?></strong>
                    </p>
                </div>
                <span class="px-2 py-1 rounded-full text-xs font-bold <?php echo estadoBadge($c['estado']); ?>"><?php echo sanitize($c['estado']); ?></span>
            </div>
            <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
                <div class="bg-gray-50 rounded-lg p-3">
                    <p class="text-xs text-gray-400 uppercase font-semibold">Integrantes</p>
                    <p class="font-bold text-gray-800"><?php echo (int)$c['miembros']; ?></p>
                </div>
                <div class="bg-gray-50 rounded-lg p-3">
                    <p class="text-xs text-gray-400 uppercase font-semibold">Responsable</p>
                    <p class="font-semibold text-gray-800 text-sm"><?php echo $c['responsable'] ? sanitize($c['responsable']) : 'Sin asignar'; ?></p>
                </div>
            </div>
            <?php if ((int)$c['miembros'] < 3 && $c['estado'] === 'ACTIVA'): ?>
            <p class="mt-3 text-xs text-amber-700"><i class="fa-solid fa-triangle-exclamation mr-1"></i>Composición incompleta (RN-21).</p>
            <?php endif; ?>
        </div>
        <div class="px-6 py-4 bg-gray-50/60 border-t border-gray-100 flex justify-between items-center">
            <a href="?ver=<?php echo $c['id_cuadrilla']; ?>" class="text-sm font-semibold text-blue-600 hover:text-blue-800"><i class="fa-solid fa-users mr-2"></i>Ver integrantes</a>
            <?php if ($isAdmin): ?>
            <a href="?editar=<?php echo $c['id_cuadrilla']; ?>" class="text-sm text-gray-500 hover:text-gray-700"><i class="fa-solid fa-pen"></i></a>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
    <?php if (!$cuadrillas): ?>
    <div class="bg-white rounded-xl border border-gray-100 p-10 text-center text-gray-400 lg:col-span-2">No hay cuadrillas registradas.</div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
