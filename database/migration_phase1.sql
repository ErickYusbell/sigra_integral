-- SIGRA v2 - Fase 1: nucleo operativo (cuadrillas, programacion por via, atencion de via)
-- Ejecutar una sola vez sobre sigra_db. Respaldo previo en C:\xampp\backups.
-- MariaDB 10.4 / utf8mb4.

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------------
-- 1. Maestros nuevos
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS personal_campo (
  id_personal INT(11) NOT NULL AUTO_INCREMENT,
  dni VARCHAR(8) NOT NULL,
  nombres VARCHAR(80) NOT NULL,
  apellidos VARCHAR(80) NOT NULL,
  telefono VARCHAR(9) NULL,
  cargo_habitual ENUM('CHOFER','AYUDANTE') NOT NULL DEFAULT 'AYUDANTE',
  estado ENUM('ACTIVO','INACTIVO') NOT NULL DEFAULT 'ACTIVO',
  PRIMARY KEY (id_personal),
  UNIQUE KEY uq_personal_dni (dni)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cuadrilla (
  id_cuadrilla INT(11) NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(60) NOT NULL,
  id_camion_habitual INT(11) NULL,
  modalidad_registro ENUM('APP','FICHA') NOT NULL DEFAULT 'APP',
  estado ENUM('ACTIVA','INACTIVA') NOT NULL DEFAULT 'ACTIVA',
  PRIMARY KEY (id_cuadrilla),
  KEY fk_cuadrilla_camion (id_camion_habitual),
  CONSTRAINT fk_cuadrilla_camion FOREIGN KEY (id_camion_habitual) REFERENCES camion (id_camion) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cuadrilla_miembro (
  id_cuadrilla INT(11) NOT NULL,
  id_personal INT(11) NOT NULL,
  cargo ENUM('CHOFER','AYUDANTE') NOT NULL,
  es_responsable TINYINT(1) NOT NULL DEFAULT 0,
  es_suplente TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id_cuadrilla, id_personal),
  KEY fk_cm_personal (id_personal),
  CONSTRAINT fk_cm_cuadrilla FOREIGN KEY (id_cuadrilla) REFERENCES cuadrilla (id_cuadrilla) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_cm_personal FOREIGN KEY (id_personal) REFERENCES personal_campo (id_personal) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS punto_carga (
  id_punto_carga INT(11) NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(80) NOT NULL,
  estado ENUM('DISPONIBLE','SIN_AGUA') NOT NULL DEFAULT 'DISPONIBLE',
  PRIMARY KEY (id_punto_carga)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------------
-- 2. Programacion por via y atencion de via
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS programacion_via (
  id_programacion_via INT(11) NOT NULL AUTO_INCREMENT,
  id_programacion INT(11) NOT NULL,
  id_via INT(11) NOT NULL,
  orden INT(11) NOT NULL DEFAULT 1,
  hora_programada TIME NOT NULL,
  PRIMARY KEY (id_programacion_via),
  UNIQUE KEY uq_prog_via (id_programacion, id_via),
  KEY fk_pv_via (id_via),
  CONSTRAINT fk_pv_programacion FOREIGN KEY (id_programacion) REFERENCES programacion (id_programacion) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_pv_via FOREIGN KEY (id_via) REFERENCES via (id_via) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS atencion_via (
  id_atencion INT(11) NOT NULL AUTO_INCREMENT,
  id_viaje INT(11) NOT NULL,
  id_programacion_via INT(11) NOT NULL,
  hora_inicio_real DATETIME NULL,
  hora_fin DATETIME NULL,
  volumen_entregado DECIMAL(10,2) NULL,
  estado ENUM('EN_PROCESO','COMPLETA','PARCIAL','SIN_CIERRE') NOT NULL DEFAULT 'EN_PROCESO',
  fuera_de_horario TINYINT(1) NOT NULL DEFAULT 0,
  motivo_retraso VARCHAR(255) NULL,
  motivo_parcial ENUM('SIN_AGUA','AVERIA','OTRO') NULL,
  registrado_por INT(11) NULL,
  es_registro_tardio TINYINT(1) NOT NULL DEFAULT 0,
  hora_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_atencion),
  KEY idx_at_viaje (id_viaje),
  KEY idx_at_pv (id_programacion_via),
  KEY idx_at_estado (estado),
  KEY fk_at_usuario (registrado_por),
  CONSTRAINT fk_at_viaje FOREIGN KEY (id_viaje) REFERENCES viaje (id_viaje) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_at_pv FOREIGN KEY (id_programacion_via) REFERENCES programacion_via (id_programacion_via) ON UPDATE CASCADE,
  CONSTRAINT fk_at_usuario FOREIGN KEY (registrado_por) REFERENCES usuario (id_usuario) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------------
-- 3. Parametros del sistema
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS parametro (
  clave VARCHAR(50) NOT NULL,
  valor VARCHAR(255) NOT NULL,
  descripcion VARCHAR(200) NULL,
  modificado_por INT(11) NULL,
  fecha_modificacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (clave),
  KEY fk_param_usuario (modificado_por),
  CONSTRAINT fk_param_usuario FOREIGN KEY (modificado_por) REFERENCES usuario (id_usuario) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO parametro (clave, valor, descripcion)
SELECT t.clave, t.valor, t.descripcion FROM (
  SELECT 'tolerancia_puntualidad_min' AS clave, '15' AS valor, 'Minutos de tolerancia para el inicio de una via' AS descripcion
  UNION ALL SELECT 'duracion_minima_via_min', '5', 'Duracion minima (min) de una atencion COMPLETA'
  UNION ALL SELECT 'margen_silencio_min', '30', 'Margen (min) sobre la duracion esperada para alerta de silencio'
  UNION ALL SELECT 'plazo_correccion_operador_días', '7', 'Dias para que el Operador corrija un registro cerrado'
) t
WHERE NOT EXISTS (SELECT 1 FROM parametro p WHERE p.clave = t.clave);

-- ---------------------------------------------------------------------------
-- 4. Cambios a maestros existentes
-- ---------------------------------------------------------------------------
ALTER TABLE via
  ADD COLUMN geometria LONGTEXT NULL,
  ADD COLUMN prioridad ENUM('ALTA','NORMAL') NOT NULL DEFAULT 'NORMAL',
  ADD COLUMN tipo_punto_critico VARCHAR(60) NULL,
  ADD COLUMN viviendas_aprox INT(11) NULL,
  ADD UNIQUE KEY uq_via_sector_nombre (id_sector, nombre_via);

ALTER TABLE camion
  MODIFY COLUMN estado ENUM('DISPONIBLE','EN_REPARTO','MANTENIMIENTO','NO_APTO') NOT NULL DEFAULT 'DISPONIBLE';

INSERT INTO rol (nombre_rol, descripcion, estado)
SELECT 'Campo', 'Cuadrilla de cisterna: registro de carga y atencion en campo', 'ACTIVO' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM rol WHERE nombre_rol = 'Campo');

-- ---------------------------------------------------------------------------
-- 5. Programacion y viaje
-- ---------------------------------------------------------------------------
ALTER TABLE programacion
  MODIFY COLUMN id_sector INT(11) NULL,
  MODIFY COLUMN id_conductor INT(11) NULL,
  ADD COLUMN id_cuadrilla INT(11) NULL AFTER id_conductor,
  ADD COLUMN id_responsable_registro INT(11) NULL AFTER id_cuadrilla,
  ADD COLUMN tipo ENUM('REGULAR','EXTRAORDINARIA') NOT NULL DEFAULT 'REGULAR' AFTER turno,
  ADD COLUMN estado ENUM('BORRADOR','PUBLICADA','EN_EJECUCION','CERRADA','CANCELADA') NOT NULL DEFAULT 'BORRADOR' AFTER tipo,
  ADD COLUMN solicitante VARCHAR(100) NULL AFTER estado,
  ADD COLUMN motivo VARCHAR(255) NULL AFTER solicitante,
  ADD COLUMN version INT(11) NOT NULL DEFAULT 1 AFTER motivo,
  ADD KEY idx_prog_estado (estado),
  ADD KEY idx_prog_fecha_turno (fecha_programacion, turno),
  ADD KEY fk_prog_cuadrilla (id_cuadrilla),
  ADD KEY fk_prog_responsable (id_responsable_registro),
  ADD CONSTRAINT fk_prog_cuadrilla FOREIGN KEY (id_cuadrilla) REFERENCES cuadrilla (id_cuadrilla) ON UPDATE CASCADE,
  ADD CONSTRAINT fk_prog_responsable FOREIGN KEY (id_responsable_registro) REFERENCES personal_campo (id_personal) ON UPDATE CASCADE;

ALTER TABLE viaje
  MODIFY COLUMN id_sector INT(11) NULL,
  ADD COLUMN id_punto_carga INT(11) NULL AFTER id_programacion,
  ADD COLUMN hora_carga DATETIME NULL AFTER hora_llegada,
  ADD COLUMN volumen_cargado DECIMAL(10,2) NULL AFTER hora_carga,
  ADD COLUMN hora_cierre DATETIME NULL AFTER volumen_cargado,
  ADD COLUMN estado ENUM('EN_CURSO','CERRADO') NOT NULL DEFAULT 'EN_CURSO' AFTER hora_cierre,
  ADD COLUMN registrado_por INT(11) NULL AFTER estado,
  ADD KEY idx_viaje_estado (estado),
  ADD KEY fk_viaje_punto (id_punto_carga),
  ADD KEY fk_viaje_registrador (registrado_por),
  ADD CONSTRAINT fk_viaje_punto FOREIGN KEY (id_punto_carga) REFERENCES punto_carga (id_punto_carga) ON UPDATE CASCADE,
  ADD CONSTRAINT fk_viaje_registrador FOREIGN KEY (registrado_por) REFERENCES usuario (id_usuario) ON DELETE SET NULL ON UPDATE CASCADE;

-- Punto de carga inicial para los viajes historicos
INSERT INTO punto_carga (nombre, estado)
SELECT 'Punto de carga principal', 'DISPONIBLE' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM punto_carga);
