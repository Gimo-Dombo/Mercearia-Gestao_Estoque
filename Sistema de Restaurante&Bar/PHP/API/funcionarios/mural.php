<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <title>Mural de Perfis - Restaurante & Bar</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Visualização dos perfis de funcionários do restaurante">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
   <link rel="stylesheet" href="./../css/admin4.css">
    <link rel="stylesheet" href="./../../css/mais_vendido1.css">
  <style>
    /* Reset e variáveis CSS */
    :root {
      --primary-color: #065f46;
      --secondary-color: #34d399;
      --background-color: #f0fdf4;
      --card-bg: #ffffff;
      --text-color: #333333;
      --label-color: #065f46;
      --shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
      --shadow-hover: 0 6px 12px rgba(0, 0, 0, 0.15);
      --transition: all 0.3s ease;
    }

    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background-color: var(--background-color);
      color: var(--text-color);
      line-height: 1.6;
      padding: 20px;
    }

    /* Cabeçalho */
    .header {
      text-align: center;
      margin-bottom: 2rem;
      animation: fadeInDown 0.6s ease forwards;
    }

    .header h1 {
      color: var(--primary-color);
      margin-bottom: 0.5rem;
      font-size: 2.2rem;
    }

    .header p {
      color: #4b5563;
      max-width: 800px;
      margin: 0 auto;
    }

    /* Seções */
    .section {
      margin-bottom: 3rem;
      animation: fadeIn 0.4s ease forwards;
    }

    .section-title {
      display: flex;
      align-items: center;
      gap: 0.75rem;
      margin: 1.5rem 0 1rem;
      color: var(--primary-color);
      border-bottom: 2px solid var(--secondary-color);
      padding-bottom: 0.5rem;
    }

    .section-title i {
      font-size: 1.25rem;
    }

    /* Grid de usuários */
    .users-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
      gap: 1.25rem;
    }

    /* Cartão de usuário */
    .user-card {
      background: var(--card-bg);
      border-radius: 10px;
      overflow: hidden;
      padding: 1.5rem;
      box-shadow: var(--shadow);
      transition: var(--transition);
      cursor: pointer;
      opacity: 0;
      animation: fadeIn 0.6s ease forwards;
      border-left: 4px solid var(--secondary-color);
    }

    .user-card:hover {
      transform: translateY(-5px);
      box-shadow: var(--shadow-hover);
    }

    .user-info {
      margin: 0.5rem 0;
      display: flex;
      align-items: flex-start;
    }

    .user-label {
      font-weight: 600;
      width: 120px;
      flex-shrink: 0;
      color: var(--label-color);
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }

    .user-value {
      flex: 1;
      word-break: break-word;
    }

    /* Ícones para cada informação */
    .fa-user { color: #3b82f6; }
    .fa-envelope { color: #ef4444; }
    .fa-cake-candles { color: #ec4899; }
    .fa-calendar-day { color: #f59e0b; }
    .fa-location-dot { color: #10b981; }
    .fa-phone { color: #8b5cf6; }
    .fa-clock { color: #6366f1; }
    .fa-calendar-check { color: #14b8a6; }

    /* Animações */
    @keyframes fadeIn {
      to { opacity: 1; }
    }

    @keyframes fadeInDown {
      from { opacity: 0; transform: translateY(-20px); }
      to { opacity: 1; transform: translateY(0); }
    }

    /* Responsividade */
    @media (max-width: 768px) {
      .users-grid {
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
      }
    }

    @media (max-width: 480px) {
      body {
        padding: 15px;
      }
      
      .header h1 {
        font-size: 1.8rem;
      }
      
      .user-card {
        padding: 1rem;
      }
      
      .user-label {
        width: 100px;
        font-size: 0.9rem;
      }
    }

    /* Estado vazio */
    .empty-state {
      text-align: center;
      padding: 2rem;
      color: #6b7280;
      grid-column: 1 / -1;
    }
  </style>
</head>
<body>
  <header class="header">
    <h1><i class="fas fa-users"></i> Mural de Perfis</h1>
    <p>Visualização completa dos colaboradores do Restaurante & Bar</p>
  </header>

  <?php
  // Inclui arquivo de conexão e verifica erros
 //require __DIR__ . '/../../../../php/conexao.php';
 include '../../Conexao-e-Acesso-Seguranca/conexao.php';
  
  // Configurações para exibição de erros (apenas para desenvolvimento)
  error_reporting(E_ALL);
  ini_set('display_errors', 1);
  
  // Mapeamento de cargos para títulos e ícones
  $roles = [
    'patrao' => [
      'title' => 'Patrão',
      'icon' => 'fa-crown'
    ],
    'administrador' => [
      'title' => 'Administrador',
      'icon' => 'fa-user-shield'
    ],
    'gerente' => [
      'title' => 'Gerente',
      'icon' => 'fa-user-tie'
    ],
    'funcionario-plus' => [
      'title' => 'Funcionário Plus',
      'icon' => 'fa-star'
    ],
    'funcionario-balcao' => [
      'title' => 'Funcionário Balcão',
      'icon' => 'fa-utensils'
    ],
    'funcionario-interacao' => [
      'title' => 'Funcionário Interação',
      'icon' => 'fa-comments'
    ]
  ];
  
  // Processa cada tipo de cargo
  foreach ($roles as $roleKey => $roleData):
    try {
      // Prepara a consulta SQL com statement para evitar SQL injection
      $stmt = $mysqli->prepare("SELECT * FROM usuarios WHERE cargo = ?");
      $stmt->bind_param('s', $roleKey);
      $stmt->execute();
      $result = $stmt->get_result();
      
      if ($result && $result->num_rows > 0):
  ?>
  <section class="section" id="<?= htmlspecialchars($roleKey) ?>">
    <h2 class="section-title">
      <i class="fas <?= $roleData['icon'] ?>"></i>
      <?= htmlspecialchars($roleData['title']) ?>
      <span class="badge">(<?= $result->num_rows ?>)</span>
    </h2>
    
    <div class="users-grid">
      <?php while ($user = $result->fetch_assoc()):
        // Calcula idade se a data de nascimento for válida
        $birthDate = !empty($user['data_nascimento']) && $user['data_nascimento'] !== '0000-00-00' 
          ? new DateTime($user['data_nascimento']) 
          : null;
        
        $age = $birthDate ? $birthDate->diff(new DateTime())->y : '-';
        
        // Formata datas
        $birthFormatted = $birthDate ? $birthDate->format('d/m/Y') : '-';
        $admissionFormatted = !empty($user['data_admissao']) 
          ? date('d/m/Y', strtotime($user['data_admissao'])) 
          : '-';
      ?>
      <div class="user-card" data-user-id="<?= htmlspecialchars($user['id']) ?>">
        <div class="user-info">
          <span class="user-label"><i class="fas fa-user"></i> Nome:</span>
          <span class="user-value"><?= htmlspecialchars($user['nome']) ?></span>
        </div>
        
        <div class="user-info">
          <span class="user-label"><i class="fas fa-envelope"></i> Email:</span>
          <span class="user-value"><?= htmlspecialchars($user['email']) ?></span>
        </div>
        
        <div class="user-info">
          <span class="user-label"><i class="fas fa-cake-candles"></i> Idade:</span>
          <span class="user-value"><?= $age ?></span>
        </div>
        
        <div class="user-info">
          <span class="user-label"><i class="fas fa-calendar-day"></i> Nascimento:</span>
          <span class="user-value"><?= $birthFormatted ?></span>
        </div>
        
        <div class="user-info">
          <span class="user-label"><i class="fas fa-location-dot"></i> Bairro:</span>
          <span class="user-value"><?= htmlspecialchars($user['bairro'] ?? '-') ?></span>
        </div>
        
        <div class="user-info">
          <span class="user-label"><i class="fas fa-phone"></i> Celular:</span>
          <span class="user-value"><?= htmlspecialchars($user['celular'] ?? '-') ?></span>
        </div>
        
        <div class="user-info">
          <span class="user-label"><i class="fas fa-clock"></i> Turno:</span>
          <span class="user-value"><?= htmlspecialchars($user['turno'] ?? '-') ?></span>
        </div>
        
        <div class="user-info">
          <span class="user-label"><i class="fas fa-calendar-check"></i> Desde:</span>
          <span class="user-value"><?= $admissionFormatted ?></span>
        </div>
      </div>
      <?php endwhile; ?>
    </div>
  </section>
  <?php
      else:
        // Seção vazia - nenhum usuário encontrado para este cargo
  ?>
  <section class="section" id="<?= htmlspecialchars($roleKey) ?>">
    <h2 class="section-title">
      <i class="fas <?= $roleData['icon'] ?>"></i>
      <?= htmlspecialchars($roleData['title']) ?>
    </h2>
    <div class="empty-state">
      <p>Nenhum usuário encontrado nesta categoria</p>
    </div>
  </section>
  <?php
      endif;
      
      // Fecha o statement
      $stmt->close();
    } catch (Exception $e) {
      error_log("Erro ao buscar usuários para cargo $roleKey: " . $e->getMessage());
    }
  endforeach;
  
  // Fecha a conexão com o banco de dados
  $mysqli->close();
  ?>

  <script>
    // Adiciona animação sequencial aos cards
    document.addEventListener('DOMContentLoaded', () => {
      const cards = document.querySelectorAll('.user-card');
      cards.forEach((card, index) => {
        card.style.animationDelay = `${index * 0.1}s`;
      });
      
      // Adiciona funcionalidade de clique nos cards (pode ser expandida)
      cards.forEach(card => {
        card.addEventListener('click', () => {
          const userId = card.dataset.userId;
          console.log(`Clicou no usuário ID: ${userId}`);
          // Aqui você pode adicionar redirecionamento ou modal
        });
      });
    });
  </script>
</body>
</html>