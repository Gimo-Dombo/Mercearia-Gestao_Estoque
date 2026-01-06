CREATE DATABASE IF NOT EXISTS mercearia CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE mercearia;

-- Tabela de configurações
CREATE TABLE IF NOT EXISTS configuracoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome_mercearia VARCHAR(255),
    telefone VARCHAR(50),
    endereco VARCHAR(255),
    moeda VARCHAR(10) DEFAULT 'MZN',
    logo_path VARCHAR(255)
);

-- Tabela de categorias
CREATE TABLE IF NOT EXISTS categorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    ativo TINYINT(1) DEFAULT 1
);

-- Tabela de fornecedores
CREATE TABLE IF NOT EXISTS fornecedores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL
);

-- Tabela de produtos
CREATE TABLE IF NOT EXISTS produtos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(255) NOT NULL,
    descricao TEXT,
    categoria_id INT,
    fornecedor_id INT,
    preco_venda DECIMAL(10,2) NOT NULL,
    preco_compra DECIMAL(10,2) DEFAULT 0,
    quantidade_estoque INT DEFAULT 0,
    unidade_medida VARCHAR(20) DEFAULT 'un',
    quantidade_por_embalagem INT DEFAULT 1,
    estoque_minimo INT DEFAULT 0,
    codigo_barras VARCHAR(50),
    imagem VARCHAR(255),
    data_validade DATE,
    serie_produto VARCHAR(100),
    observacoes TEXT,
    data_cadastro DATETIME DEFAULT CURRENT_TIMESTAMP,
    ativo TINYINT(1) DEFAULT 1,
    visualizacoes INT DEFAULT 0,
    FOREIGN KEY (categoria_id) REFERENCES categorias(id),
    FOREIGN KEY (fornecedor_id) REFERENCES fornecedores(id)
);

-- Tabela de histórico de preços
CREATE TABLE IF NOT EXISTS historico_precos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    produto_id INT NOT NULL,
    preco_compra DECIMAL(10,2),
    preco_venda DECIMAL(10,2),
    data_registro DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (produto_id) REFERENCES produtos(id)
);

-- Tabela de promoções
CREATE TABLE IF NOT EXISTS promocoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    produto_id INT NOT NULL,
    tipo_promocao ENUM('desconto', 'brinde') DEFAULT 'desconto',
    desconto DECIMAL(5,2) DEFAULT 0,
    data_inicio DATE,
    data_fim DATE,
    ativo TINYINT(1) DEFAULT 1,
    FOREIGN KEY (produto_id) REFERENCES produtos(id)
);

-- Tabela de usuários (simples)
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100),
    email VARCHAR(100) UNIQUE,
    senha VARCHAR(255),
    username VARCHAR(50),
    nivel_acesso ENUM('admin','gerente','funcionario') DEFAULT 'funcionario',
    ativo TINYINT(1) DEFAULT 1,
    data_cadastro DATETIME DEFAULT CURRENT_TIMESTAMP,
    foto_perfil VARCHAR(255)
);

-- Tabela de vendas
CREATE TABLE IF NOT EXISTS vendas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT,
    cliente_id INT,
    total DECIMAL(10,2),
    data_venda DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

-- Tabela de itens de venda
CREATE TABLE IF NOT EXISTS itens_venda (
    id INT AUTO_INCREMENT PRIMARY KEY,
    venda_id INT,
    produto_id INT,
    quantidade INT,
    preco_unitario DECIMAL(10,2),
    FOREIGN KEY (venda_id) REFERENCES vendas(id),
    FOREIGN KEY (produto_id) REFERENCES produtos(id)
);

-- Tabela de logs
CREATE TABLE IF NOT EXISTS logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT,
    acao VARCHAR(255),
    tipo VARCHAR(50),
    ip VARCHAR(45),
    data_log DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

-- Tabela de auditoria
CREATE TABLE IF NOT EXISTS auditoria (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT,
    tipo VARCHAR(50),
    descricao TEXT,
    ip VARCHAR(45),
    data_registro DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

-- Dados de exemplo para testes
INSERT INTO categorias (nome) VALUES ('Bebidas'), ('Alimentos'), ('Limpeza') ON DUPLICATE KEY UPDATE nome=nome;
INSERT INTO fornecedores (nome) VALUES ('Fornecedor A'), ('Fornecedor B') ON DUPLICATE KEY UPDATE nome=nome;
INSERT INTO produtos (nome, descricao, categoria_id, fornecedor_id, preco_venda, quantidade_estoque, unidade_medida, estoque_minimo, imagem)
VALUES
('Água Mineral', 'Água mineral sem gás', 1, 1, 20.00, 100, 'L', 10, ''),
('Arroz Branco', 'Arroz tipo 1', 2, 2, 50.00, 50, 'kg', 5, '')
ON DUPLICATE KEY UPDATE nome=nome;
