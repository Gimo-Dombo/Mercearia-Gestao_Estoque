<?php
session_start();
include 'db.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}
    
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configurações - Sistema de Estoque</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/mobile.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <h1>Configurações</h1>
        
        <div class="settings-container">
            <div class="settings-section">
                <h2><i class="fas fa-user-cog"></i> Configurações de Usuário</h2>
                <div class="settings-card">
                    <form id="user-settings">
                        <div class="form-group">
                            <label for="username">Nome de Usuário</label>
                            <input type="text" id="username" value="admin" readonly>
                        </div>
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" value="admin@mercearia.com">
                        </div>
                        <div class="form-group">
                            <label for="current-password">Senha Atual</label>
                            <input type="password" id="current-password">
                        </div>
                        <div class="form-group">
                            <label for="new-password">Nova Senha</label>
                            <input type="password" id="new-password">
                        </div>
                        <div class="form-group">
                            <label for="confirm-password">Confirmar Nova Senha</label>
                            <input type="password" id="confirm-password">
                        </div>
                        <button type="submit" class="btn btn-primary">Salvar Alterações</button>
                    </form>
                </div>
            </div>
            
            <div class="settings-section">
                <h2><i class="fas fa-store-alt"></i> Configurações da Mercearia</h2>
                <div class="settings-card">
                    <form id="store-settings">
                        <div class="form-group">
                            <label for="store-name">Nome da Mercearia</label>
                            <input type="text" id="store-name" value="Mercearia Excelência">
                        </div>
                        <div class="form-group">
                            <label for="store-phone">Telefone</label>
                            <input type="tel" id="store-phone" value="+258 84 123 4567">
                        </div>
                        <div class="form-group">
                            <label for="store-address">Endereço</label>
                            <textarea id="store-address">Av. 25 de Setembro, nº 1234, Maputo</textarea>
                        </div>
                        <div class="form-group">
                            <label for="store-currency">Moeda</label>
                            <select id="store-currency">
                                <option value="MZN" selected>Metical (MZN)</option>
                                <option value="USD">Dólar Americano (USD)</option>
                                <option value="EUR">Euro (EUR)</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">Salvar Configurações</button>
                    </form>
                </div>
            </div>
            
            <div class="settings-section danger-zone">
                <h2><i class="fas fa-exclamation-triangle"></i> Zona de Perigo</h2>
                <div class="settings-card">
                    <div class="danger-actions">
                        <button id="export-data" class="btn btn-secondary">
                            <i class="fas fa-file-export"></i> Exportar Dados
                        </button>
                        <button id="import-data" class="btn btn-secondary">
                            <i class="fas fa-file-import"></i> Importar Dados
                        </button>
                        <button id="reset-system" class="btn btn-danger">
                            <i class="fas fa-trash-alt"></i> Reiniciar Sistema
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    <script src="js/script.js"></script>
    <script src="js/configuracoes.js"></script>
</body>
</html>