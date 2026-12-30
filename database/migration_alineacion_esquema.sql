-- SIGRA: alineacion de esquema de tablas de medicion/decisiones con el codigo de los modulos
-- Corrige: alerta_medicion (id_medidor, estados), punto_medicion (volumen_anual_m3, tipo FUENTE),
--          decision_operativa (periodo, id_sector, decision, accion, prioridad, perdida, generado_por).
-- Ejecutar sobre sigra_integral_db. Respalde la base antes de aplicar.
SET NAMES utf8mb4;

-- ---------------------------------------------------------------------------
-- 1) alerta_medicion: agregar id_medidor y estados PENDIENTE/ATENDIDO/CERRADO
-- ---------------------------------------------------------------------------
ALTER TABLE alerta_medicion
    ADD COLUMN IF NOT EXISTS id_medidor INT(11) NULL AFTER id_sector,
    ADD KEY IF NOT EXISTS idx_alerta_medidor (id_medidor);

-- El enum se amplia primero para poder convertir los valores antiguos sin perderlos.
ALTER TABLE alerta_medicion
    MODIFY estado ENUM('ABIERTA','EN_ATENCION','ATENDIDA','DESCARTADA','PENDIENTE','ATENDIDO','CERRADO') NOT NULL DEFAULT 'ABIERTA';

UPDATE alerta_medicion SET estado = 'PENDIENTE' WHERE estado = 'ABIERTA';
UPDATE alerta_medicion SET estado = 'ATENDIDO' WHERE estado IN ('EN_ATENCION','ATENDIDA');
UPDATE alerta_medicion SET estado = 'CERRADO' WHERE estado = 'DESCARTADA';

ALTER TABLE alerta_medicion
    MODIFY estado ENUM('PENDIENTE','ATENDIDO','CERRADO') NOT NULL DEFAULT 'PENDIENTE';

-- Coherencia: vincular la alerta del sector 2 a su primer medidor real y
-- quitar referencias a series inexistentes en los mensajes.
UPDATE alerta_medicion
   SET id_medidor = (SELECT MIN(m.id_medidor) FROM medidor m
                       JOIN padron_suministro ps ON ps.id_suministro = m.id_suministro
                       JOIN via v ON v.id_via = ps.id_via
                      WHERE v.id_sector = alerta_medicion.id_sector),
       mensaje = (SELECT CONCAT('Medidor ', m.numero_serie, ' con consumo 45% por encima del promedio del sector')
                    FROM medidor m
                    JOIN padron_suministro ps ON ps.id_suministro = m.id_suministro
                    JOIN via v ON v.id_via = ps.id_via
                   WHERE v.id_sector = alerta_medicion.id_sector
                   ORDER BY m.id_medidor LIMIT 1)
 WHERE id_alerta = 1
   AND EXISTS (SELECT 1 FROM medidor m
                 JOIN padron_suministro ps ON ps.id_suministro = m.id_suministro
                 JOIN via v ON v.id_via = ps.id_via
                WHERE v.id_sector = alerta_medicion.id_sector);

UPDATE alerta_medicion
   SET mensaje = 'Consumo 30% superior al registrado anteriormente en el sector San Francisco'
 WHERE id_alerta = 2;
UPDATE alerta_medicion
   SET mensaje = 'Lectura inconsistente en el sector El Porvenir; se recomienda revision'
 WHERE id_alerta = 3;

-- ---------------------------------------------------------------------------
-- 2) punto_medicion: volumen anual y tipo FUENTE
-- ---------------------------------------------------------------------------
ALTER TABLE punto_medicion
    MODIFY tipo ENUM('CAPTACION','PTAP','RESERVORIO','SECTOR','CONEXION','FUENTE','OTRO') NOT NULL DEFAULT 'SECTOR',
    ADD COLUMN IF NOT EXISTS volumen_anual_m3 DECIMAL(14,2) NULL AFTER unidad;

-- La captacion y la planta son las fuentes de ingreso de los sectores 1 y 2.
UPDATE punto_medicion SET tipo = 'FUENTE', volumen_anual_m3 = 180000 WHERE id_punto = 1 AND nombre = 'Captación Chalampampa';
UPDATE punto_medicion SET tipo = 'FUENTE', volumen_anual_m3 = 264000 WHERE id_punto = 2 AND nombre = 'PTAP Pampas';

-- El sector 3 (Yacuraquina) no tenia punto de medicion de fuente.
INSERT INTO punto_medicion (nombre, tipo, id_infraestructura, id_sector, unidad, volumen_anual_m3, estado, dato_simulado)
SELECT 'Macromedidor Yacuraquina', 'FUENTE', NULL, 3, 'm3', 216000, 'ACTIVO', 1
  FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM punto_medicion WHERE nombre = 'Macromedidor Yacuraquina');

-- El reservorio es almacenamiento, no fuente de ingreso.
UPDATE punto_medicion SET tipo = 'RESERVORIO' WHERE id_punto = 3 AND nombre = 'Reservorio Centro';

-- ---------------------------------------------------------------------------
-- 3) decision_operativa: nueva estructura (periodo, id_sector, decision, ...)
-- ---------------------------------------------------------------------------
DROP TABLE IF EXISTS decision_operativa_v2;
CREATE TABLE decision_operativa_v2 (
    id_decision INT(11) NOT NULL AUTO_INCREMENT,
    periodo VARCHAR(7) NOT NULL,
    id_sector INT(11) NULL,
    decision ENUM('NINGUNA','MONITOR_REFORZADO','INTERVENCION') NOT NULL DEFAULT 'NINGUNA',
    accion TEXT NULL,
    prioridad ENUM('BAJA','MEDIA','ALTA') NOT NULL DEFAULT 'BAJA',
    perdida_pct DECIMAL(8,2) NULL,
    volumen_perdido_m3 DECIMAL(14,2) NULL,
    generado_por INT(11) NULL,
    fecha_generacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_decision),
    UNIQUE KEY uq_decision_periodo_sector (periodo, id_sector),
    KEY idx_decision_fecha (fecha_generacion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Migrar las decisiones historicas: se toma el primer sector del corte asociado
-- y el porcentaje/volumen del balance del mismo periodo y sector si existe.
INSERT INTO decision_operativa_v2
    (periodo, id_sector, decision, accion, prioridad, perdida_pct, volumen_perdido_m3, generado_por, fecha_generacion)
SELECT DATE_FORMAT(d.fecha, '%Y-%m'),
       (SELECT MIN(cs.id_sector) FROM corte_sector cs WHERE cs.id_corte = d.id_corte),
       CASE d.tipo WHEN 'REPARACION' THEN 'MONITOR_REFORZADO' ELSE 'INTERVENCION' END,
       d.descripcion,
       CASE d.tipo WHEN 'REPARACION' THEN 'MEDIA' ELSE 'ALTA' END,
       b.perdida_pct,
       b.perdida_m3,
       d.creado_por,
       d.fecha
  FROM decision_operativa d
  LEFT JOIN balance_sector b
         ON b.id_sector = (SELECT MIN(cs.id_sector) FROM corte_sector cs WHERE cs.id_corte = d.id_corte)
        AND b.periodo = DATE_FORMAT(d.fecha, '%Y-%m');

DROP TABLE decision_operativa;
RENAME TABLE decision_operativa_v2 TO decision_operativa;
