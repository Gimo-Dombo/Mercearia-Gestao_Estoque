<?php
// Conexão com o banco de dados e operações CRUD
//require_once 'Conexao-e-Acesso-Seguranca/conexao.php';
include '../../Conexao-e-Acesso-Seguranca/conexao.php';

// Configurações iniciais
header('Content-Type: application/json');
session_start();

// Função para enviar respostas JSON
function jsonResponse($success, $message = '', $data = []) {
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit();
}

// Verificar se é uma requisição API (ajax)
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    
    try {
        switch ($action) {
            // Operações para Cardápio do Dia
            case 'listar_cardapio':
                $stmt = $mysqli->prepare("SELECT * FROM cardapio_dia WHERE ativo = 1 ORDER BY nome");
                $stmt->execute();
                jsonResponse(true, '', $stmt->get_result()->fetch_all(MYSQLI_ASSOC));
                break;
                
            case 'inserir_cardapio':
                $dados = $_POST;
                $stmt = $mysqli->prepare("INSERT INTO cardapio_dia (nome, categoria, descricao, preco, imagem, ativo) VALUES (?, ?, ?, ?, ?, 1)");
                $stmt->bind_param('sssss', $dados['nome'], $dados['categoria'], $dados['descricao'], $dados['preco'], $dados['imagem']);
                $stmt->execute();
                jsonResponse(true, 'Item adicionado com sucesso', ['id' => $stmt->insert_id]);
                break;
                
            case 'atualizar_cardapio':
                $dados = $_POST;
                $stmt = $mysqli->prepare("UPDATE cardapio_dia SET nome=?, categoria=?, descricao=?, preco=?, imagem=? WHERE id=?");
                $stmt->bind_param('sssssi', $dados['nome'], $dados['categoria'], $dados['descricao'], $dados['preco'], $dados['imagem'], $dados['id']);
                $stmt->execute();
                jsonResponse(true, 'Item atualizado com sucesso');
                break;
                
            case 'remover_cardapio':
                $stmt = $mysqli->prepare("UPDATE cardapio_dia SET ativo=0 WHERE id=?");
                $stmt->bind_param('i', $_POST['id']);
                $stmt->execute();
                jsonResponse(true, 'Item removido com sucesso');
                break;
                
            // Operações para Cardápio do Bar
            case 'listar_bar':
                $stmt = $mysqli->prepare("SELECT * FROM cardapio_bar WHERE ativo = 1 ORDER BY nome");
                $stmt->execute();
                jsonResponse(true, '', $stmt->get_result()->fetch_all(MYSQLI_ASSOC));
                break;
                
            case 'inserir_bar':
                $dados = $_POST;
                $stmt = $mysqli->prepare("INSERT INTO cardapio_bar (nome, categoria, descricao, preco, imagem, ativo) VALUES (?, ?, ?, ?, ?, 1)");
                $stmt->bind_param('sssss', $dados['nome'], $dados['categoria'], $dados['descricao'], $dados['preco'], $dados['imagem']);
                $stmt->execute();
                jsonResponse(true, 'Item adicionado com sucesso', ['id' => $stmt->insert_id]);
                break;
                
            case 'atualizar_bar':
                $dados = $_POST;
                $stmt = $mysqli->prepare("UPDATE cardapio_bar SET nome=?, categoria=?, descricao=?, preco=?, imagem=? WHERE id=?");
                $stmt->bind_param('sssssi', $dados['nome'], $dados['categoria'], $dados['descricao'], $dados['preco'], $dados['imagem'], $dados['id']);
                $stmt->execute();
                jsonResponse(true, 'Item atualizado com sucesso');
                break;
                
            case 'remover_bar':
                $stmt = $mysqli->prepare("UPDATE cardapio_bar SET ativo=0 WHERE id=?");
                $stmt->bind_param('i', $_POST['id']);
                $stmt->execute();
                jsonResponse(true, 'Item removido com sucesso');
                break;
                
            default:
                jsonResponse(false, 'Ação não reconhecida');
        }
    } catch (Exception $e) {
        jsonResponse(false, 'Erro: ' . $e->getMessage());
    }
}

// Processar upload de imagem
if (isset($_FILES['imagem'])) {
    $uploadDir = 'uploads/';
    $fileName = uniqid() . '_' . basename($_FILES['imagem']['name']);
    $targetFile = $uploadDir . $fileName;
    
    if (move_uploaded_file($_FILES['imagem']['tmp_name'], $targetFile)) {
        jsonResponse(true, '', ['imagem' => $targetFile]);
    } else {
        jsonResponse(false, 'Falha no upload da imagem');
    }
}
?>

