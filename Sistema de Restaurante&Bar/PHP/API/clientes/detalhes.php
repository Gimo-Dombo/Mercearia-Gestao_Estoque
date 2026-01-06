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

// Verifica se foi passado um ID válido
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'ID do cliente inválido!'];
    header("Location: index.php");
    exit;
}

$cliente_id = (int)$_GET['id'];

// Busca os dados do cliente
$sql_cliente = "SELECT * FROM clientes WHERE id = $cliente_id";
$res_cliente = $mysqli->query($sql_cliente);

if ($res_cliente->num_rows === 0) {
    $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Cliente não encontrado!'];
    header("Location: index.php");
    exit;
}

$cliente = $res_cliente->fetch_assoc();

// Formata as datas
$data_cadastro = date('d/m/Y H:i', strtotime($cliente['data_cadastro']));
$ultima_compra = $cliente['ultima_compra'] ? date('d/m/Y H:i', strtotime($cliente['ultima_compra'])) : 'Nenhuma compra registrada';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalhes do Cliente | <?= htmlspecialchars($user['nome']) ?></title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../css/admin5.css">
    <style>
        .cliente-detalhes {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
        }
        
        .detalhe-card {
            background: var(--card-bg);
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: var(--shadow);
            transition: var(--transition);
            animation: fadeIn 0.6s;
        }
        
        .detalhe-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        
        .detalhe-card h3 {
            color: var(--primary);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .detalhe-info {
            margin-bottom: 0.8rem;
        }
        
        .detalhe-label {
            font-weight: 500;
            color: var(--text);
            display: block;
            margin-bottom: 0.2rem;
        }
        
        .detalhe-valor {
            font-size: 1.1rem;
            color: var(--dark);
        }
        
        .acoes-detalhes {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
            flex-wrap: wrap;
        }
        
        .historico-compras {
            margin-top: 2rem;
        }
        
        .historico-compras h3 {
            color: var(--primary);
            margin-bottom: 1rem;
        }
        
        .sem-compras {
            color: var(--text);
            font-style: italic;
        }
    </style>
</head>
<body class="admin-dashboard">
    <div class="admin-container">
        <main class="admin-main">
            <header class="admin-header">
                <div class="header-left">
                    <h1>Detalhes do Cliente</h1>
                    <p class="welcome-message">Bem-vindo, <?= htmlspecialchars($user['nome']) ?></p>
                </div>
                <div class="header-right">
                    <a href="index.php" class="btn-secondary">
                        <i class="fas fa-arrow-left"></i> Voltar
                    </a>
                </div>
            </header>

            <div class="clientes-grid">
                <section class="clientes-section">
                    <div class="cliente-detalhes">
                        <div class="detalhe-card">
                            <h3><i class="fas fa-user"></i> Informações Pessoais</h3>
                            
                            <div class="detalhe-info">
                                <span class="detalhe-label">Nome Completo</span>
                                <p class="detalhe-valor"><?= htmlspecialchars($cliente['nome']) ?></p>
                            </div>
                            
                            <div class="detalhe-info">
                                <span class="detalhe-label">E-mail</span>
                                <p class="detalhe-valor"><?= htmlspecialchars($cliente['email']) ?></p>
                            </div>
                            
                            <div class="detalhe-info">
                                <span class="detalhe-label">Telefone</span>
                                <p class="detalhe-valor"><?= htmlspecialchars($cliente['telefone']) ?></p>
                            </div>
                        </div>
                        
                        <div class="detalhe-card">
                            <h3><i class="fas fa-map-marker-alt"></i> Endereço</h3>
                            
                            <div class="detalhe-info">
                                <span class="detalhe-label">Endereço</span>
                                <p class="detalhe-valor"><?= htmlspecialchars($cliente['endereco']) ?></p>
                            </div>
                            
                            <div class="detalhe-info">
                                <span class="detalhe-label">Cidade</span>
                                <p class="detalhe-valor"><?= htmlspecialchars($cliente['cidade']) ?></p>
                            </div>
                            
                            <div class="detalhe-info">
                                <span class="detalhe-label">Estado</span>
                                <p class="detalhe-valor"><?= htmlspecialchars($cliente['estado'] ?? '') ?></p>
                            </div>
                        </div>
                        
                        <div class="detalhe-card">
                            <h3><i class="fas fa-calendar-alt"></i> Datas Importantes</h3>
                            
                            <div class="detalhe-info">
                                <span class="detalhe-label">Data de Cadastro</span>
                                <p class="detalhe-valor"><?= $data_cadastro ?></p>
                            </div>
                            
                            <div class="detalhe-info">
                                <span class="detalhe-label">Última Compra</span>
                                <p class="detalhe-valor"><?= $ultima_compra ?></p>
                            </div>
                            
                            <div class="detalhe-info">
                                <span class="detalhe-label">Total de Compras</span>
                                <p class="detalhe-valor"><?= $cliente['total_compras'] ?? 0 ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="acoes-detalhes">
                        <a href="editar.php?id=<?= $cliente_id ?>" class="btn-primary">
                            <i class="fas fa-edit"></i> Editar Cliente
                        </a>
                        
                        <button class="btn-secondary" onclick="window.history.back()">
                            <i class="fas fa-arrow-left"></i> Voltar
                        </button>
                        
                        <button class="btn-danger" id="btn-excluir">
                            <i class="fas fa-trash"></i> Excluir Cliente
                        </button>
                    </div>
                    
                    <div class="historico-compras">
                        <h3><i class="fas fa-shopping-cart"></i> Histórico de Compras</h3>
                        
                        <p class="sem-compras">Nenhuma compra registrada para este cliente.</p>
                        <!-- Aqui você pode adicionar uma tabela com o histórico de compras quando implementar -->
                    </div>
                </section>
            </div>
        </main>
    </div>

    <!-- Modal de Confirmação de Exclusão -->
    <div class="modal" id="modal-excluir">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <h2>Confirmar Exclusão</h2>
            
            <p>Tem certeza que deseja excluir o cliente <strong><?= htmlspecialchars($cliente['nome']) ?></strong>? Esta ação não pode ser desfeita.</p>
            
            <form method="POST" action="excluir.php" id="form-excluir">
                <input type="hidden" name="id" value="<?= $cliente_id ?>">
                
                <div class="form-actions">
                    <button type="button" class="btn-secondary" id="cancelar-exclusao">
                        <i class="fas fa-times"></i> Cancelar
                    </button>
                    <button type="submit" class="btn-danger" name="excluir">
                        <i class="fas fa-trash"></i> Confirmar Exclusão
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="../../js/admin.js"></script>
    <script src="admin5a.js"></script>
    <script>
        // Modal de exclusão
        const modalExcluir = document.getElementById('modal-excluir');
        const btnExcluir = document.getElementById('btn-excluir');
        const btnCancelarExclusao = document.getElementById('cancelar-exclusao');
        const closeModalExcluir = document.querySelector('#modal-excluir .close-modal');
        
        if (btnExcluir) {
            btnExcluir.addEventListener('click', () => {
                modalExcluir.style.display = 'flex';
                document.body.style.overflow = 'hidden';
            });
        }
        
        if (btnCancelarExclusao) {
            btnCancelarExclusao.addEventListener('click', () => {
                modalExcluir.style.display = 'none';
                document.body.style.overflow = 'auto';
            });
        }
        
        if (closeModalExcluir) {
            closeModalExcluir.addEventListener('click', () => {
                modalExcluir.style.display = 'none';
                document.body.style.overflow = 'auto';
            });
        }
        
        // Fechar modal ao clicar fora
        window.addEventListener('click', (e) => {
            if (e.target === modalExcluir) {
                modalExcluir.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        });
        
        // Animação ao enviar formulário de exclusão
        const formExcluir = document.getElementById('form-excluir');
        if (formExcluir) {
            formExcluir.addEventListener('submit', function() {
                const submitBtn = this.querySelector('button[name="excluir"]');
                if (submitBtn) {
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Excluindo...';
                    submitBtn.disabled = true;
                }
            });
        }
    </script>
</body>
</html>