-- SIGRA INTEGRAL (Pampas ciudad) - Padrón y medidores (DEMO / INFORMATIVO, SIN COBRO)
-- Ejecutar sobre sigra_integral_db. No crea deudas ni facturación.
-- Simula un esquema tipo Electrocentro: suministro + medidor + lecturas/consumo.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS padron_suministro (
  id_suministro INT(11) NOT NULL AUTO_INCREMENT,
  codigo_suministro VARCHAR(20) NOT NULL,
  titular VARCHAR(120) NOT NULL,
  dni VARCHAR(15) NULL,
  direccion VARCHAR(200) NULL,
  id_via INT(11) NULL,
  estado ENUM('ACTIVO','CORTADO','SUSPENDIDO') NOT NULL DEFAULT 'ACTIVO',
  fecha_alta DATE NULL,
  PRIMARY KEY (id_suministro),
  UNIQUE KEY uq_padron_codigo (codigo_suministro),
  KEY fk_padron_via (id_via),
  CONSTRAINT fk_padron_via FOREIGN KEY (id_via) REFERENCES via (id_via) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS medidor (
  id_medidor INT(11) NOT NULL AUTO_INCREMENT,
  id_suministro INT(11) NOT NULL,
  numero_serie VARCHAR(40) NOT NULL,
  marca VARCHAR(60) NULL,
  diametro_mm INT NULL,
  estado ENUM('INSTALADO','RETIRADO','DANADO') NOT NULL DEFAULT 'INSTALADO',
  fecha_instalacion DATE NULL,
  lectura_inicial DECIMAL(12,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (id_medidor),
  UNIQUE KEY uq_medidor_serie (numero_serie),
  KEY fk_med_padron (id_suministro),
  CONSTRAINT fk_med_padron FOREIGN KEY (id_suministro) REFERENCES padron_suministro (id_suministro) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS lectura_medidor (
  id_lectura INT(11) NOT NULL AUTO_INCREMENT,
  id_medidor INT(11) NOT NULL,
  fecha_lectura DATE NOT NULL,
  lectura_m3 DECIMAL(12,2) NOT NULL,
  consumo_m3 DECIMAL(12,2) NULL,
  observacion VARCHAR(200) NULL,
  fuente ENUM('REAL','SIMULADA') NOT NULL DEFAULT 'SIMULADA',
  PRIMARY KEY (id_lectura),
  UNIQUE KEY uq_lectura_medidor_fecha (id_medidor, fecha_lectura),
  KEY idx_lectura_fecha (fecha_lectura),
  CONSTRAINT fk_lec_med FOREIGN KEY (id_medidor) REFERENCES medidor (id_medidor) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS medidor_macro (
  id_macro INT(11) NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(120) NOT NULL,
  tipo ENUM('CAPTACION','PTAP','RESERVORIO','SECTOR','OTRO') NOT NULL DEFAULT 'SECTOR',
  id_infraestructura INT(11) NULL,
  ubicacion VARCHAR(200) NULL,
  estado ENUM('ACTIVO','INACTIVO') NOT NULL DEFAULT 'ACTIVO',
  PRIMARY KEY (id_macro),
  KEY fk_macro_infra (id_infraestructura),
  CONSTRAINT fk_macro_infra FOREIGN KEY (id_infraestructura) REFERENCES infraestructura (id_infraestructura) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS lectura_macro (
  id_lectura_macro INT(11) NOT NULL AUTO_INCREMENT,
  id_macro INT(11) NOT NULL,
  fecha_lectura DATE NOT NULL,
  lectura_m3 DECIMAL(12,2) NOT NULL,
  volumen_m3 DECIMAL(12,2) NULL,
  observacion VARCHAR(200) NULL,
  fuente ENUM('REAL','SIMULADA') NOT NULL DEFAULT 'SIMULADA',
  PRIMARY KEY (id_lectura_macro),
  UNIQUE KEY uq_lectura_macro_fecha (id_macro, fecha_lectura),
  CONSTRAINT fk_lec_macro FOREIGN KEY (id_macro) REFERENCES medidor_macro (id_macro) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
