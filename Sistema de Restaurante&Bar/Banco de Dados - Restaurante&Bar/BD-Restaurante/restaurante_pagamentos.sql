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
-- Table structure for table `pagamentos`
--

DROP TABLE IF EXISTS `pagamentos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pagamentos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_funcionario` int NOT NULL,
  `mes_referencia` date NOT NULL,
  `horas_trabalhadas` decimal(10,2) NOT NULL,
  `horas_extras` decimal(10,2) DEFAULT '0.00',
  `faltas` int DEFAULT '0',
  `adicional_noturno` decimal(10,2) DEFAULT '0.00',
  `valor_base` decimal(10,2) NOT NULL,
  `valor_total` decimal(10,2) NOT NULL,
  `pago` tinyint(1) DEFAULT '0',
  `data_pagamento` date DEFAULT NULL,
  `comanda_id` int NOT NULL,
  `forma_pagamento` enum('dinheiro','cartao_credito','cartao_debito','pix','outro') DEFAULT NULL,
  `troco` decimal(10,2) DEFAULT '0.00',
  `desconto` decimal(10,2) DEFAULT '0.00',
  `turno_id` int NOT NULL,
  `pedido_id` int DEFAULT NULL,
  `usuario_id` int NOT NULL,
  `observacoes` text,
  PRIMARY KEY (`id`),
  KEY `idx_mes_referencia` (`mes_referencia`),
  KEY `idx_funcionario` (`id_funcionario`),
  KEY `comanda_id` (`comanda_id`),
  KEY `pedido_id` (`pedido_id`),
  KEY `turno_id` (`turno_id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `pagamentos_ibfk_1` FOREIGN KEY (`id_funcionario`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pagamentos_ibfk_2` FOREIGN KEY (`comanda_id`) REFERENCES `comandas` (`id`),
  CONSTRAINT `pagamentos_ibfk_3` FOREIGN KEY (`turno_id`) REFERENCES `turnos_caixa` (`id`),
  CONSTRAINT `pagamentos_ibfk_4` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos` (`id`),
  CONSTRAINT `pagamentos_ibfk_5` FOREIGN KEY (`turno_id`) REFERENCES `turnos_caixa` (`id`),
  CONSTRAINT `pagamentos_ibfk_6` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pagamentos`
--

LOCK TABLES `pagamentos` WRITE;
/*!40000 ALTER TABLE `pagamentos` DISABLE KEYS */;
/*!40000 ALTER TABLE `pagamentos` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-07-02 18:21:07
