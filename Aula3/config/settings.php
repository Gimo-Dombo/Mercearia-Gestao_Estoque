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

// Configurações de exibição padrão
$displaySettings = [
    'default_mode' => 'fullscreen',
    'theme' => 'light',
    'show_prices' => true,
    'show_stock' => true,
    'auto_refresh' => true,
    'refresh_interval' => 300, // 5 minutos
    'transition_speed' => 5000 // 5 segundos
];

// Tentar carregar configurações do banco de dados
try {
    $savedSettings = getSystemSettings();
    if (!empty($savedSettings)) {
        // Converter valores string para boolean/integer quando necessário
        foreach ($savedSettings as $key => $value) {
            if ($value === '1') {
                $savedSettings[$key] = true;
            } elseif ($value === '0') {
                $savedSettings[$key] = false;
            } elseif (is_numeric($value)) {
                $savedSettings[$key] = (int)$value;
            }
        }
        
        $displaySettings = array_merge($displaySettings, $savedSettings);
    }
} catch (Exception $e) {
    // Manter configurações padrão em caso de erro
    error_log("Erro ao carregar configurações: " . $e->getMessage());
}
?>