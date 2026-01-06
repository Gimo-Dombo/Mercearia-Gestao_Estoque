<?php
session_start();
require 'database.php'; // Conexão ao banco de dados

// Função para obter viaturas disponíveis
function getViaturasDisponiveis() {
    global $conn;

    $sql = "
    SELECT 
        v.id, 
        v.modelo, 
        v.ano_fabrico, 
        v.foto_perfil AS foto_viatura, 
        v.rota_partida AS rota, 
        YEAR(CURDATE()) - v.ano_fabrico AS anos_na_estrada, 
        p.nome AS nome_proprietario, 
        m.nome AS nome_motorista, 
        c.nome AS nome_cobrador, 
        m.foto_perfil AS foto_motorista, 
        c.foto_perfil AS foto_cobrador
    FROM 
        viaturas v
    JOIN 
        proprietario p 
        ON v.proprietario_id = p.id
    LEFT JOIN 
        motoristas1 m 
        ON v.motorista_id = m.id
    LEFT JOIN 
        usuarios c 
        ON v.cobrador_id = c.id
    WHERE 
        v.disponiveis = 1 
        AND v.status = 'ativo'
";

    $result = $conn->query($sql);
    $viaturas = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $viaturas[] = $row;
        }
    }
    return $viaturas;
}

$viaturas = getViaturasDisponiveis();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Viaturas Disponíveis</title>
    <link rel="stylesheet" href="estilo12299.css">
</head>
<body>
    <header class="top-bar">
        <h1>Viaturas Disponíveis</h1>
        <div class="user-info">
            <a href="dashboard_passageiro.php">Voltar ao Dashboard</a>
        </div>
    </header>
    <div class="main-container">
        <main class="content">
            <h2>Viaturas Disponíveis no Terminal</h2>
            <div class="viaturas-container">
                <?php foreach ($viaturas as $viatura): ?>
                    <div class="viatura-box">
                        <img src="<?php echo htmlspecialchars($viatura['foto_viatura']); ?>" alt="Foto da Viatura" class="viatura-img">
                        <p><strong>Modelo:</strong> <?php echo htmlspecialchars($viatura['modelo'] ?? ""); ?></p>
                        <p><strong>Ano de Fabrico:</strong> <?php echo htmlspecialchars($viatura['ano_fabrico'] ?? ''); ?></p>
                        <p><strong>Rotas:</strong> <?php echo htmlspecialchars($viatura['rotas'] ?? ''); ?></p>
                        <p><strong>Anos na Estrada:</strong> <?php echo htmlspecialchars($viatura['anos_na_estrada'] ?? ''); ?></p>
                        <p><strong>Proprietário:</strong> <?php echo htmlspecialchars($viatura['nome_proprietario'] ?? ''); ?></p>
                        <div class="person-info">
                            <img src="<?php echo htmlspecialchars($viatura['foto_motorista'] ?? ''); ?>" alt="Foto do Motorista" class="profile-img-small">
                            <p><strong>Motorista:</strong> <?php echo htmlspecialchars($viatura['nome_motorista'] ?? ''); ?></p>
                        </div>
                        <div class="person-info">
                            <img src="<?php echo htmlspecialchars($viatura['foto_cobrador'] ?? ''); ?>" alt="Foto do Cobrador" class="profile-img-small">
                            <p><strong>Cobrador:</strong> <?php echo htmlspecialchars($viatura['nome_cobrador'] ?? ''); ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </main>
    </div>
    <style>
        .viaturas-container {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-top: 20px;
        }
        .viatura-box {
            flex: 1 1 calc(33% - 20px);
            border: 1px solid #ccc;
            padding: 20px;
            border-radius: 5px;
            box-sizing: border-box;
        }
        .viatura-img {
            width: 100%;
            height: auto;
            border-radius: 5px;
        }
        .person-info {
            display: flex;
            align-items: center;
            margin-top: 10px;
        }
        .profile-img-small {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            margin-right: 10px;
        }
    </style>
</body>
</html>
