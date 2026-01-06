<?php
// cadastrar_fornecedor.php

// cadastrar_fornecedor.php
session_start();
error_reporting(0);
ini_set('display_errors', 0);

require_once 'config.php';

// Restante do código permanece igual...

/*
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}
*/

$erro = '';
$sucesso = '';

// Processar formulário de cadastro de fornecedor
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cadastrar'])) {
    $nome = trim($_POST['nome']);
    $email = trim($_POST['email']);
    $telefone = trim($_POST['telefone']);
    $endereco = trim($_POST['endereco']);
    $cnpj = preg_replace('/[^0-9]/', '', $_POST['cnpj']);
    $responsavel = trim($_POST['responsavel']);
    $observacoes = trim($_POST['observacoes']);
    
    // Validação básica
    if (empty($nome)) {
        $erro = "Nome do fornecedor é obrigatório!";
    } elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = "E-mail inválido!";
    } elseif (!empty($cnpj) && strlen($cnpj) != 14) {
        $erro = "CNPJ inválido!";
    } else {
        // Verificar se fornecedor já existe
        $sqlVerifica = "SELECT id FROM fornecedores WHERE nome = ? OR cnpj = ?";
        $stmt = $mysqli->prepare($sqlVerifica);
        $stmt->bind_param("ss", $nome, $cnpj);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $erro = "Fornecedor com este nome ou CNPJ já cadastrado!";
        } else {
            // Inserir novo fornecedor
            $sqlInserir = "INSERT INTO fornecedores (
                          nome, email, telefone, endereco, cnpj, 
                          responsavel, observacoes, data_cadastro
                          ) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
            
            $stmt = $mysqli->prepare($sqlInserir);
            $stmt->bind_param(
                "sssssss", 
                $nome, $email, $telefone, $endereco, $cnpj, $responsavel, $observacoes
            );
            
            if ($stmt->execute()) {
                $fornecedorId = $stmt->insert_id;
                $sucesso = "Fornecedor cadastrado com sucesso!";
                
                registrarLog($mysqli, null, $_SESSION['usuario_id'], 'cadastro_fornecedor', "Fornecedor cadastrado: $nome");
            } else {
                $erro = "Erro ao cadastrar o fornecedor!";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastrar Fornecedor</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .required:after { content: " *"; color: red; }
        .card { margin-top: 20px; }
        .form-section { margin-bottom: 20px; }
        .nav-tabs { margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-10">
                <ul class="nav nav-tabs">
                    <li class="nav-item">
                        <a class="nav-link" href="cadastrar_produto.php">
                            <i class="bi bi-box-seam"></i> Cadastrar Produto
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="cadastrar_fornecedor.php">
                            <i class="bi bi-truck"></i> Cadastrar Fornecedor
                        </a>
                    </li>

                     <li class="nav-item">
                        <a class="nav-link" href="clientes.php">
                            <i class="bi bi-truck"></i> Cadastrar Cliente
                        </a>
                    </li>

                </ul>
                
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h3><i class="bi bi-truck"></i> Cadastrar Fornecedor</h3>
                    </div>
                    <div class="card-body">
                        <?php if ($erro): ?>
                            <div class="alert alert-danger"><?= $erro ?></div>
                        <?php endif; ?>
                        
                        <?php if ($sucesso): ?>
                            <div class="alert alert-success"><?= $sucesso ?></div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <div class="form-section">
                                <h5>Informações Básicas</h5>
                                <div class="mb-3">
                                    <label for="nome" class="form-label required">Nome do Fornecedor</label>
                                    <input type="text" class="form-control" id="nome" name="nome" required>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="cnpj" class="form-label">CNPJ</label>
                                            <input type="text" class="form-control" id="cnpj" name="cnpj" placeholder="00.000.000/0000-00">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="responsavel" class="form-label">Responsável</label>
                                            <input type="text" class="form-control" id="responsavel" name="responsavel">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-section">
                                <h5>Contato</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="email" class="form-label">E-mail</label>
                                            <input type="email" class="form-control" id="email" name="email">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="telefone" class="form-label">Telefone</label>
                                            <input type="text" class="form-control" id="telefone" name="telefone" placeholder="(00) 00000-0000">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="endereco" class="form-label">Endereço</label>
                                    <input type="text" class="form-control" id="endereco" name="endereco">
                                </div>
                            </div>
                            
                            <div class="form-section">
                                <div class="mb-3">
                                    <label for="observacoes" class="form-label">Observações</label>
                                    <textarea class="form-control" id="observacoes" name="observacoes" rows="3"></textarea>
                                </div>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" name="cadastrar" class="btn btn-primary btn-lg">
                                    <i class="bi bi-save"></i> Cadastrar Fornecedor
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.16/jquery.mask.min.js"></script>
    <script>
        $(document).ready(function(){
            // Máscaras para os campos
            $('#cnpj').mask('00.000.000/0000-00');
            $('#telefone').mask('(00) 00000-0000');
        });
    </script>
</body>
</html>