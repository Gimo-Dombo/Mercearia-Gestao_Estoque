<?php
require_once 'db.php';
$mysqli->set_charset("utf8mb4");

$success = '';
$error = '';

// Processar formulário de contato
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);
    
    // Validação simples
    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        $error = "Por favor, preencha todos os campos";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Por favor, insira um email válido";
    } else {
        // Simular envio de email (em produção, enviaria email real)
        $to = "contato@merceariadombo.com";
        $headers = "From: $email\r\n";
        $headers .= "Reply-To: $email\r\n";
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        
        $emailBody = "Nome: $name\n";
        $emailBody .= "Email: $email\n\n";
        $emailBody .= "Assunto: $subject\n\n";
        $emailBody .= "Mensagem:\n$message";
        
        // Em produção, usaria mail() ou biblioteca de email
        // mail($to, $subject, $emailBody, $headers);
        
        // Registrar no banco de dados
        $query = "INSERT INTO contatos (nome, email, assunto, mensagem, data_contato) VALUES (?, ?, ?, ?, NOW())";
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param("ssss", $name, $email, $subject, $message);
        
        if ($stmt->execute()) {
            $success = "Sua mensagem foi enviada com sucesso! Entraremos em contato em breve.";
        } else {
            $error = "Ocorreu um erro ao enviar sua mensagem. Por favor, tente novamente mais tarde.";
        }
    }
}

$mysqli->close();

