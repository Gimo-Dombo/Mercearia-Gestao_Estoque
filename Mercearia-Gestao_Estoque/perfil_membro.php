<?php
session_start();
require 'db.php';
require 'auth.php';

// Verificar se é gerente
if ($_SESSION['nivel_acesso'] !== 'gerente' && $_SESSION['nivel_acesso'] !== 'admin') {
    header("Location: acesso_negado.php");
    exit();
}

$membro_id = $_GET['id'] ?? 0;
$gerente_id = $_SESSION['usuario_id'];

// Verificar se o membro pertence à equipe do gerente
$sqlVerificar = "SELECT id FROM usuarios WHERE id = ? AND gerente_id = ?";
$stmtVerificar = $mysqli->prepare($sqlVerificar);
$stmtVerificar->bind_param("ii", $membro_id, $gerente_id);
$stmtVerificar->execute();
$membro_valido = $stmtVerificar->get_result()->fetch_assoc();

if (!$membro_valido) {
    header("Location: acesso_negado.php");
    exit();
}

// Obter informações completas do membro
$sqlMembro = "SELECT 
    u.*,
    COUNT(v.id) as total_vendas,
    SUM(v.total) as valor_total_vendas,
    AVG(v.total) as ticket_medio,
    MAX(v.data_venda) as ultima_venda
FROM usuarios u
LEFT JOIN vendas v ON u.id = v.usuario_id
WHERE u.id = ?
GROUP BY u.id";

$stmtMembro = $mysqli->prepare($sqlMembro);
$stmtMembro->bind_param("i", $membro_id);
$stmtMembro->execute();
$membro = $stmtMembro->get_result()->fetch_assoc();

// Estatísticas do mês atual
$sqlStatsMes = "SELECT 
    COUNT(*) as vendas_mes,
    SUM(total) as valor_mes,
    AVG(total) as ticket_medio_mes,
    COUNT(DISTINCT cliente_id) as clientes_mes
FROM vendas 
WHERE usuario_id = ?
AND MONTH(data_venda) = MONTH(CURRENT_DATE())
AND YEAR(data_venda) = YEAR(CURRENT_DATE())";

$stmtStatsMes = $mysqli->prepare($sqlStatsMes);
$stmtStatsMes->bind_param("i", $membro_id);
$stmtStatsMes->execute();
$stats_mes = $stmtStatsMes->get_result()->fetch_assoc();

// Atividades recentes do membro
$sqlAtividades = "SELECT * FROM atividades 
                 WHERE usuario_id = ? 
                 ORDER BY data_hora DESC 
                 LIMIT 10";
$stmtAtividades = $mysqli->prepare($sqlAtividades);
$stmtAtividades->bind_param("i", $membro_id);
$stmtAtividades->execute();
$atividades = $stmtAtividades->get_result()->fetch_all(MYSQLI_ASSOC);

// Meta do membro (se existir)
$sqlMeta = "SELECT meta FROM metas_usuarios WHERE usuario_id = ? AND mes = MONTH(CURRENT_DATE())";
$stmtMeta = $mysqli->prepare($sqlMeta);
$stmtMeta->bind_param("i", $membro_id);
$stmtMeta->execute();
$meta = $stmtMeta->get_result()->fetch_assoc();

$progresso_meta = $meta ? min(100, ($stats_mes['valor_mes'] / $meta['meta']) * 100) : 0;

