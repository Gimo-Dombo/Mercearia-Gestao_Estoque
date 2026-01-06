<?php
include '../../Conexao-e-Acesso-Seguranca/conexao.php';
//require __DIR__ . '/../../../../acesso.php';

// Verificar permissões específicas para caixa
//$controleAcesso->verificarPermissao(['caixa', 'gerente']);
//verificar_acesso(['funcionario-plus', 'gerente', 'patrao']);

// Obter comandas para fechamento
$comandas_fechamento = $mysqli->query("
    SELECT c.id, c.data_abertura, m.numero as mesa_numero, u.nome as funcionario, c.total
    FROM comandas c
    JOIN mesas m ON c.mesa_id = m.id
    JOIN usuarios u ON c.funcionario_id = u.id
    WHERE c.status = 'aberta'
");

// Obter histórico do dia
$hoje = date('Y-m-d');
$historico = $mysqli->query("
    SELECT p.*, c.id as comanda_id, m.numero as mesa_numero
    FROM pagamentos p
    JOIN comandas c ON p.comanda_id = c.id
    JOIN mesas m ON c.mesa_id = m.id
    WHERE DATE(p.data_pagamento) = '$hoje'
    ORDER BY p.data_pagamento DESC
");

//include 'header.php';
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="../../../CSS/estilo7bbb2.css">
     <link rel="stylesheet" href="../../../CSS/plus.css">
     <link rel="stylesheet" href="../../../CSS/admin5b.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>

<div class="caixa-container">
    <h2>Controle de Caixa</h2>
    
    <div class="grid-caixa">
        <!-- Seção para Fechar Comandas -->
        <section class="card fechar-comandas">
            <h3>Comandas para Fechamento</h3>
            <table class="comandas-table">
                <thead>
                    <tr>
                        <th>Mesa</th>
                        <th>Abertura</th>
                        <th>Atendente</th>
                        <th>Total</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($comanda = $comandas_fechamento->fetch_assoc()): ?>
                    <tr>
                        <td><?= $comanda['mesa_numero'] ?></td>
                        <td><?= date('H:i', strtotime($comanda['data_abertura'])) ?></td>
                        <td><?= $comanda['funcionario'] ?></td>
                        <td>R$ <?= number_format($comanda['total'], 2, ',', '.') ?></td>
                        <td>
                            <button class="btn-fechar" data-comanda-id="<?= $comanda['id'] ?>">Fechar</button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </section>
        
        <!-- Seção de Histórico -->
        <section class="card historico">
            <h3>Histórico do Dia</h3>
            <div class="resumo-dia">
                <div class="resumo-card">
                    <h4>Total em Vendas</h4>
                    <span class="valor">MZN 0,00</span> <!-- Será atualizado via JS -->
                </div>
                <div class="resumo-card">
                    <h4>Total em Dinheiro</h4>
                    <span class="valor">MZN 0,00</span>
                </div>
                <div class="resumo-card">
                    <h4>Total em Cartão</h4>
                    <span class="valor">MZN 0,00</span>
                </div>
            </div>
            
            <table class="historico-table">
                <thead>
                    <tr>
                        <th>Hora</th>
                        <th>Mesa</th>
                        <th>Valor</th>
                        <th>Forma Pagto.</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($pagamento = $historico->fetch_assoc()): ?>
                    <tr>
                        <td><?= date('H:i', strtotime($pagamento['data_pagamento'])) ?></td>
                        <td><?= $pagamento['mesa_numero'] ?></td>
                        <td>R$ <?= number_format($pagamento['valor'], 2, ',', '.') ?></td>
                        <td><?= ucfirst(str_replace('_', ' ', $pagamento['forma_pagamento'])) ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </section>
    </div>
    
    <!-- Modal de Fechamento -->
    <div id="modal-fechamento" class="modal">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <h3>Fechar Comanda</h3>
            <form id="form-fechamento">
                <input type="hidden" id="comanda-id">
                
                <div class="form-group">
                    <label for="forma-pagamento">Forma de Pagamento:</label>
                    <select id="forma-pagamento" required>
                        <option value="">Selecione...</option>
                        <option value="dinheiro">Dinheiro</option>
                        <option value="cartao_credito">Cartão de Crédito</option>
                        <option value="cartao_debito">Cartão de Débito</option>
                        <option value="pix">PIX</option>
                    </select>
                </div>
                
                <div class="form-group" id="troco-group" style="display:none;">
                    <label for="valor-recebido">Valor Recebido:</label>
                    <input type="number" id="valor-recebido" step="0.01" min="0">
                </div>
                
                <div class="total-group">
                    <span>Total: </span>
                    <span id="valor-total">MZN 0,00</span>
                </div>
                
                <div class="troco-group" style="display:none;">
                    <span>Troco: </span>
                    <span id="valor-troco">MZN 0,00</span>
                </div>
                
                <button type="submit" class="btn-confirmar">Confirmar Pagamento</button>
            </form>
        </div>
    </div>
</div>

</body>

</html>