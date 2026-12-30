<?php
require_once __DIR__ . '/../config/database.php';

// RNF-12: la hora oficial del sistema es la de America/Lima
date_default_timezone_set('America/Lima');

// Iniciar sesión
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Mantener la salida en buffer para permitir redirecciones tras incluir el layout
if (ob_get_level() === 0) {
    ob_start();
}

// Verificar autenticación
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . BASE_URL . '/modules/auth/login.php');
        exit;
    }

    // RNF-14: cierre por inactividad
    $minutosInactividad = max(5, (int)param('inactividad_sesion_min', 30));
    if (isset($_SESSION['last_activity']) && (time() - (int)$_SESSION['last_activity']) > $minutosInactividad * 60) {
        session_unset();
        session_destroy();
        header('Location: ' . BASE_URL . '/modules/auth/login.php?expirada=1');
        exit;
    }
    $_SESSION['last_activity'] = time();

    // Sesión única y usuario activo (token renovado en cada inicio de sesión)
    try {
        $stmt = getDB()->prepare("SELECT sesion_token, estado, debe_cambiar_clave FROM usuario WHERE id_usuario = ?");
        $stmt->execute([(int)$_SESSION['user_id']]);
        $usuario = $stmt->fetch();
    } catch (Throwable $e) {
        $usuario = false;
    }
    $tokenSesion = (string)($_SESSION['sesion_token'] ?? '');
    if (!$usuario || $usuario['estado'] !== 'ACTIVO' || $tokenSesion === '' || !hash_equals((string)$usuario['sesion_token'], $tokenSesion)) {
        session_unset();
        session_destroy();
        header('Location: ' . BASE_URL . '/modules/auth/login.php?sesion=1');
        exit;
    }
}

// Verificar rol
function requireRole($roles) {
    requireLogin();
    $roles = (array)$roles;
    $current = $_SESSION['user_role'] ?? '';
    // compatibilidad: ADMIN_TI <-> Administrador, OPERADOR <-> Operador, CONSULTA <-> Consulta
    $aliases = [
        'Administrador' => ['Administrador','ADMIN_TI'],
        'ADMIN_TI' => ['Administrador','ADMIN_TI'],
        'Operador' => ['Operador','OPERADOR'],
        'OPERADOR' => ['Operador','OPERADOR'],
        'Consulta' => ['Consulta','CONSULTA'],
        'CONSULTA' => ['Consulta','CONSULTA'],
        'Campo' => ['Campo','CISTERNA'],
    ];
    $ok = in_array($current, $roles, true);
    if (!$ok) {
        foreach ($roles as $r) {
            if (in_array($current, $aliases[$r] ?? [$r], true)) { $ok = true; break; }
        }
    }
    // ADMIN_TI/Administrador siempre pasa
    if (in_array($current, ['Administrador','ADMIN_TI'], true)) $ok = true;
    if (!$ok) {
        http_response_code(403);
        die('<div style="text-align:center;padding:50px;font-family:sans-serif"><h2>Acceso denegado</h2><p>No tiene permisos para acceder a esta sección.</p><a href="' . BASE_URL . '">Volver al inicio</a></div>');
    }
}

function isAdminRole(): bool { return in_array($_SESSION['user_role'] ?? '', ['Administrador','ADMIN_TI'], true); }
function isOperadorRole(): bool { return in_array($_SESSION['user_role'] ?? '', ['Administrador','ADMIN_TI','Operador','OPERADOR','JEFE_AGUA'], true); }

function currentUserId(): ?int { return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null; }

function hasPermission(string $modulo, string $accion): bool {
    $role = $_SESSION['user_role'] ?? '';
    if (in_array($role, ['Administrador','ADMIN_TI'], true)) return true;
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT 1
            FROM rol r
            JOIN rol_permiso rp ON rp.id_rol = r.id_rol
            JOIN permiso p ON p.id_permiso = rp.id_permiso
            WHERE r.nombre_rol = ? AND p.modulo = ? AND p.accion = ? LIMIT 1");
        $stmt->execute([$role, $modulo, $accion]);
        return (bool)$stmt->fetchColumn();
    } catch (Throwable $e) {
        return false; // fail-closed
    }
}

