<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/sistema.php';
requireLogin();
requireRole(['Administrador', 'Operador']);
$db = getDB();
$isAdmin = $_SESSION['user_role'] === 'Administrador';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$isAdmin) {
        setFlash('danger', 'Solo el Administrador puede modificar los maestros.');
        header('Location: ' . BASE_URL . '/modules/camiones/index.php');
        exit;
    }

    $accion = $_POST['accion'] ?? '';
    try {
        if ($accion === 'guardar') {
            $id = (int)($_POST['id_camion'] ?? 0);
            $placa = strtoupper(trim($_POST['placa'] ?? ''));
            $capacidad = (float)($_POST['capacidad_litros'] ?? 0);

            if ($placa === '' || $capacidad <= 0) {
                setFlash('danger', 'La placa y una capacidad mayor a cero son obligatorias.');
            } elseif ($id > 0) {
                // El estado operativo lo cambian el Operador (incidente) o el sistema (RN-28)
                $stmt = $db->prepare("UPDATE camion SET placa = ?, capacidad_litros = ? WHERE id_camion = ?");
                $stmt->execute([$placa, $capacidad, $id]);
                setFlash('success', 'Camión actualizado.');
            } else {
                $stmt = $db->prepare("INSERT INTO camion (placa, capacidad_litros, estado) VALUES (?, ?, 'DISPONIBLE')");
                $stmt->execute([$placa, $capacidad]);
                setFlash('success', 'Camión registrado.');
            }
        }
    } catch (PDOException $e) {
        setFlash('danger', str_contains($e->getMessage(), 'placa') ? 'Ya existe un camión con esa placa.' : 'Error: ' . $e->getMessage());
    }

    header('Location: ' . BASE_URL . '/modules/camiones/index.php');
    exit;
}

$editar = null;
if (isset($_GET['editar'])) {
    $stmt = $db->prepare("SELECT * FROM camion WHERE id_camion = ?");
    $stmt->execute([(int)$_GET['editar']]);
    $editar = $stmt->fetch() ?: null;
}

