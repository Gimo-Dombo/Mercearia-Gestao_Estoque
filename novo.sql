-- Criar o banco de dados
CREATE DATABASE IF NOT EXISTS `mercearia-xhalungaInc`;
USE `mercearia-xhalungaInc`;

-- Tabela de usuários (ATUALIZADA)
CREATE TABLE IF NOT EXISTS `usuarios` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nome` VARCHAR(100) NOT NULL,
    `apelido` VARCHAR(50),
    `email` VARCHAR(100) UNIQUE NOT NULL,
    `username` VARCHAR(50) UNIQUE,
    `senha` VARCHAR(255) NOT NULL,
    `nivel_acesso` ENUM('admin', 'gerente', 'funcionario', 'supervisor', 'vendedor', 'auxiliar', 'cliente') DEFAULT 'funcionario',
    `cargo` VARCHAR(50),
    `data_nascimento` DATE,
    `sexo` ENUM('masculino', 'feminino', 'outro'),
    `foto_perfil` VARCHAR(255),
    `ativo` BOOLEAN DEFAULT 1,
    `usa_2fa` BOOLEAN DEFAULT 0,
    `login_count` INT DEFAULT 0,
    `ultimo_login` DATETIME,
    `data_cadastro` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `data_atualizacao` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Tabela de categorias
CREATE TABLE IF NOT EXISTS `categorias` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nome` VARCHAR(100) NOT NULL,
    `descricao` TEXT,
    `cor` VARCHAR(7) DEFAULT '#1a73e8',
    `ativo` BOOLEAN DEFAULT 1,
    `data_cadastro` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de fornecedores
CREATE TABLE IF NOT EXISTS `fornecedores` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nome` VARCHAR(255) NOT NULL,
    `tipo` ENUM('fisica', 'juridica') DEFAULT 'juridica',
    `cpf_cnpj` VARCHAR(20),
    `email` VARCHAR(100),
    `telefone` VARCHAR(20),
    `celular` VARCHAR(20),
    `cep` VARCHAR(10),
    `logradouro` VARCHAR(255),
    `numero` VARCHAR(10),
    `complemento` VARCHAR(100),
    `bairro` VARCHAR(100),
    `cidade` VARCHAR(100),
    `estado` VARCHAR(2),
    `nome_contato` VARCHAR(100),
    `cargo_contato` VARCHAR(100),
    `categoria` VARCHAR(100),
    `ramo_atuacao` VARCHAR(100),
    `site` VARCHAR(255),
    `prazo_entrega` INT DEFAULT 7,
    `condicoes_pagamento` VARCHAR(100),
    `limite_credito` DECIMAL(10,2) DEFAULT 0.00,
    `data_vencimento_contrato` DATE,
    `observacoes` TEXT,
    `ativo` BOOLEAN DEFAULT 1,
    `fornecedor_preferencial` BOOLEAN DEFAULT 0,
    `usuario_cadastro` INT,
    `data_cadastro` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`usuario_cadastro`) REFERENCES `usuarios`(`id`)
);

-- Tabela de produtos (ATUALIZADA - campos corrigidos)
CREATE TABLE IF NOT EXISTS `produtos` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nome` VARCHAR(255) NOT NULL,
    `codigo_barras` VARCHAR(13),
    `descricao` TEXT,
    `categoria_id` INT,
    `fornecedor_id` INT,
    `preco_custo` DECIMAL(10,2) NOT NULL,
    `preco_venda` DECIMAL(10,2) NOT NULL,
    `margem_lucro` DECIMAL(5,2),
    `lucro_unitario` DECIMAL(10,2),
    `quantidade_estoque` DECIMAL(10,3) DEFAULT 0, -- Nome corrigido
    `estoque_minimo` DECIMAL(10,3) DEFAULT 0,
    `ncm` VARCHAR(8),
    `cest` VARCHAR(7),
    `origem` ENUM('0', '1', '2') DEFAULT '0',
    `imagem` VARCHAR(255),
    `unidade_medida` ENUM('un', 'kg', 'g', 'l', 'ml', 'cx', 'pct') DEFAULT 'un',
    `peso` DECIMAL(8,3),
    `dimensoes` VARCHAR(50),
    `data_validade` DATE,
    `ativo` BOOLEAN DEFAULT 1,
    `controla_estoque` BOOLEAN DEFAULT 1,
    `vendas_count` INT DEFAULT 0,
    `usuario_cadastro` INT,
    `data_cadastro` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `data_atualizacao` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`categoria_id`) REFERENCES `categorias`(`id`),
    FOREIGN KEY (`fornecedor_id`) REFERENCES `fornecedores`(`id`),
    FOREIGN KEY (`usuario_cadastro`) REFERENCES `usuarios`(`id`)
);

