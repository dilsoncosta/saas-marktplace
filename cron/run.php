<?php
// ============================================
// Cron Runner — executado pelo PM2 via worker.js
// Roda a cada 60s. Verifica internamente quais
// tenants precisam de sync baseado no intervalo
// configurado por cada um.
// ============================================

// Bloquear acesso via HTTP (segurança)
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('Acesso negado.');
}

define('CRON_CONTEXT', true);

$base = dirname(__DIR__);

// Bootstrap
require_once $base . '/config/app.php';
require_once $base . '/config/database.php';

spl_autoload_register(function(string $class) use ($base) {
    $dirs = [
        $base . '/app/helpers/',
        $base . '/app/models/',
        $base . '/app/middleware/',
        $base . '/app/services/',
    ];
    foreach ($dirs as $dir) {
        $file = $dir . $class . '.php';
        if (file_exists($file)) { require_once $file; return; }
    }
});

require_once $base . '/app/helpers/functions.php';

// ==========================================
$startTime = microtime(true);
$log = function(string $msg) {
    echo '[' . gmdate('Y-m-d H:i:s') . '] ' . $msg . PHP_EOL;
};

try {
    $autoSync = new AutoSyncService();

    // Liberar locks travados há mais de 30 min
    $autoSync->releaseStaleLocksAll();

    // Buscar tenants que precisam de sync agora
    $tenants = $autoSync->getTenantsNeedingSync();

    if (empty($tenants)) {
        // Silencioso — não logar a cada 60s para não encher o log
        exit(0);
    }

    $log('=== AutoSync iniciado — ' . count($tenants) . ' tenant(s) ===');

    foreach ($tenants as $t) {
        $tenantId = (int)$t['tenant_id'];
        $interval = (int)($t['auto_sync_interval'] ?? 60);
        $log("Tenant #{$tenantId} | intervalo: {$interval}min");

        if (!$autoSync->acquireLock($tenantId)) {
            $log("Tenant #{$tenantId}: já está sincronizando, pulando.");
            continue;
        }

        $error = null;
        try {
            $blingService = new BlingService($tenantId);

            if (!$blingService->isConnected()) {
                $log("Tenant #{$tenantId}: Bling não conectado.");
                $autoSync->releaseLock($tenantId);
                continue;
            }

            $syncer  = new BlingSync($tenantId);
            $results = $syncer->syncAll();

            $p = $results['products'] ?? [];
            $o = $results['orders']   ?? [];

            $log(sprintf(
                "Tenant #%d OK | Produtos: %d (+%d ~%d) | Pedidos: %d (+%d ~%d)",
                $tenantId,
                $p['processed'] ?? 0, $p['created'] ?? 0, $p['updated'] ?? 0,
                $o['processed'] ?? 0, $o['created'] ?? 0, $o['updated'] ?? 0
            ));

            // Reprocessar pedidos sem itens em lotes pequenos (50 por rodada)
            $resyncStats = $syncer->resyncMissingItems(50);
            if ($resyncStats['processed'] > 0) {
                $log(sprintf(
                    "Tenant #%d | Itens faltantes: %d pedidos reprocessados (%d erros)",
                    $tenantId, $resyncStats['updated'], $resyncStats['errors']
                ));
            }

        } catch (Throwable $e) {
            $error = $e->getMessage();
            $log("Tenant #{$tenantId} ERRO: {$error}");
        }

        $autoSync->releaseLock($tenantId, $error);
    }

    $elapsed = round(microtime(true) - $startTime, 2);
    $log("=== Concluído em {$elapsed}s ===");

} catch (Throwable $e) {
    echo '[' . gmdate('Y-m-d H:i:s') . '] ERRO CRÍTICO: ' . $e->getMessage() . PHP_EOL;
    exit(1);
}

exit(0);
