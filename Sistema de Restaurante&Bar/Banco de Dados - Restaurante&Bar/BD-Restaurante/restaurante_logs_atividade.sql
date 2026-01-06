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
-- Table structure for table `logs_atividade`
--

DROP TABLE IF EXISTS `logs_atividade`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `logs_atividade` (
  `id` int NOT NULL AUTO_INCREMENT,
  `funcionario_id` int NOT NULL,
  `nome_funcionario` varchar(100) NOT NULL,
  `acao` varchar(255) NOT NULL,
  `setor` varchar(100) DEFAULT NULL,
  `data_hora` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `funcionario_id` (`funcionario_id`),
  CONSTRAINT `logs_atividade_ibfk_1` FOREIGN KEY (`funcionario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=57 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `logs_atividade`
--

LOCK TABLES `logs_atividade` WRITE;
/*!40000 ALTER TABLE `logs_atividade` DISABLE KEYS */;
INSERT INTO `logs_atividade` VALUES (1,7,'Alice Clara','Login no sistema','Autenticação','2025-06-10 13:13:24'),(3,5,'Maria Zibane','Login no sistema','Autenticação','2025-06-10 13:18:29'),(5,3,'Fernando','Login no sistema','Autenticação','2025-06-10 13:19:20'),(6,4,'Ana Crestina Dombo','Login no sistema','Autenticação','2025-06-10 13:19:42'),(10,4,'Ana Crestina Dombo','Login no sistema','Autenticação','2025-06-19 04:49:52'),(14,4,'Ana Crestina Dombo','Login no sistema','Autenticação','2025-06-20 19:12:21'),(15,4,'Ana Crestina Dombo','Login no sistema','Autenticação','2025-06-20 19:19:25'),(16,4,'Ana Crestina Dombo','Login no sistema','Autenticação','2025-06-21 10:37:32'),(17,4,'Ana Crestina Dombo','Login no sistema','Autenticação','2025-06-21 10:51:54'),(18,3,'Fernando','Login no sistema','Autenticação','2025-06-23 12:18:42'),(19,5,'Maria Zibane','Login no sistema','Autenticação','2025-06-23 12:19:55'),(20,5,'Maria Zibane','Login no sistema','Autenticação','2025-06-23 12:34:04'),(21,5,'Maria Zibane','Login no sistema','Autenticação','2025-06-23 15:08:38'),(22,5,'Maria Zibane','Login no sistema','Autenticação','2025-06-23 15:12:00'),(23,5,'Maria Zibane','Login no sistema','Autenticação','2025-06-23 15:24:38'),(24,5,'Maria Zibane','Login no sistema','Autenticação','2025-06-23 15:25:05'),(25,5,'Maria Zibane','Login no sistema','Autenticação','2025-06-23 15:26:50'),(26,7,'Alice Clara','Login no sistema','Autenticação','2025-06-23 20:29:34'),(28,10,'Carlos Macandza','Login no sistema','Autenticação','2025-06-23 20:37:24'),(29,5,'Maria Zibane','Login no sistema','Autenticação','2025-06-24 02:34:42'),(30,5,'Maria Zibane','Login no sistema','Autenticação','2025-06-25 07:04:47'),(31,10,'Carlos Macandza','Login no sistema','Autenticação','2025-06-25 07:11:33'),(32,10,'Carlos Macandza','Login no sistema','Autenticação','2025-06-25 07:12:29'),(33,10,'Carlos Macandza','Login no sistema','Autenticação','2025-06-25 07:15:16'),(34,9,'Talita','Login no sistema','Autenticação','2025-06-25 07:24:26'),(35,9,'Talita','Login no sistema','Autenticação','2025-06-25 07:24:39'),(36,10,'Carlos Macandza','Login no sistema','Autenticação','2025-06-25 07:26:43'),(37,10,'Carlos Macandza','Login no sistema','Autenticação','2025-06-25 07:28:48'),(38,7,'Alice Clara','Login no sistema','Autenticação','2025-06-25 07:35:56'),(39,10,'Carlos Macandza','Login no sistema','Autenticação','2025-06-25 07:36:31'),(40,7,'Alice Clara','Login no sistema','Autenticação','2025-06-25 07:37:23'),(41,10,'Carlos Macandza','Login no sistema','Autenticação','2025-06-25 07:40:06'),(42,10,'Carlos Macandza','Login no sistema','Autenticação','2025-06-25 07:43:05'),(43,10,'Carlos Macandza','Login no sistema','Autenticação','2025-06-25 07:43:40'),(44,10,'Carlos Macandza','Login no sistema','Autenticação','2025-06-25 07:47:02'),(45,10,'Carlos Macandza','Login no sistema','Autenticação','2025-06-25 07:48:09'),(46,10,'Carlos Macandza','Login no sistema','Autenticação','2025-06-25 07:48:36'),(47,5,'Maria Zibane','Login no sistema','Autenticação','2025-06-27 03:27:30'),(48,10,'Carlos Macandza','Login no sistema','Autenticação','2025-06-27 03:32:21'),(49,5,'Maria Zibane','Login no sistema','Autenticação','2025-06-27 03:33:53'),(50,10,'Carlos Macandza','Login no sistema','Autenticação','2025-06-27 03:35:43'),(51,10,'Carlos Macandza','Login no sistema','Autenticação','2025-06-30 04:05:00'),(52,7,'Alice Clara','Login no sistema','Autenticação','2025-06-30 04:05:34'),(53,7,'Alice Clara','Login no sistema','Autenticação','2025-06-30 07:49:34'),(54,7,'Alice Clara','Login no sistema','Autenticação','2025-06-30 09:36:17'),(55,5,'Maria Zibane','Login no sistema','Autenticação','2025-06-30 09:36:41'),(56,7,'Alice Clara','Login no sistema','Autenticação','2025-06-30 09:38:32');
/*!40000 ALTER TABLE `logs_atividade` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-07-02 18:21:11