-- Tabela de clientes (ATUALIZADA)
CREATE TABLE IF NOT EXISTS `clientes` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nome` VARCHAR(255) NOT NULL,
    `tipo` ENUM('fisica', 'juridica') DEFAULT 'fisica',
    `cpf_cnpj` VARCHAR(20),
    `email` VARCHAR(100),
    `telefone` VARCHAR(20),
    `celular` VARCHAR(20),
    `cep` VARCHAR(10),
    `logradouro` VARCHAR(255),
    `numero` VARCHAR(10),
    `complemento` VARCHAR(100),
    `bairro` VARCHAR(100),
    `cidade` VARCHAR(100),
    `provincia` VARCHAR(100),
    `data_nascimento` DATE,
    `sexo` ENUM('M', 'F', 'O'),
    `estado_civil` ENUM('solteiro', 'casado', 'divorciado', 'viuvo', 'uniao_estavel'),
    `profissao` VARCHAR(100),
    `renda_mensal` DECIMAL(10,2) DEFAULT 0.00,
    `observacoes` TEXT,
    `receber_email` BOOLEAN DEFAULT 1,
    `receber_sms` BOOLEAN DEFAULT 1,
    `receber_whatsapp` BOOLEAN DEFAULT 1,
    `ativo` BOOLEAN DEFAULT 1,
    `usuario_cadastro` INT,
    `data_cadastro` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `data_atualizacao` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`usuario_cadastro`) REFERENCES `usuarios`(`id`)
);

-- Tabela de mesas (NOVA - para gestão de mesas)
CREATE TABLE IF NOT EXISTS `mesas` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `numero` VARCHAR(10) NOT NULL UNIQUE,
    `capacidade` INT NOT NULL,
    `status` ENUM('livre', 'ocupada', 'reservada') DEFAULT 'livre',
    `localizacao` VARCHAR(100),
    `descricao` TEXT,
    `ativo` BOOLEAN DEFAULT 1,
    `data_cadastro` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de pedidos (NOVA - para gestão de pedidos)
CREATE TABLE IF NOT EXISTS `pedidos` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `mesa_id` INT,
    `cliente_id` INT,
    `cliente_nome` VARCHAR(255),
    `funcionario_id` INT NOT NULL,
    `total` DECIMAL(10,2) DEFAULT 0.00,
    `status` ENUM('pendente', 'preparando', 'pronto', 'entregue', 'cancelado') DEFAULT 'pendente',
    `observacoes` TEXT,
    `data_pedido` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `data_atualizacao` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`mesa_id`) REFERENCES `mesas`(`id`),
    FOREIGN KEY (`cliente_id`) REFERENCES `clientes`(`id`),
    FOREIGN KEY (`funcionario_id`) REFERENCES `usuarios`(`id`)
);

-- Tabela de itens do pedido (NOVA)
CREATE TABLE IF NOT EXISTS `itens_pedido` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `pedido_id` INT NOT NULL,
    `produto_id` INT NOT NULL,
    `quantidade` DECIMAL(10,3) NOT NULL,
    `preco_unitario` DECIMAL(10,2) NOT NULL,
    `subtotal` DECIMAL(10,2) NOT NULL,
    `observacoes` TEXT,
    `data_cadastro` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`pedido_id`) REFERENCES `pedidos`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`produto_id`) REFERENCES `produtos`(`id`)
);

-- Tabela de caixas
CREATE TABLE IF NOT EXISTS `caixas` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `usuario_id` INT NOT NULL,
    `valor_inicial` DECIMAL(10,2) NOT NULL,
    `saldo_atual` DECIMAL(10,2) NOT NULL,
    `observacoes` TEXT,
    `status` ENUM('aberto', 'fechado') DEFAULT 'aberto',
    `data_abertura` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `data_fechamento` DATETIME,
    FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`)
);

