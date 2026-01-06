<?php
include '../../Conexao-e-Acesso-Seguranca/conexao.php';
//require __DIR__ . '/../../../../acesso.php';

// Verificar permissões
// verificar_acesso(['administrador', 'patrao']);

// Obter cargos disponíveis
$cargos = $mysqli->query("SELECT * FROM usuarios ORDER BY nome");

// Processar formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = $mysqli->real_escape_string($_POST['nome']);
    $email = $mysqli->real_escape_string($_POST['email']);
    $celular = $mysqli->real_escape_string($_POST['celular']);
    $cargo_id = (int)$_POST['cargo_id'];
    $senha = password_hash($_POST['senha'], PASSWORD_DEFAULT);
    $ativo = isset($_POST['ativo']) ? 1 : 0;
    
    // Verificar se email já existe
    $stmt = $mysqli->prepare("SELECT id FROM usuarios WHERE email = ?");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $mensagem = "Já existe um usuário cadastrado com este e-mail.";
        $tipo = "erro";
    } else {
        // Inserir novo usuário
        $stmt = $mysqli->prepare("INSERT INTO usuarios (nome, email, celular, cargo_id, senha, ativo) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('sssisi', $nome, $email, $celular, $cargo_id, $senha, $ativo);
        
        if ($stmt->execute()) {
            $mensagem = "Usuário cadastrado com sucesso!";
            $tipo = "sucesso";
            registrar_log($_SESSION['usuario_id'], "Novo usuário cadastrado: $nome");
            
            // Limpar formulário
            $nome = $email = $celular = '';
            $cargo_id = 0;
            $ativo = 1;
        } else {
            $mensagem = "Erro ao cadastrar usuário: " . $mysqli->error;
            $tipo = "erro";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastrar Novo Usuário</title>
    <link rel="stylesheet" href="../../../CSS/plus2.css">
    <link rel="stylesheet" href="../../../CSS/plus.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>

<div class="admin-container">
    <h2>Cadastrar Novo Usuário</h2>
    
    <?php if (isset($mensagem)): ?>
    <div class="mensagem <?= $tipo ?>"><?= $mensagem ?></div>
    <?php endif; ?>
    
    <div class="grid-admin">
        <!-- Formulário de Cadastro -->
        <section class="card">
            <h3>Informações do Usuário</h3>
            <form method="POST" class="form-usuario">
                <div class="form-group">
                    <label for="nome">Nome Completo:</label>
                    <input type="text" id="nome" name="nome" value="<?= $nome ?? '' ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="email">E-mail:</label>
                    <input type="email" id="email" name="email" value="<?= $email ?? '' ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="celular">Celular:</label>
                    <input type="text" id="celular" name="celular" value="<?= $celular ?? '' ?>" placeholder="(00) 00000-0000">
                </div>
                
                <div class="form-group">
                    <label for="cargo_id">Cargo:</label>
                    <select id="cargo_id" name="cargo_id" required>
                        <option value="">Selecione um cargo...</option>
                        <?php while ($cargo = $cargos->fetch_assoc()): ?>
                        <option value="<?= $cargo['id'] ?>" <?= ($cargo_id ?? 0) == $cargo['id'] ? 'selected' : '' ?>>
                            <?= ucfirst($cargo['nome']) ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="senha">Senha:</label>
                    <input type="password" id="senha" name="senha" required minlength="6">
                    <small class="dica">Mínimo de 6 caracteres</small>
                </div>
                
                <div class="form-group">
                    <label for="confirmar_senha">Confirmar Senha:</label>
                    <input type="password" id="confirmar_senha" name="confirmar_senha" required>
                </div>
                
                <div class="form-group-check">
                    <input type="checkbox" id="ativo" name="ativo" <?= ($ativo ?? 1) ? 'checked' : '' ?>>
                    <label for="ativo">Usuário ativo</label>
                </div>
                
                <button type="submit" class="btn-salvar">
                    <i class="lucide lucide-user-plus"></i> Cadastrar Usuário
                </button>
            </form>
        </section>
        
        <!-- Ajuda -->
        <section class="card">
            <h3>Instruções</h3>
            <div class="ajuda">
                <div class="dica">
                    <i class="lucide lucide-info"></i>
                    <p>Preencha todos os campos obrigatórios para cadastrar um novo usuário.</p>
                </div>
                
                <div class="dica">
                    <i class="lucide lucide-shield"></i>
                    <p>Atribua o cargo adequado para definir as permissões de acesso do usuário.</p>
                </div>
                
                <div class="dica">
                    <i class="lucide lucide-key"></i>
                    <p>A senha deve ter no mínimo 6 caracteres. Recomenda-se usar letras, números e símbolos.</p>
                </div>
                
                <div class="dica">
                    <i class="lucide lucide-toggle-right"></i>
                    <p>Desative a opção "Usuário ativo" para impedir temporariamente o acesso do usuário.</p>
                </div>
            </div>
        </section>
    </div>
</div>

<script>
// Validação de senha
document.querySelector('.form-usuario').addEventListener('submit', function(e) {
    const senha = document.getElementById('senha').value;
    const confirmarSenha = document.getElementById('confirmar_senha').value;
    
    if (senha !== confirmarSenha) {
        alert('As senhas não coincidem!');
        e.preventDefault();
    }
    
    if (senha.length < 6) {
        alert('A senha deve ter no mínimo 6 caracteres!');
        e.preventDefault();
    }
});

// Máscara para celular
document.getElementById('celular').addEventListener('input', function(e) {
    let value = e.target.value.replace(/\D/g, '');
    
    if (value.length > 0) {
        value = '(' + value.substring(0, 2) + ') ' + value.substring(2);
    }
    
    if (value.length > 10) {
        value = value.substring(0, 10) + '-' + value.substring(10, 15);
    }
    
    e.target.value = value;
});
</script>

</body>
</html>