<?php
// produtos.php
session_start();
require_once 'db.php';

// Verificar se o usuário está logado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Verificar permissões
$usuario_id = $_SESSION['usuario_id'];
$nivel_acesso = $_SESSION['nivel_acesso'] ?? '';
$usuario_nome = $_SESSION['usuario_nome'] ?? '';

// Obter configurações da mercearia
$config_result = $mysqli->query("SELECT nome_mercearia, moeda, logo_path FROM configuracoes LIMIT 1");
$config = $config_result->fetch_assoc();
$nome_mercearia = $config['nome_mercearia'] ?? 'Mercearia Sistema';
$moeda = $config['moeda'] ?? 'MZN';
$logo_mercearia = $config['logo_path'] ?? '';

// Processar parâmetros
$acao = $_GET['acao'] ?? 'listar';
$produto_id = $_GET['id'] ?? 0;

// Processar filtros
$categoria_id = $_GET['categoria_id'] ?? '';
$status = $_GET['status'] ?? 'ativos';
$estoque_baixo = isset($_GET['estoque_baixo']);
$vencimento_proximo = isset($_GET['vencimento_proximo']);
$busca = $_GET['busca'] ?? '';

// Obter categorias
$sql_categorias = "SELECT id, nome FROM categorias WHERE ativo = 1 ORDER BY nome";
$categorias = $mysqli->query($sql_categorias)->fetch_all(MYSQLI_ASSOC);

// Obter fornecedores
$sql_fornecedores = "SELECT id, nome FROM fornecedores WHERE ativo = 1 ORDER BY nome";
$fornecedores = $mysqli->query($sql_fornecedores)->fetch_all(MYSQLI_ASSOC);