-- Tabela de vendas (ATUALIZADA)
CREATE TABLE IF NOT EXISTS `vendas` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `cliente_id` INT,
    `usuario_id` INT NOT NULL,
    `caixa_id` INT,
    `pedido_id` INT,
    `total` DECIMAL(10,2) NOT NULL,
    `desconto` DECIMAL(10,2) DEFAULT 0.00,
    `iva` DECIMAL(10,2) DEFAULT 0.00,
    `metodo_pagamento` ENUM('multicaixa', 'dinheiro', 'transferencia', 'credito', 'debito'),
    `troco_para` DECIMAL(10,2) DEFAULT 0.00,
    `troco` DECIMAL(10,2) DEFAULT 0.00,
    `status` ENUM('pendente', 'concluida', 'cancelada') DEFAULT 'pendente',
    `observacoes` TEXT,
    `endereco_entrega` TEXT,
    `data_venda` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `data_atualizacao` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`cliente_id`) REFERENCES `clientes`(`id`),
    FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`),
    FOREIGN KEY (`caixa_id`) REFERENCES `caixas`(`id`),
    FOREIGN KEY (`pedido_id`) REFERENCES `pedidos`(`id`)
);

-- Tabela de detalhes da venda (ATUALIZADA)
CREATE TABLE IF NOT EXISTS `itens_venda` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `venda_id` INT NOT NULL,
    `produto_id` INT NOT NULL,
    `quantidade` DECIMAL(10,3) NOT NULL,
    `preco_unitario` DECIMAL(10,2) NOT NULL,
    `subtotal` DECIMAL(10,2) NOT NULL,
    `data_cadastro` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`venda_id`) REFERENCES `vendas`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`produto_id`) REFERENCES `produtos`(`id`)
);

-- Tabela de movimentações de estoque
CREATE TABLE IF NOT EXISTS `movimentacoes_estoque` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `produto_id` INT NOT NULL,
    `tipo_movimentacao` ENUM('entrada', 'saida', 'ajuste') NOT NULL,
    `quantidade` DECIMAL(10,3) NOT NULL,
    `motivo` VARCHAR(255) NOT NULL,
    `usuario_id` INT NOT NULL,
    `data_movimentacao` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`produto_id`) REFERENCES `produtos`(`id`),
    FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`)
);

-- Tabela de movimentações do caixa
CREATE TABLE IF NOT EXISTS `movimentacoes_caixa` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `caixa_id` INT NOT NULL,
    `tipo` ENUM('entrada', 'saida') NOT NULL,
    `valor` DECIMAL(10,2) NOT NULL,
    `descricao` VARCHAR(255) NOT NULL,
    `data_movimentacao` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`caixa_id`) REFERENCES `caixas`(`id`)
);

