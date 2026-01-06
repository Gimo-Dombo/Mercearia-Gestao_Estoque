<?php
session_start();
require 'db.php';
require 'auth.php';

// Verificar se é gerente
if ($_SESSION['nivel_acesso'] !== 'gerente' && $_SESSION['nivel_acesso'] !== 'admin') {
    header("Location: acesso_negado.php");
    exit();
}

$gerente_id = $_SESSION['usuario_id'];
$sucesso = '';
$erro = '';

// Obter estatísticas da equipe
$sqlEstatisticas = "SELECT 
    COUNT(*) as total_membros,
    SUM(CASE WHEN u.ativo = 1 THEN 1 ELSE 0 END) as membros_ativos,
    AVG(stats.total_vendas_mes) as media_vendas_mes,
    SUM(stats.valor_vendas_mes) as valor_total_mes
FROM usuarios u
LEFT JOIN (
    SELECT usuario_id, 
           COUNT(*) as total_vendas_mes,
           SUM(total) as valor_vendas_mes
    FROM vendas 
    WHERE MONTH(data_venda) = MONTH(CURRENT_DATE())
    GROUP BY usuario_id
) stats ON u.id = stats.usuario_id
WHERE u.gerente_id = ?";

$stmtStats = $mysqli->prepare($sqlEstatisticas);
$stmtStats->bind_param("i", $gerente_id);
$stmtStats->execute();
$estatisticas_equipe = $stmtStats->get_result()->fetch_assoc();

// Obter membros da equipe com estatísticas detalhadas
$sqlEquipe = "SELECT 
    u.id, u.nome, u.email, u.data_cadastro, u.ativo, u.foto_perfil, u.telefone,
    u.nivel_acesso, u.ultimo_login,
    COALESCE(stats_mes.total_vendas, 0) as total_vendas_mes,
    COALESCE(stats_mes.valor_vendas, 0) as valor_vendas_mes,
    COALESCE(stats_mes.ticket_medio, 0) as ticket_medio_mes,
    COALESCE(stats_semana.total_vendas, 0) as total_vendas_semana,
    COALESCE(stats_total.total_vendas, 0) as total_vendas_total,
    COALESCE(stats_total.valor_vendas, 0) as valor_vendas_total
FROM usuarios u
LEFT JOIN (
    SELECT usuario_id, 
           COUNT(*) as total_vendas,
           SUM(total) as valor_vendas,
           AVG(total) as ticket_medio
    FROM vendas 
    WHERE MONTH(data_venda) = MONTH(CURRENT_DATE())
    AND YEAR(data_venda) = YEAR(CURRENT_DATE())
    GROUP BY usuario_id
) stats_mes ON u.id = stats_mes.usuario_id
LEFT JOIN (
    SELECT usuario_id, COUNT(*) as total_vendas
    FROM vendas 
    WHERE data_venda >= DATE_SUB(CURRENT_DATE(), INTERVAL 7 DAY)
    GROUP BY usuario_id
) stats_semana ON u.id = stats_semana.usuario_id
LEFT JOIN (
    SELECT usuario_id, 
           COUNT(*) as total_vendas,
           SUM(total) as valor_vendas
    FROM vendas 
    GROUP BY usuario_id
) stats_total ON u.id = stats_total.usuario_id
WHERE u.gerente_id = ?
ORDER BY u.ativo DESC, valor_vendas_mes DESC";

$stmtEquipe = $mysqli->prepare($sqlEquipe);
$stmtEquipe->bind_param("i", $gerente_id);
$stmtEquipe->execute();
$equipe = $stmtEquipe->get_result()->fetch_all(MYSQLI_ASSOC);

