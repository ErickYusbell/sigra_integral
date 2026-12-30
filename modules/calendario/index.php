<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
requireRole(['Administrador']);

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'guardar') {
        $fecha = trim($_POST['fecha'] ?? '');
        $hayReparto = (int)($_POST['hay_reparto'] ?? 1) === 0 ? 0 : 1;
        $motivo = trim($_POST['motivo'] ?? '');

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            setFlash('danger', 'Indique una fecha válida.');
        } else {
            $stmt = $db->prepare("SELECT * FROM calendario_operacion WHERE fecha = ?");
            $stmt->execute([$fecha]);
            $antes = $stmt->fetch() ?: null;

            $stmt = $db->prepare("
                INSERT INTO calendario_operacion (fecha, hay_reparto, motivo, registrado_por, fecha_registro)
                VALUES (?, ?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE hay_reparto = VALUES(hay_reparto), motivo = VALUES(motivo),
                                        registrado_por = VALUES(registrado_por), fecha_registro = NOW()
            ");
            $stmt->execute([$fecha, $hayReparto, $motivo !== '' ? mb_substr($motivo, 0, 120) : null, $_SESSION['user_id']]);
            auditLog('calendario_operacion', 0, $antes ? 'UPDATE' : 'INSERT',
                $antes ? ['fecha' => $fecha, 'hay_reparto' => $antes['hay_reparto'], 'motivo' => $antes['motivo']] : null,
                ['fecha' => $fecha, 'hay_reparto' => $hayReparto, 'motivo' => $motivo]);
            setFlash('success', 'Calendario actualizado para el ' . formatDate($fecha) . '.');
        }
    } elseif ($accion === 'eliminar') {
        $fecha = trim($_POST['fecha'] ?? '');
        $stmt = $db->prepare("SELECT * FROM calendario_operacion WHERE fecha = ?");
        $stmt->execute([$fecha]);
        $antes = $stmt->fetch();
        if ($antes) {
            $db->prepare("DELETE FROM calendario_operacion WHERE fecha = ?")->execute([$fecha]);
            auditLog('calendario_operacion', 0, 'DELETE', ['fecha' => $fecha, 'hay_reparto' => $antes['hay_reparto'], 'motivo' => $antes['motivo']], null);
            setFlash('success', 'Excepción eliminada: el ' . formatDate($fecha) . ' vuelve al comportamiento habitual.');
        }
    }

    header('Location: ' . BASE_URL . '/modules/calendario/index.php');
    exit;
}

