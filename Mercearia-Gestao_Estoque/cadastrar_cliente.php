<?php
session_start();
include 'db.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Configuração de timezone
date_default_timezone_set('Africa/Maputo');

// Processar formulário
$sucesso = false;
$erro = '';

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

        // Verificar se CPF/CNPJ já existe
        if (!empty($cpf_cnpj)) {
            $query = "SELECT id FROM clientes WHERE cpf_cnpj = ? AND ativo = TRUE";
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param("s", $cpf_cnpj);
            $stmt->execute();
            
            if ($stmt->get_result()->num_rows > 0) {
                throw new Exception("Já existe um cliente cadastrado com este CPF/CNPJ.");
            }
        }

        // Verificar se e-mail já existe
        if (!empty($email)) {
            $query = "SELECT id FROM clientes WHERE email = ? AND ativo = TRUE";
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param("s", $email);
            $stmt->execute();
            
            if ($stmt->get_result()->num_rows > 0) {
                throw new Exception("Já existe um cliente cadastrado com este e-mail.");
            }
        }

        // Inserir cliente
        $query = "INSERT INTO clientes (
                    nome, tipo, cpf_cnpj, email, telefone, celular,
                    cep, logradouro, numero, complemento, bairro, cidade, provincia,
                    data_nascimento, sexo, estado_civil, profissao, renda_mensal,
                    observacoes, receber_email, receber_sms, receber_whatsapp,
                    usuario_cadastro, data_cadastro
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param(
            "ssssssssssssssssdssiiis", 
            $nome, $tipo, $cpf_cnpj, $email, $telefone, $celular,
            $cep, $logradouro, $numero, $complemento, $bairro, $cidade, $provincia,
            $data_nascimento, $sexo, $estado_civil, $profissao, $renda_mensal,
            $observacoes, $receber_email, $receber_sms, $receber_whatsapp,
            $_SESSION['usuario_id']
        );

        if (!$stmt->execute()) {
            throw new Exception("Erro ao cadastrar cliente: " . $stmt->error);
        }

        $cliente_id = $stmt->insert_id;

        $mysqli->commit();
        $sucesso = true;
        
        // Redirecionar ou mostrar sucesso
        $_SESSION['sucesso'] = "Cliente cadastrado com sucesso!";
        header("Location: clientes.php");
        exit();

    } catch (Exception $e) {
        $mysqli->rollback();
        $erro = $e->getMessage();
    }
}

