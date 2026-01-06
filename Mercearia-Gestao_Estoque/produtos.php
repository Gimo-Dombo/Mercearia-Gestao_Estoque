<?php
session_start();
require 'db.php';
/*
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}
*/

// Configurações
date_default_timezone_set('Africa/Maputo');

// Classe auxiliar para validações
class ProdutoValidator {
    public static function validarNome($nome) {
        return !empty(trim($nome)) && strlen($nome) <= 255;
    }
    
    public static function validarPrecos($compra, $venda) {
        return $venda > $compra && $compra > 0;
    }
    
    public static function validarEstoque($estoque) {
        return $estoque >= 0;
    }
    
    public static function validarLimites($minimo, $maximo) {
        if ($maximo > 0 && $minimo > $maximo) return false;
        return true;
    }
    
    public static function formatarMoeda($valor) {
        return floatval(str_replace(['.', ','], ['', '.'], $valor));
    }
    
    public static function getStatusEstoque($estoque, $minimo, $maximo) {
        if ($estoque == 0) {
            return [
                'tipo' => 'sem-estoque',
                'texto' => 'Sem Estoque',
                'badge' => 'bg-danger',
                'icone' => 'bi-exclamation-octagon',
                'classe' => 'no-stock',
                'cor_barra' => 'bg-danger'
            ];
        }
        
        if ($minimo > 0 && $estoque <= $minimo) {
            return [
                'tipo' => 'critico',
                'texto' => 'Crítico',
                'badge' => 'bg-warning',
                'icone' => 'bi-exclamation-triangle',
                'classe' => 'low-stock',
                'cor_barra' => 'bg-warning'
            ];
        }
        
        if ($maximo > 0 && $estoque > $maximo) {
            return [
                'tipo' => 'excesso',
                'texto' => 'Excesso',
                'badge' => 'bg-info',
                'icone' => 'bi-arrow-up-circle',
                'classe' => 'excess-stock',
                'cor_barra' => 'bg-info'
            ];
        }
        
        if ($minimo > 0 && $estoque <= ($minimo * 1.5)) {
            return [
                'tipo' => 'baixo',
                'texto' => 'Baixo',
                'badge' => 'bg-warning',
                'icone' => 'bi-exclamation-triangle',
                'classe' => 'low-stock',
                'cor_barra' => 'bg-warning'
            ];
        }
        
        return [
            'tipo' => 'normal',
            'texto' => 'Normal',
            'badge' => 'bg-success',
            'icone' => 'bi-check-circle',
            'classe' => '',
            'cor_barra' => 'bg-success'
        ];
    }
}

// Classe para estatísticas em tempo real
class EstatisticasTempoReal {
    private $mysqli;
    
    public function __construct($mysqli) {
        $this->mysqli = $mysqli;
    }
    
    public function obterEstatisticas() {
        $result = $this->mysqli->query("
            SELECT 
                COUNT(*) as total_produtos,
                SUM(quantidade_estoque) as total_estoque,
                SUM(quantidade_estoque * preco_compra) as valor_total_estoque,
                SUM(quantidade_estoque * preco_venda) as valor_total_venda,
                COUNT(CASE WHEN quantidade_estoque = 0 THEN 1 END) as produtos_sem_estoque,
                COUNT(CASE WHEN quantidade_estoque < estoque_minimo THEN 1 END) as produtos_estoque_baixo,
                COUNT(CASE WHEN quantidade_estoque > estoque_maximo THEN 1 END) as produtos_estoque_excesso,
                AVG(preco_venda) as preco_medio_venda,
                AVG((preco_venda - preco_compra) / preco_compra * 100) as margem_media,
                SUM(CASE WHEN data_ultima_movimentacao >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) as produtos_movimentados_semana,
                SUM(CASE WHEN data_ultima_movimentacao >= DATE_SUB(NOW(), INTERVAL 1 DAY) THEN 1 ELSE 0 END) as produtos_movimentados_hoje
            FROM produtos 
            WHERE ativo = TRUE
        ");
        
        if ($result) {
            return $result->fetch_assoc();
        }
        
        return [
            'total_produtos' => 0,
            'total_estoque' => 0,
            'valor_total_estoque' => 0,
            'valor_total_venda' => 0,
            'produtos_sem_estoque' => 0,
            'produtos_estoque_baixo' => 0,
            'produtos_estoque_excesso' => 0,
            'preco_medio_venda' => 0,
            'margem_media' => 0,
            'produtos_movimentados_semana' => 0,
            'produtos_movimentados_hoje' => 0
        ];
    }
}

// Classe para gerenciamento de alertas
class SistemaAlertas {
    private $mysqli;
    
    public function __construct($mysqli) {
        $this->mysqli = $mysqli;
    }
    
    public function obterAlertasUrgentes() {
        $alertas = [];
        
        // Produtos com estoque baixo
        $result = $this->mysqli->query("
            SELECT id, nome, quantidade_estoque, estoque_minimo, tipo_quantidade,
                   (estoque_minimo - quantidade_estoque) as deficit
            FROM produtos 
            WHERE quantidade_estoque <= estoque_minimo 
                  AND ativo = TRUE 
                  AND estoque_minimo > 0
            ORDER BY deficit DESC 
            LIMIT 10
        ");
        
        if ($result && $result->num_rows > 0) {
            $alertas['estoque_baixo'] = $result->fetch_all(MYSQLI_ASSOC);
        }
        
        return $alertas;
    }
}

// Inicializar classes
$validator = new ProdutoValidator();
$estatisticasReal = new EstatisticasTempoReal($mysqli);
$alertas = new SistemaAlertas($mysqli);

// API endpoints para AJAX
if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['api'])) {
    header('Content-Type: application/json');
    
    switch ($_GET['api']) {
        case 'estatisticas':
            echo json_encode($estatisticasReal->obterEstatisticas());
            break;
            
        case 'alertas':
            echo json_encode($alertas->obterAlertasUrgentes());
            break;
            
        case 'verificar-codigo':
            if (isset($_GET['codigo'])) {
                $codigo = $mysqli->real_escape_string($_GET['codigo']);
                $result = $mysqli->query("SELECT id, nome FROM produtos WHERE codigo_barras = '$codigo' AND ativo = TRUE");
                $produto = $result->fetch_assoc();
                
                echo json_encode([
                    'existe' => !empty($produto),
                    'produto' => $produto
                ]);
            }
            break;
            
        case 'sugerir-preco':
            if (isset($_GET['compra'])) {
                $compra = floatval($_GET['compra']);
                $margemPadrao = 30; // 30% de margem
                $sugestoes = [
                    'conservador' => $compra * 1.2,
                    'padrao' => $compra * (1 + $margemPadrao/100),
                    'premium' => $compra * 1.5,
                    'varejo' => $compra * 2
                ];
                echo json_encode($sugestoes);
            }
            break;
    }
    exit;
}

// Processar formulário de cadastro
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['cadastrar_produto'])) {
    // Validação e sanitização
    $nome = trim($mysqli->real_escape_string($_POST['nome']));
    $categoria_id = intval($_POST['categoria_id']);
    $descricao = trim($mysqli->real_escape_string($_POST['descricao']));
    $tipo_quantidade = $mysqli->real_escape_string($_POST['tipo_quantidade']);
    $quantidade_por_embalagem = $tipo_quantidade == 'unidade' ? 1 : floatval(str_replace(['.', ','], ['', '.'], $_POST['quantidade_por_embalagem'] ?? 1));
    
    // Validação de números
    $quantidade_estoque = ProdutoValidator::formatarMoeda($_POST['quantidade_estoque']);
    $preco_compra = ProdutoValidator::formatarMoeda($_POST['preco_compra']);
    $preco_venda = ProdutoValidator::formatarMoeda($_POST['preco_venda']);
    $estoque_minimo = ProdutoValidator::formatarMoeda($_POST['estoque_minimo'] ?? 0);
    $estoque_maximo = ProdutoValidator::formatarMoeda($_POST['estoque_maximo'] ?? 0);
    
    $serie_produto = trim($mysqli->real_escape_string($_POST['serie_produto'] ?? ''));
    $serie_embalagem = $tipo_quantidade == 'unidade' ? '' : trim($mysqli->real_escape_string($_POST['serie_embalagem'] ?? ''));
    $codigo_barras = trim($mysqli->real_escape_string($_POST['codigo_barras'] ?? ''));
    $fornecedor_id = isset($_POST['fornecedor_id']) ? intval($_POST['fornecedor_id']) : 0;
    $localizacao = trim($mysqli->real_escape_string($_POST['localizacao'] ?? ''));
    $codigo_interno = trim($mysqli->real_escape_string($_POST['codigo_interno'] ?? ''));
    $data_validade = !empty($_POST['data_validade']) ? $_POST['data_validade'] : null;
    
    // Validações
    $erros = [];
    if (!ProdutoValidator::validarNome($nome)) $erros[] = "Nome do produto é obrigatório (max 255 caracteres).";
    if ($categoria_id <= 0) $erros[] = "Categoria é obrigatória.";
    if (!ProdutoValidator::validarPrecos($preco_compra, $preco_venda)) $erros[] = "Preço de venda deve ser maior que o preço de compra.";
    if (!ProdutoValidator::validarEstoque($quantidade_estoque)) $erros[] = "Quantidade em estoque não pode ser negativa.";
    if (!ProdutoValidator::validarLimites($estoque_minimo, $estoque_maximo)) $erros[] = "Estoque mínimo não pode ser maior que estoque máximo.";
    
    // Verificar código de barras único
    if (!empty($codigo_barras)) {
        $stmt = $mysqli->prepare("SELECT id FROM produtos WHERE codigo_barras = ? AND ativo = TRUE");
        $stmt->bind_param("s", $codigo_barras);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $erros[] = "Código de barras já está em uso.";
        }
        $stmt->close();
    }
    
    if (empty($erros)) {
        $stmt = $mysqli->prepare("INSERT INTO produtos (nome, categoria_id, descricao, tipo_quantidade, quantidade_por_embalagem, quantidade_estoque, preco_compra, preco_venda, estoque_minimo, estoque_maximo, serie_produto, serie_embalagem, codigo_barras, fornecedor_id, localizacao, codigo_interno, data_validade) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sissddddddssssiss", $nome, $categoria_id, $descricao, $tipo_quantidade, $quantidade_por_embalagem, $quantidade_estoque, $preco_compra, $preco_venda, $estoque_minimo, $estoque_maximo, $serie_produto, $serie_embalagem, $codigo_barras, $fornecedor_id, $localizacao, $codigo_interno, $data_validade);
        
        if ($stmt->execute()) {
            $produto_id = $stmt->insert_id;
            $mensagem_sucesso = "Produto cadastrado com sucesso! ID: " . $produto_id;
            
            // Registrar movimentação inicial
            $stmt_historico = $mysqli->prepare("INSERT INTO historico_estoque (produto_id, tipo_movimento, quantidade, estoque_anterior, estoque_atual, motivo, usuario_id) VALUES (?, 'entrada', ?, 0, ?, 'Estoque inicial', ?)");
            $usuario_id = $_SESSION['usuario_id'] ?? 1;
            $stmt_historico->bind_param("idii", $produto_id, $quantidade_estoque, $quantidade_estoque, $usuario_id);
            $stmt_historico->execute();
            $stmt_historico->close();
            
        } else {
            $mensagem_erro = "Erro ao cadastrar produto: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $mensagem_erro = implode("<br>", $erros);
    }
}

