USE `mercearia-xhalungainc`;
alter table configuracoes add column  logo_path VARCHAR(255); 

-- Criar banco de dados
CREATE DATABASE IF NOT EXISTS `mercearia_xhalungainc` 
DEFAULT CHARACTER SET utf8mb4 
DEFAULT COLLATE utf8mb4_unicode_ci;

USE `mercearia_xhalungainc`;

-- Tabela de configurações da mercearia
alter TABLE  `configuracoes` add(
    `email_contato` VARCHAR(100),
    `horario_funcionamento` TEXT,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de configurações do sistema
CREATE TABLE IF NOT EXISTS `configuracoes_sistema` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `chave` VARCHAR(50) NOT NULL UNIQUE,
    `valor` TEXT,
    `descricao` TEXT,
    `tipo` ENUM('string', 'boolean', 'integer', 'json') DEFAULT 'string',
    `categoria` VARCHAR(50) DEFAULT 'geral',
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de categorias
alter table  `categorias` add (
    `icone` VARCHAR(50),
    `ordem` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Tabela de produtos
alter TABLE  `produtos` add (
    `preco_original` DECIMAL(10,2),
    `destaque` TINYINT(1) DEFAULT 0
);


-- Tabela de vendas
CREATE TABLE IF NOT EXISTS `vendas` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `codigo_venda` VARCHAR(20) UNIQUE,
    `cliente_id` INT,
    `usuario_id` INT,
    `subtotal` DECIMAL(10,2) DEFAULT 0.00,
    `desconto` DECIMAL(10,2) DEFAULT 0.00,
    `total` DECIMAL(10,2) DEFAULT 0.00,
    `forma_pagamento` ENUM('dinheiro', 'cartao_credito', 'cartao_debito', 'transferencia', 'pix', 'multicaixa') DEFAULT 'dinheiro',
    `status` ENUM('pendente', 'processando', 'concluida', 'cancelada') DEFAULT 'pendente',
    `observacoes` TEXT,
    `data_venda` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `data_pagamento` TIMESTAMP NULL,
    `data_atualizacao` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`cliente_id`) REFERENCES `clientes`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE SET NULL
);

-- Tabela de itens da venda
CREATE TABLE IF NOT EXISTS `venda_itens` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `venda_id` INT NOT NULL,
    `produto_id` INT NOT NULL,
    `quantidade` INT NOT NULL DEFAULT 1,
    `preco_unitario` DECIMAL(10,2) NOT NULL,
    `desconto` DECIMAL(10,2) DEFAULT 0.00,
    `subtotal` DECIMAL(10,2) GENERATED ALWAYS AS (`quantidade` * `preco_unitario` - `desconto`) STORED,
    FOREIGN KEY (`venda_id`) REFERENCES `vendas`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`produto_id`) REFERENCES `produtos`(`id`) ON DELETE RESTRICT
);

-- Tabela de carrinho de compras
CREATE TABLE IF NOT EXISTS `carrinho` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `sessao_id` VARCHAR(100) NOT NULL,
    `usuario_id` INT NULL,
    `produto_id` INT NOT NULL,
    `quantidade` INT NOT NULL DEFAULT 1,
    `adicionado_em` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_sessao` (`sessao_id`),
    INDEX `idx_usuario` (`usuario_id`),
    FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`produto_id`) REFERENCES `produtos`(`id`) ON DELETE CASCADE
);

-- Tabela de fornecedores
CREATE TABLE IF NOT EXISTS `fornecedores` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nome` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100),
    `telefone` VARCHAR(20),
    `endereco` TEXT,
    `cpf_cnpj` VARCHAR(20),
    `ativo` TINYINT(1) DEFAULT 1,
    `observacoes` TEXT,
    `data_cadastro` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `data_atualizacao` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Tabela de compras/entradas
