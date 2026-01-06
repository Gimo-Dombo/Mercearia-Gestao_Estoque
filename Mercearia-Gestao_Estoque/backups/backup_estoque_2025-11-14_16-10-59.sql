-- Backup do Estoque - Sistema Mercearia
-- Gerado em: 2025-11-14 16:10:59
-- ------------------------------------

-- Estrutura da tabela: categorias
DROP TABLE IF EXISTS `categorias`;
CREATE TABLE `categorias` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nome` varchar(50) NOT NULL,
  `descricao` text,
  `cor` varchar(7) DEFAULT '#1a73e8',
  `ativo` tinyint(1) DEFAULT '1',
  `data_cadastro` datetime DEFAULT CURRENT_TIMESTAMP,
  `data_criacao` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dados da tabela: categorias (5 registros)
INSERT INTO `categorias` VALUES ('1', 'Alimento', 'Produtos alimentícios', '#1a73e8', '1', '2025-07-27 05:51:33', '2025-07-30 17:21:35');
INSERT INTO `categorias` VALUES ('2', 'Bebida', 'Bebidas em geral', '#1a73e8', '1', '2025-07-27 05:51:33', '2025-07-30 17:21:35');
INSERT INTO `categorias` VALUES ('3', 'Detergente', 'Produtos de limpeza', '#1a73e8', '1', '2025-07-27 05:51:33', '2025-07-30 17:21:35');
INSERT INTO `categorias` VALUES ('4', 'Outros', 'Outros produtos diversos', '#1a73e8', '1', '2025-07-27 05:51:33', '2025-07-30 17:21:35');
INSERT INTO `categorias` VALUES ('5', 'Doces & Bolachas', 'Diversos produtos doces', '#1a73e8', '1', '2025-08-25 20:49:39', '2025-08-25 20:49:39');

-- Estrutura da tabela: produtos
DROP TABLE IF EXISTS `produtos`;
CREATE TABLE `produtos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `marca` varchar(255) DEFAULT NULL,
  `categoria_id` int NOT NULL,
  `descricao` text,
  `tipo_quantidade` enum('unidade','caixa','embalagem') DEFAULT NULL,
  `quantidade_por_embalagem` int DEFAULT NULL,
  `quantidade_estoque` decimal(10,2) DEFAULT NULL,
  `estoque_atual` int DEFAULT '0',
  `preco_compra` decimal(10,2) DEFAULT NULL,
  `preco_venda` decimal(10,2) DEFAULT NULL,
  `serie_produto` varchar(50) DEFAULT NULL,
  `serie_embalagem` varchar(50) DEFAULT NULL,
  `data_cadastro` datetime DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `versao` int DEFAULT '1',
  `data_ultima_entrada` date DEFAULT NULL,
  `data_ultima_saida` date DEFAULT NULL,
  `ativo` tinyint(1) DEFAULT '1',
  `codigo_barras` varchar(50) DEFAULT NULL,
  `numero_lote` varchar(100) DEFAULT NULL,
  `lote` varchar(100) DEFAULT NULL,
  `unidade_medida` enum('un','kg','lt','mt','cx','pc') DEFAULT NULL,
  `estoque_minimo` decimal(10,2) DEFAULT NULL,
  `tempo_reposicao` int DEFAULT '7',
  `ponto_ressuprimento` int DEFAULT NULL,
  `preco_custo` decimal(10,2) DEFAULT NULL,
  `margem_lucro` decimal(5,2) DEFAULT NULL,
  `fornecedor_id` int DEFAULT NULL,
  `ultimo_fornecedor_id` int DEFAULT NULL,
  `data_criacao` datetime DEFAULT CURRENT_TIMESTAMP,
  `observacoes` text,
  `data_validade` date DEFAULT NULL,
  `imagem` varchar(1000) DEFAULT NULL,
  `visualizacoes` int DEFAULT '0',
  `usuario_cadastro` int DEFAULT NULL,
  `promocao_id` int DEFAULT NULL,
  `peso` decimal(10,0) DEFAULT '0',
  `localizacao_estoque` varchar(100) DEFAULT NULL,
  `dimensoes` varchar(20) DEFAULT (_utf8mb4'0x0x0'),
  `localizacao` varchar(100) DEFAULT NULL,
  `quantidade_minima` int DEFAULT '5',
  `categoria` varchar(150) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_codigo_barras` (`codigo_barras`),
  KEY `idx_nome` (`nome`),
  KEY `idx_categoria` (`categoria_id`),
  KEY `categoria_id` (`categoria_id`),
  KEY `fornecedor_id` (`fornecedor_id`),
  KEY `usuario_cadastro` (`usuario_cadastro`),
  KEY `promocao_id` (`promocao_id`),
  KEY `idx_estoque_atual` (`estoque_atual`),
  KEY `idx_ativo_estoque` (`ativo`,`estoque_atual`),
  KEY `idx_fornecedor` (`fornecedor_id`),
  KEY `idx_status_estoque` (`ativo`,`estoque_atual`),
  KEY `idx_produtos_categoria` (`categoria_id`),
  KEY `idx_produtos_ativo` (`ativo`),
  FULLTEXT KEY `idx_busca` (`nome`,`descricao`,`marca`),
  CONSTRAINT `produtos_ibfk_1` FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`id`),
  CONSTRAINT `produtos_ibfk_2` FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `produtos_ibfk_3` FOREIGN KEY (`usuario_cadastro`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  CONSTRAINT `produtos_ibfk_4` FOREIGN KEY (`promocao_id`) REFERENCES `promocoes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `chk_estoque_minimo_positivo` CHECK ((`estoque_minimo` >= 0)),
  CONSTRAINT `chk_preco_positivo` CHECK ((`preco_venda` >= 0)),
  CONSTRAINT `chk_quantidade_positiva` CHECK ((`quantidade_estoque` >= 0))
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dados da tabela: produtos (8 registros)
INSERT INTO `produtos` VALUES ('1', 'Arroz', NULL, '1', '25kg', 'unidade', '1', '28.00', '0', '810.00', '900.00', 'A1', '', '2025-07-26 14:36:41', '2025-11-07 19:38:08', '1', NULL, NULL, '1', NULL, NULL, NULL, 'un', '5.00', '7', NULL, '0.00', NULL, NULL, NULL, '2025-07-30 17:24:35', NULL, NULL, NULL, '0', '1', NULL, '0', NULL, '0x0x0', NULL, '5', NULL);
INSERT INTO `produtos` VALUES ('2', 'Água Vumba', NULL, '2', '250ml Mineral', 'caixa', '24', '41.00', '0', '170.00', '190.00', 'M1', 'MW1', '2025-07-26 14:38:15', '2025-11-14 14:31:43', '1', NULL, NULL, '0', '', NULL, NULL, 'un', '5.00', '7', NULL, '0.00', '0.00', NULL, NULL, '2025-07-30 17:24:35', '', NULL, 'prod_6896d7bbdbbd6.jpeg', '1', '1', NULL, '0', NULL, '0x0x0', NULL, '5', NULL);
INSERT INTO `produtos` VALUES ('3', 'Massa Esparguete', NULL, '1', 'Caixa', 'unidade', '1', '25.00', '0', '600.00', '750.00', NULL, NULL, '2025-07-31 08:31:51', '2025-11-07 19:38:08', '1', NULL, NULL, '1', '0', NULL, NULL, 'cx', '10.00', '7', NULL, '0.00', '25.00', '0', NULL, '2025-07-31 08:31:51', NULL, '2028-10-25', NULL, '0', '1', NULL, '0', NULL, '0x0x0', NULL, '5', NULL);
INSERT INTO `produtos` VALUES ('4', '2M', NULL, '2', '500ml', 'unidade', '1', '24.00', '0', '450.00', '500.00', NULL, NULL, '2025-08-01 12:43:11', '2025-11-07 19:38:08', '1', NULL, NULL, '1', 'CERV', NULL, NULL, 'cx', '10.00', '7', NULL, '0.00', '0.00', NULL, NULL, '2025-08-01 12:43:11', 'Super Fresca', NULL, 'prod_6896d65789a67.png', '0', '1', NULL, '0', NULL, '0x0x0', NULL, '5', NULL);
INSERT INTO `produtos` VALUES ('5', 'Txillar', NULL, '2', '500ml', 'unidade', '1', '43.00', '0', '45.00', '50.00', 'CERV-Tx01', '', '2025-08-20 05:52:31', '2025-11-07 19:38:08', '1', NULL, NULL, '1', NULL, NULL, NULL, 'un', '5.00', '7', NULL, '0.00', NULL, NULL, NULL, '2025-08-20 05:52:31', NULL, NULL, NULL, '0', '1', NULL, '0', NULL, '0x0x0', NULL, '5', NULL);
INSERT INTO `produtos` VALUES ('6', 'Lasanha', NULL, '1', 'Super Saboroso', NULL, NULL, '12.00', '0', NULL, '380.00', NULL, NULL, '2025-11-10 17:56:33', '2025-11-10 17:56:33', '1', NULL, NULL, '1', '789040848885', NULL, NULL, 'un', '5.00', '7', NULL, NULL, NULL, NULL, NULL, '2025-11-10 17:56:33', NULL, '2025-11-12', 'uploads/produtos/69120b31ddc42.png', '0', NULL, NULL, '1', NULL, '2x4x2', NULL, '5', NULL);
INSERT INTO `produtos` VALUES ('8', 'Lasanha', NULL, '1', 'Super Saboroso', NULL, NULL, '6.00', '0', NULL, '380.00', NULL, NULL, '2025-11-10 18:00:33', '2025-11-10 18:12:05', '1', NULL, NULL, '1', '789216754631', NULL, NULL, 'un', '5.00', '7', NULL, NULL, NULL, NULL, NULL, '2025-11-10 18:00:33', NULL, '2025-11-12', 'uploads/produtos/69120c21335d1.png', '0', NULL, NULL, '1', NULL, '2x4x2', NULL, '5', NULL);
INSERT INTO `produtos` VALUES ('10', 'Costela de Frango ', NULL, '1', 'Acompanhado com Batatas Fritas', NULL, NULL, '8.00', '0', NULL, '150.00', NULL, NULL, '2025-11-10 18:11:00', '2025-11-10 18:11:00', '1', NULL, NULL, '1', '789375744422', NULL, NULL, 'un', '4.00', '7', NULL, NULL, NULL, NULL, NULL, '2025-11-10 18:11:00', NULL, '2025-11-12', 'uploads/produtos/69120e947846b.png', '0', NULL, NULL, '0', NULL, '1x2x2', NULL, '5', NULL);

