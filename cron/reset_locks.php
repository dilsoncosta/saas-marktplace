<?php
// Reset de locks travados — chamado pelo worker.js ao iniciar
if (php_sapi_name() !== 'cli') { exit(1); }

$dbPath = dirname(__DIR__) . '/database/saas.db';
try {
    $pdo = new PDO('sqlite:' . $dbPath, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec("PRAGMA busy_timeout=10000");
    $pdo->exec("PRAGMA journal_mode=WAL");
    $n = $pdo->exec("UPDATE bling_integrations SET auto_sync_running = 0 WHERE auto_sync_running = 1");
    echo "Locks resetados: $n\n";
} catch (Exception $e) {
    echo "Erro: " . $e->getMessage() . "\n";
    exit(1);
}
exit(0);
