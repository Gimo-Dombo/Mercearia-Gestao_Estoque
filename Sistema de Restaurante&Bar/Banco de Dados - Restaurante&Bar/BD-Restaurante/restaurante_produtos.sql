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
-- Table structure for table `produtos`
--

DROP TABLE IF EXISTS `produtos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `produtos` (
  `id_produto` int NOT NULL AUTO_INCREMENT,
  `nome_produto` varchar(100) NOT NULL,
  `extensao_produto` varchar(50) DEFAULT NULL,
  `quantidade` int NOT NULL DEFAULT '0',
  `preco_compra` decimal(10,2) DEFAULT '0.00',
  `preco_venda` decimal(10,2) DEFAULT '0.00',
  `data_validade` date DEFAULT NULL,
  `data_fabricacao` date DEFAULT NULL,
  `fornecedor` varchar(100) DEFAULT NULL,
  `localizacao` varchar(100) DEFAULT NULL,
  `observacoes` text,
  `data_cadastro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `categoria` varchar(140) DEFAULT NULL,
  `descricao` text,
  `preco` decimal(10,2) NOT NULL,
  `quantidade_estoque` int DEFAULT '0',
  `estoque_minimo` int DEFAULT '5',
  `ativo` tinyint(1) DEFAULT '1',
  `categoria_id` int DEFAULT NULL,
  `codigo` varchar(20) DEFAULT NULL,
  `ingredientes` text,
  `preco_promocional` decimal(10,2) DEFAULT NULL,
  `custo` decimal(10,2) DEFAULT NULL,
  `tempo_preparo` int DEFAULT NULL COMMENT 'Tempo em minutos',
  `disponivel` tinyint(1) DEFAULT '1',
  `destaque` tinyint(1) DEFAULT '0',
  `foto_principal` varchar(255) DEFAULT NULL,
  `foto_secundaria` varchar(255) DEFAULT NULL,
  `controlar_estoque` tinyint(1) DEFAULT '0',
  `opcoes` text COMMENT 'JSON com opções personalizadas',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `estoque` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_produto`),
  UNIQUE KEY `codigo` (`codigo`),
  KEY `fk_categoria` (`categoria_id`),
  CONSTRAINT `fk_categoria` FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`id`),
  CONSTRAINT `produtos_ibfk_1` FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=44 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `produtos`
--

LOCK TABLES `produtos` WRITE;
/*!40000 ALTER TABLE `produtos` DISABLE KEYS */;
INSERT INTO `produtos` VALUES (34,'Coca-Cola Lata','350ml',24,2.50,5.00,'2024-12-31','2023-01-15','Coca-Cola Company','Prateleira A1','Refrigerante de cola','2025-06-27 15:30:26','Bebidas','Refrigerante de cola em lata 350ml',5.00,100,20,1,1,'CC350','Água gaseificada, açúcar, extrato de noz de cola, cafeína',4.50,2.30,NULL,1,1,'coca_lata.jpg','coca_lata_2.jpg',1,'{\"tamanho\": \"350ml\", \"sabor\": \"original\"}','2025-06-27 15:30:26','2025-06-27 15:30:26','100'),(35,'Pizza Margherita','Grande',1,8.00,25.00,'2023-12-15','2023-11-01','Forno de Minas','Freezer B2','Pizza tradicional','2025-06-27 15:30:26','Pizzas','Pizza margherita tamanho grande 8 pedaços',25.00,30,10,1,2,'PZMARG','Massa, molho de tomate, mussarela, manjericão',22.00,9.50,20,1,1,'pizza_margherita.jpg','pizza_margherita_2.jpg',1,'{\"tamanho\": \"grande\", \"ingredientes\": [\"queijo\", \"molho tomate\"]}','2025-06-27 15:30:26','2025-06-27 15:58:07','26'),(36,'Hambúrguer Artesanal','200g',1,6.50,18.00,'2023-12-10','2023-11-05','Carnes Nobres','Freezer A3','Hambúrguer premium','2025-06-27 15:30:26','Lanches','Hambúrguer artesanal 200g com blend especial',18.00,50,15,1,3,'HB200','Carne bovina, sal, pimenta, temperos naturais',16.00,7.00,15,1,1,'hamburguer.jpg','hamburguer_2.jpg',1,'{\"peso\": \"200g\", \"tipo\": \"bovino\"}','2025-06-27 15:30:26','2025-06-27 15:30:26','50'),(37,'Água Mineral','500ml',12,0.80,3.00,'2025-01-01','2023-10-01','Água Pura','Prateleira C2','Água sem gás','2025-06-27 15:30:26','Bebidas','Água mineral natural 500ml',3.00,200,30,1,1,'AG500','Água mineral natural',2.50,0.70,NULL,1,0,'agua.jpg','agua_2.jpg',1,'{\"tamanho\": \"500ml\", \"tipo\": \"sem gás\"}','2025-06-27 15:30:26','2025-06-27 15:30:26','200'),(38,'Sorvete de Chocolate','1L',1,12.00,28.00,'2024-06-30','2023-09-15','Gelatto','Freezer C1','Sorvete premium','2025-06-27 15:30:26','Sobremesas','Sorvete de chocolate cremoso 1 litro',28.00,40,10,1,4,'SORVCHOC','Leite, creme de leite, açúcar, cacau',25.00,13.00,NULL,1,1,'sorvete.jpg','sorvete_2.jpg',1,'{\"sabor\": \"chocolate\", \"volume\": \"1L\"}','2025-06-27 15:30:26','2025-06-27 15:56:03','39'),(39,'Cerveja Artesanal IPA','600ml',1,6.00,18.00,'2024-08-31','2023-08-20','Cervejaria Colorado','Geladeira A1','Cerveja artesanal','2025-06-27 15:30:26','Bebidas Alcoólicas','Cerveja artesanal tipo IPA 600ml',18.00,80,20,1,5,'CERVIPA','Água, malte, lúpulo, levedura',16.00,6.50,NULL,1,1,'cerveja.jpg','cerveja_2.jpg',1,'{\"teor\": \"7%\", \"amargor\": \"alto\"}','2025-06-27 15:30:26','2025-06-27 15:30:26','80'),(40,'Salada Caesar','Média',1,4.50,15.00,'2023-11-20','2023-11-18','Hortifruti Fresh','Geladeira B3','Salada completa','2025-06-27 15:30:26','Saladas','Salada Caesar com frango grelhado',15.00,25,5,1,6,'SALCAES','Alface, croutons, queijo parmesão, molho caesar, frango',13.00,5.00,10,1,0,'salada.jpg','salada_2.jpg',1,'{\"tamanho\": \"média\", \"acompanhamento\": \"molho\"}','2025-06-27 15:30:26','2025-06-27 15:30:26','25'),(41,'Bolo de Chocolate','Fatia',1,2.00,8.00,'2023-11-22','2023-11-21','Confeitaria Doce','Balcão Doces','Bolo caseiro','2025-06-27 15:30:26','Sobremesas','Fatia de bolo de chocolate caseiro',8.00,15,5,1,4,'BOLCHOC','Farinha, açúcar, ovos, chocolate, manteiga',7.00,2.50,NULL,1,1,'bolo.jpg','bolo_2.jpg',1,'{\"tamanho\": \"fatia\", \"cobertura\": \"chocolate\"}','2025-06-27 15:30:26','2025-06-27 15:30:26','15'),(42,'Suco de Laranja','300ml',1,1.50,6.00,'2023-11-20','2023-11-19','Sucos Naturais','Geladeira C2','Suco natural','2025-06-27 15:30:26','Bebidas','Suco de laranja natural 300ml',6.00,40,10,1,1,'SUCOLAR','Laranja, água, açúcar (opcional)',5.50,1.80,NULL,1,0,'suco.jpg','suco_2.jpg',1,'{\"tipo\": \"natural\", \"sabor\": \"laranja\"}','2025-06-27 15:30:26','2025-06-27 15:30:26','40'),(43,'Sanduíche Natural','Integral',1,3.50,12.00,'2023-11-20','2023-11-20','Padaria Saúde','Geladeira A2','Sanduíche light','2025-06-27 15:30:26','Lanches','Sanduíche natural com pão integral',12.00,30,8,1,3,'SANDNAT','Pão integral, peito de peru, queijo branco, alface, tomate',10.00,4.00,5,1,0,'sanduiche.jpg','sanduiche_2.jpg',1,'{\"tipo\": \"integral\", \"recheio\": \"peru\"}','2025-06-27 15:30:26','2025-06-27 15:30:26','30');
/*!40000 ALTER TABLE `produtos` ENABLE KEYS */;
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
