-- Backup Completo do Sistema Mercearia
-- Gerado em: 2025-11-14 16:10:25
-- ------------------------------------

-- Estrutura da tabela: ajustes_estoque
DROP TABLE IF EXISTS `ajustes_estoque`;
CREATE TABLE `ajustes_estoque` (
  `id` int NOT NULL AUTO_INCREMENT,
  `produto_id` int NOT NULL,
  `usuario_id` int NOT NULL,
  `quantidade_anterior` int NOT NULL,
  `quantidade_nova` int NOT NULL,
  `motivo` varchar(100) NOT NULL,
  `observacoes` text,
  `data_ajuste` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `produto_id` (`produto_id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `ajustes_estoque_ibfk_1` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`),
  CONSTRAINT `ajustes_estoque_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dados da tabela: ajustes_estoque (3 registros)
INSERT INTO `ajustes_estoque` VALUES ('1', '1', '1', '31', '31', 'avaria', '', '2025-08-24 10:19:08');
INSERT INTO `ajustes_estoque` VALUES ('2', '4', '1', '24', '24', 'ajuste', '', '2025-08-24 10:24:16');
INSERT INTO `ajustes_estoque` VALUES ('3', '2', '1', '44', '44', 'devolucao', '', '2025-08-24 10:28:05');

-- Estrutura da tabela: areas_atuacao
DROP TABLE IF EXISTS `areas_atuacao`;
CREATE TABLE `areas_atuacao` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `area` varchar(100) NOT NULL,
  `tipo` enum('atual','experiencia','sem_formacao') NOT NULL,
  `data_criacao` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `areas_atuacao_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: atividades
DROP TABLE IF EXISTS `atividades`;
CREATE TABLE `atividades` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `acao` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT 'ativo',
  `tipo` enum('login','logout','cadastro','atualizacao','exclusao','sistema') COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `data_hora` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `detalhes` text COLLATE utf8mb4_unicode_ci,
  `descricao` text COLLATE utf8mb4_unicode_ci,
  `data` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dados da tabela: atividades (9 registros)
INSERT INTO `atividades` VALUES ('1', '14', 'ativo', 'cadastro', NULL, NULL, '2025-11-07 16:33:38', NULL, 'Novo usuário cadastrado', '2025-11-07 16:33:38');
INSERT INTO `atividades` VALUES ('2', '15', 'ativo', 'cadastro', NULL, NULL, '2025-11-07 19:43:29', NULL, 'Novo usuário cadastrado', '2025-11-07 19:43:29');
INSERT INTO `atividades` VALUES ('3', '15', 'adicionou Gimo à equipe', 'login', NULL, NULL, '2025-11-07 20:03:26', NULL, NULL, NULL);
INSERT INTO `atividades` VALUES ('4', '15', 'adicionou Anabela Cossa à equipe', 'login', NULL, NULL, '2025-11-07 20:04:27', NULL, NULL, NULL);
INSERT INTO `atividades` VALUES ('5', '15', 'adicionou Dercio à equipe', 'login', NULL, NULL, '2025-11-07 20:04:43', NULL, NULL, NULL);
INSERT INTO `atividades` VALUES ('6', '15', 'adicionou Dercio à equipe', 'login', NULL, NULL, '2025-11-07 20:05:03', NULL, NULL, NULL);
INSERT INTO `atividades` VALUES ('7', '15', 'adicionou Dercio à equipe', 'login', NULL, NULL, '2025-11-07 20:07:31', NULL, NULL, NULL);
INSERT INTO `atividades` VALUES ('8', '16', 'ativo', 'cadastro', NULL, NULL, '2025-11-07 22:11:22', NULL, 'Novo usuário cadastrado', '2025-11-07 22:11:22');
INSERT INTO `atividades` VALUES ('9', '17', 'ativo', 'cadastro', NULL, NULL, '2025-11-12 12:33:45', NULL, 'Novo usuário cadastrado', '2025-11-12 12:33:45');

-- Estrutura da tabela: auditoria
DROP TABLE IF EXISTS `auditoria`;
CREATE TABLE `auditoria` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int DEFAULT NULL,
  `tipo` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descricao` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `dados` text COLLATE utf8mb4_unicode_ci COMMENT 'JSON com dados adicionais do evento',
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_agent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `data_registro` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `auditoria_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dados da tabela: auditoria (3 registros)
INSERT INTO `auditoria` VALUES ('1', '1', 'backup', 'Backup baixado: backup_2025-08-01_11-58-12.sql', NULL, '::1', NULL, '2025-08-01 14:06:11');
INSERT INTO `auditoria` VALUES ('2', '1', 'backup', 'Backup baixado: backup_2025-08-01_11-59-42.sql', NULL, '::1', NULL, '2025-08-01 14:06:29');
INSERT INTO `auditoria` VALUES ('3', '1', 'backup', 'Backup excluído: backup_2025-08-01_11-59-42.sql', NULL, '::1', NULL, '2025-08-01 14:07:26');

-- Estrutura da tabela: auditoria_config
DROP TABLE IF EXISTS `auditoria_config`;
CREATE TABLE `auditoria_config` (
  `id` int NOT NULL AUTO_INCREMENT,
  `manter_registros_dias` int NOT NULL DEFAULT '365' COMMENT 'Número de dias para manter registros (0 = indefinidamente)',
  `log_tentativas_login` tinyint(1) NOT NULL DEFAULT '1',
  `log_alteracoes_perfil` tinyint(1) NOT NULL DEFAULT '1',
  `log_alteracoes_sistema` tinyint(1) NOT NULL DEFAULT '1',
  `notificar_admin_email` tinyint(1) NOT NULL DEFAULT '0',
  `email_notificacao` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `data_atualizacao` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Estrutura da tabela: auditoria_detalhes
DROP TABLE IF EXISTS `auditoria_detalhes`;
CREATE TABLE `auditoria_detalhes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `auditoria_id` int NOT NULL,
  `tabela_afetada` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `registro_id` int NOT NULL,
  `campo_alterado` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `valor_antigo` text COLLATE utf8mb4_unicode_ci,
  `valor_novo` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `auditoria_id` (`auditoria_id`),
  CONSTRAINT `auditoria_detalhes_ibfk_1` FOREIGN KEY (`auditoria_id`) REFERENCES `auditoria` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Estrutura da tabela: avaliacoes_fornecedores
DROP TABLE IF EXISTS `avaliacoes_fornecedores`;
CREATE TABLE `avaliacoes_fornecedores` (
  `id` int NOT NULL AUTO_INCREMENT,
  `fornecedor_id` int NOT NULL,
  `usuario_id` int NOT NULL,
  `pontuacao` int NOT NULL,
  `comentario` text,
  `criterios` json DEFAULT NULL,
  `data_avaliacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fornecedor_id` (`fornecedor_id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `avaliacoes_fornecedores_ibfk_1` FOREIGN KEY (`fornecedor_id`) REFERENCES `fornecedores` (`id`),
  CONSTRAINT `avaliacoes_fornecedores_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `avaliacoes_fornecedores_chk_1` CHECK (((`pontuacao` >= 1) and (`pontuacao` <= 5)))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: bairros
DROP TABLE IF EXISTS `bairros`;
CREATE TABLE `bairros` (
  `id` int NOT NULL AUTO_INCREMENT,
  `distrito_id` int NOT NULL,
  `nome` varchar(50) NOT NULL,
  `ativo` tinyint(1) DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `distrito_id` (`distrito_id`),
  CONSTRAINT `bairros_ibfk_1` FOREIGN KEY (`distrito_id`) REFERENCES `distritos` (`id`),
  CONSTRAINT `bairros_ibfk_2` FOREIGN KEY (`distrito_id`) REFERENCES `distritos` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dados da tabela: bairros (6 registros)
INSERT INTO `bairros` VALUES ('1', '1', 'Central', '1');
INSERT INTO `bairros` VALUES ('2', '1', 'Alto Maé', '1');
INSERT INTO `bairros` VALUES ('3', '1', 'Malhangalene', '1');
INSERT INTO `bairros` VALUES ('4', '8', 'Matola Gare', '1');
INSERT INTO `bairros` VALUES ('5', '8', 'Machava', '1');
INSERT INTO `bairros` VALUES ('6', '8', 'T3', '1');

-- Estrutura da tabela: bloqueios_temporarios
DROP TABLE IF EXISTS `bloqueios_temporarios`;
CREATE TABLE `bloqueios_temporarios` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `expira_em` datetime NOT NULL,
  `motivo` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `bloqueios_temporarios_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: caixa
DROP TABLE IF EXISTS `caixa`;
CREATE TABLE `caixa` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `valor_inicial` decimal(10,2) NOT NULL,
  `valor_final` decimal(10,2) DEFAULT NULL,
  `data_abertura` datetime DEFAULT CURRENT_TIMESTAMP,
  `data_fechamento` datetime DEFAULT NULL,
  `observacoes` text,
  `status` enum('aberto','fechado') DEFAULT 'aberto',
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `caixa_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `fk_caixa_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dados da tabela: caixa (2 registros)
INSERT INTO `caixa` VALUES ('1', '1', '0.00', NULL, '2025-07-30 19:23:51', NULL, NULL, 'aberto');
INSERT INTO `caixa` VALUES ('2', '9', '0.00', NULL, '2025-08-07 22:12:58', NULL, NULL, 'aberto');

-- Estrutura da tabela: caixas
DROP TABLE IF EXISTS `caixas`;
CREATE TABLE `caixas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `data_abertura` datetime DEFAULT CURRENT_TIMESTAMP,
  `data_fechamento` datetime DEFAULT NULL,
  `saldo_inicial` decimal(10,2) NOT NULL DEFAULT '0.00',
  `saldo_final` decimal(10,2) DEFAULT NULL,
  `valor_fechamento` decimal(10,2) DEFAULT '0.00',
  `total_vendas` decimal(10,2) DEFAULT '0.00',
  `total_entradas` decimal(10,2) DEFAULT '0.00',
  `total_saidas` decimal(10,2) DEFAULT '0.00',
  `saldo_teorico` decimal(10,2) DEFAULT NULL,
  `diferenca` decimal(10,2) DEFAULT '0.00',
  `observacoes` text,
  `observacoes_fechamento` text,
  `status` enum('aberto','fechado','cancelado') DEFAULT 'aberto',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `valor_inicial` decimal(10,2) NOT NULL DEFAULT '0.00',
  `saldo_atual` decimal(10,2) NOT NULL DEFAULT '0.00',
  PRIMARY KEY (`id`),
  KEY `idx_caixas_data_abertura` (`data_abertura`),
  KEY `idx_caixas_usuario` (`usuario_id`),
  KEY `idx_caixas_status` (`status`),
  CONSTRAINT `caixas_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dados da tabela: caixas (5 registros)
INSERT INTO `caixas` VALUES ('1', '1', '2025-11-07 18:22:05', '2025-11-07 19:18:00', '0.00', '3330.00', '3330.00', '0.00', '0.00', '0.00', NULL, '0.00', '', '', 'fechado', '2025-11-07 18:22:05', '2025-11-07 19:18:00', '2000.00', '3330.00');
INSERT INTO `caixas` VALUES ('2', '1', '2025-11-07 19:19:46', '2025-11-07 19:20:03', '0.00', '2.00', '2.00', '0.00', '0.00', '0.00', NULL, '0.00', '', '', 'fechado', '2025-11-07 19:19:46', '2025-11-07 19:20:03', '2.00', '2.00');
INSERT INTO `caixas` VALUES ('3', '1', '2025-11-07 19:20:51', '2025-11-07 19:21:01', '0.00', '0.02', '0.02', '0.00', '0.00', '0.00', NULL, '0.00', '', '', 'fechado', '2025-11-07 19:20:51', '2025-11-07 19:21:01', '0.02', '0.02');
INSERT INTO `caixas` VALUES ('4', '17', '2025-11-13 16:09:17', NULL, '0.00', NULL, '0.00', '0.00', '0.00', '0.00', NULL, '0.00', '', NULL, 'aberto', '2025-11-13 16:09:17', '2025-11-13 16:09:17', '0.01', '0.01');
INSERT INTO `caixas` VALUES ('5', '9', '2025-11-14 07:39:05', NULL, '0.00', NULL, '0.00', '0.00', '0.00', '0.00', NULL, '0.00', '', NULL, 'aberto', '2025-11-14 07:39:05', '2025-11-14 07:39:05', '2.00', '2.00');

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

-- Estrutura da tabela: categorias_suporte
DROP TABLE IF EXISTS `categorias_suporte`;
CREATE TABLE `categorias_suporte` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `descricao` text,
  `ativo` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nome` (`nome`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: clientes
DROP TABLE IF EXISTS `clientes`;
CREATE TABLE `clientes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `telefone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `endereco` text,
  `data_cadastro` datetime DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` timestamp NULL DEFAULT NULL,
  `usuario_alteracao` int DEFAULT NULL,
  `data_alteracao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `status` enum('ativo','inativo') DEFAULT 'ativo',
  `ativo` tinyint(1) DEFAULT '1',
  `cpf` varchar(50) DEFAULT NULL,
  `data_nascimento` date DEFAULT NULL,
  `observacoes` text,
  `codido_postal` varchar(20) DEFAULT NULL,
  `cliente_id` int DEFAULT NULL,
  `usuario_cadastro` int DEFAULT NULL,
  `tipo` varchar(120) DEFAULT NULL,
  `cpf_cnpj` varchar(120) DEFAULT NULL,
  `celular` varchar(120) DEFAULT NULL,
  `cep` varchar(120) DEFAULT NULL,
  `logradouro` varchar(120) DEFAULT NULL,
  `numero` varchar(120) DEFAULT NULL,
  `complemento` varchar(120) DEFAULT NULL,
  `bairro` varchar(120) DEFAULT NULL,
  `cidade` varchar(120) DEFAULT NULL,
  `provincia` varchar(120) DEFAULT NULL,
  `sexo` varchar(120) DEFAULT NULL,
  `estado_civi` varchar(120) DEFAULT NULL,
  `estado_civil` varchar(120) DEFAULT NULL,
  `profissao` varchar(120) DEFAULT NULL,
  `renda_mensal` decimal(10,0) DEFAULT '0',
  `receber_email` varchar(120) DEFAULT NULL,
  `receber_sms` varchar(120) DEFAULT NULL,
  `receber_whatsapp` varchar(120) DEFAULT NULL,
  `updated_by` timestamp NULL DEFAULT NULL,
  `data_venda` datetime DEFAULT NULL,
  `data_criacao` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cpf` (`cpf`),
  UNIQUE KEY `codido_postal` (`codido_postal`),
  KEY `idx_clientes_nome` (`nome`),
  KEY `usuario_cadastro` (`usuario_cadastro`),
  KEY `usuario_alteracao` (`usuario_alteracao`),
  CONSTRAINT `clientes_ibfk_1` FOREIGN KEY (`usuario_cadastro`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  CONSTRAINT `clientes_ibfk_2` FOREIGN KEY (`usuario_cadastro`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  CONSTRAINT `clientes_ibfk_3` FOREIGN KEY (`usuario_alteracao`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dados da tabela: clientes (4 registros)
INSERT INTO `clientes` VALUES ('1', 'Almerinda', '8789023412', 'almerinda@gmail.com', 'Patrice Lumumba', '2025-07-30 06:55:18', NULL, NULL, '2025-11-07 19:36:00', 'ativo', '1', '002.312.389', '1994-02-22', '', '987654301', NULL, '1', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '0', NULL, NULL, NULL, NULL, NULL, NULL);
INSERT INTO `clientes` VALUES ('2', 'Almirante Domingos', '8789023490', 'almirantes@gmail.bom', 'Boquisso', '2025-08-01 22:04:39', NULL, NULL, '2025-11-07 19:36:00', 'ativo', '1', NULL, NULL, NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '0', NULL, NULL, NULL, NULL, NULL, NULL);
INSERT INTO `clientes` VALUES ('3', 'Herminio Vila', '879900213', 'herminioVila@gmail.com', 'Guava', '2025-11-07 19:06:01', NULL, NULL, '2025-11-07 19:36:00', 'ativo', '1', NULL, NULL, NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '0', NULL, NULL, NULL, NULL, NULL, NULL);
INSERT INTO `clientes` VALUES ('4', 'Henriques Cossa', '(86) 9341-601', 'henriquescoss55@gmail.com', NULL, '2025-11-11 16:34:33', NULL, NULL, '2025-11-11 16:34:33', 'ativo', '1', NULL, '1997-11-30', 'Fiel e Confiante para nossa empresa', NULL, NULL, '14', 'fisica', '', '(86) 9341-601', '1100', 'maxaquene', '3.353', 'Matola', 'Maxaquene', 'Maputo', '', 'M', NULL, 'solteiro', '0', '18800', '1', '1', '1', NULL, NULL, NULL);

-- Estrutura da tabela: codigos_2fa
DROP TABLE IF EXISTS `codigos_2fa`;
CREATE TABLE `codigos_2fa` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `codigo` varchar(6) NOT NULL,
  `expira_em` datetime NOT NULL,
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `codigos_2fa_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: compras
DROP TABLE IF EXISTS `compras`;
CREATE TABLE `compras` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `produto_id` int NOT NULL,
  `quantidade` int NOT NULL,
  `data_compra` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dados da tabela: compras (2 registros)
INSERT INTO `compras` VALUES ('1', '9', '4', '1', '2025-08-08 13:33:24');
INSERT INTO `compras` VALUES ('2', '9', '2', '2', '2025-08-08 13:33:41');

-- Estrutura da tabela: compras_fornecedores
DROP TABLE IF EXISTS `compras_fornecedores`;
CREATE TABLE `compras_fornecedores` (
  `id` int NOT NULL AUTO_INCREMENT,
  `fornecedor_id` int NOT NULL,
  `produto_id` int NOT NULL,
  `quantidade` decimal(10,3) NOT NULL,
  `preco_unitario` decimal(10,2) NOT NULL,
  `valor_total` decimal(10,2) NOT NULL,
  `data_compra` date NOT NULL,
  `numero_nota_fiscal` varchar(100) DEFAULT NULL,
  `data_entrega` date DEFAULT NULL,
  `status` enum('pendente','recebido','cancelado') DEFAULT 'pendente',
  `observacoes` text,
  `usuario_id` int NOT NULL,
  `data_registro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fornecedor_id` (`fornecedor_id`),
  KEY `produto_id` (`produto_id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `compras_fornecedores_ibfk_1` FOREIGN KEY (`fornecedor_id`) REFERENCES `fornecedores` (`id`),
  CONSTRAINT `compras_fornecedores_ibfk_2` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`),
  CONSTRAINT `compras_fornecedores_ibfk_3` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: config_metas
DROP TABLE IF EXISTS `config_metas`;
CREATE TABLE `config_metas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tipo_meta` enum('vendas','clientes','produtos','ticket_medio') NOT NULL,
  `valor_meta` decimal(10,2) NOT NULL,
  `periodo` enum('diario','semanal','mensal','trimestral','anual') DEFAULT 'mensal',
  `ativo` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: configuracoes
DROP TABLE IF EXISTS `configuracoes`;
CREATE TABLE `configuracoes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `chave` varchar(50) DEFAULT 'xhalunga',
  `valor` varchar(255) DEFAULT 'xhalunga',
  `descricao` text,
  `tipo` varchar(20) NOT NULL DEFAULT 'string',
  `data_atualizacao` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `nome_mercearia` varchar(100) NOT NULL DEFAULT 'Mercearia Excelência',
  `telefone` varchar(20) DEFAULT NULL,
  `endereco` text,
  `moeda` varchar(3) DEFAULT 'MZN',
  `logo_path` varchar(255) DEFAULT NULL,
  `timezone` varchar(50) NOT NULL DEFAULT 'Africa/Maputo',
  `idioma` varchar(10) NOT NULL DEFAULT 'pt',
  `itens_por_pagina` int NOT NULL DEFAULT '15',
  `habilitar_2fa` tinyint(1) NOT NULL DEFAULT '0',
  `ultima_atualizacao` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `chave` (`chave`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dados da tabela: configuracoes (1 registros)
INSERT INTO `configuracoes` VALUES ('1', 'xhalunga', 'xhalunga', NULL, 'string', '2025-08-01 22:02:22', '', '', '', '', 'uploads/logos/logo_1754054350.jpg', 'Africa/Maputo', 'pt', '15', '0', NULL);

-- Estrutura da tabela: configuracoes_portfolio
DROP TABLE IF EXISTS `configuracoes_portfolio`;
CREATE TABLE `configuracoes_portfolio` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `cor_principal` varchar(7) NOT NULL DEFAULT '#1a73e8',
  `cor_secundaria` varchar(7) NOT NULL DEFAULT '#f8f9fa',
  `cor_texto` varchar(7) NOT NULL DEFAULT '#333333',
  `fonte` varchar(50) NOT NULL DEFAULT 'Segoe UI, Tahoma, Geneva, Verdana, sans-serif',
  `layout` enum('classico','moderno','minimalista','criativo') NOT NULL DEFAULT 'classico',
  `mostrar_sobre` tinyint(1) NOT NULL DEFAULT '1',
  `mostrar_habilidades` tinyint(1) NOT NULL DEFAULT '1',
  `mostrar_experiencia` tinyint(1) NOT NULL DEFAULT '1',
  `mostrar_portfolio` tinyint(1) NOT NULL DEFAULT '1',
  `mostrar_contato` tinyint(1) NOT NULL DEFAULT '1',
  `data_criacao` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `configuracoes_portfolio_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: contatos_fornecedores
DROP TABLE IF EXISTS `contatos_fornecedores`;
CREATE TABLE `contatos_fornecedores` (
  `id` int NOT NULL AUTO_INCREMENT,
  `fornecedor_id` int NOT NULL,
  `tipo_contato` enum('email','telefone','visita','reuniao') NOT NULL,
  `assunto` varchar(255) NOT NULL,
  `descricao` text,
  `data_contato` datetime NOT NULL,
  `proximo_contato` datetime DEFAULT NULL,
  `usuario_id` int NOT NULL,
  `status` enum('pendente','concluido','cancelado') DEFAULT 'pendente',
  `data_registro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fornecedor_id` (`fornecedor_id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `contatos_fornecedores_ibfk_1` FOREIGN KEY (`fornecedor_id`) REFERENCES `fornecedores` (`id`),
  CONSTRAINT `contatos_fornecedores_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: conversas
DROP TABLE IF EXISTS `conversas`;
CREATE TABLE `conversas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario1_id` int NOT NULL,
  `usuario2_id` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `usuario1_id` (`usuario1_id`),
  KEY `usuario2_id` (`usuario2_id`),
  CONSTRAINT `conversas_ibfk_1` FOREIGN KEY (`usuario1_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `conversas_ibfk_2` FOREIGN KEY (`usuario2_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: curtidas
DROP TABLE IF EXISTS `curtidas`;
CREATE TABLE `curtidas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `publicacao_id` int NOT NULL,
  `usuario_id` int NOT NULL,
  `data_curtida` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `publicacao_id` (`publicacao_id`,`usuario_id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `curtidas_ibfk_1` FOREIGN KEY (`publicacao_id`) REFERENCES `publicacoes` (`id`),
  CONSTRAINT `curtidas_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: despesas_servicos
DROP TABLE IF EXISTS `despesas_servicos`;
CREATE TABLE `despesas_servicos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tipo` enum('energia','agua','internet','telefone','outros') NOT NULL,
  `valor` decimal(10,2) NOT NULL,
  `periodo` enum('diario','semanal','mensal','trimestral','semestral','anual') NOT NULL,
  `descricao` text,
  `data_registro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `usuario_registro` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `usuario_registro` (`usuario_registro`),
  CONSTRAINT `despesas_servicos_ibfk_1` FOREIGN KEY (`usuario_registro`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dados da tabela: despesas_servicos (2 registros)
INSERT INTO `despesas_servicos` VALUES ('1', 'energia', '1400.00', 'semanal', NULL, '2025-11-12 12:29:04', NULL);
INSERT INTO `despesas_servicos` VALUES ('2', 'agua', '1000.00', 'mensal', NULL, '2025-11-12 12:29:04', NULL);

-- Estrutura da tabela: desportos
DROP TABLE IF EXISTS `desportos`;
CREATE TABLE `desportos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `desporto` varchar(50) NOT NULL,
  `data_criacao` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `desportos_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: distritos
DROP TABLE IF EXISTS `distritos`;
CREATE TABLE `distritos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `provincia_id` int NOT NULL,
  `nome` varchar(50) NOT NULL,
  `ativo` tinyint(1) DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `provincia_id` (`provincia_id`),
  CONSTRAINT `distritos_ibfk_1` FOREIGN KEY (`provincia_id`) REFERENCES `provincias` (`id`),
  CONSTRAINT `distritos_ibfk_2` FOREIGN KEY (`provincia_id`) REFERENCES `provincias` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dados da tabela: distritos (14 registros)
INSERT INTO `distritos` VALUES ('1', '1', 'KaMpfumo', '1');
INSERT INTO `distritos` VALUES ('2', '1', 'Nlhamankulu', '1');
INSERT INTO `distritos` VALUES ('3', '1', 'KaMaxakeni', '1');
INSERT INTO `distritos` VALUES ('4', '1', 'KaMavota', '1');
INSERT INTO `distritos` VALUES ('5', '1', 'KaMubukwana', '1');
INSERT INTO `distritos` VALUES ('6', '1', 'KaTembe', '1');
INSERT INTO `distritos` VALUES ('7', '1', 'KaNyaka', '1');
INSERT INTO `distritos` VALUES ('8', '2', 'Matola', '1');
INSERT INTO `distritos` VALUES ('9', '2', 'Boane', '1');
INSERT INTO `distritos` VALUES ('10', '2', 'Magude', '1');
INSERT INTO `distritos` VALUES ('11', '2', 'Manhiça', '1');
INSERT INTO `distritos` VALUES ('12', '2', 'Marracuene', '1');
INSERT INTO `distritos` VALUES ('13', '2', 'Moamba', '1');
INSERT INTO `distritos` VALUES ('14', '2', 'Namaacha', '1');

-- Estrutura da tabela: entradas_estoque
DROP TABLE IF EXISTS `entradas_estoque`;
CREATE TABLE `entradas_estoque` (
  `id` int NOT NULL AUTO_INCREMENT,
  `produto_id` int NOT NULL,
  `usuario_id` int NOT NULL,
  `quantidade` int NOT NULL,
  `preco_unitario` decimal(10,2) NOT NULL,
  `fornecedor` varchar(100) DEFAULT NULL,
  `nota_fiscal` varchar(50) DEFAULT NULL,
  `data_registro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `preco_compra` decimal(10,2) NOT NULL,
  `fornecedor_id` int DEFAULT NULL,
  `numero_fatura` varchar(100) DEFAULT NULL,
  `data_entrada` date NOT NULL,
  `observacoes` text,
  `usuario_registro` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `produto_id` (`produto_id`),
  KEY `fornecedor_id` (`fornecedor_id`),
  KEY `usuario_registro` (`usuario_registro`),
  CONSTRAINT `entradas_estoque_ibfk_1` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`),
  CONSTRAINT `entradas_estoque_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `entradas_estoque_ibfk_3` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `entradas_estoque_ibfk_4` FOREIGN KEY (`fornecedor_id`) REFERENCES `fornecedores` (`id`) ON DELETE SET NULL,
  CONSTRAINT `entradas_estoque_ibfk_5` FOREIGN KEY (`usuario_registro`) REFERENCES `usuarios` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: estoque_atual
DROP TABLE IF EXISTS `estoque_atual`;
;

-- Dados da tabela: estoque_atual (8 registros)
INSERT INTO `estoque_atual` VALUES ('1', 'Arroz', '28.00', '5.00', 'unidade', '0.00', '900.00', 'Alimento', 'ok');
INSERT INTO `estoque_atual` VALUES ('2', 'Água Vumba', '41.00', '5.00', 'caixa', '0.00', '190.00', 'Bebida', 'ok');
INSERT INTO `estoque_atual` VALUES ('3', 'Massa Esparguete', '25.00', '10.00', 'unidade', '0.00', '750.00', 'Alimento', 'ok');
INSERT INTO `estoque_atual` VALUES ('4', '2M', '24.00', '10.00', 'unidade', '0.00', '500.00', 'Bebida', 'ok');
INSERT INTO `estoque_atual` VALUES ('5', 'Txillar', '43.00', '5.00', 'unidade', '0.00', '50.00', 'Bebida', 'ok');
INSERT INTO `estoque_atual` VALUES ('6', 'Lasanha', '12.00', '5.00', NULL, NULL, '380.00', 'Alimento', 'ok');
INSERT INTO `estoque_atual` VALUES ('8', 'Lasanha', '6.00', '5.00', NULL, NULL, '380.00', 'Alimento', 'ok');
INSERT INTO `estoque_atual` VALUES ('10', 'Costela de Frango ', '8.00', '4.00', NULL, NULL, '150.00', 'Alimento', 'ok');

-- Estrutura da tabela: experiencias
DROP TABLE IF EXISTS `experiencias`;
CREATE TABLE `experiencias` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `cargo` varchar(100) NOT NULL,
  `empresa` varchar(100) NOT NULL,
  `localizacao` varchar(100) DEFAULT NULL,
  `data_inicio` date NOT NULL,
  `data_fim` date DEFAULT NULL,
  `atual` tinyint(1) NOT NULL DEFAULT '0',
  `descricao` text,
  `destaque` tinyint(1) NOT NULL DEFAULT '0',
  `data_criacao` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `empresa` (`empresa`),
  KEY `data_inicio` (`data_inicio`),
  CONSTRAINT `experiencias_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dados da tabela: experiencias (2 registros)
INSERT INTO `experiencias` VALUES ('3', '9', 'Gerente', 'Freelancer', NULL, '2018-03-02', NULL, '1', 'O caminho é para frente.   \r\nNa estrada da vida, cicatrizam as minhas lutas.\r\nApenas o sol e as noites testemunham os dias que chovem\r\nDeixando ao relento as angustias abracadas pelo vento \r\nMesmo nos dia frio, tenho a mim para continuar a minha jornada\r\nPorque obstáculos ficarao trincheirado com medo das minhas coquistastas.\r\nA vida no amanha fará a minha narrativa\r\nTendo família e amigos, a minha rubrica.', '0', '2025-08-09 12:08:33', NULL);
INSERT INTO `experiencias` VALUES ('4', '9', 'Administradora', 'Conta Propria', NULL, '2005-02-10', '2025-08-09', '0', 'O caminho é para frente.   \r\nNa estrada da vida, cicatrizam as minhas lutas.\r\nApenas o sol e as noites testemunham os dias que chovem\r\nDeixando ao relento as angustias abracadas pelo vento \r\nMesmo nos dia frio, tenho a mim para continuar a minha jornada\r\nPorque obstáculos ficarao trincheirado com medo das minhas coquistastas.\r\nA vida no amanha fará a minha narrativa\r\nTendo família e amigos, a minha rubrica.', '0', '2025-08-09 12:08:33', NULL);

-- Estrutura da tabela: fechamento_caixa_metodos
DROP TABLE IF EXISTS `fechamento_caixa_metodos`;
CREATE TABLE `fechamento_caixa_metodos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `caixa_id` int NOT NULL,
  `metodo_pagamento_id` int NOT NULL,
  `total_teorico` decimal(10,2) NOT NULL DEFAULT '0.00',
  `total_real` decimal(10,2) NOT NULL DEFAULT '0.00',
  `diferenca` decimal(10,2) DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `caixa_id` (`caixa_id`),
  KEY `metodo_pagamento_id` (`metodo_pagamento_id`),
  CONSTRAINT `fechamento_caixa_metodos_ibfk_1` FOREIGN KEY (`caixa_id`) REFERENCES `caixas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fechamento_caixa_metodos_ibfk_2` FOREIGN KEY (`metodo_pagamento_id`) REFERENCES `metodos_pagamento` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: formacao
DROP TABLE IF EXISTS `formacao`;
CREATE TABLE `formacao` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `instituicao` varchar(100) NOT NULL,
  `nivel` enum('pre-basico','basico','medio','bacharelato','superior') NOT NULL,
  `curso` varchar(100) NOT NULL,
  `data_inicio` date NOT NULL,
  `data_conclusao` date DEFAULT NULL,
  `media` decimal(3,1) DEFAULT NULL,
  `duracao` varchar(50) DEFAULT NULL,
  `data_criacao` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `formacao_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dados da tabela: formacao (1 registros)
INSERT INTO `formacao` VALUES ('1', '9', 'Escola Prmaria de Maguiguana', 'pre-basico', 'Ensino Geral', '2000-03-04', '2007-11-26', '16.0', '7 anos e 8 meses', '2025-08-16 20:21:44', NULL);

-- Estrutura da tabela: formacoes
DROP TABLE IF EXISTS `formacoes`;
CREATE TABLE `formacoes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `curso` varchar(100) NOT NULL,
  `instituicao` varchar(100) NOT NULL,
  `localizacao` varchar(100) DEFAULT NULL,
  `data_inicio` date NOT NULL,
  `data_conclusao` date DEFAULT NULL,
  `concluido` tinyint(1) NOT NULL DEFAULT '0',
  `descricao` text,
  `destaque` tinyint(1) NOT NULL DEFAULT '0',
  `data_criacao` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `instituicao` (`instituicao`),
  CONSTRAINT `formacoes_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: fornecedores
DROP TABLE IF EXISTS `fornecedores`;
CREATE TABLE `fornecedores` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `cpf_cnpj` varchar(20) DEFAULT NULL,
  `contato` varchar(100) DEFAULT NULL,
  `telefone` varchar(20) DEFAULT NULL,
  `nome_contato` varchar(255) DEFAULT NULL,
  `categoria` varchar(100) DEFAULT NULL,
  `data_vencimento_contrato` date DEFAULT NULL,
  `avaliacao` decimal(3,2) DEFAULT '0.00',
  `status` enum('ativo','inativo','suspenso') DEFAULT 'ativo',
  `email` varchar(100) DEFAULT NULL,
  `endereco` text,
  `cidade` varchar(100) DEFAULT NULL,
  `estado` varchar(50) DEFAULT NULL,
  `cep` varchar(20) DEFAULT NULL,
  `pais` varchar(50) DEFAULT 'Moçambique',
  `site` varchar(255) DEFAULT NULL,
  `redes_sociais` text,
  `condicoes_pagamento` varchar(100) DEFAULT NULL,
  `prazo_entrega` int DEFAULT '7',
  `taxa_frete` decimal(10,2) DEFAULT '0.00',
  `valor_minimo_pedido` decimal(10,2) DEFAULT '0.00',
  `dias_garantia` int DEFAULT '30',
  `data_cadastro` datetime DEFAULT CURRENT_TIMESTAMP,
  `ativo` tinyint(1) DEFAULT '1',
  `cnpj` varchar(18) DEFAULT NULL,
  `observacoes` text,
  `nif` varchar(50) DEFAULT NULL,
  `contacto` varchar(255) DEFAULT NULL,
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cnpj` (`cnpj`),
  KEY `idx_categoria` (`categoria`),
  KEY `idx_status` (`status`),
  KEY `idx_data_vencimento` (`data_vencimento_contrato`),
  KEY `idx_cpf_cnpj` (`cpf_cnpj`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: funcionarios
DROP TABLE IF EXISTS `funcionarios`;
CREATE TABLE `funcionarios` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nome` varchar(255) NOT NULL,
  `cargo` varchar(100) NOT NULL,
  `salario_base` decimal(10,2) NOT NULL,
  `telefone` varchar(20) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `endereco` text,
  `ativo` tinyint(1) DEFAULT '1',
  `data_admissao` date DEFAULT NULL,
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: habilidades
DROP TABLE IF EXISTS `habilidades`;
CREATE TABLE `habilidades` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `nome` varchar(50) NOT NULL,
  `categoria` varchar(50) NOT NULL,
  `nivel` int NOT NULL DEFAULT '50' COMMENT 'Valor de 0 a 100',
  `destaque` tinyint(1) NOT NULL DEFAULT '0',
  `ordem` int NOT NULL DEFAULT '0',
  `data_criacao` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `categoria` (`categoria`),
  CONSTRAINT `habilidades_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dados da tabela: habilidades (6 registros)
INSERT INTO `habilidades` VALUES ('1', '9', 'Desenvolvedor de Conteúdos Digitais', 'tecnicas', '88', '0', '0', '2025-08-09 11:56:10', NULL);
INSERT INTO `habilidades` VALUES ('2', '9', 'Promotora de Vendas', 'profissionais', '95', '1', '0', '2025-08-09 11:56:10', NULL);
INSERT INTO `habilidades` VALUES ('3', '9', 'Gestor de Vendas', 'profissionais', '80', '0', '1', '2025-08-09 11:56:10', NULL);
INSERT INTO `habilidades` VALUES ('4', '9', 'Português ', 'idiomas', '100', '1', '0', '2025-08-09 11:56:10', NULL);
INSERT INTO `habilidades` VALUES ('5', '9', 'Changana', 'idiomas', '98', '1', '1', '2025-08-09 11:56:10', NULL);
INSERT INTO `habilidades` VALUES ('6', '9', 'Inglês ', 'idiomas', '30', '0', '2', '2025-08-09 11:56:10', NULL);

-- Estrutura da tabela: historico_desempenho
DROP TABLE IF EXISTS `historico_desempenho`;
CREATE TABLE `historico_desempenho` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `data_referencia` date NOT NULL,
  `total_vendas` decimal(10,2) DEFAULT '0.00',
  `total_clientes` int DEFAULT '0',
  `total_produtos` int DEFAULT '0',
  `ticket_medio` decimal(10,2) DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `historico_desempenho_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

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

-- Estrutura da tabela: historico_precos
DROP TABLE IF EXISTS `historico_precos`;
CREATE TABLE `historico_precos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `produto_id` int NOT NULL,
  `preco_compra` decimal(10,2) NOT NULL,
  `preco_venda` decimal(10,2) NOT NULL,
  `data_registro` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_produto_id` (`produto_id`),
  CONSTRAINT `fk_produto_id` FOREIGN KEY (`produto_id`) REFERENCES `produtos_itens` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dados da tabela: historico_precos (1 registros)
INSERT INTO `historico_precos` VALUES ('2', '6', '880.00', '940.00', '2025-07-27 07:15:17');

-- Estrutura da tabela: hobbies
DROP TABLE IF EXISTS `hobbies`;
CREATE TABLE `hobbies` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `hobby` varchar(100) NOT NULL,
  `data_criacao` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `hobbies_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: itens_pedido
DROP TABLE IF EXISTS `itens_pedido`;
CREATE TABLE `itens_pedido` (
  `id` int NOT NULL AUTO_INCREMENT,
  `pedido_id` int NOT NULL,
  `produto_id` int NOT NULL,
  `quantidade` int NOT NULL,
  `preco_unitario` decimal(10,2) NOT NULL,
  `observacoes` text,
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `subtotal` decimal(10,2) NOT NULL,
  `status` enum('pendente','preparando','pronto','entregue') DEFAULT 'pendente',
  PRIMARY KEY (`id`),
  KEY `idx_itens_pedido_pedido` (`pedido_id`),
  KEY `idx_itens_pedido_produto` (`produto_id`),
  CONSTRAINT `itens_pedido_ibfk_1` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `itens_pedido_ibfk_2` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`),
  CONSTRAINT `itens_pedido_ibfk_3` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `itens_pedido_ibfk_4` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: itens_pedido_reposicao
DROP TABLE IF EXISTS `itens_pedido_reposicao`;
CREATE TABLE `itens_pedido_reposicao` (
  `id` int NOT NULL AUTO_INCREMENT,
  `pedido_id` int NOT NULL,
  `produto_id` int NOT NULL,
  `quantidade` int NOT NULL,
  `quantidade_entregue` int DEFAULT '0',
  `preco_unitario` decimal(10,2) DEFAULT NULL,
  `subtotal` decimal(10,2) DEFAULT NULL,
  `status` enum('pendente','atendido_parcial','atendido_total') DEFAULT 'pendente',
  `data_registro` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `pedido_id` (`pedido_id`),
  KEY `produto_id` (`produto_id`),
  CONSTRAINT `itens_pedido_reposicao_ibfk_1` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos_reposicao` (`id`),
  CONSTRAINT `itens_pedido_reposicao_ibfk_2` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: itens_pedido_unificados
DROP TABLE IF EXISTS `itens_pedido_unificados`;
CREATE TABLE `itens_pedido_unificados` (
  `id` int NOT NULL AUTO_INCREMENT,
  `pedido_id` int NOT NULL,
  `produto_id` int NOT NULL,
  `produto_nome` varchar(255) NOT NULL,
  `quantidade` decimal(10,3) NOT NULL,
  `preco_unitario` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `status` enum('pendente','preparando','pronto','entregue') DEFAULT 'pendente',
  `observacoes` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pedido` (`pedido_id`),
  KEY `idx_produto` (`produto_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: itens_venda
DROP TABLE IF EXISTS `itens_venda`;
CREATE TABLE `itens_venda` (
  `id` int NOT NULL AUTO_INCREMENT,
  `venda_id` int DEFAULT NULL,
  `produto_id` int DEFAULT NULL,
  `quantidade` int DEFAULT NULL,
  `preco_venda` decimal(10,2) DEFAULT '0.00',
  `preco_compra` decimal(10,2) DEFAULT '0.00',
  `preco_unitario` decimal(10,2) DEFAULT '0.00',
  `subtotal` decimal(10,2) DEFAULT '0.00',
  `desconto` decimal(10,2) DEFAULT '0.00',
  `preco_total` decimal(10,2) DEFAULT '0.00',
  `desconto_unitario` decimal(10,2) DEFAULT '0.00',
  `unidade_medida` varchar(10) DEFAULT 'un',
  `codigo_barras` varchar(50) DEFAULT NULL,
  `lote` varchar(50) DEFAULT NULL,
  `data_validade` date DEFAULT NULL,
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_venda` (`venda_id`),
  KEY `idx_produto` (`produto_id`),
  KEY `idx_itens_venda` (`venda_id`),
  KEY `idx_itens_venda_produto` (`produto_id`),
  KEY `idx_itens_venda_venda` (`venda_id`),
  CONSTRAINT `fk_itens_venda` FOREIGN KEY (`venda_id`) REFERENCES `vendas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_produto_item` FOREIGN KEY (`produto_id`) REFERENCES `produtos_itens` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `itens_venda_ibfk_1` FOREIGN KEY (`venda_id`) REFERENCES `vendas` (`id`),
  CONSTRAINT `itens_venda_ibfk_2` FOREIGN KEY (`produto_id`) REFERENCES `produtos_itens` (`id`),
  CONSTRAINT `itens_venda_ibfk_3` FOREIGN KEY (`venda_id`) REFERENCES `vendas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `itens_venda_ibfk_4` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `itens_venda_ibfk_5` FOREIGN KEY (`venda_id`) REFERENCES `vendas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=58 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dados da tabela: itens_venda (45 registros)
INSERT INTO `itens_venda` VALUES ('6', '7', '2', '4', '0.00', '0.00', '190.00', '760.00', '0.00', '0.00', '0.00', '', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('7', '8', '1', '3', '0.00', '0.00', '900.00', '2700.00', '0.00', '0.00', '0.00', '', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('8', '9', '1', '1', '0.00', '0.00', '900.00', '900.00', '0.00', '0.00', '0.00', '', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('9', '10', '1', '1', '0.00', '0.00', '900.00', '900.00', '0.00', '0.00', '0.00', '', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('10', '12', '2', '1', '0.00', '0.00', '190.00', '190.00', '0.00', '0.00', '0.00', '', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('11', '13', '2', '1', '0.00', '0.00', '190.00', '190.00', '0.00', '0.00', '0.00', '', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('12', '14', '2', '1', '0.00', '0.00', '190.00', '190.00', '0.00', '0.00', '0.00', '', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('13', '15', '2', '1', '0.00', '0.00', '190.00', '190.00', '0.00', '0.00', '0.00', '', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('14', '16', '2', '1', '0.00', '0.00', '190.00', '190.00', '0.00', '0.00', '0.00', '', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('15', '17', '3', '1', '0.00', '0.00', '750.00', '750.00', '0.00', '0.00', '0.00', '', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('16', '21', '2', '1', '0.00', '0.00', '190.00', '0.00', '0.00', '0.00', '0.00', '', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('17', '21', '3', '2', '0.00', '0.00', '750.00', '0.00', '0.00', '0.00', '0.00', '', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('18', '22', '2', '2', '0.00', '0.00', '190.00', '0.00', '0.00', '0.00', '0.00', '', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('19', '23', '3', '1', '0.00', '0.00', '750.00', '750.00', '0.00', '0.00', '0.00', '', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('20', '24', '1', '1', '0.00', '0.00', '900.00', '0.00', '0.00', '0.00', '0.00', '', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('21', '25', '3', '1', '0.00', '0.00', '750.00', '0.00', '0.00', '0.00', '0.00', '', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('22', '26', '4', '1', '0.00', '0.00', '500.00', '500.00', '0.00', '0.00', '0.00', '', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('23', '32', '4', '1', '0.00', '0.00', '500.00', '500.00', '0.00', '0.00', '0.00', '', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('24', '33', '3', '1', '0.00', '0.00', '750.00', '750.00', '0.00', '0.00', '0.00', '', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('25', '34', '4', '1', '0.00', '0.00', '500.00', '500.00', '0.00', '0.00', '0.00', '', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('26', '34', '2', '1', '0.00', '0.00', '190.00', '190.00', '0.00', '0.00', '0.00', '', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('27', '63', '4', '1', '0.00', '0.00', '500.00', '500.00', '0.00', '0.00', '0.00', '', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('28', '63', '1', '1', '0.00', '0.00', '900.00', '900.00', '0.00', '0.00', '0.00', '', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('29', '64', '4', '1', '0.00', '0.00', '500.00', '500.00', '0.00', '0.00', '0.00', '', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('30', '64', '1', '1', '0.00', '0.00', '900.00', '900.00', '0.00', '0.00', '0.00', '', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('31', '65', '4', '1', '0.00', '0.00', '500.00', '500.00', '0.00', '0.00', '0.00', '', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('32', '65', '1', '1', '0.00', '0.00', '900.00', '900.00', '0.00', '0.00', '0.00', '', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('33', '66', '2', '1', '0.00', '0.00', '190.00', '190.00', '0.00', '0.00', '0.00', '', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('34', '67', '2', '1', '0.00', '0.00', '190.00', '190.00', '0.00', '0.00', '0.00', '', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('35', '68', '1', '1', '0.00', '0.00', '900.00', '900.00', '0.00', '0.00', '0.00', '', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('36', '68', '3', '1', '0.00', '0.00', '750.00', '750.00', '0.00', '0.00', '0.00', '', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('37', '69', '1', '1', '0.00', '0.00', '900.00', '900.00', '0.00', '0.00', '0.00', '', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('38', '70', '2', '1', '0.00', '0.00', '190.00', '0.00', '0.00', '0.00', '0.00', '', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('39', '73', '5', '1', '0.00', '0.00', '50.00', '50.00', '0.00', '0.00', '0.00', 'un', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('40', '74', '5', '1', '0.00', '0.00', '50.00', '50.00', '0.00', '0.00', '0.00', 'un', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('41', '74', '2', '1', '0.00', '0.00', '190.00', '190.00', '0.00', '0.00', '0.00', 'un', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('42', '75', '2', '1', '0.00', '0.00', '190.00', '190.00', '0.00', '0.00', '0.00', 'un', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('43', '76', '5', '1', '0.00', '45.00', '50.00', '50.00', '0.00', '50.00', '0.00', 'un', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('44', '77', '5', '1', '0.00', '0.00', '50.00', '50.00', '0.00', '0.00', '0.00', 'un', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('45', '78', '1', '2', '0.00', '0.00', '900.00', '1800.00', '0.00', '0.00', '0.00', 'un', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('46', '79', '2', '1', '0.00', '0.00', '190.00', '0.00', '0.00', '0.00', '0.00', 'un', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('47', '80', '2', '1', '0.00', '0.00', '190.00', '0.00', '0.00', '0.00', '0.00', 'un', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('48', '81', '1', '1', '0.00', '0.00', '900.00', '0.00', '0.00', '0.00', '0.00', 'un', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('49', '82', '5', '1', '0.00', '0.00', '50.00', '0.00', '0.00', '0.00', '0.00', 'un', NULL, NULL, NULL, '2025-11-12 12:19:02');
INSERT INTO `itens_venda` VALUES ('50', '83', '2', '1', '0.00', '0.00', '190.00', '0.00', '0.00', '0.00', '0.00', 'un', NULL, NULL, NULL, '2025-11-12 12:19:02');

-- Estrutura da tabela: itens_venda_pendente
DROP TABLE IF EXISTS `itens_venda_pendente`;
CREATE TABLE `itens_venda_pendente` (
  `id` int NOT NULL AUTO_INCREMENT,
  `venda_pendente_id` int NOT NULL,
  `produto_id` int NOT NULL,
  `produto_nome` varchar(255) NOT NULL,
  `preco_unitario` decimal(10,2) NOT NULL,
  `quantidade` int NOT NULL DEFAULT '1',
  `subtotal` decimal(10,2) NOT NULL,
  `observacoes` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `venda_pendente_id` (`venda_pendente_id`),
  KEY `produto_id` (`produto_id`),
  CONSTRAINT `itens_venda_pendente_ibfk_1` FOREIGN KEY (`venda_pendente_id`) REFERENCES `vendas_pendentes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `itens_venda_pendente_ibfk_2` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: itens_venda_temp
DROP TABLE IF EXISTS `itens_venda_temp`;
CREATE TABLE `itens_venda_temp` (
  `id` int NOT NULL AUTO_INCREMENT,
  `venda_temp_id` int NOT NULL,
  `produto_id` int NOT NULL,
  `produto_nome` varchar(255) NOT NULL,
  `preco_unitario` decimal(10,2) NOT NULL,
  `quantidade` int NOT NULL DEFAULT '1',
  `subtotal` decimal(10,2) NOT NULL,
  `observacoes` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `produto_id` (`produto_id`),
  KEY `idx_itens_venda_temp_venda` (`venda_temp_id`),
  CONSTRAINT `itens_venda_temp_ibfk_1` FOREIGN KEY (`venda_temp_id`) REFERENCES `vendas_temp` (`id`) ON DELETE CASCADE,
  CONSTRAINT `itens_venda_temp_ibfk_2` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: logs
DROP TABLE IF EXISTS `logs`;
CREATE TABLE `logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int DEFAULT NULL,
  `acao` varchar(255) DEFAULT 'atividade no sistema',
  `descricao` text,
  `data_log` datetime DEFAULT CURRENT_TIMESTAMP,
  `ip` varchar(45) DEFAULT NULL,
  `cliente_id` int DEFAULT NULL,
  `tabela_afetada` varchar(50) DEFAULT NULL,
  `registro_id` int DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `tipo` enum('info','aviso','erro','seguranca','venda') DEFAULT 'info',
  `detalhes` text,
  `data_registro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `mensagem` text,
  PRIMARY KEY (`id`),
  KEY `idx_data_log` (`data_log`),
  KEY `idx_usuario` (`usuario_id`),
  KEY `idx_acao` (`acao`),
  CONSTRAINT `logs_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `logs_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `logs_ibfk_3` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=118 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dados da tabela: logs (113 registros)
INSERT INTO `logs` VALUES ('3', NULL, 'Cadastro de Produto', 'Cadastrou o produto Arroz', '2025-07-26 14:36:41', '::1', NULL, NULL, NULL, NULL, 'info', NULL, '2025-08-01 17:02:54', NULL);
INSERT INTO `logs` VALUES ('4', NULL, 'Cadastro de Produto', 'Cadastrou o produto Água Vumba', '2025-07-26 14:38:15', '::1', NULL, NULL, NULL, NULL, 'info', NULL, '2025-08-01 17:02:54', NULL);
INSERT INTO `logs` VALUES ('5', NULL, 'Entrada no Estoque', 'Atualizou estoque do produto Arroz. Nova quantidade: 42', '2025-07-26 14:38:44', '::1', NULL, NULL, NULL, NULL, 'info', NULL, '2025-08-01 17:02:54', NULL);
INSERT INTO `logs` VALUES ('6', NULL, 'Saída do Estoque', 'Atualizou estoque do produto Água Vumba. Nova quantidade: 2', '2025-07-26 14:39:19', '::1', NULL, NULL, NULL, NULL, 'info', NULL, '2025-08-01 17:02:54', NULL);
INSERT INTO `logs` VALUES ('7', NULL, 'Entrada no Estoque', 'Atualizou estoque do produto Água Vumba. Nova quantidade: 62', '2025-07-26 14:39:47', '::1', NULL, NULL, NULL, NULL, 'info', NULL, '2025-08-01 17:02:54', NULL);
INSERT INTO `logs` VALUES ('9', '1', 'atividade no sistema', NULL, '2025-08-01 18:40:36', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'seguranca', NULL, '2025-08-01 18:40:36', 'Tentativa de acesso não autorizado à página restrita');
INSERT INTO `logs` VALUES ('10', '1', 'atividade no sistema', NULL, '2025-08-01 18:40:52', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'seguranca', NULL, '2025-08-01 18:40:52', 'Tentativa de acesso não autorizado à página restrita');
INSERT INTO `logs` VALUES ('11', '1', 'atividade no sistema', NULL, '2025-08-01 18:43:00', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'seguranca', NULL, '2025-08-01 18:43:00', 'Tentativa de acesso não autorizado à página restrita');
INSERT INTO `logs` VALUES ('12', '1', 'atividade no sistema', NULL, '2025-08-01 18:43:40', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'seguranca', NULL, '2025-08-01 18:43:40', 'Tentativa de acesso não autorizado à página restrita');
INSERT INTO `logs` VALUES ('13', '1', 'atividade no sistema', NULL, '2025-08-01 18:44:06', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'seguranca', NULL, '2025-08-01 18:44:06', 'Tentativa de acesso não autorizado à página restrita');
INSERT INTO `logs` VALUES ('14', '1', 'atividade no sistema', NULL, '2025-08-01 18:47:45', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'seguranca', NULL, '2025-08-01 18:47:45', 'Tentativa de acesso não autorizado à página restrita');
INSERT INTO `logs` VALUES ('15', '1', 'atividade no sistema', NULL, '2025-08-01 18:50:23', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'seguranca', NULL, '2025-08-01 18:50:23', 'Tentativa de acesso não autorizado à página restrita');
INSERT INTO `logs` VALUES ('16', '9', 'atividade no sistema', NULL, '2025-08-01 18:51:16', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'seguranca', NULL, '2025-08-01 18:51:16', 'Tentativa de acesso não autorizado à página restrita');
INSERT INTO `logs` VALUES ('17', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 03:38:08', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 03:38:08', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('18', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 03:38:08', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 03:38:08', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('19', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 03:40:28', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 03:40:28', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('20', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 03:40:28', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 03:40:28', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('21', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 03:41:07', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 03:41:07', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('22', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 03:41:07', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 03:41:07', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('23', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 03:41:24', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 03:41:24', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('24', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 03:41:24', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 03:41:24', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('25', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 03:42:18', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 03:42:18', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('26', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 03:42:18', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 03:42:18', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('27', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 03:47:36', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 03:47:36', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('28', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 03:47:36', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 03:47:36', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('29', '1', 'Visualização de log', 'Visualizou os detalhes do log ID 28', '2025-08-05 03:47:38', '::1', NULL, 'logs', '28', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 03:47:38', '');
INSERT INTO `logs` VALUES ('30', '1', 'Visualização de log', 'Visualizou os detalhes do log ID 28', '2025-08-05 03:48:35', '::1', NULL, 'logs', '28', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 03:48:35', '');
INSERT INTO `logs` VALUES ('31', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 03:48:39', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 03:48:39', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('32', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 03:48:39', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 03:48:39', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('33', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 03:48:58', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 03:48:58', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('34', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 03:48:58', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 03:48:58', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('35', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 03:55:43', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 03:55:43', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('36', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 03:55:43', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 03:55:43', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('37', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 03:55:45', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 03:55:45', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('38', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 03:55:45', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 03:55:45', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('39', '1', 'Visualização de log', 'Visualizou os detalhes do log ID 34', '2025-08-05 03:55:47', '::1', NULL, 'logs', '34', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 03:55:47', '');
INSERT INTO `logs` VALUES ('40', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 03:56:35', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 03:56:35', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('41', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 03:56:35', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 03:56:35', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('42', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 03:57:06', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 03:57:06', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('43', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 03:57:06', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 03:57:06', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('44', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 03:57:24', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 03:57:24', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('45', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 03:57:24', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 03:57:24', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('46', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 03:57:30', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 03:57:30', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('47', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 03:57:30', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 03:57:30', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('48', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 03:57:46', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 03:57:46', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('49', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 03:57:46', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 03:57:46', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('50', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 04:37:29', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:37:29', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('51', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 04:37:29', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:37:29', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('52', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 04:37:35', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:37:35', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('53', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 04:37:35', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:37:35', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('54', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 04:46:03', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:46:03', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('55', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 04:46:03', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:46:03', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('56', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 04:46:51', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:46:51', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('57', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 04:46:51', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:46:51', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('58', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 04:47:56', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:47:56', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('59', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 04:47:56', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:47:56', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('60', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 04:48:11', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:48:11', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('61', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 04:48:11', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:48:11', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('62', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 04:48:16', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:48:16', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('63', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 04:48:16', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:48:16', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('64', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 04:48:50', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:48:50', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('65', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 04:48:50', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:48:50', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('66', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 04:49:35', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:49:35', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('67', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 04:49:35', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:49:35', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('68', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 04:49:41', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:49:41', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('69', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 04:49:41', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:49:41', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('70', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 04:50:36', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:50:36', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('71', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 04:50:36', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:50:36', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('72', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 04:50:47', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:50:47', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('73', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 04:50:47', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:50:47', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('74', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 04:51:34', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:51:34', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('75', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 04:51:34', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:51:34', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('76', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 04:51:39', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:51:39', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('77', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 04:51:39', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:51:39', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('78', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 04:52:53', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:52:53', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('79', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 04:52:53', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:52:53', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('80', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 04:53:15', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:53:15', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('81', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 04:53:15', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:53:15', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('82', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 04:54:14', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:54:14', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('83', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 04:54:14', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:54:14', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('84', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 04:54:28', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:54:28', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('85', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 04:54:28', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:54:28', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('86', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 04:55:11', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:55:11', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('87', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 04:55:11', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:55:11', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('88', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 04:55:47', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:55:47', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('89', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 04:55:47', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 04:55:47', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('90', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 05:02:41', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 05:02:41', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('91', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 05:02:41', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 05:02:41', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('92', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 10:30:49', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 10:30:49', 'Acesso autorizado ao painel admin');
INSERT INTO `logs` VALUES ('93', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 10:30:49', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 10:30:49', 'Dashboard admin exibido para o usuário');
INSERT INTO `logs` VALUES ('95', NULL, 'Alteração Status Produto', 'Desativação do produto #2 - Água Vumba', '2025-08-05 17:05:11', '::1', NULL, 'produtos', '2', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 17:05:11', NULL);
INSERT INTO `logs` VALUES ('96', NULL, 'Alteração Status Produto', 'Ativação do produto #2 - Água Vumba', '2025-08-05 17:05:25', '::1', NULL, 'produtos', '2', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 17:05:25', NULL);
INSERT INTO `logs` VALUES ('97', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 17:08:23', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 17:08:23', NULL);
INSERT INTO `logs` VALUES ('98', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 17:08:23', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 17:08:23', NULL);
INSERT INTO `logs` VALUES ('99', '1', 'Acesso ao dashboard', 'Usuário acessou o painel de administração', '2025-08-05 17:08:35', '::1', NULL, 'dashboard', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 17:08:35', NULL);
INSERT INTO `logs` VALUES ('100', '1', 'Dashboard carregado', 'Painel de administração carregado com sucesso', '2025-08-05 17:08:35', '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'info', NULL, '2025-08-05 17:08:35', NULL);
INSERT INTO `logs` VALUES ('101', '1', 'Tentativa de acesso não autorizado', 'Tentativa de acesso à página restrita', '2025-08-05 17:12:03', '::1', NULL, 'usuarios', '1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', 'seguranca', NULL, '2025-08-05 17:12:03', NULL);
INSERT INTO `logs` VALUES ('102', '9', 'Atualizou o perfil do portfólio', NULL, '2025-08-09 12:41:14', NULL, NULL, NULL, NULL, NULL, 'info', NULL, '2025-08-09 12:41:14', NULL);
INSERT INTO `logs` VALUES ('103', '10', 'Atualizou o perfil do portfólio', NULL, '2025-08-09 21:12:55', NULL, NULL, NULL, NULL, NULL, 'info', NULL, '2025-08-09 21:12:55', NULL);
INSERT INTO `logs` VALUES ('104', '9', 'Tentativa de acesso não autorizado', 'Usuário tentou acessar o dashboard admin sem permissão', '2025-08-16 20:40:54', '::1', NULL, 'usuarios', '9', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'seguranca', NULL, '2025-08-16 20:40:54', NULL);
INSERT INTO `logs` VALUES ('105', '9', 'Tentativa de acesso não autorizado', 'Usuário tentou acessar o dashboard admin sem permissão', '2025-08-16 22:45:13', '::1', NULL, 'usuarios', '9', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'seguranca', NULL, '2025-08-16 22:45:13', NULL);
INSERT INTO `logs` VALUES ('106', '1', 'Acessou o painel administrativo', NULL, '2025-08-18 12:34:10', '::1', NULL, NULL, NULL, NULL, 'seguranca', NULL, '2025-08-18 12:34:10', NULL);
INSERT INTO `logs` VALUES ('107', '1', 'Acessou o painel administrativo', NULL, '2025-08-18 12:37:36', '::1', NULL, NULL, NULL, NULL, 'seguranca', NULL, '2025-08-18 12:37:36', NULL);
INSERT INTO `logs` VALUES ('108', '1', 'Acessou o painel administrativo', NULL, '2025-08-18 12:38:49', '::1', NULL, NULL, NULL, NULL, 'seguranca', NULL, '2025-08-18 12:38:49', NULL);
INSERT INTO `logs` VALUES ('109', '1', 'Acessou o painel administrativo', NULL, '2025-08-18 12:39:52', '::1', NULL, NULL, NULL, NULL, 'seguranca', NULL, '2025-08-18 12:39:52', NULL);
INSERT INTO `logs` VALUES ('110', '1', 'Acessou o painel administrativo', NULL, '2025-08-18 12:40:27', '::1', NULL, NULL, NULL, NULL, 'seguranca', NULL, '2025-08-18 12:40:27', NULL);
INSERT INTO `logs` VALUES ('111', '1', 'Acessou o painel administrativo', NULL, '2025-08-18 12:41:34', '::1', NULL, NULL, NULL, NULL, 'seguranca', NULL, '2025-08-18 12:41:34', NULL);
INSERT INTO `logs` VALUES ('112', '1', 'Acessou o painel administrativo', NULL, '2025-08-18 12:43:42', '::1', NULL, NULL, NULL, NULL, 'seguranca', NULL, '2025-08-18 12:43:42', NULL);
INSERT INTO `logs` VALUES ('113', '1', 'Acessou o painel administrativo', NULL, '2025-08-18 12:53:32', '::1', NULL, NULL, NULL, NULL, 'seguranca', NULL, '2025-08-18 12:53:32', NULL);
INSERT INTO `logs` VALUES ('114', '1', 'Acessou o painel administrativo', NULL, '2025-08-18 13:04:16', '::1', NULL, NULL, NULL, NULL, 'seguranca', NULL, '2025-08-18 13:04:16', NULL);
INSERT INTO `logs` VALUES ('115', NULL, 'Alteração Status Produto', 'Desativação do produto #4 - 2M', '2025-08-26 16:59:36', '::1', NULL, 'produtos', '4', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'info', NULL, '2025-08-26 16:59:36', NULL);
INSERT INTO `logs` VALUES ('116', NULL, 'Alteração Status Produto', 'Ativação do produto #4 - 2M', '2025-08-26 16:59:44', '::1', NULL, 'produtos', '4', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'info', NULL, '2025-08-26 16:59:44', NULL);
INSERT INTO `logs` VALUES ('117', NULL, 'Alteração Status Produto', 'Desativação do produto #2 - Água Vumba', '2025-11-14 14:31:43', '::1', NULL, 'produtos', '2', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', 'info', NULL, '2025-11-14 14:31:43', NULL);

-- Estrutura da tabela: logs_acesso
DROP TABLE IF EXISTS `logs_acesso`;
CREATE TABLE `logs_acesso` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `ip` varchar(45) NOT NULL,
  `user_agent` text,
  `acao` varchar(100) DEFAULT NULL,
  `data_hora` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `logs_acesso_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: logs_ativ
DROP TABLE IF EXISTS `logs_ativ`;
CREATE TABLE `logs_ativ` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int DEFAULT NULL,
  `acao` varchar(50) NOT NULL,
  `detalhes` text,
  `ip` varchar(45) NOT NULL,
  `user_agent` text,
  `data_registro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `logs_ativ_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=89 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dados da tabela: logs_ativ (88 registros)
INSERT INTO `logs_ativ` VALUES ('1', '1', 'LOGIN_SUCCESS', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', '2025-08-01 17:17:35');
INSERT INTO `logs_ativ` VALUES ('2', '1', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', '2025-08-01 17:17:51');
INSERT INTO `logs_ativ` VALUES ('3', '9', 'LOGIN_SUCCESS', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', '2025-08-01 17:18:06');
INSERT INTO `logs_ativ` VALUES ('4', '9', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', '2025-08-01 17:19:59');
INSERT INTO `logs_ativ` VALUES ('5', '6', 'LOGIN_SUCCESS', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', '2025-08-01 17:20:16');
INSERT INTO `logs_ativ` VALUES ('6', '6', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', '2025-08-01 17:20:34');
INSERT INTO `logs_ativ` VALUES ('7', '1', 'LOGIN_SUCCESS', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', '2025-08-01 17:20:42');
INSERT INTO `logs_ativ` VALUES ('8', '1', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', '2025-08-01 18:50:56');
INSERT INTO `logs_ativ` VALUES ('9', '9', 'LOGIN_SUCCESS', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', '2025-08-01 18:51:07');
INSERT INTO `logs_ativ` VALUES ('10', '1', 'LOGIN_SUCCESS', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', '2025-08-01 21:43:50');
INSERT INTO `logs_ativ` VALUES ('11', '1', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', '2025-08-01 21:44:30');
INSERT INTO `logs_ativ` VALUES ('12', '9', 'LOGIN_SUCCESS', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', '2025-08-01 21:44:45');
INSERT INTO `logs_ativ` VALUES ('13', '9', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', '2025-08-01 21:45:41');
INSERT INTO `logs_ativ` VALUES ('14', '6', 'LOGIN_SUCCESS', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', '2025-08-01 21:45:51');
INSERT INTO `logs_ativ` VALUES ('15', '6', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', '2025-08-01 21:48:35');
INSERT INTO `logs_ativ` VALUES ('16', '1', 'LOGIN_SUCCESS', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', '2025-08-01 21:48:46');
INSERT INTO `logs_ativ` VALUES ('17', '9', 'LOGIN_SUCCESS', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0', '2025-08-02 04:56:22');
INSERT INTO `logs_ativ` VALUES ('18', '9', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0', '2025-08-02 05:13:16');
INSERT INTO `logs_ativ` VALUES ('19', '9', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0', '2025-08-02 05:13:18');
INSERT INTO `logs_ativ` VALUES ('20', '9', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0', '2025-08-02 05:13:20');
INSERT INTO `logs_ativ` VALUES ('21', '1', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', '2025-08-05 16:17:56');
INSERT INTO `logs_ativ` VALUES ('22', '1', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', '2025-08-05 16:18:00');
INSERT INTO `logs_ativ` VALUES ('23', '1', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', '2025-08-05 17:06:12');
INSERT INTO `logs_ativ` VALUES ('24', '1', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', '2025-08-05 17:07:37');
INSERT INTO `logs_ativ` VALUES ('25', '9', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0', '2025-08-09 07:20:40');
INSERT INTO `logs_ativ` VALUES ('26', '9', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0', '2025-08-12 15:20:17');
INSERT INTO `logs_ativ` VALUES ('27', '9', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0', '2025-08-12 15:20:19');
INSERT INTO `logs_ativ` VALUES ('28', '9', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', '2025-08-17 05:44:07');
INSERT INTO `logs_ativ` VALUES ('29', '9', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', '2025-08-17 05:50:16');
INSERT INTO `logs_ativ` VALUES ('30', '1', 'LOGIN_SUCCESS', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', '2025-08-17 05:51:41');
INSERT INTO `logs_ativ` VALUES ('31', '1', 'LOGIN_SUCCESS', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', '2025-08-23 05:54:21');
INSERT INTO `logs_ativ` VALUES ('32', '1', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', '2025-08-23 08:51:01');
INSERT INTO `logs_ativ` VALUES ('33', '1', 'LOGIN_SUCCESS', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', '2025-08-23 08:51:23');
INSERT INTO `logs_ativ` VALUES ('34', '9', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', '2025-08-24 08:42:12');
INSERT INTO `logs_ativ` VALUES ('35', '1', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', '2025-08-26 05:01:53');
INSERT INTO `logs_ativ` VALUES ('36', '1', 'LOGIN_SUCCESS', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', '2025-08-26 05:03:52');
INSERT INTO `logs_ativ` VALUES ('37', '9', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', '2025-08-26 05:20:21');
INSERT INTO `logs_ativ` VALUES ('38', '9', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', '2025-08-26 05:29:24');
INSERT INTO `logs_ativ` VALUES ('39', '9', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', '2025-08-26 05:29:34');
INSERT INTO `logs_ativ` VALUES ('40', '9', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', '2025-08-26 05:29:39');
INSERT INTO `logs_ativ` VALUES ('41', '9', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', '2025-08-26 16:53:14');
INSERT INTO `logs_ativ` VALUES ('42', '9', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', '2025-08-26 16:57:25');
INSERT INTO `logs_ativ` VALUES ('43', '9', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', '2025-08-26 17:12:49');
INSERT INTO `logs_ativ` VALUES ('44', '9', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', '2025-08-26 17:13:56');
INSERT INTO `logs_ativ` VALUES ('45', '9', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', '2025-08-26 17:14:02');
INSERT INTO `logs_ativ` VALUES ('46', '9', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', '2025-08-26 17:14:27');
INSERT INTO `logs_ativ` VALUES ('47', '9', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', '2025-08-26 17:14:28');
INSERT INTO `logs_ativ` VALUES ('48', '1', 'LOGIN_SUCCESS', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-26 17:15:30');
INSERT INTO `logs_ativ` VALUES ('49', '1', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-26 17:28:39');
INSERT INTO `logs_ativ` VALUES ('50', '1', 'LOGIN_SUCCESS', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-08-26 17:29:07');
INSERT INTO `logs_ativ` VALUES ('51', '12', 'LOGIN_SUCCESS', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', '2025-09-12 19:11:41');
INSERT INTO `logs_ativ` VALUES ('52', '12', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', '2025-09-12 19:16:24');
INSERT INTO `logs_ativ` VALUES ('53', '12', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', '2025-09-12 19:16:45');
INSERT INTO `logs_ativ` VALUES ('54', '12', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', '2025-09-12 19:18:17');
INSERT INTO `logs_ativ` VALUES ('55', '1', 'LOGIN_SUCCESS', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', '2025-09-12 19:57:05');
INSERT INTO `logs_ativ` VALUES ('56', '1', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', '2025-09-12 19:57:28');
INSERT INTO `logs_ativ` VALUES ('57', '1', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Avast/131.0.0.0', '2025-09-12 20:08:00');
INSERT INTO `logs_ativ` VALUES ('58', '12', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', '2025-09-12 20:08:42');
INSERT INTO `logs_ativ` VALUES ('59', '13', 'LOGIN_SUCCESS', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-12 20:29:27');
INSERT INTO `logs_ativ` VALUES ('60', '13', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', '2025-09-12 20:33:22');
INSERT INTO `logs_ativ` VALUES ('61', '1', 'LOGIN_SUCCESS', '', '::1', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Mobile Safari/537.36 EdgA/139.0.0.0', '2025-09-12 20:35:58');
INSERT INTO `logs_ativ` VALUES ('62', '14', 'LOGIN_SUCCESS', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '2025-11-07 16:34:03');
INSERT INTO `logs_ativ` VALUES ('63', '14', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '2025-11-07 16:36:32');
INSERT INTO `logs_ativ` VALUES ('64', '13', 'LOGIN_FAILED', 'Senha incorreta', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '2025-11-07 16:38:40');
INSERT INTO `logs_ativ` VALUES ('65', '13', 'LOGIN_FAILED', 'Senha incorreta', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '2025-11-07 16:38:49');
INSERT INTO `logs_ativ` VALUES ('66', '14', 'LOGIN_SUCCESS', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '2025-11-07 16:39:40');
INSERT INTO `logs_ativ` VALUES ('67', '1', 'LOGIN_SUCCESS', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-11-07 16:48:12');
INSERT INTO `logs_ativ` VALUES ('68', '1', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-11-07 19:41:20');
INSERT INTO `logs_ativ` VALUES ('69', '15', 'LOGIN_SUCCESS', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-11-07 19:43:58');
INSERT INTO `logs_ativ` VALUES ('70', '15', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-11-07 22:06:17');
INSERT INTO `logs_ativ` VALUES ('71', '16', 'LOGIN_SUCCESS', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-11-07 22:11:51');
INSERT INTO `logs_ativ` VALUES ('72', '16', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-11-07 22:12:50');
INSERT INTO `logs_ativ` VALUES ('73', '1', 'LOGIN_SUCCESS', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-11-07 22:13:16');
INSERT INTO `logs_ativ` VALUES ('74', '14', 'LOGIN_SUCCESS', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '2025-11-10 16:09:41');
INSERT INTO `logs_ativ` VALUES ('75', '14', 'LOGIN_SUCCESS', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '2025-11-12 11:03:52');
INSERT INTO `logs_ativ` VALUES ('76', '14', 'LOGOUT', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '2025-11-12 12:30:29');
INSERT INTO `logs_ativ` VALUES ('77', '9', 'LOGIN_FAILED', 'Senha incorreta', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '2025-11-12 12:30:51');
INSERT INTO `logs_ativ` VALUES ('78', '9', 'LOGIN_FAILED', 'Senha incorreta', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '2025-11-12 12:31:08');
INSERT INTO `logs_ativ` VALUES ('79', '9', 'LOGIN_FAILED', 'Senha incorreta', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '2025-11-12 12:31:35');
INSERT INTO `logs_ativ` VALUES ('80', '17', 'LOGIN_SUCCESS', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '2025-11-12 12:34:01');
INSERT INTO `logs_ativ` VALUES ('81', '1', 'LOGIN_SUCCESS', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 14:53:46');
INSERT INTO `logs_ativ` VALUES ('82', '17', 'LOGIN_SUCCESS', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '2025-11-13 14:54:28');
INSERT INTO `logs_ativ` VALUES ('83', '17', 'LOGIN_SUCCESS', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '2025-11-13 15:02:11');
INSERT INTO `logs_ativ` VALUES ('84', '1', 'LOGIN_SUCCESS', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 15:03:00');
INSERT INTO `logs_ativ` VALUES ('85', '1', 'LOGIN_SUCCESS', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 20:24:15');
INSERT INTO `logs_ativ` VALUES ('86', '17', 'LOGIN_SUCCESS', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '2025-11-14 05:55:28');
INSERT INTO `logs_ativ` VALUES ('87', '15', 'LOGIN_FAILED', 'Senha incorreta', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '2025-11-14 07:09:10');
INSERT INTO `logs_ativ` VALUES ('88', '9', 'LOGIN_SUCCESS', '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '2025-11-14 07:11:11');

-- Estrutura da tabela: logs_erro
DROP TABLE IF EXISTS `logs_erro`;
CREATE TABLE `logs_erro` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int DEFAULT NULL,
  `erro_code` varchar(50) DEFAULT NULL,
  `erro_message` text NOT NULL,
  `erro_file` varchar(255) DEFAULT NULL,
  `erro_line` int DEFAULT NULL,
  `stack_trace` text,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `logs_erro_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: logs_importacao
DROP TABLE IF EXISTS `logs_importacao`;
CREATE TABLE `logs_importacao` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nome_arquivo` varchar(255) NOT NULL,
  `total_registros` int NOT NULL DEFAULT '0',
  `registros_sucesso` int NOT NULL DEFAULT '0',
  `registros_erro` int NOT NULL DEFAULT '0',
  `produtos_novos` int NOT NULL DEFAULT '0',
  `produtos_atualizados` int NOT NULL DEFAULT '0',
  `usuario_id` int DEFAULT NULL,
  `usuario_nome` varchar(100) DEFAULT NULL,
  `erros_detalhados` json DEFAULT NULL,
  `data_importacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `duracao_segundos` int DEFAULT NULL,
  `status` enum('sucesso','com_erros','falha') DEFAULT 'sucesso',
  PRIMARY KEY (`id`),
  KEY `idx_data_importacao` (`data_importacao`),
  KEY `idx_usuario` (`usuario_id`),
  CONSTRAINT `logs_importacao_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: logs_produtos
DROP TABLE IF EXISTS `logs_produtos`;
CREATE TABLE `logs_produtos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `produto_id` int DEFAULT NULL,
  `usuario_id` int DEFAULT NULL,
  `acao` varchar(50) NOT NULL,
  `descricao` text,
  `data_log` datetime DEFAULT CURRENT_TIMESTAMP,
  `cliente_id` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `produto_id` (`produto_id`),
  CONSTRAINT `logs_produtos_ibfk_1` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dados da tabela: logs_produtos (11 registros)
INSERT INTO `logs_produtos` VALUES ('1', NULL, NULL, 'venda', 'Venda realizada: 7', '2025-07-30 02:26:25', NULL);
INSERT INTO `logs_produtos` VALUES ('2', NULL, NULL, 'venda', 'Venda realizada: 8', '2025-07-30 02:26:55', NULL);
INSERT INTO `logs_produtos` VALUES ('3', NULL, NULL, 'cadastro_cliente', 'Cliente cadastrado: Almerinda', '2025-07-30 06:55:18', NULL);
INSERT INTO `logs_produtos` VALUES ('4', NULL, '1', 'caixa', 'Abertura de caixa', '2025-07-30 19:23:51', NULL);
INSERT INTO `logs_produtos` VALUES ('5', NULL, '1', 'venda', 'Venda realizada: 16', '2025-07-30 19:25:50', NULL);
INSERT INTO `logs_produtos` VALUES ('6', NULL, '1', 'cadastro_cliente', 'Cliente cadastrado: Almirante Domingos', '2025-08-01 22:04:39', NULL);
INSERT INTO `logs_produtos` VALUES ('7', NULL, '9', 'caixa', 'Abertura de caixa', '2025-08-07 22:12:58', NULL);
INSERT INTO `logs_produtos` VALUES ('8', '3', '1', 'edicao', 'Produto atualizado: Massa Esparguete', '2025-08-24 08:01:57', NULL);
INSERT INTO `logs_produtos` VALUES ('9', '1', '1', 'ajuste_estoque', 'Ajuste de estoque: avaria. De 31.00 para 31', '2025-08-24 10:19:08', NULL);
INSERT INTO `logs_produtos` VALUES ('10', '4', '1', 'ajuste_estoque', 'Ajuste de estoque: ajuste. De 24.00 para 24', '2025-08-24 10:24:16', NULL);
INSERT INTO `logs_produtos` VALUES ('11', '2', '1', 'ajuste_estoque', 'Ajuste de estoque: devolucao. De 44.00 para 44', '2025-08-24 10:28:05', NULL);

-- Estrutura da tabela: logs_produtos_itens
DROP TABLE IF EXISTS `logs_produtos_itens`;
CREATE TABLE `logs_produtos_itens` (
  `id` int NOT NULL AUTO_INCREMENT,
  `produto_id` int DEFAULT NULL,
  `usuario_id` int DEFAULT NULL,
  `acao` varchar(50) NOT NULL,
  `descricao` text,
  `data_log` datetime DEFAULT CURRENT_TIMESTAMP,
  `cliente_id` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `produto_id` (`produto_id`),
  CONSTRAINT `logs_produtos_itens_ibfk_1` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: logs_sistema
DROP TABLE IF EXISTS `logs_sistema`;
CREATE TABLE `logs_sistema` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int DEFAULT NULL,
  `usuario` varchar(255) DEFAULT NULL,
  `acao` varchar(120) DEFAULT NULL,
  `modulo` varchar(50) DEFAULT 'produtos',
  `descricao` text,
  `detalhes` text,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_acao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_logs_usuario` (`usuario_id`),
  KEY `idx_logs_modulo` (`modulo`),
  KEY `idx_logs_data` (`created_at`),
  KEY `idx_logs_acao` (`acao`),
  CONSTRAINT `logs_sistema_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  CONSTRAINT `logs_sistema_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dados da tabela: logs_sistema (1 registros)
INSERT INTO `logs_sistema` VALUES ('1', NULL, 'Simausia Academia', 'Produto adicionado', 'produtos', NULL, 'Produto ID: 10 - Costela de Frango ', NULL, NULL, '2025-11-10 18:11:00', '2025-11-10 18:11:00');

-- Estrutura da tabela: materiais_uso
DROP TABLE IF EXISTS `materiais_uso`;
CREATE TABLE `materiais_uso` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nome` varchar(255) NOT NULL,
  `descricao` text,
  `quantidade` decimal(10,3) NOT NULL,
  `valor_unitario` decimal(10,2) NOT NULL,
  `periodo_uso` enum('diario','semanal','mensal') NOT NULL,
  `quantidade_diaria` decimal(10,3) DEFAULT '1.000',
  `data_registro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `usuario_registro` int DEFAULT NULL,
  `ativo` tinyint(1) DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `usuario_registro` (`usuario_registro`),
  CONSTRAINT `materiais_uso_ibfk_1` FOREIGN KEY (`usuario_registro`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dados da tabela: materiais_uso (1 registros)
INSERT INTO `materiais_uso` VALUES ('1', 'Sabao Liquido ', NULL, '1.000', '210.00', 'semanal', '1.000', '2025-11-12 12:29:04', NULL, '1');

-- Estrutura da tabela: mensagens
DROP TABLE IF EXISTS `mensagens`;
CREATE TABLE `mensagens` (
  `id` int NOT NULL AUTO_INCREMENT,
  `remetente_id` int NOT NULL,
  `destinatario_id` int NOT NULL,
  `mensagem` text,
  `tipo` enum('texto','imagem','arquivo') NOT NULL DEFAULT 'texto',
  `arquivo` varchar(255) DEFAULT NULL,
  `tamanho` int DEFAULT '0',
  `data_envio` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `lida` tinyint(1) NOT NULL DEFAULT '0',
  `conversa_id` int NOT NULL,
  `conteudo` text NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `destinatario_id` (`destinatario_id`),
  KEY `conversa_id` (`conversa_id`),
  KEY `remetente_id` (`remetente_id`),
  CONSTRAINT `mensagens_ibfk_1` FOREIGN KEY (`remetente_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `mensagens_ibfk_2` FOREIGN KEY (`destinatario_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `mensagens_ibfk_3` FOREIGN KEY (`conversa_id`) REFERENCES `conversas` (`id`),
  CONSTRAINT `mensagens_ibfk_4` FOREIGN KEY (`remetente_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: mesas
DROP TABLE IF EXISTS `mesas`;
CREATE TABLE `mesas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `numero` int NOT NULL,
  `capacidade` int NOT NULL,
  `status` enum('disponivel','ocupada','reservada','manutencao','livre') DEFAULT 'disponivel',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `localizacao` varchar(100) NOT NULL,
  `descricao` text,
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `observacoes` text,
  PRIMARY KEY (`id`),
  UNIQUE KEY `numero` (`numero`)
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dados da tabela: mesas (1 registros)
INSERT INTO `mesas` VALUES ('1', '0', '4', 'disponivel', '2025-11-14 06:40:55', '2025-11-14 06:40:55', '', NULL, '2025-11-14 06:40:55', '2025-11-14 06:40:55', NULL);

-- Estrutura da tabela: metas
DROP TABLE IF EXISTS `metas`;
CREATE TABLE `metas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `mes` int NOT NULL COMMENT 'Mês da meta (1-12)',
  `ano` int NOT NULL COMMENT 'Ano da meta',
  `meta` decimal(10,2) NOT NULL COMMENT 'Valor da meta em moeda',
  `loja_id` int DEFAULT NULL COMMENT 'ID da loja (se aplicável)',
  `usuario_id` int DEFAULT NULL COMMENT 'ID do usuário (se for meta individual)',
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `mes_ano` varchar(7) COLLATE utf8mb4_unicode_ci NOT NULL,
  `meta_vendas` decimal(10,2) NOT NULL DEFAULT '0.00',
  `meta_lucro` decimal(10,2) NOT NULL DEFAULT '0.00',
  `meta_clientes` int NOT NULL DEFAULT '0',
  `descricao` text COLLATE utf8mb4_unicode_ci,
  `usuario_registro` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `mes_ano` (`mes_ano`),
  UNIQUE KEY `mes` (`mes`,`ano`,`loja_id`,`usuario_id`),
  KEY `usuario_registro` (`usuario_registro`),
  CONSTRAINT `metas_ibfk_1` FOREIGN KEY (`usuario_registro`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Estrutura da tabela: metas_usuarios
DROP TABLE IF EXISTS `metas_usuarios`;
CREATE TABLE `metas_usuarios` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `mes_ano` varchar(7) NOT NULL,
  `mes` varchar(7) DEFAULT NULL,
  `meta` decimal(10,2) DEFAULT '0.00',
  `meta_vendas` decimal(10,2) DEFAULT '0.00',
  `meta_clientes` int DEFAULT '0',
  `meta_produtos` int DEFAULT '0',
  `valor_atingido` decimal(10,2) DEFAULT '0.00',
  `clientes_atingidos` int DEFAULT '0',
  `produtos_atingidos` int DEFAULT '0',
  `percentual_atingido` decimal(5,2) DEFAULT '0.00',
  `status` enum('pendente','em_andamento','atingida','excedida') DEFAULT 'pendente',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_usuario_mes` (`usuario_id`,`mes_ano`),
  KEY `idx_metas_status` (`status`),
  KEY `idx_metas_usuario` (`usuario_id`),
  KEY `idx_metas_mes_ano` (`mes_ano`),
  CONSTRAINT `metas_usuarios_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: metodos_pagamento
DROP TABLE IF EXISTS `metodos_pagamento`;
CREATE TABLE `metodos_pagamento` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nome` varchar(50) NOT NULL,
  `descricao` varchar(255) DEFAULT NULL,
  `taxa` decimal(5,2) DEFAULT '0.00',
  `ativo` tinyint(1) DEFAULT '1',
  `requer_troco` tinyint(1) DEFAULT '0',
  `ordenacao` int DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nome` (`nome`),
  KEY `idx_metodos_pagamento_ativo` (`ativo`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dados da tabela: metodos_pagamento (6 registros)
INSERT INTO `metodos_pagamento` VALUES ('1', 'Dinheiro', 'Pagamento em espécie', '0.00', '1', '1', '1', '2025-11-07 17:46:10', '2025-11-07 17:46:10');
INSERT INTO `metodos_pagamento` VALUES ('2', 'Cartão de Crédito', 'Cartão de crédito', '2.99', '1', '0', '2', '2025-11-07 17:46:10', '2025-11-07 17:46:10');
INSERT INTO `metodos_pagamento` VALUES ('3', 'Cartão de Débito', 'Cartão de débito', '1.99', '1', '0', '3', '2025-11-07 17:46:10', '2025-11-07 17:46:10');
INSERT INTO `metodos_pagamento` VALUES ('4', 'PIX', 'Transferência PIX', '0.00', '1', '0', '4', '2025-11-07 17:46:10', '2025-11-07 17:46:10');
INSERT INTO `metodos_pagamento` VALUES ('5', 'Transferência Bancária', 'Transferência entre contas', '0.00', '1', '0', '5', '2025-11-07 17:46:10', '2025-11-07 17:46:10');
INSERT INTO `metodos_pagamento` VALUES ('6', 'Vale Alimentação', 'Vale alimentação/refeição', '1.50', '1', '0', '6', '2025-11-07 17:46:10', '2025-11-07 17:46:10');

-- Estrutura da tabela: movimentacoes_caixa
DROP TABLE IF EXISTS `movimentacoes_caixa`;
CREATE TABLE `movimentacoes_caixa` (
  `id` int NOT NULL AUTO_INCREMENT,
  `caixa_id` int NOT NULL,
  `tipo` enum('entrada','saida') NOT NULL,
  `categoria` enum('venda','recebimento','pagamento','despesa','outros') NOT NULL,
  `descricao` varchar(255) NOT NULL,
  `valor` decimal(10,2) NOT NULL,
  `metodo_pagamento_id` int DEFAULT NULL,
  `observacoes` text,
  `usuario_id` int NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_movimentacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `metodo_pagamento_id` (`metodo_pagamento_id`),
  KEY `idx_movimentacoes_caixa_id` (`caixa_id`),
  KEY `idx_movimentacoes_tipo` (`tipo`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `movimentacoes_caixa_ibfk_1` FOREIGN KEY (`caixa_id`) REFERENCES `caixas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `movimentacoes_caixa_ibfk_2` FOREIGN KEY (`metodo_pagamento_id`) REFERENCES `metodos_pagamento` (`id`) ON DELETE SET NULL,
  CONSTRAINT `movimentacoes_caixa_ibfk_3` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `movimentacoes_caixa_ibfk_4` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dados da tabela: movimentacoes_caixa (7 registros)
INSERT INTO `movimentacoes_caixa` VALUES ('1', '1', 'saida', 'venda', 'Fechamento de caixa', '3330.00', NULL, NULL, '1', '2025-11-07 19:18:00', '2025-11-07 19:18:00');
INSERT INTO `movimentacoes_caixa` VALUES ('2', '2', 'entrada', 'venda', 'Abertura de caixa', '2.00', NULL, NULL, '1', '2025-11-07 19:19:46', '2025-11-07 19:19:46');
INSERT INTO `movimentacoes_caixa` VALUES ('3', '2', 'saida', 'venda', 'Fechamento de caixa', '2.00', NULL, NULL, '1', '2025-11-07 19:20:03', '2025-11-07 19:20:03');
INSERT INTO `movimentacoes_caixa` VALUES ('4', '3', 'entrada', 'venda', 'Abertura de caixa', '0.02', NULL, NULL, '1', '2025-11-07 19:20:51', '2025-11-07 19:20:51');
INSERT INTO `movimentacoes_caixa` VALUES ('5', '3', 'saida', 'venda', 'Fechamento de caixa', '0.02', NULL, NULL, '1', '2025-11-07 19:21:01', '2025-11-07 19:21:01');
INSERT INTO `movimentacoes_caixa` VALUES ('6', '4', 'entrada', 'venda', 'Abertura de caixa', '0.01', NULL, NULL, '1', '2025-11-13 16:09:17', '2025-11-13 16:09:17');
INSERT INTO `movimentacoes_caixa` VALUES ('7', '5', 'entrada', 'venda', 'Abertura de caixa', '2.00', NULL, NULL, '1', '2025-11-14 07:39:05', '2025-11-14 07:39:05');

-- Estrutura da tabela: movimentacoes_estoque
DROP TABLE IF EXISTS `movimentacoes_estoque`;
CREATE TABLE `movimentacoes_estoque` (
  `id` int NOT NULL AUTO_INCREMENT,
  `produto_id` int NOT NULL,
  `tipo_movimentacao` enum('entrada','saida','ajuste','devolucao','perda') NOT NULL,
  `quantidade` decimal(10,3) NOT NULL,
  `motivo` varchar(500) DEFAULT NULL,
  `observacoes` text,
  `usuario_id` int NOT NULL,
  `data_movimentacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `saldo_anterior` decimal(10,3) DEFAULT NULL,
  `saldo_atual` decimal(10,3) DEFAULT NULL,
  `custo_unitario` decimal(10,2) DEFAULT NULL,
  `valor_total` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `idx_produto_data` (`produto_id`,`data_movimentacao`),
  KEY `idx_tipo_data` (`tipo_movimentacao`,`data_movimentacao`),
  CONSTRAINT `movimentacoes_estoque_ibfk_1` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `movimentacoes_estoque_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: movimentos_caixa
DROP TABLE IF EXISTS `movimentos_caixa`;
CREATE TABLE `movimentos_caixa` (
  `id` int NOT NULL AUTO_INCREMENT,
  `caixa_id` int NOT NULL,
  `venda_id` int DEFAULT NULL,
  `tipo` enum('entrada','saida') NOT NULL,
  `valor` decimal(10,2) NOT NULL,
  `forma_pagamento` enum('dinheiro','cartao_debito','cartao_credito','pix','transferencia','outro') DEFAULT NULL,
  `descricao` varchar(255) NOT NULL,
  `data_movimento` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `usuario_id` int NOT NULL,
  `observacoes` text,
  PRIMARY KEY (`id`),
  KEY `caixa_id` (`caixa_id`),
  KEY `venda_id` (`venda_id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `movimentos_caixa_ibfk_1` FOREIGN KEY (`caixa_id`) REFERENCES `caixa` (`id`),
  CONSTRAINT `movimentos_caixa_ibfk_2` FOREIGN KEY (`venda_id`) REFERENCES `vendas` (`id`),
  CONSTRAINT `movimentos_caixa_ibfk_3` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dados da tabela: movimentos_caixa (1 registros)
INSERT INTO `movimentos_caixa` VALUES ('1', '1', '76', 'entrada', '50.00', 'dinheiro', 'Venda #76', '2025-08-25 18:19:19', '1', NULL);

-- Estrutura da tabela: notificacoes
DROP TABLE IF EXISTS `notificacoes`;
CREATE TABLE `notificacoes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `titulo` varchar(100) NOT NULL,
  `mensagem` text NOT NULL,
  `lida` tinyint(1) DEFAULT '0',
  `tipo` enum('info','warning','danger','success','venda','estoque','sistema','outro') DEFAULT 'info',
  `data_criacao` datetime DEFAULT CURRENT_TIMESTAMP,
  `data_leitura` datetime DEFAULT NULL,
  `url` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `idx_notificacoes_lida` (`lida`,`usuario_id`),
  CONSTRAINT `notificacoes_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: pagamentos
DROP TABLE IF EXISTS `pagamentos`;
CREATE TABLE `pagamentos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `venda_id` int NOT NULL,
  `valor` decimal(10,2) NOT NULL,
  `data_pagamento` datetime DEFAULT NULL,
  `metodo` enum('dinheiro','cartao_credito','cartao_debito','transferencia','boleto','pix','outro') COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('pendente','processando','concluido','cancelado','reembolsado') COLLATE utf8mb4_unicode_ci NOT NULL,
  `transacao_id` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dados_transacao` json DEFAULT NULL,
  `pedido_id` int DEFAULT NULL,
  `metodo_pagamento` enum('dinheiro','cartao_credito','cartao_debito','pix','transferencia') COLLATE utf8mb4_unicode_ci NOT NULL,
  `troco` decimal(10,2) DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pagamentos_venda` (`venda_id`),
  KEY `idx_pagamentos_status` (`status`),
  KEY `pedido_id` (`pedido_id`),
  CONSTRAINT `pagamentos_ibfk_1` FOREIGN KEY (`venda_id`) REFERENCES `vendas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pagamentos_ibfk_2` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dados da tabela: pagamentos (1 registros)
INSERT INTO `pagamentos` VALUES ('1', '76', '50.00', '2025-08-25 18:19:19', 'dinheiro', 'concluido', NULL, NULL, NULL, 'dinheiro', '0.00', '2025-11-07 17:39:28');

-- Estrutura da tabela: pagamentos_unificados
DROP TABLE IF EXISTS `pagamentos_unificados`;
CREATE TABLE `pagamentos_unificados` (
  `id` int NOT NULL AUTO_INCREMENT,
  `venda_id` int DEFAULT NULL,
  `pedido_id` int DEFAULT NULL,
  `valor` decimal(10,2) NOT NULL,
  `metodo_pagamento` enum('dinheiro','cartao_credito','cartao_debito','pix','transferencia') DEFAULT NULL,
  `status` enum('pendente','processando','concluido','cancelado','reembolsado') DEFAULT NULL,
  `troco` decimal(10,2) DEFAULT '0.00',
  `dados_transacao` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_venda` (`venda_id`),
  KEY `idx_pedido` (`pedido_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: paises
DROP TABLE IF EXISTS `paises`;
CREATE TABLE `paises` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nome` varchar(50) NOT NULL,
  `codigo` varchar(3) DEFAULT NULL,
  `ativo` tinyint(1) DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dados da tabela: paises (7 registros)
INSERT INTO `paises` VALUES ('1', 'África do Sul', NULL, '1');
INSERT INTO `paises` VALUES ('2', 'Zimbabué', NULL, '1');
INSERT INTO `paises` VALUES ('3', 'Swazilândia', NULL, '1');
INSERT INTO `paises` VALUES ('4', 'Moçambique', NULL, '1');
INSERT INTO `paises` VALUES ('5', 'Lesoto', NULL, '1');
INSERT INTO `paises` VALUES ('6', 'Madagáscar', NULL, '1');
INSERT INTO `paises` VALUES ('7', 'Outros', NULL, '1');

-- Estrutura da tabela: parcelamentos
DROP TABLE IF EXISTS `parcelamentos`;
CREATE TABLE `parcelamentos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `transacao_id` int NOT NULL,
  `numero_parcela` int NOT NULL,
  `valor_parcela` decimal(10,2) NOT NULL,
  `data_vencimento` date DEFAULT NULL,
  `status` enum('pendente','pago','atrasado') DEFAULT 'pendente',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `transacao_id` (`transacao_id`),
  CONSTRAINT `parcelamentos_ibfk_1` FOREIGN KEY (`transacao_id`) REFERENCES `transacoes_pagamento` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: participantes_reuniao
DROP TABLE IF EXISTS `participantes_reuniao`;
CREATE TABLE `participantes_reuniao` (
  `id` int NOT NULL AUTO_INCREMENT,
  `reuniao_id` int NOT NULL,
  `usuario_id` int NOT NULL,
  `confirmacao` enum('confirmado','pendente','recusado') DEFAULT 'pendente',
  `data_confirmacao` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `confirmado` tinyint(1) DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `reuniao_usuario` (`reuniao_id`,`usuario_id`),
  UNIQUE KEY `unique_participante` (`reuniao_id`,`usuario_id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `participantes_reuniao_ibfk_1` FOREIGN KEY (`reuniao_id`) REFERENCES `reunioes` (`id`),
  CONSTRAINT `participantes_reuniao_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `participantes_reuniao_ibfk_3` FOREIGN KEY (`reuniao_id`) REFERENCES `reunioes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `participantes_reuniao_ibfk_4` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: pedidos
DROP TABLE IF EXISTS `pedidos`;
CREATE TABLE `pedidos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `mesa_id` int DEFAULT NULL,
  `usuario_id` int DEFAULT NULL,
  `funcionario_id` int DEFAULT NULL,
  `status` enum('ativo','finalizado','cancelado','entregue','pronto','preparando','pendente') DEFAULT 'ativo',
  `total` decimal(10,2) DEFAULT '0.00',
  `observacoes` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `cliente` varchar(120) DEFAULT NULL,
  `data_pedido` date DEFAULT NULL,
  `cliente_id` int DEFAULT NULL,
  `tipo_pedido` enum('mesa','balcao','delivery','takeaway') DEFAULT 'balcao',
  `metodo_pagamento` enum('dinheiro','cartao_credito','cartao_debito','pix','transferencia') DEFAULT 'dinheiro',
  `status_pagamento` enum('pendente','pago','cancelado','estornado') DEFAULT 'pendente',
  `metodo_pagamento_id` int DEFAULT NULL,
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `numero_pedido` varchar(50) DEFAULT NULL,
  `tipo` enum('mesa','balcao','entrega','takeaway') DEFAULT 'mesa',
  `caixa_id` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `numero_pedido` (`numero_pedido`),
  KEY `cliente_id` (`cliente_id`),
  KEY `metodo_pagamento_id` (`metodo_pagamento_id`),
  KEY `idx_pedidos_status` (`status`),
  KEY `funcionario_id` (`funcionario_id`),
  KEY `mesa_id` (`mesa_id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `pedidos_ibfk_1` FOREIGN KEY (`mesa_id`) REFERENCES `mesas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pedidos_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pedidos_ibfk_3` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pedidos_ibfk_4` FOREIGN KEY (`metodo_pagamento_id`) REFERENCES `metodos_pagamento` (`id`),
  CONSTRAINT `pedidos_ibfk_5` FOREIGN KEY (`funcionario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pedidos_ibfk_6` FOREIGN KEY (`mesa_id`) REFERENCES `mesas` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pedidos_ibfk_7` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: pedidos_reposicao
DROP TABLE IF EXISTS `pedidos_reposicao`;
CREATE TABLE `pedidos_reposicao` (
  `id` int NOT NULL AUTO_INCREMENT,
  `produto_id` int NOT NULL,
  `quantidade` int NOT NULL,
  `data_pedido` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `usuario_id` int NOT NULL,
  `gerente_id` int DEFAULT NULL,
  `status` enum('pendente','aprovado','rejeitado','entregue') NOT NULL DEFAULT 'pendente',
  `data_aprovacao` datetime DEFAULT NULL,
  `aprovador_id` int DEFAULT NULL,
  `observacoes` text,
  PRIMARY KEY (`id`),
  KEY `produto_id` (`produto_id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `aprovador_id` (`aprovador_id`),
  CONSTRAINT `pedidos_reposicao_ibfk_1` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`),
  CONSTRAINT `pedidos_reposicao_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `pedidos_reposicao_ibfk_3` FOREIGN KEY (`aprovador_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: pedidos_unificados
DROP TABLE IF EXISTS `pedidos_unificados`;
CREATE TABLE `pedidos_unificados` (
  `id` int NOT NULL AUTO_INCREMENT,
  `numero_pedido` varchar(50) DEFAULT NULL,
  `tipo_pedido` enum('mesa','balcao','delivery','takeaway') DEFAULT NULL,
  `mesa_id` int DEFAULT NULL,
  `cliente_id` int DEFAULT NULL,
  `cliente_nome` varchar(255) NOT NULL,
  `usuario_id` int NOT NULL,
  `status` enum('pendente','preparando','pronto','entregue','finalizado','cancelado') DEFAULT NULL,
  `status_pagamento` enum('pendente','pago','cancelado','estornado') DEFAULT NULL,
  `metodo_pagamento_id` int DEFAULT NULL,
  `total` decimal(10,2) DEFAULT '0.00',
  `observacoes` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `numero_pedido` (`numero_pedido`),
  KEY `idx_status` (`status`),
  KEY `idx_cliente` (`cliente_id`),
  KEY `idx_usuario` (`usuario_id`),
  KEY `idx_mesa` (`mesa_id`),
  KEY `idx_data` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: perdas
DROP TABLE IF EXISTS `perdas`;
CREATE TABLE `perdas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `produto_id` int NOT NULL,
  `quantidade` decimal(10,3) NOT NULL,
  `valor_perda` decimal(10,2) NOT NULL,
  `motivo` enum('validade','defeito_fabrico','defeito_interno','acidente','roubo','sabotagem','outros') NOT NULL,
  `observacao` text,
  `data_registro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `usuario_registro` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `produto_id` (`produto_id`),
  KEY `usuario_registro` (`usuario_registro`),
  CONSTRAINT `perdas_ibfk_1` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `perdas_ibfk_2` FOREIGN KEY (`usuario_registro`) REFERENCES `usuarios` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: presencas_reuniao
DROP TABLE IF EXISTS `presencas_reuniao`;
CREATE TABLE `presencas_reuniao` (
  `id` int NOT NULL AUTO_INCREMENT,
  `reuniao_id` int NOT NULL,
  `usuario_id` int NOT NULL,
  `confirmado` enum('sim','nao','pendente') DEFAULT 'pendente',
  `data_confirmacao` timestamp NULL DEFAULT NULL,
  `observacoes` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_presenca` (`reuniao_id`,`usuario_id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `presencas_reuniao_ibfk_1` FOREIGN KEY (`reuniao_id`) REFERENCES `reunioes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `presencas_reuniao_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: produto_tags
DROP TABLE IF EXISTS `produto_tags`;
CREATE TABLE `produto_tags` (
  `produto_id` int NOT NULL,
  `tag_id` int NOT NULL,
  PRIMARY KEY (`produto_id`,`tag_id`),
  KEY `tag_id` (`tag_id`),
  CONSTRAINT `produto_tags_ibfk_1` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`),
  CONSTRAINT `produto_tags_ibfk_2` FOREIGN KEY (`tag_id`) REFERENCES `tags` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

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

-- Estrutura da tabela: produtos_itens
DROP TABLE IF EXISTS `produtos_itens`;
CREATE TABLE `produtos_itens` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `categoria_id` int DEFAULT NULL,
  `fornecedor_id` int DEFAULT NULL,
  `descricao` text,
  `tipo_quantidade` varchar(80) DEFAULT NULL,
  `quantidade_por_embalagem` int DEFAULT '1',
  `quantidade_estoque` decimal(10,2) DEFAULT '0.00',
  `preco_compra` decimal(10,2) DEFAULT '0.00',
  `preco_venda` decimal(10,2) DEFAULT '0.00',
  `serie_produto` varchar(50) DEFAULT NULL,
  `serie_embalagem` varchar(50) DEFAULT NULL,
  `data_cadastro` datetime DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `ativo` tinyint(1) DEFAULT '1',
  `observacoes` text,
  PRIMARY KEY (`id`),
  UNIQUE KEY `serie_produto` (`serie_produto`),
  KEY `categoria_id` (`categoria_id`),
  KEY `fornecedor_id` (`fornecedor_id`),
  CONSTRAINT `produtos_itens_ibfk_1` FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`id`),
  CONSTRAINT `produtos_itens_ibfk_2` FOREIGN KEY (`fornecedor_id`) REFERENCES `fornecedores` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=80 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dados da tabela: produtos_itens (78 registros)
INSERT INTO `produtos_itens` VALUES ('1', 'Produto Exemplo', NULL, NULL, NULL, 'unidade', '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-27 06:58:42', '2025-07-31 07:17:43', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('2', 'Coca-Cola', '2', NULL, '2L', 'un', '1', '30.00', '120.00', '180.00', 'R001', 'R', '2025-07-27 07:00:11', '2025-07-31 07:15:47', '1', '');
INSERT INTO `produtos_itens` VALUES ('3', 'Produto Exemplo', NULL, NULL, NULL, 'unidade', '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-27 07:02:07', '2025-07-31 07:17:54', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('4', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-27 07:07:00', '2025-07-31 07:16:29', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('5', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-27 07:09:07', '2025-07-31 07:17:56', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('6', 'Arroz', '1', NULL, '25Kg', '0', '1', '36.00', '880.00', '940.00', 'SAC2025070001', NULL, '2025-07-27 07:09:07', '2025-07-31 07:17:44', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('7', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-27 07:09:49', '2025-07-31 07:17:58', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('8', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-27 07:15:17', '2025-07-31 07:18:00', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('9', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-29 20:39:59', '2025-07-31 07:18:00', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('10', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-29 20:40:48', '2025-07-31 07:18:01', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('11', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-29 20:41:12', '2025-07-31 07:18:02', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('12', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-29 20:50:11', '2025-07-31 07:18:02', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('13', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-29 20:50:18', '2025-07-31 07:18:03', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('14', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-29 20:53:08', '2025-07-31 07:18:04', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('15', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-29 20:53:21', '2025-07-31 07:18:04', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('16', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-29 20:55:11', '2025-07-31 07:18:04', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('17', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-29 20:57:04', '2025-07-31 07:18:05', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('18', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-29 20:57:11', '2025-07-31 07:18:06', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('19', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-29 21:21:52', '2025-07-31 07:18:07', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('20', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-29 21:30:15', '2025-07-31 07:18:08', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('21', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-29 21:30:19', '2025-07-31 07:18:09', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('22', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-29 21:30:25', '2025-07-31 07:18:10', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('23', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-29 21:32:44', '2025-07-31 07:18:11', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('24', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-29 21:32:46', '2025-07-31 07:18:11', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('25', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-29 21:32:48', '2025-07-31 07:18:11', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('26', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-29 21:33:00', '2025-07-31 07:18:12', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('27', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-29 21:39:19', '2025-07-31 07:18:12', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('28', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 01:32:02', '2025-07-31 07:18:12', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('29', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 01:33:42', '2025-07-31 07:18:13', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('30', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 01:41:32', '2025-07-31 07:18:13', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('31', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 01:42:37', '2025-07-31 07:18:14', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('32', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 01:54:18', '2025-07-31 07:18:14', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('33', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 01:55:53', '2025-07-31 07:18:20', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('34', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 01:59:59', '2025-07-31 07:18:21', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('35', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 02:00:32', '2025-07-31 07:18:22', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('36', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 02:03:07', '2025-07-31 07:18:23', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('37', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 02:04:00', '2025-07-31 07:18:24', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('38', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 02:13:42', '2025-07-31 07:18:24', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('39', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 02:18:31', '2025-07-31 07:18:25', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('40', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 02:25:21', '2025-07-31 07:18:25', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('41', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 02:25:28', '2025-07-31 07:18:26', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('42', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 02:26:25', '2025-07-31 07:18:26', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('43', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 02:26:55', '2025-07-31 07:18:27', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('44', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 02:36:37', '2025-07-31 07:18:27', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('45', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 02:36:47', '2025-07-31 07:18:28', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('46', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 02:36:47', '2025-07-31 07:18:28', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('47', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 02:37:30', '2025-07-31 07:18:28', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('48', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 02:57:21', '2025-07-31 07:18:29', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('49', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 02:57:42', '2025-07-31 07:18:29', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('50', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 04:40:24', '2025-07-31 07:18:29', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('51', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 04:40:34', '2025-07-31 07:18:30', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('52', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 04:41:18', '2025-07-31 07:18:30', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('53', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 04:41:27', '2025-07-31 07:18:31', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('54', 'Caldo', '4', NULL, 'Caixinha', 'un', '1', '20.00', '90.00', '120.00', 'CD001', 'CD', '2025-07-30 04:41:27', '2025-07-31 07:20:53', '1', '');
INSERT INTO `produtos_itens` VALUES ('55', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 04:41:37', '2025-07-31 07:18:33', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('56', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 04:41:43', '2025-07-31 07:18:34', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('57', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 04:41:52', '2025-07-31 07:18:34', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('58', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 04:42:15', '2025-07-31 07:18:36', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('59', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 04:42:26', '2025-07-31 07:18:36', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('60', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 04:42:26', '2025-07-31 07:18:37', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('61', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 04:49:38', '2025-07-31 07:18:37', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('62', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 04:50:44', '2025-07-31 07:18:37', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('63', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 04:51:01', '2025-07-31 07:18:38', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('64', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 04:51:08', '2025-07-31 07:18:38', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('65', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 04:51:19', '2025-07-31 07:18:39', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('66', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 04:51:43', '2025-07-31 07:18:39', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('67', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 04:51:54', '2025-07-31 07:18:39', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('68', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 05:02:08', '2025-07-31 07:18:40', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('69', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 05:03:23', '2025-07-31 07:18:40', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('70', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 05:04:54', '2025-07-31 07:18:41', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('71', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 05:04:56', '2025-07-31 07:18:41', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('72', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 05:05:00', '2025-07-31 07:18:42', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('73', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 05:09:07', '2025-07-31 07:18:42', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('74', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 05:09:09', '2025-07-31 07:18:43', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('75', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 05:09:55', '2025-07-31 07:18:43', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('76', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 05:17:06', '2025-07-31 07:18:44', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('77', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 06:28:34', '2025-07-31 07:18:44', '0', NULL);
INSERT INTO `produtos_itens` VALUES ('78', 'Produto Exemplo', NULL, NULL, NULL, NULL, '1', '0.00', '0.00', '29.99', NULL, NULL, '2025-07-30 06:30:54', '2025-07-31 07:18:45', '0', NULL);

-- Estrutura da tabela: produtos_promocoes
DROP TABLE IF EXISTS `produtos_promocoes`;
CREATE TABLE `produtos_promocoes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `produto_id` int NOT NULL,
  `promocao_id` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_produto_promocao` (`produto_id`,`promocao_id`),
  KEY `promocao_id` (`promocao_id`),
  CONSTRAINT `produtos_promocoes_ibfk_1` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `produtos_promocoes_ibfk_2` FOREIGN KEY (`promocao_id`) REFERENCES `promocoes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: projetos
DROP TABLE IF EXISTS `projetos`;
CREATE TABLE `projetos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `titulo` varchar(100) NOT NULL,
  `descricao` text NOT NULL,
  `categoria` varchar(50) NOT NULL,
  `imagem` varchar(255) DEFAULT NULL,
  `data_criacao` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `url` varchar(255) DEFAULT NULL,
  `destaque` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `categoria` (`categoria`),
  KEY `destaque` (`destaque`),
  CONSTRAINT `projetos_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: promocoes
DROP TABLE IF EXISTS `promocoes`;
CREATE TABLE `promocoes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `produto_id` int DEFAULT NULL,
  `desconto` decimal(10,2) DEFAULT '0.00',
  `data_inicio` date NOT NULL,
  `data_fim` date NOT NULL,
  `descricao` text,
  `titulo` varchar(100) NOT NULL,
  `mensagem` text NOT NULL,
  `imagem` varchar(255) DEFAULT NULL,
  `prioridade` int NOT NULL DEFAULT '1',
  `ativo` tinyint(1) NOT NULL DEFAULT '1',
  `tipo_promocao` enum('desconto','frete_gratis','leve_mais','outro') DEFAULT 'desconto',
  `data_cadastro` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `nome` varchar(255) NOT NULL,
  `desconto_percentual` decimal(5,2) DEFAULT '0.00',
  `desconto_valor` decimal(10,2) DEFAULT '0.00',
  `tipo_desconto` enum('percentual','valor_fixo') DEFAULT 'percentual',
  `produtos_aplicados` enum('todos','selecionados') DEFAULT 'todos',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `produto_id` (`produto_id`),
  KEY `data_inicio` (`data_inicio`),
  KEY `data_fim` (`data_fim`),
  KEY `ativo` (`ativo`),
  CONSTRAINT `promocoes_ibfk_1` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dados da tabela: promocoes (4 registros)
INSERT INTO `promocoes` VALUES ('1', '2', '3.00', '2025-08-01', '2025-08-08', 'Aproveite a Promoção ', '', '', NULL, '1', '1', 'desconto', '2025-08-17 16:45:22', '2025-08-17 16:45:22', '', '0.00', '0.00', 'percentual', 'todos', '2025-11-08 05:31:49', '2025-11-08 05:31:49');
INSERT INTO `promocoes` VALUES ('2', NULL, '0.00', '2025-08-17', '2025-08-24', NULL, 'Promoção de Verão', 'Descontos especiais de verão em todos os produtos!', NULL, '1', '1', 'desconto', '2025-08-17 16:51:01', '2025-08-17 16:51:01', '', '0.00', '0.00', 'percentual', 'todos', '2025-11-08 05:31:49', '2025-11-08 05:31:49');
INSERT INTO `promocoes` VALUES ('3', NULL, '0.00', '2025-08-17', '2025-09-16', NULL, 'Frete Grátis', 'Frete grátis para compras acima de 2000 MT', NULL, '2', '1', 'desconto', '2025-08-17 16:51:01', '2025-08-17 16:51:01', '', '0.00', '0.00', 'percentual', 'todos', '2025-11-08 05:31:49', '2025-11-08 05:31:49');
INSERT INTO `promocoes` VALUES ('4', NULL, '0.00', '2025-08-17', '2025-08-18', NULL, 'Oferta Relâmpago', 'Desconto de 20% em produtos selecionados apenas hoje!', NULL, '3', '1', 'desconto', '2025-08-17 16:51:01', '2025-08-17 16:51:01', '', '0.00', '0.00', 'percentual', 'todos', '2025-11-08 05:31:49', '2025-11-08 05:31:49');

-- Estrutura da tabela: provincias
DROP TABLE IF EXISTS `provincias`;
CREATE TABLE `provincias` (
  `id` int NOT NULL AUTO_INCREMENT,
  `pais_id` int NOT NULL,
  `nome` varchar(50) NOT NULL,
  `zona` varchar(50) DEFAULT NULL,
  `ativo` tinyint(1) DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `pais_id` (`pais_id`),
  CONSTRAINT `provincias_ibfk_1` FOREIGN KEY (`pais_id`) REFERENCES `paises` (`id`),
  CONSTRAINT `provincias_ibfk_2` FOREIGN KEY (`pais_id`) REFERENCES `paises` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dados da tabela: provincias (11 registros)
INSERT INTO `provincias` VALUES ('1', '4', 'Maputo Cidade', 'Zona Sul', '1');
INSERT INTO `provincias` VALUES ('2', '4', 'Maputo Província', 'Zona Sul', '1');
INSERT INTO `provincias` VALUES ('3', '4', 'Gaza', 'Zona Sul', '1');
INSERT INTO `provincias` VALUES ('4', '4', 'Inhambane', 'Zona Sul', '1');
INSERT INTO `provincias` VALUES ('5', '4', 'Manica', 'Zona Centro', '1');
INSERT INTO `provincias` VALUES ('6', '4', 'Sofala', 'Zona Centro', '1');
INSERT INTO `provincias` VALUES ('7', '4', 'Tete', 'Zona Centro', '1');
INSERT INTO `provincias` VALUES ('8', '4', 'Zambézia', 'Zona Centro', '1');
INSERT INTO `provincias` VALUES ('9', '4', 'Nampula', 'Zona Norte', '1');
INSERT INTO `provincias` VALUES ('10', '4', 'Cabo Delgado', 'Zona Norte', '1');
INSERT INTO `provincias` VALUES ('11', '4', 'Niassa', 'Zona Norte', '1');

-- Estrutura da tabela: publicacoes
DROP TABLE IF EXISTS `publicacoes`;
CREATE TABLE `publicacoes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `texto` text,
  `imagem` varchar(255) DEFAULT NULL,
  `video` varchar(255) DEFAULT NULL,
  `data_publicacao` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `publicacoes_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: redes_sociais
DROP TABLE IF EXISTS `redes_sociais`;
CREATE TABLE `redes_sociais` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `tipo` enum('linkedin','github','twitter','instagram','facebook','youtube','outro') NOT NULL,
  `url` varchar(255) NOT NULL,
  `visivel` tinyint(1) NOT NULL DEFAULT '1',
  `ordem` int NOT NULL DEFAULT '0',
  `data_criacao` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `tipo` (`tipo`),
  CONSTRAINT `redes_sociais_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: reunioes
DROP TABLE IF EXISTS `reunioes`;
CREATE TABLE `reunioes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `titulo` varchar(100) NOT NULL,
  `descricao` text,
  `data_reuniao` datetime NOT NULL,
  `local` varchar(100) NOT NULL,
  `organizador_id` int NOT NULL,
  `status` enum('agendada','cancelada','realizada','adiada') DEFAULT 'agendada',
  `data_criacao` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `gerente_id` int DEFAULT NULL,
  `data_hora` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `organizador_id` (`organizador_id`),
  KEY `gerente_id` (`gerente_id`),
  CONSTRAINT `reunioes_ibfk_1` FOREIGN KEY (`gerente_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: saidas_estoque
DROP TABLE IF EXISTS `saidas_estoque`;
CREATE TABLE `saidas_estoque` (
  `id` int NOT NULL AUTO_INCREMENT,
  `produto_id` int NOT NULL,
  `usuario_id` int NOT NULL,
  `quantidade` int NOT NULL,
  `motivo` varchar(100) NOT NULL,
  `observacoes` text,
  `data_registro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `produto_id` (`produto_id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `saidas_estoque_ibfk_1` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`),
  CONSTRAINT `saidas_estoque_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: sessoes
DROP TABLE IF EXISTS `sessoes`;
CREATE TABLE `sessoes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `token` varchar(255) NOT NULL,
  `ip` varchar(45) NOT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expira_em` datetime NOT NULL,
  `ativo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `sessoes_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: sessoes_venda
DROP TABLE IF EXISTS `sessoes_venda`;
CREATE TABLE `sessoes_venda` (
  `id` varchar(100) NOT NULL,
  `usuario_id` int NOT NULL,
  `mesa_id` int DEFAULT NULL,
  `cliente_id` int DEFAULT NULL,
  `status` enum('ativa','finalizada','cancelada') DEFAULT 'ativa',
  `total` decimal(10,2) DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `mesa_id` (`mesa_id`),
  KEY `cliente_id` (`cliente_id`),
  CONSTRAINT `sessoes_venda_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sessoes_venda_ibfk_2` FOREIGN KEY (`mesa_id`) REFERENCES `mesas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sessoes_venda_ibfk_3` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: system_settings
DROP TABLE IF EXISTS `system_settings`;
CREATE TABLE `system_settings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(50) NOT NULL,
  `setting_value` text NOT NULL,
  `data_cadastro` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: tags
DROP TABLE IF EXISTS `tags`;
CREATE TABLE `tags` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nome` varchar(50) NOT NULL,
  `cor` varchar(7) DEFAULT '#007bff',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dados da tabela: tags (1 registros)
INSERT INTO `tags` VALUES ('1', 'Algo ', '#007bff');

-- Estrutura da tabela: tarefas
DROP TABLE IF EXISTS `tarefas`;
CREATE TABLE `tarefas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `titulo` varchar(100) NOT NULL,
  `descricao` text,
  `prioridade` enum('baixa','media','alta') DEFAULT 'media',
  `concluida` tinyint(1) DEFAULT '0',
  `data_criacao` datetime DEFAULT CURRENT_TIMESTAMP,
  `data_limite` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `tarefas_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: ticket_mensagens
DROP TABLE IF EXISTS `ticket_mensagens`;
CREATE TABLE `ticket_mensagens` (
  `id` int NOT NULL AUTO_INCREMENT,
  `ticket_id` int NOT NULL,
  `usuario_id` int NOT NULL,
  `mensagem` text NOT NULL,
  `anexo` varchar(255) DEFAULT NULL,
  `tipo` enum('cliente','suporte') DEFAULT 'cliente',
  `lida` tinyint(1) DEFAULT '0',
  `data_envio` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `idx_ticket_mensagens_ticket` (`ticket_id`),
  CONSTRAINT `ticket_mensagens_ibfk_1` FOREIGN KEY (`ticket_id`) REFERENCES `tickets_suporte` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ticket_mensagens_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: tickets_suporte
DROP TABLE IF EXISTS `tickets_suporte`;
CREATE TABLE `tickets_suporte` (
  `id` int NOT NULL AUTO_INCREMENT,
  `codigo_ticket` varchar(20) NOT NULL,
  `usuario_id` int NOT NULL,
  `assunto` varchar(255) NOT NULL,
  `descricao` text NOT NULL,
  `categoria` enum('tecnico','financeiro','operacional','outros') DEFAULT 'tecnico',
  `prioridade` enum('baixa','media','alta','urgente') DEFAULT 'media',
  `status` enum('aberto','em_andamento','respondido','resolvido','fechado') DEFAULT 'aberto',
  `atribuido_para` int DEFAULT NULL,
  `data_abertura` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_ultima_resposta` timestamp NULL DEFAULT NULL,
  `data_fechamento` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo_ticket` (`codigo_ticket`),
  KEY `atribuido_para` (`atribuido_para`),
  KEY `idx_tickets_usuario` (`usuario_id`),
  KEY `idx_tickets_status` (`status`),
  KEY `idx_tickets_prioridade` (`prioridade`),
  KEY `idx_tickets_data_abertura` (`data_abertura`),
  CONSTRAINT `tickets_suporte_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tickets_suporte_ibfk_2` FOREIGN KEY (`atribuido_para`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: tipos_auditoria
DROP TABLE IF EXISTS `tipos_auditoria`;
CREATE TABLE `tipos_auditoria` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nome` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descricao` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nivel_gravidade` enum('info','aviso','erro','critico') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'info',
  PRIMARY KEY (`id`),
  UNIQUE KEY `nome` (`nome`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Estrutura da tabela: tokens_lembrar
DROP TABLE IF EXISTS `tokens_lembrar`;
CREATE TABLE `tokens_lembrar` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expira` datetime NOT NULL,
  `data_criacao` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `token` (`token`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `tokens_lembrar_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dados da tabela: tokens_lembrar (4 registros)
INSERT INTO `tokens_lembrar` VALUES ('1', '1', 'd466c1c641fc7bd567b2c83b44a35d52c6f94b43320f49427a91a09ea15a5a97', '2025-08-29 17:20:59', '2025-07-30 19:20:59');
INSERT INTO `tokens_lembrar` VALUES ('2', '1', 'bae8469a389bceec7d4dd50cfd63ad872926d1e57d14754a1ce72fe07e4fc176', '2025-08-30 06:23:22', '2025-07-31 08:23:22');
INSERT INTO `tokens_lembrar` VALUES ('3', '9', 'd3bd0831a53b7fbadce9377170886391c5df6f05b760c86b9e8e794461a68658', '2025-08-30 11:22:55', '2025-07-31 13:22:55');
INSERT INTO `tokens_lembrar` VALUES ('4', '10', 'f1502f07313165d5e19203faf532761411b74966cbbbd63427af676f68061cb0', '2025-09-08 19:10:31', '2025-08-09 21:10:31');

-- Estrutura da tabela: transacoes_pagamento
DROP TABLE IF EXISTS `transacoes_pagamento`;
CREATE TABLE `transacoes_pagamento` (
  `id` int NOT NULL AUTO_INCREMENT,
  `pedido_id` int NOT NULL,
  `metodo_pagamento_id` int NOT NULL,
  `valor_original` decimal(10,2) NOT NULL,
  `valor_taxa` decimal(10,2) DEFAULT '0.00',
  `valor_liquido` decimal(10,2) NOT NULL,
  `status` enum('pendente','aprovado','negado','cancelado','estornado') DEFAULT 'pendente',
  `codigo_transacao` varchar(255) DEFAULT NULL,
  `dados_transacao` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `metodo_pagamento_id` (`metodo_pagamento_id`),
  KEY `idx_transacoes_pedido` (`pedido_id`),
  CONSTRAINT `transacoes_pagamento_ibfk_1` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `transacoes_pagamento_ibfk_2` FOREIGN KEY (`metodo_pagamento_id`) REFERENCES `metodos_pagamento` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: turnos
DROP TABLE IF EXISTS `turnos`;
CREATE TABLE `turnos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nome` varchar(50) NOT NULL,
  `hora_inicio` time NOT NULL,
  `hora_fim` time NOT NULL,
  `ativo` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: usuarios
DROP TABLE IF EXISTS `usuarios`;
CREATE TABLE `usuarios` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `senha` varchar(255) NOT NULL,
  `nivel_acesso` enum('admin','gerente','funcionario') NOT NULL DEFAULT 'funcionario',
  `gerente_id` int DEFAULT NULL,
  `data_cadastro` datetime DEFAULT CURRENT_TIMESTAMP,
  `ativo` tinyint(1) DEFAULT '1',
  `apelido` varchar(50) DEFAULT NULL,
  `data_nascimento` date DEFAULT NULL,
  `sexo` enum('masculino','feminino','outro') DEFAULT NULL,
  `pais_id` int DEFAULT NULL,
  `outro_pais` varchar(50) DEFAULT NULL,
  `provincia_id` int DEFAULT NULL,
  `distrito_id` int DEFAULT NULL,
  `bairro_id` int DEFAULT NULL,
  `foto_perfil` varchar(255) DEFAULT NULL,
  `cargo` enum('admin','gerente','funcionario','supervisor','auxiliar') DEFAULT 'funcionario',
  `username` varchar(50) DEFAULT NULL,
  `ultimo_login` datetime DEFAULT NULL,
  `data_criacao` datetime DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `token_verificacao` varchar(255) DEFAULT NULL,
  `email_verificado` tinyint(1) DEFAULT '0',
  `pais` varchar(120) DEFAULT NULL,
  `provincia` varchar(120) DEFAULT NULL,
  `distrito` varchar(120) DEFAULT NULL,
  `bairro` varchar(120) DEFAULT NULL,
  `usa_2fa` tinyint(1) NOT NULL DEFAULT '0',
  `lembrar_token` varchar(64) DEFAULT NULL,
  `lembrar_token_expira` datetime DEFAULT NULL,
  `sobre_mim` text,
  `telefone` varchar(20) DEFAULT NULL,
  `rua` varchar(100) DEFAULT NULL,
  `numero_predial` varchar(20) DEFAULT NULL,
  `andar` varchar(20) DEFAULT NULL,
  `data_ultimo_login` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `numero_casa` varchar(20) DEFAULT NULL,
  `quarterao` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `username` (`username`),
  KEY `pais_id` (`pais_id`),
  KEY `provincia_id` (`provincia_id`),
  KEY `distrito_id` (`distrito_id`),
  KEY `bairro_id` (`bairro_id`),
  KEY `idx_email` (`email`),
  KEY `idx_username` (`username`),
  KEY `idx_nivel_acesso` (`nivel_acesso`),
  KEY `fk_usuarios_gerente` (`gerente_id`),
  CONSTRAINT `fk_usuario_gerente` FOREIGN KEY (`gerente_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_usuarios_gerente` FOREIGN KEY (`gerente_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `usuarios_ibfk_1` FOREIGN KEY (`pais_id`) REFERENCES `paises` (`id`),
  CONSTRAINT `usuarios_ibfk_2` FOREIGN KEY (`provincia_id`) REFERENCES `provincias` (`id`),
  CONSTRAINT `usuarios_ibfk_3` FOREIGN KEY (`distrito_id`) REFERENCES `distritos` (`id`),
  CONSTRAINT `usuarios_ibfk_4` FOREIGN KEY (`bairro_id`) REFERENCES `bairros` (`id`),
  CONSTRAINT `usuarios_ibfk_5` FOREIGN KEY (`pais_id`) REFERENCES `paises` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `usuarios_ibfk_6` FOREIGN KEY (`provincia_id`) REFERENCES `provincias` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `usuarios_ibfk_7` FOREIGN KEY (`distrito_id`) REFERENCES `distritos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `usuarios_ibfk_8` FOREIGN KEY (`bairro_id`) REFERENCES `bairros` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dados da tabela: usuarios (13 registros)
INSERT INTO `usuarios` VALUES ('1', 'Gimo', 'dombo1gimo@gmail.com', '$2y$10$YQ6GdL2OSzNXBKzidnVtM.OzS4UBTO3C874EUvj.dweAeSA7DFmWm', 'admin', '15', '2025-07-26 14:27:09', '1', 'Dombo', '1994-01-18', 'masculino', '4', NULL, '2', '8', '6', 'uploads/perfil/perfil_1_1754100913.jpg', 'admin', 'GD', '2025-11-13 20:24:15', '2025-07-30 17:20:10', '2025-11-13 20:24:15', NULL, '0', '', '', '', '', '0', '65364d7fc7746b0fa6d2ed9a3992af81010b8064f746ec013f5b42f2cf31c30f', '2025-12-13 20:24:15', NULL, NULL, NULL, NULL, NULL, NULL, '2025-09-12 19:05:22', '2025-11-13 20:24:15', NULL, NULL);
INSERT INTO `usuarios` VALUES ('2', 'Ana', 'anadombo@gmail.com', '$2y$10$CzrJxTCjs9raRJNvmLdSquJq2DLz1BEmyjyOjcJe8d9n/KYv/teP2', 'funcionario', '1', '2025-07-26 14:31:30', '1', 'Dombo', '2013-02-23', 'feminino', '4', NULL, '2', '8', '6', NULL, 'gerente', 'AD', NULL, '2025-07-30 17:20:10', '2025-08-25 20:51:39', NULL, '0', NULL, NULL, NULL, NULL, '0', NULL, NULL, NULL, '(83) 51126-93', NULL, NULL, NULL, NULL, '2025-09-12 19:05:22', '2025-09-12 19:05:22', NULL, NULL);
INSERT INTO `usuarios` VALUES ('5', 'Fernando', 'fulanefernando@gmail.com', '$2y$10$l/jCPcyvmOToUEOjghMGC.cCWpEXWm7AFNPUPuhcjkKSUrS5UwZs2', 'funcionario', '1', '2025-07-26 15:28:30', '1', 'Fulane', '1994-08-22', 'masculino', '4', NULL, '1', '3', NULL, NULL, 'funcionario', 'FF', NULL, '2025-07-30 17:20:10', '2025-08-23 18:20:51', NULL, '0', NULL, NULL, NULL, NULL, '0', NULL, NULL, NULL, '(84) 42457-89', NULL, NULL, NULL, NULL, '2025-09-12 19:05:22', '2025-09-12 19:05:22', NULL, NULL);
INSERT INTO `usuarios` VALUES ('6', 'Alexandre Mondlane', 'alexandre@gmail.com', '$2y$10$nW7FLRcwBZI9jx8Ig0E0kuIMPzKJTJh.2u6awY1kzigNhxsa0FTde', 'funcionario', '1', '2025-07-31 12:48:09', '1', 'Mondlane', '1985-03-18', 'masculino', NULL, NULL, NULL, NULL, NULL, NULL, 'funcionario', 'AM', '2025-08-01 21:45:51', '2025-07-31 12:48:09', '2025-08-23 18:21:21', NULL, '0', NULL, NULL, NULL, NULL, '0', NULL, NULL, NULL, '(84) 34832-13', NULL, NULL, NULL, NULL, '2025-09-12 19:05:22', '2025-09-12 19:05:22', NULL, NULL);
INSERT INTO `usuarios` VALUES ('9', 'Teresa Mondlane', 'teresa@gmail.com', '$2y$10$1Se4Ry/zLL0O.uZh8tkCauqntfzsoE7QbPcwPAAE1fQ.9NlE24Sn2', 'gerente', '1', '2025-07-31 13:22:21', '1', 'Mondlane', '1985-07-12', 'feminino', NULL, NULL, NULL, NULL, NULL, 'uploads/perfil/perfil_9_1754732300.jpg', 'gerente', 'TM', '2025-11-14 07:11:11', '2025-07-31 13:22:21', '2025-11-14 07:11:11', '87b4ea918535f2eadae3dd682f0b6d9a809c02c00a455f667ad88185ccef84af', '0', 'Moçambique', 'Maputo Província', 'Distrito 1', 'Bairro 1', '0', '9a1da1726da7d5ad500d6c0228ee925c29842784648f4ec71f3c7a00637f7a67', '2025-09-01 04:56:22', 'Profissional dedicado com experiência em gerente, atuando na área com comprometimento e buscando constantemente aprimorar minhas habilidades para contribuir com o crescimento da organização.\\\\r\\\\nPronto para servir e liderar.', '844567890', NULL, NULL, NULL, NULL, '2025-09-12 19:05:22', '2025-11-14 07:11:11', NULL, NULL);
INSERT INTO `usuarios` VALUES ('10', 'Carlos Macandza', 'carloseduardomacandza@gmail.com', '$2y$10$3i.xZ5fPEy.lLJcGBLuTB.D.gK.BEEm3uQ1fursC0S6ojALHBhPV2', 'funcionario', '1', '2025-08-09 21:09:48', '1', 'Macandza', '1992-04-02', 'masculino', NULL, NULL, NULL, NULL, NULL, NULL, 'funcionario', 'CM', NULL, '2025-08-09 21:09:48', '2025-08-23 18:18:38', '38f05d80ea08f403695f9beec2b795bfb99bc647ed504a6e7e923f18e853c46a', '0', 'Moçambique', 'Maputo Cidade', 'Distrito 1', 'Bairro 2', '0', NULL, NULL, 'nh', '872299114', NULL, NULL, NULL, NULL, '2025-09-12 19:05:22', '2025-09-12 19:05:22', NULL, NULL);
INSERT INTO `usuarios` VALUES ('11', 'João Lourenço ', 'jlorenco@gmail.com', '$2y$10$1RwdYISz8lCXuz5XNkMZ7u7kn110vhM.nPw0l0w37SIaKBxDM6AyO', 'funcionario', NULL, '2025-08-25 20:52:44', '1', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'funcionario', 'JL', NULL, '2025-08-25 20:52:44', '2025-08-25 20:52:44', NULL, '0', NULL, NULL, NULL, NULL, '0', NULL, NULL, NULL, '(84) 42457-00', NULL, NULL, NULL, NULL, '2025-09-12 19:05:22', '2025-09-12 19:05:22', NULL, NULL);
INSERT INTO `usuarios` VALUES ('12', 'Belarmina Cossa', 'belarmina@gmail.com', '$2y$10$/ZmNK1IVphvjqQAPNi0eoe2YtWGwMQS5xdF33FgorFWGmJZj1b0xC', 'funcionario', NULL, '2025-09-12 19:08:53', '1', 'Cossa', '1998-01-18', 'feminino', NULL, NULL, NULL, NULL, NULL, 'uploads/perfil/perfil_12_1757697331.jpeg', 'funcionario', 'belarmina@gmail.com', '2025-09-12 19:11:41', '2025-09-12 19:08:53', '2025-09-12 19:15:31', 'fc653ef0dde39348aeb6a19c15ec8f30f05734f226d99dff2141fc893e8aeaef', '0', 'Moçambique', 'Maputo Cidade', 'KaMaxakeni', 'Polana Caniço', '0', 'ad3c675ad16934f4b304f3a8eca319a976247084b4209add92e6e42082d6000d', '2025-10-12 19:11:41', NULL, NULL, '3.353', '', '', NULL, '2025-09-12 19:08:53', '2025-09-12 19:15:31', '233', '42');
INSERT INTO `usuarios` VALUES ('13', 'Dercio', 'dercio@gmail.com', '$2y$10$OTKfKdkp19ZtlJk9p0dV3e1AVByfliE2F.htOsXpXRiPXTdyptZs6', 'gerente', '15', '2025-09-12 20:24:48', '1', 'Tsanane', '1980-07-26', 'masculino', NULL, NULL, NULL, NULL, NULL, 'uploads/perfil/perfil_13_1757701831.jpeg', 'gerente', 'DT', '2025-09-12 20:29:27', '2025-09-12 20:24:48', '2025-11-14 07:10:41', 'e87b785d220652a87f61c9834ecbe357e6665380077f8c8397b6cc74f981ebaf', '0', 'Moçambique', 'Maputo Província', 'Marracuene', 'Machubo', '0', '7ab4175cc71be02d3d763b6a57fe531bbb2b1e6fc7c1c1db13b3beae99ad4092', '2025-10-12 20:29:27', NULL, NULL, '1.987', '', '', NULL, '2025-09-12 20:24:48', '2025-11-14 07:10:41', '678', '17');
INSERT INTO `usuarios` VALUES ('14', 'Simausia Academia', 'simausia@gmail.com', '$2y$10$bXu37DnOGgSgMRS.wzhm5uoK7D5q4FSCL7dkC9QoeR6B/uD9lrmEq', 'admin', NULL, '2025-11-07 16:33:38', '1', 'Academia', '2000-02-22', 'feminino', NULL, NULL, NULL, NULL, NULL, '690e0342329d4_1762526018.png', 'admin', 'SA', '2025-11-12 11:03:52', '2025-11-07 16:33:38', '2025-11-12 11:03:52', 'ca9869bc05ce9ecee729a2af220c2127740e23bba518a794dd3b49dab60f9eb2', '0', 'Moçambique', 'Maputo Cidade', 'KaMubukwana', 'George Dimitrov', '0', NULL, NULL, NULL, NULL, '', '', '', NULL, '2025-11-07 16:33:38', '2025-11-12 11:03:52', '', '');
INSERT INTO `usuarios` VALUES ('15', 'Anabela Cossa', 'anabelacossa@gmail.com', '$2y$10$vCNwkoRSH3nSQIt5cPYm8OKnW7CBqELBdvQKkKBAHa956kSVaCF5y', 'gerente', '15', '2025-11-07 19:43:29', '1', 'Cossa', '1999-12-12', 'feminino', NULL, NULL, NULL, NULL, NULL, '690e2fc1aa4eb_1762537409.png', 'gerente', 'ACC', '2025-11-07 19:43:58', '2025-11-07 19:43:29', '2025-11-07 20:04:27', 'bd9985fee903e2f97e0edf051618516e5dc17c3340e9fc9f08084d468ea1dfae', '0', 'Moçambique', 'Gaza', 'Chókwè', 'Chókwè Sede', '0', NULL, NULL, NULL, NULL, '', '', '', NULL, '2025-11-07 19:43:29', '2025-11-07 20:04:27', '', '');
INSERT INTO `usuarios` VALUES ('16', 'Ana Crestina Dombo', 'anadombo22@gmail.com', '$2y$10$tyGLQJCAjLC5LDF763C8puDdtwtpT2dZ59VYjPB9gCKVcy0HqyEC2', 'funcionario', NULL, '2025-11-07 22:11:22', '1', 'Dombo', '2013-02-23', 'feminino', NULL, NULL, NULL, NULL, NULL, '690e526acf4a6_1762546282.png', 'funcionario', 'ACD', '2025-11-07 22:11:51', '2025-11-07 22:11:22', '2025-11-07 22:11:51', '24a938e0a2421cb8adaef518c7f9d2fbcb9203d4e921cd2d274df05e96903840', '0', 'Moçambique', 'Maputo Cidade', 'KaMubukwana', 'Maxaquene', '0', NULL, NULL, NULL, NULL, '', '', '', NULL, '2025-11-07 22:11:22', '2025-11-07 22:11:51', '', '');
INSERT INTO `usuarios` VALUES ('17', 'Jose Cossa', 'josecossa@gmail.com', '$2y$10$fyFeM5VRo9whqrQJUTq1Kew3JDwmk46Xzc4lbcENoG9EAtZKF.E3K', 'funcionario', NULL, '2025-11-12 12:33:45', '1', 'Cossa', '2000-12-22', 'masculino', NULL, NULL, NULL, NULL, NULL, '6914628984c85_1762943625.png', 'funcionario', 'JC', '2025-11-14 05:55:28', '2025-11-12 12:33:45', '2025-11-14 05:55:28', '7fe7e1e4accaffa6ea9f36bad96aee3b6d6fc8fcbe8383317c29aa4b78881859', '0', 'Moçambique', 'Maputo Cidade', 'KaMubukwana', 'Maxaquene', '0', NULL, NULL, NULL, NULL, '', '', '', NULL, '2025-11-12 12:33:45', '2025-11-14 05:55:28', '', '');

-- Estrutura da tabela: venda_detalhes
DROP TABLE IF EXISTS `venda_detalhes`;
CREATE TABLE `venda_detalhes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `venda_id` int NOT NULL,
  `produto_id` int NOT NULL,
  `quantidade` decimal(10,2) NOT NULL,
  `preco_unitario` decimal(10,2) NOT NULL,
  `desconto` decimal(10,2) DEFAULT '0.00',
  `subtotal` decimal(10,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_venda_id` (`venda_id`),
  KEY `idx_produto_id` (`produto_id`),
  KEY `idx_venda_detalhes_venda` (`venda_id`),
  KEY `idx_venda_detalhes_produto` (`produto_id`),
  CONSTRAINT `venda_detalhes_ibfk_1` FOREIGN KEY (`venda_id`) REFERENCES `vendas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `venda_detalhes_ibfk_2` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Estrutura da tabela: vendas
DROP TABLE IF EXISTS `vendas`;
CREATE TABLE `vendas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int DEFAULT NULL,
  `data_venda` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `total` decimal(10,2) NOT NULL,
  `forma_pagamento` enum('dinheiro','cartao','transferencia') NOT NULL,
  `status` enum('pendente','completa','cancelada','processando','concluida') DEFAULT 'completa',
  `observacoes` text,
  `cliente_id` int DEFAULT NULL,
  `desconto` decimal(10,2) DEFAULT '0.00',
  `acrescimo` decimal(10,2) DEFAULT '0.00',
  `caixa_id` int DEFAULT NULL,
  `data_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `valor_total` decimal(10,2) DEFAULT '0.00',
  `valor_desconto` decimal(10,2) DEFAULT '0.00',
  `valor_final` decimal(10,2) DEFAULT '0.00',
  `quantidade_itens` int DEFAULT '0',
  `metodo_pagamento` enum('dinheiro','cartao_credito','cartao_debito','transferencia','boleto','pix','outro') NOT NULL,
  `dados_pagamento` json DEFAULT NULL,
  `endereco_entrega` json DEFAULT NULL,
  `taxa_entrega` decimal(10,2) DEFAULT '0.00',
  `status_pagamento` enum('pendente','pago','cancelado','estornado') DEFAULT 'pendente',
  `troco_para` decimal(10,2) DEFAULT '0.00',
  `troco` decimal(10,2) DEFAULT '0.00',
  `pedido_id` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `total_final` decimal(10,0) DEFAULT '0',
  `numero_venda` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `numero_venda` (`numero_venda`),
  KEY `idx_data_venda` (`data_venda`),
  KEY `idx_usuario` (`usuario_id`),
  KEY `caixa_id` (`caixa_id`),
  KEY `idx_vendas_cliente` (`cliente_id`),
  KEY `idx_vendas_caixa` (`caixa_id`),
  KEY `idx_vendas_usuario` (`usuario_id`),
  KEY `idx_vendas_data` (`data_venda`),
  KEY `idx_vendas_status` (`status`),
  KEY `pedido_id` (`pedido_id`),
  KEY `idx_cliente_id` (`cliente_id`),
  KEY `idx_usuario_id` (`usuario_id`),
  KEY `idx_status` (`status`),
  CONSTRAINT `fk_cliente_id` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_vendas_caixa` FOREIGN KEY (`caixa_id`) REFERENCES `caixa` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_vendas_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_vendas_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `vendas_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `vendas_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `vendas_ibfk_3` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `vendas_ibfk_4` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `vendas_ibfk_5` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos` (`id`),
  CONSTRAINT `vendas_ibfk_6` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `vendas_ibfk_7` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=93 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dados da tabela: vendas (38 registros)
INSERT INTO `vendas` VALUES ('7', NULL, '2025-07-30 02:26:25', '760.00', 'dinheiro', 'concluida', '', NULL, '0.00', '0.00', NULL, '2025-08-18 12:53:14', '0.00', '0.00', '0.00', '0', 'dinheiro', NULL, NULL, '0.00', 'pendente', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('8', NULL, '2025-07-30 02:26:55', '2700.00', 'dinheiro', 'concluida', '', NULL, '0.00', '0.00', NULL, '2025-08-18 12:53:14', '0.00', '0.00', '0.00', '0', 'dinheiro', NULL, NULL, '0.00', 'pendente', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('9', NULL, '2025-07-30 14:38:12', '900.00', 'dinheiro', 'concluida', '', NULL, '0.00', '0.00', NULL, '2025-08-18 12:53:14', '0.00', '0.00', '0.00', '0', 'dinheiro', NULL, NULL, '0.00', 'pendente', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('10', NULL, '2025-07-30 18:03:06', '900.00', 'dinheiro', 'concluida', '', NULL, '0.00', '0.00', NULL, '2025-08-18 12:53:14', '0.00', '0.00', '0.00', '0', 'dinheiro', NULL, NULL, '0.00', 'pendente', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('12', NULL, '2025-07-30 18:27:48', '190.00', 'dinheiro', 'concluida', '', '1', '0.00', '0.00', NULL, '2025-08-18 12:53:14', '0.00', '0.00', '0.00', '0', 'dinheiro', NULL, NULL, '0.00', 'pendente', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('13', NULL, '2025-07-30 18:28:05', '190.00', 'dinheiro', 'concluida', '', NULL, '0.00', '0.00', NULL, '2025-08-18 12:53:14', '0.00', '0.00', '0.00', '0', 'dinheiro', NULL, NULL, '0.00', 'pendente', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('14', NULL, '2025-07-30 18:31:10', '190.00', 'dinheiro', 'concluida', '', NULL, '0.00', '0.00', NULL, '2025-08-18 12:53:14', '0.00', '0.00', '0.00', '0', 'dinheiro', NULL, NULL, '0.00', 'pendente', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('15', NULL, '2025-07-30 18:31:36', '190.00', 'dinheiro', 'concluida', '', NULL, '0.00', '0.00', NULL, '2025-08-18 12:53:14', '0.00', '0.00', '0.00', '0', 'dinheiro', NULL, NULL, '0.00', 'pendente', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('16', NULL, '2025-07-30 19:25:50', '190.00', 'dinheiro', 'concluida', '', NULL, '0.00', '0.00', NULL, '2025-08-18 12:53:14', '0.00', '0.00', '0.00', '0', 'dinheiro', NULL, NULL, '0.00', 'pendente', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('17', '1', '2025-07-31 08:34:11', '750.00', 'dinheiro', 'concluida', '', NULL, '0.00', '0.00', NULL, '2025-08-18 12:53:14', '0.00', '0.00', '0.00', '0', 'dinheiro', NULL, NULL, '0.00', 'pendente', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('21', '1', '2025-08-01 11:04:02', '1690.00', 'dinheiro', 'concluida', '', '1', '0.00', '0.00', NULL, '2025-08-18 12:53:14', '0.00', '0.00', '0.00', '0', 'dinheiro', NULL, NULL, '0.00', 'pendente', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('22', '1', '2025-08-01 12:38:08', '380.00', 'dinheiro', 'concluida', '', '1', '0.00', '0.00', NULL, '2025-08-18 12:53:14', '0.00', '0.00', '0.00', '0', 'dinheiro', NULL, NULL, '0.00', 'pendente', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('23', '1', '2025-08-01 12:39:20', '750.00', 'dinheiro', 'concluida', '', NULL, '0.00', '0.00', NULL, '2025-08-18 12:53:14', '0.00', '0.00', '0.00', '0', 'dinheiro', NULL, NULL, '0.00', 'pendente', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('24', '1', '2025-08-01 12:40:23', '900.00', 'dinheiro', 'concluida', '', NULL, '0.00', '0.00', NULL, '2025-08-18 12:53:14', '0.00', '0.00', '0.00', '0', 'dinheiro', NULL, NULL, '0.00', 'pendente', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('25', '1', '2025-08-01 12:41:02', '750.00', 'dinheiro', 'concluida', '', NULL, '0.00', '0.00', NULL, '2025-08-18 12:53:14', '0.00', '0.00', '0.00', '0', 'dinheiro', NULL, NULL, '0.00', 'pendente', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('26', '1', '2025-08-01 12:45:22', '500.00', 'dinheiro', 'concluida', '', '1', '0.00', '0.00', NULL, '2025-08-18 12:53:14', '0.00', '0.00', '0.00', '0', 'dinheiro', NULL, NULL, '0.00', 'pendente', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('32', '1', '2025-08-01 13:03:52', '500.00', 'dinheiro', 'concluida', '', NULL, '0.00', '0.00', NULL, '2025-08-18 12:53:14', '0.00', '0.00', '0.00', '0', 'dinheiro', NULL, NULL, '0.00', 'pendente', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('33', '1', '2025-08-01 13:04:12', '750.00', 'dinheiro', 'concluida', '', NULL, '0.00', '0.00', NULL, '2025-08-18 12:53:14', '0.00', '0.00', '0.00', '0', 'dinheiro', NULL, NULL, '0.00', 'pendente', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('34', '1', '2025-08-01 13:04:36', '690.00', 'dinheiro', 'concluida', '', '1', '0.00', '0.00', NULL, '2025-08-18 12:53:14', '0.00', '0.00', '0.00', '0', 'dinheiro', NULL, NULL, '0.00', 'pendente', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('63', '1', '2025-08-05 16:05:35', '1400.00', 'dinheiro', 'concluida', '', NULL, '0.00', '0.00', NULL, '2025-08-18 12:53:14', '0.00', '0.00', '0.00', '0', 'dinheiro', NULL, NULL, '0.00', 'pendente', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('64', '1', '2025-08-05 16:12:32', '1400.00', 'dinheiro', 'concluida', '', NULL, '0.00', '0.00', NULL, '2025-08-18 12:53:14', '0.00', '0.00', '0.00', '0', 'dinheiro', NULL, NULL, '0.00', 'pendente', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('65', '1', '2025-08-05 16:14:37', '1400.00', 'dinheiro', 'concluida', '', NULL, '0.00', '0.00', NULL, '2025-08-18 12:53:14', '0.00', '0.00', '0.00', '0', 'dinheiro', NULL, NULL, '0.00', 'pendente', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('66', '1', '2025-08-05 16:14:52', '190.00', 'dinheiro', 'concluida', '', NULL, '0.00', '0.00', NULL, '2025-08-18 12:53:14', '0.00', '0.00', '0.00', '0', 'dinheiro', NULL, NULL, '0.00', 'pendente', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('67', '1', '2025-08-05 16:15:30', '190.00', 'dinheiro', 'concluida', '', NULL, '0.00', '0.00', NULL, '2025-08-18 12:53:14', '0.00', '0.00', '0.00', '0', 'dinheiro', NULL, NULL, '0.00', 'pendente', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('68', '1', '2025-08-05 16:16:21', '1650.00', 'dinheiro', 'concluida', '', '2', '0.00', '0.00', NULL, '2025-08-18 12:53:14', '0.00', '0.00', '0.00', '0', 'dinheiro', NULL, NULL, '0.00', 'pendente', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('69', '1', '2025-08-05 17:08:04', '900.00', 'dinheiro', 'concluida', '', NULL, '0.00', '0.00', NULL, '2025-08-18 12:53:14', '0.00', '0.00', '0.00', '0', 'dinheiro', NULL, NULL, '0.00', 'pendente', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('70', '1', '2025-08-17 06:01:35', '190.00', 'dinheiro', 'concluida', '', NULL, '0.00', '0.00', NULL, '2025-08-18 12:53:14', '0.00', '0.00', '0.00', '0', 'dinheiro', NULL, NULL, '0.00', 'pendente', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('73', '9', '2025-08-20 06:01:13', '50.00', 'dinheiro', 'concluida', '', NULL, '0.00', '0.00', NULL, '2025-08-20 06:01:13', '0.00', '0.00', '0.00', '1', 'dinheiro', NULL, NULL, '0.00', 'pendente', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('74', '9', '2025-08-20 06:03:49', '240.00', 'dinheiro', 'concluida', '', NULL, '0.00', '0.00', NULL, '2025-08-20 06:03:49', '0.00', '0.00', '0.00', '2', 'dinheiro', NULL, NULL, '0.00', 'pendente', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('75', '1', '2025-08-23 19:01:39', '190.00', 'dinheiro', 'concluida', '', NULL, '0.00', '0.00', NULL, '2025-08-23 19:01:39', '0.00', '0.00', '0.00', '1', 'dinheiro', NULL, NULL, '0.00', 'pendente', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('76', '1', '2025-08-25 18:19:19', '50.00', 'dinheiro', 'concluida', '', '1', '0.00', '0.00', '1', '2025-08-25 18:19:19', '50.00', '0.00', '50.00', '2', 'dinheiro', NULL, NULL, '0.00', 'pendente', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('77', '9', '2025-08-26 05:18:38', '50.00', 'dinheiro', 'concluida', '', NULL, '0.00', '0.00', NULL, '2025-08-26 05:18:38', '0.00', '0.00', '0.00', '1', 'dinheiro', NULL, NULL, '0.00', 'pendente', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('78', '9', '2025-08-26 16:44:56', '1800.00', 'dinheiro', 'concluida', '', NULL, '0.00', '0.00', NULL, '2025-08-26 16:44:56', '0.00', '0.00', '0.00', '1', 'dinheiro', NULL, NULL, '0.00', 'pendente', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('79', '1', '2025-11-07 18:28:17', '190.00', 'dinheiro', 'concluida', NULL, NULL, '0.00', '0.00', '1', '2025-11-07 18:28:17', '0.00', '0.00', '0.00', '1', 'dinheiro', NULL, NULL, '0.00', 'pago', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('80', '1', '2025-11-07 18:33:43', '190.00', 'dinheiro', 'concluida', NULL, NULL, '0.00', '0.00', '1', '2025-11-07 18:33:43', '0.00', '0.00', '0.00', '1', 'dinheiro', NULL, NULL, '0.00', 'pago', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('81', '1', '2025-11-07 18:48:47', '900.00', 'dinheiro', 'concluida', NULL, NULL, '0.00', '0.00', '1', '2025-11-07 18:48:47', '0.00', '0.00', '0.00', '1', 'dinheiro', NULL, NULL, '0.00', 'pago', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('82', '1', '2025-11-07 18:49:30', '50.00', 'dinheiro', 'concluida', NULL, NULL, '0.00', '0.00', '1', '2025-11-07 18:49:30', '0.00', '0.00', '0.00', '1', 'dinheiro', NULL, NULL, '0.00', 'pago', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);
INSERT INTO `vendas` VALUES ('83', '1', '2025-11-07 19:23:48', '190.00', 'dinheiro', 'concluida', '', NULL, '0.00', '0.00', NULL, '2025-11-07 19:23:48', '0.00', '0.00', '0.00', '1', 'dinheiro', NULL, NULL, '0.00', 'pendente', '0.00', '0.00', NULL, '2025-11-11 17:19:42', NULL, '0', NULL);

-- Estrutura da tabela: vendas_pendentes
DROP TABLE IF EXISTS `vendas_pendentes`;
CREATE TABLE `vendas_pendentes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `sessao_id` varchar(100) NOT NULL,
  `usuario_id` int NOT NULL,
  `cliente_id` int DEFAULT NULL,
  `mesa_id` int DEFAULT NULL,
  `caixa_id` int DEFAULT NULL,
  `total` decimal(10,2) DEFAULT '0.00',
  `desconto` decimal(10,2) DEFAULT '0.00',
  `acrescimo` decimal(10,2) DEFAULT '0.00',
  `total_final` decimal(10,2) DEFAULT '0.00',
  `status` enum('pendente','processando','finalizada','cancelada') DEFAULT 'pendente',
  `observacoes` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sessao` (`sessao_id`),
  KEY `idx_status` (`status`),
  KEY `usuario_id` (`usuario_id`),
  KEY `cliente_id` (`cliente_id`),
  KEY `mesa_id` (`mesa_id`),
  KEY `caixa_id` (`caixa_id`),
  CONSTRAINT `vendas_pendentes_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `vendas_pendentes_ibfk_2` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
  CONSTRAINT `vendas_pendentes_ibfk_3` FOREIGN KEY (`mesa_id`) REFERENCES `mesas` (`id`),
  CONSTRAINT `vendas_pendentes_ibfk_4` FOREIGN KEY (`caixa_id`) REFERENCES `caixas` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: vendas_temp
DROP TABLE IF EXISTS `vendas_temp`;
CREATE TABLE `vendas_temp` (
  `id` int NOT NULL AUTO_INCREMENT,
  `sessao_id` varchar(100) NOT NULL,
  `produto_id` int NOT NULL,
  `produto_nome` varchar(255) NOT NULL,
  `preco_unitario` decimal(10,2) NOT NULL,
  `quantidade` int NOT NULL DEFAULT '1',
  `subtotal` decimal(10,2) NOT NULL,
  `mesa_id` int DEFAULT NULL,
  `cliente_id` int DEFAULT NULL,
  `usuario_id` int NOT NULL,
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `acrescimo` decimal(10,2) DEFAULT '0.00',
  `desconto` decimal(10,2) DEFAULT '0.00',
  `observacoes` text,
  `caixa_id` int DEFAULT NULL,
  `total` decimal(10,2) DEFAULT '0.00',
  `mesa_numero` int DEFAULT NULL,
  `vendedor_nome` varchar(255) DEFAULT NULL,
  `cliente_nome` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sessao` (`sessao_id`),
  KEY `idx_usuario` (`usuario_id`),
  KEY `produto_id` (`produto_id`),
  KEY `mesa_id` (`mesa_id`),
  KEY `cliente_id` (`cliente_id`),
  KEY `caixa_id` (`caixa_id`),
  KEY `idx_vendas_temp_sessao` (`sessao_id`),
  CONSTRAINT `vendas_temp_ibfk_1` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `vendas_temp_ibfk_2` FOREIGN KEY (`mesa_id`) REFERENCES `mesas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `vendas_temp_ibfk_3` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `vendas_temp_ibfk_4` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `vendas_temp_ibfk_5` FOREIGN KEY (`caixa_id`) REFERENCES `caixas` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: vendas_unificadas
DROP TABLE IF EXISTS `vendas_unificadas`;
CREATE TABLE `vendas_unificadas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `numero_venda` varchar(50) DEFAULT NULL,
  `pedido_id` int DEFAULT NULL,
  `usuario_id` int NOT NULL,
  `caixa_id` int DEFAULT NULL,
  `cliente_id` int DEFAULT NULL,
  `cliente_nome` varchar(255) DEFAULT NULL,
  `total` decimal(10,2) NOT NULL,
  `desconto` decimal(10,2) DEFAULT '0.00',
  `acrescimo` decimal(10,2) DEFAULT '0.00',
  `total_final` decimal(10,2) NOT NULL,
  `metodo_pagamento` enum('dinheiro','cartao_credito','cartao_debito','pix','transferencia') DEFAULT NULL,
  `status` enum('pendente','processando','concluida','cancelada') DEFAULT NULL,
  `status_pagamento` enum('pendente','pago','cancelado','estornado') DEFAULT NULL,
  `troco_para` decimal(10,2) DEFAULT '0.00',
  `troco` decimal(10,2) DEFAULT '0.00',
  `observacoes` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `numero_venda` (`numero_venda`),
  KEY `idx_pedido` (`pedido_id`),
  KEY `idx_usuario` (`usuario_id`),
  KEY `idx_caixa` (`caixa_id`),
  KEY `idx_data` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Estrutura da tabela: view_dashboard
DROP TABLE IF EXISTS `view_dashboard`;
;

-- Dados da tabela: view_dashboard (1 registros)
INSERT INTO `view_dashboard` VALUES ('7', '0', '0.00', '2', '0', '0', '1520.00', '4');

-- Estrutura da tabela: view_estoque_baixo
DROP TABLE IF EXISTS `view_estoque_baixo`;
;

-- Estrutura da tabela: view_produtos_mais_vendidos
DROP TABLE IF EXISTS `view_produtos_mais_vendidos`;
;

-- Dados da tabela: view_produtos_mais_vendidos (5 registros)
INSERT INTO `view_produtos_mais_vendidos` VALUES ('2', 'Água Vumba', '', '21', '2660.00', '-910.00');
INSERT INTO `view_produtos_mais_vendidos` VALUES ('1', 'Arroz', NULL, '14', '10800.00', '-540.00');
INSERT INTO `view_produtos_mais_vendidos` VALUES ('3', 'Massa Esparguete', '0', '7', '3000.00', '-1200.00');
INSERT INTO `view_produtos_mais_vendidos` VALUES ('4', '2M', 'CERV', '6', '3000.00', '300.00');
INSERT INTO `view_produtos_mais_vendidos` VALUES ('5', 'Txillar', NULL, '5', '200.00', '-25.00');

-- Estrutura da tabela: view_vendas_diarias
DROP TABLE IF EXISTS `view_vendas_diarias`;
;

-- Dados da tabela: view_vendas_diarias (10 registros)
INSERT INTO `view_vendas_diarias` VALUES ('2025-07-30', '9', '0', '0.0000', '0');
INSERT INTO `view_vendas_diarias` VALUES ('2025-07-31', '1', '0', '0.0000', '1');
INSERT INTO `view_vendas_diarias` VALUES ('2025-08-01', '9', '0', '0.0000', '1');
INSERT INTO `view_vendas_diarias` VALUES ('2025-08-05', '7', '0', '0.0000', '1');
INSERT INTO `view_vendas_diarias` VALUES ('2025-08-17', '1', '0', '0.0000', '1');
INSERT INTO `view_vendas_diarias` VALUES ('2025-08-20', '2', '0', '0.0000', '1');
INSERT INTO `view_vendas_diarias` VALUES ('2025-08-23', '1', '0', '0.0000', '1');
INSERT INTO `view_vendas_diarias` VALUES ('2025-08-25', '1', '0', '0.0000', '1');
INSERT INTO `view_vendas_diarias` VALUES ('2025-08-26', '2', '0', '0.0000', '1');
INSERT INTO `view_vendas_diarias` VALUES ('2025-11-07', '5', '0', '0.0000', '1');

-- Estrutura da tabela: vw_analise_estoque
DROP TABLE IF EXISTS `vw_analise_estoque`;
;

-- Dados da tabela: vw_analise_estoque (7 registros)
INSERT INTO `vw_analise_estoque` VALUES ('1', 'Arroz', NULL, '0', '5.00', NULL, '0.00', '900.00', 'Alimento', NULL, '0.00', '0.00', 'esgotado', '1.0000', '0.0000');
INSERT INTO `vw_analise_estoque` VALUES ('3', 'Massa Esparguete', '0', '0', '10.00', NULL, '0.00', '750.00', 'Alimento', NULL, '0.00', '0.00', 'esgotado', '0.0000', '999.0000');
INSERT INTO `vw_analise_estoque` VALUES ('4', '2M', 'CERV', '0', '10.00', NULL, '0.00', '500.00', 'Bebida', NULL, '0.00', '0.00', 'esgotado', '0.0000', '999.0000');
INSERT INTO `vw_analise_estoque` VALUES ('5', 'Txillar', NULL, '0', '5.00', NULL, '0.00', '50.00', 'Bebida', NULL, '0.00', '0.00', 'esgotado', '1.0000', '0.0000');
INSERT INTO `vw_analise_estoque` VALUES ('6', 'Lasanha', '789040848885', '0', '5.00', NULL, NULL, '380.00', 'Alimento', NULL, NULL, '0.00', 'esgotado', '0.0000', '999.0000');
INSERT INTO `vw_analise_estoque` VALUES ('8', 'Lasanha', '789216754631', '0', '5.00', NULL, NULL, '380.00', 'Alimento', NULL, NULL, '0.00', 'esgotado', '0.0000', '999.0000');
INSERT INTO `vw_analise_estoque` VALUES ('10', 'Costela de Frango ', '789375744422', '0', '4.00', NULL, NULL, '150.00', 'Alimento', NULL, NULL, '0.00', 'esgotado', '0.0000', '999.0000');

-- Estrutura da tabela: vw_produtos_estoque_baixo
DROP TABLE IF EXISTS `vw_produtos_estoque_baixo`;
;

-- Dados da tabela: vw_produtos_estoque_baixo (7 registros)
INSERT INTO `vw_produtos_estoque_baixo` VALUES ('1', 'Arroz', '1', '25kg', 'unidade', '1', '28.00', '0', '810.00', '900.00', 'A1', '', '2025-07-26 14:36:41', '2025-11-07 19:38:08', '1', NULL, 'un', '5.00', '0.00', NULL, NULL, '2025-07-30 17:24:35', NULL, NULL, NULL, '0', '1', NULL, '0', '0x0x0', 'Alimento', '#1a73e8', '0.0000');
INSERT INTO `vw_produtos_estoque_baixo` VALUES ('3', 'Massa Esparguete', '1', 'Caixa', 'unidade', '1', '25.00', '0', '600.00', '750.00', NULL, NULL, '2025-07-31 08:31:51', '2025-11-07 19:38:08', '1', '0', 'cx', '10.00', '0.00', '25.00', '0', '2025-07-31 08:31:51', NULL, '2028-10-25', NULL, '0', '1', NULL, '0', '0x0x0', 'Alimento', '#1a73e8', '0.0000');
INSERT INTO `vw_produtos_estoque_baixo` VALUES ('4', '2M', '2', '500ml', 'unidade', '1', '24.00', '0', '450.00', '500.00', NULL, NULL, '2025-08-01 12:43:11', '2025-11-07 19:38:08', '1', 'CERV', 'cx', '10.00', '0.00', '0.00', NULL, '2025-08-01 12:43:11', 'Super Fresca', NULL, 'prod_6896d65789a67.png', '0', '1', NULL, '0', '0x0x0', 'Bebida', '#1a73e8', '0.0000');
INSERT INTO `vw_produtos_estoque_baixo` VALUES ('5', 'Txillar', '2', '500ml', 'unidade', '1', '43.00', '0', '45.00', '50.00', 'CERV-Tx01', '', '2025-08-20 05:52:31', '2025-11-07 19:38:08', '1', NULL, 'un', '5.00', '0.00', NULL, NULL, '2025-08-20 05:52:31', NULL, NULL, NULL, '0', '1', NULL, '0', '0x0x0', 'Bebida', '#1a73e8', '0.0000');
INSERT INTO `vw_produtos_estoque_baixo` VALUES ('6', 'Lasanha', '1', 'Super Saboroso', NULL, NULL, '12.00', '0', NULL, '380.00', NULL, NULL, '2025-11-10 17:56:33', '2025-11-10 17:56:33', '1', '789040848885', 'un', '5.00', NULL, NULL, NULL, '2025-11-10 17:56:33', NULL, '2025-11-12', 'uploads/produtos/69120b31ddc42.png', '0', NULL, NULL, '1', '2x4x2', 'Alimento', '#1a73e8', '0.0000');
INSERT INTO `vw_produtos_estoque_baixo` VALUES ('8', 'Lasanha', '1', 'Super Saboroso', NULL, NULL, '6.00', '0', NULL, '380.00', NULL, NULL, '2025-11-10 18:00:33', '2025-11-10 18:12:05', '1', '789216754631', 'un', '5.00', NULL, NULL, NULL, '2025-11-10 18:00:33', NULL, '2025-11-12', 'uploads/produtos/69120c21335d1.png', '0', NULL, NULL, '1', '2x4x2', 'Alimento', '#1a73e8', '0.0000');
INSERT INTO `vw_produtos_estoque_baixo` VALUES ('10', 'Costela de Frango ', '1', 'Acompanhado com Batatas Fritas', NULL, NULL, '8.00', '0', NULL, '150.00', NULL, NULL, '2025-11-10 18:11:00', '2025-11-10 18:11:00', '1', '789375744422', 'un', '4.00', NULL, NULL, NULL, '2025-11-10 18:11:00', NULL, '2025-11-12', 'uploads/produtos/69120e947846b.png', '0', NULL, NULL, '0', '1x2x2', 'Alimento', '#1a73e8', '0.0000');

-- Estrutura da tabela: vw_relatorio_reposicao
DROP TABLE IF EXISTS `vw_relatorio_reposicao`;
;

