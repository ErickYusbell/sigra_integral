-- SIGRA INTEGRAL v2 (alineación a flujo completo) - control/aprobación/auditoría/demo
-- Ejecutar sobre sigra_integral_db (idempotente donde es posible).
SET NAMES utf8mb4;

ALTER TABLE corte_servicio MODIFY estado ENUM('PENDIENTE_APROBACION','PROGRAMADO','ACTIVO','CERRADO','CANCELADO','RECHAZADO') NOT NULL DEFAULT 'PENDIENTE_APROBACION';
ALTER TABLE corte_servicio ADD COLUMN IF NOT EXISTS aprobado_por INT(11) NULL;
ALTER TABLE corte_servicio ADD COLUMN IF NOT EXISTS fecha_aprobacion DATETIME NULL;
ALTER TABLE corte_servicio ADD COLUMN IF NOT EXISTS ratificado_por INT(11) NULL;
ALTER TABLE corte_servicio ADD COLUMN IF NOT EXISTS fecha_ratificacion DATETIME NULL;
ALTER TABLE corte_servicio ADD COLUMN IF NOT EXISTS origen_registro ENUM('OPERADOR','SISTEMA') NOT NULL DEFAULT 'OPERADOR';

ALTER TABLE reclamo ADD COLUMN IF NOT EXISTS fecha_atencion DATETIME NULL;
ALTER TABLE reclamo ADD COLUMN IF NOT EXISTS fecha_respuesta DATETIME NULL;
ALTER TABLE reclamo ADD COLUMN IF NOT EXISTS prioridad ENUM('BAJA','MEDIA','ALTA','CRITICA') NOT NULL DEFAULT 'MEDIA';

ALTER TABLE padron_suministro ADD COLUMN IF NOT EXISTS dato_simulado TINYINT(1) NOT NULL DEFAULT 1;
ALTER TABLE medidor ADD COLUMN IF NOT EXISTS dato_simulado TINYINT(1) NOT NULL DEFAULT 1;
ALTER TABLE lectura_medidor ADD COLUMN IF NOT EXISTS estado_validacion ENUM('PENDIENTE','VALIDADA','OBSERVADA','ANULADA') NOT NULL DEFAULT 'PENDIENTE';
ALTER TABLE infraestructura ADD COLUMN IF NOT EXISTS dato_simulado TINYINT(1) NOT NULL DEFAULT 1;

CREATE TABLE IF NOT EXISTS decision_operativa (
  id_decision INT(11) NOT NULL AUTO_INCREMENT,
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  tipo ENUM('CORTE','CISTERNA','REPARACION','CALIBRACION','AVISO','OTRO') NOT NULL DEFAULT 'OTRO',
  descripcion TEXT NOT NULL,
  sustento TEXT NULL,
  estado ENUM('PROPUESTA','APROBADA','EJECUTADA','RECHAZADA') NOT NULL DEFAULT 'PROPUESTA',
  id_corte INT(11) NULL,
  creado_por INT(11) NULL,
  aprobado_por INT(11) NULL,
  PRIMARY KEY (id_decision),
  KEY idx_decision_fecha (fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS auditoria_evento (
  id_evento INT(11) NOT NULL AUTO_INCREMENT,
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_usuario INT(11) NULL,
  modulo VARCHAR(60) NOT NULL,
  accion VARCHAR(40) NOT NULL,
  entidad VARCHAR(60) NULL,
  id_entidad VARCHAR(40) NULL,
  detalle TEXT NULL,
  PRIMARY KEY (id_evento),
  KEY idx_aud_fecha (fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Marcado demo existente
UPDATE infraestructura SET dato_simulado=1;
UPDATE padron_suministro SET dato_simulado=1;
UPDATE medidor SET dato_simulado=1;
UPDATE lectura_medidor SET estado_validacion='PENDIENTE' WHERE fuente='SIMULADA';
