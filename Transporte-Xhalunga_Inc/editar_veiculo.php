<?php
include 'database.php';
session_start();

// Verificar se o usuário é proprietário e está logado
if (!isset($_SESSION['usuario_id']) || $_SESSION['tipo_usuario'] !== 'proprietario') {
    header('Location: login.php');
    exit();
}

// Verificar se o ID do veículo foi passado
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: proprietario_dashboardExp.php');
    exit();
}

$veiculo_id = intval($_GET['id']);
$proprietario_id = $_SESSION['usuario_id'];

// Buscar dados do veículo
$sqlVeiculo = "SELECT * FROM viaturas WHERE id = $veiculo_id AND proprietario_id = $proprietario_id";
$resultVeiculo = mysqli_query($conn, $sqlVeiculo);

// Verificar se o veículo existe e pertence ao proprietário
if (mysqli_num_rows($resultVeiculo) === 0) {
    $_SESSION['mensagem'] = "Veículo não encontrado ou você não tem permissão para editá-lo.";
    $_SESSION['tipo_mensagem'] = "error";
    header('Location: proprietario_dashboardExp.php');
    exit();
}

$veiculo = mysqli_fetch_assoc($resultVeiculo);

// Buscar motoristas disponíveis
$sqlMotoristas = "SELECT id, nome FROM usuarios WHERE tipo_usuario = 'motorista' AND status = 'ativo'";
$motoristas = mysqli_query($conn, $sqlMotoristas);

// Buscar cobradores disponíveis
$sqlCobradores = "SELECT id, nome FROM cobradores WHERE status = 'ativo'";
$cobradores = mysqli_query($conn, $sqlCobradores);