function requirePermission(string $modulo, string $accion): void {
    requireLogin();
    if (!hasPermission($modulo, $accion)) {
        http_response_code(403);
        die('<div style="text-align:center;padding:50px;font-family:sans-serif"><h2>Acceso denegado</h2><p>No tiene permiso: '.htmlspecialchars($modulo.'.'.$accion).'.</p><a href="' . BASE_URL . '">Volver al inicio</a></div>');
    }
}

function userSectorIds(): ?array {
    static $cache = false;
    if ($cache !== false) return $cache;
    // El administrador no tiene restriccion de sector: null = acceso total.
    if (isAdminRole()) return $cache = null;
    $uid = currentUserId();
    if (!$uid) return $cache = [];
    try {
        $db = getDB();
        $st = $db->prepare("SELECT id_sector FROM usuario_sector WHERE id_usuario = ?");
        $st->execute([$uid]);
        $cache = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
        return $cache;
    } catch (Throwable $e) { return $cache = []; }
}

function canAccessSector(?int $idSector): bool {
    if (isAdminRole()) return true;
    $ids = userSectorIds();
    if (empty($ids)) return true; // sin restricción configurada = acceso total (compat)
    if ($idSector === null) return false;
    return in_array((int)$idSector, $ids, true);
}

function audit_event(string $modulo, string $accion, ?string $entidad = null, $idEntidad = null, $detalle = null): void {
    try {
        $db = getDB();
        $stmt = $db->prepare("INSERT INTO auditoria_evento (id_usuario, modulo, accion, entidad, id_entidad, detalle) VALUES (?,?,?,?,?,?)");
        $stmt->execute([
            $_SESSION['user_id'] ?? null,
            $modulo,
            $accion,
            $entidad,
            $idEntidad !== null ? (string)$idEntidad : null,
            is_array($detalle) ? json_encode($detalle, JSON_UNESCAPED_UNICODE) : ($detalle !== null ? (string)$detalle : null),
        ]);
    } catch (Throwable $e) {
        // no bloquear operación principal por auditoría
    }
}

// Obtener usuario actual
function currentUser() {
    return [
        'id' => $_SESSION['user_id'] ?? null,
        'username' => $_SESSION['username'] ?? '',
        'nombres' => $_SESSION['nombres'] ?? '',
        'apellidos' => $_SESSION['apellidos'] ?? '',
        'role' => $_SESSION['user_role'] ?? '',
        'role_name' => $_SESSION['role_name'] ?? ''
    ];
}

// Flash messages
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// Sanitize input
function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

// Format date
/**
 * Nombre presentable de una vía, sin duplicar el tipo.
 * Acepta el arreglo con tipo_via/nombre_via o los dos valores por separado.
 * Evita resultados como "JIRON Jr. Horacio Zeballos".
 *
 * @param array|string $via    Arreglo de la consulta o el tipo de vía
 * @param string|null  $nombre Nombre de la vía cuando se pasan valores sueltos
 */
function nombreViaCompleto($via, $nombre = null) {
    if (is_array($via)) {
        $tipo = trim((string)($via['tipo_via'] ?? ''));
        $nombre = trim((string)($via['nombre_via'] ?? ''));
    } else {
        $tipo = trim((string)$via);
        $nombre = trim((string)$nombre);
    }

    if ($nombre === '') {
        return $tipo;
    }

    $abreviaturas = [
        'jiron' => ['jr', 'jiron'],
        'avenida' => ['av', 'avda', 'avenida'],
        'calle' => ['calle', 'cl'],
        'pasaje' => ['psje', 'pasaje', 'pj'],
        'prolongacion' => ['prol', 'prolongacion'],
        'carretera' => ['carretera', 'crta'],
        'asociacion' => ['asoc', 'asociacion'],
    ];

    $limpia = function ($texto) {
        $texto = mb_strtolower($texto, 'UTF-8');
        return preg_replace('/[^a-z]/', '', $texto);
    };

    $primerToken = $limpia(strtok($nombre, ' ') ?: '');
    $tipoClave = $limpia($tipo);
    $aceptados = $abreviaturas[$tipoClave] ?? ($tipoClave !== '' ? [$tipoClave] : []);

    if ($tipoClave === '' || $tipoClave === 'otro' || in_array($primerToken, $aceptados, true)) {
        return $nombre;
    }

    return ucfirst(mb_strtolower($tipo, 'UTF-8')) . ' ' . $nombre;
}

