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

// CRUD de Clientes
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['adicionar'])) {
        $nome = $mysqli->real_escape_string($_POST['nome']);
        $email = $mysqli->real_escape_string($_POST['email']);
        $telefone = $mysqli->real_escape_string($_POST['telefone']);
        // ... outros campos
        
        $sql = "INSERT INTO clientes (nome, email, telefone) 
                VALUES ('$nome', '$email', '$telefone')";
        $mysqli->query($sql);
        
        $_SESSION['mensagem'] = ['tipo' => 'sucesso', 'texto' => 'Cliente adicionado com sucesso!'];
    }
    
    header("Location: index.php");
    exit;
}

// Listar clientes
$clientes = $mysqli->query("SELECT * FROM clientes ORDER BY nome");
$total_clientes = $clientes->num_rows;
$novos_clientes = $mysqli->query("SELECT COUNT(*) as total FROM clientes WHERE DATE(data_cadastro) = CURDATE()")->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Clientes | <?= htmlspecialchars($user['nome']) ?></title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../../CSS/admin5.css">
</head>
<body class="admin-dashboard">
   
    
    <div class="admin-container">
        
        
        <main class="admin-main">
            <header class="admin-header">
                <div class="header-left">
                    <h1>Gerenciar Clientes</h1>
                    <p class="welcome-message">Bem-vindo, <?= htmlspecialchars($user['nome']) ?></p>
                </div>
                <div class="header-right">
                    <div class="stat-card mini">
                        <div class="stat-icon"><i class="fas fa-users"></i></div>
                        <div class="stat-info">
                            <h3>Total</h3>
                            <p class="stat-value"><?= $total_clientes ?></p>
                        </div>
                    </div>
                    <div class="stat-card mini">
                        <div class="stat-icon"><i class="fas fa-user-plus"></i></div>
                        <div class="stat-info">
                            <h3>Novos</h3>
                            <p class="stat-value"><?= $novos_clientes ?></p>
                        </div>
                    </div>
                </div>
            </header>

            <?php if (isset($_SESSION['mensagem'])): ?>
                <div class="alert alert-<?= $_SESSION['mensagem']['tipo'] ?>">
                    <?= $_SESSION['mensagem']['texto'] ?>
                </div>
                <?php unset($_SESSION['mensagem']); ?>
            <?php endif; ?>

            <div class="clientes-grid">
                <section class="clientes-section">
                    <div class="section-header">
                        <h2><i class="fas fa-users"></i> Lista de Clientes</h2>
                        <button class="btn-primary" id="abrir-modal">
                            <i class="fas fa-plus"></i> Adicionar Cliente
                        </button>
                    </div>
                    
                    <div class="clientes-table">
                        <table>
                            <thead>
                                <tr>
                                    <th>Nome</th>
                                    <th>E-mail</th>
                                    <th>Telefone</th>
                                    <th>Cadastro</th>
                                    <th>Última Compra</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($cliente = $clientes->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($cliente['nome']) ?></td>
                                    <td><?= htmlspecialchars($cliente['email'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($cliente['telefone'] ?? '') ?></td>
                                    <td><?= date('d/m/Y', strtotime($cliente['data_cadastro'])) ?></td>
                                    <td>
                                        <?= $cliente['ultima_compra'] ? date('d/m/Y', strtotime($cliente['ultima_compra'])) : 'Nenhuma' ?>
                                    </td>
                                    <td>
                                        <a href="detalhes.php?id=<?= $cliente['id'] ?>" class="btn-editar">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="editar.php?id=<?= $cliente['id'] ?>" class="btn-editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </main>
    </div>

    <!-- Modal Adicionar Cliente -->
    <div class="modal" id="modal-cliente">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <h2>Adicionar Novo Cliente</h2>
            
            <form method="POST">
                <div class="form-group">
                    <label for="nome">Nome Completo</label>
                    <input type="text" id="nome" name="nome" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="email">E-mail</label>
                        <input type="email" id="email" name="email">
                    </div>
                    
                    <div class="form-group">
                        <label for="telefone">Telefone</label>
                        <input type="text" id="telefone" name="telefone">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="endereco">Endereço</label>
                    <input type="text" id="endereco" name="endereco">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="cidade">Cidade</label>
                        <input type="text" id="cidade" name="cidade">
                    </div>
                    
                    <div class="form-group">
                        <label for="estado">Estado</label>
                        <input type="text" id="estado" name="estado" maxlength="2">
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn-secondary" id="cancelar">Cancelar</button>
                    <button type="submit" class="btn-primary" name="adicionar">Adicionar Cliente</button>
                </div>
            </form>
        </div>
    </div>

    <script src="../../js/admin.js"></script>
    <script>
        // Lógica para o modal
        const modal = document.getElementById('modal-cliente');
        const btnAbrir = document.getElementById('abrir-modal');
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

        function showConfetti() {
  const container = document.createElement('div');
  container.className = 'success-effect';
  
  for (let i = 0; i < 100; i++) {
    const confetti = document.createElement('div');
    confetti.className = 'confetti';
    confetti.style.left = Math.random() * 100 + 'vw';
    confetti.style.top = -10 + 'px';
    confetti.style.backgroundColor = `hsl(${Math.random() * 360}, 100%, 50%)`;
    confetti.style.animationDelay = Math.random() * 3 + 's';
    container.appendChild(confetti);
  }
  
  document.body.appendChild(container);
  
  setTimeout(() => {
    container.remove();
  }, 3000);
}

// Chamar quando algo der certo (ex: após adicionar cliente)
// showConfetti();

    </script>
</body>
</html>