alter TABLE  `compras` add (
    `codigo_compra` VARCHAR(20) UNIQUE,
    `total` DECIMAL(10,2) DEFAULT 0.00,
    `data_compra` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `data_recebimento` TIMESTAMP NULL
);

-- Tabelas de segurança (já definidas nas funções)

-- Tabela de atividades do usuário
CREATE TABLE IF NOT EXISTS `user_activities` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `usuario_id` INT NOT NULL,
    `activity_type` VARCHAR(50) NOT NULL,
    `description` TEXT,
    `activity_time` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `ip_address` VARCHAR(45),
    `user_agent` TEXT,
    INDEX `idx_user_time` (`usuario_id`, `activity_time`),
    INDEX `idx_type_time` (`activity_type`, `activity_time`),
    FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de códigos 2FA
CREATE TABLE IF NOT EXISTS `twofa_codes` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `usuario_id` INT NOT NULL,
    `code` VARCHAR(10) NOT NULL,
    `expires_at` TIMESTAMP NOT NULL,
    `used` TINYINT(1) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_user_code` (`usuario_id`, `code`),
    INDEX `idx_expires` (`expires_at`),
    INDEX `idx_used` (`used`),
    FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de tokens "Lembrar-me"
CREATE TABLE IF NOT EXISTS `remember_me_tokens` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `usuario_id` INT NOT NULL,
    `token` VARCHAR(64) NOT NULL UNIQUE,
    `expires_at` TIMESTAMP NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `last_used` TIMESTAMP NULL,
    `user_agent` TEXT,
    INDEX `idx_token` (`token`),
    INDEX `idx_expires` (`expires_at`),
    INDEX `idx_user` (`usuario_id`),
    FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de redefinição de senha
CREATE TABLE IF NOT EXISTS `password_resets` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(100) NOT NULL,
    `token` VARCHAR(64) NOT NULL UNIQUE,
    `expires_at` TIMESTAMP NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `used` TINYINT(1) DEFAULT 0,
    INDEX `idx_email` (`email`),
    INDEX `idx_token` (`token`),
    INDEX `idx_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de logs do sistema