$excepciones = $db->query("
    SELECT c.*, u.nombres, u.apellidos
    FROM calendario_operacion c
    LEFT JOIN usuario u ON u.id_usuario = c.registrado_por
    ORDER BY c.fecha DESC
")->fetchAll();
$mapaExcepciones = [];
foreach ($excepciones as $e) {
    $mapaExcepciones[$e['fecha']] = $e;
}

$díasProximos = [];
$hoy = new DateTime('today');
for ($i = 0; $i < 21; $i++) {
    $fecha = (clone $hoy)->modify("+$i day")->format('Y-m-d');
    $díasProximos[] = [
        'fecha' => $fecha,
        'excepcion' => $mapaExcepciones[$fecha] ?? null,
    ];
}

$feriados = 0;
foreach ($excepciones as $e) {
    if ((int)$e['hay_reparto'] === 0) {
        $feriados++;
    }
}

$nombresDia = [1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', 6 => 'Sáb', 7 => 'Dom'];

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-800">Calendario de operación</h1>
    <p class="text-gray-500">Días sin reparto (feriados, mantenimiento). El generador de programaciones desde la plantilla respeta estas excepciones (RF-15).</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-8">
    <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between">
            <h2 class="font-bold text-gray-700"><i class="fa-solid fa-calendar-days mr-2 text-blue-600"></i>Próximos 21 días</h2>
            <span class="text-xs font-semibold text-gray-500"><?php echo $feriados; ?> día(s) sin reparto registrados</span>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-7 divide-x divide-y divide-gray-100 border-b border-gray-100">
            <?php foreach ($díasProximos as $d): ?>
                <?php
                $sinReparto = $d['excepcion'] && (int)$d['excepcion']['hay_reparto'] === 0;
                $esHoy = $d['fecha'] === date('Y-m-d');
                ?>
                <div class="p-3 min-h-[84px] <?php echo $sinReparto ? 'bg-red-50' : 'bg-white'; ?> relative group">
                    <p class="text-[11px] font-semibold uppercase <?php echo $esHoy ? 'text-blue-600' : 'text-gray-400'; ?>">
                        <?php echo $nombresDia[(int)date('N', strtotime($d['fecha']))]; ?>
                        <?php echo $esHoy ? '· Hoy' : ''; ?>
                    </p>
                    <p class="text-sm font-bold <?php echo $sinReparto ? 'text-red-700' : 'text-gray-700'; ?>"><?php echo date('d/m', strtotime($d['fecha'])); ?></p>
                    <?php if ($d['excepcion']): ?>
                        <p class="text-[10px] mt-1 <?php echo $sinReparto ? 'text-red-600' : 'text-emerald-600'; ?> font-semibold">
                            <?php echo $sinReparto ? 'Sin reparto' : 'Reparto especial'; ?>
                        </p>
                        <?php if ($d['excepcion']['motivo']): ?>
                        <p class="text-[10px] text-gray-500 truncate" title="<?php echo sanitize($d['excepcion']['motivo']); ?>"><?php echo sanitize($d['excepcion']['motivo']); ?></p>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="p-4 flex flex-wrap gap-4 text-xs text-gray-500">
            <span class="flex items-center"><span class="w-3 h-3 bg-white border border-gray-200 rounded mr-2"></span> Reparto habitual</span>
            <span class="flex items-center"><span class="w-3 h-3 bg-red-50 border border-red-200 rounded mr-2"></span> Sin reparto</span>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-5 border-b border-gray-100 bg-gray-50/50">
            <h2 class="font-bold text-gray-700"><i class="fa-solid fa-pen-to-square mr-2 text-blue-600"></i>Registrar día</h2>
        </div>
        <form method="POST" class="p-5 space-y-4">
            <input type="hidden" name="accion" value="guardar">
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Fecha</label>
                <input type="date" name="fecha" required value="<?php echo date('Y-m-d'); ?>"
                       class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">¿Hay reparto?</label>
                <select name="hay_reparto" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                    <option value="1">Sí, reparto habitual</option>
                    <option value="0">No hay reparto</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Motivo</label>
                <input type="text" name="motivo" maxlength="120" placeholder="Feriado, mantenimiento, etc."
                       class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
            </div>
            <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2.5 px-4 rounded-lg shadow-sm">
                <i class="fa-solid fa-floppy-disk mr-2"></i> Guardar excepción
            </button>
        </form>
        <div class="px-5 pb-5">
            <a href="<?php echo BASE_URL; ?>/modules/plantilla/index.php" class="flex items-center justify-center w-full py-2 px-4 bg-gray-100 hover:bg-gray-200 text-gray-600 text-xs font-bold rounded-lg">
                <i class="fa-solid fa-wand-magic-sparkles mr-2"></i> Ir al generador de programaciones
            </a>
        </div>
    </div>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between">
        <h2 class="font-bold text-gray-700"><i class="fa-solid fa-list mr-2 text-blue-600"></i>Excepciones registradas</h2>
        <span class="text-xs font-semibold text-gray-500"><?php echo count($excepciones); ?> registro(s)</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold">
                <tr>
                    <th class="px-6 py-3">Fecha</th>
                    <th class="px-6 py-3">Reparto</th>
                    <th class="px-6 py-3">Motivo</th>
                    <th class="px-6 py-3">Registrado por</th>
                    <th class="px-6 py-3">Fecha de registro</th>
                    <th class="px-6 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($excepciones as $e): ?>
                <tr class="hover:bg-gray-50/60">
                    <td class="px-6 py-3 font-semibold text-gray-800">
                        <?php echo formatDate($e['fecha']); ?>
                        <span class="block text-xs text-gray-400 font-normal"><?php echo $nombresDia[(int)date('N', strtotime($e['fecha']))]; ?></span>
                    </td>
                    <td class="px-6 py-3">
                        <span class="px-2 py-1 rounded-full text-xs font-bold <?php echo (int)$e['hay_reparto'] === 1 ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                            <?php echo (int)$e['hay_reparto'] === 1 ? 'Sí' : 'No'; ?>
                        </span>
                    </td>
                    <td class="px-6 py-3 text-gray-600"><?php echo sanitize($e['motivo'] ?? '—'); ?></td>
                    <td class="px-6 py-3 text-gray-600"><?php echo sanitize(trim(($e['nombres'] ?? '') . ' ' . ($e['apellidos'] ?? '')) ?: '—'); ?></td>
                    <td class="px-6 py-3 text-gray-500"><?php echo formatDateTime($e['fecha_registro']); ?></td>
                    <td class="px-6 py-3 text-right">
                        <form method="POST" onsubmit="return confirm('¿Eliminar esta excepción?');" class="inline">
                            <input type="hidden" name="accion" value="eliminar">
                            <input type="hidden" name="fecha" value="<?php echo sanitize($e['fecha']); ?>">
                            <button type="submit" class="text-red-600 hover:text-red-800 p-1.5" title="Eliminar"><i class="fa-solid fa-trash-can"></i></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$excepciones): ?>
                <tr><td colspan="6" class="px-6 py-8 text-center text-gray-400 italic">No hay excepciones registradas: todos los días son de reparto habitual.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
