<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/sistema.php';
requireLogin();
requireRole(['Administrador', 'Operador', 'Consulta']);
require_once __DIR__ . '/../programacion/_datos.php';

$db = getDB();
$puedeEditar = in_array($_SESSION['user_role'], ['Administrador', 'Operador'], true);
$generacion = null;
$erroresGeneracion = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'generar' && $puedeEditar) {
        $generacion = generarProgramacionesPlantilla(
            $db,
            (int)$_SESSION['user_id'],
            trim((string)($_POST['fecha_inicio'] ?? '')),
            (int)($_POST['semanas'] ?? 1)
        );
        if ($generacion['creadas']) {
            setFlash('success', count($generacion['creadas']) . ' programación(es) generadas en borrador desde la plantilla.');
        }
    } elseif ($accion === 'eliminar' && $puedeEditar) {
        $id = (int)($_POST['id_plantilla'] ?? 0);
        $stmt = $db->prepare("SELECT p.*, v.nombre_via FROM plantilla_via p JOIN via v ON v.id_via = p.id_via WHERE p.id_plantilla = ?");
        $stmt->execute([$id]);
        $fila = $stmt->fetch();
        if ($fila) {
            $db->prepare("DELETE FROM plantilla_via WHERE id_plantilla = ?")->execute([$id]);
            auditLog('plantilla_via', $id, 'DELETE', $fila, null);
            setFlash('success', 'Fila de plantilla eliminada.');
        }
    } elseif ($accion === 'alternar' && $puedeEditar) {
        $id = (int)($_POST['id_plantilla'] ?? 0);
        $stmt = $db->prepare("SELECT activo FROM plantilla_via WHERE id_plantilla = ?");
        $stmt->execute([$id]);
        $activo = $stmt->fetchColumn();
        if ($activo !== false) {
            $nuevo = (int)$activo === 1 ? 0 : 1;
            $db->prepare("UPDATE plantilla_via SET activo = ? WHERE id_plantilla = ?")->execute([$nuevo, $id]);
            auditLog('plantilla_via', $id, 'UPDATE', ['activo' => (int)$activo], ['activo' => $nuevo]);
            setFlash('success', 'Fila de plantilla ' . ($nuevo ? 'activada' : 'desactivada') . '.');
        }
    }

    header('Location: ' . BASE_URL . '/modules/plantilla/index.php');
    exit;
}

$filas = $db->query("
    SELECT p.*, v.tipo_via, v.nombre_via, s.nombre_sector,
           c.nombre AS cuadrilla_nombre, ca.placa
    FROM plantilla_via p
    JOIN via v ON v.id_via = p.id_via
    JOIN sector s ON s.id_sector = v.id_sector
    LEFT JOIN cuadrilla c ON c.id_cuadrilla = p.id_cuadrilla
    LEFT JOIN camion ca ON ca.id_camion = c.id_camion_habitual
    ORDER BY FIELD(p.dia_semana, 1, 2, 3, 4, 5, 6, 7), FIELD(p.turno, 'MANANA', 'TARDE'), p.hora, s.nombre_sector, v.nombre_via
")->fetchAll();

$días = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];
$agrupadas = [];
foreach ($filas as $f) {
    $agrupadas[(int)$f['dia_semana']][$f['turno']][] = $f;
}

