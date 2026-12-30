-- SIGRA v2 - Fase 2: reclamo ciudadano con codigo, avisos publicos y ficha por calle
-- Ejecutar una sola vez sobre sigra_db. Respaldo previo en C:\xampp\backups.
-- MariaDB 10.4 / utf8mb4.

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------------
-- 1. Tipos de reclamo y historial de estados
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tipo_reclamo (
  id_tipo INT(11) NOT NULL AUTO_INCREMENT,
  codigo VARCHAR(30) NOT NULL,
  nombre VARCHAR(100) NOT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id_tipo),
  UNIQUE KEY uq_tipo_codigo (codigo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO tipo_reclamo (codigo, nombre) VALUES
  ('NO_LLEGO', 'El agua no llegó a la vía'),
  ('POCA_AGUA', 'Poca agua o baja presión'),
  ('HORARIO_INCUMPLIDO', 'Horario de reparto incumplido'),
  ('TRATO_PERSONAL', 'Trato inadecuado del personal'),
  ('OTRO_REPARTO', 'Otro problema con el reparto'),
  ('FUERA_DE_REPARTO', 'Problema fuera del reparto (otra área)'),
  ('OTRO', 'Otro')
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre);

CREATE TABLE IF NOT EXISTS reclamo_estado (
  id_reclamo_estado INT(11) NOT NULL AUTO_INCREMENT,
  id_reclamo INT(11) NOT NULL,
  estado ENUM('PENDIENTE','EN_PROCESO','ATENDIDO','CERRADO','RECHAZADO','DERIVADO') NOT NULL,
  fecha_hora DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_usuario INT(11) NULL,
  observacion VARCHAR(255) NULL,
  PRIMARY KEY (id_reclamo_estado),
  KEY idx_re_historial (id_reclamo, fecha_hora),
  KEY fk_re_usuario (id_usuario),
  CONSTRAINT fk_re_reclamo FOREIGN KEY (id_reclamo) REFERENCES reclamo (id_reclamo) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_re_usuario FOREIGN KEY (id_usuario) REFERENCES usuario (id_usuario) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------------
-- 2. Avisos publicos y control anti-abuso del portal
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS aviso (
  id_aviso INT(11) NOT NULL AUTO_INCREMENT,
  id_sector INT(11) NULL,
  texto TEXT NOT NULL,
  motivo VARCHAR(120) NULL,
  fecha_publicacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  vigente_hasta DATE NULL,
  estado ENUM('ACTIVO','INACTIVO') NOT NULL DEFAULT 'ACTIVO',
  id_usuario INT(11) NULL,
  PRIMARY KEY (id_aviso),
  KEY idx_aviso_vigencia (estado, fecha_publicacion, vigente_hasta),
  KEY fk_aviso_sector (id_sector),
  KEY fk_aviso_usuario (id_usuario),
  CONSTRAINT fk_aviso_sector FOREIGN KEY (id_sector) REFERENCES sector (id_sector) ON UPDATE CASCADE,
  CONSTRAINT fk_aviso_usuario FOREIGN KEY (id_usuario) REFERENCES usuario (id_usuario) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS portal_intento (
  id_intento BIGINT(20) NOT NULL AUTO_INCREMENT,
  ip VARCHAR(45) NOT NULL,
  accion ENUM('RECLAMO','CONSULTA') NOT NULL,
  fecha_hora DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_intento),
  KEY idx_portal_intento (ip, accion, fecha_hora)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------------
-- 3. Reclamo v2
-- ---------------------------------------------------------------------------
ALTER TABLE reclamo
  ADD COLUMN codigo_seguimiento CHAR(8) NULL AFTER id_reclamo,
  ADD COLUMN id_tipo INT(11) NULL AFTER id_via,
  ADD COLUMN id_reclamo_original INT(11) NULL AFTER id_tipo,
  ADD COLUMN canal ENUM('PORTAL','TELEFONO','PRESENCIAL') NOT NULL DEFAULT 'PRESENCIAL' AFTER id_usuario,
  ADD COLUMN accion_realizada TEXT NULL AFTER solucion,
  ADD COLUMN responsable_accion VARCHAR(120) NULL AFTER accion_realizada,
  ADD COLUMN respuesta_publica TEXT NULL AFTER responsable_accion,
  ADD COLUMN area_derivada VARCHAR(100) NULL AFTER respuesta_publica,
  ADD COLUMN version INT(11) NOT NULL DEFAULT 1,
  MODIFY COLUMN estado ENUM('PENDIENTE','EN_PROCESO','ATENDIDO','CERRADO','RECHAZADO','DERIVADO') NOT NULL DEFAULT 'PENDIENTE',
  ADD UNIQUE KEY uq_reclamo_codigo (codigo_seguimiento),
  ADD KEY fk_reclamo_tipo (id_tipo),
  ADD KEY idx_reclamo_original (id_reclamo_original),
  ADD CONSTRAINT fk_reclamo_tipo FOREIGN KEY (id_tipo) REFERENCES tipo_reclamo (id_tipo) ON UPDATE CASCADE,
  ADD CONSTRAINT fk_reclamo_original FOREIGN KEY (id_reclamo_original) REFERENCES reclamo (id_reclamo) ON DELETE SET NULL ON UPDATE CASCADE;

-- ---------------------------------------------------------------------------
-- 4. Parametros del portal
-- ---------------------------------------------------------------------------
INSERT INTO parametro (clave, valor, descripcion) VALUES
  ('portal_consultas_por_minuto', '5', 'Intentos de consulta de reclamo por minuto y por IP'),
  ('portal_reclamos_por_10min', '3', 'Reclamos ciudadanos permitidos por IP en 10 minutos'),
  ('portal_espera_minima_seg', '3', 'Segundos minimos de permanencia en el formulario publico')
ON DUPLICATE KEY UPDATE descripcion = VALUES(descripcion);
