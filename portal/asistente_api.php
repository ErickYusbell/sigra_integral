<?php
/**
 * Asistente del portal: responde preguntas del ciudadano con datos reales de SIGRA.
 * Sin servicios externos: interpreta la pregunta y consulta la base de datos.
 *
 * Entrada: q (texto libre)
 * Salida:  JSON { ok, respuesta, sugerencias[], datos{} }
 */

// Amortiguar la salida: si algún archivo incluido emite un BOM o espacio
// antes de tiempo, el JSON no debe salir con basura delante.
ob_start();

require_once __DIR__ . '/../includes/functions.php';

while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

// ---------------------------------------------------------------- utilidades

function asistenteNormalizar(string $s): string
{
    $s = mb_strtolower(trim($s), 'UTF-8');
    $s = strtr($s, [
        'á' => 'a', 'á' => 'a', 'á' => 'a', 'á' => 'a',
        'é' => 'e', 'é' => 'e', 'é' => 'e', 'é' => 'e',
        'í' => 'i', 'í' => 'i', 'í' => 'i', 'í' => 'i',
        'ó' => 'o', 'ó' => 'o', 'ó' => 'o', 'ó' => 'o',
        'ú' => 'u', 'ú' => 'u', 'ü' => 'u', 'ú' => 'u',
        'ñ' => 'n', 'c' => 'c',
    ]);
    $s = preg_replace('/[^a-z0-9ñ ]+/', ' ', $s);
    return trim(preg_replace('/\s+/', ' ', $s));
}

/**
 * Palabras vacías: artículos y tipos de vía (no distinguen una calle de otra).
 */
function asistenteTokens(string $s): array
{
    $vacias = [
        'jr', 'jiron', 'av', 'avenida', 'calle', 'pasaje', 'psje', 'prolongacion',
        'prol', 'ca', 'de', 'del', 'la', 'el', 'los', 'las', 'y', 'en', 'por', 'para',
        'que', 'cual', 'cuando', 'como', 'donde', 'esta', 'hay', 'mi', 'su', 'un', 'una',
    ];
    $tokens = explode(' ', asistenteNormalizar($s));
    return array_values(array_filter(
        $tokens,
        fn($t) => $t !== '' && mb_strlen($t) >= 2 && !in_array($t, $vacias, true)
    ));
}

/**
 * Busca la vía (calle) mencionada en la pregunta. Devuelve null si no hay coincidencia clara.
 */
function asistenteBuscarVia(PDO $db, array $tokensPregunta): ?array
{
    if (!$tokensPregunta) {
        return null;
    }

    $vias = $db->query(
        "SELECT v.id_via, v.id_sector, v.tipo_via, v.nombre_via, v.estado, s.nombre_sector
           FROM via v
           JOIN sector s ON s.id_sector = v.id_sector"
    )->fetchAll();

    $alias = [];
    foreach ($db->query("SELECT id_via, alias FROM via_alias")->fetchAll() as $a) {
        $alias[(int)$a['id_via']][] = $a['alias'];
    }

    $mejor = null;
    $mejorPuntaje = 0;

    foreach ($vias as $v) {
        $candidatos = array_merge([$v['nombre_via']], $alias[(int)$v['id_via']] ?? []);
        foreach ($candidatos as $nombre) {
            $tokensCalle = asistenteTokens((string)$nombre);
            if (!$tokensCalle) {
                continue;
            }
            $coincidencias = 0;
            foreach ($tokensCalle as $tc) {
                foreach ($tokensPregunta as $tp) {
                    if ($tc === $tp || (mb_strlen($tc) >= 4 && str_contains($tp, $tc))) {
                        $coincidencias++;
                        break;
                    }
                }
            }
            // Puntaje: más tokens coincidentes manda; desempata la calle más larga
            $puntaje = $coincidencias * 100 + count($tokensCalle);
            if ($coincidencias > 0 && $puntaje > $mejorPuntaje) {
                $mejorPuntaje = $puntaje;
                $mejor = $v;
                $mejor['coincidencias'] = $coincidencias;
                $mejor['tokens_calle'] = count($tokensCalle);
            }
        }
    }

    // Exigir que coincida la mayor parte del nombre para no confundir calles parecidas
    if ($mejor && $mejor['coincidencias'] < $mejor['tokens_calle'] && $mejor['coincidencias'] < 2) {
        return null;
    }
    return $mejor;
}

