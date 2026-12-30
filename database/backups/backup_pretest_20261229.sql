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
  `estado` enum('PENDIENTE','ATENDIDO','CERRADO') NOT NULL DEFAULT 'PENDIENTE',
  `id_punto` int(11) DEFAULT NULL,
  `id_sector` int(11) DEFAULT NULL,
  `id_medidor` int(11) DEFAULT NULL,
  `mensaje` text NOT NULL,
  `atendido_por` int(11) DEFAULT NULL,
  `fecha_atencion` datetime DEFAULT NULL,
  `motivo_cierre` text DEFAULT NULL,
  PRIMARY KEY (`id_alerta`),
  KEY `idx_alerta_estado` (`estado`),
  KEY `idx_alerta_medidor` (`id_medidor`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `alerta_medicion`
--

LOCK TABLES `alerta_medicion` WRITE;
/*!40000 ALTER TABLE `alerta_medicion` DISABLE KEYS */;
INSERT INTO `alerta_medicion` VALUES (1,'2026-12-29 00:00:00','CONSUMO_ALTO','ALTA','PENDIENTE',1,2,10,'Medidor MTR-PAMP-05010 con consumo 45% por encima del promedio del sector',NULL,NULL,NULL),(2,'2026-12-24 00:00:00','CONSUMO_ALTO','MEDIA','ATENDIDO',3,7,NULL,'Consumo 30% superior al registrado anteriormente en el sector San Francisco',1,'2026-12-29 00:00:00','Se verificó la conexión, OK'),(3,'2026-12-14 00:00:00','CONSUMO_ALTO','BAJA','CERRADO',5,10,NULL,'Lectura inconsistente en el sector El Porvenir; se recomienda revision',2,'2026-12-19 00:00:00','Verificación manual OK, lectura correcta');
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
  `tipo` enum('CAPTACION','PTAP','RESERVORIO','SECTOR','CONEXION','FUENTE','OTRO') NOT NULL DEFAULT 'SECTOR',
  `id_infraestructura` int(11) DEFAULT NULL,
  `id_sector` int(11) DEFAULT NULL,
  `unidad` varchar(10) NOT NULL DEFAULT 'm3',
  `volumen_anual_m3` decimal(14,2) DEFAULT NULL,
  `estado` enum('ACTIVO','INACTIVO') NOT NULL DEFAULT 'ACTIVO',
  `dato_simulado` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_punto`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `punto_medicion`
--

LOCK TABLES `punto_medicion` WRITE;
/*!40000 ALTER TABLE `punto_medicion` DISABLE KEYS */;
INSERT INTO `punto_medicion` VALUES (1,'Captación Chalampampa','FUENTE',1,1,'m3/h',180000.00,'ACTIVO',1),(2,'PTAP Pampas','FUENTE',2,2,'m3/h',264000.00,'ACTIVO',1),(3,'Reservorio Centro','RESERVORIO',3,2,'m3',NULL,'ACTIVO',1),(4,'Sector San Francisco','SECTOR',4,7,'m3',NULL,'ACTIVO',1),(5,'Macromedidor Yacuraquina','FUENTE',NULL,3,'m3',216000.00,'ACTIVO',1);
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
  `periodo` varchar(7) NOT NULL,
  `id_sector` int(11) DEFAULT NULL,
  `decision` enum('NINGUNA','MONITOR_REFORZADO','INTERVENCION') NOT NULL DEFAULT 'NINGUNA',
  `accion` text DEFAULT NULL,
  `prioridad` enum('BAJA','MEDIA','ALTA') NOT NULL DEFAULT 'BAJA',
  `perdida_pct` decimal(8,2) DEFAULT NULL,
  `volumen_perdido_m3` decimal(14,2) DEFAULT NULL,
  `generado_por` int(11) DEFAULT NULL,
  `fecha_generacion` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_decision`),
  UNIQUE KEY `uq_decision_periodo_sector` (`periodo`,`id_sector`),
  KEY `idx_decision_fecha` (`fecha_generacion`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `decision_operativa`
--

LOCK TABLES `decision_operativa` WRITE;
/*!40000 ALTER TABLE `decision_operativa` DISABLE KEYS */;
INSERT INTO `decision_operativa` VALUES (1,'2026-12',1,'INTERVENCION','Activar corte programado sector 1 y 2','ALTA',10.00,1500.00,1,'2026-12-29 22:41:39'),(2,'2026-12',3,'INTERVENCION','Despachar camión cisterna a sector 3','ALTA',10.00,1800.00,2,'2026-12-29 22:41:39'),(3,'2026-12',7,'MONITOR_REFORZADO','Reparar fuga en Jr. Lima','MEDIA',NULL,NULL,3,'2026-12-29 22:41:39');
/*!40000 ALTER TABLE `decision_operativa` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `balance_sector`
--

DROP TABLE IF EXISTS `balance_sector`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `balance_sector` (
  `id_balance` int(11) NOT NULL AUTO_INCREMENT,
  `periodo` varchar(7) NOT NULL,
  `id_sector` int(11) NOT NULL,
  `volumen_ingresado_m3` decimal(14,2) DEFAULT NULL,
  `volumen_medido_m3` decimal(14,2) DEFAULT NULL,
  `perdida_m3` decimal(14,2) DEFAULT NULL,
  `perdida_pct` decimal(8,2) DEFAULT NULL,
  `observacion` text DEFAULT NULL,
  `dato_simulado` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_balance`),
  UNIQUE KEY `uq_balance` (`periodo`,`id_sector`)
) ENGINE=InnoDB AUTO_INCREMENT=40 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `balance_sector`
--

LOCK TABLES `balance_sector` WRITE;
/*!40000 ALTER TABLE `balance_sector` DISABLE KEYS */;
INSERT INTO `balance_sector` VALUES (1,'2026-12',1,15000.00,15.10,14984.90,99.90,'Actualizado automáticamente',0),(2,'2026-12',2,22000.00,0.00,22000.00,100.00,'Actualizado automáticamente',0),(3,'2026-12',3,18000.00,0.00,18000.00,100.00,'Actualizado automáticamente',0),(4,'2026-12',11,0.00,0.00,0.00,0.00,'Actualizado automáticamente',0),(5,'2026-12',6,0.00,0.00,0.00,0.00,'Actualizado automáticamente',0),(7,'2026-12',10,0.00,0.00,0.00,0.00,'Actualizado automáticamente',0),(8,'2026-12',9,0.00,0.00,0.00,0.00,'Actualizado automáticamente',0),(9,'2026-12',13,0.00,0.00,0.00,0.00,'Actualizado automáticamente',0),(10,'2026-12',4,0.00,0.00,0.00,0.00,'Actualizado automáticamente',0),(12,'2026-12',7,0.00,0.00,0.00,0.00,'Actualizado automáticamente',0),(13,'2026-12',12,0.00,0.00,0.00,0.00,'Actualizado automáticamente',0),(14,'2026-12',8,0.00,0.00,0.00,0.00,'Actualizado automáticamente',0);
/*!40000 ALTER TABLE `balance_sector` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `zona_abastecimiento`
--

DROP TABLE IF EXISTS `zona_abastecimiento`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `zona_abastecimiento` (
  `id_zona` int(11) NOT NULL AUTO_INCREMENT,
  `id_sector` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `dias` varchar(50) DEFAULT NULL,
  `hora_inicio` time DEFAULT NULL,
  `hora_fin` time DEFAULT NULL,
  `estado` enum('ACTIVO','INACTIVO') NOT NULL DEFAULT 'ACTIVO',
  PRIMARY KEY (`id_zona`),
  KEY `fk_zona_sector` (`id_sector`),
  CONSTRAINT `fk_zona_sector` FOREIGN KEY (`id_sector`) REFERENCES `sector` (`id_sector`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `zona_abastecimiento`
--

LOCK TABLES `zona_abastecimiento` WRITE;
/*!40000 ALTER TABLE `zona_abastecimiento` DISABLE KEYS */;
INSERT INTO `zona_abastecimiento` VALUES (1,1,'Zona A - Chalampampa','LUN-MAR-MIE','08:00:00','14:00:00','ACTIVO'),(2,2,'Zona B - Pampas Centro','JUE-VIE-SAB','09:00:00','15:00:00','ACTIVO'),(3,3,'Zona C - Yacuraquina','LUN-MIE-VIE','07:00:00','13:00:00','ACTIVO'),(4,7,'Zona D - San Francisco','MAR-JUE-SAB','10:00:00','16:00:00','ACTIVO'),(5,8,'Zona E - Santa Cruz','LUN-MIE-VIE','08:30:00','14:30:00','ACTIVO');
/*!40000 ALTER TABLE `zona_abastecimiento` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `parametro`
--

DROP TABLE IF EXISTS `parametro`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `parametro` (
  `clave` varchar(50) NOT NULL,
  `valor` varchar(255) NOT NULL,
  `descripcion` varchar(200) DEFAULT NULL,
  `modificado_por` int(11) DEFAULT NULL,
  `fecha_modificacion` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`clave`),
  KEY `fk_param_usuario` (`modificado_por`),
  CONSTRAINT `fk_param_usuario` FOREIGN KEY (`modificado_por`) REFERENCES `usuario` (`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `parametro`
--

LOCK TABLES `parametro` WRITE;
/*!40000 ALTER TABLE `parametro` DISABLE KEYS */;
INSERT INTO `parametro` VALUES ('aviso_vencimiento_sanitario_dias','30','D??as antes del vencimiento de la autorizaci??n sanitaria para alertar',NULL,'2026-11-10 19:17:06'),('bloqueo_acceso_min','15','Minutos de bloqueo tras superar los intentos fallidos',NULL,'2026-11-10 19:17:06'),('dias_sin_atencion_alerta','7','D??as sin atenci??n de una v??a para alertar equidad',NULL,'2026-11-10 19:17:06'),('duracion_esperada_via_min','60','Duraci??n esperada por v??a para la alerta de silencio (RN-19)',NULL,'2026-11-10 19:17:06'),('duracion_minima_via_min','0','Duracion minima (min) de una atencion COMPLETA',NULL,'2026-11-10 18:20:57'),('horizonte_cronograma_dias','7','D??as de cronograma visible en el portal (RN-18)',NULL,'2026-11-10 19:17:06'),('inactividad_sesion_min','30','Minutos de inactividad antes de cerrar la sesi??n',NULL,'2026-11-10 19:17:06'),('intentos_acceso_fallidos','5','Intentos fallidos antes de bloquear el acceso',NULL,'2026-11-10 19:17:06'),('jornada_maxima_horas','8','Duraci??n m??xima de una jornada por cuadrilla',NULL,'2026-11-10 19:17:06'),('limpieza_cada_dias','7','D??as m??ximos entre limpiezas de un cami??n',NULL,'2026-11-10 19:17:06'),('margen_silencio_min','30','Margen (min) sobre la duracion esperada para alerta de silencio',NULL,'2026-11-10 18:04:20'),('plazo_atencion_reclamo_dias','3','D??as h??biles para atender un reclamo antes de alertar',NULL,'2026-11-10 19:17:06'),('plazo_correccion_operador_dias','7','Dias para que el Operador corrija un registro cerrado',NULL,'2026-11-10 18:04:20'),('portal_consultas_por_minuto','5','Intentos de consulta de reclamo por minuto y por IP',NULL,'2026-11-10 18:52:20'),('portal_espera_minima_seg','3','Segundos minimos de permanencia en el formulario publico',NULL,'2026-11-10 18:52:20'),('portal_reclamos_por_10min','3','Reclamos ciudadanos permitidos por IP en 10 minutos',NULL,'2026-11-10 18:52:20'),('retencion_contacto_dias','30','D??as tras el cierre para depurar el contacto del reclamo (RN-33)',NULL,'2026-11-10 19:17:06'),('tolerancia_puntualidad_min','15','Minutos de tolerancia para el inicio de una via',NULL,'2026-11-10 18:04:20');
/*!40000 ALTER TABLE `parametro` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lectura_medidor`
--

DROP TABLE IF EXISTS `lectura_medidor`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lectura_medidor` (
  `id_lectura` int(11) NOT NULL AUTO_INCREMENT,
  `id_medidor` int(11) NOT NULL,
  `fecha_lectura` date NOT NULL,
  `lectura_m3` decimal(12,2) NOT NULL,
  `consumo_m3` decimal(12,2) DEFAULT NULL,
  `observacion` varchar(200) DEFAULT NULL,
  `fuente` enum('REAL','SIMULADA') NOT NULL DEFAULT 'SIMULADA',
  `estado_validacion` enum('PENDIENTE','VALIDADA','OBSERVADA','ANULADA') NOT NULL DEFAULT 'PENDIENTE',
  `registrado_por` int(11) DEFAULT NULL,
  `validado_por` int(11) DEFAULT NULL,
  `fecha_validacion` datetime DEFAULT NULL,
  PRIMARY KEY (`id_lectura`),
  UNIQUE KEY `uq_lectura_medidor_fecha` (`id_medidor`,`fecha_lectura`),
  KEY `idx_lectura_fecha` (`fecha_lectura`),
  CONSTRAINT `fk_lec_med` FOREIGN KEY (`id_medidor`) REFERENCES `medidor` (`id_medidor`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=149 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lectura_medidor`
--

LOCK TABLES `lectura_medidor` WRITE;
/*!40000 ALTER TABLE `lectura_medidor` DISABLE KEYS */;
INSERT INTO `lectura_medidor` VALUES (1,1,'2026-07-01',9.35,6.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(2,1,'2026-08-01',22.35,13.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(3,1,'2026-09-01',28.35,6.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(4,1,'2026-10-01',42.35,14.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(5,1,'2026-11-01',53.35,11.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(6,1,'2026-12-01',61.35,8.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(7,2,'2026-07-01',31.97,7.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(8,2,'2026-08-01',41.97,10.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(9,2,'2026-09-01',49.97,8.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(10,2,'2026-10-01',65.97,16.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(11,2,'2026-11-01',73.97,8.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(12,2,'2026-12-01',84.97,11.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(13,3,'2026-07-01',23.20,16.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(14,3,'2026-08-01',38.20,15.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(15,3,'2026-09-01',46.20,8.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(16,3,'2026-10-01',60.20,14.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(17,3,'2026-11-01',77.20,17.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(18,3,'2026-12-01',95.20,18.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(19,4,'2026-07-01',15.63,11.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(20,4,'2026-08-01',33.63,18.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(21,4,'2026-09-01',46.63,13.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(22,4,'2026-10-01',59.63,13.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(23,4,'2026-11-01',73.63,14.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(24,4,'2026-12-01',88.63,15.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(25,5,'2026-07-01',40.44,11.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(26,5,'2026-08-01',52.44,12.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(27,5,'2026-09-01',64.44,12.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(28,5,'2026-10-01',75.44,11.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(29,5,'2026-11-01',94.44,19.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(30,5,'2026-12-01',116.44,22.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(31,6,'2026-07-01',23.01,14.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(32,6,'2026-08-01',38.01,15.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(33,6,'2026-09-01',51.01,13.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(34,6,'2026-10-01',67.01,16.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(35,6,'2026-11-01',85.01,18.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(36,6,'2026-12-01',100.01,15.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(37,7,'2026-07-01',23.39,17.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(38,7,'2026-08-01',35.39,12.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(39,7,'2026-09-01',56.39,21.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(40,7,'2026-10-01',68.39,12.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(41,7,'2026-11-01',89.39,21.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(42,7,'2026-12-01',113.39,24.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(43,8,'2026-07-01',11.49,7.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(44,8,'2026-08-01',20.49,9.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(45,8,'2026-09-01',35.49,15.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(46,8,'2026-10-01',45.49,10.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(47,8,'2026-11-01',54.49,9.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(48,8,'2026-12-01',62.49,8.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(49,9,'2026-07-01',25.00,8.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(50,9,'2026-08-01',37.00,12.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(51,9,'2026-09-01',45.00,8.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(52,9,'2026-10-01',59.00,14.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(53,9,'2026-11-01',66.00,7.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(54,9,'2026-12-01',74.00,8.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(55,10,'2026-07-01',16.64,8.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(56,10,'2026-08-01',30.64,14.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(57,10,'2026-09-01',42.64,12.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(58,10,'2026-10-01',53.64,11.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(59,10,'2026-11-01',65.64,12.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(60,10,'2026-12-01',78.64,13.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(61,11,'2026-07-01',21.49,13.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(62,11,'2026-08-01',31.49,10.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(63,11,'2026-09-01',40.49,9.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(64,11,'2026-10-01',55.49,15.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(65,11,'2026-11-01',67.49,12.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(66,11,'2026-12-01',84.49,17.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(67,12,'2026-07-01',35.73,10.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(68,12,'2026-08-01',49.73,14.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(69,12,'2026-09-01',64.73,15.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(70,12,'2026-10-01',83.73,19.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(71,12,'2026-11-01',98.73,15.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(72,12,'2026-12-01',111.73,13.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(73,13,'2026-07-01',38.40,14.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(74,13,'2026-08-01',54.40,16.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(75,13,'2026-09-01',69.40,15.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(76,13,'2026-10-01',84.40,15.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(77,13,'2026-11-01',100.40,16.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(78,13,'2026-12-01',120.40,20.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(79,14,'2026-07-01',23.36,12.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(80,14,'2026-08-01',37.36,14.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(81,14,'2026-09-01',53.36,16.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(82,14,'2026-10-01',67.36,14.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(83,14,'2026-11-01',86.36,19.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(84,14,'2026-12-01',106.36,20.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(85,15,'2026-07-01',27.80,6.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(86,15,'2026-08-01',41.80,14.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(87,15,'2026-09-01',48.80,7.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(88,15,'2026-10-01',58.80,10.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(89,15,'2026-11-01',71.80,13.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(90,15,'2026-12-01',85.80,14.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(91,16,'2026-07-01',9.79,7.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(92,16,'2026-08-01',22.79,13.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(93,16,'2026-09-01',37.79,15.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(94,16,'2026-10-01',51.79,14.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(95,16,'2026-11-01',66.79,15.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(96,16,'2026-12-01',73.79,7.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(97,17,'2026-07-01',24.11,11.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(98,17,'2026-08-01',37.11,13.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(99,17,'2026-09-01',50.11,13.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(100,17,'2026-10-01',64.11,14.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(101,17,'2026-11-01',76.11,12.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(102,17,'2026-12-01',89.11,13.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(103,18,'2026-07-01',41.11,11.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(104,18,'2026-08-01',50.11,9.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(105,18,'2026-09-01',67.11,17.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(106,18,'2026-10-01',81.11,14.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(107,18,'2026-11-01',90.11,9.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(108,18,'2026-12-01',110.11,20.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(109,19,'2026-07-01',21.57,16.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(110,19,'2026-08-01',32.57,11.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(111,19,'2026-09-01',50.57,18.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(112,19,'2026-10-01',61.57,11.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(113,19,'2026-11-01',76.57,15.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(114,19,'2026-12-01',91.57,15.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(115,20,'2026-07-01',30.01,13.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(116,20,'2026-08-01',48.01,18.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(117,20,'2026-09-01',60.01,12.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(118,20,'2026-10-01',75.01,15.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(119,20,'2026-11-01',89.01,14.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(120,20,'2026-12-01',104.01,15.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(121,21,'2026-07-01',22.75,13.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(122,21,'2026-08-01',37.75,15.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(123,21,'2026-09-01',58.75,21.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(124,21,'2026-10-01',70.75,12.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(125,21,'2026-11-01',88.75,18.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(126,21,'2026-12-01',109.75,21.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(127,22,'2026-07-01',37.51,13.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(128,22,'2026-08-01',48.51,11.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(129,22,'2026-09-01',60.51,12.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(130,22,'2026-10-01',74.51,14.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(131,22,'2026-11-01',80.51,6.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(132,22,'2026-12-01',86.51,6.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(133,23,'2026-07-01',22.32,15.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(134,23,'2026-08-01',35.32,13.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(135,23,'2026-09-01',46.32,11.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(136,23,'2026-10-01',58.32,12.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(137,23,'2026-11-01',71.32,13.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(138,23,'2026-12-01',81.32,10.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(139,24,'2026-07-01',25.08,10.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(140,24,'2026-08-01',39.08,14.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(141,24,'2026-09-01',51.08,12.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(142,24,'2026-10-01',60.08,9.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(143,24,'2026-11-01',70.08,10.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(144,24,'2026-12-01',88.08,18.00,'Lectura simulada para demostración','SIMULADA','PENDIENTE',NULL,NULL,NULL),(145,1,'2026-12-29',12.50,3.20,NULL,'SIMULADA','VALIDADA',1,1,'2026-12-29 00:00:00'),(146,2,'2026-12-29',15.80,4.10,NULL,'SIMULADA','VALIDADA',1,1,'2026-12-29 00:00:00'),(147,3,'2026-12-29',9.30,2.50,NULL,'SIMULADA','VALIDADA',1,1,'2026-12-29 00:00:00'),(148,4,'2026-12-29',20.10,5.30,NULL,'SIMULADA','VALIDADA',1,1,'2026-12-29 00:00:00');
/*!40000 ALTER TABLE `lectura_medidor` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `medidor`
--

DROP TABLE IF EXISTS `medidor`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `medidor` (
  `id_medidor` int(11) NOT NULL AUTO_INCREMENT,
  `id_suministro` int(11) NOT NULL,
  `numero_serie` varchar(40) NOT NULL,
  `marca` varchar(60) DEFAULT NULL,
  `diametro_mm` int(11) DEFAULT NULL,
  `estado` enum('INSTALADO','RETIRADO','DANADO') NOT NULL DEFAULT 'INSTALADO',
  `fecha_instalacion` date DEFAULT NULL,
  `lectura_inicial` decimal(12,2) NOT NULL DEFAULT 0.00,
  `dato_simulado` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_medidor`),
  UNIQUE KEY `uq_medidor_serie` (`numero_serie`),
  KEY `fk_med_padron` (`id_suministro`),
  CONSTRAINT `fk_med_padron` FOREIGN KEY (`id_suministro`) REFERENCES `padron_suministro` (`id_suministro`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `medidor`
--

LOCK TABLES `medidor` WRITE;
/*!40000 ALTER TABLE `medidor` DISABLE KEYS */;
INSERT INTO `medidor` VALUES (1,1,'MTR-PAMP-05001','Sensus',15,'INSTALADO','2026-06-17',3.35,1),(2,2,'MTR-PAMP-05002','Elster',15,'INSTALADO','2026-06-10',24.97,1),(3,3,'MTR-PAMP-05003','Sensus',15,'INSTALADO','2026-06-03',7.20,1),(4,4,'MTR-PAMP-05004','Elster',15,'INSTALADO','2026-05-27',4.63,1),(5,5,'MTR-PAMP-05005','Sensus',15,'INSTALADO','2026-05-20',29.44,1),(6,6,'MTR-PAMP-05006','Elster',15,'INSTALADO','2026-05-13',9.01,1),(7,7,'MTR-PAMP-05007','Sensus',15,'INSTALADO','2026-05-06',6.39,1),(8,8,'MTR-PAMP-05008','Elster',15,'INSTALADO','2026-04-29',4.49,1),(9,9,'MTR-PAMP-05009','Sensus',15,'INSTALADO','2026-04-22',17.00,1),(10,10,'MTR-PAMP-05010','Elster',15,'INSTALADO','2026-04-15',8.64,1),(11,11,'MTR-PAMP-05011','Sensus',15,'INSTALADO','2026-04-08',8.49,1),(12,12,'MTR-PAMP-05012','Elster',15,'INSTALADO','2026-04-01',25.73,1),(13,13,'MTR-PAMP-05013','Sensus',15,'INSTALADO','2026-03-25',24.40,1),(14,14,'MTR-PAMP-05014','Elster',15,'INSTALADO','2026-03-18',11.36,1),(15,15,'MTR-PAMP-05015','Sensus',15,'INSTALADO','2026-03-11',21.80,1),(16,16,'MTR-PAMP-05016','Elster',15,'INSTALADO','2026-03-04',2.79,1),(17,17,'MTR-PAMP-05017','Sensus',15,'INSTALADO','2026-02-25',13.11,1),(18,18,'MTR-PAMP-05018','Elster',15,'INSTALADO','2026-02-18',30.11,1),(19,19,'MTR-PAMP-05019','Sensus',15,'INSTALADO','2026-02-11',5.57,1),(20,20,'MTR-PAMP-05020','Elster',15,'INSTALADO','2026-02-04',17.01,1),(21,21,'MTR-PAMP-05021','Sensus',15,'INSTALADO','2026-01-28',9.75,1),(22,22,'MTR-PAMP-05022','Elster',15,'INSTALADO','2026-01-21',24.51,1),(23,23,'MTR-PAMP-05023','Sensus',15,'INSTALADO','2026-01-14',7.32,1),(24,24,'MTR-PAMP-05024','Elster',15,'INSTALADO','2026-01-07',15.08,1),(25,25,'MTR-PAMP-0001','Sensus',15,'INSTALADO','2024-01-15',0.00,1),(26,26,'MTR-PAMP-0009','Sensus',15,'INSTALADO','2024-01-15',0.00,1),(27,1,'MED-001','BrandA',15,'INSTALADO','2025-12-29',0.00,1),(28,2,'MED-002','BrandB',20,'INSTALADO','2026-03-04',0.00,1),(29,3,'MED-003','BrandC',25,'INSTALADO','2026-06-12',0.00,1),(30,4,'MED-004','BrandD',30,'INSTALADO','2026-09-20',0.00,1);
/*!40000 ALTER TABLE `medidor` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-29 17:16:51