<?php
// Função para buscar item individual (usada na edição)
if (
    isset($_GET['action']) &&
    strpos($_GET['action'], 'buscar_item') === 0 &&
    isset($_GET['id']) &&
    isset($_GET['tipo'])
) {
    $id = intval($_GET['id']);
    $tipo = $_GET['tipo'] === 'bar' ? 'bar' : 'dia';
    $tabela = $tipo === 'bar' ? 'cardapio_bar' : 'cardapio_dia';

    $stmt = $mysqli->prepare("SELECT * FROM $tabela WHERE id=? AND ativo=1");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $item = $stmt->get_result()->fetch_assoc();
    if ($item) {
        jsonResponse(true, '', $item);
    } else {
        jsonResponse(false, 'Item não encontrado');
    }
}

?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🍽️ Admin - Restaurante & Bar</title>
    <style>
        /* Estilos Gerais */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f5f5f5;
            color: #333;
            line-height: 1.6;
        }
        
        header {
            background-color: #1a1a1a;
            color: white;
            padding: 1rem;
            text-align: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        /* Layout Principal */
        .container {
            display: flex;
            min-height: calc(100vh - 120px);
        }
        
        aside {
            background-color: #2c3e50;
            width: 250px;
            padding: 1rem;
        }
        
        main {
            flex: 1;
            padding: 2rem;
        }
        
        /* Navegação */
        nav ul {
            list-style: none;
        }
        
        nav li {
            margin-bottom: 0.5rem;
        }
        
        nav a {
            color: white;
            text-decoration: none;
            padding: 0.5rem;
            border-radius: 4px;
            display: block;
            transition: background-color 0.3s;
        }
        
        nav a:hover {
            background-color: #34495e;
        }
        
        /* Formulários */
        .form-section {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .form-section h2 {
            margin-bottom: 1rem;
            color: #2c3e50;
            border-bottom: 1px solid #eee;
            padding-bottom: 0.5rem;
        }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: bold;
        }
        
        input, select, textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
        }
        
        textarea {
            min-height: 100px;
            resize: vertical;
        }
        
        button {
            background-color: #27ae60;
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1rem;
            transition: background-color 0.3s;
        }
        
        button:hover {
            background-color: #2ecc71;
        }
        
        .btn-delete {
            background-color: #e74c3c;
        }
        
        .btn-delete:hover {
            background-color: #c0392b;
        }
        
        /* Listagem de Itens */
        .item-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
        }
        
        .item-card {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .item-img {
            height: 200px;
            background-size: cover;
            background-position: center;
        }
        
        .item-content {
            padding: 1rem;
        }
        
        .item-title {
            font-size: 1.2rem;
            margin-bottom: 0.5rem;
            color: #2c3e50;
        }
        
        .item-category {
            display: inline-block;
            background: #3498db;
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.8rem;
            margin-bottom: 0.5rem;
        }
        
        .item-price {
            font-weight: bold;
            color: #e74c3c;
            margin-bottom: 0.5rem;
        }
        
        /* Mensagens */
        .message {
            padding: 1rem;
            margin: 1rem 0;
            border-radius: 4px;
        }
        
        .success {
            background-color: #d4edda;
            color: #155724;
        }
        
        .error {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        /* Responsivo */
        @media (max-width: 768px) {
            .container {
                flex-direction: column;
            }
            
            aside {
                width: 100%;
            }
            
            .item-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header>
        <h1>🍽️ Painel Administrativo - Restaurante & Bar</h1>
    </header>
    
    <div class="container">
        <aside>
            <nav>
                <ul>
                    <li><a href="#cardapio-dia">📖 Cardápio do Dia</a></li>
                    <li><a href="#cardapio-bar">🍹 Cardápio do Bar</a></li>
                    <li><a href="#">🛒 Pedidos</a></li>
                    <li><a href="#">📊 Relatórios</a></li>
                    <li><a href="#">⚙️ Configurações</a></li>
                </ul>
            </nav>
        </aside>
        
        <main>
            <!-- Seção do Cardápio do Dia -->
            <section id="cardapio-dia" class="form-section">
                <h2>Gerenciar Cardápio do Dia</h2>
                
                <form id="form-cardapio-dia" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="inserir_cardapio">
                    <input type="hidden" name="id" id="cardapio-id">
                    <input type="hidden" name="imagem" id="cardapio-imagem">
                    
                    <div class="form-group">
                        <label for="cardapio-categoria">Categoria:</label>
                        <select id="cardapio-categoria" name="categoria" required>
                            <option value="Entrada">Entradas</option>
                            <option value="Prato Principal">Pratos Principais</option>
                            <option value="Lanche/Sanduíche">Lanches</option>
                            <option value="Bebida">Bebidas</option>
                            <option value="Sobremesa">Sobremesas</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="cardapio-nome">Nome do Prato:</label>
                        <input type="text" id="cardapio-nome" name="nome" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="cardapio-preco">Preço (MZN):</label>
                        <input type="number" step="0.01" id="cardapio-preco" name="preco" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="cardapio-descricao">Descrição:</label>
                        <textarea id="cardapio-descricao" name="descricao" required></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="cardapio-file">Imagem:</label>
                        <input type="file" id="cardapio-file" name="imagem_upload" accept="image/*">
                        <div id="cardapio-imagem-preview" style="margin-top: 10px;"></div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" id="btn-salvar-cardapio">Salvar</button>
                        <button type="button" id="btn-cancelar-cardapio" style="display: none;">Cancelar</button>
                        <button type="button" id="btn-remover-cardapio" class="btn-delete" style="display: none;">Remover</button>
                    </div>
                </form>
                
                <div id="message-cardapio" class="message" style="display: none;"></div>
                
                <h3 style="margin-top: 2rem;">Itens do Cardápio</h3>
                <div id="lista-cardapio" class="item-grid"></div>
            </section>
            
            <!-- Seção do Cardápio do Bar -->
            <section id="cardapio-bar" class="form-section">
                <h2>Gerenciar Cardápio do Bar</h2>
                
                <form id="form-cardapio-bar" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="inserir_bar">
                    <input type="hidden" name="id" id="bar-id">
                    <input type="hidden" name="imagem" id="bar-imagem">
                    
                    <div class="form-group">
                        <label for="bar-categoria">Categoria:</label>
                        <select id="bar-categoria" name="categoria" required>
                            <option value="Cocktail Clássico">Cocktails Clássicos</option>
                            <option value="Shot/Especial">Shots e Especiais</option>
                            <option value="Combo">Combos</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="bar-nome">Nome da Bebida:</label>
                        <input type="text" id="bar-nome" name="nome" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="bar-preco">Preço (MZN):</label>
                        <input type="number" step="0.01" id="bar-preco" name="preco" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="bar-descricao">Descrição:</label>
                        <textarea id="bar-descricao" name="descricao" required></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="bar-file">Imagem:</label>
                        <input type="file" id="bar-file" name="imagem_upload" accept="image/*">
                        <div id="bar-imagem-preview" style="margin-top: 10px;"></div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" id="btn-salvar-bar">Salvar</button>
                        <button type="button" id="btn-cancelar-bar" style="display: none;">Cancelar</button>
                        <button type="button" id="btn-remover-bar" class="btn-delete" style="display: none;">Remover</button>
                    </div>
                </form>
                
                <div id="message-bar" class="message" style="display: none;"></div>
                
                <h3 style="margin-top: 2rem;">Itens do Bar</h3>
                <div id="lista-bar" class="item-grid"></div>
            </section>
        </main>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            // Carregar itens ao iniciar
            carregarCardapio();
            carregarBar();
            
            // Manipulação de imagens
            $('#cardapio-file, #bar-file').change(function() {
                const formData = new FormData();
                formData.append('imagem', this.files[0]);
                
                $.ajax({
                    url: '',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        const isCardapio = $(this)[0].id === 'cardapio-file';
                        const prefix = isCardapio ? 'cardapio' : 'bar';
                        
                        $(`#${prefix}-imagem`).val(response.imagem);
                        $(`#${prefix}-imagem-preview`).html(
                            `<img src="${response.imagem}" style="max-width: 200px; max-height: 150px; border-radius: 4px;">`
                        );
                    }.bind(this)
                });
            });
            
            // Formulário Cardápio do Dia
            $('#form-cardapio-dia').submit(function(e) {
                e.preventDefault();
                
                const action = $('#cardapio-id').val() ? 'atualizar_cardapio' : 'inserir_cardapio';
                $('input[name="action"]').val(action);
                
                $.post('', $(this).serialize(), function(response) {
                    showMessage('message-cardapio', response.success, response.message);
                    if (response.success) {
                        resetForm('cardapio');
                        carregarCardapio();
                    }
                }, 'json');
            });
            
            // Formulário Cardápio do Bar
            $('#form-cardapio-bar').submit(function(e) {
                e.preventDefault();
                
                const action = $('#bar-id').val() ? 'atualizar_bar' : 'inserir_bar';
                $('input[name="action"]').val(action);
                
                $.post('', $(this).serialize(), function(response) {
                    showMessage('message-bar', response.success, response.message);
                    if (response.success) {
                        resetForm('bar');
                        carregarBar();
                    }
                }, 'json');
            });
            
            // Botões de edição/remoção
            $(document)
                .on('click', '.btn-editar-cardapio', editarItem.bind(null, 'cardapio'))
                .on('click', '.btn-editar-bar', editarItem.bind(null, 'bar'))
                .on('click', '#btn-remover-cardapio', removerItem.bind(null, 'cardapio'))
                .on('click', '#btn-remover-bar', removerItem.bind(null, 'bar'))
                .on('click', '#btn-cancelar-cardapio', cancelarEdicao.bind(null, 'cardapio'))
                .on('click', '#btn-cancelar-bar', cancelarEdicao.bind(null, 'bar'));
            
            // Funções auxiliares
            function carregarCardapio() {
                $.get('', {action: 'listar_cardapio'}, function(response) {
                    if (response.success) {
                        renderItens('lista-cardapio', response.data, 'cardapio');
                    }
                }, 'json');
            }
            
            function carregarBar() {
                $.get('', {action: 'listar_bar'}, function(response) {
                    if (response.success) {
                        renderItens('lista-bar', response.data, 'bar');
                    }
                }, 'json');
            }
            
            function renderItens(containerId, itens, tipo) {
                const $container = $(`#${containerId}`);
                $container.empty();
                
                itens.forEach(item => {
                    $container.append(`
                        <div class="item-card" data-id="${item.id}">
                            <div class="item-img" style="background-image: url('${item.imagem}')"></div>
                            <div class="item-content">
                                <span class="item-category">${item.categoria}</span>
                                <h3 class="item-title">${item.nome}</h3>
                                <p class="item-price">${parseFloat(item.preco).toFixed(2)} MZN</p>
                                <p>${item.descricao}</p>
                                <button class="btn-editar-${tipo}" data-id="${item.id}">Editar</button>
                            </div>
                        </div>
                    `);
                });
            }
            
            function editarItem(tipo, e) {
                const id = $(e.target).data('id');
                const action = `buscar_item&id=${id}&tipo=${tipo === 'cardapio' ? 'dia' : 'bar'}`;
                
                $.get('', {action}, function(response) {
                    if (response.success) {
                        const item = response.data;
                        const prefix = tipo;
                        
                        $(`#${prefix}-id`).val(item.id);
                        $(`#${prefix}-nome`).val(item.nome);
                        $(`#${prefix}-categoria`).val(item.categoria);
                        $(`#${prefix}-preco`).val(item.preco);
                        $(`#${prefix}-descricao`).val(item.descricao);
                        $(`#${prefix}-imagem`).val(item.imagem);
                        $(`#${prefix}-imagem-preview`).html(
                            `<img src="${item.imagem}" style="max-width: 200px; max-height: 150px; border-radius: 4px;">`
                        );
                        
                        $(`#btn-salvar-${tipo}`).text('Atualizar');
                        $(`#btn-cancelar-${tipo}, #btn-remover-${tipo}`).show();
                    }
                }, 'json');
            }
            
            function removerItem(tipo) {
                if (confirm('Tem certeza que deseja remover este item?')) {
                    const id = $(`#${tipo}-id`).val();
                    
                    $.post('', {
                        action: `remover_${tipo}`,
                        id: id
                    }, function(response) {
                        showMessage(`message-${tipo}`, response.success, response.message);
                        if (response.success) {
                            resetForm(tipo);
                            tipo === 'cardapio' ? carregarCardapio() : carregarBar();
                        }
                    }, 'json');
                }
            }
            
            function cancelarEdicao(tipo) {
                resetForm(tipo);
            }
            
            function resetForm(tipo) {
                $(`#form-cardapio-${tipo}`)[0].reset();
                $(`#${tipo}-id, #${tipo}-imagem`).val('');
                $(`#${tipo}-imagem-preview`).empty();
                $(`#btn-salvar-${tipo}`).text('Salvar');
                $(`#btn-cancelar-${tipo}, #btn-remover-${tipo}`).hide();
            }
            
            function showMessage(elementId, success, message) {
                const $element = $(`#${elementId}`);
                $element.text(message)
                    .removeClass('success error')
                    .addClass(success ? 'success' : 'error')
                    .show();
                
                setTimeout(() => $element.fadeOut(), 3000);
            }
        });
    </script>
</body>
</html>