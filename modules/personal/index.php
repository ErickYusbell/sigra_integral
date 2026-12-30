<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Administrador', 'Operador']);
$db = getDB();
$isAdmin = $_SESSION['user_role'] === 'Administrador';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$isAdmin) {
        setFlash('danger', 'Solo el Administrador puede modificar los maestros.');
        header('Location: ' . BASE_URL . '/modules/personal/index.php');
        exit;
    }

    $accion = $_POST['accion'] ?? '';

    try {
        if ($accion === 'guardar') {
            $id = (int)($_POST['id_personal'] ?? 0);
            $dni = trim($_POST['dni'] ?? '');
            $nombres = trim($_POST['nombres'] ?? '');
            $apellidos = trim($_POST['apellidos'] ?? '');
            $telefono = trim($_POST['telefono'] ?? '');
            $cargo = $_POST['cargo_habitual'] ?? 'AYUDANTE';
            $estado = $_POST['estado'] ?? 'ACTIVO';

            if (!preg_match('/^\d{8}$/', $dni) || $nombres === '' || $apellidos === '') {
                setFlash('danger', 'DNI (8 dígitos), nombres y apellidos son obligatorios.');
            } elseif (!array_key_exists($cargo, cargosPersonal()) || !in_array($estado, ['ACTIVO', 'INACTIVO'], true)) {
                setFlash('danger', 'Cargo o estado no válido.');
            } else {
                if ($id > 0) {
                    $stmt = $db->prepare("UPDATE personal_campo SET dni = ?, nombres = ?, apellidos = ?, telefono = ?, cargo_habitual = ?, estado = ? WHERE id_personal = ?");
                    $stmt->execute([$dni, $nombres, $apellidos, $telefono !== '' ? $telefono : null, $cargo, $estado, $id]);
                    setFlash('success', 'Integrante actualizado.');
                } else {
                    $stmt = $db->prepare("INSERT INTO personal_campo (dni, nombres, apellidos, telefono, cargo_habitual, estado) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$dni, $nombres, $apellidos, $telefono !== '' ? $telefono : null, $cargo, $estado]);
                    setFlash('success', 'Integrante de campo registrado.');
                }
            }
        } elseif ($accion === 'estado') {
            $id = (int)($_POST['id_personal'] ?? 0);
            $stmt = $db->prepare("UPDATE personal_campo SET estado = IF(estado = 'ACTIVO', 'INACTIVO', 'ACTIVO') WHERE id_personal = ?");
            $stmt->execute([$id]);
            setFlash('success', 'Estado del integrante actualizado.');
        }
    } catch (PDOException $e) {
        $duplicado = str_contains($e->getMessage(), 'uq_personal_dni');
        setFlash('danger', $duplicado ? 'Ya existe un integrante con ese DNI.' : 'Error: ' . $e->getMessage());
    }

    header('Location: ' . BASE_URL . '/modules/personal/index.php');
    exit;
}

$editar = null;
if (isset($_GET['editar'])) {
    $stmt = $db->prepare("SELECT * FROM personal_campo WHERE id_personal = ?");
    $stmt->execute([(int)$_GET['editar']]);
    $editar = $stmt->fetch();
}

$cargos = cargosPersonal();
$filtroCargo = $_GET['cargo'] ?? '';
if (!array_key_exists($filtroCargo, $cargos)) {
    $filtroCargo = '';
}

$sqlPersonal = "
    SELECT p.*,
           (SELECT COUNT(*) FROM cuadrilla_miembro m WHERE m.id_personal = p.id_personal) AS mis_cuadrillas,
           (SELECT COUNT(*) FROM cuadrilla_miembro m WHERE m.id_personal = p.id_personal AND m.es_responsable = 1) AS responsable_en
    FROM personal_campo p";
$paramsPersonal = [];
if ($filtroCargo !== '') {
    $sqlPersonal .= " WHERE p.cargo_habitual = ?";
    $paramsPersonal[] = $filtroCargo;
}
$sqlPersonal .= " ORDER BY FIELD(p.cargo_habitual, 'JEFE_AGUA','SUPERVISOR','OPERADOR','FONTANERO','LECTORISTA','CALIDAD','ALMACEN','ATENCION','CHOFER','AYUDANTE'), p.apellidos, p.nombres";
$stmtPersonal = $db->prepare($sqlPersonal);
$stmtPersonal->execute($paramsPersonal);
$personal = $stmtPersonal->fetchAll();

