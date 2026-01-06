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
-- Table structure for table `logs`
--

DROP TABLE IF EXISTS `logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int DEFAULT NULL,
  `acao` varchar(255) DEFAULT 'sem acao',
  `descricao` text,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data` timestamp NULL DEFAULT NULL,
  `detalhes` text,
  `tipo` varchar(255) DEFAULT NULL,
  `pagina` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `logs_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=41 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `logs`
--

LOCK TABLES `logs` WRITE;
/*!40000 ALTER TABLE `logs` DISABLE KEYS */;
INSERT INTO `logs` VALUES (1,NULL,'Atualizou o perfil',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 Edg/137.0.0.0','2025-06-20 13:29:38',NULL,'{\"nome_antigo\":\"Gimo Dombo\",\"nome_novo\":\"Gimo Dombo\",\"idade_antiga\":\"31\",\"idade_nova\":31}','info','/dombo-Projectos/projectos_dombo1_transporteXhal/aulas_programacao/aula1/outros+/organizar-Sistema-Restaurante/php/dashboards/dashboard_admin.php'),(2,NULL,'Atualizou o perfil',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 Edg/137.0.0.0','2025-06-20 13:33:00',NULL,'{\"nome_antigo\":\"Gimo Dombo\",\"nome_novo\":\"Gimo Dombo\",\"idade_antiga\":\"31\",\"idade_nova\":31}','info','/dombo-Projectos/projectos_dombo1_transporteXhal/aulas_programacao/aula1/outros+/organizar-Sistema-Restaurante/php/dashboards/dashboard_admin.php'),(3,NULL,'Atualizou o perfil',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 Edg/137.0.0.0','2025-06-20 13:38:32',NULL,'{\"nome_antigo\":\"Gimo Dombo\",\"nome_novo\":\"Gimo Dombo\",\"idade_antiga\":\"31\",\"idade_nova\":31}','info','/dombo-Projectos/projectos_dombo1_transporteXhal/aulas_programacao/aula1/outros+/organizar-Sistema-Restaurante/php/dashboards/dashboard_admin.php'),(4,NULL,'Atualizou o perfil',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 Edg/137.0.0.0','2025-06-20 13:39:17',NULL,'{\"nome_antigo\":\"Gimo Dombo\",\"nome_novo\":\"\",\"idade_antiga\":\"31\",\"idade_nova\":0}','info','/dombo-Projectos/projectos_dombo1_transporteXhal/aulas_programacao/aula1/outros+/organizar-Sistema-Restaurante/php/dashboards/dashboard_admin.php'),(5,4,'sem acao','Adicionou bebida ID 7 - 2M','::1',NULL,'2025-06-21 05:00:09',NULL,NULL,'acao',NULL),(6,4,'sem acao','Atualizou configurações do sistema','::1',NULL,'2025-06-21 05:18:18',NULL,NULL,'acao',NULL),(7,4,'sem acao','Ativou modo plus para funcionário ID 3','::1',NULL,'2025-06-21 10:11:51',NULL,NULL,'acao',NULL),(8,4,'sem acao','Desativou modo plus para funcionário ID 3','::1',NULL,'2025-06-21 10:11:56',NULL,NULL,'acao',NULL),(9,4,'sem acao','Ativou modo plus para funcionário ID 6','::1',NULL,'2025-06-21 10:11:58',NULL,NULL,'acao',NULL),(10,4,'sem acao','Desativou modo plus para funcionário ID 6','::1',NULL,'2025-06-21 10:12:00',NULL,NULL,'acao',NULL),(11,4,'sem acao','Ativou modo plus para funcionário ID 9','::1',NULL,'2025-06-21 10:15:23',NULL,NULL,'acao',NULL),(12,4,'sem acao','Desativou modo plus para funcionário ID 9','::1',NULL,'2025-06-21 10:15:25',NULL,NULL,'acao',NULL),(13,4,'sem acao','Ativou modo plus para funcionário ID 8','::1',NULL,'2025-06-21 10:15:27',NULL,NULL,'acao',NULL),(14,4,'sem acao','Desativou modo plus para funcionário ID 8','::1',NULL,'2025-06-21 10:15:29',NULL,NULL,'acao',NULL),(15,4,'sem acao','Ativou modo plus para funcionário ID 9','::1',NULL,'2025-06-21 10:15:44',NULL,NULL,'acao',NULL),(16,4,'sem acao','Desativou modo plus para funcionário ID 9','::1',NULL,'2025-06-21 10:15:45',NULL,NULL,'acao',NULL),(17,4,'sem acao','Ativou modo plus para funcionário ID 6','::1',NULL,'2025-06-21 10:39:36',NULL,NULL,'acao',NULL),(18,4,'sem acao','Desativou modo plus para funcionário ID 6','::1',NULL,'2025-06-21 10:39:37',NULL,NULL,'acao',NULL),(19,4,'sem acao','Ativou modo plus para funcionário ID 1','::1',NULL,'2025-06-21 16:44:54',NULL,NULL,'acao',NULL),(20,4,'sem acao','Desativou modo plus para funcionário ID 1','::1',NULL,'2025-06-21 16:45:17',NULL,NULL,'acao',NULL),(21,4,'sem acao','Alterou status do restaurante para Fechado','::1',NULL,'2025-06-21 17:01:55',NULL,NULL,'acao',NULL),(22,4,'sem acao','Alterou status do restaurante para Fechado','::1',NULL,'2025-06-21 17:02:02',NULL,NULL,'acao',NULL),(23,4,'sem acao','Alterou status do restaurante para Fechado','::1',NULL,'2025-06-21 17:02:12',NULL,NULL,'acao',NULL),(24,4,'sem acao','Atualizou horários de funcionamento','::1',NULL,'2025-06-21 17:04:25',NULL,NULL,'acao',NULL),(25,4,'sem acao','Alterou status do restaurante para Fechado','::1',NULL,'2025-06-21 17:05:01',NULL,NULL,'acao',NULL),(26,4,'sem acao','Alterou status do restaurante para Aberto','::1',NULL,'2025-06-21 17:05:06',NULL,NULL,'acao',NULL),(27,4,'sem acao','Ativou modo plus para funcionário ID 3','::1',NULL,'2025-06-21 17:47:51',NULL,NULL,'acao',NULL),(28,4,'sem acao','Desativou modo plus para funcionário ID 3','::1',NULL,'2025-06-21 17:47:52',NULL,NULL,'acao',NULL),(29,4,'sem acao','Ativou modo plus para funcionário ID 3','::1',NULL,'2025-06-21 18:01:24',NULL,NULL,'acao',NULL),(30,4,'sem acao','Desativou modo plus para funcionário ID 3','::1',NULL,'2025-06-21 18:01:26',NULL,NULL,'acao',NULL),(31,4,'sem acao','Ativou modo plus para funcionário ID 8','::1',NULL,'2025-06-21 18:16:01',NULL,NULL,'acao',NULL),(32,4,'sem acao','Desativou modo plus para funcionário ID 8','::1',NULL,'2025-06-21 18:16:03',NULL,NULL,'acao',NULL),(33,10,'Atualizou o perfil',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36 Edg/137.0.0.0','2025-06-24 14:46:13',NULL,'{\"nome_antigo\":\"Carlos Macandza\",\"nome_novo\":\"Carlos Macandza\",\"idade_antiga\":\"35\",\"idade_nova\":35}','info','/dombo-Projectos/projectos_dombo1_transporteXhal/aulas_programacao/aula1/outros+/organizar-Sistema-Restaurante/php/dashboards/dashboard_admin.php'),(34,NULL,'sem acao','Item do cardápio adicionado: Sopa de legumes',NULL,NULL,'2025-06-25 10:41:34',NULL,NULL,NULL,NULL),(35,NULL,'sem acao','Item do cardápio adicionado: Sopa de legumes',NULL,NULL,'2025-06-25 10:45:14',NULL,NULL,NULL,NULL),(36,10,'sem acao','Item do cardápio adicionado: Sopa de legumes',NULL,NULL,'2025-06-25 10:45:53',NULL,NULL,NULL,NULL),(37,10,'sem acao','Item do cardápio adicionado: Sopa de legumes',NULL,NULL,'2025-06-25 10:46:46',NULL,NULL,NULL,NULL),(38,10,'sem acao','Item do cardápio excluído (ID: 1)',NULL,NULL,'2025-06-25 10:46:51',NULL,NULL,NULL,NULL),(39,10,'sem acao','Item do cardápio excluído (ID: 1)',NULL,NULL,'2025-06-25 10:51:12',NULL,NULL,NULL,NULL),(40,10,'sem acao','Item do cardápio atualizado: Sopa de legumes (ID: 2)',NULL,NULL,'2025-06-25 10:53:49',NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `logs` ENABLE KEYS */;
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