$camiones = $db->query("
    SELECT c.*,
           (SELECT COUNT(*) FROM programacion p WHERE p.id_camion = c.id_camion) AS programaciones,
           (SELECT COUNT(*) FROM cuadrilla cu WHERE cu.id_camion_habitual = c.id_camion) AS cuadrillas
    FROM camion c
    ORDER BY c.placa
")->fetchAll();
$flotaSanitaria = camionesSanitarios($db);

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Flota de contingencia (cisternas)</h1>
        <p class="text-gray-500">Control de la flota de camiones cisterna usada exclusivamente para contingencia ante cortes de servicio.</p>
    </div>
    <div class="flex items-center gap-3">
        <a href="<?php echo BASE_URL; ?>/modules/camiones/sanitario.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-bold text-sm shadow-sm flex items-center">
            <i class="fa-solid fa-shield-heart mr-2"></i> Control sanitario
        </a>
        <?php if (!$isAdmin): ?>
        <span class="text-xs font-semibold text-gray-500 bg-gray-100 px-3 py-2 rounded-lg"><i class="fa-solid fa-lock mr-2"></i>Solo lectura</span>
        <?php endif; ?>
    </div>
</div>

<?php if ($isAdmin): ?>
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-8">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50">
        <h2 class="font-bold text-gray-700 flex items-center">
            <i class="fa-solid fa-truck mr-2 text-blue-600"></i> <?php echo $editar ? 'Editar camión' : 'Nuevo camión'; ?>
        </h2>
    </div>
    <form method="POST" class="p-6">
        <input type="hidden" name="accion" value="guardar">
        <input type="hidden" name="id_camion" value="<?php echo $editar['id_camion'] ?? 0; ?>">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Placa *</label>
                <input type="text" name="placa" maxlength="10" required value="<?php echo sanitize($editar['placa'] ?? ''); ?>" placeholder="W1A-482"
                       class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5 uppercase">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Capacidad (litros) *</label>
                <input type="number" name="capacidad_litros" step="0.01" min="1" required value="<?php echo $editar['capacidad_litros'] ?? ''; ?>"
                       class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Estado operativo</label>
                <p class="text-sm text-gray-600 bg-gray-100 border border-gray-200 rounded-lg p-2.5">
                    <?php echo sanitize($editar['estado'] ?? 'DISPONIBLE'); ?>
                    <span class="block text-[11px] text-gray-400">Lo cambia el Operador por incidente o el sistema por vencimiento sanitario.</span>
                </p>
            </div>
        </div>
        <div class="mt-6 flex justify-end gap-3">
            <?php if ($editar): ?>
            <a href="<?php echo BASE_URL; ?>/modules/camiones/index.php" class="bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-bold py-2.5 px-6 rounded-lg">Cancelar</a>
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
        <h2 class="font-bold text-gray-700"><i class="fa-solid fa-truck-front mr-2 text-blue-600"></i>Flota registrada</h2>
        <span class="text-xs font-semibold text-gray-500"><?php echo count($camiones); ?> unidades</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold">
                <tr>
                    <th class="px-6 py-3">Placa</th>
                    <th class="px-6 py-3">Capacidad</th>
                    <th class="px-6 py-3">Cuadrillas</th>
                    <th class="px-6 py-3">Programaciones</th>
                    <th class="px-6 py-3">Autorización sanitaria</th>
                    <th class="px-6 py-3">Limpieza</th>
                    <th class="px-6 py-3">Estado</th>
                    <?php if ($isAdmin): ?><th class="px-6 py-3 text-right">Acciones</th><?php endif; ?>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($camiones as $c): ?>
                <?php $san = $flotaSanitaria[(int)$c['id_camion']] ?? null; ?>
                <tr class="hover:bg-gray-50/60">
                    <td class="px-6 py-4 font-mono font-bold text-gray-800"><?php echo sanitize($c['placa']); ?></td>
                    <td class="px-6 py-4 text-gray-600"><?php echo number_format($c['capacidad_litros'], 0); ?> L</td>
                    <td class="px-6 py-4 text-gray-600"><?php echo (int)$c['cuadrillas']; ?></td>
                    <td class="px-6 py-4 text-gray-600"><?php echo (int)$c['programaciones']; ?></td>
                    <td class="px-6 py-4">
                        <?php if ($san && $san['vencimiento']): ?>
                            <span class="font-medium text-gray-700"><?php echo formatDate($san['vencimiento']); ?></span>
                            <span class="block mt-1 text-[11px] font-bold <?php echo $san['vencida'] ? 'text-red-600' : ($san['por_vencer'] ? 'text-amber-600' : 'text-green-600'); ?>">
                                <?php echo $san['vencida'] ? 'Vencida' : ($san['por_vencer'] ? 'Por vencer' : 'Vigente'); ?>
                            </span>
                        <?php else: ?>
                            <span class="text-gray-400 italic">Sin registro</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-6 py-4">
                        <?php if ($san && $san['ultima_limpieza']): ?>
                            <span class="text-gray-700"><?php echo formatDate($san['ultima_limpieza']); ?></span>
                            <span class="block mt-1 text-[11px] font-bold <?php echo $san['limpieza_vencida'] ? 'text-orange-600' : 'text-green-600'; ?>">
                                <?php echo $san['limpieza_vencida'] ? 'Pendiente' : 'Al día'; ?>
                            </span>
                        <?php else: ?>
                            <span class="text-gray-400 italic">Sin registro</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-6 py-4"><span class="px-2 py-1 rounded-full text-xs font-bold <?php echo estadoBadge($c['estado']); ?>"><?php echo str_replace('_', ' ', strtolower($c['estado'])); ?></span></td>
                    <?php if ($isAdmin): ?>
                    <td class="px-6 py-4 text-right"><a href="?editar=<?php echo $c['id_camion']; ?>" class="text-blue-600 hover:text-blue-800 p-2" title="Editar"><i class="fa-solid fa-pen"></i></a></td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