// Processar formulário de adicionar membro
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['adicionar_membro'])) {
        $email = $mysqli->real_escape_string($_POST['email']);
        
        // Verificar se usuário existe e não está em outra equipe
        $sqlUsuario = "SELECT id, nome, gerente_id FROM usuarios WHERE email = ?";
        $stmtUsuario = $mysqli->prepare($sqlUsuario);
        $stmtUsuario->bind_param("s", $email);
        $stmtUsuario->execute();
        $usuario = $stmtUsuario->get_result()->fetch_assoc();
        
        if ($usuario) {
            if ($usuario['gerente_id'] && $usuario['gerente_id'] != $gerente_id) {
                $erro = "Este usuário já pertence a outra equipe";
            } else {
                $sqlUpdate = "UPDATE usuarios SET gerente_id = ? WHERE id = ?";
                $stmtUpdate = $mysqli->prepare($sqlUpdate);
                $stmtUpdate->bind_param("ii", $gerente_id, $usuario['id']);
                
                if ($stmtUpdate->execute()) {
                    // Registrar atividade
                    registrarAtividade($mysqli, $gerente_id, "adicionou {$usuario['nome']} à equipe");
                    $sucesso = "Membro {$usuario['nome']} adicionado com sucesso!";
                } else {
                    $erro = "Erro ao adicionar membro à equipe";
                }
            }
        } else {
            $erro = "Usuário não encontrado";
        }
    }
    
    // Ativar/desativar membro
    if (isset($_POST['toggle_status'])) {
        $membro_id = $_POST['membro_id'];
        $acao = $_POST['acao'];
        
        $sqlToggle = "UPDATE usuarios SET ativo = ? WHERE id = ? AND gerente_id = ?";
        $stmtToggle = $mysqli->prepare($sqlToggle);
        $novo_status = $acao === 'ativar' ? 1 : 0;
        $stmtToggle->bind_param("iii", $novo_status, $membro_id, $gerente_id);
        
        if ($stmtToggle->execute()) {
            $sucesso = $acao === 'ativar' ? "Membro ativado com sucesso!" : "Membro desativado com sucesso!";
        } else {
            $erro = "Erro ao atualizar status do membro";
        }
    }
    
    // Remover membro da equipe
    if (isset($_POST['remover_membro'])) {
        $membro_id = $_POST['membro_id'];
        
        $sqlRemover = "UPDATE usuarios SET gerente_id = NULL WHERE id = ? AND gerente_id = ?";
        $stmtRemover = $mysqli->prepare($sqlRemover);
        $stmtRemover->bind_param("ii", $membro_id, $gerente_id);
        
        if ($stmtRemover->execute()) {
            $sucesso = "Membro removido da equipe com sucesso!";
        } else {
            $erro = "Erro ao remover membro da equipe";
        }
    }
}

