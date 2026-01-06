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
        $tipo = $_POST['tipo'] ?? 'juridica';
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
        $estado = trim($_POST['estado'] ?? '');
        
        // Dados da empresa/contato
        $nome_contato = trim($_POST['nome_contato'] ?? '');
        $cargo_contato = trim($_POST['cargo_contato'] ?? '');
        $categoria = trim($_POST['categoria'] ?? '');
        $ramo_atuacao = trim($_POST['ramo_atuacao'] ?? '');
        $site = trim($_POST['site'] ?? '');
        
        // Informações comerciais
        $prazo_entrega = intval($_POST['prazo_entrega'] ?? 0);
        $condicoes_pagamento = trim($_POST['condicoes_pagamento'] ?? '');
        $limite_credito = floatval(str_replace(['.', ','], ['', '.'], $_POST['limite_credito'] ?? '0'));
        $data_vencimento_contrato = $_POST['data_vencimento_contrato'] ?: NULL;
        
        // Status e observações
        $observacoes = trim($_POST['observacoes'] ?? '');
        $ativo = isset($_POST['ativo']) ? 1 : 0;
        $fornecedor_preferencial = isset($_POST['fornecedor_preferencial']) ? 1 : 0;

        // Validações
        if (empty($nome)) {
            throw new Exception("O nome do fornecedor é obrigatório.");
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
            $query = "SELECT id FROM fornecedores WHERE cpf_cnpj = ? AND ativo = TRUE";
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param("s", $cpf_cnpj);
            $stmt->execute();
            
            if ($stmt->get_result()->num_rows > 0) {
                throw new Exception("Já existe um fornecedor cadastrado com este CPF/CNPJ.");
            }
        }

        // Inserir fornecedor
        $query = "INSERT INTO fornecedores (
                    nome, tipo, cpf_cnpj, email, telefone, celular,
                    cep, logradouro, numero, complemento, bairro, cidade, estado,
                    nome_contato, cargo_contato, categoria, ramo_atuacao, site,
                    prazo_entrega, condicoes_pagamento, limite_credito, data_vencimento_contrato,
                    observacoes, ativo, fornecedor_preferencial, usuario_cadastro, data_cadastro
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param(
            "ssssssssssssssssssisdsssiis", 
            $nome, $tipo, $cpf_cnpj, $email, $telefone, $celular,
            $cep, $logradouro, $numero, $complemento, $bairro, $cidade, $estado,
            $nome_contato, $cargo_contato, $categoria, $ramo_atuacao, $site,
            $prazo_entrega, $condicoes_pagamento, $limite_credito, $data_vencimento_contrato,
            $observacoes, $ativo, $fornecedor_preferencial, $_SESSION['usuario_id']
        );

        if (!$stmt->execute()) {
            throw new Exception("Erro ao cadastrar fornecedor: " . $stmt->error);
        }

        $fornecedor_id = $stmt->insert_id;

        $mysqli->commit();
        $sucesso = true;
        
        // Redirecionar ou mostrar sucesso
        $_SESSION['sucesso'] = "Fornecedor cadastrado com sucesso!";
        header("Location: fornecedores.php");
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

// Estados brasileiros
$estados = [
    'AC' => 'Acre', 'AL' => 'Alagoas', 'AP' => 'Amapá', 'AM' => 'Amazonas',
    'BA' => 'Bahia', 'CE' => 'Ceará', 'DF' => 'Distrito Federal', 'ES' => 'Espírito Santo',
    'GO' => 'Goiás', 'MA' => 'Maranhão', 'MT' => 'Mato Grosso', 'MS' => 'Mato Grosso do Sul',
    'MG' => 'Minas Gerais', 'PA' => 'Pará', 'PB' => 'Paraíba', 'PR' => 'Paraná',
    'PE' => 'Pernambuco', 'PI' => 'Piauí', 'RJ' => 'Rio de Janeiro', 'RN' => 'Rio Grande do Norte',
    'RS' => 'Rio Grande do Sul', 'RO' => 'Rondônia', 'RR' => 'Roraima', 'SC' => 'Santa Catarina',
    'SP' => 'São Paulo', 'SE' => 'Sergipe', 'TO' => 'Tocantins'
];

