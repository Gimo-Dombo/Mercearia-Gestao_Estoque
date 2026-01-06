<?php
session_start();
include 'db.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

$sucesso = '';
$erro = '';

// Buscar configurações
$query = "SELECT * FROM configuracoes LIMIT 1";
$configuracoes = $mysqli->query($query)->fetch_assoc();

// Buscar métodos de pagamento
$query = "SELECT * FROM metodos_pagamento ORDER BY nome";
$metodos_pagamento = $mysqli->query($query)->fetch_all(MYSQLI_ASSOC);

// Salvar configurações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['salvar_geral'])) {
        $nome_empresa = $_POST['nome_empresa'];
        $telefone = $_POST['telefone'];
        $email = $_POST['email'];
        $endereco = $_POST['endereco'];
        
        if ($configuracoes) {
            $query = "UPDATE configuracoes SET nome_empresa = ?, telefone = ?, email = ?, endereco = ?";
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param("ssss", $nome_empresa, $telefone, $email, $endereco);
        } else {
            $query = "INSERT INTO configuracoes (nome_empresa, telefone, email, endereco) VALUES (?, ?, ?, ?)";
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param("ssss", $nome_empresa, $telefone, $email, $endereco);
        }
        
        if ($stmt->execute()) {
            $sucesso = "Configurações gerais salvas com sucesso!";
        } else {
            $erro = "Erro ao salvar configurações.";
        }
    }
    
    if (isset($_POST['salvar_metodo'])) {
        $nome = $_POST['nome_metodo'];
        $taxa = floatval(str_replace(',', '.', $_POST['taxa']));
        $ativo = isset($_POST['ativo']) ? 1 : 0;
        
        if (isset($_POST['metodo_id'])) {
            // Editar método existente
            $metodo_id = $_POST['metodo_id'];
            $query = "UPDATE metodos_pagamento SET nome = ?, taxa = ?, ativo = ? WHERE id = ?";
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param("sdii", $nome, $taxa, $ativo, $metodo_id);
        } else {
            // Novo método
            $query = "INSERT INTO metodos_pagamento (nome, taxa, ativo) VALUES (?, ?, ?)";
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param("sdi", $nome, $taxa, $ativo);
        }
        
        if ($stmt->execute()) {
            $sucesso = "Método de pagamento salvo com sucesso!";
        } else {
            $erro = "Erro ao salvar método de pagamento.";
        }
    }
}