// Processar formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['adicionar_produto'])) {
        $nome = $mysqli->real_escape_string($_POST['nome']);
        $categoria_id = intval($_POST['categoria_id']);
        $descricao = $mysqli->real_escape_string($_POST['descricao']);
        $tipo_quantidade = $mysqli->real_escape_string($_POST['tipo_quantidade']);
        $quantidade_por_embalagem = floatval($_POST['quantidade_por_embalagem']);
        $quantidade_estoque = floatval($_POST['quantidade_estoque']);
        $preco_compra = floatval($_POST['preco_compra']);
        $preco_venda = floatval($_POST['preco_venda']);
        $unidade_medida = $mysqli->real_escape_string($_POST['unidade_medida']);
        $estoque_minimo = floatval($_POST['estoque_minimo']);
        $fornecedor_id = intval($_POST['fornecedor_id']);
        $data_validade = !empty($_POST['data_validade']) ? $_POST['data_validade'] : null;
        $codigo_barras = $mysqli->real_escape_string($_POST['codigo_barras']);
        $ativo = isset($_POST['ativo']) ? 1 : 0;
        
        // CORREÇÃO: Validar e tratar código de barras vazio ou '0'
        if (empty($codigo_barras) || $codigo_barras == '0') {
            $codigo_barras = null; // Definir como NULL em vez de '0'
        } else {
            // Verificar se o código de barras já existe
            $sql_check = "SELECT id FROM produtos WHERE codigo_barras = ?";
            $stmt_check = $mysqli->prepare($sql_check);
            $stmt_check->bind_param("s", $codigo_barras);
            $stmt_check->execute();
            $stmt_check->store_result();
            
            if ($stmt_check->num_rows > 0) {
                $_SESSION['mensagem'] = "Erro: Código de barras já está em uso por outro produto.";
                $_SESSION['tipo_mensagem'] = "error";
                header("Location: produtos.php?acao=adicionar");
                exit();
            }
        }
        
        // Calcular margem de lucro
        $margem_lucro = 0;
        if ($preco_compra > 0) {
            $margem_lucro = (($preco_venda - $preco_compra) / $preco_compra) * 100;
        }
        
        $sql = "INSERT INTO produtos (
            nome, categoria_id, descricao, tipo_quantidade, quantidade_por_embalagem,
            quantidade_estoque, preco_compra, preco_venda, unidade_medida, estoque_minimo,
            fornecedor_id, data_validade, codigo_barras, ativo, margem_lucro, data_cadastro
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $stmt = $mysqli->prepare($sql);
        
        // CORREÇÃO: Alterar o tipo de bind para codigo_barras (s -> s para string ou NULL)
        if ($codigo_barras === null) {
            $stmt->bind_param(
                "sisssdddsdiisid", 
                $nome, $categoria_id, $descricao, $tipo_quantidade, $quantidade_por_embalagem,
                $quantidade_estoque, $preco_compra, $preco_venda, $unidade_medida, $estoque_minimo,
                $fornecedor_id, $data_validade, $codigo_barras, $ativo, $margem_lucro
            );
        } else {
            $stmt->bind_param(
                "sisssdddsdisisd", 
                $nome, $categoria_id, $descricao, $tipo_quantidade, $quantidade_por_embalagem,
                $quantidade_estoque, $preco_compra, $preco_venda, $unidade_medida, $estoque_minimo,
                $fornecedor_id, $data_validade, $codigo_barras, $ativo, $margem_lucro
            );
        }
        
        if ($stmt->execute()) {
            $produto_id = $stmt->insert_id;
            
            // Registrar no histórico de preços
            $sql_historico = "INSERT INTO historico_precos (produto_id, preco_compra, preco_venda, data_registro)
                             VALUES (?, ?, ?, NOW())";
            $stmt_historico = $mysqli->prepare($sql_historico);
            $stmt_historico->bind_param("idd", $produto_id, $preco_compra, $preco_venda);
            $stmt_historico->execute();
            
            // Registrar no log
            $sql_log = "INSERT INTO logs_produtos (produto_id, usuario_id, acao, descricao, data_log)
                       VALUES (?, ?, 'criacao', 'Produto criado: $nome', NOW())";
            $stmt_log = $mysqli->prepare($sql_log);
            $stmt_log->bind_param("ii", $produto_id, $usuario_id);
            $stmt_log->execute();
            
            $_SESSION['mensagem'] = "Produto adicionado com sucesso!";
            $_SESSION['tipo_mensagem'] = "success";
            header("Location: produtos.php?acao=editar&id=$produto_id");
            exit();
        } else {
            $_SESSION['mensagem'] = "Erro ao adicionar produto: " . $mysqli->error;
            $_SESSION['tipo_mensagem'] = "error";
        }
    }
    
    if (isset($_POST['editar_produto'])) {
        $produto_id = intval($_POST['produto_id']);
        $nome = $mysqli->real_escape_string($_POST['nome']);
        $categoria_id = intval($_POST['categoria_id']);
        $descricao = $mysqli->real_escape_string($_POST['descricao']);
        $tipo_quantidade = $mysqli->real_escape_string($_POST['tipo_quantidade']);
        $quantidade_por_embalagem = floatval($_POST['quantidade_por_embalagem']);
        $quantidade_estoque = floatval($_POST['quantidade_estoque']);
        $preco_compra = floatval($_POST['preco_compra']);
        $preco_venda = floatval($_POST['preco_venda']);
        $unidade_medida = $mysqli->real_escape_string($_POST['unidade_medida']);
        $estoque_minimo = floatval($_POST['estoque_minimo']);
        $fornecedor_id = intval($_POST['fornecedor_id']);
        $data_validade = !empty($_POST['data_validade']) ? $_POST['data_validade'] : null;
        $codigo_barras = $mysqli->real_escape_string($_POST['codigo_barras']);
        $ativo = isset($_POST['ativo']) ? 1 : 0;
        
        // CORREÇÃO: Validar e tratar código de barras vazio ou '0'
        if (empty($codigo_barras) || $codigo_barras == '0') {
            $codigo_barras = null; // Definir como NULL em vez de '0'
        } else {
            // Verificar se o código de barras já existe para outro produto
            $sql_check = "SELECT id FROM produtos WHERE codigo_barras = ? AND id != ?";
            $stmt_check = $mysqli->prepare($sql_check);
            $stmt_check->bind_param("si", $codigo_barras, $produto_id);
            $stmt_check->execute();
            $stmt_check->store_result();
            
            if ($stmt_check->num_rows > 0) {
                $_SESSION['mensagem'] = "Erro: Código de barras já está em uso por outro produto.";
                $_SESSION['tipo_mensagem'] = "error";
                header("Location: produtos.php?acao=editar&id=$produto_id");
                exit();
            }
        }
        
        // Verificar se os preços foram alterados
        $sql_antigo = "SELECT preco_compra, preco_venda FROM produtos WHERE id = ?";
        $stmt_antigo = $mysqli->prepare($sql_antigo);
        $stmt_antigo->bind_param("i", $produto_id);
        $stmt_antigo->execute();
        $produto_antigo = $stmt_antigo->get_result()->fetch_assoc();
        
        $preco_alterado = false;
        if ($produto_antigo['preco_compra'] != $preco_compra || $produto_antigo['preco_venda'] != $preco_venda) {
            $preco_alterado = true;
        }
        
        // Calcular margem de lucro
        $margem_lucro = 0;
        if ($preco_compra > 0) {
            $margem_lucro = (($preco_venda - $preco_compra) / $preco_compra) * 100;
        }
        
        // Iniciar transação para garantir consistência
        $mysqli->begin_transaction();
        
        try {
            $sql = "UPDATE produtos SET 
                    nome = ?, categoria_id = ?, descricao = ?, tipo_quantidade = ?, 
                    quantidade_por_embalagem = ?, quantidade_estoque = ?, preco_compra = ?, 
                    preco_venda = ?, unidade_medida = ?, estoque_minimo = ?, fornecedor_id = ?, 
                    data_validade = ?, codigo_barras = ?, ativo = ?, margem_lucro = ?, 
                    data_atualizacao = NOW()
                    WHERE id = ?";
            
            $stmt = $mysqli->prepare($sql);
            
            // CORREÇÃO: Alterar o tipo de bind para codigo_barras (s -> s para string ou NULL)
            if ($codigo_barras === null) {
                $stmt->bind_param(
                    "sisssdddsdiisiid", 
                    $nome, $categoria_id, $descricao, $tipo_quantidade, $quantidade_por_embalagem,
                    $quantidade_estoque, $preco_compra, $preco_venda, $unidade_medida, $estoque_minimo,
                    $fornecedor_id, $data_validade, $codigo_barras, $ativo, $margem_lucro, $produto_id
                );
            } else {
                $stmt->bind_param(
                    "sisssdddsdisisdi", 
                    $nome, $categoria_id, $descricao, $tipo_quantidade, $quantidade_por_embalagem,
                    $quantidade_estoque, $preco_compra, $preco_venda, $unidade_medida, $estoque_minimo,
                    $fornecedor_id, $data_validade, $codigo_barras, $ativo, $margem_lucro, $produto_id
                );
            }
            
            if (!$stmt->execute()) {
                throw new Exception("Erro ao atualizar produto: " . $stmt->error);
            }
            
            // Registrar alteração de preço se necessário
            if ($preco_alterado) {
                $sql_historico = "INSERT INTO historico_precos (produto_id, preco_compra, preco_venda, data_registro)
                                 VALUES (?, ?, ?, NOW())";
                $stmt_historico = $mysqli->prepare($sql_historico);
                $stmt_historico->bind_param("idd", $produto_id, $preco_compra, $preco_venda);
                
                if (!$stmt_historico->execute()) {
                    throw new Exception("Erro ao registrar histórico de preços: " . $stmt_historico->error);
                }
            }
            
            // Registrar no log
            $sql_log = "INSERT INTO logs_produtos (produto_id, usuario_id, acao, descricao, data_log)
                       VALUES (?, ?, 'edicao', 'Produto atualizado: $nome', NOW())";
            $stmt_log = $mysqli->prepare($sql_log);
            $stmt_log->bind_param("ii", $produto_id, $usuario_id);
            
            if (!$stmt_log->execute()) {
                throw new Exception("Erro ao registrar log: " . $stmt_log->error);
            }
            
            // Commit da transação
            $mysqli->commit();
            
            $_SESSION['mensagem'] = "Produto atualizado com sucesso!";
            $_SESSION['tipo_mensagem'] = "success";
            header("Location: produtos.php?acao=editar&id=$produto_id");
            exit();
            
        } catch (Exception $e) {
            // Rollback em caso de erro
            $mysqli->rollback();
            $_SESSION['mensagem'] = $e->getMessage();
            $_SESSION['tipo_mensagem'] = "error";
        }
    }
    
    if (isset($_POST['ajustar_estoque'])) {
        $produto_id = intval($_POST['produto_id']);
        $quantidade_nova = floatval($_POST['quantidade_nova']);
        $motivo = $mysqli->real_escape_string($_POST['motivo']);
        $observacoes = $mysqli->real_escape_string($_POST['observacoes']);
        
        // Obter quantidade atual
        $sql_atual = "SELECT quantidade_estoque, nome FROM produtos WHERE id = ?";
        $stmt_atual = $mysqli->prepare($sql_atual);
        $stmt_atual->bind_param("i", $produto_id);
        $stmt_atual->execute();
        $produto = $stmt_atual->get_result()->fetch_assoc();
        
        $quantidade_anterior = $produto['quantidade_estoque'];
        
        // Iniciar transação
        $mysqli->begin_transaction();
        
        try {
            // Atualizar estoque
            $sql_update = "UPDATE produtos SET quantidade_estoque = ?, data_atualizacao = NOW() WHERE id = ?";
            $stmt_update = $mysqli->prepare($sql_update);
            $stmt_update->bind_param("di", $quantidade_nova, $produto_id);
            
            if (!$stmt_update->execute()) {
                throw new Exception("Erro ao atualizar estoque: " . $stmt_update->error);
            }
            
            // Registrar ajuste
            $sql_ajuste = "INSERT INTO ajustes_estoque (produto_id, usuario_id, quantidade_anterior, 
                          quantidade_nova, motivo, observacoes, data_ajuste)
                          VALUES (?, ?, ?, ?, ?, ?, NOW())";
            $stmt_ajuste = $mysqli->prepare($sql_ajuste);
            $stmt_ajuste->bind_param("iiddss", $produto_id, $usuario_id, $quantidade_anterior, 
                                   $quantidade_nova, $motivo, $observacoes);
            
            if (!$stmt_ajuste->execute()) {
                throw new Exception("Erro ao registrar ajuste de estoque: " . $stmt_ajuste->error);
            }
            
            // Registrar no histórico
            $tipo_movimento = $quantidade_nova > $quantidade_anterior ? 'entrada' : 'saida';
            $quantidade_movimento = abs($quantidade_nova - $quantidade_anterior);
            
            $sql_historico = "INSERT INTO historico_estoque (produto_id, usuario_id, quantidade, 
                             preco_custo, tipo_movimento, data_movimento, observacoes, origem_movimento)
                             VALUES (?, ?, ?, ?, ?, NOW(), ?, 'ajuste')";
            $stmt_historico = $mysqli->prepare($sql_historico);
            
            // Obter preço de custo atual
            $sql_preco = "SELECT preco_compra FROM produtos WHERE id = ?";
            $stmt_preco = $mysqli->prepare($sql_preco);
            $stmt_preco->bind_param("i", $produto_id);
            $stmt_preco->execute();
            $preco_custo = $stmt_preco->get_result()->fetch_assoc()['preco_compra'];
            
            $observacoes_historico = "Ajuste de estoque: $motivo. " . $observacoes;
            $stmt_historico->bind_param("iiddss", $produto_id, $usuario_id, $quantidade_movimento, 
                                      $preco_custo, $tipo_movimento, $observacoes_historico);
            
            if (!$stmt_historico->execute()) {
                throw new Exception("Erro ao registrar histórico de estoque: " . $stmt_historico->error);
            }
            
            // Registrar no log
            $sql_log = "INSERT INTO logs_produtos (produto_id, usuario_id, acao, descricao, data_log)
                       VALUES (?, ?, 'ajuste_estoque', 'Ajuste de estoque: $motivo. De $quantidade_anterior para $quantidade_nova', NOW())";
            $stmt_log = $mysqli->prepare($sql_log);
            $stmt_log->bind_param("ii", $produto_id, $usuario_id);
            
            if (!$stmt_log->execute()) {
                throw new Exception("Erro ao registrar log: " . $stmt_log->error);
            }
            
            // Commit da transação
            $mysqli->commit();
            
            $_SESSION['mensagem'] = "Estoque ajustado com sucesso!";
            $_SESSION['tipo_mensagem'] = "success";
            header("Location: produtos.php?acao=editar&id=$produto_id");
            exit();
            
        } catch (Exception $e) {
            // Rollback em caso de erro
            $mysqli->rollback();
            $_SESSION['mensagem'] = $e->getMessage();
            $_SESSION['tipo_mensagem'] = "error";
        }
    }
    
    if (isset($_POST['excluir_produto'])) {
        $produto_id = intval($_POST['produto_id']);
        
        // Verificar se o produto tem vendas associadas
        $sql_vendas = "SELECT COUNT(*) as total FROM itens_venda WHERE produto_id = ?";
        $stmt_vendas = $mysqli->prepare($sql_vendas);
        $stmt_vendas->bind_param("i", $produto_id);
        $stmt_vendas->execute();
        $total_vendas = $stmt_vendas->get_result()->fetch_assoc()['total'];
        
        if ($total_vendas > 0) {
            $_SESSION['mensagem'] = "Não é possível excluir o produto pois existem vendas associadas a ele.";
            $_SESSION['tipo_mensagem'] = "error";
        } else {
            // Obter nome do produto para o log
            $sql_nome = "SELECT nome FROM produtos WHERE id = ?";
            $stmt_nome = $mysqli->prepare($sql_nome);
            $stmt_nome->bind_param("i", $produto_id);
            $stmt_nome->execute();
            $nome_produto = $stmt_nome->get_result()->fetch_assoc()['nome'];
            
            // Iniciar transação
            $mysqli->begin_transaction();
            
            try {
                // "Excluir" (desativar) o produto
                $sql = "UPDATE produtos SET ativo = 0, data_atualizacao = NOW() WHERE id = ?";
                $stmt = $mysqli->prepare($sql);
                $stmt->bind_param("i", $produto_id);
                
                if (!$stmt->execute()) {
                    throw new Exception("Erro ao excluir produto: " . $stmt->error);
                }
                
                // Registrar no log
                $sql_log = "INSERT INTO logs_produtos (produto_id, usuario_id, acao, descricao, data_log)
                           VALUES (?, ?, 'exclusao', 'Produto excluído: $nome_produto', NOW())";
                $stmt_log = $mysqli->prepare($sql_log);
                $stmt_log->bind_param("ii", $produto_id, $usuario_id);
                
                if (!$stmt_log->execute()) {
                    throw new Exception("Erro ao registrar log: " . $stmt_log->error);
                }
                
                // Commit da transação
                $mysqli->commit();
                
                $_SESSION['mensagem'] = "Produto excluído com sucesso!";
                $_SESSION['tipo_mensagem'] = "success";
                header("Location: produtos.php");
                exit();
                
            } catch (Exception $e) {
                // Rollback em caso de erro
                $mysqli->rollback();
                $_SESSION['mensagem'] = $e->getMessage();
                $_SESSION['tipo_mensagem'] = "error";
            }
        }
    }
}