-- Tabela de promoções (NOVA)
CREATE TABLE IF NOT EXISTS `promocoes` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nome` VARCHAR(255) NOT NULL,
    `descricao` TEXT,
    `tipo` ENUM('percentual', 'valor_fixo', 'leve_mais_pague_menos') DEFAULT 'percentual',
    `valor_desconto` DECIMAL(10,2),
    `desconto_percentual` DECIMAL(5,2),
    `data_inicio` DATE NOT NULL,
    `data_fim` DATE NOT NULL,
    `ativo` BOOLEAN DEFAULT 1,
    `produtos_aplicaveis` ENUM('todos', 'selecionados') DEFAULT 'todos',
    `usuario_cadastro` INT,
    `data_cadastro` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`usuario_cadastro`) REFERENCES `usuarios`(`id`)
);

-- Tabela de produtos em promoção (NOVA)
CREATE TABLE IF NOT EXISTS `produtos_promocao` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `promocao_id` INT NOT NULL,
    `produto_id` INT NOT NULL,
    `data_cadastro` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`promocao_id`) REFERENCES `promocoes`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`produto_id`) REFERENCES `produtos`(`id`) ON DELETE CASCADE
);

-- Tabela de funcionários (NOVA - para gestão de equipe)
CREATE TABLE IF NOT EXISTS `funcionarios` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `usuario_id` INT NOT NULL UNIQUE,
    `cargo` VARCHAR(100) NOT NULL,
    `salario_base` DECIMAL(10,2) NOT NULL,
    `data_admissao` DATE NOT NULL,
    `data_demissao` DATE,
    `turno` ENUM('manha', 'tarde', 'noite', 'integral') DEFAULT 'integral',
    `observacoes` TEXT,
    `ativo` BOOLEAN DEFAULT 1,
    `data_cadastro` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `data_atualizacao` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`)
);

-- Tabela de despesas de serviços (NOVA - para cálculo de lucros)
CREATE TABLE IF NOT EXISTS `despesas_servicos` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `tipo` ENUM('energia', 'agua', 'internet', 'aluguel', 'outros') NOT NULL,
    `valor` DECIMAL(10,2) NOT NULL,
    `periodo` ENUM('diario', 'semanal', 'mensal', 'trimestral', 'semestral', 'anual') DEFAULT 'mensal',
    `descricao` TEXT,
    `data_registro` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `usuario_registro` INT,
    FOREIGN KEY (`usuario_registro`) REFERENCES `usuarios`(`id`)
);

-- Tabela de materiais de uso (NOVA - para cálculo de lucros)
CREATE TABLE IF NOT EXISTS `materiais_uso` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nome` VARCHAR(255) NOT NULL,
    `quantidade` DECIMAL(10,3) NOT NULL,
    `valor_unitario` DECIMAL(10,2) NOT NULL,
    `periodo_uso` ENUM('diario', 'semanal', 'mensal') DEFAULT 'mensal',
    `quantidade_diaria` DECIMAL(10,3) DEFAULT 1,
    `descricao` TEXT,
    `data_registro` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `usuario_registro` INT,
    FOREIGN KEY (`usuario_registro`) REFERENCES `usuarios`(`id`)
);

-- Tabela de alertas do sistema (NOVA)
CREATE TABLE IF NOT EXISTS `alertas_sistema` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `tipo` ENUM('estoque_baixo', 'produto_vencido', 'venda_anormal', 'sistema') DEFAULT 'sistema',
    `nivel` ENUM('baixo', 'medio', 'alto', 'critico') DEFAULT 'medio',
    `mensagem` TEXT NOT NULL,
    `produto_id` INT,
    `lido` BOOLEAN DEFAULT FALSE,
    `data_alerta` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `data_leitura` DATETIME,
    FOREIGN KEY (`produto_id`) REFERENCES `produtos`(`id`)
);

-- Tabelas de segurança e auditoria (ATUALIZADAS)
CREATE TABLE IF NOT EXISTS `tentativas_login` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `ip_address` VARCHAR(45) NOT NULL,
    `usuario_id` INT,
    `username` VARCHAR(100),
    `sucesso` BOOLEAN DEFAULT 0,
    `user_agent` TEXT,
    `data_hora` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_ip_data` (`ip_address`, `data_hora`),
    INDEX `idx_usuario` (`usuario_id`),
    FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS `logs_ativ` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `usuario_id` INT NOT NULL,
    `acao` VARCHAR(50) NOT NULL,
    `descricao` TEXT,
    `ip` VARCHAR(45) NOT NULL,
    `user_agent` TEXT,
    `data_hora` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_usuario` (`usuario_id`),
    INDEX `idx_data` (`data_hora`),
    FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS `codigos_2fa` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `usuario_id` INT NOT NULL,
    `codigo` VARCHAR(6) NOT NULL,
    `expira_em` DATETIME NOT NULL,
    `usado` TINYINT DEFAULT 0,
    `data_criacao` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_usuario_codigo` (`usuario_id`, `codigo`, `usado`),
    INDEX `idx_expira` (`expira_em`),
    FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS `tokens_lembrar` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `usuario_id` INT NOT NULL,
    `token` VARCHAR(64) NOT NULL,
    `expira` DATETIME NOT NULL,
    `data_criacao` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_token` (`token`),
    INDEX `idx_expira` (`expira`),
    FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`)
);

