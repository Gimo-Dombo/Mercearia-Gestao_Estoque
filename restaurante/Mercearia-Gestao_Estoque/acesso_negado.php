<?php
session_start();
require 'db.php'; // Opcional, apenas se precisar de conexão com banco de dados
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acesso Negado | Sistema Mercearia</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .access-denied-container {
            max-width: 600px;
            padding: 2rem;
            background: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            text-align: center;
        }
        .access-denied-icon {
            font-size: 5rem;
            color: #dc3545;
            margin-bottom: 1.5rem;
        }
        .btn-return {
            margin-top: 1.5rem;
            padding: 0.5rem 1.5rem;
        }
    </style>
</head>
<body>
    <div class="access-denied-container">
        <div class="access-denied-icon">
            <i class="fas fa-ban"></i>
        </div>
        <h1 class="text-danger mb-3">Acesso Negado</h1>
        
        <p class="lead">Você não possui permissão para acessar esta página.</p>
        
        <p>O recurso que você está tentando acessar requer privilégios específicos que sua conta não possui.</p>
        
        <div class="d-flex justify-content-center gap-3 mt-4">
            <?php if(isset($_SESSION['usuario_id'])): ?>
                <a href="dashboard.php" class="btn btn-primary btn-return">
                    <i class="fas fa-home me-2"></i>Voltar ao Dashboard
                </a>
            <?php else: ?>
                <a href="login.php" class="btn btn-primary btn-return">
                    <i class="fas fa-sign-in-alt me-2"></i>Página de Login
                </a>
            <?php endif; ?>
            
            <a href="javascript:history.back()" class="btn btn-outline-secondary btn-return">
                <i class="fas fa-arrow-left me-2"></i>Voltar à página anterior
            </a>
        </div>
        
        <?php if(isset($_SESSION['nivel_acesso'])): ?>
            <div class="alert alert-info mt-4">
                <p class="mb-1"><strong>Seu nível de acesso:</strong> <?= htmlspecialchars(ucfirst($_SESSION['nivel_acesso'])) ?></p>
                <p class="mb-0"><strong>Nível necessário:</strong> Administrador ou Gerente</p>
            </div>
        <?php endif; ?>
        
        <div class="mt-4 text-muted small">
            <p>Se você acredita que isto é um erro, entre em contato com o administrador do sistema.</p>
            <p class="mb-0">Código do erro: 403 - Forbidden</p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>