<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: ./../../../login.html");
    exit;
}

$uid = (int)$_SESSION['usuario_id'];
$sql = "SELECT * FROM usuarios WHERE id = $uid";
$res = $mysqli->query($sql);
$user = $res->fetch_assoc();

// Enviar mensagem
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enviar_mensagem'])) {
    $destinatario = (int)$_POST['destinatario'];
    $assunto = $mysqli->real_escape_string($_POST['assunto']);
    $mensagem = $mysqli->real_escape_string($_POST['mensagem']);
    
    $sql = "INSERT INTO mensagens (remetente_id, destinatario_id, assunto, mensagem) 
            VALUES ($uid, $destinatario, '$assunto', '$mensagem')";
    $mysqli->query($sql);
    
    $_SESSION['mensagem'] = ['tipo' => 'sucesso', 'texto' => 'Mensagem enviada com sucesso!'];
    header("Location: index.php");
    exit;
}

// Listar mensagens
$mensagens = $mysqli->query("
    SELECT m.*, u.nome as remetente_nome 
    FROM mensagens m
    JOIN usuarios u ON m.remetente_id = u.id
    WHERE m.destinatario_id = $uid
    ORDER BY m.data_envio DESC
");

// Listar funcionários para seleção
$funcionarios = $mysqli->query("
    SELECT id, nome, cargo 
    FROM usuarios 
    WHERE id != $uid AND ativo = 1
    ORDER BY cargo, nome
");
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comunicação | <?= htmlspecialchars($user['nome']) ?></title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../../CSS/admin5.css">
</head>
<body class="admin-dashboard">
   
    
    <div class="admin-container">
      
        
        <main class="admin-main">
            <header class="admin-header">
                <div class="header-left">
                    <h1>Comunicação Interna</h1>
                    <p class="welcome-message">Bem-vindo, <?= htmlspecialchars($user['nome']) ?></p>
                </div>
                <div class="header-right">
                    <button class="btn-primary" id="btn-nova-mensagem">
                        <i class="fas fa-plus"></i> Nova Mensagem
                    </button>
                </div>
            </header>

            <?php if (isset($_SESSION['mensagem'])): ?>
                <div class="alert alert-<?= $_SESSION['mensagem']['tipo'] ?>">
                    <?= $_SESSION['mensagem']['texto'] ?>
                </div>
                <?php unset($_SESSION['mensagem']); ?>
            <?php endif; ?>

            <div class="comunicacao-grid">
                <section class="mensagens-section">
                    <h2><i class="fas fa-inbox"></i> Caixa de Entrada</h2>
                    
                    <div class="mensagens-list">
                        <?php if ($mensagens->num_rows > 0): ?>
                            <?php while ($msg = $mensagens->fetch_assoc()): ?>
                            <div class="mensagem-item <?= $msg['lida'] ? '' : 'nao-lida' ?>">
                                <div class="mensagem-header">
                                    <h3><?= htmlspecialchars($msg['assunto']) ?></h3>
                                    <span class="mensagem-data">
                                        <?= date('d/m/Y H:i', strtotime($msg['data_envio'])) ?>
                                    </span>
                                </div>
                                <div class="mensagem-remetente">
                                    De: <?= htmlspecialchars($msg['remetente_nome']) ?>
                                </div>
                                <div class="mensagem-conteudo">
                                    <?= nl2br(htmlspecialchars($msg['mensagem'])) ?>
                                </div>
                                <div class="mensagem-acoes">
                                    <button class="btn-resposta" data-id="<?= $msg['remetente_id'] ?>">
                                        <i class="fas fa-reply"></i> Responder
                                    </button>
                                    <button class="btn-excluir" data-id="<?= $msg['id'] ?>">
                                        <i class="fas fa-trash"></i> Excluir
                                    </button>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="sem-mensagens">
                                <i class="fas fa-envelope-open"></i>
                                <p>Nenhuma mensagem encontrada</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>
            </div>
        </main>
    </div>

    <!-- Modal Nova Mensagem -->
    <div class="modal" id="modal-mensagem">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <h2>Nova Mensagem</h2>
            
            <form method="POST">
                <div class="form-group">
                    <label for="destinatario">Destinatário</label>
                    <select id="destinatario" name="destinatario" required>
                        <option value="">Selecione...</option>
                        <?php while ($func = $funcionarios->fetch_assoc()): ?>
                        <option value="<?= $func['id'] ?>">
                            <?= htmlspecialchars($func['nome']) ?> (<?= ucfirst($func['cargo']) ?>)
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="assunto">Assunto</label>
                    <input type="text" id="assunto" name="assunto" required>
                </div>
                
                <div class="form-group">
                    <label for="mensagem">Mensagem</label>
                    <textarea id="mensagem" name="mensagem" rows="5" required></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn-secondary" id="cancelar">Cancelar</button>
                    <button type="submit" class="btn-primary" name="enviar_mensagem">
                        <i class="fas fa-paper-plane"></i> Enviar Mensagem
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="../../js/admin.js"></script>
    <script>
        // Modal nova mensagem
        const modal = document.getElementById('modal-mensagem');
        const btnAbrir = document.getElementById('btn-nova-mensagem');
        const btnFechar = document.querySelector('.close-modal');
        const btnCancelar = document.getElementById('cancelar');
        
        btnAbrir.addEventListener('click', () => {
            modal.style.display = 'block';
        });
        
        btnFechar.addEventListener('click', () => {
            modal.style.display = 'none';
        });
        
        btnCancelar.addEventListener('click', () => {
            modal.style.display = 'none';
        });
        
        // Botão responder
        document.querySelectorAll('.btn-resposta').forEach(btn => {
            btn.addEventListener('click', () => {
                const remetenteId = btn.getAttribute('data-id');
                modal.style.display = 'block';
                document.getElementById('destinatario').value = remetenteId;
                document.getElementById('assunto').focus();
            });
        });
        
        // Botão excluir
        document.querySelectorAll('.btn-excluir').forEach(btn => {
            btn.addEventListener('click', function() {
                if (confirm('Tem certeza que deseja excluir esta mensagem?')) {
                    const msgId = this.getAttribute('data-id');
                    fetch(`excluir_mensagem.php?id=${msgId}`)
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                this.closest('.mensagem-item').remove();
                            }
                        });
                }
            });
        });
    </script>
</body>
</html>