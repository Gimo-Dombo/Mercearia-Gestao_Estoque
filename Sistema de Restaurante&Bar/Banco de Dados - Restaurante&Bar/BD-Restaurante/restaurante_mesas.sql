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
-- Table structure for table `mesas`
--

DROP TABLE IF EXISTS `mesas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `mesas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `numero` int NOT NULL,
  `nome` varchar(50) DEFAULT NULL,
  `capacidade` int NOT NULL,
  `ocupantes` int DEFAULT NULL,
  `localizacao` varchar(100) DEFAULT NULL,
  `status` enum('livre','ocupada','reservada','manutencao') NOT NULL DEFAULT 'livre',
  `observacoes` text,
  `ativa` tinyint(1) DEFAULT '1',
  `cliente_id` int DEFAULT NULL,
  `hora_ocupacao` datetime DEFAULT NULL,
  `cliente_reserva_id` int DEFAULT NULL,
  `hora_reserva` datetime DEFAULT NULL,
  `ultima_atualizacao` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `usuario_atualizacao` int DEFAULT NULL,
  `comanda_id` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `usuario_atualizacao` (`usuario_atualizacao`),
  KEY `cliente_id` (`cliente_id`),
  KEY `cliente_reserva_id` (`cliente_reserva_id`),
  KEY `comanda_id` (`comanda_id`),
  KEY `idx_mesas_status` (`status`),
  KEY `idx_mesas_numero` (`numero`),
  CONSTRAINT `mesas_ibfk_1` FOREIGN KEY (`usuario_atualizacao`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `mesas_ibfk_2` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
  CONSTRAINT `mesas_ibfk_3` FOREIGN KEY (`cliente_reserva_id`) REFERENCES `clientes` (`id`),
  CONSTRAINT `mesas_ibfk_4` FOREIGN KEY (`comanda_id`) REFERENCES `comandas` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mesas`
--

LOCK TABLES `mesas` WRITE;
/*!40000 ALTER TABLE `mesas` DISABLE KEYS */;
INSERT INTO `mesas` VALUES (1,1,'Maçã ',12,NULL,'Bloco A','reservada','Verde',1,NULL,'2025-06-24 03:06:35',NULL,'2025-06-24 03:07:56','2025-06-24 05:26:33',NULL,NULL),(2,2,'Banana',10,NULL,'Bloco A','livre','Amarelo',1,NULL,'2025-06-24 02:58:18',NULL,NULL,'2025-06-24 05:26:33',NULL,NULL),(3,2,'Banana',10,NULL,'Bloco A','livre','Amarelo',0,NULL,'2025-06-24 02:58:11',NULL,NULL,'2025-06-24 05:26:33',NULL,NULL),(4,3,'Papaia',10,NULL,'Bloco A','livre','Vermelho',1,NULL,'2025-06-24 03:08:21',NULL,NULL,'2025-06-28 09:44:53',NULL,NULL),(5,4,'Pessego',6,NULL,'Bloco A1','ocupada','Lilage',1,NULL,'2025-06-24 03:45:23',NULL,NULL,'2025-06-24 05:45:23',NULL,NULL),(6,5,'Laranja',4,NULL,'Bloco A1','livre','Laranja',1,NULL,NULL,NULL,NULL,'2025-06-24 05:47:53',NULL,NULL);
/*!40000 ALTER TABLE `mesas` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-07-02 18:21:14
