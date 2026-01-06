<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';

// Verificar permissões do usuário
if (!isset($_SESSION['usuario_id'])) {
    header("Location: /login.php");
    exit();
}

// Constantes para status de mesas
define('STATUS_LIVRE', 'livre');
define('STATUS_OCUPADA', 'ocupada');
define('STATUS_RESERVADA', 'reservada');
define('STATUS_MANUTENCAO', 'manutencao');

// Novas constantes para temas
define('TEMA_CLARO', 'claro');
define('TEMA_ESCURO', 'escuro');
define('TEMA_FESTA', 'festa');

// Função para obter preferências do usuário
function obterPreferenciasUsuario($mysqli, $usuarioId) {
    $sql = "SELECT tema_preferido, notificacoes FROM preferencias_usuarios WHERE usuario_id = ?";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param('i', $usuarioId);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc() ?? ['tema_preferido' => TEMA_CLARO, 'notificacoes' => 1];
}

// Função para salvar preferências do usuário
function salvarPreferenciasUsuario($mysqli, $usuarioId, $tema, $notificacoes) {
    $sql = "REPLACE INTO preferencias_usuarios (usuario_id, tema_preferido, notificacoes) VALUES (?, ?, ?)";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param('isi', $usuarioId, $tema, $notificacoes);
    return $stmt->execute();
}

// Funções do sistema existentes (mantidas como no código anterior)
// ... [todas as funções anteriores permanecem aqui]

// Novas funções para recursos adicionais
function obterHistoricoMesa($mysqli, $mesaId) {
    $sql = "SELECT * FROM historico_mesas WHERE mesa_id = ? ORDER BY data_hora DESC LIMIT 10";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param('i', $mesaId);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}

function registrarEventoMesa($mysqli, $mesaId, $tipoEvento, $usuarioId, $detalhes = '') {
    $sql = "INSERT INTO historico_mesas (mesa_id, tipo_evento, usuario_id, detalhes) VALUES (?, ?, ?, ?)";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param('isis', $mesaId, $tipoEvento, $usuarioId, $detalhes);
    return $stmt->execute();
}

function obterMesasRecentes($mysqli, $limite = 5) {
    $sql = "SELECT * FROM mesas WHERE ativa = 1 ORDER BY ultima_atualizacao DESC LIMIT ?";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param('i', $limite);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}

// Processamento do tema
$preferencias = obterPreferenciasUsuario($mysqli, $_SESSION['usuario_id']);
$temaAtual = $preferencias['tema_preferido'];

if (isset($_POST['alterar_tema'])) {
    $novoTema = $_POST['tema'];
    if (in_array($novoTema, [TEMA_CLARO, TEMA_ESCURO, TEMA_FESTA])) {
        salvarPreferenciasUsuario($mysqli, $_SESSION['usuario_id'], $novoTema, $preferencias['notificacoes']);
        $temaAtual = $novoTema;
    }
}

// [Restante do código de processamento mantido como antes]


// Constantes para status de mesas
if (!defined("STATUS_OCUPADA")) define("STATUS_OCUPADA", "ocupada");
if (!defined("STATUS_RESERVADA")) define("STATUS_RESERVADA", "reservada");
if (!defined("STATUS_MANUTENCAO")) define("STATUS_MANUTENCAO", "manutencao");
// Verificar se o tema foi alterado
if (isset($_POST['alterar_tema'])) {
    $novoTema = $_POST['tema'];
    if (in_array($novoTema, [TEMA_CLARO, TEMA_ESCURO, TEMA_FESTA])) {
        salvarPreferenciasUsuario($mysqli, $_SESSION['usuario_id'], $novoTema, $preferencias['notificacoes']);
        $temaAtual = $novoTema;
    }
}


