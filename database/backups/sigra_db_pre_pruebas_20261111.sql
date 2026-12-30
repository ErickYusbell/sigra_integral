-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: sigra_db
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
-- Table structure for table `acceso_intento`
--

DROP TABLE IF EXISTS `acceso_intento`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `acceso_intento` (
  `id_intento` bigint(20) NOT NULL AUTO_INCREMENT,
  `username` varchar(30) NOT NULL,
  `ip` varchar(45) NOT NULL,
  `exitoso` tinyint(1) NOT NULL DEFAULT 0,
  `fecha_hora` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_intento`),
  KEY `idx_acceso_usuario` (`username`,`fecha_hora`),
  KEY `idx_acceso_ip` (`ip`,`fecha_hora`)
) ENGINE=InnoDB AUTO_INCREMENT=69 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `acceso_intento`
--

LOCK TABLES `acceso_intento` WRITE;
/*!40000 ALTER TABLE `acceso_intento` DISABLE KEYS */;
INSERT INTO `acceso_intento` VALUES (1,'admin','::1',1,'2026-11-10 19:30:54'),(2,'operador1','::1',1,'2026-11-10 19:31:18'),(3,'campo1','::1',1,'2026-11-10 19:31:18'),(4,'consulta1','::1',1,'2026-11-10 19:31:27'),(5,'admin','::1',1,'2026-11-10 19:32:46'),(6,'operador1','::1',1,'2026-11-10 19:34:22'),(7,'operador1','::1',1,'2026-11-10 19:35:16'),(8,'operador1','::1',1,'2026-11-10 19:35:54'),(9,'admin','::1',1,'2026-11-10 20:18:21'),(10,'admin','::1',1,'2026-11-10 20:19:29'),(11,'operador1','::1',1,'2026-11-10 20:21:04'),(12,'campo1','::1',1,'2026-11-10 20:21:05'),(13,'consulta1','::1',1,'2026-11-10 20:21:05'),(14,'admin','::1',1,'2026-11-10 20:22:11'),(15,'admin','::1',1,'2026-11-10 20:26:48'),(16,'admin','::1',1,'2026-11-11 08:23:01'),(17,'admin','::1',1,'2026-11-11 08:23:49'),(18,'admin','::1',1,'2026-11-11 14:07:03'),(19,'campo1','::1',1,'2026-11-11 14:56:40'),(20,'admin','::1',1,'2026-11-11 14:56:45'),(21,'campo1','::1',1,'2026-11-11 14:57:45'),(22,'admin','::1',1,'2026-11-11 14:57:53'),(23,'admin','::1',1,'2026-11-11 15:02:52'),(24,'admin','::1',1,'2026-11-11 15:32:43'),(25,'admin','::1',1,'2026-11-11 15:33:11'),(26,'admin','::1',1,'2026-11-11 15:34:03'),(27,'admin','::1',1,'2026-11-11 15:34:11'),(28,'admin','::1',1,'2026-11-11 15:35:26'),(29,'admin','::1',1,'2026-11-11 15:35:34'),(30,'campo1','::1',1,'2026-11-11 15:36:31'),(31,'admin','::1',1,'2026-11-11 15:37:50'),(32,'admin','::1',1,'2026-11-11 15:51:34'),(33,'admin','::1',1,'2026-11-11 15:52:03'),(34,'admin','::1',1,'2026-11-11 15:52:25'),(35,'admin','::1',1,'2026-11-11 15:53:04'),(36,'admin','::1',1,'2026-11-11 15:53:12'),(37,'admin','::1',1,'2026-11-11 15:54:56'),(38,'admin','::1',1,'2026-11-11 15:55:06'),(39,'admin','::1',1,'2026-11-11 15:56:05'),(40,'admin','::1',1,'2026-11-11 15:56:14'),(41,'admin','::1',1,'2026-11-11 15:57:01'),(42,'admin','::1',1,'2026-11-11 16:09:47'),(43,'admin','::1',1,'2026-11-11 16:10:16'),(44,'admin','::1',1,'2026-11-11 16:11:11'),(45,'admin','::1',1,'2026-11-11 16:11:20'),(46,'admin','::1',1,'2026-11-11 16:12:30'),(47,'admin','::1',1,'2026-11-11 16:12:53'),(48,'admin','::1',1,'2026-11-11 16:21:01'),(49,'admin','::1',1,'2026-11-11 20:04:45'),(50,'admin','::1',1,'2026-11-11 20:04:54'),(51,'admin','::1',1,'2026-11-11 20:05:26'),(52,'admin','::1',1,'2026-11-11 20:06:43'),(53,'admin','::1',1,'2026-11-11 20:06:51'),(54,'admin','::1',1,'2026-11-11 20:07:00'),(55,'admin','::1',1,'2026-11-11 20:08:15'),(56,'admin','::1',1,'2026-11-11 20:09:05'),(57,'admin','::1',1,'2026-11-11 20:14:48'),(58,'admin','::1',1,'2026-11-11 20:15:41'),(59,'admin','::1',1,'2026-11-11 20:16:03'),(60,'admin','::1',1,'2026-11-11 21:23:31'),(61,'admin','::1',1,'2026-11-11 21:24:49'),(62,'admin','::1',1,'2026-11-11 21:25:56'),(63,'admin','::1',1,'2026-11-11 21:26:35'),(64,'admin','::1',1,'2026-11-11 21:27:15'),(65,'admin','::1',1,'2026-11-11 21:28:18'),(66,'admin','::1',1,'2026-11-11 21:28:49'),(67,'admin','::1',1,'2026-11-11 21:29:50'),(68,'admin','::1',1,'2026-11-11 21:32:09');
/*!40000 ALTER TABLE `acceso_intento` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `atencion_via`
--

DROP TABLE IF EXISTS `atencion_via`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `atencion_via` (
  `id_atencion` int(11) NOT NULL AUTO_INCREMENT,
  `id_viaje` int(11) NOT NULL,
  `id_programacion_via` int(11) NOT NULL,
  `hora_inicio_real` datetime DEFAULT NULL,
  `hora_fin` datetime DEFAULT NULL,
  `volumen_entregado` decimal(10,2) DEFAULT NULL,
  `estado` enum('EN_PROCESO','COMPLETA','PARCIAL','SIN_CIERRE') NOT NULL DEFAULT 'EN_PROCESO',
  `fuera_de_horario` tinyint(1) NOT NULL DEFAULT 0,
  `motivo_retraso` varchar(255) DEFAULT NULL,
  `motivo_parcial` enum('SIN_AGUA','AVERIA','OTRO') DEFAULT NULL,
  `registrado_por` int(11) DEFAULT NULL,
  `es_registro_tardio` tinyint(1) NOT NULL DEFAULT 0,
  `hora_registro` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_atencion`),
  KEY `idx_at_viaje` (`id_viaje`),
  KEY `idx_at_pv` (`id_programacion_via`),
  KEY `idx_at_estado` (`estado`),
  KEY `fk_at_usuario` (`registrado_por`),
  CONSTRAINT `fk_at_pv` FOREIGN KEY (`id_programacion_via`) REFERENCES `programacion_via` (`id_programacion_via`) ON UPDATE CASCADE,
  CONSTRAINT `fk_at_usuario` FOREIGN KEY (`registrado_por`) REFERENCES `usuario` (`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_at_viaje` FOREIGN KEY (`id_viaje`) REFERENCES `viaje` (`id_viaje`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `atencion_via`
--

LOCK TABLES `atencion_via` WRITE;
/*!40000 ALTER TABLE `atencion_via` DISABLE KEYS */;
INSERT INTO `atencion_via` VALUES (1,54,1,'2026-11-10 18:20:33','2026-11-10 18:21:25',2000.00,'PARCIAL',1,'Retraso por tráfico y bloqueo de vía','SIN_AGUA',2,0,'2026-11-10 18:20:33'),(2,55,1,'2026-11-10 18:21:58','2026-11-10 18:22:15',2000.00,'COMPLETA',1,'Recarga completada, continuación de reparto',NULL,2,0,'2026-11-10 18:21:58'),(3,55,2,'2026-11-10 18:23:24','2026-11-10 18:23:43',4000.00,'COMPLETA',1,'Continuación de reparto tras recarga',NULL,2,0,'2026-11-10 18:23:24');
/*!40000 ALTER TABLE `atencion_via` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `auditoria`
--

DROP TABLE IF EXISTS `auditoria`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `auditoria` (
  `id_auditoria` bigint(20) NOT NULL AUTO_INCREMENT,
  `tabla` varchar(50) NOT NULL,
  `id_registro` int(11) NOT NULL,
  `accion` enum('INSERT','UPDATE','DELETE') NOT NULL,
  `datos_anteriores` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`datos_anteriores`)),
  `datos_nuevos` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`datos_nuevos`)),
  `id_usuario` int(11) DEFAULT NULL,
  `fecha_evento` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_auditoria`),
  KEY `fk_auditoria_usuario` (`id_usuario`),
  KEY `idx_auditoria_tabla` (`tabla`,`id_registro`),
  KEY `idx_auditoria_fecha` (`fecha_evento`),
  CONSTRAINT `fk_auditoria_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=160 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `auditoria`
--

LOCK TABLES `auditoria` WRITE;
/*!40000 ALTER TABLE `auditoria` DISABLE KEYS */;
INSERT INTO `auditoria` VALUES (3,'programacion',1,'UPDATE','{\"id_sector\": 2, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-05\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Pampas Centro - turno manana\"}','{\"id_sector\": 2, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-05\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Pampas Centro - turno manana\"}',NULL,'2026-11-10 18:04:39'),(4,'programacion',2,'UPDATE','{\"id_sector\": 1, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-05\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Chalampampa - turno tarde\"}','{\"id_sector\": 1, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-05\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Chalampampa - turno tarde\"}',NULL,'2026-11-10 18:04:39'),(5,'programacion',5,'UPDATE','{\"id_sector\": 2, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-07\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Pampas Centro - turno manana\"}','{\"id_sector\": 2, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-07\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Pampas Centro - turno manana\"}',NULL,'2026-11-10 18:04:39'),(6,'programacion',6,'UPDATE','{\"id_sector\": 1, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-08\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Chalampampa - turno manana\"}','{\"id_sector\": 1, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-08\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Chalampampa - turno manana\"}',NULL,'2026-11-10 18:04:39'),(7,'programacion',7,'UPDATE','{\"id_sector\": 2, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-08\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampas Centro - turno tarde\"}','{\"id_sector\": 2, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-08\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampas Centro - turno tarde\"}',NULL,'2026-11-10 18:04:39'),(8,'programacion',11,'UPDATE','{\"id_sector\": 2, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-10\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampas Centro - turno tarde\"}','{\"id_sector\": 2, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-10\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampas Centro - turno tarde\"}',NULL,'2026-11-10 18:04:39'),(9,'programacion',12,'UPDATE','{\"id_sector\": 3, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-11\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Yacuraquina - turno manana\"}','{\"id_sector\": 3, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-11\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Yacuraquina - turno manana\"}',NULL,'2026-11-10 18:04:39'),(10,'programacion',14,'UPDATE','{\"id_sector\": 1, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-12\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Chalampampa - turno manana\"}','{\"id_sector\": 1, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-12\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Chalampampa - turno manana\"}',NULL,'2026-11-10 18:04:39'),(11,'programacion',16,'UPDATE','{\"id_sector\": 3, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-13\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Yacuraquina - turno manana\"}','{\"id_sector\": 3, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-13\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Yacuraquina - turno manana\"}',NULL,'2026-11-10 18:04:39'),(12,'programacion',19,'UPDATE','{\"id_sector\": 2, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-14\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampas Centro - turno tarde\"}','{\"id_sector\": 2, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-14\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampas Centro - turno tarde\"}',NULL,'2026-11-10 18:04:39'),(13,'programacion',21,'UPDATE','{\"id_sector\": 4, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-15\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampa Hermosa - turno tarde\"}','{\"id_sector\": 4, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-15\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampa Hermosa - turno tarde\"}',NULL,'2026-11-10 18:04:39'),(14,'programacion',22,'UPDATE','{\"id_sector\": 1, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-16\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Chalampampa - turno manana\"}','{\"id_sector\": 1, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-16\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Chalampampa - turno manana\"}',NULL,'2026-11-10 18:04:39'),(15,'programacion',23,'UPDATE','{\"id_sector\": 2, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-16\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampas Centro - turno tarde\"}','{\"id_sector\": 2, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-16\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampas Centro - turno tarde\"}',NULL,'2026-11-10 18:04:39'),(16,'programacion',27,'UPDATE','{\"id_sector\": 2, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-18\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampas Centro - turno tarde\"}','{\"id_sector\": 2, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-18\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampas Centro - turno tarde\"}',NULL,'2026-11-10 18:04:39'),(17,'programacion',28,'UPDATE','{\"id_sector\": 3, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-19\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Yacuraquina - turno manana\"}','{\"id_sector\": 3, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-19\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Yacuraquina - turno manana\"}',NULL,'2026-11-10 18:04:39'),(18,'programacion',30,'UPDATE','{\"id_sector\": 1, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-20\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Chalampampa - turno manana\"}','{\"id_sector\": 1, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-20\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Chalampampa - turno manana\"}',NULL,'2026-11-10 18:04:39'),(19,'programacion',32,'UPDATE','{\"id_sector\": 3, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-21\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Yacuraquina - turno manana\"}','{\"id_sector\": 3, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-21\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Yacuraquina - turno manana\"}',NULL,'2026-11-10 18:04:39'),(20,'programacion',35,'UPDATE','{\"id_sector\": 2, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-22\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampas Centro - turno tarde\"}','{\"id_sector\": 2, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-22\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampas Centro - turno tarde\"}',NULL,'2026-11-10 18:04:39'),(21,'programacion',37,'UPDATE','{\"id_sector\": 4, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-23\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampa Hermosa - turno tarde\"}','{\"id_sector\": 4, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-23\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampa Hermosa - turno tarde\"}',NULL,'2026-11-10 18:04:39'),(22,'programacion',38,'UPDATE','{\"id_sector\": 1, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-24\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Chalampampa - turno manana\"}','{\"id_sector\": 1, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-24\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Chalampampa - turno manana\"}',NULL,'2026-11-10 18:04:39'),(23,'programacion',40,'UPDATE','{\"id_sector\": 3, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-25\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Yacuraquina - turno manana\"}','{\"id_sector\": 3, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-25\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Yacuraquina - turno manana\"}',NULL,'2026-11-10 18:04:39'),(24,'programacion',43,'UPDATE','{\"id_sector\": 2, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-26\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampas Centro - turno tarde\"}','{\"id_sector\": 2, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-26\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampas Centro - turno tarde\"}',NULL,'2026-11-10 18:04:39'),(25,'programacion',45,'UPDATE','{\"id_sector\": 4, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-27\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampa Hermosa - turno tarde\"}','{\"id_sector\": 4, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-27\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampa Hermosa - turno tarde\"}',NULL,'2026-11-10 18:04:39'),(26,'programacion',46,'UPDATE','{\"id_sector\": 1, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-28\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Chalampampa - turno manana\"}','{\"id_sector\": 1, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-28\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Chalampampa - turno manana\"}',NULL,'2026-11-10 18:04:39'),(27,'programacion',48,'UPDATE','{\"id_sector\": 3, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-29\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Yacuraquina - turno manana\"}','{\"id_sector\": 3, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-29\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Yacuraquina - turno manana\"}',NULL,'2026-11-10 18:04:39'),(28,'programacion',51,'UPDATE','{\"id_sector\": 2, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-30\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampas Centro - turno tarde\"}','{\"id_sector\": 2, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-30\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampas Centro - turno tarde\"}',NULL,'2026-11-10 18:04:39'),(29,'programacion',53,'UPDATE','{\"id_sector\": 4, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-31\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampa Hermosa - turno tarde\"}','{\"id_sector\": 4, \"id_camion\": 1, \"id_conductor\": 1, \"fecha_programacion\": \"2026-10-31\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampa Hermosa - turno tarde\"}',NULL,'2026-11-10 18:04:39'),(30,'programacion',3,'UPDATE','{\"id_sector\": 3, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-06\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Yacuraquina - turno manana\"}','{\"id_sector\": 3, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-06\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Yacuraquina - turno manana\"}',NULL,'2026-11-10 18:04:39'),(31,'programacion',4,'UPDATE','{\"id_sector\": 4, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-06\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampa Hermosa - turno tarde\"}','{\"id_sector\": 4, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-06\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampa Hermosa - turno tarde\"}',NULL,'2026-11-10 18:04:39'),(32,'programacion',8,'UPDATE','{\"id_sector\": 3, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-09\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Yacuraquina - turno manana\"}','{\"id_sector\": 3, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-09\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Yacuraquina - turno manana\"}',NULL,'2026-11-10 18:04:39'),(33,'programacion',9,'UPDATE','{\"id_sector\": 4, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-09\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampa Hermosa - turno tarde\"}','{\"id_sector\": 4, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-09\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampa Hermosa - turno tarde\"}',NULL,'2026-11-10 18:04:39'),(34,'programacion',10,'UPDATE','{\"id_sector\": 1, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-10\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Chalampampa - turno manana\"}','{\"id_sector\": 1, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-10\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Chalampampa - turno manana\"}',NULL,'2026-11-10 18:04:39'),(35,'programacion',13,'UPDATE','{\"id_sector\": 4, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-11\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampa Hermosa - turno tarde\"}','{\"id_sector\": 4, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-11\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampa Hermosa - turno tarde\"}',NULL,'2026-11-10 18:04:39'),(36,'programacion',15,'UPDATE','{\"id_sector\": 2, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-12\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampas Centro - turno tarde\"}','{\"id_sector\": 2, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-12\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampas Centro - turno tarde\"}',NULL,'2026-11-10 18:04:39'),(37,'programacion',17,'UPDATE','{\"id_sector\": 4, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-13\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampa Hermosa - turno tarde\"}','{\"id_sector\": 4, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-13\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampa Hermosa - turno tarde\"}',NULL,'2026-11-10 18:04:39'),(38,'programacion',18,'UPDATE','{\"id_sector\": 1, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-14\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Chalampampa - turno manana\"}','{\"id_sector\": 1, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-14\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Chalampampa - turno manana\"}',NULL,'2026-11-10 18:04:39'),(39,'programacion',20,'UPDATE','{\"id_sector\": 3, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-15\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Yacuraquina - turno manana\"}','{\"id_sector\": 3, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-15\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Yacuraquina - turno manana\"}',NULL,'2026-11-10 18:04:39'),(40,'programacion',24,'UPDATE','{\"id_sector\": 3, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-17\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Yacuraquina - turno manana\"}','{\"id_sector\": 3, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-17\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Yacuraquina - turno manana\"}',NULL,'2026-11-10 18:04:39'),(41,'programacion',25,'UPDATE','{\"id_sector\": 4, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-17\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampa Hermosa - turno tarde\"}','{\"id_sector\": 4, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-17\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampa Hermosa - turno tarde\"}',NULL,'2026-11-10 18:04:39'),(42,'programacion',26,'UPDATE','{\"id_sector\": 1, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-18\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Chalampampa - turno manana\"}','{\"id_sector\": 1, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-18\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Chalampampa - turno manana\"}',NULL,'2026-11-10 18:04:39'),(43,'programacion',29,'UPDATE','{\"id_sector\": 4, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-19\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampa Hermosa - turno tarde\"}','{\"id_sector\": 4, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-19\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampa Hermosa - turno tarde\"}',NULL,'2026-11-10 18:04:39'),(44,'programacion',31,'UPDATE','{\"id_sector\": 2, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-20\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampas Centro - turno tarde\"}','{\"id_sector\": 2, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-20\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampas Centro - turno tarde\"}',NULL,'2026-11-10 18:04:39'),(45,'programacion',33,'UPDATE','{\"id_sector\": 4, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-21\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampa Hermosa - turno tarde\"}','{\"id_sector\": 4, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-21\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampa Hermosa - turno tarde\"}',NULL,'2026-11-10 18:04:39'),(46,'programacion',34,'UPDATE','{\"id_sector\": 1, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-22\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Chalampampa - turno manana\"}','{\"id_sector\": 1, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-22\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Chalampampa - turno manana\"}',NULL,'2026-11-10 18:04:39'),(47,'programacion',36,'UPDATE','{\"id_sector\": 3, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-23\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Yacuraquina - turno manana\"}','{\"id_sector\": 3, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-23\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Yacuraquina - turno manana\"}',NULL,'2026-11-10 18:04:39'),(48,'programacion',39,'UPDATE','{\"id_sector\": 2, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-24\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampas Centro - turno tarde\"}','{\"id_sector\": 2, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-24\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampas Centro - turno tarde\"}',NULL,'2026-11-10 18:04:39'),(49,'programacion',41,'UPDATE','{\"id_sector\": 4, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-25\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampa Hermosa - turno tarde\"}','{\"id_sector\": 4, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-25\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampa Hermosa - turno tarde\"}',NULL,'2026-11-10 18:04:39'),(50,'programacion',42,'UPDATE','{\"id_sector\": 1, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-26\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Chalampampa - turno manana\"}','{\"id_sector\": 1, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-26\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Chalampampa - turno manana\"}',NULL,'2026-11-10 18:04:39'),(51,'programacion',44,'UPDATE','{\"id_sector\": 3, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-27\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Yacuraquina - turno manana\"}','{\"id_sector\": 3, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-27\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Yacuraquina - turno manana\"}',NULL,'2026-11-10 18:04:39'),(52,'programacion',47,'UPDATE','{\"id_sector\": 2, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-28\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampas Centro - turno tarde\"}','{\"id_sector\": 2, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-28\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampas Centro - turno tarde\"}',NULL,'2026-11-10 18:04:39'),(53,'programacion',49,'UPDATE','{\"id_sector\": 4, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-29\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampa Hermosa - turno tarde\"}','{\"id_sector\": 4, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-29\", \"turno\": \"TARDE\", \"observacion\": \"Reparto Pampa Hermosa - turno tarde\"}',NULL,'2026-11-10 18:04:39'),(54,'programacion',50,'UPDATE','{\"id_sector\": 1, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-30\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Chalampampa - turno manana\"}','{\"id_sector\": 1, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-30\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Chalampampa - turno manana\"}',NULL,'2026-11-10 18:04:39'),(55,'programacion',52,'UPDATE','{\"id_sector\": 3, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-31\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Yacuraquina - turno manana\"}','{\"id_sector\": 3, \"id_camion\": 2, \"id_conductor\": 2, \"fecha_programacion\": \"2026-10-31\", \"turno\": \"MANANA\", \"observacion\": \"Reparto Yacuraquina - turno manana\"}',NULL,'2026-11-10 18:04:39'),(56,'viaje',1,'UPDATE','{\"id_programacion\": 1, \"id_sector\": 2, \"hora_salida\": \"2026-10-05 08:15:00\", \"hora_llegada\": \"2026-10-05 11:30:00\", \"volumen_entregado\": 8500.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 1, \"id_sector\": 2, \"hora_salida\": \"2026-10-05 08:15:00\", \"hora_llegada\": \"2026-10-05 11:30:00\", \"volumen_entregado\": 8500.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(57,'viaje',2,'UPDATE','{\"id_programacion\": 2, \"id_sector\": 1, \"hora_salida\": \"2026-10-05 14:00:00\", \"hora_llegada\": \"2026-10-05 17:20:00\", \"volumen_entregado\": 9200.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 2, \"id_sector\": 1, \"hora_salida\": \"2026-10-05 14:00:00\", \"hora_llegada\": \"2026-10-05 17:20:00\", \"volumen_entregado\": 9200.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(58,'viaje',3,'UPDATE','{\"id_programacion\": 3, \"id_sector\": 3, \"hora_salida\": \"2026-10-06 08:30:00\", \"hora_llegada\": \"2026-10-06 12:00:00\", \"volumen_entregado\": 7800.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 3, \"id_sector\": 3, \"hora_salida\": \"2026-10-06 08:30:00\", \"hora_llegada\": \"2026-10-06 12:00:00\", \"volumen_entregado\": 7800.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(59,'viaje',4,'UPDATE','{\"id_programacion\": 4, \"id_sector\": 4, \"hora_salida\": \"2026-10-06 14:10:00\", \"hora_llegada\": \"2026-10-06 16:45:00\", \"volumen_entregado\": 0.00, \"atendido\": 0, \"observacion\": \"Pendiente de atencion\"}','{\"id_programacion\": 4, \"id_sector\": 4, \"hora_salida\": \"2026-10-06 14:10:00\", \"hora_llegada\": \"2026-10-06 16:45:00\", \"volumen_entregado\": 0.00, \"atendido\": 0, \"observacion\": \"Pendiente de atencion\"}',NULL,'2026-11-10 18:04:39'),(60,'viaje',5,'UPDATE','{\"id_programacion\": 5, \"id_sector\": 2, \"hora_salida\": \"2026-10-07 08:20:00\", \"hora_llegada\": null, \"volumen_entregado\": 0.00, \"atendido\": 0, \"observacion\": \"En proceso\"}','{\"id_programacion\": 5, \"id_sector\": 2, \"hora_salida\": \"2026-10-07 08:20:00\", \"hora_llegada\": null, \"volumen_entregado\": 0.00, \"atendido\": 0, \"observacion\": \"En proceso\"}',NULL,'2026-11-10 18:04:39'),(61,'viaje',6,'UPDATE','{\"id_programacion\": 6, \"id_sector\": 1, \"hora_salida\": \"2026-10-08 08:10:00\", \"hora_llegada\": \"2026-10-08 11:25:00\", \"volumen_entregado\": 9100.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 6, \"id_sector\": 1, \"hora_salida\": \"2026-10-08 08:10:00\", \"hora_llegada\": \"2026-10-08 11:25:00\", \"volumen_entregado\": 9100.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(62,'viaje',7,'UPDATE','{\"id_programacion\": 7, \"id_sector\": 2, \"hora_salida\": \"2026-10-08 14:05:00\", \"hora_llegada\": \"2026-10-08 17:30:00\", \"volumen_entregado\": 8700.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 7, \"id_sector\": 2, \"hora_salida\": \"2026-10-08 14:05:00\", \"hora_llegada\": \"2026-10-08 17:30:00\", \"volumen_entregado\": 8700.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(63,'viaje',8,'UPDATE','{\"id_programacion\": 8, \"id_sector\": 3, \"hora_salida\": \"2026-10-09 08:20:00\", \"hora_llegada\": \"2026-10-09 11:50:00\", \"volumen_entregado\": 7900.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 8, \"id_sector\": 3, \"hora_salida\": \"2026-10-09 08:20:00\", \"hora_llegada\": \"2026-10-09 11:50:00\", \"volumen_entregado\": 7900.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(64,'viaje',9,'UPDATE','{\"id_programacion\": 9, \"id_sector\": 4, \"hora_salida\": \"2026-10-09 14:15:00\", \"hora_llegada\": \"2026-10-09 16:40:00\", \"volumen_entregado\": 0.00, \"atendido\": 0, \"observacion\": \"Pendiente de atencion\"}','{\"id_programacion\": 9, \"id_sector\": 4, \"hora_salida\": \"2026-10-09 14:15:00\", \"hora_llegada\": \"2026-10-09 16:40:00\", \"volumen_entregado\": 0.00, \"atendido\": 0, \"observacion\": \"Pendiente de atencion\"}',NULL,'2026-11-10 18:04:39'),(65,'viaje',10,'UPDATE','{\"id_programacion\": 10, \"id_sector\": 1, \"hora_salida\": \"2026-10-10 08:05:00\", \"hora_llegada\": \"2026-10-10 11:15:00\", \"volumen_entregado\": 9300.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 10, \"id_sector\": 1, \"hora_salida\": \"2026-10-10 08:05:00\", \"hora_llegada\": \"2026-10-10 11:15:00\", \"volumen_entregado\": 9300.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(66,'viaje',11,'UPDATE','{\"id_programacion\": 11, \"id_sector\": 2, \"hora_salida\": \"2026-10-10 14:20:00\", \"hora_llegada\": \"2026-10-10 17:45:00\", \"volumen_entregado\": 8600.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 11, \"id_sector\": 2, \"hora_salida\": \"2026-10-10 14:20:00\", \"hora_llegada\": \"2026-10-10 17:45:00\", \"volumen_entregado\": 8600.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(67,'viaje',12,'UPDATE','{\"id_programacion\": 12, \"id_sector\": 3, \"hora_salida\": \"2026-10-11 08:30:00\", \"hora_llegada\": \"2026-10-11 12:10:00\", \"volumen_entregado\": 8100.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 12, \"id_sector\": 3, \"hora_salida\": \"2026-10-11 08:30:00\", \"hora_llegada\": \"2026-10-11 12:10:00\", \"volumen_entregado\": 8100.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(68,'viaje',13,'UPDATE','{\"id_programacion\": 13, \"id_sector\": 4, \"hora_salida\": \"2026-10-11 14:00:00\", \"hora_llegada\": \"2026-10-11 16:30:00\", \"volumen_entregado\": 7500.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 13, \"id_sector\": 4, \"hora_salida\": \"2026-10-11 14:00:00\", \"hora_llegada\": \"2026-10-11 16:30:00\", \"volumen_entregado\": 7500.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(69,'viaje',14,'UPDATE','{\"id_programacion\": 14, \"id_sector\": 1, \"hora_salida\": \"2026-10-12 08:15:00\", \"hora_llegada\": \"2026-10-12 11:20:00\", \"volumen_entregado\": 9000.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 14, \"id_sector\": 1, \"hora_salida\": \"2026-10-12 08:15:00\", \"hora_llegada\": \"2026-10-12 11:20:00\", \"volumen_entregado\": 9000.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(70,'viaje',15,'UPDATE','{\"id_programacion\": 15, \"id_sector\": 2, \"hora_salida\": \"2026-10-12 14:10:00\", \"hora_llegada\": \"2026-10-12 17:35:00\", \"volumen_entregado\": 0.00, \"atendido\": 0, \"observacion\": \"Pendiente de atencion\"}','{\"id_programacion\": 15, \"id_sector\": 2, \"hora_salida\": \"2026-10-12 14:10:00\", \"hora_llegada\": \"2026-10-12 17:35:00\", \"volumen_entregado\": 0.00, \"atendido\": 0, \"observacion\": \"Pendiente de atencion\"}',NULL,'2026-11-10 18:04:39'),(71,'viaje',16,'UPDATE','{\"id_programacion\": 16, \"id_sector\": 3, \"hora_salida\": \"2026-10-13 08:25:00\", \"hora_llegada\": \"2026-10-13 11:55:00\", \"volumen_entregado\": 8200.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 16, \"id_sector\": 3, \"hora_salida\": \"2026-10-13 08:25:00\", \"hora_llegada\": \"2026-10-13 11:55:00\", \"volumen_entregado\": 8200.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(72,'viaje',17,'UPDATE','{\"id_programacion\": 17, \"id_sector\": 4, \"hora_salida\": \"2026-10-13 14:05:00\", \"hora_llegada\": \"2026-10-13 16:50:00\", \"volumen_entregado\": 7700.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 17, \"id_sector\": 4, \"hora_salida\": \"2026-10-13 14:05:00\", \"hora_llegada\": \"2026-10-13 16:50:00\", \"volumen_entregado\": 7700.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(73,'viaje',18,'UPDATE','{\"id_programacion\": 18, \"id_sector\": 1, \"hora_salida\": \"2026-10-14 08:20:00\", \"hora_llegada\": \"2026-10-14 11:30:00\", \"volumen_entregado\": 8900.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 18, \"id_sector\": 1, \"hora_salida\": \"2026-10-14 08:20:00\", \"hora_llegada\": \"2026-10-14 11:30:00\", \"volumen_entregado\": 8900.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(74,'viaje',19,'UPDATE','{\"id_programacion\": 19, \"id_sector\": 2, \"hora_salida\": \"2026-10-14 14:15:00\", \"hora_llegada\": \"2026-10-14 17:40:00\", \"volumen_entregado\": 8400.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 19, \"id_sector\": 2, \"hora_salida\": \"2026-10-14 14:15:00\", \"hora_llegada\": \"2026-10-14 17:40:00\", \"volumen_entregado\": 8400.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(75,'viaje',20,'UPDATE','{\"id_programacion\": 20, \"id_sector\": 3, \"hora_salida\": \"2026-10-15 08:10:00\", \"hora_llegada\": \"2026-10-15 11:45:00\", \"volumen_entregado\": 8000.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 20, \"id_sector\": 3, \"hora_salida\": \"2026-10-15 08:10:00\", \"hora_llegada\": \"2026-10-15 11:45:00\", \"volumen_entregado\": 8000.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(76,'viaje',21,'UPDATE','{\"id_programacion\": 21, \"id_sector\": 4, \"hora_salida\": \"2026-10-15 14:20:00\", \"hora_llegada\": null, \"volumen_entregado\": 0.00, \"atendido\": 0, \"observacion\": \"En proceso\"}','{\"id_programacion\": 21, \"id_sector\": 4, \"hora_salida\": \"2026-10-15 14:20:00\", \"hora_llegada\": null, \"volumen_entregado\": 0.00, \"atendido\": 0, \"observacion\": \"En proceso\"}',NULL,'2026-11-10 18:04:39'),(77,'viaje',22,'UPDATE','{\"id_programacion\": 22, \"id_sector\": 1, \"hora_salida\": \"2026-10-16 08:15:00\", \"hora_llegada\": \"2026-10-16 11:30:00\", \"volumen_entregado\": 9100.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 22, \"id_sector\": 1, \"hora_salida\": \"2026-10-16 08:15:00\", \"hora_llegada\": \"2026-10-16 11:30:00\", \"volumen_entregado\": 9100.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(78,'viaje',23,'UPDATE','{\"id_programacion\": 23, \"id_sector\": 2, \"hora_salida\": \"2026-10-16 14:10:00\", \"hora_llegada\": \"2026-10-16 17:35:00\", \"volumen_entregado\": 8500.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 23, \"id_sector\": 2, \"hora_salida\": \"2026-10-16 14:10:00\", \"hora_llegada\": \"2026-10-16 17:35:00\", \"volumen_entregado\": 8500.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(79,'viaje',24,'UPDATE','{\"id_programacion\": 24, \"id_sector\": 3, \"hora_salida\": \"2026-10-17 08:20:00\", \"hora_llegada\": \"2026-10-17 11:50:00\", \"volumen_entregado\": 7900.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 24, \"id_sector\": 3, \"hora_salida\": \"2026-10-17 08:20:00\", \"hora_llegada\": \"2026-10-17 11:50:00\", \"volumen_entregado\": 7900.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(80,'viaje',25,'UPDATE','{\"id_programacion\": 25, \"id_sector\": 4, \"hora_salida\": \"2026-10-17 14:15:00\", \"hora_llegada\": \"2026-10-17 16:40:00\", \"volumen_entregado\": 0.00, \"atendido\": 0, \"observacion\": \"Pendiente de atencion\"}','{\"id_programacion\": 25, \"id_sector\": 4, \"hora_salida\": \"2026-10-17 14:15:00\", \"hora_llegada\": \"2026-10-17 16:40:00\", \"volumen_entregado\": 0.00, \"atendido\": 0, \"observacion\": \"Pendiente de atencion\"}',NULL,'2026-11-10 18:04:39'),(81,'viaje',26,'UPDATE','{\"id_programacion\": 26, \"id_sector\": 1, \"hora_salida\": \"2026-10-18 08:05:00\", \"hora_llegada\": \"2026-10-18 11:15:00\", \"volumen_entregado\": 9300.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 26, \"id_sector\": 1, \"hora_salida\": \"2026-10-18 08:05:00\", \"hora_llegada\": \"2026-10-18 11:15:00\", \"volumen_entregado\": 9300.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(82,'viaje',27,'UPDATE','{\"id_programacion\": 27, \"id_sector\": 2, \"hora_salida\": \"2026-10-18 14:20:00\", \"hora_llegada\": \"2026-10-18 17:45:00\", \"volumen_entregado\": 8600.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 27, \"id_sector\": 2, \"hora_salida\": \"2026-10-18 14:20:00\", \"hora_llegada\": \"2026-10-18 17:45:00\", \"volumen_entregado\": 8600.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(83,'viaje',28,'UPDATE','{\"id_programacion\": 28, \"id_sector\": 3, \"hora_salida\": \"2026-10-19 08:30:00\", \"hora_llegada\": \"2026-10-19 12:10:00\", \"volumen_entregado\": 8100.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 28, \"id_sector\": 3, \"hora_salida\": \"2026-10-19 08:30:00\", \"hora_llegada\": \"2026-10-19 12:10:00\", \"volumen_entregado\": 8100.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(84,'viaje',29,'UPDATE','{\"id_programacion\": 29, \"id_sector\": 4, \"hora_salida\": \"2026-10-19 14:00:00\", \"hora_llegada\": \"2026-10-19 16:30:00\", \"volumen_entregado\": 7500.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 29, \"id_sector\": 4, \"hora_salida\": \"2026-10-19 14:00:00\", \"hora_llegada\": \"2026-10-19 16:30:00\", \"volumen_entregado\": 7500.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(85,'viaje',30,'UPDATE','{\"id_programacion\": 30, \"id_sector\": 1, \"hora_salida\": \"2026-10-20 08:15:00\", \"hora_llegada\": \"2026-10-20 11:20:00\", \"volumen_entregado\": 9000.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 30, \"id_sector\": 1, \"hora_salida\": \"2026-10-20 08:15:00\", \"hora_llegada\": \"2026-10-20 11:20:00\", \"volumen_entregado\": 9000.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(86,'viaje',31,'UPDATE','{\"id_programacion\": 31, \"id_sector\": 2, \"hora_salida\": \"2026-10-20 14:10:00\", \"hora_llegada\": \"2026-10-20 17:35:00\", \"volumen_entregado\": 0.00, \"atendido\": 0, \"observacion\": \"Pendiente de atencion\"}','{\"id_programacion\": 31, \"id_sector\": 2, \"hora_salida\": \"2026-10-20 14:10:00\", \"hora_llegada\": \"2026-10-20 17:35:00\", \"volumen_entregado\": 0.00, \"atendido\": 0, \"observacion\": \"Pendiente de atencion\"}',NULL,'2026-11-10 18:04:39'),(87,'viaje',32,'UPDATE','{\"id_programacion\": 32, \"id_sector\": 3, \"hora_salida\": \"2026-10-21 08:25:00\", \"hora_llegada\": \"2026-10-21 11:55:00\", \"volumen_entregado\": 8200.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 32, \"id_sector\": 3, \"hora_salida\": \"2026-10-21 08:25:00\", \"hora_llegada\": \"2026-10-21 11:55:00\", \"volumen_entregado\": 8200.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(88,'viaje',33,'UPDATE','{\"id_programacion\": 33, \"id_sector\": 4, \"hora_salida\": \"2026-10-21 14:05:00\", \"hora_llegada\": \"2026-10-21 16:50:00\", \"volumen_entregado\": 7700.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 33, \"id_sector\": 4, \"hora_salida\": \"2026-10-21 14:05:00\", \"hora_llegada\": \"2026-10-21 16:50:00\", \"volumen_entregado\": 7700.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(89,'viaje',34,'UPDATE','{\"id_programacion\": 34, \"id_sector\": 1, \"hora_salida\": \"2026-10-22 08:20:00\", \"hora_llegada\": \"2026-10-22 11:30:00\", \"volumen_entregado\": 8900.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 34, \"id_sector\": 1, \"hora_salida\": \"2026-10-22 08:20:00\", \"hora_llegada\": \"2026-10-22 11:30:00\", \"volumen_entregado\": 8900.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(90,'viaje',35,'UPDATE','{\"id_programacion\": 35, \"id_sector\": 2, \"hora_salida\": \"2026-10-22 14:15:00\", \"hora_llegada\": \"2026-10-22 17:40:00\", \"volumen_entregado\": 8400.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 35, \"id_sector\": 2, \"hora_salida\": \"2026-10-22 14:15:00\", \"hora_llegada\": \"2026-10-22 17:40:00\", \"volumen_entregado\": 8400.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(91,'viaje',36,'UPDATE','{\"id_programacion\": 36, \"id_sector\": 3, \"hora_salida\": \"2026-10-23 08:10:00\", \"hora_llegada\": \"2026-10-23 11:45:00\", \"volumen_entregado\": 8000.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 36, \"id_sector\": 3, \"hora_salida\": \"2026-10-23 08:10:00\", \"hora_llegada\": \"2026-10-23 11:45:00\", \"volumen_entregado\": 8000.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(92,'viaje',37,'UPDATE','{\"id_programacion\": 37, \"id_sector\": 4, \"hora_salida\": \"2026-10-23 14:20:00\", \"hora_llegada\": null, \"volumen_entregado\": 0.00, \"atendido\": 0, \"observacion\": \"En proceso\"}','{\"id_programacion\": 37, \"id_sector\": 4, \"hora_salida\": \"2026-10-23 14:20:00\", \"hora_llegada\": null, \"volumen_entregado\": 0.00, \"atendido\": 0, \"observacion\": \"En proceso\"}',NULL,'2026-11-10 18:04:39'),(93,'viaje',38,'UPDATE','{\"id_programacion\": 38, \"id_sector\": 1, \"hora_salida\": \"2026-10-24 08:12:00\", \"hora_llegada\": \"2026-10-24 11:28:00\", \"volumen_entregado\": 9200.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 38, \"id_sector\": 1, \"hora_salida\": \"2026-10-24 08:12:00\", \"hora_llegada\": \"2026-10-24 11:28:00\", \"volumen_entregado\": 9200.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(94,'viaje',39,'UPDATE','{\"id_programacion\": 39, \"id_sector\": 2, \"hora_salida\": \"2026-10-24 14:08:00\", \"hora_llegada\": \"2026-10-24 17:32:00\", \"volumen_entregado\": 8700.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 39, \"id_sector\": 2, \"hora_salida\": \"2026-10-24 14:08:00\", \"hora_llegada\": \"2026-10-24 17:32:00\", \"volumen_entregado\": 8700.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(95,'viaje',40,'UPDATE','{\"id_programacion\": 40, \"id_sector\": 3, \"hora_salida\": \"2026-10-25 08:18:00\", \"hora_llegada\": \"2026-10-25 11:48:00\", \"volumen_entregado\": 8100.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 40, \"id_sector\": 3, \"hora_salida\": \"2026-10-25 08:18:00\", \"hora_llegada\": \"2026-10-25 11:48:00\", \"volumen_entregado\": 8100.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(96,'viaje',41,'UPDATE','{\"id_programacion\": 41, \"id_sector\": 4, \"hora_salida\": \"2026-10-25 14:12:00\", \"hora_llegada\": \"2026-10-25 16:42:00\", \"volumen_entregado\": 7600.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 41, \"id_sector\": 4, \"hora_salida\": \"2026-10-25 14:12:00\", \"hora_llegada\": \"2026-10-25 16:42:00\", \"volumen_entregado\": 7600.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(97,'viaje',42,'UPDATE','{\"id_programacion\": 42, \"id_sector\": 1, \"hora_salida\": \"2026-10-26 08:08:00\", \"hora_llegada\": \"2026-10-26 11:18:00\", \"volumen_entregado\": 9400.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 42, \"id_sector\": 1, \"hora_salida\": \"2026-10-26 08:08:00\", \"hora_llegada\": \"2026-10-26 11:18:00\", \"volumen_entregado\": 9400.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(98,'viaje',43,'UPDATE','{\"id_programacion\": 43, \"id_sector\": 2, \"hora_salida\": \"2026-10-26 14:18:00\", \"hora_llegada\": \"2026-10-26 17:42:00\", \"volumen_entregado\": 8800.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 43, \"id_sector\": 2, \"hora_salida\": \"2026-10-26 14:18:00\", \"hora_llegada\": \"2026-10-26 17:42:00\", \"volumen_entregado\": 8800.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(99,'viaje',44,'UPDATE','{\"id_programacion\": 44, \"id_sector\": 3, \"hora_salida\": \"2026-10-27 08:22:00\", \"hora_llegada\": \"2026-10-27 11:52:00\", \"volumen_entregado\": 8300.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 44, \"id_sector\": 3, \"hora_salida\": \"2026-10-27 08:22:00\", \"hora_llegada\": \"2026-10-27 11:52:00\", \"volumen_entregado\": 8300.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(100,'viaje',45,'UPDATE','{\"id_programacion\": 45, \"id_sector\": 4, \"hora_salida\": \"2026-10-27 14:08:00\", \"hora_llegada\": \"2026-10-27 16:52:00\", \"volumen_entregado\": 7800.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 45, \"id_sector\": 4, \"hora_salida\": \"2026-10-27 14:08:00\", \"hora_llegada\": \"2026-10-27 16:52:00\", \"volumen_entregado\": 7800.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(101,'viaje',46,'UPDATE','{\"id_programacion\": 46, \"id_sector\": 1, \"hora_salida\": \"2026-10-28 08:14:00\", \"hora_llegada\": \"2026-10-28 11:26:00\", \"volumen_entregado\": 9100.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 46, \"id_sector\": 1, \"hora_salida\": \"2026-10-28 08:14:00\", \"hora_llegada\": \"2026-10-28 11:26:00\", \"volumen_entregado\": 9100.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(102,'viaje',47,'UPDATE','{\"id_programacion\": 47, \"id_sector\": 2, \"hora_salida\": \"2026-10-28 14:12:00\", \"hora_llegada\": \"2026-10-28 17:38:00\", \"volumen_entregado\": 8600.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 47, \"id_sector\": 2, \"hora_salida\": \"2026-10-28 14:12:00\", \"hora_llegada\": \"2026-10-28 17:38:00\", \"volumen_entregado\": 8600.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(103,'viaje',48,'UPDATE','{\"id_programacion\": 48, \"id_sector\": 3, \"hora_salida\": \"2026-10-29 08:16:00\", \"hora_llegada\": \"2026-10-29 11:46:00\", \"volumen_entregado\": 8200.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 48, \"id_sector\": 3, \"hora_salida\": \"2026-10-29 08:16:00\", \"hora_llegada\": \"2026-10-29 11:46:00\", \"volumen_entregado\": 8200.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(104,'viaje',49,'UPDATE','{\"id_programacion\": 49, \"id_sector\": 4, \"hora_salida\": \"2026-10-29 14:14:00\", \"hora_llegada\": \"2026-10-29 16:44:00\", \"volumen_entregado\": 7700.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 49, \"id_sector\": 4, \"hora_salida\": \"2026-10-29 14:14:00\", \"hora_llegada\": \"2026-10-29 16:44:00\", \"volumen_entregado\": 7700.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(105,'viaje',50,'UPDATE','{\"id_programacion\": 50, \"id_sector\": 1, \"hora_salida\": \"2026-10-30 08:10:00\", \"hora_llegada\": \"2026-10-30 11:24:00\", \"volumen_entregado\": 9300.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 50, \"id_sector\": 1, \"hora_salida\": \"2026-10-30 08:10:00\", \"hora_llegada\": \"2026-10-30 11:24:00\", \"volumen_entregado\": 9300.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(106,'viaje',51,'UPDATE','{\"id_programacion\": 51, \"id_sector\": 2, \"hora_salida\": \"2026-10-30 14:16:00\", \"hora_llegada\": \"2026-10-30 17:40:00\", \"volumen_entregado\": 8900.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 51, \"id_sector\": 2, \"hora_salida\": \"2026-10-30 14:16:00\", \"hora_llegada\": \"2026-10-30 17:40:00\", \"volumen_entregado\": 8900.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(107,'viaje',52,'UPDATE','{\"id_programacion\": 52, \"id_sector\": 3, \"hora_salida\": \"2026-10-31 08:12:00\", \"hora_llegada\": \"2026-10-31 11:42:00\", \"volumen_entregado\": 8400.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}','{\"id_programacion\": 52, \"id_sector\": 3, \"hora_salida\": \"2026-10-31 08:12:00\", \"hora_llegada\": \"2026-10-31 11:42:00\", \"volumen_entregado\": 8400.00, \"atendido\": 1, \"observacion\": \"Atendido completo\"}',NULL,'2026-11-10 18:04:39'),(108,'viaje',53,'UPDATE','{\"id_programacion\": 53, \"id_sector\": 4, \"hora_salida\": \"2026-10-31 14:18:00\", \"hora_llegada\": null, \"volumen_entregado\": 0.00, \"atendido\": 0, \"observacion\": \"En proceso\"}','{\"id_programacion\": 53, \"id_sector\": 4, \"hora_salida\": \"2026-10-31 14:18:00\", \"hora_llegada\": null, \"volumen_entregado\": 0.00, \"atendido\": 0, \"observacion\": \"En proceso\"}',NULL,'2026-11-10 18:04:39'),(109,'programacion',54,'INSERT',NULL,'{\"fecha\":\"2026-11-10\",\"turno\":\"MANANA\",\"tipo\":\"REGULAR\",\"cuadrilla\":1,\"camion\":1,\"responsable\":1,\"vias\":[55,56]}',2,'2026-11-10 18:18:59'),(110,'programacion',54,'UPDATE','{\"id_sector\": null, \"id_camion\": 1, \"id_conductor\": null, \"fecha_programacion\": \"2026-11-10\", \"turno\": \"MANANA\", \"observacion\": null}','{\"id_sector\": null, \"id_camion\": 1, \"id_conductor\": null, \"fecha_programacion\": \"2026-11-10\", \"turno\": \"MANANA\", \"observacion\": null}',2,'2026-11-10 18:19:19'),(111,'programacion',54,'UPDATE','{\"estado\":\"BORRADOR\"}','{\"estado\":\"PUBLICADA\"}',2,'2026-11-10 18:19:19'),(112,'programacion',54,'UPDATE','{\"id_sector\": null, \"id_camion\": 1, \"id_conductor\": null, \"fecha_programacion\": \"2026-11-10\", \"turno\": \"MANANA\", \"observacion\": null}','{\"id_sector\": null, \"id_camion\": 1, \"id_conductor\": null, \"fecha_programacion\": \"2026-11-10\", \"turno\": \"MANANA\", \"observacion\": null}',2,'2026-11-10 18:19:56'),(113,'viaje',54,'INSERT',NULL,'{\"id_programacion\":54,\"volumen_cargado\":8000}',2,'2026-11-10 18:19:56'),(114,'atencion_via',1,'INSERT',NULL,'{\"id_viaje\":54,\"id_programacion_via\":1,\"fuera_de_horario\":1}',2,'2026-11-10 18:20:33'),(115,'viaje',54,'UPDATE','{\"id_programacion\": 54, \"id_sector\": null, \"hora_salida\": null, \"hora_llegada\": null, \"volumen_entregado\": null, \"atendido\": 0, \"observacion\": null}','{\"id_programacion\": 54, \"id_sector\": null, \"hora_salida\": null, \"hora_llegada\": null, \"volumen_entregado\": 2000.00, \"atendido\": 0, \"observacion\": null}',2,'2026-11-10 18:21:25'),(116,'atencion_via',1,'UPDATE','{\"estado\":\"EN_PROCESO\"}','{\"estado\":\"PARCIAL\",\"volumen_entregado\":2000,\"motivo_parcial\":\"SIN_AGUA\"}',2,'2026-11-10 18:21:25'),(117,'viaje',54,'UPDATE','{\"id_programacion\": 54, \"id_sector\": null, \"hora_salida\": null, \"hora_llegada\": null, \"volumen_entregado\": 2000.00, \"atendido\": 0, \"observacion\": null}','{\"id_programacion\": 54, \"id_sector\": null, \"hora_salida\": null, \"hora_llegada\": \"2026-11-10 18:21:40\", \"volumen_entregado\": 2000.00, \"atendido\": 0, \"observacion\": null}',2,'2026-11-10 18:21:40'),(118,'viaje',54,'UPDATE','{\"estado\":\"EN_CURSO\"}','{\"estado\":\"CERRADO\"}',2,'2026-11-10 18:21:40'),(119,'viaje',55,'INSERT',NULL,'{\"id_programacion\":54,\"volumen_cargado\":6000,\"recarga_de\":54}',2,'2026-11-10 18:21:40'),(120,'atencion_via',2,'INSERT',NULL,'{\"id_viaje\":55,\"id_programacion_via\":1,\"fuera_de_horario\":1}',2,'2026-11-10 18:21:58'),(121,'viaje',55,'UPDATE','{\"id_programacion\": 54, \"id_sector\": null, \"hora_salida\": null, \"hora_llegada\": null, \"volumen_entregado\": null, \"atendido\": 0, \"observacion\": null}','{\"id_programacion\": 54, \"id_sector\": null, \"hora_salida\": null, \"hora_llegada\": null, \"volumen_entregado\": 2000.00, \"atendido\": 0, \"observacion\": null}',2,'2026-11-10 18:22:15'),(122,'atencion_via',2,'UPDATE','{\"estado\":\"EN_PROCESO\"}','{\"estado\":\"COMPLETA\",\"volumen_entregado\":2000,\"motivo_parcial\":null}',2,'2026-11-10 18:22:15'),(123,'atencion_via',3,'INSERT',NULL,'{\"id_viaje\":55,\"id_programacion_via\":2,\"fuera_de_horario\":1}',2,'2026-11-10 18:23:24'),(124,'viaje',55,'UPDATE','{\"id_programacion\": 54, \"id_sector\": null, \"hora_salida\": null, \"hora_llegada\": null, \"volumen_entregado\": 2000.00, \"atendido\": 0, \"observacion\": null}','{\"id_programacion\": 54, \"id_sector\": null, \"hora_salida\": null, \"hora_llegada\": null, \"volumen_entregado\": 6000.00, \"atendido\": 0, \"observacion\": null}',2,'2026-11-10 18:23:43'),(125,'atencion_via',3,'UPDATE','{\"estado\":\"EN_PROCESO\"}','{\"estado\":\"COMPLETA\",\"volumen_entregado\":4000,\"motivo_parcial\":null}',2,'2026-11-10 18:23:43'),(126,'reclamo',1,'UPDATE','{\"id_via\": 10, \"estado\": \"CERRADO\", \"solucion\": \"Se programo viaje adicional\", \"fecha_cierre\": \"2026-10-05 10:00:00\", \"nombre_contacto\": null, \"telefono_contacto\": null}','{\"id_via\": 10, \"estado\": \"CERRADO\", \"solucion\": \"Se programo viaje adicional\", \"fecha_cierre\": \"2026-10-05 10:00:00\", \"nombre_contacto\": null, \"telefono_contacto\": null}',NULL,'2026-11-10 18:52:20'),(127,'reclamo',2,'UPDATE','{\"id_via\": 20, \"estado\": \"ATENDIDO\", \"solucion\": \"Se reviso la carga\", \"fecha_cierre\": \"2026-10-06 09:00:00\", \"nombre_contacto\": null, \"telefono_contacto\": null}','{\"id_via\": 20, \"estado\": \"ATENDIDO\", \"solucion\": \"Se reviso la carga\", \"fecha_cierre\": \"2026-10-06 09:00:00\", \"nombre_contacto\": null, \"telefono_contacto\": null}',NULL,'2026-11-10 18:52:20'),(128,'reclamo',3,'UPDATE','{\"id_via\": 40, \"estado\": \"PENDIENTE\", \"solucion\": null, \"fecha_cierre\": null, \"nombre_contacto\": null, \"telefono_contacto\": null}','{\"id_via\": 40, \"estado\": \"PENDIENTE\", \"solucion\": null, \"fecha_cierre\": null, \"nombre_contacto\": null, \"telefono_contacto\": null}',NULL,'2026-11-10 18:52:20'),(129,'reclamo',4,'UPDATE','{\"id_via\": 1, \"estado\": \"CERRADO\", \"solucion\": \"Se programo viaje adicional\", \"fecha_cierre\": \"2026-10-08 10:00:00\", \"nombre_contacto\": null, \"telefono_contacto\": null}','{\"id_via\": 1, \"estado\": \"CERRADO\", \"solucion\": \"Se programo viaje adicional\", \"fecha_cierre\": \"2026-10-08 10:00:00\", \"nombre_contacto\": null, \"telefono_contacto\": null}',NULL,'2026-11-10 18:52:20'),(130,'reclamo',5,'UPDATE','{\"id_via\": 5, \"estado\": \"ATENDIDO\", \"solucion\": \"Se reviso la carga del camion\", \"fecha_cierre\": \"2026-10-09 09:00:00\", \"nombre_contacto\": null, \"telefono_contacto\": null}','{\"id_via\": 5, \"estado\": \"ATENDIDO\", \"solucion\": \"Se reviso la carga del camion\", \"fecha_cierre\": \"2026-10-09 09:00:00\", \"nombre_contacto\": null, \"telefono_contacto\": null}',NULL,'2026-11-10 18:52:20'),(131,'reclamo',6,'UPDATE','{\"id_via\": 10, \"estado\": \"PENDIENTE\", \"solucion\": null, \"fecha_cierre\": null, \"nombre_contacto\": null, \"telefono_contacto\": null}','{\"id_via\": 10, \"estado\": \"PENDIENTE\", \"solucion\": null, \"fecha_cierre\": null, \"nombre_contacto\": null, \"telefono_contacto\": null}',NULL,'2026-11-10 18:52:20'),(132,'reclamo',7,'UPDATE','{\"id_via\": 15, \"estado\": \"CERRADO\", \"solucion\": \"Se atendio en el siguiente turno\", \"fecha_cierre\": \"2026-10-11 11:00:00\", \"nombre_contacto\": null, \"telefono_contacto\": null}','{\"id_via\": 15, \"estado\": \"CERRADO\", \"solucion\": \"Se atendio en el siguiente turno\", \"fecha_cierre\": \"2026-10-11 11:00:00\", \"nombre_contacto\": null, \"telefono_contacto\": null}',NULL,'2026-11-10 18:52:20'),(133,'reclamo',8,'UPDATE','{\"id_via\": 20, \"estado\": \"ATENDIDO\", \"solucion\": \"Se tomo muestra para analisis\", \"fecha_cierre\": \"2026-10-12 10:00:00\", \"nombre_contacto\": null, \"telefono_contacto\": null}','{\"id_via\": 20, \"estado\": \"ATENDIDO\", \"solucion\": \"Se tomo muestra para analisis\", \"fecha_cierre\": \"2026-10-12 10:00:00\", \"nombre_contacto\": null, \"telefono_contacto\": null}',NULL,'2026-11-10 18:52:20'),(134,'reclamo',9,'UPDATE','{\"id_via\": 25, \"estado\": \"PENDIENTE\", \"solucion\": null, \"fecha_cierre\": null, \"nombre_contacto\": null, \"telefono_contacto\": null}','{\"id_via\": 25, \"estado\": \"PENDIENTE\", \"solucion\": null, \"fecha_cierre\": null, \"nombre_contacto\": null, \"telefono_contacto\": null}',NULL,'2026-11-10 18:52:20'),(135,'reclamo',10,'UPDATE','{\"id_via\": 30, \"estado\": \"CERRADO\", \"solucion\": \"Se optimizo la ruta\", \"fecha_cierre\": \"2026-10-14 09:00:00\", \"nombre_contacto\": null, \"telefono_contacto\": null}','{\"id_via\": 30, \"estado\": \"CERRADO\", \"solucion\": \"Se optimizo la ruta\", \"fecha_cierre\": \"2026-10-14 09:00:00\", \"nombre_contacto\": null, \"telefono_contacto\": null}',NULL,'2026-11-10 18:52:20'),(136,'reclamo',11,'UPDATE','{\"id_via\": 35, \"estado\": \"EN_PROCESO\", \"solucion\": null, \"fecha_cierre\": null, \"nombre_contacto\": null, \"telefono_contacto\": null}','{\"id_via\": 35, \"estado\": \"EN_PROCESO\", \"solucion\": null, \"fecha_cierre\": null, \"nombre_contacto\": null, \"telefono_contacto\": null}',NULL,'2026-11-10 18:52:20'),(137,'reclamo',12,'UPDATE','{\"id_via\": 40, \"estado\": \"PENDIENTE\", \"solucion\": null, \"fecha_cierre\": null, \"nombre_contacto\": null, \"telefono_contacto\": null}','{\"id_via\": 40, \"estado\": \"PENDIENTE\", \"solucion\": null, \"fecha_cierre\": null, \"nombre_contacto\": null, \"telefono_contacto\": null}',NULL,'2026-11-10 18:52:20'),(138,'reclamo',13,'UPDATE','{\"id_via\": 45, \"estado\": \"CERRADO\", \"solucion\": \"Se programo viaje de emergencia\", \"fecha_cierre\": \"2026-10-16 09:00:00\", \"nombre_contacto\": null, \"telefono_contacto\": null}','{\"id_via\": 45, \"estado\": \"CERRADO\", \"solucion\": \"Se programo viaje de emergencia\", \"fecha_cierre\": \"2026-10-16 09:00:00\", \"nombre_contacto\": null, \"telefono_contacto\": null}',NULL,'2026-11-10 18:52:20'),(139,'reclamo',14,'UPDATE','{\"id_via\": 2, \"estado\": \"CERRADO\", \"solucion\": \"Se programo viaje adicional\", \"fecha_cierre\": \"2026-10-17 10:00:00\", \"nombre_contacto\": null, \"telefono_contacto\": null}','{\"id_via\": 2, \"estado\": \"CERRADO\", \"solucion\": \"Se programo viaje adicional\", \"fecha_cierre\": \"2026-10-17 10:00:00\", \"nombre_contacto\": null, \"telefono_contacto\": null}',NULL,'2026-11-10 18:52:20'),(140,'reclamo',15,'UPDATE','{\"id_via\": 8, \"estado\": \"ATENDIDO\", \"solucion\": \"Se reviso la carga\", \"fecha_cierre\": \"2026-10-18 09:00:00\", \"nombre_contacto\": null, \"telefono_contacto\": null}','{\"id_via\": 8, \"estado\": \"ATENDIDO\", \"solucion\": \"Se reviso la carga\", \"fecha_cierre\": \"2026-10-18 09:00:00\", \"nombre_contacto\": null, \"telefono_contacto\": null}',NULL,'2026-11-10 18:52:20'),(141,'reclamo',16,'UPDATE','{\"id_via\": 12, \"estado\": \"PENDIENTE\", \"solucion\": null, \"fecha_cierre\": null, \"nombre_contacto\": null, \"telefono_contacto\": null}','{\"id_via\": 12, \"estado\": \"PENDIENTE\", \"solucion\": null, \"fecha_cierre\": null, \"nombre_contacto\": null, \"telefono_contacto\": null}',NULL,'2026-11-10 18:52:20'),(142,'reclamo',17,'UPDATE','{\"id_via\": 18, \"estado\": \"CERRADO\", \"solucion\": \"Se tomo muestra\", \"fecha_cierre\": \"2026-10-20 10:00:00\", \"nombre_contacto\": null, \"telefono_contacto\": null}','{\"id_via\": 18, \"estado\": \"CERRADO\", \"solucion\": \"Se tomo muestra\", \"fecha_cierre\": \"2026-10-20 10:00:00\", \"nombre_contacto\": null, \"telefono_contacto\": null}',NULL,'2026-11-10 18:52:20'),(143,'reclamo',18,'UPDATE','{\"id_via\": 22, \"estado\": \"PENDIENTE\", \"solucion\": null, \"fecha_cierre\": null, \"nombre_contacto\": null, \"telefono_contacto\": null}','{\"id_via\": 22, \"estado\": \"PENDIENTE\", \"solucion\": null, \"fecha_cierre\": null, \"nombre_contacto\": null, \"telefono_contacto\": null}',NULL,'2026-11-10 18:52:20'),(144,'reclamo',19,'UPDATE','{\"id_via\": 30, \"estado\": \"EN_PROCESO\", \"solucion\": null, \"fecha_cierre\": null, \"nombre_contacto\": null, \"telefono_contacto\": null}','{\"id_via\": 30, \"estado\": \"EN_PROCESO\", \"solucion\": null, \"fecha_cierre\": null, \"nombre_contacto\": null, \"telefono_contacto\": null}',NULL,'2026-11-10 18:52:20'),(145,'reclamo',20,'UPDATE','{\"id_via\": 38, \"estado\": \"CERRADO\", \"solucion\": \"Se optimizo la ruta\", \"fecha_cierre\": \"2026-10-23 09:00:00\", \"nombre_contacto\": null, \"telefono_contacto\": null}','{\"id_via\": 38, \"estado\": \"CERRADO\", \"solucion\": \"Se optimizo la ruta\", \"fecha_cierre\": \"2026-10-23 09:00:00\", \"nombre_contacto\": null, \"telefono_contacto\": null}',NULL,'2026-11-10 18:52:20'),(146,'reclamo',21,'UPDATE','{\"id_via\": 42, \"estado\": \"PENDIENTE\", \"solucion\": null, \"fecha_cierre\": null, \"nombre_contacto\": null, \"telefono_contacto\": null}','{\"id_via\": 42, \"estado\": \"PENDIENTE\", \"solucion\": null, \"fecha_cierre\": null, \"nombre_contacto\": null, \"telefono_contacto\": null}',NULL,'2026-11-10 18:52:20'),(147,'reclamo',22,'UPDATE','{\"id_via\": 48, \"estado\": \"ATENDIDO\", \"solucion\": \"Se programo viaje de emergencia\", \"fecha_cierre\": \"2026-10-25 10:00:00\", \"nombre_contacto\": null, \"telefono_contacto\": null}','{\"id_via\": 48, \"estado\": \"ATENDIDO\", \"solucion\": \"Se programo viaje de emergencia\", \"fecha_cierre\": \"2026-10-25 10:00:00\", \"nombre_contacto\": null, \"telefono_contacto\": null}',NULL,'2026-11-10 18:52:20'),(148,'reclamo',23,'UPDATE','{\"id_via\": 52, \"estado\": \"CERRADO\", \"solucion\": \"Se atendio en siguiente turno\", \"fecha_cierre\": \"2026-10-26 09:00:00\", \"nombre_contacto\": null, \"telefono_contacto\": null}','{\"id_via\": 52, \"estado\": \"CERRADO\", \"solucion\": \"Se atendio en siguiente turno\", \"fecha_cierre\": \"2026-10-26 09:00:00\", \"nombre_contacto\": null, \"telefono_contacto\": null}',NULL,'2026-11-10 18:52:20'),(149,'aviso',1,'INSERT',NULL,'{\"id_sector\":4,\"texto\":\"Aviso de prueba Fase 2: el reparto en Pampa Hermosa del 11\\/11 se adelanta a las 07:00 por disponibilidad del camion.\",\"motivo\":\"Cambio de horario\",\"fecha_publicacion\":\"2026-11-10 19:00:00\",\"vigente_hasta\":\"2026-11-30\",\"estado\":\"ACTIVO\"}',2,'2026-11-10 19:01:15'),(150,'reclamo',26,'UPDATE','{\"id_via\": 55, \"estado\": \"PENDIENTE\", \"solucion\": null, \"fecha_cierre\": null, \"nombre_contacto\": null, \"telefono_contacto\": null}','{\"id_via\": 55, \"estado\": \"EN_PROCESO\", \"solucion\": null, \"fecha_cierre\": null, \"nombre_contacto\": null, \"telefono_contacto\": null}',2,'2026-11-10 19:01:56'),(151,'reclamo',26,'UPDATE','{\"estado\":\"PENDIENTE\",\"version\":1}','{\"estado\":\"EN_PROCESO\",\"tipo\":1,\"respuesta_publica\":\"\",\"duplicado_de\":null}',2,'2026-11-10 19:01:56'),(152,'reclamo',26,'UPDATE','{\"id_via\": 55, \"estado\": \"EN_PROCESO\", \"solucion\": null, \"fecha_cierre\": null, \"nombre_contacto\": null, \"telefono_contacto\": null}','{\"id_via\": 55, \"estado\": \"CERRADO\", \"solucion\": \"Se verifico el recorrido y se reprogramo la entrega para el dia siguiente.\", \"fecha_cierre\": \"2026-11-10 19:03:07\", \"nombre_contacto\": null, \"telefono_contacto\": null}',2,'2026-11-10 19:03:07'),(153,'reclamo',26,'UPDATE','{\"estado\":\"EN_PROCESO\",\"version\":2}','{\"estado\":\"CERRADO\",\"tipo\":1,\"respuesta_publica\":\"Se atendio su reclamo: el camion cisterna reprogramo la entrega en su calle. Gracias por informar.\",\"duplicado_de\":null}',2,'2026-11-10 19:03:07'),(154,'programacion',55,'UPDATE','{\"id_sector\": 4, \"id_camion\": 1, \"id_conductor\": null, \"fecha_programacion\": \"2026-11-12\", \"turno\": \"MANANA\", \"observacion\": \"PRUEBA FASE 2 - cancelar para verificar aviso automatico\"}','{\"id_sector\": 4, \"id_camion\": 1, \"id_conductor\": null, \"fecha_programacion\": \"2026-11-12\", \"turno\": \"MANANA\", \"observacion\": \"PRUEBA FASE 2 - cancelar para verificar aviso automatico\"}',2,'2026-11-10 19:05:32'),(155,'programacion',55,'UPDATE','{\"estado\":\"BORRADOR\"}','{\"estado\":\"PUBLICADA\"}',2,'2026-11-10 19:05:32'),(156,'programacion',55,'UPDATE','{\"id_sector\": 4, \"id_camion\": 1, \"id_conductor\": null, \"fecha_programacion\": \"2026-11-12\", \"turno\": \"MANANA\", \"observacion\": \"PRUEBA FASE 2 - cancelar para verificar aviso automatico\"}','{\"id_sector\": 4, \"id_camion\": 1, \"id_conductor\": null, \"fecha_programacion\": \"2026-11-12\", \"turno\": \"MANANA\", \"observacion\": \"PRUEBA FASE 2 - cancelar para verificar aviso automatico | Cancelación: Prueba Fase 2: camion en mantenimiento\"}',2,'2026-11-10 19:06:00'),(157,'programacion',55,'UPDATE','{\"estado\":\"PUBLICADA\"}','{\"estado\":\"CANCELADA\",\"motivo\":\"Prueba Fase 2: camion en mantenimiento\"}',2,'2026-11-10 19:06:00'),(158,'aviso',2,'UPDATE',NULL,'{\"estado\":\"INACTIVO\"}',2,'2026-11-10 19:09:07'),(159,'aviso',1,'UPDATE',NULL,'{\"estado\":\"INACTIVO\"}',2,'2026-11-10 19:09:13');
/*!40000 ALTER TABLE `auditoria` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `autorizacion_camion`
--

DROP TABLE IF EXISTS `autorizacion_camion`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `autorizacion_camion` (
  `id_autorizacion` int(11) NOT NULL AUTO_INCREMENT,
  `id_camion` int(11) NOT NULL,
  `numero_resolucion` varchar(60) NOT NULL,
  `fecha_emision` date NOT NULL,
  `fecha_vencimiento` date NOT NULL,
  `registrado_por` int(11) DEFAULT NULL,
  `fecha_registro` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_autorizacion`),
  KEY `idx_autorizacion_camion` (`id_camion`,`fecha_vencimiento`),
  KEY `fk_autorizacion_usuario` (`registrado_por`),
  CONSTRAINT `fk_autorizacion_camion` FOREIGN KEY (`id_camion`) REFERENCES `camion` (`id_camion`),
  CONSTRAINT `fk_autorizacion_usuario` FOREIGN KEY (`registrado_por`) REFERENCES `usuario` (`id_usuario`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `autorizacion_camion`
--

LOCK TABLES `autorizacion_camion` WRITE;
/*!40000 ALTER TABLE `autorizacion_camion` DISABLE KEYS */;
/*!40000 ALTER TABLE `autorizacion_camion` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `aviso`
--

DROP TABLE IF EXISTS `aviso`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `aviso` (
  `id_aviso` int(11) NOT NULL AUTO_INCREMENT,
  `id_sector` int(11) DEFAULT NULL,
  `texto` text NOT NULL,
  `motivo` varchar(120) DEFAULT NULL,
  `fecha_publicacion` datetime NOT NULL DEFAULT current_timestamp(),
  `vigente_hasta` date DEFAULT NULL,
  `estado` enum('ACTIVO','INACTIVO') NOT NULL DEFAULT 'ACTIVO',
  `id_usuario` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_aviso`),
  KEY `idx_aviso_vigencia` (`estado`,`fecha_publicacion`,`vigente_hasta`),
  KEY `fk_aviso_sector` (`id_sector`),
  KEY `fk_aviso_usuario` (`id_usuario`),
  CONSTRAINT `fk_aviso_sector` FOREIGN KEY (`id_sector`) REFERENCES `sector` (`id_sector`) ON UPDATE CASCADE,
  CONSTRAINT `fk_aviso_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `aviso`
--

LOCK TABLES `aviso` WRITE;
/*!40000 ALTER TABLE `aviso` DISABLE KEYS */;
INSERT INTO `aviso` VALUES (1,4,'Aviso de prueba Fase 2: el reparto en Pampa Hermosa del 11/11 se adelanta a las 07:00 por disponibilidad del camion.','Cambio de horario','2026-11-10 19:00:00','2026-11-30','INACTIVO',2),(2,4,'Se comunica la cancelación del reparto programado para el 12/11/2026 (turno mañana). Motivo: Prueba Fase 2: camion en mantenimiento. Disculpe las molestias.','Cancelación de programación','2026-11-10 19:06:00','2026-11-13','INACTIVO',2);
/*!40000 ALTER TABLE `aviso` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `calendario_operacion`
--

DROP TABLE IF EXISTS `calendario_operacion`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `calendario_operacion` (
  `fecha` date NOT NULL,
  `hay_reparto` tinyint(1) NOT NULL DEFAULT 1,
  `motivo` varchar(120) DEFAULT NULL,
  `registrado_por` int(11) DEFAULT NULL,
  `fecha_registro` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`fecha`),
  KEY `idx_calendario_usuario` (`registrado_por`),
  CONSTRAINT `fk_calendario_usuario` FOREIGN KEY (`registrado_por`) REFERENCES `usuario` (`id_usuario`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `calendario_operacion`
--

LOCK TABLES `calendario_operacion` WRITE;
/*!40000 ALTER TABLE `calendario_operacion` DISABLE KEYS */;
/*!40000 ALTER TABLE `calendario_operacion` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `calle_mapa`
--

DROP TABLE IF EXISTS `calle_mapa`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `calle_mapa` (
  `id_calle` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(120) DEFAULT NULL,
  `etiqueta` varchar(160) DEFAULT NULL COMMENT 'Nombre visible; avenida larga o tramo recortado con su barrio',
  `clave` varchar(120) DEFAULT NULL COMMENT 'Nombre normalizado para busquedas',
  `tipo_via` enum('CALLE','AVENIDA','JIRON','PASAJE','PROLONGACION','OTRO') DEFAULT NULL,
  `highway` varchar(30) DEFAULT NULL,
  `id_sector` int(11) DEFAULT NULL,
  `origen_sector` enum('SIGRA','ESTIMADO') DEFAULT NULL,
  `dist_sector_m` decimal(7,1) DEFAULT NULL COMMENT 'Distancia al ancla de sector mas cercana',
  `geometria` longtext NOT NULL,
  `actualizado_en` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_calle`),
  KEY `idx_calle_mapa_clave` (`clave`),
  KEY `idx_calle_mapa_sector` (`id_sector`),
  CONSTRAINT `fk_calle_mapa_sector` FOREIGN KEY (`id_sector`) REFERENCES `sector` (`id_sector`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=638 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `calle_mapa`
--

LOCK TABLES `calle_mapa` WRITE;
/*!40000 ALTER TABLE `calle_mapa` DISABLE KEYS */;
INSERT INTO `calle_mapa` VALUES (577,'Jirón República de Canadá','Jirón República de Canadá','republica de canada','JIRON','residential',3,'SIGRA',0.0,'{\"type\":\"MultiLineString\",\"coordinates\":[[[-74.862832,-12.397623],[-74.86285825,-12.397540124999999],[-74.86288449999999,-12.397457249999999],[-74.86291075,-12.397374375],[-74.86293699999999,-12.3972915],[-74.86296324999999,-12.397208625],[-74.8629895,-12.39712575],[-74.86301574999999,-12.397042875],[-74.863042,-12.39696],[-74.86306466666666,-12.396882222222223],[-74.86308733333333,-12.396804444444445],[-74.86310999999999,-12.396726666666666],[-74.86313266666666,-12.396648888888889],[-74.86315533333334,-12.396571111111111],[-74.863178,-12.396493333333334],[-74.86320066666667,-12.396415555555555],[-74.86322333333334,-12.396337777777777],[-74.863246,-12.39626],[-74.86327275000001,-12.396182375],[-74.86329950000001,-12.39610475],[-74.86332625,-12.396027125],[-74.863353,-12.3959495],[-74.86337975000001,-12.395871875],[-74.8634065,-12.39579425],[-74.86343325,-12.395716624999999],[-74.86346,-12.395639],[-74.86348927272728,-12.395556636363636],[-74.86351854545455,-12.395474272727272],[-74.86354781818181,-12.39539190909091],[-74.86357709090909,-12.395309545454545],[-74.86360636363636,-12.395227181818182],[-74.86363563636364,-12.395144818181818],[-74.86366490909091,-12.395062454545455],[-74.86369418181819,-12.39498009090909],[-74.86372345454545,-12.394897727272728],[-74.86375272727273,-12.394815363636363],[-74.863782,-12.394733],[-74.86381177777778,-12.394657333333333],[-74.86384155555555,-12.394581666666667],[-74.86387133333334,-12.394506],[-74.86390111111112,-12.394430333333334],[-74.86393088888889,-12.394354666666667],[-74.86396066666667,-12.394279000000001],[-74.86399044444445,-12.394203333333333],[-74.86402022222222,-12.394127666666668],[-74.86405,-12.394052],[-74.86408233333334,-12.39398],[-74.86411466666667,-12.393908],[-74.864147,-12.393836],[-74.86417933333334,-12.393764000000001],[-74.86421166666666,-12.393692],[-74.864244,-12.39362],[-74.86428409523809,-12.393541761904762],[-74.8643241904762,-12.393463523809524],[-74.86436428571429,-12.393385285714286],[-74.86440438095238,-12.393307047619048],[-74.86444447619047,-12.39322880952381],[-74.86448457142858,-12.393150571428572],[-74.86452466666667,-12.393072333333334],[-74.86456476190476,-12.392994095238096],[-74.86460485714287,-12.392915857142858],[-74.86464495238096,-12.39283761904762],[-74.86468504761905,-12.39275938095238],[-74.86472514285714,-12.392681142857143],[-74.86476523809525,-12.392602904761905],[-74.86480533333334,-12.392524666666667],[-74.86484542857143,-12.392446428571429],[-74.86488552380953,-12.39236819047619],[-74.86492561904763,-12.392289952380953],[-74.86496571428572,-12.392211714285715],[-74.86500580952381,-12.392133476190477],[-74.86504590476191,-12.392055238095239],[-74.865086,-12.391977],[-74.86511,-12.391918333333333],[-74.865134,-12.391859666666667],[-74.865158,-12.391801],[-74.865184,-12.391715444444444],[-74.86520999999999,-12.391629888888888],[-74.865236,-12.391544333333332],[-74.865262,-12.391458777777776],[-74.86528799999999,-12.391373222222223],[-74.865314,-12.391287666666667],[-74.86534,-12.391202111111111],[-74.865366,-12.391116555555556],[-74.865392,-12.391031],[-74.8654275,-12.390963],[-74.865463,-12.390895],[-74.8654985,-12.390827],[-74.865534,-12.390759]],[[-74.862832,-12.397623],[-74.862837,-12.397709777777777],[-74.862842,-12.397796555555555],[-74.862847,-12.397883333333333],[-74.862852,-12.39797011111111],[-74.86285699999999,-12.398056888888888],[-74.86286199999999,-12.398143666666666],[-74.862867,-12.398230444444444],[-74.862872,-12.398317222222222],[-74.862877,-12.398404],[-74.862895,-12.39849175],[-74.86291299999999,-12.3985795],[-74.862931,-12.398667249999999],[-74.862949,-12.398755],[-74.8629772,-12.3988402],[-74.8630054,-12.3989254],[-74.8630336,-12.3990106],[-74.8630618,-12.3990958],[-74.86309,-12.399181],[-74.86311549999999,-12.39924725],[-74.863141,-12.3993135],[-74.8631665,-12.39937975],[-74.863192,-12.399446],[-74.863205,-12.399521333333333],[-74.863218,-12.399596666666667],[-74.863231,-12.399672],[-74.863241,-12.39974375],[-74.86325099999999,-12.3998155],[-74.863261,-12.39988725],[-74.863271,-12.399959],[-74.863283625,-12.4000415],[-74.86329624999999,-12.400124000000002],[-74.863308875,-12.400206500000001],[-74.8633215,-12.400289],[-74.863334125,-12.4003715],[-74.86334675,-12.400454],[-74.863359375,-12.400536500000001],[-74.863372,-12.400619],[-74.86338966666666,-12.400683],[-74.86340733333334,-12.400746999999999],[-74.863425,-12.400811],[-74.86344733333334,-12.400868333333333],[-74.86346966666666,-12.400925666666666],[-74.863492,-12.400983],[-74.86350350000001,-12.401039],[-74.863515,-12.401095],[-74.863513,-12.401165666666666],[-74.863511,-12.401236333333333],[-74.863509,-12.401307],[-74.863533,-12.401393],[-74.863567,-12.401421]],[[-74.863763,-12.403152],[-74.86378325000001,-12.40323325],[-74.8638035,-12.4033145],[-74.86382375,-12.403395750000001],[-74.863844,-12.403477],[-74.8638622,-12.4035472],[-74.8638804,-12.4036174],[-74.8638986,-12.403687600000001],[-74.8639168,-12.403757800000001],[-74.863935,-12.403828],[-74.863939,-12.403892],[-74.863948,-12.403955],[-74.863962,-12.404017],[-74.863982,-12.40408],[-74.864007,-12.404141],[-74.864037,-12.4042],[-74.864064,-12.40427],[-74.864085,-12.404342],[-74.864101,-12.404413],[-74.864112,-12.404484],[-74.864117,-12.404557],[-74.86412928571428,-12.404643],[-74.86414157142856,-12.404729],[-74.86415385714285,-12.404815],[-74.86416614285714,-12.404901],[-74.86417842857144,-12.404987],[-74.86419071428571,-12.405073],[-74.864203,-12.405159],[-74.86420733333334,-12.405223333333334],[-74.86421166666666,-12.405287666666666],[-74.864216,-12.405352]]]}','2026-11-12 02:21:30'),(578,'Jirón Jorge Chávez','Jirón Jorge Chávez','jorge chavez','JIRON','residential',2,'SIGRA',0.0,'{\"type\":\"MultiLineString\",\"coordinates\":[[[-74.864051,-12.399788],[-74.864058,-12.399712333333333],[-74.864065,-12.399636666666666],[-74.864072,-12.399560999999999],[-74.864079,-12.399485333333333],[-74.864086,-12.399409666666667],[-74.864093,-12.399334],[-74.86410383333333,-12.399244833333332],[-74.86411466666667,-12.399155666666667],[-74.8641255,-12.3990665],[-74.86413633333333,-12.398977333333333],[-74.86414716666667,-12.398888166666667],[-74.864158,-12.398799],[-74.86416811111111,-12.398710444444445],[-74.86417822222222,-12.39862188888889],[-74.86418833333333,-12.398533333333333],[-74.86419844444444,-12.398444777777778],[-74.86420855555556,-12.398356222222223],[-74.86421866666667,-12.398267666666667],[-74.86422877777778,-12.39817911111111],[-74.86423888888889,-12.398090555555555],[-74.864249,-12.398002],[-74.86425575,-12.397912],[-74.8642625,-12.397822],[-74.86426925,-12.397732],[-74.864276,-12.397642000000001],[-74.86428275,-12.397552000000001],[-74.86428950000001,-12.397462],[-74.86429625000001,-12.397372],[-74.864303,-12.397282],[-74.86431,-12.397198125000001],[-74.864317,-12.397114250000001],[-74.864324,-12.397030375],[-74.86433099999999,-12.3969465],[-74.864338,-12.396862625],[-74.864345,-12.39677875],[-74.864352,-12.396694875],[-74.864359,-12.396611],[-74.864368375,-12.396523625],[-74.86437774999999,-12.39643625],[-74.864387125,-12.396348875],[-74.8643965,-12.3962615],[-74.864405875,-12.396174125],[-74.86441525000001,-12.396086749999998],[-74.864424625,-12.395999374999999],[-74.864434,-12.395912],[-74.86444383333334,-12.395835499999999],[-74.86445366666666,-12.395759],[-74.8644635,-12.3956825],[-74.86447333333334,-12.395605999999999],[-74.86448316666666,-12.3955295],[-74.864493,-12.395453],[-74.8645074,-12.3953666],[-74.86452179999999,-12.3952802],[-74.8645362,-12.3951938],[-74.8645506,-12.3951074],[-74.864565,-12.395021],[-74.86457722222222,-12.394939222222222],[-74.86458944444445,-12.394857444444444],[-74.86460166666667,-12.394775666666666],[-74.8646138888889,-12.394693888888888],[-74.86462611111111,-12.394612111111112],[-74.86463833333333,-12.394530333333334],[-74.86465055555556,-12.394448555555556],[-74.86466277777778,-12.394366777777778],[-74.864675,-12.394285]],[[-74.864197,-12.399805],[-74.86419408333333,-12.399893083333334],[-74.86419116666667,-12.399981166666667],[-74.86418825,-12.400069250000001],[-74.86418533333334,-12.400157333333334],[-74.86418241666667,-12.400245416666667],[-74.8641795,-12.4003335],[-74.86417658333333,-12.400421583333333],[-74.86417366666666,-12.400509666666666],[-74.86417075,-12.40059775],[-74.86416783333333,-12.400685833333334],[-74.86416491666667,-12.400773916666667],[-74.864162,-12.400862],[-74.86415957142856,-12.400941571428572],[-74.86415714285714,-12.401021142857143],[-74.8641547142857,-12.401100714285715],[-74.86415228571428,-12.401180285714286],[-74.86414985714285,-12.401259857142858],[-74.86414742857143,-12.40133942857143],[-74.864145,-12.401419]],[[-74.864145,-12.401419],[-74.86414264285713,-12.401509142857144],[-74.86414028571429,-12.401599285714287],[-74.86413792857142,-12.401689428571428],[-74.86413557142856,-12.401779571428571],[-74.86413321428572,-12.401869714285715],[-74.86413085714285,-12.401959857142858],[-74.86412849999999,-12.40205],[-74.86412614285715,-12.402140142857142],[-74.86412378571428,-12.402230285714285],[-74.86412142857144,-12.402320428571429],[-74.86411907142858,-12.402410571428572],[-74.86411671428571,-12.402500714285713],[-74.86411435714287,-12.402590857142856],[-74.864112,-12.402681]]]}','2026-11-12 02:21:30'),(579,'Jirón San Sebastián','Jirón San Sebastián','san sebastian','JIRON','residential',2,'SIGRA',0.0,'{\"type\":\"MultiLineString\",\"coordinates\":[[[-74.865263,-12.398258],[-74.8652875,-12.398172],[-74.865312,-12.398086],[-74.8653365,-12.398],[-74.86536100000001,-12.397914],[-74.8653855,-12.397828],[-74.86541,-12.397742000000001],[-74.8654345,-12.397656],[-74.865459,-12.39757],[-74.865481375,-12.397488125],[-74.86550375,-12.39740625],[-74.865526125,-12.397324375],[-74.8655485,-12.3972425],[-74.865570875,-12.397160625],[-74.86559325,-12.39707875],[-74.865615625,-12.396996875],[-74.865638,-12.396915],[-74.86565675,-12.396832125],[-74.86567550000001,-12.39674925],[-74.86569425,-12.396666375],[-74.865713,-12.3965835],[-74.86573175,-12.396500625],[-74.86575049999999,-12.396417750000001],[-74.86576925,-12.396334875],[-74.865788,-12.396252],[-74.865811,-12.396172],[-74.86583399999999,-12.396092000000001],[-74.86585699999999,-12.396012],[-74.86588,-12.395932],[-74.865903,-12.395852],[-74.865926,-12.395772000000001],[-74.865949,-12.395692],[-74.86596982352941,-12.395607823529412],[-74.86599064705882,-12.395523647058823],[-74.86601147058823,-12.395439470588236],[-74.86603229411764,-12.395355294117648],[-74.86605311764706,-12.39527111764706],[-74.86607394117647,-12.39518694117647],[-74.86609476470588,-12.395102764705882],[-74.86611558823529,-12.395018588235294],[-74.86613641176471,-12.394934411764707],[-74.86615723529412,-12.394850235294118],[-74.86617805882354,-12.39476605882353],[-74.86619888235295,-12.394681882352941],[-74.86621970588236,-12.394597705882353],[-74.86624052941177,-12.394513529411764],[-74.86626135294118,-12.394429352941177],[-74.86628217647059,-12.394345176470589],[-74.866303,-12.394261],[-74.86632633333333,-12.394173666666667],[-74.86634966666666,-12.394086333333334],[-74.86637300000001,-12.393999],[-74.86639633333334,-12.393911666666666],[-74.86641966666667,-12.393824333333333],[-74.866443,-12.393737],[-74.86644345454546,-12.393650818181818],[-74.86644390909092,-12.393564636363637],[-74.86644436363636,-12.393478454545454],[-74.86644481818182,-12.393392272727272],[-74.86644527272728,-12.39330609090909],[-74.86644572727273,-12.39321990909091],[-74.86644618181819,-12.393133727272728],[-74.86644663636365,-12.393047545454547],[-74.86644709090909,-12.392961363636363],[-74.86644754545455,-12.392875181818182],[-74.866448,-12.392789],[-74.86645983333334,-12.392704916666666],[-74.86647166666667,-12.392620833333334],[-74.8664835,-12.392536750000001],[-74.86649533333333,-12.392452666666667],[-74.86650716666666,-12.392368583333333],[-74.86651900000001,-12.3922845],[-74.86653083333334,-12.392200416666668],[-74.86654266666667,-12.392116333333334],[-74.8665545,-12.39203225],[-74.86656633333334,-12.391948166666667],[-74.86657816666667,-12.391864083333335],[-74.86659,-12.39178]],[[-74.864817,-12.399876],[-74.86482716666667,-12.399800333333333],[-74.86483733333334,-12.399724666666668],[-74.8648475,-12.399649],[-74.86485766666667,-12.399573333333333],[-74.86486783333334,-12.399497666666667],[-74.864878,-12.399422],[-74.86488933333334,-12.399338333333333],[-74.86490066666667,-12.399254666666666],[-74.864912,-12.399170999999999],[-74.86492333333334,-12.399087333333334],[-74.86493466666667,-12.399003666666667],[-74.864946,-12.39892],[-74.864963875,-12.398832],[-74.86498175,-12.398744],[-74.864999625,-12.398656],[-74.8650175,-12.398568000000001],[-74.865035375,-12.39848],[-74.86505325,-12.398392],[-74.865071125,-12.398304],[-74.865089,-12.398216]],[[-74.865195,-12.39824],[-74.8651735,-12.398326874999999],[-74.865152,-12.39841375],[-74.86513049999999,-12.398500625],[-74.86510899999999,-12.3985875],[-74.8650875,-12.398674374999999],[-74.865066,-12.39876125],[-74.8650445,-12.398848125],[-74.865023,-12.398935],[-74.8650095,-12.399018],[-74.86499599999999,-12.399101],[-74.8649825,-12.399184],[-74.864969,-12.399267],[-74.8649555,-12.39935],[-74.864942,-12.399433],[-74.86492983333333,-12.399507833333333],[-74.86491766666667,-12.399582666666667],[-74.86490549999999,-12.3996575],[-74.86489333333333,-12.399732333333333],[-74.86488116666666,-12.399807166666667],[-74.864869,-12.399882]]]}','2026-11-12 02:21:30'),(580,'Jirón Cordova','Jirón Cordova','cordova','JIRON','residential',2,'SIGRA',0.0,'{\"type\":\"MultiLineString\",\"coordinates\":[[[-74.866558,-12.40174],[-74.866565,-12.401683],[-74.866586,-12.401607333333333],[-74.866607,-12.401531666666667],[-74.866628,-12.401456],[-74.86664953333334,-12.401368266666667],[-74.86667106666667,-12.401280533333333],[-74.86669260000001,-12.4011928],[-74.86671413333333,-12.401105066666666],[-74.86673566666667,-12.401017333333334],[-74.86675720000001,-12.4009296],[-74.86677873333333,-12.400841866666667],[-74.86680026666667,-12.400754133333333],[-74.8668218,-12.4006664],[-74.86684333333334,-12.400578666666666],[-74.86686486666667,-12.400490933333334],[-74.8668864,-12.4004032],[-74.86690793333334,-12.400315466666667],[-74.86692946666666,-12.400227733333333],[-74.866951,-12.40014],[-74.86697649999999,-12.400053875000001],[-74.867002,-12.39996775],[-74.8670275,-12.399881624999999],[-74.867053,-12.3997955],[-74.86707849999999,-12.399709375],[-74.867104,-12.39962325],[-74.8671295,-12.399537124999998],[-74.867155,-12.399451],[-74.86717825,-12.399367499999999],[-74.8672015,-12.399284],[-74.86722474999999,-12.3992005],[-74.86724799999999,-12.399117],[-74.86727125,-12.3990335],[-74.8672945,-12.39895],[-74.86731775,-12.3988665],[-74.867341,-12.398783],[-74.867364,-12.398702125],[-74.867387,-12.39862125],[-74.86740999999999,-12.398540375],[-74.867433,-12.3984595],[-74.867456,-12.398378625],[-74.867479,-12.39829775],[-74.867502,-12.398216875],[-74.867525,-12.398136],[-74.8675515,-12.398051624999999],[-74.86757800000001,-12.397967249999999],[-74.8676045,-12.397882874999999],[-74.867631,-12.3977985],[-74.8676575,-12.397714125],[-74.867684,-12.39762975],[-74.8677105,-12.397545375],[-74.867737,-12.397461],[-74.8677615,-12.397379125],[-74.867786,-12.39729725],[-74.8678105,-12.397215375],[-74.867835,-12.397133499999999],[-74.8678595,-12.397051625],[-74.867884,-12.39696975],[-74.8679085,-12.396887875],[-74.867933,-12.396806],[-74.867953125,-12.396728],[-74.86797324999999,-12.39665],[-74.867993375,-12.396571999999999],[-74.86801349999999,-12.396494],[-74.868033625,-12.396416],[-74.86805375,-12.396338],[-74.868073875,-12.39626],[-74.868094,-12.396182],[-74.8681169,-12.396102599999999],[-74.8681398,-12.3960232],[-74.8681627,-12.3959438],[-74.8681856,-12.3958644],[-74.86820850000001,-12.395785],[-74.8682314,-12.3957056],[-74.8682543,-12.3956262],[-74.86827720000001,-12.3955468],[-74.8683001,-12.395467400000001],[-74.868323,-12.395388]],[[-74.868699,-12.39409],[-74.86867393333334,-12.394176533333333],[-74.86864886666667,-12.394263066666667],[-74.86862380000001,-12.3943496],[-74.86859873333334,-12.394436133333334],[-74.86857366666668,-12.394522666666667],[-74.86854860000001,-12.3946092],[-74.86852353333335,-12.394695733333334],[-74.86849846666667,-12.394782266666667],[-74.8684734,-12.394868800000001],[-74.86844833333333,-12.394955333333334],[-74.86842326666667,-12.395041866666666],[-74.8683982,-12.3951284],[-74.86837313333334,-12.395214933333333],[-74.86834806666667,-12.395301466666668],[-74.868323,-12.395388]]]}','2026-11-12 02:21:30'),(581,NULL,NULL,NULL,NULL,'trunk',4,'ESTIMADO',57.4,'{\"type\":\"MultiLineString\",\"coordinates\":[[[-74.869979,-12.392973],[-74.869971,-12.393008],[-74.869959,-12.393033],[-74.869943,-12.393055],[-74.869922,-12.393075],[-74.869899,-12.39309],[-74.869872,-12.393101],[-74.869845,-12.393106],[-74.869815,-12.393107],[-74.869785,-12.393102],[-74.869757,-12.393091],[-74.869732,-12.393075],[-74.869711,-12.393055],[-74.869694,-12.393032],[-74.869682,-12.393005],[-74.869675,-12.392977],[-74.869674,-12.392948],[-74.869679,-12.392919],[-74.869689,-12.392892],[-74.869705,-12.392867],[-74.869726,-12.392845],[-74.86975,-12.392828],[-74.869778,-12.392816],[-74.869807,-12.392809],[-74.869837,-12.392808],[-74.869867,-12.392813],[-74.8699,-12.392826],[-74.869929,-12.392847],[-74.869953,-12.392873],[-74.86997,-12.392904],[-74.869979,-12.392938],[-74.869979,-12.392973]],[[-74.869807,-12.392809],[-74.8698335,-12.3927505],[-74.86986,-12.392692],[-74.86988339584533,-12.392613272535648],[-74.86990679169068,-12.392534545071298],[-74.86993018753603,-12.392455817606946],[-74.86995358338136,-12.392377090142595],[-74.86997697922669,-12.392298362678243],[-74.87000037507204,-12.392219635213891],[-74.87002377091738,-12.39214090774954],[-74.87004716676272,-12.392062180285189],[-74.87007056260805,-12.391983452820838],[-74.8700939584534,-12.391904725356486]],[[-74.87015597365043,-12.391939220517212],[-74.87013631576696,-12.392010480344808],[-74.87011665788347,-12.392081740172404],[-74.870097,-12.392153],[-74.87007371428571,-12.392233714285714],[-74.87005042857143,-12.39231442857143],[-74.87002714285714,-12.392395142857143],[-74.87000385714286,-12.392475857142857],[-74.86998057142857,-12.392556571428571],[-74.86995728571429,-12.392637285714287],[-74.869934,-12.392718],[-74.8699315,-12.3927825],[-74.869929,-12.392847]]]}','2026-11-12 02:21:30'),(582,'Jirón Colon','Jirón Colon','colon','JIRON','residential',2,'SIGRA',0.0,'{\"type\":\"MultiLineString\",\"coordinates\":[[[-74.867851,-12.401667],[-74.86788130769231,-12.401589],[-74.86791161538461,-12.401511],[-74.86794192307693,-12.401432999999999],[-74.86797223076923,-12.401355],[-74.86800253846154,-12.401277],[-74.86803284615385,-12.401199],[-74.86806315384615,-12.401121],[-74.86809346153846,-12.401043],[-74.86812376923078,-12.400965],[-74.86815407692308,-12.400887],[-74.86818438461539,-12.400809],[-74.86821469230769,-12.400731],[-74.868245,-12.400653],[-74.8682735,-12.4005713],[-74.868302,-12.4004896],[-74.8683305,-12.400407900000001],[-74.868359,-12.4003262],[-74.86838750000001,-12.4002445],[-74.86841600000001,-12.4001628],[-74.86844450000001,-12.400081100000001],[-74.86847300000001,-12.3999994],[-74.86850150000001,-12.3999177],[-74.86853,-12.399836],[-74.86855037500001,-12.399749375],[-74.86857075,-12.399662750000001],[-74.868591125,-12.399576125000001],[-74.8686115,-12.399489500000001],[-74.868631875,-12.399402875],[-74.86865225,-12.39931625],[-74.86867262499999,-12.399229625],[-74.868693,-12.399143]],[[-74.868693,-12.399143],[-74.868698,-12.399072],[-74.86872185714286,-12.398993142857144],[-74.86874571428571,-12.398914285714286],[-74.86876957142857,-12.398835428571429],[-74.86879342857142,-12.39875657142857],[-74.86881728571429,-12.398677714285714],[-74.86884114285714,-12.398598857142856],[-74.868865,-12.39852]]]}','2026-11-12 02:21:30'),(583,'Avenida San Cristóbal','Avenida San Cristóbal (Pampas Centro)','san cristobal','AVENIDA','residential',2,'SIGRA',0.0,'{\"type\":\"MultiLineString\",\"coordinates\":[[[-74.869683,-12.401159],[-74.8697548,-12.4011968],[-74.8698266,-12.4012346],[-74.8698984,-12.4012724],[-74.8699702,-12.401310200000001],[-74.870042,-12.401348],[-74.87012725,-12.401376833333334],[-74.8702125,-12.401405666666667],[-74.87029774999999,-12.4014345],[-74.870383,-12.401463333333334],[-74.87046825,-12.401492166666667],[-74.8705535,-12.401521],[-74.87063875,-12.401549833333334],[-74.870724,-12.401578666666667],[-74.87080925000001,-12.4016075],[-74.8708945,-12.401636333333334],[-74.87097975,-12.401665166666668],[-74.871065,-12.401694],[-74.87114669230769,-12.401725],[-74.87122838461539,-12.401756],[-74.87131007692308,-12.401787],[-74.87139176923077,-12.401818],[-74.87147346153847,-12.401849],[-74.87155515384616,-12.40188],[-74.87163684615385,-12.401911],[-74.87171853846154,-12.401942],[-74.87180023076924,-12.401973],[-74.87188192307693,-12.402004],[-74.87196361538462,-12.402035],[-74.87204530769232,-12.402066],[-74.872127,-12.402097],[-74.87221042857144,-12.402127714285713],[-74.87229385714286,-12.402158428571429],[-74.8723772857143,-12.402189142857143],[-74.87246071428571,-12.402219857142857],[-74.87254414285714,-12.40225057142857],[-74.87262757142857,-12.402281285714286],[-74.872711,-12.402312],[-74.87278416666666,-12.402337833333334],[-74.87285733333333,-12.402363666666666],[-74.8729305,-12.4023895],[-74.87300366666666,-12.402415333333334],[-74.87307683333333,-12.402441166666666],[-74.87315,-12.402467],[-74.8732316752268,-12.402504591546696],[-74.87331335045361,-12.402542183093395],[-74.87339502568042,-12.402579774640092],[-74.87347670090723,-12.402617366186789],[-74.87355837613404,-12.402654957733487],[-74.87364005136085,-12.402692549280184]],[[-74.867215,-12.401816],[-74.8672945,-12.401797375000001],[-74.867374,-12.40177875],[-74.8674535,-12.401760125],[-74.86753300000001,-12.4017415],[-74.8676125,-12.401722875],[-74.867692,-12.40170425],[-74.8677715,-12.401685624999999],[-74.867851,-12.401667],[-74.86791550000001,-12.401643499999999],[-74.86798,-12.40162],[-74.86805283333334,-12.401593333333333],[-74.86812566666667,-12.401566666666666],[-74.8681985,-12.40154],[-74.86827133333333,-12.401513333333334],[-74.86834416666666,-12.401486666666667],[-74.868417,-12.40146],[-74.86850466666667,-12.401433333333333],[-74.86859233333332,-12.401406666666666],[-74.86868,-12.40138],[-74.86876766666667,-12.401353333333335],[-74.86885533333333,-12.401326666666668],[-74.868943,-12.4013],[-74.869026125,-12.401306000000002],[-74.86910925000001,-12.401312],[-74.869192375,-12.401318],[-74.8692755,-12.401324],[-74.869358625,-12.401330000000002],[-74.86944175,-12.401336],[-74.869524875,-12.401342],[-74.869608,-12.401348]]]}','2026-11-12 02:21:30'),(584,'Avenida Santiago Antúnez de Mayolo','Avenida Santiago Antúnez de Mayolo (Pampa Hermosa)','santiago antunez de mayolo','AVENIDA','residential',4,'SIGRA',0.0,'{\"type\":\"MultiLineString\",\"coordinates\":[[[-74.870443,-12.393127],[-74.870519,-12.3931445],[-74.870595,-12.393162],[-74.87067099999999,-12.393179499999999],[-74.870747,-12.393196999999999],[-74.870823,-12.3932145],[-74.870899,-12.393232]],[[-74.872634,-12.393843],[-74.87270975,-12.393886583333334],[-74.8727855,-12.393930166666667],[-74.87286125,-12.39397375],[-74.87293700000001,-12.394017333333334],[-74.87301275,-12.394060916666668],[-74.8730885,-12.394104500000001],[-74.87316425,-12.394148083333333],[-74.87324,-12.394191666666666],[-74.87331575,-12.39423525],[-74.8733915,-12.394278833333333],[-74.87346725,-12.394322416666666],[-74.873543,-12.394366],[-74.873614,-12.3944035],[-74.873685,-12.394441],[-74.8737585,-12.3944525],[-74.873832,-12.394464],[-74.8739095,-12.394506],[-74.873987,-12.394548],[-74.8740475,-12.3945905],[-74.874108,-12.394632999999999],[-74.8741685,-12.3946755],[-74.874229,-12.394718],[-74.87424999999999,-12.394762],[-74.874271,-12.394806]],[[-74.869043,-12.392723],[-74.86897125,-12.3927055],[-74.8688995,-12.392688],[-74.86882775000001,-12.3926705],[-74.868756,-12.392653],[-74.8686806,-12.392629399999999],[-74.8686052,-12.3926058],[-74.8685298,-12.3925822],[-74.8684544,-12.392558600000001],[-74.868379,-12.392535],[-74.86830280000001,-12.3925204],[-74.8682266,-12.3925058],[-74.8681504,-12.3924912],[-74.8680742,-12.3924766],[-74.867998,-12.392462],[-74.8679138,-12.392433800000001],[-74.8678296,-12.3924056],[-74.8677454,-12.3923774],[-74.8676612,-12.3923492],[-74.867577,-12.392321],[-74.86749574999999,-12.392290500000001],[-74.8674145,-12.39226],[-74.86733325,-12.3922295],[-74.867252,-12.392199],[-74.86718375,-12.392166249999999],[-74.8671155,-12.3921335],[-74.86704725,-12.39210075],[-74.866979,-12.392068],[-74.8669175,-12.39203],[-74.866856,-12.391992],[-74.8667945,-12.391954],[-74.866733,-12.391916],[-74.86668533333334,-12.391870666666668],[-74.86663766666666,-12.391825333333333],[-74.86659,-12.39178],[-74.86652000000001,-12.391727666666666],[-74.86645,-12.391675333333334],[-74.86638,-12.391623],[-74.86632300000001,-12.3915656],[-74.86626600000001,-12.3915082],[-74.866209,-12.3914508],[-74.866152,-12.3913934],[-74.866095,-12.391336],[-74.86603266666667,-12.39127188888889],[-74.86597033333334,-12.391207777777778],[-74.865908,-12.391143666666666],[-74.86584566666667,-12.391079555555555],[-74.86578333333333,-12.391015444444445],[-74.865721,-12.390951333333334],[-74.86565866666666,-12.390887222222222],[-74.86559633333333,-12.39082311111111],[-74.865534,-12.390759],[-74.86549118170296,-12.390719579980502],[-74.86544836340592,-12.390680159961004]],[[-74.869043,-12.392723],[-74.86911900000001,-12.392733],[-74.869195,-12.392743],[-74.8692722,-12.392763799999999],[-74.8693494,-12.392784599999999],[-74.8694266,-12.3928054],[-74.8695038,-12.3928262],[-74.869581,-12.392847],[-74.8696535,-12.392845999999999],[-74.869726,-12.392845]],[[-74.869979,-12.392938],[-74.870035,-12.392963],[-74.870091,-12.392988],[-74.87015366666667,-12.393007333333333],[-74.87021633333333,-12.393026666666668],[-74.870279,-12.393046],[-74.870361,-12.393086499999999],[-74.870443,-12.393127]],[[-74.870443,-12.393127],[-74.870358,-12.393123],[-74.870273,-12.393119],[-74.87020466666667,-12.393103666666667],[-74.87013633333333,-12.393088333333333],[-74.870068,-12.393073],[-74.869995,-12.393073999999999],[-74.869922,-12.393075]],[[-74.869682,-12.393005],[-74.869617,-12.3929625],[-74.869552,-12.39292],[-74.86947175,-12.392894],[-74.8693915,-12.392868],[-74.86931125,-12.392842],[-74.869231,-12.392816],[-74.86916833333333,-12.392785],[-74.86910566666667,-12.392754],[-74.869043,-12.392723]]]}','2026-11-12 02:21:30'),(585,NULL,NULL,NULL,NULL,'residential',3,'ESTIMADO',18.2,'{\"type\":\"MultiLineString\",\"coordinates\":[[[-74.863782,-12.394733],[-74.8638603,-12.394761800000001],[-74.8639386,-12.3947906],[-74.8640169,-12.3948194],[-74.8640952,-12.3948482],[-74.86417349999999,-12.394877000000001],[-74.8642518,-12.3949058],[-74.8643301,-12.3949346],[-74.8644084,-12.3949634],[-74.8644867,-12.3949922],[-74.864565,-12.395021]],[[-74.865797,-12.404949],[-74.86570950000001,-12.4049415],[-74.865622,-12.404934]],[[-74.864112,-12.402681],[-74.864096,-12.402740999999999],[-74.86408,-12.402801],[-74.864029,-12.4028615],[-74.863978,-12.402922],[-74.86391900000001,-12.402953499999999],[-74.86386,-12.402985],[-74.863834,-12.402992],[-74.863811,-12.403005],[-74.86379,-12.403022],[-74.863774,-12.403042],[-74.863762,-12.403068],[-74.863756,-12.403096],[-74.863756,-12.403125],[-74.863763,-12.403152]],[[-74.864203,-12.405159],[-74.86428475,-12.40515025],[-74.8643665,-12.4051415],[-74.86444825000001,-12.40513275],[-74.86453,-12.405124],[-74.86461175,-12.40511525],[-74.8646935,-12.4051065],[-74.86477525000001,-12.40509775],[-74.864857,-12.405089]]]}','2026-11-12 02:21:30'),(586,'Jirón Grau','Jirón Grau (Pampas Centro)','grau','JIRON','residential',2,'SIGRA',0.0,'{\"type\":\"MultiLineString\",\"coordinates\":[[[-74.872836,-12.401342],[-74.87280100000001,-12.401302],[-74.872766,-12.401262],[-74.87269477777778,-12.401205444444443],[-74.87262355555555,-12.401148888888889],[-74.87255233333333,-12.401092333333333],[-74.87248111111111,-12.401035777777777],[-74.87240988888888,-12.400979222222222],[-74.87233866666666,-12.400922666666666],[-74.87226744444445,-12.40086611111111],[-74.87219622222221,-12.400809555555556],[-74.872125,-12.400753],[-74.872068,-12.400689833333333],[-74.872011,-12.400626666666666],[-74.87195399999999,-12.4005635],[-74.87189699999999,-12.400500333333333],[-74.87183999999999,-12.400437166666666],[-74.871783,-12.400374],[-74.8717325,-12.40032525],[-74.87168199999999,-12.4002765],[-74.8716315,-12.400227749999999],[-74.871581,-12.400179],[-74.87150657142858,-12.40012857142857],[-74.87143214285715,-12.400078142857142],[-74.87135771428572,-12.400027714285713],[-74.87128328571428,-12.399977285714286],[-74.87120885714286,-12.399926857142857],[-74.87113442857142,-12.399876428571428],[-74.87106,-12.399826],[-74.87098,-12.3998075],[-74.8709,-12.399788999999998],[-74.87082,-12.399770499999999],[-74.87074,-12.399752]],[[-74.87074,-12.399752],[-74.870654875,-12.399728125],[-74.87056975,-12.39970425],[-74.870484625,-12.399680374999999],[-74.87039949999999,-12.399656499999999],[-74.87031437499999,-12.399632625],[-74.87022925,-12.39960875],[-74.870144125,-12.399584875],[-74.870059,-12.399561],[-74.86997575,-12.39953575],[-74.86989249999999,-12.3995105],[-74.86980925,-12.39948525],[-74.869726,-12.399460000000001],[-74.86964275,-12.399434750000001],[-74.86955950000001,-12.3994095],[-74.86947625,-12.39938425],[-74.869393,-12.399359],[-74.8693055,-12.399332000000001],[-74.869218,-12.399305],[-74.8691305,-12.399278],[-74.869043,-12.399251],[-74.8689555,-12.399224],[-74.86886799999999,-12.399197000000001],[-74.8687805,-12.39917],[-74.868693,-12.399143]],[[-74.868693,-12.399143],[-74.868610875,-12.39911925],[-74.86852875,-12.399095500000001],[-74.86844662499999,-12.399071750000001],[-74.8683645,-12.399048],[-74.868282375,-12.39902425],[-74.86820025,-12.3990005],[-74.868118125,-12.398976750000001],[-74.868036,-12.398953]],[[-74.872836,-12.401342],[-74.87290915384617,-12.401384538461539],[-74.87298230769231,-12.401427076923076],[-74.87305546153847,-12.401469615384615],[-74.87312861538462,-12.401512153846154],[-74.87320176923077,-12.401554692307691],[-74.87327492307692,-12.40159723076923],[-74.87334807692308,-12.40163976923077],[-74.87342123076922,-12.401682307692308],[-74.87349438461538,-12.401724846153845],[-74.87356753846153,-12.401767384615384],[-74.87364069230769,-12.401809923076923],[-74.87371384615383,-12.40185246153846],[-74.873787,-12.401895]],[[-74.873787,-12.401895],[-74.8738475,-12.401962625],[-74.873908,-12.40203025],[-74.87396849999999,-12.402097874999999],[-74.874029,-12.402165499999999],[-74.8740895,-12.402233125],[-74.87414999999999,-12.40230075],[-74.87421049999999,-12.402368375],[-74.874271,-12.402436],[-74.87432901925456,-12.402478271171185],[-74.87438703850914,-12.402520542342371],[-74.87444505776371,-12.402562813513557]]]}','2026-11-12 02:21:30'),(587,'Jirón Alfonso Ugarte','Jirón Alfonso Ugarte','alfonso ugarte','JIRON','residential',2,'SIGRA',0.0,'{\"type\":\"LineString\",\"coordinates\":[[-74.862949,-12.398755],[-74.86303535714286,-12.398758142857142],[-74.86312171428571,-12.398761285714285],[-74.86320807142857,-12.398764428571429],[-74.86329442857144,-12.398767571428571],[-74.86338078571428,-12.398770714285714],[-74.86346714285715,-12.398773857142857],[-74.8635535,-12.398776999999999],[-74.86363985714286,-12.398780142857143],[-74.86372621428572,-12.398783285714286],[-74.86381257142857,-12.398786428571428],[-74.86389892857143,-12.398789571428571],[-74.86398528571429,-12.398792714285715],[-74.86407164285714,-12.398795857142858],[-74.864158,-12.398799],[-74.86424555555556,-12.398812444444445],[-74.86433311111111,-12.39882588888889],[-74.86442066666667,-12.398839333333333],[-74.86450822222223,-12.398852777777778],[-74.86459577777778,-12.398866222222223],[-74.86468333333333,-12.398879666666668],[-74.8647708888889,-12.39889311111111],[-74.86485844444445,-12.398906555555556],[-74.864946,-12.39892],[-74.865023,-12.398935],[-74.86510557142857,-12.398952285714286],[-74.86518814285714,-12.398969571428571],[-74.86527071428571,-12.398986857142857],[-74.86535328571428,-12.399004142857143],[-74.86543585714286,-12.399021428571428],[-74.86551842857142,-12.399038714285714],[-74.865601,-12.399056],[-74.8656879,-12.3990774],[-74.8657748,-12.399098799999999],[-74.8658617,-12.3991202],[-74.8659486,-12.3991416],[-74.86603550000001,-12.399163],[-74.86612240000001,-12.3991844],[-74.86620930000001,-12.399205799999999],[-74.86629620000001,-12.3992272],[-74.86638310000001,-12.3992486],[-74.86647,-12.39927],[-74.866555625,-12.399292625],[-74.86664125,-12.399315249999999],[-74.866726875,-12.399337874999999],[-74.86681250000001,-12.3993605],[-74.866898125,-12.399383125],[-74.86698375,-12.39940575],[-74.867069375,-12.399428375],[-74.867155,-12.399451],[-74.867240375,-12.399476499999999],[-74.86732574999999,-12.399501999999998],[-74.867411125,-12.3995275],[-74.8674965,-12.399553],[-74.867581875,-12.399578499999999],[-74.86766725000001,-12.399604],[-74.86775262500001,-12.3996295],[-74.867838,-12.399655]]}','2026-11-12 02:21:30'),(588,NULL,NULL,NULL,NULL,'residential',2,'ESTIMADO',36.8,'{\"type\":\"MultiLineString\",\"coordinates\":[[[-74.87413,-12.402016],[-74.874172,-12.401940666666667],[-74.874214,-12.401865333333333],[-74.874256,-12.40179],[-74.87430075,-12.401719083333333],[-74.8743455,-12.401648166666666],[-74.87439025,-12.401577249999999],[-74.874435,-12.401506333333334],[-74.87447975,-12.401435416666667],[-74.8745245,-12.4013645],[-74.87456925,-12.401293583333333],[-74.874614,-12.401222666666666],[-74.87465875,-12.40115175],[-74.8747035,-12.401080833333333],[-74.87474825,-12.401009916666666],[-74.874793,-12.400939]],[[-74.873747,-12.401418],[-74.87381971428572,-12.401471142857142],[-74.87389242857142,-12.401524285714286],[-74.87396514285714,-12.401577428571429],[-74.87403785714285,-12.401630571428571],[-74.87411057142857,-12.401683714285713],[-74.87418328571428,-12.401736857142858],[-74.874256,-12.40179]],[[-74.866557,-12.394371],[-74.86654275000001,-12.394291749999999],[-74.8665285,-12.3942125],[-74.86651425,-12.39413325],[-74.8665,-12.394054],[-74.86648575000001,-12.39397475],[-74.8664715,-12.3938955],[-74.86645725,-12.39381625],[-74.866443,-12.393737]],[[-74.868417,-12.40146],[-74.86844037499999,-12.40137775],[-74.86846374999999,-12.4012955],[-74.868487125,-12.40121325],[-74.8685105,-12.401131],[-74.868533875,-12.401048750000001],[-74.86855725000001,-12.400966500000001],[-74.868580625,-12.40088425],[-74.868604,-12.400802]],[[-74.86798,-12.40162],[-74.868008,-12.401705],[-74.868036,-12.40179],[-74.86805,-12.40184],[-74.86807,-12.401887],[-74.868095,-12.401932],[-74.868128,-12.401975],[-74.868165,-12.402013],[-74.868208,-12.402047],[-74.868255,-12.40207],[-74.868299,-12.402099],[-74.868338,-12.402135],[-74.868371,-12.402175],[-74.868398,-12.40222],[-74.86842899999999,-12.402286],[-74.86846,-12.402352],[-74.868491,-12.402417999999999],[-74.868522,-12.402484],[-74.86855333333334,-12.402557333333332],[-74.86858466666666,-12.402630666666667],[-74.868616,-12.402704],[-74.868635,-12.402767],[-74.86865,-12.40283],[-74.86865800000001,-12.40288],[-74.868666,-12.40293]],[[-74.867988,-12.393854],[-74.868067,-12.393880222222222],[-74.868146,-12.393906444444443],[-74.868225,-12.393932666666666],[-74.868304,-12.39395888888889],[-74.86838300000001,-12.39398511111111],[-74.86846200000001,-12.394011333333333],[-74.86854100000001,-12.394037555555556],[-74.86862,-12.394063777777777],[-74.868699,-12.39409],[-74.868775,-12.394115000000001],[-74.868851,-12.39414],[-74.868927,-12.394165000000001],[-74.869003,-12.39419],[-74.869079,-12.394215],[-74.869155,-12.39424],[-74.869231,-12.394265]],[[-74.868417,-12.40146],[-74.8684545,-12.40154],[-74.868492,-12.40162],[-74.868504,-12.4016855],[-74.868516,-12.401751],[-74.8685445,-12.401811],[-74.868573,-12.401871],[-74.8686035,-12.401939500000001],[-74.868634,-12.402008],[-74.86864349999999,-12.402059000000001],[-74.868653,-12.40211],[-74.8686865,-12.40219375],[-74.86872,-12.4022775],[-74.8687535,-12.40236125],[-74.868787,-12.402445]],[[-74.87171,-12.396592],[-74.871791875,-12.396627500000001],[-74.87187374999999,-12.396663],[-74.871955625,-12.3966985],[-74.8720375,-12.396734],[-74.872119375,-12.396769500000001],[-74.87220125,-12.396805],[-74.872283125,-12.3968405],[-74.872365,-12.396876]],[[-74.875418,-12.402235],[-74.87540861020616,-12.402317160696072],[-74.87539922041233,-12.402399321392144]],[[-74.867122,-12.401906],[-74.86703449999999,-12.4018865],[-74.866947,-12.401867000000001],[-74.8668595,-12.4018475],[-74.866772,-12.401828],[-74.86668449999999,-12.401808500000001],[-74.866597,-12.401789],[-74.866558,-12.40174]]]}','2026-11-12 02:21:30'),(589,'Pasaje Manuel Abad','Pasaje Manuel Abad','manuel abad','PASAJE','residential',3,'ESTIMADO',19.8,'{\"type\":\"LineString\",\"coordinates\":[[-74.865978,-12.402537],[-74.8660671,-12.402555300000001],[-74.86615619999999,-12.4025736],[-74.8662453,-12.402591900000001],[-74.8663344,-12.4026102],[-74.8664235,-12.4026285],[-74.8665126,-12.402646800000001],[-74.86660169999999,-12.4026651],[-74.8666908,-12.4026834],[-74.8667799,-12.4027017],[-74.866869,-12.40272]]}','2026-11-12 02:21:30'),(590,'Pasaje José Santos Chocano','Pasaje José Santos Chocano','jose santos chocano','PASAJE','residential',2,'ESTIMADO',9.2,'{\"type\":\"LineString\",\"coordinates\":[[-74.871858,-12.400955],[-74.87192475,-12.4009045],[-74.87199150000001,-12.400853999999999],[-74.87205825,-12.4008035],[-74.872125,-12.400753],[-74.8721912,-12.4007012],[-74.8722574,-12.4006494],[-74.8723236,-12.4005976],[-74.8723898,-12.4005458],[-74.872456,-12.400494]]}','2026-11-12 02:21:30'),(591,'Jirón República de España','Jirón República de España','republica de espana','JIRON','residential',2,'SIGRA',0.0,'{\"type\":\"MultiLineString\",\"coordinates\":[[[-74.866459,-12.396455],[-74.86647875,-12.396374625],[-74.8664985,-12.39629425],[-74.86651825000001,-12.396213874999999],[-74.866538,-12.3961335],[-74.86655775,-12.396053125],[-74.8665775,-12.395972749999999],[-74.86659725000001,-12.395892374999999],[-74.866617,-12.395812],[-74.86663953333334,-12.395728866666666],[-74.86666206666668,-12.395645733333334],[-74.8666846,-12.3955626],[-74.86670713333334,-12.395479466666666],[-74.86672966666667,-12.395396333333332],[-74.86675220000001,-12.3953132],[-74.86677473333334,-12.395230066666667],[-74.86679726666667,-12.395146933333333],[-74.8668198,-12.395063799999999],[-74.86684233333334,-12.394980666666667],[-74.86686486666667,-12.394897533333333],[-74.86688740000001,-12.3948144],[-74.86690993333333,-12.394731266666666],[-74.86693246666667,-12.394648133333334],[-74.866955,-12.394565]],[[-74.865998,-12.398419],[-74.86602075,-12.39833675],[-74.8660435,-12.3982545],[-74.86606625,-12.39817225],[-74.866089,-12.39809],[-74.86611175,-12.39800775],[-74.8661345,-12.3979255],[-74.86615725,-12.39784325],[-74.86618,-12.397761],[-74.866200125,-12.397675249999999],[-74.86622025,-12.397589499999999],[-74.866240375,-12.397503749999998],[-74.86626050000001,-12.397417999999998],[-74.866280625,-12.39733225],[-74.86630075000001,-12.3972465],[-74.866320875,-12.39716075],[-74.866341,-12.397075]]]}','2026-11-12 02:21:30'),(592,'Pasaje Landeeo','Pasaje Landeeo','landeeo','PASAJE','residential',2,'ESTIMADO',19.1,'{\"type\":\"LineString\",\"coordinates\":[[-74.863776,-12.399266],[-74.86385525,-12.399283],[-74.8639345,-12.3993],[-74.86401375,-12.399317],[-74.864093,-12.399334],[-74.86418022222222,-12.399343777777778],[-74.86426744444444,-12.399353555555555],[-74.86435466666667,-12.399363333333334],[-74.86444188888889,-12.39937311111111],[-74.86452911111111,-12.399382888888889],[-74.86461633333333,-12.399392666666666],[-74.86470355555556,-12.399402444444444],[-74.86479077777778,-12.399412222222221],[-74.864878,-12.399422],[-74.864942,-12.399433]]}','2026-11-12 02:21:30'),(593,'Jirón Mariscal Cáceres','Jirón Mariscal Cáceres','mariscal caceres','JIRON','residential',2,'SIGRA',0.0,'{\"type\":\"LineString\",\"coordinates\":[[-74.876226,-12.401604],[-74.87614957142857,-12.401564571428572],[-74.87607314285715,-12.401525142857142],[-74.87599671428572,-12.401485714285714],[-74.87592028571429,-12.401446285714286],[-74.87584385714285,-12.401406857142858],[-74.87576742857144,-12.401367428571428],[-74.875691,-12.401328],[-74.875603,-12.401312599999999],[-74.87551500000001,-12.4012972],[-74.875427,-12.4012818],[-74.87533900000001,-12.4012664],[-74.875251,-12.401251],[-74.87518557142857,-12.40120642857143],[-74.87512014285714,-12.401161857142856],[-74.87505471428571,-12.401117285714285],[-74.87498928571429,-12.401072714285714],[-74.87492385714286,-12.401028142857143],[-74.87485842857143,-12.40098357142857],[-74.874793,-12.400939],[-74.8747370909091,-12.400876818181818],[-74.87468118181818,-12.400814636363636],[-74.87462527272727,-12.400752454545454],[-74.87456936363637,-12.400690272727273],[-74.87451345454545,-12.400628090909091],[-74.87445754545455,-12.400565909090908],[-74.87440163636363,-12.400503727272726],[-74.87434572727273,-12.400441545454544],[-74.87428981818182,-12.400379363636363],[-74.8742339090909,-12.400317181818181],[-74.874178,-12.400255],[-74.8741215,-12.40020275],[-74.874065,-12.400150499999999],[-74.8740085,-12.40009825],[-74.873952,-12.400046],[-74.873885625,-12.3999885],[-74.87381925,-12.399930999999999],[-74.873752875,-12.3998735],[-74.87368649999999,-12.399816],[-74.873620125,-12.399758499999999],[-74.87355375,-12.399701],[-74.873487375,-12.3996435],[-74.873421,-12.399586],[-74.87335499999999,-12.399530666666665],[-74.873289,-12.399475333333333],[-74.873223,-12.39942],[-74.87315699999999,-12.399364666666667],[-74.873091,-12.399309333333333],[-74.873025,-12.399253999999999],[-74.872959,-12.399198666666667],[-74.872893,-12.399143333333333],[-74.872827,-12.399088],[-74.872761,-12.399032666666667],[-74.87269500000001,-12.398977333333335],[-74.872629,-12.398922],[-74.87256485714286,-12.39885842857143],[-74.87250071428572,-12.398794857142857],[-74.87243657142858,-12.398731285714286],[-74.87237242857142,-12.398667714285715],[-74.87230828571428,-12.398604142857144],[-74.87224414285714,-12.39854057142857],[-74.87218,-12.398477],[-74.87211542857143,-12.398413285714286],[-74.87205085714285,-12.398349571428572],[-74.87198628571429,-12.398285857142858],[-74.87192171428572,-12.398222142857142],[-74.87185714285715,-12.398158428571428],[-74.87179257142857,-12.398094714285714],[-74.871728,-12.398031],[-74.8716516,-12.3979822],[-74.87157520000001,-12.3979334],[-74.8714988,-12.3978846],[-74.8714224,-12.3978358],[-74.871346,-12.397787],[-74.871262,-12.397761],[-74.871178,-12.397734999999999],[-74.871094,-12.397708999999999],[-74.87101,-12.397682999999999],[-74.87092600000001,-12.397657],[-74.87084200000001,-12.397631],[-74.87075800000001,-12.397605],[-74.87067400000001,-12.397579],[-74.87059,-12.397553],[-74.87050425000001,-12.39753125],[-74.8704185,-12.3975095],[-74.87033275,-12.39748775],[-74.870247,-12.397466000000001],[-74.87016125000001,-12.397444250000001],[-74.87007550000001,-12.397422500000001],[-74.86998975,-12.397400750000001],[-74.869904,-12.397379],[-74.86982375000001,-12.397353125],[-74.8697435,-12.39732725],[-74.86966325,-12.397301375],[-74.869583,-12.3972755],[-74.86950275000001,-12.397249625],[-74.86942250000001,-12.39722375],[-74.86934225,-12.397197875],[-74.869262,-12.397172],[-74.86918325,-12.39715],[-74.8691045,-12.397127999999999],[-74.86902575,-12.397105999999999],[-74.868947,-12.397084],[-74.86886825,-12.397062],[-74.8687895,-12.39704],[-74.86871075,-12.397018],[-74.868632,-12.396996],[-74.868544625,-12.39697225],[-74.86845725,-12.3969485],[-74.868369875,-12.39692475],[-74.86828249999999,-12.396901],[-74.868195125,-12.39687725],[-74.86810775,-12.396853499999999],[-74.868020375,-12.39682975],[-74.867933,-12.396806],[-74.867845375,-12.396785625],[-74.86775775,-12.39676525],[-74.86767012499999,-12.396744875],[-74.8675825,-12.3967245],[-74.867494875,-12.396704125],[-74.86740725,-12.39668375],[-74.867319625,-12.396663375],[-74.867232,-12.396643],[-74.86714611111111,-12.39662211111111],[-74.86706022222222,-12.396601222222221],[-74.86697433333333,-12.396580333333333],[-74.86688844444444,-12.396559444444444],[-74.86680255555557,-12.396538555555555],[-74.86671666666668,-12.396517666666666],[-74.86663077777779,-12.396496777777777],[-74.8665448888889,-12.396475888888888],[-74.866459,-12.396455],[-74.866375125,-12.396429625],[-74.86629125,-12.39640425],[-74.866207375,-12.396378875],[-74.8661235,-12.3963535],[-74.866039625,-12.396328125],[-74.86595575,-12.39630275],[-74.865871875,-12.396277375],[-74.865788,-12.396252],[-74.865703375,-12.39623075],[-74.86561875,-12.396209500000001],[-74.865534125,-12.39618825],[-74.8654495,-12.396167],[-74.865364875,-12.39614575],[-74.86528025,-12.396124499999999],[-74.865195625,-12.39610325],[-74.865111,-12.396082],[-74.865026375,-12.39606075],[-74.86494175,-12.3960395],[-74.864857125,-12.39601825],[-74.8647725,-12.395997],[-74.864687875,-12.39597575],[-74.86460325,-12.395954499999998],[-74.864518625,-12.395933249999999],[-74.864434,-12.395912],[-74.86435283333334,-12.39588925],[-74.86427166666667,-12.395866499999999],[-74.8641905,-12.39584375],[-74.86410933333333,-12.395821],[-74.86402816666667,-12.395798249999999],[-74.863947,-12.3957755],[-74.86386583333334,-12.39575275],[-74.86378466666667,-12.395729999999999],[-74.8637035,-12.39570725],[-74.86362233333334,-12.3956845],[-74.86354116666666,-12.395661749999999],[-74.86346,-12.395639]]}','2026-11-12 02:21:30'),(594,'Jirón Santos Chocano','Jirón Santos Chocano','santos chocano','JIRON','residential',2,'SIGRA',0.0,'{\"type\":\"LineString\",\"coordinates\":[[-74.873095,-12.400006],[-74.87314933333334,-12.399936],[-74.87320366666667,-12.399866],[-74.87325799999999,-12.399795999999998],[-74.87331233333333,-12.399726],[-74.87336666666667,-12.399656],[-74.873421,-12.399586],[-74.87347388888888,-12.399515333333333],[-74.87352677777777,-12.399444666666666],[-74.87357966666666,-12.399374],[-74.87363255555555,-12.399303333333332],[-74.87368544444445,-12.399232666666666],[-74.87373833333334,-12.399161999999999],[-74.87379122222222,-12.399091333333333],[-74.87384411111111,-12.399020666666665],[-74.873897,-12.39895],[-74.87394733333333,-12.398912666666666],[-74.87399766666667,-12.398875333333333],[-74.874048,-12.398838]]}','2026-11-12 02:21:30'),(595,'Jirón El Sol','Jirón El Sol','el sol','JIRON','residential',2,'SIGRA',0.0,'{\"type\":\"LineString\",\"coordinates\":[[-74.873149,-12.401279],[-74.8731936,-12.401202900000001],[-74.8732382,-12.4011268],[-74.8732828,-12.4010507],[-74.8733274,-12.4009746],[-74.87337199999999,-12.4008985],[-74.8734166,-12.400822400000001],[-74.8734612,-12.4007463],[-74.87350579999999,-12.4006702],[-74.8735504,-12.4005941],[-74.873595,-12.400518],[-74.87364274999999,-12.40044975],[-74.8736905,-12.4003815],[-74.87373825,-12.40031325],[-74.873786,-12.400245],[-74.87384133333333,-12.400178666666667],[-74.87389666666667,-12.400112333333333],[-74.873952,-12.400046]]}','2026-11-12 02:21:30'),(596,'Avenida Progreso','Avenida Progreso (Pampas Centro)','progreso','AVENIDA','primary',2,'SIGRA',0.0,'{\"type\":\"MultiLineString\",\"coordinates\":[[[-74.868632,-12.396996],[-74.868633,-12.396937],[-74.868634,-12.396878],[-74.8686585,-12.396795166666665],[-74.868683,-12.396712333333333],[-74.8687075,-12.3966295],[-74.868732,-12.396546666666666],[-74.8687565,-12.396463833333334],[-74.868781,-12.396381],[-74.868803375,-12.396302375],[-74.86882575,-12.39622375],[-74.868848125,-12.396145125],[-74.8688705,-12.3960665],[-74.868892875,-12.395987875],[-74.86891525,-12.395909249999999],[-74.868937625,-12.395830625],[-74.86896,-12.395752],[-74.86898490322581,-12.39566564516129],[-74.86900980645161,-12.39557929032258],[-74.86903470967742,-12.39549293548387],[-74.86905961290323,-12.395406580645162],[-74.86908451612904,-12.39532022580645],[-74.86910941935484,-12.395233870967742],[-74.86913432258065,-12.395147516129033],[-74.86915922580646,-12.395061161290322],[-74.86918412903226,-12.394974806451613],[-74.86920903225807,-12.394888451612903],[-74.86923393548388,-12.394802096774193],[-74.86925883870968,-12.394715741935483],[-74.86928374193549,-12.394629387096774],[-74.8693086451613,-12.394543032258063],[-74.8693335483871,-12.394456677419354],[-74.8693584516129,-12.394370322580645],[-74.8693833548387,-12.394283967741936],[-74.86940825806451,-12.394197612903225],[-74.86943316129032,-12.394111258064516],[-74.86945806451612,-12.394024903225807],[-74.86948296774193,-12.393938548387096],[-74.86950787096774,-12.393852193548387],[-74.86953277419354,-12.393765838709678],[-74.86955767741935,-12.393679483870967],[-74.86958258064516,-12.393593129032258],[-74.86960748387096,-12.393506774193549],[-74.86963238709677,-12.393420419354838],[-74.86965729032258,-12.393334064516129],[-74.86968219354839,-12.39324770967742],[-74.86970709677419,-12.393161354838709],[-74.869732,-12.393075]],[[-74.869845,-12.393106],[-74.8698185625,-12.3931896875],[-74.869792125,-12.393273375],[-74.86976568749999,-12.3933570625],[-74.86973925,-12.39344075],[-74.8697128125,-12.3935244375],[-74.869686375,-12.393608125],[-74.8696599375,-12.3936918125],[-74.86963349999999,-12.3937755],[-74.8696070625,-12.393859187499999],[-74.869580625,-12.393942874999999],[-74.8695541875,-12.394026562499999],[-74.86952775,-12.394110249999999],[-74.8695013125,-12.394193937499999],[-74.869474875,-12.394277624999999],[-74.8694484375,-12.3943613125],[-74.869422,-12.394445],[-74.86939783333334,-12.394529583333332],[-74.86937366666666,-12.394614166666667],[-74.8693495,-12.39469875],[-74.86932533333334,-12.394783333333333],[-74.86930116666666,-12.394867916666666],[-74.869277,-12.394952499999999],[-74.86925283333333,-12.395037083333333],[-74.86922866666666,-12.395121666666666],[-74.8692045,-12.39520625],[-74.86918033333333,-12.395290833333334],[-74.86915616666666,-12.395375416666667],[-74.869132,-12.39546],[-74.86910574999999,-12.395541999999999],[-74.8690795,-12.395624],[-74.86905325000001,-12.395706],[-74.869027,-12.395788],[-74.8690058,-12.3958646],[-74.8689846,-12.3959412],[-74.8689634,-12.396017800000001],[-74.8689422,-12.3960944],[-74.868921,-12.396171],[-74.86889633333334,-12.396252333333335],[-74.86887166666666,-12.396333666666667],[-74.868847,-12.396415000000001],[-74.86882233333334,-12.396496333333333],[-74.86879766666667,-12.396577666666667],[-74.868773,-12.396659],[-74.86874833333334,-12.396740333333334],[-74.86872366666667,-12.396821666666666],[-74.868699,-12.396903],[-74.8686655,-12.3969495],[-74.868632,-12.396996]],[[-74.868441,-12.397654],[-74.868464875,-12.39757175],[-74.86848875000001,-12.397489499999999],[-74.86851262500001,-12.397407249999999],[-74.8685365,-12.397324999999999],[-74.868560375,-12.39724275],[-74.86858425,-12.3971605],[-74.86860812500001,-12.39707825],[-74.868632,-12.396996]],[[-74.868036,-12.398953],[-74.868058125,-12.39887575],[-74.86808025,-12.3987985],[-74.868102375,-12.39872125],[-74.8681245,-12.398644],[-74.868146625,-12.39856675],[-74.86816875,-12.3984895],[-74.868190875,-12.39841225],[-74.868213,-12.398335],[-74.8682415,-12.398249875],[-74.86827,-12.39816475],[-74.8682985,-12.398079625],[-74.868327,-12.3979945],[-74.8683555,-12.397909375],[-74.868384,-12.39782425],[-74.8684125,-12.397739125],[-74.868441,-12.397654]]]}','2026-11-12 02:21:30'),(597,'Jirón Necochea','Jirón Necochea','necochea','JIRON','residential',2,'SIGRA',0.0,'{\"type\":\"MultiLineString\",\"coordinates\":[[[-74.865465,-12.399755],[-74.8655462,-12.3997738],[-74.8656274,-12.399792600000001],[-74.8657086,-12.3998114],[-74.8657898,-12.3998302],[-74.865871,-12.399849],[-74.8659522,-12.3998678],[-74.86603339999999,-12.3998866],[-74.8661146,-12.3999054],[-74.8661958,-12.399924200000001],[-74.866277,-12.399943],[-74.86636125,-12.399967625],[-74.8664455,-12.39999225],[-74.86652975,-12.400016875],[-74.866614,-12.4000415],[-74.86669825,-12.400066125],[-74.8667825,-12.40009075],[-74.86686675,-12.400115375],[-74.866951,-12.40014],[-74.86703837499999,-12.400160625],[-74.86712575,-12.40018125],[-74.867213125,-12.400201875],[-74.8673005,-12.4002225],[-74.86738787499999,-12.400243125],[-74.86747525,-12.40026375],[-74.867562625,-12.400284375],[-74.86765,-12.400305]],[[-74.863231,-12.399672],[-74.863313,-12.399683600000001],[-74.863395,-12.3996952],[-74.863477,-12.3997068],[-74.863559,-12.3997184],[-74.863641,-12.39973],[-74.86372300000001,-12.3997416],[-74.863805,-12.3997532],[-74.863887,-12.3997648],[-74.863969,-12.399776399999999],[-74.864051,-12.399788],[-74.864124,-12.3997965],[-74.864197,-12.399805],[-74.86428557142858,-12.399815142857143],[-74.86437414285714,-12.399825285714286],[-74.86446271428572,-12.399835428571429],[-74.86455128571428,-12.399845571428573],[-74.86463985714286,-12.399855714285716],[-74.86472842857142,-12.399865857142858],[-74.864817,-12.399876],[-74.864869,-12.399882],[-74.864949,-12.399890285714285],[-74.865029,-12.399898571428572],[-74.865109,-12.399906857142858],[-74.865189,-12.399915142857143],[-74.865269,-12.399923428571428],[-74.86534900000001,-12.399931714285716],[-74.865429,-12.39994]],[[-74.867623,-12.400441],[-74.86770075,-12.400467500000001],[-74.8677785,-12.400494],[-74.86785625,-12.4005205],[-74.86793399999999,-12.400547],[-74.86801175,-12.4005735],[-74.8680895,-12.4006],[-74.86816725,-12.4006265],[-74.868245,-12.400653],[-74.8683168,-12.4006828],[-74.8683886,-12.4007126],[-74.8684604,-12.4007424],[-74.8685322,-12.4007722],[-74.868604,-12.400802],[-74.86868460000001,-12.400835200000001],[-74.8687652,-12.4008684],[-74.8688458,-12.400901600000001],[-74.86892639999999,-12.4009348],[-74.869007,-12.400968],[-74.8690915,-12.400991875],[-74.869176,-12.401015750000001],[-74.8692605,-12.401039625000001],[-74.869345,-12.4010635],[-74.8694295,-12.401087375],[-74.869514,-12.40111125],[-74.8695985,-12.401135125],[-74.869683,-12.401159]]]}','2026-11-12 02:21:30'),(598,'Avenida Malvinas','Avenida Malvinas (Pampa Hermosa)','malvinas','AVENIDA','residential',4,'SIGRA',0.0,'{\"type\":\"LineString\",\"coordinates\":[[-74.8657480155499,-12.406177124024452],[-74.86575001425408,-12.406094030355748],[-74.86575201295825,-12.406010936687043],[-74.86575401166243,-12.40592784301834],[-74.8657560103666,-12.405844749349635],[-74.86575800907077,-12.40576165568093],[-74.86576000777495,-12.405678562012227],[-74.86576200647913,-12.405595468343522],[-74.86576400518331,-12.405512374674817],[-74.86576600388747,-12.405429281006112],[-74.86576800259165,-12.405346187337408],[-74.86577000129583,-12.405263093668704],[-74.865772,-12.40518],[-74.86578033333333,-12.405103],[-74.86578866666667,-12.405026],[-74.865797,-12.404949]]}','2026-11-12 02:21:30'),(599,'Pasaje Pancho Fierro','Pasaje Pancho Fierro','pancho fierro','PASAJE','residential',2,'ESTIMADO',33.1,'{\"type\":\"LineString\",\"coordinates\":[[-74.87283,-12.3963],[-74.872779,-12.396268],[-74.872728,-12.396236],[-74.8726526,-12.3961965],[-74.8725772,-12.396157],[-74.8725018,-12.3961175],[-74.8724264,-12.396078000000001],[-74.872351,-12.3960385],[-74.8722756,-12.395999],[-74.8722002,-12.3959595],[-74.8721248,-12.39592],[-74.8720494,-12.3958805],[-74.871974,-12.395841],[-74.8719034,-12.395813200000001],[-74.87183279999999,-12.395785400000001],[-74.8717622,-12.3957576],[-74.8716916,-12.3957298],[-74.871621,-12.395702],[-74.87154425,-12.395667249999999],[-74.8714675,-12.3956325],[-74.87139075,-12.39559775],[-74.871314,-12.395563]]}','2026-11-12 02:21:30'),(600,'Jirón Mariano Ignacio Prado','Jirón Mariano Ignacio Prado','mariano ignacio prado','JIRON','residential',2,'SIGRA',0.0,'{\"type\":\"LineString\",\"coordinates\":[[-74.865601,-12.399056],[-74.865584,-12.399143375],[-74.865567,-12.399230750000001],[-74.86555,-12.399318125],[-74.865533,-12.3994055],[-74.865516,-12.399492875],[-74.865499,-12.39958025],[-74.865482,-12.399667625000001],[-74.865465,-12.399755],[-74.865456,-12.399802],[-74.8654425,-12.399871000000001],[-74.865429,-12.39994],[-74.86542,-12.400004000000001],[-74.86541100000001,-12.400068],[-74.865402,-12.400132],[-74.86539246666666,-12.400218599999999],[-74.86538293333334,-12.4003052],[-74.8653734,-12.4003918],[-74.86536386666667,-12.400478399999999],[-74.86535433333333,-12.400565],[-74.8653448,-12.4006516],[-74.86533526666666,-12.4007382],[-74.86532573333334,-12.4008248],[-74.8653162,-12.4009114],[-74.86530666666667,-12.400998],[-74.86529713333333,-12.4010846],[-74.8652876,-12.4011712],[-74.86527806666666,-12.4012578],[-74.86526853333334,-12.401344400000001],[-74.865259,-12.401431]]}','2026-11-12 02:21:30'),(601,'Jirón Sergio Quijada Jara','Jirón Sergio Quijada Jara','sergio quijada jara','JIRON','residential',2,'SIGRA',0.0,'{\"type\":\"MultiLineString\",\"coordinates\":[[[-74.870785,-12.396886],[-74.87070225,-12.396858250000001],[-74.8706195,-12.3968305],[-74.87053675,-12.396802749999999],[-74.870454,-12.396775],[-74.87037125,-12.39674725],[-74.8702885,-12.3967195],[-74.87020575000001,-12.396691749999999],[-74.870123,-12.396664],[-74.87003771428571,-12.396631714285714],[-74.86995242857144,-12.396599428571427],[-74.86986714285715,-12.396567142857142],[-74.86978185714285,-12.396534857142857],[-74.86969657142856,-12.396502571428572],[-74.86961128571429,-12.396470285714285],[-74.869526,-12.396438],[-74.86946075,-12.396405],[-74.8693955,-12.396372],[-74.86933024999999,-12.396339],[-74.869265,-12.396306],[-74.8691962,-12.396279],[-74.8691274,-12.396252],[-74.8690586,-12.396225],[-74.8689898,-12.396198],[-74.868921,-12.396171]],[[-74.868781,-12.396381],[-74.868695125,-12.396356125],[-74.86860924999999,-12.39633125],[-74.868523375,-12.396306375],[-74.8684375,-12.3962815],[-74.868351625,-12.396256625],[-74.86826575,-12.39623175],[-74.868179875,-12.396206874999999],[-74.868094,-12.396182],[-74.868009375,-12.396159375],[-74.86792475,-12.39613675],[-74.867840125,-12.396114125],[-74.8677555,-12.3960915],[-74.867670875,-12.396068875],[-74.86758625,-12.39604625],[-74.867501625,-12.396023625],[-74.867417,-12.396001],[-74.86732811111112,-12.39598],[-74.86723922222222,-12.395959],[-74.86715033333334,-12.395938],[-74.86706144444445,-12.395916999999999],[-74.86697255555556,-12.395896],[-74.86688366666667,-12.395875],[-74.86679477777778,-12.395854],[-74.86670588888889,-12.395833],[-74.866617,-12.395812],[-74.8665335,-12.395797],[-74.86645,-12.395782],[-74.8663665,-12.395767],[-74.86628300000001,-12.395752],[-74.86619950000001,-12.395737],[-74.866116,-12.395722],[-74.8660325,-12.395707],[-74.865949,-12.395692],[-74.86586335294118,-12.395677941176471],[-74.86577770588235,-12.395663882352942],[-74.86569205882353,-12.395649823529412],[-74.8656064117647,-12.395635764705883],[-74.86552076470588,-12.395621705882354],[-74.86543511764705,-12.395607647058824],[-74.86534947058823,-12.395593588235295],[-74.8652638235294,-12.395579529411766],[-74.8651781764706,-12.395565470588235],[-74.86509252941177,-12.395551411764705],[-74.86500688235294,-12.395537352941176],[-74.86492123529412,-12.395523294117647],[-74.8648355882353,-12.395509235294117],[-74.86474994117647,-12.395495176470588],[-74.86466429411765,-12.395481117647059],[-74.86457864705882,-12.39546705882353],[-74.864493,-12.395453]]]}','2026-11-12 02:21:30'),(602,'Jirón Atahualpa','Jirón Atahualpa','atahualpa','JIRON','residential',2,'SIGRA',0.0,'{\"type\":\"LineString\",\"coordinates\":[[-74.871244,-12.400672],[-74.87129214285714,-12.400601571428572],[-74.8713402857143,-12.400531142857142],[-74.87138842857144,-12.400460714285714],[-74.87143657142857,-12.400390285714286],[-74.87148471428571,-12.400319857142858],[-74.87153285714287,-12.400249428571428],[-74.871581,-12.400179],[-74.871628,-12.400103],[-74.87167500000001,-12.400027],[-74.871722,-12.399951],[-74.87176766666667,-12.399897],[-74.87181333333334,-12.399843],[-74.871859,-12.399789],[-74.871917625,-12.399726375],[-74.87197625,-12.39966375],[-74.872034875,-12.399601125],[-74.8720935,-12.3995385],[-74.872152125,-12.399475875],[-74.87221075,-12.39941325],[-74.872269375,-12.399350625],[-74.872328,-12.399288],[-74.87237816666666,-12.399227],[-74.87242833333333,-12.399166000000001],[-74.8724785,-12.399105],[-74.87252866666667,-12.399044],[-74.87257883333334,-12.398983000000001],[-74.872629,-12.398922]]}','2026-11-12 02:21:30'),(603,'Pasaje Horacio Zevallos','Pasaje Horacio Zevallos','horacio zevallos','PASAJE','residential',3,'ESTIMADO',34.0,'{\"type\":\"LineString\",\"coordinates\":[[-74.864037,-12.4042],[-74.86411666666666,-12.404189666666666],[-74.86419633333333,-12.404179333333333],[-74.86427599999999,-12.404169],[-74.86435566666667,-12.404158666666666],[-74.86443533333333,-12.404148333333334],[-74.864515,-12.404138],[-74.8645916,-12.4041204],[-74.8646682,-12.4041028],[-74.8647448,-12.404085199999999],[-74.8648214,-12.4040676],[-74.864898,-12.40405],[-74.86496766666666,-12.404046],[-74.86503733333333,-12.404042],[-74.865107,-12.404038],[-74.86517666666667,-12.404042],[-74.86524633333333,-12.404046],[-74.865316,-12.40405],[-74.86539060000001,-12.4040596],[-74.8654652,-12.4040692],[-74.86553980000001,-12.404078799999999],[-74.8656144,-12.4040884],[-74.865689,-12.404098],[-74.8657754,-12.4041116],[-74.8658618,-12.4041252],[-74.8659482,-12.4041388],[-74.8660346,-12.4041524],[-74.866121,-12.404166]]}','2026-11-12 02:21:30'),(604,'Pasaje República de Canadá','Pasaje República de Canadá','republica de canada','PASAJE','residential',3,'ESTIMADO',18.2,'{\"type\":\"LineString\",\"coordinates\":[[-74.864675,-12.394285],[-74.864596875,-12.394255875],[-74.86451875,-12.39422675],[-74.864440625,-12.394197625],[-74.8643625,-12.3941685],[-74.86428437500001,-12.394139375],[-74.86420625000001,-12.39411025],[-74.86412812500001,-12.394081125],[-74.86405,-12.394052],[-74.86398428196749,-12.394030911377627]]}','2026-11-12 02:21:30'),(605,'Jirón La Mar','Jirón La Mar','la mar','JIRON','residential',2,'SIGRA',0.0,'{\"type\":\"LineString\",\"coordinates\":[[-74.870557,-12.400418],[-74.870579875,-12.40033475],[-74.87060275,-12.4002515],[-74.870625625,-12.40016825],[-74.8706485,-12.400085],[-74.870671375,-12.40000175],[-74.87069425,-12.3999185],[-74.870717125,-12.399835249999999],[-74.87074,-12.399752],[-74.870764125,-12.399670749999999],[-74.87078825,-12.3995895],[-74.870812375,-12.39950825],[-74.8708365,-12.399427],[-74.87086062499999,-12.399345749999998],[-74.87088474999999,-12.3992645],[-74.870908875,-12.39918325],[-74.870933,-12.399102],[-74.870959125,-12.399018499999999],[-74.87098524999999,-12.398935],[-74.871011375,-12.3988515],[-74.8710375,-12.398768],[-74.871063625,-12.3986845],[-74.87108975000001,-12.398601],[-74.871115875,-12.3985175],[-74.871142,-12.398434],[-74.87116750000001,-12.398353125],[-74.871193,-12.39827225],[-74.8712185,-12.398191375],[-74.871244,-12.3981105],[-74.87126950000001,-12.398029625],[-74.871295,-12.39794875],[-74.8713205,-12.397867875],[-74.871346,-12.397787],[-74.87137200000001,-12.397701642857141],[-74.871398,-12.397616285714285],[-74.871424,-12.397530928571427],[-74.87145,-12.397445571428571],[-74.871476,-12.397360214285714],[-74.87150199999999,-12.397274857142857],[-74.871528,-12.3971895],[-74.871554,-12.397104142857142],[-74.87158,-12.397018785714286],[-74.871606,-12.396933428571428],[-74.87163199999999,-12.396848071428572],[-74.871658,-12.396762714285714],[-74.87168399999999,-12.396677357142858],[-74.87171,-12.396592],[-74.87173933333332,-12.396508555555556],[-74.87176866666665,-12.396425111111112],[-74.871798,-12.396341666666666],[-74.87182733333333,-12.396258222222222],[-74.87185666666666,-12.396174777777778],[-74.87188599999999,-12.396091333333334],[-74.87191533333333,-12.396007888888889],[-74.87194466666666,-12.395924444444445],[-74.871974,-12.395841],[-74.872001,-12.395759090909092],[-74.872028,-12.395677181818183],[-74.87205499999999,-12.395595272727274],[-74.87208199999999,-12.395513363636365],[-74.872109,-12.395431454545456],[-74.872136,-12.395349545454545],[-74.872163,-12.395267636363636],[-74.87219,-12.395185727272727],[-74.87221699999999,-12.395103818181818],[-74.872244,-12.395021909090909],[-74.872271,-12.39494],[-74.87229614285714,-12.394864142857143],[-74.87232128571428,-12.394788285714286],[-74.87234642857142,-12.39471242857143],[-74.87237157142857,-12.39463657142857],[-74.87239671428571,-12.394560714285713],[-74.87242185714285,-12.394484857142857],[-74.872447,-12.394409],[-74.8724737142857,-12.394328142857143],[-74.87250042857143,-12.394247285714286],[-74.87252714285714,-12.39416642857143],[-74.87255385714286,-12.39408557142857],[-74.87258057142857,-12.394004714285714],[-74.8726072857143,-12.393923857142857],[-74.872634,-12.393843]]}','2026-11-12 02:21:30'),(606,'Jirón Túpac Amaru','Jirón Túpac Amaru','tupac amaru','JIRON','residential',2,'SIGRA',0.0,'{\"type\":\"LineString\",\"coordinates\":[[-74.869027,-12.395788],[-74.86896,-12.395752],[-74.86888922222222,-12.395711555555556],[-74.86881844444444,-12.395671111111112],[-74.86874766666666,-12.395630666666667],[-74.86867688888888,-12.395590222222223],[-74.86860611111112,-12.395549777777777],[-74.86853533333334,-12.395509333333333],[-74.86846455555556,-12.395468888888889],[-74.86839377777778,-12.395428444444445],[-74.868323,-12.395388],[-74.86825211111112,-12.39534688888889],[-74.86818122222222,-12.395305777777779],[-74.86811033333333,-12.395264666666668],[-74.86803944444445,-12.395223555555557],[-74.86796855555555,-12.395182444444444],[-74.86789766666666,-12.395141333333333],[-74.86782677777778,-12.395100222222222],[-74.86775588888888,-12.395059111111111],[-74.867685,-12.395018],[-74.867612,-12.3949727],[-74.867539,-12.3949274],[-74.867466,-12.3948821],[-74.86739299999999,-12.3948368],[-74.86732,-12.3947915],[-74.867247,-12.3947462],[-74.867174,-12.3947009],[-74.867101,-12.3946556],[-74.867028,-12.3946103],[-74.866955,-12.394565],[-74.8668754,-12.3945262],[-74.8667958,-12.3944874],[-74.8667162,-12.3944486],[-74.8666366,-12.3944098],[-74.866557,-12.394371],[-74.8664935,-12.3943435],[-74.86643000000001,-12.394316],[-74.8663665,-12.3942885],[-74.866303,-12.394261]]}','2026-11-12 02:21:30'),(607,'Jirón José María Parado de Bellido','Jirón José María Parado de Bellido','jose maria parado de bellido','JIRON','residential',2,'ESTIMADO',18.2,'{\"type\":\"LineString\",\"coordinates\":[[-74.863567,-12.401421],[-74.86364957142857,-12.401420714285713],[-74.86373214285715,-12.401420428571429],[-74.86381471428571,-12.401420142857143],[-74.86389728571429,-12.401419857142857],[-74.86397985714285,-12.40141957142857],[-74.86406242857143,-12.401419285714287],[-74.864145,-12.401419],[-74.86423629999999,-12.4014229],[-74.8643276,-12.401426800000001],[-74.8644189,-12.4014307],[-74.8645102,-12.4014346],[-74.86460149999999,-12.401438500000001],[-74.8646928,-12.4014424],[-74.86478410000001,-12.4014463],[-74.8648754,-12.4014502],[-74.8649667,-12.4014541],[-74.865058,-12.401458],[-74.865125,-12.401449],[-74.865192,-12.401440000000001],[-74.865259,-12.401431],[-74.86534255555556,-12.401427111111111],[-74.8654261111111,-12.401423222222222],[-74.86550966666667,-12.401419333333333],[-74.86559322222222,-12.401415444444444],[-74.86567677777778,-12.401411555555557],[-74.86576033333333,-12.401407666666667],[-74.86584388888889,-12.401403777777778],[-74.86592744444444,-12.40139988888889],[-74.866011,-12.401396],[-74.86609914285714,-12.401404571428571],[-74.86618728571429,-12.401413142857143],[-74.86627542857143,-12.401421714285714],[-74.86636357142858,-12.401430285714286],[-74.86645171428572,-12.401438857142857],[-74.86653985714287,-12.401447428571428],[-74.866628,-12.401456],[-74.8667094,-12.4014576],[-74.8667908,-12.4014592],[-74.8668722,-12.4014608],[-74.8669536,-12.4014624],[-74.867035,-12.401464],[-74.86712633333333,-12.401458333333334],[-74.86721766666668,-12.401452666666666],[-74.867309,-12.401447]]}','2026-11-12 02:21:30'),(608,'Jirón Sucre','Jirón Sucre','sucre','JIRON','residential',2,'SIGRA',0.0,'{\"type\":\"LineString\",\"coordinates\":[[-74.868943,-12.4013],[-74.868959,-12.401217],[-74.868975,-12.401134],[-74.868991,-12.401051],[-74.869007,-12.400968],[-74.86902581818181,-12.40088390909091],[-74.86904463636364,-12.400799818181818],[-74.86906345454545,-12.400715727272727],[-74.86908227272727,-12.400631636363636],[-74.86910109090908,-12.400547545454545],[-74.86911990909091,-12.400463454545456],[-74.86913872727273,-12.400379363636365],[-74.86915754545454,-12.400295272727273],[-74.86917636363636,-12.400211181818182],[-74.86919518181818,-12.400127090909091],[-74.869214,-12.400043],[-74.869236375,-12.3999575],[-74.86925875,-12.399872],[-74.869281125,-12.399786500000001],[-74.8693035,-12.399701],[-74.869325875,-12.3996155],[-74.86934825,-12.39953],[-74.869370625,-12.399444500000001],[-74.869393,-12.399359],[-74.869412875,-12.399276875],[-74.86943275,-12.39919475],[-74.86945262500001,-12.399112625],[-74.8694725,-12.3990305],[-74.869492375,-12.398948375],[-74.86951225,-12.398866250000001],[-74.869532125,-12.398784125],[-74.869552,-12.398702],[-74.869575375,-12.398617125],[-74.86959875,-12.39853225],[-74.86962212499999,-12.398447375],[-74.86964549999999,-12.398362500000001],[-74.869668875,-12.398277625],[-74.86969225,-12.39819275],[-74.869715625,-12.398107875],[-74.869739,-12.398023],[-74.86976299999999,-12.397939571428571],[-74.869787,-12.397856142857144],[-74.869811,-12.397772714285715],[-74.869835,-12.397689285714286],[-74.86985899999999,-12.397605857142857],[-74.869883,-12.39752242857143],[-74.869907,-12.397439],[-74.869904,-12.397379],[-74.869906,-12.397304],[-74.869933125,-12.397224],[-74.86996025,-12.397144],[-74.86998737500001,-12.397064],[-74.8700145,-12.396984],[-74.870041625,-12.396904],[-74.87006875,-12.396823999999999],[-74.870095875,-12.396744],[-74.870123,-12.396664]]}','2026-11-12 02:21:30'),(609,'Jirón Bolívar','Jirón Bolívar','bolivar','JIRON','residential',3,'SIGRA',0.0,'{\"type\":\"MultiLineString\",\"coordinates\":[[[-74.867215,-12.401816],[-74.86723380000001,-12.4017422],[-74.8672526,-12.4016684],[-74.8672714,-12.4015946],[-74.8672902,-12.4015208],[-74.867309,-12.401447],[-74.86733516666668,-12.401363166666666],[-74.86736133333333,-12.401279333333333],[-74.8673875,-12.4011955],[-74.86741366666666,-12.401111666666667],[-74.86743983333334,-12.401027833333334],[-74.86746600000001,-12.400943999999999],[-74.86749216666666,-12.400860166666666],[-74.86751833333334,-12.400776333333333],[-74.8675445,-12.4006925],[-74.86757066666667,-12.400608666666667],[-74.86759683333332,-12.400524833333334],[-74.867623,-12.400441],[-74.8676365,-12.400373],[-74.86765,-12.400305],[-74.8676735,-12.400223749999999],[-74.86769699999999,-12.4001425],[-74.8677205,-12.40006125],[-74.867744,-12.39998],[-74.8677675,-12.399898749999998],[-74.86779100000001,-12.3998175],[-74.86781450000001,-12.39973625],[-74.867838,-12.399655],[-74.86786000000001,-12.399576999999999],[-74.86788200000001,-12.399498999999999],[-74.86790400000001,-12.399421],[-74.86792600000001,-12.399343],[-74.867948,-12.399265],[-74.86797,-12.399187],[-74.867992,-12.399109000000001],[-74.868014,-12.399031],[-74.868036,-12.398953]],[[-74.865797,-12.404949],[-74.8658294,-12.4048707],[-74.8658618,-12.4047924],[-74.8658942,-12.4047141],[-74.86592660000001,-12.4046358],[-74.865959,-12.4045575],[-74.8659914,-12.4044792],[-74.86602380000001,-12.4044009],[-74.8660562,-12.4043226],[-74.86608860000001,-12.4042443],[-74.866121,-12.404166],[-74.86616658333334,-12.404094833333334],[-74.86621216666667,-12.404023666666667],[-74.86625775,-12.403952499999999],[-74.86630333333333,-12.403881333333333],[-74.86634891666667,-12.403810166666666],[-74.86639450000001,-12.403739],[-74.86644008333334,-12.403667833333333],[-74.86648566666668,-12.403596666666667],[-74.86653125000001,-12.4035255],[-74.86657683333334,-12.403454333333332],[-74.86662241666667,-12.403383166666666],[-74.866668,-12.403312],[-74.86669671428572,-12.403227428571428],[-74.86672542857143,-12.403142857142857],[-74.86675414285715,-12.403058285714286],[-74.86678285714285,-12.402973714285714],[-74.86681157142857,-12.402889142857143],[-74.86684028571428,-12.402804571428572],[-74.866869,-12.40272],[-74.8668943,-12.4026386],[-74.86691959999999,-12.4025572],[-74.8669449,-12.402475800000001],[-74.8669702,-12.4023944],[-74.8669955,-12.402313],[-74.86702079999999,-12.4022316],[-74.8670461,-12.402150200000001],[-74.8670714,-12.4020688],[-74.86709669999999,-12.4019874],[-74.867122,-12.401906],[-74.86716849999999,-12.401861],[-74.867215,-12.401816]]]}','2026-11-12 02:21:30'),(610,NULL,NULL,NULL,NULL,'primary',3,'ESTIMADO',5.8,'{\"type\":\"LineString\",\"coordinates\":[[-74.863246,-12.39626],[-74.8632087406199,-12.396222740619896]]}','2026-11-12 02:21:30'),(611,'Jirón Bolognesi','Jirón Bolognesi (Pampas Centro)','bolognesi','JIRON','residential',2,'SIGRA',0.0,'{\"type\":\"MultiLineString\",\"coordinates\":[[[-74.87354,-12.401644],[-74.87347483333333,-12.401583166666667],[-74.87340966666667,-12.401522333333332],[-74.8733445,-12.4014615],[-74.87327933333333,-12.401400666666667],[-74.87321416666667,-12.401339833333333],[-74.873149,-12.401279],[-74.8730975,-12.401215],[-74.873046,-12.401151],[-74.8729945,-12.401087],[-74.87294299999999,-12.401023],[-74.8728915,-12.400959],[-74.87284,-12.400895],[-74.87278514285714,-12.400837714285714],[-74.87273028571428,-12.400780428571428],[-74.87267542857143,-12.400723142857142],[-74.87262057142857,-12.400665857142858],[-74.87256571428571,-12.400608571428572],[-74.87251085714286,-12.400551285714286],[-74.872456,-12.400494],[-74.87240172727273,-12.40042990909091],[-74.87234745454545,-12.400365818181818],[-74.87229318181818,-12.400301727272728],[-74.87223890909091,-12.400237636363636],[-74.87218463636364,-12.400173545454546],[-74.87213036363636,-12.400109454545454],[-74.87207609090909,-12.400045363636364],[-74.87202181818182,-12.399981272727272],[-74.87196754545455,-12.399917181818182],[-74.87191327272727,-12.39985309090909],[-74.871859,-12.399789],[-74.87179875,-12.39972825],[-74.87173849999999,-12.3996675],[-74.87167825,-12.39960675],[-74.871618,-12.399546],[-74.871567,-12.399499666666667],[-74.871516,-12.399453333333334],[-74.871465,-12.399407],[-74.8714075,-12.39936],[-74.87135,-12.399313],[-74.8712765,-12.399261],[-74.871203,-12.399209],[-74.87113,-12.3991725],[-74.871057,-12.399136],[-74.870995,-12.399118999999999],[-74.870933,-12.399102],[-74.87084733333333,-12.399072666666665],[-74.87076166666667,-12.399043333333333],[-74.870676,-12.399014],[-74.8705904,-12.398989199999999],[-74.8705048,-12.398964399999999],[-74.8704192,-12.3989396],[-74.87033360000001,-12.3989148],[-74.870248,-12.39889],[-74.870161,-12.3988665],[-74.870074,-12.398843],[-74.86998700000001,-12.3988195],[-74.8699,-12.398796],[-74.869813,-12.3987725],[-74.869726,-12.398749],[-74.869639,-12.3987255],[-74.869552,-12.398702],[-74.869466125,-12.39867925],[-74.86938025,-12.3986565],[-74.869294375,-12.39863375],[-74.8692085,-12.398610999999999],[-74.869122625,-12.39858825],[-74.86903674999999,-12.3985655],[-74.868950875,-12.398542749999999],[-74.868865,-12.39852],[-74.8687835,-12.398496875],[-74.868702,-12.398473749999999],[-74.86862049999999,-12.398450624999999],[-74.868539,-12.3984275],[-74.8684575,-12.398404375],[-74.868376,-12.39838125],[-74.86829449999999,-12.398358125],[-74.868213,-12.398335]],[[-74.87354,-12.401644],[-74.87360175,-12.401706749999999],[-74.87366349999999,-12.4017695],[-74.87372524999999,-12.40183225],[-74.873787,-12.401895]],[[-74.873787,-12.401895],[-74.87387274999999,-12.40192525],[-74.87395849999999,-12.4019555],[-74.87404425,-12.40198575],[-74.87413,-12.402016],[-74.87421586666666,-12.4020306],[-74.87430173333333,-12.4020452],[-74.87438759999999,-12.4020598],[-74.87447346666666,-12.4020744],[-74.87455933333332,-12.402089],[-74.87464519999999,-12.4021036],[-74.87473106666666,-12.4021182],[-74.87481693333334,-12.402132799999999],[-74.8749028,-12.402147399999999],[-74.87498866666667,-12.402161999999999],[-74.87507453333333,-12.402176599999999],[-74.8751604,-12.402191199999999],[-74.87524626666666,-12.402205799999999],[-74.87533213333333,-12.4022204],[-74.875418,-12.402235],[-74.87550414285714,-12.402249571428571],[-74.87559028571428,-12.402264142857142],[-74.87567642857142,-12.402278714285714],[-74.87576257142857,-12.402293285714284],[-74.87584871428571,-12.402307857142857],[-74.87593485714285,-12.402322428571427],[-74.876021,-12.402337],[-74.87609175,-12.4023495],[-74.87616249999999,-12.402362],[-74.87623325,-12.402374499999999],[-74.876304,-12.402387],[-74.87638444970653,-12.402401067708245],[-74.87646489941307,-12.40241513541649],[-74.8765453491196,-12.402429203124736],[-74.87662579882613,-12.402443270832983]]]}','2026-11-12 02:21:30'),(612,NULL,NULL,NULL,NULL,'unclassified',3,'ESTIMADO',190.4,'{\"type\":\"LineString\",\"coordinates\":[[-74.867942,-12.403752],[-74.867985,-12.403703],[-74.868035,-12.403665666666667],[-74.868085,-12.403628333333334],[-74.868135,-12.403591],[-74.86819066666666,-12.403562333333333],[-74.86824633333333,-12.403533666666666],[-74.868302,-12.403505],[-74.868379,-12.4034765],[-74.868456,-12.403448],[-74.8685345,-12.403428166666666],[-74.868613,-12.403408333333333],[-74.8686915,-12.403388499999998],[-74.86877,-12.403368666666665],[-74.8688485,-12.403348833333332],[-74.868927,-12.403329],[-74.8690069770115,-12.403311862068964],[-74.869086954023,-12.403294724137929],[-74.8691669310345,-12.403277586206894]]}','2026-11-12 02:21:30'),(613,'Jirón Lima','Jirón Lima','lima','JIRON','residential',2,'SIGRA',0.0,'{\"type\":\"LineString\",\"coordinates\":[[-74.868865,-12.39852],[-74.868888625,-12.398436875],[-74.86891225,-12.39835375],[-74.868935875,-12.398270625],[-74.8689595,-12.398187499999999],[-74.868983125,-12.398104374999999],[-74.86900675000001,-12.39802125],[-74.86903037500001,-12.397938125],[-74.869054,-12.397855],[-74.86908000000001,-12.397769625],[-74.869106,-12.39768425],[-74.86913200000001,-12.397598875],[-74.869158,-12.397513499999999],[-74.869184,-12.397428125],[-74.86921000000001,-12.39734275],[-74.869236,-12.397257374999999],[-74.869262,-12.397172],[-74.86928542857143,-12.397092571428571],[-74.86930885714287,-12.397013142857142],[-74.8693322857143,-12.396933714285714],[-74.86935571428572,-12.396854285714285],[-74.86937914285714,-12.396774857142857],[-74.86940257142858,-12.396695428571428],[-74.869426,-12.396616],[-74.86945933333334,-12.396556666666667],[-74.86949266666666,-12.396497333333333],[-74.869526,-12.396438],[-74.86956677777778,-12.396357888888888],[-74.86960755555555,-12.396277777777778],[-74.86964833333333,-12.396197666666666],[-74.86968911111111,-12.396117555555556],[-74.86972988888888,-12.396037444444444],[-74.86977066666667,-12.395957333333333],[-74.86981144444445,-12.395877222222222],[-74.86985222222222,-12.395797111111111],[-74.869893,-12.395717],[-74.86992653333334,-12.395634166666666],[-74.86996006666666,-12.395551333333334],[-74.8699936,-12.3954685],[-74.87002713333334,-12.395385666666666],[-74.87006066666667,-12.395302833333332],[-74.8700942,-12.39522],[-74.87012773333333,-12.395137166666666],[-74.87016126666667,-12.395054333333333],[-74.87019480000001,-12.394971499999999],[-74.87022833333333,-12.394888666666667],[-74.87026186666667,-12.394805833333333],[-74.8702954,-12.394722999999999],[-74.87032893333334,-12.394640166666665],[-74.87036246666666,-12.394557333333333],[-74.870396,-12.3944745],[-74.87042953333334,-12.394391666666666],[-74.87046306666666,-12.394308833333334],[-74.8704966,-12.394226],[-74.87053013333333,-12.394143166666666],[-74.87056366666667,-12.394060333333332],[-74.87059719999999,-12.3939775],[-74.87063073333333,-12.393894666666666],[-74.87066426666667,-12.393811833333332],[-74.8706978,-12.393728999999999],[-74.87073133333332,-12.393646166666667],[-74.87076486666666,-12.393563333333333],[-74.8707984,-12.393480499999999],[-74.87083193333333,-12.393397666666665],[-74.87086546666666,-12.393314833333333],[-74.870899,-12.393232],[-74.87093017510318,-12.393152440415857],[-74.87096135020637,-12.393072880831717],[-74.87099252530956,-12.392993321247575],[-74.87102370041274,-12.392913761663433],[-74.87105487551592,-12.392834202079293],[-74.87108605061911,-12.39275464249515],[-74.8711172257223,-12.39267508291101],[-74.87114840082549,-12.392595523326868]]}','2026-11-12 02:21:30'),(614,'Avenida Centenario','Avenida Centenario (Pampas Centro)','centenario','AVENIDA','residential',2,'SIGRA',0.0,'{\"type\":\"MultiLineString\",\"coordinates\":[[[-74.868036,-12.398953],[-74.867949125,-12.398931750000001],[-74.86786225,-12.3989105],[-74.86777537500001,-12.39888925],[-74.8676885,-12.398868],[-74.86760162499999,-12.39884675],[-74.86751475,-12.398825500000001],[-74.867427875,-12.39880425],[-74.867341,-12.398783],[-74.867255625,-12.398760375],[-74.86717025,-12.39873775],[-74.867084875,-12.398715125],[-74.86699949999999,-12.3986925],[-74.866914125,-12.398669875],[-74.86682875,-12.39864725],[-74.866743375,-12.398624625],[-74.866658,-12.398602],[-74.8665755,-12.398579125000001],[-74.866493,-12.39855625],[-74.8664105,-12.398533375],[-74.86632800000001,-12.3985105],[-74.8662455,-12.398487625000001],[-74.866163,-12.39846475],[-74.86608050000001,-12.398441875],[-74.865998,-12.398419],[-74.86591633333333,-12.398401111111111],[-74.86583466666667,-12.398383222222222],[-74.865753,-12.398365333333334],[-74.86567133333334,-12.398347444444445],[-74.86558966666666,-12.398329555555556],[-74.865508,-12.398311666666666],[-74.86542633333333,-12.398293777777779],[-74.86534466666667,-12.39827588888889],[-74.865263,-12.398258],[-74.865195,-12.39824],[-74.86514199999999,-12.398228],[-74.865089,-12.398216],[-74.865005,-12.3981946],[-74.864921,-12.3981732],[-74.864837,-12.398151799999999],[-74.864753,-12.3981304],[-74.86466899999999,-12.398109],[-74.864585,-12.3980876],[-74.864501,-12.3980662],[-74.864417,-12.3980448],[-74.864333,-12.3980234],[-74.864249,-12.398002],[-74.8641604375,-12.3979783125],[-74.86407187500001,-12.397954625],[-74.8639833125,-12.3979309375],[-74.86389475,-12.39790725],[-74.8638061875,-12.3978835625],[-74.86371762499999,-12.397859875],[-74.8636290625,-12.3978361875],[-74.8635405,-12.3978125],[-74.8634519375,-12.3977888125],[-74.863363375,-12.397765125],[-74.8632748125,-12.397741437499999],[-74.86318625,-12.39771775],[-74.8630976875,-12.3976940625],[-74.86300912499999,-12.397670374999999],[-74.8629205625,-12.3976466875],[-74.862832,-12.397623]],[[-74.862832,-12.397623],[-74.86275464294171,-12.397601429281824]]]}','2026-11-12 02:21:30'),(615,'Pasaje Corena','Pasaje Corena','corena','PASAJE','residential',2,'ESTIMADO',51.8,'{\"type\":\"LineString\",\"coordinates\":[[-74.87335,-12.394794],[-74.87326790909091,-12.394758999999999],[-74.87318581818182,-12.394724],[-74.87310372727272,-12.394689],[-74.87302163636363,-12.394654],[-74.87293954545454,-12.394618999999999],[-74.87285745454545,-12.394584],[-74.87277536363636,-12.394549],[-74.87269327272728,-12.394514],[-74.87261118181817,-12.394478999999999],[-74.87252909090908,-12.394444],[-74.872447,-12.394409]]}','2026-11-12 02:21:30'),(616,NULL,NULL,NULL,NULL,'residential',4,'ESTIMADO',93.2,'{\"type\":\"MultiLineString\",\"coordinates\":[[[-74.872728,-12.396236],[-74.87276191666666,-12.396157583333334],[-74.87279583333333,-12.396079166666667],[-74.87282975,-12.39600075],[-74.87286366666666,-12.395922333333333],[-74.87289758333333,-12.395843916666667],[-74.87293149999999,-12.3957655],[-74.87296541666667,-12.395687083333334],[-74.87299933333334,-12.395608666666668],[-74.87303325,-12.39553025],[-74.87306716666667,-12.395451833333334],[-74.87310108333334,-12.395373416666667],[-74.873135,-12.395295],[-74.87316571428572,-12.395223428571429],[-74.87319642857143,-12.395151857142858],[-74.87322714285715,-12.395080285714286],[-74.87325785714286,-12.395008714285714],[-74.87328857142857,-12.394937142857142],[-74.87331928571429,-12.394865571428571],[-74.87335,-12.394794],[-74.87338216666667,-12.394722666666667],[-74.87341433333333,-12.394651333333332],[-74.8734465,-12.39458],[-74.87347866666667,-12.394508666666667],[-74.87351083333333,-12.394437333333332],[-74.873543,-12.394366]],[[-74.873374,-12.395768],[-74.87343528571428,-12.395820285714287],[-74.87349657142857,-12.395872571428571],[-74.87355785714286,-12.395924857142857],[-74.87361914285714,-12.395977142857143],[-74.87368042857142,-12.39602942857143],[-74.87374171428571,-12.396081714285714],[-74.873803,-12.396134]],[[-74.865603,-12.40516],[-74.8656875,-12.40517],[-74.865772,-12.40518]],[[-74.8705971390287,-12.392205021227081],[-74.87056532512584,-12.392289119104372],[-74.87053351122296,-12.392373216981666],[-74.8705016973201,-12.392457314858957],[-74.87046988341721,-12.392541412736248],[-74.87043806951435,-12.392625510613541],[-74.87040625561148,-12.392709608490833],[-74.8703744417086,-12.392793706368124],[-74.87034262780574,-12.392877804245416],[-74.87031081390286,-12.392961902122709],[-74.870279,-12.393046]],[[-74.867577,-12.392321],[-74.86755174999999,-12.39240375],[-74.8675265,-12.3924865],[-74.86750125,-12.392569250000001],[-74.867476,-12.392652],[-74.86745336363636,-12.392731363636363],[-74.86743072727272,-12.392810727272728],[-74.8674080909091,-12.392890090909091],[-74.86738545454546,-12.392969454545455],[-74.86736281818182,-12.393048818181818],[-74.86734018181818,-12.393128181818183],[-74.86731754545454,-12.393207545454546],[-74.8672949090909,-12.393286909090909],[-74.86727227272728,-12.393366272727272],[-74.86724963636364,-12.393445636363637],[-74.867227,-12.393525]],[[-74.874026,-12.395872],[-74.87396683333333,-12.395815833333334],[-74.87390766666667,-12.395759666666667],[-74.87384850000001,-12.3957035],[-74.87378933333333,-12.395647333333335],[-74.87373016666666,-12.395591166666668],[-74.873671,-12.395535]]]}','2026-11-12 02:21:30'),(617,'Pasaje Carreño','Pasaje Carreño','carreno','PASAJE','residential',2,'ESTIMADO',83.3,'{\"type\":\"LineString\",\"coordinates\":[[-74.873671,-12.395535],[-74.87359442857144,-12.395500714285715],[-74.87351785714286,-12.39546642857143],[-74.87344128571429,-12.395432142857144],[-74.87336471428571,-12.395397857142857],[-74.87328814285715,-12.395363571428572],[-74.87321157142857,-12.395329285714286],[-74.873135,-12.395295],[-74.87305645454546,-12.395262727272728],[-74.8729779090909,-12.395230454545455],[-74.87289936363636,-12.395198181818182],[-74.87282081818182,-12.39516590909091],[-74.87274227272728,-12.395133636363637],[-74.87266372727272,-12.395101363636364],[-74.87258518181818,-12.395069090909091],[-74.87250663636364,-12.395036818181818],[-74.8724280909091,-12.395004545454546],[-74.87234954545454,-12.394972272727273],[-74.872271,-12.39494]]}','2026-11-12 02:21:30'),(618,'Jirón José Carlos Mariátegui','Jirón José Carlos Mariátegui','jose carlos mariategui','JIRON','residential',4,'ESTIMADO',104.8,'{\"type\":\"LineString\",\"coordinates\":[[-74.872365,-12.396876],[-74.87241666666667,-12.396812],[-74.87246833333333,-12.396748],[-74.87252,-12.396684],[-74.87257166666666,-12.39662],[-74.87262333333334,-12.396556],[-74.872675,-12.396492],[-74.87272666666667,-12.396428],[-74.87277833333333,-12.396364],[-74.87283,-12.3963],[-74.87289044444444,-12.396240888888888],[-74.87295088888888,-12.396181777777779],[-74.87301133333332,-12.396122666666667],[-74.87307177777777,-12.396063555555555],[-74.87313222222222,-12.396004444444445],[-74.87319266666667,-12.395945333333334],[-74.87325311111111,-12.395886222222222],[-74.87331355555555,-12.395827111111112],[-74.873374,-12.395768],[-74.8734334,-12.395721400000001],[-74.8734928,-12.3956748],[-74.8735522,-12.3956282],[-74.8736116,-12.3955816],[-74.873671,-12.395535],[-74.87372554545455,-12.395468727272728],[-74.8737800909091,-12.395402454545454],[-74.87383463636364,-12.395336181818182],[-74.87388918181819,-12.39526990909091],[-74.87394372727273,-12.395203636363638],[-74.87399827272726,-12.395137363636364],[-74.87405281818181,-12.395071090909092],[-74.87410736363636,-12.39500481818182],[-74.8741619090909,-12.394938545454547],[-74.87421645454545,-12.394872272727273],[-74.874271,-12.394806]]}','2026-11-12 02:21:30'),(619,NULL,NULL,NULL,NULL,'residential',1,'ESTIMADO',8.8,'{\"type\":\"LineString\",\"coordinates\":[[-74.87189,-12.398859],[-74.87193833333333,-12.398795333333332],[-74.87198666666666,-12.398731666666666],[-74.872035,-12.398668],[-74.87208333333334,-12.398604333333333],[-74.87213166666666,-12.398540666666666],[-74.87218,-12.398477]]}','2026-11-12 02:21:30'),(620,'Calle 1 de Noviembre','Calle 1 de Noviembre','1 de noviembre','CALLE','residential',2,'ESTIMADO',28.0,'{\"type\":\"LineString\",\"coordinates\":[[-74.876021,-12.402337],[-74.87604377777777,-12.402255555555556],[-74.87606655555555,-12.40217411111111],[-74.87608933333333,-12.402092666666666],[-74.87611211111111,-12.402011222222223],[-74.87613488888888,-12.401929777777777],[-74.87615766666667,-12.401848333333334],[-74.87618044444444,-12.40176688888889],[-74.87620322222223,-12.401685444444444],[-74.876226,-12.401604],[-74.876282,-12.401544],[-74.8763376,-12.401482999999999],[-74.8763932,-12.401422],[-74.8764488,-12.401361],[-74.8765044,-12.4013],[-74.87656,-12.401239],[-74.87658766666667,-12.40118],[-74.87661533333333,-12.401121],[-74.876643,-12.401062],[-74.8766685,-12.40098],[-74.876694,-12.400898]]}','2026-11-12 02:21:30'),(621,'Jirón Olaya','Jirón Olaya','olaya','JIRON','residential',2,'ESTIMADO',27.1,'{\"type\":\"LineString\",\"coordinates\":[[-74.868213,-12.398335],[-74.868127,-12.398310125],[-74.868041,-12.398285249999999],[-74.867955,-12.398260375],[-74.867869,-12.398235499999998],[-74.867783,-12.398210624999999],[-74.86769699999999,-12.39818575],[-74.867611,-12.398160874999999],[-74.867525,-12.398136],[-74.86744175,-12.398111125],[-74.8673585,-12.398086249999999],[-74.86727525,-12.398061375],[-74.867192,-12.3980365],[-74.86710875,-12.398011625],[-74.86702550000001,-12.397986750000001],[-74.86694225000001,-12.397961875],[-74.866859,-12.397937],[-74.866774125,-12.397915000000001],[-74.86668925000001,-12.397893],[-74.86660437500001,-12.397871],[-74.86651950000001,-12.397849],[-74.866434625,-12.397827],[-74.86634975,-12.397805],[-74.866264875,-12.397782999999999],[-74.86618,-12.397761],[-74.86609988888888,-12.397739777777778],[-74.86601977777778,-12.397718555555555],[-74.86593966666666,-12.397697333333333],[-74.86585955555556,-12.39767611111111],[-74.86577944444444,-12.397654888888889],[-74.86569933333334,-12.397633666666666],[-74.86561922222222,-12.397612444444444],[-74.86553911111112,-12.397591222222221],[-74.865459,-12.39757],[-74.86537007692309,-12.397547846153847],[-74.86528115384615,-12.397525692307692],[-74.86519223076924,-12.397503538461539],[-74.86510330769231,-12.397481384615384],[-74.86501438461539,-12.39745923076923],[-74.86492546153846,-12.397437076923078],[-74.86483653846155,-12.397414923076923],[-74.86474761538462,-12.39739276923077],[-74.8646586923077,-12.397370615384617],[-74.86456976923077,-12.397348461538462],[-74.86448084615385,-12.397326307692309],[-74.86439192307692,-12.397304153846154],[-74.864303,-12.397282],[-74.86421893333333,-12.397260533333334],[-74.86413486666667,-12.397239066666668],[-74.8640508,-12.397217600000001],[-74.86396673333334,-12.397196133333333],[-74.86388266666667,-12.397174666666666],[-74.8637986,-12.3971532],[-74.86371453333334,-12.397131733333334],[-74.86363046666666,-12.397110266666667],[-74.8635464,-12.3970888],[-74.86346233333333,-12.397067333333334],[-74.86337826666666,-12.397045866666668],[-74.8632942,-12.3970244],[-74.86321013333333,-12.397002933333333],[-74.86312606666667,-12.396981466666666],[-74.863042,-12.39696]]}','2026-11-12 02:21:30'),(622,NULL,NULL,NULL,NULL,'service',1,'ESTIMADO',73.5,'{\"type\":\"LineString\",\"coordinates\":[[-74.8784313898305,-12.400156349152555],[-74.878427,-12.400164],[-74.878387,-12.400221],[-74.878342,-12.400275],[-74.878293,-12.400326],[-74.878272,-12.400348],[-74.878255,-12.400373],[-74.878244,-12.400406],[-74.87824,-12.400441],[-74.878245,-12.400475],[-74.8782455,-12.4005485],[-74.878246,-12.400622],[-74.8782425,-12.400695500000001],[-74.878239,-12.400769],[-74.8782335,-12.4008255],[-74.878228,-12.400882],[-74.87822,-12.400938],[-74.878212,-12.400994],[-74.87818966666667,-12.401064666666667],[-74.87816733333334,-12.401135333333334],[-74.878145,-12.401206]]}','2026-11-12 02:21:30'),(623,'Jirón Héroes del Cóndor','Jirón Héroes del Cóndor (Chalampampa)','heroes del condor','JIRON','residential',1,'SIGRA',0.0,'{\"type\":\"LineString\",\"coordinates\":[[-74.878145,-12.401206],[-74.87813025,-12.4012735],[-74.8781155,-12.401341],[-74.87810075,-12.4014085],[-74.878086,-12.401476],[-74.87806239999999,-12.401554],[-74.8780388,-12.401632000000001],[-74.8780152,-12.40171],[-74.8779916,-12.401788],[-74.877968,-12.401866],[-74.87794,-12.4019415],[-74.877912,-12.402017],[-74.87789075125097,-12.402073955409767]]}','2026-11-12 02:21:30'),(624,NULL,NULL,NULL,NULL,'service',2,'ESTIMADO',34.0,'{\"type\":\"MultiLineString\",\"coordinates\":[[[-74.87315,-12.402467],[-74.87317,-12.402526],[-74.87322702739799,-12.402591638372613],[-74.87328405479597,-12.402657276745227],[-74.87334108219396,-12.40272291511784]],[[-74.874546,-12.398285],[-74.874499,-12.398347999999999],[-74.874452,-12.398411],[-74.8744025,-12.3984725],[-74.874353,-12.398534],[-74.8743135,-12.398579999999999],[-74.874274,-12.398626],[-74.874234,-12.398671],[-74.874192,-12.398715],[-74.874157,-12.398747],[-74.874122,-12.398779],[-74.87408500000001,-12.3988085],[-74.874048,-12.398838]]]}','2026-11-12 02:21:30'),(625,'Pasaje Asto Silva','Pasaje Asto Silva','asto silva','PASAJE','residential',2,'ESTIMADO',34.3,'{\"type\":\"LineString\",\"coordinates\":[[-74.87453,-12.399176],[-74.87447499999999,-12.39913475],[-74.87441999999999,-12.3990935],[-74.874365,-12.39905225],[-74.87431,-12.399011],[-74.87424,-12.398958499999999],[-74.87417,-12.398906],[-74.874109,-12.398872],[-74.874048,-12.398838]]}','2026-11-12 02:21:30'),(626,'Prolongación Jirón Mariscal Cáceres','Prolongación Jirón Mariscal Cáceres','mariscal caceres','PROLONGACION','residential',1,'ESTIMADO',48.6,'{\"type\":\"LineString\",\"coordinates\":[[-74.876282,-12.401544],[-74.8763565,-12.4015755],[-74.876431,-12.401607],[-74.87651071428571,-12.401623142857144],[-74.87659042857142,-12.401639285714285],[-74.87667014285714,-12.401655428571429],[-74.87674985714285,-12.40167157142857],[-74.87682957142857,-12.401687714285714],[-74.87690928571428,-12.401703857142856],[-74.876989,-12.40172],[-74.87706266666666,-12.401722],[-74.87713633333334,-12.401724],[-74.87721,-12.401726],[-74.87728050000001,-12.401735500000001],[-74.877351,-12.401745],[-74.8774315,-12.401780500000001],[-74.877512,-12.401816],[-74.87757049999999,-12.4018655],[-74.877629,-12.401915],[-74.877677,-12.401936],[-74.877725,-12.401957],[-74.87778733333333,-12.401977],[-74.87784966666666,-12.401997],[-74.877912,-12.402017]]}','2026-11-12 02:21:30'),(627,'Jirón Miller','Jirón Miller','miller','JIRON','secondary',1,'SIGRA',0.0,'{\"type\":\"MultiLineString\",\"coordinates\":[[[-74.868441,-12.397654],[-74.86851762500001,-12.397679125],[-74.86859425,-12.39770425],[-74.868670875,-12.397729374999999],[-74.86874750000001,-12.3977545],[-74.868824125,-12.397779625],[-74.86890075000001,-12.397804749999999],[-74.868977375,-12.397829875],[-74.869054,-12.397855],[-74.869139625,-12.397876],[-74.86922525,-12.397897],[-74.869310875,-12.397918],[-74.8693965,-12.397939000000001],[-74.869482125,-12.39796],[-74.86956775,-12.397981],[-74.869653375,-12.398002],[-74.869739,-12.398023],[-74.86982574999999,-12.398046875],[-74.8699125,-12.39807075],[-74.86999925,-12.398094625],[-74.870086,-12.398118499999999],[-74.87017275,-12.398142374999999],[-74.8702595,-12.39816625],[-74.87034625000001,-12.398190125],[-74.870433,-12.398214]],[[-74.868441,-12.397654],[-74.868353,-12.397629875],[-74.86826500000001,-12.39760575],[-74.868177,-12.397581624999999],[-74.868089,-12.3975575],[-74.868001,-12.397533375],[-74.867913,-12.397509249999999],[-74.86782500000001,-12.397485125],[-74.867737,-12.397461],[-74.86765162500001,-12.39743825],[-74.86756625000001,-12.3974155],[-74.867480875,-12.39739275],[-74.8673955,-12.397369999999999],[-74.867310125,-12.39734725],[-74.86722474999999,-12.3973245],[-74.867139375,-12.397301749999999],[-74.867054,-12.397279]]]}','2026-11-12 02:21:30'),(628,NULL,NULL,NULL,NULL,'secondary',1,'ESTIMADO',22.7,'{\"type\":\"LineString\",\"coordinates\":[[-74.874021,-12.400938],[-74.874013,-12.400971],[-74.87396866666667,-12.4010455],[-74.87392433333333,-12.40112],[-74.87388,-12.401194499999999],[-74.87383566666666,-12.401269],[-74.87379133333333,-12.4013435],[-74.873747,-12.401418],[-74.87369525,-12.401474499999999],[-74.8736435,-12.401530999999999],[-74.87359175,-12.4015875],[-74.87354,-12.401644]]}','2026-11-12 02:21:30'),(629,'Pasaje Los Puquiales','Pasaje Los Puquiales (Pampas Centro)','los puquiales','PASAJE','pedestrian',2,'ESTIMADO',39.8,'{\"type\":\"LineString\",\"coordinates\":[[-74.874741,-12.402416],[-74.87481538270812,-12.402427416880782],[-74.87488976541624,-12.402438833761561],[-74.87496414812436,-12.402450250642342],[-74.87503853083248,-12.402461667523124]]}','2026-11-12 02:21:30'),(630,'Avenida Arequipa','Avenida Arequipa (Pampas Centro)','arequipa','AVENIDA','primary',2,'SIGRA',0.0,'{\"type\":\"LineString\",\"coordinates\":[[-74.867054,-12.397279],[-74.86697477777777,-12.397256333333333],[-74.86689555555556,-12.397233666666667],[-74.86681633333333,-12.397210999999999],[-74.8667371111111,-12.397188333333332],[-74.8666578888889,-12.397165666666666],[-74.86657866666667,-12.397143],[-74.86649944444444,-12.397120333333332],[-74.86642022222223,-12.397097666666665],[-74.866341,-12.397075],[-74.866253125,-12.397055],[-74.86616525000001,-12.397034999999999],[-74.866077375,-12.397015],[-74.86598950000001,-12.396995],[-74.865901625,-12.396975],[-74.86581375,-12.396955],[-74.86572587500001,-12.396935],[-74.865638,-12.396915],[-74.86555273333333,-12.396894733333333],[-74.86546746666667,-12.396874466666667],[-74.8653822,-12.3968542],[-74.86529693333334,-12.396833933333333],[-74.86521166666667,-12.396813666666667],[-74.8651264,-12.3967934],[-74.86504113333334,-12.396773133333333],[-74.86495586666666,-12.396752866666667],[-74.8648706,-12.3967326],[-74.86478533333333,-12.396712333333333],[-74.86470006666666,-12.396692066666667],[-74.8646148,-12.3966718],[-74.86452953333333,-12.396651533333333],[-74.86444426666667,-12.396631266666667],[-74.864359,-12.396611],[-74.86427027272727,-12.396587636363636],[-74.86418154545454,-12.396564272727273],[-74.86409281818182,-12.396540909090909],[-74.86400409090909,-12.396517545454545],[-74.86391536363637,-12.396494181818182],[-74.86382663636363,-12.396470818181818],[-74.8637379090909,-12.396447454545456],[-74.86364918181818,-12.396424090909091],[-74.86356045454545,-12.396400727272727],[-74.86347172727272,-12.396377363636365],[-74.863383,-12.396354],[-74.8633145,-12.396307],[-74.863246,-12.39626]]}','2026-11-12 02:21:30'),(631,'Jirón Manco Cápac','Jirón Manco Cápac','manco capac','JIRON','residential',3,'SIGRA',0.0,'{\"type\":\"LineString\",\"coordinates\":[[-74.86523911709592,-12.406249627140527],[-74.86526710808855,-12.40616580966818],[-74.86529509908117,-12.40608199219583],[-74.86532309007379,-12.405998174723482],[-74.86535108106641,-12.405914357251135],[-74.86537907205903,-12.405830539778785],[-74.86540706305165,-12.405746722306437],[-74.86543505404427,-12.40566290483409],[-74.86546304503689,-12.405579087361742],[-74.86549103602951,-12.405495269889393],[-74.86551902702213,-12.405411452417045],[-74.86554701801475,-12.405327634944697],[-74.86557500900737,-12.405243817472348],[-74.865603,-12.40516],[-74.86560933333332,-12.405084666666667],[-74.86561566666667,-12.405009333333334],[-74.865622,-12.404934],[-74.86561833333333,-12.404872666666668],[-74.86561466666667,-12.404811333333333],[-74.865611,-12.40475],[-74.86562075,-12.4046685],[-74.86563050000001,-12.404587],[-74.86564025,-12.404505499999999],[-74.86565,-12.404423999999999],[-74.86565975,-12.4043425],[-74.8656695,-12.404261],[-74.86567925,-12.4041795],[-74.865689,-12.404098],[-74.86570933333334,-12.404015916666665],[-74.86572966666667,-12.403933833333333],[-74.86575,-12.40385175],[-74.86577033333333,-12.403769666666665],[-74.86579066666667,-12.403687583333333],[-74.86581100000001,-12.4036055],[-74.86583133333333,-12.403523416666665],[-74.86585166666667,-12.403441333333333],[-74.865872,-12.40335925],[-74.86589233333333,-12.403277166666665],[-74.86591266666666,-12.403195083333333],[-74.865933,-12.403113],[-74.86593942857142,-12.403030714285714],[-74.86594585714286,-12.402948428571428],[-74.86595228571429,-12.402866142857143],[-74.86595871428571,-12.402783857142857],[-74.86596514285714,-12.402701571428572],[-74.86597157142857,-12.402619285714286],[-74.865978,-12.402537],[-74.86598328571428,-12.402458714285714],[-74.86598857142857,-12.40238042857143],[-74.86599385714285,-12.402302142857144],[-74.86599914285715,-12.402223857142857],[-74.86600442857143,-12.402145571428571],[-74.86600971428572,-12.402067285714287],[-74.866015,-12.401989],[-74.86601442857143,-12.401904285714286],[-74.86601385714286,-12.401819571428572],[-74.86601328571429,-12.401734857142857],[-74.86601271428572,-12.401650142857143],[-74.86601214285714,-12.401565428571429],[-74.86601157142857,-12.401480714285714],[-74.866011,-12.401396],[-74.865999,-12.401319],[-74.86601476923077,-12.401233923076925],[-74.86603053846154,-12.401148846153847],[-74.86604630769232,-12.40106376923077],[-74.86606207692307,-12.400978692307692],[-74.86607784615384,-12.400893615384616],[-74.86609361538461,-12.40080853846154],[-74.86610938461538,-12.400723461538462],[-74.86612515384616,-12.400638384615386],[-74.86614092307693,-12.40055330769231],[-74.86615669230768,-12.400468230769231],[-74.86617246153845,-12.400383153846155],[-74.86618823076923,-12.400298076923077],[-74.866204,-12.400213],[-74.86622224999999,-12.4001455],[-74.8662405,-12.400078],[-74.86625875,-12.4000105],[-74.866277,-12.399943],[-74.86630112499999,-12.399858875],[-74.86632525,-12.39977475],[-74.866349375,-12.399690625],[-74.86637350000001,-12.3996065],[-74.866397625,-12.399522375],[-74.86642175,-12.39943825],[-74.86644587500001,-12.399354125],[-74.86647,-12.39927],[-74.8664935,-12.399186499999999],[-74.866517,-12.399103],[-74.8665405,-12.3990195],[-74.86656400000001,-12.398935999999999],[-74.86658750000001,-12.3988525],[-74.866611,-12.398769],[-74.8666345,-12.398685500000001],[-74.866658,-12.398602],[-74.86668312500001,-12.398518875],[-74.86670825,-12.39843575],[-74.866733375,-12.398352625000001],[-74.8667585,-12.398269500000001],[-74.86678362500001,-12.398186375],[-74.86680875,-12.39810325],[-74.866833875,-12.398020125],[-74.866859,-12.397937],[-74.866883375,-12.39785475],[-74.86690775,-12.3977725],[-74.866932125,-12.39769025],[-74.8669565,-12.397608],[-74.866980875,-12.39752575],[-74.86700525,-12.3974435],[-74.867029625,-12.39736125],[-74.867054,-12.397279],[-74.86707625,-12.3971995],[-74.8670985,-12.39712],[-74.86712075,-12.3970405],[-74.867143,-12.396961],[-74.86716525,-12.3968815],[-74.8671875,-12.396802],[-74.86720975,-12.3967225],[-74.867232,-12.396643],[-74.867255125,-12.39656275],[-74.86727825,-12.3964825],[-74.867301375,-12.39640225],[-74.8673245,-12.396322],[-74.86734762500001,-12.39624175],[-74.86737075,-12.3961615],[-74.867393875,-12.39608125],[-74.867417,-12.396001],[-74.86743933333334,-12.395919083333334],[-74.86746166666667,-12.395837166666666],[-74.867484,-12.39575525],[-74.86750633333334,-12.395673333333333],[-74.86752866666667,-12.395591416666667],[-74.86755099999999,-12.3955095],[-74.86757333333333,-12.395427583333333],[-74.86759566666666,-12.395345666666667],[-74.867618,-12.39526375],[-74.86764033333333,-12.395181833333334],[-74.86766266666666,-12.395099916666666],[-74.867685,-12.395018],[-74.86770589999999,-12.3949332],[-74.8677268,-12.3948484],[-74.8677477,-12.394763600000001],[-74.8677686,-12.394678800000001],[-74.8677895,-12.394594000000001],[-74.8678104,-12.3945092],[-74.8678313,-12.3944244],[-74.8678522,-12.3943396],[-74.86787310000001,-12.3942548],[-74.867894,-12.39417],[-74.8679175,-12.394091],[-74.867941,-12.394012],[-74.8679645,-12.393933],[-74.867988,-12.393854],[-74.8680124375,-12.3937715625],[-74.868036875,-12.393689125],[-74.8680613125,-12.3936066875],[-74.86808575,-12.393524249999999],[-74.8681101875,-12.393441812499999],[-74.868134625,-12.393359375],[-74.8681590625,-12.3932769375],[-74.8681835,-12.3931945],[-74.8682079375,-12.3931120625],[-74.868232375,-12.393029625],[-74.86825681250001,-12.3929471875],[-74.86828125,-12.392864750000001],[-74.8683056875,-12.3927823125],[-74.868330125,-12.392699875],[-74.8683545625,-12.3926174375],[-74.868379,-12.392535]]}','2026-11-12 02:21:30'),(632,'Jirón Moore','Jirón Moore','moore','JIRON','residential',1,'SIGRA',0.0,'{\"type\":\"LineString\",\"coordinates\":[[-74.867838,-12.399655],[-74.8679245,-12.399677624999999],[-74.86801100000001,-12.399700249999999],[-74.8680975,-12.399722875],[-74.86818400000001,-12.3997455],[-74.86827050000001,-12.399768125],[-74.868357,-12.399790750000001],[-74.86844350000001,-12.399813375],[-74.86853,-12.399836],[-74.8686155,-12.399861875000001],[-74.868701,-12.399887750000001],[-74.8687865,-12.399913625],[-74.86887200000001,-12.3999395],[-74.86895750000001,-12.399965375],[-74.869043,-12.39999125],[-74.8691285,-12.400017125],[-74.869214,-12.400043],[-74.86929625,-12.40006575],[-74.8693785,-12.4000885],[-74.86946075,-12.40011125],[-74.869543,-12.400134000000001],[-74.86962525,-12.40015675],[-74.8697075,-12.4001795],[-74.86978975,-12.400202250000001],[-74.869872,-12.400225],[-74.869957625,-12.400249125],[-74.87004325000001,-12.400273250000001],[-74.870128875,-12.400297375000001],[-74.8702145,-12.4003215],[-74.870300125,-12.400345625],[-74.87038575,-12.40036975],[-74.87047137500001,-12.400393875],[-74.870557,-12.400418],[-74.870642875,-12.40044975],[-74.87072875000001,-12.4004815],[-74.87081462500001,-12.40051325],[-74.8709005,-12.400545000000001],[-74.870986375,-12.40057675],[-74.87107225,-12.4006085],[-74.87115812500001,-12.40064025],[-74.871244,-12.400672],[-74.87132075000001,-12.400707375],[-74.8713975,-12.40074275],[-74.87147425,-12.400778125],[-74.87155100000001,-12.4008135],[-74.87162775,-12.400848875],[-74.8717045,-12.40088425],[-74.87178125,-12.400919625],[-74.871858,-12.400955],[-74.8719395,-12.40098725],[-74.872021,-12.4010195],[-74.87210250000001,-12.40105175],[-74.872184,-12.401083999999999],[-74.8722655,-12.40111625],[-74.872347,-12.4011485],[-74.87242850000001,-12.40118075],[-74.87251,-12.401213],[-74.8725915,-12.401245249999999],[-74.872673,-12.401277499999999],[-74.87275450000001,-12.40130975],[-74.872836,-12.401342]]}','2026-11-12 02:21:30'),(633,'Pasaje Los Cantores','Pasaje Los Cantores (Pampas Centro)','los cantores','PASAJE','residential',2,'ESTIMADO',5.2,'{\"type\":\"LineString\",\"coordinates\":[[-74.876304,-12.402387],[-74.87630477272377,-12.402434050291422],[-74.87630554544754,-12.402481100582843]]}','2026-11-12 02:21:30'),(634,'Jirón Zavala','Jirón Zavala','zavala','JIRON','secondary',1,'SIGRA',0.0,'{\"type\":\"LineString\",\"coordinates\":[[-74.870433,-12.398214],[-74.87051177777778,-12.398238444444443],[-74.87059055555557,-12.398262888888889],[-74.87066933333334,-12.398287333333332],[-74.87074811111111,-12.398311777777778],[-74.8708268888889,-12.398336222222222],[-74.87090566666667,-12.398360666666667],[-74.87098444444445,-12.39838511111111],[-74.87106322222223,-12.398409555555556],[-74.871142,-12.398434],[-74.87121366666668,-12.398465666666667],[-74.87128533333333,-12.398497333333333],[-74.871357,-12.398529],[-74.87143314285714,-12.398576142857143],[-74.87150928571428,-12.398623285714285],[-74.87158542857142,-12.398670428571428],[-74.87166157142858,-12.398717571428572],[-74.87173771428571,-12.398764714285715],[-74.87181385714285,-12.398811857142856],[-74.87189,-12.398859],[-74.87195257142857,-12.398920285714286],[-74.87201514285714,-12.398981571428571],[-74.87207771428571,-12.399042857142858],[-74.87214028571428,-12.399104142857142],[-74.87220285714285,-12.399165428571429],[-74.87226542857142,-12.399226714285714],[-74.872328,-12.399288],[-74.87239191666666,-12.399347833333334],[-74.87245583333333,-12.399407666666667],[-74.87251975,-12.3994675],[-74.87258366666667,-12.399527333333333],[-74.87264758333333,-12.399587166666667],[-74.87271150000001,-12.399647],[-74.87277541666667,-12.399706833333333],[-74.87283933333333,-12.399766666666666],[-74.87290325000001,-12.3998265],[-74.87296716666667,-12.399886333333333],[-74.87303108333334,-12.399946166666666],[-74.873095,-12.400006],[-74.8731575,-12.40007],[-74.87322,-12.400134],[-74.8732825,-12.400198],[-74.873345,-12.400262],[-74.8734075,-12.400326],[-74.87347,-12.40039],[-74.8735325,-12.400454],[-74.873595,-12.400518],[-74.87365371428571,-12.400572714285714],[-74.87371242857142,-12.400627428571429],[-74.87377114285714,-12.400682142857143],[-74.87382985714285,-12.400736857142856],[-74.87388857142857,-12.40079157142857],[-74.87394728571428,-12.400846285714286],[-74.874006,-12.400901],[-74.874021,-12.400938]]}','2026-11-12 02:21:30'),(635,'Pasaje San Cristóbal','Pasaje San Cristóbal (Pampas Centro)','san cristobal','PASAJE','residential',2,'ESTIMADO',15.9,'{\"type\":\"LineString\",\"coordinates\":[[-74.87414388478398,-12.402611350900681],[-74.87418625652265,-12.402552900600455],[-74.87422862826132,-12.402494450300226],[-74.874271,-12.402436]]}','2026-11-12 02:21:30'),(636,'Jirón San Martín','Jirón San Martín','san martin','JIRON','residential',2,'SIGRA',0.0,'{\"type\":\"LineString\",\"coordinates\":[[-74.869608,-12.401348],[-74.869633,-12.401285],[-74.869658,-12.401222],[-74.869683,-12.401159],[-74.86970018181817,-12.401074090909091],[-74.86971736363635,-12.400989181818181],[-74.86973454545455,-12.400904272727272],[-74.86975172727273,-12.400819363636364],[-74.86976890909091,-12.400734454545455],[-74.86978609090909,-12.400649545454545],[-74.86980327272727,-12.400564636363637],[-74.86982045454545,-12.400479727272728],[-74.86983763636364,-12.40039481818182],[-74.86985481818182,-12.40030990909091],[-74.869872,-12.400225],[-74.869895375,-12.400142],[-74.86991875,-12.400059],[-74.869942125,-12.399976],[-74.8699655,-12.399893],[-74.869988875,-12.39981],[-74.87001225,-12.399727],[-74.870035625,-12.399644],[-74.870059,-12.399561],[-74.870082625,-12.399477125],[-74.87010624999999,-12.39939325],[-74.870129875,-12.399309375],[-74.8701535,-12.3992255],[-74.870177125,-12.399141625],[-74.87020075000001,-12.39905775],[-74.870224375,-12.398973875],[-74.870248,-12.39889],[-74.870271125,-12.3988055],[-74.87029425,-12.398721],[-74.870317375,-12.3986365],[-74.8703405,-12.398551999999999],[-74.87036362500001,-12.398467499999999],[-74.87038675000001,-12.398382999999999],[-74.870409875,-12.3982985],[-74.870433,-12.398214],[-74.87045262500001,-12.398131375],[-74.87047225,-12.39804875],[-74.870491875,-12.397966125],[-74.8705115,-12.397883499999999],[-74.87053112500001,-12.397800875],[-74.87055075,-12.39771825],[-74.870570375,-12.397635625],[-74.87059,-12.397553],[-74.870614375,-12.397469625],[-74.87063875000001,-12.39738625],[-74.87066312500001,-12.397302875000001],[-74.8706875,-12.3972195],[-74.870711875,-12.397136125],[-74.87073625,-12.39705275],[-74.870760625,-12.396969375000001],[-74.870785,-12.396886],[-74.87081806249999,-12.3968033125],[-74.870851125,-12.396720625],[-74.8708841875,-12.3966379375],[-74.87091724999999,-12.39655525],[-74.8709503125,-12.3964725625],[-74.870983375,-12.396389875],[-74.8710164375,-12.3963071875],[-74.8710495,-12.396224499999999],[-74.87108256249999,-12.3961418125],[-74.871115625,-12.396059124999999],[-74.8711486875,-12.3959764375],[-74.87118175,-12.395893749999999],[-74.8712148125,-12.3958110625],[-74.871247875,-12.395728375],[-74.8712809375,-12.3956456875],[-74.871314,-12.395563]]}','2026-11-12 02:21:30'),(637,NULL,NULL,NULL,NULL,'unclassified',4,'ESTIMADO',29.5,'{\"type\":\"LineString\",\"coordinates\":[[-74.87471750701397,-12.39465162143765],[-74.87466375350698,-12.394721310718825],[-74.87461,-12.394791],[-74.8745405,-12.3948355],[-74.874471,-12.39488],[-74.87440433333333,-12.394855333333334],[-74.87433766666666,-12.394830666666667],[-74.874271,-12.394806]]}','2026-11-12 02:21:30');
/*!40000 ALTER TABLE `calle_mapa` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `camion`
--

DROP TABLE IF EXISTS `camion`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `camion` (
  `id_camion` int(11) NOT NULL AUTO_INCREMENT,
  `placa` varchar(10) NOT NULL,
  `capacidad_litros` decimal(10,2) DEFAULT NULL,
  `estado` enum('DISPONIBLE','EN_REPARTO','MANTENIMIENTO','NO_APTO') NOT NULL DEFAULT 'DISPONIBLE',
  PRIMARY KEY (`id_camion`),
  UNIQUE KEY `placa` (`placa`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `camion`
--

LOCK TABLES `camion` WRITE;
/*!40000 ALTER TABLE `camion` DISABLE KEYS */;
INSERT INTO `camion` VALUES (1,'W1A-482',10000.00,'DISPONIBLE'),(2,'W2B-715',8000.00,'DISPONIBLE');
/*!40000 ALTER TABLE `camion` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `conductor`
--

DROP TABLE IF EXISTS `conductor`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `conductor` (
  `id_conductor` int(11) NOT NULL AUTO_INCREMENT,
  `dni` varchar(8) NOT NULL,
  `nombres` varchar(80) NOT NULL,
  `apellidos` varchar(80) NOT NULL,
  `telefono` varchar(9) DEFAULT NULL,
  PRIMARY KEY (`id_conductor`),
  UNIQUE KEY `dni` (`dni`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `conductor`
--

LOCK TABLES `conductor` WRITE;
/*!40000 ALTER TABLE `conductor` DISABLE KEYS */;
INSERT INTO `conductor` VALUES (1,'45678912','Teodoro','Quispe Huamani','967412358'),(2,'41238765','Edwin','Ramirez Soto','954128673');
/*!40000 ALTER TABLE `conductor` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cuadrilla`
--

DROP TABLE IF EXISTS `cuadrilla`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cuadrilla` (
  `id_cuadrilla` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(60) NOT NULL,
  `id_camion_habitual` int(11) DEFAULT NULL,
  `modalidad_registro` enum('APP','FICHA') NOT NULL DEFAULT 'APP',
  `estado` enum('ACTIVA','INACTIVA') NOT NULL DEFAULT 'ACTIVA',
  PRIMARY KEY (`id_cuadrilla`),
  KEY `fk_cuadrilla_camion` (`id_camion_habitual`),
  CONSTRAINT `fk_cuadrilla_camion` FOREIGN KEY (`id_camion_habitual`) REFERENCES `camion` (`id_camion`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cuadrilla`
--

LOCK TABLES `cuadrilla` WRITE;
/*!40000 ALTER TABLE `cuadrilla` DISABLE KEYS */;
INSERT INTO `cuadrilla` VALUES (1,'Cuadrilla Teodoro Quispe Huamani',1,'APP','ACTIVA'),(2,'Cuadrilla Edwin Ramirez Soto',2,'APP','ACTIVA');
/*!40000 ALTER TABLE `cuadrilla` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cuadrilla_miembro`
--

DROP TABLE IF EXISTS `cuadrilla_miembro`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cuadrilla_miembro` (
  `id_cuadrilla` int(11) NOT NULL,
  `id_personal` int(11) NOT NULL,
  `cargo` enum('CHOFER','AYUDANTE') NOT NULL,
  `es_responsable` tinyint(1) NOT NULL DEFAULT 0,
  `es_suplente` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_cuadrilla`,`id_personal`),
  KEY `fk_cm_personal` (`id_personal`),
  CONSTRAINT `fk_cm_cuadrilla` FOREIGN KEY (`id_cuadrilla`) REFERENCES `cuadrilla` (`id_cuadrilla`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_cm_personal` FOREIGN KEY (`id_personal`) REFERENCES `personal_campo` (`id_personal`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cuadrilla_miembro`
--

LOCK TABLES `cuadrilla_miembro` WRITE;
/*!40000 ALTER TABLE `cuadrilla_miembro` DISABLE KEYS */;
INSERT INTO `cuadrilla_miembro` VALUES (1,1,'CHOFER',1,0),(2,2,'CHOFER',1,0);
/*!40000 ALTER TABLE `cuadrilla_miembro` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `incidente`
--

DROP TABLE IF EXISTS `incidente`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `incidente` (
  `id_incidente` int(11) NOT NULL AUTO_INCREMENT,
  `id_camion` int(11) NOT NULL,
  `id_cuadrilla` int(11) DEFAULT NULL,
  `id_programacion` int(11) DEFAULT NULL,
  `tipo` enum('AVERIA','ACCIDENTE','OTRO') NOT NULL,
  `gravedad` enum('LEVE','GRAVE','CRITICA') NOT NULL DEFAULT 'LEVE',
  `fecha_hora` datetime NOT NULL,
  `canal` enum('LLAMADA','PRESENCIAL','APP','OTRO') NOT NULL DEFAULT 'LLAMADA',
  `descripcion` text NOT NULL,
  `estado` enum('ABIERTO','EN_ATENCION','CERRADO') NOT NULL DEFAULT 'ABIERTO',
  `registrado_por` int(11) DEFAULT NULL,
  `fecha_registro` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_incidente`),
  KEY `idx_incidente_camion` (`id_camion`,`fecha_hora`),
  KEY `idx_incidente_estado` (`estado`),
  KEY `idx_incidente_programacion` (`id_programacion`),
  KEY `idx_incidente_registrado` (`registrado_por`),
  KEY `fk_incidente_cuadrilla` (`id_cuadrilla`),
  CONSTRAINT `fk_incidente_camion` FOREIGN KEY (`id_camion`) REFERENCES `camion` (`id_camion`),
  CONSTRAINT `fk_incidente_cuadrilla` FOREIGN KEY (`id_cuadrilla`) REFERENCES `cuadrilla` (`id_cuadrilla`) ON DELETE SET NULL,
  CONSTRAINT `fk_incidente_programacion` FOREIGN KEY (`id_programacion`) REFERENCES `programacion` (`id_programacion`) ON DELETE SET NULL,
  CONSTRAINT `fk_incidente_usuario` FOREIGN KEY (`registrado_por`) REFERENCES `usuario` (`id_usuario`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `incidente`
--

LOCK TABLES `incidente` WRITE;
/*!40000 ALTER TABLE `incidente` DISABLE KEYS */;
/*!40000 ALTER TABLE `incidente` ENABLE KEYS */;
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
INSERT INTO `parametro` VALUES ('aviso_vencimiento_sanitario_días','30','Días antes del vencimiento de la autorización sanitaria para alertar',NULL,'2026-11-10 19:17:06'),('bloqueo_acceso_min','15','Minutos de bloqueo tras superar los intentos fallidos',NULL,'2026-11-10 19:17:06'),('días_sin_atencion_alerta','7','Días sin atención de una vía para alertar equidad',NULL,'2026-11-10 19:17:06'),('duracion_esperada_via_min','60','Duración esperada por vía para la alerta de silencio (RN-19)',NULL,'2026-11-10 19:17:06'),('duracion_minima_via_min','0','Duracion minima (min) de una atencion COMPLETA',NULL,'2026-11-10 18:20:57'),('horizonte_cronograma_días','7','Días de cronograma visible en el portal (RN-18)',NULL,'2026-11-10 19:17:06'),('inactividad_sesion_min','30','Minutos de inactividad antes de cerrar la sesión',NULL,'2026-11-10 19:17:06'),('intentos_acceso_fallidos','5','Intentos fallidos antes de bloquear el acceso',NULL,'2026-11-10 19:17:06'),('jornada_maxima_horas','8','Duración máxima de una jornada por cuadrilla',NULL,'2026-11-10 19:17:06'),('limpieza_cada_días','7','Días máximos entre limpiezas de un camión',NULL,'2026-11-10 19:17:06'),('margen_silencio_min','30','Margen (min) sobre la duracion esperada para alerta de silencio',NULL,'2026-11-10 18:04:20'),('plazo_atencion_reclamo_días','3','Días hábiles para atender un reclamo antes de alertar',NULL,'2026-11-10 19:17:06'),('plazo_correccion_operador_días','7','Dias para que el Operador corrija un registro cerrado',NULL,'2026-11-10 18:04:20'),('portal_consultas_por_minuto','5','Intentos de consulta de reclamo por minuto y por IP',NULL,'2026-11-10 18:52:20'),('portal_espera_minima_seg','3','Segundos minimos de permanencia en el formulario publico',NULL,'2026-11-10 18:52:20'),('portal_reclamos_por_10min','3','Reclamos ciudadanos permitidos por IP en 10 minutos',NULL,'2026-11-10 18:52:20'),('retencion_contacto_días','30','Días tras el cierre para depurar el contacto del reclamo (RN-33)',NULL,'2026-11-10 19:17:06'),('tolerancia_puntualidad_min','15','Minutos de tolerancia para el inicio de una via',NULL,'2026-11-10 18:04:20');
/*!40000 ALTER TABLE `parametro` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `personal_campo`
--

DROP TABLE IF EXISTS `personal_campo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `personal_campo` (
  `id_personal` int(11) NOT NULL AUTO_INCREMENT,
  `dni` varchar(8) NOT NULL,
  `nombres` varchar(80) NOT NULL,
  `apellidos` varchar(80) NOT NULL,
  `telefono` varchar(9) DEFAULT NULL,
  `cargo_habitual` enum('CHOFER','AYUDANTE') NOT NULL DEFAULT 'AYUDANTE',
  `estado` enum('ACTIVO','INACTIVO') NOT NULL DEFAULT 'ACTIVO',
  PRIMARY KEY (`id_personal`),
  UNIQUE KEY `uq_personal_dni` (`dni`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `personal_campo`
--

LOCK TABLES `personal_campo` WRITE;
/*!40000 ALTER TABLE `personal_campo` DISABLE KEYS */;
INSERT INTO `personal_campo` VALUES (1,'45678912','Teodoro','Quispe Huamani','967412358','CHOFER','ACTIVO'),(2,'41238765','Edwin','Ramirez Soto','954128673','CHOFER','ACTIVO');
/*!40000 ALTER TABLE `personal_campo` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `plantilla_via`
--

DROP TABLE IF EXISTS `plantilla_via`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `plantilla_via` (
  `id_plantilla` int(11) NOT NULL AUTO_INCREMENT,
  `id_via` int(11) NOT NULL,
  `dia_semana` tinyint(1) NOT NULL COMMENT '1=Lunes ... 7=Domingo',
  `turno` enum('MANANA','TARDE') NOT NULL,
  `hora` time NOT NULL,
  `id_cuadrilla` int(11) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_plantilla`),
  UNIQUE KEY `uq_plantilla_via_dia_turno` (`id_via`,`dia_semana`,`turno`),
  KEY `idx_plantilla_cuadrilla` (`id_cuadrilla`),
  CONSTRAINT `fk_plantilla_cuadrilla` FOREIGN KEY (`id_cuadrilla`) REFERENCES `cuadrilla` (`id_cuadrilla`),
  CONSTRAINT `fk_plantilla_via` FOREIGN KEY (`id_via`) REFERENCES `via` (`id_via`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `plantilla_via`
--

LOCK TABLES `plantilla_via` WRITE;
/*!40000 ALTER TABLE `plantilla_via` DISABLE KEYS */;
/*!40000 ALTER TABLE `plantilla_via` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `portal_intento`
--

DROP TABLE IF EXISTS `portal_intento`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `portal_intento` (
  `id_intento` bigint(20) NOT NULL AUTO_INCREMENT,
  `ip` varchar(45) NOT NULL,
  `accion` enum('RECLAMO','CONSULTA') NOT NULL,
  `fecha_hora` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_intento`),
  KEY `idx_portal_intento` (`ip`,`accion`,`fecha_hora`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `portal_intento`
--

LOCK TABLES `portal_intento` WRITE;
/*!40000 ALTER TABLE `portal_intento` DISABLE KEYS */;
INSERT INTO `portal_intento` VALUES (1,'::1','RECLAMO','2026-11-10 18:59:50'),(2,'::1','CONSULTA','2026-11-10 18:59:56'),(3,'::1','CONSULTA','2026-11-10 19:00:04'),(4,'::1','CONSULTA','2026-11-10 19:02:03'),(5,'::1','CONSULTA','2026-11-10 19:03:17');
/*!40000 ALTER TABLE `portal_intento` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `proceso_ejecucion`
--

DROP TABLE IF EXISTS `proceso_ejecucion`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `proceso_ejecucion` (
  `clave` varchar(40) NOT NULL,
  `fecha_hora` datetime NOT NULL DEFAULT current_timestamp(),
  `detalle` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `proceso_ejecucion`
--

LOCK TABLES `proceso_ejecucion` WRITE;
/*!40000 ALTER TABLE `proceso_ejecucion` DISABLE KEYS */;
INSERT INTO `proceso_ejecucion` VALUES ('diario','2026-11-11 08:23:01','{\"sin_cierre\":0,\"camiones\":0,\"contactos\":0,\"etl_atenciones\":3}'),('etl_cli','2026-11-10 19:25:50','{\"sectores\":4,\"vias\":56,\"camiones\":2,\"cuadrillas\":2,\"tipos\":7,\"días\":23,\"atenciones\":3,\"reclamos\":24,\"fecha_hora\":\"2026-11-10 19:25:50\"}');
/*!40000 ALTER TABLE `proceso_ejecucion` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `programacion`
--

DROP TABLE IF EXISTS `programacion`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `programacion` (
  `id_programacion` int(11) NOT NULL AUTO_INCREMENT,
  `id_sector` int(11) DEFAULT NULL,
  `id_camion` int(11) NOT NULL,
  `id_conductor` int(11) DEFAULT NULL,
  `id_cuadrilla` int(11) DEFAULT NULL,
  `id_responsable_registro` int(11) DEFAULT NULL,
  `id_usuario` int(11) NOT NULL,
  `fecha_programacion` date NOT NULL,
  `turno` enum('MANANA','TARDE') NOT NULL,
  `tipo` enum('REGULAR','EXTRAORDINARIA') NOT NULL DEFAULT 'REGULAR',
  `estado` enum('BORRADOR','PUBLICADA','EN_EJECUCION','CERRADA','CANCELADA') NOT NULL DEFAULT 'BORRADOR',
  `solicitante` varchar(100) DEFAULT NULL,
  `motivo` varchar(255) DEFAULT NULL,
  `version` int(11) NOT NULL DEFAULT 1,
  `observacion` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_programacion`),
  UNIQUE KEY `uq_prog_sector_fecha_turno` (`id_sector`,`fecha_programacion`,`turno`),
  KEY `fk_prog_camion` (`id_camion`),
  KEY `fk_prog_conductor` (`id_conductor`),
  KEY `fk_prog_usuario` (`id_usuario`),
  KEY `idx_prog_fecha` (`fecha_programacion`),
  KEY `idx_prog_sector` (`id_sector`),
  KEY `idx_prog_estado` (`estado`),
  KEY `idx_prog_fecha_turno` (`fecha_programacion`,`turno`),
  KEY `fk_prog_cuadrilla` (`id_cuadrilla`),
  KEY `fk_prog_responsable` (`id_responsable_registro`),
  CONSTRAINT `fk_prog_camion` FOREIGN KEY (`id_camion`) REFERENCES `camion` (`id_camion`) ON UPDATE CASCADE,
  CONSTRAINT `fk_prog_conductor` FOREIGN KEY (`id_conductor`) REFERENCES `conductor` (`id_conductor`) ON UPDATE CASCADE,
  CONSTRAINT `fk_prog_cuadrilla` FOREIGN KEY (`id_cuadrilla`) REFERENCES `cuadrilla` (`id_cuadrilla`) ON UPDATE CASCADE,
  CONSTRAINT `fk_prog_responsable` FOREIGN KEY (`id_responsable_registro`) REFERENCES `personal_campo` (`id_personal`) ON UPDATE CASCADE,
  CONSTRAINT `fk_prog_sector` FOREIGN KEY (`id_sector`) REFERENCES `sector` (`id_sector`) ON UPDATE CASCADE,
  CONSTRAINT `fk_prog_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=56 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `programacion`
--

LOCK TABLES `programacion` WRITE;
/*!40000 ALTER TABLE `programacion` DISABLE KEYS */;
INSERT INTO `programacion` VALUES (1,2,1,1,1,1,2,'2026-10-05','MANANA','REGULAR','CERRADA',NULL,NULL,1,'Reparto Pampas Centro - turno manana'),(2,1,1,1,1,1,2,'2026-10-05','TARDE','REGULAR','CERRADA',NULL,NULL,1,'Reparto Chalampampa - turno tarde'),(3,3,2,2,2,2,2,'2026-10-06','MANANA','REGULAR','CERRADA',NULL,NULL,1,'Reparto Yacuraquina - turno manana'),(4,4,2,2,2,2,2,'2026-10-06','TARDE','REGULAR','CERRADA',NULL,NULL,1,'Reparto Pampa Hermosa - turno tarde'),(5,2,1,1,1,1,2,'2026-10-07','MANANA','REGULAR','CERRADA',NULL,NULL,1,'Reparto Pampas Centro - turno manana'),(6,1,1,1,1,1,2,'2026-10-08','MANANA','REGULAR','CERRADA',NULL,NULL,1,'Reparto Chalampampa - turno manana'),(7,2,1,1,1,1,2,'2026-10-08','TARDE','REGULAR','CERRADA',NULL,NULL,1,'Reparto Pampas Centro - turno tarde'),(8,3,2,2,2,2,2,'2026-10-09','MANANA','REGULAR','CERRADA',NULL,NULL,1,'Reparto Yacuraquina - turno manana'),(9,4,2,2,2,2,2,'2026-10-09','TARDE','REGULAR','CERRADA',NULL,NULL,1,'Reparto Pampa Hermosa - turno tarde'),(10,1,2,2,2,2,2,'2026-10-10','MANANA','REGULAR','CERRADA',NULL,NULL,1,'Reparto Chalampampa - turno manana'),(11,2,1,1,1,1,2,'2026-10-10','TARDE','REGULAR','CERRADA',NULL,NULL,1,'Reparto Pampas Centro - turno tarde'),(12,3,1,1,1,1,2,'2026-10-11','MANANA','REGULAR','CERRADA',NULL,NULL,1,'Reparto Yacuraquina - turno manana'),(13,4,2,2,2,2,2,'2026-10-11','TARDE','REGULAR','CERRADA',NULL,NULL,1,'Reparto Pampa Hermosa - turno tarde'),(14,1,1,1,1,1,2,'2026-10-12','MANANA','REGULAR','CERRADA',NULL,NULL,1,'Reparto Chalampampa - turno manana'),(15,2,2,2,2,2,2,'2026-10-12','TARDE','REGULAR','CERRADA',NULL,NULL,1,'Reparto Pampas Centro - turno tarde'),(16,3,1,1,1,1,2,'2026-10-13','MANANA','REGULAR','CERRADA',NULL,NULL,1,'Reparto Yacuraquina - turno manana'),(17,4,2,2,2,2,2,'2026-10-13','TARDE','REGULAR','CERRADA',NULL,NULL,1,'Reparto Pampa Hermosa - turno tarde'),(18,1,2,2,2,2,2,'2026-10-14','MANANA','REGULAR','CERRADA',NULL,NULL,1,'Reparto Chalampampa - turno manana'),(19,2,1,1,1,1,2,'2026-10-14','TARDE','REGULAR','CERRADA',NULL,NULL,1,'Reparto Pampas Centro - turno tarde'),(20,3,2,2,2,2,2,'2026-10-15','MANANA','REGULAR','CERRADA',NULL,NULL,1,'Reparto Yacuraquina - turno manana'),(21,4,1,1,1,1,2,'2026-10-15','TARDE','REGULAR','CERRADA',NULL,NULL,1,'Reparto Pampa Hermosa - turno tarde'),(22,1,1,1,1,1,2,'2026-10-16','MANANA','REGULAR','CERRADA',NULL,NULL,1,'Reparto Chalampampa - turno manana'),(23,2,1,1,1,1,2,'2026-10-16','TARDE','REGULAR','CERRADA',NULL,NULL,1,'Reparto Pampas Centro - turno tarde'),(24,3,2,2,2,2,2,'2026-10-17','MANANA','REGULAR','CERRADA',NULL,NULL,1,'Reparto Yacuraquina - turno manana'),(25,4,2,2,2,2,2,'2026-10-17','TARDE','REGULAR','CERRADA',NULL,NULL,1,'Reparto Pampa Hermosa - turno tarde'),(26,1,2,2,2,2,2,'2026-10-18','MANANA','REGULAR','CERRADA',NULL,NULL,1,'Reparto Chalampampa - turno manana'),(27,2,1,1,1,1,2,'2026-10-18','TARDE','REGULAR','CERRADA',NULL,NULL,1,'Reparto Pampas Centro - turno tarde'),(28,3,1,1,1,1,2,'2026-10-19','MANANA','REGULAR','CERRADA',NULL,NULL,1,'Reparto Yacuraquina - turno manana'),(29,4,2,2,2,2,2,'2026-10-19','TARDE','REGULAR','CERRADA',NULL,NULL,1,'Reparto Pampa Hermosa - turno tarde'),(30,1,1,1,1,1,2,'2026-10-20','MANANA','REGULAR','CERRADA',NULL,NULL,1,'Reparto Chalampampa - turno manana'),(31,2,2,2,2,2,2,'2026-10-20','TARDE','REGULAR','CERRADA',NULL,NULL,1,'Reparto Pampas Centro - turno tarde'),(32,3,1,1,1,1,2,'2026-10-21','MANANA','REGULAR','CERRADA',NULL,NULL,1,'Reparto Yacuraquina - turno manana'),(33,4,2,2,2,2,2,'2026-10-21','TARDE','REGULAR','CERRADA',NULL,NULL,1,'Reparto Pampa Hermosa - turno tarde'),(34,1,2,2,2,2,2,'2026-10-22','MANANA','REGULAR','CERRADA',NULL,NULL,1,'Reparto Chalampampa - turno manana'),(35,2,1,1,1,1,2,'2026-10-22','TARDE','REGULAR','CERRADA',NULL,NULL,1,'Reparto Pampas Centro - turno tarde'),(36,3,2,2,2,2,2,'2026-10-23','MANANA','REGULAR','CERRADA',NULL,NULL,1,'Reparto Yacuraquina - turno manana'),(37,4,1,1,1,1,2,'2026-10-23','TARDE','REGULAR','CERRADA',NULL,NULL,1,'Reparto Pampa Hermosa - turno tarde'),(38,1,1,1,1,1,2,'2026-10-24','MANANA','REGULAR','CERRADA',NULL,NULL,1,'Reparto Chalampampa - turno manana'),(39,2,2,2,2,2,2,'2026-10-24','TARDE','REGULAR','CERRADA',NULL,NULL,1,'Reparto Pampas Centro - turno tarde'),(40,3,1,1,1,1,2,'2026-10-25','MANANA','REGULAR','CERRADA',NULL,NULL,1,'Reparto Yacuraquina - turno manana'),(41,4,2,2,2,2,2,'2026-10-25','TARDE','REGULAR','CERRADA',NULL,NULL,1,'Reparto Pampa Hermosa - turno tarde'),(42,1,2,2,2,2,2,'2026-10-26','MANANA','REGULAR','CERRADA',NULL,NULL,1,'Reparto Chalampampa - turno manana'),(43,2,1,1,1,1,2,'2026-10-26','TARDE','REGULAR','CERRADA',NULL,NULL,1,'Reparto Pampas Centro - turno tarde'),(44,3,2,2,2,2,2,'2026-10-27','MANANA','REGULAR','CERRADA',NULL,NULL,1,'Reparto Yacuraquina - turno manana'),(45,4,1,1,1,1,2,'2026-10-27','TARDE','REGULAR','CERRADA',NULL,NULL,1,'Reparto Pampa Hermosa - turno tarde'),(46,1,1,1,1,1,2,'2026-10-28','MANANA','REGULAR','CERRADA',NULL,NULL,1,'Reparto Chalampampa - turno manana'),(47,2,2,2,2,2,2,'2026-10-28','TARDE','REGULAR','CERRADA',NULL,NULL,1,'Reparto Pampas Centro - turno tarde'),(48,3,1,1,1,1,2,'2026-10-29','MANANA','REGULAR','CERRADA',NULL,NULL,1,'Reparto Yacuraquina - turno manana'),(49,4,2,2,2,2,2,'2026-10-29','TARDE','REGULAR','CERRADA',NULL,NULL,1,'Reparto Pampa Hermosa - turno tarde'),(50,1,2,2,2,2,2,'2026-10-30','MANANA','REGULAR','CERRADA',NULL,NULL,1,'Reparto Chalampampa - turno manana'),(51,2,1,1,1,1,2,'2026-10-30','TARDE','REGULAR','CERRADA',NULL,NULL,1,'Reparto Pampas Centro - turno tarde'),(52,3,2,2,2,2,2,'2026-10-31','MANANA','REGULAR','CERRADA',NULL,NULL,1,'Reparto Yacuraquina - turno manana'),(53,4,1,1,1,1,2,'2026-10-31','TARDE','REGULAR','CERRADA',NULL,NULL,1,'Reparto Pampa Hermosa - turno tarde'),(54,NULL,1,NULL,1,1,2,'2026-11-10','MANANA','REGULAR','EN_EJECUCION',NULL,NULL,1,NULL),(55,4,1,NULL,1,NULL,2,'2026-11-12','MANANA','REGULAR','CANCELADA',NULL,NULL,1,'PRUEBA FASE 2 - cancelar para verificar aviso automatico | Cancelación: Prueba Fase 2: camion en mantenimiento');
/*!40000 ALTER TABLE `programacion` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER trg_programacion_au AFTER UPDATE ON programacion
FOR EACH ROW
BEGIN
  INSERT INTO auditoria (tabla, id_registro, accion, datos_anteriores, datos_nuevos, id_usuario)
  VALUES ('programacion', OLD.id_programacion, 'UPDATE',
    JSON_OBJECT('id_sector', OLD.id_sector, 'id_camion', OLD.id_camion,
                'id_conductor', OLD.id_conductor, 'fecha_programacion', OLD.fecha_programacion,
                'turno', OLD.turno, 'observacion', OLD.observacion),
    JSON_OBJECT('id_sector', NEW.id_sector, 'id_camion', NEW.id_camion,
                'id_conductor', NEW.id_conductor, 'fecha_programacion', NEW.fecha_programacion,
                'turno', NEW.turno, 'observacion', NEW.observacion),
    NULLIF(@usuario_id, 0));
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `programacion_via`
--

DROP TABLE IF EXISTS `programacion_via`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `programacion_via` (
  `id_programacion_via` int(11) NOT NULL AUTO_INCREMENT,
  `id_programacion` int(11) NOT NULL,
  `id_via` int(11) NOT NULL,
  `orden` int(11) NOT NULL DEFAULT 1,
  `hora_programada` time NOT NULL,
  PRIMARY KEY (`id_programacion_via`),
  UNIQUE KEY `uq_prog_via` (`id_programacion`,`id_via`),
  KEY `fk_pv_via` (`id_via`),
  CONSTRAINT `fk_pv_programacion` FOREIGN KEY (`id_programacion`) REFERENCES `programacion` (`id_programacion`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pv_via` FOREIGN KEY (`id_via`) REFERENCES `via` (`id_via`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `programacion_via`
--

LOCK TABLES `programacion_via` WRITE;
/*!40000 ALTER TABLE `programacion_via` DISABLE KEYS */;
INSERT INTO `programacion_via` VALUES (1,54,55,1,'08:00:00'),(2,54,56,2,'09:30:00'),(3,55,56,1,'08:00:00');
/*!40000 ALTER TABLE `programacion_via` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `punto_carga`
--

DROP TABLE IF EXISTS `punto_carga`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `punto_carga` (
  `id_punto_carga` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(80) NOT NULL,
  `estado` enum('DISPONIBLE','SIN_AGUA') NOT NULL DEFAULT 'DISPONIBLE',
  PRIMARY KEY (`id_punto_carga`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `punto_carga`
--

LOCK TABLES `punto_carga` WRITE;
/*!40000 ALTER TABLE `punto_carga` DISABLE KEYS */;
INSERT INTO `punto_carga` VALUES (1,'Punto de carga principal','DISPONIBLE');
/*!40000 ALTER TABLE `punto_carga` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reclamo`
--

DROP TABLE IF EXISTS `reclamo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reclamo` (
  `id_reclamo` int(11) NOT NULL AUTO_INCREMENT,
  `codigo_seguimiento` char(8) DEFAULT NULL,
  `id_via` int(11) NOT NULL,
  `id_tipo` int(11) DEFAULT NULL,
  `id_reclamo_original` int(11) DEFAULT NULL,
  `id_usuario` int(11) DEFAULT NULL,
  `canal` enum('PORTAL','TELEFONO','PRESENCIAL') NOT NULL DEFAULT 'PRESENCIAL',
  `fecha_reclamo` datetime NOT NULL DEFAULT current_timestamp(),
  `descripcion` text NOT NULL,
  `nombre_contacto` varchar(120) DEFAULT NULL,
  `telefono_contacto` varchar(20) DEFAULT NULL,
  `estado` enum('PENDIENTE','EN_PROCESO','ATENDIDO','CERRADO','RECHAZADO','DERIVADO') NOT NULL DEFAULT 'PENDIENTE',
  `fecha_cierre` datetime DEFAULT NULL,
  `solucion` text DEFAULT NULL,
  `accion_realizada` text DEFAULT NULL,
  `responsable_accion` varchar(120) DEFAULT NULL,
  `respuesta_publica` text DEFAULT NULL,
  `area_derivada` varchar(100) DEFAULT NULL,
  `id_viaje_res` int(11) DEFAULT NULL,
  `version` int(11) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_reclamo`),
  UNIQUE KEY `uq_reclamo_codigo` (`codigo_seguimiento`),
  KEY `fk_reclamo_via` (`id_via`),
  KEY `fk_reclamo_usuario` (`id_usuario`),
  KEY `idx_reclamo_estado` (`estado`),
  KEY `idx_reclamo_fecha` (`fecha_reclamo`),
  KEY `fk_reclamo_viaje_res` (`id_viaje_res`),
  KEY `fk_reclamo_tipo` (`id_tipo`),
  KEY `idx_reclamo_original` (`id_reclamo_original`),
  CONSTRAINT `fk_reclamo_original` FOREIGN KEY (`id_reclamo_original`) REFERENCES `reclamo` (`id_reclamo`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_reclamo_tipo` FOREIGN KEY (`id_tipo`) REFERENCES `tipo_reclamo` (`id_tipo`) ON UPDATE CASCADE,
  CONSTRAINT `fk_reclamo_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_reclamo_via` FOREIGN KEY (`id_via`) REFERENCES `via` (`id_via`) ON UPDATE CASCADE,
  CONSTRAINT `fk_reclamo_viaje_res` FOREIGN KEY (`id_viaje_res`) REFERENCES `viaje` (`id_viaje`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reclamo`
--

LOCK TABLES `reclamo` WRITE;
/*!40000 ALTER TABLE `reclamo` DISABLE KEYS */;
INSERT INTO `reclamo` VALUES (1,'XHA53VNY',10,NULL,NULL,3,'PRESENCIAL','2026-10-04 09:00:00','No llego el agua al Jr. Bolognesi',NULL,NULL,'CERRADO','2026-10-05 10:00:00','Se programo viaje adicional',NULL,NULL,NULL,NULL,NULL,1),(2,'UMAMSBXZ',20,NULL,NULL,3,'PRESENCIAL','2026-10-05 11:30:00','Baja presion en Jr. Lima',NULL,NULL,'ATENDIDO','2026-10-06 09:00:00','Se reviso la carga',NULL,NULL,NULL,NULL,NULL,1),(3,'HH56SVSY',40,NULL,NULL,2,'PRESENCIAL','2026-10-06 15:00:00','No llego el agua al sector Yacuraquina',NULL,NULL,'PENDIENTE',NULL,NULL,NULL,NULL,NULL,NULL,NULL,1),(4,'SZ7LL5QJ',1,NULL,NULL,3,'PRESENCIAL','2026-10-07 09:15:00','No llego el agua a Jr. 1ro de Noviembre',NULL,NULL,'CERRADO','2026-10-08 10:00:00','Se programo viaje adicional',NULL,NULL,NULL,NULL,NULL,1),(5,'CP6JG3UJ',5,NULL,NULL,3,'PRESENCIAL','2026-10-08 10:30:00','Baja presion en Jr. Miller',NULL,NULL,'ATENDIDO','2026-10-09 09:00:00','Se reviso la carga del camion',NULL,NULL,NULL,NULL,NULL,1),(6,'VYJ5X24C',10,NULL,NULL,2,'PRESENCIAL','2026-10-09 14:00:00','No llego agua a Av. Arequipa',NULL,NULL,'PENDIENTE',NULL,NULL,NULL,NULL,NULL,NULL,NULL,1),(7,'GMV7FRKY',15,NULL,NULL,3,'PRESENCIAL','2026-10-10 08:45:00','Falta de agua en Av. Atahualpa',NULL,NULL,'CERRADO','2026-10-11 11:00:00','Se atendio en el siguiente turno',NULL,NULL,NULL,NULL,NULL,1),(8,'X9PJ4F7X',20,NULL,NULL,3,'PRESENCIAL','2026-10-11 11:20:00','Agua turbia en Jr. Colon',NULL,NULL,'ATENDIDO','2026-10-12 10:00:00','Se tomo muestra para analisis',NULL,NULL,NULL,NULL,NULL,1),(9,'E5FG3SLS',25,NULL,NULL,2,'PRESENCIAL','2026-10-12 09:00:00','No llego agua a Jr. Jorge Chavez',NULL,NULL,'PENDIENTE',NULL,NULL,NULL,NULL,NULL,NULL,NULL,1),(10,'GQJWSE7C',30,NULL,NULL,3,'PRESENCIAL','2026-10-13 15:30:00','Demora en el reparto en Jr. Pancho Fierro',NULL,NULL,'CERRADO','2026-10-14 09:00:00','Se optimizo la ruta',NULL,NULL,NULL,NULL,NULL,1),(11,'NDGFTFJG',35,NULL,NULL,3,'PRESENCIAL','2026-10-14 10:00:00','No llego agua a Jr. San Sebastian',NULL,NULL,'EN_PROCESO',NULL,NULL,NULL,NULL,NULL,NULL,NULL,1),(12,'QNDK4RJX',40,NULL,NULL,2,'PRESENCIAL','2026-10-15 08:30:00','Baja presion en Av. Canada',NULL,NULL,'PENDIENTE',NULL,NULL,NULL,NULL,NULL,NULL,NULL,1),(13,'Q8TCLR8P',45,NULL,NULL,3,'PRESENCIAL','2026-10-15 16:00:00','No llego agua a Jr. Manco Capac',NULL,NULL,'CERRADO','2026-10-16 09:00:00','Se programo viaje de emergencia',NULL,NULL,NULL,NULL,NULL,1),(14,'8DCLM5WP',2,NULL,NULL,3,'PRESENCIAL','2026-10-16 09:30:00','No llego agua a Jr. Horacio Zeballos',NULL,NULL,'CERRADO','2026-10-17 10:00:00','Se programo viaje adicional',NULL,NULL,NULL,NULL,NULL,1),(15,'6ZC486CR',8,NULL,NULL,3,'PRESENCIAL','2026-10-17 11:00:00','Baja presion en Prol. Grau',NULL,NULL,'ATENDIDO','2026-10-18 09:00:00','Se reviso la carga',NULL,NULL,NULL,NULL,NULL,1),(16,'LPLUQR84',12,NULL,NULL,2,'PRESENCIAL','2026-10-18 08:45:00','No llego agua a Av. Centenario',NULL,NULL,'PENDIENTE',NULL,NULL,NULL,NULL,NULL,NULL,NULL,1),(17,'5EMAZ7XL',18,NULL,NULL,3,'PRESENCIAL','2026-10-19 14:30:00','Agua turbia en Jr. Bolognesi',NULL,NULL,'CERRADO','2026-10-20 10:00:00','Se tomo muestra',NULL,NULL,NULL,NULL,NULL,1),(18,'XW28VVFE',22,NULL,NULL,3,'PRESENCIAL','2026-10-20 09:15:00','No llego agua a Jr. Grau',NULL,NULL,'PENDIENTE',NULL,NULL,NULL,NULL,NULL,NULL,NULL,1),(19,'FSHRYYJM',30,NULL,NULL,2,'PRESENCIAL','2026-10-21 10:00:00','Demora en reparto en Jr. Pancho Fierro',NULL,NULL,'EN_PROCESO',NULL,NULL,NULL,NULL,NULL,NULL,NULL,1),(20,'R5BLDFNB',38,NULL,NULL,3,'PRESENCIAL','2026-10-22 15:00:00','No llego agua a Jr. Tupac Amaru',NULL,NULL,'CERRADO','2026-10-23 09:00:00','Se optimizo la ruta',NULL,NULL,NULL,NULL,NULL,1),(21,'2P9JJ426',42,NULL,NULL,3,'PRESENCIAL','2026-10-23 08:30:00','Baja presion en Av. Canada',NULL,NULL,'PENDIENTE',NULL,NULL,NULL,NULL,NULL,NULL,NULL,1),(22,'KQKDK3UD',48,NULL,NULL,2,'PRESENCIAL','2026-10-24 11:00:00','No llego agua a Jr. Manco Capac',NULL,NULL,'ATENDIDO','2026-10-25 10:00:00','Se programo viaje de emergencia',NULL,NULL,NULL,NULL,NULL,1),(23,'S7FXHH2U',52,NULL,NULL,3,'PRESENCIAL','2026-10-25 16:00:00','No llego agua a Psje. Vega',NULL,NULL,'CERRADO','2026-10-26 09:00:00','Se atendio en siguiente turno',NULL,NULL,NULL,NULL,NULL,1),(26,'MZRZ85KB',55,1,NULL,NULL,'PORTAL','2026-11-10 18:59:50','Prueba de verificacion Fase 2: el camion no llego a la calle el dia de hoy.',NULL,NULL,'CERRADO','2026-11-10 19:03:07','Se verifico el recorrido y se reprogramo la entrega para el dia siguiente.','Se verifico el recorrido y se reprogramo la entrega para el dia siguiente.','Rosa Huamani (Operador)','Se atendio su reclamo: el camion cisterna reprogramo la entrega en su calle. Gracias por informar.',NULL,NULL,3);
/*!40000 ALTER TABLE `reclamo` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER trg_reclamo_au AFTER UPDATE ON reclamo
FOR EACH ROW
BEGIN
  INSERT INTO auditoria (tabla, id_registro, accion, datos_anteriores, datos_nuevos, id_usuario)
  VALUES ('reclamo', OLD.id_reclamo, 'UPDATE',
    JSON_OBJECT('id_via', OLD.id_via, 'estado', OLD.estado, 'solucion', OLD.solucion,
                'fecha_cierre', OLD.fecha_cierre, 'nombre_contacto', OLD.nombre_contacto,
                'telefono_contacto', OLD.telefono_contacto),
    JSON_OBJECT('id_via', NEW.id_via, 'estado', NEW.estado, 'solucion', NEW.solucion,
                'fecha_cierre', NEW.fecha_cierre, 'nombre_contacto', NEW.nombre_contacto,
                'telefono_contacto', NEW.telefono_contacto),
    NULLIF(@usuario_id, 0));
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `reclamo_estado`
--

DROP TABLE IF EXISTS `reclamo_estado`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reclamo_estado` (
  `id_reclamo_estado` int(11) NOT NULL AUTO_INCREMENT,
  `id_reclamo` int(11) NOT NULL,
  `estado` enum('PENDIENTE','EN_PROCESO','ATENDIDO','CERRADO','RECHAZADO','DERIVADO') NOT NULL,
  `fecha_hora` datetime NOT NULL DEFAULT current_timestamp(),
  `id_usuario` int(11) DEFAULT NULL,
  `observacion` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_reclamo_estado`),
  KEY `idx_re_historial` (`id_reclamo`,`fecha_hora`),
  KEY `fk_re_usuario` (`id_usuario`),
  CONSTRAINT `fk_re_reclamo` FOREIGN KEY (`id_reclamo`) REFERENCES `reclamo` (`id_reclamo`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_re_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=43 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reclamo_estado`
--

LOCK TABLES `reclamo_estado` WRITE;
/*!40000 ALTER TABLE `reclamo_estado` DISABLE KEYS */;
INSERT INTO `reclamo_estado` VALUES (1,1,'PENDIENTE','2026-10-04 09:00:00',3,'Estado inicial (migracion Fase 2)'),(2,1,'CERRADO','2026-10-05 10:00:00',3,'Estado actual (migracion Fase 2)'),(3,2,'PENDIENTE','2026-10-05 11:30:00',3,'Estado inicial (migracion Fase 2)'),(4,2,'ATENDIDO','2026-10-06 09:00:00',3,'Estado actual (migracion Fase 2)'),(5,3,'PENDIENTE','2026-10-06 15:00:00',2,'Estado inicial (migracion Fase 2)'),(6,4,'PENDIENTE','2026-10-07 09:15:00',3,'Estado inicial (migracion Fase 2)'),(7,4,'CERRADO','2026-10-08 10:00:00',3,'Estado actual (migracion Fase 2)'),(8,5,'PENDIENTE','2026-10-08 10:30:00',3,'Estado inicial (migracion Fase 2)'),(9,5,'ATENDIDO','2026-10-09 09:00:00',3,'Estado actual (migracion Fase 2)'),(10,6,'PENDIENTE','2026-10-09 14:00:00',2,'Estado inicial (migracion Fase 2)'),(11,7,'PENDIENTE','2026-10-10 08:45:00',3,'Estado inicial (migracion Fase 2)'),(12,7,'CERRADO','2026-10-11 11:00:00',3,'Estado actual (migracion Fase 2)'),(13,8,'PENDIENTE','2026-10-11 11:20:00',3,'Estado inicial (migracion Fase 2)'),(14,8,'ATENDIDO','2026-10-12 10:00:00',3,'Estado actual (migracion Fase 2)'),(15,9,'PENDIENTE','2026-10-12 09:00:00',2,'Estado inicial (migracion Fase 2)'),(16,10,'PENDIENTE','2026-10-13 15:30:00',3,'Estado inicial (migracion Fase 2)'),(17,10,'CERRADO','2026-10-14 09:00:00',3,'Estado actual (migracion Fase 2)'),(18,11,'PENDIENTE','2026-10-14 10:00:00',3,'Estado inicial (migracion Fase 2)'),(19,11,'EN_PROCESO','2026-10-14 10:00:00',3,'Estado actual (migracion Fase 2)'),(20,12,'PENDIENTE','2026-10-15 08:30:00',2,'Estado inicial (migracion Fase 2)'),(21,13,'PENDIENTE','2026-10-15 16:00:00',3,'Estado inicial (migracion Fase 2)'),(22,13,'CERRADO','2026-10-16 09:00:00',3,'Estado actual (migracion Fase 2)'),(23,14,'PENDIENTE','2026-10-16 09:30:00',3,'Estado inicial (migracion Fase 2)'),(24,14,'CERRADO','2026-10-17 10:00:00',3,'Estado actual (migracion Fase 2)'),(25,15,'PENDIENTE','2026-10-17 11:00:00',3,'Estado inicial (migracion Fase 2)'),(26,15,'ATENDIDO','2026-10-18 09:00:00',3,'Estado actual (migracion Fase 2)'),(27,16,'PENDIENTE','2026-10-18 08:45:00',2,'Estado inicial (migracion Fase 2)'),(28,17,'PENDIENTE','2026-10-19 14:30:00',3,'Estado inicial (migracion Fase 2)'),(29,17,'CERRADO','2026-10-20 10:00:00',3,'Estado actual (migracion Fase 2)'),(30,18,'PENDIENTE','2026-10-20 09:15:00',3,'Estado inicial (migracion Fase 2)'),(31,19,'PENDIENTE','2026-10-21 10:00:00',2,'Estado inicial (migracion Fase 2)'),(32,19,'EN_PROCESO','2026-10-21 10:00:00',2,'Estado actual (migracion Fase 2)'),(33,20,'PENDIENTE','2026-10-22 15:00:00',3,'Estado inicial (migracion Fase 2)'),(34,20,'CERRADO','2026-10-23 09:00:00',3,'Estado actual (migracion Fase 2)'),(35,21,'PENDIENTE','2026-10-23 08:30:00',3,'Estado inicial (migracion Fase 2)'),(36,22,'PENDIENTE','2026-10-24 11:00:00',2,'Estado inicial (migracion Fase 2)'),(37,22,'ATENDIDO','2026-10-25 10:00:00',2,'Estado actual (migracion Fase 2)'),(38,23,'PENDIENTE','2026-10-25 16:00:00',3,'Estado inicial (migracion Fase 2)'),(39,23,'CERRADO','2026-10-26 09:00:00',3,'Estado actual (migracion Fase 2)'),(40,26,'PENDIENTE','2026-11-10 18:59:50',NULL,'Registro por portal ciudadano'),(41,26,'EN_PROCESO','2026-11-10 19:01:56',2,''),(42,26,'CERRADO','2026-11-10 19:03:07',2,'Se atendio su reclamo: el camion cisterna reprogramo la entrega en su calle. Gracias por informar.');
/*!40000 ALTER TABLE `reclamo_estado` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `registro_limpieza`
--

DROP TABLE IF EXISTS `registro_limpieza`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `registro_limpieza` (
  `id_limpieza` int(11) NOT NULL AUTO_INCREMENT,
  `id_camion` int(11) NOT NULL,
  `fecha` date NOT NULL,
  `tipo` enum('INTERNA','EXTERNA','DESINFECCION') NOT NULL DEFAULT 'INTERNA',
  `responsable` varchar(100) NOT NULL,
  `observacion` varchar(255) DEFAULT NULL,
  `registrado_por` int(11) DEFAULT NULL,
  `fecha_registro` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_limpieza`),
  KEY `idx_limpieza_camion` (`id_camion`,`fecha`),
  KEY `fk_limpieza_usuario` (`registrado_por`),
  CONSTRAINT `fk_limpieza_camion` FOREIGN KEY (`id_camion`) REFERENCES `camion` (`id_camion`),
  CONSTRAINT `fk_limpieza_usuario` FOREIGN KEY (`registrado_por`) REFERENCES `usuario` (`id_usuario`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `registro_limpieza`
--

LOCK TABLES `registro_limpieza` WRITE;
/*!40000 ALTER TABLE `registro_limpieza` DISABLE KEYS */;
/*!40000 ALTER TABLE `registro_limpieza` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rol`
--

DROP TABLE IF EXISTS `rol`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `rol` (
  `id_rol` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_rol` varchar(50) NOT NULL,
  `descripcion` varchar(150) DEFAULT NULL,
  `estado` enum('ACTIVO','INACTIVO') NOT NULL DEFAULT 'ACTIVO',
  PRIMARY KEY (`id_rol`),
  UNIQUE KEY `nombre_rol` (`nombre_rol`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rol`
--

LOCK TABLES `rol` WRITE;
/*!40000 ALTER TABLE `rol` DISABLE KEYS */;
INSERT INTO `rol` VALUES (1,'Administrador','Administrador del sistema SIGRA','ACTIVO'),(2,'Operador','Operador de la Unidad de Agua (registra programacion y viajes)','ACTIVO'),(3,'Consulta','Solo consulta de reportes e indicadores','ACTIVO'),(4,'Campo','Cuadrilla de cisterna: registro de carga y atencion en campo','ACTIVO');
/*!40000 ALTER TABLE `rol` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sector`
--

DROP TABLE IF EXISTS `sector`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sector` (
  `id_sector` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_sector` varchar(50) NOT NULL,
  `descripcion` varchar(150) DEFAULT NULL,
  `estado` enum('ACTIVO','INACTIVO') NOT NULL DEFAULT 'ACTIVO',
  PRIMARY KEY (`id_sector`),
  UNIQUE KEY `nombre_sector` (`nombre_sector`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sector`
--

LOCK TABLES `sector` WRITE;
/*!40000 ALTER TABLE `sector` DISABLE KEYS */;
INSERT INTO `sector` VALUES (1,'CHALAMPAMPA','Sector Chalampampa - casco urbano de Pampas','ACTIVO'),(2,'PAMPAS CENTRO','Sector Pampas Centro - casco urbano de Pampas','ACTIVO'),(3,'YACURAQUINA','Sector Yacuraquina - casco urbano de Pampas','ACTIVO'),(4,'PAMPA HERMOSA','Sector Pampa Hermosa - casco urbano de Pampas','ACTIVO');
/*!40000 ALTER TABLE `sector` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tipo_reclamo`
--

DROP TABLE IF EXISTS `tipo_reclamo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tipo_reclamo` (
  `id_tipo` int(11) NOT NULL AUTO_INCREMENT,
  `codigo` varchar(30) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_tipo`),
  UNIQUE KEY `uq_tipo_codigo` (`codigo`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tipo_reclamo`
--

LOCK TABLES `tipo_reclamo` WRITE;
/*!40000 ALTER TABLE `tipo_reclamo` DISABLE KEYS */;
INSERT INTO `tipo_reclamo` VALUES (1,'NO_LLEGO','El agua no llegó a la vía',1),(2,'POCA_AGUA','Poca agua o baja presión',1),(3,'HORARIO_INCUMPLIDO','Horario de reparto incumplido',1),(4,'TRATO_PERSONAL','Trato inadecuado del personal',1),(5,'OTRO_REPARTO','Otro problema con el reparto',1),(6,'FUERA_DE_REPARTO','Problema fuera del reparto (otra área)',1),(7,'OTRO','Otro',1);
/*!40000 ALTER TABLE `tipo_reclamo` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `usuario`
--

DROP TABLE IF EXISTS `usuario`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `usuario` (
  `id_usuario` int(11) NOT NULL AUTO_INCREMENT,
  `id_rol` int(11) NOT NULL,
  `username` varchar(30) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `nombres` varchar(80) NOT NULL,
  `apellidos` varchar(80) NOT NULL,
  `id_personal` int(11) DEFAULT NULL,
  `estado` enum('ACTIVO','INACTIVO') NOT NULL DEFAULT 'ACTIVO',
  `sesion_token` varchar(64) DEFAULT NULL,
  `ultimo_acceso` datetime DEFAULT NULL,
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `username` (`username`),
  KEY `fk_usuario_rol` (`id_rol`),
  KEY `fk_usuario_personal` (`id_personal`),
  CONSTRAINT `fk_usuario_personal` FOREIGN KEY (`id_personal`) REFERENCES `personal_campo` (`id_personal`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_usuario_rol` FOREIGN KEY (`id_rol`) REFERENCES `rol` (`id_rol`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `usuario`
--

LOCK TABLES `usuario` WRITE;
/*!40000 ALTER TABLE `usuario` DISABLE KEYS */;
INSERT INTO `usuario` VALUES (1,1,'admin','$2y$10$2Nn25JI670uKPmtfucOk8ucdyqldGcW8M3HxfD542lnAAoTBnQ2W6','Erick','Salazar',NULL,'ACTIVO','6931483196635161bacd0ea567480de199a487ab13a9c58c4c519a462b137697','2026-11-11 21:32:09'),(2,2,'operador1','$2y$10$IvokEVDyNS0nytxhLxCzBOeLvvbi0XueXIANHiGAzg1zKPIUMVgOq','Rosa','Huamani Quispe',NULL,'ACTIVO','a3f4ab7c85be3c01e6b96e1bbb12fab0073c00ca02b6835982144fbad339410a','2026-11-10 20:21:04'),(3,3,'consulta1','$2y$10$XcGGeztM7dEb/DzBJ26gcOvY/0LsdeYXnFnphnebboJH8LZ8tRrK2','Julio Cesar','Ccencho Ramos',NULL,'ACTIVO','38298238a30a475be164a8909da24059bc2d97371bd1d3bd2d485662fb49f1d4','2026-11-10 20:21:05'),(4,4,'campo1','$2y$10$rYrmZwu/DsICFgvzCOcoX.HxFgDdarLSBPpk6yPHPmDP0hOw8CsNm','Teodoro','Quispe Huamani',1,'ACTIVO','9d8a20bac5d330f8e3ce26e2c386e76a50c20ac385cb4daad118971cd67031f9','2026-11-11 15:36:31'),(5,4,'campo2','$2y$10$rYrmZwu/DsICFgvzCOcoX.HxFgDdarLSBPpk6yPHPmDP0hOw8CsNm','Edwin','Ramirez Soto',2,'ACTIVO',NULL,NULL);
/*!40000 ALTER TABLE `usuario` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Temporary table structure for view `v_kpi_camion`
--

DROP TABLE IF EXISTS `v_kpi_camion`;
/*!50001 DROP VIEW IF EXISTS `v_kpi_camion`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `v_kpi_camion` AS SELECT
 1 AS `id_camion`,
  1 AS `placa`,
  1 AS `capacidad_litros`,
  1 AS `total_viajes`,
  1 AS `viajes_atendidos`,
  1 AS `pct_atendidos` */;
SET character_set_client = @saved_cs_client;

--
-- Temporary table structure for view `v_kpi_sector`
--

DROP TABLE IF EXISTS `v_kpi_sector`;
/*!50001 DROP VIEW IF EXISTS `v_kpi_sector`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `v_kpi_sector` AS SELECT
 1 AS `id_sector`,
  1 AS `nombre_sector`,
  1 AS `total_programaciones`,
  1 AS `total_viajes`,
  1 AS `viajes_atendidos`,
  1 AS `pct_viajes_atendidos`,
  1 AS `tiempo_promedio_min`,
  1 AS `volumen_total_litros` */;
SET character_set_client = @saved_cs_client;

--
-- Temporary table structure for view `v_reclamos_detalle`
--

DROP TABLE IF EXISTS `v_reclamos_detalle`;
/*!50001 DROP VIEW IF EXISTS `v_reclamos_detalle`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `v_reclamos_detalle` AS SELECT
 1 AS `id_reclamo`,
  1 AS `fecha_reclamo`,
  1 AS `descripcion`,
  1 AS `estado`,
  1 AS `fecha_cierre`,
  1 AS `solucion`,
  1 AS `nombre_contacto`,
  1 AS `telefono_contacto`,
  1 AS `id_via`,
  1 AS `tipo_via`,
  1 AS `nombre_via`,
  1 AS `id_sector`,
  1 AS `nombre_sector`,
  1 AS `id_usuario`,
  1 AS `usuario_nombres`,
  1 AS `usuario_apellidos` */;
SET character_set_client = @saved_cs_client;

--
-- Temporary table structure for view `v_reclamos_por_estado`
--

DROP TABLE IF EXISTS `v_reclamos_por_estado`;
/*!50001 DROP VIEW IF EXISTS `v_reclamos_por_estado`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `v_reclamos_por_estado` AS SELECT
 1 AS `estado`,
  1 AS `total` */;
SET character_set_client = @saved_cs_client;

--
-- Temporary table structure for view `v_reparto_completo`
--

DROP TABLE IF EXISTS `v_reparto_completo`;
/*!50001 DROP VIEW IF EXISTS `v_reparto_completo`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `v_reparto_completo` AS SELECT
 1 AS `id_viaje`,
  1 AS `hora_salida`,
  1 AS `hora_llegada`,
  1 AS `atendido`,
  1 AS `volumen_entregado`,
  1 AS `obs_viaje`,
  1 AS `id_programacion`,
  1 AS `fecha_programacion`,
  1 AS `turno`,
  1 AS `obs_programacion`,
  1 AS `id_sector`,
  1 AS `nombre_sector`,
  1 AS `id_camion`,
  1 AS `placa`,
  1 AS `capacidad_litros`,
  1 AS `id_conductor`,
  1 AS `conductor_nombres`,
  1 AS `conductor_apellidos`,
  1 AS `id_usuario`,
  1 AS `usuario_nombres`,
  1 AS `usuario_apellidos`,
  1 AS `nombre_rol`,
  1 AS `tiempo_atencion_min` */;
SET character_set_client = @saved_cs_client;

--
-- Temporary table structure for view `v_tiempo_atencion_sector`
--

DROP TABLE IF EXISTS `v_tiempo_atencion_sector`;
/*!50001 DROP VIEW IF EXISTS `v_tiempo_atencion_sector`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `v_tiempo_atencion_sector` AS SELECT
 1 AS `nombre_sector`,
  1 AS `tiempo_promedio_min` */;
SET character_set_client = @saved_cs_client;

--
-- Temporary table structure for view `v_viajes_por_camion`
--

DROP TABLE IF EXISTS `v_viajes_por_camion`;
/*!50001 DROP VIEW IF EXISTS `v_viajes_por_camion`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `v_viajes_por_camion` AS SELECT
 1 AS `placa`,
  1 AS `total_viajes`,
  1 AS `viajes_atendidos` */;
SET character_set_client = @saved_cs_client;

--
-- Temporary table structure for view `v_viajes_por_sector`
--

DROP TABLE IF EXISTS `v_viajes_por_sector`;
/*!50001 DROP VIEW IF EXISTS `v_viajes_por_sector`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `v_viajes_por_sector` AS SELECT
 1 AS `nombre_sector`,
  1 AS `total_viajes`,
  1 AS `viajes_atendidos`,
  1 AS `pct_atendidos` */;
SET character_set_client = @saved_cs_client;

--
-- Table structure for table `via`
--

DROP TABLE IF EXISTS `via`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `via` (
  `id_via` int(11) NOT NULL AUTO_INCREMENT,
  `id_sector` int(11) NOT NULL,
  `tipo_via` enum('CALLE','AVENIDA','JIRON','PASAJE','PROLONGACION','OTRO') NOT NULL,
  `nombre_via` varchar(100) NOT NULL,
  `estado` enum('ACTIVO','INACTIVO') NOT NULL DEFAULT 'ACTIVO',
  `geometria` longtext DEFAULT NULL,
  `prioridad` enum('ALTA','NORMAL') NOT NULL DEFAULT 'NORMAL',
  `tipo_punto_critico` varchar(60) DEFAULT NULL,
  `viviendas_aprox` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_via`),
  UNIQUE KEY `uq_via_sector_nombre` (`id_sector`,`nombre_via`),
  KEY `idx_via_sector` (`id_sector`),
  KEY `idx_via_nombre` (`nombre_via`),
  CONSTRAINT `fk_via_sector` FOREIGN KEY (`id_sector`) REFERENCES `sector` (`id_sector`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=57 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `via`
--

LOCK TABLES `via` WRITE;
/*!40000 ALTER TABLE `via` DISABLE KEYS */;
INSERT INTO `via` VALUES (1,1,'JIRON','Jr. 1ro de Noviembre','ACTIVO',NULL,'NORMAL',NULL,NULL),(2,1,'JIRON','Jr. Horacio Zeballos','ACTIVO',NULL,'NORMAL',NULL,NULL),(3,1,'JIRON','Jr. Heroes del Condor','ACTIVO',NULL,'NORMAL',NULL,NULL),(4,1,'JIRON','Jr. J.C. Mariategui','ACTIVO',NULL,'NORMAL',NULL,NULL),(5,1,'JIRON','Jr. Miller - Jr. Zavala','ACTIVO',NULL,'NORMAL',NULL,NULL),(6,1,'JIRON','Jr. Moore','ACTIVO',NULL,'NORMAL',NULL,NULL),(7,1,'PROLONGACION','Prol. Bolognesi','ACTIVO',NULL,'NORMAL',NULL,NULL),(8,1,'PROLONGACION','Prol. Grau','ACTIVO',NULL,'NORMAL',NULL,NULL),(9,1,'OTRO','Via de Evitamiento','ACTIVO',NULL,'NORMAL',NULL,NULL),(10,2,'AVENIDA','Av. Arequipa','ACTIVO',NULL,'NORMAL',NULL,NULL),(11,2,'AVENIDA','Av. Atahualpa','ACTIVO',NULL,'NORMAL',NULL,NULL),(12,2,'AVENIDA','Av. Centenario','ACTIVO',NULL,'NORMAL',NULL,NULL),(13,2,'AVENIDA','Av. Progreso','ACTIVO',NULL,'NORMAL',NULL,NULL),(14,2,'AVENIDA','Av. Tupac Amaru','ACTIVO',NULL,'NORMAL',NULL,NULL),(15,2,'OTRO','Escalinatas al mirador Cerro San Cristobal','ACTIVO',NULL,'NORMAL',NULL,NULL),(16,2,'JIRON','Jr. Alfonso Ugarte','ACTIVO',NULL,'NORMAL',NULL,NULL),(17,2,'JIRON','Jr. Atahualpa','ACTIVO',NULL,'NORMAL',NULL,NULL),(18,2,'JIRON','Jr. Bolognesi','ACTIVO',NULL,'NORMAL',NULL,NULL),(19,2,'JIRON','Jr. Carreno','ACTIVO',NULL,'NORMAL',NULL,NULL),(20,2,'JIRON','Jr. Colon','ACTIVO',NULL,'NORMAL',NULL,NULL),(21,2,'JIRON','Jr. Cordova','ACTIVO',NULL,'NORMAL',NULL,NULL),(22,2,'JIRON','Jr. El Sol','ACTIVO',NULL,'NORMAL',NULL,NULL),(23,2,'JIRON','Jr. Grau','ACTIVO',NULL,'NORMAL',NULL,NULL),(24,2,'JIRON','Jr. Jorge Chavez','ACTIVO',NULL,'NORMAL',NULL,NULL),(25,2,'JIRON','Jr. Jose Olaya','ACTIVO',NULL,'NORMAL',NULL,NULL),(26,2,'JIRON','Jr. La Mar','ACTIVO',NULL,'NORMAL',NULL,NULL),(27,2,'JIRON','Jr. Lima','ACTIVO',NULL,'NORMAL',NULL,NULL),(28,2,'JIRON','Jr. Mariano Ignacio Prado','ACTIVO',NULL,'NORMAL',NULL,NULL),(29,2,'JIRON','Jr. Mariscal Caceres','ACTIVO',NULL,'NORMAL',NULL,NULL),(30,2,'JIRON','Jr. Necochea','ACTIVO',NULL,'NORMAL',NULL,NULL),(31,2,'JIRON','Jr. Pancho Fierro','ACTIVO',NULL,'NORMAL',NULL,NULL),(32,2,'JIRON','Jr. Republica de Espana','ACTIVO',NULL,'NORMAL',NULL,NULL),(33,2,'JIRON','Jr. San Cristobal','ACTIVO',NULL,'NORMAL',NULL,NULL),(34,2,'JIRON','Jr. San Martin','ACTIVO',NULL,'NORMAL',NULL,NULL),(35,2,'JIRON','Jr. San Sebastian','ACTIVO',NULL,'NORMAL',NULL,NULL),(36,2,'JIRON','Jr. Santos Chocano','ACTIVO',NULL,'NORMAL',NULL,NULL),(37,2,'JIRON','Jr. Sergio Quijada Jara','ACTIVO',NULL,'NORMAL',NULL,NULL),(38,2,'JIRON','Jr. Sucre','ACTIVO',NULL,'NORMAL',NULL,NULL),(39,2,'JIRON','Jr. Tupac Amaru','ACTIVO',NULL,'NORMAL',NULL,NULL),(40,2,'AVENIDA','Av. Alameda de los Heroes','ACTIVO',NULL,'NORMAL',NULL,NULL),(41,2,'AVENIDA','Av. San Cristobal','ACTIVO',NULL,'NORMAL',NULL,NULL),(42,2,'PASAJE','Psje. Landeo','ACTIVO',NULL,'NORMAL',NULL,NULL),(43,3,'AVENIDA','Av. Canada','ACTIVO',NULL,'NORMAL',NULL,NULL),(44,3,'JIRON','Jr. Bolivar','ACTIVO',NULL,'NORMAL',NULL,NULL),(45,3,'JIRON','Jr. Manco Capac','ACTIVO',NULL,'NORMAL',NULL,NULL),(46,3,'JIRON','Jr. Manuela Abad','ACTIVO',NULL,'NORMAL',NULL,NULL),(47,3,'JIRON','Jr. Maria Parado de Bellido','ACTIVO',NULL,'NORMAL',NULL,NULL),(48,3,'JIRON','Jr. Republica de Canada','ACTIVO',NULL,'NORMAL',NULL,NULL),(49,3,'PROLONGACION','Prol. Manco Capac','ACTIVO',NULL,'NORMAL',NULL,NULL),(50,3,'PASAJE','Psje. Santa Rosa','ACTIVO',NULL,'NORMAL',NULL,NULL),(51,3,'PASAJE','Psje. Vega','ACTIVO',NULL,'NORMAL',NULL,NULL),(52,3,'OTRO','Via Malecon','ACTIVO',NULL,'NORMAL',NULL,NULL),(53,4,'AVENIDA','Av. Malvinas','ACTIVO',NULL,'NORMAL',NULL,NULL),(54,4,'AVENIDA','Av. Santiago Antunez de Mayolo','ACTIVO',NULL,'NORMAL',NULL,NULL),(55,4,'JIRON','Jr. 9 de Diciembre','ACTIVO',NULL,'NORMAL',NULL,NULL),(56,4,'JIRON','Jr. Las Malvinas','ACTIVO',NULL,'NORMAL',NULL,NULL);
/*!40000 ALTER TABLE `via` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `via_alias`
--

DROP TABLE IF EXISTS `via_alias`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `via_alias` (
  `id_alias` int(11) NOT NULL AUTO_INCREMENT,
  `id_via` int(11) NOT NULL,
  `alias` varchar(100) NOT NULL,
  PRIMARY KEY (`id_alias`),
  UNIQUE KEY `uq_via_alias` (`alias`),
  KEY `idx_via_alias_via` (`id_via`),
  CONSTRAINT `fk_via_alias_via` FOREIGN KEY (`id_via`) REFERENCES `via` (`id_via`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `via_alias`
--

LOCK TABLES `via_alias` WRITE;
/*!40000 ALTER TABLE `via_alias` DISABLE KEYS */;
/*!40000 ALTER TABLE `via_alias` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `viaje`
--

DROP TABLE IF EXISTS `viaje`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `viaje` (
  `id_viaje` int(11) NOT NULL AUTO_INCREMENT,
  `id_programacion` int(11) NOT NULL,
  `id_punto_carga` int(11) DEFAULT NULL,
  `id_sector` int(11) DEFAULT NULL,
  `hora_salida` datetime DEFAULT NULL,
  `hora_llegada` datetime DEFAULT NULL,
  `hora_carga` datetime DEFAULT NULL,
  `volumen_cargado` decimal(10,2) DEFAULT NULL,
  `hora_cierre` datetime DEFAULT NULL,
  `estado` enum('EN_CURSO','CERRADO') NOT NULL DEFAULT 'EN_CURSO',
  `registrado_por` int(11) DEFAULT NULL,
  `volumen_entregado` decimal(10,2) DEFAULT NULL,
  `atendido` tinyint(1) NOT NULL DEFAULT 0,
  `observacion` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_viaje`),
  KEY `fk_viaje_prog` (`id_programacion`),
  KEY `idx_viaje_sector` (`id_sector`),
  KEY `idx_viaje_estado` (`estado`),
  KEY `fk_viaje_punto` (`id_punto_carga`),
  KEY `fk_viaje_registrador` (`registrado_por`),
  CONSTRAINT `fk_viaje_prog` FOREIGN KEY (`id_programacion`) REFERENCES `programacion` (`id_programacion`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_viaje_punto` FOREIGN KEY (`id_punto_carga`) REFERENCES `punto_carga` (`id_punto_carga`) ON UPDATE CASCADE,
  CONSTRAINT `fk_viaje_registrador` FOREIGN KEY (`registrado_por`) REFERENCES `usuario` (`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_viaje_sector` FOREIGN KEY (`id_sector`) REFERENCES `sector` (`id_sector`) ON UPDATE CASCADE,
  CONSTRAINT `chk_viaje_volumen` CHECK (`volumen_entregado` is null or `volumen_entregado` >= 0),
  CONSTRAINT `chk_viaje_horas` CHECK (`hora_llegada` is null or `hora_salida` is null or `hora_llegada` >= `hora_salida`)
) ENGINE=InnoDB AUTO_INCREMENT=56 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `viaje`
--

LOCK TABLES `viaje` WRITE;
/*!40000 ALTER TABLE `viaje` DISABLE KEYS */;
INSERT INTO `viaje` VALUES (1,1,1,2,'2026-10-05 08:15:00','2026-10-05 11:30:00','2026-10-05 08:15:00',8500.00,'2026-10-05 11:30:00','CERRADO',2,8500.00,1,'Atendido completo'),(2,2,1,1,'2026-10-05 14:00:00','2026-10-05 17:20:00','2026-10-05 14:00:00',9200.00,'2026-10-05 17:20:00','CERRADO',2,9200.00,1,'Atendido completo'),(3,3,1,3,'2026-10-06 08:30:00','2026-10-06 12:00:00','2026-10-06 08:30:00',7800.00,'2026-10-06 12:00:00','CERRADO',2,7800.00,1,'Atendido completo'),(4,4,1,4,'2026-10-06 14:10:00','2026-10-06 16:45:00','2026-10-06 14:10:00',0.00,'2026-10-06 16:45:00','CERRADO',2,0.00,0,'Pendiente de atencion'),(5,5,1,2,'2026-10-07 08:20:00',NULL,'2026-10-07 08:20:00',0.00,NULL,'CERRADO',2,0.00,0,'En proceso'),(6,6,1,1,'2026-10-08 08:10:00','2026-10-08 11:25:00','2026-10-08 08:10:00',9100.00,'2026-10-08 11:25:00','CERRADO',2,9100.00,1,'Atendido completo'),(7,7,1,2,'2026-10-08 14:05:00','2026-10-08 17:30:00','2026-10-08 14:05:00',8700.00,'2026-10-08 17:30:00','CERRADO',2,8700.00,1,'Atendido completo'),(8,8,1,3,'2026-10-09 08:20:00','2026-10-09 11:50:00','2026-10-09 08:20:00',7900.00,'2026-10-09 11:50:00','CERRADO',2,7900.00,1,'Atendido completo'),(9,9,1,4,'2026-10-09 14:15:00','2026-10-09 16:40:00','2026-10-09 14:15:00',0.00,'2026-10-09 16:40:00','CERRADO',2,0.00,0,'Pendiente de atencion'),(10,10,1,1,'2026-10-10 08:05:00','2026-10-10 11:15:00','2026-10-10 08:05:00',9300.00,'2026-10-10 11:15:00','CERRADO',2,9300.00,1,'Atendido completo'),(11,11,1,2,'2026-10-10 14:20:00','2026-10-10 17:45:00','2026-10-10 14:20:00',8600.00,'2026-10-10 17:45:00','CERRADO',2,8600.00,1,'Atendido completo'),(12,12,1,3,'2026-10-11 08:30:00','2026-10-11 12:10:00','2026-10-11 08:30:00',8100.00,'2026-10-11 12:10:00','CERRADO',2,8100.00,1,'Atendido completo'),(13,13,1,4,'2026-10-11 14:00:00','2026-10-11 16:30:00','2026-10-11 14:00:00',7500.00,'2026-10-11 16:30:00','CERRADO',2,7500.00,1,'Atendido completo'),(14,14,1,1,'2026-10-12 08:15:00','2026-10-12 11:20:00','2026-10-12 08:15:00',9000.00,'2026-10-12 11:20:00','CERRADO',2,9000.00,1,'Atendido completo'),(15,15,1,2,'2026-10-12 14:10:00','2026-10-12 17:35:00','2026-10-12 14:10:00',0.00,'2026-10-12 17:35:00','CERRADO',2,0.00,0,'Pendiente de atencion'),(16,16,1,3,'2026-10-13 08:25:00','2026-10-13 11:55:00','2026-10-13 08:25:00',8200.00,'2026-10-13 11:55:00','CERRADO',2,8200.00,1,'Atendido completo'),(17,17,1,4,'2026-10-13 14:05:00','2026-10-13 16:50:00','2026-10-13 14:05:00',7700.00,'2026-10-13 16:50:00','CERRADO',2,7700.00,1,'Atendido completo'),(18,18,1,1,'2026-10-14 08:20:00','2026-10-14 11:30:00','2026-10-14 08:20:00',8900.00,'2026-10-14 11:30:00','CERRADO',2,8900.00,1,'Atendido completo'),(19,19,1,2,'2026-10-14 14:15:00','2026-10-14 17:40:00','2026-10-14 14:15:00',8400.00,'2026-10-14 17:40:00','CERRADO',2,8400.00,1,'Atendido completo'),(20,20,1,3,'2026-10-15 08:10:00','2026-10-15 11:45:00','2026-10-15 08:10:00',8000.00,'2026-10-15 11:45:00','CERRADO',2,8000.00,1,'Atendido completo'),(21,21,1,4,'2026-10-15 14:20:00',NULL,'2026-10-15 14:20:00',0.00,NULL,'CERRADO',2,0.00,0,'En proceso'),(22,22,1,1,'2026-10-16 08:15:00','2026-10-16 11:30:00','2026-10-16 08:15:00',9100.00,'2026-10-16 11:30:00','CERRADO',2,9100.00,1,'Atendido completo'),(23,23,1,2,'2026-10-16 14:10:00','2026-10-16 17:35:00','2026-10-16 14:10:00',8500.00,'2026-10-16 17:35:00','CERRADO',2,8500.00,1,'Atendido completo'),(24,24,1,3,'2026-10-17 08:20:00','2026-10-17 11:50:00','2026-10-17 08:20:00',7900.00,'2026-10-17 11:50:00','CERRADO',2,7900.00,1,'Atendido completo'),(25,25,1,4,'2026-10-17 14:15:00','2026-10-17 16:40:00','2026-10-17 14:15:00',0.00,'2026-10-17 16:40:00','CERRADO',2,0.00,0,'Pendiente de atencion'),(26,26,1,1,'2026-10-18 08:05:00','2026-10-18 11:15:00','2026-10-18 08:05:00',9300.00,'2026-10-18 11:15:00','CERRADO',2,9300.00,1,'Atendido completo'),(27,27,1,2,'2026-10-18 14:20:00','2026-10-18 17:45:00','2026-10-18 14:20:00',8600.00,'2026-10-18 17:45:00','CERRADO',2,8600.00,1,'Atendido completo'),(28,28,1,3,'2026-10-19 08:30:00','2026-10-19 12:10:00','2026-10-19 08:30:00',8100.00,'2026-10-19 12:10:00','CERRADO',2,8100.00,1,'Atendido completo'),(29,29,1,4,'2026-10-19 14:00:00','2026-10-19 16:30:00','2026-10-19 14:00:00',7500.00,'2026-10-19 16:30:00','CERRADO',2,7500.00,1,'Atendido completo'),(30,30,1,1,'2026-10-20 08:15:00','2026-10-20 11:20:00','2026-10-20 08:15:00',9000.00,'2026-10-20 11:20:00','CERRADO',2,9000.00,1,'Atendido completo'),(31,31,1,2,'2026-10-20 14:10:00','2026-10-20 17:35:00','2026-10-20 14:10:00',0.00,'2026-10-20 17:35:00','CERRADO',2,0.00,0,'Pendiente de atencion'),(32,32,1,3,'2026-10-21 08:25:00','2026-10-21 11:55:00','2026-10-21 08:25:00',8200.00,'2026-10-21 11:55:00','CERRADO',2,8200.00,1,'Atendido completo'),(33,33,1,4,'2026-10-21 14:05:00','2026-10-21 16:50:00','2026-10-21 14:05:00',7700.00,'2026-10-21 16:50:00','CERRADO',2,7700.00,1,'Atendido completo'),(34,34,1,1,'2026-10-22 08:20:00','2026-10-22 11:30:00','2026-10-22 08:20:00',8900.00,'2026-10-22 11:30:00','CERRADO',2,8900.00,1,'Atendido completo'),(35,35,1,2,'2026-10-22 14:15:00','2026-10-22 17:40:00','2026-10-22 14:15:00',8400.00,'2026-10-22 17:40:00','CERRADO',2,8400.00,1,'Atendido completo'),(36,36,1,3,'2026-10-23 08:10:00','2026-10-23 11:45:00','2026-10-23 08:10:00',8000.00,'2026-10-23 11:45:00','CERRADO',2,8000.00,1,'Atendido completo'),(37,37,1,4,'2026-10-23 14:20:00',NULL,'2026-10-23 14:20:00',0.00,NULL,'CERRADO',2,0.00,0,'En proceso'),(38,38,1,1,'2026-10-24 08:12:00','2026-10-24 11:28:00','2026-10-24 08:12:00',9200.00,'2026-10-24 11:28:00','CERRADO',2,9200.00,1,'Atendido completo'),(39,39,1,2,'2026-10-24 14:08:00','2026-10-24 17:32:00','2026-10-24 14:08:00',8700.00,'2026-10-24 17:32:00','CERRADO',2,8700.00,1,'Atendido completo'),(40,40,1,3,'2026-10-25 08:18:00','2026-10-25 11:48:00','2026-10-25 08:18:00',8100.00,'2026-10-25 11:48:00','CERRADO',2,8100.00,1,'Atendido completo'),(41,41,1,4,'2026-10-25 14:12:00','2026-10-25 16:42:00','2026-10-25 14:12:00',7600.00,'2026-10-25 16:42:00','CERRADO',2,7600.00,1,'Atendido completo'),(42,42,1,1,'2026-10-26 08:08:00','2026-10-26 11:18:00','2026-10-26 08:08:00',9400.00,'2026-10-26 11:18:00','CERRADO',2,9400.00,1,'Atendido completo'),(43,43,1,2,'2026-10-26 14:18:00','2026-10-26 17:42:00','2026-10-26 14:18:00',8800.00,'2026-10-26 17:42:00','CERRADO',2,8800.00,1,'Atendido completo'),(44,44,1,3,'2026-10-27 08:22:00','2026-10-27 11:52:00','2026-10-27 08:22:00',8300.00,'2026-10-27 11:52:00','CERRADO',2,8300.00,1,'Atendido completo'),(45,45,1,4,'2026-10-27 14:08:00','2026-10-27 16:52:00','2026-10-27 14:08:00',7800.00,'2026-10-27 16:52:00','CERRADO',2,7800.00,1,'Atendido completo'),(46,46,1,1,'2026-10-28 08:14:00','2026-10-28 11:26:00','2026-10-28 08:14:00',9100.00,'2026-10-28 11:26:00','CERRADO',2,9100.00,1,'Atendido completo'),(47,47,1,2,'2026-10-28 14:12:00','2026-10-28 17:38:00','2026-10-28 14:12:00',8600.00,'2026-10-28 17:38:00','CERRADO',2,8600.00,1,'Atendido completo'),(48,48,1,3,'2026-10-29 08:16:00','2026-10-29 11:46:00','2026-10-29 08:16:00',8200.00,'2026-10-29 11:46:00','CERRADO',2,8200.00,1,'Atendido completo'),(49,49,1,4,'2026-10-29 14:14:00','2026-10-29 16:44:00','2026-10-29 14:14:00',7700.00,'2026-10-29 16:44:00','CERRADO',2,7700.00,1,'Atendido completo'),(50,50,1,1,'2026-10-30 08:10:00','2026-10-30 11:24:00','2026-10-30 08:10:00',9300.00,'2026-10-30 11:24:00','CERRADO',2,9300.00,1,'Atendido completo'),(51,51,1,2,'2026-10-30 14:16:00','2026-10-30 17:40:00','2026-10-30 14:16:00',8900.00,'2026-10-30 17:40:00','CERRADO',2,8900.00,1,'Atendido completo'),(52,52,1,3,'2026-10-31 08:12:00','2026-10-31 11:42:00','2026-10-31 08:12:00',8400.00,'2026-10-31 11:42:00','CERRADO',2,8400.00,1,'Atendido completo'),(53,53,1,4,'2026-10-31 14:18:00',NULL,'2026-10-31 14:18:00',0.00,NULL,'CERRADO',2,0.00,0,'En proceso'),(54,54,1,NULL,NULL,'2026-11-10 18:21:40','2026-11-10 18:19:56',8000.00,'2026-11-10 18:21:40','CERRADO',2,2000.00,0,NULL),(55,54,1,NULL,NULL,NULL,'2026-11-10 18:21:40',6000.00,NULL,'EN_CURSO',2,6000.00,0,NULL);
/*!40000 ALTER TABLE `viaje` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER trg_viaje_au AFTER UPDATE ON viaje
FOR EACH ROW
BEGIN
  INSERT INTO auditoria (tabla, id_registro, accion, datos_anteriores, datos_nuevos, id_usuario)
  VALUES ('viaje', OLD.id_viaje, 'UPDATE',
    JSON_OBJECT('id_programacion', OLD.id_programacion, 'id_sector', OLD.id_sector,
                'hora_salida', OLD.hora_salida, 'hora_llegada', OLD.hora_llegada,
                'volumen_entregado', OLD.volumen_entregado, 'atendido', OLD.atendido,
                'observacion', OLD.observacion),
    JSON_OBJECT('id_programacion', NEW.id_programacion, 'id_sector', NEW.id_sector,
                'hora_salida', NEW.hora_salida, 'hora_llegada', NEW.hora_llegada,
                'volumen_entregado', NEW.volumen_entregado, 'atendido', NEW.atendido,
                'observacion', NEW.observacion),
    NULLIF(@usuario_id, 0));
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Dumping events for database 'sigra_db'
--

--
-- Dumping routines for database 'sigra_db'
--

--
-- Final view structure for view `v_kpi_camion`
--

/*!50001 DROP VIEW IF EXISTS `v_kpi_camion`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_kpi_camion` AS select `c`.`id_camion` AS `id_camion`,`c`.`placa` AS `placa`,`c`.`capacidad_litros` AS `capacidad_litros`,count(`vj`.`id_viaje`) AS `total_viajes`,sum(`vj`.`atendido`) AS `viajes_atendidos`,round(sum(`vj`.`atendido`) / nullif(count(`vj`.`id_viaje`),0) * 100,2) AS `pct_atendidos` from ((`camion` `c` left join `programacion` `p` on(`c`.`id_camion` = `p`.`id_camion`)) left join `viaje` `vj` on(`p`.`id_programacion` = `vj`.`id_programacion`)) group by `c`.`id_camion`,`c`.`placa`,`c`.`capacidad_litros` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_kpi_sector`
--

/*!50001 DROP VIEW IF EXISTS `v_kpi_sector`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_kpi_sector` AS select `s`.`id_sector` AS `id_sector`,`s`.`nombre_sector` AS `nombre_sector`,count(distinct `p`.`id_programacion`) AS `total_programaciones`,count(`vj`.`id_viaje`) AS `total_viajes`,sum(`vj`.`atendido`) AS `viajes_atendidos`,round(sum(`vj`.`atendido`) / nullif(count(`vj`.`id_viaje`),0) * 100,2) AS `pct_viajes_atendidos`,round(avg(timestampdiff(MINUTE,`vj`.`hora_salida`,`vj`.`hora_llegada`)),2) AS `tiempo_promedio_min`,coalesce(sum(`vj`.`volumen_entregado`),0) AS `volumen_total_litros` from ((`sector` `s` left join `programacion` `p` on(`s`.`id_sector` = `p`.`id_sector`)) left join `viaje` `vj` on(`p`.`id_programacion` = `vj`.`id_programacion` and `vj`.`id_sector` = `s`.`id_sector`)) group by `s`.`id_sector`,`s`.`nombre_sector` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_reclamos_detalle`
--

/*!50001 DROP VIEW IF EXISTS `v_reclamos_detalle`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_reclamos_detalle` AS select `r`.`id_reclamo` AS `id_reclamo`,`r`.`fecha_reclamo` AS `fecha_reclamo`,`r`.`descripcion` AS `descripcion`,`r`.`estado` AS `estado`,`r`.`fecha_cierre` AS `fecha_cierre`,`r`.`solucion` AS `solucion`,`r`.`nombre_contacto` AS `nombre_contacto`,`r`.`telefono_contacto` AS `telefono_contacto`,`v`.`id_via` AS `id_via`,`v`.`tipo_via` AS `tipo_via`,`v`.`nombre_via` AS `nombre_via`,`s`.`id_sector` AS `id_sector`,`s`.`nombre_sector` AS `nombre_sector`,`u`.`id_usuario` AS `id_usuario`,`u`.`nombres` AS `usuario_nombres`,`u`.`apellidos` AS `usuario_apellidos` from (((`reclamo` `r` join `via` `v` on(`r`.`id_via` = `v`.`id_via`)) join `sector` `s` on(`v`.`id_sector` = `s`.`id_sector`)) left join `usuario` `u` on(`r`.`id_usuario` = `u`.`id_usuario`)) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_reclamos_por_estado`
--

/*!50001 DROP VIEW IF EXISTS `v_reclamos_por_estado`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_reclamos_por_estado` AS select `reclamo`.`estado` AS `estado`,count(0) AS `total` from `reclamo` group by `reclamo`.`estado` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_reparto_completo`
--

/*!50001 DROP VIEW IF EXISTS `v_reparto_completo`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_reparto_completo` AS select `vj`.`id_viaje` AS `id_viaje`,`vj`.`hora_salida` AS `hora_salida`,`vj`.`hora_llegada` AS `hora_llegada`,`vj`.`atendido` AS `atendido`,`vj`.`volumen_entregado` AS `volumen_entregado`,`vj`.`observacion` AS `obs_viaje`,`p`.`id_programacion` AS `id_programacion`,`p`.`fecha_programacion` AS `fecha_programacion`,`p`.`turno` AS `turno`,`p`.`observacion` AS `obs_programacion`,`s`.`id_sector` AS `id_sector`,`s`.`nombre_sector` AS `nombre_sector`,`c`.`id_camion` AS `id_camion`,`c`.`placa` AS `placa`,`c`.`capacidad_litros` AS `capacidad_litros`,`co`.`id_conductor` AS `id_conductor`,`co`.`nombres` AS `conductor_nombres`,`co`.`apellidos` AS `conductor_apellidos`,`u`.`id_usuario` AS `id_usuario`,`u`.`nombres` AS `usuario_nombres`,`u`.`apellidos` AS `usuario_apellidos`,`r`.`nombre_rol` AS `nombre_rol`,timestampdiff(MINUTE,`vj`.`hora_salida`,`vj`.`hora_llegada`) AS `tiempo_atencion_min` from ((((((`viaje` `vj` join `programacion` `p` on(`vj`.`id_programacion` = `p`.`id_programacion`)) join `sector` `s` on(`vj`.`id_sector` = `s`.`id_sector`)) join `camion` `c` on(`p`.`id_camion` = `c`.`id_camion`)) join `conductor` `co` on(`p`.`id_conductor` = `co`.`id_conductor`)) join `usuario` `u` on(`p`.`id_usuario` = `u`.`id_usuario`)) join `rol` `r` on(`u`.`id_rol` = `r`.`id_rol`)) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_tiempo_atencion_sector`
--

/*!50001 DROP VIEW IF EXISTS `v_tiempo_atencion_sector`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_tiempo_atencion_sector` AS select `s`.`nombre_sector` AS `nombre_sector`,round(avg(timestampdiff(MINUTE,`v`.`hora_salida`,`v`.`hora_llegada`)),2) AS `tiempo_promedio_min` from (`sector` `s` join `viaje` `v` on(`v`.`id_sector` = `s`.`id_sector`)) where `v`.`hora_salida` is not null and `v`.`hora_llegada` is not null group by `s`.`id_sector`,`s`.`nombre_sector` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_viajes_por_camion`
--

/*!50001 DROP VIEW IF EXISTS `v_viajes_por_camion`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_viajes_por_camion` AS select `c`.`placa` AS `placa`,count(`v`.`id_viaje`) AS `total_viajes`,sum(`v`.`atendido`) AS `viajes_atendidos` from ((`camion` `c` left join `programacion` `p` on(`p`.`id_camion` = `c`.`id_camion`)) left join `viaje` `v` on(`v`.`id_programacion` = `p`.`id_programacion`)) group by `c`.`id_camion`,`c`.`placa` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_viajes_por_sector`
--

/*!50001 DROP VIEW IF EXISTS `v_viajes_por_sector`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_viajes_por_sector` AS select `s`.`nombre_sector` AS `nombre_sector`,count(`v`.`id_viaje`) AS `total_viajes`,sum(`v`.`atendido`) AS `viajes_atendidos`,round(sum(`v`.`atendido`) / nullif(count(`v`.`id_viaje`),0) * 100,2) AS `pct_atendidos` from (`sector` `s` left join `viaje` `v` on(`v`.`id_sector` = `s`.`id_sector`)) group by `s`.`id_sector`,`s`.`nombre_sector` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-11 21:39:39
