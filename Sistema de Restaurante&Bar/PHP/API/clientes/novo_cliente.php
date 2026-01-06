<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';

// Verifica se o usuário está logado e tem permissão
/*  if (!isset($_SESSION['usuario_id']) || !in_array($_SESSION['nivel_acesso'], ['funcionario-balcao', 'gerente', 'administrador', 'patrao'])) {
    header("Location: /login.php");
    exit;
}    */

if (!isset($_SESSION['usuario_id'])) {
    header("Location: ./../../../login.html");
    exit;
}

// Inicializa variáveis
$erro = '';
$sucesso = '';
$cliente = [
    'nome' => '',
    'email' => '',
    'celular' => '',
    'telefone' => '',
    'nuit' => '',
    'data_nascimento' => '',
    'endereco' => '',
    'bairro' => '',
    'cidade' => '',
    'pr' => '',
    'cep' => '',
    'observacoes' => '',
    'newsletter' => 0,
    'indicacao' => ''
];

// Processa o formulário quando enviado
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Sanitiza e valida os dados
        $cliente['nome'] = trim($_POST['nome'] ?? '');
        $cliente['email'] = trim($_POST['email'] ?? '');
        $cliente['celular'] = trim($_POST['celular'] ?? '');
        $cliente['telefone'] = trim($_POST['telefone'] ?? '');
        $cliente['nuit'] = trim($_POST['nuit'] ?? '');
        $cliente['data_nascimento'] = $_POST['data_nascimento'] ?? '';
        $cliente['endereco'] = trim($_POST['endereco'] ?? '');
        $cliente['bairro'] = trim($_POST['bairro'] ?? '');
        $cliente['cidade'] = trim($_POST['cidade'] ?? '');
        $cliente['pr'] = trim($_POST['pr'] ?? '');
        $cliente['cep'] = trim($_POST['cep'] ?? '');
        $cliente['observacoes'] = trim($_POST['observacoes'] ?? '');
        $cliente['newsletter'] = isset($_POST['newsletter']) ? 1 : 0;
        $cliente['indicacao'] = trim($_POST['indicacao'] ?? '');

        // Validações básicas
        if (empty($cliente['nome'])) {
            throw new Exception("O nome do cliente é obrigatório");
        }

        if (!empty($cliente['email']) && !filter_var($cliente['email'], FILTER_VALIDATE_EMAIL)) {
            throw new Exception("O e-mail informado não é válido");
        }

        // Formata CPF (remove caracteres não numéricos)
        $cliente['nuit'] = preg_replace('/[^0-9]/', '', $cliente['nuit']);

        // Prepara a query SQL
        $sql = "INSERT INTO clientes (
            nome, email, celular, telefone, nuit, data_nascimento, 
            endereco, bairro, cidade, pr, cep, observacoes, 
            newsletter, indicacao, data_cadastro, ativo
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), 1)";

        $stmt = $mysqli->prepare($sql);
        $stmt->bind_param(
            "ssssssssssssis",
            $cliente['nome'],
            $cliente['email'],
            $cliente['celular'],
            $cliente['telefone'],
            $cliente['nuit'],
            $cliente['data_nascimento'],
            $cliente['endereco'],
            $cliente['bairro'],
            $cliente['cidade'],
            $cliente['pr'],
            $cliente['cep'],
            $cliente['observacoes'],
            $cliente['newsletter'],
            $cliente['indicacao']
        );

        if ($stmt->execute()) {
            $sucesso = "Cliente cadastrado com sucesso!";
            // Limpa os campos para um novo cadastro
            $cliente = array_map(function() { return ''; }, $cliente);
        } else {
            // Verifica se é erro de duplicação de CPF ou e-mail
            if ($mysqli->errno === 1062) {
                if (strpos($mysqli->error, 'email') !== false) {
                    throw new Exception("Este e-mail já está cadastrado para outro cliente");
                } elseif (strpos($mysqli->error, 'nuit') !== false) {
                    throw new Exception("Este NUIT já está cadastrado para outro cliente");
                }
            }
            throw new Exception("Erro ao cadastrar cliente: " . $stmt->error);
        }
    } catch (Exception $e) {
        $erro = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastrar Novo Cliente - Sistema Restaurante</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="./../../../CSS/admin5.css">
    <style>
        .novo-cliente-container {
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 20px;
            margin-top: 20px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-row {
            display: flex;
            flex-wrap: wrap;
            margin: 0 -10px;
        }
        .form-col {
            flex: 1;
            min-width: 250px;
            padding: 0 10px;
        }
        .checkbox-label {
            display: flex;
            align-items: center;
            cursor: pointer;
        }
        .checkbox-label input {
            margin-right: 10px;
        }
    </style>
</head>
<body class="admin-dashboard">
  
    
    <div class="admin-container">
        
        <main class="admin-main">
            <header class="admin-header">
                <div class="header-left">
                    <h1>Cadastrar Novo Cliente</h1>
                </div>
                <div class="header-right">
                    <a href="../clientes/" class="btn-secondary">
                        <i class="fas fa-arrow-left"></i> Voltar
                    </a>
                </div>
            </header>

            <div class="novo-cliente-container">
                <?php if ($erro): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($erro) ?></div>
                <?php endif; ?>
                
                <?php if ($sucesso): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($sucesso) ?></div>
                <?php endif; ?>
                
                <form method="post" id="form-novo-cliente">
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="nome">Nome Completo *</label>
                                <input type="text" id="nome" name="nome" 
                                       value="<?= htmlspecialchars($cliente['nome']) ?>" 
                                       class="form-control" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="email">E-mail</label>
                                <input type="email" id="email" name="email" 
                                       value="<?= htmlspecialchars($cliente['email']) ?>" 
                                       class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="celular">Celular</label>
                                <input type="text" id="celular" name="celular" 
                                       value="<?= htmlspecialchars($cliente['celular']) ?>" 
                                       class="form-control" placeholder="(00) 00000-0000">
                            </div>
                            
                            <div class="form-group">
                                <label for="telefone">Telefone Fixo</label>
                                <input type="text" id="telefone" name="telefone" 
                                       value="<?= htmlspecialchars($cliente['telefone']) ?>" 
                                       class="form-control" placeholder="(00) 0000-0000">
                            </div>
                            
                            <div class="form-group">
                                <label for="nuit">CPF</label>
                                <input type="text" id="nuit" name="nuit" 
                                       value="<?= htmlspecialchars($cliente['nuit']) ?>" 
                                       class="form-control" placeholder="000.000.000-00">
                            </div>
                            
                            <div class="form-group">
                                <label for="data_nascimento">Data de Nascimento</label>
                                <input type="date" id="data_nascimento" name="data_nascimento" 
                                       value="<?= htmlspecialchars($cliente['data_nascimento']) ?>" 
                                       class="form-control">
                            </div>
                        </div>
                        
                        <div class="form-col">
                            <div class="form-group">
                                <label for="endereco">Endereço</label>
                                <input type="text" id="endereco" name="endereco" 
                                       value="<?= htmlspecialchars($cliente['endereco']) ?>" 
                                       class="form-control" placeholder="Rua, número">
                            </div>
                            
                            <div class="form-group">
                                <label for="bairro">Bairro</label>
                                <input type="text" id="bairro" name="bairro" 
                                       value="<?= htmlspecialchars($cliente['bairro']) ?>" 
                                       class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="cidade">Cidade</label>
                                <input type="text" id="cidade" name="cidade" 
                                       value="<?= htmlspecialchars($cliente['cidade']) ?>" 
                                       class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="pr">Províncias (PR)</label>
                                <select id="pr" name="uf" class="form-control">
                                    <option value="">Selecione...</option>
                                    <option value="MC" <?= $cliente['pr'] == 'AC' ? 'selected' : '' ?>> Maputo Cidade </option>
                                    <option value="MP" <?= $cliente['pr'] == 'AL' ? 'selected' : '' ?>> Maputo Provincia</option>
                                    <option value="GZ" <?= $cliente['pr'] == 'AP' ? 'selected' : '' ?>> Gaza </option>
                                    <option value="IB" <?= $cliente['pr'] == 'AM' ? 'selected' : '' ?>> Inhambane</option>
                                    <option value="SF" <?= $cliente['pr'] == 'BA' ? 'selected' : '' ?>> Sofala </option>
                                    <option value="MN" <?= $cliente['pr'] == 'CE' ? 'selected' : '' ?>> Manica </option>
                                    <option value="TT" <?= $cliente['pr'] == 'DF' ? 'selected' : '' ?>> Tete </option>
                                    <option value="ZB" <?= $cliente['pr'] == 'ES' ? 'selected' : '' ?>> Zambezia</option>
                                    <option value="NP" <?= $cliente['pr'] == 'GO' ? 'selected' : '' ?>> Nampula</option>
                                    <option value="CD" <?= $cliente['pr'] == 'MA' ? 'selected' : '' ?>>Cabo Delgado</option>
                                    <option value="NS" <?= $cliente['pr'] == 'MT' ? 'selected' : '' ?>> Niaassa</option> 
                                    
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="cep">CEP</label>
                                <input type="text" id="cep" name="cep" 
                                       value="<?= htmlspecialchars($cliente['cep']) ?>" 
                                       class="form-control" placeholder="00000-000">
                            </div>
                            
                            <div class="form-group">
                                <label for="observacoes">Observações</label>
                                <textarea id="observacoes" name="observacoes" 
                                          class="form-control" rows="3"><?= htmlspecialchars($cliente['observacoes']) ?></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="indicacao">Indicação</label>
                                <input type="text" id="indicacao" name="indicacao" 
                                       value="<?= htmlspecialchars($cliente['indicacao']) ?>" 
                                       class="form-control" placeholder="Quem indicou este cliente?">
                            </div>
                            
                            <div class="form-group">
                                <label class="checkbox-label">
                                    <input type="checkbox" name="newsletter" value="1" 
                                           <?= $cliente['newsletter'] ? 'checked' : '' ?>>
                                    Receber promoções por e-mail
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn-primary btn-lg">
                            <i class="fas fa-save"></i> Cadastrar Cliente
                        </button>
                        <button type="reset" class="btn-secondary">
                            <i class="fas fa-undo"></i> Limpar
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.16/jquery.mask.min.js"></script>
    <script>
        $(document).ready(function() {
            // Aplica máscaras aos campos
            $('#celular').mask('(00) 00000-0000');
            $('#telefone').mask('(00) 0000-0000');
            $('#cpf').mask('000.000.000-00');
            $('#cep').mask('00000-000');
            
            // Busca CEP via API
            $('#cep').blur(function() {
                const cep = $(this).val().replace(/\D/g, '');
                if (cep.length === 8) {
                    $.getJSON(`https://viacep.com.br/ws/${cep}/json/`, function(data) {
                        if (!data.erro) {
                            $('#endereco').val(data.logradouro);
                            $('#bairro').val(data.bairro);
                            $('#cidade').val(data.localidade);
                            $('#pr').val(data.pr);
                        }
                    });
                }
            });
            
            // Validação do formulário
            $('#form-novo-cliente').submit(function() {
                const nome = $('#nome').val().trim();
                const email = $('#email').val().trim();
                
                if (nome === '') {
                    alert('O nome do cliente é obrigatório');
                    return false;
                }
                
                if (email !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                    alert('Por favor, insira um e-mail válido');
                    return false;
                }
                
                return true;
            });
        });
    </script>
</body>
</html>