$totalViasPlantilla = (int)$db->query("SELECT COUNT(*) FROM plantilla_via WHERE activo = 1")->fetchColumn();
$totalCuadrillas = (int)$db->query("SELECT COUNT(DISTINCT id_cuadrilla) FROM plantilla_via WHERE activo = 1 AND id_cuadrilla IS NOT NULL")->fetchColumn();
$proximaLunes = strtotime('monday this week');
if (date('N') === '1') {
    $proximaLunes = time();
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Plantilla semanal</h1>
        <p class="text-gray-500">Día, turno, hora y cuadrilla habitual por vía. El generador crea las programaciones de la semana (RF-15).</p>
    </div>
    <?php if ($puedeEditar): ?>
    <a href="<?php echo BASE_URL; ?>/modules/plantilla/editar.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-bold text-sm shadow-sm flex items-center">
        <i class="fa-solid fa-plus mr-2"></i> Nueva fila
    </a>
    <?php else: ?>
    <span class="text-xs font-semibold text-gray-500 bg-gray-100 px-3 py-2 rounded-lg"><i class="fa-solid fa-lock mr-2"></i>Solo lectura</span>
    <?php endif; ?>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
        <p class="text-xs font-semibold text-gray-400 uppercase">Vías en plantilla</p>
        <p class="text-2xl font-bold text-gray-800 mt-1"><?php echo $totalViasPlantilla; ?></p>
    </div>
    <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
        <p class="text-xs font-semibold text-gray-400 uppercase">Cuadrillas asignadas</p>
        <p class="text-2xl font-bold text-gray-800 mt-1"><?php echo $totalCuadrillas; ?></p>
    </div>
    <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
        <p class="text-xs font-semibold text-gray-400 uppercase">Jornada máxima</p>
        <p class="text-2xl font-bold text-gray-800 mt-1"><?php echo (int)param('jornada_maxima_horas', 8); ?> h</p>
    </div>
</div>

<?php if ($puedeEditar): ?>
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-8">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50">
        <h2 class="font-bold text-gray-700"><i class="fa-solid fa-wand-magic-sparkles mr-2 text-blue-600"></i>Generar programaciones desde la plantilla</h2>
        <p class="text-xs text-gray-400 mt-1">Se crean en borrador para que el Operador las revise y publique. Se respeta el calendario de operación y no se duplican vías (RN-02, RN-23, RN-28).</p>
    </div>
    <form method="POST" class="p-6 grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
        <input type="hidden" name="accion" value="generar">
        <div>
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Fecha de inicio</label>
            <input type="date" name="fecha_inicio" required value="<?php echo date('Y-m-d', $proximaLunes); ?>"
                   class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Semanas</label>
            <select name="semanas" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                <?php for ($i = 1; $i <= 4; $i++): ?>
                <option value="<?php echo $i; ?>"><?php echo $i; ?> semana<?php echo $i > 1 ? 's' : ''; ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="md:col-span-2 flex justify-end">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2.5 px-5 rounded-lg shadow-sm">
                <i class="fa-solid fa-calendar-plus mr-2"></i> Generar programaciones
            </button>
        </div>
    </form>
</div>
<?php endif; ?>

<?php if ($generacion): ?>
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-8">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between">
        <h2 class="font-bold text-gray-700"><i class="fa-solid fa-list-check mr-2 text-blue-600"></i>Resultado de la generación</h2>
        <span class="text-xs font-semibold text-gray-500"><?php echo count($generacion['creadas']); ?> creadas</span>
    </div>
    <div class="p-6 space-y-4 text-sm">
        <?php if ($generacion['creadas']): ?>
        <div>
            <p class="font-semibold text-green-700 mb-1">Programaciones creadas</p>
            <ul class="list-disc list-inside text-gray-600 space-y-0.5">
                <?php foreach ($generacion['creadas'] as $texto): ?><li><?php echo sanitize($texto); ?></li><?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
        <?php if ($generacion['omitidas']): ?>
        <div>
            <p class="font-semibold text-amber-700 mb-1">Omitidas</p>
            <ul class="list-disc list-inside text-gray-600 space-y-0.5">
                <?php foreach ($generacion['omitidas'] as $texto): ?><li><?php echo sanitize($texto); ?></li><?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
        <?php if ($generacion['errores']): ?>
        <div>
            <p class="font-semibold text-red-700 mb-1">Errores</p>
            <ul class="list-disc list-inside text-gray-600 space-y-0.5">
                <?php foreach ($generacion['errores'] as $texto): ?><li><?php echo sanitize($texto); ?></li><?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
        <?php if (!$generacion['creadas'] && !$generacion['omitidas'] && !$generacion['errores']): ?>
        <p class="text-gray-500">No se generó ninguna programación.</p>
        <?php endif; ?>
        <a href="<?php echo BASE_URL; ?>/modules/programacion/index.php" class="inline-flex items-center text-sm font-bold text-blue-600 hover:underline">
            <i class="fa-solid fa-arrow-right mr-2"></i>Revisar programaciones
        </a>
    </div>
</div>
<?php endif; ?>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between">
        <h2 class="font-bold text-gray-700"><i class="fa-solid fa-table-list mr-2 text-blue-600"></i>Plantilla vigente</h2>
        <span class="text-xs font-semibold text-gray-500"><?php echo count($filas); ?> filas</span>
    </div>
    <div class="divide-y divide-gray-100">
        <?php if (!$filas): ?>
        <p class="p-8 text-center text-gray-400 italic">La plantilla está vacía. Agregue la primera fila.</p>
        <?php endif; ?>
        <?php foreach ($días as $numDia => $nombreDia): ?>
            <?php if (empty($agrupadas[$numDia])): continue; endif; ?>
            <div class="p-5">
                <h3 class="text-sm font-bold text-gray-700 uppercase tracking-wide mb-3"><?php echo $nombreDia; ?></h3>
                <?php foreach (['MANANA', 'TARDE'] as $turno): ?>
                    <?php if (empty($agrupadas[$numDia][$turno])): continue; endif; ?>
                    <div class="mb-4 last:mb-0">
                        <p class="text-xs font-semibold text-gray-400 uppercase mb-2">Turno <?php echo shiftLabel($turno); ?></p>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-gray-50 text-gray-500 uppercase text-[11px] font-semibold">
                                    <tr>
                                        <th class="px-4 py-2">Hora</th>
                                        <th class="px-4 py-2">Vía</th>
                                        <th class="px-4 py-2">Sector</th>
                                        <th class="px-4 py-2">Cuadrilla</th>
                                        <th class="px-4 py-2">Camión</th>
                                        <th class="px-4 py-2 text-center">Estado</th>
                                        <?php if ($puedeEditar): ?><th class="px-4 py-2 text-right">Acciones</th><?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    <?php foreach ($agrupadas[$numDia][$turno] as $f): ?>
                                    <tr class="hover:bg-gray-50/60 <?php echo (int)$f['activo'] === 0 ? 'opacity-50' : ''; ?>">
                                        <td class="px-4 py-2 font-mono text-gray-700"><?php echo substr($f['hora'], 0, 5); ?></td>
                                        <td class="px-4 py-2 font-semibold text-gray-800"><?php echo sanitize($f['tipo_via'] . ' ' . $f['nombre_via']); ?></td>
                                        <td class="px-4 py-2 text-gray-600"><?php echo sanitize($f['nombre_sector']); ?></td>
                                        <td class="px-4 py-2 text-gray-600"><?php echo sanitize($f['cuadrilla_nombre'] ?? 'Sin asignar'); ?></td>
                                        <td class="px-4 py-2 text-gray-600 font-mono"><?php echo sanitize($f['placa'] ?? '—'); ?></td>
                                        <td class="px-4 py-2 text-center">
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold <?php echo (int)$f['activo'] === 1 ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500'; ?>">
                                                <?php echo (int)$f['activo'] === 1 ? 'Activa' : 'Inactiva'; ?>
                                            </span>
                                        </td>
                                        <?php if ($puedeEditar): ?>
                                        <td class="px-4 py-2 text-right space-x-1">
                                            <a href="<?php echo BASE_URL; ?>/modules/plantilla/editar.php?id=<?php echo (int)$f['id_plantilla']; ?>" class="text-blue-600 hover:text-blue-800 p-1.5" title="Editar"><i class="fa-solid fa-pen"></i></a>
                                            <form method="POST" class="inline" onsubmit="return confirm('¿Cambiar el estado de esta fila?');">
                                                <input type="hidden" name="accion" value="alternar">
                                                <input type="hidden" name="id_plantilla" value="<?php echo (int)$f['id_plantilla']; ?>">
                                                <button type="submit" class="text-amber-600 hover:text-amber-800 p-1.5" title="<?php echo (int)$f['activo'] === 1 ? 'Desactivar' : 'Activar'; ?>"><i class="fa-solid fa-toggle-<?php echo (int)$f['activo'] === 1 ? 'on' : 'off'; ?>"></i></button>
                                            </form>
                                            <form method="POST" class="inline" onsubmit="return confirm('¿Eliminar esta fila de la plantilla?');">
                                                <input type="hidden" name="accion" value="eliminar">
                                                <input type="hidden" name="id_plantilla" value="<?php echo (int)$f['id_plantilla']; ?>">
                                                <button type="submit" class="text-red-600 hover:text-red-800 p-1.5" title="Eliminar"><i class="fa-solid fa-trash-can"></i></button>
                                            </form>
                                        </td>
                                        <?php endif; ?>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
