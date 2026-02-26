<?php
// ============================================
// Config: App global
// ============================================

define('APP_NAME', 'SellSense');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost:3000');
define('APP_DEBUG', true);
define('APP_TIMEZONE', 'America/Sao_Paulo');

// Planos e limites
define('PLANS', [
    'free'  => ['name' => 'Free',  'products' => 50,   'orders' => 200,  'price' => 0],
    'basic' => ['name' => 'Basic', 'products' => 500,  'orders' => 5000, 'price' => 97],
    'pro'   => ['name' => 'Pro',   'products' => -1,   'orders' => -1,   'price' => 297],
]);

// Sessão
define('SESSION_NAME', 'saas_session');
define('SESSION_LIFETIME', 3600 * 8); // 8 horas

// Timezone
date_default_timezone_set(APP_TIMEZONE);
