<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/sistema.php';
require_once __DIR__ . '/../viajes/_datos.php';
requireLogin();
requireRole(['Administrador', 'Operador', 'Campo', 'Consulta']);

$db = getDB();
$rol = $_SESSION['user_role'];
$puedeRegistrar = in_array($rol, ['Operador', 'Campo'], true);
$puedeGestionar = $rol === 'Operador';
$misCuadrillas = $rol === 'Campo' ? viajeCampoIds($db, (int)($_SESSION['id_personal'] ?? 0)) : [];
$mensajeAccion = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'crear' && $puedeRegistrar) {
        $tipo = $_POST['tipo'] ?? 'OTRO';
        $gravedad = $_POST['gravedad'] ?? 'LEVE';
        $canal = $_POST['canal'] ?? 'LLAMADA';
        $descripcion = trim($_POST['descripcion'] ?? '');
        $fechaHora = trim($_POST['fecha_hora'] ?? '');
        $idProg = (int)($_POST['id_programacion'] ?? 0);
        $idCamion = (int)($_POST['id_camion'] ?? 0);
        $idCuadrilla = (int)($_POST['id_cuadrilla'] ?? 0);
        $cerrarVia = $puedeGestionar && isset($_POST['cerrar_via']);
        $mantenimiento = $puedeGestionar && isset($_POST['mantenimiento']);
        $idCamionNuevo = $puedeGestionar ? (int)($_POST['id_camion_nuevo'] ?? 0) : 0;
        $idCuadrillaNueva = $puedeGestionar ? (int)($_POST['id_cuadrilla_nueva'] ?? 0) : 0;

        if (!in_array($tipo, ['AVERIA', 'ACCIDENTE', 'OTRO'], true)) { $tipo = 'OTRO'; }
        if (!in_array($gravedad, ['LEVE', 'GRAVE', 'CRITICA'], true)) { $gravedad = 'LEVE'; }
        if (!in_array($canal, ['LLAMADA', 'PRESENCIAL', 'APP', 'OTRO'], true)) { $canal = 'LLAMADA'; }
        $fechaHora = $fechaHora !== '' ? str_replace('T', ' ', $fechaHora) : date('Y-m-d H:i:s');
        if (strlen($fechaHora) === 16) { $fechaHora .= ':00'; }

        $prog = null;
        if ($idProg > 0) {
            $stmt = $db->prepare("SELECT * FROM programacion WHERE id_programacion = ?");
            $stmt->execute([$idProg]);
            $prog = $stmt->fetch();
            if (!$prog) {
                setFlash('danger', 'La programación seleccionada no existe.');
                header('Location: ' . BASE_URL . '/modules/incidentes/index.php');
                exit;
            }
            if ($rol === 'Campo' && !in_array((int)$prog['id_cuadrilla'], $misCuadrillas, true)) {
                setFlash('danger', 'Solo puede reportar incidentes de sus propias jornadas.');
                header('Location: ' . BASE_URL . '/modules/incidentes/index.php');
                exit;
            }
            $idCamion = $idCamion ?: (int)$prog['id_camion'];
            $idCuadrilla = $idCuadrilla ?: (int)$prog['id_cuadrilla'];
        }

        if ($rol === 'Campo' && $idCuadrilla && !in_array($idCuadrilla, $misCuadrillas, true)) {
            setFlash('danger', 'Solo puede reportar incidentes de sus propias cuadrillas.');
            header('Location: ' . BASE_URL . '/modules/incidentes/index.php');
            exit;
        }

        if ($idCamion <= 0 || mb_strlen($descripcion) < 10) {
            setFlash('danger', 'Indique el camión y una descripción de al menos 10 caracteres.');
            header('Location: ' . BASE_URL . '/modules/incidentes/index.php');
            exit;
        }

        $db->beginTransaction();
        try {
            $stmt = $db->prepare("
                INSERT INTO incidente (id_camion, id_cuadrilla, id_programacion, tipo, gravedad, fecha_hora, canal, descripcion, estado, registrado_por, fecha_registro)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'ABIERTO', ?, NOW())
            ");
            $stmt->execute([
                $idCamion,
                $idCuadrilla ?: null,
                $idProg ?: null,
                $tipo,
                $gravedad,
                $fechaHora,
                $canal,
                mb_substr($descripcion, 0, 2000),
                $_SESSION['user_id'],
            ]);
            $idIncidente = (int)$db->lastInsertId();
            sistemaAuditar('incidente', $idIncidente, 'INSERT', null, [
                'camion' => $idCamion, 'programacion' => $idProg ?: null, 'tipo' => $tipo,
                'gravedad' => $gravedad, 'canal' => $canal,
            ]);

            $cerradas = 0;
            if ($puedeGestionar && $idProg > 0 && $cerrarVia) {
                $cerradas = sistemaCerrarAtencionesPorIncidente($db, $idProg, $tipo === 'AVERIA' ? 'AVERIA' : 'OTRO');
            }
            if ($puedeGestionar && $mantenimiento) {
                $errorCamion = sistemaCambiarEstadoCamion($db, $idCamion, 'MANTENIMIENTO');
                if ($errorCamion !== null) {
                    throw new RuntimeException($errorCamion);
                }
            }
            if ($puedeGestionar && $idProg > 0 && $idCamionNuevo > 0) {
                $errorReasignacion = sistemaReasignarProgramacion($db, $idProg, $idCamionNuevo, $idCuadrillaNueva ?: null, (int)$_SESSION['user_id']);
                if ($errorReasignacion !== null) {
                    throw new RuntimeException($errorReasignacion);
                }
            }

            $db->commit();
            $partes = ['Incidente #' . $idIncidente . ' registrado.'];
            if ($cerradas) { $partes[] = $cerradas . ' vía(s) marcadas PARCIAL.'; }
            if ($puedeGestionar && $mantenimiento) { $partes[] = 'Camión en MANTENIMIENTO.'; }
            if ($puedeGestionar && $idProg > 0 && $idCamionNuevo > 0) { $partes[] = 'Programación reasignada.'; }
            setFlash('success', implode(' ', $partes));
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            setFlash('danger', 'No se registró el incidente: ' . $e->getMessage());
        }
        header('Location: ' . BASE_URL . '/modules/incidentes/index.php');
        exit;
    }

    if ($accion === 'estado' && $puedeGestionar) {
        $id = (int)($_POST['id_incidente'] ?? 0);
        $nuevo = $_POST['estado'] ?? '';
        if (in_array($nuevo, ['ABIERTO', 'EN_ATENCION', 'CERRADO'], true)) {
            $stmt = $db->prepare("SELECT estado FROM incidente WHERE id_incidente = ?");
            $stmt->execute([$id]);
            $antes = $stmt->fetchColumn();
            if ($antes !== false && $antes !== $nuevo) {
                $db->prepare("UPDATE incidente SET estado = ? WHERE id_incidente = ?")->execute([$nuevo, $id]);
                sistemaAuditar('incidente', $id, 'UPDATE', ['estado' => $antes], ['estado' => $nuevo]);
                setFlash('success', 'Incidente #' . $id . ' marcado como ' . str_replace('_', ' ', $nuevo) . '.');
            }
        }
        header('Location: ' . BASE_URL . '/modules/incidentes/index.php');
        exit;
    }

    if ($accion === 'camion' && $puedeGestionar) {
        $id = (int)($_POST['id_incidente'] ?? 0);
        $idCamion = (int)($_POST['id_camion'] ?? 0);
        $estado = $_POST['camion_estado'] ?? '';
        $error = sistemaCambiarEstadoCamion($db, $idCamion, $estado);
        setFlash($error === null ? 'success' : 'danger', $error ?? 'Estado del camión actualizado.');
        header('Location: ' . BASE_URL . '/modules/incidentes/index.php');
        exit;
    }

    if ($accion === 'reasignar' && $puedeGestionar) {
        $id = (int)($_POST['id_incidente'] ?? 0);
        $idProg = (int)($_POST['id_programacion'] ?? 0);
        $idCamion = (int)($_POST['id_camion_reasignar'] ?? 0);
        $idCuadrilla = (int)($_POST['id_cuadrilla_reasignar'] ?? 0);
        $error = sistemaReasignarProgramacion($db, $idProg, $idCamion, $idCuadrilla ?: null, (int)$_SESSION['user_id']);
        setFlash($error === null ? 'success' : 'danger', $error ?? 'Programación reasignada al camión y cuadrilla seleccionados.');
        header('Location: ' . BASE_URL . '/modules/incidentes/index.php');
        exit;
    }

    header('Location: ' . BASE_URL . '/modules/incidentes/index.php');
    exit;
}

