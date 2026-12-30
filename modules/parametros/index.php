<?php
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['Administrador']);
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $clave = $_POST['clave'] ?? '';
    $valor = trim($_POST['valor'] ?? '');

    try {
        $stmt = $db->prepare("SELECT valor FROM parametro WHERE clave = ?");
        $stmt->execute([$clave]);
        $anterior = $stmt->fetchColumn();

        if ($anterior === false) {
            setFlash('danger', 'Parámetro no encontrado.');
        } elseif ($valor === '') {
            setFlash('danger', 'El valor no puede estar vacío.');
        } else {
            $stmt = $db->prepare("UPDATE parametro SET valor = ?, modificado_por = ? WHERE clave = ?");
            $stmt->execute([$valor, $_SESSION['user_id'], $clave]);
            auditLog('parametro', 0, 'UPDATE', ['clave' => $clave, 'valor' => $anterior], ['clave' => $clave, 'valor' => $valor]);
            setFlash('success', 'Parámetro actualizado y auditado.');
        }
    } catch (PDOException $e) {
        setFlash('danger', 'Error: ' . $e->getMessage());
    }

    header('Location: ' . BASE_URL . '/modules/parametros/index.php');
    exit;
}

$parametros = $db->query("
    SELECT p.*, u.nombres AS usuario_nombre, u.apellidos AS usuario_apellido
    FROM parametro p
    LEFT JOIN usuario u ON u.id_usuario = p.modificado_por
    ORDER BY p.clave
")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-800">Parámetros del sistema</h1>
    <p class="text-gray-500">Tolerancias, duraciones y plazos operativos. Cada cambio queda en auditoría (RN-05, RN-06).</p>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between">
        <h2 class="font-bold text-gray-700"><i class="fa-solid fa-sliders mr-2 text-blue-600"></i>Configuración vigente</h2>
        <span class="text-xs text-gray-500">Propuesta sujeta a validación de la Subgerencia</span>
    </div>
    <div class="divide-y divide-gray-100">
        <?php foreach ($parametros as $p): ?>
        <form method="POST" class="p-5 grid grid-cols-1 md:grid-cols-12 gap-4 items-end hover:bg-gray-50/50">
            <div class="md:col-span-4">
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide"><?php echo sanitize($p['clave']); ?></p>
                <p class="text-sm text-gray-600 mt-1"><?php echo sanitize($p['descripcion'] ?? ''); ?></p>
                <?php if ($p['usuario_nombre']): ?>
                <p class="text-[11px] text-gray-400 mt-1">Último cambio: <?php echo sanitize($p['usuario_nombre'] . ' ' . $p['usuario_apellido']); ?> · <?php echo formatDateTime($p['fecha_modificacion']); ?></p>
                <?php endif; ?>
            </div>
            <div class="md:col-span-3">
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Valor</label>
                <input type="text" name="valor" value="<?php echo sanitize($p['valor']); ?>" required
                       class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                <input type="hidden" name="clave" value="<?php echo sanitize($p['clave']); ?>">
            </div>
            <div class="md:col-span-2">
                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2.5 px-4 rounded-lg shadow-sm">
                    <i class="fa-solid fa-floppy-disk mr-2"></i> Guardar
                </button>
            </div>
        </form>
        <?php endforeach; ?>
        <?php if (!$parametros): ?>
        <p class="p-8 text-center text-gray-400">No hay parámetros configurados.</p>
        <?php endif; ?>
    </div>
</div>

<div class="mt-6 bg-blue-50 border border-blue-100 rounded-xl p-4 text-sm text-blue-800">
    <i class="fa-solid fa-circle-info mr-2"></i>
    Los parámetros se leen en tiempo de ejecución. Por ejemplo, la tolerancia de puntualidad se usa al iniciar una vía.
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
