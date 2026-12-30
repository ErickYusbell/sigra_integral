<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/odoo.php';
require_once __DIR__ . '/OdooClient.php';

function odoo_client(): OdooClient {
    return new OdooClient(odooConfig());
}

function odoo_enabled_ready(): array {
    $cfg = odooConfig();
    if (empty($cfg['enabled'])) return [false, 'Sincronización Odoo deshabilitada (ODOO_ENABLED=false en config/odoo.php).'];
    $c = new OdooClient($cfg);
    if (!$c->isConfigured()) return [false, 'Configuración Odoo incompleta.'];
    try { $c->authenticate(); return [true, 'Conexión Odoo OK (uid='.$c->authenticate().', bd='.$cfg['db'].').']; }
    catch (Throwable $e) { return [false, $e->getMessage()]; }
}

function odoo_map_set(string $entidad, string $idSigra, string $model, int $idOdoo, ?string $hash = null): void {
    $db = getDB();
    $sql = "INSERT INTO odoo_sync_map (entidad,id_sigra,odoo_model,id_odoo,hash_sigra,ultima_sync)
            VALUES (?,?,?,?,?,NOW())
            ON DUPLICATE KEY UPDATE odoo_model=VALUES(odoo_model), id_odoo=VALUES(id_odoo), hash_sigra=VALUES(hash_sigra), ultima_sync=NOW()";
    $db->prepare($sql)->execute([$entidad, $idSigra, $model, $idOdoo, $hash]);
}

function odoo_outbox_enqueue(string $entidad, string $idSigra, string $accion = 'UPSERT', $payload = null): void {
    $db = getDB();
    $st = $db->prepare("INSERT INTO odoo_sync_outbox (entidad,id_sigra,accion,payload_json) VALUES (?,?,?,?)");
    $st->execute([$entidad, $idSigra, $accion, $payload ? json_encode($payload, JSON_UNESCAPED_UNICODE) : null]);
}

