<?php
/**
 * Weberp sync - Direct DB sync SIGRA -> webERP (miempresa DB)
 *
 * Conecta a la base de datos de webERP (miempresa) y sincroniza las entidades
 * principales de SIGRA. Registra cada operacion en la tabla weberp_sync_log.
 *
 * Uso CLI:
 *   php includes/weberp/sync.php --sync
 *   php includes/weberp/sync.php --test-conn
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/weberp.php';

/**
 * Obtiene una conexion PDO a la base de datos de webERP (miempresa).
 */
function weberp_pdo(): PDO {
    $cfg = weberpConfig();
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $cfg['host'], $cfg['port'], $cfg['db']);
    return new PDO($dsn, $cfg['user'], $cfg['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

/**
 * Verifica que la conexion a webERP este disponible.
 * @return array [bool, string]
 */
function weberp_ready(): array {
    $cfg = weberpConfig();
    if (empty($cfg['enabled'])) {
        return [false, 'Sincronizacion webERP deshabilitada (WEBERP_ENABLED=false).'];
    }
    try {
        $pdo = weberp_pdo();
        $pdo->query('SELECT 1');
        return [true, 'Conexion webERP OK (BD=' . $cfg['db'] . ').'];
    } catch (Throwable $e) {
        return [false, 'Fallo conexion webERP: ' . $e->getMessage()];
    }
}

/**
 * Registra una operacion en weberp_sync_log (base sigra_integral_db).
 */
function weberp_log(string $entidad, string $idSigra, string $resultado, string $detalle): void {
    try {
        $db = getDB();
        $st = $db->prepare("INSERT INTO weberp_sync_log (direccion, entidad, id_sigra, resultado, detalle)
            VALUES ('SIGRA_A_WEBERP', ?, ?, ?, ?)");
        $st->execute([$entidad, $idSigra, $resultado, $detalle]);
    } catch (Throwable $e) {
        // No propagar errores de log
        error_log('weberp_log error: ' . $e->getMessage());
    }
}

/**
 * Mapea una fila de SIGRA a los campos de webERP para la entidad indicada.
 * Devuelve array con los campos a insertar/actualizar en la tabla de webERP.
 */
function weberp_map(string $entidad, array $row): array {
    switch ($entidad) {
        case 'ciudadano':
            return [
                'table' => 'debtorsmaster',
                'key_col' => 'debtorno',
                'key_val' => 'C' . str_pad($row['id_ciudadano'], 8, '0', STR_PAD_LEFT),
                'fields' => [
                    'debtorno' => 'C' . str_pad($row['id_ciudadano'], 8, '0', STR_PAD_LEFT),
                    'name' => trim($row['nombres'] ?? ''),
                    'address1' => trim($row['direccion'] ?? ''),
                    'address2' => '',
                    'address3' => '',
                    'address4' => '',
                    'address5' => '',
                    'address6' => '',
                    'currcode' => 'PEN',
                    'salestype' => '1',
                    'clientsince' => $row['fecha_registro'] ?? '1000-01-01 00:00:00',
                    'holdreason' => 0,
                    'paymentterms' => 'f',
                    'discount' => 0,
                    'pymtdiscount' => 0,
                    'lastpaid' => 0,
                    'lastpaiddate' => null,
                    'creditlimit' => 1000,
                    'invaddrbranch' => 0,
                    'discountcode' => '',
                    'ediinvoices' => 0,
                    'ediorders' => 0,
                    'edireference' => '',
                    'editransport' => 'email',
                    'ediaddress' => '',
                    'ediserveruser' => '',
                    'ediserverpwd' => '',
                    'taxref' => $row['dni'] ?? '',
                    'customerpoline' => 0,
                    'typeid' => 1,
                    'language_id' => 'en_GB.utf8',
                ],
                'insert_cols' => ['debtorno','name','address1','address2','address3','address4','address5','address6','currcode','salestype','clientsince','holdreason','paymentterms','discount','pymtdiscount','lastpaid','lastpaiddate','creditlimit','invaddrbranch','discountcode','ediinvoices','ediorders','edireference','editransport','ediaddress','ediserveruser','ediserverpwd','taxref','customerpoline','typeid','language_id'],
                'update_cols' => ['name','address1','address2','address3','address4','address5','address6','currcode','salestype','clientsince','holdreason','paymentterms','discount','pymtdiscount','lastpaid','lastpaiddate','creditlimit','invaddrbranch','discountcode','ediinvoices','ediorders','edireference','editransport','ediaddress','ediserveruser','ediserverpwd','taxref','customerpoline','typeid','language_id'],
            ];

        case 'personal_campo':
            $stockid = 'SIGRA_' . $row['id_personal'];
            $userid = strtolower(preg_replace('/\s+/', '', ($row['nombres'] ?? '') . ($row['apellidos'] ?? '')));
            return [
                'table' => 'employees',
                'key_col' => 'stockid',
                'key_val' => $stockid,
                'fields' => [
                    'surname' => trim($row['apellidos'] ?? ''),
                    'firstname' => trim($row['nombres'] ?? ''),
                    'stockid' => $stockid,
                    'manager' => 0,
                    'normalhours' => 40,
                    'userid' => $userid,
                    'email' => '',
                ],
                'insert_cols' => ['surname','firstname','stockid','manager','normalhours','userid','email'],
                'update_cols' => ['surname','firstname','stockid','manager','normalhours','userid','email'],
            ];

        case 'camion':
            $placa = trim($row['placa'] ?? '');
            return [
                'table' => 'fixedassets',
                'key_col' => 'serialno',
                'key_val' => $placa,
                'fields' => [
                    'serialno' => $placa,
                    'barcode' => $placa,
                    'assetlocation' => $row['estado'] ?? 'DISPONIBLE',
                    'cost' => (float)($row['capacidad_litros'] ?? 0),
                    'accumdepn' => 0,
                    'datepurchased' => date('Y-m-d'),
                    'disposalproceeds' => 0,
                    'assetcategoryid' => '',
                    'description' => 'Camion SIGRA ' . $placa,
                    'longdescription' => '',
                    'depntype' => 1,
                    'depnrate' => 0.1,
                    'disposaldate' => '1000-01-01',
                ],
                'insert_cols' => ['serialno','barcode','assetlocation','cost','accumdepn','datepurchased','disposalproceeds','assetcategoryid','description','longdescription','depntype','depnrate','disposaldate'],
                'update_cols' => ['barcode','assetlocation','cost','accumdepn','datepurchased','disposalproceeds','assetcategoryid','description','longdescription','depntype','depnrate','disposaldate'],
            ];

        default:
            return [];
    }
}

/**
 * Sincroniza un registro individual de SIGRA a webERP.
 * @return bool true si OK
 */
function weberp_sync_record(PDO $pdoSigra, PDO $pdoW, string $entidad, string $idSigra): bool {
    // 1. Leer registro de SIGRA
    $pkCol = [
        'ciudadano' => 'id_ciudadano',
        'personal_campo' => 'id_personal',
        'camion' => 'id_camion',
    ][$entidad] ?? 'id';

    $stmt = $pdoSigra->prepare("SELECT * FROM `$entidad` WHERE `$pkCol` = ?");
    $stmt->execute([$idSigra]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        weberp_log($entidad, $idSigra, 'ERROR', 'Registro no encontrado en SIGRA');
        return false;
    }

    // Normalizar id para el log
    $idLog = (string)$row[$pkCol];

    // Asegurar datos maestros en webERP (currencies, holdreasons, etc.)
    weberp_ensure_master_data($pdoW);

    // 2. Mapear
    $map = weberp_map($entidad, $row);
    if (empty($map)) {
        weberp_log($entidad, $idLog, 'ERROR', 'No hay mapeo definido para entidad ' . $entidad);
        return false;
    }

    $table = $map['table'];
    $keyCol = $map['key_col'];
    $keyVal = $map['key_val'];
    $fields = $map['fields'];
    $insertCols = $map['insert_cols'];
    $updateCols = $map['update_cols'];

    // 3. Verificar si existe en webERP
    $check = $pdoW->prepare("SELECT 1 FROM `$table` WHERE `$keyCol` = ? LIMIT 1");
    $check->execute([$keyVal]);
    $exists = (bool)$check->fetchColumn();

    try {
        if ($exists) {
            // UPDATE
            $set = implode(' = ?, ', $updateCols) . ' = ?';
            $sql = "UPDATE `$table` SET $set WHERE `$keyCol` = ?";
            $params = [];
            foreach ($updateCols as $c) {
                $params[] = $fields[$c];
            }
            $params[] = $keyVal;
            $st = $pdoW->prepare($sql);
            $ok = $st->execute($params);
            $detalle = "Actualizado $table $keyCol=$keyVal";
        } else {
            // INSERT
            $cols = implode(', ', array_map(fn($c) => "`$c`", $insertCols));
            $placeholders = implode(', ', array_fill(0, count($insertCols), '?'));
            $sql = "INSERT INTO `$table` ($cols) VALUES ($placeholders)";
            $params = [];
            foreach ($insertCols as $c) {
                $params[] = $fields[$c];
            }
            $st = $pdoW->prepare($sql);
            $ok = $st->execute($params);
            $detalle = "Insertado $table $keyCol=$keyVal";
        }
    } catch (Throwable $e) {
        $ok = false;
        $detalle = 'Excepcion SQL: ' . $e->getMessage();
    }

    $resultado = $ok ? 'OK' : 'ERROR';
    weberp_log($entidad, $idLog, $resultado, $detalle);

    return (bool)$ok;
}

/**
 * Sincroniza todas las entidades soportadas.
 */
function weberp_ensure_master_data(PDO $pdoW): void {
    $pdoW->exec("INSERT IGNORE INTO currencies (currency, currabrev, country, hundredsname, decimalplaces, rate, webcart) VALUES ('Soles','PEN','Peru','Centimos',2,1,0)");
    $pdoW->exec("INSERT IGNORE INTO holdreasons (reasoncode, reasondescription, dissallowinvoices) VALUES (0,'OK',0)");
    $pdoW->exec("INSERT IGNORE INTO paymentterms (termsindicator, terms, daysbeforedue, dayinfollowingmonth) VALUES ('f','30 dias',30,0)");
    $pdoW->exec("INSERT IGNORE INTO salestypes (typeabbrev, sales_type) VALUES ('1','Persona')");
    $cnt = (int)$pdoW->query("SELECT COUNT(*) FROM debtortype")->fetchColumn();
    if ($cnt === 0) {
        $pdoW->exec("INSERT INTO debtortype (typename) VALUES ('Persona')");
    }
}

function weberp_sync_all(): array {
    $pdoSigra = getDB();
    $pdoW = weberp_pdo();
    weberp_ensure_master_data($pdoW);
    $out = ['ok' => true];
    $entidades = ['ciudadano', 'personal_campo', 'camion'];

    foreach ($entidades as $ent) {
        $pkCol = [
            'ciudadano' => 'id_ciudadano',
            'personal_campo' => 'id_personal',
            'camion' => 'id_camion',
        ][$ent];
        $ids = $pdoSigra->query("SELECT `$pkCol` FROM `$ent`")->fetchAll(PDO::FETCH_COLUMN);
        $res = [];
        foreach ($ids as $id) {
            $ok = weberp_sync_record($pdoSigra, $pdoW, $ent, (string)$id);
            $res[] = ['id' => (string)$id, 'ok' => $ok];
        }
        $out[$ent] = $res;
    }
    return $out;
}

/* ------------------------------------------------------------------ CLI */
if (php_sapi_name() === 'cli') {
    $args = [];
    foreach ($argv as $i => $a) {
        if ($i === 0) continue;
        if (str_starts_with($a, '--')) {
            $key = substr($a, 2);
            $args[$key] = $argv[$i + 1] ?? true;
        }
    }

    if (isset($args['test-conn'])) {
        [$ok, $msg] = weberp_ready();
        echo ($ok ? 'OK' : 'FALLO') . ': ' . $msg . PHP_EOL;
        exit($ok ? 0 : 1);
    }

    if (isset($args['sync'])) {
        [$ok, $msg] = weberp_ready();
        if (!$ok) {
            echo "FALLO: $msg" . PHP_EOL;
            exit(1);
        }
        $res = weberp_sync_all();
        echo "Sincronizacion webERP finalizada." . PHP_EOL;
        echo json_encode($res, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL;
        $total = 0; $okc = 0;
        foreach ($res as $k => $v) {
            if (!is_array($v)) continue;
            foreach ($v as $r) {
                if (isset($r['ok'])) { $total++; if ($r['ok']) $okc++; }
            }
        }
        echo "Total: $total, OK: $okc, Error: " . ($total - $okc) . PHP_EOL;
        exit(0);
    }

    echo "Uso: php " . basename(__FILE__) . " [--test-conn | --sync]" . PHP_EOL;
    exit(0);
}