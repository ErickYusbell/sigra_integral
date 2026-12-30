<?php
// Data mart SIGRA (sección 5.6): ETL nocturno hacia sigra_dw.
// El detalle operativo vive en sigra_db; el DW solo guarda hechos y dimensiones
// sin DNI, teléfonos, contactos ni texto libre.

function getDW(): PDO {
    static $dw = null;
    if ($dw === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=sigra_dw;charset=' . DB_CHARSET;
        $dw = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $dw;
}

function dwAsegurarTiempo(PDO $dw, string $fecha): int {
    $dt = DateTime::createFromFormat('Y-m-d', $fecha);
    if (!$dt || $dt->format('Y-m-d') !== $fecha) {
        return 0;
    }
    $id = (int)$dt->format('Ymd');
    $stmt = $dw->prepare("
        INSERT INTO dim_tiempo (id_tiempo, fecha, anio, mes, dia, dia_semana)
        VALUES (?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE fecha = VALUES(fecha), anio = VALUES(anio), mes = VALUES(mes),
                                dia = VALUES(dia), dia_semana = VALUES(dia_semana)
    ");
    $stmt->execute([
        $id,
        $fecha,
        (int)$dt->format('Y'),
        (int)$dt->format('n'),
        (int)$dt->format('j'),
        (int)$dt->format('N'),
    ]);
    return $id;
}

/**
 * Ejecuta el ETL completo. Idempotente: dimensiones y hechos se actualizan por clave.
 */
function dwEjecutarETL(PDO $db): array {
    $dw = getDW();
    $resumen = ['sectores' => 0, 'vias' => 0, 'camiones' => 0, 'cuadrillas' => 0, 'tipos' => 0, 'dias' => 0, 'atenciones' => 0, 'reclamos' => 0];

    // Dimensiones
    foreach ($db->query("SELECT id_sector, nombre_sector FROM sector") as $s) {
        $dw->prepare("INSERT INTO dim_sector (id_sector, nombre_sector) VALUES (?, ?)
                      ON DUPLICATE KEY UPDATE nombre_sector = VALUES(nombre_sector)")
           ->execute([(int)$s['id_sector'], $s['nombre_sector']]);
        $resumen['sectores']++;
    }
    foreach ($db->query("SELECT id_via, id_sector, nombre_via, tipo_via FROM via") as $v) {
        $dw->prepare("INSERT INTO dim_via (id_via, id_sector, nombre_via, tipo_via) VALUES (?, ?, ?, ?)
                      ON DUPLICATE KEY UPDATE id_sector = VALUES(id_sector), nombre_via = VALUES(nombre_via), tipo_via = VALUES(tipo_via)")
           ->execute([(int)$v['id_via'], (int)$v['id_sector'], $v['nombre_via'], $v['tipo_via']]);
        $resumen['vias']++;
    }
    foreach ($db->query("SELECT id_camion, placa, capacidad_litros FROM camion") as $c) {
        $dw->prepare("INSERT INTO dim_camion (id_camion, placa, capacidad_litros) VALUES (?, ?, ?)
                      ON DUPLICATE KEY UPDATE placa = VALUES(placa), capacidad_litros = VALUES(capacidad_litros)")
           ->execute([(int)$c['id_camion'], $c['placa'], $c['capacidad_litros']]);
        $resumen['camiones']++;
    }
    foreach ($db->query("SELECT id_cuadrilla, nombre FROM cuadrilla") as $c) {
        $dw->prepare("INSERT INTO dim_cuadrilla (id_cuadrilla, nombre) VALUES (?, ?)
                      ON DUPLICATE KEY UPDATE nombre = VALUES(nombre)")
           ->execute([(int)$c['id_cuadrilla'], $c['nombre']]);
        $resumen['cuadrillas']++;
    }
    foreach ($db->query("SELECT id_tipo, nombre FROM tipo_reclamo") as $t) {
        $dw->prepare("INSERT INTO dim_tipo_reclamo (id_tipo, nombre) VALUES (?, ?)
                      ON DUPLICATE KEY UPDATE nombre = VALUES(nombre)")
           ->execute([(int)$t['id_tipo'], $t['nombre']]);
        $resumen['tipos']++;
    }

    // Días presentes en los hechos
    $dias = [];
    foreach ($db->query("SELECT DISTINCT p.fecha_programacion FROM atencion_via a
                         JOIN viaje vj ON vj.id_viaje = a.id_viaje
                         JOIN programacion p ON p.id_programacion = vj.id_programacion") as $d) {
        $dias[$d['fecha_programacion']] = true;
    }
    foreach ($db->query("SELECT DISTINCT DATE(fecha_reclamo) AS fecha FROM reclamo") as $d) {
        $dias[$d['fecha']] = true;
    }
    foreach (array_keys($dias) as $fecha) {
        if ($fecha) {
            dwAsegurarTiempo($dw, $fecha);
            $resumen['dias']++;
        }
    }

    // Hecho: una fila por atención de vía
    $atenciones = $db->query("
        SELECT a.id_atencion, a.hora_inicio_real, a.hora_fin, a.volumen_entregado, a.estado,
               a.fuera_de_horario, a.motivo_parcial, pv.hora_programada,
               p.id_programacion, p.fecha_programacion, p.id_camion, p.id_cuadrilla, p.tipo,
               v.id_sector,
               pv.id_via
        FROM atencion_via a
        JOIN programacion_via pv ON pv.id_programacion_via = a.id_programacion_via
        JOIN viaje vj ON vj.id_viaje = a.id_viaje
        JOIN programacion p ON p.id_programacion = vj.id_programacion
        JOIN via v ON v.id_via = pv.id_via
    ")->fetchAll();

    $stmtFact = $dw->prepare("
        INSERT INTO fact_atencion_via
            (id_atencion, id_tiempo, id_sector, id_via, id_camion, id_cuadrilla, id_programacion,
             hora_programada, hora_inicio_real, minutos_de_retraso, volumen_entregado, estado,
             fuera_de_horario, es_extraordinaria)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            id_tiempo = VALUES(id_tiempo), id_sector = VALUES(id_sector), id_via = VALUES(id_via),
            id_camion = VALUES(id_camion), id_cuadrilla = VALUES(id_cuadrilla), id_programacion = VALUES(id_programacion),
            hora_programada = VALUES(hora_programada), hora_inicio_real = VALUES(hora_inicio_real),
            minutos_de_retraso = VALUES(minutos_de_retraso), volumen_entregado = VALUES(volumen_entregado),
            estado = VALUES(estado), fuera_de_horario = VALUES(fuera_de_horario),
            es_extraordinaria = VALUES(es_extraordinaria)
    ");

    foreach ($atenciones as $a) {
        $idTiempo = dwAsegurarTiempo($dw, $a['fecha_programacion']);
        $minutos = null;
        if ($a['hora_inicio_real']) {
            $programada = strtotime($a['fecha_programacion'] . ' ' . $a['hora_programada']);
            $minutos = (int)round((strtotime($a['hora_inicio_real']) - $programada) / 60);
        }
        $stmtFact->execute([
            (int)$a['id_atencion'],
            $idTiempo,
            (int)$a['id_sector'],
            (int)$a['id_via'],
            $a['id_camion'] !== null ? (int)$a['id_camion'] : null,
            $a['id_cuadrilla'] !== null ? (int)$a['id_cuadrilla'] : null,
            (int)$a['id_programacion'],
            $a['hora_programada'],
            $a['hora_inicio_real'],
            $minutos,
            (float)$a['volumen_entregado'],
            $a['estado'],
            (int)$a['fuera_de_horario'],
            $a['tipo'] === 'EXTRAORDINARIA' ? 1 : 0,
        ]);
        $resumen['atenciones']++;
    }

    // Hecho: reclamos
    $reclamos = $db->query("
        SELECT id_reclamo, id_via, id_tipo, estado, fecha_reclamo, fecha_cierre, id_reclamo_original
        FROM reclamo
    ")->fetchAll();
    $stmtReclamo = $dw->prepare("
        INSERT INTO fact_reclamo (id_reclamo, id_tiempo, id_via, id_tipo, estado, dias_de_respuesta, es_duplicado)
        VALUES (?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            id_tiempo = VALUES(id_tiempo), id_via = VALUES(id_via), id_tipo = VALUES(id_tipo),
            estado = VALUES(estado), dias_de_respuesta = VALUES(dias_de_respuesta), es_duplicado = VALUES(es_duplicado)
    ");
    foreach ($reclamos as $r) {
        $idTiempo = dwAsegurarTiempo($dw, substr($r['fecha_reclamo'], 0, 10));
        $diasRespuesta = null;
        if ($r['fecha_cierre']) {
            $diasRespuesta = (int)(new DateTime($r['fecha_reclamo']))->diff(new DateTime($r['fecha_cierre']))->format('%a');
        }
        $stmtReclamo->execute([
            (int)$r['id_reclamo'],
            $idTiempo,
            $r['id_via'] !== null ? (int)$r['id_via'] : null,
            $r['id_tipo'] !== null ? (int)$r['id_tipo'] : null,
            $r['estado'],
            $diasRespuesta,
            $r['id_reclamo_original'] !== null ? 1 : 0,
        ]);
        $resumen['reclamos']++;
    }

    $resumen['fecha_hora'] = date('Y-m-d H:i:s');
    return $resumen;
}
