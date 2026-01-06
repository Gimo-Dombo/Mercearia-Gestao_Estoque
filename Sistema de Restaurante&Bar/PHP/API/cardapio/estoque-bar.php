<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';
require '../../Conexao-e-Acesso-Seguranca/acesso.php';
require_once __DIR__ . '/../../Conexao-e-Acesso-Seguranca/funcoes_logs.php';

verificar_acesso(['gerente', 'funcionario-plus']);

// Dados do usuário logado
$uid = (int)$_SESSION['usuario_id'];
$user = $mysqli->query("SELECT id, nome, cargo, foto_perfil FROM usuarios WHERE id=$uid")->fetch_assoc();

// Processamento de formulários
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['adicionar_bebida'])) {
        $nome = $mysqli->real_escape_string($_POST['nome']);
        $categoria = $mysqli->real_escape_string($_POST['categoria']);
        $descricao = $mysqli->real_escape_string($_POST['descricao'] ?? '');
        $preco = (float)$_POST['preco'];
        $estoque = (int)$_POST['estoque'];
        $unidade_medida = $mysqli->real_escape_string($_POST['unidade_medida']);
        $volume = (int)$_POST['volume'];
        
        $query = "INSERT INTO bebidas (nome, categoria, descricao, preco, estoque, unidade_medida, volume) 
                  VALUES ('$nome', '$categoria', '$descricao', $preco, $estoque, '$unidade_medida', $volume)";
        
        if ($mysqli->query($query)) {
            $bebida_id = $mysqli->insert_id;
            
            // Registrar entrada no estoque
            $query_estoque = "INSERT INTO estoque_bar (bebida_id, quantidade, data_entrada) 
                             VALUES ($bebida_id, $estoque, CURDATE())";
            $mysqli->query($query_estoque);
            
            // Registrar movimentação
            registrarLog($mysqli, $uid, "Adicionou bebida ID $bebida_id - $nome");
            registrarMovimentacao($mysqli, $uid, $bebida_id, $estoque, 'entrada', 'Cadastro inicial');
            
            $_SESSION['sucesso'] = "Bebida adicionada com sucesso!";
        } else {
            $_SESSION['erro'] = "Erro ao adicionar bebida: " . $mysqli->error;
        }
        header("Location: estoque-bar.php");
        exit;
    }
    
    if (isset($_POST['editar_bebida'])) {
        $bebida_id = (int)$_POST['bebida_id'];
        $nome = $mysqli->real_escape_string($_POST['nome']);
        $categoria = $mysqli->real_escape_string($_POST['categoria']);
        $descricao = $mysqli->real_escape_string($_POST['descricao'] ?? '');
        $preco = (float)$_POST['preco'];
        $unidade_medida = $mysqli->real_escape_string($_POST['unidade_medida']);
        $volume = (int)$_POST['volume'];
        $ativo = isset($_POST['ativo']) ? 1 : 0;
        
        $query = "UPDATE bebidas SET 
                  nome = '$nome',
                  categoria = '$categoria',
                  descricao = '$descricao',
                  preco = $preco,
                  unidade_medida = '$unidade_medida',
                  volume = $volume,
                  ativo = $ativo
                  WHERE id = $bebida_id";
        
        if ($mysqli->query($query)) {
            registrarLog($mysqli, $uid, "Editou bebida ID $bebida_id");
            $_SESSION['sucesso'] = "Bebida atualizada com sucesso!";
        } else {
            $_SESSION['erro'] = "Erro ao atualizar bebida: " . $mysqli->error;
        }
        header("Location: estoque-bar.php");
        exit;
    }
    
    if (isset($_POST['ajustar_estoque'])) {
        $bebida_id = (int)$_POST['bebida_id'];
        $quantidade = (int)$_POST['quantidade'];
        $tipo = $mysqli->real_escape_string($_POST['tipo']);
        $motivo = $mysqli->real_escape_string($_POST['motivo'] ?? '');
        
        // Obter quantidade atual
        $estoque_atual = $mysqli->query("SELECT estoque FROM bebidas WHERE id = $bebida_id")->fetch_assoc()['estoque'];
        
        // Calcular nova quantidade
        if ($tipo === 'entrada') {
            $nova_quantidade = $estoque_atual + $quantidade;
        } else {
            $nova_quantidade = $estoque_atual - $quantidade;
        }
        
        // Atualizar estoque
        $query = "UPDATE bebidas SET estoque = $nova_quantidade WHERE id = $bebida_id";
        
        if ($mysqli->query($query)) {
            // Registrar movimentação
            registrarMovimentacao($mysqli, $uid, $bebida_id, $quantidade, $tipo, $motivo);
            
            // Se for entrada, registrar no estoque_bar
            if ($tipo === 'entrada') {
                $query_estoque = "INSERT INTO estoque_bar (bebida_id, quantidade, data_entrada, lote, fornecedor, preco_custo) 
                                 VALUES ($bebida_id, $quantidade, CURDATE(), 
                                 '" . ($_POST['lote'] ?? '') . "', 
                                 '" . ($_POST['fornecedor'] ?? '') . "', 
                                 " . ($_POST['preco_custo'] ?? 'NULL') . ")";
                $mysqli->query($query_estoque);
            }
            
            registrarLog($mysqli, $uid, "Ajustou estoque da bebida ID $bebida_id ($tipo $quantidade unidades)");
            $_SESSION['sucesso'] = "Estoque ajustado com sucesso!";
        } else {
            $_SESSION['erro'] = "Erro ao ajustar estoque: " . $mysqli->error;
        }
        header("Location: estoque-bar.php");
        exit;
    }
}

