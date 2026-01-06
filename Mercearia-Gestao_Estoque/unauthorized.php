<?php
session_start();
require 'db.php';
require_once 'functions.php';

// Verificar se o usuário está logado e é supervisor
if (!isset($_SESSION['usuario_id']) || $_SESSION['cargo'] !== 'supervisor') {
    header('Location: unauthorized.php');
    exit();
}

// Processar solicitação de acesso
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario_id = $_SESSION['usuario_id'];
    $tipo_acesso = sanitizeInput($_POST['tipo_acesso']);
    $justificativa = sanitizeInput($_POST['justificativa']);
    $urgencia = sanitizeInput($_POST['urgencia']);
    
    // Inserir solicitação no banco de dados
    $stmt = $mysqli->prepare("INSERT INTO solicitacoes_acesso (usuario_id, tipo_acesso, justificativa, urgencia, status, data_solicitacao) VALUES (?, ?, ?, ?, 'pendente', NOW())");
    $stmt->bind_param("isss", $usuario_id, $tipo_acesso, $justificativa, $urgencia);
    
    if ($stmt->execute()) {
        $sucesso = "Solicitação enviada com sucesso! Aguarde a aprovação do administrador.";
        logActivity($mysqli, $usuario_id, 'ACCESS_REQUEST', "Solicitou acesso: $tipo_acesso");
    } else {
        $erro = "Erro ao enviar solicitação. Tente novamente.";
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitar Acesso - StockPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Estilos similares ao unauthorized.php */
        :root {
            --primary-color: #1a73e8;
            --primary-dark: #0d47a1;
            --warning-color: #fbbc05;
            --accent-color: #34a853;
        }

        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #202124;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .container {
            max-width: 600px;
            width: 100%;
        }

        .form-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 16px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
            padding: 40px;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .form-title {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 10px;
            color: var(--primary-color);
        }

        .form-subtitle {
            color: #5f6368;
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #202124;
        }

        select, textarea {
            width: 100%;
            padding: 15px;
            border: 2px solid #e6e8f0;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: #fafbfc;
            font-family: inherit;
        }

        select:focus, textarea:focus {
            border-color: var(--primary-color);
            background: white;
            outline: none;
            box-shadow: 0 0 0 3px rgba(26, 115, 232, 0.1);
        }

        textarea {
            resize: vertical;
            min-height: 120px;
        }

        .btn {
            padding: 15px 25px;
            border-radius: 10px;
            font-weight: 600;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
            font-size: 1rem;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        .alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            border-left: 4px solid;
        }

        .alert-success {
            background: rgba(52, 168, 83, 0.1);
            color: var(--accent-color);
            border-left-color: var(--accent-color);
        }

        .alert-error {
            background: rgba(234, 67, 53, 0.1);
            color: #ea4335;
            border-left-color: #ea4335;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="form-card">
            <h1 class="form-title">Solicitar Acesso</h1>
            <p class="form-subtitle">Solicite acesso adicional a funcionalidades do sistema</p>

            <?php if (isset($sucesso)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $sucesso; ?>
                </div>
            <?php endif; ?>

            <?php if (isset($erro)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $erro; ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label for="tipo_acesso">Tipo de Acesso Solicitado</label>
                    <select id="tipo_acesso" name="tipo_acesso" required>
                        <option value="">Selecione o tipo de acesso...</option>
                        <option value="gerente">Acesso de Gerente</option>
                        <option value="admin">Acesso de Administrador</option>
                        <option value="relatorios_avancados">Relatórios Avançados</option>
                        <option value="configuracoes_sistema">Configurações do Sistema</option>
                        <option value="backup_restore">Backup e Restauração</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="urgencia">Nível de Urgência</label>
                    <select id="urgencia" name="urgencia" required>
                        <option value="">Selecione a urgência...</option>
                        <option value="baixa">Baixa</option>
                        <option value="media">Média</option>
                        <option value="alta">Alta</option>
                        <option value="critica">Crítica</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="justificativa">Justificativa</label>
                    <textarea id="justificativa" name="justificativa" placeholder="Explique por que você precisa deste acesso..." required></textarea>
                </div>

                <div style="display: flex; gap: 15px; margin-top: 30px;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i>
                        Enviar Solicitação
                    </button>
                    <a href="dashboard.php" class="btn" style="background: #f8f9fa; color: #5f6368;">
                        <i class="fas fa-times"></i>
                        Cancelar
                    </a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>