CREATE TABLE IF NOT EXISTS `password_resets` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(100) NOT NULL,
    `token` VARCHAR(64) NOT NULL,
    `expires_at` TIMESTAMP NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_email` (`email`),
    INDEX `idx_token` (`token`),
    INDEX `idx_expires` (`expires_at`)
);

CREATE TABLE IF NOT EXISTS `logs_sistema` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `acao` VARCHAR(100) NOT NULL,
    `usuario` VARCHAR(100) NOT NULL,
    `detalhes` TEXT,
    `data_registro` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_acao` (`acao`),
    INDEX `idx_data` (`data_registro`)
);

-- Tabela de configurações
CREATE TABLE IF NOT EXISTS `configuracoes` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nome_mercearia` VARCHAR(100) NOT NULL DEFAULT 'XhalungaInc.',
    `telefone` VARCHAR(20),
    `endereco` TEXT,
    `moeda` VARCHAR(3) DEFAULT 'MZN',
    `logo_url` VARCHAR(255),
    `cor_primaria` VARCHAR(7) DEFAULT '#1a73e8',
    `cor_secundaria` VARCHAR(7) DEFAULT '#4285f4',
    `data_atualizacao` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Tabela de configurações do sistema
CREATE TABLE IF NOT EXISTS `sistema_config` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `chave` VARCHAR(50) UNIQUE NOT NULL,
    `valor` TEXT,
    `data_atualizacao` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Inserir dados iniciais
INSERT INTO `configuracoes` (`nome_mercearia`, `telefone`, `endereco`) 
VALUES ('Mercearia XhalungaInc.', '+258 84 886 0487', 'Maputo, Mozambique');

-- Inserir usuário administrador
INSERT INTO `usuarios` (`nome`, `email`, `username`, `senha`, `nivel_acesso`, `cargo`, `ativo`) 
VALUES ('Administrador', 'admin@mercearia.com', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'Administrador do Sistema', 1);

-- Inserir categorias
INSERT INTO `categorias` (`nome`, `descricao`) VALUES 
('Alimentação', 'Produtos alimentícios em geral'),
('Bebidas', 'Refrigerantes, sucos, águas, etc.'),
('Limpeza', 'Produtos de limpeza e higiene'),
('Higiene Pessoal', 'Produtos para higiene pessoal'),
('Padaria', 'Pães, bolos e produtos de padaria'),
('Laticínios', 'Leite, queijo, iogurte, etc.');

-- Inserir mesas exemplo
INSERT INTO `mesas` (`numero`, `capacidade`, `localizacao`) VALUES 
('M01', 4, 'Área interna'),
('M02', 4, 'Área interna'),
('M03', 6, 'Área externa'),
('M04', 2, 'Balcão'),
('M05', 8, 'Área VIP');

-- Inserir configurações do sistema
INSERT INTO `sistema_config` (`chave`, `valor`) VALUES 
('meta_vendas_mensal', '50000'),
('ticket_medio_ideal', '150'),
('dias_estoque_minimo', '7'),
('horario_funcionamento', '08:00-20:00'),
('taxa_iva', '17'),
('versao_sistema', '2.0.0');

-- Criar triggers para automatização
DELIMITER //

-- Trigger para atualizar vendas_count quando um produto é vendido
CREATE TRIGGER after_insert_item_venda
AFTER INSERT ON itens_venda
FOR EACH ROW
BEGIN
    UPDATE produtos 
    SET vendas_count = vendas_count + NEW.quantidade,
        quantidade_estoque = quantidade_estoque - NEW.quantidade
    WHERE id = NEW.produto_id;
END//

-- Trigger para calcular subtotal automaticamente em itens_venda
CREATE TRIGGER before_insert_item_venda
BEFORE INSERT ON itens_venda
FOR EACH ROW
BEGIN
    SET NEW.subtotal = NEW.quantidade * NEW.preco_unitario;
END//

-- Trigger para calcular subtotal automaticamente em itens_pedido
CREATE TRIGGER before_insert_item_pedido
BEFORE INSERT ON itens_pedido
FOR EACH ROW
BEGIN
    SET NEW.subtotal = NEW.quantidade * NEW.preco_unitario;
END//

-- Trigger para atualizar total do pedido
CREATE TRIGGER after_insert_item_pedido
AFTER INSERT ON itens_pedido
FOR EACH ROW
BEGIN
    UPDATE pedidos 
    SET total = (SELECT SUM(subtotal) FROM itens_pedido WHERE pedido_id = NEW.pedido_id)
    WHERE id = NEW.pedido_id;
END//

DELIMITER ;

-- Criar views úteis
CREATE VIEW view_estoque_baixo AS
SELECT 
    p.id,
    p.nome,
    p.quantidade_estoque,
    p.estoque_minimo,
    c.nome as categoria,
    f.nome as fornecedor
FROM produtos p
LEFT JOIN categorias c ON p.categoria_id = c.id
LEFT JOIN fornecedores f ON p.fornecedor_id = f.id
WHERE p.quantidade_estoque <= p.estoque_minimo 
AND p.ativo = 1 AND p.controla_estoque = 1;

CREATE VIEW view_vendas_diarias AS
SELECT 
    DATE(data_venda) as data,
    COUNT(*) as total_vendas,
    SUM(total) as valor_total,
    AVG(total) as ticket_medio
FROM vendas 
WHERE status = 'concluida'
GROUP BY DATE(data_venda);

CREATE VIEW view_produtos_mais_vendidos AS
SELECT 
    p.id,
    p.nome,
    c.nome as categoria,
    SUM(iv.quantidade) as total_vendido,
    SUM(iv.subtotal) as valor_total_vendido
FROM produtos p
LEFT JOIN categorias c ON p.categoria_id = c.id
LEFT JOIN itens_venda iv ON p.id = iv.produto_id
LEFT JOIN vendas v ON iv.venda_id = v.id
WHERE v.status = 'concluida'
GROUP BY p.id, p.nome, c.nome
ORDER BY total_vendido DESC;

-- Criar índices para melhor performance
CREATE INDEX idx_produtos_nome ON produtos(nome);
CREATE INDEX idx_produtos_categoria ON produtos(categoria_id);
CREATE INDEX idx_produtos_ativo ON produtos(ativo);
CREATE INDEX idx_vendas_data ON vendas(data_venda);
CREATE INDEX idx_vendas_status ON vendas(status);
CREATE INDEX idx_vendas_usuario ON vendas(usuario_id);
CREATE INDEX idx_itens_venda_produto ON itens_venda(produto_id);
CREATE INDEX idx_itens_venda_venda ON itens_venda(venda_id);
CREATE INDEX idx_pedidos_status ON pedidos(status);
CREATE INDEX idx_pedidos_data ON pedidos(data_pedido);
CREATE INDEX idx_movimentacoes_produto ON movimentacoes_estoque(produto_id);
CREATE INDEX idx_movimentacoes_data ON movimentacoes_estoque(data_movimentacao);

COMMIT;

-- ATUALIZAÇÕES NECESSÁRIAS NO BANCO DE DADOS

-- 1. Corrigir nome da tabela de detalhes da venda (se necessário)
RENAME TABLE venda_detalhes TO itens_venda;

-- 2. Adicionar campo total_final na tabela vendas se não existir
ALTER TABLE vendas ADD COLUMN total_final DECIMAL(10,2) DEFAULT 0.00 AFTER total;

-- 3. Atualizar valores existentes
UPDATE vendas SET total_final = total WHERE total_final = 0 OR total_final IS NULL;

-- 4. Padronizar formas de pagamento
ALTER TABLE vendas 
MODIFY COLUMN metodo_pagamento ENUM('dinheiro', 'cartao_credito', 'cartao_debito', 'transferencia', 'multicaixa', 'cheque', 'outro') DEFAULT 'dinheiro';

-- Ou renomear a coluna se necessário
ALTER TABLE vendas CHANGE metodo_pagamento forma_pagamento ENUM('dinheiro', 'cartao_credito', 'cartao_debito', 'transferencia', 'multicaixo', 'cheque', 'outro');

-- ATUALIZAÇÕES NO BANCO DE DADOS

-- Adicionar campos faltantes na tabela de usuários
ALTER TABLE `usuarios` 
ADD COLUMN `telefone` VARCHAR(20) AFTER `email`,
ADD COLUMN `gerente_id` INT AFTER `nivel_acesso`,
ADD COLUMN `status` ENUM('ativo','inativo') DEFAULT 'ativo' AFTER `ativo`,
ADD INDEX `idx_gerente` (`gerente_id`),
ADD FOREIGN KEY (`gerente_id`) REFERENCES `usuarios`(`id`);

-- Corrigir nome da coluna na tabela de produtos
ALTER TABLE `produtos` 
CHANGE COLUMN `quantidade_estoque` `estoque_atual` DECIMAL(10,3) DEFAULT 0;

-- Adicionar campos faltantes na tabela de vendas
ALTER TABLE `vendas`

ADD COLUMN `valor_final` DECIMAL(10,2) AFTER `troco`;

-- Adicionar campo de avaliação na tabela de fornecedores
ALTER TABLE `fornecedores`
ADD COLUMN `avaliacao` DECIMAL(3,2) DEFAULT 5.00 AFTER `fornecedor_preferencial`;

-- Criar tabela de atividades (se não existir)
CREATE TABLE IF NOT EXISTS `atividades` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `usuario_id` INT NOT NULL,
    `acao` VARCHAR(255) NOT NULL,
    `data_criacao` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`)
);

-- Adicionar campo de data de fechamento na tabela de caixas
ALTER TABLE `caixas`
ADD COLUMN `saldo_final` DECIMAL(10,2) AFTER `saldo_atual`,
ADD COLUMN `valor_fechamento` DECIMAL(10,2) AFTER `saldo_final`,
ADD COLUMN `observacoes_fechamento` TEXT AFTER `valor_fechamento`;

-- Corrigir a view de estoque baixo
CREATE OR REPLACE VIEW view_estoque_baixo AS
SELECT 
    p.id,
    p.nome,
    p.estoque_atual as quantidade_estoque,
    p.estoque_minimo,
    c.nome as categoria,
    f.nome as fornecedor
FROM produtos p
LEFT JOIN categorias c ON p.categoria_id = c.id
LEFT JOIN fornecedores f ON p.fornecedor_id = f.id
WHERE p.estoque_atual <= p.estoque_minimo 
AND p.ativo = 1 AND p.controla_estoque = 1;

