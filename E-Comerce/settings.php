<?php
// settings.php
session_start();
require_once 'api/config/database.php';

$database = new Database();
$db = $database->getConnection();

// Verificar autenticação
if (!isset($_SESSION['user_id'])) {
    header("Location: index.html");
    exit();
}

$user_id = $_SESSION['user_id'];

// Buscar preferências do usuário
$prefs_sql = "SELECT preferences FROM user_profiles WHERE user_id = ?";
$prefs_stmt = $db->prepare($prefs_sql);
$prefs_stmt->bind_param("i", $user_id);
$prefs_stmt->execute();
$prefs_result = $prefs_stmt->get_result();
$prefs = $prefs_result->fetch_assoc();

$preferences = $prefs ? json_decode($prefs['preferences'], true) : [];

// Buscar métodos de pagamento salvos
$payment_sql = "SELECT * FROM user_payment_methods WHERE user_id = ? AND is_active = 1";
$payment_stmt = $db->prepare($payment_sql);
$payment_stmt->bind_param("i", $user_id);
$payment_stmt->execute();
$payment_result = $payment_stmt->get_result();
$payment_methods = $payment_result->fetch_all(MYSQLI_ASSOC);

// Buscar sessões ativas
$sessions_sql = "SELECT * FROM user_sessions WHERE user_id = ? AND expires_at > NOW() ORDER BY created_at DESC";
$sessions_stmt = $db->prepare($sessions_sql);
$sessions_stmt->bind_param("i", $user_id);
$sessions_stmt->execute();
$sessions_result = $sessions_stmt->get_result();
$active_sessions = $sessions_result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configurações - FashionHub</title>
    <?php include 'includes/head.php'; ?>
    <link rel="stylesheet" href="styles/settings.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="settings-page">
        <div class="container">
            <div class="page-header">
                <div class="breadcrumb">
                    <a href="index.html">Início</a>
                    <span>/</span>
                    <a href="profile.php">Meu Perfil</a>
                    <span>/</span>
                    <span>Configurações</span>
                </div>
                <h1>Configurações</h1>
            </div>
            
            <div class="settings-container">
                <!-- Sidebar -->
                <aside class="settings-sidebar">
                    <nav class="settings-nav">
                        <a href="#general" class="settings-nav-item active">
                            <i class="fas fa-cog"></i>
                            <span>Geral</span>
                        </a>
                        <a href="#privacy" class="settings-nav-item">
                            <i class="fas fa-user-shield"></i>
                            <span>Privacidade</span>
                        </a>
                        <a href="#notifications" class="settings-nav-item">
                            <i class="fas fa-bell"></i>
                            <span>Notificações</span>
                        </a>
                        <a href="#payment" class="settings-nav-item">
                            <i class="fas fa-credit-card"></i>
                            <span>Pagamentos</span>
                        </a>
                        <a href="#security" class="settings-nav-item">
                            <i class="fas fa-shield-alt"></i>
                            <span>Segurança</span>
                        </a>
                        <a href="#sessions" class="settings-nav-item">
                            <i class="fas fa-desktop"></i>
                            <span>Sessões</span>
                        </a>
                        <a href="#language" class="settings-nav-item">
                            <i class="fas fa-language"></i>
                            <span>Idioma</span>
                        </a>
                        <a href="#data" class="settings-nav-item">
                            <i class="fas fa-database"></i>
                            <span>Dados</span>
                        </a>
                    </nav>
                    
                    <div class="account-status">
                        <h4>Status da Conta</h4>
                        <div class="status-indicator verified">
                            <i class="fas fa-check-circle"></i>
                            <span>Email verificado</span>
                        </div>
                        <div class="status-indicator <?php echo isset($_SESSION['two_factor_enabled']) && $_SESSION['two_factor_enabled'] ? 'verified' : 'unverified'; ?>">
                            <i class="fas fa-<?php echo isset($_SESSION['two_factor_enabled']) && $_SESSION['two_factor_enabled'] ? 'check' : 'times'; ?>-circle"></i>
                            <span>Autenticação 2 fatores</span>
                        </div>
                        <div class="status-indicator">
                            <i class="fas fa-calendar-check"></i>
                            <span>Membro desde <?php echo date('d/m/Y', strtotime($_SESSION['created_at'] ?? 'now')); ?></span>
                        </div>
                    </div>
                </aside>
                
                <!-- Main Content -->
                <main class="settings-content">
                    <!-- Configurações Gerais -->
                    <section id="general" class="settings-section active">
                        <div class="section-header">
                            <h2>Configurações Gerais</h2>
                        </div>
                        
                        <form id="generalSettingsForm">
                            <div class="form-group">
                                <label>Nome de exibição</label>
                                <input type="text" id="displayName" 
                                       value="<?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?>"
                                       placeholder="Como você gostaria de ser chamado?">
                            </div>
                            
                            <div class="form-group">
                                <label>Email principal</label>
                                <input type="email" id="primaryEmail" 
                                       value="<?php echo htmlspecialchars($_SESSION['email'] ?? ''); ?>"
                                       readonly>
                                <button type="button" class="btn-small btn-outline" id="changeEmailBtn">
                                    Alterar Email
                                </button>
                            </div>
                            
                            <div class="form-group">
                                <label>Telefone principal</label>
                                <input type="tel" id="primaryPhone" 
                                       value="<?php echo htmlspecialchars($_SESSION['phone'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label>Fuso horário</label>
                                <select id="timezone">
                                    <option value="Africa/Luanda" selected>Luanda, Angola (GMT+1)</option>
                                    <option value="Africa/Maputo">Maputo, Moçambique (GMT+2)</option>
                                    <option value="Europe/Lisbon">Lisboa, Portugal (GMT+0/+1)</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>Formato de data</label>
                                <select id="dateFormat">
                                    <option value="dd/mm/yyyy" selected>DD/MM/YYYY</option>
                                    <option value="mm/dd/yyyy">MM/DD/YYYY</option>
                                    <option value="yyyy-mm-dd">YYYY-MM-DD</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>Formato de hora</label>
                                <select id="timeFormat">
                                    <option value="24" selected>24 horas</option>
                                    <option value="12">12 horas</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>Moeda padrão</label>
                                <select id="currency">
                                    <option value="AOA" selected>Kwanza Angolano (Kz)</option>
                                    <option value="MZN">Metical Moçambicano (MT)</option>
                                    <option value="EUR">Euro (€)</option>
                                    <option value="USD">Dólar Americano ($)</option>
                                </select>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" class="btn-primary">Salvar Alterações</button>
                            </div>
                        </form>
                    </section>
                    
                    <!-- Privacidade -->
                    <section id="privacy" class="settings-section">
                        <div class="section-header">
                            <h2>Configurações de Privacidade</h2>
                        </div>
                        
                        <form id="privacySettingsForm">
                            <div class="privacy-option">
                                <div class="option-header">
                                    <h4>Perfil público</h4>
                                    <label class="switch">
                                        <input type="checkbox" id="publicProfile" 
                                               <?php echo ($preferences['public_profile'] ?? false) ? 'checked' : ''; ?>>
                                        <span class="slider"></span>
                                    </label>
                                </div>
                                <p class="option-description">
                                    Permite que outros usuários vejam seu perfil, lista de desejos e avaliações.
                                </p>
                            </div>
                            
                            <div class="privacy-option">
                                <div class="option-header">
                                    <h4>Mostrar atividade recente</h4>
                                    <label class="switch">
                                        <input type="checkbox" id="showActivity" 
                                               <?php echo ($preferences['show_activity'] ?? true) ? 'checked' : ''; ?>>
                                        <span class="slider"></span>
                                    </label>
                                </div>
                                <p class="option-description">
                                    Mostra suas compras e atividades recentes para seus seguidores.
                                </p>
                            </div>
                            
                            <div class="privacy-option">
                                <div class="option-header">
                                    <h4>Permitir mensagens diretas</h4>
                                    <label class="switch">
                                        <input type="checkbox" id="allowDirectMessages" 
                                               <?php echo ($preferences['allow_direct_messages'] ?? true) ? 'checked' : ''; ?>>
                                        <span class="slider"></span>
                                    </label>
                                </div>
                                <p class="option-description">
                                    Permite que outros usuários enviem mensagens diretas para você.
                                </p>
                            </div>
                            
                            <div class="privacy-option">
                                <div class="option-header">
                                    <h4>Exibir email publicamente</h4>
                                    <label class="switch">
                                        <input type="checkbox" id="showEmail" 
                                               <?php echo ($preferences['show_email'] ?? false) ? 'checked' : ''; ?>>
                                        <span class="slider"></span>
                                    </label>
                                </div>
                                <p class="option-description">
                                    Mostra seu endereço de email em seu perfil público.
                                </p>
                            </div>
                            
                            <div class="privacy-option">
                                <div class="option-header">
                                    <h4>Indexar no Google</h4>
                                    <label class="switch">
                                        <input type="checkbox" id="allowIndexing" 
                                               <?php echo ($preferences['allow_indexing'] ?? true) ? 'checked' : ''; ?>>
                                        <span class="slider"></span>
                                    </label>
                                </div>
                                <p class="option-description">
                                    Permite que mecanismos de busca indexem seu perfil público.
                                </p>
                            </div>
                            
                            <div class="form-group">
                                <label>Quem pode ver suas listas de desejos?</label>
                                <select id="wishlistVisibility">
                                    <option value="public" <?php echo ($preferences['wishlist_visibility'] ?? 'public') === 'public' ? 'selected' : ''; ?>>Público (todos podem ver)</option>
                                    <option value="friends" <?php echo ($preferences['wishlist_visibility'] ?? 'public') === 'friends' ? 'selected' : ''; ?>>Apenas amigos</option>
                                    <option value="private" <?php echo ($preferences['wishlist_visibility'] ?? 'public') === 'private' ? 'selected' : ''; ?>>Privado (somente você)</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>Quem pode ver suas avaliações?</label>
                                <select id="reviewsVisibility">
                                    <option value="public" <?php echo ($preferences['reviews_visibility'] ?? 'public') === 'public' ? 'selected' : ''; ?>>Público (todos podem ver)</option>
                                    <option value="anonymous" <?php echo ($preferences['reviews_visibility'] ?? 'public') === 'anonymous' ? 'selected' : ''; ?>>Anônimo (sem seu nome)</option>
                                    <option value="private" <?php echo ($preferences['reviews_visibility'] ?? 'public') === 'private' ? 'selected' : ''; ?>>Privado (somente você)</option>
                                </select>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" class="btn-primary">Salvar Configurações</button>
                            </div>
                        </form>
                    </section>
                    
                    <!-- Métodos de Pagamento -->
                    <section id="payment" class="settings-section">
                        <div class="section-header">
                            <h2>Métodos de Pagamento</h2>
                            <button class="btn-primary" id="addPaymentMethodBtn">
                                <i class="fas fa-plus"></i> Adicionar Método
                            </button>
                        </div>
                        
                        <div class="payment-methods-list">
                            <?php if (empty($payment_methods)): ?>
                            <div class="empty-state">
                                <i class="fas fa-credit-card"></i>
                                <h3>Nenhum método de pagamento</h3>
                                <p>Adicione um método de pagamento para compras mais rápidas</p>
                            </div>
                            <?php else: ?>
                                <?php foreach ($payment_methods as $method): ?>
                                <div class="payment-method-card">
                                    <div class="method-icon">
                                        <?php if ($method['type'] === 'card'): ?>
                                        <i class="fas fa-credit-card"></i>
                                        <?php elseif ($method['type'] === 'mpesa'): ?>
                                        <i class="fas fa-mobile-alt"></i>
                                        <?php elseif ($method['type'] === 'emola'): ?>
                                        <i class="fas fa-wallet"></i>
                                        <?php elseif ($method['type'] === 'bank'): ?>
                                        <i class="fas fa-university"></i>
                                        <?php else: ?>
                                        <i class="fas fa-money-bill-wave"></i>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="method-details">
                                        <h4>
                                            <?php echo htmlspecialchars($method['name']); ?>
                                            <?php if ($method['is_default']): ?>
                                            <span class="default-badge">Principal</span>
                                            <?php endif; ?>
                                        </h4>
                                        <p>
                                            <?php if ($method['type'] === 'card'): ?>
                                            Cartão terminado em <?php echo substr($method['card_number'], -4); ?>
                                            <?php elseif ($method['type'] === 'mpesa'): ?>
                                            M-Pesa: <?php echo htmlspecialchars($method['phone_number']); ?>
                                            <?php elseif ($method['type'] === 'emola'): ?>
                                            e-Mola: <?php echo htmlspecialchars($method['account_number']); ?>
                                            <?php elseif ($method['type'] === 'bank'): ?>
                                            Banco: <?php echo htmlspecialchars($method['bank_name']); ?>
                                            <?php else: ?>
                                            Pagamento na entrega
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                    
                                    <div class="method-actions">
                                        <?php if (!$method['is_default']): ?>
                                        <button class="btn-small btn-outline set-default-method" 
                                                data-id="<?php echo $method['id']; ?>">
                                            Tornar Principal
                                        </button>
                                        <?php endif; ?>
                                        <button class="btn-small btn-outline edit-method" 
                                                data-id="<?php echo $method['id']; ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn-small btn-outline remove-method" 
                                                data-id="<?php echo $method['id']; ?>">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        
                        <div class="security-note">
                            <i class="fas fa-shield-alt"></i>
                            <p>Suas informações de pagamento são armazenadas de forma segura e criptografada.</p>
                        </div>
                    </section>
                    
                    <!-- Sessões Ativas -->
                    <section id="sessions" class="settings-section">
                        <div class="section-header">
                            <h2>Sessões Ativas</h2>
                            <button class="btn-outline" id="logoutAllBtn">
                                <i class="fas fa-sign-out-alt"></i> Sair de Todos os Dispositivos
                            </button>
                        </div>
                        
                        <div class="sessions-list">
                            <?php if (empty($active_sessions)): ?>
                            <div class="empty-state">
                                <i class="fas fa-desktop"></i>
                                <h3>Nenhuma sessão ativa</h3>
                            </div>
                            <?php else: ?>
                                <?php foreach ($active_sessions as $session): ?>
                                <div class="session-card <?php echo $session['id'] === session_id() ? 'current' : ''; ?>">
                                    <div class="session-icon">
                                        <?php if (strpos($session['user_agent'], 'Mobile') !== false): ?>
                                        <i class="fas fa-mobile-alt"></i>
                                        <?php elseif (strpos($session['user_agent'], 'Tablet') !== false): ?>
                                        <i class="fas fa-tablet-alt"></i>
                                        <?php else: ?>
                                        <i class="fas fa-desktop"></i>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="session-details">
                                        <h4>
                                            <?php 
                                            if (strpos($session['user_agent'], 'Chrome') !== false) {
                                                echo 'Google Chrome';
                                            } elseif (strpos($session['user_agent'], 'Firefox') !== false) {
                                                echo 'Mozilla Firefox';
                                            } elseif (strpos($session['user_agent'], 'Safari') !== false) {
                                                echo 'Apple Safari';
                                            } else {
                                                echo 'Navegador Web';
                                            }
                                            ?>
                                            <?php if ($session['id'] === session_id()): ?>
                                            <span class="current-badge">Sessão Atual</span>
                                            <?php endif; ?>
                                        </h4>
                                        
                                        <div class="session-meta">
                                            <p>
                                                <i class="fas fa-map-marker-alt"></i>
                                                <?php echo htmlspecialchars($session['location'] ?? 'Localização desconhecida'); ?>
                                            </p>
                                            <p>
                                                <i class="fas fa-calendar"></i>
                                                Última atividade: <?php echo date('d/m/Y H:i', strtotime($session['last_activity'])); ?>
                                            </p>
                                            <p>
                                                <i class="fas fa-sign-in-alt"></i>
                                                Conectado em: <?php echo date('d/m/Y H:i', strtotime($session['created_at'])); ?>
                                            </p>
                                        </div>
                                    </div>
                                    
                                    <?php if ($session['id'] !== session_id()): ?>
                                    <div class="session-actions">
                                        <button class="btn-small btn-outline logout-session" 
                                                data-id="<?php echo $session['id']; ?>">
                                            <i class="fas fa-sign-out-alt"></i> Sair
                                        </button>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </section>
                    
                    <!-- Gerenciamento de Dados -->
                    <section id="data" class="settings-section">
                        <div class="section-header">
                            <h2>Gerenciamento de Dados</h2>
                        </div>
                        
                        <div class="data-options">
                            <div class="data-option">
                                <div class="option-header">
                                    <h4>Exportar Dados</h4>
                                </div>
                                <p class="option-description">
                                    Baixe uma cópia de todos os seus dados pessoais em formato JSON.
                                </p>
                                <button class="btn-outline" id="exportDataBtn">
                                    <i class="fas fa-download"></i> Exportar Meus Dados
                                </button>
                            </div>
                            
                            <div class="data-option">
                                <div class="option-header">
                                    <h4>Excluir Conta</h4>
                                </div>
                                <p class="option-description">
                                    Excluir permanentemente sua conta e todos os dados associados. Esta ação não pode ser desfeita.
                                </p>
                                <button class="btn-outline danger" id="deleteAccountBtn">
                                    <i class="fas fa-trash"></i> Solicitar Exclusão de Conta
                                </button>
                            </div>
                        </div>
                    </section>
                </main>
            </div>
        </div>
    </div>
    
    <!-- Modais -->
    <div id="addPaymentModal" class="modal">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <h3>Adicionar Método de Pagamento</h3>
            <form id="addPaymentForm">
                <div class="payment-tabs">
                    <button type="button" class="payment-tab active" data-type="card">Cartão</button>
                    <button type="button" class="payment-tab" data-type="mpesa">M-Pesa</button>
                    <button type="button" class="payment-tab" data-type="emola">e-Mola</button>
                    <button type="button" class="payment-tab" data-type="bank">Banco</button>
                </div>
                
                <div class="payment-content" id="cardContent">
                    <div class="form-group">
                        <input type="text" id="cardName" placeholder="Nome no Cartão" required>
                    </div>
                    <div class="form-group">
                        <input type="text" id="cardNumber" placeholder="Número do Cartão" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <input type="text" id="cardExpiry" placeholder="MM/AA" required>
                        </div>
                        <div class="form-group">
                            <input type="text" id="cardCVC" placeholder="CVC" required>
                        </div>
                    </div>
                </div>
                
                <div class="payment-content" id="mpesaContent" style="display: none;">
                    <div class="form-group">
                        <input type="tel" id="mpesaPhone" placeholder="Número M-Pesa" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="checkbox">
                        <input type="checkbox" id="setAsDefaultPayment">
                        <span>Definir como método de pagamento principal</span>
                    </label>
                </div>
                
                <div class="modal-actions">
                    <button type="button" class="btn-outline cancel-btn">Cancelar</button>
                    <button type="submit" class="btn-primary">Salvar Método</button>
                </div>
            </form>
        </div>
    </div>
    
    <div id="deleteAccountModal" class="modal">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <h3>Confirmar Exclusão de Conta</h3>
            <div class="warning-message">
                <i class="fas fa-exclamation-triangle"></i>
                <p><strong>Atenção:</strong> Esta ação é permanente e não pode ser desfeita.</p>
            </div>
            
            <form id="deleteAccountForm">
                <div class="form-group">
                    <label>Para confirmar, digite "DELETE" abaixo:</label>
                    <input type="text" id="confirmDelete" placeholder="Digite DELETE" required>
                </div>
                
                <div class="form-group">
                    <label>Motivo da exclusão (opcional):</label>
                    <select id="deleteReason">
                        <option value="">Selecione um motivo</option>
                        <option value="privacy">Preocupações com privacidade</option>
                        <option value="service">Não estou satisfeito com o serviço</option>
                        <option value="duplicate">Tenho outra conta</option>
                        <option value="other">Outro</option>
                    </select>
                    <textarea id="deleteComments" rows="3" placeholder="Comentários adicionais..."></textarea>
                </div>
                
                <div class="form-group">
                    <label class="checkbox">
                        <input type="checkbox" id="deleteConfirm" required>
                        <span>Eu entendo que todos os meus dados serão permanentemente excluídos</span>
                    </label>
                </div>
                
                <div class="modal-actions">
                    <button type="button" class="btn-outline cancel-btn">Cancelar</button>
                    <button type="submit" class="btn-primary danger">Confirmar Exclusão</button>
                </div>
            </form>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script src="scripts/settings.js"></script>
    <script>
        $(document).ready(function() {
            // Inicializar configurações
            initSettings();
        });
    </script>
</body>
</html>