<?php
// api/users/register-seller.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$data = json_decode(file_get_contents("php://input"), true);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    exit();
}

// Validação dos dados
$errors = [];

// Validar todos os campos obrigatórios
$required_fields = [
    'store_name', 'first_name', 'last_name', 'email', 'phone', 
    'country', 'category', 'tax_id', 'password'
];

foreach ($required_fields as $field) {
    if (empty($data[$field])) {
        $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' é obrigatório';
    }
}

// Validações específicas
if (empty($errors['store_name'])) {
    if (strlen($data['store_name']) < 3) {
        $errors['store_name'] = 'Nome da loja deve ter pelo menos 3 caracteres';
    } elseif (strlen($data['store_name']) > 100) {
        $errors['store_name'] = 'Nome da loja muito longo';
    }
}

if (empty($errors['first_name']) && strlen($data['first_name']) < 2) {
    $errors['first_name'] = 'Nome deve ter pelo menos 2 caracteres';
}

if (empty($errors['last_name']) && strlen($data['last_name']) < 2) {
    $errors['last_name'] = 'Sobrenome deve ter pelo menos 2 caracteres';
}

if (empty($errors['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Email inválido';
}

if (empty($errors['email'])) {
    // Verificar se email já existe
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $data['email']);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $errors['email'] = 'Email já cadastrado';
    }
    $stmt->close();
}

if (empty($errors['phone']) && !preg_match('/^\+?[\d\s-]{10,}$/', $data['phone'])) {
    $errors['phone'] = 'Telefone inválido';
}

if (empty($errors['store_name'])) {
    // Verificar se nome da loja já existe
    $stmt = $db->prepare("SELECT id FROM seller_stores WHERE store_name = ?");
    $stmt->bind_param("s", $data['store_name']);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $errors['store_name'] = 'Nome da loja já existe';
    }
    $stmt->close();
}

if (empty($errors['tax_id'])) {
    // Verificar se NIF/BI já está registrado
    $stmt = $db->prepare("SELECT id FROM seller_stores WHERE tax_id = ?");
    $stmt->bind_param("s", $data['tax_id']);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $errors['tax_id'] = 'NIF/BI já registrado';
    }
    $stmt->close();
}

if (empty($errors['password']) && strlen($data['password']) < 8) {
    $errors['password'] = 'Senha deve ter pelo menos 8 caracteres';
} elseif (!empty($data['password'])) {
    if (!preg_match('/[A-Z]/', $data['password'])) {
        $errors['password'] = 'Senha deve conter pelo menos uma letra maiúscula';
    }
    if (!preg_match('/[a-z]/', $data['password'])) {
        $errors['password'] = 'Senha deve conter pelo menos uma letra minúscula';
    }
    if (!preg_match('/[0-9]/', $data['password'])) {
        $errors['password'] = 'Senha deve conter pelo menos um número';
    }
}

if ($data['password'] !== $data['confirm_password']) {
    $errors['confirm_password'] = 'As senhas não coincidem';
}

if (empty($data['accept_terms'])) {
    $errors['accept_terms'] = 'Você deve aceitar o contrato do vendedor';
}

// Se houver erros, retornar
if (!empty($errors)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Erro de validação', 'errors' => $errors]);
    exit();
}

// Gerar slug único para a loja
$store_slug = $this->generateStoreSlug($db, $data['store_name']);

// Hash da senha
$password_hash = password_hash($data['password'], PASSWORD_DEFAULT);

// Gerar token de verificação
$verification_token = bin2hex(random_bytes(32));
$verification_expires = date('Y-m-d H:i:s', strtotime('+24 hours'));

// Iniciar transação
$db->begin_transaction();