/**
 * Busca el sector mencionado en la pregunta.
 */
function asistenteBuscarSector(PDO $db, array $tokensPregunta): ?array
{
    if (!$tokensPregunta) {
        return null;
    }
    $mejor = null;
    $mejorPuntaje = 0;
    foreach ($db->query("SELECT id_sector, nombre_sector, estado FROM sector")->fetchAll() as $s) {
        $tokensSector = asistenteTokens((string)$s['nombre_sector']);
        if (!$tokensSector) {
            continue;
        }
        $coincidencias = 0;
        foreach ($tokensSector as $ts) {
            foreach ($tokensPregunta as $tp) {
                if ($ts === $tp) {
                    $coincidencias++;
                    break;
                }
            }
        }
        $puntaje = $coincidencias * 100 + count($tokensSector);
        if ($coincidencias > 0 && $puntaje > $mejorPuntaje) {
            $mejorPuntaje = $puntaje;
            $mejor = $s;
        }
    }
    return $mejor;
}

// ---------------------------------------------------------------- consultas

function asistenteCorteSector(PDO $db, int $idSector): ?array
{
    $st = $db->prepare(
        "SELECT c.estado, c.tipo, c.motivo, c.fecha_inicio, c.fecha_fin_estimada, c.activa_cisterna,
                i.nombre AS infraestructura
           FROM corte_servicio c
           JOIN corte_sector cs ON cs.id_corte = c.id_corte
           LEFT JOIN infraestructura i ON i.id_infraestructura = c.id_infraestructura
          WHERE cs.id_sector = ?
            AND c.estado IN ('PROGRAMADO','ACTIVO')
          ORDER BY (c.estado = 'ACTIVO') DESC, c.fecha_inicio ASC
          LIMIT 1"
    );
    $st->execute([$idSector]);
    return $st->fetch() ?: null;
}

