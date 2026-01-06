<?php
session_start();
require 'db.php';
//require 'auth.php';

// Verificar se o usuário é cliente
/*
if ($_SESSION['nivel_acesso'] !== 'cliente') {
    header("Location: acesso_negado.php");
    exit();
}
    
// Obter dados do usuário
$usuario_id = $_SESSION['usuario_id'];
$usuario = $mysqli->query("SELECT * FROM usuarios WHERE id = $usuario_id")->fetch_assoc();
*/

// Limpar carrinho corrompido
require 'carrinho_helper.php';
$carrinho = limparCarrinhoCorrompido();

// Verificar se o carrinho está vazio
if (empty($carrinho)) {
    header("Location: carrinho.php");
    exit();
}

// Processar checkout
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $metodo_pagamento = $mysqli->real_escape_string($_POST['metodo_pagamento']);
    $endereco_entrega = $mysqli->real_escape_string($_POST['endereco_entrega']);
    $observacoes = $mysqli->real_escape_string($_POST['observacoes'] ?? '');
    $troco_para = isset($_POST['troco_para']) ? floatval($_POST['troco_para']) : 0;
    
    // Calcular totais
    $subtotal = calcularTotalCarrinho($carrinho);
    $iva = $subtotal * 0.17; // 17% de IVA
    $total = $subtotal + $iva;
    
    // Validar método de pagamento
    $metodos_validos = ['multicaixa', 'dinheiro', 'transferencia', 'credito', 'debito'];
    if (!in_array($metodo_pagamento, $metodos_validos)) {
        $erro = "Método de pagamento inválido.";
    } elseif ($metodo_pagamento === 'dinheiro' && $troco_para < $total) {
        $erro = "O valor para troco deve ser maior ou igual ao total da compra.";
    } else {
        // Iniciar transação
        $mysqli->begin_transaction();
        
        try {
            // Criar venda
            $query_venda = "INSERT INTO vendas (total, desconto, metodo_pagamento, status, usuario_id, cliente_id, observacoes, endereco_entrega) 
                           VALUES (?, 0, ?, 'pendente', ?, ?, ?, ?)";
            $stmt = $mysqli->prepare($query_venda);
            $stmt->bind_param("dsiiss", $total, $metodo_pagamento, $usuario_id, $usuario_id, $observacoes, $endereco_entrega);
            $stmt->execute();
            $venda_id = $stmt->insert_id;
            
            // Inserir itens da venda e atualizar estoque
            foreach ($carrinho as $produto_id => $item) {
                $quantidade = intval($item['quantidade']);
                $preco_unitario = floatval($item['preco']);
                $subtotal_item = $preco_unitario * $quantidade;
                
                // Inserir item da venda
                $query_item = "INSERT INTO itens_venda (venda_id, produto_id, quantidade, preco_unitario, subtotal) 
                              VALUES (?, ?, ?, ?, ?)";
                $stmt_item = $mysqli->prepare($query_item);
                $stmt_item->bind_param("iiidd", $venda_id, $produto_id, $quantidade, $preco_unitario, $subtotal_item);
                $stmt_item->execute();
                
                // Atualizar estoque
                $query_estoque = "UPDATE produtos SET quantidade_estoque = quantidade_estoque - ?, vendas_count = vendas_count + ? WHERE id = ?";
                $stmt_estoque = $mysqli->prepare($query_estoque);
                $stmt_estoque->bind_param("iii", $quantidade, $quantidade, $produto_id);
                $stmt_estoque->execute();
                
                // Verificar se o estoque ficou negativo
                $produto_atual = $mysqli->query("SELECT quantidade_estoque FROM produtos WHERE id = $produto_id")->fetch_assoc();
                if ($produto_atual['quantidade_estoque'] < 0) {
                    throw new Exception("Estoque insuficiente para o produto: " . $item['nome']);
                }
            }
            
            // Se for pagamento em dinheiro com troco
            if ($metodo_pagamento === 'dinheiro' && $troco_para > 0) {
                $troco = $troco_para - $total;
                $query_troco = "UPDATE vendas SET troco_para = ?, troco = ? WHERE id = ?";
                $stmt_troco = $mysqli->prepare($query_troco);
                $stmt_troco->bind_param("ddi", $troco_para, $troco, $venda_id);
                $stmt_troco->execute();
            }
            
            // Confirmar transação
            $mysqli->commit();
            
            // Limpar carrinho
            $_SESSION['carrinho'] = [];
            
            // Registrar no log
            $mysqli->query("INSERT INTO logs_sistema (acao, usuario, detalhes) 
                           VALUES ('Finalizou compra', '{$usuario['nome']}', 'Venda #$venda_id - Total: $total MZN')");
            
            // Redirecionar para confirmação
            header("Location: confirmacao_compra.php?id=$venda_id");
            exit();
            
        } catch (Exception $e) {
            // Rollback em caso de erro
            $mysqli->rollback();
            $erro = "Erro ao processar pedido: " . $e->getMessage();
        }
    }
}