try {
    // Inserir usuário vendedor
    $stmt = $db->prepare("INSERT INTO users (first_name, last_name, email, phone, password_hash, verification_token, verification_expires, user_type, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'seller', NOW())");
    
    $stmt->bind_param("sssssss", 
        $data['first_name'],
        $data['last_name'],
        $data['email'],
        $data['phone'],
        $password_hash,
        $verification_token,
        $verification_expires
    );
    
    if (!$stmt->execute()) {
        throw new Exception('Erro ao criar usuário: ' . $db->error);
    }
    
    $user_id = $stmt->insert_id;
    $stmt->close();
    
    // Criar loja do vendedor
    $store_stmt = $db->prepare("INSERT INTO seller_stores (user_id, store_name, store_slug, category, country, tax_id, status, commission_rate, created_at) VALUES (?, ?, ?, ?, ?, ?, 'pending_approval', 10.00, NOW())");
    
    $store_stmt->bind_param("isssss",
        $user_id,
        $data['store_name'],
        $store_slug,
        $data['category'],
        $data['country'],
        $data['tax_id']
    );
    
    if (!$store_stmt->execute()) {
        throw new Exception('Erro ao criar loja: ' . $db->error);
    }
    
    $store_id = $store_stmt->insert_id;
    $store_stmt->close();
    
    // Criar perfil do vendedor
    $profile_stmt = $db->prepare("INSERT INTO seller_profiles (user_id, store_id, created_at) VALUES (?, ?, NOW())");
    $profile_stmt->bind_param("ii", $user_id, $store_id);
    $profile_stmt->execute();
    $profile_stmt->close();
    
    // Criar perfil do usuário
    $user_profile_stmt = $db->prepare("INSERT INTO user_profiles (user_id, preferences, created_at) VALUES (?, ?, NOW())");
    $preferences = json_encode([
        'email_notifications' => true,
        'push_notifications' => true,
        'marketing_emails' => true,
        'seller_notifications' => true
    ]);
    $user_profile_stmt->bind_param("is", $user_id, $preferences);
    $user_profile_stmt->execute();
    $user_profile_stmt->close();
    
    // Criar diretório para a loja
    $upload_dir = "../../assets/uploads/stores/{$store_id}";
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
        mkdir("{$upload_dir}/products", 0777, true);
        mkdir("{$upload_dir}/logo", 0777, true);
        mkdir("{$upload_dir}/banner", 0777, true);
        mkdir("{$upload_dir}/documents", 0777, true);
    }
    
    // Registrar atividade
    $activity_stmt = $db->prepare("INSERT INTO activity_logs (user_id, action, entity_type, entity_id, ip_address, user_agent, details, created_at) VALUES (?, 'seller_registered', 'seller_store', ?, ?, ?, ?, NOW())");
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    $details = json_encode(['store_name' => $data['store_name']]);
    $activity_stmt->bind_param("iisss", $user_id, $store_id, $ip_address, $user_agent, $details);
    $activity_stmt->execute();
    $activity_stmt->close();
    
    // Notificar administradores
    $this->notifyAdmins($db, $user_id, $store_id, $data['store_name']);
    
    // Enviar email de confirmação
    $this->sendSellerConfirmationEmail($data['email'], $data['first_name'], $data['store_name'], $verification_token);
    
    // Gerar token JWT
    $token_payload = [
        'user_id' => $user_id,
        'email' => $data['email'],
        'user_type' => 'seller',
        'store_id' => $store_id
    ];
    
    $jwt_token = base64_encode(json_encode($token_payload));
    
    // Commit da transação
    $db->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Cadastro de vendedor realizado com sucesso! Aguarde aprovação.',
        'token' => $jwt_token,
        'user' => [
            'id' => $user_id,
            'name' => $data['first_name'] . ' ' . $data['last_name'],
            'email' => $data['email'],
            'store_name' => $data['store_name'],
            'store_slug' => $store_slug,
            'user_type' => 'seller',
            'store_status' => 'pending_approval'
        ],
        'redirect' => 'vendor/waiting-approval.php'
    ]);
    
} catch (Exception $e) {
    $db->rollback();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro ao processar cadastro: ' . $e->getMessage()]);
}

// Funções auxiliares
function generateStoreSlug($db, $store_name) {
    $slug = strtolower(preg_replace('/[^A-Za-z0-9-]+/', '-', $store_name));
    $original_slug = $slug;
    $counter = 1;
    
    while (true) {
        $stmt = $db->prepare("SELECT id FROM seller_stores WHERE store_slug = ?");
        $stmt->bind_param("s", $slug);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows === 0) {
            $stmt->close();
            break;
        }
        
        $slug = $original_slug . '-' . $counter;
        $counter++;
        $stmt->close();
    }
    
    return $slug;
}

