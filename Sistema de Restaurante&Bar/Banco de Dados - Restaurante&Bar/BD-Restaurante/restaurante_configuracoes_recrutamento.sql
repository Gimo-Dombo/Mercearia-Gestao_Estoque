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
-- Table structure for table `configuracoes_recrutamento`
--

DROP TABLE IF EXISTS `configuracoes_recrutamento`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `configuracoes_recrutamento` (
  `id` int NOT NULL AUTO_INCREMENT,
  `metodo` varchar(50) NOT NULL,
  `tipo_recomendacao` varchar(100) DEFAULT NULL,
  `nome_usuario` varchar(100) NOT NULL,
  `cargo` varchar(100) NOT NULL,
  `lotacao` varchar(100) NOT NULL,
  `qualidade_funcionario` varchar(100) DEFAULT NULL,
  `formacao` varchar(100) DEFAULT NULL,
  `data_concurso_rep` date DEFAULT NULL,
  `ano_concurso_rep` int DEFAULT NULL,
  `tipo_concurso_rep` varchar(50) DEFAULT NULL,
  `data_concurso_supl` date DEFAULT NULL,
  `ano_concurso_supl` int DEFAULT NULL,
  `tipo_concurso_supl` varchar(50) DEFAULT NULL,
  `data_inicio_probatorio` date DEFAULT NULL,
  `data_fim_probatorio` date DEFAULT NULL,
  `outros` text,
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `id_usuario` int DEFAULT NULL,
  `tem_acesso` tinyint(1) DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `fk_id_usuario` (`id_usuario`),
  CONSTRAINT `fk_id_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `configuracoes_recrutamento`
--

LOCK TABLES `configuracoes_recrutamento` WRITE;
/*!40000 ALTER TABLE `configuracoes_recrutamento` DISABLE KEYS */;
INSERT INTO `configuracoes_recrutamento` VALUES (1,'Concurso Publico','','Luis Matola','Técnico de Sistema CCTV','Departamento de Administração','','',NULL,NULL,'',NULL,NULL,'','2022-10-10','2023-01-10','','2025-06-10 08:57:26',NULL,1),(2,'Concurso Interno','','Carlos Wate','Sociologo','Departamento de Administração','','',NULL,NULL,'',NULL,NULL,'','2022-07-10','2022-10-10','','2025-06-10 08:58:10',NULL,1);
/*!40000 ALTER TABLE `configuracoes_recrutamento` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-07-02 18:21:13
