<?php
// Configurações do sistema
define('SITE_NAME', 'Mercearia Dombo');
define('SITE_VERSION', '1.0.0');
define('DEFAULT_TIMEZONE', 'Africa/Maputo');
define('MAX_PRODUCTS_DISPLAY', 50);
define('DEFAULT_TRANSITION_SPEED', 5000); // 5 segundos
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_FILE_TYPES', ['image/jpeg', 'image/png', 'image/gif']);

// Configurar timezone
date_default_timezone_set(DEFAULT_TIMEZONE);

// Configurações de exibição
$displaySettings = [
    'default_mode' => 'fullscreen',
    'theme' => 'light',
    'show_prices' => true,
    'show_stock' => true,
    'auto_refresh' => true,
    'refresh_interval' => 300 // 5 minutos
];

// Verificar se há configurações salvas no banco de dados
$savedSettings = getSystemSettings();
if (!empty($savedSettings)) {
    $displaySettings = array_merge($displaySettings, $savedSettings);
}
?>