// Funções de validação
function validarCPF($cpf) {
    $cpf = preg_replace('/[^0-9]/', '', $cpf);
    
    if (strlen($cpf) != 11) {
        return false;
    }
    
    // Verifica se todos os dígitos são iguais
    if (preg_match('/(\d)\1{10}/', $cpf)) {
        return false;
    }
    
    // Calcula os dígitos verificadores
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
    
    // Verifica se todos os dígitos são iguais
    if (preg_match('/(\d)\1{13}/', $cnpj)) {
        return false;
    }
    
    // Calcula os dígitos verificadores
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

// Provincias de Moçambique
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
    <title>Cadastrar Cliente - Sistema de Caixa</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="css/cadastrar_cliente.css">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="page-header">
            <div class="header-content">
                <h1><i class="fas fa-user-plus"></i> Cadastrar Novo Cliente</h1>
                <p class="page-subtitle">Adicione um novo cliente ao seu sistema</p>
            </div>
            <div class="header-actions">
                <a href="clientes.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Voltar aos Clientes
                </a>
                <button type="submit" form="formCliente" class="btn btn-primary">
                    <i class="fas fa-save"></i> Salvar Cliente
                </button>
                <button type="button" class="btn btn-outline" onclick="limparFormulario()">
                    <i class="fas fa-eraser"></i> Limpar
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
                    <h4>Erro no Cadastro</h4>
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
                    <p>Cliente cadastrado com sucesso.</p>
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
                                               value="<?= htmlspecialchars($_POST['nome'] ?? '') ?>" 
                                               required maxlength="255" placeholder="Digite o nome completo do cliente">
                                        <div class="form-help">Nome completo do cliente como consta no documento</div>
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="tipo">Tipo de Pessoa</label>
                                        <select id="tipo" name="tipo" class="form-control" onchange="toggleTipoPessoa()">
                                            <option value="fisica" <?= ($_POST['tipo'] ?? 'fisica') == 'fisica' ? 'selected' : '' ?>>Pessoa Física</option>
                                            <option value="juridica" <?= ($_POST['tipo'] ?? 'fisica') == 'juridica' ? 'selected' : '' ?>>Pessoa Jurídica</option>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label for="cpf_cnpj" id="label-cpf-cnpj">CPF</label>
                                        <input type="text" id="cpf_cnpj" name="cpf_cnpj" 
                                               class="form-control cpf-cnpj" 
                                               value="<?= htmlspecialchars($_POST['cpf_cnpj'] ?? '') ?>"
                                               placeholder="000.000.000-00">
                                        <div class="form-help" id="help-cpf-cnpj">CPF do cliente (opcional)</div>
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="data_nascimento">Data de Nascimento</label>
                                        <input type="date" id="data_nascimento" name="data_nascimento" 
                                               class="form-control" 
                                               value="<?= htmlspecialchars($_POST['data_nascimento'] ?? '') ?>">
                                        <div class="form-help">Data de nascimento do cliente</div>
                                    </div>

                                    <div class="form-group">
                                        <label for="sexo">Sexo</label>
                                        <select id="sexo" name="sexo" class="form-control">
                                            <option value="">Selecione</option>
                                            <option value="M" <?= ($_POST['sexo'] ?? '') == 'M' ? 'selected' : '' ?>>Masculino</option>
                                            <option value="F" <?= ($_POST['sexo'] ?? '') == 'F' ? 'selected' : '' ?>>Feminino</option>
                                            <option value="O" <?= ($_POST['sexo'] ?? '') == 'O' ? 'selected' : '' ?>>Outro</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="estado_civil">Estado Civil</label>
                                        <select id="estado_civil" name="estado_civil" class="form-control">
                                            <option value="">Selecione</option>
                                            <option value="solteiro" <?= ($_POST['estado_civil'] ?? '') == 'solteiro' ? 'selected' : '' ?>>Solteiro(a)</option>
                                            <option value="casado" <?= ($_POST['estado_civil'] ?? '') == 'casado' ? 'selected' : '' ?>>Casado(a)</option>
                                            <option value="divorciado" <?= ($_POST['estado_civil'] ?? '') == 'divorciado' ? 'selected' : '' ?>>Divorciado(a)</option>
                                            <option value="viuvo" <?= ($_POST['estado_civil'] ?? '') == 'viuvo' ? 'selected' : '' ?>>Viúvo(a)</option>
                                            <option value="uniao_estavel" <?= ($_POST['estado_civil'] ?? '') == 'uniao_estavel' ? 'selected' : '' ?>>União Estável</option>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label for="profissao">Profissão</label>
                                        <input type="text" id="profissao" name="profissao" 
                                               class="form-control" 
                                               value="<?= htmlspecialchars($_POST['profissao'] ?? '') ?>"
                                               placeholder="Profissão do cliente">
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
                                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                               placeholder="cliente@exemplo.com">
                                        <div class="form-help">E-mail principal do cliente</div>
                                    </div>

                                    <div class="form-group">
                                        <label for="telefone">Telefone</label>
                                        <input type="text" id="telefone" name="telefone" 
                                               class="form-control phone" 
                                               value="<?= htmlspecialchars($_POST['telefone'] ?? '') ?>"
                                               placeholder="(00) 0000-0000">
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="celular">Celular</label>
                                        <input type="text" id="celular" name="celular" 
                                               class="form-control phone" 
                                               value="<?= htmlspecialchars($_POST['celular'] ?? '') ?>"
                                               placeholder="(00) 00000-0000">
                                        <div class="form-help">Celular com WhatsApp</div>
                                    </div>

                                    <div class="form-group">
                                        <label for="renda_mensal">Renda Mensal</label>
                                        <div class="input-with-prefix">
                                            <span class="input-prefix">MZN</span>
                                            <input type="text" id="renda_mensal" name="renda_mensal" 
                                                   class="form-control money" 
                                                   value="<?= htmlspecialchars($_POST['renda_mensal'] ?? '0,00') ?>">
                                        </div>
                                        <div class="form-help">Renda mensal aproximada</div>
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
                                                   value="<?= htmlspecialchars($_POST['cep'] ?? '') ?>"
                                                   placeholder="00000-000">
                                            <button type="button" class="input-action" onclick="buscarCEP()" 
                                                    title="Buscar CEP">
                                                <i class="fas fa-search"></i>
                                            </button>
                                        </div>
                                        <div class="form-help">
                                            <a href="https://buscacepinter.correios.com.br/" target="_blank" class="link-help">
                                                Não sabe o CEP?
                                            </a>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label for="estado"> Provincias </label>
                                        <select id="estado" name="provincia" class="form-control">
                                            <option value="">Selecione</option>
                                            <?php foreach ($estados as $sigla => $nome): ?>
                                                <option value="<?= $sigla ?>" 
                                                    <?= ($_POST['provincia'] ?? '') == $sigla ? 'selected' : '' ?>>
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
                                               value="<?= htmlspecialchars($_POST['cidade'] ?? '') ?>"
                                               placeholder="Cidade">
                                    </div>

                                    <div class="form-group">
                                        <label for="bairro">Bairro</label>
                                        <input type="text" id="bairro" name="bairro" 
                                               class="form-control" 
                                               value="<?= htmlspecialchars($_POST['bairro'] ?? '') ?>"
                                               placeholder="Bairro">
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="logradouro">Logradouro</label>
                                        <input type="text" id="logradouro" name="logradouro" 
                                               class="form-control" 
                                               value="<?= htmlspecialchars($_POST['logradouro'] ?? '') ?>"
                                               placeholder="Rua, Avenida, etc.">
                                    </div>

                                    <div class="form-group">
                                        <label for="numero">Número</label>
                                        <input type="text" id="numero" name="numero" 
                                               class="form-control" 
                                               value="<?= htmlspecialchars($_POST['numero'] ?? '') ?>"
                                               placeholder="Nº">
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group full-width">
                                        <label for="complemento">Complemento</label>
                                        <input type="text" id="complemento" name="complemento" 
                                               class="form-control" 
                                               value="<?= htmlspecialchars($_POST['complemento'] ?? '') ?>"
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
                                                  rows="4" placeholder="Observações sobre o cliente..."><?= htmlspecialchars($_POST['observacoes'] ?? '') ?></textarea>
                                        <div class="form-help">Informações adicionais sobre o cliente</div>
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group full-width">
                                        <label class="section-label">Preferências de Comunicação</label>
                                        <div class="preferences-grid">
                                            <label class="checkbox-label">
                                                <input type="checkbox" name="receber_email" value="1" 
                                                       <?= isset($_POST['receber_email']) ? 'checked' : 'checked' ?>>
                                                <span class="checkmark"></span>
                                                <div class="preference-content">
                                                    <strong>Receber E-mail</strong>
                                                    <span>Promoções e novidades por e-mail</span>
                                                </div>
                                            </label>

                                            <label class="checkbox-label">
                                                <input type="checkbox" name="receber_sms" value="1" 
                                                       <?= isset($_POST['receber_sms']) ? 'checked' : 'checked' ?>>
                                                <span class="checkmark"></span>
                                                <div class="preference-content">
                                                    <strong>Receber SMS</strong>
                                                    <span>Promoções e alertas por SMS</span>
                                                </div>
                                            </label>

                                            <label class="checkbox-label">
                                                <input type="checkbox" name="receber_whatsapp" value="1" 
                                                       <?= isset($_POST['receber_whatsapp']) ? 'checked' : 'checked' ?>>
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

            <!-- Sidebar com Preview e Informações -->
            <div class="sidebar-section">
                <!-- Preview do Cliente -->
                <div class="preview-card">
                    <div class="preview-header">
                        <h4><i class="fas fa-eye"></i> Prévia do Cliente</h4>
                    </div>
                    <div class="preview-body">
                        <div class="client-preview">
                            <div class="preview-avatar">
                                <i class="fas fa-user"></i>
                            </div>
                            <div class="preview-info">
                                <h5 id="preview-nome">Nome do Cliente</h5>
                                <div class="preview-document" id="preview-document">CPF: -</div>
                                <div class="preview-contact">
                                    <div class="contact-item" id="preview-email">
                                        <i class="fas fa-envelope"></i>
                                        <span>E-mail não informado</span>
                                    </div>
                                    <div class="contact-item" id="preview-phone">
                                        <i class="fas fa-phone"></i>
                                        <span>Telefone não informado</span>
                                    </div>
                                </div>
                                <div class="preview-address" id="preview-address">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <span>Endereço não informado</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Análise do Cliente -->
                <div class="analysis-card">
                    <div class="analysis-header">
                        <h4><i class="fas fa-chart-line"></i> Potencial do Cliente</h4>
                    </div>
                    <div class="analysis-body">
                        <div class="analysis-item">
                            <div class="analysis-label">Segmento</div>
                            <div class="analysis-value" id="analysis-segmento">-</div>
                        </div>
                        <div class="analysis-item">
                            <div class="analysis-label">Renda</div>
                            <div class="analysis-value" id="analysis-renda">-</div>
                        </div>
                        <div class="analysis-item">
                            <div class="analysis-label">Idade</div>
                            <div class="analysis-value" id="analysis-idade">-</div>
                        </div>
                        <div class="analysis-item">
                            <div class="analysis-label">Potencial</div>
                            <div class="analysis-value">
                                <span id="analysis-potencial" class="rating">-</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Dicas Rápidas -->
                <div class="tips-card">
                    <div class="tips-header">
                        <h4><i class="fas fa-lightbulb"></i> Dicas</h4>
                    </div>
                    <div class="tips-body">
                        <div class="tip-item">
                            <i class="fas fa-info-circle"></i>
                            <span>Preencha o CPF/CNPJ para identificação única</span>
                        </div>
                        <div class="tip-item">
                            <i class="fas fa-mobile-alt"></i>
                            <span>Celular com WhatsApp facilita o contato</span>
                        </div>
                        <div class="tip-item">
                            <i class="fas fa-birthday-cake"></i>
                            <span>Data de nascimento para campanhas personalizadas</span>
                        </div>
                        <div class="tip-item">
                            <i class="fas fa-envelope"></i>
                            <span>E-mail para newsletter e promoções</span>
                        </div>
                    </div>
                </div>

                <!-- Estatísticas Rápidas -->
                <div class="stats-card">
                    <div class="stats-header">
                        <h4><i class="fas fa-chart-bar"></i> Base de Clientes</h4>
                    </div>
                    <div class="stats-body">
                        <div class="stat-item">
                            <div class="stat-icon primary">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-value" id="total-clientes">-</div>
                                <div class="stat-label">Total de Clientes</div>
                            </div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-icon success">
                                <i class="fas fa-user-plus"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-value" id="novos-clientes">-</div>
                                <div class="stat-label">Novos (30 dias)</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="js/cadastrar_cliente.js"></script>
    <script>
        // Inicializar
        document.addEventListener('DOMContentLoaded', function() {
            atualizarPreview();
            carregarEstatisticas();
            toggleTipoPessoa();
        });

        function toggleTipoPessoa() {
            const tipo = document.getElementById('tipo').value;
            const label = document.getElementById('label-cpf-cnpj');
            const input = document.getElementById('cpf_cnpj');
            const help = document.getElementById('help-cpf-cnpj');

            if (tipo === 'juridica') {
                label.textContent = 'CNPJ';
                input.placeholder = '00.000.000/0000-00';
                help.textContent = 'CNPJ da empresa (opcional)';
            } else {
                label.textContent = 'CPF';
                input.placeholder = '000.000.000-00';
                help.textContent = 'CPF do cliente (opcional)';
            }
        }

        async function carregarEstatisticas() {
            try {
                // Em produção, faria uma requisição AJAX
                document.getElementById('total-clientes').textContent = '1.247';
                document.getElementById('novos-clientes').textContent = '34';
            } catch (error) {
                console.error('Erro ao carregar estatísticas:', error);
            }
        }
    </script>
</body>
</html>