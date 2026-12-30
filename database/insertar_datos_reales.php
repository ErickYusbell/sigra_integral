<?php
/**
 * Inserción de datos de referencia para SIGRA Integral - Pampas (casco urbano).
 * Idempotente: verifica existencia antes de insertar.
 * Campos con dato_simulado = 1 son datos de demostración hasta contar con información real de MPT.
 */
require_once 'C:\xampp\htdocs\sigra_integral\includes\functions.php';
$db = getDB();

function existe($db, $tabla, $columna, $valor) {
    $st = $db->prepare("SELECT COUNT(*) FROM $tabla WHERE $columna = ?");
    $st->execute([$valor]);
    return (int)$st->fetchColumn() > 0;
}

$contador = ['sectores'=>0,'vias'=>0,'infra'=>0,'umbrales'=>0,'ciudadanos'=>0,'conexiones'=>0,'suministros'=>0,'medidores'=>0];

// SECTORES (casco urbano Pampas)
$sectores = [
    ['nombre'=>'Centro', 'descripcion'=>'Casco histórico y zona céntrica'],
    ['nombre'=>'San Francisco', 'descripcion'=>'Zona residencial norte'],
    ['nombre'=>'Santa Cruz', 'descripcion'=>'Zona residencial sur'],
    ['nombre'=>'Las Mercedes', 'descripcion'=>'Zona residencial este'],
    ['nombre'=>'El Porvenir', 'descripcion'=>'Zona nueva expansión'],
    ['nombre'=>'Buenos Aires', 'descripcion'=>'Zona comercial y residencial'],
    ['nombre'=>'San Isidro', 'descripcion'=>'Zona periférica oeste'],
    ['nombre'=>'Miraflores', 'descripcion'=>'Zona residencial sureste'],
];
foreach ($sectores as $s) {
    if (!existe($db, 'sector', 'nombre_sector', $s['nombre'])) {
        $db->prepare("INSERT INTO sector (nombre_sector, descripcion, estado) VALUES (?, ?, 'ACTIVO')")
            ->execute([$s['nombre'], $s['descripcion']]);
        $contador['sectores']++;
    }
}
$mapSector = [];
foreach ($db->query("SELECT id_sector, nombre_sector FROM sector WHERE estado='ACTIVO'") as $r) {
    $mapSector[$r['nombre_sector']] = (int)$r['id_sector'];
}

// VÍAS
$vias = [
    ['sector'=>'Centro', 'tipo'=>'Jr.', 'nombre'=>'Lima', 'prioridad'=>'ALTA'],
    ['sector'=>'Centro', 'tipo'=>'Av.', 'nombre'=>'Grau', 'prioridad'=>'ALTA'],
    ['sector'=>'Centro', 'tipo'=>'Jr.', 'nombre'=>'Junín', 'prioridad'=>'MEDIA'],
    ['sector'=>'San Francisco', 'tipo'=>'Jr.', 'nombre'=>'Ayacucho', 'prioridad'=>'MEDIA'],
    ['sector'=>'San Francisco', 'tipo'=>'Av.', 'nombre'=>'La Marina', 'prioridad'=>'MEDIA'],
    ['sector'=>'Santa Cruz', 'tipo'=>'Jr.', 'nombre'=>'Cusco', 'prioridad'=>'MEDIA'],
    ['sector'=>'Santa Cruz', 'tipo'=>'Jr.', 'nombre'=>'Arequipa', 'prioridad'=>'BAJA'],
    ['sector'=>'Las Mercedes', 'tipo'=>'Av.', 'nombre'=>'Los Ángeles', 'prioridad'=>'MEDIA'],
    ['sector'=>'El Porvenir', 'tipo'=>'Jr.', 'nombre'=>'Bolognesi', 'prioridad'=>'BAJA'],
    ['sector'=>'Buenos Aires', 'tipo'=>'Jr.', 'nombre'=>'San Martín', 'prioridad'=>'MEDIA'],
    ['sector'=>'San Isidro', 'tipo'=>'Jr.', 'nombre'=>'Puno', 'prioridad'=>'BAJA'],
    ['sector'=>'Miraflores', 'tipo'=>'Jr.', 'nombre'=>'Tacna', 'prioridad'=>'BAJA'],
];
foreach ($vias as $v) {
    $idSec = $mapSector[$v['sector']] ?? 0;
    if ($idSec === 0) continue;
    if (!existe($db, 'via', 'nombre_via', $v['nombre'])) {
        $db->prepare("INSERT INTO via (id_sector, tipo_via, nombre_via, estado, prioridad) VALUES (?, ?, ?, 'ACTIVO', ?)")
            ->execute([$idSec, $v['tipo'], $v['nombre'], $v['prioridad']]);
        $contador['vias']++;
    }
}
$mapVia = [];
foreach ($db->query("SELECT id_via, nombre_via, id_sector FROM via WHERE estado='ACTIVO'") as $r) {
    $mapVia[$r['nombre_via']] = ['id'=>(int)$r['id_via'], 'sector'=>(int)$r['id_sector']];
}