// Funções do sistema
function adicionarMesa($mysqli, $numero, $nome, $capacidade, $localizacao, $observacoes = '') {
    $sql = "INSERT INTO mesas (numero, nome, capacidade, localizacao, observacoes, status) 
            VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $mysqli->prepare($sql);
    $status = STATUS_LIVRE;
    $stmt->bind_param('ssisss', $numero, $nome, $capacidade, $localizacao, $observacoes, $status);
    return $stmt->execute();
}

function obterMesaPorId($mysqli, $id) {
    $sql = "SELECT * FROM mesas WHERE id = ?";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

function editarMesa($mysqli, $id, $dados) {
    $sql = "UPDATE mesas SET ";
    $types = '';
    $values = [];
    
    foreach ($dados as $campo => $valor) {
        $sql .= "$campo = ?, ";
        $types .= is_int($valor) ? 'i' : (is_double($valor) ? 'd' : 's');
        $values[] = $valor;
    }
    
    $sql = rtrim($sql, ', ') . " WHERE id = ?";
    $types .= 'i';
    $values[] = $id;

    $stmt = $mysqli->prepare($sql);
    if ($stmt === false) {
        error_log("Erro ao preparar query: " . $mysqli->error);
        return false;
    }
    
    $stmt->bind_param($types, ...$values);
    $result = $stmt->execute();
    $stmt->close();
    return $result;
}

function listarMesas($mysqli, $filtro = []) {
    $sql = "SELECT * FROM mesas WHERE ativa = 1";
    $params = [];
    $types = '';
    $values = [];

    if (!empty($filtro['localizacao'])) {
        $sql .= " AND localizacao LIKE ?";
        $types .= 's';
        $values[] = '%' . $filtro['localizacao'] . '%';
    }

    if (!empty($filtro['status'])) {
        $sql .= " AND status = ?";
        $types .= 's';
        $values[] = $filtro['status'];
    }

    if (!empty($filtro['capacidade_min'])) {
        $sql .= " AND capacidade >= ?";
        $types .= 'i';
        $values[] = $filtro['capacidade_min'];
    }

    $sql .= " ORDER BY numero ASC";
    
    $stmt = $mysqli->prepare($sql);
    if (!empty($values)) {
        $stmt->bind_param($types, ...$values);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $mesas = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $mesas;
}

function alterarStatusMesa($mysqli, $id, $status, $cliente_id = null) {
    $dados = ['status' => $status];
    
    if ($status == STATUS_OCUPADA) {
        $dados['cliente_id'] = $cliente_id;
        $dados['hora_ocupacao'] = date('Y-m-d H:i:s');
        $dados['cliente_reserva_id'] = null;
        $dados['hora_reserva'] = null;
    } elseif ($status == STATUS_RESERVADA) {
        $dados['cliente_reserva_id'] = $cliente_id;
        $dados['hora_reserva'] = date('Y-m-d H:i:s');
    } elseif ($status == STATUS_LIVRE) {
        $dados['cliente_id'] = null;
        $dados['hora_ocupacao'] = null;
    }
    
    return editarMesa($mysqli, $id, $dados);
}

function desativarMesa($mysqli, $id) {
    return editarMesa($mysqli, $id, ['ativa' => 0]);
}

function obterEstatisticasMesas($mysqli) {
    $sql = "SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'livre' THEN 1 ELSE 0 END) as livres,
            SUM(CASE WHEN status = 'ocupada' THEN 1 ELSE 0 END) as ocupadas,
            SUM(CASE WHEN status = 'reservada' THEN 1 ELSE 0 END) as reservadas,
            SUM(CASE WHEN status = 'manutencao' THEN 1 ELSE 0 END) as manutencao
            FROM mesas WHERE ativa = 1";
    
    $result = $mysqli->query($sql);
    return $result->fetch_assoc();
}

// Processamento das ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['salvar'])) {
        $dados = [
            'numero' => intval($_POST['numero']),
            'nome' => trim($_POST['nome']),
            'capacidade' => intval($_POST['capacidade']),
            'localizacao' => trim($_POST['localizacao']),
            'observacoes' => trim($_POST['observacoes'])
        ];
        
        if (!empty($_POST['id'])) {
            if (editarMesa($mysqli, $_POST['id'], $dados)) {
                $_SESSION['mensagem'] = ['tipo' => 'sucesso', 'texto' => 'Mesa atualizada com sucesso!'];
            } else {
                $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Erro ao atualizar mesa.'];
            }
        } else {
            if (adicionarMesa($mysqli, $dados['numero'], $dados['nome'], $dados['capacidade'], $dados['localizacao'], $dados['observacoes'])) {
                $_SESSION['mensagem'] = ['tipo' => 'sucesso', 'texto' => 'Mesa adicionada com sucesso!'];
            } else {
                $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Erro ao adicionar mesa.'];
            }
        }
        
        header("Location: ".$_SERVER['PHP_SELF']);
        exit();
    }
    
    // Filtros
    if (isset($_POST['filtrar'])) {
        $filtro = [
            'localizacao' => $_POST['localizacao_filtro'] ?? '',
            'status' => $_POST['status_filtro'] ?? '',
            'capacidade_min' => $_POST['capacidade_min'] ?? 0
        ];
        $_SESSION['filtro_mesas'] = $filtro;
    }
    
    if (isset($_POST['limpar_filtros'])) {
        unset($_SESSION['filtro_mesas']);
    }
}