function formatDate($date) {
    if (empty($date)) return '-';
    return date('d/m/Y', strtotime($date));
}

// Format datetime
function formatDateTime($datetime) {
    if (empty($datetime)) return '-';
    return date('d/m/Y H:i', strtotime($datetime));
}

// Calculate minutes between two datetimes
function minutesBetween($start, $end) {
    if (empty($start) || empty($end)) return null;
    $diff = strtotime($end) - strtotime($start);
    return round($diff / 60);
}

/**
 * VALIDACIONES DE NEGOCIO (Lógica Profesional)
 */

// Validar si la carga excede la capacidad del camión
function validateTruckCapacity($db, $id_camion, $volumen_solicitado) {
    $stmt = $db->prepare("SELECT capacidad_litros FROM camion WHERE id_camion = ?");
    $stmt->execute([$id_camion]);
    $capacidad = $stmt->fetchColumn();

    if (!$capacidad) return ['status' => false, 'message' => 'Camión no encontrado.'];

    if ($volumen_solicitado > $capacidad) {
        return [
            'status' => false,
            'message' => "Error: El volumen ($volumen_solicitado L) excede la capacidad del camión ($capacidad L)."
        ];
    }
    return ['status' => true, 'message' => 'Capacidad validada.'];
}

// RN-04, RN-14: el cierre exige accion y responsable; estados publicos exigen respuesta
function validateClaimClosure($estado, $accion = null, $responsable = null, $respuesta = null, $area = null) {
    $estado = (string)$estado;
    $accion = trim((string)$accion);
    $responsable = trim((string)$responsable);
    $respuesta = trim((string)$respuesta);
    $area = trim((string)$area);

    if (in_array($estado, ['ATENDIDO', 'CERRADO'], true) && ($accion === '' || $responsable === '')) {
        return [
            'status' => false,
            'message' => 'Para atender o cerrar un reclamo registre la acción realizada y el responsable (RN-04).'
        ];
    }
    if (in_array($estado, ['CERRADO', 'RECHAZADO'], true) && $respuesta === '') {
        return [
            'status' => false,
            'message' => 'El estado ' . $estado . ' exige una respuesta pública para el ciudadano.'
        ];
    }
    if ($estado === 'DERIVADO' && ($area === '' || $respuesta === '')) {
        return [
            'status' => false,
            'message' => 'Para derivar un reclamo indique el área de destino y la respuesta pública.'
        ];
    }
    return ['status' => true, 'message' => 'Validación correcta.'];
}

// RN-32: código aleatorio, no secuencial y sin caracteres ambiguos
function generarCodigoSeguimiento(PDO $db) {
    $abc = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    for ($intento = 0; $intento < 50; $intento++) {
        $codigo = '';
        for ($i = 0; $i < 8; $i++) {
            $codigo .= $abc[random_int(0, strlen($abc) - 1)];
        }
        $stmt = $db->prepare("SELECT 1 FROM reclamo WHERE codigo_seguimiento = ?");
        $stmt->execute([$codigo]);
        if (!$stmt->fetchColumn()) {
            return $codigo;
        }
    }
    throw new RuntimeException('No se pudo generar un código de seguimiento único.');
}

function codigoSeguimientoNormalizar($codigo) {
    return substr(preg_replace('/[^A-Z0-9]/', '', strtoupper((string)$codigo)), 0, 8);
}

function codigoSeguimientoFormatear($codigo) {
    $codigo = codigoSeguimientoNormalizar($codigo);
    return strlen($codigo) === 8 ? substr($codigo, 0, 4) . '-' . substr($codigo, 4) : $codigo;
}

// RNF-11 y RN-32: límite de intentos por IP para el portal público
function portalPermitir(PDO $db, $accion, $maximo, $ventanaSegundos) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $maximo = max(1, (int)$maximo);
    $ventanaSegundos = max(1, (int)$ventanaSegundos);

    $db->exec("DELETE FROM portal_intento WHERE fecha_hora < NOW() - INTERVAL 2 DAY");
    $stmt = $db->prepare("SELECT COUNT(*) FROM portal_intento
                          WHERE ip = ? AND accion = ? AND fecha_hora > (NOW() - INTERVAL {$ventanaSegundos} SECOND)");
    $stmt->execute([$ip, $accion]);
    if ((int)$stmt->fetchColumn() >= $maximo) {
        return false;
    }
    $db->prepare("INSERT INTO portal_intento (ip, accion) VALUES (?, ?)")->execute([$ip, $accion]);
    return true;
}