// Informações de contato (simuladas)
$contactInfo = [
    'address' => 'Rua Comercial, 123 - Centro, Cidade - Estado',
    'phone' => '(00) 1234-5678',
    'email' => 'contato@merceariadombo.com',
    'hours' => 'Segunda a Sexta: 8h às 18h<br>Sábado: 8h às 13h',
    'social' => [
        ['icon' => 'fab fa-facebook', 'url' => '#', 'name' => 'Facebook'],
        ['icon' => 'fab fa-instagram', 'url' => '#', 'name' => 'Instagram'],
        ['icon' => 'fab fa-whatsapp', 'url' => '#', 'name' => 'WhatsApp']
    ]
];
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contato - Mercearia Dombo</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4361ee;
            --primary-dark: #3a0ca3;
            --primary-light: #4895ef;
            --secondary-color: #f72585;
            --light-color: #f8f9fa;
            --white: #ffffff;
            --dark-color: #212529;
            --gray-color: #6c757d;
            --border-radius: 12px;
            --box-shadow: 0 10px 20px rgba(0,0,0,0.1);
            --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background-color: var(--light-color);
            color: var(--dark-color);
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        header {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: var(--white);
            padding: 20px;
            border-radius: var(--border-radius);
            margin-bottom: 20px;
            box-shadow: var(--box-shadow);
        }

        header h1 {
            font-size: 2.2rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        header h1 i {
            font-size: 1.8rem;
        }

        .contact-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }

        @media (max-width: 768px) {
            .contact-container {
                grid-template-columns: 1fr;
            }
        }

        .contact-info {
            background-color: var(--white);
            padding: 30px;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
        }

        .contact-info h2 {
            color: var(--primary-dark);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--primary-light);
        }

        .info-item {
            display: flex;
            align-items: flex-start;
            gap: 15px;
            margin-bottom: 20px;
        }

        .info-item i {
            font-size: 1.2rem;
            color: var(--primary-color);
            margin-top: 3px;
        }

        .info-content h3 {
            margin-bottom: 5px;
            color: var(--primary-dark);
        }

        .social-links {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }

        .social-link {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background-color: var(--primary-color);
            color: white;
            border-radius: 50%;
            transition: var(--transition);
        }

        .social-link:hover {
            background-color: var(--primary-dark);
            transform: translateY(-3px);
        }

        .contact-form {
            background-color: var(--white);
            padding: 30px;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
        }

        .contact-form h2 {
            color: var(--primary-dark);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--primary-light);
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
        }

        input, textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: var(--border-radius);
            font-size: 1rem;
            transition: var(--transition);
        }

        textarea {
            min-height: 150px;
            resize: vertical;
        }

        input:focus, textarea:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.2);
        }

        button {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: var(--border-radius);
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
        }

        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: var(--border-radius);
        }

        .success {
            background-color: rgba(40, 167, 69, 0.2);
            color: #28a745;
            border: 1px solid #28a745;
        }

        .error {
            background-color: rgba(220, 53, 69, 0.2);
            color: #dc3545;
            border: 1px solid #dc3545;
        }

        .map-container {
            margin-top: 30px;
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--box-shadow);
        }

        .map-container iframe {
            width: 100%;
            height: 400px;
            border: none;
        }

        footer {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: var(--white);
            padding: 15px 20px;
            border-radius: var(--border-radius);
            text-align: center;
            box-shadow: var(--box-shadow);
            margin-top: 20px;
        }

        .back-btn {
            display: inline-block;
            margin-top: 20px;
            background-color: var(--primary-color);
            color: white;
            padding: 10px 20px;
            border-radius: 50px;
            text-decoration: none;
            transition: var(--transition);
        }

        .back-btn:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1><i class="fas fa-envelope"></i> Fale Conosco</h1>
        </header>
        
        <main>
            <div class="contact-container">
                <div class="contact-info">
                    <h2><i class="fas fa-info-circle"></i> Informações de Contato</h2>
                    
                    <div class="info-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <div class="info-content">
                            <h3>Endereço</h3>
                            <p><?= htmlspecialchars($contactInfo['address']) ?></p>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <i class="fas fa-phone-alt"></i>
                        <div class="info-content">
                            <h3>Telefone</h3>
                            <p><?= htmlspecialchars($contactInfo['phone']) ?></p>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <i class="fas fa-envelope"></i>
                        <div class="info-content">
                            <h3>Email</h3>
                            <p><?= htmlspecialchars($contactInfo['email']) ?></p>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <i class="fas fa-clock"></i>
                        <div class="info-content">
                            <h3>Horário de Funcionamento</h3>
                            <p><?= $contactInfo['hours'] ?></p>
                        </div>
                    </div>
                    
                    <h3 style="margin-top: 30px;">Nos siga nas redes sociais</h3>
                    <div class="social-links">
                        <?php foreach ($contactInfo['social'] as $social): ?>
                            <a href="<?= htmlspecialchars($social['url']) ?>" class="social-link" title="<?= htmlspecialchars($social['name']) ?>">
                                <i class="<?= htmlspecialchars($social['icon']) ?>"></i>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <div class="contact-form">
                    <h2><i class="fas fa-paper-plane"></i> Envie uma Mensagem</h2>
                    
                    <?php if (!empty($success)): ?>
                        <div class="message success">
                            <i class="fas fa-check-circle"></i> <?= $success ?>
                        </div>
                    <?php elseif (!empty($error)): ?>
                        <div class="message error">
                            <i class="fas fa-exclamation-circle"></i> <?= $error ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <div class="form-group">
                            <label for="name">Seu Nome</label>
                            <input type="text" id="name" name="name" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Seu Email</label>
                            <input type="email" id="email" name="email" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="subject">Assunto</label>
                            <input type="text" id="subject" name="subject" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="message">Mensagem</label>
                            <textarea id="message" name="message" required></textarea>
                        </div>
                        
                        <button type="submit">
                            <i class="fas fa-paper-plane"></i> Enviar Mensagem
                        </button>
                    </form>
                </div>
            </div>
            
            <div class="map-container">
                <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d12345.678901234567!2d-46.12345678901234!3d-23.123456789012345!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zMjPCsDA3JzI0LjQiUyA0NsKwMDcnMjQuNCJX!5e0!3m2!1spt-BR!2sbr!4v1234567890123!5m2!1spt-BR!2sbr" allowfullscreen="" loading="lazy"></iframe>
            </div>
            
            <a href="index02b.php" class="back-btn"><i class="fas fa-arrow-left"></i> Voltar à Página Inicial</a>
        </main>
        
        <footer>
            <p>&copy; <?= date('Y') ?> Mercearia Dombo. Todos os direitos reservados.</p>
        </footer>
    </div>
</body>
</html>