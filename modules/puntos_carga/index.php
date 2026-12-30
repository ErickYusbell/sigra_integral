<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Administrador', 'Operador']);
$db = getDB();
$isAdmin = $_SESSION['user_role'] === 'Administrador';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$isAdmin) {
        setFlash('danger', 'Solo el Administrador puede modificar los maestros.');
        header('Location: ' . BASE_URL . '/modules/puntos_carga/index.php');
        exit;
    }

    $accion = $_POST['accion'] ?? '';
    try {
        if ($accion === 'guardar') {
            $id = (int)($_POST['id_punto_carga'] ?? 0);
            $nombre = trim($_POST['nombre'] ?? '');
            $estado = $_POST['estado'] ?? 'DISPONIBLE';

            if ($nombre === '') {
                setFlash('danger', 'El nombre del punto de carga es obligatorio.');
            } elseif (!in_array($estado, ['DISPONIBLE', 'SIN_AGUA'], true)) {
                setFlash('danger', 'Estado no válido.');
            } elseif ($id > 0) {
                $stmt = $db->prepare("UPDATE punto_carga SET nombre = ?, estado = ? WHERE id_punto_carga = ?");
                $stmt->execute([$nombre, $estado, $id]);
                setFlash('success', 'Punto de carga actualizado.');
            } else {
                $stmt = $db->prepare("INSERT INTO punto_carga (nombre, estado) VALUES (?, ?)");
                $stmt->execute([$nombre, $estado]);
                setFlash('success', 'Punto de carga registrado.');
            }
        }
    } catch (PDOException $e) {
        setFlash('danger', 'Error: ' . $e->getMessage());
    }

    header('Location: ' . BASE_URL . '/modules/puntos_carga/index.php');
    exit;
}

$editar = null;
if (isset($_GET['editar'])) {
    $stmt = $db->prepare("SELECT * FROM punto_carga WHERE id_punto_carga = ?");
    $stmt->execute([(int)$_GET['editar']]);
    $editar = $stmt->fetch() ?: null;
}

$puntos = $db->query("
    SELECT p.*,
           (SELECT COUNT(*) FROM viaje v WHERE v.id_punto_carga = p.id_punto_carga) AS cargas
    FROM punto_carga p
    ORDER BY p.nombre
")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Puntos de carga</h1>
        <p class="text-gray-500">Lugares donde la cisterna se abastece de agua (RN-28).</p>
    </div>
    <?php if (!$isAdmin): ?>
    <span class="text-xs font-semibold text-gray-500 bg-gray-100 px-3 py-2 rounded-lg"><i class="fa-solid fa-lock mr-2"></i>Solo lectura</span>
    <?php endif; ?>
</div>

<?php if ($isAdmin): ?>
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-8">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50">
        <h2 class="font-bold text-gray-700 flex items-center">
            <i class="fa-solid fa-faucet-drip mr-2 text-blue-600"></i> <?php echo $editar ? 'Editar punto de carga' : 'Nuevo punto de carga'; ?>
        </h2>
    </div>
    <form method="POST" class="p-6">
        <input type="hidden" name="accion" value="guardar">
        <input type="hidden" name="id_punto_carga" value="<?php echo $editar['id_punto_carga'] ?? 0; ?>">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Nombre *</label>
                <input type="text" name="nombre" maxlength="80" required value="<?php echo sanitize($editar['nombre'] ?? ''); ?>"
                       placeholder="Ej. Punto de carga principal"
                       class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Estado</label>
                <select name="estado" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                    <option value="DISPONIBLE" <?php echo ($editar['estado'] ?? 'DISPONIBLE') === 'DISPONIBLE' ? 'selected' : ''; ?>>Disponible</option>
                    <option value="SIN_AGUA" <?php echo ($editar['estado'] ?? '') === 'SIN_AGUA' ? 'selected' : ''; ?>>Sin agua</option>
                </select>
            </div>
        </div>
        <div class="mt-6 flex justify-end gap-3">
            <?php if ($editar): ?>
            <a href="<?php echo BASE_URL; ?>/modules/puntos_carga/index.php" class="bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-bold py-2.5 px-6 rounded-lg">Cancelar</a>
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
        <h2 class="font-bold text-gray-700"><i class="fa-solid fa-location-dot mr-2 text-blue-600"></i>Puntos registrados</h2>
        <span class="text-xs font-semibold text-gray-500"><?php echo count($puntos); ?> en total</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold">
                <tr>
                    <th class="px-6 py-3">Punto de carga</th>
                    <th class="px-6 py-3">Cargas registradas</th>
                    <th class="px-6 py-3">Estado</th>
                    <?php if ($isAdmin): ?><th class="px-6 py-3 text-right">Acciones</th><?php endif; ?>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($puntos as $p): ?>
                <tr class="hover:bg-gray-50/60">
                    <td class="px-6 py-4 font-semibold text-gray-800"><?php echo sanitize($p['nombre']); ?></td>
                    <td class="px-6 py-4 text-gray-600"><?php echo (int)$p['cargas']; ?></td>
                    <td class="px-6 py-4"><span class="px-2 py-1 rounded-full text-xs font-bold <?php echo estadoBadge($p['estado']); ?>"><?php echo $p['estado'] === 'DISPONIBLE' ? 'Disponible' : 'Sin agua'; ?></span></td>
                    <?php if ($isAdmin): ?>
                    <td class="px-6 py-4 text-right"><a href="?editar=<?php echo $p['id_punto_carga']; ?>" class="text-blue-600 hover:text-blue-800 p-2" title="Editar"><i class="fa-solid fa-pen"></i></a></td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
                <?php if (!$puntos): ?>
                <tr><td colspan="4" class="px-6 py-10 text-center text-gray-400">No hay puntos de carga registrados.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
