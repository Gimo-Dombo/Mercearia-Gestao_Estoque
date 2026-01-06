<?php
session_start();
include 'db.php';

// Initialize default configuration values
$default_config = [
    'nome_mercearia' => 'Mercearia Excelência',
    'telefone' => '+258 84 123 4567',
    'endereco' => 'Av. 25 de Setembro, nº 1234, Maputo',
    'moeda' => 'MZN',
    'logo_path' => null
];

// Check admin access
if (!isset($_SESSION['usuario_id']) || $_SESSION['nivel_acesso'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Load current configuration from database
$result = $mysqli->query("SELECT * FROM configuracoes WHERE id = 1");
$configuracoes = $result && $result->num_rows > 0 
    ? array_merge($default_config, $result->fetch_assoc()) 
    : $default_config;

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle logo removal
    if (isset($_POST['remove_logo']) && $_POST['remove_logo'] == '1') {
        if (!empty($configuracoes['logo_path']) && file_exists($configuracoes['logo_path'])) {
            unlink($configuracoes['logo_path']);
        }
        $logo_path = null;
    } else {
        $logo_path = $configuracoes['logo_path'];
    }

    // Sanitize input
    $nome = $mysqli->real_escape_string($_POST['nome_mercearia']);
    $telefone = $mysqli->real_escape_string($_POST['telefone']);
    $endereco = $mysqli->real_escape_string($_POST['endereco']);
    $moeda = $mysqli->real_escape_string($_POST['moeda']);
    
    // Handle logo upload
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/logos/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        // Validate image
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $file_type = $_FILES['logo']['type'];
        
        if (in_array($file_type, $allowed_types)) {
            $file_ext = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
            $file_name = 'logo_' . time() . '.' . $file_ext;
            $file_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['logo']['tmp_name'], $file_path)) {
                // Delete old logo if exists
                if ($logo_path && file_exists($logo_path)) {
                    unlink($logo_path);
                }
                $logo_path = $file_path;
            } else {
                $_SESSION['mensagem_erro'] = "Erro ao fazer upload do logotipo.";
            }
        } else {
            $_SESSION['mensagem_erro'] = "Tipo de arquivo inválido. Use JPEG, PNG ou GIF.";
        }
    }
    
    // Update database
    $query = "UPDATE configuracoes SET 
              nome_mercearia = '$nome',
              telefone = '$telefone',
              endereco = '$endereco',
              moeda = '$moeda',
              logo_path = " . ($logo_path ? "'$logo_path'" : "NULL") . "
              WHERE id = 1";
    
    if ($mysqli->query($query)) {
        $_SESSION['mensagem_sucesso'] = "Configurações atualizadas com sucesso!";
        $_SESSION['configuracoes'] = array_merge($default_config, $mysqli->query("SELECT * FROM configuracoes WHERE id = 1")->fetch_assoc());
    } else {
        $_SESSION['mensagem_erro'] = "Erro ao atualizar configurações: " . $mysqli->error;
    }
    
    header("Location: configuracoes.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configurações - <?= htmlspecialchars($configuracoes['nome_mercearia']) ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/configuracoes.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .logo-preview {
            max-width: 200px;
            max-height: 100px;
            margin: 1rem 0;
            display: block;
        }
        .logo-upload .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        .logo-actions {
            display: flex;
            gap: 1rem;
            margin-top: 0.5rem;
        }
        .remove-logo {
            color: #f44336;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
    </style>
</head>
<body>
    <?php include 'includes/header_admin1.php'; ?>
    
    <div class="container">
        <h1><i class="fas fa-cog"></i> Configurações do Sistema</h1>
        
        <?php if (isset($_SESSION['mensagem_sucesso'])): ?>
            <div class="alert alert-success">
                <?= $_SESSION['mensagem_sucesso']; unset($_SESSION['mensagem_sucesso']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['mensagem_erro'])): ?>
            <div class="alert alert-danger">
                <?= $_SESSION['mensagem_erro']; unset($_SESSION['mensagem_erro']); ?>
            </div>
        <?php endif; ?>
        
        <div class="settings-container">
            <div class="settings-section">
                <h2><i class="fas fa-store"></i> Configurações da Mercearia</h2>
                <div class="settings-card">
                    <form method="POST" action="configuracoes.php" enctype="multipart/form-data">
                        <div class="form-group">
                            <label>Logotipo da Mercearia</label>
                            
                           <div class="logo-container">
        <?php if (!empty($configuracoes['logo_path'])): ?>
            <img src="<?= htmlspecialchars($configuracoes['logo_path']) ?>" 
                 class="logo-preview" 
                 id="logo-preview"
                 alt="Logotipo <?= htmlspecialchars($configuracoes['nome_mercearia']) ?>">
        <?php endif; ?>
        <?php if (!empty($configuracoes['logo_path'])): ?>
                           </div>
                                
                                <div class="logo-actions">
                                    <label class="btn btn-secondary">
                                        <i class="fas fa-sync-alt"></i> Alterar
                                        <input type="file" name="logo" id="logo-input" accept="image/*" style="display: none;">
                                    </label>
                                    <a href="#" class="remove-logo" id="remove-logo">
                                        <i class="fas fa-trash-alt"></i> Remover
                                    </a>
                                </div>
                                <input type="hidden" name="remove_logo" id="remove-logo-flag" value="0">
                            <?php else: ?>
                                <div class="logo-upload">
                                    <label class="btn btn-secondary">
                                        <i class="fas fa-upload"></i> Selecionar Logo
                                        <input type="file" name="logo" id="logo-input" accept="image/*" style="display: none;">
                                    </label>
                                </div>
                                <img src="" class="logo-preview" id="logo-preview" style="display: none;">
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label for="nome_mercearia">Nome da Mercearia</label>
                            <input type="text" id="nome_mercearia" name="nome_mercearia" 
                                   value="<?= htmlspecialchars($configuracoes['nome_mercearia']) ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="telefone">Telefone</label>
                            <input type="tel" id="telefone" name="telefone" 
                                   value="<?= htmlspecialchars($configuracoes['telefone']) ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="endereco">Endereço</label>
                            <textarea id="endereco" name="endereco"><?= htmlspecialchars($configuracoes['endereco']) ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="moeda">Moeda</label>
                            <select id="moeda" name="moeda" class="form-control">
                                <option value="MZN" <?= $configuracoes['moeda'] === 'MZN' ? 'selected' : '' ?>>Metical (MZN)</option>
                                <option value="USD" <?= $configuracoes['moeda'] === 'USD' ? 'selected' : '' ?>>Dólar Americano (USD)</option>
                                <option value="EUR" <?= $configuracoes['moeda'] === 'EUR' ? 'selected' : '' ?>>Euro (EUR)</option>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Salvar Configurações
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>

    <script>
        // Image preview functionality
        const logoInput = document.getElementById('logo-input');
        const logoPreview = document.getElementById('logo-preview');
        const removeLogo = document.getElementById('remove-logo');
        const removeLogoFlag = document.getElementById('remove-logo-flag');

        if (logoInput) {
            logoInput.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(event) {
                        logoPreview.src = event.target.result;
                        logoPreview.style.display = 'block';
                    }
                    reader.readAsDataURL(file);
                }
            });
        }

        if (removeLogo && removeLogoFlag) {
            removeLogo.addEventListener('click', function(e) {
                e.preventDefault();
                logoPreview.style.display = 'none';
                removeLogoFlag.value = '1';
                this.style.display = 'none';
            });
        }
    </script>
</body>
</html>