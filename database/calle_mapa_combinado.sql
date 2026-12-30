-- Tabla calle_mapa combinada: perimetro + urbano
-- Primero, usar datos del perimetro (ya importados)
-- Segundo, agregar datos del urbano

USE sigra_integral_db;

-- Insertar datos del backup urbano (IDs 379-449)
-- Estos IDs son menores que los actuales (514-576), pero al no existir conflictto con el AUTO_INCREMENT, se insertarán correctamente

-- Extraer INSERT del backup urbano y ejecutar
SOURCE C:/xampp/htdocs/sigra_integral/database/backups/calle_mapa_urbano_20261111.sql;

