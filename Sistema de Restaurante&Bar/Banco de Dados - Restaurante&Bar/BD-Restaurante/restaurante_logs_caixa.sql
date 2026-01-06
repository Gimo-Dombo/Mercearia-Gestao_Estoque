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
-- Table structure for table `logs_caixa`
--

DROP TABLE IF EXISTS `logs_caixa`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `logs_caixa` (
  `id_log` int NOT NULL AUTO_INCREMENT,
  `id_funcionario` int DEFAULT NULL,
  `acao` varchar(255) DEFAULT 'Ação não especificada',
  `data_hora` datetime DEFAULT CURRENT_TIMESTAMP,
  `detalhes` text,
  `mensagem` text,
  `data_log` datetime DEFAULT NULL,
  `tipo` enum('info','aviso','erro','transacao') DEFAULT 'info',
  PRIMARY KEY (`id_log`),
  KEY `id_funcionario` (`id_funcionario`),
  CONSTRAINT `logs_caixa_ibfk_1` FOREIGN KEY (`id_funcionario`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `logs_caixa`
--

LOCK TABLES `logs_caixa` WRITE;
/*!40000 ALTER TABLE `logs_caixa` DISABLE KEYS */;
INSERT INTO `logs_caixa` VALUES (1,10,'Ação não especificada','2025-06-26 20:18:20',NULL,'Turno de caixa fechado - ID: 1 - Valor: R$ 0','2025-06-26 20:18:20','info'),(2,10,'Ação não especificada','2025-06-26 20:18:20',NULL,'Turno de caixa aberto - ID: 2','2025-06-26 20:18:20','info'),(3,10,'Ação não especificada','2025-06-27 05:07:43',NULL,'Turno de caixa aberto - ID: 3','2025-06-27 05:07:43','info'),(4,10,'Ação não especificada','2025-06-27 05:16:55',NULL,'Sangria registrada - Valor: MZN 200 - Motivo: Troco','2025-06-27 05:16:55','info'),(5,10,'Ação não especificada','2025-06-27 18:54:22',NULL,NULL,NULL,'info'),(6,10,'Ação não especificada','2025-06-27 18:56:34',NULL,NULL,NULL,'info'),(7,10,'Ação não especificada','2025-06-28 07:29:34',NULL,'Turno de caixa aberto - ID: 4','2025-06-28 07:29:34','info'),(8,10,'Ação não especificada','2025-06-28 07:32:52',NULL,NULL,NULL,'info'),(9,10,'Ação não especificada','2025-06-28 08:43:41',NULL,NULL,NULL,'info'),(10,10,'Ação não especificada','2025-06-28 08:43:41',NULL,'Pagamento registrado - Pedido #3 - Valor: R$ 660','2025-06-28 08:43:41','info'),(11,10,'Ação não especificada','2025-06-28 08:59:31',NULL,NULL,NULL,'info'),(12,10,'Ação não especificada','2025-06-28 08:59:31',NULL,'Pagamento registrado - Pedido #5 - Valor: R$ 280','2025-06-28 08:59:31','info'),(13,10,'Ação não especificada','2025-06-28 09:12:17',NULL,NULL,NULL,'info'),(14,10,'Ação não especificada','2025-06-28 09:12:17',NULL,'Pagamento registrado - Pedido #6 - Valor: MZN 540','2025-06-28 09:12:17','info'),(15,10,'Ação não especificada','2025-06-28 09:13:50',NULL,NULL,NULL,'info'),(16,10,'Ação não especificada','2025-06-28 09:13:50',NULL,'Pagamento registrado - Pedido #7 - Valor: MZN 360','2025-06-28 09:13:50','info'),(17,10,'Ação não especificada','2025-06-28 09:15:19',NULL,NULL,NULL,'info'),(18,10,'Ação não especificada','2025-06-28 09:15:19',NULL,'Pagamento registrado - Pedido #8 - Valor: MZN 240','2025-06-28 09:15:19','info'),(19,10,'Ação não especificada','2025-06-28 09:16:59',NULL,NULL,NULL,'info'),(20,10,'Ação não especificada','2025-06-28 09:16:59',NULL,'Pagamento registrado - Pedido #9 - Valor: MZN 840','2025-06-28 09:16:59','info'),(21,10,'Ação não especificada','2025-06-28 09:18:07',NULL,NULL,NULL,'info'),(22,10,'Ação não especificada','2025-06-28 09:18:07',NULL,'Pagamento registrado - Pedido #10 - Valor: MZN 660','2025-06-28 09:18:07','info'),(23,10,'Ação não especificada','2025-06-28 09:44:53',NULL,'Mesa #4 liberada','2025-06-28 09:44:53','info');
/*!40000 ALTER TABLE `logs_caixa` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-07-02 18:21:18
