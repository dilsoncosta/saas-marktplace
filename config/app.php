<?php
// ============================================
// Config: App global
// ============================================

define('APP_NAME', 'SellSense');
define('APP_VERSION', '1.0.0');
// APP_URL: detecta automaticamente o host real da requisição
// Suporta proxy reverso (sandbox) via X-Forwarded-Host ou HTTP_HOST
define('APP_URL', (function() {
    $host = $_SERVER['HTTP_X_FORWARDED_HOST']
         ?? $_SERVER['HTTP_HOST']
         ?? 'localhost:3000';
    $scheme = (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
           || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        ? 'https' : 'http';
    // Se o host for localhost, usar https do forwarded
    if (str_contains($host, 'sandbox') || str_contains($host, '.e2b.') || str_contains($host, '.novita.')) {
        $scheme = 'https';
    }
    return $scheme . '://' . $host;
})());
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
