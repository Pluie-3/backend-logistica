-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: db_ms_viajes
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
-- Current Database: `db_ms_viajes`
--

/*!40000 DROP DATABASE IF EXISTS `db_ms_viajes`*/;

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `db_ms_viajes` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `db_ms_viajes`;

--
-- Table structure for table `programacion_viajes`
--

DROP TABLE IF EXISTS `programacion_viajes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `programacion_viajes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(50) NOT NULL,
  `conductor_id` bigint(20) unsigned NOT NULL,
  `vehiculo_id` bigint(20) unsigned NOT NULL,
  `ruta_id` bigint(20) unsigned NOT NULL,
  `fecha_salida` datetime NOT NULL,
  `fecha_llegada_estimada` datetime NOT NULL,
  `fecha_llegada_real` datetime DEFAULT NULL,
  `carga_descripcion` varchar(255) NOT NULL,
  `peso_carga_kg` decimal(10,2) NOT NULL,
  `observaciones` text DEFAULT NULL,
  `estado` enum('programado','en_transito','retrasado','finalizado','cancelado') NOT NULL DEFAULT 'programado',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo` (`codigo`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `programacion_viajes`
--

LOCK TABLES `programacion_viajes` WRITE;
/*!40000 ALTER TABLE `programacion_viajes` DISABLE KEYS */;
INSERT INTO `programacion_viajes` VALUES (1,'VJ-2026-001',2,2,2,'2026-06-15 06:00:00','2026-06-15 14:00:00','2026-12-04 20:06:26','Carga comercial general',1200.00,'Despacho inicial Tunja - Medellin','cancelado','2026-11-29 00:41:02','2026-12-05 01:26:04'),(2,'VJ-06306',1,1,3,'2026-12-17 14:09:00','2026-12-31 18:05:00',NULL,'ijlhkm',1.30,'','retrasado','2026-12-05 01:05:47','2026-12-05 01:25:43');
/*!40000 ALTER TABLE `programacion_viajes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `seguimientos_viajes`
--

DROP TABLE IF EXISTS `seguimientos_viajes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `seguimientos_viajes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `programacion_viaje_id` bigint(20) unsigned NOT NULL,
  `fecha` date NOT NULL,
  `hora` time NOT NULL,
  `estado` enum('programado','en_transito','retrasado','finalizado','cancelado') NOT NULL,
  `novedad` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `seguimientos_viajes`
--

LOCK TABLES `seguimientos_viajes` WRITE;
/*!40000 ALTER TABLE `seguimientos_viajes` DISABLE KEYS */;
INSERT INTO `seguimientos_viajes` VALUES (1,1,'2026-06-15','06:00:00','en_transito','Vehiculo inicia recorrido hacia Medellin','2026-11-21 17:55:17','2026-11-21 17:55:17'),(2,1,'2026-06-15','10:30:00','retrasado','Retraso por trafico en carretera','2026-11-21 17:55:17','2026-11-21 17:55:17'),(3,2,'2026-12-04','20:05:47','programado','Viaje programado en el sistema','2026-12-05 01:05:47','2026-12-05 01:05:47'),(4,1,'2026-12-04','20:06:26','finalizado','jkj','2026-12-05 01:06:26','2026-12-05 01:06:26'),(5,1,'2026-12-04','20:23:12','retrasado','kjk','2026-12-05 01:23:12','2026-12-05 01:23:12'),(6,2,'2026-12-04','20:25:43','retrasado','dgshrh','2026-12-05 01:25:43','2026-12-05 01:25:43'),(7,1,'2026-12-04','20:26:04','cancelado','dgdgd','2026-12-05 01:26:04','2026-12-05 01:26:04');
/*!40000 ALTER TABLE `seguimientos_viajes` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-04 16:21:58
