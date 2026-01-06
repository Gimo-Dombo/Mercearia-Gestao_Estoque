CREATE DATABASE  IF NOT EXISTS `restaurante` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;
USE `restaurante`;
-- MySQL dump 10.13  Distrib 8.0.38, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: restaurante
-- ------------------------------------------------------
-- Server version	9.2.0

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `presencas`
--

DROP TABLE IF EXISTS `presencas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `presencas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `data` date NOT NULL,
  `status` enum('presente','ausente') NOT NULL DEFAULT 'presente',
  `id_funcionario` int DEFAULT NULL,
  `hora_entrada` time DEFAULT NULL,
  `hora_saida` time DEFAULT NULL,
  `tipo` enum('normal','extra','feriado','folga') DEFAULT 'normal',
  `observacoes` text,
  `estado` varchar(20) NOT NULL DEFAULT 'ativo',
  `horas_trabalhadas` decimal(5,2) DEFAULT '0.00',
  `horas_extras` decimal(5,2) DEFAULT '0.00',
  `horas_noturnas` decimal(5,2) DEFAULT '0.00',
  `horas_devidas` decimal(5,2) DEFAULT '0.00',
  `ip_registo` varchar(45) DEFAULT NULL,
  `dispositivo` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `usuario_id` (`usuario_id`,`data`),
  KEY `idx_data` (`data`),
  KEY `idx_funcionario` (`id_funcionario`),
  KEY `idx_funcionario_data` (`id_funcionario`,`data`),
  CONSTRAINT `fk_presencas_funcionario` FOREIGN KEY (`id_funcionario`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `presencas_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=57 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `presencas`
--

LOCK TABLES `presencas` WRITE;
/*!40000 ALTER TABLE `presencas` DISABLE KEYS */;
INSERT INTO `presencas` VALUES (1,7,'2025-06-10','presente',NULL,NULL,NULL,'normal',NULL,'ativo',0.00,0.00,0.00,0.00,NULL,NULL,'2025-06-15 02:55:08','2025-06-15 02:55:08'),(3,5,'2025-06-10','presente',NULL,NULL,NULL,'normal',NULL,'ativo',0.00,0.00,0.00,0.00,NULL,NULL,'2025-06-15 02:55:08','2025-06-15 02:55:08'),(5,3,'2025-06-10','presente',NULL,NULL,NULL,'normal',NULL,'ativo',0.00,0.00,0.00,0.00,NULL,NULL,'2025-06-15 02:55:08','2025-06-15 02:55:08'),(6,4,'2025-06-10','presente',NULL,NULL,NULL,'normal',NULL,'ativo',0.00,0.00,0.00,0.00,NULL,NULL,'2025-06-15 02:55:08','2025-06-15 02:55:08'),(10,4,'2025-06-19','presente',NULL,NULL,NULL,'normal',NULL,'ativo',0.00,0.00,0.00,0.00,NULL,NULL,'2025-06-19 04:49:52','2025-06-19 04:49:52'),(14,4,'2025-06-20','presente',NULL,NULL,NULL,'normal',NULL,'ativo',0.00,0.00,0.00,0.00,NULL,NULL,'2025-06-20 19:12:20','2025-06-20 19:12:20'),(16,4,'2025-06-21','presente',NULL,NULL,NULL,'normal',NULL,'ativo',0.00,0.00,0.00,0.00,NULL,NULL,'2025-06-21 10:37:32','2025-06-21 10:37:32'),(18,3,'2025-06-23','presente',NULL,NULL,NULL,'normal',NULL,'ativo',0.00,0.00,0.00,0.00,NULL,NULL,'2025-06-23 12:18:42','2025-06-23 12:18:42'),(19,5,'2025-06-23','presente',NULL,NULL,NULL,'normal',NULL,'ativo',0.00,0.00,0.00,0.00,NULL,NULL,'2025-06-23 12:19:55','2025-06-23 12:19:55'),(26,7,'2025-06-23','presente',NULL,NULL,NULL,'normal',NULL,'ativo',0.00,0.00,0.00,0.00,NULL,NULL,'2025-06-23 20:29:34','2025-06-23 20:29:34'),(28,10,'2025-06-23','presente',NULL,NULL,NULL,'normal',NULL,'ativo',0.00,0.00,0.00,0.00,NULL,NULL,'2025-06-23 20:37:24','2025-06-23 20:37:24'),(29,5,'2025-06-24','presente',NULL,NULL,NULL,'normal',NULL,'ativo',0.00,0.00,0.00,0.00,NULL,NULL,'2025-06-24 02:34:42','2025-06-24 02:34:42'),(30,5,'2025-06-25','presente',NULL,NULL,NULL,'normal',NULL,'ativo',0.00,0.00,0.00,0.00,NULL,NULL,'2025-06-25 07:04:47','2025-06-25 07:04:47'),(31,10,'2025-06-25','presente',NULL,NULL,NULL,'normal',NULL,'ativo',0.00,0.00,0.00,0.00,NULL,NULL,'2025-06-25 07:11:33','2025-06-25 07:11:33'),(34,9,'2025-06-25','presente',NULL,NULL,NULL,'normal',NULL,'ativo',0.00,0.00,0.00,0.00,NULL,NULL,'2025-06-25 07:24:26','2025-06-25 07:24:26'),(38,7,'2025-06-25','presente',NULL,NULL,NULL,'normal',NULL,'ativo',0.00,0.00,0.00,0.00,NULL,NULL,'2025-06-25 07:35:56','2025-06-25 07:35:56'),(47,5,'2025-06-27','presente',NULL,NULL,NULL,'normal',NULL,'ativo',0.00,0.00,0.00,0.00,NULL,NULL,'2025-06-27 03:27:30','2025-06-27 03:27:30'),(48,10,'2025-06-27','presente',NULL,NULL,NULL,'normal',NULL,'ativo',0.00,0.00,0.00,0.00,NULL,NULL,'2025-06-27 03:32:21','2025-06-27 03:32:21'),(51,10,'2025-06-30','presente',NULL,NULL,NULL,'normal',NULL,'ativo',0.00,0.00,0.00,0.00,NULL,NULL,'2025-06-30 04:05:00','2025-06-30 04:05:00'),(52,7,'2025-06-30','presente',NULL,NULL,NULL,'normal',NULL,'ativo',0.00,0.00,0.00,0.00,NULL,NULL,'2025-06-30 04:05:34','2025-06-30 04:05:34'),(55,5,'2025-06-30','presente',NULL,NULL,NULL,'normal',NULL,'ativo',0.00,0.00,0.00,0.00,NULL,NULL,'2025-06-30 09:36:41','2025-06-30 09:36:41');
/*!40000 ALTER TABLE `presencas` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-07-02 18:21:15