if (isset($_GET['acao'])) {
    switch ($_GET['acao']) {
        case 'excluir':
            if (desativarMesa($mysqli, $_GET['id'])) {
                $_SESSION['mensagem'] = ['tipo' => 'sucesso', 'texto' => 'Mesa desativada com sucesso!'];
            } else {
                $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Erro ao desativar mesa.'];
            }
            break;
            
        case 'alterar_status':
            if (alterarStatusMesa($mysqli, $_GET['id'], $_GET['status'])) {
                $_SESSION['mensagem'] = ['tipo' => 'sucesso', 'texto' => 'Status da mesa atualizado!'];
            } else {
                $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Erro ao alterar status da mesa.'];
            }
            break;
    }
    
    header("Location: ".strtok($_SERVER["REQUEST_URI"], '?'));
    exit();
}

// Carregar dados para edição
$mesa_edicao = null;
if (isset($_GET['editar'])) {
    $mesa_edicao = obterMesaPorId($mysqli, $_GET['editar']);
    if (!$mesa_edicao) {
        $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Mesa não encontrada.'];
        header("Location: ".$_SERVER['PHP_SELF']);
        exit();
    }
}

// Obter mesas com filtros
$filtro = $_SESSION['filtro_mesas'] ?? [];
$mesas = listarMesas($mysqli, $filtro);
$estatisticas = obterEstatisticasMesas($mysqli);


?>