function registrarAtividade($mysqli, $usuario_id, $acao) {
    $query = "INSERT INTO atividades (usuario_id, acao) VALUES (?, ?)";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("is", $usuario_id, $acao);
    $stmt->execute();
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Equipe - Sistema Mercearia</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/mobile.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary-color: #1a73e8;
            --secondary-color: #34a853;
            --warning-color: #f9ab00;
            --danger-color: #ea4335;
            --info-color: #17a2b8;
        }

        .page-header {
            background: linear-gradient(135deg, var(--primary-color), #0d62d9);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            text-align: center;
            border-left: 4px solid var(--primary-color);
        }

        .stat-card.success { border-left-color: var(--secondary-color); }
        .stat-card.warning { border-left-color: var(--warning-color); }
        .stat-card.info { border-left-color: var(--info-color); }

        .stat-value {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 14px;
            color: #666;
        }

        .add-member-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            margin-bottom: 30px;
        }

        .team-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .member-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            border: 1px solid #e1e5e9;
            transition: all 0.3s ease;
            position: relative;
        }

        .member-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }

        .member-card.inactive {
            opacity: 0.6;
            background: #f8f9fa;
        }

        .member-header {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }

        .member-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 15px;
            border: 3px solid #e1e5e9;
        }

        .default-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: var(--primary-color);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
            margin-right: 15px;
            border: 3px solid #e1e5e9;
        }

        .member-info h3 {
            margin-bottom: 5px;
            font-size: 16px;
        }

        .member-info p {
            color: #666;
            font-size: 14px;
            margin: 0;
        }

        .member-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 15px;
        }

        .stat-item {
            text-align: center;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 8px;
        }

        .stat-number {
            font-weight: 600;
            color: var(--primary-color);
            display: block;
            font-size: 18px;
        }

        .stat-text {
            font-size: 12px;
            color: #666;
        }

        .member-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 8px 12px;
            border: none;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .btn-sm {
            padding: 6px 10px;
            font-size: 11px;
        }

        .btn-primary { background: var(--primary-color); color: white; }
        .btn-success { background: var(--secondary-color); color: white; }
        .btn-warning { background: var(--warning-color); color: white; }
        .btn-danger { background: var(--danger-color); color: white; }
        .btn-secondary { background: #6c757d; color: white; }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 3px 8px rgba(0,0,0,0.2);
        }

        .status-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-active { background: #e6f4ea; color: var(--secondary-color); }
        .status-inactive { background: #fef7e0; color: var(--warning-color); }

        .search-box {
            position: relative;
            margin-bottom: 20px;
        }

        .search-box input {
            padding-left: 40px;
        }

        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #666;
        }

        .filters {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .filter-btn {
            padding: 8px 16px;
            border: 1px solid #e1e5e9;
            background: white;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .filter-btn.active {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #666;
        }

        .empty-state i {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.3;
        }

        @media (max-width: 768px) {
            .team-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: 1fr 1fr;
            }
            
            .member-stats {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header_gerente.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-users-cog"></i> Gerenciar Equipe</h1>
            <p>Gerencie os membros da sua equipe e acompanhe o desempenho</p>
        </div>

        <?php if ($sucesso): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?= $sucesso ?>
            </div>
        <?php endif; ?>

        <?php if ($erro): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i> <?= $erro ?>
            </div>
        <?php endif; ?>

        <!-- Estatísticas da Equipe -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?= $estatisticas_equipe['total_membros'] ?></div>
                <div class="stat-label">Total de Membros</div>
            </div>
            <div class="stat-card success">
                <div class="stat-value"><?= $estatisticas_equipe['membros_ativos'] ?></div>
                <div class="stat-label">Membros Ativos</div>
            </div>
            <div class="stat-card warning">
                <div class="stat-value"><?= number_format($estatisticas_equipe['media_vendas_mes'] ?? 0, 0) ?></div>
                <div class="stat-label">Vendas/Membro (Mês)</div>
            </div>
            <div class="stat-card info">
                <div class="stat-value">MZN <?= number_format($estatisticas_equipe['valor_total_mes'] ?? 0, 2, ',', '.') ?></div>
                <div class="stat-label">Faturamento Total (Mês)</div>
            </div>
        </div>

        <!-- Adicionar Membro -->
        <div class="add-member-card">
            <h2><i class="fas fa-user-plus"></i> Adicionar Novo Membro</h2>
            <form method="POST" id="form-adicionar">
                <div class="form-row" style="display: flex; gap: 15px; align-items: end;">
                    <div class="form-group" style="flex: 1;">
                        <label for="email">E-mail do Usuário</label>
                        <input type="email" id="email" name="email" class="form-control" 
                               placeholder="Digite o e-mail do usuário" required>
                    </div>
                    <div class="form-group">
                        <button type="submit" name="adicionar_membro" class="btn btn-primary">
                            <i class="fas fa-user-plus"></i> Adicionar à Equipe
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Filtros e Busca -->
        <div class="filters">
            <button class="filter-btn active" data-filter="all">Todos</button>
            <button class="filter-btn" data-filter="active">Ativos</button>
            <button class="filter-btn" data-filter="inactive">Inativos</button>
            <button class="filter-btn" data-filter="top">Top Performers</button>
        </div>

        <div class="search-box">
            <i class="fas fa-search"></i>
            <input type="text" id="search-members" class="form-control" placeholder="Buscar membros...">
        </div>

        <!-- Lista de Membros -->
        <div class="team-grid" id="team-container">
            <?php if (empty($equipe)): ?>
                <div class="empty-state">
                    <i class="fas fa-users"></i>
                    <h3>Nenhum membro na equipe</h3>
                    <p>Adicione membros à sua equipe para começar</p>
                </div>
            <?php else: ?>
                <?php foreach ($equipe as $membro): ?>
                    <div class="member-card <?= $membro['ativo'] ? '' : 'inactive' ?>" 
                         data-status="<?= $membro['ativo'] ? 'active' : 'inactive' ?>"
                         data-performance="<?= $membro['valor_vendas_mes'] > 1000 ? 'top' : 'normal' ?>">
                        
                        <span class="status-badge status-<?= $membro['ativo'] ? 'active' : 'inactive' ?>">
                            <?= $membro['ativo'] ? 'Ativo' : 'Inativo' ?>
                        </span>
                        
                        <div class="member-header">
                            <?php if (!empty($membro['foto_perfil'])): ?>
                                <img src="<?= htmlspecialchars($membro['foto_perfil']) ?>" alt="Avatar" class="member-avatar">
                            <?php else: ?>
                                <div class="default-avatar">
                                    <i class="fas fa-user"></i>
                                </div>
                            <?php endif; ?>
                            <div class="member-info">
                                <h3><?= htmlspecialchars($membro['nome']) ?></h3>
                                <p><?= htmlspecialchars($membro['email']) ?></p>
                                <small style="color: #666;">
                                    <?= ucfirst($membro['nivel_acesso']) ?> | 
                                    Último login: <?= $membro['ultimo_login'] ? date('d/m/Y', strtotime($membro['ultimo_login'])) : 'Nunca' ?>
                                </small>
                            </div>
                        </div>

                        <div class="member-stats">
                            <div class="stat-item">
                                <span class="stat-number"><?= $membro['total_vendas_mes'] ?></span>
                                <span class="stat-text">Vendas (Mês)</span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-number">MZN <?= number_format($membro['valor_vendas_mes'], 0, ',', '.') ?></span>
                                <span class="stat-text">Valor (Mês)</span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-number"><?= $membro['total_vendas_semana'] ?></span>
                                <span class="stat-text">Vendas (Semana)</span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-number">MZN <?= number_format($membro['ticket_medio_mes'], 0, ',', '.') ?></span>
                                <span class="stat-text">Ticket Médio</span>
                            </div>
                        </div>

                        <div class="member-actions">
                            <a href="perfil_membro.php?id=<?= $membro['id'] ?>" class="btn btn-primary btn-sm">
                                <i class="fas fa-eye"></i> Ver
                            </a>
                            <a href="vendas_membro.php?id=<?= $membro['id'] ?>" class="btn btn-secondary btn-sm">
                                <i class="fas fa-chart-bar"></i> Vendas
                            </a>
                            
                            <?php if ($membro['ativo']): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="membro_id" value="<?= $membro['id'] ?>">
                                    <input type="hidden" name="acao" value="desativar">
                                    <button type="submit" name="toggle_status" class="btn btn-warning btn-sm">
                                        <i class="fas fa-pause"></i> Desativar
                                    </button>
                                </form>
                            <?php else: ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="membro_id" value="<?= $membro['id'] ?>">
                                    <input type="hidden" name="acao" value="ativar">
                                    <button type="submit" name="toggle_status" class="btn btn-success btn-sm">
                                        <i class="fas fa-play"></i> Ativar
                                    </button>
                                </form>
                            <?php endif; ?>
                            
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Tem certeza que deseja remover este membro da equipe?')">
                                <input type="hidden" name="membro_id" value="<?= $membro['id'] ?>">
                                <button type="submit" name="remover_membro" class="btn btn-danger btn-sm">
                                    <i class="fas fa-user-minus"></i> Remover
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        // Filtros
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                // Remover active de todos
                document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
                // Adicionar active ao clicado
                this.classList.add('active');
                
                const filter = this.dataset.filter;
                filterMembers(filter);
            });
        });

        function filterMembers(filter) {
            const members = document.querySelectorAll('.member-card');
            
            members.forEach(member => {
                const status = member.dataset.status;
                const performance = member.dataset.performance;
                
                let show = false;
                
                switch(filter) {
                    case 'all':
                        show = true;
                        break;
                    case 'active':
                        show = status === 'active';
                        break;
                    case 'inactive':
                        show = status === 'inactive';
                        break;
                    case 'top':
                        show = performance === 'top';
                        break;
                }
                
                member.style.display = show ? 'block' : 'none';
            });
        }

        // Busca em tempo real
        document.getElementById('search-members').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const members = document.querySelectorAll('.member-card');
            
            members.forEach(member => {
                const nome = member.querySelector('h3').textContent.toLowerCase();
                const email = member.querySelector('p').textContent.toLowerCase();
                
                if (nome.includes(searchTerm) || email.includes(searchTerm)) {
                    member.style.display = 'block';
                } else {
                    member.style.display = 'none';
                }
            });
        });

        // Validação do formulário
        document.getElementById('form-adicionar').addEventListener('submit', function(e) {
            const email = document.getElementById('email').value;
            if (!email.includes('@')) {
                e.preventDefault();
                alert('Por favor, insira um e-mail válido.');
            }
        });

        // Animações de entrada
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.member-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    card.style.transition = 'all 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });

        // Atualização automática
        setInterval(function() {
            // Aqui você pode adicionar uma atualização AJAX dos dados
            console.log('Atualizando dados da equipe...');
        }, 30000);
    </script>
</body>
</html>