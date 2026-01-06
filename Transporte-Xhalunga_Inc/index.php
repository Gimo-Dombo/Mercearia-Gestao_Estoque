<?php
session_start();
include('database.php');

// Buscar informações gerais do sistema
$total_viaturas = 0;
$total_motoristas = 0;
$total_cobradores = 0;
$total_rotas = 0;

// Contar viaturas ativas
$query_viaturas = "SELECT COUNT(*) as total FROM viaturas WHERE status = 'ativo'";
$result_viaturas = mysqli_query($conn, $query_viaturas);
if ($result_viaturas) {
    $row = mysqli_fetch_assoc($result_viaturas);
    $total_viaturas = $row['total'];
}

// Contar motoristas ativos
$query_motoristas = "SELECT COUNT(*) as total FROM motoristas1 WHERE status = 'ativo'";
$result_motoristas = mysqli_query($conn, $query_motoristas);
if ($result_motoristas) {
    $row = mysqli_fetch_assoc($result_motoristas);
    $total_motoristas = $row['total'];
}

// Contar cobradores ativos
$query_cobradores = "SELECT COUNT(*) as total FROM cobradores WHERE status = 'ativo'";
$result_cobradores = mysqli_query($conn, $query_cobradores);
if ($result_cobradores) {
    $row = mysqli_fetch_assoc($result_cobradores);
    $total_cobradores = $row['total'];
}

// Contar rotas ativas
$query_rotas = "SELECT COUNT(*) as total FROM rota WHERE status = 'ativo'";
$result_rotas = mysqli_query($conn, $query_rotas);
if ($result_rotas) {
    $row = mysqli_fetch_assoc($result_rotas);
    $total_rotas = $row['total'];
}

// Buscar algumas viaturas para exibir
$query_viaturas_destaque = "
    SELECT v.*, m.nome as motorista_nome, t.nome as terminal_nome 
    FROM viaturas v 
    LEFT JOIN motoristas1 m ON v.motorista_id = m.id 
    LEFT JOIN terminais t ON v.rota_id = t.id 
    WHERE v.status = 'ativo' 
    ORDER BY v.data_cadastro DESC 
    LIMIT 3
";
$result_viaturas_destaque = mysqli_query($conn, $query_viaturas_destaque);
$viaturas_destaque = [];
if ($result_viaturas_destaque && mysqli_num_rows($result_viaturas_destaque) > 0) {
    while ($row = mysqli_fetch_assoc($result_viaturas_destaque)) {
        $viaturas_destaque[] = $row;
    }
}

// Buscar terminais ativos
$query_terminais = "SELECT * FROM terminais WHERE status = 'ativo' ORDER BY nome LIMIT 6";
$result_terminais = mysqli_query($conn, $query_terminais);
$terminais = [];
if ($result_terminais && mysqli_num_rows($result_terminais) > 0) {
    while ($row = mysqli_fetch_assoc($result_terminais)) {
        $terminais[] = $row;
    }
}

// Buscar informações de estatísticas
$query_estatisticas = "
    SELECT 
        (SELECT COUNT(*) FROM viaturas WHERE status = 'ativo') as total_viaturas,
        (SELECT COUNT(*) FROM motoristas1 WHERE status = 'ativo') as total_motoristas,
        (SELECT COUNT(*) FROM cobradores WHERE status = 'ativo') as total_cobradores,
        (SELECT COUNT(*) FROM rota WHERE status = 'ativo') as total_rotas,
        (SELECT COUNT(*) FROM usuarios WHERE status = 'ativo') as total_usuarios
";
$result_estatisticas = mysqli_query($conn, $query_estatisticas);
$estatisticas = [];
if ($result_estatisticas && mysqli_num_rows($result_estatisticas) > 0) {
    $estatisticas = mysqli_fetch_assoc($result_estatisticas);
}