CREATE TABLE IF NOT EXISTS `system_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `level` ENUM('INFO', 'WARNING', 'ERROR', 'CRITICAL') DEFAULT 'INFO',
    `message` TEXT NOT NULL,
    `context` JSON,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `ip_address` VARCHAR(45),
    `user_id` INT NULL,
    INDEX `idx_level` (`level`),
    INDEX `idx_created` (`created_at`),
    INDEX `idx_user` (`user_id`),
    FOREIGN KEY (`user_id`) REFERENCES `usuarios`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Inserir dados iniciais

-- Inserir configurações padrão
INSERT INTO `configuracoes` (`nome_mercearia`, `telefone`, `endereco`, `moeda`, `cor_primaria`, `cor_secundaria`) 
VALUES 
('Mercearia Excelência', '+258 84 886 0487', 'Maputo, Mozambique', 'MZN', '#1e88e5', '#0d47a1')
ON DUPLICATE KEY UPDATE `updated_at` = CURRENT_TIMESTAMP;

-- Inserir configurações do sistema
INSERT INTO `configuracoes_sistema` (`chave`, `valor`, `descricao`, `tipo`, `categoria`) 
VALUES 
('modo_manutencao', '0', 'Ativa/Desativa modo de manutenção', 'boolean', 'sistema'),
('manutencao_mensagem', 'Sistema em manutenção. Volte em breve.', 'Mensagem exibida no modo manutenção', 'string', 'sistema'),
('max_login_attempts', '5', 'Máximo de tentativas de login', 'integer', 'seguranca'),
('lockout_time', '900', 'Tempo de bloqueio em segundos', 'integer', 'seguranca'),
('session_timeout', '3600', 'Timeout da sessão em segundos', 'integer', 'seguranca'),
('ativar_2fa', '0', 'Ativar autenticação de dois fatores', 'boolean', 'seguranca')
ON DUPLICATE KEY UPDATE `updated_at` = CURRENT_TIMESTAMP;

-- Inserir categorias padrão
INSERT INTO `categorias` (`nome`, `descricao`, `icone`, `cor`, `ordem`) 
VALUES 
('Hortifruti', 'Frutas, verduras e legumes frescos', 'leaf', '#4CAF50', 1),
('Padaria', 'Pães, bolos e massas frescas', 'bread-slice', '#FF9800', 2),
('Laticínios', 'Leite, queijos e derivados', 'cheese', '#FFC107', 3),
('Carnes', 'Carnes bovinas, suínas e aves', 'drumstick-bite', '#F44336', 4),
('Bebidas', 'Refrigerantes, sucos e água', 'wine-bottle', '#2196F3', 5),
('Limpeza', 'Produtos de limpeza e higiene', 'broom', '#9C27B0', 6),
('Mercearia', 'Grãos, enlatados e conservas', 'shopping-basket', '#795548', 7),
('Congelados', 'Produtos congelados', 'snowflake', '#00BCD4', 8),
('Higiene', 'Produtos de higiene pessoal', 'soap', '#3F51B5', 9),
('Pet', 'Produtos para animais de estimação', 'paw', '#673AB7', 10)
ON DUPLICATE KEY UPDATE `updated_at` = CURRENT_TIMESTAMP;

-- Inserir usuário admin padrão (senha: admin123)
INSERT INTO `usuarios` (`nome`, `email`, `senha`, `nivel_acesso`, `ativo`) 
VALUES 
('Administrador', 'admin@mercearia.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1)
ON DUPLICATE KEY UPDATE `data_atualizacao` = CURRENT_TIMESTAMP;

-- Inserir alguns produtos de exemplo
INSERT INTO `produtos` (`nome`, `descricao`, `categoria_id`, `preco_venda`, `quantidade_estoque`, `estoque_minimo`, `unidade_medida`, `ativo`, `destaque`) 
VALUES 
('Arroz Integral 1kg', 'Arroz integral de alta qualidade', 7, 45.90, 100, 20, 'kg', 1, 1),
('Feijão Preto 1kg', 'Feijão preto selecionado', 7, 39.90, 80, 15, 'kg', 1, 1),
('Leite Integral 1L', 'Leite integral longa vida', 3, 32.90, 150, 30, 'un', 1, 1),
('Pão Francês', 'Pão francês fresco', 2, 5.00, 200, 50, 'un', 1, 0),
('Sabão em Pó 1kg', 'Sabão em pó para roupas', 6, 29.90, 60, 10, 'un', 1, 0),
('Refrigerante Cola 2L', 'Refrigerante de cola', 5, 45.90, 120, 25, 'un', 1, 1)
ON DUPLICATE KEY UPDATE `data_atualizacao` = CURRENT_TIMESTAMP;

-- Inserir cliente exemplo
INSERT INTO `clientes` (`nome`, `email`, `telefone`, `endereco`, `cpf_cnpj`, `tipo`) 
VALUES 
('Cliente Exemplo', 'cliente@exemplo.com', '+258 84 123 4567', 'Maputo, Av. 24 de Julho', '12345678901', 'fisica')
ON DUPLICATE KEY UPDATE `data_atualizacao` = CURRENT_TIMESTAMP;

-- Criar triggers para atualização automática

-- Trigger para atualizar preço original se não definido
DELIMITER $$
CREATE TRIGGER `set_preco_original` 
BEFORE INSERT ON `produtos` 
FOR EACH ROW 
BEGIN
    IF NEW.preco_original IS NULL THEN
        SET NEW.preco_original = NEW.preco_venda;
    END IF;
END$$
DELIMITER ;

-- Trigger para atualizar total da venda
DELIMITER $$
CREATE TRIGGER `update_venda_total` 
AFTER INSERT ON `venda_itens` 
FOR EACH ROW 
BEGIN
    UPDATE `vendas` v
    SET v.subtotal = (
        SELECT COALESCE(SUM(subtotal), 0) 
        FROM `venda_itens` 
        WHERE venda_id = NEW.venda_id
    ),
    v.total = (
        SELECT COALESCE(SUM(subtotal), 0) - COALESCE(MAX(v2.desconto), 0)
        FROM `venda_itens` vi
        JOIN `vendas` v2 ON vi.venda_id = v2.id
        WHERE vi.venda_id = NEW.venda_id
    )
    WHERE v.id = NEW.venda_id;
END$$
DELIMITER ;

-- Trigger para atualizar estoque após venda
DELIMITER $$
CREATE TRIGGER `update_estoque_venda` 
AFTER INSERT ON `venda_itens` 
FOR EACH ROW 
BEGIN
    UPDATE `produtos` 
    SET quantidade_estoque = quantidade_estoque - NEW.quantidade
    WHERE id = NEW.produto_id;
END$$
DELIMITER ;

-- Trigger para atualizar estoque após cancelamento de venda
DELIMITER $$
CREATE TRIGGER `restore_estoque_cancelamento` 
AFTER UPDATE ON `vendas` 
FOR EACH ROW 
BEGIN
    IF OLD.status != 'cancelada' AND NEW.status = 'cancelada' THEN
        UPDATE produtos p
        JOIN venda_itens vi ON p.id = vi.produto_id
        SET p.quantidade_estoque = p.quantidade_estoque + vi.quantidade
        WHERE vi.venda_id = NEW.id;
    END IF;
END$$
DELIMITER ;

-- Criar views úteis

-- View para produtos com estoque baixo
CREATE OR REPLACE VIEW `view_estoque_baixo` AS
SELECT 
    p.id,
    p.nome,
    c.nome as categoria,
    p.quantidade_estoque,
    p.estoque_minimo,
    p.preco_venda,
    CASE 
        WHEN p.quantidade_estoque = 0 THEN 'ESGOTADO'
        WHEN p.quantidade_estoque <= p.estoque_minimo THEN 'BAIXO'
        ELSE 'NORMAL'
    END as status_estoque
FROM produtos p
JOIN categorias c ON p.categoria_id = c.id
WHERE p.ativo = 1 AND p.quantidade_estoque <= p.estoque_minimo
ORDER BY p.quantidade_estoque ASC;

-- View para vendas do dia
CREATE OR REPLACE VIEW `view_vendas_hoje` AS
SELECT 
    DATE(v.data_venda) as data,
    COUNT(*) as total_vendas,
    SUM(v.total) as valor_total,
    AVG(v.total) as ticket_medio
FROM vendas v
WHERE DATE(v.data_venda) = CURDATE() 
    AND v.status = 'concluida'
GROUP BY DATE(v.data_venda);

-- View para produtos mais vendidos
CREATE OR REPLACE VIEW `view_produtos_mais_vendidos` AS
SELECT 
    p.id,
    p.nome,
    c.nome as categoria,
    SUM(vi.quantidade) as quantidade_vendida,
    SUM(vi.subtotal) as valor_total_vendido
FROM produtos p
JOIN categorias c ON p.categoria_id = c.id
JOIN venda_itens vi ON p.id = vi.produto_id
JOIN vendas v ON vi.venda_id = v.id
WHERE v.status = 'concluida'
    AND v.data_venda >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
GROUP BY p.id, p.nome, c.nome
ORDER BY quantidade_vendida DESC
LIMIT 20;

-- Criar índices adicionais para performance
CREATE INDEX `idx_produtos_categoria` ON `produtos`(`categoria_id`, `ativo`, `destaque`);
CREATE INDEX `idx_vendas_data_status` ON `vendas`(`data_venda`, `status`);
CREATE INDEX `idx_usuarios_email` ON `usuarios`(`email`, `ativo`);
CREATE INDEX `idx_clientes_nome` ON `clientes`(`nome`, `ativo`);