function notifyAdmins($db, $user_id, $store_id, $store_name) {
    $admin_stmt = $db->prepare("SELECT id, email FROM users WHERE user_type = 'admin' AND is_active = 1");
    $admin_stmt->execute();
    $admin_result = $admin_stmt->get_result();
    
    while ($admin = $admin_result->fetch_assoc()) {
        // Criar notificação
        $notification_stmt = $db->prepare("INSERT INTO admin_notifications (admin_id, type, title, message, data, is_read, created_at) VALUES (?, 'new_seller', 'Novo Vendedor Registrado', ?, ?, 0, NOW())");
        $notification_data = json_encode([
            'store_name' => $store_name,
            'seller_id' => $user_id,
            'store_id' => $store_id,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        $notification_message = "Novo vendedor registrado: " . $store_name;
        $notification_stmt->bind_param("iss", $admin['id'], $notification_message, $notification_data);
        $notification_stmt->execute();
        $notification_stmt->close();
        
        // Enviar email para admin (opcional)
        $this->sendAdminNotificationEmail($admin['email'], $store_name, $user_id);
    }
    $admin_stmt->close();
}

function sendSellerConfirmationEmail($email, $name, $store_name, $verification_token) {
    $verification_link = "https://fashionhub.com/verify-email?token=" . urlencode($verification_token) . "&type=seller";
    
    $subject = "Confirmação de Cadastro - FashionHub Vendedor";
    
    $message = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background-color: #4ecdc4; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
            .content { background-color: #f9f9f9; padding: 30px; border-radius: 0 0 8px 8px; }
            .button { display: inline-block; background-color: #4ecdc4; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; font-weight: bold; }
            .footer { margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd; color: #666; font-size: 12px; }
            .status { background-color: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 4px; margin: 20px 0; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>Cadastro de Vendedor Recebido!</h1>
            </div>
            <div class="content">
                <h2>Olá, ' . htmlspecialchars($name) . '!</h2>
                <p>Obrigado por se cadastrar como vendedor no FashionHub.</p>
                
                <div class="status">
                    <h3>Status da Sua Loja</h3>
                    <p><strong>Nome da loja:</strong> ' . htmlspecialchars($store_name) . '</p>
                    <p><strong>Status atual:</strong> <span style="color: #f39c12;">Aguardando Aprovação</span></p>
                    <p>Nossa equipe analisará seu cadastro em até 48 horas úteis.</p>
                </div>
                
                <p>Para ativar sua conta de vendedor, primeiro verifique seu email:</p>
                <p style="text-align: center; margin: 30px 0;">
                    <a href="' . $verification_link . '" class="button">Verificar Email</a>
                </p>
                
                <p><strong>Próximos passos:</strong></p>
                <ol>
                    <li>Verifique seu email (link acima)</li>
                    <li>Aguarde a análise da nossa equipe</li>
                    <li>Receba a confirmação de aprovação</li>
                    <li>Configure sua loja e comece a vender!</li>
                </ol>
                
                <p><strong>Documentação necessária (se ainda não enviou):</strong></p>
                <ul>
                    <li>Documento de identificação (BI, passaporte)</li>
                    <li>NIF válido</li>
                    <li>Comprovativo de atividade comercial (se aplicável)</li>
                </ul>
                
                <p>Atenciosamente,<br><strong>Equipe FashionHub - Área do Vendedor</strong></p>
            </div>
            <div class="footer">
                <p>© ' . date('Y') . ' FashionHub. Todos os direitos reservados.</p>
                <p>Este email foi enviado para ' . htmlspecialchars($email) . '</p>
                <p><a href="https://fashionhub.com/vendor/terms">Contrato do Vendedor</a> | <a href="https://fashionhub.com/privacy">Política de Privacidade</a></p>
            </div>
        </div>
    </body>
    </html>';

    // Headers do email
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: FashionHub Vendedor <vendedores@fashionhub.com>\r\n";
    $headers .= "Reply-To: suporte-vendedor@fashionhub.com\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();

    // Em produção, usar PHPMailer
    // mail($email, $subject, $message, $headers);
    
    error_log("Email de confirmação para vendedor {$email}: {$verification_link}");
    
    // Simular envio em desenvolvimento
    if ($_SERVER['HTTP_HOST'] === 'localhost' || $_SERVER['HTTP_HOST'] === '127.0.0.1') {
        file_put_contents("../../logs/emails/{$email}_seller_confirmation.html", $message);
    }
}

function sendAdminNotificationEmail($admin_email, $store_name, $seller_id) {
    $admin_link = "https://admin.fashionhub.com/sellers/review/{$seller_id}";
    
    $subject = "Novo Vendedor Registrado - Requer Aprovação";
    
    $message = "
    <h2>Novo Vendedor Registrado</h2>
    <p><strong>Loja:</strong> {$store_name}</p>
    <p><strong>ID do Vendedor:</strong> {$seller_id}</p>
    <p><strong>Data/Hora:</strong> " . date('d/m/Y H:i:s') . "</p>
    <p><a href='{$admin_link}'>Revisar Cadastro</a></p>
    ";
    
    // Em produção, enviar email real
    // mail($admin_email, $subject, $message, $headers);
}
?>