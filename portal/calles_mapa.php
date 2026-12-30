<?php
// Red vial del mapa para el portal y el panel interno.
// Datos publicos (calles y sectores), sin informacion de personas.
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/mapa.php';

header('Content-Type: application/geo+json; charset=utf-8');
header('Cache-Control: public, max-age=300');

echo json_encode(mapaCallesRed(getDB()), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
