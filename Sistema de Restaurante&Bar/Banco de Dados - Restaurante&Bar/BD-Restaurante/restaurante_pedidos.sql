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
-- Table structure for table `pedidos`
--

DROP TABLE IF EXISTS `pedidos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pedidos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nome_cliente` varchar(100) DEFAULT NULL,
  `item` varchar(100) DEFAULT NULL,
  `valor_total` decimal(10,2) DEFAULT NULL,
  `status` enum('pendente','pago','cancelado','preparando','confirmado','pronto') NOT NULL DEFAULT 'pendente',
  `hora` datetime DEFAULT CURRENT_TIMESTAMP,
  `mesa_nome` varchar(50) DEFAULT NULL,
  `mesa_numero` int DEFAULT NULL,
  `prato` varchar(100) DEFAULT NULL,
  `bebida` varchar(100) DEFAULT NULL,
  `preco` decimal(10,2) DEFAULT NULL,
  `data_hora` datetime DEFAULT CURRENT_TIMESTAMP,
  `estado` varchar(20) NOT NULL DEFAULT 'ativo',
  `cliente_telefone` varchar(20) DEFAULT NULL,
  `cliente_endereco` varchar(20) DEFAULT NULL,
  `observacoes` text,
  `localizacao_lat` varchar(20) DEFAULT NULL,
  `localizacao_lng` varchar(20) DEFAULT NULL,
  `distancia_km` varchar(20) DEFAULT NULL,
  `data_pedido` datetime NOT NULL,
  `data_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `cliente_id` int DEFAULT NULL,
  `usuario_id` int NOT NULL,
  `forma_pagamento` enum('dinheiro','cartao_credito','cartao_debito','celular','transferencia') DEFAULT NULL,
  `data_entrega` datetime DEFAULT NULL,
  `codigo_pedido` varchar(20) DEFAULT NULL,
  `mesa_id` int DEFAULT NULL,
  `desconto` decimal(10,2) DEFAULT '0.00',
  `valor_final` decimal(10,2) DEFAULT NULL,
  `metodo_pagamento` enum('dinheiro','cartao_credito','cartao_debito','pix','transferencia','outro') NOT NULL,
  `endereco_entrega` text,
  `taxa_entrega` decimal(10,2) DEFAULT '0.00',
  `data_confirmacao` datetime DEFAULT NULL,
  `data_preparacao` datetime DEFAULT NULL,
  `data_pronto` datetime DEFAULT NULL,
  `data_cancelamento` datetime DEFAULT NULL,
  `motivo_cancelamento` text,
  `responsavel_id` int DEFAULT NULL COMMENT 'Usuário responsável pelo pedido',
  `tipo_pedido` varchar(20) DEFAULT NULL,
  `produto_id` int DEFAULT NULL,
  `quantidade` int DEFAULT NULL,
  `funcionario_balcao_id` int DEFAULT NULL COMMENT 'Funcionário do balcão que confirmou',
  `ocupantes` int DEFAULT '1',
  `total_pago` decimal(10,2) DEFAULT '0.00',
  `item_id` int NOT NULL,
  `tipo_cardapio` enum('dia','bar') NOT NULL,
  `preco_unitario` decimal(10,2) NOT NULL,
  `turno_id` int NOT NULL,
  `troco` decimal(10,2) DEFAULT NULL,
  `data_pagamento` datetime DEFAULT NULL,
  `valor_pago` decimal(10,2) DEFAULT NULL,
  `acrescimo` decimal(10,2) NOT NULL DEFAULT '0.00',
  `observacoes_pagamento` text,
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo_pedido` (`codigo_pedido`),
  KEY `usuario_id` (`usuario_id`),
  KEY `fk_pedidos_responsavel` (`responsavel_id`),
  KEY `funcionario_balcao_id` (`funcionario_balcao_id`),
  KEY `idx_pedidos_status` (`status`),
  KEY `idx_pedidos_data` (`data_pedido`),
  KEY `idx_pedidos_cliente` (`cliente_id`),
  KEY `idx_pedidos_mesa` (`mesa_id`),
  KEY `idx_pedidos_codigo` (`codigo_pedido`),
  KEY `turno_id` (`turno_id`),
  KEY `codigo_pedido_2` (`codigo_pedido`),
  KEY `status` (`status`),
  KEY `data_pedido` (`data_pedido`),
  CONSTRAINT `fk_pedidos_responsavel` FOREIGN KEY (`responsavel_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `pedidos_ibfk_1` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
  CONSTRAINT `pedidos_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `pedidos_ibfk_3` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
  CONSTRAINT `pedidos_ibfk_4` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `pedidos_ibfk_5` FOREIGN KEY (`funcionario_balcao_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `pedidos_ibfk_6` FOREIGN KEY (`turno_id`) REFERENCES `turnos_caixa` (`id`),
  CONSTRAINT `pedidos_ibfk_7` FOREIGN KEY (`mesa_id`) REFERENCES `mesas` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pedidos`
--

LOCK TABLES `pedidos` WRITE;
/*!40000 ALTER TABLE `pedidos` DISABLE KEYS */;
INSERT INTO `pedidos` VALUES (1,NULL,NULL,120.00,'pago','2025-06-27 18:48:11',NULL,NULL,NULL,NULL,NULL,'2025-06-27 18:48:11','ativo',NULL,NULL,NULL,NULL,NULL,NULL,'2025-06-27 18:48:11','2025-06-27 16:54:22',NULL,10,'dinheiro',NULL,NULL,NULL,0.00,NULL,'dinheiro',NULL,0.00,NULL,NULL,NULL,NULL,NULL,NULL,'balcao',NULL,1,NULL,1,0.00,2,'dia',120.00,3,0.00,'2025-06-27 18:54:22',120.00,0.00,NULL),(2,NULL,NULL,180.00,'pago','2025-06-27 18:55:30',NULL,NULL,NULL,NULL,NULL,'2025-06-27 18:55:30','ativo',NULL,NULL,NULL,NULL,NULL,NULL,'2025-06-27 18:55:30','2025-06-27 16:56:57',NULL,10,'dinheiro',NULL,NULL,NULL,0.00,NULL,'dinheiro',NULL,0.00,NULL,NULL,NULL,NULL,NULL,NULL,'balcao',NULL,2,NULL,1,0.00,3,'bar',90.00,3,0.00,'2025-06-27 18:56:57',180.00,0.00,NULL),(3,NULL,NULL,660.00,'confirmado','2025-06-28 07:29:33',NULL,NULL,NULL,NULL,NULL,'2025-06-28 07:29:33','ativo',NULL,NULL,NULL,NULL,NULL,NULL,'2025-06-28 07:29:33','2025-06-28 06:43:41',NULL,10,NULL,NULL,NULL,NULL,0.00,660.00,'dinheiro',NULL,0.00,'2025-06-28 08:43:41',NULL,NULL,NULL,NULL,10,'balcao',NULL,3,NULL,1,0.00,3,'dia',220.00,3,NULL,NULL,NULL,0.00,NULL),(4,NULL,NULL,360.00,'pago','2025-06-28 07:31:06',NULL,NULL,NULL,NULL,NULL,'2025-06-28 07:31:06','ativo',NULL,NULL,NULL,NULL,NULL,NULL,'2025-06-28 07:31:06','2025-06-28 05:32:52',NULL,10,'dinheiro',NULL,NULL,NULL,0.00,NULL,'dinheiro',NULL,0.00,NULL,NULL,NULL,NULL,NULL,NULL,'balcao',NULL,4,NULL,1,0.00,4,'bar',90.00,4,140.00,'2025-06-28 07:32:52',500.00,0.00,NULL),(5,NULL,NULL,280.00,'confirmado','2025-06-28 08:51:04',NULL,NULL,NULL,NULL,NULL,'2025-06-28 08:51:04','ativo',NULL,NULL,NULL,NULL,NULL,NULL,'2025-06-28 08:51:04','2025-06-28 06:59:31',NULL,10,NULL,NULL,NULL,NULL,0.00,280.00,'dinheiro',NULL,0.00,'2025-06-28 08:59:31',NULL,NULL,NULL,NULL,10,NULL,NULL,2,NULL,1,0.00,2,'bar',140.00,4,NULL,NULL,NULL,0.00,NULL),(6,NULL,NULL,540.00,'confirmado','2025-06-28 09:05:55',NULL,NULL,NULL,NULL,NULL,'2025-06-28 09:05:55','ativo',NULL,NULL,NULL,NULL,NULL,NULL,'2025-06-28 09:05:55','2025-06-28 07:12:17',NULL,10,NULL,NULL,NULL,NULL,0.00,540.00,'dinheiro',NULL,0.00,'2025-06-28 09:12:17',NULL,NULL,NULL,NULL,10,NULL,NULL,6,NULL,1,0.00,3,'bar',90.00,4,NULL,NULL,NULL,0.00,''),(7,NULL,NULL,360.00,'confirmado','2025-06-28 09:13:34',NULL,NULL,NULL,NULL,NULL,'2025-06-28 09:13:34','ativo',NULL,NULL,NULL,NULL,NULL,NULL,'2025-06-28 09:13:34','2025-06-28 07:13:50',NULL,10,NULL,NULL,NULL,NULL,0.00,360.00,'cartao_debito',NULL,0.00,'2025-06-28 09:13:50',NULL,NULL,NULL,NULL,10,NULL,NULL,4,NULL,1,0.00,4,'bar',90.00,4,NULL,NULL,NULL,0.00,''),(8,NULL,NULL,240.00,'confirmado','2025-06-28 09:15:00',NULL,NULL,NULL,NULL,NULL,'2025-06-28 09:15:00','ativo',NULL,NULL,NULL,NULL,NULL,NULL,'2025-06-28 09:15:00','2025-06-28 07:15:19',NULL,10,NULL,NULL,NULL,NULL,0.00,240.00,'transferencia',NULL,0.00,'2025-06-28 09:15:19',NULL,NULL,NULL,NULL,10,NULL,NULL,3,NULL,1,0.00,4,'dia',80.00,4,NULL,NULL,NULL,0.00,''),(9,NULL,NULL,840.00,'confirmado','2025-06-28 09:16:29',NULL,NULL,NULL,NULL,NULL,'2025-06-28 09:16:29','ativo',NULL,NULL,NULL,NULL,NULL,NULL,'2025-06-28 09:16:29','2025-06-28 07:16:59',NULL,10,NULL,NULL,NULL,NULL,0.00,840.00,'outro',NULL,0.00,'2025-06-28 09:16:59',NULL,NULL,NULL,NULL,10,NULL,NULL,7,NULL,1,0.00,2,'dia',120.00,4,NULL,NULL,NULL,0.00,'E-Mola'),(10,NULL,NULL,660.00,'confirmado','2025-06-28 09:17:52',NULL,NULL,NULL,NULL,NULL,'2025-06-28 09:17:52','ativo',NULL,NULL,NULL,NULL,NULL,NULL,'2025-06-28 09:17:52','2025-06-28 07:18:07',NULL,10,NULL,NULL,NULL,NULL,0.00,660.00,'cartao_credito',NULL,0.00,'2025-06-28 09:18:07',NULL,NULL,NULL,NULL,10,NULL,NULL,3,NULL,1,0.00,3,'dia',220.00,4,NULL,NULL,NULL,0.00,'');
/*!40000 ALTER TABLE `pedidos` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-07-02 18:21:16