// Fechar conexão
mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transporte Urbano - Sistema de Gestão</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f5f7fa;
            color: #333;
            line-height: 1.6;
        }
        
        header {
            background: linear-gradient(135deg, #1a73e8, #6c5ce7);
            color: white;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        
        .logo {
            font-size: 1.8rem;
            font-weight: bold;
            display: flex;
            align-items: center;
        }
        
        .logo i {
            margin-right: 10px;
            font-size: 2rem;
        }
        
        nav ul {
            display: flex;
            list-style: none;
        }
        
        nav ul li {
            margin-left: 20px;
        }
        
        nav ul li a {
            color: white;
            text-decoration: none;
            font-weight: 500;
            padding: 5px 10px;
            border-radius: 4px;
            transition: background 0.3s;
        }
        
        nav ul li a:hover {
            background: rgba(255, 255, 255, 0.2);
        }
        
        .btn {
            background-color: #ff9f43;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            transition: background 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn:hover {
            background-color: #f39c12;
        }
        
        .hero {
            background: url('https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80') no-repeat center center/cover;
            height: 500px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            color: white;
            padding: 2rem;
            position: relative;
        }
        
        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
        }
        
        .hero-content {
            position: relative;
            max-width: 800px;
        }
        
        .hero h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        
        .hero p {
            font-size: 1.2rem;
            margin-bottom: 2rem;
        }
        
        .stats-bar {
            background-color: #1a73e8;
            color: white;
            padding: 1.5rem 0;
            text-align: center;
        }
        
        .stats-container {
            display: flex;
            justify-content: space-around;
            max-width: 1200px;
            margin: 0 auto;
            flex-wrap: wrap;
        }
        
        .stat-item {
            padding: 0 1rem;
            text-align: center;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            font-size: 1rem;
            opacity: 0.9;
        }
        
        .voice-assistant {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background-color: #1a73e8;
            color: white;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            cursor: pointer;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
            z-index: 100;
            transition: transform 0.3s;
        }
        
        .voice-assistant:hover {
            transform: scale(1.1);
        }
        
        .voice-assistant i {
            font-size: 24px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        .section-title {
            text-align: center;
            margin-bottom: 3rem;
            color: #2d3436;
        }
        
        .section-title h2 {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }
        
        .section-title p {
            font-size: 1.2rem;
            color: #636e72;
        }
        
        .features {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-bottom: 4rem;
        }
        
        .feature-card {
            background: white;
            border-radius: 8px;
            padding: 2rem;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s;
        }
        
        .feature-card:hover {
            transform: translateY(-5px);
        }
        
        .feature-card i {
            font-size: 3rem;
            color: #1a73e8;
            margin-bottom: 1rem;
        }
        
        .feature-card h3 {
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }
        
        .vehicles {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
            margin-bottom: 4rem;
        }
        
        .vehicle-card {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .vehicle-img {
            height: 200px;
            background-color: #ddd;
            display: flex;
            justify-content: center;
            align-items: center;
            color: #888;
            font-size: 5rem;
        }
        
        .vehicle-info {
            padding: 1.5rem;
        }
        
        .vehicle-info h3 {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
        }
        
        .vehicle-info p {
            margin-bottom: 0.5rem;
            color: #636e72;
        }
        
        .terminais {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-bottom: 4rem;
        }
        
        .terminal-card {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s;
        }
        
        .terminal-card:hover {
            transform: translateY(-5px);
        }
        
        .terminal-card h3 {
            font-size: 1.5rem;
            margin-bottom: 1rem;
            color: #1a73e8;
        }
        
        .terminal-card p {
            margin-bottom: 0.5rem;
            color: #636e72;
        }
        
        .register-cta {
            background: linear-gradient(135deg, #1a73e8, #6c5ce7);
            color: white;
            padding: 4rem 2rem;
            text-align: center;
            border-radius: 8px;
            margin-bottom: 4rem;
        }
        
        .register-cta h2 {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }
        
        .register-cta p {
            font-size: 1.2rem;
            margin-bottom: 2rem;
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
        }
        
        footer {
            background-color: #2d3436;
            color: white;
            padding: 3rem 2rem;
            text-align: center;
        }
        
        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            text-align: left;
        }
        
        .footer-section h3 {
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }
        
        .footer-section p, .footer-section a {
            color: #dfe6e9;
            margin-bottom: 0.5rem;
            display: block;
            text-decoration: none;
        }
        
        .footer-section a:hover {
            color: #74b9ff;
        }
        
        .footer-bottom {
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #636e72;
        }
        
        @media (max-width: 768px) {
            header {
                flex-direction: column;
                text-align: center;
            }
            
            nav ul {
                margin-top: 1rem;
                flex-wrap: wrap;
                justify-content: center;
            }
            
            nav ul li {
                margin: 5px;
            }
            
            .hero h1 {
                font-size: 2rem;
            }
            
            .hero p {
                font-size: 1rem;
            }
            
            .stats-container {
                flex-direction: column;
                gap: 1.5rem;
            }
        }
        
        .voice-message {
            position: fixed;
            bottom: 90px;
            right: 20px;
            background-color: white;
            padding: 1rem;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
            max-width: 250px;
            display: none;
            z-index: 100;
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Header -->
    <header>
        <div class="logo">
            <i class="fas fa-bus"></i>
            <span>Transporte Urbano</span>
        </div>
        <nav>
            <ul>
                <li><a href="#sobre">Sobre</a></li>
                <li><a href="#viaturas">Viaturas</a></li>
                <li><a href="#terminais">Terminais</a></li>
                <li><a href="#funcionalidades">Funcionalidades</a></li>
                <li><a href="#contactos">Contactos</a></li>
                <li><a href="login.php" class="btn">Entrar</a></li>
            </ul>
        </nav>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-content">
            <h1>Sistema de Gestão de Transporte Urbano</h1>
            <p>Conectamos passageiros e motoristas de forma segura, rápida e eficiente</p>
            <a href="cadastro_usuarios3a.html" class="btn">Criar Conta</a>
        </div>
    </section>

    <!-- Estatísticas -->
    <section class="stats-bar">
        <div class="stats-container">
            <div class="stat-item">
                <div class="stat-number"><?php echo $estatisticas['total_viaturas'] ?? 0; ?></div>
                <div class="stat-label">Viaturas Ativas</div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?php echo $estatisticas['total_motoristas'] ?? 0; ?></div>
                <div class="stat-label">Motoristas</div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?php echo $estatisticas['total_cobradores'] ?? 0; ?></div>
                <div class="stat-label">Cobradores</div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?php echo $estatisticas['total_rotas'] ?? 0; ?></div>
                <div class="stat-label">Rotas Ativas</div>
            </div>
        </div>
    </section>

    <!-- Sobre o Sistema -->
    <section id="sobre" class="container">
        <div class="section-title">
            <h2>Sobre o Nosso Sistema</h2>
            <p>Uma plataforma completa para gestão de transporte urbano</p>
        </div>
        
        <div class="features">
            <div class="feature-card">
                <i class="fas fa-map-marker-alt"></i>
                <h3>Localização em Tempo Real</h3>
                <p>Acompanhe a localização das viaturas em tempo real e saiba o tempo estimado de chegada.</p>
            </div>
            
            <div class="feature-card">
                <i class="fas fa-money-bill-wave"></i>
                <h3>Pagamentos Simplificados</h3>
                <p>Diversas opções de pagamento, incluindo dinheiro, multicaixa e carteira digital.</p>
            </div>
            
            <div class="feature-card">
                <i class="fas fa-shield-alt"></i>
                <h3>Viagens Seguras</h3>
                <p>Todos os motoristas são verificados e as viaturas são inspecionadas regularmente.</p>
            </div>
        </div>
    </section>

    <!-- Viaturas Disponíveis -->
    <section id="viaturas" class="container">
        <div class="section-title">
            <h2>Viaturas Registadas</h2>
            <p>Conheça algumas das nossas viaturas disponíveis</p>
        </div>
        
        <div class="vehicles">
            <?php if (!empty($viaturas_destaque)): ?>
                <?php foreach ($viaturas_destaque as $viatura): ?>
                    <div class="vehicle-card">
                        <div class="vehicle-img">
                            <i class="fas fa-<?php echo $viatura['tipo_veiculo'] === 'coaster' ? 'bus' : 'car'; ?>"></i>
                        </div>
                        <div class="vehicle-info">
                            <h3><?php echo htmlspecialchars($viatura['marca'] . ' ' . $viatura['modelo']); ?></h3>
                            <p><strong>Matrícula:</strong> <?php echo htmlspecialchars($viatura['matricula']); ?></p>
                            <p><strong>Cor:</strong> <?php echo htmlspecialchars($viatura['cor']); ?></p>
                            <p><strong>Capacidade:</strong> <?php echo htmlspecialchars($viatura['capacidade']); ?> passageiros</p>
                            <p><strong>Tipo:</strong> <?php echo htmlspecialchars($viatura['tipo_veiculo']); ?></p>
                            <?php if (!empty($viatura['motorista_nome'])): ?>
                                <p><strong>Motorista:</strong> <?php echo htmlspecialchars($viatura['motorista_nome']); ?></p>
                            <?php endif; ?>
                            <p class="driver-info">Para ver informações detalhadas, <a href="cadastro_usuarios3a.html">registe-se</a></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="vehicle-card">
                    <div class="vehicle-img">
                        <i class="fas fa-car"></i>
                    </div>
                    <div class="vehicle-info">
                        <h3>Toyota Corolla</h3>
                        <p><strong>Matrícula:</strong> LD-01-23-AB</p>
                        <p><strong>Cor:</strong> Prata</p>
                        <p><strong>Capacidade:</strong> 4 passageiros</p>
                        <p class="driver-info">Para ver informações do motorista, <a href="registro.php">registe-se</a></p>
                    </div>
                </div>
                
                <div class="vehicle-card">
                    <div class="vehicle-img">
                        <i class="fas fa-car"></i>
                    </div>
                    <div class="vehicle-info">
                        <h3>Honda Civic</h3>
                        <p><strong>Matrícula:</strong> LD-02-34-CD</p>
                        <p><strong>Cor:</strong> Preto</p>
                        <p><strong>Capacidade:</strong> 4 passageiros</p>
                        <p class="driver-info">Para ver informações do motorista, <a href="registro.php">registe-se</a></p>
                    </div>
                </div>
                
                <div class="vehicle-card">
                    <div class="vehicle-img">
                        <i class="fas fa-shuttle-van"></i>
                    </div>
                    <div class="vehicle-info">
                        <h3>Toyota Hiace</h3>
                        <p><strong>Matrícula:</strong> LD-03-45-EF</p>
                        <p><strong>Cor:</strong> Branco</p>
                        <p><strong>Capacidade:</strong> 12 passageiros</p>
                        <p class="driver-info">Para ver informações do motorista, <a href="registro.php">registe-se</a></p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Terminais -->
    <section id="terminais" class="container">
        <div class="section-title">
            <h2>Nossos Terminais</h2>
            <p>Principais terminais de operação do nosso sistema</p>
        </div>
        
        <div class="terminais">
            <?php if (!empty($terminais)): ?>
                <?php foreach ($terminais as $terminal): ?>
                    <div class="terminal-card">
                        <h3><?php echo htmlspecialchars($terminal['nome']); ?></h3>
                        <p><strong>Código:</strong> <?php echo htmlspecialchars($terminal['codigo']); ?></p>
                        <p><strong>Cidade:</strong> <?php echo htmlspecialchars($terminal['cidade']); ?></p>
                        <p><strong>Capacidade:</strong> <?php echo htmlspecialchars($terminal['capacidade']); ?> viaturas</p>
                        <p><strong>Telefone:</strong> <?php echo htmlspecialchars($terminal['telefone'] ?? ''); ?></p>
                        <?php if (!empty($terminal['responsavel'])): ?>
                            <p><strong>Responsável:</strong> <?php echo htmlspecialchars($terminal['responsavel']); ?></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="terminal-card">
                    <h3>Terminal Central</h3>
                    <p><strong>Código:</strong> TC-001</p>
                    <p><strong>Cidade:</strong> Luanda</p>
                    <p><strong>Capacidade:</strong> 50 viaturas</p>
                    <p><strong>Telefone:</strong> +244 923 456 789</p>
                    <p><strong>Responsável:</strong> João Silva</p>
                </div>
                
                <div class="terminal-card">
                    <h3>Terminal Sul</h3>
                    <p><strong>Código:</strong> TS-002</p>
                    <p><strong>Cidade:</strong> Luanda</p>
                    <p><strong>Capacidade:</strong> 30 viaturas</p>
                    <p><strong>Telefone:</strong> +244 923 456 790</p>
                    <p><strong>Responsável:</strong> Maria Santos</p>
                </div>
                
                <div class="terminal-card">
                    <h3>Terminal Norte</h3>
                    <p><strong>Código:</strong> TN-003</p>
                    <p><strong>Cidade:</strong> Luanda</p>
                    <p><strong>Capacidade:</strong> 40 viaturas</p>
                    <p><strong>Telefone:</strong> +244 923 456 791</p>
                    <p><strong>Responsável:</strong> Pedro Costa</p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Funcionalidades -->
    <section id="funcionalidades" class="container">
        <div class="section-title">
            <h2>Funcionalidades do Sistema</h2>
            <p>Descubra tudo o que o nosso sistema oferece</p>
        </div>
        
        <div class="features">
            <div class="feature-card">
                <i class="fas fa-route"></i>
                <h3>Rotas Inteligentes</h3>
                <p>Planear rotas eficientes com base no tráfego em tempo real.</p>
            </div>
            
            <div class="feature-card">
                <i class="fas fa-star"></i>
                <h3>Sistema de Avaliações</h3>
                <p>Avalie motoristas e passageiros para manter a qualidade do serviço.</p>
            </div>
            
            <div class="feature-card">
                <i class="fas fa-wallet"></i>
                <h3>Carteira Digital</h3>
                <p>Recarregue sua carteira e pague as viagens sem usar dinheiro físico.</p>
            </div>
            
            <div class="feature-card">
                <i class="fas fa-history"></i>
                <h3>Histórico de Viagens</h3>
                <p>Acesse o histórico completo de todas as suas viagens.</p>
            </div>
            
            <div class="feature-card">
                <i class="fas fa-bell"></i>
                <h3>Notificações em Tempo Real</h3>
                <p>Receba notificações sobre a sua viagem e promoções especiais.</p>
            </div>
            
            <div class="feature-card">
                <i class="fas fa-headset"></i>
                <h3>Suporte 24/7</h3>
                <p>Equipa de suporte disponível 24 horas por dia, 7 dias por semana.</p>
            </div>
        </div>
    </section>

    <!-- Call to Action -->
    <section class="container">
        <div class="register-cta">
            <h2>Junte-se a Nós Hoje</h2>
            <p>Registe-se agora para começar a usufruir de todas as funcionalidades do nosso sistema de transporte urbano. Como utilizador registado, poderá solicitar viagens, acompanhar motoristas em tempo real, efectuar pagamentos electrónicos e muito mais.</p>
            <a href="cadastro_usuarios3a.html" class="btn">Criar Conta Gratuita</a>
        </div>
    </section>

    <!-- Footer -->
    <footer id="contactos">
        <div class="footer-content">
            <div class="footer-section">
                <h3>Transporte Urbano</h3>
                <p>Sistema de gestão de transporte urbano, conectando passageiros e motoristas de forma segura e eficiente.</p>
            </div>
            
            <div class="footer-section">
                <h3>Contactos</h3>
                <p><i class="fas fa-phone"></i> +258 848 860 048 </p>
                <p><i class="fas fa-envelope"></i> dombo1gimo@gmail.com</p>
                <p><i class="fas fa-map-marker-alt"></i> Maputo, Moçambique</p>
            </div>
            
            <div class="footer-section">
                <h3>Links Rápidos</h3>
                <a href="#sobre">Sobre Nós</a>
                <a href="#viaturas">Viaturas</a>
                <a href="#terminais">Terminais</a>
                <a href="#funcionalidades">Funcionalidades</a>
                <a href="login22.php">Entrar</a>
                <a href="registro.php">Registar</a>
            </div>
        </div>
        
        <div class="footer-bottom">
            <p>&copy; 2024 Transporte Urbano. Todos os direitos reservados.</p>
        </div>
    </footer>

    <!-- Assistente de Voz -->
    <div class="voice-assistant" id="voiceAssistant">
        <i class="fas fa-microphone"></i>
    </div>
    
    <div class="voice-message" id="voiceMessage">
        <p>Olá! Bem-vindo ao nosso sistema de transporte. Como posso ajudar?</p>
    </div>

    <script>
        // Assistente de voz
        const voiceAssistant = document.getElementById('voiceAssistant');
        const voiceMessage = document.getElementById('voiceMessage');
        
        // Verificar se o browser suporta a Web Speech API
        const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
        
        if (SpeechRecognition) {
            const recognition = new SpeechRecognition();
            recognition.lang = 'pt-PT';
            recognition.continuous = false;
            
            // Saudação inicial
            const speech = new SpeechSynthesisUtterance();
            speech.lang = 'pt-PT';
            speech.text = 'Bem-vindo ao sistema de transporte urbano. Estamos aqui para facilitar os seus deslocamentos. Como podemos ajudar?';
            
            voiceAssistant.addEventListener('click', () => {
                voiceMessage.style.display = 'block';
                
                // Falar a mensagem de boas-vindas
                window.speechSynthesis.speak(speech);
                
                // Depois de falar, ouvir o utilizador
                speech.onend = function() {
                    recognition.start();
                };
            });
            
            recognition.onresult = function(event) {
                const transcript = event.results[0][0].transcript.toLowerCase();
                
                if (transcript.includes('viaturas') || transcript.includes('carros')) {
                    speech.text = 'Temos <?php echo $total_viaturas; ?> viaturas disponíveis, desde carros de 4 lugares até vans para 12 passageiros. Todas as nossas viaturas são verificadas e inspecionadas regularmente.';
                } else if (transcript.includes('registar') || transcript.includes('conta')) {
                    speech.text = 'Para se registar, clique no botão Criar Conta no topo da página. O registro é rápido e gratuito.';
                } else if (transcript.includes('preço') || transcript.includes('tarifa')) {
                    speech.text = 'As nossas tarifas variam consoante a distância e o tipo de viatura. Pode consultar os preços após o registro.';
                } else if (transcript.includes('motoristas') || transcript.includes('condutores')) {
                    speech.text = 'Temos <?php echo $total_motoristas; ?> motoristas profissionais registados no nosso sistema, todos devidamente qualificados e experientes.';
                } else if (transcript.includes('rotas') || transcript.includes('trajectos')) {
                    speech.text = 'Oferecemos <?php echo $total_rotas; ?> rotas activas que cobrem as principais áreas da cidade e arredores.';
                } else {
                    speech.text = 'Desculpe, não entendi. Pode repetir? Estou aqui para ajudar com informações sobre viaturas, registo, tarifas, motoristas e rotas.';
                }
                
                window.speechSynthesis.speak(speech);
            };
            
            recognition.onerror = function(event) {
                console.error('Erro no reconhecimento de voz:', event.error);
                voiceMessage.innerHTML = '<p>Ocorreu um erro. Por favor, tente novamente.</p>';
            };
        } else {
            voiceAssistant.addEventListener('click', () => {
                voiceMessage.innerHTML = '<p>Seu navegador não suporta o reconhecimento de voz. Experimente usar Chrome ou Edge.</p>';
                voiceMessage.style.display = 'block';
                
                setTimeout(() => {
                    voiceMessage.style.display = 'none';
                }, 5000);
            });
        }
        
        // Esconder a mensagem de voz após 10 segundos
        setInterval(() => {
            if (voiceMessage.style.display === 'block') {
                voiceMessage.style.display = 'none';
            }
        }, 10000);
    </script>
</body>
</html>