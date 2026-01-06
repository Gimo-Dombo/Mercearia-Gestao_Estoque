<?php
session_start();
include 'db.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Configuração de timezone
date_default_timezone_set('Africa/Maputo');

$cliente_id = $_GET['id'] ?? null;
$sucesso = false;
$erro = '';

if (!$cliente_id) {
    header("Location: clientes.php");
    exit();
}

// Buscar dados do cliente
$query = "SELECT * FROM clientes WHERE id = ? AND ativo = TRUE";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $cliente_id);
$stmt->execute();
$result = $stmt->get_result();
$cliente = $result->fetch_assoc();

if (!$cliente) {
    $_SESSION['erro'] = "Cliente não encontrado.";
    header("Location: clientes.php");
    exit();
}

// Processar formulário de edição
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $mysqli->begin_transaction();

        // Coletar dados do formulário
        $nome = trim($_POST['nome']);
        $tipo = $_POST['tipo'] ?? 'fisica';
        $cpf_cnpj = trim($_POST['cpf_cnpj'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $telefone = trim($_POST['telefone'] ?? '');
        $celular = trim($_POST['celular'] ?? '');
        
        // Endereço
        $cep = trim($_POST['cep'] ?? '');
        $logradouro = trim($_POST['logradouro'] ?? '');
        $numero = trim($_POST['numero'] ?? '');
        $complemento = trim($_POST['complemento'] ?? '');
        $bairro = trim($_POST['bairro'] ?? '');
        $cidade = trim($_POST['cidade'] ?? '');
        $provincia = trim($_POST['provincia'] ?? '');
        
        // Dados adicionais
        $data_nascimento = $_POST['data_nascimento'] ?: NULL;
        $sexo = $_POST['sexo'] ?? '';
        $estado_civil = $_POST['estado_civil'] ?? '';
        $profissao = trim($_POST['profissao'] ?? '');
        $renda_mensal = floatval(str_replace(['.', ','], ['', '.'], $_POST['renda_mensal'] ?? '0'));
        
        // Observações e preferências
        $observacoes = trim($_POST['observacoes'] ?? '');
        $receber_email = isset($_POST['receber_email']) ? 1 : 0;
        $receber_sms = isset($_POST['receber_sms']) ? 1 : 0;
        $receber_whatsapp = isset($_POST['receber_whatsapp']) ? 1 : 0;
        $status = isset($_POST['status']) ? 1 : 0;

        // Validações
        if (empty($nome)) {
            throw new Exception("O nome do cliente é obrigatório.");
        }

        if ($tipo === 'fisica' && !empty($cpf_cnpj) && !validarCPF($cpf_cnpj)) {
            throw new Exception("CPF inválido.");
        }

        if ($tipo === 'juridica' && !empty($cpf_cnpj) && !validarCNPJ($cpf_cnpj)) {
            throw new Exception("CNPJ inválido.");
        }

        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("E-mail inválido.");
        }

        // Verificar se CPF/CNPJ já existe (excluindo o próprio cliente)
        if (!empty($cpf_cnpj)) {
            $query = "SELECT id FROM clientes WHERE cpf_cnpj = ? AND id != ? AND ativo = TRUE";
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param("si", $cpf_cnpj, $cliente_id);
            $stmt->execute();
            
            if ($stmt->get_result()->num_rows > 0) {
                throw new Exception("Já existe outro cliente cadastrado com este CPF/CNPJ.");
            }
        }

        // Verificar se e-mail já existe (excluindo o próprio cliente)
        if (!empty($email)) {
            $query = "SELECT id FROM clientes WHERE email = ? AND id != ? AND ativo = TRUE";
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param("si", $email, $cliente_id);
            $stmt->execute();
            
            if ($stmt->get_result()->num_rows > 0) {
                throw new Exception("Já existe outro cliente cadastrado com este e-mail.");
            }
        }

        // Atualizar cliente
        $query = "UPDATE clientes SET
                    nome = ?, tipo = ?, cpf_cnpj = ?, email = ?, telefone = ?, celular = ?,
                    cep = ?, logradouro = ?, numero = ?, complemento = ?, bairro = ?, cidade = ?, provincia = ?,
                    data_nascimento = ?, sexo = ?, estado_civil = ?, profissao = ?, renda_mensal = ?,
                    observacoes = ?, receber_email = ?, receber_sms = ?, receber_whatsapp = ?,
                    status = ?, updated_by = ?, data_atualizacao = NOW()
                WHERE id = ?";
        
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param(
            "sssssssssssssssssdssiiisii",
            $nome, $tipo, $cpf_cnpj, $email, $telefone, $celular,
            $cep, $logradouro, $numero, $complemento, $bairro, $cidade, $provincia,
            $data_nascimento, $sexo, $estado_civil, $profissao, $renda_mensal,
            $observacoes, $receber_email, $receber_sms, $receber_whatsapp,
            $status, $_SESSION['usuario_id'], $cliente_id
        );

        if (!$stmt->execute()) {
            throw new Exception("Erro ao atualizar cliente: " . $stmt->error);
        }

        $mysqli->commit();
        $sucesso = true;
        
        // Atualizar dados do cliente na variável
        $cliente = array_merge($cliente, [
            'nome' => $nome, 'tipo' => $tipo, 'cpf_cnpj' => $cpf_cnpj, 'email' => $email,
            'telefone' => $telefone, 'celular' => $celular, 'cep' => $cep, 'logradouro' => $logradouro,
            'numero' => $numero, 'complemento' => $complemento, 'bairro' => $bairro, 'cidade' => $cidade,
            'provincia' => $provincia, 'data_nascimento' => $data_nascimento, 'sexo' => $sexo,
            'estado_civil' => $estado_civil, 'profissao' => $profissao, 'renda_mensal' => $renda_mensal,
            'observacoes' => $observacoes, 'receber_email' => $receber_email, 'receber_sms' => $receber_sms,
            'receber_whatsapp' => $receber_whatsapp, 'status' => $status
        ]);

        $_SESSION['sucesso'] = "Cliente atualizado com sucesso!";

    } catch (Exception $e) {
        $mysqli->rollback();
        $erro = $e->getMessage();
    }
}

