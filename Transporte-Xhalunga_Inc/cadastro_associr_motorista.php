<?php
session_start();
include 'database.php';

// Verificar se o usuário está logado como proprietário
if (!isset($_SESSION['tipo_usuario']) || $_SESSION['tipo_usuario'] !== 'proprietario') {
    header('Location: login.php');
    exit();
}

// Processar o formulário quando for submetido
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Coletar e sanitizar os dados do formulário
    $motorista_id = intval($_POST['motorista']);
    $viatura_id = intval($_POST['viatura']);
    $rota_id = !empty($_POST['rota']) ? intval($_POST['rota']) : NULL;
    $terminal_partida = !empty($_POST['terminal_partida']) ? $conn->real_escape_string($_POST['terminal_partida']) : NULL;
    $terminal_destino = !empty($_POST['terminal_destino']) ? $conn->real_escape_string($_POST['terminal_destino']) : NULL;
    $bairro = !empty($_POST['bairro']) ? $conn->real_escape_string($_POST['bairro']) : NULL;
    $data_carta = !empty($_POST['data_carta']) ? $conn->real_escape_string($_POST['data_carta']) : NULL;
    $local_carta = !empty($_POST['local_carta']) ? $conn->real_escape_string($_POST['local_carta']) : NULL;

    try {
        // Iniciar transação
        $conn->begin_transaction();

        // 1. Verificar compatibilidade entre carta do motorista e tipo de veículo
        $sql_compatibilidade = "SELECT u.tipo_carta, v.tipo_veiculo 
                               FROM usuarios u, viaturas v 
                               WHERE u.id = ? AND v.id = ?";
        $stmt_compatibilidade = $conn->prepare($sql_compatibilidade);
        $stmt_compatibilidade->bind_param("ii", $motorista_id, $viatura_id);
        $stmt_compatibilidade->execute();
        $result_compatibilidade = $stmt_compatibilidade->get_result();
        
        if ($result_compatibilidade->num_rows > 0) {
            $dados = $result_compatibilidade->fetch_assoc();
            $tipo_carta = $dados['tipo_carta'];
            $tipo_veiculo = $dados['tipo_veiculo'];
            
            // Verificar compatibilidade
            if (!verificarCompatibilidade($tipo_carta, $tipo_veiculo)) {
                throw new Exception("O motorista não possui a carta adequada para este tipo de veículo.");
            }
        }

        // 2. Atualizar a viatura com o motorista
        $sql_viatura = "UPDATE viaturas SET motorista_id = ? WHERE id = ?";
        $stmt_viatura = $conn->prepare($sql_viatura);
        $stmt_viatura->bind_param("ii", $motorista_id, $viatura_id);
        $stmt_viatura->execute();

        // 3. Verificar se já existe um registro do motorista
        $sql_check = "SELECT id FROM motoristas WHERE usuario_id = ?";
        $stmt_check = $conn->prepare($sql_check);
        $stmt_check->bind_param("i", $motorista_id);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();

        if ($result_check->num_rows > 0) {
            // Atualizar registro existente
            $row = $result_check->fetch_assoc();
            $motorista_table_id = $row['id'];
            
            $sql_update = "UPDATE motoristas1 SET viatura_id = ?, rota_id = ?, bairro = ?, 
                          terminal_partida = ?, terminal_destino = ?, data_aquisicao_carta = ?, 
                          local_aquisicao_carta = ? WHERE id = ?";
            $stmt_update = $conn->prepare($sql_update);
            $stmt_update->bind_param("iisssssi", $viatura_id, $rota_id, $bairro, $terminal_partida, 
                                   $terminal_destino, $data_carta, $local_carta, $motorista_table_id);
            $stmt_update->execute();
        } else {
            // Inserir novo registro
            $sql_insert = "INSERT INTO motoristas1 (usuario_id, viatura_id, rota_id, bairro, 
                          terminal_partida, terminal_destino, data_aquisicao_carta, local_aquisicao_carta) 
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt_insert = $conn->prepare($sql_insert);
            $stmt_insert->bind_param("iiisssss", $motorista_id, $viatura_id, $rota_id, $bairro, 
                                   $terminal_partida, $terminal_destino, $data_carta, $local_carta);
            $stmt_insert->execute();
        }

        // 4. Registrar a atividade
        $usuario_id = $_SESSION['user_id'];
        $descricao = "Associação de motorista à viatura: Motorista ID $motorista_id, Viatura ID $viatura_id";
        $sql_atividade = "INSERT INTO atividades (usuario_id, descricao, data_criacao) 
                         VALUES (?, ?, NOW())";
        $stmt_atividade = $conn->prepare($sql_atividade);
        $stmt_atividade->bind_param("is", $usuario_id, $descricao);
        $stmt_atividade->execute();

        // 5. Criar notificação para o motorista
        $sql_notificacao = "INSERT INTO notificacoes (usuario_id, mensagem, data_envio, lida) 
                           VALUES (?, ?, NOW(), 0)";
        $mensagem_notificacao = "Você foi associado a uma nova viatura. Verifique os detalhes no seu painel.";
        $stmt_notificacao = $conn->prepare($sql_notificacao);
        $stmt_notificacao->bind_param("is", $motorista_id, $mensagem_notificacao);
        $stmt_notificacao->execute();

        // Confirmar transação
        $conn->commit();

        $_SESSION['mensagem'] = "Motorista associado à viatura com sucesso!";
        $_SESSION['tipo_mensagem'] = "success";
        
    } catch (Exception $e) {
        // Reverter transação em caso de erro
        $conn->rollback();
        $_SESSION['mensagem'] = "Erro ao associar motorista: " . $e->getMessage();
        $_SESSION['tipo_mensagem'] = "error";
    }

    // Redirecionar de volta para o formulário
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit();
}

