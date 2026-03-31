<?php
// ============================================
// Entry Point: index.php
// ============================================

declare(strict_types=1);

// Aumentar tempo de execução para queries pesadas
ini_set('max_execution_time', '120');
set_time_limit(120);

// Autoload de configurações
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

// Autoload simples (sem Composer)
spl_autoload_register(function(string $class) {
    $dirs = [
        __DIR__ . '/../app/helpers/',
        __DIR__ . '/../app/models/',
        __DIR__ . '/../app/controllers/',
        __DIR__ . '/../app/middleware/',
        __DIR__ . '/../app/services/',
    ];
    foreach ($dirs as $dir) {
        $file = $dir . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

// Inicializar banco de dados (criar tabelas se não existir)
$dbFile = DB_PATH;
$isNew  = !file_exists($dbFile);

$pdo = Database::getInstance();

if ($isNew) {
    $schema = file_get_contents(__DIR__ . '/../database/schema.sql');
    $pdo->exec($schema);
}

// Garantir índices de performance sempre (idempotente)
$pdo->exec("CREATE INDEX IF NOT EXISTS idx_orders_customer     ON orders(customer_id, tenant_id)");
$pdo->exec("CREATE INDEX IF NOT EXISTS idx_orders_status_date  ON orders(status, tenant_id, order_date)");
$pdo->exec("CREATE INDEX IF NOT EXISTS idx_customers_last_active ON customers(tenant_id, updated_at)");

// Helpers
require_once __DIR__ . '/../app/helpers/functions.php';

// Inicializar sessão
AuthMiddleware::init();

// Carregar rotas
$router = require_once __DIR__ . '/../routes/web.php';

// Dispatch
$router->dispatch();
