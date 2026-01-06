-- Banco de dados para Sistema de Mercearia com Portfólio
CREATE DATABASE IF NOT EXISTS sistema_mercearia CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sistema_mercearia;

-- Tabela de usuários

-- Tabela para configurações do portfólio
CREATE TABLE IF NOT EXISTS configuracoes_portfolio (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    cor_principal VARCHAR(7) DEFAULT '#1a73e8',
    cor_secundaria VARCHAR(7) DEFAULT '#f8f9fa',
    cor_texto VARCHAR(7) DEFAULT '#333333',
    fonte VARCHAR(100) DEFAULT 'Segoe UI, Tahoma, Geneva, Verdana, sans-serif',
    layout ENUM('classico', 'moderno', 'minimalista') DEFAULT 'classico',
    mostrar_sobre BOOLEAN DEFAULT TRUE,
    mostrar_habilidades BOOLEAN DEFAULT TRUE,
    mostrar_experiencia BOOLEAN DEFAULT TRUE,
    mostrar_portfolio BOOLEAN DEFAULT TRUE,
    mostrar_contato BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);


-- Tabela de redes sociais
CREATE TABLE IF NOT EXISTS redes_sociais (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    tipo ENUM('facebook', 'twitter', 'instagram', 'linkedin', 'github', 'youtube', 'whatsapp') NOT NULL,
    url VARCHAR(255) NOT NULL,
    visivel BOOLEAN DEFAULT TRUE,
    ordem INT DEFAULT 0,
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- Tabela de logs do sistema
CREATE TABLE IF NOT EXISTS logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT,
    acao VARCHAR(255) NOT NULL,
    data_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ip_address VARCHAR(45),
    user_agent TEXT,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
);

-- Tabelas para sistema de segurança (já incluídas no security.php)
alter TABLE  login_attempts add(
   
    user_agent TEXT
);

alter TABLE  user_activities add(
  
    user_agent TEXT
);



alter TABLE  remember_me_tokens add(
   
    last_used TIMESTAMP NULL,
    user_agent TEXT
);

alter TABLE  password_resets add(
 
    used TINYINT(1) DEFAULT 0
);

CREATE TABLE IF NOT EXISTS system_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    level ENUM('INFO', 'WARNING', 'ERROR', 'CRITICAL') DEFAULT 'INFO',
    message TEXT NOT NULL,
    context JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ip_address VARCHAR(45),
    user_id INT NULL,
    INDEX idx_level (level),
    INDEX idx_created (created_at),
    INDEX idx_user (user_id)
);

-- Tabelas para sistema de produtos e estoque
CREATE TABLE IF NOT EXISTS categorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    descricao TEXT,
    ativo BOOLEAN DEFAULT TRUE,
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


CREATE TABLE IF NOT EXISTS fornecedores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(200) NOT NULL,
    contato VARCHAR(100),
    telefone VARCHAR(20),
    email VARCHAR(100),
    endereco TEXT,
    ativo BOOLEAN DEFAULT TRUE,
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

