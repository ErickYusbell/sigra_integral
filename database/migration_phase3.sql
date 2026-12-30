-- SIGRA Fase 3: plantilla semanal, calendario, incidentes, control sanitario,
-- alertas, importador, retención, seguridad y data mart.
-- Ejecutar como root (crea la base sigra_dw y otorga permisos al usuario de la app).

USE sigra_db;

-- 1. Plantilla semanal de reparto por vía
CREATE TABLE IF NOT EXISTS plantilla_via (
    id_plantilla INT(11) NOT NULL AUTO_INCREMENT,
    id_via INT(11) NOT NULL,
    dia_semana TINYINT(1) NOT NULL COMMENT '1=Lunes ... 7=Domingo',
    turno ENUM('MANANA','TARDE') NOT NULL,
    hora TIME NOT NULL,
    id_cuadrilla INT(11) NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id_plantilla),
    UNIQUE KEY uq_plantilla_via_dia_turno (id_via, dia_semana, turno),
    KEY idx_plantilla_cuadrilla (id_cuadrilla),
    CONSTRAINT fk_plantilla_via FOREIGN KEY (id_via) REFERENCES via (id_via) ON DELETE RESTRICT,
    CONSTRAINT fk_plantilla_cuadrilla FOREIGN KEY (id_cuadrilla) REFERENCES cuadrilla (id_cuadrilla) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Calendario de operación (días sin reparto)