-- Estrutura da tabela: historico_estoque
DROP TABLE IF EXISTS `historico_estoque`;
CREATE TABLE `historico_estoque` (
  `id` int NOT NULL AUTO_INCREMENT,
  `produto_id` int NOT NULL,
  `usuario_id` int NOT NULL,
  `quantidade` decimal(10,2) NOT NULL COMMENT 'Quantidade movimentada (positiva para entrada, negativa para saída)',
  `preco_custo` decimal(10,2) DEFAULT NULL COMMENT 'Preço de custo unitário no momento da movimentação',
  `tipo_movimento` enum('entrada','saida','ajuste','inventario') COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Tipo de movimentação',
  `data_movimento` datetime DEFAULT CURRENT_TIMESTAMP COMMENT 'Data e hora da movimentação',
  `observacoes` text COLLATE utf8mb4_unicode_ci COMMENT 'Observações sobre a movimentação',
  `documento_referencia` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Número do documento relacionado (NF, pedido, etc)',
  `origem_movimento` enum('compra','venda','ajuste','inventario','transferencia','devolucao') COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Origem da movimentação',
  `fornecedor_id` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_historico_produto` (`produto_id`),
  KEY `idx_historico_usuario` (`usuario_id`),
  KEY `idx_historico_data` (`data_movimento`),
  KEY `idx_historico_tipo` (`tipo_movimento`),
  CONSTRAINT `historico_estoque_ibfk_1` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `historico_estoque_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Registro de todas as movimentações de estoque';

-- Dados da tabela: historico_estoque (4 registros)
INSERT INTO `historico_estoque` VALUES ('1', '1', '1', '0.00', '810.00', 'saida', '2025-08-24 10:19:08', 'Ajuste de estoque: avaria. ', NULL, 'ajuste', NULL);
INSERT INTO `historico_estoque` VALUES ('2', '4', '1', '0.00', '450.00', 'saida', '2025-08-24 10:24:16', 'Ajuste de estoque: ajuste. ', NULL, 'ajuste', NULL);
INSERT INTO `historico_estoque` VALUES ('3', '2', '1', '0.00', '170.00', 'saida', '2025-08-24 10:28:05', 'Ajuste de estoque: devolucao. ', NULL, 'ajuste', NULL);
INSERT INTO `historico_estoque` VALUES ('4', '5', '1', '1.00', '45.00', 'saida', '2025-08-25 18:19:19', 'Venda #76', NULL, 'venda', NULL);

