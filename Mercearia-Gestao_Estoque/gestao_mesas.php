<?php
session_start();
require 'db.php';
require 'auth.php';

// Verificar se o usuário é funcionário/admin
if (!in_array($_SESSION['nivel_acesso'], ['admin', 'funcionario'])) {
    header("Location: acesso_negado.php");
    exit();
}

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['adicionar_mesa'])) {
        $numero = $mysqli->real_escape_string($_POST['numero']);
        $capacidade = intval($_POST['capacidade']);
        $localizacao = $mysqli->real_escape_string($_POST['localizacao']);
        $descricao = $mysqli->real_escape_string($_POST['descricao'] ?? '');
        
        // Verificar se o número da mesa já existe
        $mesa_existente = $mysqli->query("SELECT id FROM mesas WHERE numero = '$numero'")->fetch_assoc();
        
        if ($mesa_existente) {
            $erro = "Já existe uma mesa com este número.";
        } else {
            $mysqli->query("
                INSERT INTO mesas (numero, capacidade, localizacao, descricao)
                VALUES ('$numero', $capacidade, '$localizacao', '$descricao')
            ");
            $sucesso = "Mesa adicionada com sucesso!";
        }
        
    } elseif (isset($_POST['editar_mesa'])) {
        $mesa_id = intval($_POST['mesa_id']);
        $numero = $mysqli->real_escape_string($_POST['numero']);
        $capacidade = intval($_POST['capacidade']);
        $localizacao = $mysqli->real_escape_string($_POST['localizacao']);
        $descricao = $mysqli->real_escape_string($_POST['descricao'] ?? '');
        
        $mysqli->query("
            UPDATE mesas 
            SET numero = '$numero', capacidade = $capacidade, localizacao = '$localizacao', descricao = '$descricao'
            WHERE id = $mesa_id
        ");
        $sucesso = "Mesa atualizada com sucesso!";
        
    } elseif (isset($_POST['excluir_mesa'])) {
        $mesa_id = intval($_POST['mesa_id']);
        
        // Verificar se a mesa tem pedidos ativos
        $pedidos_ativos = $mysqli->query("SELECT id FROM pedidos WHERE mesa_id = $mesa_id AND status = 'ativo'")->fetch_assoc();
        
        if ($pedidos_ativos) {
            $erro = "Não é possível excluir uma mesa com pedidos ativos.";
        } else {
            $mysqli->query("DELETE FROM mesas WHERE id = $mesa_id");
            $sucesso = "Mesa excluída com sucesso!";
        }
    }
}

// Obter mesas
$mesas = $mysqli->query("
    SELECT m.*, 
           (SELECT COUNT(*) FROM pedidos p WHERE p.mesa_id = m.id AND p.status = 'ativo') as pedidos_ativos,
           (SELECT COUNT(*) FROM pedidos p WHERE p.mesa_id = m.id) as total_pedidos
    FROM mesas m 
    ORDER BY m.numero
")->fetch_all(MYSQLI_ASSOC);

// Estatísticas
$estatisticas = $mysqli->query("
    SELECT 
        COUNT(*) as total_mesas,
        SUM(CASE WHEN status = 'ocupada' THEN 1 ELSE 0 END) as mesas_ocupadas,
        SUM(CASE WHEN status = 'disponivel' THEN 1 ELSE 0 END) as mesas_disponiveis,
        SUM(CASE WHEN status = 'reservada' THEN 1 ELSE 0 END) as mesas_reservadas
    FROM mesas
")->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Mesas - Sistema Mercearia</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/gestao_mesas.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header_funcionario.php'; ?>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-chair"></i> Gestão de Mesas</h1>
            <p>Gerencie as mesas do estabelecimento</p>
        </div>

        <?php if (isset($sucesso)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?= $sucesso ?>
        </div>
        <?php endif; ?>

        <?php if (isset($erro)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i> <?= $erro ?>
        </div>
        <?php endif; ?>

        <!-- Estatísticas -->
        <div class="stats-cards">
            <div class="stat-card">
                <div class="stat-icon total">
                    <i class="fas fa-chair"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $estatisticas['total_mesas'] ?></h3>
                    <p>Total de Mesas</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon available">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $estatisticas['mesas_disponiveis'] ?></h3>
                    <p>Disponíveis</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon occupied">
                    <i class="fas fa-utensils"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $estatisticas['mesas_ocupadas'] ?></h3>
                    <p>Ocupadas</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon reserved">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $estatisticas['mesas_reservadas'] ?></h3>
                    <p>Reservadas</p>
                </div>
            </div>
        </div>

        <div class="content-header">
            <div class="header-actions">
                <button class="btn btn-primary" onclick="abrirModalAdicionar()">
                    <i class="fas fa-plus"></i> Nova Mesa
                </button>
                <div class="view-controls">
                    <button class="btn-view active" data-view="grid">
                        <i class="fas fa-th"></i>
                    </button>
                    <button class="btn-view" data-view="list">
                        <i class="fas fa-list"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Grid de Mesas -->
        <div class="mesas-container" id="mesasView">
            <div class="mesas-grid" id="mesasGrid">
                <?php foreach ($mesas as $mesa): ?>
                <div class="mesa-card <?= $mesa['pedidos_ativos'] > 0 ? 'ocupada' : strtolower($mesa['status']) ?>" 
                     data-mesa-id="<?= $mesa['id'] ?>">
                    <div class="mesa-header">
                        <div class="mesa-status"></div>
                        <h3>Mesa <?= $mesa['numero'] ?></h3>
                        <div class="mesa-actions">
                            <button class="btn-icon" onclick="editarMesa(<?= $mesa['id'] ?>)">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn-icon danger" onclick="excluirMesa(<?= $mesa['id'] ?>)">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="mesa-info">
                        <div class="info-item">
                            <i class="fas fa-users"></i>
                            <span><?= $mesa['capacidade'] ?> lugares</span>
                        </div>
                        <div class="info-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <span><?= $mesa['localizacao'] ?></span>
                        </div>
                        <?php if ($mesa['pedidos_ativos'] > 0): ?>
                        <div class="info-item">
                            <i class="fas fa-concierge-bell"></i>
                            <span class="pedidos-ativos"><?= $mesa['pedidos_ativos'] ?> pedido(s) ativo(s)</span>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mesa-footer">
                        <div class="mesa-stats">
                            <span class="stat"><?= $mesa['total_pedidos'] ?> pedidos totais</span>
                        </div>
                        <div class="mesa-status-text">
                            <?php 
                            $status_text = [
                                'disponivel' => 'Disponível',
                                'ocupada' => 'Ocupada',
                                'reservada' => 'Reservada',
                                'manutencao' => 'Manutenção'
                            ];
                            echo $status_text[strtolower($mesa['status'])] ?? 'Desconhecido';
                            ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Vista de Lista (oculta por padrão) -->
            <div class="mesas-list" id="mesasList" style="display: none;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Número</th>
                            <th>Capacidade</th>
                            <th>Localização</th>
                            <th>Status</th>
                            <th>Pedidos Ativos</th>
                            <th>Total Pedidos</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($mesas as $mesa): ?>
                        <tr>
                            <td>
                                <strong>Mesa <?= $mesa['numero'] ?></strong>
                                <?php if ($mesa['descricao']): ?>
                                <br><small><?= $mesa['descricao'] ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?= $mesa['capacidade'] ?> lugares</td>
                            <td><?= $mesa['localizacao'] ?></td>
                            <td>
                                <span class="status-badge status-<?= strtolower($mesa['status']) ?>">
                                    <?= $mesa['status'] ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($mesa['pedidos_ativos'] > 0): ?>
                                <span class="badge warning"><?= $mesa['pedidos_ativos'] ?> ativo(s)</span>
                                <?php else: ?>
                                <span class="badge success">Nenhum</span>
                                <?php endif; ?>
                            </td>
                            <td><?= $mesa['total_pedidos'] ?></td>
                            <td>
                                <div class="action-buttons">
                                    <button class="btn-icon" onclick="editarMesa(<?= $mesa['id'] ?>)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn-icon danger" onclick="excluirMesa(<?= $mesa['id'] ?>)">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Adicionar/Editar Mesa -->
    <div id="modalMesa" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">Adicionar Nova Mesa</h3>
                <span class="close">&times;</span>
            </div>
            <form method="POST" id="formMesa">
                <input type="hidden" id="mesa_id" name="mesa_id">
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="numero">Número da Mesa *</label>
                            <input type="text" id="numero" name="numero" required 
                                   placeholder="Ex: M01, 1, A1">
                        </div>
                        <div class="form-group">
                            <label for="capacidade">Capacidade *</label>
                            <input type="number" id="capacidade" name="capacidade" 
                                   min="1" max="20" value="4" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="localizacao">Localização *</label>
                        <select id="localizacao" name="localizacao" required>
                            <option value="">Selecionar localização</option>
                            <option value="Área Interna">Área Interna</option>
                            <option value="Área Externa">Área Externa</option>
                            <option value="Terraço">Terraço</option>
                            <option value="Varanda">Varanda</option>
                            <option value="Jardim">Jardim</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="descricao">Descrição (Opcional)</label>
                        <textarea id="descricao" name="descricao" 
                                  placeholder="Informações adicionais sobre a mesa..." 
                                  rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="fecharModal()">Cancelar</button>
                    <button type="submit" class="btn btn-primary" name="adicionar_mesa" id="submitBtn">
                        Adicionar Mesa
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal de Confirmação de Exclusão -->
    <div id="modalConfirmar" class="modal">
        <div class="modal-content confirm-modal">
            <div class="modal-header">
                <h3>Confirmar Exclusão</h3>
            </div>
            <div class="modal-body">
                <p>Tem certeza que deseja excluir esta mesa?</p>
                <p class="warning-text">Esta ação não pode ser desfeita.</p>
            </div>
            <div class="modal-footer">
                <form method="POST" id="formExcluir">
                    <input type="hidden" id="excluir_mesa_id" name="mesa_id">
                    <button type="button" class="btn btn-secondary" onclick="fecharModalConfirmar()">Cancelar</button>
                    <button type="submit" class="btn btn-danger" name="excluir_mesa">Excluir</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Controles de vista
        document.querySelectorAll('.btn-view').forEach(btn => {
            btn.addEventListener('click', function() {
                const view = this.getAttribute('data-view');
                
                // Atualizar botões ativos
                document.querySelectorAll('.btn-view').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                // Mostrar vista selecionada
                if (view === 'grid') {
                    document.getElementById('mesasGrid').style.display = 'grid';
                    document.getElementById('mesasList').style.display = 'none';
                } else {
                    document.getElementById('mesasGrid').style.display = 'none';
                    document.getElementById('mesasList').style.display = 'block';
                }
            });
        });

        // Modal functions
        function abrirModalAdicionar() {
            document.getElementById('modalTitle').textContent = 'Adicionar Nova Mesa';
            document.getElementById('submitBtn').textContent = 'Adicionar Mesa';
            document.getElementById('submitBtn').name = 'adicionar_mesa';
            document.getElementById('formMesa').reset();
            document.getElementById('mesa_id').value = '';
            document.getElementById('modalMesa').style.display = 'block';
        }

        function editarMesa(mesaId) {
            // Buscar dados da mesa via AJAX
            fetch(`ajax_detalhes_mesa.php?id=${mesaId}`)
                .then(response => response.json())
                .then(mesa => {
                    document.getElementById('modalTitle').textContent = 'Editar Mesa';
                    document.getElementById('submitBtn').textContent = 'Atualizar Mesa';
                    document.getElementById('submitBtn').name = 'editar_mesa';
                    document.getElementById('mesa_id').value = mesa.id;
                    document.getElementById('numero').value = mesa.numero;
                    document.getElementById('capacidade').value = mesa.capacidade;
                    document.getElementById('localizacao').value = mesa.localizacao;
                    document.getElementById('descricao').value = mesa.descricao || '';
                    document.getElementById('modalMesa').style.display = 'block';
                })
                .catch(error => {
                    console.error('Erro:', error);
                    alert('Erro ao carregar dados da mesa');
                });
        }

        function excluirMesa(mesaId) {
            document.getElementById('excluir_mesa_id').value = mesaId;
            document.getElementById('modalConfirmar').style.display = 'block';
        }

        function fecharModal() {
            document.getElementById('modalMesa').style.display = 'none';
        }

        function fecharModalConfirmar() {
            document.getElementById('modalConfirmar').style.display = 'none';
        }

        // Fechar modais ao clicar fora
        window.addEventListener('click', function(event) {
            const modalMesa = document.getElementById('modalMesa');
            const modalConfirmar = document.getElementById('modalConfirmar');
            
            if (event.target === modalMesa) {
                modalMesa.style.display = 'none';
            }
            if (event.target === modalConfirmar) {
                modalConfirmar.style.display = 'none';
            }
        });

        // Fechar modais com ESC
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                fecharModal();
                fecharModalConfirmar();
            }
        });
    </script>
</body>
</html>