// Função para verificar compatibilidade entre carta e tipo de veículo
function verificarCompatibilidade($tipo_carta, $tipo_veiculo) {
    $compatibilidades = [
        'ligeiro' => ['carro_particular', 'taxi', 'yango'],
        'ligeiro-pesado' => ['carro_particular', 'taxi', 'yango', 'mini_bus', 'txopela'],
        'publico' => ['carro_particular', 'taxi', 'yango', 'mini_bus', 'coaster', 'machibombo', 'txopela'],
        'profissional' => ['carro_particular', 'taxi', 'yango', 'mini_bus', 'coaster', 'machibombo', 'txopela'],
        'cargas-perigosas' => ['carro_particular', 'taxi', 'yango', 'mini_bus', 'coaster', 'machibombo', 'txopela'],
        'outros' => ['carro_particular']
    ];
    
    return isset($compatibilidades[$tipo_carta]) && 
           in_array($tipo_veiculo, $compatibilidades[$tipo_carta]);
}

// Buscar motoristas disponíveis (usuários do tipo motorista)
$sql_motoristas = "SELECT u.id, u.nome, u.tipo_carta, u.data_nascimento,
                  (SELECT COUNT(*) FROM motoristas1o m WHERE m.usuario_id = u.id) as ja_associado
                  FROM usuarios u 
                  WHERE u.tipo_usuario = 'motorista' 
                  AND u.id NOT IN (
                      SELECT motorista_id FROM viaturas 
                      WHERE motorista_id IS NOT NULL AND motorista_id != 0
                  )";
$motoristas = $conn->query($sql_motoristas);

// Buscar viaturas disponíveis
$sql_viaturas = "SELECT v.id, v.modelo, v.matricula, v.capacidade, v.tipo_veiculo, 
                 v.rota_partida, v.rota_destino, v.pontos_atuacao,
                 (SELECT nome FROM usuarios WHERE id = v.proprietario_id) as proprietario
                FROM viaturas v 
                WHERE v.status = 'ativo' 
                AND (v.motorista_id IS NULL OR v.motorista_id = 0 OR v.motorista_id = '')";
$viaturas = $conn->query($sql_viaturas);

// Buscar rotas disponíveis
$sql_rotas = "SELECT r.id, r.nome_rota, r.ponto_partida, r.ponto_destino, 
              r.distancia_km, r.partida_horario, r.chegada_horario,
              v.modelo as viatura_modelo, v.matricula as viatura_matricula
             FROM rota r 
             LEFT JOIN viaturas v ON r.veiculo_id = v.id
             ORDER BY r.nome_rota";
$rotas = $conn->query($sql_rotas);

// Buscar terminais disponíveis
$sql_terminais = "SELECT DISTINCT terminal_partida as terminal FROM motoristas WHERE terminal_partida IS NOT NULL
                 UNION 
                 SELECT DISTINCT terminal_destino as terminal FROM motoristas WHERE terminal_destino IS NOT NULL
                 UNION
                 SELECT DISTINCT rota_partida as terminal FROM viaturas WHERE rota_partida IS NOT NULL
                 UNION
                 SELECT DISTINCT rota_destino as terminal FROM viaturas WHERE rota_destino IS NOT NULL
                 ORDER BY terminal";
$terminais = $conn->query($sql_terminais);

// Buscar bairros disponíveis
$sql_bairros = "SELECT DISTINCT bairro FROM motoristas WHERE bairro IS NOT NULL
               UNION
               SELECT DISTINCT pontos_atuacao as bairro FROM viaturas WHERE pontos_atuacao IS NOT NULL
               UNION
               SELECT DISTINCT cidade as bairro FROM usuarios WHERE cidade IS NOT NULL
               ORDER BY bairro";
$bairros = $conn->query($sql_bairros);

