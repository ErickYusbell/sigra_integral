-- SIGRA: el catalogo del mapa se limita al distrito de Pampas y muestra el
-- barrio en las avenidas largas. Agrega la etiqueta visible.
USE sigra_db;

ALTER TABLE calle_mapa
    ADD COLUMN etiqueta VARCHAR(160) DEFAULT NULL
    COMMENT 'Nombre visible; avenida larga o tramo recortado con su barrio'
    AFTER nombre;
