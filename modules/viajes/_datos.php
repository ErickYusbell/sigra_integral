<?php
// Utilidades del ciclo de carga y atención por vía

function viajeCampoIds(PDO $db, ?int $idPersonal): array {
    if (!$idPersonal) {
        return [];
    }
    $stmt = $db->prepare("SELECT DISTINCT id_cuadrilla FROM cuadrilla_miembro WHERE id_personal = ?");
    $stmt->execute([$idPersonal]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function viajeRolEscribe(): bool {
    return in_array($_SESSION['user_role'] ?? '', ['Operador', 'Campo'], true);
}

/**
 * null = sin restricción (Administrador/Operador).
 * Array de cuadrillas = alcance del usuario Campo (solo sus jornadas).
 */
function viajeAlcance(PDO $db): ?array {
    if (($_SESSION['user_role'] ?? '') !== 'Campo') {
        return null;
    }
    return viajeCampoIds($db, (int)($_SESSION['id_personal'] ?? 0));
}

function viajeAlcanceValida(?array $alcance, array $prog): bool {
    return $alcance === null || in_array((int)$prog['id_cuadrilla'], $alcance, true);
}

function viajeAbierto(PDO $db, int $idProg): ?array {
    $stmt = $db->prepare("SELECT * FROM viaje WHERE id_programacion = ? AND estado = 'EN_CURSO' ORDER BY id_viaje DESC LIMIT 1");
    $stmt->execute([$idProg]);
    return $stmt->fetch() ?: null;
}

/**
 * Devuelve las vías programadas y la última atención de cada una.
 */
function viajeViasConAtencion(PDO $db, int $idProg): array {
    $stmt = $db->prepare("
        SELECT pv.id_programacion_via, pv.orden, pv.hora_programada,
               v.id_via, v.nombre_via, v.tipo_via, v.prioridad, s.nombre_sector
        FROM programacion_via pv
        JOIN via v ON v.id_via = pv.id_via
        JOIN sector s ON s.id_sector = v.id_sector
        WHERE pv.id_programacion = ?
        ORDER BY pv.orden
    ");
    $stmt->execute([$idProg]);
    $vias = $stmt->fetchAll();

    $atenciones = [];
    if ($vias) {
        $marcadores = implode(',', array_fill(0, count($vias), '?'));
        $params = array_map(fn($v) => (int)$v['id_programacion_via'], $vias);
        $stmt = $db->prepare("
            SELECT a.*, vj.volumen_cargado, vj.estado AS viaje_estado
            FROM atencion_via a
            JOIN viaje vj ON vj.id_viaje = a.id_viaje
            WHERE a.id_programacion_via IN ($marcadores)
            ORDER BY a.id_atencion DESC
        ");
        $stmt->execute($params);
        foreach ($stmt as $a) {
            $pvId = (int)$a['id_programacion_via'];
            if (!isset($atenciones[$pvId])) {
                $atenciones[$pvId] = $a;
            }
        }
    }

    return [$vias, $atenciones];
}

function viajeEntregado(PDO $db, int $idViaje): float {
    $stmt = $db->prepare("SELECT COALESCE(SUM(volumen_entregado), 0) FROM atencion_via WHERE id_viaje = ?");
    $stmt->execute([$idViaje]);
    return (float)$stmt->fetchColumn();
}

function viajeCargado(PDO $db, int $idViaje): float {
    $stmt = $db->prepare("SELECT COALESCE(volumen_cargado, 0) FROM viaje WHERE id_viaje = ?");
    $stmt->execute([$idViaje]);
    return (float)$stmt->fetchColumn();
}

/**
 * Estado operativo de una vía dentro de la jornada, a partir de su última atención.
 */
function viajeEstadoVia(?array $atencion): string {
    if (!$atencion) {
        return 'PENDIENTE';
    }
    return $atencion['estado'];
}

function viajePuedeIniciar(?array $atencion): bool {
    return $atencion === null || in_array($atencion['estado'], ['PARCIAL', 'SIN_CIERRE'], true);
}

/**
 * Programa la jornada como EN_EJECUCION cuando se registra la primera carga.
 */
function viajeActivarProgramacion(PDO $db, int $idProg): void {
    $stmt = $db->prepare("UPDATE programacion SET estado = 'EN_EJECUCION' WHERE id_programacion = ? AND estado = 'PUBLICADA'");
    $stmt->execute([$idProg]);
}

function viajeCapacidadCamion(PDO $db, int $idCamion): float {
    $stmt = $db->prepare("SELECT capacidad_litros FROM camion WHERE id_camion = ?");
    $stmt->execute([$idCamion]);
    return (float)$stmt->fetchColumn();
}