alter TABLE historico_estoque add (
   
    preco_custo DECIMAL(10,2),
    fornecedor_id INT,
    lote VARCHAR(100),
    data_validade DATE,
    tipo_movimento ENUM('entrada', 'saida', 'ajuste') NOT NULL,
    observacoes TEXT,
    data_movimento TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    saldo_anterior DECIMAL(10,3),
    saldo_atual DECIMAL(10,3),
    pedido_id INT,
    FOREIGN KEY (produto_id) REFERENCES produtos(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    FOREIGN KEY (fornecedor_id) REFERENCES fornecedores(id)
);

-- Tabelas para sistema de vendas e caixa
alter TABLE   caixas  add(
   
    total_vendas DECIMAL(10,2) DEFAULT 0,
    total_entradas DECIMAL(10,2) DEFAULT 0,
    total_saidas DECIMAL(10,2) DEFAULT 0
);

CREATE TABLE IF NOT EXISTS metodos_pagamento (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(50) NOT NULL,
    descricao TEXT,
    ativo BOOLEAN DEFAULT TRUE,
    taxa DECIMAL(5,2) DEFAULT 0,
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(200) NOT NULL,
    telefone VARCHAR(20),
    email VARCHAR(100),
    endereco TEXT,
    tipo ENUM('pessoa_fisica', 'pessoa_juridica') DEFAULT 'pessoa_fisica',
    documento VARCHAR(20),
    status ENUM('ativo', 'inativo') DEFAULT 'ativo',
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

alter TABLE  vendas add(
    
    numero_venda VARCHAR(50) UNIQUE,
   
    status_pagamento ENUM('pendente', 'pago', 'cancelado') DEFAULT 'pendente',
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    FOREIGN KEY (cliente_id) REFERENCES clientes(id),
    FOREIGN KEY (caixa_id) REFERENCES caixas(id)
);

alter TABLE  itens_venda add(
   
    preco_compra DECIMAL(10,2),
    
    data_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (venda_id) REFERENCES vendas(id) ON DELETE CASCADE,
    FOREIGN KEY (produto_id) REFERENCES produtos(id)
);

alter TABLE  movimentacoes_caixa add(
    categoria VARCHAR(100) NOT NULL,
    metodo_pagamento_id INT,
    usuario_id INT NOT NULL,
    pedido_id INT,
    venda_id INT,
    data_movimento TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (caixa_id) REFERENCES caixas(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    FOREIGN KEY (metodo_pagamento_id) REFERENCES metodos_pagamento(id)
);



alter TABLE  pedidos add (
usuario_id int,
    numero_pedido VARCHAR(50) UNIQUE,
    cliente VARCHAR(200) NOT NULL,
    metodo_pagamento_id INT,
    status_pagamento ENUM('pendente', 'pago', 'cancelado') DEFAULT 'pendente',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (mesa_id) REFERENCES mesas(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    FOREIGN KEY (cliente_id) REFERENCES clientes(id),
    FOREIGN KEY (metodo_pagamento_id) REFERENCES metodos_pagamento(id)
);

alter TABLE  itens_pedido add(
   
    
    status ENUM('pendente', 'preparando', 'pronto', 'entregue') DEFAULT 'pendente',
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
    FOREIGN KEY (produto_id) REFERENCES produtos(id)
);

CREATE TABLE IF NOT EXISTS pagamentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    venda_id INT,
    pedido_id INT,
    valor DECIMAL(10,2) NOT NULL,
    metodo_pagamento VARCHAR(50) NOT NULL,
    status ENUM('pendente', 'concluido', 'cancelado') DEFAULT 'pendente',
    troco DECIMAL(10,2) DEFAULT 0,
    data_pagamento TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (venda_id) REFERENCES vendas(id),
    FOREIGN KEY (pedido_id) REFERENCES pedidos(id)
);

-- Tabelas para sistema de suporte
CREATE TABLE IF NOT EXISTS tickets_suporte (
    id INT AUTO_INCREMENT PRIMARY KEY,
    assunto VARCHAR(255) NOT NULL,
    categoria ENUM('problema_tecnico', 'duvida_funcionalidade', 'sugestao_melhoria', 'problema_pagamento', 'bug_sistema', 'configuracao', 'outro') NOT NULL,
    prioridade ENUM('baixa', 'media', 'alta', 'urgente') DEFAULT 'media',
    descricao TEXT NOT NULL,
    usuario_id INT NOT NULL,
    status ENUM('aberto', 'em_andamento', 'resolvido', 'fechado') DEFAULT 'aberto',
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_modificacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

CREATE TABLE IF NOT EXISTS ticket_respostas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ticket_id INT NOT NULL,
    autor_id INT NOT NULL,
    resposta TEXT NOT NULL,
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ticket_id) REFERENCES tickets_suporte(id) ON DELETE CASCADE,
    FOREIGN KEY (autor_id) REFERENCES usuarios(id)
);

alter TABLE  notificacoes add(
   
    url VARCHAR(255),
    pedido_id INT,
    venda_id INT,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

-- Tabelas para entradas e saídas de estoque
CREATE TABLE IF NOT EXISTS entradas_estoque (
    id INT AUTO_INCREMENT PRIMARY KEY,
    produto_id INT NOT NULL,
    usuario_id INT NOT NULL,
    quantidade DECIMAL(10,3) NOT NULL,
    preco_unitario DECIMAL(10,2) NOT NULL,
    fornecedor_id INT,
    lote VARCHAR(100),
    data_validade DATE,
    observacoes TEXT,
    data_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (produto_id) REFERENCES produtos(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    FOREIGN KEY (fornecedor_id) REFERENCES fornecedores(id)
);

CREATE TABLE IF NOT EXISTS saidas_estoque (
    id INT AUTO_INCREMENT PRIMARY KEY,
    produto_id INT NOT NULL,
    usuario_id INT NOT NULL,
    quantidade DECIMAL(10,3) NOT NULL,
    motivo VARCHAR(255) NOT NULL,
    observacoes TEXT,
    data_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (produto_id) REFERENCES produtos(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

CREATE TABLE IF NOT EXISTS ajustes_estoque (
    id INT AUTO_INCREMENT PRIMARY KEY,
    produto_id INT NOT NULL,
    usuario_id INT NOT NULL,
    quantidade_anterior DECIMAL(10,3) NOT NULL,
    quantidade_nova DECIMAL(10,3) NOT NULL,
    motivo VARCHAR(255) NOT NULL,
    observacoes TEXT,
    data_ajuste TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (produto_id) REFERENCES produtos(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

alter TABLE  movimentacoes_estoque add(
  
    saldo_anterior DECIMAL(10,3),
    saldo_atual DECIMAL(10,3),
    pedido_id INT,
    venda_id INT,
    FOREIGN KEY (produto_id) REFERENCES produtos(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

-- Inserir dados iniciais
INSERT IGNORE INTO usuarios (nome, email, senha, nivel_acesso, cargo, ativo) VALUES 
('Administrador', 'admin@mercearia.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'Administrador', TRUE),
('Gerente', 'gerente@mercearia.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'gerente', 'Gerente', TRUE);

INSERT IGNORE INTO categorias (nome, descricao) VALUES 
('Bebidas', 'Refrigerantes, sucos, águas, etc.'),
('Alimentos', 'Comidas em geral'),
('Limpeza', 'Produtos de limpeza'),
('Higiene', 'Produtos de higiene pessoal'),
('Padaria', 'Pães, bolos, etc.');

INSERT IGNORE INTO metodos_pagamento (nome, descricao) VALUES 
('Dinheiro', 'Pagamento em espécie'),
('Cartão Débito', 'Cartão de débito'),
('Cartão Crédito', 'Cartão de crédito'),
('PIX', 'Transferência PIX'),
('Transferência', 'Transferência bancária');

INSERT IGNORE INTO mesas (numero, capacidade, status) VALUES 
('M01', 4, 'disponivel'),
('M02', 4, 'disponivel'),
('M03', 6, 'disponivel'),
('M04', 2, 'disponivel'),
('M05', 8, 'disponivel');

-- Criar triggers para automatizar processos
DELIMITER //

-- Trigger para atualizar estoque após venda
CREATE TRIGGER  atualizar_estoque_venda
AFTER INSERT ON itens_venda
FOR EACH ROW
BEGIN
    UPDATE produtos 
    SET quantidade_estoque = quantidade_estoque - NEW.quantidade,
        data_atualizacao = CURRENT_TIMESTAMP
    WHERE id = NEW.produto_id;
    
    INSERT INTO movimentacoes_estoque (produto_id, tipo_movimentacao, quantidade, motivo, usuario_id, saldo_anterior, saldo_atual)
    SELECT 
        NEW.produto_id,
        'saida',
        NEW.quantidade,
        CONCAT('Venda #', NEW.venda_id),
        (SELECT usuario_id FROM vendas WHERE id = NEW.venda_id),
        (SELECT quantidade_estoque FROM produtos WHERE id = NEW.produto_id) + NEW.quantidade,
        (SELECT quantidade_estoque FROM produtos WHERE id = NEW.produto_id)
    FROM produtos WHERE id = NEW.produto_id;
END//

-- Trigger para gerar número de venda automático
CREATE TRIGGER gerar_numero_venda
BEFORE INSERT ON vendas
FOR EACH ROW
BEGIN
    IF NEW.numero_venda IS NULL THEN
        SET NEW.numero_venda = CONCAT('V', DATE_FORMAT(NOW(), '%Y%m%d'), '-', LPAD((SELECT COUNT(*) FROM vendas WHERE DATE(data_venda) = CURDATE()) + 1, 4, '0'));
    END IF;
END//

-- Trigger para gerar número de pedido automático
CREATE TRIGGER  gerar_numero_pedido
BEFORE INSERT ON pedidos
FOR EACH ROW
BEGIN
    IF NEW.numero_pedido IS NULL THEN
        SET NEW.numero_pedido = CONCAT('PED', DATE_FORMAT(NOW(), '%Y%m%d%H%i%s'));
    END IF;
END//

-- Trigger para atualizar total do pedido
CREATE TRIGGER  atualizar_total_pedido
AFTER INSERT ON itens_pedido
FOR EACH ROW
BEGIN
    UPDATE pedidos 
    SET total = (SELECT SUM(subtotal) FROM itens_pedido WHERE pedido_id = NEW.pedido_id),
        updated_at = CURRENT_TIMESTAMP
    WHERE id = NEW.pedido_id;
END//

DELIMITER ;

-- Criar views úteis
CREATE OR REPLACE VIEW view_estoque_baixo AS
SELECT 
    p.id,
    p.nome,
    p.quantidade_estoque,
    p.estoque_minimo,
  
    c.nome as categoria,
    CASE 
        WHEN p.quantidade_estoque = 0 THEN 'ESGOTADO'
        WHEN p.quantidade_estoque < p.estoque_minimo THEN 'BAIXO'
        ELSE 'NORMAL'
    END as status_estoque
FROM produtos p
LEFT JOIN categorias c ON p.categoria_id = c.id
WHERE p.ativo = TRUE AND (p.quantidade_estoque = 0 OR p.quantidade_estoque < p.estoque_minimo);

CREATE OR REPLACE VIEW view_vendas_dia AS
SELECT 
    DATE(data_venda) as data,
    COUNT(*) as total_vendas,
    SUM(total) as valor_total,
    AVG(total) as ticket_medio
FROM vendas 
WHERE status = 'concluida'
GROUP BY DATE(data_venda);

CREATE OR REPLACE VIEW view_produtos_mais_vendidos AS
SELECT 
    p.nome,
    p.codigo_barras,
    c.nome as categoria,
    SUM(iv.quantidade) as total_vendido,
    SUM(iv.subtotal) as valor_total
FROM itens_venda iv
JOIN produtos p ON iv.produto_id = p.id
JOIN vendas v ON iv.venda_id = v.id
JOIN categorias c ON p.categoria_id = c.id
WHERE v.status = 'concluida'
GROUP BY p.id, p.nome, p.codigo_barras, c.nome
ORDER BY total_vendido DESC;

ALTER TABLE usuarios 
ADD COLUMN nome_usuario VARCHAR(50) UNIQUE AFTER email;