// Processar atualização de meta
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['atualizar_meta'])) {
    $nova_meta = floatval(str_replace(['.', ','], ['', '.'], $_POST['meta']));
    
    if ($meta) {
        $sqlUpdateMeta = "UPDATE metas_usuarios SET meta = ? WHERE usuario_id = ? AND mes = MONTH(CURRENT_DATE())";
        $stmtUpdateMeta = $mysqli->prepare($sqlUpdateMeta);
        $stmtUpdateMeta->bind_param("di", $nova_meta, $membro_id);
    } else {
        $sqlUpdateMeta = "INSERT INTO metas_usuarios (usuario_id, mes, ano, meta) VALUES (?, MONTH(CURRENT_DATE()), YEAR(CURRENT_DATE()), ?)";
        $stmtUpdateMeta = $mysqli->prepare($sqlUpdateMeta);
        $stmtUpdateMeta->bind_param("id", $membro_id, $nova_meta);
    }
    
    if ($stmtUpdateMeta->execute()) {
        $sucesso = "Meta atualizada com sucesso!";
        $meta['meta'] = $nova_meta;
        $progresso_meta = min(100, ($stats_mes['valor_mes'] / $nova_meta) * 100);
    } else {
        $erro = "Erro ao atualizar meta";
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil do Membro - Sistema Mercearia</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary-color: #1a73e8;
            --secondary-color: #34a853;
            --warning-color: #f9ab00;
        }

        .page-header {
            background: linear-gradient(135deg, var(--primary-color), #0d62d9);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .profile-container {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }

        .profile-sidebar {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            height: fit-content;
        }

        .profile-main {
            display: flex;
            flex-direction: column;
            gap: 25px;
        }

        .profile-picture {
            text-align: center;
            margin-bottom: 20px;
        }

        .profile-picture img {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .default-avatar {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: var(--primary-color);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 48px;
            margin: 0 auto;
            border: 5px solid white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .profile-info h2 {
            margin-bottom: 15px;
            text-align: center;
        }

        .info-item {
            display: flex;
            justify-content: between;
            margin-bottom: 10px;
            padding: 8px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .info-label {
            font-weight: 500;
            color: #666;
            flex: 1;
        }

        .info-value {
            flex: 1;
            text-align: right;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }

        .stat-card {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
        }

        .stat-value {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 12px;
            color: #666;
        }

        .grid-section {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        }

        .meta-section {
            background: linear-gradient(135deg, #fff8e6, #ffeaa7);
            border-left: 4px solid var(--warning-color);
        }

        .progress-bar {
            height: 12px;
            background: #e1e5e9;
            border-radius: 6px;
            overflow: hidden;
            margin: 15px 0;
        }

        .progress {
            height: 100%;
            background: var(--primary-color);
            border-radius: 6px;
            transition: width 0.5s ease;
        }

        .activities-list {
            max-height: 400px;
            overflow-y: auto;
        }

        .activity-item {
            display: flex;
            align-items: center;
            padding: 12px;
            border-bottom: 1px solid #e1e5e9;
            transition: background 0.3s ease;
        }

        .activity-item:hover {
            background: #f8f9fa;
        }

        .activity-icon {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: var(--primary-color);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            margin-right: 12px;
            font-size: 14px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .btn-primary { background: var(--primary-color); color: white; }
        .btn-secondary { background: #6c757d; color: white; }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 3px 8px rgba(0,0,0,0.2);
        }

        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 500;
        }

        .status-active { background: #e6f4ea; color: var(--secondary-color); }
        .status-inactive { background: #fef7e0; color: var(--warning-color); }

        @media (max-width: 768px) {
            .profile-container {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: 1fr 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header_gerente.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-user-tie"></i> Perfil do Membro</h1>
            <p>Informações detalhadas e desempenho do membro da equipe</p>
        </div>

        <?php if (isset($sucesso)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?= $sucesso ?>
            </div>
        <?php endif; ?>

        <?php if (isset($erro)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i> <?= $erro ?>
            </div>
        <?php endif; ?>

        <div class="profile-container">
            <!-- Sidebar -->
            <div class="profile-sidebar">
                <div class="profile-picture">
                    <?php if (!empty($membro['foto_perfil'])): ?>
                        <img src="<?= htmlspecialchars($membro['foto_perfil']) ?>" alt="Foto de Perfil">
                    <?php else: ?>
                        <div class="default-avatar">
                            <i class="fas fa-user"></i>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="profile-info">
                    <h2><?= htmlspecialchars($membro['nome']) ?></h2>
                    
                    <div class="info-item">
                        <span class="info-label">Status:</span>
                        <span class="info-value">
                            <span class="status-badge status-<?= $membro['ativo'] ? 'active' : 'inactive' ?>">
                                <?= $membro['ativo'] ? 'Ativo' : 'Inativo' ?>
                            </span>
                        </span>
                    </div>

                    <div class="info-item">
                        <span class="info-label">Email:</span>
                        <span class="info-value"><?= htmlspecialchars($membro['email']) ?></span>
                    </div>

                    <div class="info-item">
                        <span class="info-label">Telefone:</span>
                        <span class="info-value"><?= $membro['telefone'] ?: 'Não informado' ?></span>
                    </div>

                    <div class="info-item">
                        <span class="info-label">Nível:</span>
                        <span class="info-value"><?= ucfirst($membro['nivel_acesso']) ?></span>
                    </div>

                    <div class="info-item">
                        <span class="info-label">Cadastro:</span>
                        <span class="info-value"><?= date('d/m/Y', strtotime($membro['data_cadastro'])) ?></span>
                    </div>

                    <div class="info-item">
                        <span class="info-label">Último Login:</span>
                        <span class="info-value">
                            <?= $membro['ultimo_login'] ? date('d/m/Y H:i', strtotime($membro['ultimo_login'])) : 'Nunca' ?>
                        </span>
                    </div>

                    <?php if ($membro['apelido']): ?>
                    <div class="info-item">
                        <span class="info-label">Apelido:</span>
                        <span class="info-value"><?= htmlspecialchars($membro['apelido']) ?></span>
                    </div>
                    <?php endif; ?>

                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-value"><?= $membro['total_vendas'] ?></div>
                            <div class="stat-label">Vendas Total</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-value">MZN <?= number_format($membro['valor_total_vendas'] ?? 0, 0, ',', '.') ?></div>
                            <div class="stat-label">Valor Total</div>
                        </div>
                    </div>

                    <div style="text-align: center; margin-top: 20px;">
                        <a href="vendas_membro.php?id=<?= $membro_id ?>" class="btn btn-primary">
                            <i class="fas fa-chart-bar"></i> Ver Vendas
                        </a>
                    </div>
                </div>
            </div>

            <!-- Conteúdo Principal -->
            <div class="profile-main">
                <!-- Meta do Mês -->
                <div class="grid-section meta-section">
                    <h3><i class="fas fa-bullseye"></i> Meta do Mês</h3>
                    <form method="POST" style="display: flex; gap: 15px; align-items: end;">
                        <div style="flex: 1;">
                            <label>Definir Meta (MZN)</label>
                            <input type="text" name="meta" class="form-control" 
                                   value="<?= number_format($meta['meta'] ?? 0, 2, ',', '.') ?>"
                                   placeholder="0,00">
                        </div>
                        <div>
                            <button type="submit" name="atualizar_meta" class="btn btn-primary">
                                <i class="fas fa-save"></i> Atualizar
                            </button>
                        </div>
                    </form>

                    <?php if ($meta): ?>
                    <div style="margin-top: 20px;">
                        <div style="display: flex; justify-content: between; margin-bottom: 8px;">
                            <span>Progresso: <?= number_format($progresso_meta, 1) ?>%</span>
                            <span>MZN <?= number_format($stats_mes['valor_mes'] ?? 0, 2, ',', '.') ?> / <?= number_format($meta['meta'], 2, ',', '.') ?></span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress" style="width: <?= $progresso_meta ?>%"></div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Estatísticas do Mês -->
                <div class="grid-section">
                    <h3><i class="fas fa-chart-line"></i> Desempenho do Mês</h3>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-value"><?= $stats_mes['vendas_mes'] ?? 0 ?></div>
                            <div class="stat-label">Vendas Realizadas</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-value">MZN <?= number_format($stats_mes['valor_mes'] ?? 0, 2, ',', '.') ?></div>
                            <div class="stat-label">Valor Vendido</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-value">MZN <?= number_format($stats_mes['ticket_medio_mes'] ?? 0, 2, ',', '.') ?></div>
                            <div class="stat-label">Ticket Médio</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-value"><?= $stats_mes['clientes_mes'] ?? 0 ?></div>
                            <div class="stat-label">Clientes Atendidos</div>
                        </div>
                    </div>

                    <div style="margin-top: 20px;">
                        <small style="color: #666;">
                            <i class="fas fa-info-circle"></i>
                            Última venda: <?= $membro['ultima_venda'] ? date('d/m/Y H:i', strtotime($membro['ultima_venda'])) : 'Nenhuma venda' ?>
                        </small>
                    </div>
                </div>

                <!-- Informações Pessoais -->
                <div class="grid-section">
                    <h3><i class="fas fa-info-circle"></i> Informações Pessoais</h3>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div>
                            <h4>Dados Pessoais</h4>
                            <div class="info-item">
                                <span class="info-label">Data Nascimento:</span>
                                <span class="info-value"><?= $membro['data_nascimento'] ? date('d/m/Y', strtotime($membro['data_nascimento'])) : 'Não informada' ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Sexo:</span>
                                <span class="info-value"><?= $membro['sexo'] ? ucfirst($membro['sexo']) : 'Não informado' ?></span>
                            </div>
                        </div>
                        
                        <div>
                            <h4>Localização</h4>
                            <div class="info-item">
                                <span class="info-label">País:</span>
                                <span class="info-value"><?= $membro['pais'] ?: 'Não informado' ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Província:</span>
                                <span class="info-value"><?= $membro['provincia'] ?: 'Não informada' ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Distrito:</span>
                                <span class="info-value"><?= $membro['distrito'] ?: 'Não informado' ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Bairro:</span>
                                <span class="info-value"><?= $membro['bairro'] ?: 'Não informado' ?></span>
                            </div>
                        </div>
                    </div>

                    <?php if ($membro['biografia']): ?>
                    <div style="margin-top: 20px;">
                        <h4>Biografia</h4>
                        <p style="color: #666; line-height: 1.5;"><?= htmlspecialchars($membro['biografia']) ?></p>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Atividades Recentes -->
                <div class="grid-section">
                    <h3><i class="fas fa-history"></i> Atividades Recentes</h3>
                    <div class="activities-list">
                        <?php if (!empty($atividades)): ?>
                            <?php foreach ($atividades as $atividade): ?>
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <?php 
                                    $icon = 'fa-info-circle';
                                    if (strpos($atividade['acao'], 'login') !== false) $icon = 'fa-sign-in-alt';
                                    elseif (strpos($atividade['acao'], 'logout') !== false) $icon = 'fa-sign-out-alt';
                                    elseif (strpos($atividade['acao'], 'venda') !== false) $icon = 'fa-shopping-cart';
                                    elseif (strpos($atividade['acao'], 'atualizou') !== false) $icon = 'fa-edit';
                                    ?>
                                    <i class="fas <?= $icon ?>"></i>
                                </div>
                                <div style="flex: 1;">
                                    <p style="margin: 0; font-size: 14px;"><?= htmlspecialchars($atividade['acao']) ?></p>
                                    <small style="color: #666;"><?= date('d/m/Y H:i', strtotime($atividade['data_hora'])) ?></small>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="text-align: center; color: #666; padding: 20px;">
                                Nenhuma atividade registrada
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Ações -->
        <div style="text-align: center; margin-top: 30px;">
            <a href="gerenciar_equipe.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Voltar para Equipe
            </a>
            <a href="vendas_membro.php?id=<?= $membro_id ?>" class="btn btn-primary">
                <i class="fas fa-chart-bar"></i> Ver Relatório de Vendas
            </a>
        </div>
    </div>

    <script>
        // Formatação da meta
        document.querySelector('input[name="meta"]')?.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            value = (value / 100).toLocaleString('pt-BR', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
            e.target.value = value;
        });

        // Animações de entrada
        document.addEventListener('DOMContentLoaded', function() {
            const elements = document.querySelectorAll('.grid-section, .profile-sidebar');
            elements.forEach((element, index) => {
                element.style.opacity = '0';
                element.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    element.style.transition = 'all 0.5s ease';
                    element.style.opacity = '1';
                    element.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>