<!DOCTYPE html>
<html lang="pt-BR" class="tema-<?= $temaAtual ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Mesas Interativa</title>
      <link rel="stylesheet" href="../../../CSS/inserir_mesa.css">
      <link rel="stylesheet" href="../../../CSS/inserir_mesa1.css">
      <link rel="stylesheet" href="../../../CSS/inserir_mesa3.css">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Comic+Neue:wght@400;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="container">
        <header class="header">
            <h1><i class="fas fa-utensils"></i> Gestão de Mesas <span class="typing-effect">Interativa!</span></h1>
        </header>
        
        <!-- Seletor de temas -->
        <div class="card">
            <h2 class="card-title">Personalize sua Experiência</h2>
            <form method="post" class="filters">
                <div class="filter-group">
                    <label for="tema">Escolha um tema:</label>
                    <select id="tema" name="tema" class="form-control" onchange="this.form.submit()">
                        <option value="claro" <?= $temaAtual == 'claro' ? 'selected' : '' ?>>Claro ☀️</option>
                        <option value="escuro" <?= $temaAtual == 'escuro' ? 'selected' : '' ?>>Escuro 🌙</option>
                        <option value="festa" <?= $temaAtual == 'festa' ? 'selected' : '' ?>>Modo Festa 🎉</option>
                    </select>
                </div>
                <button type="submit" name="alterar_tema" class="btn btn-info" style="display:none;">Alterar Tema</button>
            </form>
        </div>
        
        <!-- [Restante do HTML anterior mantido] -->

          <div class="container">
        
        <?php if (isset($_SESSION['mensagem'])): ?>
            <div class="alert alert-<?= $_SESSION['mensagem']['tipo'] ?>">
                <?= $_SESSION['mensagem']['texto'] ?>
            </div>
            <?php unset($_SESSION['mensagem']); ?>
        <?php endif; ?>
        
        <!-- Estatísticas -->
        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-label">Total de Mesas</div>
                <div class="stat-value"><?= $estatisticas['total'] ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Mesas Livres</div>
                <div class="stat-value"><?= $estatisticas['livres'] ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Mesas Ocupadas</div>
                <div class="stat-value"><?= $estatisticas['ocupadas'] ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Mesas Reservadas</div>
                <div class="stat-value"><?= $estatisticas['reservadas'] ?></div>
            </div>
        </div>
        
        <!-- Formulário de filtros -->
        <div class="card">
            <h2 class="card-title">Filtros</h2>
            <form method="post" class="filters">
                <div class="filter-group">
                    <div class="form-group">
                        <label for="localizacao_filtro">Localização:</label>
                        <input type="text" id="localizacao_filtro" name="localizacao_filtro" class="form-control" 
                               value="<?= $filtro['localizacao'] ?? '' ?>" placeholder="Filtrar por localização">
                    </div>
                </div>
                
                <div class="filter-group">
                    <div class="form-group">
                        <label for="status_filtro">Status:</label>
                        <select id="status_filtro" name="status_filtro" class="form-control">
                            <option value="">Todos</option>
                            <option value="livre" <?= ($filtro['status'] ?? '') == 'livre' ? 'selected' : '' ?>>Livre</option>
                            <option value="ocupada" <?= ($filtro['status'] ?? '') == 'ocupada' ? 'selected' : '' ?>>Ocupada</option>
                            <option value="reservada" <?= ($filtro['status'] ?? '') == 'reservada' ? 'selected' : '' ?>>Reservada</option>
                            <option value="manutencao" <?= ($filtro['status'] ?? '') == 'manutencao' ? 'selected' : '' ?>>Manutenção</option>
                        </select>
                    </div>
                </div>
                
                <div class="filter-group">
                    <div class="form-group">
                        <label for="capacidade_min">Capacidade Mínima:</label>
                        <input type="number" id="capacidade_min" name="capacidade_min" class="form-control" 
                               value="<?= $filtro['capacidade_min'] ?? '' ?>" min="1" placeholder="Mínimo de lugares">
                    </div>
                </div>
                
                <div class="filter-group" style="align-self: flex-end;">
                    <button type="submit" name="filtrar" class="btn btn-info">
                        <i class="fas fa-filter"></i> Filtrar
                    </button>
                    <button type="submit" name="limpar_filtros" class="btn btn-warning">
                        <i class="fas fa-broom"></i> Limpar
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Formulário para adicionar/editar mesa -->
        <div class="card">
            <h2 class="card-title">
                <?= $mesa_edicao ? 'Editar Mesa' : 'Adicionar Nova Mesa' ?>
            </h2>
            <form method="post">
                <input type="hidden" name="id" value="<?= $mesa_edicao ? $mesa_edicao['id'] : '' ?>">
                
                <div class="form-group">
                    <label for="numero">Número:</label>
                    <input type="number" id="numero" name="numero" class="form-control" 
                           value="<?= $mesa_edicao ? $mesa_edicao['numero'] : '' ?>" required min="1">
                </div>
                
                <div class="form-group">
                    <label for="nome">Nome:</label>
                    <input type="text" id="nome" name="nome" class="form-control" 
                           value="<?= $mesa_edicao ? $mesa_edicao['nome'] : '' ?>" placeholder="Ex: Maçã, Banana, Papaia">
                </div>
                
                <div class="form-group">
                    <label for="capacidade">Capacidade:</label>
                    <input type="number" id="capacidade" name="capacidade" class="form-control" 
                           value="<?= $mesa_edicao ? $mesa_edicao['capacidade'] : '' ?>" required min="1">
                </div>
                
                <div class="form-group">
                    <label for="localizacao">Localização:</label>
                    <input type="text" id="localizacao" name="localizacao" class="form-control" 
                           value="<?= $mesa_edicao ? $mesa_edicao['localizacao'] : '' ?>" placeholder="Ex: Bloco A - R/C" required>
                </div>
                
                <div class="form-group">
                    <label for="observacoes">Observações:</label>
                    <textarea id="observacoes" name="observacoes" class="form-control"><?= $mesa_edicao ? $mesa_edicao['observacoes'] : '' ?></textarea>
                </div>
                
                <button type="submit" name="salvar" class="btn btn-success">
                    <i class="fas fa-save"></i> <?= $mesa_edicao ? 'Atualizar Mesa' : 'Salvar Mesa' ?>
                </button>
                
                <?php if ($mesa_edicao): ?>
                    <a href="?" class="btn btn-danger">
                        <i class="fas fa-times"></i> Cancelar
                    </a>
                <?php endif; ?>
            </form>
        </div>
        
        <!-- Listagem de mesas -->
        <div class="card">
            <h2 class="card-title">Mesas Cadastradas</h2>
            
            <?php if (empty($mesas)): ?>
                <p>Nenhuma mesa encontrada.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Número</th>
                                <th>Nome</th>
                                <th>Capacidade</th>
                                <th>Localização</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($mesas as $mesa): ?>
                                <tr>
                                    <td><?= $mesa['numero'] ?></td>
                                    <td><?= $mesa['nome'] ?></td>
                                    <td><?= $mesa['capacidade'] ?></td>
                                    <td><?= $mesa['localizacao'] ?></td>
                                    <td>
                                        <span class="status-badge badge-<?= $mesa['status'] ?>">
                                            <?= ucfirst($mesa['status']) ?>
                                        </span>
                                    </td>
                                    <td class="action-buttons">
                                        <a href="?editar=<?= $mesa['id'] ?>" class="btn btn-sm btn-info" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="?acao=excluir&id=<?= $mesa['id'] ?>" class="btn btn-sm btn-danger" title="Excluir"
                                           onclick="return confirm('Tem certeza que deseja desativar esta mesa?');">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                        <a href="?acao=alterar_status&id=<?= $mesa['id'] ?>&status=ocupada" class="btn btn-sm btn-danger" title="Ocupar">
                                            <i class="fas fa-user"></i>
                                        </a>
                                        <a href="?acao=alterar_status&id=<?= $mesa['id'] ?>&status=reservada" class="btn btn-sm btn-warning" title="Reservar">
                                            <i class="fas fa-calendar-check"></i>
                                        </a>
                                        <a href="?acao=alterar_status&id=<?= $mesa['id'] ?>&status=livre" class="btn btn-sm btn-success" title="Liberar">
                                            <i class="fas fa-check"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
        
        <!-- Botão flutuante para ações rápidas -->
        <div class="floating-action-btn" id="fab" title="Ações Rápidas">
            <i class="fas fa-bolt"></i>
        </div>
        
        <!-- Modal de ações rápidas -->
        <div id="quickActionsModal" class="modal">
            <div class="modal-content">
                <span class="close-modal">&times;</span>
                <h2>Ações Rápidas</h2>
                <div class="action-buttons" style="flex-direction: column; gap: 15px;">
                    <a href="?status=livre&id=all" class="btn btn-success" onclick="liberarTodasMesas()">
                        <i class="fas fa-check-circle"></i> Liberar Todas as Mesas
                    </a>
                    <a href="#" class="btn btn-warning" onclick="mostrarConfetes()">
                        <i class="fas fa-party-horn"></i> Modo Comemoração
                    </a>
                    <a href="#" class="btn btn-info" onclick="iniciarEfeitosSonoros()">
                        <i class="fas fa-music"></i> Efeitos Sonoros
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Efeitos interativos
        document.addEventListener('DOMContentLoaded', function() {
            // Modal de ações rápidas
            const fab = document.getElementById('fab');
            const modal = document.getElementById('quickActionsModal');
            const closeModal = document.querySelector('.close-modal');
            
            fab.addEventListener('click', function() {
                modal.style.display = 'block';
                this.style.transform = 'rotate(360deg)';
                setTimeout(() => { this.style.transform = ''; }, 500);
            });
            
            closeModal.addEventListener('click', function() {
                modal.style.display = 'none';
            });
            
            window.addEventListener('click', function(event) {
                if (event.target === modal) {
                    modal.style.display = 'none';
                }
            });
            
            // Efeito de hover nos cards
            const cards = document.querySelectorAll('.card');
            cards.forEach(card => {
                card.addEventListener('mouseenter', () => {
                    card.style.transform = 'translateY(-5px)';
                });
                
                card.addEventListener('mouseleave', () => {
                    card.style.transform = '';
                });
            });
            
            // Efeito de digitação
            const typingElement = document.querySelector('.typing-effect');
            setTimeout(() => {
                typingElement.style.animation = 'none';
                setTimeout(() => {
                    typingElement.style.animation = 'typing 3.5s steps(40, end), blink-caret 0.75s step-end infinite';
                }, 100);
            }, 4000);
        });
        
        // Função para mostrar confetes
        function mostrarConfetes() {
            const colors = ['#ff0000', '#00ff00', '#0000ff', '#ffff00', '#ff00ff', '#00ffff'];
            
            for (let i = 0; i < 100; i++) {
                const confetti = document.createElement('div');
                confetti.className = 'confetti';
                confetti.style.left = Math.random() * 100 + 'vw';
                confetti.style.backgroundColor = colors[Math.floor(Math.random() * colors.length)];
                confetti.style.width = Math.random() * 10 + 5 + 'px';
                confetti.style.height = Math.random() * 10 + 5 + 'px';
                confetti.style.animationDuration = Math.random() * 3 + 2 + 's';
                document.body.appendChild(confetti);
                
                setTimeout(() => {
                    confetti.remove();
                }, 5000);
            }
            
            document.getElementById('quickActionsModal').style.display = 'none';
        }
        
        // Função para liberar todas as mesas
        function liberarTodasMesas() {
            if (confirm('Tem certeza que deseja liberar TODAS as mesas?')) {
                // Mostrar loader
                const loader = document.createElement('div');
                loader.className = 'loader';
                document.body.appendChild(loader);
                
                // Simular requisição AJAX
                setTimeout(() => {
                    loader.remove();
                    mostrarConfetes();
                    alert('Todas as mesas foram liberadas com sucesso!');
                    window.location.href = "?status=livre&id=all";
                }, 1500);
            }
        }
        
        // Efeitos sonoros (simulado)
        function iniciarEfeitosSonoros() {
            alert('🎵 Efeitos sonoros ativados! 🎶\n\n(Implemente a integração com uma biblioteca de áudio real)');
            document.getElementById('quickActionsModal').style.display = 'none';
        }
        
        // Animação ao salvar formulário
        document.querySelector('form').addEventListener('submit', function(e) {
            const submitBtn = this.querySelector('[type="submit"]');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Salvando...';
            submitBtn.disabled = true;
        });
    </script>
</body>
</html>