function asistenteProximasCisternas(PDO $db, int $idSector, ?int $idVia = null, int $limite = 3): array
{
    $sql = "SELECT p.fecha_programacion, p.turno, pv.hora_programada,
                   v.nombre_via, v.tipo_via, s.nombre_sector,
                   (SELECT a.estado FROM atencion_via a
                     WHERE a.id_programacion_via = pv.id_programacion_via
                     ORDER BY a.id_atencion DESC LIMIT 1) AS estado_atencion,
                   (SELECT a.volumen_entregado FROM atencion_via a
                     WHERE a.id_programacion_via = pv.id_programacion_via
                     ORDER BY a.id_atencion DESC LIMIT 1) AS volumen
              FROM programacion_via pv
              JOIN programacion p ON p.id_programacion = pv.id_programacion
              JOIN via v ON v.id_via = pv.id_via
              JOIN sector s ON s.id_sector = v.id_sector
             WHERE p.fecha_programacion >= CURDATE()
               AND p.estado IN ('PUBLICADA','EN_EJECUCION')
               AND v.id_sector = ?";
    $params = [$idSector];
    if ($idVia !== null) {
        $sql .= " AND pv.id_via = ?";
        $params[] = $idVia;
    }
    $sql .= " ORDER BY p.fecha_programacion, FIELD(p.turno,'MANANA','TARDE'), pv.hora_programada LIMIT " . max(1, $limite);

    $st = $db->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

function asistenteHorarios(PDO $db, int $idSector): array
{
    $st = $db->prepare(
        "SELECT nombre, dias, hora_inicio, hora_fin
           FROM zona_abastecimiento
          WHERE id_sector = ? AND estado = 'ACTIVO'
          ORDER BY nombre"
    );
    $st->execute([$idSector]);
    return $st->fetchAll();
}

function asistenteUltimaEntrega(PDO $db, int $idVia): ?array
{
    $st = $db->prepare(
        "SELECT p.fecha_programacion, a.estado, a.hora_inicio_real, a.volumen_entregado, a.motivo_parcial
           FROM atencion_via a
           JOIN programacion_via pv ON pv.id_programacion_via = a.id_programacion_via
           JOIN programacion p ON p.id_programacion = pv.id_programacion
          WHERE pv.id_via = ?
          ORDER BY p.fecha_programacion DESC, a.id_atencion DESC
          LIMIT 1"
    );
    $st->execute([$idVia]);
    return $st->fetch() ?: null;
}

// ---------------------------------------------------------------- respuesta

function asistenteTextoEstado(?array $corte): string
{
    if (!$corte) {
        return "No hay cortes registrados para ese sector. El servicio está operando normal.";
    }
    $estado = $corte['estado'] === 'ACTIVO' ? 'CORTE ACTIVO' : 'CORTE PROGRAMADO';
    $txt = "$estado ({$corte['tipo']}): {$corte['motivo']}.";
    if (!empty($corte['fecha_inicio'])) {
        $txt .= " Inició: " . formatDateTime($corte['fecha_inicio']) . ".";
    }
    if (!empty($corte['fecha_fin_estimada'])) {
        $txt .= " Fin estimado: " . formatDateTime($corte['fecha_fin_estimada']) . ".";
    }
    if (!empty($corte['activa_cisterna'])) {
        $txt .= " Se activó el reparto por cisterna.";
    }
    if (!empty($corte['infraestructura'])) {
        $txt .= " Infraestructura afectada: {$corte['infraestructura']}.";
    }
    return $txt;
}

function asistenteResponder(PDO $db, string $pregunta): array
{
    $qn = asistenteNormalizar($pregunta);
    $tokens = asistenteTokens($pregunta);

    $pideCisterna = (bool)preg_match('/cisterna|camion|pipa|tanque|reparto|entrega/', $qn);
    $pideHorario  = (bool)preg_match('/\bhorarios?\b|\bturnos?\b|\bde que hora\b|\ba que hora\b/', $qn);
    $pideAviso    = (bool)preg_match('/aviso|comunicado|noticia|informan/', $qn);
    $pideEstado   = (bool)preg_match('/corte|cortad|sin agua|hay agua|habilitad|servicio|normal|funciona|abastec|agua/', $qn);

    $via = asistenteBuscarVia($db, $tokens);
    $sector = null;
    if ($via) {
        $sector = ['id_sector' => (int)$via['id_sector'], 'nombre_sector' => $via['nombre_sector']];
    } else {
        $sector = asistenteBuscarSector($db, $tokens);
    }

    $sugerencias = [
        '¿Está habilitada la Jr. Puno?',
        '¿Cuándo llega la cisterna a mi calle?',
        '¿Qué horario tiene mi sector?',
        '¿Hay algún aviso hoy?',
    ];

    // Sin calle ni sector identificados
    if (!$sector) {
        if ($pideEstado && !$via) {
            // Resumen general de la ciudad
            $activos = $db->query(
                "SELECT c.estado, c.tipo, c.motivo, s.nombre_sector
                   FROM corte_servicio c
                   LEFT JOIN corte_sector cs ON cs.id_corte = c.id_corte
                   LEFT JOIN sector s ON s.id_sector = cs.id_sector
                  WHERE c.estado IN ('PROGRAMADO','ACTIVO')
                  ORDER BY (c.estado = 'ACTIVO') DESC, c.fecha_inicio"
            )->fetchAll();

            if (!$activos) {
                return [
                    'ok' => true,
                    'respuesta' => "Ahora mismo no hay cortes registrados en la ciudad de Pampas. "
                        . "Si quieres el detalle de tu calle, dime el nombre (por ejemplo: «¿está habilitada la Jr. Puno?»).",
                    'sugerencias' => $sugerencias,
                    'datos' => ['cortes' => []],
                ];
            }

            $lineas = [];
            foreach ($activos as $a) {
                $lineas[] = "• {$a['nombre_sector']}: {$a['estado']} ({$a['tipo']}) — {$a['motivo']}";
            }
            return [
                'ok' => true,
                'respuesta' => "Hay cortes registrados:\n" . implode("\n", $lineas)
                    . "\n\nDime el nombre de tu calle para darte el detalle exacto.",
                'sugerencias' => $sugerencias,
                'datos' => ['cortes' => $activos],
            ];
        }

        // Avisos generales (no requieren nombrar una calle)
        if ($pideAviso) {
            $avisosGenerales = avisosVigentes($db, null, 4);
            if (!$avisosGenerales) {
                return [
                    'ok' => true,
                    'respuesta' => 'No hay avisos vigentes en este momento.',
                    'sugerencias' => $sugerencias,
                    'datos' => ['avisos' => []],
                ];
            }
            $lineas = [];
            foreach ($avisosGenerales as $a) {
                $alcance = !empty($a['nombre_sector']) ? " ({$a['nombre_sector']})" : '';
                $lineas[] = '• ' . mb_substr(trim((string)$a['texto']), 0, 180) . $alcance;
            }
            return [
                'ok' => true,
                'respuesta' => "Avisos vigentes:\n" . implode("\n", $lineas),
                'sugerencias' => $sugerencias,
                'datos' => ['avisos' => $avisosGenerales],
            ];
        }

        return [
            'ok' => true,
            'respuesta' => "Puedo consultarte por tu calle o tu sector: si el servicio está habilitado, "
                . "si hay corte, cuándo pasa la cisterna y qué horario tiene tu zona. "
                . "Dime el nombre de la calle o del sector.",
            'sugerencias' => $sugerencias,
            'datos' => [],
        ];
    }

    $idSector = (int)$sector['id_sector'];
    $nombreSector = $sector['nombre_sector'];

    $corte = asistenteCorteSector($db, $idSector);
    $cisternas = asistenteProximasCisternas($db, $idSector, $via ? (int)$via['id_via'] : null);
    $horarios = asistenteHorarios($db, $idSector);
    $avisos = avisosVigentes($db, $idSector, 2);

    $partes = [];
    $referencia = $via
        ? nombreViaCompleto($via) . " (sector {$nombreSector})"
        : "el sector {$nombreSector}";

    // 1) ¿Está habilitada la vía?
    if ($via) {
        if ($via['estado'] === 'ACTIVO') {
            $partes[] = "Sí, {$referencia} está habilitada en el servicio de agua.";
        } else {
            $partes[] = "Ojo: {$referencia} figura como NO habilitada en el registro del servicio.";
        }
    }

    // 2) Estado del servicio
    if ($pideEstado || $pideCisterna || !$via) {
        $partes[] = asistenteTextoEstado($corte);
    }

    // 3) Cisterna
    if ($pideCisterna) {
        if (!$cisternas) {
            $partes[] = "No hay repartos de cisterna programados para " . ($via ? 'esta calle' : 'este sector') . ".";
        } else {
            $lineas = [];
            foreach ($cisternas as $c) {
                $linea = '• ' . formatDate($c['fecha_programacion']) . ', turno ' . strtolower(shiftLabel($c['turno']));
                if (!empty($c['hora_programada'])) {
                    $linea .= ' desde las ' . substr((string)$c['hora_programada'], 0, 5);
                }
                if ($via) {
                    $linea .= ' — ' . ($c['estado_atencion'] ? 'estado: ' . $c['estado_atencion'] : 'programado');
                    if (!empty($c['volumen'])) {
                        $linea .= ' (' . rtrim(rtrim(number_format((float)$c['volumen'], 2, '.', ''), '0'), '.') . ' m³ entregados)';
                    }
                }
                $lineas[] = $linea;
            }
            $partes[] = "Próximo reparto por cisterna:\n" . implode("\n", $lineas);
        }

        if ($via) {
            $ultima = asistenteUltimaEntrega($db, (int)$via['id_via']);
            if ($ultima) {
                $partes[] = "Última entrega registrada: " . formatDate($ultima['fecha_programacion'])
                    . " (" . strtolower($ultima['estado']) . ").";
            }
        }
    }

    // 4) Horario
    if ($pideHorario) {
        if (!$horarios) {
            $partes[] = "No hay horario referencial configurado para este sector.";
        } else {
            $lineas = [];
            foreach ($horarios as $h) {
                $lineas[] = "• {$h['nombre']}: " . ($h['dias'] ?: 'frecuencia no indicada')
                    . ($h['hora_inicio'] && $h['hora_fin']
                        ? ' de ' . substr($h['hora_inicio'], 0, 5) . ' a ' . substr($h['hora_fin'], 0, 5)
                        : '');
            }
            $partes[] = "Horario referencial del sector:\n" . implode("\n", $lineas);
        }
        $partes[] = "Los horarios son referenciales y no implican cobro por consumo.";
    }

    // 5) Avisos
    if ($pideAviso) {
        if (!$avisos) {
            $partes[] = "No hay avisos vigentes para este sector.";
        } else {
            $lineas = [];
            foreach ($avisos as $a) {
                $lineas[] = '• ' . mb_substr(trim((string)$a['texto']), 0, 160);
            }
            $partes[] = "Avisos vigentes:\n" . implode("\n", $lineas);
        }
    }

    // Si no pidió nada concreto, dar un resumen útil
    if (!$pideEstado && !$pideCisterna && !$pideHorario && !$pideAviso) {
        $partes[] = "Puedo darte el estado del servicio, el horario del sector o los repartos de cisterna.";
    }

    return [
        'ok' => true,
        'respuesta' => implode("\n\n", $partes),
        'sugerencias' => $sugerencias,
        'datos' => [
            'via' => $via ? [
                'nombre' => nombreViaCompleto($via),
                'sector' => $nombreSector,
                'habilitada' => $via['estado'] === 'ACTIVO',
            ] : null,
            'corte' => $corte,
            'cisternas' => $cisternas,
            'horarios' => $horarios,
            'avisos' => $avisos,
        ],
    ];
}

// ---------------------------------------------------------------- ejecución

try {
    $db = getDB();

    $pregunta = trim((string)($_POST['q'] ?? $_GET['q'] ?? ''));
    if (mb_strlen($pregunta) < 3) {
        echo json_encode([
            'ok' => false,
            'respuesta' => 'Escribe tu pregunta, por ejemplo: «¿está habilitada la Jr. Puno?»',
            'sugerencias' => ['¿Está habilitada la Jr. Puno?', '¿Cuándo llega la cisterna?'],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (mb_strlen($pregunta) > 300) {
        $pregunta = mb_substr($pregunta, 0, 300);
    }

    // Límite por IP (misma tabla y mecanismo que el resto del portal)
    if (!portalPermitir($db, 'ASISTENTE', 20, 60)) {
        echo json_encode([
            'ok' => false,
            'respuesta' => 'Demasiadas consultas seguidas. Espera un minuto y vuelve a intentar.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode(asistenteResponder($db, $pregunta), JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    echo json_encode([
        'ok' => false,
        'respuesta' => 'No pude consultar la información en este momento. Intenta otra vez en un rato.',
    ], JSON_UNESCAPED_UNICODE);
}