$conteoTareas = $db->query("SELECT cargo_habitual, COUNT(*) AS n FROM personal_campo GROUP BY cargo_habitual")->fetchAll(PDO::FETCH_KEY_PAIR);

$gruposCargo = [];
foreach ($cargos as $clave => $info) {
    $gruposCargo[$info['grupo']][$clave] = $info['label'];
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Personal del servicio de agua</h1>
        <p class="text-gray-500">Personal por tarea: cuadrillas de cisterna y responsables de operación, calidad, lecturas, almacén, atención y gestión.</p>
    </div>
    <?php if (!$isAdmin): ?>
    <span class="text-xs font-semibold text-gray-500 bg-gray-100 px-3 py-2 rounded-lg"><i class="fa-solid fa-lock mr-2"></i>Solo lectura</span>
    <?php endif; ?>
</div>

<?php if ($isAdmin): ?>
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-8">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50">
        <h2 class="font-bold text-gray-700 flex items-center">
            <i class="fa-solid fa-user-plus mr-2 text-blue-600"></i> <?php echo $editar ? 'Editar integrante' : 'Nuevo integrante'; ?>
        </h2>
    </div>
    <form method="POST" class="p-6">
        <input type="hidden" name="accion" value="guardar">
        <input type="hidden" name="id_personal" value="<?php echo $editar['id_personal'] ?? 0; ?>">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">DNI *</label>
                <input type="text" name="dni" maxlength="8" pattern="\d{8}" required value="<?php echo sanitize($editar['dni'] ?? ''); ?>"
                       class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Nombres *</label>
                <input type="text" name="nombres" maxlength="80" required value="<?php echo sanitize($editar['nombres'] ?? ''); ?>"
                       class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Apellidos *</label>
                <input type="text" name="apellidos" maxlength="80" required value="<?php echo sanitize($editar['apellidos'] ?? ''); ?>"
                       class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Teléfono</label>
                <input type="tel" name="telefono" maxlength="9" value="<?php echo sanitize($editar['telefono'] ?? ''); ?>"
                       class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Tarea / cargo habitual</label>
                <select name="cargo_habitual" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                    <?php foreach ($gruposCargo as $grupo => $opciones): ?>
                    <optgroup label="<?php echo sanitize($grupo); ?>">
                        <?php foreach ($opciones as $claveCargo => $etiquetaCargo): ?>
                        <option value="<?php echo $claveCargo; ?>" <?php echo ($editar['cargo_habitual'] ?? 'AYUDANTE') === $claveCargo ? 'selected' : ''; ?>><?php echo sanitize($etiquetaCargo); ?></option>
                        <?php endforeach; ?>
                    </optgroup>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Estado</label>
                <select name="estado" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                    <option value="ACTIVO" <?php echo ($editar['estado'] ?? 'ACTIVO') === 'ACTIVO' ? 'selected' : ''; ?>>Activo</option>
                    <option value="INACTIVO" <?php echo ($editar['estado'] ?? '') === 'INACTIVO' ? 'selected' : ''; ?>>Inactivo</option>
                </select>
            </div>
        </div>
        <div class="mt-6 flex justify-end gap-3">
            <?php if ($editar): ?>
            <a href="<?php echo BASE_URL; ?>/modules/personal/index.php" class="bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-bold py-2.5 px-6 rounded-lg">Cancelar</a>
            <?php endif; ?>
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2.5 px-6 rounded-lg shadow-sm">
                <i class="fa-solid fa-floppy-disk mr-2"></i> <?php echo $editar ? 'Guardar cambios' : 'Registrar'; ?>
            </button>
        </div>
    </form>
</div>
<?php endif; ?>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between">
        <h2 class="font-bold text-gray-700 flex items-center">
            <i class="fa-solid fa-users mr-2 text-blue-600"></i> Integrantes registrados
        </h2>
        <span class="text-xs font-semibold text-gray-500"><?php echo count($personal); ?> en total</span>
    </div>
    <div class="px-5 py-3 border-b border-gray-100 flex flex-wrap gap-2 text-xs">
        <a href="?" class="px-3 py-1.5 rounded-full font-semibold <?php echo $filtroCargo === '' ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'; ?>">Todos (<?php echo array_sum($conteoTareas); ?>)</a>
        <?php foreach ($gruposCargo as $grupo => $opciones): ?>
            <?php foreach ($opciones as $claveCargo => $etiquetaCargo): ?>
            <?php if (empty($conteoTareas[$claveCargo])) continue; ?>
            <a href="?cargo=<?php echo $claveCargo; ?>" class="px-3 py-1.5 rounded-full font-semibold <?php echo $filtroCargo === $claveCargo ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'; ?>"><?php echo sanitize($etiquetaCargo); ?> (<?php echo (int)$conteoTareas[$claveCargo]; ?>)</a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold">
                <tr>
                    <th class="px-6 py-3">DNI</th>
                    <th class="px-6 py-3">Integrante</th>
                    <th class="px-6 py-3">Teléfono</th>
                    <th class="px-6 py-3">Tarea / cargo</th>
                    <th class="px-6 py-3">Cuadrillas</th>
                    <th class="px-6 py-3">Estado</th>
                    <?php if ($isAdmin): ?><th class="px-6 py-3 text-right">Acciones</th><?php endif; ?>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($personal as $p): ?>
                <tr class="hover:bg-gray-50/60">
                    <td class="px-6 py-4 font-mono text-xs text-gray-500"><?php echo sanitize($p['dni']); ?></td>
                    <td class="px-6 py-4">
                        <p class="font-semibold text-gray-800"><?php echo sanitize($p['apellidos'] . ', ' . $p['nombres']); ?></p>
                        <?php if ($p['responsable_en'] > 0): ?>
                        <p class="text-xs text-blue-600"><i class="fa-solid fa-clipboard-user mr-1"></i>Responsable de registro</p>
                        <?php endif; ?>
                    </td>
                    <td class="px-6 py-4 text-gray-600"><?php echo $p['telefono'] ? sanitize($p['telefono']) : '—'; ?></td>
                    <td class="px-6 py-4 text-gray-600">
                        <?php $esCisterna = in_array($p['cargo_habitual'], cargosCisterna(), true); ?>
                        <span class="px-2 py-1 rounded-full text-xs font-semibold <?php echo $esCisterna ? 'bg-amber-50 text-amber-700' : 'bg-blue-50 text-blue-700'; ?>"><?php echo sanitize(cargoPersonalLabel($p['cargo_habitual'])); ?></span>
                    </td>
                    <td class="px-6 py-4 text-gray-600"><?php echo $esCisterna ? (int)$p['mis_cuadrillas'] : '—'; ?></td>
                    <td class="px-6 py-4">
                        <span class="px-2 py-1 rounded-full text-xs font-bold <?php echo estadoBadge($p['estado']); ?>"><?php echo sanitize($p['estado']); ?></span>
                    </td>
                    <?php if ($isAdmin): ?>
                    <td class="px-6 py-4 text-right whitespace-nowrap">
                        <a href="?editar=<?php echo $p['id_personal']; ?>" class="text-blue-600 hover:text-blue-800 p-2" title="Editar"><i class="fa-solid fa-pen"></i></a>
                        <form method="POST" class="inline" onsubmit="return confirm('¿Cambiar el estado de este integrante?');">
                            <input type="hidden" name="accion" value="estado">
                            <input type="hidden" name="id_personal" value="<?php echo $p['id_personal']; ?>">
                            <button type="submit" class="text-gray-500 hover:text-gray-700 p-2" title="Activar / inactivar"><i class="fa-solid fa-power-off"></i></button>
                        </form>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
                <?php if (!$personal): ?>
                <tr><td colspan="7" class="px-6 py-10 text-center text-gray-400">No hay personal registrado para esta tarea.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