// Processar atualização de estoque
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['atualizar_estoque'])) {
    $produto_id = intval($_POST['produto_id']);
    $quantidade = ProdutoValidator::formatarMoeda($_POST['quantidade']);
    $operacao = $_POST['operacao'];
    $motivo = trim($mysqli->real_escape_string($_POST['motivo'] ?? ''));
    
    if ($quantidade <= 0) {
        $mensagem_erro = "A quantidade deve ser maior que zero.";
    } else {
        $mysqli->begin_transaction();
        
        try {
            $stmt = $mysqli->prepare("SELECT quantidade_estoque, nome, estoque_minimo, estoque_maximo FROM produtos WHERE id = ? FOR UPDATE");
            $stmt->bind_param("i", $produto_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $produto = $result->fetch_assoc();
            $stmt->close();
            
            if (!$produto) {
                throw new Exception("Produto não encontrado.");
            }
            
            $estoque_anterior = $produto['quantidade_estoque'];
            $nova_quantidade = $operacao == 'entrada' ? 
                $estoque_anterior + $quantidade : 
                $estoque_anterior - $quantidade;
            
            if ($nova_quantidade < 0) {
                throw new Exception("Quantidade em estoque não pode ser negativa.");
            }
            
            // Verificar limites de estoque
            if ($produto['estoque_maximo'] > 0 && $nova_quantidade > $produto['estoque_maximo'] && $operacao == 'entrada') {
                throw new Exception("Quantidade excede o estoque máximo permitido (" . $produto['estoque_maximo'] . ").");
            }
            
            $stmt = $mysqli->prepare("UPDATE produtos SET quantidade_estoque = ?, data_ultima_movimentacao = NOW() WHERE id = ?");
            $stmt->bind_param("di", $nova_quantidade, $produto_id);
            
            if ($stmt->execute()) {
                // Registrar no histórico
                $stmt_historico = $mysqli->prepare("INSERT INTO historico_estoque (produto_id, tipo_movimento, quantidade, estoque_anterior, estoque_atual, motivo, usuario_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $usuario_id = $_SESSION['usuario_id'] ?? 1;
                $stmt_historico->bind_param("isdidss", $produto_id, $operacao, $quantidade, $estoque_anterior, $nova_quantidade, $motivo, $usuario_id);
                $stmt_historico->execute();
                $stmt_historico->close();
                
                $mysqli->commit();
                $mensagem_sucesso = "Estoque atualizado com sucesso!";
                
                // Verificar alertas de estoque
                if ($nova_quantidade <= $produto['estoque_minimo']) {
                    $mensagem_alerta = "ALERTA: Estoque do produto está abaixo do mínimo!";
                }
                
            } else {
                throw new Exception("Erro ao atualizar estoque: " . $stmt->error);
            }
            $stmt->close();
        } catch (Exception $e) {
            $mysqli->rollback();
            $mensagem_erro = $e->getMessage();
        }
    }
}

// Processar edição rápida
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edicao_rapida'])) {
    header('Content-Type: application/json');
    
    $produto_id = intval($_POST['produto_id']);
    $campo = $_POST['campo'];
    $valor = $_POST['valor'];
    
    $campos_permitidos = ['preco_venda', 'estoque_minimo', 'estoque_maximo', 'localizacao', 'nome', 'descricao'];
    
    if (in_array($campo, $campos_permitidos)) {
        // Validação específica por campo
        $erro = null;
        
        switch ($campo) {
            case 'preco_venda':
                $valor = ProdutoValidator::formatarMoeda($valor);
                // Verificar se é maior que preço de compra
                $stmt = $mysqli->prepare("SELECT preco_compra FROM produtos WHERE id = ?");
                $stmt->bind_param("i", $produto_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $produto = $result->fetch_assoc();
                
                if ($valor <= $produto['preco_compra']) {
                    $erro = "Preço de venda deve ser maior que o preço de compra (MZN " . number_format($produto['preco_compra'], 2, ',', '.') . ")";
                }
                break;
                
            case 'estoque_minimo':
            case 'estoque_maximo':
                $valor = ProdutoValidator::formatarMoeda($valor);
                break;
                
            case 'nome':
                if (!ProdutoValidator::validarNome($valor)) {
                    $erro = "Nome inválido ou muito longo (max 255 caracteres)";
                }
                break;
        }
        
        if ($erro) {
            echo json_encode(['success' => false, 'message' => $erro]);
        } else {
            $stmt = $mysqli->prepare("UPDATE produtos SET $campo = ?, data_ultima_atualizacao = NOW() WHERE id = ?");
            $stmt->bind_param("si", $valor, $produto_id);
            
            if ($stmt->execute()) {
                // Registrar alteração no histórico se necessário
                if (in_array($campo, ['preco_venda', 'estoque_minimo', 'estoque_maximo'])) {
                    $stmt_hist = $mysqli->prepare("
                        INSERT INTO historico_alteracoes 
                        (produto_id, campo_alterado, valor_antigo, valor_novo, usuario_id) 
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $valor_antigo = ''; // Em produção, recuperar valor antigo
                    $usuario_id = $_SESSION['usuario_id'] ?? 1;
                    $stmt_hist->bind_param("isssi", $produto_id, $campo, $valor_antigo, $valor, $usuario_id);
                    $stmt_hist->execute();
                }
                
                echo json_encode(['success' => true, 'message' => 'Campo atualizado com sucesso!', 'novo_valor' => $valor]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Erro ao atualizar: ' . $stmt->error]);
            }
            $stmt->close();
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Campo não permitido']);
    }
    exit;
}

// Obter dados
$categorias = [];
$result = $mysqli->query("SELECT id, nome, descricao FROM categorias WHERE ativo = 1 ORDER BY nome");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $categorias[] = $row;
    }
}

$produtos = [];
$query = "SELECT p.*, c.nome as categoria_nome,
          (p.quantidade_estoque * p.preco_compra) as valor_estoque,
          (p.quantidade_estoque * p.preco_venda) as valor_venda,
          (SELECT SUM(quantidade) FROM historico_estoque WHERE produto_id = p.id AND tipo_movimento = 'saida' AND DATE(data_movimento) = CURDATE()) as vendas_hoje
          FROM produtos p 
          JOIN categorias c ON p.categoria_id = c.id 
          WHERE p.ativo = TRUE 
          ORDER BY p.nome";
$result = $mysqli->query($query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $produtos[] = $row;
    }
}

$estatisticas = $estatisticasReal->obterEstatisticas();
$produtos_estoque_baixo = $alertas->obterAlertasUrgentes()['estoque_baixo'] ?? [];
$movimentacoes_recentes = $mysqli->query("
    SELECT h.*, p.nome as produto_nome, u.nome as usuario_nome
    FROM historico_estoque h
    JOIN produtos p ON h.produto_id = p.id
    LEFT JOIN usuarios u ON h.usuario_id = u.id
    ORDER BY h.data_movimento DESC
    LIMIT 10
")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciamento de Produtos - Sistema Avançado</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --success-gradient: linear-gradient(135deg, #10b981 0%, #059669 100%);
            --warning-gradient: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            --danger-gradient: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            --shadow-soft: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-medium: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --shadow-large: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }

        body {
            background: #f8fafc;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            min-height: 100vh;
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: var(--shadow-soft);
            border-radius: 12px;
            transition: all 0.3s ease;
        }

        .glass-card:hover {
            box-shadow: var(--shadow-medium);
            transform: translateY(-2px);
        }

        .stat-card {
            position: relative;
            overflow: hidden;
            padding: 1.5rem;
            margin-bottom: 1rem;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--primary-gradient);
        }

        .stat-card.success::before { background: var(--success-gradient); }
        .stat-card.warning::before { background: var(--warning-gradient); }
        .stat-card.danger::before { background: var(--danger-gradient); }

        .stat-number {
            font-size: 2rem;
            font-weight: 800;
            line-height: 1;
        }

        .tab-nav-custom {
            display: flex;
            gap: 0.5rem;
            padding: 1rem;
            background: white;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }

        .tab-btn-custom {
            padding: 0.75rem 1.5rem;
            border: none;
            background: transparent;
            color: #64748b;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            position: relative;
        }

        .tab-btn-custom:hover {
            background: rgba(99, 102, 241, 0.05);
            color: #6366f1;
        }

        .tab-btn-custom.active {
            background: #6366f1;
            color: white;
        }

        .tab-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #ef4444;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 0.7rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .tab-pane {
            display: none;
            animation: fadeIn 0.3s ease-out;
        }

        .tab-pane.active {
            display: block;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .product-row {
            transition: all 0.3s;
            border-left: 4px solid transparent;
        }

        .product-row:hover {
            background: #f8fafc;
            border-left-color: #6366f1;
        }

        .product-row.low-stock {
            border-left-color: #f59e0b;
            background: rgba(245, 158, 11, 0.05);
        }

        .product-row.no-stock {
            border-left-color: #ef4444;
            background: rgba(239, 68, 68, 0.05);
        }

        .product-row.excess-stock {
            border-left-color: #10b981;
            background: rgba(16, 185, 129, 0.05);
        }

        .progress-thin {
            height: 4px;
            margin-top: 0.25rem;
        }

        .editable-field {
            cursor: pointer;
            padding: 2px 4px;
            border-radius: 4px;
            transition: all 0.2s;
        }

        .editable-field:hover {
            background: #f1f5f9;
        }

        .editable-field:focus {
            outline: none;
            background: white;
            box-shadow: 0 0 0 2px #6366f1;
        }

        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255, 255, 255, 0.8);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            backdrop-filter: blur(4px);
        }

        .spinner-custom {
            width: 50px;
            height: 50px;
            border: 3px solid #e2e8f0;
            border-top-color: #6366f1;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .toast-custom {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            min-width: 300px;
        }

        .alert-custom {
            border: none;
            border-left: 4px solid;
            border-radius: 8px;
        }

        .alert-custom.alert-success {
            border-left-color: #10b981;
            background: #d1fae5;
            color: #065f46;
        }

        .alert-custom.alert-warning {
            border-left-color: #f59e0b;
            background: #fef3c7;
            color: #92400e;
        }

        .alert-custom.alert-danger {
            border-left-color: #ef4444;
            background: #fee2e2;
            color: #991b1b;
        }

        .image-upload-container {
            position: relative;
            display: inline-block;
        }

        .image-upload-container img {
            max-width: 100%;
            height: auto;
            border: 2px dashed #cbd5e1;
            border-radius: 8px;
            padding: 10px;
        }

        .image-upload-container:hover img {
            border-color: #6366f1;
        }

        .resumo-cadastro {
            background: #f8fafc;
            border-radius: 8px;
            padding: 1rem;
            border-left: 4px solid #6366f1;
        }

        .color-indicator {
            width: 15px;
            height: 15px;
            border-radius: 3px;
            display: inline-block;
        }

        .list-group-item.active {
            background: #6366f1;
            border-color: #6366f1;
        }

        .form-switch .form-check-input:checked {
            background-color: #6366f1;
            border-color: #6366f1;
        }

        .select2-container--bootstrap-5 .select2-selection {
            border: 1px solid #dee2e6;
            border-radius: 0.375rem;
            min-height: 38px;
        }

        .select2-container--bootstrap-5 .select2-selection:focus {
            border-color: #6366f1;
            box-shadow: 0 0 0 0.25rem rgba(99, 102, 241, 0.25);
        }

        .timeline {
            position: relative;
            padding-left: 2rem;
        }

        .timeline::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #e2e8f0;
        }

        .timeline-item {
            position: relative;
            margin-bottom: 1rem;
            padding-left: 1rem;
        }

        .timeline-item::before {
            content: '';
            position: absolute;
            left: -0.5rem;
            top: 0.5rem;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #6366f1;
            border: 2px solid white;
            box-shadow: 0 0 0 2px #6366f1;
        }

        .filter-panel {
            background: white;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
        }

        .filter-tags {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            margin-top: 0.5rem;
        }

        .filter-tag {
            background: #e2e8f0;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.875rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .filter-tag .remove {
            cursor: pointer;
            color: #64748b;
        }

        .filter-tag .remove:hover {
            color: #ef4444;
        }

        .product-card {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            overflow: hidden;
            transition: all 0.3s;
            height: 100%;
        }

        .product-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-medium);
        }

        .product-card-img {
            height: 150px;
            background: #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #94a3b8;
        }

        @media (max-width: 768px) {
            .tab-nav-custom {
                flex-direction: column;
            }
            
            .tab-btn-custom {
                justify-content: center;
            }
            
            .stat-number {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <!-- Overlay de Loading -->
    <div id="loadingOverlay" class="loading-overlay" style="display: none;">
        <div class="spinner-custom"></div>
    </div>

    <!-- Toast Container -->
    <div id="toastContainer" class="toast-custom"></div>

    <div class="container-fluid py-4">
        <!-- Alertas -->
        <?php if (isset($mensagem_sucesso)): ?>
            <div class="alert alert-custom alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle"></i> <?= $mensagem_sucesso ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($mensagem_erro)): ?>
            <div class="alert alert-custom alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-circle"></i> <?= $mensagem_erro ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($mensagem_alerta)): ?>
            <div class="alert alert-custom alert-warning alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle"></i> <?= $mensagem_alerta ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Header -->
        <div class="glass-card p-4 mb-4">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <div class="d-flex align-items-center gap-3">
                        <div class="bg-primary rounded-circle p-3 text-white">
                            <i class="bi bi-box-seam display-6"></i>
                        </div>
                        <div>
                            <h1 class="h3 mb-1">Gerenciamento de Produtos</h1>
                            <p class="text-muted mb-0">Controle completo de estoque e cadastro</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="d-flex gap-2 flex-wrap justify-content-lg-end">
                        <div class="search-container position-relative">
                            <input type="text" id="globalSearch" class="form-control" 
                                   placeholder="Buscar produtos, categorias..."
                                   style="min-width: 250px;">
                            <div class="search-results position-absolute w-100 bg-white shadow-lg rounded mt-1" 
                                 style="z-index: 1000; display: none;"></div>
                        </div>
                        <div class="dropdown">
                            <button class="btn btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                <i class="bi bi-lightning"></i> Ações Rápidas
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="#" onclick="produtoManager.importarCSV()"><i class="bi bi-upload"></i> Importar CSV</a></li>
                                <li><a class="dropdown-item" href="#" onclick="produtoManager.exportarDados()"><i class="bi bi-download"></i> Exportar Dados</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="#" onclick="produtoManager.gerarRelatorio()"><i class="bi bi-file-earmark-text"></i> Gerar Relatório</a></li>
                                <li><a class="dropdown-item" href="#" onclick="produtoManager.imprimirEtiquetas()"><i class="bi bi-printer"></i> Imprimir Etiquetas</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Estatísticas em Tempo Real -->
        <div class="row mb-4" id="statsContainer">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="stat-number"><?= number_format($estatisticas['total_produtos'] ?? 0) ?></div>
                            <div class="text-muted">Produtos</div>
                        </div>
                        <div class="trend-indicator">
                            <i class="bi bi-arrow-up-right"></i> 12%
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card success">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="stat-number"><?= number_format($estatisticas['total_estoque'] ?? 0, 0, ',', '.') ?></div>
                            <div class="text-muted">Itens em Estoque</div>
                        </div>
                        <div class="text-muted">
                            <small>MZN <?= number_format($estatisticas['valor_total_estoque'] ?? 0, 2, ',', '.') ?></small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card warning">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="stat-number <?= ($estatisticas['produtos_estoque_baixo'] ?? 0) > 0 ? 'text-warning' : '' ?>">
                                <?= number_format(($estatisticas['produtos_estoque_baixo'] ?? 0) + ($estatisticas['produtos_sem_estoque'] ?? 0)) ?>
                            </div>
                            <div class="text-muted">Alertas</div>
                        </div>
                        <div class="text-muted">
                            <small><?= $estatisticas['produtos_sem_estoque'] ?? 0 ?> sem estoque</small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="stat-number"><?= number_format($estatisticas['margem_media'] ?? 0, 1) ?>%</div>
                            <div class="text-muted">Margem Média</div>
                        </div>
                        <div class="trend-indicator <?= ($estatisticas['margem_media'] ?? 0) > 20 ? '' : 'trend-down' ?>">
                            <i class="bi <?= ($estatisticas['margem_media'] ?? 0) > 20 ? 'bi-arrow-up-right' : 'bi-arrow-down-right' ?>"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sistema de Abas -->
        <div class="tab-nav-custom">
            <button class="tab-btn-custom active" data-tab="cadastro">
                <i class="bi bi-plus-circle"></i> Novo Produto
            </button>
            <button class="tab-btn-custom" data-tab="estoque">
                <i class="bi bi-arrow-left-right"></i> Movimentação
            </button>
            <button class="tab-btn-custom" data-tab="lista">
                <i class="bi bi-grid"></i> Todos os Produtos
                <?php if (count($produtos_estoque_baixo) > 0): ?>
                    <span class="tab-badge"><?= count($produtos_estoque_baixo) ?></span>
                <?php endif; ?>
            </button>
            <button class="tab-btn-custom" data-tab="alertas">
                <i class="bi bi-exclamation-triangle"></i> Alertas
                <?php if (count($produtos_estoque_baixo) > 0): ?>
                    <span class="tab-badge"><?= count($produtos_estoque_baixo) ?></span>
                <?php endif; ?>
            </button>
            <button class="tab-btn-custom" data-tab="analise">
                <i class="bi bi-graph-up"></i> Análise
            </button>
            <button class="tab-btn-custom" data-tab="relatorios">
                <i class="bi bi-file-earmark-text"></i> Relatórios
            </button>
            <button class="tab-btn-custom" data-tab="configuracoes">
                <i class="bi bi-gear"></i> Configurações
            </button>
        </div>

        <!-- Conteúdo das Abas -->
        <div class="tab-content-container">
            
            <!-- Aba Cadastro -->
            <div id="cadastro" class="tab-pane active">
                <div class="glass-card p-4 mb-4">
                    <h4 class="mb-4"><i class="bi bi-plus-circle"></i> Cadastrar Novo Produto</h4>
                    
                    <form method="POST" id="formCadastroProduto" enctype="multipart/form-data">
                        <div class="row">
                            <div class="col-lg-8">
                                <!-- Informações Básicas -->
                                <div class="card mb-4 border-0 shadow-sm">
                                    <div class="card-body">
                                        <h5 class="card-title"><i class="bi bi-info-circle"></i> Informações Básicas</h5>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label">Nome do Produto *</label>
                                                <input type="text" class="form-control" name="nome" required 
                                                       placeholder="Digite o nome do produto" maxlength="255"
                                                       oninput="produtoManager.validarNome(this)">
                                                <div class="invalid-feedback">Nome é obrigatório (max 255 caracteres)</div>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Categoria *</label>
                                                <select class="form-select select2" name="categoria_id" required>
                                                    <option value="">Selecione uma categoria</option>
                                                    <?php foreach ($categorias as $categoria): ?>
                                                        <option value="<?= $categoria['id'] ?>">
                                                            <?= htmlspecialchars($categoria['nome']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label">Descrição</label>
                                                <textarea class="form-control" name="descricao" rows="3" 
                                                          placeholder="Descrição detalhada do produto" 
                                                          maxlength="1000" oninput="produtoManager.contarCaracteres(this)"></textarea>
                                                <small class="text-muted"><span id="contadorDescricao">0</span>/1000 caracteres</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Preços e Estoque -->
                                <div class="card mb-4 border-0 shadow-sm">
                                    <div class="card-body">
                                        <h5 class="card-title"><i class="bi bi-currency-dollar"></i> Preços e Estoque</h5>
                                        <div class="row g-3">
                                            <div class="col-md-4">
                                                <label class="form-label">Preço de Compra (MZN) *</label>
                                                <div class="input-group">
                                                    <span class="input-group-text">MZN</span>
                                                    <input type="text" class="form-control" name="preco_compra" required 
                                                           placeholder="0,00" oninput="produtoManager.formatarMoeda(this); produtoManager.calcularMargem()">
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Preço de Venda (MZN) *</label>
                                                <div class="input-group">
                                                    <span class="input-group-text">MZN</span>
                                                    <input type="text" class="form-control" name="preco_venda" required 
                                                           placeholder="0,00" oninput="produtoManager.formatarMoeda(this); produtoManager.calcularMargem()">
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Estoque Inicial *</label>
                                                <input type="text" class="form-control" name="quantidade_estoque" required 
                                                       placeholder="0,00" oninput="produtoManager.formatarNumero(this)">
                                            </div>
                                        </div>

                                        <!-- Calculadora de Preços -->
                                        <div class="mt-4 p-3 bg-light rounded">
                                            <h6><i class="bi bi-calculator"></i> Calculadora de Preços</h6>
                                            <div class="row g-2">
                                                <div class="col-md-6">
                                                    <label class="form-label">Margem de Lucro (%)</label>
                                                    <div class="input-group">
                                                        <input type="number" class="form-control" id="margemInput" 
                                                               value="30" min="0" max="500" step="0.1"
                                                               onchange="produtoManager.calcularPorMargem()">
                                                        <span class="input-group-text">%</span>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Markup</label>
                                                    <div class="input-group">
                                                        <input type="number" class="form-control" id="markupInput" 
                                                               value="1.3" min="1" max="10" step="0.01"
                                                               onchange="produtoManager.calcularPorMarkup()">
                                                        <span class="input-group-text">×</span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="mt-2 text-center">
                                                <button type="button" class="btn btn-sm btn-outline-primary" 
                                                        onclick="produtoManager.aplicarCalculo()">
                                                    <i class="bi bi-check-circle"></i> Aplicar ao Preço de Venda
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Imagem do Produto -->
                                <div class="card mb-4 border-0 shadow-sm">
                                    <div class="card-body">
                                        <h5 class="card-title"><i class="bi bi-image"></i> Imagem do Produto</h5>
                                        <div class="row align-items-center">
                                            <div class="col-md-4 text-center">
                                                <div class="image-upload-container mb-3">
                                                    <img id="previewImagem" src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='200' height='200' viewBox='0 0 200 200'%3E%3Crect width='200' height='200' fill='%23f8f9fa'/%3E%3Ctext x='50%25' y='50%25' font-family='Arial' font-size='14' fill='%236c757d' text-anchor='middle' dy='.3em'%3ESem imagem%3C/text%3E%3C/svg%3E" 
                                                         class="img-fluid rounded border" alt="Preview" style="max-height: 200px;">
                                                </div>
                                            </div>
                                            <div class="col-md-8">
                                                <div class="mb-3">
                                                    <label for="imagemProduto" class="form-label">Upload de Imagem</label>
                                                    <input type="file" class="form-control" id="imagemProduto" 
                                                           name="imagem" accept="image/*" onchange="produtoManager.previewImage(event)">
                                                    <small class="text-muted">Formatos: JPG, PNG, GIF (max 2MB)</small>
                                                </div>
                                                <div class="d-flex gap-2">
                                                    <button type="button" class="btn btn-outline-secondary btn-sm" 
                                                            onclick="produtoManager.removerImagem()">
                                                        <i class="bi bi-trash"></i> Remover
                                                    </button>
                                                    <button type="button" class="btn btn-outline-primary btn-sm" 
                                                            onclick="produtoManager.tirarFoto()">
                                                        <i class="bi bi-camera"></i> Tirar Foto
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-4">
                                <!-- Configurações -->
                                <div class="card mb-4 border-0 shadow-sm">
                                    <div class="card-body">
                                        <h5 class="card-title"><i class="bi bi-gear"></i> Configurações</h5>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Tipo de Quantidade</label>
                                            <select class="form-select" name="tipo_quantidade" required 
                                                    onchange="produtoManager.toggleCamposEmbalagem()">
                                                <option value="unidade">Unidade</option>
                                                <option value="caixa">Caixa</option>
                                                <option value="embalagem">Embalagem</option>
                                                <option value="kg">Quilograma</option>
                                                <option value="litro">Litro</option>
                                                <option value="metro">Metro</option>
                                                <option value="par">Par</option>
                                                <option value="duzia">Dúzia</option>
                                                <option value="centena">Centena</option>
                                            </select>
                                        </div>

                                        <div id="campo-quantidade-embalagem" class="mb-3" style="display: none;">
                                            <label class="form-label">Quantidade por Embalagem</label>
                                            <input type="text" class="form-control" name="quantidade_por_embalagem" 
                                                   value="1" oninput="produtoManager.formatarNumero(this)">
                                            <small class="text-muted">Quantidade de unidades por embalagem/caixa</small>
                                        </div>

                                        <div class="row g-2 mb-3">
                                            <div class="col-6">
                                                <label class="form-label">Estoque Mínimo</label>
                                                <input type="text" class="form-control" name="estoque_minimo" 
                                                       placeholder="0" value="0" oninput="produtoManager.formatarNumero(this)">
                                            </div>
                                            <div class="col-6">
                                                <label class="form-label">Estoque Máximo</label>
                                                <input type="text" class="form-control" name="estoque_maximo" 
                                                       placeholder="0" value="0" oninput="produtoManager.formatarNumero(this)">
                                                <small class="text-muted">0 = sem limite</small>
                                            </div>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Localização no Estoque</label>
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="bi bi-geo-alt"></i></span>
                                                <input type="text" class="form-control" name="localizacao" 
                                                       placeholder="Ex: Prateleira A3, Corredor 2">
                                            </div>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Fornecedor</label>
                                            <select class="form-select select2" name="fornecedor_id">
                                                <option value="">Selecione um fornecedor</option>
                                                <?php
                                                $fornecedores = $mysqli->query("SELECT id, nome FROM fornecedores WHERE ativo = 1 ORDER BY nome");
                                                if ($fornecedores):
                                                    while ($forn = $fornecedores->fetch_assoc()):
                                                ?>
                                                    <option value="<?= $forn['id'] ?>"><?= htmlspecialchars($forn['nome']) ?></option>
                                                <?php 
                                                    endwhile;
                                                endif;
                                                ?>
                                            </select>
                                            <small class="text-muted">
                                                <a href="#" onclick="produtoManager.novoFornecedor()">Cadastrar novo fornecedor</a>
                                            </small>
                                        </div>
                                    </div>
                                </div>

                                <!-- Identificação -->
                                <div class="card mb-4 border-0 shadow-sm">
                                    <div class="card-body">
                                        <h5 class="card-title"><i class="bi bi-qr-code"></i> Identificação</h5>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Código de Barras</label>
                                            <div class="input-group">
                                                <input type="text" class="form-control" name="codigo_barras" 
                                                       placeholder="Código de barras (EAN-13)" maxlength="13"
                                                       oninput="produtoManager.validarCodigoBarras(this)">
                                                <button type="button" class="btn btn-outline-secondary" 
                                                        onclick="produtoManager.gerarCodigoBarras()" title="Gerar código">
                                                    <i class="bi bi-shuffle"></i>
                                                </button>
                                                <button type="button" class="btn btn-outline-secondary" 
                                                        onclick="produtoManager.scanCodigoBarras()" title="Ler com scanner">
                                                    <i class="bi bi-upc-scan"></i>
                                                </button>
                                            </div>
                                            <div class="form-text" id="codigoStatus"></div>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Código Interno</label>
                                            <input type="text" class="form-control" name="codigo_interno" 
                                                   placeholder="Código interno da empresa" maxlength="20">
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Série/Lote</label>
                                            <input type="text" class="form-control" name="serie_produto" 
                                                   placeholder="Número de série ou lote">
                                        </div>

                                        <div id="campo-serie-embalagem" class="mb-3" style="display: none;">
                                            <label class="form-label">Série da Embalagem</label>
                                            <input type="text" class="form-control" name="serie_embalagem" 
                                                   placeholder="Série específica da embalagem">
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Data de Validade</label>
                                            <input type="date" class="form-control" name="data_validade" 
                                                   min="<?= date('Y-m-d') ?>">
                                            <small class="text-muted">Deixe em branco para produtos não perecíveis</small>
                                        </div>
                                    </div>
                                </div>

                                <!-- Atalhos Rápidos -->
                                <div class="card border-0 shadow-sm">
                                    <div class="card-body">
                                        <h5 class="card-title"><i class="bi bi-lightning"></i> Atalhos</h5>
                                        <div class="d-grid gap-2">
                                            <button type="button" class="btn btn-outline-primary" 
                                                    onclick="produtoManager.salvarERepetir()">
                                                <i class="bi bi-plus-circle"></i> Salvar e Adicionar Outro
                                            </button>
                                            <button type="button" class="btn btn-outline-success" 
                                                    onclick="produtoManager.salvarEContinuar()">
                                                <i class="bi bi-arrow-right-circle"></i> Salvar e Continuar
                                            </button>
                                            <button type="button" class="btn btn-outline-secondary" 
                                                    onclick="produtoManager.limparFormulario()">
                                                <i class="bi bi-arrow-clockwise"></i> Limpar Formulário
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Resumo e Botões -->
                        <div class="card mt-4 border-0 shadow-sm">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col-md-8">
                                        <div id="resumoCadastro" class="resumo-cadastro">
                                            <h6><i class="bi bi-check-circle"></i> Resumo do Cadastro</h6>
                                            <div class="row small">
                                                <div class="col-md-4">
                                                    <strong>Margem:</strong> <span id="resumoMargem" class="text-success">0%</span>
                                                </div>
                                                <div class="col-md-4">
                                                    <strong>Lucro/Unid:</strong> <span id="resumoLucro" class="text-success">MZN 0,00</span>
                                                </div>
                                                <div class="col-md-4">
                                                    <strong>Status:</strong> <span id="resumoStatus" class="text-warning">Pendente</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4 text-end">
                                        <button type="button" class="btn btn-secondary me-2" 
                                                onclick="produtoManager.cancelarCadastro()">
                                            <i class="bi bi-x-circle"></i> Cancelar
                                        </button>
                                        <button type="submit" name="cadastrar_produto" class="btn btn-primary btn-lg">
                                            <i class="bi bi-save"></i> Cadastrar Produto
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Aba Movimentação -->
            <div id="estoque" class="tab-pane">
                <div class="row">
                    <div class="col-lg-8">
                        <div class="glass-card p-4 mb-4">
                            <h4 class="mb-4"><i class="bi bi-arrow-left-right"></i> Movimentação de Estoque</h4>
                            <form method="POST" id="formMovimentacaoEstoque" onsubmit="return produtoManager.validarMovimentacao()">
                                <div class="row g-3">
                                    <div class="col-md-5">
                                        <label class="form-label">Produto *</label>
                                        <select class="form-select select2" name="produto_id" required 
                                                onchange="produtoManager.carregarInfoProduto()">
                                            <option value="">Selecione um produto</option>
                                            <?php foreach ($produtos as $produto): 
                                                $status = ProdutoValidator::getStatusEstoque($produto['quantidade_estoque'], $produto['estoque_minimo'], $produto['estoque_maximo']);
                                            ?>
                                                <option value="<?= $produto['id'] ?>" 
                                                        data-estoque="<?= $produto['quantidade_estoque'] ?>"
                                                        data-tipo="<?= $produto['tipo_quantidade'] ?>"
                                                        data-minimo="<?= $produto['estoque_minimo'] ?>"
                                                        data-maximo="<?= $produto['estoque_maximo'] ?>">
                                                    <?= htmlspecialchars($produto['nome']) ?> 
                                                    <span class="badge <?= $status['badge'] ?>">
                                                        <?= $produto['quantidade_estoque'] ?> <?= $produto['tipo_quantidade'] ?>
                                                    </span>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Operação *</label>
                                        <select class="form-select" name="operacao" required 
                                                onchange="produtoManager.atualizarInterfaceEstoque()">
                                            <option value="entrada">Entrada</option>
                                            <option value="saida">Saída</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Quantidade *</label>
                                        <input type="text" class="form-control" name="quantidade" required 
                                               oninput="produtoManager.formatarNumero(this); produtoManager.atualizarInterfaceEstoque()" 
                                               placeholder="0,00">
                                    </div>
                                </div>

                                <div class="row g-3 mt-2">
                                    <div class="col-12">
                                        <label class="form-label">Motivo da Movimentação</label>
                                        <select class="form-select" name="motivo" onchange="produtoManager.customMotivo(this)">
                                            <option value="">Selecione o motivo...</option>
                                            <option value="Compra">Compra</option>
                                            <option value="Venda">Venda</option>
                                            <option value="Ajuste de Estoque">Ajuste de Estoque</option>
                                            <option value="Devolução">Devolução</option>
                                            <option value="Perda">Perda</option>
                                            <option value="Transferência">Transferência</option>
                                            <option value="custom">Outro (especificar)...</option>
                                        </select>
                                        <input type="text" class="form-control mt-2" id="customMotivo" 
                                               placeholder="Digite o motivo" style="display: none;">
                                    </div>
                                </div>

                                <div id="previsao-estoque" class="mt-3 p-3 bg-light rounded" style="display: none;">
                                    <h6><i class="bi bi-graph-up"></i> Previsão do Estoque</h6>
                                    <div class="row text-center">
                                        <div class="col-md-3">
                                            <small>Estoque Atual</small>
                                            <div id="estoque-atual" class="fw-bold fs-5"></div>
                                        </div>
                                        <div class="col-md-3">
                                            <small>Movimentação</small>
                                            <div id="movimentacao" class="fw-bold fs-5"></div>
                                        </div>
                                        <div class="col-md-3">
                                            <small>Novo Estoque</small>
                                            <div id="novo-estoque" class="fw-bold fs-5"></div>
                                        </div>
                                        <div class="col-md-3">
                                            <small>Status</small>
                                            <div id="status-estoque" class="fw-bold fs-5"></div>
                                        </div>
                                    </div>
                                </div>

                                <div class="text-end mt-4">
                                    <button type="submit" name="atualizar_estoque" class="btn btn-primary btn-lg">
                                        <i class="bi bi-check-circle"></i> Confirmar Movimentação
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <!-- Movimentações Rápidas -->
                        <div class="glass-card p-4 mb-4">
                            <h4 class="mb-4"><i class="bi bi-lightning"></i> Movimentações Rápidas</h4>
                            <div class="d-grid gap-2">
                                <button type="button" class="btn btn-outline-primary" onclick="produtoManager.movimentacaoRapida('entrada', 1)">
                                    <i class="bi bi-plus-circle"></i> Entrada +1
                                </button>
                                <button type="button" class="btn btn-outline-primary" onclick="produtoManager.movimentacaoRapida('entrada', 10)">
                                    <i class="bi bi-plus-circle"></i> Entrada +10
                                </button>
                                <button type="button" class="btn btn-outline-danger" onclick="produtoManager.movimentacaoRapida('saida', 1)">
                                    <i class="bi bi-dash-circle"></i> Saída -1
                                </button>
                                <button type="button" class="btn btn-outline-danger" onclick="produtoManager.movimentacaoRapida('saida', 10)">
                                    <i class="bi bi-dash-circle"></i> Saída -10
                                </button>
                            </div>
                        </div>

                        <!-- Últimas Movimentações -->
                        <div class="glass-card p-4">
                            <h4 class="mb-4"><i class="bi bi-clock-history"></i> Últimas Movimentações</h4>
                            <div style="max-height: 300px; overflow-y: auto;">
                                <?php foreach ($movimentacoes_recentes as $mov): ?>
                                    <div class="border-bottom pb-2 mb-2">
                                        <div class="d-flex justify-content-between">
                                            <small class="fw-bold"><?= htmlspecialchars($mov['produto_nome']) ?></small>
                                            <small class="<?= $mov['tipo_movimento'] == 'entrada' ? 'text-success' : 'text-danger' ?>">
                                                <?= $mov['tipo_movimento'] == 'entrada' ? '+' : '-' ?><?= $mov['quantidade'] ?>
                                            </small>
                                        </div>
                                        <small class="text-muted"><?= date('H:i', strtotime($mov['data_movimento'])) ?> • <?= $mov['motivo'] ?></small>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Aba Lista -->
            <div id="lista" class="tab-pane">
                <div class="filter-panel mb-4">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <input type="text" class="form-control" placeholder="Buscar..." id="searchFilter">
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" id="categoryFilter">
                                <option value="">Todas Categorias</option>
                                <?php foreach ($categorias as $cat): ?>
                                    <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['nome']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" id="statusFilter">
                                <option value="">Todos Status</option>
                                <option value="sem-estoque">Sem Estoque</option>
                                <option value="critico">Crítico</option>
                                <option value="baixo">Baixo</option>
                                <option value="normal">Normal</option>
                                <option value="excesso">Excesso</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" id="sortFilter">
                                <option value="nome">Ordenar por Nome</option>
                                <option value="estoque">Ordenar por Estoque</option>
                                <option value="preco">Ordenar por Preço</option>
                                <option value="recentes">Mais Recentes</option>
                            </select>
                        </div>
                        <div class="col-md-3 d-flex gap-2">
                            <button class="btn btn-outline-secondary" onclick="produtoManager.resetFilters()">
                                <i class="bi bi-arrow-clockwise"></i>
                            </button>
                            <button class="btn btn-primary" onclick="produtoManager.applyFilters()">
                                <i class="bi bi-filter"></i> Aplicar
                            </button>
                        </div>
                    </div>
                    
                    <!-- Tags de Filtros Ativos -->
                    <div class="filter-tags mt-2" id="activeFilters"></div>
                </div>

                <!-- Vista em Tabela -->
                <div class="glass-card p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h4><i class="bi bi-grid"></i> Todos os Produtos (<?= count($produtos) ?>)</h4>
                        <div class="d-flex gap-2">
                            <button class="btn btn-outline-success btn-sm" onclick="produtoManager.toggleView('grid')">
                                <i class="bi bi-grid"></i>
                            </button>
                            <button class="btn btn-outline-success btn-sm" onclick="produtoManager.toggleView('list')">
                                <i class="bi bi-list"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Vista em Cards (Alternativa) -->
                    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4 mb-4" id="cardsView" style="display: none;">
                        <?php foreach (array_slice($produtos, 0, 6) as $produto): 
                            $status = ProdutoValidator::getStatusEstoque($produto['quantidade_estoque'], $produto['estoque_minimo'], $produto['estoque_maximo']);
                        ?>
                            <div class="col">
                                <div class="product-card">
                                    <div class="product-card-img">
                                        <i class="bi bi-box display-4"></i>
                                    </div>
                                    <div class="product-card-body">
                                        <h6 class="card-title"><?= htmlspecialchars($produto['nome']) ?></h6>
                                        <p class="card-text text-muted mb-2"><?= htmlspecialchars($produto['categoria_nome']) ?></p>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="badge <?= $status['badge'] ?>"><?= $produto['quantidade_estoque'] ?></span>
                                            <span class="fw-bold">MZN <?= number_format($produto['preco_venda'], 2, ',', '.') ?></span>
                                        </div>
                                        <div class="mt-3 d-grid gap-1">
                                            <button class="btn btn-sm btn-outline-primary" onclick="produtoManager.showDetails(<?= $produto['id'] ?>)">
                                                <i class="bi bi-eye"></i> Ver
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Vista em Tabela -->
                    <div class="table-responsive" id="tableView">
                        <table class="table table-hover" id="productsTable">
                            <thead>
                                <tr>
                                    <th width="30"><input type="checkbox" class="form-check-input" id="mainCheckbox"></th>
                                    <th width="80">ID</th>
                                    <th>Produto</th>
                                    <th width="150">Categoria</th>
                                    <th width="120">Estoque</th>
                                    <th width="120">Compra</th>
                                    <th width="120">Venda</th>
                                    <th width="100">Margem</th>
                                    <th width="100">Status</th>
                                    <th width="150">Localização</th>
                                    <th width="150">Ações</th>
                                </tr>
                            </thead>
                            <tbody id="productsTableBody">
                                <?php foreach ($produtos as $produto): 
                                    $margem = (($produto['preco_venda'] - $produto['preco_compra']) / $produto['preco_compra']) * 100;
                                    $status = ProdutoValidator::getStatusEstoque($produto['quantidade_estoque'], $produto['estoque_minimo'], $produto['estoque_maximo']);
                                    $corMargem = $margem >= 30 ? 'text-success' : ($margem >= 15 ? 'text-warning' : 'text-danger');
                                ?>
                                <tr data-id="<?= $produto['id'] ?>" 
                                    data-status="<?= $status['tipo'] ?>" 
                                    data-category="<?= $produto['categoria_id'] ?>"
                                    class="product-row <?= $status['classe'] ?>">
                                    <td><input type="checkbox" class="form-check-input product-checkbox" value="<?= $produto['id'] ?>"></td>
                                    <td class="fw-bold">#<?= $produto['id'] ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="bg-light rounded p-2 me-2">
                                                <i class="bi bi-box"></i>
                                            </div>
                                            <div>
                                                <div class="fw-bold product-name"><?= htmlspecialchars($produto['nome']) ?></div>
                                                <?php if ($produto['codigo_barras']): ?>
                                                    <small class="text-muted"><?= $produto['codigo_barras'] ?></small>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($produto['categoria_nome']) ?></td>
                                    <td>
                                        <div>
                                            <div class="d-flex align-items-center gap-1">
                                                <span class="badge <?= $status['badge'] ?>">
                                                    <?= number_format($produto['quantidade_estoque'], 2, ',', '.') ?>
                                                </span>
                                                <small class="text-muted"><?= $produto['tipo_quantidade'] ?></small>
                                            </div>
                                            <?php if ($produto['estoque_minimo'] > 0): ?>
                                                <div class="progress progress-thin">
                                                    <div class="progress-bar <?= $status['cor_barra'] ?>" 
                                                         style="width: <?= min(100, ($produto['quantidade_estoque'] / $produto['estoque_minimo']) * 100) ?>%">
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="editable-field" data-field="preco_compra" data-id="<?= $produto['id'] ?>">
                                            MZN <?= number_format($produto['preco_compra'], 2, ',', '.') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="editable-field" data-field="preco_venda" data-id="<?= $produto['id'] ?>">
                                            MZN <?= number_format($produto['preco_venda'], 2, ',', '.') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="fw-bold <?= $corMargem ?>">
                                            <?= number_format($margem, 1) ?>%
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge <?= $status['badge'] ?>">
                                            <i class="bi <?= $status['icone'] ?>"></i> <?= $status['texto'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="editable-field" data-field="localizacao" data-id="<?= $produto['id'] ?>">
                                            <?= $produto['localizacao'] ?: 'N/D' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons d-flex gap-1">
                                            <button class="btn btn-sm btn-outline-primary" 
                                                    onclick="produtoManager.quickEdit(<?= $produto['id'] ?>)"
                                                    data-bs-toggle="tooltip" title="Editar Rápido">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button class="btn btn-sm btn-outline-info"
                                                    onclick="produtoManager.showDetails(<?= $produto['id'] ?>)"
                                                    data-bs-toggle="tooltip" title="Detalhes">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                            <button class="btn btn-sm btn-outline-warning"
                                                    onclick="produtoManager.manageStock(<?= $produto['id'] ?>)"
                                                    data-bs-toggle="tooltip" title="Movimentar">
                                                <i class="bi bi-arrow-left-right"></i>
                                            </button>
                                            <div class="dropdown">
                                                <button class="btn btn-sm btn-outline-secondary dropdown-toggle" 
                                                        type="button" data-bs-toggle="dropdown">
                                                    <i class="bi bi-three-dots"></i>
                                                </button>
                                                <ul class="dropdown-menu">
                                                    <li><a class="dropdown-item" href="#" 
                                                           onclick="produtoManager.generateQR(<?= $produto['id'] ?>)">
                                                        <i class="bi bi-qr-code"></i> QR Code
                                                    </a></li>
                                                    <li><a class="dropdown-item" href="#" 
                                                           onclick="produtoManager.printLabel(<?= $produto['id'] ?>)">
                                                        <i class="bi bi-printer"></i> Imprimir Etiqueta
                                                    </a></li>
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li><a class="dropdown-item text-danger" href="#" 
                                                           onclick="produtoManager.deleteProduct(<?= $produto['id'] ?>)">
                                                        <i class="bi bi-trash"></i> Excluir
                                                    </a></li>
                                                </ul>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Paginação -->
                    <nav aria-label="Paginação" class="mt-4">
                        <ul class="pagination justify-content-center">
                            <li class="page-item disabled">
                                <a class="page-link" href="#" tabindex="-1">Anterior</a>
                            </li>
                            <li class="page-item active"><a class="page-link" href="#">1</a></li>
                            <li class="page-item"><a class="page-link" href="#">2</a></li>
                            <li class="page-item"><a class="page-link" href="#">3</a></li>
                            <li class="page-item">
                                <a class="page-link" href="#">Próxima</a>
                            </li>
                        </ul>
                    </nav>
                </div>
            </div>

            <!-- Aba Alertas -->
            <div id="alertas" class="tab-pane">
                <div class="row">
                    <div class="col-lg-6">
                        <div class="glass-card p-4 mb-4">
                            <h4 class="text-danger mb-4"><i class="bi bi-exclamation-triangle"></i> Produtos com Estoque Baixo</h4>
                            <?php if (!empty($produtos_estoque_baixo)): ?>
                                <div class="list-group">
                                    <?php foreach ($produtos_estoque_baixo as $produto): ?>
                                        <div class="list-group-item list-group-item-danger">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <h6 class="mb-1"><?= htmlspecialchars($produto['nome']) ?></h6>
                                                    <small>Estoque: <?= $produto['quantidade_estoque'] ?> <?= $produto['tipo_quantidade'] ?> | Mínimo: <?= $produto['estoque_minimo'] ?></small>
                                                </div>
                                                <button class="btn btn-sm btn-primary" onclick="produtoManager.manageStock(<?= $produto['id'] ?>)">
                                                    Repor
                                                </button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="text-center text-muted py-4">
                                    <i class="bi bi-check-circle display-4 text-success"></i>
                                    <p class="mt-3">Nenhum alerta de estoque baixo no momento.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <!-- Produtos mais vendidos (simulado) -->
                        <div class="glass-card p-4">
                            <h4 class="mb-4"><i class="bi bi-graph-up"></i> Produtos Mais Vendidos</h4>
                            <div class="list-group">
                                <?php 
                                $produtos_mais_vendidos = array_slice($produtos, 0, 5);
                                foreach ($produtos_mais_vendidos as $produto): 
                                ?>
                                    <div class="list-group-item">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <h6 class="mb-1"><?= htmlspecialchars($produto['nome']) ?></h6>
                                                <small>Vendas: <?= $produto['vendas_hoje'] ?? 0 ?> unidades hoje</small>
                                            </div>
                                            <span class="badge bg-success"><?= $produto['vendas_hoje'] ?? 0 ?></span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Aba Análise -->
            <div id="analise" class="tab-pane">
                <div class="row">
                    <div class="col-lg-8">
                        <div class="glass-card p-4 mb-4">
                            <h5 class="mb-4"><i class="bi bi-graph-up"></i> Tendências de Estoque</h5>
                            <div class="chart-container" style="height: 300px;">
                                <canvas id="stockTrendChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="glass-card p-4 mb-4">
                            <h5 class="mb-4"><i class="bi bi-pie-chart"></i> Distribuição por Categoria</h5>
                            <div class="chart-container" style="height: 300px;">
                                <canvas id="categoryChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-lg-6">
                        <div class="glass-card p-4">
                            <h5 class="mb-4"><i class="bi bi-activity"></i> KPIs Principais</h5>
                            <div class="row text-center">
                                <div class="col-md-4 mb-3">
                                    <div class="stat-number"><?= number_format($estatisticas['margem_media'] ?? 0, 1) ?>%</div>
                                    <small>Margem Média</small>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <div class="stat-number"><?= number_format($estatisticas['produtos_movimentados_hoje'] ?? 0) ?></div>
                                    <small>Mov. Hoje</small>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <div class="stat-number"><?= number_format($estatisticas['valor_total_venda'] ?? 0, 0, ',', '.') ?></div>
                                    <small>Valor Total</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="glass-card p-4">
                            <h5 class="mb-4"><i class="bi bi-lightning-charge"></i> Ações Recomendadas</h5>
                            <div class="list-group list-group-flush">
                                <?php if (count($produtos_estoque_baixo) > 0): ?>
                                    <div class="list-group-item">
                                        <i class="bi bi-exclamation-triangle text-warning"></i>
                                        <strong>Repor estoque:</strong> <?= count($produtos_estoque_baixo) ?> produtos abaixo do mínimo
                                    </div>
                                <?php endif; ?>
                                <div class="list-group-item">
                                    <i class="bi bi-arrow-up-circle text-success"></i>
                                    <strong>Oportunidade:</strong> Aumentar preço em produtos com margem baixa
                                </div>
                                <div class="list-group-item">
                                    <i class="bi bi-tags text-primary"></i>
                                    <strong>Promoção:</strong> Produtos com estoque acima do máximo
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Aba Relatórios -->
            <div id="relatorios" class="tab-pane">
                <div class="glass-card p-4">
                    <h4 class="mb-4"><i class="bi bi-file-earmark-text"></i> Relatórios</h4>
                    <div class="row">
                        <div class="col-md-4 mb-4">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-body text-center">
                                    <i class="bi bi-box-seam display-4 text-primary mb-3"></i>
                                    <h5>Relatório de Estoque</h5>
                                    <p class="text-muted">Lista completa de produtos em estoque</p>
                                    <button class="btn btn-primary" onclick="produtoManager.gerarRelatorio('estoque')">
                                        <i class="bi bi-download"></i> Gerar PDF
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-4">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-body text-center">
                                    <i class="bi bi-arrow-left-right display-4 text-success mb-3"></i>
                                    <h5>Movimentações</h5>
                                    <p class="text-muted">Histórico de entradas e saídas</p>
                                    <button class="btn btn-primary" onclick="produtoManager.gerarRelatorio('movimentacoes')">
                                        <i class="bi bi-download"></i> Gerar PDF
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-4">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-body text-center">
                                    <i class="bi bi-graph-up display-4 text-warning mb-3"></i>
                                    <h5>Análise Financeira</h5>
                                    <p class="text-muted">Margens, lucros e rentabilidade</p>
                                    <button class="btn btn-primary" onclick="produtoManager.gerarRelatorio('financeiro')">
                                        <i class="bi bi-download"></i> Gerar PDF
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Aba Configurações -->
            <div id="configuracoes" class="tab-pane">
                <div class="row">
                    <div class="col-lg-3">
                        <!-- Menu Lateral de Configurações -->
                        <div class="glass-card p-3 mb-4">
                            <div class="list-group list-group-flush">
                                <a href="#" class="list-group-item list-group-item-action active" 
                                   onclick="produtoManager.carregarConfig('geral')">
                                    <i class="bi bi-sliders"></i> Configurações Gerais
                                </a>
                                <a href="#" class="list-group-item list-group-item-action" 
                                   onclick="produtoManager.carregarConfig('categorias')">
                                    <i class="bi bi-tags"></i> Gerenciar Categorias
                                </a>
                                <a href="#" class="list-group-item list-group-item-action" 
                                   onclick="produtoManager.carregarConfig('fornecedores')">
                                    <i class="bi bi-truck"></i> Fornecedores
                                </a>
                                <a href="#" class="list-group-item list-group-item-action" 
                                   onclick="produtoManager.carregarConfig('unidades')">
                                    <i class="bi bi-rulers"></i> Unidades de Medida
                                </a>
                                <a href="#" class="list-group-item list-group-item-action" 
                                   onclick="produtoManager.carregarConfig('alertas')">
                                    <i class="bi bi-bell"></i> Configurar Alertas
                                </a>
                                <a href="#" class="list-group-item list-group-item-action" 
                                   onclick="produtoManager.carregarConfig('backup')">
                                    <i class="bi bi-cloud-arrow-down"></i> Backup & Restore
                                </a>
                                <a href="#" class="list-group-item list-group-item-action" 
                                   onclick="produtoManager.carregarConfig('import')">
                                    <i class="bi bi-upload"></i> Import/Export
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-9">
                        <!-- Conteúdo das Configurações -->
                        <div id="configContent" class="glass-card p-4">
                            <!-- Configurações Gerais (padrão) -->
                            <div id="configGeral">
                                <h4 class="mb-4"><i class="bi bi-sliders"></i> Configurações Gerais</h4>
                                
                                <form id="formConfigGeral">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Moeda Padrão</label>
                                            <select class="form-select" name="moeda_padrao">
                                                <option value="MZN" selected>Metical (MZN)</option>
                                                <option value="USD">Dólar Americano (USD)</option>
                                                <option value="EUR">Euro (EUR)</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Símbolo da Moeda</label>
                                            <input type="text" class="form-control" name="simbolo_moeda" value="MZN">
                                        </div>
                                        
                                        <div class="col-md-6">
                                            <label class="form-label">Margem de Lucro Padrão (%)</label>
                                            <input type="number" class="form-control" name="margem_padrao" 
                                                   value="30" min="0" max="500" step="0.1">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Estoque Mínimo Padrão</label>
                                            <input type="number" class="form-control" name="estoque_minimo_padrao" 
                                                   value="5" min="0">
                                        </div>
                                        
                                        <div class="col-12">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" name="auto_codigo_barras" 
                                                       id="autoCodigoBarras" checked>
                                                <label class="form-check-label" for="autoCodigoBarras">
                                                    Gerar código de barras automaticamente
                                                </label>
                                            </div>
                                        </div>
                                        
                                        <div class="col-12 mt-4">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="bi bi-save"></i> Salvar Configurações
                                            </button>
                                            <button type="button" class="btn btn-secondary ms-2" 
                                                    onclick="produtoManager.restaurarPadroes()">
                                                <i class="bi bi-arrow-clockwise"></i> Restaurar Padrões
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>

                            <!-- Gerenciar Categorias -->
                            <div id="configCategorias" style="display: none;">
                                <h4 class="mb-4"><i class="bi bi-tags"></i> Gerenciar Categorias</h4>
                                
                                <div class="row">
                                    <div class="col-md-5">
                                        <div class="card border-0 shadow-sm mb-4">
                                            <div class="card-body">
                                                <h5 class="card-title">Nova Categoria</h5>
                                                <form id="formNovaCategoria">
                                                    <div class="mb-3">
                                                        <label class="form-label">Nome da Categoria</label>
                                                        <input type="text" class="form-control" name="nome" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Descrição</label>
                                                        <textarea class="form-control" name="descricao" rows="3"></textarea>
                                                    </div>
                                                    <button type="submit" class="btn btn-primary">
                                                        <i class="bi bi-plus-circle"></i> Adicionar Categoria
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-7">
                                        <div class="card border-0 shadow-sm">
                                            <div class="card-body">
                                                <h5 class="card-title">Categorias Existentes</h5>
                                                <div class="table-responsive" style="max-height: 400px;">
                                                    <table class="table table-hover">
                                                        <thead>
                                                            <tr>
                                                                <th>Nome</th>
                                                                <th>Descrição</th>
                                                                <th>Produtos</th>
                                                                <th>Ações</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody id="listaCategorias">
                                                            <?php foreach ($categorias as $cat): 
                                                                $count = $mysqli->query("SELECT COUNT(*) as total FROM produtos WHERE categoria_id = " . $cat['id'])->fetch_assoc()['total'];
                                                            ?>
                                                                <tr data-id="<?= $cat['id'] ?>">
                                                                    <td><?= htmlspecialchars($cat['nome']) ?></td>
                                                                    <td><?= htmlspecialchars($cat['descricao'] ?? '') ?></td>
                                                                    <td><span class="badge bg-secondary"><?= $count ?></span></td>
                                                                    <td>
                                                                        <button class="btn btn-sm btn-outline-primary" 
                                                                                onclick="produtoManager.editarCategoria(<?= $cat['id'] ?>)">
                                                                            <i class="bi bi-pencil"></i>
                                                                        </button>
                                                                        <button class="btn btn-sm btn-outline-danger" 
                                                                                onclick="produtoManager.excluirCategoria(<?= $cat['id'] ?>)"
                                                                                <?= $count > 0 ? 'disabled' : '' ?>>
                                                                            <i class="bi bi-trash"></i>
                                                                        </button>
                                                                    </td>
                                                                </tr>
                                                            <?php endforeach; ?>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Gerenciar Fornecedores -->
                            <div id="configFornecedores" style="display: none;">
                                <h4 class="mb-4"><i class="bi bi-truck"></i> Gerenciar Fornecedores</h4>
                                
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <div></div>
                                            <button class="btn btn-primary" onclick="produtoManager.novoFornecedorModal()">
                                                <i class="bi bi-plus-circle"></i> Novo Fornecedor
                                            </button>
                                        </div>
                                        
                                        <div class="table-responsive">
                                            <table class="table table-hover">
                                                <thead>
                                                    <tr>
                                                        <th>Nome</th>
                                                        <th>Contato</th>
                                                        <th>Email</th>
                                                        <th>Telefone</th>
                                                        <th>Status</th>
                                                        <th>Ações</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="listaFornecedores">
                                                    <?php
                                                    $fornecedores = $mysqli->query("SELECT * FROM fornecedores ORDER BY nome");
                                                    if ($fornecedores):
                                                        while ($forn = $fornecedores->fetch_assoc()):
                                                    ?>
                                                        <tr>
                                                            <td><?= htmlspecialchars($forn['nome']) ?></td>
                                                            <td><?= htmlspecialchars($forn['contato'] ?? '') ?></td>
                                                            <td><?= htmlspecialchars($forn['email'] ?? '') ?></td>
                                                            <td><?= htmlspecialchars($forn['telefone'] ?? '') ?></td>
                                                            <td>
                                                                <span class="badge <?= $forn['ativo'] ? 'bg-success' : 'bg-danger' ?>">
                                                                    <?= $forn['ativo'] ? 'Ativo' : 'Inativo' ?>
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <button class="btn btn-sm btn-outline-primary" 
                                                                        onclick="produtoManager.editarFornecedor(<?= $forn['id'] ?>)">
                                                                    <i class="bi bi-pencil"></i>
                                                                </button>
                                                            </td>
                                                        </tr>
                                                    <?php 
                                                        endwhile;
                                                    endif;
                                                    ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Backup & Restore -->
                            <div id="configBackup" style="display: none;">
                                <h4 class="mb-4"><i class="bi bi-cloud-arrow-down"></i> Backup & Restore</h4>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="card border-0 shadow-sm mb-4">
                                            <div class="card-body text-center">
                                                <i class="bi bi-cloud-arrow-up display-4 text-primary mb-3"></i>
                                                <h5>Criar Backup</h5>
                                                <p class="text-muted">Crie um backup completo dos dados do sistema</p>
                                                
                                                <div class="mb-3">
                                                    <label class="form-label">Descrição do Backup</label>
                                                    <input type="text" class="form-control" id="descricaoBackup" 
                                                           placeholder="Ex: Backup antes da atualização">
                                                </div>
                                                
                                                <button class="btn btn-primary w-100 mb-2" onclick="produtoManager.criarBackup()">
                                                    <i class="bi bi-download"></i> Criar Backup Agora
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <div class="card border-0 shadow-sm">
                                            <div class="card-body">
                                                <h5 class="card-title">Restaurar Dados</h5>
                                                <div class="alert alert-warning">
                                                    <i class="bi bi-exclamation-octagon"></i>
                                                    <strong>Atenção:</strong> A restauração substituirá todos os dados atuais. 
                                                    Faça um backup antes de continuar.
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <label class="form-label">Selecionar Arquivo de Backup</label>
                                                    <input type="file" class="form-control" id="arquivoRestore" 
                                                           accept=".sql,.backup">
                                                </div>
                                                
                                                <button class="btn btn-danger" onclick="produtoManager.restaurarBackup()">
                                                    <i class="bi bi-arrow-clockwise"></i> Restaurar Dados
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Novo Fornecedor -->
    <div class="modal fade" id="modalFornecedor" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Novo Fornecedor</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="formFornecedor">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Nome do Fornecedor *</label>
                                <input type="text" class="form-control" name="nome" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Nome do Contato</label>
                                <input type="text" class="form-control" name="contato">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Telefone</label>
                                <input type="tel" class="form-control" name="telefone">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Endereço</label>
                                <textarea class="form-control" name="endereco" rows="2"></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Observações</label>
                                <textarea class="form-control" name="observacoes" rows="3"></textarea>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="produtoManager.salvarFornecedor()">Salvar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        // Sistema Avançado de Gerenciamento de Produtos
        class ProdutoManager {
            constructor() {
                this.selectedProducts = new Set();
                this.filters = {};
                this.viewMode = 'list';
                this.charts = {};
                this.init();
            }

            async init() {
                this.bindEvents();
                this.initSelect2();
                this.initCharts();
                this.initTooltips();
                this.setupKeyboardShortcuts();
                this.startAutoRefresh();
            }

            bindEvents() {
                // Checkboxes
                document.getElementById('mainCheckbox')?.addEventListener('change', (e) => {
                    document.querySelectorAll('.product-checkbox').forEach(cb => {
                        cb.checked = e.target.checked;
                        this.toggleProductSelection(cb.value, cb.checked);
                    });
                });

                // Filtros
                document.getElementById('searchFilter')?.addEventListener('input', (e) => {
                    this.applyFilters();
                });

                document.getElementById('categoryFilter')?.addEventListener('change', (e) => {
                    this.applyFilters();
                });

                document.getElementById('statusFilter')?.addEventListener('change', (e) => {
                    this.applyFilters();
                });

                document.getElementById('sortFilter')?.addEventListener('change', (e) => {
                    this.applyFilters();
                });

                // Tabs
                document.querySelectorAll('.tab-btn-custom').forEach(btn => {
                    btn.addEventListener('click', (e) => {
                        this.openTab(e.target.closest('.tab-btn-custom').dataset.tab);
                    });
                });

                // Edição inline
                document.addEventListener('click', (e) => {
                    if (e.target.classList.contains('editable-field')) {
                        this.activateInlineEdit(e.target);
                    }
                });

                // Global search
                document.getElementById('globalSearch')?.addEventListener('input', (e) => {
                    this.globalSearch(e.target.value);
                });

                // Atalhos de teclado
                document.addEventListener('keydown', (e) => this.handleKeyboardShortcuts(e));
            }

            initSelect2() {
                $('.select2').select2({
                    theme: 'bootstrap-5',
                    width: '100%',
                    placeholder: 'Selecione uma opção'
                });
            }

            initCharts() {
                // Gráfico de tendências
                const trendCtx = document.getElementById('stockTrendChart')?.getContext('2d');
                if (trendCtx) {
                    this.charts.trend = new Chart(trendCtx, {
                        type: 'line',
                        data: {
                            labels: ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun'],
                            datasets: [{
                                label: 'Entradas',
                                data: [65, 59, 80, 81, 56, 55],
                                borderColor: '#10b981',
                                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                                fill: true
                            }, {
                                label: 'Saídas',
                                data: [28, 48, 40, 19, 86, 27],
                                borderColor: '#ef4444',
                                backgroundColor: 'rgba(239, 68, 68, 0.1)',
                                fill: true
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    position: 'top',
                                }
                            }
                        }
                    });
                }

                // Gráfico de categorias
                const categoryCtx = document.getElementById('categoryChart')?.getContext('2d');
                if (categoryCtx) {
                    this.charts.category = new Chart(categoryCtx, {
                        type: 'doughnut',
                        data: {
                            labels: ['Eletrônicos', 'Alimentos', 'Bebidas', 'Limpeza', 'Outros'],
                            datasets: [{
                                data: [30, 25, 20, 15, 10],
                                backgroundColor: [
                                    '#6366f1',
                                    '#10b981',
                                    '#f59e0b',
                                    '#ef4444',
                                    '#8b5cf6'
                                ]
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    position: 'right'
                                }
                            }
                        }
                    });
                }
            }

            initTooltips() {
                const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
                tooltipTriggerList.map(function (tooltipTriggerEl) {
                    return new bootstrap.Tooltip(tooltipTriggerEl);
                });
            }

            setupKeyboardShortcuts() {
                // Atalhos já configurados no bindEvents
            }

            handleKeyboardShortcuts(e) {
                if (e.ctrlKey || e.metaKey) {
                    switch(e.key) {
                        case 'f': e.preventDefault(); document.getElementById('globalSearch').focus(); break;
                        case 'n': e.preventDefault(); this.openTab('cadastro'); break;
                        case 'e': e.preventDefault(); this.exportarDados(); break;
                        case 's': e.preventDefault(); this.saveChanges(); break;
                    }
                }
                
                if (e.key === 'Escape') {
                    this.cancelEdit();
                }
            }

            startAutoRefresh() {
                // Atualizar estatísticas a cada 30 segundos
                setInterval(() => this.loadRealTimeStats(), 30000);
            }

            async loadRealTimeStats() {
                try {
                    const response = await fetch('produtos.php?api=estatisticas');
                    const stats = await response.json();
                    this.updateStatsUI(stats);
                } catch (error) {
                    console.error('Erro ao carregar estatísticas:', error);
                }
            }

            updateStatsUI(stats) {
                // Implementar atualização dinâmica das estatísticas
            }

            openTab(tabName) {
                // Esconder todas as abas
                document.querySelectorAll('.tab-pane').forEach(tab => {
                    tab.classList.remove('active');
                });
                
                // Remover active de todos os botões
                document.querySelectorAll('.tab-btn-custom').forEach(btn => {
                    btn.classList.remove('active');
                });
                
                // Mostrar aba selecionada
                const tab = document.getElementById(tabName);
                if (tab) {
                    tab.classList.add('active');
                }
                
                // Ativar botão
                document.querySelector(`.tab-btn-custom[data-tab="${tabName}"]`).classList.add('active');
                
                // Inicializar componentes da aba se necessário
                if (tabName === 'analise') {
                    setTimeout(() => {
                        this.initCharts();
                    }, 100);
                }
            }

            applyFilters() {
                const search = document.getElementById('searchFilter').value.toLowerCase();
                const category = document.getElementById('categoryFilter').value;
                const status = document.getElementById('statusFilter').value;
                const sort = document.getElementById('sortFilter').value;

                this.filters = { search, category, status, sort };
                this.updateFilterTags();
                this.filterAndSortProducts();
            }

            updateFilterTags() {
                const container = document.getElementById('activeFilters');
                if (!container) return;

                container.innerHTML = '';
                
                Object.entries(this.filters).forEach(([key, value]) => {
                    if (value) {
                        const tag = document.createElement('div');
                        tag.className = 'filter-tag';
                        tag.innerHTML = `
                            ${this.getFilterLabel(key)}: ${value}
                            <span class="remove" onclick="produtoManager.removeFilter('${key}')">
                                <i class="bi bi-x"></i>
                            </span>
                        `;
                        container.appendChild(tag);
                    }
                });
            }

            getFilterLabel(key) {
                const labels = {
                    search: 'Busca',
                    category: 'Categoria',
                    status: 'Status',
                    sort: 'Ordenação'
                };
                return labels[key] || key;
            }

            removeFilter(key) {
                delete this.filters[key];
                this.updateFilterTags();
                this.filterAndSortProducts();
                
                // Resetar controle correspondente
                const control = document.getElementById(`${key}Filter`);
                if (control) control.value = '';
            }

            filterAndSortProducts() {
                const rows = document.querySelectorAll('#productsTableBody tr');
                
                rows.forEach(row => {
                    let show = true;
                    
                    // Aplicar filtros
                    if (this.filters.search) {
                        const text = row.querySelector('.product-name').textContent.toLowerCase();
                        if (!text.includes(this.filters.search.toLowerCase())) {
                            show = false;
                        }
                    }
                    
                    if (this.filters.category && row.dataset.category !== this.filters.category) {
                        show = false;
                    }
                    
                    if (this.filters.status && row.dataset.status !== this.filters.status) {
                        show = false;
                    }
                    
                    row.style.display = show ? '' : 'none';
                });

                // Ordenar
                if (this.filters.sort) {
                    this.sortProducts(this.filters.sort);
                }
            }

            sortProducts(criteria) {
                const tbody = document.getElementById('productsTableBody');
                const rows = Array.from(tbody.querySelectorAll('tr:not([style*="display: none"])'));
                
                rows.sort((a, b) => {
                    switch(criteria) {
                        case 'nome':
                            return a.querySelector('.product-name').textContent.localeCompare(
                                b.querySelector('.product-name').textContent
                            );
                        case 'estoque':
                            const stockA = parseFloat(a.querySelector('[data-field]').textContent.replace(/[^\d,.-]/g, '').replace(',', '.'));
                            const stockB = parseFloat(b.querySelector('[data-field]').textContent.replace(/[^\d,.-]/g, '').replace(',', '.'));
                            return stockB - stockA;
                        case 'preco':
                            const priceA = parseFloat(a.querySelector('[data-field="preco_venda"]').textContent.replace(/[^\d,.-]/g, '').replace(',', '.'));
                            const priceB = parseFloat(b.querySelector('[data-field="preco_venda"]').textContent.replace(/[^\d,.-]/g, '').replace(',', '.'));
                            return priceB - priceA;
                        default:
                            return 0;
                    }
                });
                
                // Reordenar DOM
                rows.forEach(row => tbody.appendChild(row));
            }

            resetFilters() {
                this.filters = {};
                document.querySelectorAll('.filter-panel select, .filter-panel input').forEach(el => {
                    el.value = '';
                });
                this.filterAndSortProducts();
                this.updateFilterTags();
            }

            toggleView(mode) {
                this.viewMode = mode;
                const tableView = document.getElementById('tableView');
                const cardsView = document.getElementById('cardsView');
                
                if (mode === 'grid') {
                    tableView.style.display = 'none';
                    cardsView.style.display = 'block';
                } else {
                    tableView.style.display = 'block';
                    cardsView.style.display = 'none';
                }
            }

            toggleProductSelection(id, selected) {
                if (selected) {
                    this.selectedProducts.add(id);
                } else {
                    this.selectedProducts.delete(id);
                }
                
                // Atualizar contador
                const count = this.selectedProducts.size;
                document.getElementById('mainCheckbox').checked = count > 0 && 
                    count === document.querySelectorAll('.product-checkbox').length;
            }

            // Funções da aba de cadastro
            validarNome(input) {
                if (input.value.trim().length === 0) {
                    input.classList.add('is-invalid');
                    return false;
                } else {
                    input.classList.remove('is-invalid');
                    return true;
                }
            }

            contarCaracteres(textarea) {
                const contador = document.getElementById('contadorDescricao');
                contador.textContent = textarea.value.length;
            }

            formatarMoeda(input) {
                let value = input.value.replace(/\D/g, '');
                value = (value / 100).toFixed(2);
                value = value.replace('.', ',');
                value = value.replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1.');
                input.value = value;
                this.calcularMargem();
            }

            formatarNumero(input) {
                let value = input.value.replace(/\D/g, '');
                value = (value / 100).toFixed(2);
                value = value.replace('.', ',');
                value = value.replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1.');
                input.value = value;
            }

            calcularMargem() {
                try {
                    const precoCompra = parseFloat(document.querySelector('[name="preco_compra"]').value.replace(/\./g, '').replace(',', '.'));
                    const precoVenda = parseFloat(document.querySelector('[name="preco_venda"]').value.replace(/\./g, '').replace(',', '.'));
                    
                    if (precoCompra > 0 && precoVenda > 0 && !isNaN(precoCompra) && !isNaN(precoVenda)) {
                        const margem = ((precoVenda - precoCompra) / precoCompra) * 100;
                        const lucro = precoVenda - precoCompra;
                        
                        document.getElementById('resumoMargem').textContent = margem.toFixed(1) + '%';
                        document.getElementById('resumoLucro').textContent = 'MZN ' + lucro.toFixed(2).replace('.', ',');
                        document.getElementById('resumoStatus').textContent = margem > 20 ? 'Lucrativo' : 'Margem Baixa';
                        document.getElementById('resumoStatus').className = margem > 20 ? 'text-success' : 'text-warning';
                    }
                } catch (error) {
                    console.error('Erro no cálculo da margem:', error);
                }
            }

            calcularPorMargem() {
                try {
                    const margem = parseFloat(document.getElementById('margemInput').value);
                    const precoCompra = parseFloat(document.querySelector('[name="preco_compra"]').value.replace(/\./g, '').replace(',', '.'));
                    
                    if (precoCompra > 0 && !isNaN(margem)) {
                        const precoVenda = precoCompra * (1 + margem / 100);
                        document.querySelector('[name="preco_venda"]').value = precoVenda.toFixed(2).replace('.', ',');
                        this.calcularMargem();
                    }
                } catch (error) {
                    console.error('Erro no cálculo por margem:', error);
                }
            }

            calcularPorMarkup() {
                try {
                    const markup = parseFloat(document.getElementById('markupInput').value);
                    const precoCompra = parseFloat(document.querySelector('[name="preco_compra"]').value.replace(/\./g, '').replace(',', '.'));
                    
                    if (precoCompra > 0 && !isNaN(markup)) {
                        const precoVenda = precoCompra * markup;
                        document.querySelector('[name="preco_venda"]').value = precoVenda.toFixed(2).replace('.', ',');
                        this.calcularMargem();
                    }
                } catch (error) {
                    console.error('Erro no cálculo por markup:', error);
                }
            }

            aplicarCalculo() {
                const precoVenda = document.querySelector('[name="preco_venda"]').value;
                this.formatarMoeda(document.querySelector('[name="preco_venda"]'));
                this.showToast('Preço de venda atualizado!', 'success');
            }

            previewImage(event) {
                const input = event.target;
                const preview = document.getElementById('previewImagem');
                
                if (input.files && input.files[0]) {
                    const file = input.files[0];
                    // Validar tamanho (2MB)
                    if (file.size > 2 * 1024 * 1024) {
                        this.showToast('A imagem deve ter no máximo 2MB', 'error');
                        input.value = '';
                        return;
                    }
                    
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        preview.src = e.target.result;
                    };
                    reader.readAsDataURL(file);
                }
            }

            removerImagem() {
                document.getElementById('imagemProduto').value = '';
                document.getElementById('previewImagem').src = 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="200" height="200" viewBox="0 0 200 200"%3E%3Crect width="200" height="200" fill="%23f8f9fa"/%3E%3Ctext x="50%25" y="50%25" font-family="Arial" font-size="14" fill="%236c757d" text-anchor="middle" dy=".3em"%3ESem imagem%3C/text%3E%3C/svg%3E';
            }

            tirarFoto() {
                this.showToast('Funcionalidade de câmera em desenvolvimento', 'info');
            }

            async validarCodigoBarras(input) {
                const codigo = input.value.trim();
                const statusDiv = document.getElementById('codigoStatus');
                
                if (codigo.length === 0) {
                    statusDiv.innerHTML = '';
                    return;
                }
                
                // Validar formato EAN-13
                if (!/^\d{13}$/.test(codigo)) {
                    statusDiv.innerHTML = '<small class="text-danger"><i class="bi bi-x-circle"></i> Código inválido (13 dígitos)</small>';
                    return;
                }
                
                try {
                    const response = await fetch(`produtos.php?api=verificar-codigo&codigo=${codigo}`);
                    const data = await response.json();
                    
                    if (data.existe) {
                        statusDiv.innerHTML = `<small class="text-danger"><i class="bi bi-exclamation-triangle"></i> Código já usado por: ${data.produto.nome}</small>`;
                    } else {
                        statusDiv.innerHTML = '<small class="text-success"><i class="bi bi-check-circle"></i> Código disponível</small>';
                    }
                } catch (error) {
                    console.error('Erro ao verificar código:', error);
                }
            }

            gerarCodigoBarras() {
                // Gerar EAN-13 válido
                const prefix = '789'; // Código do Brasil
                const empresa = Math.floor(Math.random() * 100000).toString().padStart(5, '0');
                const produto = Math.floor(Math.random() * 1000).toString().padStart(3, '0');
                const base = prefix + empresa + produto;
                
                // Calcular dígito verificador
                let soma = 0;
                for (let i = 0; i < 12; i++) {
                    const digito = parseInt(base[i]);
                    soma += digito * (i % 2 === 0 ? 1 : 3);
                }
                const digitoVerificador = (10 - (soma % 10)) % 10;
                
                const codigo = base + digitoVerificador;
                document.querySelector('[name="codigo_barras"]').value = codigo;
                this.validarCodigoBarras(document.querySelector('[name="codigo_barras"]'));
                this.showToast('Código de barras gerado!', 'success');
            }

            scanCodigoBarras() {
                this.showToast('Abrindo scanner...', 'info');
            }

            toggleCamposEmbalagem() {
                const tipo = document.querySelector('[name="tipo_quantidade"]').value;
                const campoEmbalagem = document.getElementById('campo-quantidade-embalagem');
                const campoSerie = document.getElementById('campo-serie-embalagem');
                
                if (tipo === 'unidade') {
                    campoEmbalagem.style.display = 'none';
                    campoSerie.style.display = 'none';
                } else {
                    campoEmbalagem.style.display = 'block';
                    campoSerie.style.display = 'block';
                }
            }

            novoFornecedor() {
                this.openTab('configuracoes');
                setTimeout(() => {
                    this.carregarConfig('fornecedores');
                    setTimeout(() => {
                        this.novoFornecedorModal();
                    }, 300);
                }, 300);
            }

            salvarERepetir() {
                this.showToast('Produto salvo! Preparando para novo cadastro...', 'success');
                // Em produção, implementar submit do formulário e reset
            }

            salvarEContinuar() {
                this.showToast('Produto salvo com sucesso!', 'success');
                // Em produção, implementar submit do formulário
            }

            limparFormulario() {
                if (confirm('Tem certeza que deseja limpar o formulário? Todos os dados não salvos serão perdidos.')) {
                    document.getElementById('formCadastroProduto').reset();
                    $('.select2').val(null).trigger('change');
                    this.removerImagem();
                    this.showToast('Formulário limpo!', 'info');
                }
            }

            cancelarCadastro() {
                if (confirm('Cancelar cadastro? Os dados não salvos serão perdidos.')) {
                    this.openTab('lista');
                }
            }

            // Funções da aba de movimentação
            carregarInfoProduto() {
                const select = document.querySelector('[name="produto_id"]');
                const selectedOption = select.options[select.selectedIndex];
                
                if (selectedOption.value) {
                    document.getElementById('estoque-atual').textContent = 
                        selectedOption.dataset.estoque + ' ' + selectedOption.dataset.tipo;
                    this.atualizarInterfaceEstoque();
                }
            }

            atualizarInterfaceEstoque() {
                const select = document.querySelector('[name="produto_id"]');
                const operacao = document.querySelector('[name="operacao"]').value;
                const quantidade = document.querySelector('[name="quantidade"]').value;
                const selectedOption = select.options[select.selectedIndex];
                
                if (!selectedOption.value || !quantidade) {
                    document.getElementById('previsao-estoque').style.display = 'none';
                    return;
                }
                
                const estoqueAtual = parseFloat(selectedOption.dataset.estoque);
                const qtd = parseFloat(quantidade.replace(/\./g, '').replace(',', '.'));
                
                if (isNaN(qtd)) {
                    document.getElementById('previsao-estoque').style.display = 'none';
                    return;
                }
                
                let novoEstoque;
                if (operacao === 'entrada') {
                    novoEstoque = estoqueAtual + qtd;
                    document.getElementById('movimentacao').textContent = '+ ' + qtd;
                    document.getElementById('movimentacao').className = 'fw-bold fs-5 text-success';
                } else {
                    novoEstoque = estoqueAtual - qtd;
                    document.getElementById('movimentacao').textContent = '- ' + qtd;
                    document.getElementById('movimentacao').className = 'fw-bold fs-5 text-danger';
                }
                
                document.getElementById('novo-estoque').textContent = novoEstoque.toFixed(2);
                
                // Verificar status
                const minimo = parseFloat(selectedOption.dataset.minimo);
                const maximo = parseFloat(selectedOption.dataset.maximo);
                
                let status = 'Normal';
                let statusClass = 'text-success';
                
                if (novoEstoque <= 0) {
                    status = 'Sem Estoque';
                    statusClass = 'text-danger';
                } else if (minimo > 0 && novoEstoque <= minimo) {
                    status = 'Crítico';
                    statusClass = 'text-warning';
                } else if (maximo > 0 && novoEstoque > maximo) {
                    status = 'Excesso';
                    statusClass = 'text-info';
                }
                
                document.getElementById('status-estoque').textContent = status;
                document.getElementById('status-estoque').className = 'fw-bold fs-5 ' + statusClass;
                
                document.getElementById('previsao-estoque').style.display = 'block';
            }

            customMotivo(select) {
                const customInput = document.getElementById('customMotivo');
                if (select.value === 'custom') {
                    customInput.style.display = 'block';
                    customInput.required = true;
                } else {
                    customInput.style.display = 'none';
                    customInput.required = false;
                    document.querySelector('[name="motivo"]').value = select.value;
                }
            }

            movimentacaoRapida(operacao, quantidade) {
                const produtoSelect = document.querySelector('[name="produto_id"]');
                if (!produtoSelect.value) {
                    this.showToast('Selecione um produto primeiro', 'warning');
                    return;
                }

                document.querySelector('[name="operacao"]').value = operacao;
                document.querySelector('[name="quantidade"]').value = quantidade;
                document.querySelector('[name="motivo"]').value = 'Movimentação Rápida';
                
                this.atualizarInterfaceEstoque();
                setTimeout(() => {
                    document.getElementById('formMovimentacaoEstoque').submit();
                }, 500);
            }

            validarMovimentacao() {
                const produto = document.querySelector('[name="produto_id"]').value;
                const quantidade = document.querySelector('[name="quantidade"]').value;
                
                if (!produto) {
                    this.showToast('Selecione um produto', 'error');
                    return false;
                }
                
                if (!quantidade || parseFloat(quantidade.replace(/\./g, '').replace(',', '.')) <= 0) {
                    this.showToast('Informe uma quantidade válida', 'error');
                    return false;
                }
                
                return true;
            }

            // Funções da aba de configurações
            carregarConfig(tipo) {
                // Esconder todos os conteúdos
                document.querySelectorAll('#configContent > div').forEach(div => {
                    div.style.display = 'none';
                });
                
                // Mostrar o conteúdo selecionado
                const tipoCapitalizado = tipo.charAt(0).toUpperCase() + tipo.slice(1);
                document.getElementById('config' + tipoCapitalizado).style.display = 'block';
                
                // Atualizar menu ativo
                document.querySelectorAll('#configContent .list-group-item').forEach(item => {
                    item.classList.remove('active');
                });
                event.target.classList.add('active');
            }

            novoFornecedorModal() {
                const modal = new bootstrap.Modal(document.getElementById('modalFornecedor'));
                modal.show();
            }

            async salvarFornecedor() {
                const form = document.getElementById('formFornecedor');
                const formData = new FormData(form);
                
                try {
                    const response = await fetch('save_fornecedor.php', {
                        method: 'POST',
                        body: formData
                    });
                    
                    const result = await response.json();
                    if (result.success) {
                        this.showToast('Fornecedor salvo com sucesso!', 'success');
                        bootstrap.Modal.getInstance(document.getElementById('modalFornecedor')).hide();
                        // Recarregar lista de fornecedores
                        location.reload();
                    }
                } catch (error) {
                    this.showToast('Erro ao salvar fornecedor', 'error');
                }
            }

            criarBackup() {
                this.showToast('Criando backup...', 'info');
                // Em produção, implementar criação de backup via AJAX
            }

            restaurarBackup() {
                if (confirm('Tem certeza que deseja restaurar os dados? Esta ação não pode ser desfeita.')) {
                    this.showToast('Restaurando backup...', 'info');
                    // Em produção, implementar restauração de backup
                }
            }

            restaurarPadroes() {
                if (confirm('Restaurar configurações padrão?')) {
                    this.showToast('Configurações restauradas para os valores padrão', 'success');
                    // Em produção, implementar restauração de padrões
                }
            }

            // Funções gerais
            showToast(message, type = 'info') {
                const toast = document.createElement('div');
                toast.className = `alert alert-custom alert-${type} alert-dismissible fade show`;
                toast.innerHTML = `
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                `;
                
                const container = document.getElementById('toastContainer');
                container.appendChild(toast);
                
                setTimeout(() => {
                    toast.remove();
                }, 5000);
            }

            showLoading() {
                document.getElementById('loadingOverlay').style.display = 'flex';
            }

            hideLoading() {
                document.getElementById('loadingOverlay').style.display = 'none';
            }

            // Funções para edição inline
            activateInlineEdit(element) {
                const value = element.textContent.trim();
                const field = element.dataset.field;
                const id = element.dataset.id;
                
                // Salvar valor original
                element.dataset.originalValue = value;
                
                const input = document.createElement('input');
                input.type = 'text';
                input.className = 'form-control form-control-sm';
                input.value = value.replace('MZN ', '').trim();
                
                element.innerHTML = '';
                element.appendChild(input);
                input.focus();
                
                const save = () => {
                    const newValue = input.value.trim();
                    if (newValue !== value.replace('MZN ', '').trim()) {
                        this.saveInlineEdit(id, field, newValue, element, value);
                    } else {
                        this.restoreOriginalValue(element, value, field);
                    }
                };
                
                input.addEventListener('blur', save);
                input.addEventListener('keypress', (e) => {
                    if (e.key === 'Enter') save();
                    if (e.key === 'Escape') this.restoreOriginalValue(element, value, field);
                });
            }

            restoreOriginalValue(element, value, field) {
                if (field === 'preco_venda' || field === 'preco_compra') {
                    element.textContent = 'MZN ' + value;
                } else {
                    element.textContent = value;
                }
            }

            async saveInlineEdit(id, field, value, element, originalValue) {
                try {
                    // Formatar valor se for preço
                    let formattedValue = value;
                    if (field === 'preco_venda' || field === 'preco_compra') {
                        formattedValue = value.replace('.', '').replace(',', '.');
                    }
                    
                    const response = await fetch('produtos.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                        body: `edicao_rapida=true&produto_id=${id}&campo=${field}&valor=${encodeURIComponent(formattedValue)}`
                    });
                    
                    const data = await response.json();
                    if (data.success) {
                        // Atualizar visualização
                        if (field === 'preco_venda' || field === 'preco_compra') {
                            element.textContent = 'MZN ' + parseFloat(value).toFixed(2).replace('.', ',');
                        } else {
                            element.textContent = value;
                        }
                        this.showToast('Alteração salva!', 'success');
                    } else {
                        this.restoreOriginalValue(element, originalValue, field);
                        this.showToast(data.message, 'error');
                    }
                } catch (error) {
                    this.restoreOriginalValue(element, originalValue, field);
                    this.showToast('Erro ao salvar', 'error');
                }
            }

            quickEdit(id) {
                this.showToast('Abrindo editor rápido...', 'info');
                // Em produção, implementar modal de edição rápida
            }

            showDetails(id) {
                this.showToast(`Mostrando detalhes do produto ${id}...`, 'info');
                // Em produção, implementar modal de detalhes
            }

            manageStock(id) {
                this.openTab('estoque');
                document.querySelector('[name="produto_id"]').value = id;
                $('.select2').val(id).trigger('change');
                this.carregarInfoProduto();
                document.querySelector('[name="quantidade"]').focus();
            }

            generateQR(id) {
                this.showToast(`Gerando QR Code para produto ${id}...`, 'info');
                // Em produção, implementar geração de QR Code
            }

            printLabel(id) {
                window.open(`print_label.php?id=${id}`, '_blank');
            }

            async deleteProduct(id) {
                const result = await Swal.fire({
                    title: 'Excluir Produto',
                    text: 'Esta ação não pode ser desfeita!',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#ef4444',
                    cancelButtonColor: '#6b7280',
                    confirmButtonText: 'Sim, excluir!'
                });
                
                if (result.isConfirmed) {
                    try {
                        const response = await fetch(`delete_product.php?id=${id}`);
                        const data = await response.json();
                        
                        if (data.success) {
                            this.showToast('Produto excluído!', 'success');
                            location.reload();
                        }
                    } catch (error) {
                        this.showToast('Erro ao excluir', 'error');
                    }
                }
            }

            importarCSV() {
                this.showToast('Abrindo importador de CSV...', 'info');
                // Em produção, implementar importação de CSV
            }

            exportarDados() {
                window.open('export_products.php', '_blank');
            }

            gerarRelatorio(tipo) {
                window.open(`relatorio_${tipo}.php`, '_blank');
            }

            imprimirEtiquetas() {
                window.open('print_labels.php', '_blank');
            }

            globalSearch(query) {
                if (query.length < 2) {
                    document.querySelector('.search-results').style.display = 'none';
                    return;
                }
                
                // Filtrar produtos localmente
                const results = [];
                const searchLower = query.toLowerCase();
                
                <?php foreach ($produtos as $produto): ?>
                    if ('<?= strtolower($produto['nome']) ?>'.includes(searchLower) || 
                        '<?= strtolower($produto['categoria_nome']) ?>'.includes(searchLower) ||
                        '<?= $produto['codigo_barras'] ?>'.includes(searchLower)) {
                        results.push({
                            id: <?= $produto['id'] ?>,
                            nome: '<?= $produto['nome'] ?>',
                            categoria: '<?= $produto['categoria_nome'] ?>',
                            estoque: <?= $produto['quantidade_estoque'] ?>,
                            preco: 'MZN <?= number_format($produto['preco_venda'], 2, ',', '.') ?>'
                        });
                    }
                <?php endforeach; ?>
                
                const container = document.querySelector('.search-results');
                if (results.length > 0) {
                    container.innerHTML = results.map(product => `
                        <div class="search-result-item p-3 border-bottom" onclick="produtoManager.selectSearchResult(${product.id})">
                            <div class="fw-bold">${product.nome}</div>
                            <small class="text-muted">${product.categoria} • Estoque: ${product.estoque} • ${product.preco}</small>
                        </div>
                    `).join('');
                    container.style.display = 'block';
                } else {
                    container.style.display = 'none';
                }
            }

            selectSearchResult(id) {
                this.openTab('lista');
                // Destacar produto na lista
                const row = document.querySelector(`tr[data-id="${id}"]`);
                if (row) {
                    row.classList.add('table-primary');
                    row.scrollIntoView({behavior: 'smooth'});
                    setTimeout(() => row.classList.remove('table-primary'), 3000);
                }
                
                document.querySelector('.search-results').style.display = 'none';
                document.getElementById('globalSearch').value = '';
            }

            saveChanges() {
                this.showToast('Alterações salvas!', 'success');
            }

            cancelEdit() {
                // Implementar cancelamento de edição
            }
        }

        // Inicializar
        const produtoManager = new ProdutoManager();

        // Inicializar quando o DOM estiver pronto
        document.addEventListener('DOMContentLoaded', () => {
            // Verificar se há parâmetros na URL
            const urlParams = new URLSearchParams(window.location.search);
            const tab = urlParams.get('tab');
            if (tab) produtoManager.openTab(tab);
            
            // Inicializar contador de caracteres
            const descricaoTextarea = document.querySelector('[name="descricao"]');
            if (descricaoTextarea) {
                const contador = document.getElementById('contadorDescricao');
                contador.textContent = descricaoTextarea.value.length;
            }
        });
    </script>
</body>
</html>