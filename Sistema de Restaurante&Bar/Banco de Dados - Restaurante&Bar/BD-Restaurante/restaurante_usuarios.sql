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
-- Table structure for table `usuarios`
--

DROP TABLE IF EXISTS `usuarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `usuarios` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `apelido` varchar(100) DEFAULT NULL,
  `usuario` varchar(50) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `data_nascimento` date DEFAULT NULL,
  `bairro` varchar(100) DEFAULT NULL,
  `celular` varchar(20) DEFAULT NULL,
  `nuit` varchar(20) DEFAULT NULL,
  `cartao_saude` varchar(50) DEFAULT NULL,
  `senha` varchar(255) NOT NULL,
  `cargo` enum('funcionario-plus','funcionario-balcao','funcionario-interacao','gerente','patrao','administrador','outros') DEFAULT 'funcionario-interacao',
  `tipo` varchar(50) DEFAULT NULL,
  `modo_gerente` tinyint(1) DEFAULT '0',
  `estado` char(2) DEFAULT NULL,
  `foto` blob,
  `data_cadastro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `ativo` tinyint(1) DEFAULT '1',
  `gerente_id` int DEFAULT NULL,
  `data_admissao` date DEFAULT NULL,
  `data_contratacao` date DEFAULT NULL,
  `salario_base` decimal(10,2) NOT NULL DEFAULT '8200.00',
  `token_expira` datetime DEFAULT NULL,
  `token_recuperacao` varchar(64) DEFAULT NULL,
  `id_funcionario` int DEFAULT NULL,
  `turno` varchar(255) DEFAULT NULL,
  `foto_perfil` longblob,
  `avatar` varchar(255) DEFAULT NULL,
  `ultimo_acesso` datetime DEFAULT NULL,
  `online` tinyint(1) DEFAULT '0',
  `funcionario_id` int DEFAULT NULL,
  `nivel_acesso` enum('funcionario-interacao','funcionario-balcao','funcionario-plus','gerente','patrao','admin','administrador','dep-rh','dep-tic','dep-outros','intermediario','basico','avancado') DEFAULT 'basico',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `status` enum('ativo','inativo','suspenso') DEFAULT 'ativo',
  `ultimo_login` datetime DEFAULT NULL,
  `ip_ultimo_login` varchar(45) DEFAULT NULL,
  `idade` int DEFAULT NULL,
  `modo_plus` tinyint(1) DEFAULT '0',
  `data_criacao` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `usuario` (`usuario`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `funcionario_id` (`funcionario_id`),
  KEY `fk_gerente` (`gerente_id`),
  CONSTRAINT `fk_gerente` FOREIGN KEY (`gerente_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `fk_usuarios_funcionario` FOREIGN KEY (`funcionario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `usuarios`
--

LOCK TABLES `usuarios` WRITE;
/*!40000 ALTER TABLE `usuarios` DISABLE KEYS */;
INSERT INTO `usuarios` VALUES (3,'Fernando',NULL,'FL','fulane@gmail.com','1994-05-22','Maxaquene','84444321','222222222','987123654','$2y$10$BU5IMc9wX/bPxDUfz.oo1er6DrKquYMch2scB/ouThIH0/lj.xDIK','funcionario-interacao',NULL,0,NULL,NULL,'2025-06-10 12:42:54',1,NULL,NULL,NULL,12200.00,NULL,NULL,0,'laboral',NULL,NULL,NULL,0,NULL,'funcionario-interacao','2025-06-15 03:04:18','2025-06-21 18:01:26','ativo',NULL,NULL,31,0,NULL),(4,'Ana Crestina Dombo',NULL,'AD','anadombo@gmail.com','2013-02-23','Muhalaze','876538429','987654120','123498567','$2y$10$rkushlb7R6IHDa9MwBMrheNNRJNp6VMaGx1AfHpFE19OBhEm35hxS','gerente',NULL,0,NULL,NULL,'2025-06-10 12:44:46',1,NULL,NULL,NULL,17800.00,NULL,NULL,0,'laboral',NULL,NULL,NULL,0,NULL,'funcionario-interacao','2025-06-15 03:04:18','2025-06-21 18:15:17','ativo','2025-06-21 20:15:17',NULL,12,0,NULL),(5,'Maria Zibane',NULL,'MZ','mariazibane@gmail.com','1992-06-18','Muhalaze','842249531','987654120','987123652','$2y$10$tCdLEWVuA3tZhX9ERT5q.eeGIMzZn4KADGL5RIGWUxcUhwjGt9f0W','patrao',NULL,0,NULL,NULL,'2025-06-10 12:46:07',1,NULL,NULL,NULL,8500.00,NULL,NULL,0,'laboral',NULL,NULL,NULL,0,NULL,'funcionario-interacao','2025-06-15 03:04:18','2025-06-27 03:34:14','ativo','2025-06-27 05:34:14',NULL,33,0,NULL),(7,'Alice Clara','Sitoi','AC','aliceclara@gmail.com','2009-01-21','Boquisso','84444323','852654345','987123100','$2y$10$d2OLs4PE3T50Nm1coUEFke7EMRtjJFlBeQl8jF.5.cK7WONCm8Qay','funcionario-interacao','',0,'',NULL,'2025-06-10 12:49:13',1,NULL,NULL,NULL,12200.00,NULL,NULL,0,'laboral',NULL,NULL,NULL,0,NULL,'funcionario-interacao','2025-06-15 03:04:18','2025-06-30 07:25:46','ativo','2025-06-30 09:25:46',NULL,16,0,NULL),(8,'Ivone','Chongo','IC','ivone@gmail.com','1993-02-22','Muhalaze','8444432554','987654010','970154771','0','funcionario-interacao','regular',0,'mp',NULL,'2025-06-11 16:32:10',1,NULL,'2019-07-12','2019-07-20',8200.00,NULL,NULL,NULL,'0',NULL,NULL,NULL,0,NULL,'funcionario-interacao','2025-06-15 03:04:18','2025-06-24 14:22:22','ativo',NULL,NULL,32,0,NULL),(9,'Talita','Chilengue','TC','talita@gmail.com','1994-08-17','T3','832249871','22095479','990312991','$2y$10$UAtBP2H1ymh9YpjfwrdUq.RjJp63I9Anm/dG0vk5Kqq2/xYWmZEzO','funcionario-plus','regular',0,'mc',NULL,'2025-06-11 16:34:12',1,NULL,'2020-05-14','2020-05-20',8200.00,NULL,NULL,NULL,'laboral',NULL,NULL,NULL,0,NULL,'funcionario-plus','2025-06-15 03:04:18','2025-06-25 07:23:02','ativo',NULL,NULL,30,0,NULL),(10,'Carlos Macandza',NULL,'CM','carlosmacandaz@gmail.com','1990-04-04','','(','124944670','987123101','$2y$10$xDrhJMKlqBhnTQ1NCBhEkOuTwh4.m6HKRSaWIYVYAqvNHK29I3R0m','funcionario-plus',NULL,0,NULL,NULL,'2025-06-23 20:36:52',1,NULL,NULL,NULL,15500.00,NULL,NULL,NULL,'laboral','',NULL,NULL,0,NULL,'funcionario-interacao','2025-06-23 20:36:52','2025-06-29 13:39:59','ativo','2025-06-29 15:39:59',NULL,35,0,NULL),(11,'Gimo','Dombo','GD','dombo1gimo@gmail.com','1994-01-18','Muhalaze','848860487','199237450','970154670','0','administrador','Tecnico Informatico',0,'mc',NULL,'2025-06-24 13:54:26',1,NULL,'2016-06-18','2016-06-26',8200.00,NULL,NULL,NULL,'0',NULL,NULL,NULL,0,NULL,'admin','2025-06-24 13:54:26','2025-06-24 14:19:30','ativo',NULL,NULL,31,0,'2025-06-24 15:54:26'),(12,'Almeida',NULL,NULL,'almeidachambal@gmail.com',NULL,NULL,NULL,NULL,NULL,'$2y$10$vUb9AiRVd2LWQhbSJ/H5dOfuPwvuSjHxn.EyhPP6N8dgYHMQgb.wO','funcionario-balcao',NULL,0,NULL,NULL,'2025-06-27 03:49:13',1,NULL,NULL,NULL,8200.00,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,NULL,'basico','2025-06-27 03:49:13','2025-06-27 03:49:13','ativo',NULL,NULL,NULL,0,'2025-06-27 05:49:13');
/*!40000 ALTER TABLE `usuarios` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-07-02 18:21:09
