<?php
// Procesos del Sistema (sección 8 del spec) y reglas transversales de Fase 3.

function sistemaAuditar($tabla, $idRegistro, $accion, $antes = null, $despues = null) {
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
        // La auditoría del sistema nunca interrumpe la operación
    }
}

function sistemaRegistrarProceso(PDO $db, $clave, $detalle = null) {
    $sql = "INSERT INTO proceso_ejecucion (clave, fecha_hora, detalle) VALUES (?, NOW(), ?)
                          ON DUPLICATE KEY UPDATE fecha_hora = NOW(), detalle = VALUES(detalle)";
    $val = $detalle !== null ? mb_substr((string)$detalle, 0, 255) : null;
    for ($i = 0; $i < 2; $i++) {
        try {
            $conn = ($i === 0) ? $db : getDB();
            $stmt = $conn->prepare($sql);
            $stmt->execute([$clave, $val]);
            return;
        } catch (Throwable $e) {
            // reintento con conexion fresca; si falla 2da vez no bloquea la app
        }
    }
}

// RN-35: atenciones de jornadas anteriores que quedaron abiertas
function marcarSinCierreVencidas(PDO $db) {
    $stmt = $db->prepare("
        UPDATE atencion_via a
        JOIN viaje v ON v.id_viaje = a.id_viaje
        JOIN programacion p ON p.id_programacion = v.id_programacion
           SET a.estado = 'SIN_CIERRE'
         WHERE a.estado = 'EN_PROCESO' AND p.fecha_programacion < CURDATE()
    ");
    $stmt->execute();
    $marcadas = $stmt->rowCount();
    if ($marcadas > 0) {
        sistemaAuditar('atencion_via', 0, 'UPDATE', null, ['marcadas_sin_cierre' => $marcadas]);
    }
    return $marcadas;
}

// RN-33: borrar contacto del reclamo 30 dias después del cierre
function depurarContactosReclamos(PDO $db, $dias = null) {
    $dias = $dias === null ? (int)param('retencion_contacto_dias', 30) : (int)$dias;
    $dias = max(1, $dias);
    $limite = date('Y-m-d H:i:s', strtotime('-' . $dias . ' days'));
    $stmt = $db->prepare("
        UPDATE reclamo
           SET nombre_contacto = NULL, telefono_contacto = NULL, version = version + 1
         WHERE estado IN ('CERRADO','RECHAZADO')
           AND fecha_cierre IS NOT NULL
           AND fecha_cierre < ?
           AND (nombre_contacto IS NOT NULL OR telefono_contacto IS NOT NULL)
    ");
    $stmt->execute([$limite]);
    $total = $stmt->rowCount();
    if ($total > 0) {
        sistemaAuditar('reclamo', 0, 'UPDATE', null, ['contactos_depurados' => $total, 'dias_retencion' => $dias]);
    }
    return $total;
}

// RN-12/RF-22: autorización sanitaria vencida -> camión NO_APTO
function actualizarCamionesNoAptos(PDO $db) {
    $camiones = camionesSanitarios($db);
    $cambios = [];
    $stmt = $db->prepare("UPDATE camion SET estado = ? WHERE id_camion = ? AND estado = ?");
    foreach ($camiones as $c) {
        if ($c['vencimiento'] === null) {
            continue;
        }
        if ($c['vencida'] && $c['estado'] === 'DISPONIBLE') {
            $stmt->execute(['NO_APTO', $c['id_camion'], 'DISPONIBLE']);
            if ($stmt->rowCount() > 0) {
                $cambios[] = $c['placa'] . ' -> NO_APTO';
                sistemaAuditar('camion', $c['id_camion'], 'UPDATE', ['estado' => 'DISPONIBLE'], ['estado' => 'NO_APTO', 'motivo' => 'Autorización sanitaria vencida']);
            }
        } elseif (!$c['vencida'] && $c['estado'] === 'NO_APTO') {
            $stmt->execute(['DISPONIBLE', $c['id_camion'], 'NO_APTO']);
            if ($stmt->rowCount() > 0) {
                $cambios[] = $c['placa'] . ' -> DISPONIBLE';
                sistemaAuditar('camion', $c['id_camion'], 'UPDATE', ['estado' => 'NO_APTO'], ['estado' => 'DISPONIBLE', 'motivo' => 'Autorización sanitaria vigente']);
            }
        }
    }
    return $cambios;
}

/**
 * Situación sanitaria de la flota.
 * Devuelve [id_camion => datos] ordenado por placa.
 */
function camionesSanitarios(PDO $db) {
    $rows = $db->query("
        SELECT c.id_camion, c.placa, c.estado, c.capacidad_litros,
               (SELECT a.fecha_vencimiento FROM autorizacion_camion a
                 WHERE a.id_camion = c.id_camion
                 ORDER BY a.fecha_vencimiento DESC, a.id_autorizacion DESC LIMIT 1) AS vencimiento,
               (SELECT a.numero_resolucion FROM autorizacion_camion a
                 WHERE a.id_camion = c.id_camion
                 ORDER BY a.fecha_vencimiento DESC, a.id_autorizacion DESC LIMIT 1) AS resolucion,
               (SELECT l.fecha FROM registro_limpieza l
                 WHERE l.id_camion = c.id_camion
                 ORDER BY l.fecha DESC, l.id_limpieza DESC LIMIT 1) AS ultima_limpieza,
               (SELECT COUNT(*) FROM autorizacion_camion a WHERE a.id_camion = c.id_camion) AS total_autorizaciones,
               (SELECT COUNT(*) FROM registro_limpieza l WHERE l.id_camion = c.id_camion) AS total_limpiezas
        FROM camion c
        ORDER BY c.placa
    ")->fetchAll();

    $avisoDias = (int)param('aviso_vencimiento_sanitario_dias', 30);
    $limpiezaDias = (int)param('limpieza_cada_dias', 7);
    $hoy = new DateTime('today');
    $resultado = [];

    foreach ($rows as $r) {
        $vencimiento = $r['vencimiento'] ? new DateTime($r['vencimiento']) : null;
        $diasRestantes = $vencimiento ? (int)$hoy->diff($vencimiento)->format('%r%a') : null;
        $ultimaLimpieza = $r['ultima_limpieza'] ? new DateTime($r['ultima_limpieza']) : null;
        $diasLimpieza = $ultimaLimpieza ? (int)$ultimaLimpieza->diff($hoy)->format('%r%a') : null;

        $r['dias_restantes'] = $diasRestantes;
        $r['vencida'] = $diasRestantes !== null && $diasRestantes < 0;
        $r['por_vencer'] = $diasRestantes !== null && $diasRestantes >= 0 && $diasRestantes <= $avisoDias;
        $r['dias_limpieza'] = $diasLimpieza;
        $r['limpieza_vencida'] = $diasLimpieza === null || $diasLimpieza > $limpiezaDias;
        $resultado[(int)$r['id_camion']] = $r;
    }
    return $resultado;
}

// Alertas del panel (RF-09 / RN-19)
function sistemaAlertas(PDO $db) {
    try {
        $db->query('SELECT 1');
    } catch (Throwable $e) {
        $db = getDB();
    }
    try {
        return _sistemaAlertasInner($db);
    } catch (Throwable $e) {
        // Reintento unico con conexion fresca (MySQL se pudo haber caido: error 2006)
        try {
            $db = getDB();
            return _sistemaAlertasInner($db);
        } catch (Throwable $e2) {
            return [];
        }
    }
}

function _sistemaAlertasInner(PDO $db) {
    $alertas = [];
    $tolerancia = (int)param('tolerancia_puntualidad_min', 15);
    $duracionEsperada = (int)param('duracion_esperada_via_min', 60);
    $margen = (int)param('margen_silencio_min', 30);
    $avisoDias = (int)param('aviso_vencimiento_sanitario_dias', 30);
    $limpiezaDias = (int)param('limpieza_cada_dias', 7);
    $plazoReclamo = max(1, (int)param('plazo_atencion_reclamo_dias', 3));
    $limiteSilencio = date('Y-m-d H:i:s', time() - (($duracionEsperada + $margen) * 60));
    $limiteReclamo = date('Y-m-d H:i:s', strtotime('-' . $plazoReclamo . ' days'));

    // Posible incidente: vía EN_PROCESO abierta más allá de la duración esperada + margen (RN-19)
    $stmt = $db->prepare("
        SELECT a.id_atencion, a.hora_inicio_real, v.tipo_via, v.nombre_via, s.nombre_sector,
               p.id_programacion, ca.placa,
               TIMESTAMPDIFF(MINUTE, a.hora_inicio_real, NOW()) AS minutos
        FROM atencion_via a
        JOIN programacion_via pv ON pv.id_programacion_via = a.id_programacion_via
        JOIN via v ON v.id_via = pv.id_via
        JOIN sector s ON s.id_sector = v.id_sector
        JOIN programacion p ON p.id_programacion = pv.id_programacion
        LEFT JOIN camion ca ON ca.id_camion = p.id_camion
        WHERE a.estado = 'EN_PROCESO' AND a.hora_inicio_real < ?
        ORDER BY a.hora_inicio_real
        LIMIT 20
    ");
    $stmt->execute([$limiteSilencio]);
    $items = [];
    foreach ($stmt as $r) {
        $items[] = [
            'texto' => $r['tipo_via'] . ' ' . $r['nombre_via'] . ' (' . $r['nombre_sector'] . ') lleva ' . (int)$r['minutos'] . ' min abierta · camión ' . ($r['placa'] ?? 'N/D'),
            'url' => BASE_URL . '/modules/viajes/operar.php?id_programacion=' . (int)$r['id_programacion'],
        ];
    }
    if ($items) {
        $alertas[] = ['clave' => 'silencio', 'titulo' => 'Posible incidente (RN-19)', 'severidad' => 'danger', 'icono' => 'fa-tower-broadcast', 'items' => $items];
    }

    // Retrasos y vías parciales/sin cierre de hoy
    $stmt = $db->query("
        SELECT a.id_atencion, a.estado, a.fuera_de_horario, v.tipo_via, v.nombre_via, s.nombre_sector,
               p.id_programacion, pv.hora_programada
        FROM atencion_via a
        JOIN programacion_via pv ON pv.id_programacion_via = a.id_programacion_via
        JOIN via v ON v.id_via = pv.id_via
        JOIN sector s ON s.id_sector = v.id_sector
        JOIN programacion p ON p.id_programacion = pv.id_programacion
        JOIN (SELECT id_programacion_via, MAX(id_atencion) AS mid FROM atencion_via GROUP BY id_programacion_via) ult
          ON ult.mid = a.id_atencion
        WHERE p.fecha_programacion = CURDATE()
          AND (a.fuera_de_horario = 1 OR a.estado IN ('PARCIAL','SIN_CIERRE'))
        ORDER BY pv.hora_programada
        LIMIT 30
    ");
    $items = [];
    foreach ($stmt as $r) {
        $partes = [];
        if ((int)$r['fuera_de_horario'] === 1) { $partes[] = 'fuera de horario'; }
        if (in_array($r['estado'], ['PARCIAL', 'SIN_CIERRE'], true)) { $partes[] = strtolower($r['estado']); }
        $items[] = [
            'texto' => $r['tipo_via'] . ' ' . $r['nombre_via'] . ' (' . $r['nombre_sector'] . ') · ' . implode(' · ', $partes),
            'url' => BASE_URL . '/modules/viajes/operar.php?id_programacion=' . (int)$r['id_programacion'],
        ];
    }
    if ($items) {
        $alertas[] = ['clave' => 'retrasos', 'titulo' => 'Retrasos y vías parciales de hoy', 'severidad' => 'warning', 'icono' => 'fa-clock', 'items' => $items];
    }

    // Jornada publicada sin carga registrada a la hora prevista
    $stmt = $db->query("
        SELECT p.id_programacion, MIN(pv.hora_programada) AS primera, ca.placa, cu.nombre AS cuadrilla
        FROM programacion p
        JOIN programacion_via pv ON pv.id_programacion = p.id_programacion
        LEFT JOIN camion ca ON ca.id_camion = p.id_camion
        LEFT JOIN cuadrilla cu ON cu.id_cuadrilla = p.id_cuadrilla
        WHERE p.fecha_programacion = CURDATE() AND p.estado IN ('PUBLICADA','EN_EJECUCION')
          AND NOT EXISTS (SELECT 1 FROM viaje v WHERE v.id_programacion = p.id_programacion)
        GROUP BY p.id_programacion, ca.placa, cu.nombre
        HAVING primera < CURTIME()
        ORDER BY primera
        LIMIT 20
    ");
    $items = [];
    foreach ($stmt as $r) {
        $items[] = [
            'texto' => 'Jornada #' . (int)$r['id_programacion'] . ' (' . ($r['cuadrilla'] ?? 'sin cuadrilla') . ' · ' . ($r['placa'] ?? 'sin camión') . ') sin carga desde las ' . substr($r['primera'], 0, 5),
            'url' => BASE_URL . '/modules/viajes/operar.php?id_programacion=' . (int)$r['id_programacion'],
        ];
    }
    if ($items) {
        $alertas[] = ['clave' => 'sin_carga', 'titulo' => 'Jornadas sin carga registrada', 'severidad' => 'danger', 'icono' => 'fa-gas-pump', 'items' => $items];
    }

    // Vencimientos sanitarios y de limpieza
    $items = [];
    foreach (camionesSanitarios($db) as $c) {
        if ($c['vencimiento'] === null) {
            $items[] = ['texto' => 'Camión ' . $c['placa'] . ' sin autorización sanitaria registrada', 'url' => BASE_URL . '/modules/camiones/sanitario.php'];
            continue;
        }
        if ($c['vencida']) {
            $items[] = ['texto' => 'Camión ' . $c['placa'] . ': autorización sanitaria vencida el ' . formatDate($c['vencimiento']), 'url' => BASE_URL . '/modules/camiones/sanitario.php'];
        } elseif ($c['por_vencer']) {
            $items[] = ['texto' => 'Camión ' . $c['placa'] . ': autorización vence en ' . (int)$c['dias_restantes'] . ' día(s)', 'url' => BASE_URL . '/modules/camiones/sanitario.php'];
        }
        if ($c['limpieza_vencida'] && $c['estado'] !== 'MANTENIMIENTO') {
            $texto = $c['ultima_limpieza'] === null
                ? 'Camión ' . $c['placa'] . ': sin limpieza registrada'
                : 'Camión ' . $c['placa'] . ': última limpieza hace ' . (int)$c['dias_limpieza'] . ' dias (máx. ' . $limpiezaDias . ')';
            $items[] = ['texto' => $texto, 'url' => BASE_URL . '/modules/camiones/sanitario.php'];
        }
    }
    if ($items) {
        $alertas[] = ['clave' => 'sanitario', 'titulo' => 'Vencimientos sanitarios y limpieza', 'severidad' => 'warning', 'icono' => 'fa-shield-heart', 'items' => $items];
    }

    // Reclamos vencidos
    $stmt = $db->prepare("
        SELECT r.id_reclamo, r.fecha_reclamo, r.estado, v.tipo_via, v.nombre_via, s.nombre_sector
        FROM reclamo r
        JOIN via v ON v.id_via = r.id_via
        JOIN sector s ON s.id_sector = v.id_sector
        WHERE r.estado IN ('PENDIENTE','EN_PROCESO') AND r.id_reclamo_original IS NULL
          AND r.fecha_reclamo < ?
        ORDER BY r.fecha_reclamo
        LIMIT 20
    ");
    $stmt->execute([$limiteReclamo]);
    $items = [];
    foreach ($stmt as $r) {
        $items[] = [
            'texto' => 'Reclamo #' . (int)$r['id_reclamo'] . ' · ' . $r['tipo_via'] . ' ' . $r['nombre_via'] . ' (' . $r['nombre_sector'] . ') · ' . $r['estado'],
            'url' => BASE_URL . '/modules/reclamos/editar.php?id=' . (int)$r['id_reclamo'],
        ];
    }
    if ($items) {
        $alertas[] = ['clave' => 'reclamos', 'titulo' => 'Reclamos fuera de plazo', 'severidad' => 'danger', 'icono' => 'fa-circle-exclamation', 'items' => $items];
    }

    // Incidentes abiertos
    $stmt = $db->query("
        SELECT i.id_incidente, i.tipo, i.gravedad, i.fecha_hora, ca.placa
        FROM incidente i
        JOIN camion ca ON ca.id_camion = i.id_camion
        WHERE i.estado <> 'CERRADO'
        ORDER BY i.fecha_hora DESC
        LIMIT 20
    ");
    $items = [];
    foreach ($stmt as $r) {
        $items[] = [
            'texto' => 'Incidente #' . (int)$r['id_incidente'] . ' · ' . $r['tipo'] . ' (' . $r['gravedad'] . ') · ' . $r['placa'] . ' · ' . formatDateTime($r['fecha_hora']),
            'url' => BASE_URL . '/modules/incidentes/index.php',
        ];
    }
    if ($items) {
        $alertas[] = ['clave' => 'incidentes', 'titulo' => 'Incidentes abiertos', 'severidad' => 'danger', 'icono' => 'fa-car-burst', 'items' => $items];
    }

    return $alertas;
}

// Procesos diarios (se ejecutan una vez al día, al primer acceso al panel)
function sistemaProcesosDiarios(PDO $db) {
    try {
        $db->query('SELECT 1');
    } catch (Throwable $e) {
        $db = getDB();
    }
    try {
        return _sistemaProcesosDiariosInner($db);
    } catch (Throwable $e) {
        try { $db = getDB(); return _sistemaProcesosDiariosInner($db); } catch (Throwable $e2) { return null; }
    }
}

function _sistemaProcesosDiariosInner(PDO $db) {
    $hoy = date('Y-m-d');
    $stmt = $db->prepare("SELECT DATE(fecha_hora) FROM proceso_ejecucion WHERE clave = 'diario'");
    $stmt->execute();
    $ultima = $stmt->fetchColumn();
    if ($ultima === $hoy) {
        return null;
    }

    if ($ultima === false) {
        sistemaRegistrarProceso($db, 'diario', 'Primera ejecución');
    }

    $sinCierre = marcarSinCierreVencidas($db);
    $camiones = actualizarCamionesNoAptos($db);
    $contactos = depurarContactosReclamos($db);

    $etl = 0;
    try {
        require_once __DIR__ . '/dw.php';
        $etlResumen = dwEjecutarETL($db);
        $etl = (int)$etlResumen['atenciones'];
    } catch (Throwable $e) {
        // El data mart no bloquea los procesos operativos
    }

    $resumen = [
        'sin_cierre' => $sinCierre,
        'camiones' => count($camiones),
        'contactos' => $contactos,
        'etl_atenciones' => $etl,
    ];
    sistemaRegistrarProceso($db, 'diario', json_encode($resumen, JSON_UNESCAPED_UNICODE));
    return $resumen;
}

/**
 * RF-15: genera las programaciones de la semana desde la plantilla.
 * Devuelve ['creadas'=>[], 'omitidas'=>[], 'errores'=>[]].
 */
function generarProgramacionesPlantilla(PDO $db, $idUsuario, $fechaInicio, $semanas = 1) {
    $resultado = ['creadas' => [], 'omitidas' => [], 'errores' => []];
    $inicio = DateTime::createFromFormat('Y-m-d', (string)$fechaInicio);
    if (!$inicio || $inicio->format('Y-m-d') !== $fechaInicio) {
        $resultado['errores'][] = 'La fecha de inicio no es válida.';
        return $resultado;
    }
    $semanas = max(1, min(4, (int)$semanas));

    $plantilla = $db->query("
        SELECT p.*, v.tipo_via, v.nombre_via, s.nombre_sector,
               c.nombre AS cuadrilla_nombre, c.id_camion_habitual, ca.placa, ca.estado AS camion_estado
        FROM plantilla_via p
        JOIN via v ON v.id_via = p.id_via
        JOIN sector s ON s.id_sector = v.id_sector
        LEFT JOIN cuadrilla c ON c.id_cuadrilla = p.id_cuadrilla
        LEFT JOIN camion ca ON ca.id_camion = c.id_camion_habitual
        WHERE p.activo = 1 AND v.estado = 'ACTIVO'
        ORDER BY p.dia_semana, FIELD(p.turno, 'MANANA', 'TARDE'), p.hora
    ")->fetchAll();

    if (!$plantilla) {
        $resultado['errores'][] = 'La plantilla semanal está vacía.';
        return $resultado;
    }

    $porDia = [];
    foreach ($plantilla as $fila) {
        $porDia[(int)$fila['dia_semana']][] = $fila;
    }

    $calendario = [];
    foreach ($db->query("SELECT fecha, hay_reparto, motivo FROM calendario_operacion") as $c) {
        $calendario[$c['fecha']] = $c;
    }

    $maxHoras = (int)param('jornada_maxima_horas', 8);

    $stmtExistente = $db->prepare("
        SELECT COUNT(*) FROM programacion
        WHERE fecha_programacion = ? AND turno = ? AND estado <> 'CANCELADA'
          AND (id_cuadrilla = ? OR id_camion = ?)
    ");
    $stmtViaOcupada = $db->prepare("
        SELECT COUNT(*) FROM programacion_via pv
        JOIN programacion p ON p.id_programacion = pv.id_programacion
        WHERE p.fecha_programacion = ? AND p.turno = ?
          AND p.estado NOT IN ('CANCELADA','CERRADA') AND pv.id_via = ?
    ");
    $stmtResponsable = $db->prepare("
        SELECT m.id_personal FROM cuadrilla_miembro m
        JOIN personal_campo pc ON pc.id_personal = m.id_personal
        WHERE m.id_cuadrilla = ? AND m.es_responsable = 1 AND pc.estado = 'ACTIVO'
        LIMIT 1
    ");
    $stmtProg = $db->prepare("
        INSERT INTO programacion
            (id_usuario, fecha_programacion, turno, tipo, estado, id_cuadrilla, id_camion,
             id_responsable_registro, motivo, observacion, version)
        VALUES (?, ?, ?, 'REGULAR', 'BORRADOR', ?, ?, ?, 'Generada desde plantilla semanal', NULL, 1)
    ");
    $stmtVia = $db->prepare("INSERT INTO programacion_via (id_programacion, id_via, orden, hora_programada) VALUES (?, ?, ?, ?)");

    for ($semana = 0; $semana < $semanas; $semana++) {
        for ($dia = 0; $dia < 7; $dia++) {
            $fecha = (clone $inicio)->modify('+' . ($semana * 7 + $dia) . ' days');
            $fechaTxt = $fecha->format('Y-m-d');
            $diaIso = (int)$fecha->format('N');

            if (isset($calendario[$fechaTxt]) && (int)$calendario[$fechaTxt]['hay_reparto'] === 0) {
                $resultado['omitidas'][] = $fechaTxt . ': sin reparto (' . ($calendario[$fechaTxt]['motivo'] ?: 'calendario') . ')';
                continue;
            }
            $filas = $porDia[$diaIso] ?? [];
            if (!$filas) {
                continue;
            }

            $grupos = [];
            foreach ($filas as $fila) {
                if (!$fila['id_cuadrilla']) {
                    $resultado['errores'][] = $fechaTxt . ': ' . $fila['tipo_via'] . ' ' . $fila['nombre_via'] . ' no tiene cuadrilla en la plantilla.';
                    continue;
                }
                $grupos[$fila['turno'] . '|' . (int)$fila['id_cuadrilla']][] = $fila;
            }

            foreach ($grupos as $clave => $vias) {
                [$turno, $idCuadrilla] = explode('|', (string)$clave);
                $primera = $vias[0];
                $etiqueta = $fechaTxt . ' ' . shiftLabel($turno) . ' / ' . $primera['cuadrilla_nombre'];

                if (!$primera['id_camion_habitual']) {
                    $resultado['omitidas'][] = $etiqueta . ': la cuadrilla no tiene camión habitual.';
                    continue;
                }
                if ($primera['camion_estado'] !== 'DISPONIBLE') {
                    $resultado['omitidas'][] = $etiqueta . ': camión ' . $primera['placa'] . ' no disponible (RN-28).';
                    continue;
                }
                $stmtResponsable->execute([(int)$idCuadrilla]);
                $idResponsable = (int)$stmtResponsable->fetchColumn();
                if (!$idResponsable) {
                    $resultado['omitidas'][] = $etiqueta . ': cuadrilla sin responsable de registro activo (RN-22).';
                    continue;
                }
                $stmtExistente->execute([$fechaTxt, $turno, (int)$idCuadrilla, (int)$primera['id_camion_habitual']]);
                if ((int)$stmtExistente->fetchColumn() > 0) {
                    $resultado['omitidas'][] = $etiqueta . ': ya existe una programación para esa fecha y turno.';
                    continue;
                }

                $horas = [];
                $viasLibres = [];
                foreach ($vias as $v) {
                    $stmtViaOcupada->execute([$fechaTxt, $turno, (int)$v['id_via']]);
                    if ((int)$stmtViaOcupada->fetchColumn() > 0) {
                        $resultado['omitidas'][] = $etiqueta . ': ' . $v['tipo_via'] . ' ' . $v['nombre_via'] . ' ya está programada (RN-02).';
                        continue;
                    }
                    $viasLibres[] = $v;
                    $horas[] = $v['hora'];
                }
                if (!$viasLibres) {
                    continue;
                }
                $minHora = min($horas);
                $maxHora = max($horas);
                $spanHoras = (strtotime($maxHora) - strtotime($minHora)) / 3600;
                if ($spanHoras > $maxHoras) {
                    $resultado['errores'][] = $etiqueta . ': la jornada supera ' . $maxHoras . ' h (RN-21/jornada máxima).';
                    continue;
                }

                try {
                    $db->beginTransaction();
                    $stmtProg->execute([
                        (int)$idUsuario,
                        $fechaTxt,
                        $turno,
                        (int)$idCuadrilla,
                        (int)$primera['id_camion_habitual'],
                        $idResponsable,
                    ]);
                    $idProg = (int)$db->lastInsertId();
                    $orden = 0;
                    foreach ($viasLibres as $v) {
                        $stmtVia->execute([$idProg, (int)$v['id_via'], ++$orden, $v['hora']]);
                    }
                    $db->commit();
                    sistemaAuditar('programacion', $idProg, 'INSERT', null, [
                        'origen' => 'plantilla_semanal',
                        'fecha' => $fechaTxt,
                        'turno' => $turno,
                        'cuadrilla' => (int)$idCuadrilla,
                        'vias' => count($viasLibres),
                    ]);
                    $resultado['creadas'][] = 'Programación #' . $idProg . ' · ' . $etiqueta . ' · ' . count($viasLibres) . ' vía(s)';
                } catch (Throwable $e) {
                    if ($db->inTransaction()) {
                        $db->rollBack();
                    }
                    $resultado['errores'][] = $etiqueta . ': ' . $e->getMessage();
                }
            }
        }
    }

    return $resultado;
}

// RN-28/RN-29: reasignación de camión y cuadrilla en una programación viva
function sistemaReasignarProgramacion(PDO $db, int $idProg, int $idCamion, ?int $idCuadrilla, int $idUsuario): ?string {
    $stmt = $db->prepare("SELECT * FROM programacion WHERE id_programacion = ?");
    $stmt->execute([$idProg]);
    $prog = $stmt->fetch();
    if (!$prog) {
        return 'Programación no encontrada.';
    }
    if (!in_array($prog['estado'], ['PUBLICADA', 'EN_EJECUCION'], true)) {
        return 'Solo se puede reasignar una programación publicada o en ejecución (RN-29).';
    }

    $stmt = $db->prepare("SELECT * FROM camion WHERE id_camion = ?");
    $stmt->execute([$idCamion]);
    $camion = $stmt->fetch();
    if (!$camion) {
        return 'El camión seleccionado no existe.';
    }
    if ((int)$idCamion !== (int)$prog['id_camion'] && $camion['estado'] !== 'DISPONIBLE') {
        return 'El camión ' . $camion['placa'] . ' no está disponible (RN-28).';
    }

    $idCuadrilla = $idCuadrilla ?: (int)$prog['id_cuadrilla'];
    $responsable = null;
    if ($idCuadrilla) {
        $stmtResp = $db->prepare("
            SELECT m.id_personal FROM cuadrilla_miembro m
            JOIN cuadrilla c ON c.id_cuadrilla = m.id_cuadrilla
            JOIN personal_campo pc ON pc.id_personal = m.id_personal
            WHERE m.id_cuadrilla = ? AND m.es_responsable = 1 AND pc.estado = 'ACTIVO' AND c.estado = 'ACTIVA'
            LIMIT 1
        ");
        $stmtResp->execute([$idCuadrilla]);
        $responsable = (int)$stmtResp->fetchColumn();
        if (!$responsable) {
            return 'La cuadrilla no tiene responsable de registro activo (RN-22).';
        }
    }

    $error = validarProgramacion($db, $prog['fecha_programacion'], $prog['turno'], $idCuadrilla, $idCamion, [], $idProg);
    if ($error !== null) {
        return $error;
    }

    $stmt = $db->prepare("UPDATE programacion SET id_camion = ?, id_cuadrilla = ?, id_responsable_registro = ?, version = version + 1 WHERE id_programacion = ?");
    $stmt->execute([$idCamion, $idCuadrilla ?: null, $responsable, $idProg]);
    sistemaAuditar('programacion', $idProg, 'UPDATE',
        ['id_camion' => (int)$prog['id_camion'], 'id_cuadrilla' => $prog['id_cuadrilla']],
        ['id_camion' => $idCamion, 'id_cuadrilla' => $idCuadrilla ?: null, 'motivo' => 'reasignación por incidente', 'usuario' => $idUsuario]);
    return null;
}

// Protocolo de incidente: la vía en curso queda PARCIAL con motivo AVERIA
function sistemaCerrarAtencionesPorIncidente(PDO $db, int $idProg, string $motivo = 'AVERIA'): int {
    $motivo = in_array($motivo, ['SIN_AGUA', 'AVERIA', 'OTRO'], true) ? $motivo : 'AVERIA';
    $stmt = $db->prepare("
        UPDATE atencion_via a
        JOIN viaje v ON v.id_viaje = a.id_viaje
           SET a.estado = 'PARCIAL', a.motivo_parcial = ?, a.hora_fin = COALESCE(a.hora_fin, NOW())
         WHERE v.id_programacion = ? AND v.estado = 'EN_CURSO' AND a.estado = 'EN_PROCESO'
    ");
    $stmt->execute([$motivo, $idProg]);
    $total = $stmt->rowCount();
    if ($total > 0) {
        sistemaAuditar('atencion_via', 0, 'UPDATE', null, ['programacion' => $idProg, 'estado' => 'PARCIAL', 'motivo' => $motivo, 'atenciones' => $total]);
    }
    return $total;
}

// Cambio manual del estado operativo del camión por incidente (RN-20)
function sistemaCambiarEstadoCamion(PDO $db, int $idCamion, string $estado): ?string {
    if (!in_array($estado, ['DISPONIBLE', 'MANTENIMIENTO'], true)) {
        return 'Estado de camión no permitido.';
    }
    $stmt = $db->prepare("SELECT estado, placa FROM camion WHERE id_camion = ?");
    $stmt->execute([$idCamion]);
    $camion = $stmt->fetch();
    if (!$camion) {
        return 'El camión no existe.';
    }
    if ($camion['estado'] === $estado) {
        return null;
    }
    $db->prepare("UPDATE camion SET estado = ? WHERE id_camion = ?")->execute([$estado, $idCamion]);
    sistemaAuditar('camion', $idCamion, 'UPDATE', ['estado' => $camion['estado']], ['estado' => $estado, 'motivo' => 'incidente']);
    return null;
}
