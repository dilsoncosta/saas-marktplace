<?php
// ============================================
// sync_job.php — Job de sincronização em background
// Executado via CLI pelo endpoint /integrations/bling/sync-async
// Uso: php sync_job.php <tenant_id> <type> [job_id] [data_inicio]
// ============================================

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('Acesso negado.');
}

$tenantId   = (int)($argv[1] ?? 0);
$type       = $argv[2] ?? 'full';
$jobId      = $argv[3] ?? '';
$dataInicio = $argv[4] ?? '';

if ($tenantId <= 0) {
    exit('tenant_id inválido');
}

define('CRON_CONTEXT', true);

$base = dirname(__DIR__);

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

// ─── Helpers de status do job ───────────────────────────────
$jobFile = sys_get_temp_dir() . '/sync_job_' . $jobId . '.json';

function writeJobStatus(string $jobFile, string $status, array $data = []): void {
    $payload = array_merge(['status' => $status, 'ts' => time()], $data);
    file_put_contents($jobFile, json_encode($payload));
}

if ($jobId) writeJobStatus($jobFile, 'running', ['type' => $type, 'tenant_id' => $tenantId]);

// ─── Executar sync ──────────────────────────────────────────
try {
    $blingService = new BlingService($tenantId);

    if (!$blingService->isConnected()) {
        if ($jobId) writeJobStatus($jobFile, 'error', ['error' => 'Bling não está conectado.']);
        exit(1);
    }

    $syncer  = new BlingSync($tenantId);
    $results = [];

    if ($type === 'products' || $type === 'full') {
        $results['products'] = $syncer->syncProducts();
        if ($jobId) writeJobStatus($jobFile, 'running', ['type' => $type, 'partial' => $results]);
    }

    if ($type === 'customers' || $type === 'full') {
        $results['customers'] = $syncer->syncCustomers();
        if ($jobId) writeJobStatus($jobFile, 'running', ['type' => $type, 'partial' => $results]);
    }

    if ($type === 'orders' || $type === 'full') {
        $results['orders'] = $syncer->syncOrders($dataInicio);
    }

    if ($jobId) {
        writeJobStatus($jobFile, 'done', [
            'results' => $results,
            'message' => buildSummary($results),
        ]);
    }

} catch (Throwable $e) {
    if ($jobId) writeJobStatus($jobFile, 'error', ['error' => $e->getMessage()]);
    error_log("sync_job.php tenant={$tenantId} ERRO: " . $e->getMessage());
    exit(1);
}

// ─── Helper de resumo ───────────────────────────────────────
function buildSummary(array $results): string {
    $parts = [];
    if (isset($results['products'])) {
        $p = $results['products'];
        $parts[] = "Produtos: {$p['processed']} processados ({$p['created']} criados, {$p['updated']} atualizados)";
    }
    if (isset($results['orders'])) {
        $o = $results['orders'];
        $parts[] = "Pedidos: {$o['processed']} processados ({$o['created']} criados, {$o['updated']} atualizados)";
    }
    return implode(' | ', $parts) ?: 'Sincronização concluída.';
}

exit(0);