// Função para registrar movimentações
function registrarMovimentacao($mysqli, $usuario_id, $bebida_id, $quantidade, $tipo, $motivo = '') {
    $query = "INSERT INTO movimentacoes_bar (bebida_id, quantidade, tipo, motivo, usuario_id) 
              VALUES ($bebida_id, $quantidade, '$tipo', '$motivo', $usuario_id)";
    return $mysqli->query($query);
}

// Obter lista de bebidas
$query = "SELECT * FROM bebidas ORDER BY ativo DESC, nome ASC";
$bebidas = $mysqli->query($query);

// Obter estoque baixo (menos de 5 unidades)
$estoque_baixo = $mysqli->query("
    SELECT * FROM bebidas 
    WHERE estoque < 5 AND ativo = 1
    ORDER BY estoque ASC
");

// Obter movimentações recentes
$movimentacoes = $mysqli->query("
    SELECT m.*, b.nome as bebida_nome, u.nome as usuario_nome 
    FROM movimentacoes_bar m
    JOIN bebidas b ON m.bebida_id = b.id
    LEFT JOIN usuarios u ON m.usuario_id = u.id
    ORDER BY m.data_movimentacao DESC
    LIMIT 10
");

// Obter categorias distintas para filtros
$categorias = $mysqli->query("SELECT DISTINCT categoria FROM bebidas ORDER BY categoria");
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Estoque do Bar - Restaurante & Bar</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="./../../css/admin3.css">
  <style>
    /* Estilos específicos para a página de estoque */
    .estoque-container {
      display: grid;
      grid-template-columns: 300px 1fr;
      gap: 20px;
    }
    
    .estoque-sidebar {
      background: white;
      border-radius: 10px;
      padding: 20px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    
    .alert-card {
      display: flex;
      align-items: center;
      margin-bottom: 15px;
      padding: 15px;
      border-radius: 8px;
      background: #fff8e1;
      border-left: 4px solid #ffc107;
    }
    
    .alert-card.danger {
      background: #ffebee;
      border-left-color: #f44336;
    }
    
    .alert-icon {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin-right: 15px;
      color: white;
      background: #ffc107;
    }
    
    .alert-icon.danger {
      background: #f44336;
    }
    
    .alert-content h4 {
      margin: 0 0 5px 0;
    }
    
    .alert-content p {
      margin: 0;
      color: #666;
      font-size: 0.9rem;
    }
    
    .bebida-card {
      background: white;
      border-radius: 8px;
      padding: 15px;
      margin-bottom: 15px;
      box-shadow: 0 2px 5px rgba(0,0,0,0.1);
      display: grid;
      grid-template-columns: 100px 1fr auto;
      gap: 15px;
      align-items: center;
    }
    
    .bebida-card.inativo {
      opacity: 0.7;
      background-color: #f9f9f9;
    }
    
    .bebida-imagem {
      width: 100px;
      height: 100px;
      border-radius: 8px;
      object-fit: cover;
      background: #f5f5f5;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #999;
    }
    
    .bebida-info h3 {
      margin: 0 0 5px 0;
      display: flex;
      align-items: center;
      gap: 10px;
    }
    
    .bebida-categoria {
      display: inline-block;
      background: #e3f2fd;
      color: #1976d2;
      padding: 3px 8px;
      border-radius: 4px;
      font-size: 0.8rem;
      font-weight: 500;
    }
    
    .bebida-detalhes {
      color: #666;
      font-size: 0.9rem;
      margin: 5px 0;
    }
    
    .bebida-estoque {
      font-weight: bold;
    }
    
    .estoque-baixo {
      color: #f44336;
    }
    
    .estoque-ok {
      color: #4CAF50;
    }
    
    .bebida-acoes {
      display: flex;
      flex-direction: column;
      gap: 10px;
    }
    
    .btn-sm {
      padding: 5px 10px;
      font-size: 0.8rem;
      white-space: nowrap;
    }
    
    .badge-status {
      display: inline-block;
      padding: 3px 8px;
      border-radius: 4px;
      font-size: 0.8rem;
      font-weight: 500;
    }
    
    .status-ativo { background: #e8f5e9; color: #2e7d32; }
    .status-inativo { background: #ffebee; color: #c62828; }
    
    .movimentacao-item {
      display: flex;
      justify-content: space-between;
      padding: 10px 0;
      border-bottom: 1px solid #eee;
    }
    
    .movimentacao-info {
      flex: 1;
    }
    
    .movimentacao-quantidade {
      font-weight: bold;
      width: 60px;
      text-align: right;
    }
    
    .entrada { color: #4CAF50; }
    .saida { color: #f44336; }
    .ajuste { color: #ff9800; }
    
    /* Modal styles */
    .modal-body .form-group {
      margin-bottom: 15px;
    }
    
    .modal-body label {
      display: block;
      margin-bottom: 5px;
      font-weight: 500;
    }
    
    .modal-body input, 
    .modal-body select, 
    .modal-body textarea {
      width: 100%;
      padding: 8px;
      border: 1px solid #ddd;
      border-radius: 4px;
    }
    
    .form-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 15px;
    }
    
    .tabs {
      display: flex;
      border-bottom: 1px solid #ddd;
      margin-bottom: 20px;
    }
    
    .tab {
      padding: 10px 20px;
      cursor: pointer;
      border-bottom: 3px solid transparent;
    }
    
    .tab.active {
      border-bottom-color: #4CAF50;
      font-weight: bold;
    }
    
    .tab-content {
      display: none;
    }
    
    .tab-content.active {
      display: block;
    }
  </style>
</head>
<body class="dashboard-gerente">

  <!-- Sidebar -->
  <aside class="sidebar">
    <div class="sidebar-header">
      <div class="logo">
        <img src="img/logo-restaurante.png" alt="Restaurante & Bar">
        <span class="nome-restaurante">Restaurante & Bar</span>
      </div>
      <button class="sidebar-toggle"><i class="fas fa-bars"></i></button>
    </div>

    <div class="user-profile">
      <img src="<?= htmlspecialchars($user['foto_perfil'] ?? 'img/default-avatar.jpg') ?>" alt="Foto do Usuário">
      <div class="user-info">
        <h4><?= htmlspecialchars($user['nome']) ?></h4>
        <span class="cargo"><?= ucfirst(htmlspecialchars($user['cargo'])) ?></span>
      </div>
    </div>

    <nav class="sidebar-nav">
      <ul>
        <li><a href="dashboard_gerente.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
        <li><a href="funcionarios.php"><i class="fas fa-users"></i> Funcionários</a></li>
        <li><a href="mural.php"><i class="fas fa-comment-alt"></i> Mural</a></li>
        <li class="menu-section">Restaurante</li>
        <li><a href="cardapio.php"><i class="fas fa-utensils"></i> Cardápio</a></li>
        <li><a href="mesas.php"><i class="fas fa-chair"></i> Mesas</a></li>
        <li><a href="pedidos.php"><i class="fas fa-receipt"></i> Pedidos</a></li>
        <li><a href="reservas.php"><i class="fas fa-calendar-check"></i> Reservas</a></li>
        <li class="menu-section">Bar</li>
        <li><a href="bebidas.php"><i class="fas fa-glass-martini-alt"></i> Bebidas</a></li>
        <li class="active"><a href="estoque-bar.php"><i class="fas fa-warehouse"></i> Estoque Bar</a></li>
        <li class="menu-section">Administração</li>
        <li><a href="relatorios.php"><i class="fas fa-chart-line"></i> Relatórios</a></li>
        <li><a href="configuracoes.php"><i class="fas fa-cog"></i> Configurações</a></li>
      </ul>
    </nav>

    <div class="sidebar-footer">
      <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Sair</a>
    </div>
  </aside>

  <!-- Conteúdo Principal -->
  <main class="main-content">
    <header class="main-header">
      <h1>Estoque do Bar</h1>
      <div class="header-actions">
        <button class="btn-primary" id="addBebidaBtn">
          <i class="fas fa-plus"></i> Nova Bebida
        </button>
      </div>
    </header>

    <?php if (isset($_SESSION['sucesso'])): ?>
      <div class="alert alert-success">
        <?= $_SESSION['sucesso'] ?>
        <?php unset($_SESSION['sucesso']); ?>
      </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['erro'])): ?>
      <div class="alert alert-danger">
        <?= $_SESSION['erro'] ?>
        <?php unset($_SESSION['erro']); ?>
      </div>
    <?php endif; ?>

    <div class="estoque-container">
      <!-- Sidebar com alertas e movimentações -->
      <div class="estoque-sidebar">
        <h3>Alertas de Estoque</h3>
        
        <?php if ($estoque_baixo && $estoque_baixo->num_rows > 0): ?>
          <?php while ($bebida = $estoque_baixo->fetch_assoc()): ?>
            <div class="alert-card <?= $bebida['estoque'] == 0 ? 'danger' : '' ?>">
              <div class="alert-icon <?= $bebida['estoque'] == 0 ? 'danger' : '' ?>">
                <i class="fas fa-<?= $bebida['estoque'] == 0 ? 'exclamation' : 'exclamation-triangle' ?>"></i>
              </div>
              <div class="alert-content">
                <h4><?= htmlspecialchars($bebida['nome']) ?></h4>
                <p>
                  <?= $bebida['estoque'] == 0 ? 'ESGOTADO' : 'Apenas ' . $bebida['estoque'] . ' ' . $bebida['unidade_medida'] ?>
                  <button class="btn-sm btn-primary" style="margin-left: 10px;"
                          onclick="abrirModalAjusteEstoque(<?= $bebida['id'] ?>, '<?= htmlspecialchars($bebida['nome'], ENT_QUOTES) ?>', 'entrada')">
                    Repor
                  </button>
                </p>
              </div>
            </div>
          <?php endwhile; ?>
        <?php else: ?>
          <div class="alert alert-info">
            Nenhum item com estoque baixo.
          </div>
        <?php endif; ?>
        
        <h3 style="margin-top: 30px;">Últimas Movimentações</h3>
        
        <?php if ($movimentacoes && $movimentacoes->num_rows > 0): ?>
          <?php while ($mov = $movimentacoes->fetch_assoc()): ?>
            <div class="movimentacao-item">
              <div class="movimentacao-info">
                <div><strong><?= htmlspecialchars($mov['bebida_nome']) ?></strong></div>
                <div style="font-size: 0.8rem; color: #666;">
                  <?= date('d/m H:i', strtotime($mov['data_movimentacao'])) ?> - 
                  <?= htmlspecialchars($mov['usuario_nome'] ?? 'Sistema') ?>
                  <?php if (!empty($mov['motivo'])): ?>
                    <br><em><?= htmlspecialchars($mov['motivo']) ?></em>
                  <?php endif; ?>
                </div>
              </div>
              <div class="movimentacao-quantidade <?= $mov['tipo'] ?>">
                <?= $mov['tipo'] === 'entrada' ? '+' : '-' ?><?= $mov['quantidade'] ?>
              </div>
            </div>
          <?php endwhile; ?>
          
          <div style="text-align: right; margin-top: 10px;">
            <a href="relatorios.php?tipo=movimentacoes-bar" class="btn-sm">Ver Todas</a>
          </div>
        <?php else: ?>
          <div class="alert alert-info">
            Nenhuma movimentação recente.
          </div>
        <?php endif; ?>
      </div>
      
      <!-- Lista de Bebidas -->
      <div class="estoque-lista">
        <h2>Todas as Bebidas</h2>
        
        <?php if ($bebidas && $bebidas->num_rows > 0): ?>
          <?php while ($bebida = $bebidas->fetch_assoc()): ?>
            <div class="bebida-card <?= $bebida['ativo'] ? '' : 'inativo' ?>">
              <div class="bebida-imagem">
                <?php if (!empty($bebida['foto'])): ?>
                  <img src="<?= htmlspecialchars($bebida['foto']) ?>" alt="<?= htmlspecialchars($bebida['nome']) ?>">
                <?php else: ?>
                  <i class="fas fa-wine-bottle"></i>
                <?php endif; ?>
              </div>
              
              <div class="bebida-info">
                <h3>
                  <?= htmlspecialchars($bebida['nome']) ?>
                  <span class="bebida-categoria"><?= ucfirst($bebida['categoria']) ?></span>
                </h3>
                
                <div class="bebida-detalhes">
                  <?php if (!empty($bebida['descricao'])): ?>
                    <p><?= htmlspecialchars($bebida['descricao']) ?></p>
                  <?php endif; ?>
                  
                  <div>
                    <span class="bebida-estoque <?= $bebida['estoque'] < 5 ? 'estoque-baixo' : 'estoque-ok' ?>">
                      Estoque: <?= $bebida['estoque'] ?> <?= $bebida['unidade_medida'] ?>
                    </span>
                    <span style="margin: 0 10px;">|</span>
                    <span>Volume: <?= $bebida['volume'] ?>ml</span>
                    <span style="margin: 0 10px;">|</span>
                    <span>Preço: MZN <?= number_format($bebida['preco'], 2, ',', '.') ?></span>
                  </div>
                </div>
                
                <div>
                  <span class="badge-status status-<?= $bebida['ativo'] ? 'ativo' : 'inativo' ?>">
                    <i class="fas fa-<?= $bebida['ativo'] ? 'check' : 'times' ?>"></i>
                    <?= $bebida['ativo'] ? 'Ativo' : 'Inativo' ?>
                  </span>
                </div>
              </div>
              
              <div class="bebida-acoes">
                <button class="btn-sm btn-edit" 
                        onclick="abrirModalEditar(
                          <?= $bebida['id'] ?>, 
                          '<?= htmlspecialchars($bebida['nome'], ENT_QUOTES) ?>',
                          '<?= $bebida['categoria'] ?>',
                          '<?= htmlspecialchars($bebida['descricao'] ?? '', ENT_QUOTES) ?>',
                          <?= $bebida['preco'] ?>,
                          '<?= $bebida['unidade_medida'] ?>',
                          <?= $bebida['volume'] ?>,
                          <?= $bebida['ativo'] ? 'true' : 'false' ?>
                        )">
                  <i class="fas fa-edit"></i> Editar
                </button>
                
                <button class="btn-sm btn-primary" 
                        onclick="abrirModalAjusteEstoque(<?= $bebida['id'] ?>, '<?= htmlspecialchars($bebida['nome'], ENT_QUOTES) ?>', 'entrada')">
                  <i class="fas fa-plus"></i> Entrada
                </button>
                
                <button class="btn-sm btn-warning" 
                        onclick="abrirModalAjusteEstoque(<?= $bebida['id'] ?>, '<?= htmlspecialchars($bebida['nome'], ENT_QUOTES) ?>', 'saida')">
                  <i class="fas fa-minus"></i> Saída
                </button>
                
                <button class="btn-sm btn-info" 
                        onclick="abrirModalAjusteEstoque(<?= $bebida['id'] ?>, '<?= htmlspecialchars($bebida['nome'], ENT_QUOTES) ?>', 'ajuste')">
                  <i class="fas fa-adjust"></i> Ajuste
                </button>
              </div>
            </div>
          <?php endwhile; ?>
        <?php else: ?>
          <div class="alert alert-info">
            Nenhuma bebida cadastrada.
          </div>
        <?php endif; ?>
      </div>
    </div>
  </main>

  <!-- Modal Adicionar Bebida -->
  <div class="modal" id="addBebidaModal">
    <div class="modal-content">
      <div class="modal-header">
        <h3>Nova Bebida</h3>
        <button class="close-modal">&times;</button>
      </div>
      <div class="modal-body">
        <form id="addBebidaForm" method="POST">
          <input type="hidden" name="adicionar_bebida" value="1">
          
          <div class="form-group">
            <label for="nome">Nome *</label>
            <input type="text" id="nome" name="nome" required>
          </div>
          
          <div class="form-row">
            <div class="form-group">
              <label for="categoria">Categoria *</label>
              <select id="categoria" name="categoria" required>
                <option value="">-- Selecione --</option>
                <option value="cerveja">Cerveja</option>
                <option value="vinho">Vinho</option>
                <option value="destilado">Destilado</option>
                <option value="coquetel">Coquetel</option>
                <option value="sem-alcool">Sem Álcool</option>
                <option value="outros">Outros</option>
              </select>
            </div>
            
            <div class="form-group">
              <label for="preco">Preço (MZN) *</label>
              <input type="number" id="preco" name="preco" step="0.01" min="0" required>
            </div>
          </div>
          
          <div class="form-row">
            <div class="form-group">
              <label for="estoque">Estoque Inicial *</label>
              <input type="number" id="estoque" name="estoque" min="0" required>
            </div>
            
            <div class="form-group">
              <label for="unidade_medida">Unidade de Medida *</label>
              <select id="unidade_medida" name="unidade_medida" required>
                <option value="un">un</option>
                <option value="ml">ml</option>
                <option value="L">L</option>
                <option value="garrafa">garrafa</option>
                <option value="lata">lata</option>
              </select>
            </div>
          </div>
          
          <div class="form-row">
            <div class="form-group">
              <label for="volume">Volume (ml)</label>
              <input type="number" id="volume" name="volume" min="0">
            </div>
          </div>
          
          <div class="form-group">
            <label for="descricao">Descrição</label>
            <textarea id="descricao" name="descricao" rows="3"></textarea>
          </div>
          
          <button type="submit" class="btn-submit">Cadastrar Bebida</button>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal Editar Bebida -->
  <div class="modal" id="editBebidaModal">
    <div class="modal-content">
      <div class="modal-header">
        <h3>Editar Bebida</h3>
        <button class="close-modal">&times;</button>
      </div>
      <div class="modal-body">
        <form id="editBebidaForm" method="POST">
          <input type="hidden" name="editar_bebida" value="1">
          <input type="hidden" id="edit_bebida_id" name="bebida_id">
          
          <div class="form-group">
            <label for="edit_nome">Nome *</label>
            <input type="text" id="edit_nome" name="nome" required>
          </div>
          
          <div class="form-row">
            <div class="form-group">
              <label for="edit_categoria">Categoria *</label>
              <select id="edit_categoria" name="categoria" required>
                <option value="cerveja">Cerveja</option>
                <option value="vinho">Vinho</option>
                <option value="destilado">Destilado</option>
                <option value="coquetel">Coquetel</option>
                <option value="sem-alcool">Sem Álcool</option>
                <option value="outros">Outros</option>
              </select>
            </div>
            
            <div class="form-group">
              <label for="edit_preco">Preço (MZN) *</label>
              <input type="number" id="edit_preco" name="preco" step="0.01" min="0" required>
            </div>
          </div>
          
          <div class="form-row">
            <div class="form-group">
              <label for="edit_unidade_medida">Unidade de Medida *</label>
              <select id="edit_unidade_medida" name="unidade_medida" required>
                <option value="un">un</option>
                <option value="ml">ml</option>
                <option value="L">L</option>
                <option value="garrafa">garrafa</option>
                <option value="lata">lata</option>
              </select>
            </div>
            
            <div class="form-group">
              <label for="edit_volume">Volume (ml)</label>
              <input type="number" id="edit_volume" name="volume" min="0">
            </div>
          </div>
          
          <div class="form-group">
            <label for="edit_descricao">Descrição</label>
            <textarea id="edit_descricao" name="descricao" rows="3"></textarea>
          </div>
          
          <div class="form-group">
            <label for="edit_ativo">
              <input type="checkbox" id="edit_ativo" name="ativo" value="1">
              Ativo no cardápio
            </label>
          </div>
          
          <button type="submit" class="btn-submit">Atualizar Bebida</button>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal Ajustar Estoque -->
  <div class="modal" id="ajusteEstoqueModal">
    <div class="modal-content">
      <div class="modal-header">
        <h3 id="ajusteEstoqueTitulo">Ajuste de Estoque</h3>
        <button class="close-modal">&times;</button>
      </div>
      <div class="modal-body">
        <form id="ajusteEstoqueForm" method="POST">
          <input type="hidden" name="ajustar_estoque" value="1">
          <input type="hidden" id="ajuste_bebida_id" name="bebida_id">
          <input type="hidden" id="ajuste_tipo" name="tipo">
          
          <p id="ajuste-message">Ajustando estoque para <strong id="bebida-nome"></strong></p>
          
          <div class="form-group">
            <label for="quantidade">Quantidade *</label>
            <input type="number" id="quantidade" name="quantidade" min="1" required>
          </div>
          
          <div class="form-group">
            <label for="motivo">Motivo</label>
            <textarea id="motivo" name="motivo" rows="2"></textarea>
          </div>
          
          <div id="entrada-campos" style="display: none;">
            <div class="form-row">
              <div class="form-group">
                <label for="lote">Lote</label>
                <input type="text" id="lote" name="lote">
              </div>
              
              <div class="form-group">
                <label for="fornecedor">Fornecedor</label>
                <input type="text" id="fornecedor" name="fornecedor">
              </div>
            </div>
            
            <div class="form-group">
              <label for="preco_custo">Preço de Custo (MZN)</label>
              <input type="number" id="preco_custo" name="preco_custo" step="0.01" min="0">
            </div>
          </div>
          
          <button type="submit" class="btn-submit">Confirmar Ajuste</button>
        </form>
      </div>
    </div>
  </div>

  <!-- Scripts -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
  $(document).ready(function() {
    // Modal adicionar bebida
    $('#addBebidaBtn').click(function() {
      $('#addBebidaModal').fadeIn();
    });
    
    // Fechar modais
    $('.close-modal').click(function() {
      $(this).closest('.modal').fadeOut();
    });
    
    // Fechar modal ao clicar fora
    $(document).click(function(e) {
      if ($(e.target).hasClass('modal')) {
        $(e.target).fadeOut();
      }
    });
  });
  
  function abrirModalEditar(id, nome, categoria, descricao, preco, unidade_medida, volume, ativo) {
    $('#edit_bebida_id').val(id);
    $('#edit_nome').val(nome);
    $('#edit_categoria').val(categoria);
    $('#edit_descricao').val(descricao);
    $('#edit_preco').val(preco);
    $('#edit_unidade_medida').val(unidade_medida);
    $('#edit_volume').val(volume);
    $('#edit_ativo').prop('checked', ativo);
    
    $('#editBebidaModal').fadeIn();
  }
  
  function abrirModalAjusteEstoque(id, nome, tipo) {
    $('#ajuste_bebida_id').val(id);
    $('#bebida-nome').text(nome);
    $('#ajuste_tipo').val(tipo);
    
    // Configurar título e campos conforme o tipo
    let titulo = '';
    switch(tipo) {
      case 'entrada':
        titulo = 'Entrada no Estoque';
        $('#entrada-campos').show();
        break;
      case 'saida':
        titulo = 'Saída do Estoque';
        $('#entrada-campos').hide();
        break;
      case 'ajuste':
        titulo = 'Ajuste de Estoque';
        $('#entrada-campos').hide();
        break;
    }
    
    $('#ajusteEstoqueTitulo').text(titulo);
    $('#ajusteEstoqueModal').fadeIn();
  }
  </script>
</body>
</html>