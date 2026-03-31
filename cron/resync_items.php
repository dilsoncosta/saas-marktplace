<?php
// ============================================
// resync_items.php — Re-sincroniza itens dos pedidos sem itens
// Executado via CLI: php resync_items.php <tenant_id> [limit]
// ============================================

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('Acesso negado.');
}

$tenantId = (int)($argv[1] ?? 2);
$limit    = (int)($argv[2] ?? 500); // processar 500 pedidos por vez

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

$db  = Database::getInstance();
$log = function(string $msg) { echo '[' . date('Y-m-d H:i:s') . '] ' . $msg . PHP_EOL; };

// ─── Buscar pedidos sem itens ───────────────────────────────
$stmt = $db->prepare("
    SELECT o.id, o.order_number
    FROM orders o
    WHERE o.tenant_id = :tid
      AND NOT EXISTS (
          SELECT 1 FROM order_items oi
          WHERE oi.order_id = o.id AND oi.tenant_id = :tid2
      )
    ORDER BY o.order_date DESC
    LIMIT :lim
");
$stmt->bindValue(':tid',  $tenantId, PDO::PARAM_INT);
$stmt->bindValue(':tid2', $tenantId, PDO::PARAM_INT);
$stmt->bindValue(':lim',  $limit,    PDO::PARAM_INT);
$stmt->execute();
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total = count($orders);
$log("Pedidos sem itens para tenant #{$tenantId}: {$total} (limite: {$limit})");

if ($total === 0) {
    $log("Nenhum pedido sem itens. Concluído.");
    exit(0);
}

// ─── Instanciar serviços ────────────────────────────────────
$blingService = new BlingService($tenantId);
if (!$blingService->isConnected()) {
    $log("ERRO: Bling não conectado para tenant #{$tenantId}.");
    exit(1);
}
$syncer = new BlingSync($tenantId);

// ─── Processar pedidos ──────────────────────────────────────
$processed = 0;
$updated   = 0;
$errors    = 0;

foreach ($orders as $order) {
    $processed++;
    $orderNum = $order['order_number'];
    $orderId  = (int)$order['id'];

    try {
        // Buscar detalhes do pedido na API Bling
        // O número do pedido pode ser usado para buscar
        // Mas o Bling API v3 requer ID numérico interno
        // Vamos usar getAllPedidos filtrando pelo número do pedido
        $detail = null;

        // Buscar pelo número do pedido via API
        try {
            $search = $blingService->getPedidoByNumero($orderNum);
            if (!empty($search)) {
                $blingId = (int)($search['id'] ?? 0);
                if ($blingId > 0) {
                    $resp   = $blingService->getPedido($blingId);
                    $detail = $resp['data'] ?? $resp;
                }
            }
        } catch (Exception $e) {
            $log("  Pedido #{$orderNum}: erro ao buscar no Bling — " . $e->getMessage());
            $errors++;
            usleep(350000);
            continue;
        }

        if (empty($detail)) {
            $log("  Pedido #{$orderNum}: não encontrado no Bling.");
            continue;
        }

        // Re-sincronizar itens via BlingSync
        $syncer->resyncOrderItems($orderId, $detail);
        $updated++;

        if ($processed % 50 === 0) {
            $log("  Progresso: {$processed}/{$total} processados, {$updated} atualizados, {$errors} erros");
        }

        usleep(350000); // respeitar rate limit

    } catch (Exception $e) {
        $log("  Pedido #{$orderNum} ERRO: " . $e->getMessage());
        $errors++;
    }
}

$log("Concluído: {$processed} processados | {$updated} atualizados | {$errors} erros");
exit(0);
