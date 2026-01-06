<?php
// config_empresa.php

// Verifica se o formulário foi submetido
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $empresa = [
        'nome' => $_POST['nome_empresa'],
        'endereco' => $_POST['endereco'],
        'telefone' => $_POST['telefone'],
        'email' => $_POST['email'],
        'logo' => ''
    ];

    // Processamento do upload do logo
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = 'assets/img/logos/';
        $extensao = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
        $nomeArquivo = 'logo_' . time() . '.' . $extensao;
        $caminhoCompleto = $uploadDir . $nomeArquivo;

        if (move_uploaded_file($_FILES['logo']['tmp_name'], $caminhoCompleto)) {
            $empresa['logo'] = $caminhoCompleto;
        }
    }

    // Salva as informações em um arquivo de configuração
    file_put_contents('config/empresa_config.json', json_encode($empresa));
    
    // Redireciona para evitar reenvio do formulário
    header('Location: config_empresa.php?success=1');
    exit;
}

// Tenta carregar as informações existentes
$configEmpresa = [];
if (file_exists('config/empresa_config.json')) {
    $configEmpresa = json_decode(file_get_contents('config/empresa_config.json'), true);
}
?>

<?php include 'cabecalho1.php'; ?>

<head>
    <!-- Outras tags meta -->
    <link rel="stylesheet" href="../css/global.css">
    <link rel="stylesheet" href="../css/config_empresa.css"> <!-- Para contato.php -->
</head>

<main class="container">
    <h1>Configurações da Empresa</h1>
    
    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">Configurações salvas com sucesso!</div>
    <?php endif; ?>
    
    <form method="POST" enctype="multipart/form-data" class="empresa-form">
        <div class="form-group">
            <label for="nome_empresa">Nome da Empresa:</label>
            <input type="text" id="nome_empresa" name="nome_empresa" 
                   value="<?= htmlspecialchars($configEmpresa['nome'] ?? '') ?>" required>
        </div>
        
        <div class="form-group">
            <label for="endereco">Endereço:</label>
            <input type="text" id="endereco" name="endereco" 
                   value="<?= htmlspecialchars($configEmpresa['endereco'] ?? '') ?>" required>
        </div>
        
        <div class="form-group">
            <label for="telefone">Telefone:</label>
            <input type="text" id="telefone" name="telefone" 
                   value="<?= htmlspecialchars($configEmpresa['telefone'] ?? '') ?>" required>
        </div>
        
        <div class="form-group">
            <label for="email">E-mail:</label>
            <input type="email" id="email" name="email" 
                   value="<?= htmlspecialchars($configEmpresa['email'] ?? '') ?>" required>
        </div>
        
        <div class="form-group">
            <label for="logo">Logo da Empresa:</label>
            <input type="file" id="logo" name="logo" accept="image/*">
            <?php if (!empty($configEmpresa['logo'])): ?>
                <div class="current-logo">
                    <p>Logo atual:</p>
                    <img src="<?= $configEmpresa['logo'] ?>" alt="Logo da Empresa" width="100">
                </div>
            <?php endif; ?>
        </div>
        
        <button type="submit" class="btn btn-primary">Salvar Configurações</button>
    </form>
</main>

<?php include 'rodape.php'; ?>