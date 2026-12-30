-- SIGRA: soporte de sincronización/conexión con Odoo (solo visión, SIGRA -> Odoo)
-- Ejecutar sobre sigra_db cuando MySQL esté disponible.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS odoo_sync_map (
  id_map INT(11) NOT NULL AUTO_INCREMENT,
  entidad VARCHAR(50) NOT NULL,              -- camion, personal_campo, cuadrilla, punto_carga, sector, via, incidente, autorizacion_camion, registro_limpieza, programacion, viaje, atencion_via
  id_sigra VARCHAR(50) NOT NULL,
  odoo_model VARCHAR(100) NOT NULL,          -- fleet.vehicle, hr.employee, maintenance.team, maintenance.request, sigra.punto.carga, etc.
  id_odoo INT(11) NOT NULL,
  hash_sigra CHAR(40) NULL,
  ultima_sync DATETIME NULL,
  PRIMARY KEY (id_map),
  UNIQUE KEY uq_sync_entidad_sigra (entidad, id_sigra),
  UNIQUE KEY uq_sync_model_odoo (odoo_model, id_odoo),
  KEY idx_sync_entidad (entidad)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS odoo_sync_outbox (
  id_outbox BIGINT(20) NOT NULL AUTO_INCREMENT,
  entidad VARCHAR(50) NOT NULL,
  id_sigra VARCHAR(50) NOT NULL,
  accion ENUM('UPSERT','DELETE') NOT NULL DEFAULT 'UPSERT',
  payload_json LONGTEXT NULL,
  estado ENUM('PENDIENTE','ENVIADO','ERROR') NOT NULL DEFAULT 'PENDIENTE',
  intentos INT(11) NOT NULL DEFAULT 0,
  ultimo_error TEXT NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  procesado_en DATETIME NULL,
  PRIMARY KEY (id_outbox),
  KEY idx_outbox_estado (estado, creado_en),
  KEY idx_outbox_entidad (entidad, id_sigra)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
