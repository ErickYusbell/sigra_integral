-- Personal del servicio de agua por tarea (además de las cuadrillas de cisterna).
-- Corrige el estado vacío de integrantes ya registrados y agrega responsables de cada tarea.

UPDATE personal_campo SET estado = 'ACTIVO' WHERE estado = '';

INSERT INTO personal_campo (dni, nombres, apellidos, telefono, cargo_habitual, estado) VALUES
('43852176', 'Marisol', 'Cconislla Vargas', '966120341', 'JEFE_AGUA', 'ACTIVO'),
('42908715', 'Nilton', 'Peralta Ccahuana', '951338204', 'OPERADOR', 'ACTIVO'),
('43655421', 'Gregorio', 'Soto Paquiyauri', '962551870', 'FONTANERO', 'ACTIVO'),
('44120863', 'Yovana', 'Mallqui Torres', '956412733', 'LECTORISTA', 'ACTIVO'),
('44771309', 'Ana Maria', 'Ccanto Rojas', '957320118', 'CALIDAD', 'ACTIVO'),
('43319840', 'Wilmer', 'Rojas Sullca', '954770219', 'ALMACEN', 'ACTIVO'),
('44562718', 'Lucia', 'Chavez Poma', '965108342', 'ATENCION', 'ACTIVO'),
('42187650', 'Julian', 'Palomino Arango', '953770192', 'SUPERVISOR', 'ACTIVO')
ON DUPLICATE KEY UPDATE
  nombres = VALUES(nombres),
  apellidos = VALUES(apellidos),
  telefono = VALUES(telefono),
  cargo_habitual = VALUES(cargo_habitual),
  estado = VALUES(estado);
