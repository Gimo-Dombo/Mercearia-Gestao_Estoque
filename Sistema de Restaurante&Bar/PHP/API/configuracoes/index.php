<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: ./../../../login.html");
    exit;
}

// Verificar se é administrador
// if ($_SESSION['usuario_cargo'] !== 'administrador') {
//     header("Location: /dashboard.php");
//     exit;
// }

$uid = (int)$_SESSION['usuario_id'];
$sql = "SELECT * FROM usuarios WHERE id = $uid";
$res = $mysqli->query($sql);
$user = $res->fetch_assoc();

// Atualizar configurações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($_POST as $chave => $valor) {
        $valor = $mysqli->real_escape_string($valor);
        $sql = "UPDATE configuracoes SET valor = '$valor' WHERE chave = '$chave'";
        $mysqli->query($sql);
    }
    
    $_SESSION['mensagem'] = ['tipo' => 'sucesso', 'texto' => 'Configurações atualizadas com sucesso!'];
    header("Location: index.php");
    exit;
}

// Obter configurações
$configuracoes = $mysqli->query("SELECT * FROM configuracoes");
$configs = [];
while ($config = $configuracoes->fetch_assoc()) {
    $configs[$config['chave']] = $config['valor'];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configurações do Sistema | <?= htmlspecialchars($user['nome']) ?></title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../../CSS/admin5.css">
</head>
<body class="admin-dashboard">
   
    
    <div class="admin-container">
      
        
        <main class="admin-main">
            <header class="admin-header">
                <div class="header-left">
                    <h1>Configurações do Sistema</h1>
                    <p class="welcome-message">Bem-vindo, <?= htmlspecialchars($user['nome']) ?></p>
                </div>
            </header>

            <?php if (isset($_SESSION['mensagem'])): ?>
                <div class="alert alert-<?= $_SESSION['mensagem']['tipo'] ?>">
                    <?= $_SESSION['mensagem']['texto'] ?>
                </div>
                <?php unset($_SESSION['mensagem']); ?>
            <?php endif; ?>

            <div class="configuracoes-grid">
                <form method="POST" class="form-configuracoes">
                    <section class="config-section">
                        <h2><i class="fas fa-store"></i> Configurações da Empresa</h2>
                        
                        <div class="form-group">
                            <label for="nome_empresa">Nome da Empresa</label>
                            <input type="text" id="nome_empresa" name="nome_empresa" 
                                   value="<?= htmlspecialchars($configs['nome_empresa'] ?? '') ?>">
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="telefone_empresa">Telefone</label>
                                <input type="text" id="telefone_empresa" name="telefone_empresa" 
                                       value="<?= htmlspecialchars($configs['telefone_empresa'] ?? '') ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="email_contato">E-mail de Contato</label>
                                <input type="email" id="email_contato" name="email_contato" 
                                       value="<?= htmlspecialchars($configs['email_contato'] ?? '') ?>">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="horario_funcionamento">Horário de Funcionamento</label>
                            <input type="text" id="horario_funcionamento" name="horario_funcionamento" 
                                   value="<?= htmlspecialchars($configs['horario_funcionamento'] ?? '') ?>">
                        </div>
                    </section>
                    
                    <section class="config-section">
                        <h2><i class="fas fa-truck"></i> Configurações de Entrega</h2>
                        
                        <div class="form-group">
                            <label for="taxa_entrega">Taxa de Entrega Padrão (R$)</label>
                            <input type="number" id="taxa_entrega" name="taxa_entrega" step="0.01" min="0" 
                                   value="<?= htmlspecialchars($configs['taxa_entrega'] ?? '0') ?>">
                        </div>
                    </section>
                    
                    <section class="config-section">
                        <h2><i class="fas fa-lock"></i> Segurança</h2>
                        
                        <div class="form-group">
                            <label for="tempo_sessao">Tempo de Sessão (minutos)</label>
                            <input type="number" id="tempo_sessao" name="tempo_sessao" min="5" max="1440" 
                                   value="<?= htmlspecialchars($configs['tempo_sessao'] ?? '30') ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>
                                <input type="checkbox" name="manter_login" value="1" 
                                    <?= isset($configs['manter_login']) && $configs['manter_login'] ? 'checked' : '' ?>>
                                Permitir "Manter-me logado"
                            </label>
                        </div>
                    </section>
                    
                    <div class="form-actions">
                        <button type="reset" class="btn-secondary">
                            <i class="fas fa-times"></i> Cancelar
                        </button>
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-save"></i> Salvar Configurações
                        </button>
                    </div>
                </form>
                
                <section class="sistema-section">
                    <h2><i class="fas fa-info-circle"></i> Informações do Sistema</h2>
                    
                    <div class="info-item">
                        <label>Versão:</label>
                        <span><?= htmlspecialchars($configs['versao_sistema'] ?? '1.0.0') ?></span>
                    </div>
                    
                    <div class="info-item">
                        <label>Última Atualização:</label>
                        <span><?= date('d/m/Y H:i') ?></span>
                    </div>
                    
                    <div class="info-item">
                        <label>Banco de Dados:</label>
                        <span>MySQL <?= $mysqli->server_version ?></span>
                    </div>
                    
                    <div class="info-item">
                        <label>PHP:</label>
                        <span><?= phpversion() ?></span>
                    </div>
                    
                    <div class="info-actions">
                        <button class="btn-secondary">
                            <i class="fas fa-sync-alt"></i> Verificar Atualizações
                        </button>
                        <button class="btn-primary">
                            <i class="fas fa-database"></i> Backup do Sistema
                        </button>
                    </div>
                </section>
            </div>
        </main>
    </div>

    <script src="../../js/admin.js"></script>
</body>
</html>