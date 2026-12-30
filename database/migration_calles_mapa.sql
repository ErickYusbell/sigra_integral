-- SIGRA: catalogo de calles del mapa (red vial OpenStreetMap con sector asignado).
-- Las calles del catalogo son solo para el mapa; no se programan ni reemplazan a `via`.
USE sigra_db;

CREATE TABLE IF NOT EXISTS calle_mapa (
    id_calle INT(11) NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(120) DEFAULT NULL,
    etiqueta VARCHAR(160) DEFAULT NULL COMMENT 'Nombre visible; avenida larga o tramo recortado con su barrio',
    clave VARCHAR(120) DEFAULT NULL COMMENT 'Nombre normalizado para busquedas',
    tipo_via ENUM('CALLE','AVENIDA','JIRON','PASAJE','PROLONGACION','OTRO') DEFAULT NULL,
    highway VARCHAR(30) DEFAULT NULL,
    id_sector INT(11) DEFAULT NULL,
    origen_sector ENUM('SIGRA','ESTIMADO') DEFAULT NULL,
    dist_sector_m DECIMAL(7,1) DEFAULT NULL COMMENT 'Distancia al ancla de sector mas cercana',
    geometria LONGTEXT NOT NULL,
    actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_calle),
    KEY idx_calle_mapa_clave (clave),
    KEY idx_calle_mapa_sector (id_sector),
    CONSTRAINT fk_calle_mapa_sector FOREIGN KEY (id_sector) REFERENCES sector (id_sector) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Origen de los datos: assets/data/calles-pampas.geojson (© OpenStreetMap).
-- Recarga: C:\xampp\php\php.exe database\importar_calles_mapa.php --aplicar
