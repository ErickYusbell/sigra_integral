<?php
// Catálogos y validación compartidos del módulo de programación por vía

function progCuadrillas(PDO $db): array {
    $cuadrillas = $db->query("
        SELECT c.id_cuadrilla, c.nombre, c.estado, c.id_camion_habitual, ca.placa, ca.capacidad_litros
        FROM cuadrilla c
        LEFT JOIN camion ca ON ca.id_camion = c.id_camion_habitual
        WHERE c.estado = 'ACTIVA'
        ORDER BY c.nombre
    ")->fetchAll();

    $stmt = $db->query("
        SELECT m.id_cuadrilla, m.id_personal, m.cargo, m.es_responsable, m.es_suplente,
               p.nombres, p.apellidos
        FROM cuadrilla_miembro m
        JOIN personal_campo p ON p.id_personal = m.id_personal
        WHERE p.estado = 'ACTIVO'
        ORDER BY m.es_responsable DESC, p.apellidos, p.nombres
    ");
    $miembros = [];
    foreach ($stmt as $m) {
        $miembros[(int)$m['id_cuadrilla']][] = $m;
    }

    foreach ($cuadrillas as &$c) {
        $c['miembros'] = $miembros[(int)$c['id_cuadrilla']] ?? [];
    }
    unset($c);

    return $cuadrillas;
}

function progVias(PDO $db): array {
    return $db->query("
        SELECT v.id_via, v.nombre_via, v.tipo_via, v.prioridad,
               s.id_sector, s.nombre_sector
        FROM via v
        JOIN sector s ON s.id_sector = v.id_sector
        WHERE v.estado = 'ACTIVO'
        ORDER BY s.nombre_sector, v.nombre_via
    ")->fetchAll();
}

function progCamiones(PDO $db): array {
    return $db->query("SELECT id_camion, placa, capacidad_litros, estado FROM camion ORDER BY placa")->fetchAll();
}

function progNombreVia(array $via): string {
    return $via['tipo_via'] . ' ' . $via['nombre_via'];
}

function progOpcionesVias(array $vias, int $seleccionada = 0): string {
    $html = '<option value="">Seleccione una vía</option>';
    $sectorActual = null;
    foreach ($vias as $v) {
        if ($v['nombre_sector'] !== $sectorActual) {
            if ($sectorActual !== null) {
                $html .= '</optgroup>';
            }
            $html .= '<optgroup label="' . sanitize($v['nombre_sector']) . '">';
            $sectorActual = $v['nombre_sector'];
        }
        $html .= '<option value="' . (int)$v['id_via'] . '"' . ((int)$v['id_via'] === $seleccionada ? ' selected' : '') . '>'
               . sanitize(progNombreVia($v)) . '</option>';
    }
    if ($sectorActual !== null) {
        $html .= '</optgroup>';
    }
    return $html;
}

/**
 * Valida y normaliza el formulario de programación.
 * Devuelve null si hay errores; los mensajes se acumulan en $errores.
 */
function progPreparar(PDO $db, array $post, array &$errores, int $excluirId = 0): ?array {
    $fecha = trim((string)($post['fecha_programacion'] ?? ''));
    $turno = $post['turno'] ?? '';
    $tipo = $post['tipo'] ?? 'REGULAR';
    $idCuadrilla = (int)($post['id_cuadrilla'] ?? 0);
    $idCamion = (int)($post['id_camion'] ?? 0);
    $idResponsable = (int)($post['id_responsable_registro'] ?? 0);
    $solicitante = trim((string)($post['solicitante'] ?? ''));
    $motivo = trim((string)($post['motivo'] ?? ''));
    $observacion = trim((string)($post['observacion'] ?? ''));

    $dt = DateTime::createFromFormat('Y-m-d', $fecha);
    if (!$dt || $dt->format('Y-m-d') !== $fecha) {
        $errores[] = 'La fecha de programación no es válida.';
    }
    if (!in_array($turno, ['MANANA', 'TARDE'], true)) {
        $errores[] = 'Seleccione un turno válido.';
    }
    if (!in_array($tipo, ['REGULAR', 'EXTRAORDINARIA'], true)) {
        $errores[] = 'El tipo de programación no es válido.';
    }
    if ($tipo === 'EXTRAORDINARIA' && $solicitante === '') {
        $errores[] = 'Indique el solicitante de la programación extraordinaria.';
    }

    if ($idCuadrilla > 0) {
        $stmt = $db->prepare("SELECT id_cuadrilla FROM cuadrilla WHERE id_cuadrilla = ? AND estado = 'ACTIVA'");
        $stmt->execute([$idCuadrilla]);
        if (!$stmt->fetchColumn()) {
            $errores[] = 'Seleccione una cuadrilla activa.';
            $idCuadrilla = 0;
        }
    } else {
        $errores[] = 'Seleccione una cuadrilla activa.';
    }

    if ($idCamion > 0) {
        $stmt = $db->prepare("SELECT placa, estado FROM camion WHERE id_camion = ?");
        $stmt->execute([$idCamion]);
        $camion = $stmt->fetch();
        if (!$camion) {
            $errores[] = 'Seleccione un camión registrado.';
            $idCamion = 0;
        } elseif ($camion['estado'] !== 'DISPONIBLE') {
            $errores[] = 'El camión ' . $camion['placa'] . ' no está disponible para programar (RN-28).';
        }
    } else {
        $errores[] = 'Seleccione un camión.';
    }

    if ($idResponsable === 0) {
        $errores[] = 'Seleccione el responsable de registro de la jornada (RN-22).';
    } elseif ($idCuadrilla > 0) {
        $stmt = $db->prepare("
            SELECT 1 FROM cuadrilla_miembro m
            JOIN personal_campo p ON p.id_personal = m.id_personal
            WHERE m.id_cuadrilla = ? AND m.id_personal = ? AND p.estado = 'ACTIVO'
        ");
        $stmt->execute([$idCuadrilla, $idResponsable]);
        if (!$stmt->fetchColumn()) {
            $errores[] = 'El responsable de registro debe pertenecer a la cuadrilla seleccionada (RN-22).';
        }
    }

    $viasPost = (array)($post['id_via'] ?? []);
    $horasPost = (array)($post['hora_programada'] ?? []);
    $vias = [];
    foreach ($viasPost as $i => $vid) {
        $vid = (int)$vid;
        $hora = trim((string)($horasPost[$i] ?? ''));
        if ($vid <= 0 && $hora === '') {
            continue;
        }
        if ($vid <= 0) {
            $errores[] = 'Hay una fila de vía sin seleccionar.';
            continue;
        }
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $hora)) {
            $errores[] = 'Indique una hora válida para cada vía.';
            continue;
        }
        if (isset($vias[$vid])) {
            $errores[] = 'Una vía está repetida en la misma programación.';
            continue;
        }
        $vias[$vid] = strlen($hora) === 5 ? $hora . ':00' : $hora;
    }
    if (!$vias) {
        $errores[] = 'Agregue al menos una vía a la programación.';
    } else {
        $marcadores = implode(',', array_fill(0, count($vias), '?'));
        $stmt = $db->prepare("SELECT COUNT(*) FROM via WHERE id_via IN ($marcadores) AND estado = 'ACTIVO'");
        $stmt->execute(array_keys($vias));
        if ((int)$stmt->fetchColumn() !== count($vias)) {
            $errores[] = 'Una o más vías no existen o están inactivas.';
        }
    }

    if (!$errores) {
        $cruce = validarProgramacion($db, $fecha, $turno, $idCuadrilla, $idCamion, array_keys($vias), $excluirId);
        if ($cruce) {
            $errores[] = $cruce;
        }
    }

    if ($errores) {
        return null;
    }

    return [
        'fecha' => $fecha,
        'turno' => $turno,
        'tipo' => $tipo,
        'idCuadrilla' => $idCuadrilla,
        'idCamion' => $idCamion,
        'idResponsable' => $idResponsable,
        'solicitante' => $solicitante !== '' ? $solicitante : null,
        'motivo' => $motivo !== '' ? $motivo : null,
        'observacion' => $observacion !== '' ? $observacion : null,
        'vias' => $vias,
    ];
}