// Formulario público: token firmado + tiempo mínimo de permanencia (anti-spam)
function portalFormularioToken() {
    $ts = time();
    $_SESSION['portal_form_ts'] = $ts;
    return $ts . '.' . hash_hmac('sha256', (string)$ts, session_id());
}

function portalFormularioValido($token, $esperaMinimaSegundos) {
    $partes = explode('.', (string)$token, 2);
    if (count($partes) !== 2 || !ctype_digit($partes[0])) {
        return false;
    }
    $firma = hash_hmac('sha256', $partes[0], session_id());
    if (!hash_equals($firma, $partes[1])) {
        return false;
    }
    $delta = time() - (int)$partes[0];
    return $delta >= max(0, (int)$esperaMinimaSegundos) && $delta <= 7200;
}

// Avisos públicos vigentes (globales y del sector solicitado)
function avisosVigentes(PDO $db, $idSector = null, $limite = 20) {
    $sql = "SELECT a.*, s.nombre_sector
            FROM aviso a
            LEFT JOIN sector s ON s.id_sector = a.id_sector
            WHERE a.estado = 'ACTIVO'
              AND a.fecha_publicacion <= NOW()
              AND (a.vigente_hasta IS NULL OR a.vigente_hasta >= CURDATE())";
    $params = [];
    if ($idSector !== null) {
        $sql .= " AND (a.id_sector IS NULL OR a.id_sector = ?)";
        $params[] = (int)$idSector;
    }
    $sql .= " ORDER BY a.fecha_publicacion DESC, a.id_aviso DESC LIMIT " . max(1, (int)$limite);
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function crearAviso(PDO $db, $idSector, $texto, $motivo, $vigenteHasta, $idUsuario) {
    $stmt = $db->prepare("INSERT INTO aviso (id_sector, texto, motivo, vigente_hasta, id_usuario)
                          VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([
        $idSector !== null && (int)$idSector > 0 ? (int)$idSector : null,
        mb_substr(trim((string)$texto), 0, 2000),
        $motivo !== null && trim((string)$motivo) !== '' ? mb_substr(trim((string)$motivo), 0, 120) : null,
        $vigenteHasta !== null && $vigenteHasta !== '' ? $vigenteHasta : null,
        $idUsuario ?: null,
    ]);
    return (int)$db->lastInsertId();
}

function estadoReclamoEtiqueta($estado) {
    return match ($estado) {
        'PENDIENTE' => 'Pendiente',
        'EN_PROCESO' => 'En proceso',
        'ATENDIDO' => 'Atendido',
        'CERRADO' => 'Cerrado y resuelto',
        'RECHAZADO' => 'Rechazado',
        'DERIVADO' => 'Derivado a otra área',
        default => (string)$estado,
    };
}

// Parametro configurable del sistema
function param($clave, $default = null) {
    static $cache = [];
    if (!array_key_exists($clave, $cache)) {
        $stmt = getDB()->prepare("SELECT valor FROM parametro WHERE clave = ?");
        $stmt->execute([$clave]);
        $valor = $stmt->fetchColumn();
        $cache[$clave] = $valor === false ? null : $valor;
    }
    return $cache[$clave] ?? $default;
}

function shiftLabel($turno) {
    return $turno === 'MANANA' ? 'Mañana' : 'Tarde';
}

function estadoBadge($estado) {
    return match ($estado) {
        'PUBLICADA' => 'bg-blue-100 text-blue-700',
        'EN_EJECUCION', 'EN_PROCESO', 'EN_CURSO', 'EN_REPARTO' => 'bg-amber-100 text-amber-700',
        'CERRADA', 'CERRADO', 'COMPLETA', 'ACTIVO', 'ACTIVA', 'DISPONIBLE' => 'bg-green-100 text-green-700',
        'PARCIAL', 'SIN_CIERRE' => 'bg-orange-100 text-orange-700',
        'CANCELADA', 'INACTIVO', 'INACTIVA', 'SIN_AGUA', 'NO_APTO', 'PENDIENTE', 'RECHAZADO' => 'bg-red-100 text-red-700',
        'ATENDIDO' => 'bg-blue-100 text-blue-700',
        'DERIVADO' => 'bg-purple-100 text-purple-700',
        'BORRADOR' => 'bg-gray-100 text-gray-700',
        'MANTENIMIENTO' => 'bg-gray-200 text-gray-700',
        default => 'bg-gray-100 text-gray-600',
    };
}

// Tareas del personal del servicio de agua (personal_campo.cargo_habitual)
function cargosPersonal() {
    return [
        'JEFE_AGUA'  => ['label' => 'Jefe de la Unidad de Agua', 'grupo' => 'Gestión'],
        'OPERADOR'   => ['label' => 'Operador de PTAP / captación', 'grupo' => 'Operación'],
        'FONTANERO'  => ['label' => 'Fontanero (redes y conexiones)', 'grupo' => 'Operación'],
        'LECTORISTA' => ['label' => 'Lectorista de medidores', 'grupo' => 'Operación'],
        'CALIDAD'    => ['label' => 'Responsable de calidad del agua', 'grupo' => 'Operación'],
        'ALMACEN'    => ['label' => 'Almacenero', 'grupo' => 'Gestión'],
        'ATENCION'   => ['label' => 'Atención al ciudadano', 'grupo' => 'Gestión'],
        'SUPERVISOR' => ['label' => 'Supervisor de servicios', 'grupo' => 'Gestión'],
        'CHOFER'     => ['label' => 'Chofer de cisterna', 'grupo' => 'Cisterna'],
        'AYUDANTE'   => ['label' => 'Ayudante de cisterna', 'grupo' => 'Cisterna'],
    ];
}

function cargoPersonalLabel($cargo) {
    return cargosPersonal()[$cargo]['label'] ?? (string)$cargo;
}

function cargosCisterna() {
    return ['CHOFER', 'AYUDANTE'];
}

// Auditoria manual (RN-06) para cambios que no cubren los triggers
function auditLog($tabla, $idRegistro, $accion, $antes = null, $despues = null) {
    try {
        $stmt = getDB()->prepare("INSERT INTO auditoria (tabla, id_registro, accion, datos_anteriores, datos_nuevos, id_usuario) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $tabla,
            (int)$idRegistro,
            $accion,
            $antes === null ? null : json_encode($antes, JSON_UNESCAPED_UNICODE),
            $despues === null ? null : json_encode($despues, JSON_UNESCAPED_UNICODE),
            $_SESSION['user_id'] ?? null,
        ]);
    } catch (Throwable $e) {
        // La auditoria nunca debe interrumpir la operacion principal
    }
}

// RN-02 y RN-23: cruces de programacion por via, cuadrilla o camion
function validarProgramacion($db, $fecha, $turno, $idCuadrilla, $idCamion, array $idsVias, $excluirId = 0) {
    $params = [$fecha, $turno, $idCuadrilla, $idCamion];
    $sql = "SELECT COUNT(*) FROM programacion p
            WHERE p.fecha_programacion = ? AND p.turno = ? AND p.estado <> 'CANCELADA'
              AND (p.id_cuadrilla = ? OR p.id_camion = ?)";
    if ($excluirId > 0) {
        $sql .= " AND p.id_programacion <> ?";
        $params[] = $excluirId;
    }
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    if ((int)$stmt->fetchColumn() > 0) {
        return 'La cuadrilla o el camión ya tienen una programación activa en esa fecha y turno (RN-23).';
    }

    if ($idsVias) {
        $marcadores = implode(',', array_fill(0, count($idsVias), '?'));
        $params = array_merge([$fecha, $turno], array_values($idsVias));
        $sql = "SELECT COUNT(*) FROM programacion_via pv
                JOIN programacion p ON p.id_programacion = pv.id_programacion
                WHERE p.fecha_programacion = ? AND p.turno = ?
                  AND p.estado NOT IN ('CANCELADA','CERRADA')
                  AND pv.id_via IN ($marcadores)";
        if ($excluirId > 0) {
            $sql .= " AND p.id_programacion <> ?";
            $params[] = $excluirId;
        }
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        if ((int)$stmt->fetchColumn() > 0) {
            return 'Una o más vías ya están programadas en esa fecha y turno (RN-02).';
        }
    }

    return null;
}

// ============================================================================
// SLA de reclamos (RN-17 / RF-07)
// Plazos: CRITICA=2h, ALTA=8h, MEDIA=24h, BAJA=72h
// Semáforo: verde (>50% tiempo restante), amarillo (10-50%), rojo (<10% o vencido)
function slaPlazoMinutos($prioridad) {
    return match (strtoupper((string)$prioridad)) {
        'CRITICA' => 120,   // 2 horas
        'ALTA'    => 480,   // 8 horas
        'MEDIA'   => 1440,  // 24 horas
        'BAJA'    => 4320,  // 72 horas
        default   => 1440,
    };
}

function slaReclamo(string $prioridad, string $fechaReclamo, string $estado): array {
    $terminales = ['CERRADO', 'RECHAZADO'];
    if (in_array($estado, $terminales, true)) {
        return ['estado' => 'RESUELTO', 'color' => 'bg-gray-100 text-gray-600', 'label' => 'Resuelto', 'min_restantes' => null, 'pct' => null];
    }

    $plazoMin = slaPlazoMinutos($prioridad);
    $inicio = new DateTime($fechaReclamo);
    $ahora  = new DateTime();
    $segTranscurridos = (int)$ahora->getTimestamp() - (int)$inicio->getTimestamp();
    $segRestantes     = ($plazoMin * 60) - $segTranscurridos;
    $pct              = $plazoMin > 0 ? max(0, min(100, round(($segRestantes / ($plazoMin * 60)) * 100, 1))) : 0;

    if ($segRestantes <= 0) {
        $color = 'bg-red-100 text-red-700';
        $label = 'Vencido';
    } elseif ($pct > 50) {
        $color = 'bg-green-100 text-green-700';
        $label = 'Dentro del SLA';
    } elseif ($pct > 10) {
        $color = 'bg-amber-100 text-amber-700';
        $label = 'Cerca del límite';
    } else {
        $color = 'bg-red-100 text-red-700';
        $label = 'Urgente (últimas horas)';
    }

    $minRestantes = (int)max(0, round($segRestantes / 60));
    return [
        'estado'    => $segRestantes <= 0 ? 'VENCIDO' : ($pct > 50 ? 'DENTRO' : ($pct > 10 ? 'CERCA' : 'URGENTE')),
        'color'     => $color,
        'label'     => $label,
        'min_restantes' => $minRestantes,
        'pct'       => $pct,
    ];
}

// ============================================================================
// MEDICIÓN: UMBRAL, ALERTAS Y BALANCE (§6 / §9 / §15 del espec)
// Sistemas tipo Electrocentro / SUNASS: umbral por tipo de medidor,
// alerta automática al validar lectura, balance sectorial (ingreso vs medido),
// y decisión operativa (cuadrilla / cisterna / reporte).
// ============================================================================

// Umbrales de alerta por tipo de medidor / temporada
function obtenerUmbrales(PDO $db, string $tipo = null): array {
    $sql = "SELECT * FROM umbral_alerta WHERE activo = 1";
    $params = [];
    if ($tipo !== null && $tipo !== '') {
        $sql .= " AND tipo = ?";
        $params[] = $tipo;
    }
    $sql .= " ORDER BY tipo, temporada";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Generar alerta automática cuando una lectura validada supere umbral
function generarAlertaMedicion(PDO $db, int $idMedidor, float $lecturaActual, float $consumo, string $fechaLectura): ?array {
    // Obtener info del medidor y su sector
    $med = $db->prepare("SELECT m.id_medidor, m.numero_serie, ps.id_suministro, v.id_sector, s.nombre_sector
        FROM medidor m
        JOIN padron_suministro ps ON ps.id_suministro = m.id_suministro
        LEFT JOIN via v ON v.id_via = ps.id_via
        LEFT JOIN sector s ON s.id_sector = v.id_sector
        WHERE m.id_medidor = ?");
    $med->execute([$idMedidor]);
    $m = $med->fetch();
    if (!$m) return null;

    $idSector = (int)($m['id_sector'] ?? 0);
    $tipoMed = 'DOMICILIARIO'; // por defecto
    $umbrales = obtenerUmbrales($db, $tipoMed);

    $alerta = null;
    $severidad = 'BAJA';
    $mensaje = '';

    foreach ($umbrales as $u) {
        $vmin = (float)($u['valor_min'] ?? 0);
        $vmax = (float)($u['valor_max'] ?? PHP_INT_MAX);
        if ($consumo >= $vmin && $consumo <= $vmax) {
            $tipo = (string)$u['nombre'];
            $severidad = (string)($u['severidad'] ?? 'BAJA');
            $mensaje = sprintf(
                "Lectura %.2f m³ (consumo %.2f m³) supera umbral %s (mín %.2f, máx %.2f m³) en medidor %s (sector %s).",
                $lecturaActual, $consumo, $tipo, $vmin, $vmax, sanitize($m['numero_serie']), sanitize($m['nombre_sector'] ?? 'Sin sector')
            );
            $alerta = [
                'tipo' => $tipo,
                'severidad' => $severidad,
                'estado' => 'PENDIENTE',
                'id_sector' => $idSector,
                'mensaje' => $mensaje,
                'id_medidor' => $idMedidor,
                'fecha' => $fechaLectura,
            ];
            break;
        }
    }

    if ($alerta) {
        $db->prepare("INSERT INTO alerta_medicion (fecha, tipo, severidad, estado, id_sector, mensaje, id_medidor)
            VALUES (?, ?, ?, 'PENDIENTE', ?, ?, ?)")
            ->execute([$fechaLectura, $alerta['tipo'], $alerta['severidad'], $idSector, $alerta['mensaje'], $idMedidor]);
        audit_event('medicion', 'alerta_generada', 'alerta_medicion', 0, ['medidor' => $idMedidor, 'sector' => $idSector, 'consumo' => $consumo]);
    }

    return $alerta;
}

// Listar alertas pendientes / activas
function listarAlertasMedicion(PDO $db, string $estado = 'PENDIENTE', int $idSector = null): array {
    $sql = "SELECT a.*, m.numero_serie, ps.codigo_suministro, s.nombre_sector
        FROM alerta_medicion a
        LEFT JOIN medidor m ON m.id_medidor = a.id_medidor
        LEFT JOIN padron_suministro ps ON ps.id_suministro = m.id_suministro
        LEFT JOIN sector s ON s.id_sector = a.id_sector
        WHERE a.estado = ?";
    $params = [$estado];
    if ($idSector !== null) {
        $sql .= " AND a.id_sector = ?";
        $params[] = $idSector;
    }
    $sql .= " ORDER BY a.fecha DESC LIMIT 200";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Calcular balance de un sector para un periodo (YYYY-MM o YYYY)
function calcularBalanceSector(PDO $db, int $idSector, string $periodo): array {
    // Volumen ingresado: suministro de fuente / producción reportada (aquí usamos puntos de medición de fuente)
    $stmtIng = $db->prepare("SELECT COALESCE(SUM(volumen_anual_m3),0) / 12 FROM punto_medicion WHERE id_sector = ? AND tipo = 'FUENTE' AND estado = 'ACTIVO'");
    $stmtIng->execute([$idSector]);
    $volIngresado = (float)$stmtIng->fetchColumn();

    // Volumen medido: suma de consumos válidos del periodo en el sector
    $stmtMed = $db->prepare("
        SELECT COALESCE(SUM(l.consumo_m3),0)
        FROM lectura_medidor l
        JOIN medidor m ON m.id_medidor = l.id_medidor
        JOIN padron_suministro ps ON ps.id_suministro = m.id_suministro
        JOIN via v ON v.id_via = ps.id_via
        WHERE l.estado_validacion = 'VALIDADA'
          AND v.id_sector = ?
          AND DATE_FORMAT(l.fecha_lectura, '%Y-%m') = ?
    ");
    $stmtMed->execute([$idSector, $periodo]);
    $volMedido = (float)$stmtMed->fetchColumn();

    $perdida = $volIngresado - $volMedido;
    $perdidaPct = $volIngresado > 0 ? round(($perdida / $volIngresado) * 100, 2) : 0;

    return [
        'periodo' => $periodo,
        'id_sector' => $idSector,
        'volumen_ingresado_m3' => round($volIngresado, 2),
        'volumen_medido_m3' => round($volMedido, 2),
        'perdida_m3' => round($perdida, 2),
        'perdida_pct' => $perdidaPct,
        'estado' => $perdidaPct > 30 ? 'CRITICA' : ($perdidaPct > 15 ? 'ADVERTENCIA' : 'NORMAL'),
    ];
}

// Generar / actualizar registro de balance en tabla balance_sector
function generarBalanceSector(PDO $db, int $idSector, string $periodo): array {
    $b = calcularBalanceSector($db, $idSector, $periodo);
    $db->prepare("INSERT INTO balance_sector (periodo, id_sector, volumen_ingresado_m3, volumen_medido_m3, perdida_m3, perdida_pct, observacion, dato_simulado)
        VALUES (?, ?, ?, ?, ?, ?, 'Balance generado automáticamente', 0)
        ON DUPLICATE KEY UPDATE
            volumen_ingresado_m3 = VALUES(volumen_ingresado_m3),
            volumen_medido_m3 = VALUES(volumen_medido_m3),
            perdida_m3 = VALUES(perdida_m3),
            perdida_pct = VALUES(perdida_pct),
            observacion = 'Actualizado automáticamente',
            dato_simulado = 0")
        ->execute([
            $periodo, $idSector,
            $b['volumen_ingresado_m3'], $b['volumen_medido_m3'],
            $b['perdida_m3'], $b['perdida_pct'],
        ]);
    return $b;
}

// Decisión operativa basada en balance y alertas
function decisionOperativaSector(PDO $db, int $idSector, string $periodo): array {
    $b = calcularBalanceSector($db, $idSector, $periodo);
    $alertas = listarAlertasMedicion($db, 'PENDIENTE', $idSector);
    $decision = 'NINGUNA';
    $accion = 'Monitoreo normal';
    $prioridad = 'BAJA';

    if ($b['perdida_pct'] > 30 || count($alertas) > 0) {
        $decision = 'INTERVENCION';
        $accion = 'Desplegar cuadrilla para revisión de red y medidores en sector';
        $prioridad = 'ALTA';
    } elseif ($b['perdida_pct'] > 15) {
        $decision = 'MONITOR_REFORZADO';
        $accion = 'Lecturas semanales y verificación de consumo anómalo';
        $prioridad = 'MEDIA';
    }

    $db->prepare("INSERT INTO decision_operativa (periodo, id_sector, decision, accion, prioridad, perdida_pct, volumen_perdido_m3, generado_por, fecha_generacion)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE
            decision = VALUES(decision),
            accion = VALUES(accion),
            prioridad = VALUES(prioridad),
            perdida_pct = VALUES(perdida_pct),
            volumen_perdido_m3 = VALUES(volumen_perdido_m3),
            fecha_generacion = NOW()")
        ->execute([
            $periodo, $idSector, $decision, $accion, $prioridad,
            $b['perdida_pct'], $b['perdida_m3'], (int)($_SESSION['user_id'] ?? 0),
        ]);

    return [
        'sector' => $idSector,
        'periodo' => $periodo,
        'decision' => $decision,
        'accion' => $accion,
        'prioridad' => $prioridad,
        'perdida_pct' => $b['perdida_pct'],
        'alertas_pendientes' => count($alertas),
    ];
}

// ============================================================================
// ALCANCE POR SECTOR (RBAC de alcance)
// ============================================================================

// Obtener IDs de sector a los que el usuario puede acceder
// Agregar cláusula WHERE de alcance por sector a una consulta SQL
// Devuelve [$whereSql, $params] donde $whereSql puede ser '' o 'AND ...'
function alcanceSectorWhere(PDO $db, string $alias = ''): array {
    // El administrador ve todos los sectores. Sin sectores asignados = acceso total (compat).
    if (isAdminRole()) return ['', []];
    $ids = userSectorIds();
    if (empty($ids)) return ['', []];
    $pref = $alias !== '' ? $alias . '.' : '';
    $marcadores = implode(',', array_fill(0, count($ids), '?'));
    return ["AND {$pref}id_sector IN ({$marcadores})", $ids];
}

// Base URL
define('BASE_URL', '/sigra_integral');
?>
