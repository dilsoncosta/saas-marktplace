<?php
// ============================================
// Cleanup: libera locks do autosync travados
// Chamado pelo worker.js após timeout do PHP
// ============================================

if (php_sapi_name() !== 'cli') { exit('Acesso negado.'); }

$base = dirname(__DIR__);
require_once $base . '/config/app.php';
require_once $base . '/config/database.php';
require_once $base . '/app/helpers/Database.php';

try {
    $pdo = Database::getInstance();
    $pdo->exec("UPDATE bling_integrations SET auto_sync_running = 0 WHERE auto_sync_running = 1");
    echo '[' . gmdate('Y-m-d H:i:s') . '] Cleanup: locks liberados.' . PHP_EOL;
} catch (Throwable $e) {
    echo '[' . gmdate('Y-m-d H:i:s') . '] Cleanup ERRO: ' . $e->getMessage() . PHP_EOL;
    exit(1);
}

exit(0);