// Funções de validação (as mesmas do cadastrar_cliente.php)
function validarCPF($cpf) {
    $cpf = preg_replace('/[^0-9]/', '', $cpf);
    
    if (strlen($cpf) != 11) {
        return false;
    }
    
    if (preg_match('/(\d)\1{10}/', $cpf)) {
        return false;
    }
    
    for ($t = 9; $t < 11; $t++) {
        for ($d = 0, $c = 0; $c < $t; $c++) {
            $d += $cpf[$c] * (($t + 1) - $c);
        }
        $d = ((10 * $d) % 11) % 10;
        if ($cpf[$c] != $d) {
            return false;
        }
    }
    
    return true;
}

function validarCNPJ($cnpj) {
    $cnpj = preg_replace('/[^0-9]/', '', $cnpj);
    
    if (strlen($cnpj) != 14) {
        return false;
    }
    
    if (preg_match('/(\d)\1{13}/', $cnpj)) {
        return false;
    }
    
    for ($i = 0, $j = 5, $soma = 0; $i < 12; $i++) {
        $soma += $cnpj[$i] * $j;
        $j = ($j == 2) ? 9 : $j - 1;
    }
    $resto = $soma % 11;
    $digito1 = $resto < 2 ? 0 : 11 - $resto;
    
    for ($i = 0, $j = 6, $soma = 0; $i < 13; $i++) {
        $soma += $cnpj[$i] * $j;
        $j = ($j == 2) ? 9 : $j - 1;
    }
    $resto = $soma % 11;
    $digito2 = $resto < 2 ? 0 : 11 - $resto;
    
    return ($cnpj[12] == $digito1 && $cnpj[13] == $digito2);
}