// Categorias pré-definidas
$categorias = [
    'Alimentação',
    'Bebidas',
    'Limpeza',
    'Higiene',
    'Eletrônicos',
    'Eletrodomésticos',
    'Móveis',
    'Decoração',
    'Vestuário',
    'Calçados',
    'Automotivo',
    'Construção',
    'Farmácia',
    'Cosméticos',
    'Papelaria',
    'Outros'
];

// Condições de pagamento
$condicoes_pagamento = [
    'À vista',
    '7 dias',
    '14 dias',
    '21 dias',
    '30 dias',
    '45 dias',
    '60 dias',
    '90 dias',
    'Personalizado'
];
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastrar Fornecedor - Sistema de Caixa</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/cadastrar_fornecedor.css">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="page-header">
            <div class="header-content">
                <h1><i class="fas fa-truck-loading"></i> Cadastrar Novo Fornecedor</h1>
                <p class="page-subtitle">Adicione um novo parceiro de negócios ao sistema</p>
            </div>
            <div class="header-actions">
                <a href="fornecedores.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Voltar aos Fornecedores
                </a>
                <button type="submit" form="formFornecedor" class="btn btn-primary">
                    <i class="fas fa-save"></i> Salvar Fornecedor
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
                    <p>Fornecedor cadastrado com sucesso.</p>
                </div>
                <button class="alert-close" onclick="this.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        <?php endif; ?>

        <div class="content-grid">
            <!-- Formulário Principal -->
            <div class="form-section">
                <form id="formFornecedor" method="POST" class="supplier-form">
                    <div class="form-grid">
                        <!-- Informações Básicas -->
                        <div class="form-card">
                            <div class="card-header">
                                <h3><i class="fas fa-building"></i> Informações da Empresa</h3>
                            </div>
                            <div class="card-body">
                                <div class="form-row">
                                    <div class="form-group full-width">
                                        <label for="nome">Nome/Razão Social *</label>
                                        <input type="text" id="nome" name="nome" class="form-control" 
                                               value="<?= htmlspecialchars($_POST['nome'] ?? '') ?>" 
                                               required maxlength="255" placeholder="Nome completo ou razão social">
                                        <div class="form-help">Nome completo ou razão social do fornecedor</div>
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="tipo">Tipo de Pessoa</label>
                                        <select id="tipo" name="tipo" class="form-control" onchange="toggleTipoPessoa()">
                                            <option value="juridica" <?= ($_POST['tipo'] ?? 'juridica') == 'juridica' ? 'selected' : '' ?>>Pessoa Jurídica</option>
                                            <option value="fisica" <?= ($_POST['tipo'] ?? 'juridica') == 'fisica' ? 'selected' : '' ?>>Pessoa Física</option>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label for="cpf_cnpj" id="label-cpf-cnpj">CNPJ</label>
                                        <input type="text" id="cpf_cnpj" name="cpf_cnpj" 
                                               class="form-control cpf-cnpj" 
                                               value="<?= htmlspecialchars($_POST['cpf_cnpj'] ?? '') ?>"
                                               placeholder="00.000.000/0000-00">
                                        <div class="form-help" id="help-cpf-cnpj">CNPJ do fornecedor (opcional)</div>
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="categoria">Categoria</label>
                                        <select id="categoria" name="categoria" class="form-control">
                                            <option value="">Selecione uma categoria</option>
                                            <?php foreach ($categorias as $cat): ?>
                                                <option value="<?= $cat ?>" 
                                                    <?= ($_POST['categoria'] ?? '') == $cat ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($cat) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label for="ramo_atuacao">Ramo de Atuação</label>
                                        <input type="text" id="ramo_atuacao" name="ramo_atuacao" 
                                               class="form-control" 
                                               value="<?= htmlspecialchars($_POST['ramo_atuacao'] ?? '') ?>"
                                               placeholder="Ex: Comércio de eletrônicos">
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="site">Site</label>
                                        <input type="url" id="site" name="site" 
                                               class="form-control" 
                                               value="<?= htmlspecialchars($_POST['site'] ?? '') ?>"
                                               placeholder="https://exemplo.com">
                                    </div>

                                    <div class="form-group">
                                        <label for="fornecedor_preferencial" class="checkbox-label large">
                                            <input type="checkbox" id="fornecedor_preferencial" name="fornecedor_preferencial" value="1" 
                                                   <?= isset($_POST['fornecedor_preferencial']) ? 'checked' : '' ?>>
                                            <span class="checkmark"></span>
                                            Fornecedor Preferencial
                                        </label>
                                        <div class="form-help">Prioridade em pedidos e condições especiais</div>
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
                                        <label for="nome_contato">Nome do Contato</label>
                                        <input type="text" id="nome_contato" name="nome_contato" 
                                               class="form-control" 
                                               value="<?= htmlspecialchars($_POST['nome_contato'] ?? '') ?>"
                                               placeholder="Nome da pessoa de contato">
                                    </div>

                                    <div class="form-group">
                                        <label for="cargo_contato">Cargo</label>
                                        <input type="text" id="cargo_contato" name="cargo_contato" 
                                               class="form-control" 
                                               value="<?= htmlspecialchars($_POST['cargo_contato'] ?? '') ?>"
                                               placeholder="Cargo/função">
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="email">E-mail</label>
                                        <input type="email" id="email" name="email" 
                                               class="form-control" 
                                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                               placeholder="fornecedor@exemplo.com">
                                        <div class="form-help">E-mail para contato comercial</div>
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
                                        <div class="form-help">Celular para contato urgente</div>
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
                                        <label for="estado">Estado</label>
                                        <select id="estado" name="estado" class="form-control">
                                            <option value="">Selecione</option>
                                            <?php foreach ($estados as $sigla => $nome): ?>
                                                <option value="<?= $sigla ?>" 
                                                    <?= ($_POST['estado'] ?? '') == $sigla ? 'selected' : '' ?>>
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
                                               placeholder="Sala, andar, bloco, etc.">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Informações Comerciais -->
                        <div class="form-card">
                            <div class="card-header">
                                <h3><i class="fas fa-handshake"></i> Condições Comerciais</h3>
                            </div>
                            <div class="card-body">
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="prazo_entrega">Prazo de Entrega (dias)</label>
                                        <input type="number" id="prazo_entrega" name="prazo_entrega" 
                                               class="form-control" min="0" max="365"
                                               value="<?= htmlspecialchars($_POST['prazo_entrega'] ?? '7') ?>">
                                        <div class="form-help">Prazo médio para entrega dos produtos</div>
                                    </div>

                                    <div class="form-group">
                                        <label for="condicoes_pagamento">Condições de Pagamento</label>
                                        <select id="condicoes_pagamento" name="condicoes_pagamento" class="form-control">
                                            <option value="">Selecione</option>
                                            <?php foreach ($condicoes_pagamento as $condicao): ?>
                                                <option value="<?= $condicao ?>" 
                                                    <?= ($_POST['condicoes_pagamento'] ?? '') == $condicao ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($condicao) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="limite_credito">Limite de Crédito</label>
                                        <div class="input-with-prefix">
                                            <span class="input-prefix">MZN</span>
                                            <input type="text" id="limite_credito" name="limite_credito" 
                                                   class="form-control money" 
                                                   value="<?= htmlspecialchars($_POST['limite_credito'] ?? '0,00') ?>">
                                        </div>
                                        <div class="form-help">Limite de crédito concedido ao fornecedor</div>
                                    </div>

                                    <div class="form-group">
                                        <label for="data_vencimento_contrato">Vencimento do Contrato</label>
                                        <input type="date" id="data_vencimento_contrato" name="data_vencimento_contrato" 
                                               class="form-control" 
                                               value="<?= htmlspecialchars($_POST['data_vencimento_contrato'] ?? '') ?>">
                                        <div class="form-help">Data de vencimento do contrato vigente</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Observações e Status -->
                        <div class="form-card">
                            <div class="card-header">
                                <h3><i class="fas fa-comments"></i> Observações e Status</h3>
                            </div>
                            <div class="card-body">
                                <div class="form-row">
                                    <div class="form-group full-width">
                                        <label for="observacoes">Observações</label>
                                        <textarea id="observacoes" name="observacoes" class="form-control" 
                                                  rows="4" placeholder="Observações sobre o fornecedor, condições especiais, histórico..."><?= htmlspecialchars($_POST['observacoes'] ?? '') ?></textarea>
                                        <div class="form-help">Informações adicionais sobre o fornecedor</div>
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="ativo" class="checkbox-label large">
                                            <input type="checkbox" id="ativo" name="ativo" value="1" 
                                                   <?= isset($_POST['ativo']) ? 'checked' : 'checked' ?>>
                                            <span class="checkmark"></span>
                                            Fornecedor Ativo
                                        </label>
                                        <div class="form-help">Fornecedor habilitado para compras</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Sidebar com Preview e Informações -->
            <div class="sidebar-section">
                <!-- Preview do Fornecedor -->
                <div class="preview-card">
                    <div class="preview-header">
                        <h4><i class="fas fa-eye"></i> Prévia do Fornecedor</h4>
                    </div>
                    <div class="preview-body">
                        <div class="supplier-preview">
                            <div class="preview-icon">
                                <i class="fas fa-building"></i>
                            </div>
                            <div class="preview-info">
                                <h5 id="preview-nome">Nome do Fornecedor</h5>
                                <div class="preview-document" id="preview-document">CNPJ: -</div>
                                <div class="preview-category" id="preview-categoria">Categoria: -</div>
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
                                <div class="preview-commercial">
                                    <div class="commercial-item" id="preview-prazo">
                                        <i class="fas fa-truck"></i>
                                        <span>Prazo: - dias</span>
                                    </div>
                                    <div class="commercial-item" id="preview-credito">
                                        <i class="fas fa-credit-card"></i>
                                        <span>Crédito: MZN 0,00</span>
                                    </div>
                                </div>
                                <div class="preview-status">
                                    <span class="status-badge active" id="preview-status">Ativo</span>
                                    <span class="status-badge preferencial hidden" id="preview-preferencial">Preferencial</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Análise do Fornecedor -->
                <div class="analysis-card">
                    <div class="analysis-header">
                        <h4><i class="fas fa-chart-line"></i> Potencial Comercial</h4>
                    </div>
                    <div class="analysis-body">
                        <div class="analysis-item">
                            <div class="analysis-label">Categoria</div>
                            <div class="analysis-value" id="analysis-categoria">-</div>
                        </div>
                        <div class="analysis-item">
                            <div class="analysis-label">Prazo Entrega</div>
                            <div class="analysis-value" id="analysis-prazo">-</div>
                        </div>
                        <div class="analysis-item">
                            <div class="analysis-label">Limite Crédito</div>
                            <div class="analysis-value" id="analysis-credito">-</div>
                        </div>
                        <div class="analysis-item">
                            <div class="analysis-label">Classificação</div>
                            <div class="analysis-value">
                                <span id="analysis-classificacao" class="rating">-</span>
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
                            <span>Preencha o CNPJ para identificação fiscal</span>
                        </div>
                        <div class="tip-item">
                            <i class="fas fa-tags"></i>
                            <span>Categorize corretamente para melhor organização</span>
                        </div>
                        <div class="tip-item">
                            <i class="fas fa-handshake"></i>
                            <span>Defina condições comerciais claras</span>
                        </div>
                        <div class="tip-item">
                            <i class="fas fa-calendar"></i>
                            <span>Registre vencimentos de contratos</span>
                        </div>
                    </div>
                </div>

                <!-- Estatísticas Rápidas -->
                <div class="stats-card">
                    <div class="stats-header">
                        <h4><i class="fas fa-chart-bar"></i> Base de Fornecedores</h4>
                    </div>
                    <div class="stats-body">
                        <div class="stat-item">
                            <div class="stat-icon primary">
                                <i class="fas fa-truck"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-value" id="total-fornecedores">-</div>
                                <div class="stat-label">Total de Fornecedores</div>
                            </div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-icon success">
                                <i class="fas fa-star"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-value" id="preferenciais">-</div>
                                <div class="stat-label">Preferenciais</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="js/cadastrar_fornecedor.js"></script>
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

            if (tipo === 'fisica') {
                label.textContent = 'CPF';
                input.placeholder = '000.000.000-00';
                help.textContent = 'CPF do fornecedor (opcional)';
            } else {
                label.textContent = 'CNPJ';
                input.placeholder = '00.000.000/0000-00';
                help.textContent = 'CNPJ do fornecedor (opcional)';
            }
        }

        async function carregarEstatisticas() {
            try {
                // Em produção, faria uma requisição AJAX
                document.getElementById('total-fornecedores').textContent = '156';
                document.getElementById('preferenciais').textContent = '23';
            } catch (error) {
                console.error('Erro ao carregar estatísticas:', error);
            }
        }
    </script>
</body>
</html>