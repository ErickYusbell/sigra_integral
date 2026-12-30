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
) ENGINE=InnoDB AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `acceso_intento`
--

LOCK TABLES `acceso_intento` WRITE;
/*!40000 ALTER TABLE `acceso_intento` DISABLE KEYS */;
INSERT INTO `acceso_intento` VALUES (1,'admin','::1',1,'2026-11-10 19:30:54'),(2,'operador1','::1',1,'2026-11-10 19:31:18'),(3,'campo1','::1',1,'2026-11-10 19:31:18'),(4,'consulta1','::1',1,'2026-11-10 19:31:27'),(5,'admin','::1',1,'2026-11-10 19:32:46'),(6,'operador1','::1',1,'2026-11-10 19:34:22'),(7,'operador1','::1',1,'2026-11-10 19:35:16'),(8,'operador1','::1',1,'2026-11-10 19:35:54'),(9,'admin','::1',1,'2026-11-10 20:18:21'),(10,'admin','::1',1,'2026-11-10 20:19:29'),(11,'operador1','::1',1,'2026-11-10 20:21:04'),(12,'campo1','::1',1,'2026-11-10 20:21:05'),(13,'consulta1','::1',1,'2026-11-10 20:21:05'),(14,'admin','::1',1,'2026-11-10 20:22:11'),(15,'admin','::1',1,'2026-11-10 20:26:48'),(16,'admin','::1',1,'2026-11-11 08:23:01'),(17,'admin','::1',1,'2026-11-11 08:23:49'),(18,'admin','::1',1,'2026-11-11 14:07:03'),(19,'campo1','::1',1,'2026-11-11 14:56:40'),(20,'admin','::1',1,'2026-11-11 14:56:45'),(21,'campo1','::1',1,'2026-11-11 14:57:45'),(22,'admin','::1',1,'2026-11-11 14:57:53'),(23,'admin','::1',1,'2026-11-11 15:02:52'),(24,'admin','::1',1,'2026-11-11 15:32:43'),(25,'admin','::1',1,'2026-11-11 15:33:11'),(26,'admin','::1',1,'2026-11-11 15:34:03'),(27,'admin','::1',1,'2026-11-11 15:34:11'),(28,'admin','::1',1,'2026-11-11 15:35:26'),(29,'admin','::1',1,'2026-11-11 15:35:34'),(30,'campo1','::1',1,'2026-11-11 15:36:31'),(31,'admin','::1',1,'2026-11-11 15:37:50');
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
INSERT INTO `usuario` VALUES (1,1,'admin','$2y$10$2Nn25JI670uKPmtfucOk8ucdyqldGcW8M3HxfD542lnAAoTBnQ2W6','Erick','Salazar',NULL,'ACTIVO','deeb9d272c4e4494de429fd93f1db4b8d14bc5bbfd8bffbadb261e5b49ae351e','2026-11-11 15:37:50'),(2,2,'operador1','$2y$10$IvokEVDyNS0nytxhLxCzBOeLvvbi0XueXIANHiGAzg1zKPIUMVgOq','Rosa','Huamani Quispe',NULL,'ACTIVO','a3f4ab7c85be3c01e6b96e1bbb12fab0073c00ca02b6835982144fbad339410a','2026-11-10 20:21:04'),(3,3,'consulta1','$2y$10$XcGGeztM7dEb/DzBJ26gcOvY/0LsdeYXnFnphnebboJH8LZ8tRrK2','Julio Cesar','Ccencho Ramos',NULL,'ACTIVO','38298238a30a475be164a8909da24059bc2d97371bd1d3bd2d485662fb49f1d4','2026-11-10 20:21:05'),(4,4,'campo1','$2y$10$rYrmZwu/DsICFgvzCOcoX.HxFgDdarLSBPpk6yPHPmDP0hOw8CsNm','Teodoro','Quispe Huamani',1,'ACTIVO','9d8a20bac5d330f8e3ce26e2c386e76a50c20ac385cb4daad118971cd67031f9','2026-11-11 15:36:31'),(5,4,'campo2','$2y$10$rYrmZwu/DsICFgvzCOcoX.HxFgDdarLSBPpk6yPHPmDP0hOw8CsNm','Edwin','Ramirez Soto',2,'ACTIVO',NULL,NULL);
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

-- Dump completed on 2026-11-11 15:45:37