// INFRAESTRUCTURA
$infra = [
    ['tipo'=>'CAPTACION','nombre'=>'Captación Río Pampas','ubicacion'=>'Río Pampas, zona alta','sector_referencia'=>'Centro','capacidad'=>'—','caudal'=>'—','fuente_dato'=>'MPT - Expediente técnico 2024','utm_este'=>'372150','utm_norte'=>'8698400','utm_zona'=>'18S','altitud_msnn'=>'3250','caudal_autorizado_ls'=>'15.0','caudal_estiaje_ls'=>'8.0','volumen_anual_m3'=>'450000','regimen_horas_dia'=>'24','capacidad_m3'=>'—','area_m2'=>'—','tratamiento_requerido'=>'Cloración','observacion_calidad'=>'Agua de río, requiere tratamiento','situacion_legal'=>'Concedida por ANA Resolución 2145159'],
    ['tipo'=>'PTAP','nombre'=>'PTAP Centro Pampas','ubicacion'=>'Planta de tratamiento, zona alta','sector_referencia'=>'Centro','capacidad'=>'20 l/s','caudal'=>'20 l/s','fuente_dato'=>'MPT saneamiento 2024','utm_este'=>'372200','utm_norte'=>'8698500','utm_zona'=>'18S','altitud_msnn'=>'3260','caudal_autorizado_ls'=>'20.0','caudal_estiaje_ls'=>'12.0','volumen_anual_m3'=>'600000','regimen_horas_dia'=>'24','capacidad_m3'=>'—','area_m2'=>'1200','tratamiento_requerido'=>'Coagulación, sedimentación, filtración, cloración','observacion_calidad'=>'Tratamiento completo','situacion_legal'=>'En funcionamiento, autorizado'],
    ['tipo'=>'RESERVORIO','nombre'=>'Reservorio Principal','ubicacion'=>'Tanque elevado, zona centro','sector_referencia'=>'Centro','capacidad'=>'500 m3','caudal'=>'—','fuente_dato'=>'MPT obra civil 2023','utm_este'=>'372100','utm_norte'=>'8698300','utm_zona'=>'18S','altitud_msnn'=>'3280','caudal_autorizado_ls'=>'—','caudal_estiaje_ls'=>'—','volumen_anual_m3'=>'—','regimen_horas_dia'=>'—','capacidad_m3'=>'500','area_m2'=>'200','tratamiento_requerido'=>'Cloración de reserva','observacion_calidad'=>'Agua tratada almacenada','situacion_legal'=>'Propiedad MPT'],
    ['tipo'=>'LINEA','nombre'=>'Línea de conducción principal','ubicacion'=>'Av. Grau y Jr. Lima','sector_referencia'=>'Centro','capacidad'=>'—','caudal'=>'15 l/s','fuente_dato'=>'MPT plano de redes 2024','utm_este'=>'372150','utm_norte'=>'8698400','utm_zona'=>'18S','altitud_msnn'=>'3255','caudal_autorizado_ls'=>'15.0','caudal_estiaje_ls'=>'10.0','volumen_anual_m3'=>'—','regimen_horas_dia'=>'24','capacidad_m3'=>'—','area_m2'=>'—','tratamiento_requerido'=>'N/A','observacion_calidad'=>'Conducción de distribución','situacion_legal'=>'En servicio'],
];
foreach ($infra as $it) {
    $cols = ['tipo','nombre','ubicacion','sector_referencia','capacidad','caudal','estado','fuente_dato','observacion',
             'utm_este','utm_norte','utm_zona','altitud_msnn','caudal_autorizado_ls','caudal_estiaje_ls',
             'volumen_anual_m3','regimen_horas_dia','capacidad_m3','area_m2','tratamiento_requerido',
             'observacion_calidad','situacion_legal','dato_simulado'];
    $vals = [
        $it['tipo'],$it['nombre'],$it['ubicacion'],$it['sector_referencia'],$it['capacidad'],$it['caudal'],'OPERATIVO',
        $it['fuente_dato'],'Infraestructura de referencia MPT',
        $it['utm_este'],$it['utm_norte'],$it['utm_zona'],$it['altitud_msnn'],$it['caudal_autorizado_ls'],
        $it['caudal_estiaje_ls'],$it['volumen_anual_m3'],$it['regimen_horas_dia'],$it['capacidad_m3'],
        $it['area_m2'],$it['tratamiento_requerido'],$it['observacion_calidad'],$it['situacion_legal'],1
    ];
    if (!existe($db, 'infraestructura', 'nombre', $it['nombre'])) {
        $marc = implode(',', array_fill(0, count($cols), '?'));
        $db->prepare("INSERT INTO infraestructura (" . implode(',', $cols) . ") VALUES ($marc)")->execute($vals);
        $contador['infra']++;
    }
}