$filtroEstado = $_GET['estado'] ?? '';
$filtroTipo = $_GET['tipo'] ?? '';
$cond = [];
$params = [];
if (in_array($filtroEstado, ['ABIERTO', 'EN_ATENCION', 'CERRADO'], true)) {
    $cond[] = 'i.estado = ?';
    $params[] = $filtroEstado;
}
if (in_array($filtroTipo, ['AVERIA', 'ACCIDENTE', 'OTRO'], true)) {
    $cond[] = 'i.tipo = ?';
    $params[] = $filtroTipo;
}
if ($rol === 'Campo') {
    $marcadores = $misCuadrillas ? implode(',', array_map('intval', $misCuadrillas)) : '0';
    $cond[] = "(i.id_cuadrilla IN ($marcadores) OR i.registrado_por = " . (int)$_SESSION['user_id'] . ")";
}
$where = $cond ? 'WHERE ' . implode(' AND ', $cond) : '';

$stmt = $db->prepare("
    SELECT i.*, ca.placa, cu.nombre AS cuadrilla_nombre,
           p.fecha_programacion, p.turno, p.estado AS prog_estado,
           u.nombres AS usuario_nombres, u.apellidos AS usuario_apellidos
    FROM incidente i
    JOIN camion ca ON ca.id_camion = i.id_camion
    LEFT JOIN cuadrilla cu ON cu.id_cuadrilla = i.id_cuadrilla
    LEFT JOIN programacion p ON p.id_programacion = i.id_programacion
    LEFT JOIN usuario u ON u.id_usuario = i.registrado_por
    $where
    ORDER BY i.estado <> 'CERRADO' DESC, i.fecha_hora DESC, i.id_incidente DESC
    LIMIT 200
");
$stmt->execute($params);
$incidentes = $stmt->fetchAll();

$abiertos = 0;
$enAtencion = 0;
$cerrados = 0;
foreach ($incidentes as $i) {
    if ($i['estado'] === 'ABIERTO') { $abiertos++; }
    elseif ($i['estado'] === 'EN_ATENCION') { $enAtencion++; }
    else { $cerrados++; }
}

$camiones = $db->query("SELECT id_camion, placa, estado FROM camion ORDER BY placa")->fetchAll();
if ($rol === 'Campo') {
    $marcadores = $misCuadrillas ? implode(',', array_map('intval', $misCuadrillas)) : '0';
    $camiones = $db->query("
        SELECT id_camion, placa, estado FROM camion
        WHERE id_camion IN (SELECT id_camion_habitual FROM cuadrilla WHERE id_cuadrilla IN ($marcadores) AND id_camion_habitual IS NOT NULL)
        ORDER BY placa
    ")->fetchAll();
}
$cuadrillas = $db->query("SELECT id_cuadrilla, nombre FROM cuadrilla WHERE estado = 'ACTIVA' ORDER BY nombre")->fetchAll();
if ($rol === 'Campo') {
    $cuadrillas = array_values(array_filter($cuadrillas, fn($c) => in_array((int)$c['id_cuadrilla'], $misCuadrillas, true)));
}

$programaciones = $db->query("
    SELECT p.id_programacion, p.fecha_programacion, p.turno, p.id_camion, p.id_cuadrilla, p.estado,
           ca.placa, cu.nombre AS cuadrilla_nombre
    FROM programacion p
    LEFT JOIN camion ca ON ca.id_camion = p.id_camion
    LEFT JOIN cuadrilla cu ON cu.id_cuadrilla = p.id_cuadrilla
    WHERE p.fecha_programacion BETWEEN DATE_SUB(CURDATE(), INTERVAL 1 DAY) AND CURDATE()
      AND p.estado IN ('PUBLICADA','EN_EJECUCION')
    ORDER BY p.fecha_programacion DESC, p.turno, p.id_programacion DESC
")->fetchAll();
if ($rol === 'Campo') {
    $programaciones = array_values(array_filter($programaciones, fn($p) => in_array((int)$p['id_cuadrilla'], $misCuadrillas, true)));
}

$etiquetasEstado = [
    'ABIERTO' => 'bg-red-100 text-red-700',
    'EN_ATENCION' => 'bg-amber-100 text-amber-700',
    'CERRADO' => 'bg-green-100 text-green-700',
];
$etiquetasGravedad = [
    'LEVE' => 'bg-gray-100 text-gray-600',
    'GRAVE' => 'bg-amber-100 text-amber-700',
    'CRITICA' => 'bg-red-100 text-red-700',
];

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Incidentes</h1>
        <p class="text-gray-500">Registro de averías y accidentes. Protocolo: vía PARCIAL con motivo AVERÍA, camión a MANTENIMIENTO y reasignación (RF-19, RN-20).</p>
    </div>
    <div class="flex flex-wrap gap-2 text-xs font-semibold">
        <span class="bg-red-100 text-red-700 px-3 py-2 rounded-lg"><?php echo $abiertos; ?> abierto(s)</span>
        <span class="bg-amber-100 text-amber-700 px-3 py-2 rounded-lg"><?php echo $enAtencion; ?> en atención</span>
        <span class="bg-green-100 text-green-700 px-3 py-2 rounded-lg"><?php echo $cerrados; ?> cerrado(s)</span>
    </div>
</div>

<?php if ($puedeRegistrar): ?>
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-8">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50">
        <h2 class="font-bold text-gray-700"><i class="fa-solid fa-car-burst mr-2 text-red-600"></i>Registrar incidente</h2>
        <p class="text-xs text-gray-400 mt-1">
            <?php echo $puedeGestionar
                ? 'Registre el incidente reportado por llamada. Puede cerrar la vía en curso, enviar el camión a mantenimiento y reasignar la jornada en un solo paso.'
                : 'Reporte la avería o accidente a la central. El Operador gestionará la reasignación.'; ?>
        </p>
    </div>
    <form method="POST" class="p-6 grid grid-cols-1 md:grid-cols-12 gap-4">
        <input type="hidden" name="accion" value="crear">

        <div class="md:col-span-4">
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Jornada afectada (opcional)</label>
            <select name="id_programacion" id="inc-prog" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                <option value="">Sin jornada asociada</option>
                <?php foreach ($programaciones as $p): ?>
                <option value="<?php echo (int)$p['id_programacion']; ?>" data-camion="<?php echo (int)$p['id_camion']; ?>" data-cuadrilla="<?php echo (int)$p['id_cuadrilla']; ?>">
                    #<?php echo (int)$p['id_programacion']; ?> · <?php echo formatDate($p['fecha_programacion']); ?> <?php echo shiftLabel($p['turno']); ?> · <?php echo sanitize($p['placa'] ?? 'sin camión'); ?> · <?php echo sanitize($p['cuadrilla_nombre'] ?? 'sin cuadrilla'); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="md:col-span-3">
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Camión</label>
            <select name="id_camion" id="inc-camion" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                <option value="">Seleccione…</option>
                <?php foreach ($camiones as $c): ?>
                <option value="<?php echo (int)$c['id_camion']; ?>"><?php echo sanitize($c['placa']); ?> · <?php echo sanitize($c['estado']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="md:col-span-3">
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Cuadrilla</label>
            <select name="id_cuadrilla" id="inc-cuadrilla" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                <option value="">Sin asignar</option>
                <?php foreach ($cuadrillas as $c): ?>
                <option value="<?php echo (int)$c['id_cuadrilla']; ?>"><?php echo sanitize($c['nombre']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="md:col-span-2">
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Fecha y hora</label>
            <input type="datetime-local" name="fecha_hora" value="<?php echo date('Y-m-d\TH:i'); ?>" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
        </div>

        <div class="md:col-span-3">
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Tipo</label>
            <select name="tipo" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                <option value="AVERIA">Avería</option>
                <option value="ACCIDENTE">Accidente</option>
                <option value="OTRO">Otro</option>
            </select>
        </div>
        <div class="md:col-span-3">
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Gravedad</label>
            <select name="gravedad" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                <option value="LEVE">Leve</option>
                <option value="GRAVE">Grave</option>
                <option value="CRITICA">Crítica</option>
            </select>
        </div>
        <div class="md:col-span-3">
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Canal</label>
            <select name="canal" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                <option value="LLAMADA">Llamada</option>
                <option value="PRESENCIAL">Presencial</option>
                <option value="APP">App / sistema</option>
                <option value="OTRO">Otro</option>
            </select>
        </div>
        <?php if ($puedeGestionar): ?>
        <div class="md:col-span-3 flex items-end">
            <label class="inline-flex items-center text-xs font-semibold text-gray-600 bg-gray-50 border border-gray-200 rounded-lg px-3 py-2.5 w-full">
                <input type="checkbox" name="mantenimiento" value="1" checked class="mr-2">
                Camión a mantenimiento
            </label>
        </div>
        <?php endif; ?>

        <div class="md:col-span-12">
            <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Descripción</label>
            <textarea name="descripcion" rows="2" required minlength="10" maxlength="2000" placeholder="Qué pasó, dónde y estado de las personas…"
                      class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5"></textarea>
        </div>

        <?php if ($puedeGestionar): ?>
        <div class="md:col-span-12 border-t border-gray-100 pt-4 grid grid-cols-1 md:grid-cols-12 gap-4">
            <div class="md:col-span-4 flex items-end">
                <label class="inline-flex items-center text-xs font-semibold text-gray-600 bg-gray-50 border border-gray-200 rounded-lg px-3 py-2.5 w-full">
                    <input type="checkbox" name="cerrar_via" value="1" checked class="mr-2">
                    Marcar la vía en curso como PARCIAL (AVERÍA)
                </label>
            </div>
            <div class="md:col-span-4">
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Reasignar a camión</label>
                <select name="id_camion_nuevo" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                    <option value="">No reasignar ahora</option>
                    <?php foreach ($camiones as $c): ?>
                        <?php if ($c['estado'] === 'DISPONIBLE'): ?>
                        <option value="<?php echo (int)$c['id_camion']; ?>"><?php echo sanitize($c['placa']); ?></option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="md:col-span-4">
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Reasignar a cuadrilla</label>
                <select name="id_cuadrilla_nueva" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                    <option value="">Mantener cuadrilla</option>
                    <?php foreach ($cuadrillas as $c): ?>
                    <option value="<?php echo (int)$c['id_cuadrilla']; ?>"><?php echo sanitize($c['nombre']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <?php endif; ?>

        <div class="md:col-span-12 flex justify-end">
            <button type="submit" class="bg-red-600 hover:bg-red-700 text-white text-sm font-bold py-2.5 px-5 rounded-lg shadow-sm">
                <i class="fa-solid fa-triangle-exclamation mr-2"></i> Registrar incidente
            </button>
        </div>
    </form>
</div>
<?php endif; ?>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex flex-col md:flex-row md:items-center justify-between gap-3">
        <h2 class="font-bold text-gray-700"><i class="fa-solid fa-list mr-2 text-blue-600"></i>Historial de incidentes</h2>
        <form method="GET" class="flex flex-wrap items-end gap-2">
            <select name="estado" class="bg-white border border-gray-200 text-gray-700 text-sm rounded-lg p-2">
                <option value="">Todos los estados</option>
                <?php foreach (['ABIERTO', 'EN_ATENCION', 'CERRADO'] as $st): ?>
                <option value="<?php echo $st; ?>" <?php echo $filtroEstado === $st ? 'selected' : ''; ?>><?php echo str_replace('_', ' ', $st); ?></option>
                <?php endforeach; ?>
            </select>
            <select name="tipo" class="bg-white border border-gray-200 text-gray-700 text-sm rounded-lg p-2">
                <option value="">Todos los tipos</option>
                <?php foreach (['AVERIA', 'ACCIDENTE', 'OTRO'] as $tp): ?>
                <option value="<?php echo $tp; ?>" <?php echo $filtroTipo === $tp ? 'selected' : ''; ?>><?php echo $tp; ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-bold py-2 px-3 rounded-lg"><i class="fa-solid fa-filter"></i></button>
        </form>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold">
                <tr>
                    <th class="px-5 py-3">#</th>
                    <th class="px-5 py-3">Fecha / hora</th>
                    <th class="px-5 py-3">Tipo</th>
                    <th class="px-5 py-3">Camión / cuadrilla</th>
                    <th class="px-5 py-3">Jornada</th>
                    <th class="px-5 py-3">Descripción</th>
                    <th class="px-5 py-3">Registró</th>
                    <th class="px-5 py-3 text-center">Estado</th>
                    <?php if ($puedeGestionar): ?><th class="px-5 py-3 text-right">Gestión</th><?php endif; ?>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($incidentes as $i): ?>
                <tr class="hover:bg-gray-50/60 align-top">
                    <td class="px-5 py-4 font-mono text-xs text-gray-400">#<?php echo (int)$i['id_incidente']; ?></td>
                    <td class="px-5 py-4 text-gray-600 whitespace-nowrap"><?php echo formatDateTime($i['fecha_hora']); ?></td>
                    <td class="px-5 py-4">
                        <span class="font-semibold text-gray-800"><?php echo sanitize($i['tipo']); ?></span>
                        <span class="block mt-1 px-2 py-0.5 rounded-full text-[11px] font-bold w-fit <?php echo $etiquetasGravedad[$i['gravedad']]; ?>"><?php echo sanitize($i['gravedad']); ?></span>
                    </td>
                    <td class="px-5 py-4 text-gray-600">
                        <span class="font-mono font-semibold text-gray-800"><?php echo sanitize($i['placa']); ?></span>
                        <span class="block text-xs text-gray-400"><?php echo sanitize($i['cuadrilla_nombre'] ?? 'Sin cuadrilla'); ?></span>
                    </td>
                    <td class="px-5 py-4 text-gray-600">
                        <?php if ($i['id_programacion']): ?>
                            #<?php echo (int)$i['id_programacion']; ?>
                            <span class="block text-xs text-gray-400"><?php echo formatDate($i['fecha_programacion']); ?> · <?php echo shiftLabel($i['turno']); ?></span>
                        <?php else: ?>
                            <span class="text-gray-400">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-5 py-4 text-gray-600 max-w-xs">
                        <p class="line-clamp-2" title="<?php echo sanitize($i['descripcion']); ?>"><?php echo sanitize($i['descripcion']); ?></p>
                        <span class="text-[11px] text-gray-400 uppercase">Canal: <?php echo sanitize($i['canal']); ?></span>
                    </td>
                    <td class="px-5 py-4 text-gray-600"><?php echo sanitize(trim(($i['usuario_nombres'] ?? '') . ' ' . ($i['usuario_apellidos'] ?? '')) ?: '—'); ?></td>
                    <td class="px-5 py-4 text-center">
                        <span class="px-2 py-1 rounded-full text-xs font-bold <?php echo $etiquetasEstado[$i['estado']]; ?>"><?php echo str_replace('_', ' ', $i['estado']); ?></span>
                    </td>
                    <?php if ($puedeGestionar): ?>
                    <td class="px-5 py-4 text-right">
                        <details class="text-left">
                            <summary class="cursor-pointer text-xs font-bold text-blue-600 hover:underline">Gestionar</summary>
                            <div class="mt-2 space-y-2 bg-gray-50 border border-gray-200 rounded-lg p-3 w-64">
                                <form method="POST" class="flex gap-1">
                                    <input type="hidden" name="accion" value="estado">
                                    <input type="hidden" name="id_incidente" value="<?php echo (int)$i['id_incidente']; ?>">
                                    <select name="estado" class="flex-1 bg-white border border-gray-200 text-xs rounded p-1.5">
                                        <?php foreach (['ABIERTO', 'EN_ATENCION', 'CERRADO'] as $st): ?>
                                        <option value="<?php echo $st; ?>" <?php echo $i['estado'] === $st ? 'selected' : ''; ?>><?php echo str_replace('_', ' ', $st); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button class="bg-blue-600 text-white text-xs font-bold px-2 py-1.5 rounded"><i class="fa-solid fa-check"></i></button>
                                </form>
                                <form method="POST" class="flex gap-1">
                                    <input type="hidden" name="accion" value="camion">
                                    <input type="hidden" name="id_incidente" value="<?php echo (int)$i['id_incidente']; ?>">
                                    <input type="hidden" name="id_camion" value="<?php echo (int)$i['id_camion']; ?>">
                                    <select name="camion_estado" class="flex-1 bg-white border border-gray-200 text-xs rounded p-1.5">
                                        <option value="MANTENIMIENTO">Camión a MANTENIMIENTO</option>
                                        <option value="DISPONIBLE">Camión DISPONIBLE</option>
                                    </select>
                                    <button class="bg-amber-600 text-white text-xs font-bold px-2 py-1.5 rounded"><i class="fa-solid fa-truck"></i></button>
                                </form>
                                <?php if ($i['id_programacion'] && in_array($i['prog_estado'], ['PUBLICADA', 'EN_EJECUCION'], true)): ?>
                                <form method="POST" class="space-y-1">
                                    <input type="hidden" name="accion" value="reasignar">
                                    <input type="hidden" name="id_incidente" value="<?php echo (int)$i['id_incidente']; ?>">
                                    <input type="hidden" name="id_programacion" value="<?php echo (int)$i['id_programacion']; ?>">
                                    <select name="id_camion_reasignar" required class="w-full bg-white border border-gray-200 text-xs rounded p-1.5">
                                        <option value="">Camión nuevo…</option>
                                        <?php foreach ($camiones as $c): ?>
                                            <?php if ($c['estado'] === 'DISPONIBLE'): ?>
                                            <option value="<?php echo (int)$c['id_camion']; ?>"><?php echo sanitize($c['placa']); ?></option>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </select>
                                    <select name="id_cuadrilla_reasignar" class="w-full bg-white border border-gray-200 text-xs rounded p-1.5">
                                        <option value="">Mantener cuadrilla</option>
                                        <?php foreach ($cuadrillas as $c): ?>
                                        <option value="<?php echo (int)$c['id_cuadrilla']; ?>"><?php echo sanitize($c['nombre']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button class="w-full bg-purple-600 text-white text-xs font-bold px-2 py-1.5 rounded">Reasignar jornada</button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </details>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
                <?php if (!$incidentes): ?>
                <tr><td colspan="<?php echo $puedeGestionar ? 9 : 8; ?>" class="px-5 py-10 text-center text-gray-400 italic">No hay incidentes registrados con los filtros seleccionados.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($puedeRegistrar): ?>
<script>
document.getElementById('inc-prog')?.addEventListener('change', function () {
    const opt = this.options[this.selectedIndex];
    const camion = opt?.dataset.camion;
    const cuadrilla = opt?.dataset.cuadrilla;
    if (camion) { document.getElementById('inc-camion').value = camion; }
    if (cuadrilla) { document.getElementById('inc-cuadrilla').value = cuadrilla; }
});
</script>
<?php endif; ?>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
