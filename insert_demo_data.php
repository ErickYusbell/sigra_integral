<?php
// Demo data insertion for SIGRA Integral
// Run this file in a browser (or via CLI) after ensuring XAMPP MySQL is up.
// Adjust DB credentials if needed.

$host = 'localhost';
$db   = 'sigra_integral_db';
$user = 'root';
$pass = '';   // XAMPP default: empty password
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);

    // 1) Insert into padron_suministro (4 supplies)
    $pdo->beginTransaction();

    // Helper to insert supply and get ID
    function insert_suministro($pdo, $codigo, $titular, $dni, $direccion, $id_via) {
        $stmt = $pdo->prepare("
            INSERT INTO padron_suministro (codigo_suministro, titular, dni, direccion, id_via, estado, fecha_alta)
            VALUES (:codigo, :titular, :dni, :direccion, :id_via, 'ACTIVE', CURDATE())
        ");
        $stmt->execute([
            ':codigo' => $codigo,
            ':titular' => $titular,
            ':dni' => $dni,
            ':direccion' => $direccion,
            ':id_via' => $id_via,
        ]);
        return $pdo->lastInsertId();
    }

    // Via IDs assumed exist; use placeholder 1 for demo; real FK may exist
    $s1 = insert_suministro($pdo, 'SUP001', 'Juan Pérez', '12345678', 'Jirón de la Flores 101', 1);
    $s2 = insert_suministro($pdo, 'SUP002', 'María Gómez', '87654321', 'Av. Principal 500', 1);
    $s3 = insert_suministro($pdo, 'SUP003', 'Luis Rojas', '11223344', 'Calle Secundaria 30', 1);
    $s4 = insert_suministro($pdo, 'SUP004', 'Carla Mendoza', '44332211', 'Pasaje Nueva 10', 1);

    // 2) Insert medidores linked to each supply
    function insert_medidor($pdo, $id_suministro, $serie, $marca, $diametro, $fecha_instal, $lectura_inicial) {
        $stmt = $pdo->prepare("
            INSERT INTO medidor (id_suministro, numero_serie, marca, diametro_mm, estado, fecha_instalacion, lectura_inicial)
            VALUES (:id_suministro, :serie, :marca, :diametro, 'INSTALADO', :fecha_instal, :lectura_inicial)
        ");
        $stmt->execute([
            ':id_suministro' => $id_suministro,
            ':serie' => $serie,
            ':marca' => $marca,
            ':diametro' => $diametro,
            ':fecha_instal' => $fecha_instal,
            ':lectura_inicial' => $lectura_inicial,
        ]);
    }

    insert_medidor($pdo, $s1, 'MED-001', 'BrandA', 15, date('Y-m-d', strtotime('-365 days')), 0);
    insert_medidor($pdo, $s2, 'MED-002', 'BrandB', 20, date('Y-m-d', strtotime('-300 days')), 0);
    insert_medidor($pdo, $s3, 'MED-003', 'BrandC', 25, date('Y-m-d', strtotime('-200 days')), 0);
    insert_medidor($pdo, $s4, 'MED-004', 'BrandD', 30, date('Y-m-d', strtotime('-100 days')), 0);

    // 3) Insert lecturas (readings) for each meter, using SIMULADA source
    function insert_lectura($pdo, $id_medidor, $fecha, $lectura_m3, $consumo_m3, $fuente) {
        $stmt = $pdo->prepare("
            INSERT INTO lectura_medidor (id_medidor, fecha_lectura, lectura_m3, consumo_m3, fuente)
            VALUES (:id_medidor, :fecha, :lectura_m3, :consumo_m3, :fuente)
        ");
        $stmt->execute([
            ':id_medidor' => $id_medidor,
            ':fecha' => $fecha,
            ':lectura_m3' => $lectura_m3,
            ':consumo_m3' => $consumo_m3,
            ':fuente' => $fuente,
        ]);
    }

    // Insert a recent simulated reading for each meter
    $today = date('Y-m-d');
    insert_lectura($pdo, 1, $today, 12.50, 3.20, 'SIMULADA');
    insert_lectura($pdo, 2, $today, 15.80, 4.10, 'SIMULADA');
    insert_lectura($pdo, 3, $today, 9.30, 2.50, 'SIMULADA');
    insert_lectura($pdo, 4, $today, 20.10, 5.30, 'SIMULADA');

    $pdo->commit();
    echo "Datos de prueba insertados correctamente.";
} catch (\PDOException $e) {
    // Rollback on error
    $pdo->rollBack();
    echo "Error al insertar datos: " . $e->getMessage();
}
?>