// --- Sincronización SIGRA -> Odoo (solo visión) en el orden solicitado ---
function odoo_sync_camiones(OdooClient $c): array {
    $db = getDB(); $rows = $db->query("SELECT id_camion, placa, capacidad_litros, estado FROM camion")->fetchAll();
    $n=0; foreach ($rows as $r) {
        $vals = ['name' => $r['placa'], 'license_plate' => $r['placa']];
        $id = $c->upsertBySigra('fleet.vehicle', 'x_sigra_camion_id', $r['id_camion'], $vals);
        odoo_map_set('camion', (string)$r['id_camion'], 'fleet.vehicle', $id);
        $n++;
    } return ['camion'=>$n];
}
function odoo_sync_personal(OdooClient $c): array {
    $db = getDB(); $rows = $db->query("SELECT id_personal, dni, nombres, apellidos, telefono, cargo_habitual, estado FROM personal_campo")->fetchAll();
    $n=0; foreach ($rows as $r) {
        $vals = ['name' => trim($r['nombres'].' '.$r['apellidos']), 'work_phone' => $r['telefono'], 'x_sigra_dni' => $r['dni'], 'x_sigra_cargo' => $r['cargo_habitual'], 'active' => ($r['estado']==='ACTIVO')];
        $id = $c->upsertBySigra('hr.employee', 'x_sigra_personal_id', $r['id_personal'], $vals);
        odoo_map_set('personal_campo', (string)$r['id_personal'], 'hr.employee', $id);
        $n++;
    } return ['personal_campo'=>$n];
}
function odoo_sync_cuadrillas(OdooClient $c): array {
    $db = getDB(); $rows = $db->query("SELECT id_cuadrilla, nombre, id_camion_habitual, modalidad_registro, estado FROM cuadrilla")->fetchAll();
    $n=0; foreach ($rows as $r) {
        $vals = ['name' => $r['nombre'], 'x_sigra_modalidad' => $r['modalidad_registro'], 'active' => ($r['estado']==='ACTIVA')];
        $id = $c->upsertBySigra('maintenance.team', 'x_sigra_cuadrilla_id', $r['id_cuadrilla'], $vals);
        odoo_map_set('cuadrilla', (string)$r['id_cuadrilla'], 'maintenance.team', $id);
        $n++;
    } return ['cuadrilla'=>$n];
}
function odoo_sync_puntos_carga(OdooClient $c): array {
    $db = getDB(); $rows = $db->query("SELECT id_punto_carga, nombre, estado FROM punto_carga")->fetchAll();
    $n=0; foreach ($rows as $r) {
        $vals = ['name' => $r['nombre'], 'estado' => $r['estado']];
        $id = $c->upsertBySigra('sigra.punto.carga', 'x_sigra_id', $r['id_punto_carga'], $vals);
        odoo_map_set('punto_carga', (string)$r['id_punto_carga'], 'sigra.punto.carga', $id);
        $n++;
    } return ['punto_carga'=>$n];
}
function odoo_sync_sectores_vias(OdooClient $c): array {
    $db = getDB();
    $sectores = $db->query("SELECT id_sector, nombre_sector, estado FROM sector")->fetchAll();
    $ns=0; foreach ($sectores as $s) {
        $id = $c->upsertBySigra('sigra.sector', 'x_sigra_id', $s['id_sector'], ['name'=>$s['nombre_sector'], 'estado'=>$s['estado']]);
        odoo_map_set('sector', (string)$s['id_sector'], 'sigra.sector', $id); $ns++;
    }
    $vias = $db->query("SELECT id_via, id_sector, nombre_via, tipo_via, estado, prioridad FROM via")->fetchAll();
    $nv=0; foreach ($vias as $v) {
        $id = $c->upsertBySigra('sigra.via', 'x_sigra_id', $v['id_via'], ['name'=>$v['nombre_via'], 'x_sigra_sector_id'=>(string)$v['id_sector'], 'tipo_via'=>$v['tipo_via'], 'estado'=>$v['estado'], 'prioridad'=>$v['prioridad'] ?? 'NORMAL']);
        odoo_map_set('via', (string)$v['id_via'], 'sigra.via', $id); $nv++;
    }
    return ['sector'=>$ns,'via'=>$nv];
}
function odoo_sync_incidentes(OdooClient $c): array {
    $db = getDB();
    $has = $db->query("SHOW TABLES LIKE 'incidente'")->fetch();
    if (!$has) return ['incidente'=>0, 'nota'=>'tabla incidente no existe'];
    $rows = $db->query("SELECT id_incidente, id_camion, tipo, gravedad, fecha_hora, descripcion, estado FROM incidente")->fetchAll();
    $n=0; foreach ($rows as $r) {
        $vals = ['name' => 'INC-'.$r['id_incidente'].' '.$r['tipo'], 'description' => $r['descripcion'], 'x_sigra_tipo'=>$r['tipo'], 'x_sigra_gravedad'=>$r['gravedad'], 'x_sigra_estado'=>$r['estado']];
        $id = $c->upsertBySigra('maintenance.request', 'x_sigra_incidente_id', $r['id_incidente'], $vals);
        odoo_map_set('incidente', (string)$r['id_incidente'], 'maintenance.request', $id);
        $n++;
    } return ['incidente'=>$n];
}
function odoo_sync_operacion(OdooClient $c): array {
    $db = getDB(); $res=[];
    foreach ([['programacion','sigra.programacion','SELECT id_programacion, fecha_programacion, turno, tipo, estado FROM programacion','id_programacion'],
              ['viaje','sigra.viaje','SELECT id_viaje, id_programacion, hora_carga, volumen_cargado, hora_cierre, estado FROM viaje','id_viaje'],
              ['atencion_via','sigra.atencion.via','SELECT id_atencion, id_viaje, hora_inicio_real, hora_fin, volumen_entregado, estado FROM atencion_via','id_atencion']] as $e) {
        [$ent,$model,$sql,$pk] = $e;
        $has = $db->query("SHOW TABLES LIKE '".$ent."'")->fetch();
        if (!$has) { $res[$ent]='no existe'; continue; }
        $rows = $db->query($sql)->fetchAll(); $n=0;
        foreach ($rows as $r) {
            $vals = ['name' => strtoupper($ent).'-'.$r[$pk], 'x_sigra_estado' => $r['estado'] ?? null, 'x_sigra_data' => json_encode($r, JSON_UNESCAPED_UNICODE)];
            $id = $c->upsertBySigra($model, 'x_sigra_id', $r[$pk], $vals);
            odoo_map_set($ent, (string)$r[$pk], $model, $id); $n++;
        }
        $res[$ent]=$n;
    }
    return $res;
}

function odoo_sync_all(): array {
    [$ok,$msg] = odoo_enabled_ready();
    if (!$ok) return ['ok'=>false,'error'=>$msg];
    $c = odoo_client();
    $out = ['ok'=>true];
    $out += odoo_sync_camiones($c);
    $out += odoo_sync_personal($c);
    $out += odoo_sync_cuadrillas($c);
    $out += odoo_sync_puntos_carga($c);
    $out += odoo_sync_sectores_vias($c);
    $out += odoo_sync_incidentes($c);
    $out += odoo_sync_operacion($c);
    return $out;
}
?>