// Calcular totais
$subtotal = calcularTotalCarrinho($carrinho);
$iva = $subtotal * 0.17;
$total = $subtotal + $iva;
$quantidade_total = calcularQuantidadeTotalCarrinho($carrinho);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finalizar Compra - Sistema Mercearia</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/checkout.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header_cliente.php'; ?>

    <div class="container">
        <div class="checkout-page">
            <div class="page-header">
                <h1><i class="fas fa-credit-card"></i> Finalizar Compra</h1>
                <p>Complete seu pedido com segurança</p>
            </div>

            <?php if (isset($erro)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?= $erro ?>
            </div>
            <?php endif; ?>

            <form method="POST" class="checkout-form">
                <div class="checkout-layout">
                    <!-- Coluna Esquerda - Informações -->
                    <div class="checkout-info">
                        <!-- Informações de Entrega -->
                        <section class="checkout-section">
                            <div class="section-header">
                                <h2><i class="fas fa-truck"></i> Informações de Entrega</h2>
                            </div>
                            <div class="section-content">
                                <div class="form-group">
                                    <label for="nome_completo">Nome Completo *</label>
                                    <input type="text" id="nome_completo" name="nome_completo" 
                                           value="<?= htmlspecialchars($usuario['nome']) ?>" required readonly>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="email">Email *</label>
                                        <input type="email" id="email" name="email" 
                                               value="<?= htmlspecialchars($usuario['email']) ?>" required readonly>
                                    </div>
                                    <div class="form-group">
                                        <label for="telefone">Telefone *</label>
                                        <input type="tel" id="telefone" name="telefone" 
                                               value="<?= htmlspecialchars($usuario['telefone'] ?? '') ?>" 
                                               placeholder="+258 84 123 4567" required>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="endereco_entrega">Endereço de Entrega *</label>
                                    <textarea id="endereco_entrega" name="endereco_entrega" 
                                              rows="3" placeholder="Digite seu endereço completo..." 
                                              required><?= htmlspecialchars($usuario['endereco'] ?? '') ?></textarea>
                                </div>
                                
                                <div class="form-group">
                                    <label for="observacoes">Observações da Entrega</label>
                                    <textarea id="observacoes" name="observacoes" 
                                              rows="2" placeholder="Instruções especiais para entrega..."></textarea>
                                </div>
                            </div>
                        </section>

                        <!-- Método de Pagamento -->
                        <section class="checkout-section">
                            <div class="section-header">
                                <h2><i class="fas fa-credit-card"></i> Método de Pagamento</h2>
                            </div>
                            <div class="section-content">
                                <div class="payment-methods">
                                    <div class="payment-option">
                                        <input type="radio" id="multicaixa" name="metodo_pagamento" value="multicaixa" checked>
                                        <label for="multicaixo">
                                            <div class="payment-icon">
                                                <i class="fas fa-mobile-alt"></i>
                                            </div>
                                            <div class="payment-info">
                                                <h4>Multicaixa Express</h4>
                                                <p>Pagamento rápido e seguro</p>
                                            </div>
                                        </label>
                                    </div>
                                    
                                    <div class="payment-option">
                                        <input type="radio" id="dinheiro" name="metodo_pagamento" value="dinheiro">
                                        <label for="dinheiro">
                                            <div class="payment-icon">
                                                <i class="fas fa-money-bill-wave"></i>
                                            </div>
                                            <div class="payment-info">
                                                <h4>Dinheiro</h4>
                                                <p>Pagamento na entrega</p>
                                            </div>
                                        </label>
                                    </div>
                                    
                                    <div class="payment-option">
                                        <input type="radio" id="transferencia" name="metodo_pagamento" value="transferencia">
                                        <label for="transferencia">
                                            <div class="payment-icon">
                                                <i class="fas fa-university"></i>
                                            </div>
                                            <div class="payment-info">
                                                <h4>Transferência Bancária</h4>
                                                <p>Transferência para nossa conta</p>
                                            </div>
                                        </label>
                                    </div>
                                    
                                    <div class="payment-option">
                                        <input type="radio" id="credito" name="metodo_pagamento" value="credito">
                                        <label for="credito">
                                            <div class="payment-icon">
                                                <i class="fas fa-credit-card"></i>
                                            </div>
                                            <div class="payment-info">
                                                <h4>Cartão de Crédito</h4>
                                                <p>Pagamento seguro online</p>
                                            </div>
                                        </label>
                                    </div>
                                    
                                    <div class="payment-option">
                                        <input type="radio" id="debito" name="metodo_pagamento" value="debito">
                                        <label for="debito">
                                            <div class="payment-icon">
                                                <i class="fas fa-credit-card"></i>
                                            </div>
                                            <div class="payment-info">
                                                <h4>Cartão de Débito</h4>
                                                <p>Pagamento seguro online</p>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                                
                                <!-- Campo para troco (aparece apenas quando selecionar dinheiro) -->
                                <div class="troco-field" id="trocoField" style="display: none;">
                                    <div class="form-group">
                                        <label for="troco_para">Troco para (MZN)</label>
                                        <input type="number" id="troco_para" name="troco_para" 
                                               min="<?= $total ?>" step="0.01" 
                                               placeholder="Digite o valor que irá pagar">
                                        <small class="help-text">Digite o valor total que irá pagar para calcular o troco</small>
                                    </div>
                                    <div class="troco-calculator">
                                        <span id="trocoResult"></span>
                                    </div>
                                </div>
                                
                                <!-- Informações de pagamento por transferência -->
                                <div class="transfer-info" id="transferInfo" style="display: none;">
                                    <div class="alert alert-info">
                                        <h4><i class="fas fa-university"></i> Dados para Transferência</h4>
                                        <p><strong>Banco:</strong> BCI</p>
                                        <p><strong>Conta:</strong> 123456789</p>
                                        <p><strong>NIB:</strong> 0008.1234.12345678901.67</p>
                                        <p><strong>Titular:</strong> Mercearia Modelo Lda</p>
                                        <p><strong>Envie o comprovativo para:</strong> pagamentos@mercearia.co.mz</p>
                                    </div>
                                </div>
                            </div>
                        </section>
                    </div>

                    <!-- Coluna Direita - Resumo -->
                    <div class="checkout-summary">
                        <div class="summary-card">
                            <div class="summary-header">
                                <h3><i class="fas fa-receipt"></i> Resumo do Pedido</h3>
                            </div>
                            
                            <div class="order-items">
                                <h4>Itens do Pedido (<?= $quantidade_total ?>)</h4>
                                <div class="items-list">
                                    <?php foreach ($carrinho as $id => $item): 
                                        $subtotal_item = floatval($item['preco']) * intval($item['quantidade']);
                                    ?>
                                    <div class="order-item">
                                        <div class="item-image">
                                            <img src="<?= $item['imagem'] ?? 'images/produto-sem-imagem.jpg' ?>" 
                                                 alt="<?= htmlspecialchars($item['nome']) ?>"
                                                 onerror="this.src='images/produto-sem-imagem.jpg'">
                                        </div>
                                        <div class="item-details">
                                            <h5><?= htmlspecialchars($item['nome']) ?></h5>
                                            <p class="item-price"><?= number_format($item['preco'], 2, ',', '.') ?> MZN</p>
                                            <p class="item-quantity">Quantidade: <?= $item['quantidade'] ?></p>
                                        </div>
                                        <div class="item-subtotal">
                                            <?= number_format($subtotal_item, 2, ',', '.') ?> MZN
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            
                            <div class="summary-totals">
                                <div class="total-row">
                                    <span>Subtotal:</span>
                                    <span><?= number_format($subtotal, 2, ',', '.') ?> MZN</span>
                                </div>
                                <div class="total-row">
                                    <span>IVA (17%):</span>
                                    <span><?= number_format($iva, 2, ',', '.') ?> MZN</span>
                                </div>
                                <div class="total-row delivery">
                                    <span>Taxa de Entrega:</span>
                                    <span>Grátis</span>
                                </div>
                                <div class="total-row grand-total">
                                    <span>Total:</span>
                                    <span><?= number_format($total, 2, ',', '.') ?> MZN</span>
                                </div>
                            </div>
                            
                            <div class="security-info">
                                <div class="security-item">
                                    <i class="fas fa-shield-alt"></i>
                                    <span>Compra 100% segura</span>
                                </div>
                                <div class="security-item">
                                    <i class="fas fa-lock"></i>
                                    <span>Dados protegidos</span>
                                </div>
                                <div class="security-item">
                                    <i class="fas fa-truck"></i>
                                    <span>Entrega rápida</span>
                                </div>
                            </div>
                            
                            <div class="checkout-actions">
                                <button type="submit" class="btn btn-success btn-lg btn-block">
                                    <i class="fas fa-lock"></i>
                                    Finalizar Pedido
                                </button>
                                <a href="carrinho.php" class="btn btn-outline btn-block">
                                    <i class="fas fa-arrow-left"></i>
                                    Voltar ao Carrinho
                                </a>
                            </div>
                            
                            <div class="payment-security">
                                <p class="security-note">
                                    <i class="fas fa-info-circle"></i>
                                    Seus dados estão protegidos por criptografia SSL
                                </p>
                                <div class="payment-badges">
                                    <img src="images/ssl-secure.png" alt="SSL Secure" class="security-badge">
                                    <img src="images/pci-compliant.png" alt="PCI Compliant" class="security-badge">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script>
        // Mostrar/ocultar campo de troco
        const metodoPagamento = document.querySelectorAll('input[name="metodo_pagamento"]');
        const trocoField = document.getElementById('trocoField');
        const transferInfo = document.getElementById('transferInfo');
        const trocoInput = document.getElementById('troco_para');
        const trocoResult = document.getElementById('trocoResult');
        const total = <?= $total ?>;

        metodoPagamento.forEach(radio => {
            radio.addEventListener('change', function() {
                if (this.value === 'dinheiro') {
                    trocoField.style.display = 'block';
                    transferInfo.style.display = 'none';
                } else if (this.value === 'transferencia') {
                    trocoField.style.display = 'none';
                    transferInfo.style.display = 'block';
                } else {
                    trocoField.style.display = 'none';
                    transferInfo.style.display = 'none';
                }
            });
        });

        // Calcular troco em tempo real
        if (trocoInput) {
            trocoInput.addEventListener('input', function() {
                const valorPago = parseFloat(this.value) || 0;
                if (valorPago >= total) {
                    const troco = valorPago - total;
                    trocoResult.innerHTML = `<strong>Troco:</strong> ${troco.toFixed(2)} MZN`;
                    trocoResult.style.color = '#28a745';
                } else {
                    trocoResult.innerHTML = `<strong style="color: #dc3545;">Valor insuficiente</strong>`;
                    trocoResult.style.color = '#dc3545';
                }
            });
        }

        // Validação do formulário
        document.querySelector('.checkout-form').addEventListener('submit', function(e) {
            const metodoSelecionado = document.querySelector('input[name="metodo_pagamento"]:checked');
            const telefone = document.getElementById('telefone').value;
            const endereco = document.getElementById('endereco_entrega').value;
            
            if (!telefone.trim()) {
                e.preventDefault();
                alert('Por favor, preencha o número de telefone.');
                return;
            }
            
            if (!endereco.trim()) {
                e.preventDefault();
                alert('Por favor, preencha o endereço de entrega.');
                return;
            }
            
            if (metodoSelecionado.value === 'dinheiro') {
                const trocoPara = parseFloat(document.getElementById('troco_para').value) || 0;
                if (trocoPara < total) {
                    e.preventDefault();
                    alert('O valor para troco deve ser maior ou igual ao total da compra.');
                    return;
                }
            }
            
            // Mostrar loading
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processando...';
            submitBtn.disabled = true;
        });

        // Máscara para telefone
        document.getElementById('telefone').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 0) {
                value = '+258 ' + value;
            }
            e.target.value = value;
        });

        // Auto-salvar endereço
        document.getElementById('endereco_entrega').addEventListener('blur', function() {
            const endereco = this.value;
            if (endereco.trim()) {
                // Aqui você pode implementar uma chamada AJAX para salvar o endereço no perfil do usuário
                console.log('Endereço para salvar:', endereco);
            }
        });

        // Prevenir reenvio do formulário
        if (window.history.replaceState) {
            window.history.replaceState(null, null, window.location.href);
        }
    </script>
</body>
</html>