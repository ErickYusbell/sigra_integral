-- SIGRA INTEGRAL (Pampas ciudad) - base de ampliacion
-- No altera datos existentes. Ejecutar sobre la BD de la copia cuando se clone.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS infraestructura (
  id_infraestructura INT(11) NOT NULL AUTO_INCREMENT,
  tipo ENUM('CAPTACION','PTAP','RESERVORIO','LINEA','VALVULA','OTRO') NOT NULL,
  nombre VARCHAR(120) NOT NULL,
  ubicacion VARCHAR(200) NULL,
  sector_referencia VARCHAR(100) NULL,
  lat DECIMAL(10,7) NULL,
  lng DECIMAL(10,7) NULL,
  capacidad VARCHAR(60) NULL,
  caudal VARCHAR(60) NULL,
  estado ENUM('OPERATIVO','MANTENIMIENTO','FUERA_SERVICIO') NOT NULL DEFAULT 'OPERATIVO',
  fuente_dato VARCHAR(200) NULL,
  observacion TEXT NULL,
  PRIMARY KEY (id_infraestructura)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS corte_servicio (
  id_corte INT(11) NOT NULL AUTO_INCREMENT,
  tipo ENUM('PROGRAMADO','EMERGENCIA','MANTENIMIENTO','ESCASEZ') NOT NULL DEFAULT 'PROGRAMADO',
  motivo VARCHAR(255) NOT NULL,
  fecha_inicio DATETIME NOT NULL,
  fecha_fin_estimada DATETIME NULL,
  fecha_fin_real DATETIME NULL,
  estado ENUM('PROGRAMADO','ACTIVO','CERRADO','CANCELADO') NOT NULL DEFAULT 'PROGRAMADO',
  id_infraestructura INT(11) NULL,
  activa_cisterna TINYINT(1) NOT NULL DEFAULT 0,
  comunicado TEXT NULL,
  registrado_por INT(11) NULL,
  fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_corte),
  KEY idx_corte_estado (estado, fecha_inicio),
  KEY fk_corte_infra (id_infraestructura),
  CONSTRAINT fk_corte_infra FOREIGN KEY (id_infraestructura) REFERENCES infraestructura (id_infraestructura) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_corte_usuario FOREIGN KEY (registrado_por) REFERENCES usuario (id_usuario) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS corte_sector (
  id_corte INT(11) NOT NULL,
  id_sector INT(11) NOT NULL,
  PRIMARY KEY (id_corte, id_sector),
  KEY fk_cs_sector (id_sector),
  CONSTRAINT fk_cs_corte FOREIGN KEY (id_corte) REFERENCES corte_servicio (id_corte) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_cs_sector FOREIGN KEY (id_sector) REFERENCES sector (id_sector) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS zona_abastecimiento (
  id_zona INT(11) NOT NULL AUTO_INCREMENT,
  id_sector INT(11) NOT NULL,
  nombre VARCHAR(100) NOT NULL,
  días VARCHAR(50) NULL,              -- ej: LUN-MIE-VIE
  hora_inicio TIME NULL,
  hora_fin TIME NULL,
  estado ENUM('ACTIVO','INACTIVO') NOT NULL DEFAULT 'ACTIVO',
  PRIMARY KEY (id_zona),
  KEY fk_zona_sector (id_sector),
  CONSTRAINT fk_zona_sector FOREIGN KEY (id_sector) REFERENCES sector (id_sector) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Datos base reales (ciudad de Pampas) - completar capacidad/caudal con inventario MPT
INSERT INTO infraestructura (tipo,nombre,ubicacion,sector_referencia,estado,fuente_dato,observacion)
SELECT * FROM (SELECT 'CAPTACION' t,'Captación Subterránea PTAP-Pampa' n,'Av. Las Malvinas, Pampas' u,'Pampas urbano' s,'OPERATIVO' e,'MPT aviso saneamiento físico legal 2025-11-11' f,'Área 454.00 m2, perímetro 125.06 ml' o) x
WHERE NOT EXISTS (SELECT 1 FROM infraestructura WHERE nombre='Captación Subterránea PTAP-Pampa');
INSERT INTO infraestructura (tipo,nombre,ubicacion,sector_referencia,estado,fuente_dato,observacion)
SELECT * FROM (SELECT 'PTAP','PTAP local Pampas','Pampas (ciudad)','Pampas urbano','OPERATIVO','RDR DIRESA 1217-2026','Abastece cisterna en déficit hídrico estacional (jun-nov); tratamiento referido: cloración') x
WHERE NOT EXISTS (SELECT 1 FROM infraestructura WHERE nombre='PTAP local Pampas');
INSERT INTO infraestructura (tipo,nombre,ubicacion,sector_referencia,estado,fuente_dato,observacion)
SELECT * FROM (SELECT 'RESERVORIO','Reservorio Chalampampa','Barrio Chalampampa, Pampas','Chalampampa','OPERATIVO','MPT aviso saneamiento físico legal 2025-10-20','Área 150.87 m2, perímetro 49.60 ml') x
WHERE NOT EXISTS (SELECT 1 FROM infraestructura WHERE nombre='Reservorio Chalampampa');
INSERT INTO infraestructura (tipo,nombre,ubicacion,sector_referencia,estado,fuente_dato,observacion)
SELECT * FROM (SELECT 'CAPTACION','Captación Ojo de Agua Puquio Chalampampa','Barrio Chalampampa, Pampas','Chalampampa','OPERATIVO','MPT aviso saneamiento físico legal 2025-11-04','Área 27.18 m2, perímetro 21.18 ml') x
WHERE NOT EXISTS (SELECT 1 FROM infraestructura WHERE nombre='Captación Ojo de Agua Puquio Chalampampa');
INSERT INTO infraestructura (tipo,nombre,ubicacion,sector_referencia,estado,fuente_dato,observacion)
SELECT * FROM (SELECT 'CAPTACION','Captación y Reservorio Viñas','C.P. Viñas, distrito de Pampas','Viñas (abastece Pampas)','OPERATIVO','MPT aviso saneamiento físico legal 2025-10-21 / Huachos 2020','Fuente vinculada al abastecimiento de Pampas; validar caudal/capacidad con MPT') x
WHERE NOT EXISTS (SELECT 1 FROM infraestructura WHERE nombre='Captación y Reservorio Viñas');
