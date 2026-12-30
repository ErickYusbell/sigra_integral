<?php
// Mapa de vías (RF-16). Los trazos son propios (via.geometria en GeoJSON);
// el fondo externo es opcional: si falla, la lista y los trazos siguen funcionando (RNF-13).

function mapaGeometriaValida($texto): ?array {
    if (!is_string($texto) || trim($texto) === '') {
        return null;
    }
    $geo = json_decode($texto, true);
    if (!is_array($geo) || !isset($geo['type'])) {
        return null;
    }
    if ($geo['type'] !== 'LineString' || !isset($geo['coordinates']) || !is_array($geo['coordinates'])) {
        return null;
    }
    $puntos = [];
    foreach ($geo['coordinates'] as $p) {
        if (!is_array($p) || count($p) < 2 || !is_numeric($p[0]) || !is_numeric($p[1])) {
            return null;
        }
        $lng = (float)$p[0];
        $lat = (float)$p[1];
        if ($lng < -81 || $lng > -68 || $lat < -19 || $lat > 0) {
            return null;
        }
        $puntos[] = [round($lng, 6), round($lat, 6)];
    }
    return count($puntos) >= 2 ? ['type' => 'LineString', 'coordinates' => $puntos] : null;
}

/**
 * Estado de cada vía para una fecha, según la programación y la última atención.
 * Devuelve filas con geometria ya decodificada.
 */
function mapaViasEstado(PDO $db, string $fecha): array {
    $vias = $db->query("
        SELECT v.id_via, v.nombre_via, v.tipo_via, v.prioridad, v.geometria,
               s.id_sector, s.nombre_sector
        FROM via v
        JOIN sector s ON s.id_sector = v.id_sector
        WHERE v.estado = 'ACTIVO'
        ORDER BY s.nombre_sector, v.nombre_via
    ")->fetchAll();

    $stmt = $db->prepare("
        SELECT pv.id_via, pv.id_programacion_via, pv.hora_programada,
               p.id_programacion, p.turno, p.estado AS prog_estado,
               a.estado AS atencion_estado, a.hora_inicio_real, a.hora_fin
        FROM programacion_via pv
        JOIN programacion p ON p.id_programacion = pv.id_programacion
        LEFT JOIN atencion_via a ON a.id_atencion = (
            SELECT MAX(x.id_atencion) FROM atencion_via x WHERE x.id_programacion_via = pv.id_programacion_via
        )
        WHERE p.fecha_programacion = ? AND p.estado IN ('PUBLICADA','EN_EJECUCION','CERRADA')
        ORDER BY pv.hora_programada
    ");
    $stmt->execute([$fecha]);

    $porVia = [];
    foreach ($stmt as $r) {
        $porVia[(int)$r['id_via']][] = $r;
    }

    $prioridad = ['EN_PROCESO' => 5, 'PARCIAL' => 4, 'SIN_CIERRE' => 3, 'PENDIENTE' => 2, 'COMPLETA' => 1];
    $resultado = [];

    foreach ($vias as $v) {
        $estado = 'NO_PROGRAMADA';
        $idProg = null;
        $idPv = null;
        $hora = null;
        $turno = null;
        $mejor = 0;

        foreach ($porVia[(int)$v['id_via']] ?? [] as $r) {
            $est = $r['atencion_estado'] ?: 'PENDIENTE';
            $peso = $prioridad[$est] ?? 0;
            if ($peso > $mejor) {
                $mejor = $peso;
                $estado = $est;
                $idProg = (int)$r['id_programacion'];
                $idPv = (int)$r['id_programacion_via'];
                $hora = $r['hora_programada'];
                $turno = $r['turno'];
            }
        }

        $geometria = mapaGeometriaValida($v['geometria']);
        $resultado[] = [
            'id_via' => (int)$v['id_via'],
            'nombre_via' => $v['nombre_via'],
            'tipo_via' => $v['tipo_via'],
            'prioridad' => $v['prioridad'],
            'id_sector' => (int)$v['id_sector'],
            'nombre_sector' => $v['nombre_sector'],
            'geometria' => $geometria,
            'estado' => $estado,
            'color' => mapaColorEstado($estado),
            'id_programacion' => $idProg,
            'id_programacion_via' => $idPv,
            'hora_programada' => $hora,
            'turno' => $turno,
        ];
    }

    return $resultado;
}

function mapaColorEstado(string $estado): string {
    switch ($estado) {
        case 'EN_PROCESO': return '#1f5b66';
        case 'COMPLETA': return '#2f6244';
        case 'PARCIAL': return '#b9852a';
        case 'SIN_CIERRE': return '#99322b';
        case 'PENDIENTE': return '#4a5d6b';
        default: return '#8c8a80';
    }
}

function mapaEtiquetaEstado(string $estado): string {
    $etiquetas = [
        'EN_PROCESO' => 'Atendiendo ahora',
        'COMPLETA' => 'Atendida',
        'PARCIAL' => 'Parcial',
        'SIN_CIERRE' => 'Sin cierre',
        'PENDIENTE' => 'Programada',
        'NO_PROGRAMADA' => 'No programada hoy',
    ];
    return $etiquetas[$estado] ?? $estado;
}

function mapaBadgeEstado(string $estado): string {
    $clases = [
        'EN_PROCESO' => 'bg-blue-100 text-blue-700',
        'COMPLETA' => 'bg-green-100 text-green-700',
        'PARCIAL' => 'bg-amber-100 text-amber-700',
        'SIN_CIERRE' => 'bg-red-100 text-red-700',
        'PENDIENTE' => 'bg-purple-100 text-purple-700',
        'NO_PROGRAMADA' => 'bg-gray-100 text-gray-500',
    ];
    return $clases[$estado] ?? 'bg-gray-100 text-gray-600';
}

/**
 * Red vial del mapa desde el catalogo calle_mapa (cargado desde OpenStreetMap).
 * Devuelve una FeatureCollection con el sector/barrio de cada calle.
 */
function mapaCallesRed(PDO $db): array {
    $filas = $db->query("
        SELECT cm.nombre, cm.etiqueta, cm.tipo_via, cm.highway, cm.id_sector, cm.origen_sector, cm.geometria,
               s.nombre_sector
        FROM calle_mapa cm
        LEFT JOIN sector s ON s.id_sector = cm.id_sector
        ORDER BY cm.id_calle
    ")->fetchAll();

    $features = [];
    foreach ($filas as $f) {
        $geometria = json_decode((string)$f['geometria'], true);
        if (!is_array($geometria)
            || !in_array($geometria['type'] ?? '', ['LineString', 'MultiLineString'], true)) {
            continue;
        }
        $features[] = [
            'type' => 'Feature',
            'properties' => [
                'name' => $f['nombre'],
                'etiqueta' => $f['etiqueta'],
                'tipo' => $f['tipo_via'],
                'highway' => $f['highway'],
                'sector_id' => $f['id_sector'] === null ? null : (int)$f['id_sector'],
                'sector' => $f['nombre_sector'],
                'origen' => $f['origen_sector'],
            ],
            'geometry' => $geometria,
        ];
    }

    return ['type' => 'FeatureCollection', 'features' => $features];
}

/** Version del catalogo para invalidar cache del navegador. */
function mapaCallesVersion(PDO $db): int {
    try {
        $marca = $db->query("SELECT MAX(actualizado_en) FROM calle_mapa")->fetchColumn();
    } catch (PDOException $e) {
        return 0;
    }
    return $marca ? (int)strtotime((string)$marca) : 0;
}