// Buscar associações existentes para exibir na tabela
$sql_associacoes = "SELECT m.usuario_id, u.nome as motorista_nome, u.tipo_carta,
                   v.id as viatura_id, v.modelo as viatura_modelo, v.matricula as viatura_matricula,
                   v.tipo_veiculo, r.nome_rota, m.terminal_partida, m.terminal_destino, 
                   m.data_aquisicao_carta, m.local_aquisicao_carta, m.bairro,
                   v.status as viatura_status, m.rota_id
                   FROM motoristas1 m
                   INNER JOIN usuarios u ON m.usuario_id = u.id
                   INNER JOIN viaturas v ON m.viatura_id = v.id
                   LEFT JOIN rota r ON m.rota_id = r.id
                   ORDER BY v.status DESC, u.nome ASC";
$associacoes = $conn->query($sql_associacoes);

// Fechar conexão
$conn->close();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Associar Motorista - Xhalunga Transportes</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css">
    <style>
        :root {
            --primary-blue: #1a4b8c;
            --secondary-blue: #2d68b2;
            --light-blue: #e6f0ff;
            --accent-blue: #3a7bd5;
            --dark-blue: #0f2e56;
            --white: #ffffff;
            --light-gray: #f5f7fa;
            --medium-gray: #d1d8e0;
            --dark-gray: #68758e;
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --radius: 8px;
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: var(--light-gray);
            color: #333;
            line-height: 1.6;
        }

        /* [CSS anterior mantido] */
        /* ... */

         /* [Todo o CSS anterior permanece igual] */
        :root {
            --primary-blue: #1a4b8c;
            --secondary-blue: #2d68b2;
            --light-blue: #e6f0ff;
            --accent-blue: #3a7bd5;
            --dark-blue: #0f2e56;
            --white: #ffffff;
            --light-gray: #f5f7fa;
            --medium-gray: #d1d8e0;
            --dark-gray: #68758e;
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --radius: 8px;
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: var(--light-gray);
            color: #333;
            line-height: 1.6;
        }

        /* [Restante do CSS permanece igual] */
        /* ... */

        /* Mensagens de alerta */
        .alert {
            padding: 15px 20px;
            border-radius: var(--radius);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background-color: rgba(40, 167, 69, 0.2);
            color: var(--success);
            border-left: 4px solid var(--success);
        }

        .alert-error {
            background-color: rgba(220, 53, 69, 0.2);
            color: var(--danger);
            border-left: 4px solid var(--danger);
        }

 
        :root {
            --primary-blue: #1a4b8c;
            --secondary-blue: #2d68b2;
            --light-blue: #e6f0ff;
            --accent-blue: #3a7bd5;
            --dark-blue: #0f2e56;
            --white: #ffffff;
            --light-gray: #f5f7fa;
            --medium-gray: #d1d8e0;
            --dark-gray: #68758e;
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --radius: 8px;
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: var(--light-gray);
            color: #333;
            line-height: 1.6;
        }

        /* Top Bar */
        .top-bar {
            background: linear-gradient(135deg, var(--primary-blue), var(--dark-blue));
            color: var(--white);
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--shadow);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .top-bar h1 {
            font-size: 1.8rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .top-bar-actions {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .profile-img-small {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 2px solid var(--white);
            object-fit: cover;
        }

        .user-info span {
            font-weight: 500;
        }

        .user-info a {
            color: var(--white);
            text-decoration: none;
            padding: 8px 15px;
            background-color: rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            transition: var(--transition);
        }

        .user-info a:hover {
            background-color: rgba(255, 255, 255, 0.3);
        }

        /* Main Container */
        .main-container {
            display: flex;
            min-height: calc(100vh - 70px);
        }

        /* Sidebar */
        .sidebar {
            width: 280px;
            background: linear-gradient(to bottom, var(--secondary-blue), var(--primary-blue));
            color: var(--white);
            padding: 20px 0;
            box-shadow: var(--shadow);
            position: sticky;
            top: 70px;
            height: calc(100vh - 70px);
            overflow-y: auto;
        }

        .sidebar ul {
            list-style: none;
        }

        .sidebar li {
            margin-bottom: 5px;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: var(--white);
            text-decoration: none;
            transition: var(--transition);
            border-left: 4px solid transparent;
        }

        .sidebar a i {
            margin-right: 15px;
            width: 20px;
            text-align: center;
        }

        .sidebar a:hover, .sidebar a.active {
            background-color: rgba(255, 255, 255, 0.1);
            border-left-color: var(--white);
        }

        /* Main Content */
        .content {
            flex: 1;
            padding: 30px;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .page-title {
            color: var(--primary-blue);
            font-size: 1.8rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .breadcrumb {
            display: flex;
            gap: 10px;
            color: var(--dark-gray);
        }

        .breadcrumb a {
            color: var(--secondary-blue);
            text-decoration: none;
        }

        .breadcrumb span {
            color: var(--dark-gray);
        }

        /* Form Container */
        .form-container {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 25px;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
        }

        .form-section {
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--light-gray);
        }

        .form-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }

        .form-section-title {
            color: var(--primary-blue);
            margin-bottom: 20px;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark-gray);
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid var(--medium-gray);
            border-radius: var(--radius);
            font-size: 1rem;
            transition: var(--transition);
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: var(--primary-blue);
            outline: none;
            box-shadow: 0 0 0 3px rgba(26, 75, 140, 0.1);
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 15px;
            margin-top: 25px;
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: var(--radius);
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background-color: var(--primary-blue);
            color: var(--white);
        }

        .btn-primary:hover {
            background-color: var(--secondary-blue);
        }

        .btn-secondary {
            background-color: var(--medium-gray);
            color: var(--dark-gray);
        }

        .btn-secondary:hover {
            background-color: var(--dark-gray);
            color: var(--white);
        }

        /* Cards */
        .cards-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .card {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 20px;
            box-shadow: var(--shadow);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--light-gray);
        }

        .card-title {
            color: var(--primary-blue);
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-content {
            color: var(--dark-gray);
        }

        /* Table */
        .table-container {
            background-color: var(--white);
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
        }

        .table-header {
            padding: 20px;
            background-color: var(--light-blue);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .table-title {
            color: var(--primary-blue);
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 15px 20px;
            text-align: left;
            border-bottom: 1px solid var(--light-gray);
        }

        th {
            background-color: var(--light-blue);
            color: var(--primary-blue);
            font-weight: 600;
        }

        tr:hover {
            background-color: var(--light-gray);
        }

        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .status-active {
            background-color: rgba(40, 167, 69, 0.2);
            color: var(--success);
        }

        .status-inactive {
            background-color: rgba(220, 53, 69, 0.2);
            color: var(--danger);
        }

        .action-buttons {
            display: flex;
            gap: 10px;
        }

        .btn-icon {
            padding: 8px;
            border-radius: var(--radius);
            color: var(--white);
            cursor: pointer;
            transition: var(--transition);
        }

        .btn-edit {
            background-color: var(--secondary-blue);
        }

        .btn-edit:hover {
            background-color: var(--primary-blue);
        }

        .btn-delete {
            background-color: var(--danger);
        }

        .btn-delete:hover {
            background-color: #bd2130;
        }

        /* Responsive Design */
        @media (max-width: 992px) {
            .main-container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
                top: 0;
            }
            
            .sidebar ul {
                display: flex;
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .sidebar li {
                flex: 1 0 auto;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .cards-container {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .top-bar {
                flex-direction: column;
                text-align: center;
                gap: 10px;
                padding: 15px;
            }
            
            .top-bar-actions {
                flex-direction: column;
                gap: 10px;
            }
            
            .user-info {
                flex-direction: column;
            }
            
            .content {
                padding: 15px;
            }
            
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
            
            th, td {
                padding: 10px 15px;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }
    


        /* Select2 customization */
        .select2-container--default .select2-selection--single {
            height: 46px;
            padding: 10px 15px;
            border: 1px solid var(--medium-gray);
            border-radius: var(--radius);
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 44px;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 24px;
        }

        .select2-container--default .select2-results__option--highlighted[aria-selected] {
            background-color: var(--primary-blue);
        }

        /* Badges de status */
        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .status-active {
            background-color: rgba(40, 167, 69, 0.2);
            color: var(--success);
        }

        .status-inactive {
            background-color: rgba(220, 53, 69, 0.2);
            color: var(--danger);
        }

        .status-pending {
            background-color: rgba(255, 193, 7, 0.2);
            color: var(--warning);
        }

        /* Compatibilidade */
        .compatibilidade {
            padding: 10px;
            border-radius: var(--radius);
            margin-top: 10px;
            display: none;
        }

        .compativel {
            background-color: rgba(40, 167, 69, 0.1);
            border-left: 4px solid var(--success);
            color: var(--success);
        }

        .incompativel {
            background-color: rgba(220, 53, 69, 0.1);
            border-left: 4px solid var(--danger);
            color: var(--danger);
        }

        /* Loading spinner */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Tooltip */
        .tooltip {
            position: relative;
            display: inline-block;
            cursor: help;
        }

        .tooltip .tooltiptext {
            visibility: hidden;
            width: 200px;
            background-color: var(--dark-gray);
            color: white;
            text-align: center;
            border-radius: 6px;
            padding: 5px;
            position: absolute;
            z-index: 1;
            bottom: 125%;
            left: 50%;
            margin-left: -100px;
            opacity: 0;
            transition: opacity 0.3s;
        }

        .tooltip:hover .tooltiptext {
            visibility: visible;
            opacity: 1;
        }

        /* Filtros da tabela */
        .filtros-tabela {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }

        .filtro {
            flex: 1;
            min-width: 200px;
        }
    </style>
</head>
<body>
    <header class="top-bar">
        <h1><i class="fas fa-bus"></i> Xhalunga Transportes</h1>
        <div class="top-bar-actions">
            <div class="user-info">
                <img src="<?php echo $_SESSION['foto_perfil'] ?? 'uploads/exemplo_perfil.jpg'; ?>" alt="Foto do Usuário" class="profile-img-small">
                <span>Bem-vindo, <?php echo $_SESSION['nome']; ?></span>
                <a href="?logout=true"><i class="fas fa-sign-out-alt"></i> Sair</a>
            </div>
        </div>
    </header>
    <div class="main-container">
        <aside class="sidebar">
            <ul>
                <li><a href="proprietario_dashboardExp.php"><i class="fas fa-chart-line"></i> Visão Geral</a></li>
                <li><a href="cadastro_viatura002.php"><i class="fas fa-bus-alt"></i> Cadastrar Viaturas</a></li>
                <li><a href="cadastro_associar_cobrador.php"><i class="fas fa-user-tie"></i> Associar Cobrador</a></li>
                <li><a href="cadastro_associr_motorista.php" class="active"><i class="fas fa-user"></i> Associar Motorista</a></li>
                <li><a href="api_rota2.php"><i class="fas fa-route"></i> API de Rotas</a></li>
                <li><a href="associacao_cobrador.php"><i class="fas fa-link"></i> Associação de Cobrador</a></li>
                <li><a href="alterar_status.php"><i class="fas fa-exchange-alt"></i> Alterar Status</a></li>
                <li><a href="listar_notificacoes.php"><i class="fas fa-bell"></i> Notificações</a></li>
                <li><a href="proprietario_dashboardExp.php"><i class="fas fa-tasks"></i> Minhas Tarefas</a></li>
                <li><a href="proprietario2.php"><i class="fas fa-check-circle"></i> Finalizar Cadastro</a></li>
                <li><a href="proprietario_perfil.php"><i class="fas fa-user-circle"></i> Meu Perfil</a></li>
            </ul>
        </aside>
        <main class="content">
            <div class="page-header">
                <h1 class="page-title"><i class="fas fa-user-plus"></i> Associar Motorista a Viatura</h1>
                <div class="breadcrumb">
                    <a href="proprietario_dashboardExp.php">Dashboard</a> <span>/</span> <span>Associar Motorista</span>
                </div>
            </div>

            <!-- Exibir mensagens de sucesso/erro -->
            <?php if (isset($_SESSION['mensagem'])): ?>
                <div class="alert <?php echo $_SESSION['tipo_mensagem'] === 'success' ? 'alert-success' : 'alert-error'; ?>">
                    <i class="fas <?php echo $_SESSION['tipo_mensagem'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                    <?php echo $_SESSION['mensagem']; ?>
                </div>
                <?php 
                unset($_SESSION['mensagem']);
                unset($_SESSION['tipo_mensagem']);
                ?>
            <?php endif; ?>

            <div class="cards-container">
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title"><i class="fas fa-info-circle"></i> Informações</h2>
                    </div>
                    <div class="card-content">
                        <p>Nesta seção você pode associar motoristas às viaturas do sistema. O sistema verifica automaticamente a compatibilidade entre a carta do motorista e o tipo de veículo.</p>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title"><i class="fas fa-exclamation-triangle"></i> Compatibilidade</h2>
                    </div>
                    <div class="card-content">
                        <p><strong>Carta Ligeiro:</strong> Carro particular, Táxi, Yango</p>
                        <p><strong>Carta Público:</strong> Todos os tipos de veículos</p>
                        <p><strong>Carga Perigosa:</strong> Requer autorização especial</p>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title"><i class="fas fa-chart-bar"></i> Estatísticas</h2>
                    </div>
                    <div class="card-content">
                        <p>Motoristas disponíveis: <strong><?php echo $motoristas->num_rows; ?></strong></p>
                        <p>Viaturas disponíveis: <strong><?php echo $viaturas->num_rows; ?></strong></p>
                        <p>Associações ativas: <strong><?php echo $associacoes->num_rows; ?></strong></p>
                    </div>
                </div>
            </div>

            <div class="form-container">
                <form action="<?php echo $_SERVER['PHP_SELF']; ?>" method="POST" id="formAssociacao">
                    <div class="form-section">
                        <h2 class="form-section-title"><i class="fas fa-user"></i> Dados do Motorista</h2>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="motorista">Selecionar Motorista *</label>
                                <select id="motorista" name="motorista" required class="select2">
                                    <option value="">Selecione um motorista</option>
                                    <?php while ($motorista = $motoristas->fetch_assoc()): ?>
                                        <option value="<?php echo $motorista['id']; ?>" 
                                                data-tipo-carta="<?php echo $motorista['tipo_carta']; ?>"
                                                data-data-nascimento="<?php echo $motorista['data_nascimento']; ?>">
                                            <?php echo htmlspecialchars($motorista['nome']); ?> 
                                            (Carta: <?php echo htmlspecialchars($motorista['tipo_carta']); ?>)
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="carta">Tipo de Carta</label>
                                <input type="text" id="carta" name="carta" readonly class="form-control">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="data_carta">Data de Aquisição da Carta</label>
                                <input type="date" id="data_carta" name="data_carta" class="form-control">
                            </div>
                            <div class="form-group">
                                <label for="local_carta">Local de Aquisição da Carta</label>
                                <input type="text" id="local_carta" name="local_carta" placeholder="Ex: Maputo" class="form-control">
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h2 class="form-section-title"><i class="fas fa-bus"></i> Dados da Viatura</h2>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="viatura">Selecionar Viatura *</label>
                                <select id="viatura" name="viatura" required class="select2">
                                    <option value="">Selecione uma viatura</option>
                                    <?php 
                                    // Reiniciar ponteiro do resultado
                                    $viaturas->data_seek(0);
                                    while ($viatura = $viaturas->fetch_assoc()): ?>
                                        <option value="<?php echo $viatura['id']; ?>" 
                                                data-tipo-veiculo="<?php echo $viatura['tipo_veiculo']; ?>"
                                                data-rota-partida="<?php echo $viatura['rota_partida']; ?>"
                                                data-rota-destino="<?php echo $viatura['rota_destino']; ?>"
                                                data-pontos-atuacao="<?php echo $viatura['pontos_atuacao']; ?>">
                                            <?php echo htmlspecialchars($viatura['modelo']); ?> 
                                            (<?php echo htmlspecialchars($viatura['matricula']); ?>) - 
                                            <?php echo htmlspecialchars($viatura['tipo_veiculo']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="tipo_veiculo">Tipo de Veículo</label>
                                <input type="text" id="tipo_veiculo" name="tipo_veiculo" readonly class="form-control">
                            </div>
                        </div>
                        <div id="compatibilidade" class="compatibilidade" style="display: none;">
                            <i class="fas fa-info-circle"></i>
                            <span id="compatibilidade-texto"></span>
                        </div>
                    </div>

                    <div class="form-section">
                        <h2 class="form-section-title"><i class="fas fa-route"></i> Dados da Rota</h2>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="rota">Selecionar Rota</label>
                                <select id="rota" name="rota" class="select2">
                                    <option value="">Selecione uma rota (opcional)</option>
                                    <?php while ($rota = $rotas->fetch_assoc()): ?>
                                        <option value="<?php echo $rota['id']; ?>"
                                                data-partida="<?php echo $rota['ponto_partida']; ?>"
                                                data-destino="<?php echo $rota['ponto_destino']; ?>">
                                            <?php echo htmlspecialchars($rota['nome_rota']); ?> 
                                            (<?php echo htmlspecialchars($rota['ponto_partida']); ?> - 
                                            <?php echo htmlspecialchars($rota['ponto_destino']); ?>)
                                            <?php if ($rota['viatura_modelo']): ?>
                                                - <?php echo htmlspecialchars($rota['viatura_modelo']); ?>
                                            <?php endif; ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="terminal_partida">Terminal de Partida</label>
                                <select id="terminal_partida" name="terminal_partida" class="select2">
                                    <option value="">Selecione o terminal de partida</option>
                                    <?php while ($terminal = $terminais->fetch_assoc()): ?>
                                        <option value="<?php echo htmlspecialchars($terminal['terminal']); ?>">
                                            <?php echo htmlspecialchars($terminal['terminal']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="terminal_destino">Terminal de Destino</label>
                                <select id="terminal_destino" name="terminal_destino" class="select2">
                                    <option value="">Selecione o terminal de destino</option>
                                    <?php 
                                    $terminais->data_seek(0);
                                    while ($terminal = $terminais->fetch_assoc()): ?>
                                        <option value="<?php echo htmlspecialchars($terminal['terminal']); ?>">
                                            <?php echo htmlspecialchars($terminal['terminal']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="bairro">Bairro de Atuação</label>
                                <select id="bairro" name="bairro" class="select2">
                                    <option value="">Selecione o bairro de atuação</option>
                                    <?php while ($bairro = $bairros->fetch_assoc()): ?>
                                        <option value="<?php echo htmlspecialchars($bairro['bairro']); ?>">
                                            <?php echo htmlspecialchars($bairro['bairro']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="reset" class="btn btn-secondary"><i class="fas fa-times"></i> Cancelar</button>
                        <button type="submit" class="btn btn-primary" id="btnSubmit">
                            <i class="fas fa-save"></i> Associar Motorista
                        </button>
                    </div>
                </form>
            </div>

            <div class="table-container">
                <div class="table-header">
                    <h2 class="table-title"><i class="fas fa-list"></i> Associações Existentes</h2>
                    <div class="filtros-tabela">
                        <div class="filtro">
                            <select id="filtro-status" class="select2">
                                <option value="">Todos os status</option>
                                <option value="ativo">Ativo</option>
                                <option value="inativo">Inativo</option>
                            </select>
                        </div>
                        <div class="filtro">
                            <select id="filtro-tipo" class="select2">
                                <option value="">Todos os tipos</option>
                                <option value="ligeiro">Carta Ligeiro</option>
                                <option value="publico">Carta Público</option>
                                <option value="cargas-perigosas">Carga Perigosa</option>
                            </select>
                        </div>
                    </div>
                </div>
                <table id="tabela-associacoes">
                    <thead>
                        <tr>
                            <th>Motorista</th>
                            <th>Viatura</th>
                            <th>Rota</th>
                            <th>Terminais</th>
                            <th>Tipo Carta/Veículo</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $associacoes->data_seek(0);
                        while ($associacao = $associacoes->fetch_assoc()): 
                            $compativel = verificarCompatibilidade($associacao['tipo_carta'], $associacao['tipo_veiculo']);
                        ?>
                            <tr data-status="<?php echo $associacao['viatura_status']; ?>" 
                                data-tipo-carta="<?php echo $associacao['tipo_carta']; ?>"
                                data-compativel="<?php echo $compativel ? 'sim' : 'nao'; ?>">
                                <td>
                                    <?php echo htmlspecialchars($associacao['motorista_nome']); ?>
                                    <br><small><?php echo htmlspecialchars($associacao['tipo_carta']); ?></small>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($associacao['viatura_modelo']); ?>
                                    <br><small><?php echo htmlspecialchars($associacao['viatura_matricula']); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($associacao['nome_rota'] ?? 'N/A'); ?></td>
                                <td>
                                    <?php if ($associacao['terminal_partida'] && $associacao['terminal_destino']): ?>
                                        <?php echo htmlspecialchars($associacao['terminal_partida']); ?> 
                                        <i class="fas fa-arrow-right"></i> 
                                        <?php echo htmlspecialchars($associacao['terminal_destino']); ?>
                                    <?php else: ?>
                                        N/A
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="tooltip <?php echo $compativel ? 'status-active' : 'status-inactive'; ?>">
                                        <?php echo htmlspecialchars($associacao['tipo_veiculo']); ?>
                                        <span class="tooltiptext">
                                            Motorista: <?php echo htmlspecialchars($associacao['tipo_carta']); ?><br>
                                            Viatura: <?php echo htmlspecialchars($associacao['tipo_veiculo']); ?><br>
                                            Compatível: <?php echo $compativel ? 'Sim' : 'Não'; ?>
                                        </span>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo $associacao['viatura_status'] === 'ativo' ? 'status-active' : 'status-inactive'; ?>">
                                        <?php echo $associacao['viatura_status'] === 'ativo' ? 'Ativo' : 'Inativo'; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn-icon btn-edit" onclick="editarAssociacao(<?php echo $associacao['usuario_id']; ?>, <?php echo $associacao['viatura_id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn-icon btn-delete" onclick="excluirAssociacao(<?php echo $associacao['usuario_id']; ?>, <?php echo $associacao['viatura_id']; ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                        <?php if ($associacao['rota_id']): ?>
                                            <button class="btn-icon btn-edit" onclick="verRota(<?php echo $associacao['rota_id']; ?>)">
                                                <i class="fas fa-route"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/i18n/pt-BR.min.js"></script>
    <script>
        // Inicializar Select2
        $(document).ready(function() {
            $('.select2').select2({
                language: 'pt-BR',
                placeholder: "Selecione uma opção",
                allowClear: true
            });
        });

        // Dados de compatibilidade (os mesmos do PHP)
        const compatibilidades = {
            'ligeiro': ['carro_particular', 'taxi', 'yango'],
            'ligeiro-pesado': ['carro_particular', 'taxi', 'yango', 'mini_bus', 'txopela'],
            'publico': ['carro_particular', 'taxi', 'yango', 'mini_bus', 'coaster', 'machibombo', 'txopela'],
            'profissional': ['carro_particular', 'taxi', 'yango', 'mini_bus', 'coaster', 'machibombo', 'txopela'],
            'cargas-perigosas': ['carro_particular', 'taxi', 'yango', 'mini_bus', 'coaster', 'machibombo', 'txopela'],
            'outros': ['carro_particular']
        };

        // Preenchimento automático de campos
        document.getElementById('motorista').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const tipoCarta = selectedOption.getAttribute('data-tipo-carta');
            const dataNascimento = selectedOption.getAttribute('data-data-nascimento');
            
            document.getElementById('carta').value = tipoCarta || '';
            
            // Se não houver data de carta, sugerir com base na data de nascimento
            if (dataNascimento && !document.getElementById('data_carta').value) {
                const nascimento = new Date(dataNascimento);
                const dataMinima = new Date(nascimento.getFullYear() + 18, nascimento.getMonth(), nascimento.getDate());
                document.getElementById('data_carta').min = dataMinima.toISOString().split('T')[0];
            }
            
            verificarCompatibilidade();
        });

        document.getElementById('viatura').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const tipoVeiculo = selectedOption.getAttribute('data-tipo-veiculo');
            const rotaPartida = selectedOption.getAttribute('data-rota-partida');
            const rotaDestino = selectedOption.getAttribute('data-rota-destino');
            const pontosAtuacao = selectedOption.getAttribute('data-pontos-atuacao');
            
            document.getElementById('tipo_veiculo').value = tipoVeiculo || '';
            
            // Preencher automaticamente campos relacionados
            if (rotaPartida && !document.getElementById('terminal_partida').value) {
                $('#terminal_partida').val(rotaPartida).trigger('change');
            }
            
            if (rotaDestino && !document.getElementById('terminal_destino').value) {
                $('#terminal_destino').val(rotaDestino).trigger('change');
            }
            
            if (pontosAtuacao && !document.getElementById('bairro').value) {
                $('#bairro').val(pontosAtuacao).trigger('change');
            }
            
            verificarCompatibilidade();
        });

        document.getElementById('rota').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const partida = selectedOption.getAttribute('data-partida');
            const destino = selectedOption.getAttribute('data-destino');
            
            // Preencher automaticamente os terminais
            if (partida && !document.getElementById('terminal_partida').value) {
                $('#terminal_partida').val(partida).trigger('change');
            }
            
            if (destino && !document.getElementById('terminal_destino').value) {
                $('#terminal_destino').val(destino).trigger('change');
            }
        });

        // Função para verificar compatibilidade
        function verificarCompatibilidade() {
            const motoristaSelect = document.getElementById('motorista');
            const viaturaSelect = document.getElementById('viatura');
            const compatibilidadeDiv = document.getElementById('compatibilidade');
            const compatibilidadeTexto = document.getElementById('compatibilidade-texto');
            const btnSubmit = document.getElementById('btnSubmit');
            
            if (motoristaSelect.value && viaturaSelect.value) {
                const tipoCarta = motoristaSelect.options[motoristaSelect.selectedIndex].getAttribute('data-tipo-carta');
                const tipoVeiculo = viaturaSelect.options[viaturaSelect.selectedIndex].getAttribute('data-tipo-veiculo');
                
                const compativel = compatibilidades[tipoCarta] && 
                                  compatibilidades[tipoCarta].includes(tipoVeiculo);
                
                if (compativel) {
                    compatibilidadeDiv.className = 'compatibilidade compativel';
                    compatibilidadeTexto.innerHTML = 'Compatível: Esta carta permite conduzir este tipo de veículo.';
                    btnSubmit.disabled = false;
                } else {
                    compatibilidadeDiv.className = 'compatibilidade incompativel';
                    compatibilidadeTexto.innerHTML = 'Incompatível: Esta carta não permite conduzir este tipo de veículo.';
                    btnSubmit.disabled = true;
                }
                
                compatibilidadeDiv.style.display = 'block';
            } else {
                compatibilidadeDiv.style.display = 'none';
                btnSubmit.disabled = false;
            }
        }

        // Filtrar tabela
        document.getElementById('filtro-status').addEventListener('change', function() {
            filtrarTabela();
        });

        document.getElementById('filtro-tipo').addEventListener('change', function() {
            filtrarTabela();
        });

        function filtrarTabela() {
            const filtroStatus = document.getElementById('filtro-status').value;
            const filtroTipo = document.getElementById('filtro-tipo').value;
            const linhas = document.querySelectorAll('#tabela-associacoes tbody tr');
            
            linhas.forEach(linha => {
                const status = linha.getAttribute('data-status');
                const tipoCarta = linha.getAttribute('data-tipo-carta');
                let exibir = true;
                
                if (filtroStatus && status !== filtroStatus) {
                    exibir = false;
                }
                
                if (filtroTipo && tipoCarta !== filtroTipo) {
                    exibir = false;
                }
                
                linha.style.display = exibir ? '' : 'none';
            });
        }

        // Funções para editar e excluir associações
        function editarAssociacao(motoristaId, viaturaId) {
            if (confirm('Deseja editar esta associação?')) {
                window.location.href = 'editar_associacao.php?motorista_id=' + motoristaId + '&viatura_id=' + viaturaId;
            }
        }

        function excluirAssociacao(motoristaId, viaturaId) {
            if (confirm('Tem certeza que deseja excluir esta associação?')) {
                window.location.href = 'excluir_associacao.php?motorista_id=' + motoristaId + '&viatura_id=' + viaturaId;
            }
        }

        function verRota(rotaId) {
            window.open('detalhes_rota.php?id=' + rotaId, '_blank');
        }

        // Validação do formulário
        document.getElementById('formAssociacao').addEventListener('submit', function(e) {
            const motorista = document.getElementById('motorista').value;
            const viatura = document.getElementById('viatura').value;
            
            if (!motorista || !viatura) {
                e.preventDefault();
                alert('Por favor, preencha todos os campos obrigatórios.');
                return;
            }
            
            // Verificar compatibilidade uma última vez antes de enviar
            verificarCompatibilidade();
            if (document.getElementById('btnSubmit').disabled) {
                e.preventDefault();
                alert('Não é possível associar: Carta e tipo de veículo incompatíveis.');
            }
        });
    </script>
</body>
</html>