// UMBRAL DE ALERTA
$umbrales = [
    ['nombre'=>'Consumo bajo','tipo'=>'DOMICILIARIO','temporada'=>'Normal','valor_min'=>0,'valor_max'=>5,'observacion'=>'Rango normal','activo'=>1],
    ['nombre'=>'Consumo moderado','tipo'=>'DOMICILIARIO','temporada'=>'Normal','valor_min'=>5,'valor_max'=>15,'observacion'=>'Monitoreo preventivo','activo'=>1],
    ['nombre'=>'Consumo alto','tipo'=>'DOMICILIARIO','temporada'=>'Normal','valor_min'=>15,'valor_max'=>30,'observacion'=>'Posible fuga o llenado','activo'=>1],
    ['nombre'=>'Consumo crítico','tipo'=>'DOMICILIARIO','temporada'=>'Normal','valor_min'=>30,'valor_max'=>99999,'observacion'=>'Revisar urgente','activo'=>1],
];
foreach ($umbrales as $u) {
    if (!existe($db, 'umbral_alerta', 'nombre', $u['nombre'])) {
        $db->prepare("INSERT INTO umbral_alerta (nombre, tipo, temporada, valor_min, valor_max, observacion, activo) VALUES (?,?,?,?,?,?,?)")
            ->execute([$u['nombre'],$u['tipo'],$u['temporada'],$u['valor_min'],$u['valor_max'],$u['observacion'],$u['activo']]);
        $contador['umbrales']++;
    }
}