CREATE TABLE IF NOT EXISTS calendario_operacion (
    fecha DATE NOT NULL,
    hay_reparto TINYINT(1) NOT NULL DEFAULT 1,
    motivo VARCHAR(120) NULL,
    registrado_por INT(11) NULL,
    fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (fecha),
    KEY idx_calendario_usuario (registrado_por),
    CONSTRAINT fk_calendario_usuario FOREIGN KEY (registrado_por) REFERENCES usuario (id_usuario) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Incidentes (avería, accidente u otro)
CREATE TABLE IF NOT EXISTS incidente (
    id_incidente INT(11) NOT NULL AUTO_INCREMENT,
    id_camion INT(11) NOT NULL,
    id_cuadrilla INT(11) NULL,
    id_programacion INT(11) NULL,
    tipo ENUM('AVERIA','ACCIDENTE','OTRO') NOT NULL,
    gravedad ENUM('LEVE','GRAVE','CRITICA') NOT NULL DEFAULT 'LEVE',
    fecha_hora DATETIME NOT NULL,
    canal ENUM('LLAMADA','PRESENCIAL','APP','OTRO') NOT NULL DEFAULT 'LLAMADA',
    descripcion TEXT NOT NULL,
    estado ENUM('ABIERTO','EN_ATENCION','CERRADO') NOT NULL DEFAULT 'ABIERTO',
    registrado_por INT(11) NULL,
    fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_incidente),
    KEY idx_incidente_camion (id_camion, fecha_hora),
    KEY idx_incidente_estado (estado),
    KEY idx_incidente_programacion (id_programacion),
    KEY idx_incidente_registrado (registrado_por),
    CONSTRAINT fk_incidente_camion FOREIGN KEY (id_camion) REFERENCES camion (id_camion) ON DELETE RESTRICT,
    CONSTRAINT fk_incidente_cuadrilla FOREIGN KEY (id_cuadrilla) REFERENCES cuadrilla (id_cuadrilla) ON DELETE SET NULL,
    CONSTRAINT fk_incidente_programacion FOREIGN KEY (id_programacion) REFERENCES programacion (id_programacion) ON DELETE SET NULL,
    CONSTRAINT fk_incidente_usuario FOREIGN KEY (registrado_por) REFERENCES usuario (id_usuario) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Autorización sanitaria por camión (histórico)
CREATE TABLE IF NOT EXISTS autorizacion_camion (
    id_autorizacion INT(11) NOT NULL AUTO_INCREMENT,
    id_camion INT(11) NOT NULL,
    numero_resolucion VARCHAR(60) NOT NULL,
    fecha_emision DATE NOT NULL,
    fecha_vencimiento DATE NOT NULL,
    registrado_por INT(11) NULL,
    fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_autorizacion),
    KEY idx_autorizacion_camion (id_camion, fecha_vencimiento),
    CONSTRAINT fk_autorizacion_camion FOREIGN KEY (id_camion) REFERENCES camion (id_camion) ON DELETE RESTRICT,
    CONSTRAINT fk_autorizacion_usuario FOREIGN KEY (registrado_por) REFERENCES usuario (id_usuario) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Registro de limpieza por camión
CREATE TABLE IF NOT EXISTS registro_limpieza (
    id_limpieza INT(11) NOT NULL AUTO_INCREMENT,
    id_camion INT(11) NOT NULL,
    fecha DATE NOT NULL,
    tipo ENUM('INTERNA','EXTERNA','DESINFECCION') NOT NULL DEFAULT 'INTERNA',
    responsable VARCHAR(100) NOT NULL,
    observacion VARCHAR(255) NULL,
    registrado_por INT(11) NULL,
    fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_limpieza),
    KEY idx_limpieza_camion (id_camion, fecha),
    CONSTRAINT fk_limpieza_camion FOREIGN KEY (id_camion) REFERENCES camion (id_camion) ON DELETE RESTRICT,
    CONSTRAINT fk_limpieza_usuario FOREIGN KEY (registrado_por) REFERENCES usuario (id_usuario) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Alias de vías (búsqueda ciudadana)
CREATE TABLE IF NOT EXISTS via_alias (
    id_alias INT(11) NOT NULL AUTO_INCREMENT,
    id_via INT(11) NOT NULL,
    alias VARCHAR(100) NOT NULL,
    PRIMARY KEY (id_alias),
    UNIQUE KEY uq_via_alias (alias),
    KEY idx_via_alias_via (id_via),
    CONSTRAINT fk_via_alias_via FOREIGN KEY (id_via) REFERENCES via (id_via) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Control de procesos automáticos (una ejecución por día)
CREATE TABLE IF NOT EXISTS proceso_ejecucion (
    clave VARCHAR(40) NOT NULL,
    fecha_hora DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    detalle VARCHAR(255) NULL,
    PRIMARY KEY (clave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. Intentos de acceso (bloqueo por fuerza bruta)
CREATE TABLE IF NOT EXISTS acceso_intento (
    id_intento BIGINT(20) NOT NULL AUTO_INCREMENT,
    username VARCHAR(30) NOT NULL,
    ip VARCHAR(45) NOT NULL,
    exitoso TINYINT(1) NOT NULL DEFAULT 0,
    fecha_hora DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_intento),
    KEY idx_acceso_usuario (username, fecha_hora),
    KEY idx_acceso_ip (ip, fecha_hora)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. Sesión única e inactividad
ALTER TABLE usuario
    ADD COLUMN IF NOT EXISTS sesion_token VARCHAR(64) NULL AFTER estado,
    ADD COLUMN IF NOT EXISTS ultimo_acceso DATETIME NULL AFTER sesion_token;

-- 10. Parámetros nuevos del sistema
INSERT IGNORE INTO parametro (clave, valor, descripcion) VALUES
('duracion_esperada_via_min', '60', 'Duración esperada por vía para la alerta de silencio (RN-19)'),
('días_sin_atencion_alerta', '7', 'Días sin atención de una vía para alertar equidad'),
('horizonte_cronograma_días', '7', 'Días de cronograma visible en el portal (RN-18)'),
('plazo_atencion_reclamo_días', '3', 'Días hábiles para atender un reclamo antes de alertar'),
('retencion_contacto_días', '30', 'Días tras el cierre para depurar el contacto del reclamo (RN-33)'),
('aviso_vencimiento_sanitario_días', '30', 'Días antes del vencimiento de la autorización sanitaria para alertar'),
('limpieza_cada_días', '7', 'Días máximos entre limpiezas de un camión'),
('intentos_acceso_fallidos', '5', 'Intentos fallidos antes de bloquear el acceso'),
('bloqueo_acceso_min', '15', 'Minutos de bloqueo tras superar los intentos fallidos'),
('inactividad_sesion_min', '30', 'Minutos de inactividad antes de cerrar la sesión'),
('jornada_maxima_horas', '8', 'Duración máxima de una jornada por cuadrilla');

-- 11. Data mart (base separada para Power BI / ETL nocturno)
CREATE DATABASE IF NOT EXISTS sigra_dw CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;

USE sigra_dw;

CREATE TABLE IF NOT EXISTS dim_tiempo (
    id_tiempo INT(11) NOT NULL,
    fecha DATE NOT NULL,
    anio SMALLINT(6) NOT NULL,
    mes TINYINT(4) NOT NULL,
    dia TINYINT(4) NOT NULL,
    dia_semana TINYINT(4) NOT NULL,
    PRIMARY KEY (id_tiempo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS dim_sector (
    id_sector INT(11) NOT NULL,
    nombre_sector VARCHAR(100) NOT NULL,
    PRIMARY KEY (id_sector)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS dim_via (
    id_via INT(11) NOT NULL,
    id_sector INT(11) NOT NULL,
    nombre_via VARCHAR(100) NOT NULL,
    tipo_via VARCHAR(20) NOT NULL,
    PRIMARY KEY (id_via),
    KEY idx_dim_via_sector (id_sector)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS dim_camion (
    id_camion INT(11) NOT NULL,
    placa VARCHAR(10) NOT NULL,
    capacidad_litros DECIMAL(10,2) NULL,
    PRIMARY KEY (id_camion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS dim_cuadrilla (
    id_cuadrilla INT(11) NOT NULL,
    nombre VARCHAR(60) NOT NULL,
    PRIMARY KEY (id_cuadrilla)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS dim_tipo_reclamo (
    id_tipo INT(11) NOT NULL,
    nombre VARCHAR(40) NOT NULL,
    PRIMARY KEY (id_tipo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS fact_atencion_via (
    id_atencion INT(11) NOT NULL,
    id_tiempo INT(11) NOT NULL,
    id_sector INT(11) NULL,
    id_via INT(11) NULL,
    id_camion INT(11) NULL,
    id_cuadrilla INT(11) NULL,
    id_programacion INT(11) NULL,
    hora_programada TIME NULL,
    hora_inicio_real DATETIME NULL,
    minutos_de_retraso INT(11) NULL,
    volumen_entregado DECIMAL(10,2) NULL,
    estado VARCHAR(20) NOT NULL,
    fuera_de_horario TINYINT(1) NOT NULL DEFAULT 0,
    es_extraordinaria TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id_atencion),
    KEY idx_fact_atiempo (id_tiempo, id_sector),
    KEY idx_fact_at_via (id_via)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS fact_reclamo (
    id_reclamo INT(11) NOT NULL,
    id_tiempo INT(11) NOT NULL,
    id_via INT(11) NULL,
    id_tipo INT(11) NULL,
    estado VARCHAR(20) NOT NULL,
    días_de_respuesta INT(11) NULL,
    es_duplicado TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id_reclamo),
    KEY idx_fact_rec_tiempo (id_tiempo),
    KEY idx_fact_rec_via (id_via)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Permisos para el usuario de la aplicación
GRANT SELECT, INSERT, UPDATE, DELETE ON sigra_dw.* TO 'sigra_user'@'localhost';
FLUSH PRIVILEGES;
