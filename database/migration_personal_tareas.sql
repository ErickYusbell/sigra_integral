-- Migración: el personal del servicio de agua no es solo de cisternas.
-- Se amplían las tareas (cargo_habitual) para registrar al personal encargado
-- de operación, calidad, lecturas, almacén, atención y gestión.
-- Aplicar sobre sigra_integral_db.

ALTER TABLE personal_campo
  MODIFY COLUMN cargo_habitual ENUM(
    'JEFE_AGUA',
    'OPERADOR',
    'FONTANERO',
    'LECTORISTA',
    'CALIDAD',
    'ALMACEN',
    'ATENCION',
    'SUPERVISOR',
    'CHOFER',
    'AYUDANTE'
  ) NOT NULL DEFAULT 'AYUDANTE';