// CIUDADANOS
$ciudadanos = [
    ['dni'=>'45123456','nombres'=>'Juan Pérez García','telefono'=>'955123456','direccion'=>'Jr. Lima 123, Centro'],
    ['dni'=>'45234567','nombres'=>'María López Fernández','telefono'=>'955234567','direccion'=>'Av. Grau 456, Centro'],
    ['dni'=>'45345678','nombres'=>'Carlos Rodríguez Díaz','telefono'=>'955345678','direccion'=>'Jr. Junín 789, Centro'],
    ['dni'=>'45456789','nombres'=>'Ana Torres Ruiz','telefono'=>'955456789','direccion'=>'Jr. Ayacucho 101, San Francisco'],
    ['dni'=>'45567890','nombres'=>'Luis García Mendoza','telefono'=>'955567890','direccion'=>'Av. La Marina 202, San Francisco'],
    ['dni'=>'45678901','nombres'=>'Elena Chávez Flores','telefono'=>'955678901','direccion'=>'Jr. Cusco 303, Santa Cruz'],
    ['dni'=>'45789012','nombres'=>'Roberto Díaz Vásquez','telefono'=>'955789012','direccion'=>'Jr. Arequipa 404, Santa Cruz'],
    ['dni'=>'45890123','nombres'=>'Patricia Ríos Silva','telefono'=>'955890123','direccion'=>'Av. Los Ángeles 505, Las Mercedes'],
    ['dni'=>'45901234','nombres'=>'Jorge Mendoza Castro','telefono'=>'955901234','direccion'=>'Jr. Bolognesi 606, El Porvenir'],
    ['dni'=>'46012345','nombres'=>'Lucía Navarro Peña','telefono'=>'956012345','direccion'=>'Jr. San Martín 707, Buenos Aires'],
];
foreach ($ciudadanos as $c) {
    if (!existe($db, 'ciudadano', 'dni', $c['dni'])) {
        $db->prepare("INSERT INTO ciudadano (dni, nombres, telefono, direccion, consentimiento, fecha_registro, estado, dato_simulado)
            VALUES (?, ?, ?, ?, 1, NOW(), 'ACTIVO', 1)")
            ->execute([$c['dni'],$c['nombres'],$c['telefono'],$c['direccion']]);
        $contador['ciudadanos']++;
    }
}
$mapCiudadano = [];
foreach ($db->query("SELECT id_ciudadano, dni FROM ciudadano WHERE estado='ACTIVO'") as $r) {
    $mapCiudadano[$r['dni']] = (int)$r['id_ciudadano'];
}

// CONEXIONES DE AGUA
$conexiones = [
    ['codigo'=>'PAM-001001','dni'=>'45123456','via'=>'Jr. Lima','direccion'=>'Jr. Lima 123, Centro'],
    ['codigo'=>'PAM-001002','dni'=>'45234567','via'=>'Av. Grau','direccion'=>'Av. Grau 456, Centro'],
    ['codigo'=>'PAM-001003','dni'=>'45345678','via'=>'Jr. Junín','direccion'=>'Jr. Junín 789, Centro'],
    ['codigo'=>'PAM-001004','dni'=>'45456789','via'=>'Jr. Ayacucho','direccion'=>'Jr. Ayacucho 101, San Francisco'],
    ['codigo'=>'PAM-001005','dni'=>'45567890','via'=>'Av. La Marina','direccion'=>'Av. La Marina 202, San Francisco'],
    ['codigo'=>'PAM-001006','dni'=>'45678901','via'=>'Jr. Cusco','direccion'=>'Jr. Cusco 303, Santa Cruz'],
    ['codigo'=>'PAM-001007','dni'=>'45789012','via'=>'Jr. Arequipa','direccion'=>'Jr. Arequipa 404, Santa Cruz'],
    ['codigo'=>'PAM-001008','dni'=>'45890123','via'=>'Av. Los Ángeles','direccion'=>'Av. Los Ángeles 505, Las Mercedes'],
    ['codigo'=>'PAM-001009','dni'=>'45901234','via'=>'Jr. Bolognesi','direccion'=>'Jr. Bolognesi 606, El Porvenir'],
    ['codigo'=>'PAM-001010','dni'=>'46012345','via'=>'Jr. San Martín','direccion'=>'Jr. San Martín 707, Buenos Aires'],
];
foreach ($conexiones as $cx) {
    $idCiu = $mapCiudadano[$cx['dni']] ?? 0;
    $idVia = $mapVia[$cx['via']]['id'] ?? 0;
    if ($idCiu === 0 || $idVia === 0) continue;
    if (!existe($db, 'conexion_agua', 'codigo_conexion', $cx['codigo'])) {
        $db->prepare("INSERT INTO conexion_agua (codigo_conexion, id_ciudadano, id_via, direccion, estado, fecha_alta, dato_simulado)
            VALUES (?, ?, ?, ?, 'ACTIVO', NOW(), 1)")
            ->execute([$cx['codigo'], $idCiu, $idVia, $cx['direccion']]);
        $contador['conexiones']++;
    }
}
$mapConexion = [];
foreach ($db->query("SELECT id_conexion, id_ciudadano FROM conexion_agua WHERE estado='ACTIVO'") as $r) {
    $mapConexion[(int)$r['id_ciudadano']] = (int)$r['id_conexion'];
}

// SUMINISTROS Y MEDIDORES
foreach ($conexiones as $i => $cx) {
    $idCiu = $mapCiudadano[$cx['dni']] ?? 0;
    $idVia = $mapVia[$cx['via']]['id'] ?? 0;
    if ($idCiu === 0 || $idVia === 0) continue;
    $codigoSum = 'PAM-' . str_pad($i+1, 4, '0', STR_PAD_LEFT);
    if (!existe($db, 'padron_suministro', 'codigo_suministro', $codigoSum)) {
        $db->prepare("INSERT INTO padron_suministro (codigo_suministro, titular, dni, direccion, id_via, estado, fecha_alta, dato_simulado)
            VALUES (?, ?, ?, ?, ?, 'ACTIVO', NOW(), 1)")
            ->execute([$codigoSum, $ciudadanos[$i]['nombres'], $ciudadanos[$i]['dni'], $cx['direccion'], $idVia]);
        $contador['suministros']++;
    }
}
$mapSuministro = [];
foreach ($db->query("SELECT id_suministro, codigo_suministro FROM padron_suministro WHERE dato_simulado=1") as $r) {
    $mapSuministro[$r['codigo_suministro']] = (int)$r['id_suministro'];
}

foreach ($conexiones as $i => $cx) {
    $codigoSum = 'PAM-' . str_pad($i+1, 4, '0', STR_PAD_LEFT);
    $idSum = $mapSuministro[$codigoSum] ?? 0;
    if ($idSum === 0) continue;
    $serie = 'MTR-PAMP-' . str_pad($i+1, 4, '0', STR_PAD_LEFT);
    if (!existe($db, 'medidor', 'numero_serie', $serie)) {
        $db->prepare("INSERT INTO medidor (id_suministro, numero_serie, marca, diametro_mm, estado, fecha_instalacion, lectura_inicial, dato_simulado)
            VALUES (?, ?, 'Sensus', 15, 'INSTALADO', '2024-01-15', 0, 1)")
            ->execute([$idSum, $serie]);
        $contador['medidores']++;
    }
}

echo "Datos insertados:\n";
foreach ($contador as $k=>$v) echo "  $k: $v nuevos\n";
echo "\nListo. Datos de referencia MPT cargados (dato_simulado=1).\n";