// Obter lista de produtos
if ($acao === 'listar') {
    $sql = "SELECT p.*, c.nome as categoria_nome, f.nome as fornecedor_nome,
                   DATEDIFF(p.data_validade, CURDATE()) as dias_vencimento
            FROM produtos p
            LEFT JOIN categorias c ON p.categoria_id = c.id
            LEFT JOIN fornecedores f ON p.fornecedor_id = f.id
            WHERE 1=1";
    
    $params = [];
    $types = '';
    
    if ($status === 'ativos') {
        $sql .= " AND p.ativo = 1";
    } elseif ($status === 'inativos') {
        $sql .= " AND p.ativo = 0";
    }
    
    if (!empty($categoria_id)) {
        $sql .= " AND p.categoria_id = ?";
        $params[] = $categoria_id;
        $types .= 'i';
    }
    
    if ($estoque_baixo) {
        $sql .= " AND p.quantidade_estoque <= p.estoque_minimo AND p.quantidade_estoque > 0";
    }
    
    if ($vencimento_proximo) {
        $sql .= " AND p.data_validade IS NOT NULL 
                 AND p.data_validade <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                 AND p.data_validade >= CURDATE()";
    }
    
    if (!empty($busca)) {
        $sql .= " AND (p.nome LIKE ? OR p.descricao LIKE ? OR p.codigo_barras LIKE ?)";
        $termo_busca = "%$busca%";
        $params[] = $termo_busca;
        $params[] = $termo_busca;
        $params[] = $termo_busca;
        $types .= 'sss';
    }
    
    $sql .= " ORDER BY p.nome";
    
    $stmt = $mysqli->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $produtos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Obter detalhes de um produto específico
if (($acao === 'editar' || $acao === 'ver') && $produto_id > 0) {
    $sql_produto = "SELECT p.*, c.nome as categoria_nome, f.nome as fornecedor_nome,
                           DATEDIFF(p.data_validade, CURDATE()) as dias_vencimento
                    FROM produtos p
                    LEFT JOIN categorias c ON p.categoria_id = c.id
                    LEFT JOIN fornecedores f ON p.fornecedor_id = f.id
                    WHERE p.id = ?";
    $stmt_produto = $mysqli->prepare($sql_produto);
    $stmt_produto->bind_param("i", $produto_id);
    $stmt_produto->execute();
    $produto = $stmt_produto->get_result()->fetch_assoc();
    
    if (!$produto) {
        $_SESSION['mensagem'] = "Produto não encontrado!";
        $_SESSION['tipo_mensagem'] = "error";
        header("Location: produtos.php");
        exit();
    }
    
    // Obter histórico de preços
    $sql_historico_precos = "SELECT * FROM historico_precos 
                            WHERE produto_id = ? 
                            ORDER BY data_registro DESC 
                            LIMIT 10";
    $stmt_historico = $mysqli->prepare($sql_historico_precos);
    $stmt_historico->bind_param("i", $produto_id);
    $stmt_historico->execute();
    $historico_precos = $stmt_historico->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Obter histórico de estoque
    $sql_historico_estoque = "SELECT ae.*, u.nome as usuario_nome
                             FROM ajustes_estoque ae
                             LEFT JOIN usuarios u ON ae.usuario_id = u.id
                             WHERE ae.produto_id = ?
                             ORDER BY ae.data_ajuste DESC 
                             LIMIT 10";
    $stmt_estoque = $mysqli->prepare($sql_historico_estoque);
    $stmt_estoque->bind_param("i", $produto_id);
    $stmt_estoque->execute();
    $historico_estoque = $stmt_estoque->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Obter movimentos do histórico
    $sql_movimentos = "SELECT he.*, u.nome as usuario_nome
                      FROM historico_estoque he
                      LEFT JOIN usuarios u ON he.usuario_id = u.id
                      WHERE he.produto_id = ?
                      ORDER BY he.data_movimento DESC 
                      LIMIT 20";
    $stmt_movimentos = $mysqli->prepare($sql_movimentos);
    $stmt_movimentos->bind_param("i", $produto_id);
    $stmt_movimentos->execute();
    $movimentos_estoque = $stmt_movimentos->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Calcular estatísticas de vendas
    $sql_vendas = "SELECT 
                   SUM(iv.quantidade) as total_vendido,
                   SUM(iv.preco_total) as total_receita,
                   COUNT(DISTINCT iv.venda_id) as total_vendas,
                   MAX(v.data_venda) as ultima_venda
                   FROM itens_venda iv
                   LEFT JOIN vendas v ON iv.venda_id = v.id
                   WHERE iv.produto_id = ?";
    $stmt_vendas = $mysqli->prepare($sql_vendas);
    $stmt_vendas->bind_param("i", $produto_id);
    $stmt_vendas->execute();
    $estatisticas_vendas = $stmt_vendas->get_result()->fetch_assoc();
}

// Estatísticas gerais
$sql_stats = "SELECT 
              COUNT(*) as total_produtos,
              SUM(CASE WHEN ativo = 1 THEN 1 ELSE 0 END) as ativos,
              SUM(CASE WHEN ativo = 0 THEN 1 ELSE 0 END) as inativos,
              SUM(CASE WHEN quantidade_estoque <= estoque_minimo AND quantidade_estoque > 0 THEN 1 ELSE 0 END) as estoque_baixo,
              SUM(CASE WHEN quantidade_estoque = 0 THEN 1 ELSE 0 END) as estoque_zerado,
              SUM(quantidade_estoque * preco_compra) as valor_total_estoque,
              AVG(margem_lucro) as margem_media
              FROM produtos";
$estatisticas = $mysqli->query($sql_stats)->fetch_assoc();
?>


<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Produtos - <?php echo $nome_mercearia; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --azul-principal: #1e88e5;
            --azul-escuro: #0d47a1;
            --azul-claro: #bbdefb;
            --branco: #ffffff;
            --cinza-claro: #f5f5f5;
            --cinza-escuro: #424242;
            --verde: #4caf50;
            --vermelho: #f44336;
            --laranja: #ff9800;
            --roxo: #9c27b0;
            --amarelo: #ffeb3b;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: var(--cinza-claro);
            color: var(--cinza-escuro);
            line-height: 1.6;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        header {
            background: linear-gradient(135deg, var(--azul-principal), var(--azul-escuro));
            color: var(--branco);
            padding: 15px 0;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 20px;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 24px;
            font-weight: bold;
        }
        
        .logo-img {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            object-fit: cover;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(45deg, var(--azul-principal), var(--roxo));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 16px;
        }
        
        .page-title {
            margin-bottom: 25px;
            color: var(--azul-escuro);
            border-bottom: 2px solid var(--azul-claro);
            padding-bottom: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .page-title h1 {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .estatisticas {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        
        .estatistica-item {
            background: linear-gradient(135deg, var(--branco), #f8f9fa);
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            text-align: center;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: 1px solid #e9ecef;
        }
        
        .estatistica-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.12);
        }
        
        .estatistica-numero {
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 8px;
            background: linear-gradient(135deg, var(--azul-principal), var(--azul-escuro));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .estatistica-titulo {
            font-size: 14px;
            color: var(--cinza-escuro);
            font-weight: 500;
        }
        
        .filtros {
            background: var(--branco);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.06);
        }
        
        .filtros-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group label {
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--azul-escuro);
        }
        
        .form-control {
            padding: 12px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--azul-principal);
            box-shadow: 0 0 0 3px rgba(30, 136, 229, 0.1);
        }
        
        .btn {
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            font-size: 14px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--azul-principal), var(--azul-escuro));
            color: var(--branco);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(30, 136, 229, 0.3);
        }
        
        .btn-secondary {
            background: var(--branco);
            color: var(--cinza-escuro);
            border: 2px solid #e9ecef;
        }
        
        .btn-secondary:hover {
            background: #f8f9fa;
            border-color: var(--azul-claro);
            transform: translateY(-2px);
        }
        
        .btn-success {
            background: linear-gradient(135deg, var(--verde), #2e7d32);
            color: white;
        }
        
        .btn-danger {
            background: linear-gradient(135deg, var(--vermelho), #c62828);
            color: white;
        }
        
        .btn-warning {
            background: linear-gradient(135deg, var(--laranja), #ef6c00);
            color: white;
        }
        
        .btn-info {
            background: linear-gradient(135deg, var(--roxo), #6a1b9a);
            color: white;
        }
        
        .tabela-container {
            background: var(--branco);
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            overflow: hidden;
            margin-bottom: 30px;
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #f1f3f4;
        }
        
        th {
            background: var(--azul-claro);
            font-weight: 600;
            color: var(--azul-escuro);
            position: sticky;
            top: 0;
        }
        
        tr:hover {
            background: #fafbfc;
        }
        
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-ativo {
            background: #e8f5e9;
            color: #2e7d32;
        }
        
        .status-inativo {
            background: #ffebee;
            color: #c62828;
        }
        
        .status-alerta {
            background: #fff3e0;
            color: #ef6c00;
        }
        
        .status-perigo {
            background: #ffebee;
            color: #d32f2f;
        }
        
        .preco {
            font-weight: 600;
            color: var(--verde);
        }
        
        .estoque-baixo {
            color: var(--laranja);
            font-weight: 600;
        }
        
        .estoque-zerado {
            color: var(--vermelho);
            font-weight: 600;
        }
        
        .acoes {
            display: flex;
            gap: 8px;
        }
        
        .btn-sm {
            padding: 8px 12px;
            font-size: 12px;
            border-radius: 6px;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }
        
        .empty-state i {
            font-size: 64px;
            margin-bottom: 20px;
            display: block;
            opacity: 0.5;
        }
        
        .empty-state h3 {
            margin-bottom: 10px;
            color: var(--azul-escuro);
        }
        
        .empty-state p {
            margin-bottom: 20px;
        }
        
        .form-container {
            background: var(--branco);
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            margin-bottom: 30px;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        
        .form-section {
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f1f3f4;
        }
        
        .form-section-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--azul-escuro);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            padding-top: 20px;
            border-top: 2px solid #f1f3f4;
        }
        
        .produto-detalhes {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }
        
        .detalhe-card {
            background: var(--branco);
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }
        
        .detalhe-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f1f3f4;
        }
        
        .detalhe-titulo {
            font-size: 18px;
            font-weight: 600;
            color: var(--azul-escuro);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .info-item {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        
        .info-label {
            font-size: 12px;
            color: #6c757d;
            font-weight: 500;
        }
        
        .info-valor {
            font-size: 16px;
            font-weight: 600;
            color: var(--cinza-escuro);
        }
        
        .historico-list {
            max-height: 300px;
            overflow-y: auto;
        }
        
        .historico-item {
            padding: 15px;
            border-bottom: 1px solid #f1f3f4;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .historico-item:last-child {
            border-bottom: none;
        }
        
        .historico-info {
            flex: 1;
        }
        
        .historico-data {
            font-size: 12px;
            color: #6c757d;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        
        .modal-content {
            background-color: var(--branco);
            margin: 5% auto;
            padding: 25px;
            border-radius: 12px;
            width: 90%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f1f3f4;
        }
        
        .modal-title {
            font-size: 20px;
            font-weight: 600;
            color: var(--azul-escuro);
        }
        
        .close {
            color: #6c757d;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            transition: color 0.3s ease;
        }
        
        .close:hover {
            color: var(--vermelho);
        }
        
        .mensagem {
            padding: 15px;
            margin-bottom: 25px;
            border-radius: 8px;
            display: none;
        }
        
        .mensagem.success {
            background: #e8f5e9;
            color: #2e7d32;
            border: 2px solid #c8e6c9;
            display: block;
        }
        
        .mensagem.error {
            background: #ffebee;
            color: #c62828;
            border: 2px solid #ffcdd2;
            display: block;
        }
        
        .mensagem.warning {
            background: #fff3e0;
            color: #ef6c00;
            border: 2px solid #ffe0b2;
            display: block;
        }
        
        .badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }
        
        .badge-success {
            background: #e8f5e9;
            color: #2e7d32;
        }
        
        .badge-warning {
            background: #fff3e0;
            color: #ef6c00;
        }
        
        .badge-danger {
            background: #ffebee;
            color: #c62828;
        }
        
        .badge-info {
            background: #e3f2fd;
            color: #1565c0;
        }
        
        @media (max-width: 1024px) {
            .produto-detalhes {
                grid-template-columns: 1fr;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 15px;
            }
            
            .header-content {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .user-info {
                justify-content: center;
            }
            
            .estatisticas {
                grid-template-columns: 1fr;
            }
            
            .filtros-grid {
                grid-template-columns: 1fr;
            }
            
            .acoes {
                flex-direction: column;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }
        
        @media (max-width: 480px) {
            .page-title {
                flex-direction: column;
                text-align: center;
            }
            
            .modal-content {
                width: 95%;
                margin: 10% auto;
                padding: 15px;
            }
        }
    </style>
</head>
<body>




    <header>

    <?php include 'includes/header_admin1.php' ; ?>

    <!--
        <div class="container header-content">
            <div class="logo">
                <?php if (!empty($logo_mercearia)): ?>
                    <img src="<?php echo $logo_mercearia; ?>" alt="<?php echo $nome_mercearia; ?>" class="logo-img">
                <?php endif; ?>
                <span><?php echo $nome_mercearia; ?></span>
            </div>
            <div class="user-info">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($usuario_nome, 0, 1)); ?>
                </div>
                <span><?php echo $usuario_nome; ?></span>
                <a href="notificacoes.php" class="btn btn-secondary btn-sm">
                    <i class="fas fa-bell"></i> Notificações
                </a>
                <a href="dashboard.php" class="btn btn-secondary btn-sm">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="logout.php" class="btn btn-secondary btn-sm">
                    <i class="fas fa-sign-out-alt"></i> Sair
                </a>
            </div>
        </div>

                -->

    </header>
                
    
    <div class="container">
        <!-- Mensagens -->
        <?php if (isset($_SESSION['mensagem'])): ?>
            <div class="mensagem <?php echo $_SESSION['tipo_mensagem']; ?>">
                <i class="fas <?php echo $_SESSION['tipo_mensagem'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                <?php echo $_SESSION['mensagem']; unset($_SESSION['mensagem']); unset($_SESSION['tipo_mensagem']); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($acao === 'listar'): ?>
            <!-- LISTAGEM DE PRODUTOS -->
            <div class="page-title">
                <h1><i class="fas fa-boxes"></i> Gestão de Produtos</h1>
                <a href="produtos01.php?acao=novo" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Novo Produto
                </a>
            </div>
            
            <!-- Estatísticas -->
            <div class="estatisticas">
                <div class="estatistica-item">
                    <div class="estatistica-numero"><?php echo $estatisticas['total_produtos']; ?></div>
                    <div class="estatistica-titulo">Total de Produtos</div>
                </div>
                <div class="estatistica-item">
                    <div class="estatistica-numero"><?php echo $estatisticas['ativos']; ?></div>
                    <div class="estatistica-titulo">Produtos Ativos</div>
                </div>
                <div class="estatistica-item">
                    <div class="estatistica-numero"><?php echo $estatisticas['estoque_baixo']; ?></div>
                    <div class="estatistica-titulo">Estoque Baixo</div>
                </div>
                <div class="estatistica-item">
                    <div class="estatistica-numero"><?php echo $estatisticas['estoque_zerado']; ?></div>
                    <div class="estatistica-titulo">Estoque Zerado</div>
                </div>
                <div class="estatistica-item">
                    <div class="estatistica-numero"><?php echo number_format($estatisticas['margem_media'], 1); ?>%</div>
                    <div class="estatistica-titulo">Margem Média</div>
                </div>
            </div>
            
            <!-- Filtros -->
            <div class="filtros">
                <form method="GET" class="filtros-grid">
                    <input type="hidden" name="acao" value="listar">
                    
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select name="status" id="status" class="form-control">
                            <option value="ativos" <?php echo $status === 'ativos' ? 'selected' : ''; ?>>Ativos</option>
                            <option value="inativos" <?php echo $status === 'inativos' ? 'selected' : ''; ?>>Inativos</option>
                            <option value="todos" <?php echo $status === 'todos' ? 'selected' : ''; ?>>Todos</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="categoria_id">Categoria</label>
                        <select name="categoria_id" id="categoria_id" class="form-control">
                            <option value="">Todas as Categorias</option>
                            <?php foreach ($categorias as $categoria): ?>
                                <option value="<?php echo $categoria['id']; ?>" <?php echo $categoria_id == $categoria['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($categoria['nome']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="busca">Buscar Produto</label>
                        <input type="text" name="busca" id="busca" class="form-control" 
                               placeholder="Nome, descrição ou código..." value="<?php echo htmlspecialchars($busca); ?>">
                    </div>
                    
                    <div class="form-group" style="grid-column: 1 / -1;">
                        <div style="display: flex; gap: 15px; align-items: center;">
                            <label style="display: flex; align-items: center; gap: 8px;">
                                <input type="checkbox" name="estoque_baixo" <?php echo $estoque_baixo ? 'checked' : ''; ?>>
                                <span>Mostrar apenas estoque baixo</span>
                            </label>
                            
                            <label style="display: flex; align-items: center; gap: 8px;">
                                <input type="checkbox" name="vencimento_proximo" <?php echo $vencimento_proximo ? 'checked' : ''; ?>>
                                <span>Vencimento próximo</span>
                            </label>
                        </div>
                    </div>
                    
                    <div class="form-group" style="grid-column: 1 / -1; text-align: center;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i> Filtrar
                        </button>
                        <a href="produtos01.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Limpar
                        </a>
                    </div>
                </form>
            </div>
            
            <!-- Tabela de Produtos -->
            <div class="tabela-container">
                <table>
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th>Categoria</th>
                            <th>Estoque</th>
                            <th>Preço Compra</th>
                            <th>Preço Venda</th>
                            <th>Margem</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($produtos) > 0): ?>
                            <?php foreach ($produtos as $produto): ?>
                                <?php
                                $status_class = '';
                                $status_text = '';
                                
                                if (!$produto['ativo']) {
                                    $status_class = 'status-inativo';
                                    $status_text = 'Inativo';
                                } elseif ($produto['quantidade_estoque'] == 0) {
                                    $status_class = 'status-perigo';
                                    $status_text = 'Estoque Zerado';
                                } elseif ($produto['quantidade_estoque'] <= $produto['estoque_minimo']) {
                                    $status_class = 'status-alerta';
                                    $status_text = 'Estoque Baixo';
                                } else {
                                    $status_class = 'status-ativo';
                                    $status_text = 'Ativo';
                                }
                                
                                $margem_color = $produto['margem_lucro'] >= 20 ? 'verde' : ($produto['margem_lucro'] >= 10 ? 'laranja' : 'vermelho');
                                ?>
                                
                                <tr>
                                    <td>
                                        <div style="font-weight: 600;"><?php echo htmlspecialchars($produto['nome']); ?></div>
                                        <?php if (!empty($produto['codigo_barras'])): ?>
                                            <div style="font-size: 12px; color: #6c757d;">
                                                <?php echo htmlspecialchars($produto['codigo_barras']); ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($produto['categoria_nome'] ?? 'N/A'); ?></td>
                                    <td>
                                        <?php if ($produto['quantidade_estoque'] == 0): ?>
                                            <span class="estoque-zerado"><?php echo $produto['quantidade_estoque']; ?> <?php echo $produto['unidade_medida']; ?></span>
                                        <?php elseif ($produto['quantidade_estoque'] <= $produto['estoque_minimo']): ?>
                                            <span class="estoque-baixo"><?php echo $produto['quantidade_estoque']; ?> <?php echo $produto['unidade_medida']; ?></span>
                                            <div style="font-size: 11px; color: #ff9800;">
                                                Mín: <?php echo $produto['estoque_minimo']; ?>
                                            </div>
                                        <?php else: ?>
                                            <?php echo $produto['quantidade_estoque']; ?> <?php echo $produto['unidade_medida']; ?>
                                            <div style="font-size: 11px; color: #6c757d;">
                                                Mín: <?php echo $produto['estoque_minimo']; ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="preco"><?php echo number_format($produto['preco_compra'], 2, ',', '.'); ?> <?php echo $moeda; ?></td>
                                    <td class="preco"><?php echo number_format($produto['preco_venda'], 2, ',', '.'); ?> <?php echo $moeda; ?></td>
                                    <td>
                                        <span style="color: <?php echo $margem_color; ?>; font-weight: 600;">
                                            <?php echo number_format($produto['margem_lucro'] ?? 0, 1, ',', '.'); ?>%
                                        </span>
                                    </td>
                                    <td>
                                        <span class="status-badge <?php echo $status_class; ?>">
                                            <?php echo $status_text; ?>
                                        </span>
                                        <?php if ($produto['dias_vencimento'] !== null && $produto['dias_vencimento'] < 7): ?>
                                            <div style="font-size: 11px; color: #f44336; margin-top: 5px;">
                                                Vence em <?php echo $produto['dias_vencimento']; ?> dias
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="acoes">
                                        <a href="produtos01.php?acao=editar&id=<?php echo $produto['id']; ?>" class="btn btn-primary btn-sm">
                                            <i class="fas fa-edit"></i> Editar
                                        </a>
                                        <a href="produtos01.php?acao=ver&id=<?php echo $produto['id']; ?>" class="btn btn-secondary btn-sm">
                                            <i class="fas fa-eye"></i> Ver
                                        </a>
                                        <button type="button" class="btn btn-info btn-sm btn-ajustar-estoque" 
                                                data-id="<?php echo $produto['id']; ?>"
                                                data-nome="<?php echo htmlspecialchars($produto['nome']); ?>"
                                                data-estoque="<?php echo $produto['quantidade_estoque']; ?>">
                                            <i class="fas fa-sliders-h"></i> Ajustar
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 40px;">
                                    <div class="empty-state">
                                        <i class="fas fa-box-open"></i>
                                        <h3>Nenhum produto encontrado</h3>
                                        <p>Não há produtos correspondentes aos filtros aplicados.</p>
                                        <a href="produtos01.php" class="btn btn-primary">
                                            <i class="fas fa-times"></i> Limpar Filtros
                                        </a>
                                        <a href="produtos01.php?acao=novo" class="btn btn-success">
                                            <i class="fas fa-plus"></i> Adicionar Primeiro Produto
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
        <?php elseif ($acao === 'novo' || $acao === 'editar'): ?>
            <!-- FORMULÁRIO DE PRODUTO -->
            <?php 
            $titulo_pagina = $acao === 'novo' ? 'Novo Produto' : 'Editar Produto';
            $icone_pagina = $acao === 'novo' ? 'fa-plus' : 'fa-edit';
            $produto = $acao === 'editar' ? $produto : [];
            ?>
            
            <div class="page-title">
                <h1><i class="fas <?php echo $icone_pagina; ?>"></i> <?php echo $titulo_pagina; ?></h1>
                <div>
                    <a href="produtos01.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Voltar
                    </a>
                </div>
            </div>
            
            <div class="form-container">
                <form method="POST" id="formProduto">
                    <?php if ($acao === 'editar'): ?>
                        <input type="hidden" name="produto_id" value="<?php echo $produto_id; ?>">
                    <?php endif; ?>
                    
                    <div class="form-section">
                        <div class="form-section-title">
                            <i class="fas fa-info-circle"></i> Informações Básicas
                        </div>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="nome">Nome do Produto *</label>
                                <input type="text" id="nome" name="nome" class="form-control" 
                                       value="<?php echo htmlspecialchars($produto['nome'] ?? ''); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="categoria_id">Categoria *</label>
                                <select id="categoria_id" name="categoria_id" class="form-control" required>
                                    <option value="">Selecione uma categoria...</option>
                                    <?php foreach ($categorias as $categoria): ?>
                                        <option value="<?php echo $categoria['id']; ?>" 
                                            <?php echo ($produto['categoria_id'] ?? '') == $categoria['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($categoria['nome']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="codigo_barras">Código de Barras</label>
                                <input type="text" id="codigo_barras" name="codigo_barras" class="form-control" 
                                       value="<?php echo htmlspecialchars($produto['codigo_barras'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="fornecedor_id">Fornecedor</label>
                                <select id="fornecedor_id" name="fornecedor_id" class="form-control">
                                    <option value="">Selecione um fornecedor...</option>
                                    <?php foreach ($fornecedores as $fornecedor): ?>
                                        <option value="<?php echo $fornecedor['id']; ?>" 
                                            <?php echo ($produto['fornecedor_id'] ?? '') == $fornecedor['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($fornecedor['nome']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="descricao">Descrição</label>
                            <textarea id="descricao" name="descricao" class="form-control" 
                                      rows="3"><?php echo htmlspecialchars($produto['descricao'] ?? ''); ?></textarea>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <div class="form-section-title">
                            <i class="fas fa-box"></i> Gestão de Estoque
                        </div>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="unidade_medida">Unidade de Medida *</label>
                                <select id="unidade_medida" name="unidade_medida" class="form-control" required>
                                    <option value="un" <?php echo ($produto['unidade_medida'] ?? '') === 'un' ? 'selected' : ''; ?>>Unidade (un)</option>
                                    <option value="kg" <?php echo ($produto['unidade_medida'] ?? '') === 'kg' ? 'selected' : ''; ?>>Quilograma (kg)</option>
                                    <option value="lt" <?php echo ($produto['unidade_medida'] ?? '') === 'lt' ? 'selected' : ''; ?>>Litro (lt)</option>
                                    <option value="mt" <?php echo ($produto['unidade_medida'] ?? '') === 'mt' ? 'selected' : ''; ?>>Metro (mt)</option>
                                    <option value="cx" <?php echo ($produto['unidade_medida'] ?? '') === 'cx' ? 'selected' : ''; ?>>Caixa (cx)</option>
                                    <option value="pc" <?php echo ($produto['unidade_medida'] ?? '') === 'pc' ? 'selected' : ''; ?>>Pacote (pc)</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="tipo_quantidade">Tipo de Quantidade</label>
                                <select id="tipo_quantidade" name="tipo_quantidade" class="form-control">
                                    <option value="unidade" <?php echo ($produto['tipo_quantidade'] ?? '') === 'unidade' ? 'selected' : ''; ?>>Unidade</option>
                                    <option value="caixa" <?php echo ($produto['tipo_quantidade'] ?? '') === 'caixa' ? 'selected' : ''; ?>>Caixa</option>
                                    <option value="embalagem" <?php echo ($produto['tipo_quantidade'] ?? '') === 'embalagem' ? 'selected' : ''; ?>>Embalagem</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="quantidade_por_embalagem">Quantidade por Embalagem</label>
                                <input type="number" id="quantidade_por_embalagem" name="quantidade_por_embalagem" 
                                       class="form-control" step="0.01" min="0"
                                       value="<?php echo $produto['quantidade_por_embalagem'] ?? 1; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="quantidade_estoque">Quantidade em Estoque *</label>
                                <input type="number" id="quantidade_estoque" name="quantidade_estoque" 
                                       class="form-control" step="0.01" min="0" required
                                       value="<?php echo $produto['quantidade_estoque'] ?? 0; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="estoque_minimo">Estoque Mínimo *</label>
                                <input type="number" id="estoque_minimo" name="estoque_minimo" 
                                       class="form-control" step="0.01" min="0" required
                                       value="<?php echo $produto['estoque_minimo'] ?? 5; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="data_validade">Data de Validade</label>
                                <input type="date" id="data_validade" name="data_validade" class="form-control"
                                       value="<?php echo $produto['data_validade'] ?? ''; ?>">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <div class="form-section-title">
                            <i class="fas fa-money-bill-wave"></i> Preços e Margens
                        </div>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="preco_compra">Preço de Compra (<?php echo $moeda; ?>) *</label>
                                <input type="number" id="preco_compra" name="preco_compra" 
                                       class="form-control" step="0.01" min="0" required
                                       value="<?php echo $produto['preco_compra'] ?? 0; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="preco_venda">Preço de Venda (<?php echo $moeda; ?>) *</label>
                                <input type="number" id="preco_venda" name="preco_venda" 
                                       class="form-control" step="0.01" min="0" required
                                       value="<?php echo $produto['preco_venda'] ?? 0; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="margem_lucro">Margem de Lucro (%)</label>
                                <input type="text" id="margem_lucro" class="form-control" readonly
                                       value="<?php 
                                       if (isset($produto['margem_lucro'])) {
                                           echo number_format($produto['margem_lucro'], 2, ',', '.');
                                       } else {
                                           echo '0,00';
                                       }
                                       ?>">
                                <small style="color: #6c757d;">Calculada automaticamente</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="checkbox-container">
                            <input type="checkbox" name="ativo" <?php echo (!isset($produto['ativo']) || $produto['ativo']) ? 'checked' : ''; ?>>
                            <span>Produto Ativo</span>
                        </label>
                    </div>
                    
                    <div class="form-actions">
                        <a href="produtos.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancelar
                        </a>
                        <button type="submit" name="<?php echo $acao === 'novo' ? 'adicionar_produto' : 'editar_produto'; ?>" 
                                class="btn btn-success">
                            <i class="fas fa-save"></i> 
                            <?php echo $acao === 'novo' ? 'Adicionar Produto' : 'Atualizar Produto'; ?>
                        </button>
                    </div>
                </form>
            </div>
            
        <?php elseif ($acao === 'ver' && !empty($produto)): ?>
            <!-- VISUALIZAR DETALHES DO PRODUTO -->
            <div class="page-title">
                <h1><i class="fas fa-eye"></i> Detalhes do Produto</h1>
                <div>
                    <a href="produtos01.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Voltar
                    </a>
                    <a href="produtos01.php?acao=editar&id=<?php echo $produto_id; ?>" class="btn btn-primary">
                        <i class="fas fa-edit"></i> Editar
                    </a>
                    <button type="button" class="btn btn-info" id="btn-ajustar-estoque" 
                            data-id="<?php echo $produto_id; ?>"
                            data-nome="<?php echo htmlspecialchars($produto['nome']); ?>"
                            data-estoque="<?php echo $produto['quantidade_estoque']; ?>">
                        <i class="fas fa-sliders-h"></i> Ajustar Estoque
                    </button>
                </div>
            </div>
            
            <div class="produto-detalhes">
                <!-- Informações Básicas -->
                <div class="detalhe-card">
                    <div class="detalhe-header">
                        <div class="detalhe-titulo">
                            <i class="fas fa-info-circle"></i> Informações do Produto
                        </div>
                        <span class="status-badge <?php echo $produto['ativo'] ? 'status-ativo' : 'status-inativo'; ?>">
                            <?php echo $produto['ativo'] ? 'Ativo' : 'Inativo'; ?>
                        </span>
                    </div>
                    
                    <div class="info-grid">
                        <div class="info-item">
                            <span class="info-label">Nome</span>
                            <span class="info-valor"><?php echo htmlspecialchars($produto['nome']); ?></span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">Categoria</span>
                            <span class="info-valor"><?php echo htmlspecialchars($produto['categoria_nome'] ?? 'N/A'); ?></span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">Fornecedor</span>
                            <span class="info-valor"><?php echo htmlspecialchars($produto['fornecedor_nome'] ?? 'N/A'); ?></span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">Código de Barras</span>
                            <span class="info-valor"><?php echo !empty($produto['codigo_barras']) ? htmlspecialchars($produto['codigo_barras']) : 'N/A'; ?></span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">Descrição</span>
                            <span class="info-valor"><?php echo !empty($produto['descricao']) ? nl2br(htmlspecialchars($produto['descricao'])) : 'Nenhuma descrição'; ?></span>
                        </div>
                    </div>
                </div>
                
                <!-- Estoque e Preços -->
                <div class="detalhe-card">
                    <div class="detalhe-header">
                        <div class="detalhe-titulo">
                            <i class="fas fa-chart-line"></i> Estoque e Preços
                        </div>
                        <?php if ($produto['quantidade_estoque'] <= $produto['estoque_minimo']): ?>
                            <span class="status-badge <?php echo $produto['quantidade_estoque'] == 0 ? 'status-perigo' : 'status-alerta'; ?>">
                                <?php echo $produto['quantidade_estoque'] == 0 ? 'Estoque Zerado' : 'Estoque Baixo'; ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="info-grid">
                        <div class="info-item">
                            <span class="info-label">Estoque Atual</span>
                            <span class="info-valor"><?php echo $produto['quantidade_estoque']; ?> <?php echo $produto['unidade_medida']; ?></span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">Estoque Mínimo</span>
                            <span class="info-valor"><?php echo $produto['estoque_minimo']; ?> <?php echo $produto['unidade_medida']; ?></span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">Preço de Compra</span>
                            <span class="info-valor preco"><?php echo number_format($produto['preco_compra'], 2, ',', '.'); ?> <?php echo $moeda; ?></span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">Preço de Venda</span>
                            <span class="info-valor preco"><?php echo number_format($produto['preco_venda'], 2, ',', '.'); ?> <?php echo $moeda; ?></span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">Margem de Lucro</span>
                            <span class="info-valor" style="color: <?php echo $produto['margem_lucro'] >= 20 ? 'green' : ($produto['margem_lucro'] >= 10 ? 'orange' : 'red'); ?>;">
                                <?php echo number_format($produto['margem_lucro'], 2, ',', '.'); ?>%
                            </span>
                        </div>
                        
                        <?php if (!empty($produto['data_validade'])): ?>
                            <div class="info-item">
                                <span class="info-label">Data de Validade</span>
                                <span class="info-valor <?php echo $produto['dias_vencimento'] < 7 ? 'estoque-baixo' : ''; ?>">
                                    <?php echo date('d/m/Y', strtotime($produto['data_validade'])); ?>
                                    <?php if ($produto['dias_vencimento'] !== null): ?>
                                        <br>
                                        <small>(<?php echo $produto['dias_vencimento']; ?> dias restantes)</small>
                                    <?php endif; ?>
                                </span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Estatísticas de Vendas -->
                <?php if (!empty($estatisticas_vendas['total_vendido'])): ?>
                    <div class="detalhe-card">
                        <div class="detalhe-header">
                            <div class="detalhe-titulo">
                                <i class="fas fa-shopping-cart"></i> Estatísticas de Vendas
                            </div>
                        </div>
                        
                        <div class="info-grid">
                            <div class="info-item">
                                <span class="info-label">Total Vendido</span>
                                <span class="info-valor"><?php echo $estatisticas_vendas['total_vendido']; ?> unidades</span>
                            </div>
                            
                            <div class="info-item">
                                <span class="info-label">Total em Vendas</span>
                                <span class="info-valor preco"><?php echo number_format($estatisticas_vendas['total_receita'], 2, ',', '.'); ?> <?php echo $moeda; ?></span>
                            </div>
                            
                            <div class="info-item">
                                <span class="info-label">Nº de Vendas</span>
                                <span class="info-valor"><?php echo $estatisticas_vendas['total_vendas']; ?> vendas</span>
                            </div>
                            
                            <div class="info-item">
                                <span class="info-label">Última Venda</span>
                                <span class="info-valor">
                                    <?php echo $estatisticas_vendas['ultima_venda'] ? date('d/m/Y H:i', strtotime($estatisticas_vendas['ultima_venda'])) : 'N/A'; ?>
                                </span>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Histórico de Preços -->
                <?php if (!empty($historico_precos)): ?>
                    <div class="detalhe-card">
                        <div class="detalhe-header">
                            <div class="detalhe-titulo">
                                <i class="fas fa-history"></i> Histórico de Preços
                            </div>
                        </div>
                        
                        <div class="historico-list">
                            <?php foreach ($historico_precos as $historico): ?>
                                <div class="historico-item">
                                    <div class="historico-info">
                                        <div style="font-weight: 600;">
                                            Compra: <?php echo number_format($historico['preco_compra'], 2, ',', '.'); ?> <?php echo $moeda; ?> 
                                            | Venda: <?php echo number_format($historico['preco_venda'], 2, ',', '.'); ?> <?php echo $moeda; ?>
                                        </div>
                                        <div class="historico-data">
                                            <?php echo date('d/m/Y H:i', strtotime($historico['data_registro'])); ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Ações -->
            <div style="text-align: center; margin: 30px 0;">
                <form method="POST" style="display: inline;" onsubmit="return confirm('Tem certeza que deseja excluir este produto? Esta ação não pode ser desfeita.');">
                    <input type="hidden" name="produto_id" value="<?php echo $produto_id; ?>">
                    <button type="submit" name="excluir_produto" class="btn btn-danger">
                        <i class="fas fa-trash"></i> Excluir Produto
                    </button>
                </form>
            </div>
            
        <?php else: ?>
            <div class="mensagem error">
                Produto não encontrado ou ação inválida.
            </div>
            <a href="produtos01.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Voltar para Produtos
            </a>
        <?php endif; ?>
    </div>

    <!-- Modal Ajustar Estoque -->
    <div id="modalAjustarEstoque" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Ajustar Estoque</h2>
                <span class="close">&times;</span>
            </div>
            <form method="POST" id="formAjustarEstoque">
                <input type="hidden" name="produto_id" id="ajuste_produto_id">
                <input type="hidden" name="ajustar_estoque" value="1">
                
                <div class="form-group">
                    <label for="produto_nome">Produto</label>
                    <input type="text" id="produto_nome" class="form-control" readonly>
                </div>
                
                <div class="form-group">
                    <label for="estoque_atual">Estoque Atual</label>
                    <input type="text" id="estoque_atual" class="form-control" readonly>
                </div>
                
                <div class="form-group">
                    <label for="quantidade_nova">Nova Quantidade *</label>
                    <input type="number" id="quantidade_nova" name="quantidade_nova" 
                           class="form-control" step="0.01" min="0" required>
                </div>
                
                <div class="form-group">
                    <label for="motivo">Motivo do Ajuste *</label>
                    <select id="motivo" name="motivo" class="form-control" required>
                        <option value="">Selecione o motivo...</option>
                        <option value="inventario">Inventário</option>
                        <option value="avaria">Avaria/Perda</option>
                        <option value="ajuste">Ajuste de Sistema</option>
                        <option value="devolucao">Devolução</option>
                        <option value="outro">Outro</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="observacoes">Observações</label>
                    <textarea id="observacoes" name="observacoes" class="form-control" rows="3"></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="fecharModal('modalAjustarEstoque')">
                        <i class="fas fa-times"></i> Cancelar
                    </button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-check"></i> Confirmar Ajuste
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Modal functionality
        const modals = document.querySelectorAll('.modal');
        const closeButtons = document.querySelectorAll('.close');
        
        function abrirModal(modalId) {
            document.getElementById(modalId).style.display = 'block';
        }
        
        function fecharModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        closeButtons.forEach(button => {
            button.addEventListener('click', function() {
                const modal = this.closest('.modal');
                fecharModal(modal.id);
            });
        });
        
        window.addEventListener('click', function(event) {
            modals.forEach(modal => {
                if (event.target === modal) {
                    fecharModal(modal.id);
                }
            });
        });
        
        // Ajustar estoque
        const botoesAjustar = document.querySelectorAll('.btn-ajustar-estoque');
        botoesAjustar.forEach(botao => {
            botao.addEventListener('click', function() {
                const produtoId = this.dataset.id;
                const produtoNome = this.dataset.nome;
                const estoqueAtual = this.dataset.estoque;
                
                document.getElementById('ajuste_produto_id').value = produtoId;
                document.getElementById('produto_nome').value = produtoNome;
                document.getElementById('estoque_atual').value = estoqueAtual;
                document.getElementById('quantidade_nova').value = estoqueAtual;
                
                abrirModal('modalAjustarEstoque');
            });
        });
        
        // Calcular margem de lucro automaticamente
        const precoCompra = document.getElementById('preco_compra');
        const precoVenda = document.getElementById('preco_venda');
        const margemLucro = document.getElementById('margem_lucro');
        
        function calcularMargem() {
            if (precoCompra && precoVenda && margemLucro) {
                const compra = parseFloat(precoCompra.value) || 0;
                const venda = parseFloat(precoVenda.value) || 0;
                
                if (compra > 0) {
                    const margem = ((venda - compra) / compra) * 100;
                    margemLucro.value = margem.toFixed(2).replace('.', ',');
                } else {
                    margemLucro.value = '0,00';
                }
            }
        }
        
        if (precoCompra && precoVenda) {
            precoCompra.addEventListener('input', calcularMargem);
            precoVenda.addEventListener('input', calcularMargem);
        }
        
        // Validação do formulário
        const formProduto = document.getElementById('formProduto');
        if (formProduto) {
            formProduto.addEventListener('submit', function(e) {
                const precoCompraVal = parseFloat(precoCompra.value) || 0;
                const precoVendaVal = parseFloat(precoVenda.value) || 0;
                
                if (precoVendaVal < precoCompraVal) {
                    e.preventDefault();
                    alert('O preço de venda não pode ser menor que o preço de compra!');
                    precoVenda.focus();
                }
                
                const quantidade = parseFloat(document.getElementById('quantidade_estoque').value) || 0;
                const estoqueMinimo = parseFloat(document.getElementById('estoque_minimo').value) || 0;
                
                if (quantidade < 0) {
                    e.preventDefault();
                    alert('A quantidade em estoque não pode ser negativa!');
                    document.getElementById('quantidade_estoque').focus();
                }
                
                if (estoqueMinimo < 0) {
                    e.preventDefault();
                    alert('O estoque mínimo não pode ser negativo!');
                    document.getElementById('estoque_minimo').focus();
                }
            });
        }
        
        // Auto-complete para código de barras
        const codigoBarras = document.getElementById('codigo_barras');
        if (codigoBarras) {
            codigoBarras.addEventListener('blur', function() {
                if (!this.value) {
                    // Gerar código de barras automático se estiver vazio
                    this.value = 'PROD' + Date.now().toString().slice(-8);
                }
            });
        }
        
        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl+N para novo produto
            if (e.ctrlKey && e.key === 'n') {
                e.preventDefault();
                window.location.href = 'produtos01.php?acao=novo';
            }
            
            // Escape para fechar modais
            if (e.key === 'Escape') {
                modals.forEach(modal => {
                    if (modal.style.display === 'block') {
                        fecharModal(modal.id);
                    }
                });
            }
        });
    });
    </script>
</body>
</html>