// Processar edição do veículo
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Coletar e sanitizar dados do formulário
    $dados = [
        'modelo' => mysqli_real_escape_string($conn, $_POST['modelo']),
        'matricula' => mysqli_real_escape_string($conn, $_POST['matricula']),
        'cor' => mysqli_real_escape_string($conn, $_POST['cor']),
        'ano_fabrico' => mysqli_real_escape_string($conn, $_POST['ano_fabrico']),
        'tipo_veiculo' => mysqli_real_escape_string($conn, $_POST['tipo_veiculo']),
        'capacidade' => intval($_POST['capacidade']),
        'status' => mysqli_real_escape_string($conn, $_POST['status']),
        'motorista_id' => !empty($_POST['motorista_id']) ? intval($_POST['motorista_id']) : NULL,
        'cobrador_id' => !empty($_POST['cobrador_id']) ? intval($_POST['cobrador_id']) : NULL,
        'rota_partida' => mysqli_real_escape_string($conn, $_POST['rota_partida']),
        'rota_destino' => mysqli_real_escape_string($conn, $_POST['rota_destino']),
        'pontos_atuacao' => mysqli_real_escape_string($conn, $_POST['pontos_atuacao'])
    ];

    try {
        // Construir query de atualização
        $sqlUpdate = "UPDATE viaturas SET ";
        $updates = [];
        
        foreach ($dados as $campo => $valor) {
            if ($valor === '') {
                $updates[] = "$campo = NULL";
            } else {
                $updates[] = "$campo = '$valor'";
            }
        }
        
        $sqlUpdate .= implode(', ', $updates) . " WHERE id = $veiculo_id";
        
        // Executar atualização
        if (mysqli_query($conn, $sqlUpdate)) {
            // Registrar no histórico
           $sqlHistorico = "INSERT INTO historico_veiculos (viatura_id, acao, detalhes, usuario_id) 
                             VALUES ($veiculo_id, 'edicao', 'Veículo editado pelo proprietário', $proprietario_id)";
            mysqli_query($conn, $sqlHistorico);
            
            $_SESSION['mensagem'] = "Veículo atualizado com sucesso!";
            $_SESSION['tipo_mensagem'] = "success";
            header('Location: proprietario_dashboardExp.php');
            exit();
        } else {
            throw new Exception("Erro ao atualizar veículo: " . mysqli_error($conn));
        }
    } catch (Exception $e) {
        $_SESSION['mensagem'] = "Erro ao atualizar veículo: " . $e->getMessage();
        $_SESSION['tipo_mensagem'] = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Veículo - Xhalunga Transportes</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
            --info: #17a2b8;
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
            padding: 0;
            margin: 0;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Header */
        .header {
            background: linear-gradient(135deg, var(--primary-blue), var(--dark-blue));
            color: var(--white);
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
        }

        .header h1 {
            font-size: 1.8rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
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

        /* Breadcrumb */
        .breadcrumb {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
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
            padding: 30px;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
        }

        .form-header {
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--light-blue);
        }

        .form-title {
            color: var(--primary-blue);
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Form Grid */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark-blue);
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid var(--medium-gray);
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

        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }

        /* Buttons */
        .form-buttons {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid var(--light-blue);
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: var(--radius);
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-blue), var(--secondary-blue));
            color: var(--white);
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, var(--secondary-blue), var(--primary-blue));
            transform: translateY(-2px);
        }

        .btn-secondary {
            background-color: var(--medium-gray);
            color: var(--dark-gray);
        }

        .btn-secondary:hover {
            background-color: var(--dark-gray);
            color: var(--white);
        }

        .btn-danger {
            background-color: var(--danger);
            color: var(--white);
        }

        .btn-danger:hover {
            background-color: #bd2130;
        }

        /* Alert Messages */
        .alert {
            padding: 15px 20px;
            border-radius: var(--radius);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background-color: rgba(40, 167, 69, 0.1);
            border: 2px solid var(--success);
            color: var(--success);
        }

        .alert-error {
            background-color: rgba(220, 53, 69, 0.1);
            border: 2px solid var(--danger);
            color: var(--danger);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .form-buttons {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
            
            .header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .user-info {
                flex-direction: column;
            }
        }

        /* Loading */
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
    </style>
</head>
<body>
    <header class="header">
        <h1><i class="fas fa-bus"></i> Xhalunga Transportes</h1>
        <div class="user-info">
            <span>Editando veículo</span>
            <a href="proprietario_dashboardExp.php"><i class="fas fa-arrow-left"></i> Voltar</a>
        </div>
    </header>

    <div class="container">
        <div class="breadcrumb">
            <a href="proprietario_dashboardExp.php">Dashboard</a> <span>/</span>
            <a href="proprietario_dashboardExp.php">Veículos</a> <span>/</span>
            <span>Editar Veículo</span>
        </div>

        <?php if (isset($_SESSION['mensagem'])): ?>
            <div class="alert alert-<?php echo $_SESSION['tipo_mensagem'] === 'success' ? 'success' : 'error'; ?>">
                <i class="fas fa-<?php echo $_SESSION['tipo_mensagem'] === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <?php echo $_SESSION['mensagem']; ?>
            </div>
            <?php unset($_SESSION['mensagem'], $_SESSION['tipo_mensagem']); ?>
        <?php endif; ?>

        <div class="form-container">
            <div class="form-header">
                <h2 class="form-title"><i class="fas fa-edit"></i> Editar Veículo - <?php echo htmlspecialchars($veiculo['matricula']); ?></h2>
            </div>

            <form method="POST" action="">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="modelo">Modelo do Veículo *</label>
                        <input type="text" id="modelo" name="modelo" value="<?php echo htmlspecialchars($veiculo['modelo']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="matricula">Matrícula *</label>
                        <input type="text" id="matricula" name="matricula" value="<?php echo htmlspecialchars($veiculo['matricula']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="cor">Cor</label>
                        <input type="text" id="cor" name="cor" value="<?php echo htmlspecialchars($veiculo['cor'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="ano_fabrico">Ano de Fabricação</label>
                        <input type="number" id="ano_fabrico" name="ano_fabrico" min="1900" max="<?php echo date('Y'); ?>" 
                               value="<?php echo htmlspecialchars($veiculo['ano_fabrico'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="tipo_veiculo">Tipo de Veículo *</label>
                        <select id="tipo_veiculo" name="tipo_veiculo" required>
                            <option value="">Selecione o tipo</option>
                            <option value="mini_bus" <?php echo ($veiculo['tipo_veiculo'] ?? '') === 'mini_bus' ? 'selected' : ''; ?>>Mini Bus</option>
                            <option value="coaster" <?php echo ($veiculo['tipo_veiculo'] ?? '') === 'coaster' ? 'selected' : ''; ?>>Coaster</option>
                            <option value="machibombo" <?php echo ($veiculo['tipo_veiculo'] ?? '') === 'machibombo' ? 'selected' : ''; ?>>Machibombo</option>
                            <option value="txopela" <?php echo ($veiculo['tipo_veiculo'] ?? '') === 'txopela' ? 'selected' : ''; ?>>Txopela</option>
                            <option value="yango" <?php echo ($veiculo['tipo_veiculo'] ?? '') === 'yango' ? 'selected' : ''; ?>>Yango</option>
                            <option value="taxi" <?php echo ($veiculo['tipo_veiculo'] ?? '') === 'taxi' ? 'selected' : ''; ?>>Taxi</option>
                            <option value="carro_particular" <?php echo ($veiculo['tipo_veiculo'] ?? '') === 'carro_particular' ? 'selected' : ''; ?>>Carro Particular</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="capacidade">Capacidade (lugares) *</label>
                        <input type="number" id="capacidade" name="capacidade" min="1" max="100" 
                               value="<?php echo htmlspecialchars($veiculo['capacidade']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="status">Status *</label>
                        <select id="status" name="status" required>
                            <option value="ativo" <?php echo ($veiculo['status'] ?? '') === 'ativo' ? 'selected' : ''; ?>>Ativo</option>
                            <option value="inativo" <?php echo ($veiculo['status'] ?? '') === 'inativo' ? 'selected' : ''; ?>>Inativo</option>
                            <option value="manutencao" <?php echo ($veiculo['status'] ?? '') === 'manutencao' ? 'selected' : ''; ?>>Em Manutenção</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="motorista_id">Motorista</label>
                        <select id="motorista_id" name="motorista_id">
                            <option value="">Nenhum motorista atribuído</option>
                            <?php while ($motorista = mysqli_fetch_assoc($motoristas)): ?>
                                <option value="<?php echo $motorista['id']; ?>" 
                                    <?php echo ($veiculo['motorista_id'] ?? 0) == $motorista['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($motorista['nome']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="cobrador_id">Cobrador</label>
                        <select id="cobrador_id" name="cobrador_id">
                            <option value="">Nenhum cobrador atribuído</option>
                            <?php while ($cobrador = mysqli_fetch_assoc($cobradores)): ?>
                                <option value="<?php echo $cobrador['id']; ?>" 
                                    <?php echo ($veiculo['cobrador_id'] ?? 0) == $cobrador['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cobrador['nome'] ?? 'Nao definido'); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="rota_partida">Ponto de Partida</label>
                        <input type="text" id="rota_partida" name="rota_partida" 
                               value="<?php echo htmlspecialchars($veiculo['rota_partida'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="rota_destino">Ponto de Destino</label>
                        <input type="text" id="rota_destino" name="rota_destino" 
                               value="<?php echo htmlspecialchars($veiculo['rota_destino'] ?? ''); ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="pontos_atuacao">Pontos de Atuação (separados por vírgula)</label>
                    <textarea id="pontos_atuacao" name="pontos_atuacao"><?php echo htmlspecialchars($veiculo['pontos_atuacao'] ?? ''); ?></textarea>
                </div>

                <div class="form-buttons">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Salvar Alterações
                    </button>
                    <a href="proprietario_dashboardExp.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Cancelar
                    </a>
                    <a href="remover_veiculo.php?id=<?php echo $veiculo_id; ?>" class="btn btn-danger" 
                       onclick="return confirm('Tem certeza que deseja remover este veículo? Esta ação não pode ser desfeita.');">
                        <i class="fas fa-trash"></i> Remover Veículo
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Validação do formulário
        document.querySelector('form').addEventListener('submit', function(e) {
            let isValid = true;
            const requiredFields = document.querySelectorAll('input[required], select[required]');
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.style.borderColor = 'var(--danger)';
                } else {
                    field.style.borderColor = 'var(--medium-gray)';
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                alert('Por favor, preencha todos os campos obrigatórios.');
            }
        });

        // Restaurar cores dos campos ao modificar
        document.querySelectorAll('input, select').forEach(field => {
            field.addEventListener('input', function() {
                this.style.borderColor = 'var(--medium-gray)';
            });
        });
    </script>
</body>
</html>