-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: sigra_integral_db
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `alerta_medicion`
--

DROP TABLE IF EXISTS `alerta_medicion`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `alerta_medicion` (
  `id_alerta` int(11) NOT NULL AUTO_INCREMENT,
  `fecha` datetime NOT NULL DEFAULT current_timestamp(),
  `tipo` varchar(40) NOT NULL,
  `severidad` enum('BAJA','MEDIA','ALTA','CRITICA') NOT NULL DEFAULT 'MEDIA',
  `estado` enum('ABIERTA','EN_ATENCION','ATENDIDA','DESCARTADA') NOT NULL DEFAULT 'ABIERTA',
  `id_punto` int(11) DEFAULT NULL,
  `id_sector` int(11) DEFAULT NULL,
  `mensaje` text NOT NULL,
  `atendido_por` int(11) DEFAULT NULL,
  `fecha_atencion` datetime DEFAULT NULL,
  `motivo_cierre` text DEFAULT NULL,
  PRIMARY KEY (`id_alerta`),
  KEY `idx_alerta_estado` (`estado`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `alerta_medicion`
--

LOCK TABLES `alerta_medicion` WRITE;
/*!40000 ALTER TABLE `alerta_medicion` DISABLE KEYS */;
INSERT INTO `alerta_medicion` VALUES (1,'2026-12-29 00:00:00','CONSUMO_ALTO','ALTA','ABIERTA',1,2,'Medidor MED-002 consumo 45% por encima del promedio sectorial',NULL,NULL,NULL),(2,'2026-12-24 00:00:00','CONSUMO_ALTO','MEDIA','EN_ATENCION',3,7,'Medidor MED-003 consumo 30% superior al registrado anterior',1,'2026-12-29 00:00:00','Se verificó la conexión, OK'),(3,'2026-12-14 00:00:00','CONSUMO_ALTO','BAJA','DESCARTADA',5,10,'Medidor MED-005 lectura inconsistente, se recomienda revisión',2,'2026-12-19 00:00:00','Verificación manual OK, lectura correcta');
/*!40000 ALTER TABLE `alerta_medicion` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `punto_medicion`
--

DROP TABLE IF EXISTS `punto_medicion`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `punto_medicion` (
  `id_punto` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(120) NOT NULL,
  `tipo` enum('CAPTACION','PTAP','RESERVORIO','SECTOR','CONEXION','OTRO') NOT NULL DEFAULT 'SECTOR',
  `id_infraestructura` int(11) DEFAULT NULL,
  `id_sector` int(11) DEFAULT NULL,
  `unidad` varchar(10) NOT NULL DEFAULT 'm3',
  `estado` enum('ACTIVO','INACTIVO') NOT NULL DEFAULT 'ACTIVO',
  `dato_simulado` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_punto`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `punto_medicion`
--

LOCK TABLES `punto_medicion` WRITE;
/*!40000 ALTER TABLE `punto_medicion` DISABLE KEYS */;
INSERT INTO `punto_medicion` VALUES (1,'Captación Chalampampa','CAPTACION',1,1,'m3/h','ACTIVO',1),(2,'PTAP Pampas','PTAP',2,2,'m3/h','ACTIVO',1),(3,'Reservorio Centro','RESERVORIO',3,2,'m3','ACTIVO',1),(4,'Sector San Francisco','SECTOR',4,7,'m3','ACTIVO',1);
/*!40000 ALTER TABLE `punto_medicion` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `decision_operativa`
--

DROP TABLE IF EXISTS `decision_operativa`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `decision_operativa` (
  `id_decision` int(11) NOT NULL AUTO_INCREMENT,
  `fecha` datetime NOT NULL DEFAULT current_timestamp(),
  `tipo` enum('CORTE','CISTERNA','REPARACION','CALIBRACION','AVISO','OTRO') NOT NULL DEFAULT 'OTRO',
  `descripcion` text NOT NULL,
  `sustento` text DEFAULT NULL,
  `estado` enum('PROPUESTA','APROBADA','EJECUTADA','RECHAZADA') NOT NULL DEFAULT 'PROPUESTA',
  `id_corte` int(11) DEFAULT NULL,
  `creado_por` int(11) DEFAULT NULL,
  `aprobado_por` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_decision`),
  KEY `idx_decision_fecha` (`fecha`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `decision_operativa`
--

LOCK TABLES `decision_operativa` WRITE;
/*!40000 ALTER TABLE `decision_operativa` DISABLE KEYS */;
INSERT INTO `decision_operativa` VALUES (1,'2026-12-29 22:41:39','CORTE','Activar corte programado sector 1 y 2','Mantenimiento de main programado','EJECUTADA',1,1,1),(2,'2026-12-29 22:41:39','CISTERNA','Despachar camión cisterna a sector 3','Emergencia por rotura de tubería','EJECUTADA',2,2,2),(3,'2026-12-29 22:41:39','REPARACION','Reparar fuga en Jr. Lima','Rotura main detectada','EJECUTADA',3,3,1);
/*!40000 ALTER TABLE `decision_operativa` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-29 17:10:05
