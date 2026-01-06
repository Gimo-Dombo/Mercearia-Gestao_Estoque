CREATE DATABASE  IF NOT EXISTS `transporte` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;
USE `transporte`;
-- MySQL dump 10.13  Distrib 8.0.38, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: transporte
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
-- Table structure for table `associacoes`
--

DROP TABLE IF EXISTS `associacoes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `associacoes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `viatura_id` int NOT NULL,
  `motorista_id` int NOT NULL,
  `cobrador_id` int NOT NULL,
  `rota_id` int NOT NULL,
  `data_associacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `status` enum('ativa','inativa','suspensa') DEFAULT 'ativa',
  `observacoes` text,
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_associacao` (`viatura_id`,`motorista_id`,`cobrador_id`,`rota_id`),
  KEY `motorista_id` (`motorista_id`),
  KEY `cobrador_id` (`cobrador_id`),
  KEY `rota_id` (`rota_id`),
  CONSTRAINT `associacoes_ibfk_1` FOREIGN KEY (`viatura_id`) REFERENCES `viaturas` (`id`),
  CONSTRAINT `associacoes_ibfk_2` FOREIGN KEY (`motorista_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `associacoes_ibfk_3` FOREIGN KEY (`cobrador_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `associacoes_ibfk_4` FOREIGN KEY (`rota_id`) REFERENCES `rota` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `associacoes`
--

LOCK TABLES `associacoes` WRITE;
/*!40000 ALTER TABLE `associacoes` DISABLE KEYS */;
/*!40000 ALTER TABLE `associacoes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `associacoes_cobradores`
--

DROP TABLE IF EXISTS `associacoes_cobradores`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `associacoes_cobradores` (
  `id` int NOT NULL AUTO_INCREMENT,
  `cobrador_id` int NOT NULL,
  `viatura_id` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `cobrador_id` (`cobrador_id`),
  KEY `viatura_id` (`viatura_id`),
  CONSTRAINT `associacoes_cobradores_ibfk_1` FOREIGN KEY (`cobrador_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `associacoes_cobradores_ibfk_2` FOREIGN KEY (`viatura_id`) REFERENCES `veiculos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `associacoes_cobradores`
--

LOCK TABLES `associacoes_cobradores` WRITE;
/*!40000 ALTER TABLE `associacoes_cobradores` DISABLE KEYS */;
/*!40000 ALTER TABLE `associacoes_cobradores` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `atividades`
--

DROP TABLE IF EXISTS `atividades`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `atividades` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `descricao` text COLLATE utf8mb4_general_ci NOT NULL,
  `data_criacao` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `atividaded` varchar(500) COLLATE utf8mb4_general_ci DEFAULT '',
  `data_atividaded` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `tipo_acao` enum('cadastro','edicao','exclusao','login','logout','relatorio','sistema') COLLATE utf8mb4_general_ci DEFAULT 'sistema',
  `modulo` enum('usuarios','motoristas','veiculos','rotas','financeiro','sistema') COLLATE utf8mb4_general_ci DEFAULT 'sistema',
  `ip_address` varchar(45) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_general_ci,
  `data_atividade` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `atividades_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `atividades_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `atividades`
--

LOCK TABLES `atividades` WRITE;
/*!40000 ALTER TABLE `atividades` DISABLE KEYS */;
INSERT INTO `atividades` VALUES (1,12,'Cadastro de motorista finalizado','2025-09-03 16:09:42','','2025-09-03 16:09:42','sistema','sistema',NULL,NULL,NULL),(2,16,'Cadastro de motorista finalizado','2025-09-05 14:30:47','','2025-09-05 14:30:47','sistema','sistema',NULL,NULL,NULL);
/*!40000 ALTER TABLE `atividades` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `avaliacoes`
--

DROP TABLE IF EXISTS `avaliacoes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `avaliacoes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int DEFAULT NULL,
  `viagem_id` int DEFAULT NULL,
  `nota` int DEFAULT NULL,
  `comentario` text COLLATE utf8mb4_general_ci,
  `data_avaliacao` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `viagem_id` (`viagem_id`),
  CONSTRAINT `avaliacoes_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `avaliacoes_ibfk_2` FOREIGN KEY (`viagem_id`) REFERENCES `viagens` (`id`),
  CONSTRAINT `avaliacoes_chk_1` CHECK ((`nota` between 1 and 5))
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `avaliacoes`
--

LOCK TABLES `avaliacoes` WRITE;
/*!40000 ALTER TABLE `avaliacoes` DISABLE KEYS */;
INSERT INTO `avaliacoes` VALUES (1,NULL,NULL,4,'dd','2025-01-06 18:01:29');
/*!40000 ALTER TABLE `avaliacoes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bairros`
--

DROP TABLE IF EXISTS `bairros`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bairros` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nome` varchar(255) NOT NULL,
  `codigo` varchar(50) DEFAULT NULL,
  `municipio` varchar(100) DEFAULT 'Maputo',
  `distrito` varchar(100) DEFAULT NULL,
  `zona` enum('urbana','suburbana','rural') DEFAULT 'urbana',
  `populacao_estimada` int DEFAULT NULL,
  `area` decimal(10,2) DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `terminal_referencia` int DEFAULT NULL,
  `status` enum('ativo','inativo') DEFAULT 'ativo',
  `observacoes` text,
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo` (`codigo`),
  KEY `idx_bairros_nome` (`nome`),
  KEY `idx_bairros_municipio` (`municipio`),
  KEY `idx_bairros_status` (`status`),
  KEY `idx_bairros_terminal` (`terminal_referencia`),
  CONSTRAINT `bairros_ibfk_1` FOREIGN KEY (`terminal_referencia`) REFERENCES `terminais` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=303 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bairros`
--

LOCK TABLES `bairros` WRITE;
/*!40000 ALTER TABLE `bairros` DISABLE KEYS */;
INSERT INTO `bairros` VALUES (1,'Alto Maé',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,2,'ativo',NULL,'2025-09-03 15:25:26','2025-09-03 15:25:26'),(2,'Central B',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,2,'ativo',NULL,'2025-09-03 15:25:26','2025-09-03 15:25:26'),(3,'Chamanculo',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,1,'ativo',NULL,'2025-09-03 15:25:26','2025-09-03 15:25:26'),(4,'Costa do Sol',NULL,'Maputo',NULL,'suburbana',NULL,NULL,NULL,NULL,4,'ativo',NULL,'2025-09-03 15:25:26','2025-09-03 15:25:26'),(5,'Ferroviário',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,3,'ativo',NULL,'2025-09-03 15:25:26','2025-09-03 15:25:26'),(6,'Hulene',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,3,'ativo',NULL,'2025-09-03 15:25:26','2025-09-03 15:25:26'),(7,'Laulane',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,1,'ativo',NULL,'2025-09-03 15:25:26','2025-09-03 15:25:26'),(8,'Magoanine',NULL,'Maputo',NULL,'suburbana',NULL,NULL,NULL,NULL,4,'ativo',NULL,'2025-09-03 15:25:26','2025-09-03 15:25:26'),(9,'Malhangalene',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,2,'ativo',NULL,'2025-09-03 15:25:26','2025-09-03 15:25:26'),(10,'Maxaquene',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,3,'ativo',NULL,'2025-09-03 15:25:26','2025-09-03 15:25:26'),(11,'Polana',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,2,'ativo',NULL,'2025-09-03 15:25:26','2025-09-03 15:25:26'),(12,'Sommerschield',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,2,'ativo',NULL,'2025-09-03 15:25:26','2025-09-03 15:25:26'),(13,'Zimpeto',NULL,'Maputo',NULL,'suburbana',NULL,NULL,NULL,NULL,1,'ativo',NULL,'2025-09-03 15:25:26','2025-09-03 15:25:26'),(164,'Alto Maé',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,2,'ativo',NULL,'2025-09-03 15:33:59','2025-09-03 15:33:59'),(165,'Central B',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,2,'ativo',NULL,'2025-09-03 15:33:59','2025-09-03 15:33:59'),(166,'Chamanculo',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,1,'ativo',NULL,'2025-09-03 15:33:59','2025-09-03 15:33:59'),(167,'Costa do Sol',NULL,'Maputo',NULL,'suburbana',NULL,NULL,NULL,NULL,4,'ativo',NULL,'2025-09-03 15:33:59','2025-09-03 15:33:59'),(168,'Ferroviário',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,3,'ativo',NULL,'2025-09-03 15:33:59','2025-09-03 15:33:59'),(169,'Hulene',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,3,'ativo',NULL,'2025-09-03 15:33:59','2025-09-03 15:33:59'),(170,'Laulane',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,1,'ativo',NULL,'2025-09-03 15:33:59','2025-09-03 15:33:59'),(171,'Magoanine',NULL,'Maputo',NULL,'suburbana',NULL,NULL,NULL,NULL,4,'ativo',NULL,'2025-09-03 15:33:59','2025-09-03 15:33:59'),(172,'Malhangalene',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,2,'ativo',NULL,'2025-09-03 15:33:59','2025-09-03 15:33:59'),(173,'Maxaquene',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,3,'ativo',NULL,'2025-09-03 15:33:59','2025-09-03 15:33:59'),(174,'Polana',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,2,'ativo',NULL,'2025-09-03 15:33:59','2025-09-03 15:33:59'),(175,'Sommerschield',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,2,'ativo',NULL,'2025-09-03 15:33:59','2025-09-03 15:33:59'),(176,'Zimpeto',NULL,'Maputo',NULL,'suburbana',NULL,NULL,NULL,NULL,1,'ativo',NULL,'2025-09-03 15:33:59','2025-09-03 15:33:59'),(204,'3 de Fevereiro',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,1,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(205,'25 de Junho',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,3,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(206,'Aeroporto',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,4,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(207,'Albazine',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,5,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(208,'Bagamoio',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,2,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(209,'Bairro dos Pescadores',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,10,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(210,'Belo Horizonte',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,6,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(211,'Benfica',NULL,'Maputo',NULL,'suburbana',NULL,NULL,NULL,NULL,5,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(212,'Chaimite',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,7,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(213,'Chamissava',NULL,'Maputo',NULL,'suburbana',NULL,NULL,NULL,NULL,8,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(214,'Changanine',NULL,'Maputo',NULL,'suburbana',NULL,NULL,NULL,NULL,9,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(215,'Chiango',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,3,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(216,'Chinhambanine',NULL,'Maputo',NULL,'suburbana',NULL,NULL,NULL,NULL,10,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(217,'Chipangara',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,4,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(218,'Coop',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,5,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(219,'Costa do Sol',NULL,'Maputo',NULL,'suburbana',NULL,NULL,NULL,NULL,11,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(220,'Denhaven',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,12,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(221,'Esturro',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,13,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(222,'Fomento',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,14,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(223,'George Dimitrov',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,15,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(224,'Guadalupe',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,1,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(225,'Inhagóia',NULL,'Maputo',NULL,'suburbana',NULL,NULL,NULL,NULL,2,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(226,'Jardim',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,3,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(227,'Josina Machel',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,4,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(228,'Julius Nyerere',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,5,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(229,'KaMavota',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,6,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(230,'KaMaxakeni',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,7,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(231,'KaMpfumo',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,8,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(232,'KaMubukwana',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,9,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(233,'KaNyaka',NULL,'Maputo',NULL,'rural',NULL,NULL,NULL,NULL,10,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(234,'KaTembe',NULL,'Maputo',NULL,'suburbana',NULL,NULL,NULL,NULL,11,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(235,'KaTembe Central',NULL,'Maputo',NULL,'suburbana',NULL,NULL,NULL,NULL,12,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(236,'Lhanguene',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,13,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(237,'Luís Cabral',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,14,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(238,'Macia',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,15,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(239,'Malhazine',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,1,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(240,'Manhiça',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,2,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(241,'Marconi',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,3,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(242,'Mati',NULL,'Maputo',NULL,'suburbana',NULL,NULL,NULL,NULL,4,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(243,'Mavalane',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,5,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(244,'Maxaquene',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,6,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(245,'Minkadjuine',NULL,'Maputo',NULL,'suburbana',NULL,NULL,NULL,NULL,7,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(246,'Museu',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,8,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(247,'Ndlavela',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,9,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(248,'Nova Cidade',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,10,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(249,'Nova Vida',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,11,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(250,'Nsalene',NULL,'Maputo',NULL,'suburbana',NULL,NULL,NULL,NULL,12,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(251,'Pequenos Libombos',NULL,'Maputo',NULL,'suburbana',NULL,NULL,NULL,NULL,13,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(252,'Picoco',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,14,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(253,'Ponta Gea',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,15,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(254,'Porto de Maputo',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,1,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(255,'Salazar',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,2,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(256,'Santa Maria',NULL,'Maputo',NULL,'suburbana',NULL,NULL,NULL,NULL,3,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(257,'São Damaso',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,4,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(258,'Sao José',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,5,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(259,'SOMASCO',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,6,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(260,'T3',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,7,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(261,'Taqwa',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,8,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(262,'Tchumene',NULL,'Maputo',NULL,'suburbana',NULL,NULL,NULL,NULL,9,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(263,'Tchumene',NULL,'Maputo',NULL,'suburbana',NULL,NULL,NULL,NULL,10,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(264,'Triunfo',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,11,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(265,'Tsalala',NULL,'Maputo',NULL,'suburbana',NULL,NULL,NULL,NULL,12,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(266,'Unidade',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,13,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(267,'Urbanização',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,14,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(268,'Xipamanine',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,15,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(269,'Zona Branca',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,1,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(270,'Zona Verde',NULL,'Maputo',NULL,'urbana',NULL,NULL,NULL,NULL,2,'ativo',NULL,'2025-09-03 15:36:27','2025-09-03 15:36:27'),(271,'Matola A',NULL,'Matola',NULL,'urbana',NULL,NULL,NULL,NULL,6,'ativo',NULL,'2025-09-03 15:36:40','2025-09-03 15:36:40'),(272,'Matola B',NULL,'Matola',NULL,'urbana',NULL,NULL,NULL,NULL,6,'ativo',NULL,'2025-09-03 15:36:40','2025-09-03 15:36:40'),(273,'Matola C',NULL,'Matola',NULL,'urbana',NULL,NULL,NULL,NULL,6,'ativo',NULL,'2025-09-03 15:36:40','2025-09-03 15:36:40'),(274,'Matola Rio',NULL,'Matola',NULL,'urbana',NULL,NULL,NULL,NULL,6,'ativo',NULL,'2025-09-03 15:36:40','2025-09-03 15:36:40'),(275,'Machava',NULL,'Matola',NULL,'urbana',NULL,NULL,NULL,NULL,7,'ativo',NULL,'2025-09-03 15:36:40','2025-09-03 15:36:40'),(276,'Machava Sede',NULL,'Matola',NULL,'urbana',NULL,NULL,NULL,NULL,7,'ativo',NULL,'2025-09-03 15:36:40','2025-09-03 15:36:40'),(277,'Machava 2',NULL,'Matola',NULL,'urbana',NULL,NULL,NULL,NULL,7,'ativo',NULL,'2025-09-03 15:36:40','2025-09-03 15:36:40'),(278,'Machava 3',NULL,'Matola',NULL,'urbana',NULL,NULL,NULL,NULL,7,'ativo',NULL,'2025-09-03 15:36:40','2025-09-03 15:36:40'),(279,'Infulene',NULL,'Matola',NULL,'suburbana',NULL,NULL,NULL,NULL,6,'ativo',NULL,'2025-09-03 15:36:40','2025-09-03 15:36:40'),(280,'Liberdade',NULL,'Matola',NULL,'urbana',NULL,NULL,NULL,NULL,6,'ativo',NULL,'2025-09-03 15:36:40','2025-09-03 15:36:40'),(281,'Mahanhane',NULL,'Matola',NULL,'urbana',NULL,NULL,NULL,NULL,6,'ativo',NULL,'2025-09-03 15:36:40','2025-09-03 15:36:40'),(282,'Magoanine',NULL,'Matola',NULL,'suburbana',NULL,NULL,NULL,NULL,6,'ativo',NULL,'2025-09-03 15:36:40','2025-09-03 15:36:40'),(283,'Mbelene',NULL,'Matola',NULL,'urbana',NULL,NULL,NULL,NULL,6,'ativo',NULL,'2025-09-03 15:36:40','2025-09-03 15:36:40'),(284,'Nkobe',NULL,'Matola',NULL,'urbana',NULL,NULL,NULL,NULL,6,'ativo',NULL,'2025-09-03 15:36:40','2025-09-03 15:36:40'),(285,'Tembe',NULL,'Matola',NULL,'urbana',NULL,NULL,NULL,NULL,6,'ativo',NULL,'2025-09-03 15:36:40','2025-09-03 15:36:40'),(286,'Xhanzile',NULL,'Matola',NULL,'urbana',NULL,NULL,NULL,NULL,6,'ativo',NULL,'2025-09-03 15:36:40','2025-09-03 15:36:40'),(287,'Marracuene Sede',NULL,'Marracuene',NULL,'urbana',NULL,NULL,NULL,NULL,9,'ativo',NULL,'2025-09-03 15:36:47','2025-09-03 15:36:47'),(288,'Muntanhane',NULL,'Marracuene',NULL,'rural',NULL,NULL,NULL,NULL,9,'ativo',NULL,'2025-09-03 15:36:47','2025-09-03 15:36:47'),(289,'Costa do Sol',NULL,'Marracuene',NULL,'suburbana',NULL,NULL,NULL,NULL,9,'ativo',NULL,'2025-09-03 15:36:47','2025-09-03 15:36:47'),(290,'Macandze',NULL,'Marracuene',NULL,'rural',NULL,NULL,NULL,NULL,9,'ativo',NULL,'2025-09-03 15:36:47','2025-09-03 15:36:47'),(291,'Machadinho',NULL,'Marracuene',NULL,'rural',NULL,NULL,NULL,NULL,9,'ativo',NULL,'2025-09-03 15:36:47','2025-09-03 15:36:47'),(292,'Mazivila',NULL,'Marracuene',NULL,'rural',NULL,NULL,NULL,NULL,9,'ativo',NULL,'2025-09-03 15:36:47','2025-09-03 15:36:47'),(293,'Nhaquene',NULL,'Marracuene',NULL,'rural',NULL,NULL,NULL,NULL,9,'ativo',NULL,'2025-09-03 15:36:47','2025-09-03 15:36:47'),(294,'Taninga',NULL,'Marracuene',NULL,'rural',NULL,NULL,NULL,NULL,9,'ativo',NULL,'2025-09-03 15:36:47','2025-09-03 15:36:47'),(295,'Boane Sede',NULL,'Boane',NULL,'urbana',NULL,NULL,NULL,NULL,8,'ativo',NULL,'2025-09-03 15:36:53','2025-09-03 15:36:53'),(296,'Matuza',NULL,'Boane',NULL,'rural',NULL,NULL,NULL,NULL,8,'ativo',NULL,'2025-09-03 15:36:53','2025-09-03 15:36:53'),(297,'Messaquene',NULL,'Boane',NULL,'rural',NULL,NULL,NULL,NULL,8,'ativo',NULL,'2025-09-03 15:36:53','2025-09-03 15:36:53'),(298,'Muntanhane',NULL,'Boane',NULL,'rural',NULL,NULL,NULL,NULL,8,'ativo',NULL,'2025-09-03 15:36:53','2025-09-03 15:36:53'),(299,'Nhaumbe',NULL,'Boane',NULL,'rural',NULL,NULL,NULL,NULL,8,'ativo',NULL,'2025-09-03 15:36:53','2025-09-03 15:36:53'),(300,'Picoco 1',NULL,'Boane',NULL,'rural',NULL,NULL,NULL,NULL,8,'ativo',NULL,'2025-09-03 15:36:53','2025-09-03 15:36:53'),(301,'Picoco 2',NULL,'Boane',NULL,'rural',NULL,NULL,NULL,NULL,8,'ativo',NULL,'2025-09-03 15:36:53','2025-09-03 15:36:53'),(302,'Saíde',NULL,'Boane',NULL,'rural',NULL,NULL,NULL,NULL,8,'ativo',NULL,'2025-09-03 15:36:53','2025-09-03 15:36:53');
/*!40000 ALTER TABLE `bairros` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `chats`
--

DROP TABLE IF EXISTS `chats`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `chats` (
  `id` int NOT NULL AUTO_INCREMENT,
  `remetente_id` int DEFAULT NULL,
  `destinatario_id` int DEFAULT NULL,
  `mensagem` text COLLATE utf8mb4_general_ci,
  `tipo` enum('texto','imagem','video','arquivo') COLLATE utf8mb4_general_ci DEFAULT 'texto',
  `criado_em` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `remetente_id` (`remetente_id`),
  KEY `destinatario_id` (`destinatario_id`),
  CONSTRAINT `chats_ibfk_1` FOREIGN KEY (`remetente_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `chats_ibfk_2` FOREIGN KEY (`destinatario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chats`
--

LOCK TABLES `chats` WRITE;
/*!40000 ALTER TABLE `chats` DISABLE KEYS */;
/*!40000 ALTER TABLE `chats` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cobradores`
--

DROP TABLE IF EXISTS `cobradores`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cobradores` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `turno` enum('manhã','tarde','noite') COLLATE utf8mb4_general_ci NOT NULL,
  `bairro` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `telefone_contato` varchar(20) COLLATE utf8mb4_general_ci NOT NULL,
  `foto_perfil` varchar(255) COLLATE utf8mb4_general_ci DEFAULT 'imagens/default.png',
  `viatura_id` int DEFAULT NULL,
  `nome` varchar(120) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `nuit` varchar(14) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status` enum('ativo','ferias','licenca','desligado','inativo') COLLATE utf8mb4_general_ci DEFAULT 'ativo',
  `data_cadastro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_nascimento` date DEFAULT NULL,
  `endereco` text COLLATE utf8mb4_general_ci,
  `bi_numero` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `bi_validade` date DEFAULT NULL,
  `terminal_trabalho` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `data_inicio_servico` date DEFAULT NULL,
  `salario_base` decimal(10,2) DEFAULT '0.00',
  `comissao_percentual` decimal(5,2) DEFAULT '0.00',
  `observacoes` text COLLATE utf8mb4_general_ci,
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `motorista_id` int DEFAULT NULL,
  `disponivel` tinyint(1) DEFAULT '1',
  `total_viagens` int DEFAULT '0',
  `avaliacao_media` decimal(3,2) DEFAULT '0.00',
  `data_associacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `usuario_id` (`usuario_id`),
  UNIQUE KEY `nuit` (`nuit`),
  UNIQUE KEY `bi_numero` (`bi_numero`),
  KEY `fk_cobradores_viatura` (`viatura_id`),
  KEY `idx_usuario` (`usuario_id`),
  KEY `idx_motorista` (`motorista_id`),
  CONSTRAINT `cobradores_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cobradores_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cobradores_ibfk_3` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cobradores_ibfk_4` FOREIGN KEY (`motorista_id`) REFERENCES `motoristas1` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_cobradores_viatura` FOREIGN KEY (`viatura_id`) REFERENCES `viaturas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_motorista_id` FOREIGN KEY (`motorista_id`) REFERENCES `motoristas1` (`id`),
  CONSTRAINT `viatura_motorista_id_fk` FOREIGN KEY (`motorista_id`) REFERENCES `motoristas1` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cobradores`
--

LOCK TABLES `cobradores` WRITE;
/*!40000 ALTER TABLE `cobradores` DISABLE KEYS */;
INSERT INTO `cobradores` VALUES (1,8,'manhã','','','',NULL,NULL,NULL,'ativo','2025-09-03 09:38:04',NULL,NULL,NULL,NULL,NULL,NULL,0.00,0.00,NULL,'2025-09-03 18:31:43','2025-09-03 18:31:43',NULL,1,0,0.00,'2025-09-04 11:48:05'),(2,14,'manhã','','','',NULL,NULL,NULL,'ativo','2025-09-03 09:38:04',NULL,NULL,NULL,NULL,NULL,NULL,0.00,0.00,NULL,'2025-09-03 18:31:43','2025-09-03 18:31:43',NULL,1,0,0.00,'2025-09-04 11:48:05');
/*!40000 ALTER TABLE `cobradores` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `despesas`
--

DROP TABLE IF EXISTS `despesas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `despesas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tarefa_id` int NOT NULL,
  `tipo` enum('combustivel','portagem','manutencao','outros') DEFAULT NULL,
  `descricao` varchar(200) DEFAULT NULL,
  `valor` decimal(10,2) NOT NULL,
  `data_despesa` date DEFAULT NULL,
  `comprovativo` varchar(255) DEFAULT NULL,
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `tarefa_id` (`tarefa_id`),
  CONSTRAINT `despesas_ibfk_1` FOREIGN KEY (`tarefa_id`) REFERENCES `tarefas` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `despesas`
--

LOCK TABLES `despesas` WRITE;
/*!40000 ALTER TABLE `despesas` DISABLE KEYS */;
/*!40000 ALTER TABLE `despesas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `embarques_desembarques`
--

DROP TABLE IF EXISTS `embarques_desembarques`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `embarques_desembarques` (
  `id` int NOT NULL AUTO_INCREMENT,
  `rota_id` int DEFAULT NULL,
  `parada` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `horario` datetime DEFAULT NULL,
  `passageiros_embarcados` int DEFAULT NULL,
  `passageiros_desembarcados` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `rota_id` (`rota_id`),
  CONSTRAINT `embarques_desembarques_ibfk_1` FOREIGN KEY (`rota_id`) REFERENCES `rotas` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `embarques_desembarques`
--

LOCK TABLES `embarques_desembarques` WRITE;
/*!40000 ALTER TABLE `embarques_desembarques` DISABLE KEYS */;
/*!40000 ALTER TABLE `embarques_desembarques` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `feedback`
--

DROP TABLE IF EXISTS `feedback`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `feedback` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int DEFAULT NULL,
  `tarefa_id` int DEFAULT NULL,
  `avaliacao` int DEFAULT NULL,
  `comentario` text COLLATE utf8mb4_general_ci,
  `data_feedback` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `tarefa_id` (`tarefa_id`),
  CONSTRAINT `feedback_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `feedback_ibfk_2` FOREIGN KEY (`tarefa_id`) REFERENCES `tarefas` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `feedback`
--

LOCK TABLES `feedback` WRITE;
/*!40000 ALTER TABLE `feedback` DISABLE KEYS */;
/*!40000 ALTER TABLE `feedback` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `historico_motoristas`
--

DROP TABLE IF EXISTS `historico_motoristas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `historico_motoristas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `motorista_id` int NOT NULL,
  `acao` enum('cadastro','edicao','suspensao','reativacao','avaliacao') NOT NULL,
  `detalhes` text,
  `usuario_alteracao` int DEFAULT NULL,
  `data_registro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `ip_registro` varchar(45) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `motorista_id` (`motorista_id`),
  KEY `usuario_alteracao` (`usuario_alteracao`),
  CONSTRAINT `historico_motoristas_ibfk_1` FOREIGN KEY (`motorista_id`) REFERENCES `motoristas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `historico_motoristas_ibfk_2` FOREIGN KEY (`usuario_alteracao`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `historico_motoristas`
--

LOCK TABLES `historico_motoristas` WRITE;
/*!40000 ALTER TABLE `historico_motoristas` DISABLE KEYS */;
/*!40000 ALTER TABLE `historico_motoristas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `historico_tarefas`
--

DROP TABLE IF EXISTS `historico_tarefas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `historico_tarefas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tarefa_id` int NOT NULL,
  `campo_alterado` varchar(100) NOT NULL,
  `valor_antigo` text,
  `valor_novo` text,
  `usuario_alteracao` int DEFAULT NULL,
  `data_alteracao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `tipo_alteracao` enum('criacao','edicao','exclusao','status','prioridade') DEFAULT 'edicao',
  PRIMARY KEY (`id`),
  KEY `tarefa_id` (`tarefa_id`),
  KEY `usuario_alteracao` (`usuario_alteracao`),
  CONSTRAINT `historico_tarefas_ibfk_1` FOREIGN KEY (`tarefa_id`) REFERENCES `tarefas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `historico_tarefas_ibfk_2` FOREIGN KEY (`usuario_alteracao`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `historico_tarefas`
--

LOCK TABLES `historico_tarefas` WRITE;
/*!40000 ALTER TABLE `historico_tarefas` DISABLE KEYS */;
/*!40000 ALTER TABLE `historico_tarefas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `historico_veiculos`
--

DROP TABLE IF EXISTS `historico_veiculos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `historico_veiculos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `viatura_id` int NOT NULL,
  `acao` enum('criacao','edicao','exclusao','manutencao','venda','transferencia','sinistro') NOT NULL,
  `detalhes` text NOT NULL,
  `usuario_id` int NOT NULL,
  `data_registro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `ip_registro` varchar(45) DEFAULT NULL,
  `user_agent` text,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `idx_viatura_id` (`viatura_id`),
  CONSTRAINT `fk_historico_viaturas` FOREIGN KEY (`viatura_id`) REFERENCES `viaturas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `historico_veiculos_ibfk_1` FOREIGN KEY (`viatura_id`) REFERENCES `veiculos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `historico_veiculos_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `historico_veiculos`
--

LOCK TABLES `historico_veiculos` WRITE;
/*!40000 ALTER TABLE `historico_veiculos` DISABLE KEYS */;
/*!40000 ALTER TABLE `historico_veiculos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `historico_viagens`
--

DROP TABLE IF EXISTS `historico_viagens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `historico_viagens` (
  `id` int NOT NULL AUTO_INCREMENT,
  `motorista_id` int NOT NULL,
  `data_viagem` date NOT NULL,
  `origem` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `destino` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`id`),
  KEY `motorista_id` (`motorista_id`),
  CONSTRAINT `historico_viagens_ibfk_1` FOREIGN KEY (`motorista_id`) REFERENCES `motoristas1` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `historico_viagens`
--

LOCK TABLES `historico_viagens` WRITE;
/*!40000 ALTER TABLE `historico_viagens` DISABLE KEYS */;
/*!40000 ALTER TABLE `historico_viagens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `horarios_rota`
--

DROP TABLE IF EXISTS `horarios_rota`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `horarios_rota` (
  `id` int NOT NULL AUTO_INCREMENT,
  `rota_id` int NOT NULL,
  `viatura_id` int NOT NULL,
  `horario_partida` time NOT NULL,
  `horario_chegada_estimado` time NOT NULL,
  `dias_semana` set('seg','ter','qua','qui','sex','sab','dom') NOT NULL,
  `status` enum('ativo','inativo') DEFAULT 'ativo',
  PRIMARY KEY (`id`),
  KEY `idx_rota_dias` (`rota_id`,`dias_semana`),
  KEY `idx_viatura` (`viatura_id`),
  CONSTRAINT `horarios_rota_ibfk_1` FOREIGN KEY (`rota_id`) REFERENCES `rota` (`id`) ON DELETE CASCADE,
  CONSTRAINT `horarios_rota_ibfk_2` FOREIGN KEY (`viatura_id`) REFERENCES `viaturas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `horarios_rota`
--

LOCK TABLES `horarios_rota` WRITE;
/*!40000 ALTER TABLE `horarios_rota` DISABLE KEYS */;
/*!40000 ALTER TABLE `horarios_rota` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `localizacoes`
--

DROP TABLE IF EXISTS `localizacoes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `localizacoes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int DEFAULT NULL,
  `viatura_id` int DEFAULT NULL,
  `latitude` decimal(10,8) NOT NULL,
  `longitude` decimal(11,8) NOT NULL,
  `velocidade` decimal(5,2) DEFAULT '0.00',
  `direcao` decimal(5,2) DEFAULT '0.00',
  `precisao` decimal(5,2) DEFAULT '0.00',
  `ultima_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_localizacao` (`latitude`,`longitude`),
  KEY `idx_usuario` (`usuario_id`),
  KEY `idx_viatura` (`viatura_id`),
  KEY `idx_atualizacao` (`ultima_atualizacao`),
  CONSTRAINT `localizacoes_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `localizacoes_ibfk_2` FOREIGN KEY (`viatura_id`) REFERENCES `viaturas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `localizacoes`
--

LOCK TABLES `localizacoes` WRITE;
/*!40000 ALTER TABLE `localizacoes` DISABLE KEYS */;
/*!40000 ALTER TABLE `localizacoes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `localizacoes_viaturas`
--

DROP TABLE IF EXISTS `localizacoes_viaturas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `localizacoes_viaturas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `viatura_id` int DEFAULT NULL,
  `latitude` decimal(10,6) DEFAULT NULL,
  `longitude` decimal(10,6) DEFAULT NULL,
  `data_registro` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ultima_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `velocidade` decimal(5,2) DEFAULT '0.00',
  `direcao` decimal(5,2) DEFAULT '0.00',
  PRIMARY KEY (`id`),
  KEY `viatura_id` (`viatura_id`),
  KEY `idx_viatura_id` (`viatura_id`),
  KEY `idx_localizacao` (`latitude`,`longitude`),
  KEY `idx_viatura` (`viatura_id`),
  KEY `idx_atualizacao` (`ultima_atualizacao`),
  CONSTRAINT `localizacoes_viaturas_ibfk_1` FOREIGN KEY (`viatura_id`) REFERENCES `viaturas` (`id`),
  CONSTRAINT `localizacoes_viaturas_ibfk_2` FOREIGN KEY (`viatura_id`) REFERENCES `viaturas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `localizacoes_viaturas_ibfk_3` FOREIGN KEY (`viatura_id`) REFERENCES `viaturas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `localizacoes_viaturas`
--

LOCK TABLES `localizacoes_viaturas` WRITE;
/*!40000 ALTER TABLE `localizacoes_viaturas` DISABLE KEYS */;
/*!40000 ALTER TABLE `localizacoes_viaturas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `login_histories`
--

DROP TABLE IF EXISTS `login_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `login_histories` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int DEFAULT NULL,
  `data_login` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `login_histories_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `login_histories`
--

LOCK TABLES `login_histories` WRITE;
/*!40000 ALTER TABLE `login_histories` DISABLE KEYS */;
/*!40000 ALTER TABLE `login_histories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `logs_autenticacao`
--

DROP TABLE IF EXISTS `logs_autenticacao`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `logs_autenticacao` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `sucesso` tinyint(1) DEFAULT '0',
  `endereco_ip` varchar(45) DEFAULT NULL,
  `user_agent` text,
  `data_tentativa` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_usuario_data` (`usuario_id`,`data_tentativa`),
  CONSTRAINT `logs_autenticacao_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `logs_autenticacao`
--

LOCK TABLES `logs_autenticacao` WRITE;
/*!40000 ALTER TABLE `logs_autenticacao` DISABLE KEYS */;
/*!40000 ALTER TABLE `logs_autenticacao` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `logs_registro`
--

DROP TABLE IF EXISTS `logs_registro`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `logs_registro` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int DEFAULT NULL,
  `data_registro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `sucesso` tinyint(1) DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `logs_registro_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `logs_registro`
--

LOCK TABLES `logs_registro` WRITE;
/*!40000 ALTER TABLE `logs_registro` DISABLE KEYS */;
/*!40000 ALTER TABLE `logs_registro` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `manutencoes`
--

DROP TABLE IF EXISTS `manutencoes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `manutencoes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `veiculo_id` int DEFAULT NULL,
  `descricao` text COLLATE utf8mb4_general_ci,
  `data_manutencao` date DEFAULT NULL,
  `custo` decimal(10,2) DEFAULT NULL,
  `status` enum('pendente','em andamento','concluída') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `tipo` enum('preventiva','corretiva','programada','emergencia','padrao') COLLATE utf8mb4_general_ci DEFAULT 'padrao',
  `viatura_id` int DEFAULT NULL,
  `quilometragem` decimal(10,2) NOT NULL,
  `fornecedor` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `numero_fatura` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `observacoes` text COLLATE utf8mb4_general_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `veiculo_id` (`veiculo_id`),
  KEY `idx_viatura_data` (`viatura_id`,`data_manutencao`),
  CONSTRAINT `manutencoes_ibfk_1` FOREIGN KEY (`veiculo_id`) REFERENCES `veiculos` (`id`),
  CONSTRAINT `manutencoes_ibfk_2` FOREIGN KEY (`viatura_id`) REFERENCES `viaturas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `viatura_id_fk` FOREIGN KEY (`viatura_id`) REFERENCES `viaturas` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `manutencoes`
--

LOCK TABLES `manutencoes` WRITE;
/*!40000 ALTER TABLE `manutencoes` DISABLE KEYS */;
INSERT INTO `manutencoes` VALUES (3,NULL,'Troca de óleo motor, filtros de óleo e ar','2024-01-15',250.00,NULL,'preventiva',1,120000.00,'Oficina Central',NULL,NULL,'2025-09-03 07:31:19','2025-09-03 07:31:19'),(4,NULL,'Substituição de pastilhas de travão dianteiras','2023-11-10',180.50,NULL,'corretiva',1,115000.00,'AutoServiço',NULL,NULL,'2025-09-03 07:31:19','2025-09-03 07:31:19'),(5,NULL,'Revisão geral 100.000 km','2023-08-05',450.75,NULL,'programada',1,100000.00,'Concessionária',NULL,NULL,'2025-09-03 07:31:19','2025-09-03 07:31:19'),(6,NULL,'Troca de óleo e filtros','2024-02-01',220.00,NULL,'preventiva',2,84000.00,'Oficina Express',NULL,NULL,'2025-09-03 07:31:19','2025-09-03 07:31:19'),(7,NULL,'Reparação do sistema de ar condicionado','2023-12-15',320.00,NULL,'corretiva',2,80000.00,'ClimaAuto',NULL,NULL,'2025-09-03 07:31:19','2025-09-03 07:31:19');
/*!40000 ALTER TABLE `manutencoes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `motorista`
--

DROP TABLE IF EXISTS `motorista`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `motorista` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `viatura_id` int NOT NULL,
  `rota_id` int NOT NULL,
  `viagem_id` int NOT NULL,
  `viagens_id` int NOT NULL,
  `bairro` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `terminal_partida` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `terminal_destino` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `viatura_id` (`viatura_id`),
  KEY `rota_id` (`rota_id`),
  KEY `viagem_id` (`viagem_id`),
  KEY `viagens_id` (`viagens_id`),
  CONSTRAINT `motorista_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `motorista_ibfk_2` FOREIGN KEY (`viatura_id`) REFERENCES `viaturas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `motorista_ibfk_3` FOREIGN KEY (`rota_id`) REFERENCES `rotas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `motorista_ibfk_4` FOREIGN KEY (`viagem_id`) REFERENCES `viagem` (`id`) ON DELETE CASCADE,
  CONSTRAINT `motorista_ibfk_5` FOREIGN KEY (`viagens_id`) REFERENCES `viagens` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `motorista`
--

LOCK TABLES `motorista` WRITE;
/*!40000 ALTER TABLE `motorista` DISABLE KEYS */;
/*!40000 ALTER TABLE `motorista` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `motorista_viatura`
--

DROP TABLE IF EXISTS `motorista_viatura`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `motorista_viatura` (
  `motorista_id` int NOT NULL,
  `viatura_id` int NOT NULL,
  PRIMARY KEY (`motorista_id`,`viatura_id`),
  KEY `viatura_id` (`viatura_id`),
  CONSTRAINT `motorista_viatura_ibfk_1` FOREIGN KEY (`motorista_id`) REFERENCES `motoristas1` (`id`),
  CONSTRAINT `motorista_viatura_ibfk_2` FOREIGN KEY (`viatura_id`) REFERENCES `viaturas` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `motorista_viatura`
--

LOCK TABLES `motorista_viatura` WRITE;
/*!40000 ALTER TABLE `motorista_viatura` DISABLE KEYS */;
/*!40000 ALTER TABLE `motorista_viatura` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `motoristas`
--

DROP TABLE IF EXISTS `motoristas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `motoristas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `viatura_id` int DEFAULT NULL,
  `viagem_id` int DEFAULT NULL,
  `viagens_id` int DEFAULT NULL,
  `rota_id` int DEFAULT NULL,
  `bairro` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `terminal_partida` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `terminal_destino` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `foto_perfil` blob,
  `local_aquisicao_carta` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `data_aquisicao_carta` date DEFAULT NULL,
  `ano_inicio_transporte` year DEFAULT NULL,
  `categoria_carta` enum('A','B','C','D','E') COLLATE utf8mb4_general_ci DEFAULT 'D',
  `bi_validade` date DEFAULT NULL,
  `telefone_principal` varchar(20) COLLATE utf8mb4_general_ci NOT NULL,
  `telefone_alternativo` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `emergencia_nome` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `emergencia_contacto` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `emergencia_parentesco` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `avaliacao` decimal(3,2) DEFAULT '0.00',
  `total_viagens` int DEFAULT '0',
  `status` enum('ativo','inativo','ferias','licenca_medica') COLLATE utf8mb4_general_ci DEFAULT 'ativo',
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `cnh` varchar(20) COLLATE utf8mb4_general_ci NOT NULL,
  `data_validade_cnh` date DEFAULT NULL,
  `banco` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `agencia` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `conta` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `avaliacao_media` decimal(3,2) DEFAULT '0.00',
  `conta_bancaria` varchar(30) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `saldo` decimal(15,2) DEFAULT '0.00',
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `viatura_id` (`viatura_id`),
  KEY `viagem_id` (`viagem_id`),
  KEY `viagens_id` (`viagens_id`),
  KEY `rota_id` (`rota_id`),
  KEY `idx_usuario` (`usuario_id`),
  KEY `idx_motoristas_usuario` (`usuario_id`),
  CONSTRAINT `motoristas_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `motoristas_ibfk_2` FOREIGN KEY (`viatura_id`) REFERENCES `viaturas` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `motoristas_ibfk_3` FOREIGN KEY (`viagem_id`) REFERENCES `viagem` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `motoristas_ibfk_4` FOREIGN KEY (`viagens_id`) REFERENCES `viagens` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `motoristas_ibfk_5` FOREIGN KEY (`rota_id`) REFERENCES `rota` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `motoristas_ibfk_6` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `motoristas_ibfk_7` FOREIGN KEY (`viatura_id`) REFERENCES `viaturas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `motoristas_ibfk_8` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `motoristas_ibfk_9` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `motoristas`
--

LOCK TABLES `motoristas` WRITE;
/*!40000 ALTER TABLE `motoristas` DISABLE KEYS */;
INSERT INTO `motoristas` VALUES (1,7,NULL,NULL,NULL,NULL,'','','',NULL,NULL,NULL,NULL,'D',NULL,'',NULL,NULL,NULL,NULL,0.00,0,'ativo','2025-09-03 15:49:39','2025-09-03 15:49:39','',NULL,NULL,NULL,NULL,0.00,NULL,0.00),(2,12,NULL,NULL,NULL,NULL,'','','',NULL,NULL,NULL,NULL,'D',NULL,'',NULL,NULL,NULL,NULL,0.00,0,'ativo','2025-09-03 15:49:39','2025-09-03 15:49:39','',NULL,NULL,NULL,NULL,0.00,NULL,0.00),(3,7,NULL,NULL,NULL,NULL,'','','',NULL,NULL,NULL,NULL,'D',NULL,'',NULL,NULL,NULL,NULL,0.00,0,'ativo','2025-09-03 15:49:39','2025-09-03 15:49:39','',NULL,NULL,NULL,NULL,0.00,NULL,0.00),(4,12,NULL,NULL,NULL,NULL,'','','',NULL,NULL,NULL,NULL,'D',NULL,'',NULL,NULL,NULL,NULL,0.00,0,'ativo','2025-09-03 15:49:39','2025-09-03 15:49:39','',NULL,NULL,NULL,NULL,0.00,NULL,0.00),(5,7,NULL,NULL,NULL,NULL,'','','',NULL,NULL,NULL,NULL,'D',NULL,'',NULL,NULL,NULL,NULL,0.00,0,'ativo','2025-09-03 15:49:39','2025-09-03 15:49:39','',NULL,NULL,NULL,NULL,0.00,NULL,0.00),(6,12,NULL,NULL,NULL,NULL,'','','',NULL,NULL,NULL,NULL,'D',NULL,'',NULL,NULL,NULL,NULL,0.00,0,'ativo','2025-09-03 15:49:39','2025-09-03 15:49:39','',NULL,NULL,NULL,NULL,0.00,NULL,0.00),(7,12,NULL,NULL,NULL,NULL,'','','',NULL,NULL,NULL,NULL,'D',NULL,'',NULL,NULL,NULL,NULL,0.00,0,'ativo','2025-09-03 15:49:39','2025-09-03 15:49:39','',NULL,NULL,NULL,NULL,0.00,NULL,0.00),(8,12,NULL,NULL,NULL,NULL,'','','',NULL,NULL,NULL,NULL,'D',NULL,'',NULL,NULL,NULL,NULL,0.00,0,'ativo','2025-09-03 15:49:39','2025-09-03 15:49:39','',NULL,NULL,NULL,NULL,0.00,NULL,0.00),(9,7,NULL,NULL,NULL,NULL,'','','',NULL,NULL,NULL,NULL,'D',NULL,'',NULL,NULL,NULL,NULL,0.00,0,'ativo','2025-09-03 15:49:39','2025-09-03 15:49:39','',NULL,NULL,NULL,NULL,0.00,NULL,0.00),(10,10,NULL,NULL,NULL,NULL,'Muhalaze','Zimpeto','Xipamanine',_binary 'uploads/68b856a620932-coca-cola.jpeg',NULL,NULL,NULL,'D',NULL,'',NULL,NULL,NULL,NULL,0.00,0,'ativo','2025-09-03 15:49:39','2025-09-03 15:49:39','',NULL,NULL,NULL,NULL,0.00,NULL,0.00);
/*!40000 ALTER TABLE `motoristas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `motoristas1`
--

DROP TABLE IF EXISTS `motoristas1`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `motoristas1` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `viatura_id` int NOT NULL,
  `data_aquisicao_carta` date DEFAULT NULL,
  `local_aquisicao_carta` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `ano_inicio_transporte` year DEFAULT NULL,
  `bairro` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `terminal_partida` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `terminal_destino` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `viagem_id` int DEFAULT '1',
  `rota_id` int DEFAULT '1',
  `nome` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `foto_perfil` blob,
  `telefone_contacto` varchar(30) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `telefone_contato` varchar(30) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `categoria_carta` enum('A','B','C','D','E') COLLATE utf8mb4_general_ci DEFAULT 'D',
  `bi_validade` date DEFAULT NULL,
  `telefone_principal` varchar(50) COLLATE utf8mb4_general_ci DEFAULT '0258',
  `telefone_alternativo` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `emergencia_nome` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `emergencia_contacto` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `emergencia_parentesco` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `avaliacao` decimal(3,2) DEFAULT '0.00',
  `total_viagens` int DEFAULT '0',
  `status` enum('ativo','inativo','ferias','licenca_medica') COLLATE utf8mb4_general_ci DEFAULT 'ativo',
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `bi_numero` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `cnh` varchar(50) COLLATE utf8mb4_general_ci DEFAULT '',
  `data_validade_cnh` date DEFAULT NULL,
  `banco` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `agencia` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `conta` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `avaliacao_media` decimal(3,2) DEFAULT '0.00',
  `conta_bancaria` varchar(30) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `nib` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `viagens_concluidas` int DEFAULT '0',
  `viagens_canceladas` int DEFAULT '0',
  `disponivel` tinyint(1) DEFAULT '1',
  `online` tinyint(1) DEFAULT '0',
  `data_ultima_viagem` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `usuario_id` (`usuario_id`),
  UNIQUE KEY `usuario_id_2` (`usuario_id`),
  UNIQUE KEY `usuario_id_3` (`usuario_id`),
  UNIQUE KEY `bi_numero` (`bi_numero`),
  KEY `fk_motorista_viatura` (`viatura_id`),
  KEY `fk_motoristas1_nome` (`nome`),
  KEY `idx_usuario` (`usuario_id`),
  KEY `idx_disponivel` (`disponivel`),
  KEY `idx_online` (`online`),
  CONSTRAINT `fk_motorista_viatura` FOREIGN KEY (`viatura_id`) REFERENCES `viaturas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_motoristas1_nome` FOREIGN KEY (`nome`) REFERENCES `usuarios` (`nome`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_motoristas1_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `motoristas1_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `motoristas1_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `motoristas1_ibfk_3` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `motoristas1_ibfk_4` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `motoristas1`
--

LOCK TABLES `motoristas1` WRITE;
/*!40000 ALTER TABLE `motoristas1` DISABLE KEYS */;
INSERT INTO `motoristas1` VALUES (1,10,1,'2010-01-12','Cidade de Maputo',2018,'Muhalaze','Zimpeto','Xipamanine',0,0,NULL,NULL,NULL,NULL,'D',NULL,'',NULL,NULL,NULL,NULL,0.00,0,'ativo','2025-09-03 15:51:52','2025-09-03 15:51:52','','',NULL,NULL,NULL,NULL,0.00,NULL,NULL,0,0,1,0,NULL),(34,12,11,'2016-08-12','Cidade de Maputo',2020,'KaMaxakeni','Terminal da Baixa','Terminal de FPLM',1,1,NULL,_binary 'uploads/motoristas/motorista_12_1756915782.png',NULL,NULL,'D','2030-09-25','0258','847732109','Antonio Zibane','869834567',NULL,0.00,0,'ativo','2025-09-03 16:09:42','2025-09-03 16:09:42','111101543765R','',NULL,NULL,NULL,NULL,0.00,NULL,NULL,0,0,1,0,NULL),(35,16,8,'2018-07-22','Cidade de Maputo',2020,'Jardim','Terminal de Infulene','Terminal de Benfica',1,1,NULL,_binary 'uploads/motoristas/motorista_16_1757082647.png',NULL,NULL,'D','2030-02-22','0258','+258862249530','Maria Maguesa','+258848860567',NULL,0.00,0,'ativo','2025-09-05 14:30:47','2025-09-05 14:30:47','123456987Q','',NULL,NULL,NULL,NULL,0.00,NULL,NULL,0,0,1,0,NULL);
/*!40000 ALTER TABLE `motoristas1` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notificacoes`
--

DROP TABLE IF EXISTS `notificacoes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notificacoes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int DEFAULT NULL,
  `mensagem` text COLLATE utf8mb4_general_ci,
  `data_envio` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `lida` tinyint(1) DEFAULT '0',
  `status` tinyint(1) DEFAULT '1',
  `titulo` varchar(120) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `tipo` varchar(120) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `data_leitura` date DEFAULT NULL,
  `link` varchar(120) COLLATE utf8mb4_general_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `notificacoes_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notificacoes`
--

LOCK TABLES `notificacoes` WRITE;
/*!40000 ALTER TABLE `notificacoes` DISABLE KEYS */;
INSERT INTO `notificacoes` VALUES (1,7,'dd','2025-01-06 18:03:45',0,1,NULL,NULL,NULL,NULL),(2,9,'Good Dombo','2025-01-06 18:04:57',0,1,NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `notificacoes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pagamentos`
--

DROP TABLE IF EXISTS `pagamentos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pagamentos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int DEFAULT NULL,
  `valor` decimal(10,2) DEFAULT NULL,
  `data_pagamento` date DEFAULT NULL,
  `metodo_pagamento` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status_pagamento` enum('pendente','concluido','cancelado','estornado') COLLATE utf8mb4_general_ci DEFAULT 'pendente',
  `descricao` text COLLATE utf8mb4_general_ci,
  `viatura_id` int DEFAULT NULL,
  `tarefa_id` int DEFAULT NULL,
  `tipo_pagamento` enum('passagem','mensalidade','salario','comissao','multa') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `data_vencimento` date DEFAULT NULL,
  `referencia` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `cobrador_id` int DEFAULT NULL,
  `viagem_id` int DEFAULT NULL,
  `status` enum('pendente','processando','concluido','falha','estornado') COLLATE utf8mb4_general_ci DEFAULT 'pendente',
  `transacao_id` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `data_processamento` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `viatura_id` (`viatura_id`),
  KEY `tarefa_id` (`tarefa_id`),
  KEY `fk_cobrador_id` (`cobrador_id`),
  KEY `idx_viagem` (`viagem_id`),
  KEY `idx_status` (`status`),
  CONSTRAINT `fk_cobrador_id` FOREIGN KEY (`cobrador_id`) REFERENCES `cobradores` (`id`),
  CONSTRAINT `pagamentos_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `pagamentos_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `pagamentos_ibfk_3` FOREIGN KEY (`viatura_id`) REFERENCES `viaturas` (`id`),
  CONSTRAINT `pagamentos_ibfk_4` FOREIGN KEY (`tarefa_id`) REFERENCES `tarefas` (`id`),
  CONSTRAINT `pagamentos_ibfk_5` FOREIGN KEY (`viagem_id`) REFERENCES `solicitacoes_viagem` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pagamentos`
--

LOCK TABLES `pagamentos` WRITE;
/*!40000 ALTER TABLE `pagamentos` DISABLE KEYS */;
INSERT INTO `pagamentos` VALUES (1,7,12.00,'2025-02-12','Dinheiro','pendente',NULL,NULL,NULL,NULL,NULL,NULL,'2025-09-03 18:35:04',NULL,NULL,'pendente',NULL,NULL),(2,8,25.00,'2025-02-12','Transferência','pendente',NULL,NULL,NULL,NULL,NULL,NULL,'2025-09-03 18:35:04',NULL,NULL,'pendente',NULL,NULL),(3,7,34.00,'2024-12-12','Dinheiro','pendente',NULL,NULL,NULL,NULL,NULL,NULL,'2025-09-03 18:35:04',NULL,NULL,'pendente',NULL,NULL),(4,10,30.00,'2025-09-03','Dinheiro','pendente','transporte',NULL,NULL,NULL,NULL,NULL,'2025-09-03 18:35:04',NULL,NULL,'pendente',NULL,NULL),(5,10,30.00,'2025-09-03','Dinheiro','pendente','transporte',NULL,NULL,NULL,NULL,NULL,'2025-09-03 18:35:04',NULL,NULL,'pendente',NULL,NULL);
/*!40000 ALTER TABLE `pagamentos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `paragem`
--

DROP TABLE IF EXISTS `paragem`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `paragem` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nome_paragem` varchar(100) NOT NULL,
  `endereco` varchar(255) DEFAULT NULL,
  `bairro` varchar(120) DEFAULT NULL,
  `cidade` varchar(100) DEFAULT NULL,
  `provincia` varchar(100) DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `rota_id` int NOT NULL,
  `sequencia_ordem` int DEFAULT NULL,
  `tempo_estimado_anterior` int DEFAULT NULL COMMENT 'Tempo em minutos desde a paragem anterior',
  `tipo_paragem` enum('principal','intermediaria','terminal') DEFAULT 'intermediaria',
  `status` enum('ativo','inativo') DEFAULT 'ativo',
  `observacoes` text,
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `ordem` int NOT NULL COMMENT 'Ordem da paragem na sequência da rota',
  `horario` time DEFAULT NULL,
  `tempo_ate_proxima` decimal(10,0) DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `idx_rota_ordem` (`rota_id`,`sequencia_ordem`),
  CONSTRAINT `paragem_ibfk_1` FOREIGN KEY (`rota_id`) REFERENCES `rota` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `paragem`
--

LOCK TABLES `paragem` WRITE;
/*!40000 ALTER TABLE `paragem` DISABLE KEYS */;
INSERT INTO `paragem` VALUES (1,'Primeira rotunda',NULL,NULL,NULL,NULL,NULL,NULL,10,NULL,NULL,'intermediaria','ativo',NULL,'2025-09-05 06:58:42','2025-09-05 06:58:42',1,'07:00:00',10),(2,'Condutor Verde',NULL,NULL,NULL,NULL,NULL,NULL,10,NULL,NULL,'intermediaria','ativo',NULL,'2025-09-05 06:59:56','2025-09-05 06:59:56',2,'07:00:00',12);
/*!40000 ALTER TABLE `paragem` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `paragens`
--

DROP TABLE IF EXISTS `paragens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `paragens` (
  `id` int NOT NULL AUTO_INCREMENT,
  `rota_id` int NOT NULL,
  `nome_paragem` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `ordem` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `tarefa_id` int DEFAULT NULL,
  `localizacao` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `estado` enum('embarque','desembarque') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'embarque',
  `horario` time NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_tarefa_id` (`tarefa_id`),
  KEY `fk_rota_id` (`rota_id`),
  CONSTRAINT `fk_rota_id` FOREIGN KEY (`rota_id`) REFERENCES `rota` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_tarefa_id` FOREIGN KEY (`tarefa_id`) REFERENCES `tarefas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `paragens_ibfk_1` FOREIGN KEY (`rota_id`) REFERENCES `rotas` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=35 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `paragens`
--

LOCK TABLES `paragens` WRITE;
/*!40000 ALTER TABLE `paragens` DISABLE KEYS */;
/*!40000 ALTER TABLE `paragens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `paragens_viagem`
--

DROP TABLE IF EXISTS `paragens_viagem`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `paragens_viagem` (
  `id` int NOT NULL AUTO_INCREMENT,
  `viagem_id` int NOT NULL,
  `nome` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `hora_paragem` time NOT NULL,
  `tempo_paragem` int NOT NULL,
  `embarques` int NOT NULL,
  `desembarques` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `viagem_id` (`viagem_id`),
  CONSTRAINT `paragens_viagem_ibfk_1` FOREIGN KEY (`viagem_id`) REFERENCES `viagens` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `paragens_viagem`
--

LOCK TABLES `paragens_viagem` WRITE;
/*!40000 ALTER TABLE `paragens_viagem` DISABLE KEYS */;
/*!40000 ALTER TABLE `paragens_viagem` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `passageiros`
--

DROP TABLE IF EXISTS `passageiros`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `passageiros` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `preferencias_pagamento` enum('dinheiro','multicaixa','transferencia','pix') DEFAULT 'dinheiro',
  `avaliacao_media` decimal(3,2) DEFAULT '0.00',
  `total_viagens` int DEFAULT '0',
  `viagens_canceladas` int DEFAULT '0',
  `morada_completa` text,
  `ponto_referencia` varchar(255) DEFAULT NULL,
  `cartao_fidelidade` varchar(50) DEFAULT NULL,
  `pontos_fidelidade` int DEFAULT '0',
  `data_ultima_viagem` timestamp NULL DEFAULT NULL,
  `genero` enum('masculino','feminino','outro') DEFAULT 'outro',
  `morada` varchar(120) DEFAULT 'outro',
  `bairro` varchar(120) DEFAULT 'outro',
  `cidade` varchar(120) DEFAULT 'outro',
  `saldo` decimal(15,2) DEFAULT '0.00',
  `data_registro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `usuario_id` (`usuario_id`),
  KEY `idx_usuario` (`usuario_id`),
  KEY `idx_avaliacao` (`avaliacao_media`),
  KEY `idx_saldo` (`saldo`),
  CONSTRAINT `passageiros_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `passageiros_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `passageiros`
--

LOCK TABLES `passageiros` WRITE;
/*!40000 ALTER TABLE `passageiros` DISABLE KEYS */;
INSERT INTO `passageiros` VALUES (1,9,'dinheiro',0.00,0,0,NULL,NULL,NULL,0,NULL,'feminino','Maxaquene','Maxaquene','Muhalaze',3690.00,'2025-09-04 12:34:38'),(2,17,'dinheiro',0.00,0,0,NULL,NULL,NULL,0,NULL,'masculino','Mhulaze - Matola','Muhalaze','Matola',0.00,'2025-09-05 15:51:05');
/*!40000 ALTER TABLE `passageiros` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pontos_rota`
--

DROP TABLE IF EXISTS `pontos_rota`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pontos_rota` (
  `id` int NOT NULL AUTO_INCREMENT,
  `rota_id` int NOT NULL,
  `sequencia` int NOT NULL,
  `nome_ponto` varchar(100) NOT NULL,
  `endereco` varchar(255) NOT NULL,
  `latitude` decimal(10,8) NOT NULL,
  `longitude` decimal(11,8) NOT NULL,
  `tempo_estimado_partida` int DEFAULT '0',
  `observacoes` text,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_rota_sequencia` (`rota_id`,`sequencia`),
  KEY `idx_rota_sequencia` (`rota_id`,`sequencia`),
  CONSTRAINT `pontos_rota_ibfk_1` FOREIGN KEY (`rota_id`) REFERENCES `rotas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pontos_rota`
--

LOCK TABLES `pontos_rota` WRITE;
/*!40000 ALTER TABLE `pontos_rota` DISABLE KEYS */;
/*!40000 ALTER TABLE `pontos_rota` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `proprietario`
--

DROP TABLE IF EXISTS `proprietario`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `proprietario` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nome` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `telefone` varchar(15) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `endereco` text COLLATE utf8mb4_general_ci,
  `data_cadastro` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `usuario_id` int DEFAULT NULL,
  `foto_perfil` blob,
  `foto_viatura` blob,
  `nif` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `banco` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `agencia` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `conta_bancaria` varchar(30) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `nib` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `total_viaturas` int DEFAULT '0',
  `viaturas_ativas` int DEFAULT '0',
  `receita_total` decimal(15,2) DEFAULT '0.00',
  `data_registro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nif` (`nif`),
  KEY `usuario_id` (`usuario_id`),
  KEY `idx_usuario` (`usuario_id`),
  KEY `idx_nif` (`nif`),
  CONSTRAINT `proprietario_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `proprietario_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `proprietario`
--

LOCK TABLES `proprietario` WRITE;
/*!40000 ALTER TABLE `proprietario` DISABLE KEYS */;
INSERT INTO `proprietario` VALUES (1,'Jimo Dombo','','','','2025-02-04 14:45:02',1,NULL,NULL,'',NULL,NULL,NULL,NULL,0,0,0.00,'2025-09-04 11:46:55');
/*!40000 ALTER TABLE `proprietario` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `proprietarios`
--

DROP TABLE IF EXISTS `proprietarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `proprietarios` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nome` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `telefone` varchar(15) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `endereco` text COLLATE utf8mb4_general_ci,
  `data_cadastro` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `foto_viatura` blob,
  `foto_perfil` blob,
  `usuario_id` int NOT NULL,
  `nif` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `banco` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `agencia` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `conta_bancaria` varchar(30) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `nib` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `total_viaturas` int DEFAULT '0',
  `viaturas_ativas` int DEFAULT '0',
  `receita_total` decimal(15,2) DEFAULT '0.00',
  `data_registro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `usuario_id` (`usuario_id`),
  UNIQUE KEY `nif` (`nif`),
  KEY `idx_usuario` (`usuario_id`),
  KEY `idx_nif` (`nif`),
  CONSTRAINT `proprietarios_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `proprietarios`
--

LOCK TABLES `proprietarios` WRITE;
/*!40000 ALTER TABLE `proprietarios` DISABLE KEYS */;
/*!40000 ALTER TABLE `proprietarios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `registros_login`
--

DROP TABLE IF EXISTS `registros_login`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `registros_login` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `sucesso` tinyint(1) NOT NULL,
  `endereco_ip` varchar(45) NOT NULL,
  `user_agent` text,
  `data_hora` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `motivo_falha` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_usuario_id` (`usuario_id`),
  KEY `idx_data_hora` (`data_hora`),
  KEY `idx_sucesso` (`sucesso`),
  KEY `idx_ip` (`endereco_ip`),
  CONSTRAINT `registros_login_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `registros_login`
--

LOCK TABLES `registros_login` WRITE;
/*!40000 ALTER TABLE `registros_login` DISABLE KEYS */;
INSERT INTO `registros_login` VALUES (1,1,1,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0','2025-09-04 15:30:45',NULL),(2,9,1,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36','2025-09-04 19:17:40',NULL),(3,13,1,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0','2025-09-05 04:09:11',NULL),(4,13,1,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0','2025-09-05 13:51:40',NULL),(5,9,1,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0','2025-09-05 13:55:59',NULL),(6,16,1,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0','2025-09-05 13:59:58',NULL),(7,16,1,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0','2025-09-05 14:18:54',NULL),(8,16,0,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0','2025-09-05 14:40:10',NULL),(9,16,0,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0','2025-09-05 14:40:23',NULL),(10,12,1,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0','2025-09-05 14:41:13',NULL),(11,17,1,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0','2025-09-05 15:49:18',NULL),(12,14,1,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0','2025-09-05 15:56:22',NULL);
/*!40000 ALTER TABLE `registros_login` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reserva`
--

DROP TABLE IF EXISTS `reserva`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reserva` (
  `id` int NOT NULL AUTO_INCREMENT,
  `viatura_id` int NOT NULL,
  `usuario_id` int DEFAULT NULL,
  `tarefa_id` int DEFAULT NULL,
  `passageiro_nome` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `preco` decimal(10,2) NOT NULL,
  `status` enum('confirmada','pendente','cancelada') COLLATE utf8mb4_general_ci NOT NULL,
  `data_reserva` datetime NOT NULL,
  `data_confirmacao` datetime DEFAULT NULL,
  `observacoes` text COLLATE utf8mb4_general_ci,
  `rota_id` int DEFAULT NULL,
  `data_viagem` date DEFAULT NULL,
  `hora_viagem` time DEFAULT NULL,
  `quantidade_lugares` int DEFAULT '1',
  `preco_total` decimal(8,2) NOT NULL,
  `codigo_reserva` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `ponto_embarque` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `ponto_desembarque` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `data_cancelamento` timestamp NULL DEFAULT NULL,
  `motorista_id` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo_reserva` (`codigo_reserva`),
  KEY `viatura_id` (`viatura_id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `tarefa_id` (`tarefa_id`),
  KEY `idx_reserva_usuario` (`usuario_id`),
  KEY `idx_reserva_rota` (`rota_id`),
  KEY `idx_reserva_tarefa` (`tarefa_id`),
  KEY `idx_reserva_data` (`data_viagem`),
  KEY `idx_reserva_status` (`status`),
  KEY `idx_reserva_codigo` (`codigo_reserva`),
  KEY `_motorista_id_fk` (`motorista_id`),
  CONSTRAINT `_motorista_id_fk` FOREIGN KEY (`motorista_id`) REFERENCES `motoristas1` (`id`),
  CONSTRAINT `reserva_ibfk_1` FOREIGN KEY (`viatura_id`) REFERENCES `viaturas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `reserva_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `reserva_ibfk_3` FOREIGN KEY (`tarefa_id`) REFERENCES `tarefas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `reserva_ibfk_4` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reserva_ibfk_5` FOREIGN KEY (`rota_id`) REFERENCES `rota` (`id`),
  CONSTRAINT `reserva_ibfk_6` FOREIGN KEY (`tarefa_id`) REFERENCES `tarefas` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reserva`
--

LOCK TABLES `reserva` WRITE;
/*!40000 ALTER TABLE `reserva` DISABLE KEYS */;
INSERT INTO `reserva` VALUES (1,1,NULL,NULL,'Jimo Dombo',100.00,'confirmada','2025-01-01 10:00:00',NULL,NULL,NULL,NULL,NULL,1,0.00,NULL,NULL,NULL,NULL,NULL),(11,1,NULL,NULL,'Jimo Dombo',100.00,'confirmada','2025-01-01 10:00:00',NULL,NULL,NULL,NULL,NULL,1,0.00,NULL,NULL,NULL,NULL,NULL),(12,2,NULL,NULL,'Maria Oliveira',100.00,'confirmada','2025-01-01 11:00:00',NULL,NULL,NULL,NULL,NULL,1,0.00,NULL,NULL,NULL,NULL,NULL),(13,1,NULL,NULL,'Jimo Dombo',100.00,'confirmada','2025-01-01 10:00:00',NULL,NULL,NULL,NULL,NULL,1,0.00,NULL,NULL,NULL,NULL,NULL),(14,2,NULL,NULL,'Maria Oliveira',100.00,'confirmada','2025-01-01 11:00:00',NULL,NULL,NULL,NULL,NULL,1,0.00,NULL,NULL,NULL,NULL,NULL),(15,2,NULL,NULL,'Carlos Santos',150.00,'confirmada','2025-01-02 09:30:00',NULL,NULL,NULL,NULL,NULL,1,0.00,NULL,NULL,NULL,NULL,NULL),(16,1,NULL,NULL,'Ana Costa',150.00,'confirmada','2025-01-02 10:30:00','2025-02-04 13:27:59',NULL,NULL,NULL,NULL,1,0.00,NULL,NULL,NULL,NULL,NULL),(17,1,NULL,NULL,'Pedro Almeida',200.00,'confirmada','2025-01-03 08:00:00',NULL,NULL,NULL,NULL,NULL,1,0.00,NULL,NULL,NULL,NULL,NULL),(18,2,NULL,NULL,'Fernanda Lima',100.00,'cancelada','2025-01-03 15:00:00',NULL,NULL,NULL,NULL,NULL,1,0.00,NULL,NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `reserva` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reservas`
--

DROP TABLE IF EXISTS `reservas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reservas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int DEFAULT NULL,
  `tarefa_id` int DEFAULT NULL,
  `status` varchar(50) COLLATE utf8mb4_general_ci DEFAULT 'Pendente',
  `data_reserva` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `tarefa_id` (`tarefa_id`),
  CONSTRAINT `reservas_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `reservas_ibfk_2` FOREIGN KEY (`tarefa_id`) REFERENCES `tarefas` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reservas`
--

LOCK TABLES `reservas` WRITE;
/*!40000 ALTER TABLE `reservas` DISABLE KEYS */;
/*!40000 ALTER TABLE `reservas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reservass`
--

DROP TABLE IF EXISTS `reservass`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reservass` (
  `id` int NOT NULL AUTO_INCREMENT,
  `viatura_id` int NOT NULL,
  `usuario_id` int DEFAULT NULL,
  `tarefa_id` int DEFAULT NULL,
  `passageiro_nome` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `preco` decimal(10,2) NOT NULL,
  `status` enum('confirmada','pendente','cancelada') COLLATE utf8mb4_general_ci NOT NULL,
  `data_reserva` datetime NOT NULL,
  `data_confirmacao` datetime DEFAULT NULL,
  `observacoes` text COLLATE utf8mb4_general_ci,
  PRIMARY KEY (`id`),
  KEY `status` (`status`),
  KEY `viatura_id` (`viatura_id`,`status`),
  KEY `usuario_id` (`usuario_id`),
  KEY `tarefa_id` (`tarefa_id`),
  CONSTRAINT `reservass_ibfk_1` FOREIGN KEY (`viatura_id`) REFERENCES `viaturas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reservass_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `reservass_ibfk_3` FOREIGN KEY (`tarefa_id`) REFERENCES `tarefas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reservass`
--

LOCK TABLES `reservass` WRITE;
/*!40000 ALTER TABLE `reservass` DISABLE KEYS */;
INSERT INTO `reservass` VALUES (1,1,NULL,NULL,'Jimo Dombo',100.00,'confirmada','2025-01-01 10:00:00',NULL,NULL),(2,2,NULL,NULL,'Maria Oliveira',100.00,'confirmada','2025-01-01 11:00:00',NULL,NULL),(3,2,NULL,NULL,'Carlos Santos',150.00,'confirmada','2025-01-02 09:30:00',NULL,NULL),(4,1,NULL,NULL,'Ana Costa',150.00,'confirmada','2025-01-02 10:30:00','2025-01-06 19:57:30',NULL),(5,1,NULL,NULL,'Pedro Almeida',200.00,'confirmada','2025-01-03 08:00:00',NULL,NULL),(6,2,NULL,NULL,'Fernanda Lima',100.00,'cancelada','2025-01-03 15:00:00',NULL,NULL);
/*!40000 ALTER TABLE `reservass` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rota`
--

DROP TABLE IF EXISTS `rota`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `rota` (
  `id` int NOT NULL AUTO_INCREMENT,
  `veiculo_id` int DEFAULT NULL,
  `ponto_partida` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `ponto_destino` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `distancia_km` float DEFAULT NULL,
  `custo_total` float DEFAULT NULL,
  `partida_horario` datetime DEFAULT NULL,
  `chegada_horario` datetime DEFAULT NULL,
  `criado_em` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `nome_rota` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `paragem_id` int DEFAULT NULL,
  `distancia` varchar(120) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `tempo_estimado` decimal(10,2) DEFAULT '0.00',
  `descricao` text COLLATE utf8mb4_general_ci,
  `terminal_origem_id` int DEFAULT NULL,
  `terminal_destino_id` int DEFAULT NULL,
  `bairro_origem_id` int DEFAULT NULL,
  `bairro_destino_id` int DEFAULT NULL,
  `tempo_estimado_minutos` int DEFAULT NULL,
  `tipo_rota` enum('urbana','interurbana','expresso') COLLATE utf8mb4_general_ci DEFAULT 'urbana',
  `tarifa_base` decimal(8,2) DEFAULT NULL,
  `status` enum('ativo','inativo','suspensa') COLLATE utf8mb4_general_ci DEFAULT 'ativo',
  `horario_funcionamento` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `dias_operacao` set('segunda','terca','quarta','quinta','sexta','sabado','domingo') COLLATE utf8mb4_general_ci DEFAULT 'segunda,terca,quarta,quinta,sexta,sabado,domingo',
  `observacoes` text COLLATE utf8mb4_general_ci,
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `preco` decimal(10,2) DEFAULT '0.00',
  `horarios` text COLLATE utf8mb4_general_ci COMMENT 'Horários de partida (JSON ou texto)',
  `dias_funcionamento` set('segunda','terca','quarta','quinta','sexta','sabado','domingo') COLLATE utf8mb4_general_ci DEFAULT 'segunda,terca,quarta,quinta,sexta,sabado,domingo',
  `data_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `ponto_chegada` varchar(255) COLLATE utf8mb4_general_ci DEFAULT '',
  `partida_latitude` decimal(10,0) DEFAULT '0',
  `partida_longitude` decimal(10,0) DEFAULT '0',
  `chegada_latitude` decimal(10,0) DEFAULT '0',
  `chegada_longitude` decimal(10,0) DEFAULT '0',
  `distancia_total_km` decimal(10,0) DEFAULT '0',
  `tempo_medio_minutos` int DEFAULT '0',
  `tarifa_padrao` decimal(10,0) DEFAULT '0',
  `horario_inicio` time DEFAULT NULL,
  `horario_fim` time DEFAULT NULL,
  `intervalo_minutos` int DEFAULT '30',
  `dias_semana` set('seg','ter','qua','qui','sex','sab','dom') COLLATE utf8mb4_general_ci DEFAULT 'seg,ter,qua,qui,sex',
  `criado_por` int DEFAULT NULL,
  `custo_passagem` decimal(10,0) DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `veiculo_id` (`veiculo_id`),
  KEY `fk_paragens_id` (`paragem_id`),
  KEY `bairro_origem_id` (`bairro_origem_id`),
  KEY `bairro_destino_id` (`bairro_destino_id`),
  KEY `idx_rotas_nome` (`nome_rota`),
  KEY `idx_rotas_status` (`status`),
  KEY `idx_rotas_origem` (`terminal_origem_id`),
  KEY `idx_rotas_destino` (`terminal_destino_id`),
  KEY `idx_rota_status` (`status`),
  KEY `idx_rota_nome` (`nome_rota`),
  KEY `idx_rota_partida_destino` (`ponto_partida`,`ponto_destino`),
  KEY `criado_por` (`criado_por`),
  KEY `idx_status` (`status`),
  KEY `idx_nome_rota` (`nome_rota`),
  CONSTRAINT `fk_paragens_id` FOREIGN KEY (`paragem_id`) REFERENCES `paragens` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `rota_ibfk_1` FOREIGN KEY (`veiculo_id`) REFERENCES `veiculos` (`id`),
  CONSTRAINT `rota_ibfk_2` FOREIGN KEY (`terminal_origem_id`) REFERENCES `terminais` (`id`),
  CONSTRAINT `rota_ibfk_3` FOREIGN KEY (`terminal_destino_id`) REFERENCES `terminais` (`id`),
  CONSTRAINT `rota_ibfk_4` FOREIGN KEY (`bairro_origem_id`) REFERENCES `bairros` (`id`),
  CONSTRAINT `rota_ibfk_5` FOREIGN KEY (`bairro_destino_id`) REFERENCES `bairros` (`id`),
  CONSTRAINT `rota_ibfk_6` FOREIGN KEY (`criado_por`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rota`
--

LOCK TABLES `rota` WRITE;
/*!40000 ALTER TABLE `rota` DISABLE KEYS */;
INSERT INTO `rota` VALUES (1,NULL,'Zimpeto','P. Combatentes',NULL,NULL,NULL,NULL,'2025-01-04 14:12:44',NULL,NULL,NULL,0.00,NULL,NULL,NULL,NULL,NULL,NULL,'urbana',NULL,'ativo',NULL,'segunda,terca,quarta,quinta,sexta,sabado,domingo',NULL,'2025-09-03 15:23:07',0.00,NULL,'segunda,terca,quarta,quinta,sexta,sabado,domingo','2025-09-03 20:50:33','',0,0,0,0,0,0,0,NULL,NULL,30,'seg,ter,qua,qui,sex',NULL,0),(2,NULL,'P. Combatentes','Zimpeto',NULL,NULL,NULL,NULL,'2025-01-04 14:14:14',NULL,NULL,NULL,0.00,NULL,NULL,NULL,NULL,NULL,NULL,'urbana',NULL,'ativo',NULL,'segunda,terca,quarta,quinta,sexta,sabado,domingo',NULL,'2025-09-03 15:23:07',0.00,NULL,'segunda,terca,quarta,quinta,sexta,sabado,domingo','2025-09-03 20:50:33','',0,0,0,0,0,0,0,NULL,NULL,30,'seg,ter,qua,qui,sex',NULL,0),(3,NULL,'A. Voador','Zimpeto',NULL,NULL,NULL,NULL,'2025-01-04 14:14:55',NULL,NULL,NULL,0.00,NULL,NULL,NULL,NULL,NULL,NULL,'urbana',NULL,'ativo',NULL,'segunda,terca,quarta,quinta,sexta,sabado,domingo',NULL,'2025-09-03 15:23:07',0.00,NULL,'segunda,terca,quarta,quinta,sexta,sabado,domingo','2025-09-03 20:50:33','',0,0,0,0,0,0,0,NULL,NULL,30,'seg,ter,qua,qui,sex',NULL,0),(4,NULL,'Zimpeto','A. Voador',NULL,NULL,NULL,NULL,'2025-01-04 14:15:14',NULL,NULL,NULL,0.00,NULL,NULL,NULL,NULL,NULL,NULL,'urbana',NULL,'ativo',NULL,'segunda,terca,quarta,quinta,sexta,sabado,domingo',NULL,'2025-09-03 15:23:07',0.00,NULL,'segunda,terca,quarta,quinta,sexta,sabado,domingo','2025-09-03 20:50:33','',0,0,0,0,0,0,0,NULL,NULL,30,'seg,ter,qua,qui,sex',NULL,0),(5,NULL,'P. Combatentes','A. Voador',NULL,NULL,NULL,NULL,'2025-01-04 14:15:38',NULL,NULL,NULL,0.00,NULL,NULL,NULL,NULL,NULL,NULL,'urbana',NULL,'ativo',NULL,'segunda,terca,quarta,quinta,sexta,sabado,domingo',NULL,'2025-09-03 15:23:07',0.00,NULL,'segunda,terca,quarta,quinta,sexta,sabado,domingo','2025-09-03 20:50:33','',0,0,0,0,0,0,0,NULL,NULL,30,'seg,ter,qua,qui,sex',NULL,0),(6,NULL,'P. Combatentes','Museu',NULL,NULL,NULL,NULL,'2025-01-04 14:15:49',NULL,NULL,NULL,0.00,NULL,NULL,NULL,NULL,NULL,NULL,'urbana',NULL,'ativo',NULL,'segunda,terca,quarta,quinta,sexta,sabado,domingo',NULL,'2025-09-03 15:23:07',0.00,NULL,'segunda,terca,quarta,quinta,sexta,sabado,domingo','2025-09-03 20:50:33','',0,0,0,0,0,0,0,NULL,NULL,30,'seg,ter,qua,qui,sex',NULL,0),(7,NULL,'A. Voador','Museu',NULL,NULL,NULL,NULL,'2025-01-04 14:16:02',NULL,NULL,NULL,0.00,NULL,NULL,NULL,NULL,NULL,NULL,'urbana',NULL,'ativo',NULL,'segunda,terca,quarta,quinta,sexta,sabado,domingo',NULL,'2025-09-03 15:23:07',0.00,NULL,'segunda,terca,quarta,quinta,sexta,sabado,domingo','2025-09-03 20:50:33','',0,0,0,0,0,0,0,NULL,NULL,30,'seg,ter,qua,qui,sex',NULL,0),(8,NULL,'A. Voador','P. Combatentes',NULL,NULL,NULL,NULL,'2025-01-04 14:16:16',NULL,NULL,NULL,0.00,NULL,NULL,NULL,NULL,NULL,NULL,'urbana',NULL,'ativo',NULL,'segunda,terca,quarta,quinta,sexta,sabado,domingo',NULL,'2025-09-03 15:23:07',0.00,NULL,'segunda,terca,quarta,quinta,sexta,sabado,domingo','2025-09-03 20:50:33','',0,0,0,0,0,0,0,NULL,NULL,30,'seg,ter,qua,qui,sex',NULL,0),(9,NULL,'Museu','P. Combatentes',NULL,NULL,NULL,NULL,'2025-01-04 14:16:25',NULL,NULL,NULL,0.00,NULL,NULL,NULL,NULL,NULL,NULL,'urbana',NULL,'ativo',NULL,'segunda,terca,quarta,quinta,sexta,sabado,domingo',NULL,'2025-09-03 15:23:07',0.00,NULL,'segunda,terca,quarta,quinta,sexta,sabado,domingo','2025-09-03 20:50:33','',0,0,0,0,0,0,0,NULL,NULL,30,'seg,ter,qua,qui,sex',NULL,0),(10,NULL,'Muhalaze','Zimpeto',NULL,NULL,NULL,NULL,'2025-09-05 06:53:49','Zimpeto - Muhalaze',NULL,'16.4',20.00,'Chapa com paragens',NULL,NULL,NULL,NULL,NULL,'urbana',NULL,'ativo',NULL,'segunda,terca,quarta,quinta,sexta,sabado,domingo',NULL,'2025-09-05 06:53:49',0.00,NULL,'segunda,terca,quarta,quinta,sexta,sabado,domingo','2025-09-05 06:53:49','',0,0,0,0,0,0,0,NULL,NULL,30,'seg,ter,qua,qui,sex',NULL,18);
/*!40000 ALTER TABLE `rota` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rotas`
--

DROP TABLE IF EXISTS `rotas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `rotas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nome_rota` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `descricao` text COLLATE utf8mb4_general_ci,
  `data_criacao` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ponto_chegada` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `partida_latitude` decimal(10,8) NOT NULL,
  `partida_longitude` decimal(11,8) NOT NULL,
  `chegada_latitude` decimal(10,8) NOT NULL,
  `chegada_longitude` decimal(11,8) NOT NULL,
  `distancia_total_km` decimal(8,2) NOT NULL,
  `tempo_medio_minutos` int NOT NULL,
  `tarifa_padrao` decimal(10,2) NOT NULL,
  `horario_inicio` time NOT NULL,
  `horario_fim` time NOT NULL,
  `intervalo_minutos` int DEFAULT '30',
  `dias_semana` set('seg','ter','qua','qui','sex','sab','dom') COLLATE utf8mb4_general_ci DEFAULT 'seg,ter,qua,qui,sex',
  `status` enum('ativa','inativa','suspensa') COLLATE utf8mb4_general_ci DEFAULT 'ativa',
  `criado_por` int NOT NULL,
  `data_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `criado_por` (`criado_por`),
  KEY `idx_status` (`status`),
  KEY `idx_nome_rota` (`nome_rota`),
  CONSTRAINT `rotas_ibfk_1` FOREIGN KEY (`criado_por`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rotas`
--

LOCK TABLES `rotas` WRITE;
/*!40000 ALTER TABLE `rotas` DISABLE KEYS */;
/*!40000 ALTER TABLE `rotas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessoes`
--

DROP TABLE IF EXISTS `sessoes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessoes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `token_sessao` varchar(255) NOT NULL,
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_expiracao` datetime NOT NULL,
  `activa` tinyint(1) DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `token_sessao` (`token_sessao`),
  KEY `idx_token` (`token_sessao`),
  KEY `idx_usuario` (`usuario_id`),
  CONSTRAINT `sessoes_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessoes`
--

LOCK TABLES `sessoes` WRITE;
/*!40000 ALTER TABLE `sessoes` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessoes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `solicitacoes_transporte`
--

DROP TABLE IF EXISTS `solicitacoes_transporte`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `solicitacoes_transporte` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `viatura_id` int DEFAULT NULL,
  `origem` varchar(200) NOT NULL,
  `destino` varchar(200) NOT NULL,
  `data_saida` datetime NOT NULL,
  `data_retorno` datetime DEFAULT NULL,
  `motivo` text NOT NULL,
  `passageiros` int DEFAULT '1',
  `estado` enum('pendente','aprovada','rejeitada','concluida','cancelada') DEFAULT 'pendente',
  `data_solicitacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `observacoes` text,
  `status` enum('pendente','concluida','a processar') DEFAULT 'pendente',
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `viatura_id` (`viatura_id`),
  CONSTRAINT `solicitacoes_transporte_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `solicitacoes_transporte_ibfk_2` FOREIGN KEY (`viatura_id`) REFERENCES `viaturas` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `solicitacoes_transporte`
--

LOCK TABLES `solicitacoes_transporte` WRITE;
/*!40000 ALTER TABLE `solicitacoes_transporte` DISABLE KEYS */;
/*!40000 ALTER TABLE `solicitacoes_transporte` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `solicitacoes_viagem`
--

DROP TABLE IF EXISTS `solicitacoes_viagem`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `solicitacoes_viagem` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `viatura_id` int DEFAULT NULL,
  `origem_endereco` text NOT NULL,
  `origem_latitude` decimal(10,8) NOT NULL,
  `origem_longitude` decimal(11,8) NOT NULL,
  `destino_endereco` text NOT NULL,
  `destino_latitude` decimal(10,8) NOT NULL,
  `destino_longitude` decimal(11,8) NOT NULL,
  `distancia_km` decimal(8,2) NOT NULL,
  `tempo_estimado_minutos` int NOT NULL,
  `tarifa_estimada` decimal(10,2) NOT NULL,
  `tarifa_final` decimal(10,2) DEFAULT NULL,
  `status` enum('pendente','aceita','a_caminho','em_andamento','concluida','cancelada','rejeitada') DEFAULT 'pendente',
  `motivo_cancelamento` text,
  `data_solicitacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_aceitacao` timestamp NULL DEFAULT NULL,
  `data_inicio` timestamp NULL DEFAULT NULL,
  `data_conclusao` timestamp NULL DEFAULT NULL,
  `avaliacao_motorista` int DEFAULT NULL,
  `avaliacao_passageiro` int DEFAULT NULL,
  `comentario_motorista` text,
  `comentario_passageiro` text,
  `preco` decimal(10,0) DEFAULT '0',
  `rota_id` int DEFAULT NULL,
  `tipo_viagem` enum('rota_fixa','personalizada') DEFAULT 'personalizada',
  `avaliacao_rota` int DEFAULT NULL,
  `comentario_rota` text,
  `avaliacao` int DEFAULT NULL,
  `motorista_id` int DEFAULT NULL,
  `cobrador_id` int DEFAULT NULL,
  `metodo_pagamento` enum('dinheiro','multicaixa','transferencia','pix','carteira') DEFAULT 'dinheiro',
  `hora_embarque` timestamp NULL DEFAULT NULL,
  `hora_desembarque` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_usuario_status` (`usuario_id`,`status`),
  KEY `idx_data_solicitacao` (`data_solicitacao`),
  KEY `idx_status` (`status`),
  KEY `idx_solicitacoes_usuario_data` (`usuario_id`,`data_solicitacao`),
  KEY `idx_solicitacoes_status_data` (`status`,`data_solicitacao`),
  KEY `idx_rota` (`rota_id`),
  KEY `idx_tipo_viagem` (`tipo_viagem`),
  KEY `viatura_id` (`viatura_id`),
  KEY `motorista_id` (`motorista_id`),
  KEY `cobrador_id` (`cobrador_id`),
  CONSTRAINT `solicitacoes_viagem_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `solicitacoes_viagem_ibfk_10` FOREIGN KEY (`rota_id`) REFERENCES `rota` (`id`) ON DELETE SET NULL,
  CONSTRAINT `solicitacoes_viagem_ibfk_2` FOREIGN KEY (`viatura_id`) REFERENCES `viaturas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `solicitacoes_viagem_ibfk_3` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `solicitacoes_viagem_ibfk_4` FOREIGN KEY (`viatura_id`) REFERENCES `viaturas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `solicitacoes_viagem_ibfk_5` FOREIGN KEY (`rota_id`) REFERENCES `rota` (`id`) ON DELETE SET NULL,
  CONSTRAINT `solicitacoes_viagem_ibfk_6` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `solicitacoes_viagem_ibfk_7` FOREIGN KEY (`viatura_id`) REFERENCES `viaturas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `solicitacoes_viagem_ibfk_8` FOREIGN KEY (`motorista_id`) REFERENCES `motoristas1` (`id`) ON DELETE SET NULL,
  CONSTRAINT `solicitacoes_viagem_ibfk_9` FOREIGN KEY (`cobrador_id`) REFERENCES `cobradores` (`id`) ON DELETE SET NULL,
  CONSTRAINT `solicitacoes_viagem_chk_1` CHECK ((`avaliacao_motorista` between 1 and 5)),
  CONSTRAINT `solicitacoes_viagem_chk_2` CHECK ((`avaliacao_passageiro` between 1 and 5)),
  CONSTRAINT `solicitacoes_viagem_chk_3` CHECK ((`avaliacao_rota` between 1 and 5)),
  CONSTRAINT `solicitacoes_viagem_chk_4` CHECK ((`avaliacao` between 1 and 5))
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `solicitacoes_viagem`
--

LOCK TABLES `solicitacoes_viagem` WRITE;
/*!40000 ALTER TABLE `solicitacoes_viagem` DISABLE KEYS */;
/*!40000 ALTER TABLE `solicitacoes_viagem` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tarefas`
--

DROP TABLE IF EXISTS `tarefas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tarefas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int DEFAULT NULL,
  `veiculo_id` int DEFAULT NULL,
  `viatura_id` int DEFAULT NULL,
  `data_viagem` date DEFAULT NULL,
  `hora_inicio` time DEFAULT NULL,
  `hora_fim` time DEFAULT NULL,
  `rota` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status` enum('pendente','em progresso','concluída','cancelada') COLLATE utf8mb4_general_ci DEFAULT 'pendente',
  `rota_id` int DEFAULT NULL,
  `terminal_partida` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `terminal_destino` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `data_tarefa` date DEFAULT NULL,
  `total_passageiros` int DEFAULT '0',
  `total_arrecadado` decimal(10,2) DEFAULT '0.00',
  `observacoes` text COLLATE utf8mb4_general_ci,
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_inicio` datetime DEFAULT NULL,
  `cobrador_id` int DEFAULT NULL,
  `passageiros` int DEFAULT '0',
  `receita` decimal(10,2) DEFAULT '0.00',
  `combustivel_gasto` decimal(8,2) DEFAULT NULL COMMENT 'Litros gastos',
  `data_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `veiculo_id` (`veiculo_id`),
  KEY `viatura_id` (`viatura_id`),
  KEY `fk_viagens_rotas` (`rota_id`),
  KEY `idx_tarefas_rota` (`rota_id`),
  KEY `idx_tarefas_viatura` (`viatura_id`),
  KEY `idx_tarefas_data` (`data_tarefa`),
  KEY `idx_tarefas_status` (`status`),
  KEY `_cobrador_id_fk` (`cobrador_id`),
  CONSTRAINT `_cobrador_id_fk` FOREIGN KEY (`cobrador_id`) REFERENCES `cobradores` (`id`),
  CONSTRAINT `fk_viagens_rotas` FOREIGN KEY (`rota_id`) REFERENCES `rota` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `tarefas_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `tarefas_ibfk_2` FOREIGN KEY (`veiculo_id`) REFERENCES `veiculos` (`id`),
  CONSTRAINT `tarefas_ibfk_3` FOREIGN KEY (`viatura_id`) REFERENCES `viaturas` (`id`),
  CONSTRAINT `tarefas_ibfk_4` FOREIGN KEY (`viatura_id`) REFERENCES `viaturas` (`id`),
  CONSTRAINT `tarefas_ibfk_5` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `tarefas_ibfk_6` FOREIGN KEY (`rota_id`) REFERENCES `rota` (`id`),
  CONSTRAINT `tarefas_ibfk_7` FOREIGN KEY (`viatura_id`) REFERENCES `viaturas` (`id`),
  CONSTRAINT `tarefas_ibfk_8` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tarefas`
--

LOCK TABLES `tarefas` WRITE;
/*!40000 ALTER TABLE `tarefas` DISABLE KEYS */;
INSERT INTO `tarefas` VALUES (11,7,NULL,8,'2025-01-12','09:00:00','11:11:00',NULL,'concluída',8,'','',NULL,0,0.00,NULL,'2025-09-03 18:40:43',NULL,NULL,0,0.00,NULL,'2025-09-04 17:08:38'),(12,7,NULL,1,'2025-01-05','08:00:00','18:00:00',NULL,'concluída',1,'','',NULL,0,0.00,NULL,'2025-09-03 18:40:43',NULL,NULL,0,0.00,NULL,'2025-09-04 17:08:38'),(13,8,NULL,2,'2025-02-12','12:20:00','13:30:00',NULL,'concluída',7,'','',NULL,0,0.00,NULL,'2025-09-03 18:40:43',NULL,NULL,0,0.00,NULL,'2025-09-04 17:08:38'),(14,7,NULL,1,'2025-01-06','08:00:00','18:00:00',NULL,'',3,'','',NULL,0,0.00,NULL,'2025-09-03 18:40:43',NULL,NULL,0,0.00,NULL,'2025-09-04 17:08:38'),(15,12,NULL,1,NULL,NULL,NULL,NULL,'',2,'','',NULL,0,0.00,NULL,'2025-09-03 18:40:43',NULL,NULL,0,0.00,NULL,'2025-09-04 17:08:38'),(16,12,NULL,1,NULL,NULL,NULL,NULL,'',2,'','',NULL,0,0.00,NULL,'2025-09-03 18:40:43',NULL,NULL,0,0.00,NULL,'2025-09-04 17:08:38'),(17,12,NULL,1,NULL,NULL,NULL,NULL,'',2,'','',NULL,0,0.00,NULL,'2025-09-03 18:40:43',NULL,NULL,0,0.00,NULL,'2025-09-04 17:08:38'),(18,12,NULL,1,NULL,NULL,NULL,NULL,'',2,'','',NULL,0,0.00,NULL,'2025-09-03 18:40:43',NULL,NULL,0,0.00,NULL,'2025-09-04 17:08:38'),(19,12,NULL,1,NULL,NULL,NULL,NULL,'',2,'','',NULL,0,0.00,NULL,'2025-09-03 18:40:43',NULL,NULL,0,0.00,NULL,'2025-09-04 17:08:38'),(20,12,NULL,1,NULL,NULL,NULL,NULL,'',2,'','',NULL,0,0.00,NULL,'2025-09-03 18:40:43',NULL,NULL,0,0.00,NULL,'2025-09-04 17:08:38'),(21,12,NULL,1,NULL,NULL,NULL,NULL,'',2,'','',NULL,0,0.00,NULL,'2025-09-03 18:40:43',NULL,NULL,0,0.00,NULL,'2025-09-04 17:08:38'),(22,12,NULL,1,NULL,NULL,NULL,NULL,'',2,'','',NULL,0,0.00,NULL,'2025-09-03 18:40:43',NULL,NULL,0,0.00,NULL,'2025-09-04 17:08:38'),(23,10,NULL,9,NULL,NULL,NULL,NULL,'concluída',9,'','',NULL,0,0.00,NULL,'2025-09-03 18:40:43',NULL,NULL,0,0.00,NULL,'2025-09-04 17:08:38'),(24,10,NULL,9,NULL,NULL,NULL,NULL,'',9,'','',NULL,0,0.00,NULL,'2025-09-03 18:40:43',NULL,NULL,0,0.00,NULL,'2025-09-04 17:08:38'),(25,12,NULL,8,NULL,NULL,NULL,NULL,'',4,'','',NULL,0,0.00,NULL,'2025-09-03 18:40:43',NULL,NULL,0,0.00,NULL,'2025-09-04 17:08:38'),(26,12,NULL,8,NULL,NULL,NULL,NULL,'',4,'','',NULL,0,0.00,NULL,'2025-09-03 18:40:43',NULL,NULL,0,0.00,NULL,'2025-09-04 17:08:38'),(27,7,NULL,7,NULL,NULL,NULL,NULL,'',2,'','',NULL,0,0.00,NULL,'2025-09-03 18:40:43',NULL,NULL,0,0.00,NULL,'2025-09-04 17:08:38'),(28,7,NULL,7,NULL,NULL,NULL,NULL,'',2,'','',NULL,0,0.00,NULL,'2025-09-03 18:40:43',NULL,NULL,0,0.00,NULL,'2025-09-04 17:08:38'),(29,7,NULL,1,NULL,NULL,NULL,NULL,'',1,'','',NULL,0,0.00,NULL,'2025-09-03 18:40:43',NULL,NULL,0,0.00,NULL,'2025-09-04 17:08:38'),(30,10,NULL,2,NULL,NULL,NULL,NULL,'',2,'','',NULL,0,0.00,NULL,'2025-09-03 18:40:43',NULL,NULL,0,0.00,NULL,'2025-09-04 17:08:38'),(31,7,NULL,1,'2025-02-22','12:02:00','22:02:00',NULL,'pendente',9,'','',NULL,0,0.00,NULL,'2025-09-03 18:40:43',NULL,NULL,0,0.00,NULL,'2025-09-04 17:08:38'),(32,10,NULL,9,'2025-05-12','04:30:00','12:00:00',NULL,'pendente',7,'','',NULL,0,0.00,NULL,'2025-09-03 18:40:43',NULL,NULL,0,0.00,NULL,'2025-09-04 17:08:38');
/*!40000 ALTER TABLE `tarefas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `terminais`
--

DROP TABLE IF EXISTS `terminais`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `terminais` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nome` varchar(255) NOT NULL,
  `codigo` varchar(50) NOT NULL,
  `endereco` text NOT NULL,
  `cidade` varchar(100) DEFAULT 'Maputo',
  `capacidade` int DEFAULT NULL,
  `status` enum('ativo','inativo','manutencao') DEFAULT 'ativo',
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `telefone` varchar(20) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `responsavel` varchar(255) DEFAULT NULL,
  `data_inauguracao` date DEFAULT NULL,
  `horario_funcionamento` varchar(100) DEFAULT NULL,
  `observacoes` text,
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo` (`codigo`),
  KEY `idx_terminais_nome` (`nome`),
  KEY `idx_terminais_status` (`status`),
  KEY `idx_terminais_codigo` (`codigo`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `terminais`
--

LOCK TABLES `terminais` WRITE;
/*!40000 ALTER TABLE `terminais` DISABLE KEYS */;
INSERT INTO `terminais` VALUES (1,'Terminal da Zona Verde','TZV','Avenida Marginal, Zona Verde','Maputo',500,'ativo',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2025-09-03 15:25:19','2025-09-03 15:25:19'),(2,'Terminal Central','TC','Praça Central, Centro da Cidade','Maputo',800,'ativo',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2025-09-03 15:25:19','2025-09-03 15:25:19'),(3,'Terminal Norte','TN','Avenida do Norte, Zona Industrial','Maputo',300,'ativo',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2025-09-03 15:25:19','2025-09-03 15:25:19'),(4,'Terminal Sul','TS','Avenida do Sul, Costa do Sol','Maputo',400,'manutencao',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2025-09-03 15:25:19','2025-09-03 15:25:19'),(5,'Terminal da Junta','TJ','Avenida Francisco Orlando Magumbwe','Maputo',600,'ativo',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2025-09-03 15:35:41','2025-09-03 15:35:41'),(6,'Terminal de Xipamanine','TXP','Mercado de Xipamanine','Maputo',350,'ativo',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2025-09-03 15:35:41','2025-09-03 15:35:41'),(7,'Terminal do Museu','TM','Praça Travessia do Zambeze','Maputo',450,'ativo',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2025-09-03 15:35:41','2025-09-03 15:35:41'),(8,'Terminal de Mavalane','TMA','Avenida de Mavalane','Maputo',400,'ativo',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2025-09-03 15:35:41','2025-09-03 15:35:41'),(9,'Terminal de Benfica','TB','Estrada Nacional Nº 4','Maputo',300,'ativo',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2025-09-03 15:35:41','2025-09-03 15:35:41'),(10,'Terminal de Matola Gare','TMG','Cidade da Matola','Matola',500,'ativo',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2025-09-03 15:35:41','2025-09-03 15:35:41'),(11,'Terminal de Machava','TMC','Vila de Machava','Matola',350,'ativo',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2025-09-03 15:35:41','2025-09-03 15:35:41'),(12,'Terminal de Boane','TBO','Vila de Boane','Boane',250,'ativo',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2025-09-03 15:35:41','2025-09-03 15:35:41'),(13,'Terminal de Marracuene','TMR','Vila de Marracuene','Marracuene',280,'ativo',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2025-09-03 15:35:41','2025-09-03 15:35:41'),(14,'Terminal de Catembe','TCT','Bairro Chali','Maputo',200,'ativo',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2025-09-03 15:35:41','2025-09-03 15:35:41'),(15,'Terminal da Baixa','TBX','Baixa de Maputo','Maputo',700,'ativo',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2025-09-03 15:35:41','2025-09-03 15:35:41'),(16,'Terminal da Matola A','TMA2','Matola A','Matola',320,'ativo',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2025-09-03 15:35:41','2025-09-03 15:35:41'),(17,'Terminal de Infulene','TIF','Estrada de Infulene','Maputo',180,'ativo',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2025-09-03 15:35:41','2025-09-03 15:35:41'),(18,'Terminal de Zona Verdem','TZVM','Zona Verdem','Maputo',220,'ativo',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2025-09-03 15:35:41','2025-09-03 15:35:41'),(19,'Terminal de FPLM','TFPLM','Bairro FPLM','Maputo',270,'ativo',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2025-09-03 15:35:41','2025-09-03 15:35:41');
/*!40000 ALTER TABLE `terminais` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tipos_manutencao`
--

DROP TABLE IF EXISTS `tipos_manutencao`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tipos_manutencao` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nome` varchar(50) NOT NULL,
  `descricao` text,
  `intervalo_km` int DEFAULT NULL,
  `intervalo_meses` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tipos_manutencao`
--

LOCK TABLES `tipos_manutencao` WRITE;
/*!40000 ALTER TABLE `tipos_manutencao` DISABLE KEYS */;
/*!40000 ALTER TABLE `tipos_manutencao` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tokens_autenticacao`
--

DROP TABLE IF EXISTS `tokens_autenticacao`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tokens_autenticacao` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `token` varchar(255) NOT NULL,
  `expiracao` datetime NOT NULL,
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `usuario_id` (`usuario_id`),
  UNIQUE KEY `token` (`token`),
  KEY `idx_token` (`token`),
  KEY `idx_expiracao` (`expiracao`),
  KEY `idx_usuario_token` (`usuario_id`,`token`),
  CONSTRAINT `tokens_autenticacao_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tokens_autenticacao`
--

LOCK TABLES `tokens_autenticacao` WRITE;
/*!40000 ALTER TABLE `tokens_autenticacao` DISABLE KEYS */;
/*!40000 ALTER TABLE `tokens_autenticacao` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `transacoes`
--

DROP TABLE IF EXISTS `transacoes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `transacoes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int DEFAULT NULL,
  `tipo` enum('recarga','pagamento_viagem','estorno','transferencia','taxa') DEFAULT NULL,
  `valor` decimal(15,2) NOT NULL,
  `metodo_pagamento` enum('dinheiro','multicaixa','transferencia','pix','mbway','carteira','mpesa','mcash','emola','ebanking','ponto24') DEFAULT 'carteira',
  `referencia` varchar(100) DEFAULT NULL,
  `descricao` text,
  `status` enum('pendente','concluida','falha','estornada') DEFAULT 'pendente',
  `viagem_id` int DEFAULT NULL,
  `data_transacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_processamento` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `viagem_id` (`viagem_id`),
  KEY `idx_usuario_tipo` (`usuario_id`,`tipo`),
  KEY `idx_data_transacao` (`data_transacao`),
  KEY `idx_status` (`status`),
  CONSTRAINT `transacoes_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `transacoes_ibfk_2` FOREIGN KEY (`viagem_id`) REFERENCES `solicitacoes_viagem` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transacoes`
--

LOCK TABLES `transacoes` WRITE;
/*!40000 ALTER TABLE `transacoes` DISABLE KEYS */;
INSERT INTO `transacoes` VALUES (1,9,'recarga',20.00,'mpesa','222222','Recarga via mpesa','concluida',NULL,'2025-09-04 13:09:03',NULL),(2,9,'recarga',800.00,'mcash','123459','Recarga via mcash','concluida',NULL,'2025-09-04 13:09:34',NULL),(3,9,'recarga',1200.00,'emola','09870','Recarga via emola','concluida',NULL,'2025-09-04 13:10:06',NULL),(4,9,'recarga',550.00,'ebanking','','Recarga via ebanking','concluida',NULL,'2025-09-04 13:11:36',NULL),(5,9,'recarga',560.00,'ebanking','','Recarga via ebanking','concluida',NULL,'2025-09-04 13:11:52',NULL),(6,9,'recarga',280.00,'ponto24','','Recarga via ponto24','concluida',NULL,'2025-09-04 13:12:10',NULL),(7,9,'recarga',280.00,'ponto24','','Recarga via ponto24','concluida',NULL,'2025-09-04 13:12:25',NULL);
/*!40000 ALTER TABLE `transacoes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `usuarios`
--

DROP TABLE IF EXISTS `usuarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `usuarios` (
  `id` int NOT NULL AUTO_INCREMENT,
  `foto_perfil` blob,
  `nome` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `país` varchar(120) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `pais` varchar(120) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `provincia` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `cidade` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `nome_utilizador` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `data_nascimento` date DEFAULT NULL,
  `tipo_carta` enum('ligeiro','ligeiro-pesado','cargas-perigosas','publico','profissional','outros','A','B','C','D','E','Nenhuma','') COLLATE utf8mb4_general_ci DEFAULT '',
  `genero` enum('femenino','masculino','outros') COLLATE utf8mb4_general_ci DEFAULT 'masculino',
  `tipo_usuario` enum('proprietario','motorista','cobrador','passageiro','outros','admin') COLLATE utf8mb4_general_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `senha` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `criado_em` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `foto_viatura` blob,
  `telefone` varchar(30) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status` enum('ativo','inativo') COLLATE utf8mb4_general_ci DEFAULT 'ativo',
  `viatura_id` int DEFAULT NULL,
  `idade` int DEFAULT NULL,
  `anos_experiencia` int DEFAULT NULL,
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `ativo` tinyint(1) DEFAULT '1',
  `dois_fatores` tinyint(1) DEFAULT '0',
  `codigo_verificacao` varchar(6) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `data_expiracao_codigo` datetime DEFAULT NULL,
  `data_actualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `ultimo_login` datetime DEFAULT NULL,
  `token_recuperacao` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `expiracao_token` datetime DEFAULT NULL,
  `distrito_municipal` varchar(120) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `posto_administrativo` varchar(120) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `bairro` varchar(120) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `rota_id` int DEFAULT NULL,
  `biografia` varchar(550) COLLATE utf8mb4_general_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_usuario_nome` (`nome`),
  UNIQUE KEY `nome_utilizador` (`nome_utilizador`),
  UNIQUE KEY `email` (`email`),
  KEY `fk_usuario_viatura` (`viatura_id`),
  KEY `idx_email` (`email`),
  KEY `idx_nome_utilizador` (`nome_utilizador`),
  KEY `idx_tipo_usuario` (`tipo_usuario`),
  KEY `idx_ativo` (`ativo`),
  KEY `_rota_id_fk` (`rota_id`),
  CONSTRAINT `_rota_id_fk` FOREIGN KEY (`rota_id`) REFERENCES `rota` (`id`),
  CONSTRAINT `fk_usuario_viatura` FOREIGN KEY (`viatura_id`) REFERENCES `viaturas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_viatura_id` FOREIGN KEY (`viatura_id`) REFERENCES `viaturas` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `usuarios`
--

LOCK TABLES `usuarios` WRITE;
/*!40000 ALTER TABLE `usuarios` DISABLE KEYS */;
INSERT INTO `usuarios` VALUES (1,NULL,'Anna','',NULL,'Maputo Provincia','Muhalaze','Masculino','1994-01-18','','masculino','proprietario','dombo1gimo@gmail.com','$2y$10$zW7RJooev5pwjMtLlEHapeuD..kkmKWsxsXwZJMtzwBc8oh/a/4Z6','2025-01-04 12:39:57',NULL,NULL,'ativo',NULL,NULL,NULL,'2025-09-04 03:41:36',1,0,NULL,NULL,'2025-09-04 14:18:14',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(7,NULL,'Maria Zibane',NULL,'Mocambique','Maputo Provincia','Muhalaze','$2y$10$BEXz/MxiJmTOgICC1PCChO1fe10odRknuMfqzKIRHF5BglXY/tCW6','1992-05-21','publico','','motorista','mariazibane@gmail.com','Femenino','2025-01-04 12:53:29',NULL,NULL,'ativo',NULL,NULL,NULL,'2025-09-04 03:41:36',1,0,NULL,NULL,'2025-09-04 14:18:14',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(8,NULL,'Carlos',NULL,'Mocambique','Gaza','Xai-xai','$2y$10$BxkWLEP11whGcjL.UA6pr.eCZx9pzVSoUyQwZWHMvTDknx1ABISsq','2012-12-12','','','cobrador','carlos@gmail.com','Masculino','2025-01-04 13:06:19',NULL,NULL,'ativo',NULL,NULL,NULL,'2025-09-04 03:41:36',1,0,NULL,NULL,'2025-09-04 14:18:14',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(9,_binary 'uploads/profile_68b9717de53d1.png','Anita',NULL,'Mocambique','Maputo Provincia','Muhalaze','Femenino','2013-02-13','','','passageiro','anadombo@gmail.com','$2y$10$RrHApRpbcCvA42yaT8I3ze1BOiSj9BQBh.2MM3PS0RmXgdia4DisC','2025-01-04 13:09:26',NULL,'8789023465','ativo',NULL,NULL,NULL,'2025-09-04 03:41:36',1,0,NULL,NULL,'2025-09-04 14:18:14',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(10,_binary 'uploads/profile_10_1756896210.jpg','Ana Crestina Dombo',NULL,'Mocambique','Maputo Provincia','Muhalaze','ADombo','2013-02-23','publico','femenino','motorista','carlota@gmail.com','$2y$10$RtKjokJrRw10gVRECySPC.ZEqAF8saozriTr..0HI/Rs8XZ2./Fe2','2025-02-04 11:22:11',NULL,'876538429','ativo',NULL,NULL,NULL,'2025-09-04 03:41:36',1,0,NULL,NULL,'2025-09-04 14:18:14',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(12,_binary 'uploads/motoristas/motorista_12_1756915782.png','Rosangela',NULL,'Mocambique','Maputo Provincia','Muhalaze','RosanA','2013-02-23','publico','femenino','motorista','rosangela@gmail.com','$2y$10$T2DvJjng.z.U7khtwP0sd.19r2q3kMytYchM.hsY/Dkb3UTTX0nlu','2025-02-04 11:23:33',NULL,NULL,'ativo',NULL,NULL,NULL,'2025-09-04 03:41:36',1,0,NULL,NULL,'2025-09-04 14:18:14',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(13,_binary 'uploads/68ba66fa39eb4.png','Gimo Dombo',NULL,'Mocambique','Maputo Provincia','Muhalaze','Gimo_Dombo','1994-01-18','','masculino','admin','dombo12gimo@gmail.com','$2y$10$pYwprwpVzZLW19NB2n0VceGaBziSizHC4eYk0L/yTFJZ3rN6eTHuG','2025-02-04 14:38:48',NULL,'876538429','ativo',NULL,NULL,NULL,'2025-09-04 03:41:36',1,0,NULL,NULL,'2025-09-05 07:11:23',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Um bom Administrador e Técnico Informático.'),(14,_binary 'uploads/profile_68bb08ade8d96.jpeg','Albino Jose ',NULL,'Mocambique','Maputo Cidade','Maputo','AJ','1991-03-31','','masculino','cobrador','albinojose@gmail.com','$2y$10$d13UdiX/2.IrrtmCJ9g3f./YhrxCw9NFH9GAm6/sHyMwrAslDr5N.','2025-02-04 16:29:44',NULL,'8655342109','ativo',NULL,NULL,NULL,'2025-09-04 03:41:36',1,0,NULL,NULL,'2025-09-05 15:59:06',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(16,_binary 'uploads/motoristas/motorista_16_1757082647.png','Anabela Carlos',NULL,'Mocambique','Maputo','Maputo','AC','1996-07-22','publico','femenino','motorista','anabela@gmail.com','$2y$10$l4FD/mIbCL7G0nEH/FqRjeGQx5xDOpM9INql8KJzac40PZ3Q7vz8C','2025-09-04 15:01:20',NULL,NULL,'ativo',NULL,NULL,NULL,'2025-09-04 15:01:20',1,0,NULL,NULL,'2025-09-05 14:30:47',NULL,NULL,NULL,'KaMavota','Posto 1','Alto Maé',NULL,NULL),(17,_binary 'uploads/profile_68bb06ff77a78.jpeg','Enoque Dombo',NULL,'Mocambique','Maputo','Matola','EDombo','2009-06-19','','masculino','passageiro','enoquedombo@gmail.com','$2y$10$ZRKN6sIWf2pzIV/Eh.y/1O/OJF7GiDhWsMHviZcblkHZ6KuG/dma2','2025-09-05 15:49:08',NULL,'843345678','ativo',NULL,NULL,NULL,'2025-09-05 15:49:08',1,0,NULL,NULL,'2025-09-05 15:51:27',NULL,NULL,NULL,'KaMubukwana','Posto 1','Malhangalene',NULL,NULL);
/*!40000 ALTER TABLE `usuarios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `veiculos`
--

DROP TABLE IF EXISTS `veiculos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `veiculos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `proprietario_id` int DEFAULT NULL,
  `placa` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `modelo` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `capacidade` int DEFAULT NULL,
  `criado_em` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `tipo` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `proprietario_id` (`proprietario_id`),
  CONSTRAINT `veiculos_ibfk_1` FOREIGN KEY (`proprietario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `veiculos`
--

LOCK TABLES `veiculos` WRITE;
/*!40000 ALTER TABLE `veiculos` DISABLE KEYS */;
/*!40000 ALTER TABLE `veiculos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `viagem`
--

DROP TABLE IF EXISTS `viagem`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `viagem` (
  `id` int NOT NULL AUTO_INCREMENT,
  `rota_id` int NOT NULL,
  `rotas_id` int NOT NULL,
  `viatura_id` int NOT NULL,
  `motorista_id` int NOT NULL,
  `horario_partida` datetime NOT NULL,
  `horario_chegada` datetime NOT NULL,
  `status` enum('solicitada','aceita','em_andamento','concluida','cancelada') COLLATE utf8mb4_general_ci DEFAULT 'solicitada',
  `tipo` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `passageiro_id` int NOT NULL,
  `origem_latitude` decimal(10,8) NOT NULL,
  `origem_longitude` decimal(11,8) NOT NULL,
  `destino_latitude` decimal(10,8) NOT NULL,
  `destino_longitude` decimal(11,8) NOT NULL,
  `distancia_km` decimal(8,2) NOT NULL,
  `tempo_estimado_minutos` int NOT NULL,
  `tarifa_final` decimal(10,2) NOT NULL,
  `data_solicitacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_inicio` timestamp NULL DEFAULT NULL,
  `data_conclusao` timestamp NULL DEFAULT NULL,
  `avaliacao_motorista` int DEFAULT NULL,
  `avaliacao_passageiro` int DEFAULT NULL,
  `comentario` text COLLATE utf8mb4_general_ci,
  `origem_endereco` text COLLATE utf8mb4_general_ci NOT NULL,
  `destino_endereco` text COLLATE utf8mb4_general_ci NOT NULL,
  `tarifa_estimada` decimal(10,2) NOT NULL,
  `metodo_pagamento` enum('dinheiro','multicaixa','transferencia','pix') COLLATE utf8mb4_general_ci DEFAULT 'dinheiro',
  `motivo_cancelamento` text COLLATE utf8mb4_general_ci,
  `avaliacao_viagem` int DEFAULT NULL,
  `data_aceitacao` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `rota_id` (`rota_id`),
  KEY `viatura_id` (`viatura_id`),
  KEY `motorista_id` (`motorista_id`),
  KEY `idx_passageiro` (`passageiro_id`),
  KEY `idx_motorista` (`motorista_id`),
  KEY `idx_status` (`status`),
  KEY `idx_data_solicitacao` (`data_solicitacao`),
  CONSTRAINT `viagem_ibfk_1` FOREIGN KEY (`rota_id`) REFERENCES `rota` (`id`) ON DELETE CASCADE,
  CONSTRAINT `viagem_ibfk_10` FOREIGN KEY (`viatura_id`) REFERENCES `viaturas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `viagem_ibfk_2` FOREIGN KEY (`rota_id`) REFERENCES `rotas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `viagem_ibfk_3` FOREIGN KEY (`rota_id`) REFERENCES `rotas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `viagem_ibfk_4` FOREIGN KEY (`viatura_id`) REFERENCES `viaturas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `viagem_ibfk_5` FOREIGN KEY (`motorista_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `viagem_ibfk_6` FOREIGN KEY (`viatura_id`) REFERENCES `viaturas` (`id`),
  CONSTRAINT `viagem_ibfk_7` FOREIGN KEY (`passageiro_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `viagem_ibfk_8` FOREIGN KEY (`passageiro_id`) REFERENCES `passageiros` (`id`) ON DELETE CASCADE,
  CONSTRAINT `viagem_ibfk_9` FOREIGN KEY (`motorista_id`) REFERENCES `motoristas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `viagem_chk_1` CHECK ((`avaliacao_motorista` between 1 and 5)),
  CONSTRAINT `viagem_chk_2` CHECK ((`avaliacao_passageiro` between 1 and 5)),
  CONSTRAINT `viagem_chk_3` CHECK ((`avaliacao_viagem` between 1 and 5))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `viagem`
--

LOCK TABLES `viagem` WRITE;
/*!40000 ALTER TABLE `viagem` DISABLE KEYS */;
/*!40000 ALTER TABLE `viagem` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `viagens`
--

DROP TABLE IF EXISTS `viagens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `viagens` (
  `id` int NOT NULL AUTO_INCREMENT,
  `rota_id` int NOT NULL,
  `motorista_id` int NOT NULL,
  `horario_partida` datetime NOT NULL,
  `horario_chegada` datetime DEFAULT NULL,
  `viatura_id` int NOT NULL,
  `passageiro_id` int NOT NULL,
  `origem_latitude` decimal(10,8) NOT NULL,
  `origem_longitude` decimal(11,8) NOT NULL,
  `destino_latitude` decimal(10,8) NOT NULL,
  `destino_longitude` decimal(11,8) NOT NULL,
  `distancia_km` decimal(8,2) NOT NULL,
  `tempo_estimado_minutos` int NOT NULL,
  `tarifa_final` decimal(10,2) NOT NULL,
  `status` enum('solicitada','aceita','em_andamento','concluida','cancelada') COLLATE utf8mb4_general_ci DEFAULT 'solicitada',
  `data_solicitacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_inicio` timestamp NULL DEFAULT NULL,
  `data_conclusao` timestamp NULL DEFAULT NULL,
  `avaliacao_motorista` int DEFAULT NULL,
  `avaliacao_passageiro` int DEFAULT NULL,
  `comentario` text COLLATE utf8mb4_general_ci,
  PRIMARY KEY (`id`),
  KEY `rota_id` (`rota_id`),
  KEY `motorista_id` (`motorista_id`),
  KEY `viatura_id` (`viatura_id`),
  KEY `passageiro_id` (`passageiro_id`),
  CONSTRAINT `viagens_ibfk_1` FOREIGN KEY (`rota_id`) REFERENCES `rotas` (`id`),
  CONSTRAINT `viagens_ibfk_2` FOREIGN KEY (`motorista_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `viagens_ibfk_3` FOREIGN KEY (`viatura_id`) REFERENCES `viaturas` (`id`),
  CONSTRAINT `viagens_ibfk_4` FOREIGN KEY (`passageiro_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `viagens_chk_1` CHECK ((`avaliacao_motorista` between 1 and 5)),
  CONSTRAINT `viagens_chk_2` CHECK ((`avaliacao_passageiro` between 1 and 5))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `viagens`
--

LOCK TABLES `viagens` WRITE;
/*!40000 ALTER TABLE `viagens` DISABLE KEYS */;
/*!40000 ALTER TABLE `viagens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `viatura_usuarios`
--

DROP TABLE IF EXISTS `viatura_usuarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `viatura_usuarios` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `viatura_id` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `viatura_id` (`viatura_id`),
  CONSTRAINT `viatura_usuarios_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `viatura_usuarios_ibfk_2` FOREIGN KEY (`viatura_id`) REFERENCES `viaturas` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `viatura_usuarios`
--

LOCK TABLES `viatura_usuarios` WRITE;
/*!40000 ALTER TABLE `viatura_usuarios` DISABLE KEYS */;
/*!40000 ALTER TABLE `viatura_usuarios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `viaturas`
--

DROP TABLE IF EXISTS `viaturas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `viaturas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `modelo` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `cor` varchar(120) COLLATE utf8mb4_general_ci DEFAULT 'padrao',
  `ano_fabrico` year DEFAULT NULL,
  `cor_faixa` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `rota_partida` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `rota_destino` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `pontos_atuacao` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `capacidade` int DEFAULT NULL,
  `matricula` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `tipo_veiculo` enum('mini_bus','coaster','machibombo','txopela','yango','taxi','carro_particular','hiance','autocarro') COLLATE utf8mb4_general_ci DEFAULT 'mini_bus',
  `capacidade_maxima` decimal(10,0) DEFAULT '0',
  `motorista_id` int DEFAULT NULL,
  `proprietario_id` int DEFAULT NULL,
  `cobrador_id` int DEFAULT NULL,
  `proprietario_email` varchar(120) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status` enum('ativo','inativo','manutencao') COLLATE utf8mb4_general_ci DEFAULT 'ativo',
  `criado_em` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `foto_viatura` blob,
  `disponiveis` enum('1','0') COLLATE utf8mb4_general_ci DEFAULT '1',
  `anos_inicio_rota` datetime DEFAULT NULL,
  `rota` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `foto_perfil` blob,
  `tipo` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `quilometragem_atual` decimal(10,2) DEFAULT '0.00',
  `marca` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `data_aquisicao` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `ano_fabricacao` year DEFAULT NULL,
  `estado` varchar(120) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `horario_saida` datetime DEFAULT NULL,
  `rota_id` int DEFAULT NULL,
  `em_servico` tinyint(1) DEFAULT '0',
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_actualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `tarifa_base` decimal(10,2) DEFAULT '0.00',
  `avaliacao_media` decimal(3,2) DEFAULT '0.00',
  `total_viagens` int DEFAULT NULL,
  `data_cadastro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `combustivel` enum('gasolina','diesel','eletrico','hibrido','gas') COLLATE utf8mb4_general_ci DEFAULT 'gasolina',
  `foto_veiculo` longblob,
  `documentos_ok` tinyint(1) DEFAULT '0',
  `seguro_valido` tinyint(1) DEFAULT '0',
  `inspecao_valida` tinyint(1) DEFAULT '0',
  `ultima_manutencao` date DEFAULT NULL,
  `proxima_manutencao` date DEFAULT NULL,
  `ano` year DEFAULT '2022',
  PRIMARY KEY (`id`),
  UNIQUE KEY `matricula` (`matricula`),
  KEY `motorista_id` (`motorista_id`),
  KEY `cobrador_id` (`cobrador_id`),
  KEY `proprietario_id` (`proprietario_id`),
  KEY `proprietario_email` (`proprietario_email`),
  KEY `idx_viaturas_status` (`status`),
  KEY `idx_viaturas_matricula` (`matricula`),
  KEY `rota_id_fk` (`rota_id`),
  KEY `total_viagens` (`total_viagens`),
  KEY `idx_viaturas_motorista_status` (`motorista_id`,`status`),
  KEY `idx_matricula` (`matricula`),
  KEY `idx_status` (`status`),
  KEY `idx_proprietario` (`proprietario_id`),
  KEY `idx_motorista` (`motorista_id`),
  CONSTRAINT `fk_viatura_proprietario` FOREIGN KEY (`proprietario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_viaturas_cobrador` FOREIGN KEY (`cobrador_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_viaturas_motorista` FOREIGN KEY (`motorista_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_viaturas_proprietario` FOREIGN KEY (`proprietario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `rota_id_fk` FOREIGN KEY (`rota_id`) REFERENCES `rota` (`id`),
  CONSTRAINT `viaturas_ibfk_1` FOREIGN KEY (`motorista_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `viaturas_ibfk_2` FOREIGN KEY (`cobrador_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `viaturas_ibfk_3` FOREIGN KEY (`proprietario_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `viaturas_ibfk_4` FOREIGN KEY (`proprietario_email`) REFERENCES `usuarios` (`email`),
  CONSTRAINT `viaturas_ibfk_5` FOREIGN KEY (`motorista_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `viaturas_ibfk_6` FOREIGN KEY (`total_viagens`) REFERENCES `viagem` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `viaturas`
--

LOCK TABLES `viaturas` WRITE;
/*!40000 ALTER TABLE `viaturas` DISABLE KEYS */;
INSERT INTO `viaturas` VALUES (1,'Coaster','Branco',2012,NULL,'Muhalaze','P. Combatentes','Primeira Rotunda, Zimpeto, Missao Roque, Malhazine, Magoanine, Hulene',42,'ANO 321 MC','coaster',0,7,1,1,NULL,'ativo','2025-02-04 11:06:06',NULL,'1',NULL,NULL,NULL,NULL,0.00,'',NULL,'2025-09-03 07:25:52','2025-09-03 09:48:23',NULL,NULL,NULL,NULL,0,'2025-09-04 09:31:08','2025-09-04 09:31:08',0.00,0.00,NULL,'2025-09-04 10:06:57','gasolina',NULL,0,0,0,NULL,NULL,NULL),(2,'Machibombo','',NULL,NULL,NULL,NULL,NULL,82,'ANQ 222 MP','coaster',0,NULL,1,NULL,NULL,'ativo','2025-02-04 11:06:06',NULL,'1',NULL,NULL,NULL,NULL,0.00,'',NULL,'2025-09-03 07:25:52','2025-09-03 07:25:52',NULL,NULL,NULL,NULL,0,'2025-09-04 09:31:08','2025-09-04 09:31:08',0.00,0.00,NULL,'2025-09-04 10:06:57','gasolina',NULL,0,0,0,NULL,NULL,NULL),(7,'Coaster','',0000,'machibombo','1','2014',NULL,72,'ABB 432 MC','mini_bus',0,NULL,1,NULL,NULL,'ativo','2025-02-04 11:06:06',NULL,'1',NULL,NULL,NULL,NULL,0.00,'',NULL,'2025-09-03 07:25:52','2025-09-03 07:25:52',NULL,NULL,NULL,NULL,0,'2025-09-04 09:31:08','2025-09-04 09:31:08',0.00,0.00,NULL,'2025-09-04 10:06:57','gasolina',NULL,0,0,0,NULL,NULL,NULL),(8,'Mini-Bus','',0000,'mini_bus','1','2013',NULL,22,'ABd 300 MC','mini_bus',0,16,1,NULL,NULL,'ativo','2025-02-04 11:06:06',NULL,'1',NULL,NULL,NULL,NULL,0.00,'',NULL,'2025-09-03 07:25:52','2025-09-05 14:30:47',NULL,NULL,NULL,NULL,0,'2025-09-04 09:31:08','2025-09-05 14:30:47',0.00,0.00,NULL,'2025-09-04 10:06:57','gasolina',NULL,0,0,0,NULL,NULL,NULL),(9,'Coaster','',0000,'mini_bus','A. Voador','P. Combatentes',NULL,22,'ANO 123 MC','machibombo',0,12,1,14,NULL,'ativo','2025-02-04 11:20:45',NULL,'1',NULL,NULL,NULL,NULL,0.00,'',NULL,'2025-09-03 07:25:52','2025-09-03 07:25:52',NULL,NULL,NULL,NULL,0,'2025-09-04 09:31:08','2025-09-04 09:31:08',0.00,0.00,NULL,'2025-09-04 10:06:57','gasolina',NULL,0,0,0,NULL,NULL,NULL),(10,'Hilux','padrao',NULL,NULL,NULL,NULL,NULL,NULL,'AB-12-CD','mini_bus',0,NULL,NULL,NULL,NULL,'ativo','2025-09-03 07:31:10',NULL,'1',NULL,NULL,NULL,NULL,125000.00,'Toyota','2020-03-15','2025-09-03 07:31:10','2025-09-03 07:31:10',2020,NULL,NULL,NULL,0,'2025-09-04 09:31:08','2025-09-04 09:31:08',0.00,0.00,NULL,'2025-09-04 10:06:57','gasolina',NULL,0,0,0,NULL,NULL,NULL),(11,'Amarok','padrao',NULL,NULL,NULL,NULL,NULL,NULL,'EF-34-GH','mini_bus',0,12,NULL,NULL,NULL,'ativo','2025-09-03 07:31:10',NULL,'1',NULL,NULL,NULL,NULL,85000.00,'Volkswagen','2021-06-20','2025-09-03 07:31:10','2025-09-03 16:09:42',2021,NULL,NULL,NULL,0,'2025-09-04 09:31:08','2025-09-04 09:31:08',0.00,0.00,NULL,'2025-09-04 10:06:57','gasolina',NULL,0,0,0,NULL,NULL,NULL),(12,'Ranger','padrao',NULL,NULL,NULL,NULL,NULL,NULL,'IJ-56-KL','mini_bus',0,NULL,NULL,NULL,NULL,'ativo','2025-09-03 07:31:10',NULL,'1',NULL,NULL,NULL,NULL,150000.00,'Ford','2019-01-10','2025-09-03 07:31:10','2025-09-03 07:31:10',2019,NULL,NULL,NULL,0,'2025-09-04 09:31:08','2025-09-04 09:31:08',0.00,0.00,NULL,'2025-09-04 10:06:57','gasolina',NULL,0,0,0,NULL,NULL,NULL),(13,'Coaster','Branco',NULL,NULL,NULL,NULL,NULL,46,'AAB 230 MC','coaster',0,NULL,13,NULL,NULL,'ativo','2025-09-05 07:31:50',NULL,'1',NULL,NULL,NULL,NULL,0.00,'Coaster',NULL,'2025-09-05 07:31:50','2025-09-05 07:31:50',NULL,NULL,NULL,NULL,0,'2025-09-05 07:31:50','2025-09-05 07:31:50',0.00,0.00,NULL,'2025-09-05 07:31:50','gasolina',NULL,0,0,0,NULL,NULL,2018);
/*!40000 ALTER TABLE `viaturas` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-09-05 18:17:19