// Editar método de pagamento
$metodo_edit = null;
if (isset($_GET['editar_metodo'])) {
    $metodo_id = $_GET['editar_metodo'];
    $query = "SELECT * FROM metodos_pagamento WHERE id = ?";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("i", $metodo_id);
    $stmt->execute();
    $metodo_edit = $stmt->get_result()->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configurações - Sistema de Caixa</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Roboto', sans-serif;
        }

        body {
            background: #f5f7fa;
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
        }

        .header {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            text-align: center;
        }

        .header h1 {
            color: #1a73e8;
            margin-bottom: 10px;
        }

        .tabs {
            display: flex;
            background: white;
            border-radius: 15px 15px 0 0;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .tab {
            flex: 1;
            padding: 20px;
            text-align: center;
            background: #f8f9fa;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .tab.active {
            background: #1a73e8;
            color: white;
        }

        .tab-content {
            background: white;
            padding: 30px;
            border-radius: 0 0 15px 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .tab-pane {
            display: none;
        }

        .tab-pane.active {
            display: block;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-control {
            width: 100%;
            padding: 12px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: #1a73e8;
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: #1a73e8;
            color: white;
        }

        .btn-primary:hover {
            background: #0d62d9;
        }

        .btn-success {
            background: #34a853;
            color: white;
        }

        .btn-success:hover {
            background: #2d9248;
        }

        .btn-block {
            width: 100%;
        }

        .alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .metodos-list {
            display: grid;
            gap: 15px;
            margin-top: 20px;
        }

        .metodo-item {
            display: flex;
            justify-content: between;
            align-items: center;
            padding: 15px;
            border: 1px solid #e1e5e9;
            border-radius: 8px;
        }

        .metodo-info {
            flex: 1;
        }

        .metodo-nome {
            font-weight: 500;
            margin-bottom: 5px;
        }

        .metodo-detalhes {
            font-size: 13px;
            color: #666;
        }

        .metodo-actions {
            display: flex;
            gap: 10px;
        }

        .action-btn {
            padding: 6px 10px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 12px;
            text-decoration: none;
            display: inline-block;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .checkbox-group input[type="checkbox"] {
            width: 18px;
            height: 18px;
        }

        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        @media (max-width: 768px) {
            .tabs {
                flex-direction: column;
            }
            
            .grid-2 {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-cog"></i> Configurações do Sistema</h1>
            <p>Gerencie as configurações do seu estabelecimento</p>
        </div>

        <?php if ($sucesso): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $sucesso; ?>
            </div>
        <?php endif; ?>

        <?php if ($erro): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i> <?php echo $erro; ?>
            </div>
        <?php endif; ?>

        <div class="tabs">
            <button class="tab active" onclick="openTab('geral')">Geral</button>
            <button class="tab" onclick="openTab('pagamentos')">Pagamentos</button>
            <button class="tab" onclick="openTab('seguranca')">Segurança</button>
        </div>

        <!-- Aba Geral -->
        <div class="tab-content">
            <div id="geral" class="tab-pane active">
                <h3 style="margin-bottom: 20px; color: #333;">
                    <i class="fas fa-store"></i> Configurações Gerais
                </h3>

                <form method="POST" action="">
                    <div class="form-group">
                        <label>Nome da Empresa</label>
                        <input type="text" name="nome_empresa" class="form-control" 
                               value="<?php echo $configuracoes['nome_empresa'] ?? ''; ?>" required>
                    </div>

                    <div class="grid-2">
                        <div class="form-group">
                            <label>Telefone</label>
                            <input type="text" name="telefone" class="form-control" 
                                   value="<?php echo $configuracoes['telefone'] ?? ''; ?>">
                        </div>

                        <div class="form-group">
                            <label>E-mail</label>
                            <input type="email" name="email" class="form-control" 
                                   value="<?php echo $configuracoes['email'] ?? ''; ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Endereço</label>
                        <textarea name="endereco" class="form-control" rows="3"><?php echo $configuracoes['endereco'] ?? ''; ?></textarea>
                    </div>

                    <button type="submit" name="salvar_geral" class="btn btn-primary btn-block">
                        <i class="fas fa-save"></i> Salvar Configurações
                    </button>
                </form>
            </div>

            <!-- Aba Pagamentos -->
            <div id="pagamentos" class="tab-pane">
                <h3 style="margin-bottom: 20px; color: #333;">
                    <i class="fas fa-credit-card"></i> Métodos de Pagamento
                </h3>

                <form method="POST" action="">
                    <?php if ($metodo_edit): ?>
                        <input type="hidden" name="metodo_id" value="<?php echo $metodo_edit['id']; ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label>Nome do Método</label>
                        <input type="text" name="nome_metodo" class="form-control" 
                               value="<?php echo $metodo_edit['nome'] ?? ''; ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Taxa (%)</label>
                        <input type="number" name="taxa" class="form-control" step="0.01" min="0" max="100"
                               value="<?php echo $metodo_edit['taxa'] ?? '0'; ?>">
                    </div>

                    <div class="form-group">
                        <div class="checkbox-group">
                            <input type="checkbox" name="ativo" id="ativo" 
                                   <?php echo (!$metodo_edit || $metodo_edit['ativo']) ? 'checked' : ''; ?>>
                            <label for="ativo">Método ativo</label>
                        </div>
                    </div>

                    <button type="submit" name="salvar_metodo" class="btn btn-success btn-block">
                        <i class="fas fa-save"></i> 
                        <?php echo $metodo_edit ? 'Atualizar Método' : 'Adicionar Método'; ?>
                    </button>

                    <?php if ($metodo_edit): ?>
                        <a href="configuracoes.php" class="btn btn-primary btn-block" style="margin-top: 10px;">
                            <i class="fas fa-times"></i> Cancelar Edição
                        </a>
                    <?php endif; ?>
                </form>

                <div class="metodos-list">
                    <?php foreach ($metodos_pagamento as $metodo): ?>
                        <div class="metodo-item">
                            <div class="metodo-info">
                                <div class="metodo-nome"><?php echo $metodo['nome']; ?></div>
                                <div class="metodo-detalhes">
                                    Taxa: <?php echo $metodo['taxa']; ?>% | 
                                    Status: <span style="color: <?php echo $metodo['ativo'] ? '#34a853' : '#ea4335'; ?>">
                                        <?php echo $metodo['ativo'] ? 'Ativo' : 'Inativo'; ?>
                                    </span>
                                </div>
                            </div>
                            <div class="metodo-actions">
                                <a href="?editar_metodo=<?php echo $metodo['id']; ?>" class="action-btn" 
                                   style="background: #1a73e8; color: white;">
                                    <i class="fas fa-edit"></i>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Aba Segurança -->
            <div id="seguranca" class="tab-pane">
                <h3 style="margin-bottom: 20px; color: #333;">
                    <i class="fas fa-shield-alt"></i> Configurações de Segurança
                </h3>

                <div class="form-group">
                    <label>Alterar Senha</label>
                    <input type="password" class="form-control" placeholder="Nova senha">
                </div>

                <div class="form-group">
                    <label>Confirmar Senha</label>
                    <input type="password" class="form-control" placeholder="Confirmar nova senha">
                </div>

                <button class="btn btn-primary btn-block">
                    <i class="fas fa-key"></i> Alterar Senha
                </button>

                <div style="margin-top: 30px; padding: 20px; background: #f8f9fa; border-radius: 8px;">
                    <h4 style="margin-bottom: 15px;">Backup do Sistema</h4>
                    <p style="margin-bottom: 15px; color: #666;">
                        Faça backup dos dados do sistema regularmente para prevenir perda de informações.
                    </p>
                    <button class="btn btn-success">
                        <i class="fas fa-download"></i> Fazer Backup
                    </button>
                </div>
            </div>
        </div>

        <a href="dashboard.php" style="display: block; text-align: center; color: #666; text-decoration: none;">
            <i class="fas fa-arrow-left"></i> Voltar ao Dashboard
        </a>
    </div>

    <script>
        function openTab(tabName) {
            // Esconder todas as abas
            const tabPanes = document.querySelectorAll('.tab-pane');
            tabPanes.forEach(tab => tab.classList.remove('active'));
            
            // Remover active de todas as tabs
            const tabs = document.querySelectorAll('.tab');
            tabs.forEach(tab => tab.classList.remove('active'));
            
            // Mostrar aba selecionada
            document.getElementById(tabName).classList.add('active');
            
            // Ativar tab selecionada
            event.currentTarget.classList.add('active');
        }

        // Validação de formulário
        document.querySelector('form')?.addEventListener('submit', function(e) {
            const taxa = document.querySelector('input[name="taxa"]');
            if (taxa && (taxa.value < 0 || taxa.value > 100)) {
                e.preventDefault();
                alert('A taxa deve estar entre 0 e 100%.');
                taxa.focus();
            }
        });
    </script>
</body>
</html>