// Províncias de Moçambique
$provincias = [
    'MPT' => 'Maputo-Cidade', 'MP' => 'Maputo Provincia', 'GZ' => 'Gaza', 'IB' => 'Inhambane',
    'MN' => 'Manica', 'SF' => 'Sofala', 'TT' => 'Tete', 'ZBZ' => 'Zambezia',
    'NPL' => 'Nampula', 'NS' => 'Niassa', 'CD' => 'Cabo Delgado'
];
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Cliente - Sistema de Caixa</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/cadastrar_cliente.css">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="page-header">
            <div class="header-content">
                <h1><i class="fas fa-user-edit"></i> Editar Cliente</h1>
                <p class="page-subtitle">Atualize as informações do cliente <?= htmlspecialchars($cliente['nome']) ?></p>
            </div>
            <div class="header-actions">
                <a href="clientes.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Voltar aos Clientes
                </a>
                <a href="historico_cliente.php?id=<?= $cliente_id ?>" class="btn btn-outline">
                    <i class="fas fa-history"></i> Histórico
                </a>
                <a href="analise_cliente.php?id=<?= $cliente_id ?>" class="btn btn-outline">
                    <i class="fas fa-chart-line"></i> Análise
                </a>
                <button type="submit" form="formCliente" class="btn btn-primary">
                    <i class="fas fa-save"></i> Atualizar Cliente
                </button>
            </div>
        </div>

        <!-- Alertas -->
        <?php if ($erro): ?>
            <div class="alert alert-danger">
                <div class="alert-icon">
                    <i class="fas fa-exclamation-circle"></i>
                </div>
                <div class="alert-content">
                    <h4>Erro na Atualização</h4>
                    <p><?= htmlspecialchars($erro) ?></p>
                </div>
                <button class="alert-close" onclick="this.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        <?php endif; ?>

        <?php if ($sucesso): ?>
            <div class="alert alert-success">
                <div class="alert-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="alert-content">
                    <h4>Sucesso!</h4>
                    <p>Cliente atualizado com sucesso.</p>
                </div>
                <button class="alert-close" onclick="this.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        <?php endif; ?>

        <div class="content-grid">
            <!-- Formulário Principal -->
            <div class="form-section">
                <form id="formCliente" method="POST" class="client-form">
                    <div class="form-grid">
                        <!-- Informações Básicas -->
                        <div class="form-card">
                            <div class="card-header">
                                <h3><i class="fas fa-id-card"></i> Informações Básicas</h3>
                            </div>
                            <div class="card-body">
                                <div class="form-row">
                                    <div class="form-group full-width">
                                        <label for="nome">Nome Completo *</label>
                                        <input type="text" id="nome" name="nome" class="form-control" 
                                               value="<?= htmlspecialchars($cliente['nome']) ?>" 
                                               required maxlength="255" placeholder="Digite o nome completo do cliente">
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="tipo">Tipo de Pessoa</label>
                                        <select id="tipo" name="tipo" class="form-control" onchange="toggleTipoPessoa()">
                                            <option value="fisica" <?= $cliente['tipo'] == 'fisica' ? 'selected' : '' ?>>Pessoa Física</option>
                                            <option value="juridica" <?= $cliente['tipo'] == 'juridica' ? 'selected' : '' ?>>Pessoa Jurídica</option>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label for="cpf_cnpj" id="label-cpf-cnpj"><?= $cliente['tipo'] == 'juridica' ? 'CNPJ' : 'CPF' ?></label>
                                        <input type="text" id="cpf_cnpj" name="cpf_cnpj" 
                                               class="form-control cpf-cnpj" 
                                               value="<?= htmlspecialchars($cliente['cpf_cnpj'] ?? '') ?>"
                                               placeholder="<?= $cliente['tipo'] == 'juridica' ? '00.000.000/0000-00' : '000.000.000-00' ?>">
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="data_nascimento">Data de Nascimento</label>
                                        <input type="date" id="data_nascimento" name="data_nascimento" 
                                               class="form-control" 
                                               value="<?= htmlspecialchars($cliente['data_nascimento']) ?>">
                                    </div>

                                    <div class="form-group">
                                        <label for="sexo">Sexo</label>
                                        <select id="sexo" name="sexo" class="form-control">
                                            <option value="">Selecione</option>
                                            <option value="M" <?= $cliente['sexo'] == 'M' ? 'selected' : '' ?>>Masculino</option>
                                            <option value="F" <?= $cliente['sexo'] == 'F' ? 'selected' : '' ?>>Feminino</option>
                                            <option value="O" <?= $cliente['sexo'] == 'O' ? 'selected' : '' ?>>Outro</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="estado_civil">Estado Civil</label>
                                        <select id="estado_civil" name="estado_civil" class="form-control">
                                            <option value="">Selecione</option>
                                            <option value="solteiro" <?= $cliente['estado_civil'] == 'solteiro' ? 'selected' : '' ?>>Solteiro(a)</option>
                                            <option value="casado" <?= $cliente['estado_civil'] == 'casado' ? 'selected' : '' ?>>Casado(a)</option>
                                            <option value="divorciado" <?= $cliente['estado_civil'] == 'divorciado' ? 'selected' : '' ?>>Divorciado(a)</option>
                                            <option value="viuvo" <?= $cliente['estado_civil'] == 'viuvo' ? 'selected' : '' ?>>Viúvo(a)</option>
                                            <option value="uniao_estavel" <?= $cliente['estado_civil'] == 'uniao_estavel' ? 'selected' : '' ?>>União Estável</option>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label for="profissao">Profissão</label>
                                        <input type="text" id="profissao" name="profissao" 
                                               class="form-control" 
                                               value="<?= htmlspecialchars($cliente['profissao'] ?? '') ?>"
                                               placeholder="Profissão do cliente">
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="status">Status do Cliente</label>
                                        <div class="checkbox-label">
                                            <input type="checkbox" id="status" name="status" value="1" <?= $cliente['status'] ? 'checked' : '' ?>>
                                            <span class="checkmark"></span>
                                            <div class="preference-content">
                                                <strong>Cliente Ativo</strong>
                                                <span>Desmarque para desativar o cliente</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Contato -->
                        <div class="form-card">
                            <div class="card-header">
                                <h3><i class="fas fa-address-book"></i> Informações de Contato</h3>
                            </div>
                            <div class="card-body">
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="email">E-mail</label>
                                        <input type="email" id="email" name="email" 
                                               class="form-control" 
                                               value="<?= htmlspecialchars($cliente['email']) ?>"
                                               placeholder="cliente@exemplo.com">
                                    </div>

                                    <div class="form-group">
                                        <label for="telefone">Telefone</label>
                                        <input type="text" id="telefone" name="telefone" 
                                               class="form-control phone" 
                                               value="<?= htmlspecialchars($cliente['telefone']) ?>"
                                               placeholder="(00) 0000-0000">
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="celular">Celular</label>
                                        <input type="text" id="celular" name="celular" 
                                               class="form-control phone" 
                                               value="<?= htmlspecialchars($cliente['celular'] ?? '') ?>"
                                               placeholder="(00) 00000-0000">
                                    </div>

                                    <div class="form-group">
                                        <label for="renda_mensal">Renda Mensal</label>
                                        <div class="input-with-prefix">
                                            <span class="input-prefix">MZN</span>
                                            <input type="text" id="renda_mensal" name="renda_mensal" 
                                                   class="form-control money" 
                                                   value="<?= number_format($cliente['renda_mensal'], 2, ',', '.') ?>">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Endereço -->
                        <div class="form-card">
                            <div class="card-header">
                                <h3><i class="fas fa-map-marker-alt"></i> Endereço</h3>
                            </div>
                            <div class="card-body">
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="cep">CEP</label>
                                        <div class="input-with-action">
                                            <input type="text" id="cep" name="cep" 
                                                   class="form-control cep" 
                                                   value="<?= htmlspecialchars($cliente['cep'] ?? '') ?>"
                                                   placeholder="00000-000">
                                            <button type="button" class="input-action" onclick="buscarCEP()" 
                                                    title="Buscar CEP">
                                                <i class="fas fa-search"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label for="provincia">Província</label>
                                        <select id="provincia" name="provincia" class="form-control">
                                            <option value="">Selecione</option>
                                            <?php foreach ($provincias as $sigla => $nome): ?>
                                                <option value="<?= $sigla ?>" 
                                                    <?= $cliente['provincia'] == $sigla ? 'selected' : '' ?>>
                                                    <?= $nome ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="cidade">Cidade</label>
                                        <input type="text" id="cidade" name="cidade" 
                                               class="form-control" 
                                               value="<?= htmlspecialchars($cliente['cidade'] ?? '') ?>"
                                               placeholder="Cidade">
                                    </div>

                                    <div class="form-group">
                                        <label for="bairro">Bairro</label>
                                        <input type="text" id="bairro" name="bairro" 
                                               class="form-control" 
                                               value="<?= htmlspecialchars($cliente['bairro'] ?? '') ?>"
                                               placeholder="Bairro">
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="logradouro">Logradouro</label>
                                        <input type="text" id="logradouro" name="logradouro" 
                                               class="form-control" 
                                               value="<?= htmlspecialchars($cliente['logradouro'] ?? '') ?>"
                                               placeholder="Rua, Avenida, etc.">
                                    </div>

                                    <div class="form-group">
                                        <label for="numero">Número</label>
                                        <input type="text" id="numero" name="numero" 
                                               class="form-control" 
                                               value="<?= htmlspecialchars($cliente['numero'] ?? '') ?>"
                                               placeholder="Nº">
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group full-width">
                                        <label for="complemento">Complemento</label>
                                        <input type="text" id="complemento" name="complemento" 
                                               class="form-control" 
                                               value="<?= htmlspecialchars($cliente['complemento'] ?? '') ?>"
                                               placeholder="Apartamento, bloco, referência, etc.">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Observações e Preferências -->
                        <div class="form-card">
                            <div class="card-header">
                                <h3><i class="fas fa-comments"></i> Observações e Preferências</h3>
                            </div>
                            <div class="card-body">
                                <div class="form-row">
                                    <div class="form-group full-width">
                                        <label for="observacoes">Observações</label>
                                        <textarea id="observacoes" name="observacoes" class="form-control" 
                                                  rows="4" placeholder="Observações sobre o cliente..."><?= htmlspecialchars($cliente['observacoes'] ?? '') ?></textarea>
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group full-width">
                                        <label class="section-label">Preferências de Comunicação</label>
                                        <div class="preferences-grid">
                                            <label class="checkbox-label">
                                                <input type="checkbox" name="receber_email" value="1" 
                                                       <?= $cliente['receber_email'] ? 'checked' : '' ?>>
                                                <span class="checkmark"></span>
                                                <div class="preference-content">
                                                    <strong>Receber E-mail</strong>
                                                    <span>Promoções e novidades por e-mail</span>
                                                </div>
                                            </label>

                                            <label class="checkbox-label">
                                                <input type="checkbox" name="receber_sms" value="1" 
                                                       <?= $cliente['receber_sms'] ? 'checked' : '' ?>>
                                                <span class="checkmark"></span>
                                                <div class="preference-content">
                                                    <strong>Receber SMS</strong>
                                                    <span>Promoções e alertas por SMS</span>
                                                </div>
                                            </label>

                                            <label class="checkbox-label">
                                                <input type="checkbox" name="receber_whatsapp" value="1" 
                                                       <?= $cliente['receber_whatsapp'] ? 'checked' : '' ?>>
                                                <span class="checkmark"></span>
                                                <div class="preference-content">
                                                    <strong>Receber WhatsApp</strong>
                                                    <span>Promoções e atendimento por WhatsApp</span>
                                                </div>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Sidebar com Informações -->
            <div class="sidebar-section">
                <!-- Informações do Cliente -->
                <div class="preview-card">
                    <div class="preview-header">
                        <h4><i class="fas fa-info-circle"></i> Informações do Cliente</h4>
                    </div>
                    <div class="preview-body">
                        <div class="client-preview">
                            <div class="preview-avatar <?= $cliente['status'] ? 'active' : 'inactive' ?>">
                                <i class="fas fa-user"></i>
                            </div>
                            <div class="preview-info">
                                <h5><?= htmlspecialchars($cliente['nome']) ?></h5>
                                <div class="preview-document">
                                    <?= $cliente['tipo'] == 'juridica' ? 'CNPJ' : 'CPF' ?>: <?= $cliente['cpf_cnpj'] ?: '-' ?>
                                </div>
                                <div class="status-badge <?= $cliente['status'] ? 'active' : 'inactive' ?>">
                                    <?= $cliente['status'] ? 'Ativo' : 'Inativo' ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Estatísticas do Cliente -->
                <div class="stats-card">
                    <div class="stats-header">
                        <h4><i class="fas fa-chart-bar"></i> Estatísticas</h4>
                    </div>
                    <div class="stats-body">
                        <div class="stat-item">
                            <div class="stat-icon primary">
                                <i class="fas fa-shopping-cart"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-value" id="total-compras">-</div>
                                <div class="stat-label">Total de Compras</div>
                            </div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-icon success">
                                <i class="fas fa-money-bill-wave"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-value" id="valor-total">-</div>
                                <div class="stat-label">Valor Gasto</div>
                            </div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-icon warning">
                                <i class="fas fa-calendar-alt"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-value" id="ultima-compra">-</div>
                                <div class="stat-label">Última Compra</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Histórico Rápido -->
                <div class="tips-card">
                    <div class="tips-header">
                        <h4><i class="fas fa-clock"></i> Atividade Recente</h4>
                    </div>
                    <div class="tips-body">
                        <div class="tip-item">
                            <i class="fas fa-user-plus"></i>
                            <span>Cadastrado em: <?= date('d/m/Y', strtotime($cliente['data_cadastro'])) ?></span>
                        </div>
                        <?php if ($cliente['data_atualizacao']): ?>
                        <div class="tip-item">
                            <i class="fas fa-edit"></i>
                            <span>Última atualização: <?= date('d/m/Y', strtotime($cliente['data_atualizacao'])) ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="js/cadastrar_cliente.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            atualizarPreview();
            carregarEstatisticasCliente();
        });

        function toggleTipoPessoa() {
            const tipo = document.getElementById('tipo').value;
            const label = document.getElementById('label-cpf-cnpj');
            const input = document.getElementById('cpf_cnpj');

            if (tipo === 'juridica') {
                label.textContent = 'CNPJ';
                input.placeholder = '00.000.000/0000-00';
            } else {
                label.textContent = 'CPF';
                input.placeholder = '000.000.000-00';
            }
        }

        async function carregarEstatisticasCliente() {
            try {
                // Em produção, faria uma requisição AJAX para buscar os dados reais
                const clienteId = <?= $cliente_id ?>;
                
                // Dados mockados para exemplo
                document.getElementById('total-compras').textContent = '15';
                document.getElementById('valor-total').textContent = 'MZN 8.450,00';
                document.getElementById('ultima-compra').textContent = '15/12/2024';
            } catch (error) {
                console.error('Erro ao carregar estatísticas:', error);
            }
        }

        // Inicializar tipo de pessoa
        toggleTipoPessoa();
    </script>

    <style>
        .preview-avatar.active {
            background: var(--success-color);
        }

        .preview-avatar.inactive {
            background: var(--danger-color);
        }

        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-top: 0.5rem;
        }

        .status-badge.active {
            background: var(--success-color);
            color: white;
        }

        .status-badge.inactive {
            background: var(--danger-color);
            color: white;
        }

        .stat-icon.warning {
            background: var(--warning-color);
        }
    </style>
</body>
</html>