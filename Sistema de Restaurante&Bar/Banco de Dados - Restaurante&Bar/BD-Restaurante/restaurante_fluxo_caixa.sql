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
-- Table structure for table `fluxo_caixa`
--

DROP TABLE IF EXISTS `fluxo_caixa`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fluxo_caixa` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tipo` enum('entrada','saida') DEFAULT NULL,
  `valor` decimal(10,2) NOT NULL,
  `descricao` varchar(255) NOT NULL,
  `responsavel_id` int NOT NULL,
  `data_registro` datetime DEFAULT CURRENT_TIMESTAMP,
  `turno_id` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `responsavel_id` (`responsavel_id`),
  KEY `turno_id` (`turno_id`),
  CONSTRAINT `fluxo_caixa_ibfk_1` FOREIGN KEY (`responsavel_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `fluxo_caixa_ibfk_2` FOREIGN KEY (`turno_id`) REFERENCES `turnos_caixa` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fluxo_caixa`
--

LOCK TABLES `fluxo_caixa` WRITE;
/*!40000 ALTER TABLE `fluxo_caixa` DISABLE KEYS */;
INSERT INTO `fluxo_caixa` VALUES (1,'saida',200.00,'Sangria: Troco',10,'2025-06-27 05:16:55',3),(2,'entrada',28.00,'Venda produto #38',10,'2025-06-27 17:56:03',3),(3,'entrada',100.00,'Venda produto #35',10,'2025-06-27 17:58:07',3),(4,'entrada',120.00,'Pagamento pedido #1',10,'2025-06-27 18:54:22',3),(5,'entrada',180.00,'Pagamento pedido #2',10,'2025-06-27 18:56:34',3),(6,'entrada',180.00,'Pagamento pedido #2',10,'2025-06-27 18:56:57',3),(7,'entrada',360.00,'Pagamento pedido #4',10,'2025-06-28 07:32:52',4),(8,'entrada',660.00,'Pagamento pedido #3',10,'2025-06-28 08:43:41',4),(9,'entrada',280.00,'Pagamento pedido #5',10,'2025-06-28 08:59:31',4),(10,'entrada',540.00,'Pagamento pedido #6',10,'2025-06-28 09:12:17',4),(11,'entrada',360.00,'Pagamento pedido #7',10,'2025-06-28 09:13:50',4),(12,'entrada',240.00,'Pagamento pedido #8',10,'2025-06-28 09:15:19',4),(13,'entrada',840.00,'Pagamento pedido #9',10,'2025-06-28 09:16:59',4),(14,'entrada',660.00,'Pagamento pedido #10',10,'2025-06-28 09:18:07',4);
/*!40000 ALTER TABLE `fluxo_caixa` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-07-02 18:21:08
