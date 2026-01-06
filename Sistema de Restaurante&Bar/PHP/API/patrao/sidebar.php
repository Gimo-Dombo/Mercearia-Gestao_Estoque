<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>RestauranteSys</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- CSS -->
    <link rel="stylesheet" href="sidebar.css"> <!-- Salve o CSS abaixo neste arquivo -->

    <!-- Fontes/Ícones se quiser -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
 <link rel="stylesheet" href="./../../css/patrao2a.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . './../../css/patrao1.css') ?>">


</head>
<body>
<?php
// Seu código PHP original aqui (verificação, menu, funções)

// Exemplo de definição do menu (ajuste conforme necessário)
$menuItems = [
    [
        'title' => 'Dashboard',
        'link' => 'dashboard.php',
        'roles' => ['admin', 'patrao']
    ],
    [
        'title' => 'Pedidos',
        'link' => 'pedidos.php',
        'roles' => ['admin', 'patrao', 'garcom']
    ],
    // Adicione outros itens conforme necessário
];

// Exemplo de definição do perfil (ajuste conforme necessário)
$profileMenu = [
    [
        'title' => 'Ver Perfil',
        'link' => 'perfil.php'
    ],
    [
        'title' => 'Configurações',
        'link' => 'configuracoes.php'
    ]
];

// Exemplo de função de acesso (ajuste conforme necessário)
function hasAccess($roles, $userRole) {
    return in_array($userRole, $roles);
}

// Exemplo de função para renderizar item do menu
function renderMenuItem($item, $currentPage) {
    $active = ($currentPage === $item['link']) ? 'active' : '';
    echo '<a href="' . $item['link'] . '" class="' . $active . '"><i class="icon"></i> ' . $item['title'] . '</a>';
}

// Defina o papel do usuário (exemplo)
$userRole = 'patrao';
?>

<!-- Sidebar -->
<div class="sidebar">
    <div class="logo">
        <span class="icon">🍽️</span>
        <span class="title">RestauranteSys</span>
    </div>

    <nav>
        <?php 
        $currentPage = basename($_SERVER['PHP_SELF']);
        foreach ($menuItems as $item) {
            if (hasAccess($item['roles'], $userRole)) {
                renderMenuItem($item, $currentPage);
            }
        }
        ?>
        
        <!-- Perfil -->
        <div class="submenu">
            <a href="#" class="submenu-toggle">
                <i class="icon-user"></i> Meu Perfil <i class="dropdown-icon"></i>
            </a>
            <div class="submenu-content">
                <?php foreach ($profileMenu as $item): ?>
                    <a href="<?= $item['link'] ?>"><?= $item['title'] ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Logout -->
        <a href="logout.php" class="logout">
            <i class="icon-logout"></i> Sair
        </a>
    </nav>

    <!-- Tema -->
    <div class="theme-toggle">
        <label class="switch">
            <input type="checkbox" id="themeToggle">
            <span class="slider"></span>
        </label>
        <span>Tema Escuro</span>
    </div>

    <div class="version">v2.1.0</div>
</div>

<!-- Botão para mobile -->
<button class="menu-toggle mobile-only" aria-label="Abrir menu">☰</button>


<script>
    // Submenu toggle
    document.querySelectorAll('.submenu-toggle').forEach(toggle => {
        toggle.addEventListener('click', function(e) {
            e.preventDefault();
            this.parentElement.classList.toggle('open');
        });
    });

    // Mobile toggle
    document.querySelector('.menu-toggle').addEventListener('click', () => {
        document.querySelector('.sidebar').classList.toggle('open');
    });

    // Tema escuro
    document.getElementById('themeToggle').addEventListener('change', function() {
        document.body.classList.toggle('dark-theme');
        document.querySelector('.sidebar').classList.toggle('dark-theme');
    });
</script>
</body>
</html>

