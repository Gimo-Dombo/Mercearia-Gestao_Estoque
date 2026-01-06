<?php
require_once 'db.php';
$mysqli->set_charset("utf8mb4");

// Obter informações sobre a empresa (simulado)
$aboutInfo = [
    'title' => 'Nossa História',
    'content' => 'A Mercearia Dombo foi fundada em 1995 com o objetivo de fornecer produtos de qualidade para a comunidade local. Ao longo dos anos, nos tornamos referência em atendimento personalizado e variedade de produtos.',
    'mission' => 'Oferecer produtos de qualidade com preços justos, mantendo o atendimento familiar que sempre nos caracterizou.',
    'values' => ['Qualidade', 'Integridade', 'Atendimento Personalizado', 'Responsabilidade Social'],
    'team' => [
        ['name' => 'Carlos Dombo', 'role' => 'Fundador', 'photo' => 'assets/team1.jpg'],
        ['name' => 'Maria Dombo', 'role' => 'Gerente', 'photo' => 'assets/team2.jpg'],
        ['name' => 'João Silva', 'role' => 'Atendente', 'photo' => 'assets/team3.jpg']
    ]
];

$mysqli->close();
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sobre Nós - Mercearia Dombo</title>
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

        .about-section {
            background-color: var(--white);
            padding: 30px;
            border-radius: var(--border-radius);
            margin-bottom: 20px;
            box-shadow: var(--box-shadow);
        }

        .about-section h2 {
            color: var(--primary-dark);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--primary-light);
        }

        .about-content {
            margin-bottom: 30px;
        }

        .mission-vision {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }

        @media (max-width: 768px) {
            .mission-vision {
                grid-template-columns: 1fr;
            }
        }

        .card {
            background-color: var(--light-color);
            padding: 20px;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            transition: var(--transition);
        }

        .card:hover {
            transform: translateY(-5px);
        }

        .card h3 {
            color: var(--primary-color);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card h3 i {
            font-size: 1.2rem;
        }

        .values-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }

        .value-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px;
            background-color: rgba(67, 97, 238, 0.1);
            border-radius: var(--border-radius);
        }

        .value-item i {
            color: var(--primary-color);
        }

        .team-section {
            margin-top: 40px;
        }

        .team-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 25px;
            margin-top: 20px;
        }

        .team-member {
            background-color: var(--white);
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--box-shadow);
            transition: var(--transition);
            text-align: center;
        }

        .team-member:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        }

        .team-photo {
            width: 100%;
            height: 250px;
            object-fit: cover;
        }

        .team-info {
            padding: 20px;
        }

        .team-info h3 {
            color: var(--primary-dark);
            margin-bottom: 5px;
        }

        .team-info p {
            color: var(--gray-color);
            font-size: 0.9rem;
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
            <h1><i class="fas fa-store"></i> Sobre a Mercearia Dombo</h1>
        </header>
        
        <main>
            <section class="about-section">
                <h2><i class="fas fa-history"></i> <?= htmlspecialchars($aboutInfo['title']) ?></h2>
                <div class="about-content">
                    <p><?= nl2br(htmlspecialchars($aboutInfo['content'])) ?></p>
                </div>
                
                <div class="mission-vision">
                    <div class="card">
                        <h3><i class="fas fa-bullseye"></i> Nossa Missão</h3>
                        <p><?= htmlspecialchars($aboutInfo['mission']) ?></p>
                    </div>
                    
                    <div class="card">
                        <h3><i class="fas fa-star"></i> Nossos Valores</h3>
                        <div class="values-list">
                            <?php foreach ($aboutInfo['values'] as $value): ?>
                                <div class="value-item">
                                    <i class="fas fa-check-circle"></i>
                                    <span><?= htmlspecialchars($value) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <div class="team-section">
                    <h2><i class="fas fa-users"></i> Nossa Equipe</h2>
                    <div class="team-grid">
                        <?php foreach ($aboutInfo['team'] as $member): ?>
                            <div class="team-member">
                                <img src="<?= htmlspecialchars($member['photo']) ?>" alt="<?= htmlspecialchars($member['name']) ?>" class="team-photo" onerror="this.src='assets/no-image.svg'">
                                <div class="team-info">
                                    <h3><?= htmlspecialchars($member['name']) ?></h3>
                                    <p><?= htmlspecialchars($member['role']) ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <a href="index02b.php" class="back-btn"><i class="fas fa-arrow-left"></i> Voltar à Página Inicial</a>
            </section>
        </main>
        
        <footer>
            <p>&copy; <?= date('Y') ?> Mercearia Dombo. Todos os direitos reservados.</p>
        </footer>
    </div>
</body>
</html>