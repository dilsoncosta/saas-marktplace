<?php
// ============================================
// CLI: Re-sincronizar status dos pedidos
// Corrige pedidos com status incorreto consultando a API do Bling
// Uso: php resync_status.php [tenant_id]
// ============================================

if (php_sapi_name() !== 'cli' && !defined('CRON_CONTEXT')) {
    http_response_code(403);
    exit('Acesso negado');
}

define('BASE_PATH', dirname(__DIR__));
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/config/app.php';

// Autoloader
spl_autoload_register(function ($class) {
    $dirs = ['helpers', 'models', 'controllers', 'middleware', 'services'];
    foreach ($dirs as $dir) {
        $file = BASE_PATH . "/app/{$dir}/{$class}.php";
        if (file_exists($file)) { require_once $file; return; }
    }
});

$db = Database::getInstance();

function logMsg(string $msg): void {
    $ts = date('Y-m-d H:i:s');
    echo "[{$ts}] {$msg}" . PHP_EOL;
}

// Mapeamento de status pelo VALOR Bling v3
function mapBlingStatus(int $valor, int $id): string {
    if ($valor === 1) return 'completed';  // Atendido
    if ($valor === 2) return 'cancelled';  // Cancelado
    // Em aberto (valor=0) - mapear pelo ID específico
    $mapId = [
        0  => 'pending',
        1  => 'pending',
        3  => 'cancelled',
        4  => 'completed',
        6  => 'processing',
        7  => 'completed',
        9  => 'processing',
        10 => 'processing',
        11 => 'processing',
        12 => 'processing',
        13 => 'completed',
        14 => 'cancelled',
        15 => 'returned',
        23 => 'pending',
        24 => 'pending',
        25 => 'pending',
    ];
    return $mapId[$id] ?? 'pending';
}

// Determinar tenants a processar
$targetTenantId = isset($argv[1]) ? (int)$argv[1] : null;

if ($targetTenantId) {
    $tenants = $db->query(
        "SELECT bi.tenant_id, bi.access_token FROM bling_integrations bi WHERE bi.tenant_id = ? AND bi.status = 'active'",
        [$targetTenantId]
    )->fetchAll(PDO::FETCH_ASSOC);
} else {
    $tenants = $db->query(
        "SELECT bi.tenant_id, bi.access_token FROM bling_integrations bi WHERE bi.status = 'active'"
    )->fetchAll(PDO::FETCH_ASSOC);
}

if (empty($tenants)) {
    logMsg('Nenhum tenant com integração ativa encontrado.');
    exit(0);
}

logMsg('Iniciando re-sync de status para ' . count($tenants) . ' tenant(s)...');

foreach ($tenants as $tenant) {
    $tenantId = (int)$tenant['tenant_id'];
    $token    = $tenant['access_token'];

    logMsg("Tenant {$tenantId}: buscando pedidos no Bling...");

    // Períodos a buscar (últimos 6 meses em fatias de 3 meses)
    $now    = date('Y-m-d');
    $ago180 = date('Y-m-d', strtotime('-180 days'));

    // Dividir em janelas de 3 meses para não exceder limites da API
    $windows = [];
    $start   = new DateTime($ago180);
    $end     = new DateTime($now);
    $cursor  = clone $start;

    while ($cursor < $end) {
        $winStart = $cursor->format('Y-m-d');
        $cursor->modify('+90 days');
        $winEnd = min($cursor->format('Y-m-d'), $now);
        $windows[] = [$winStart, $winEnd];
    }

    $totalUpdated = 0;
    $totalFetched = 0;

    foreach ($windows as [$dtInicio, $dtFim]) {
        $page = 1;

        do {
            $url = "https://www.bling.com.br/Api/v3/pedidos/vendas?limite=100&pagina={$page}&dataInicial={$dtInicio}&dataFinal={$dtFim}";
            $ch  = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $token,
                'Accept: application/json',
            ]);
            $resp = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($code === 401) {
                logMsg("Tenant {$tenantId}: token expirado, pulando...");
                break 2;
            }

            if ($code !== 200) {
                logMsg("Tenant {$tenantId}: HTTP {$code} ao buscar período {$dtInicio}/{$dtFim} p={$page}");
                break;
            }

            $data  = json_decode($resp, true);
            $items = $data['data'] ?? [];
            if (empty($items)) break;

            $totalFetched += count($items);

            // Atualizar status em batch
            $db->beginTransaction();
            try {
                $stmt = $db->prepare(
                    "UPDATE orders SET status = :status WHERE tenant_id = :tid AND order_number = :num"
                );
                foreach ($items as $pedido) {
                    $orderNum = (string)($pedido['numero'] ?? '');
                    if (empty($orderNum)) continue;

                    $sitValor = (int)($pedido['situacao']['valor'] ?? -1);
                    $sitId    = (int)($pedido['situacao']['id']    ?? 0);
                    $status   = mapBlingStatus($sitValor, $sitId);

                    $stmt->execute([':status' => $status, ':tid' => $tenantId, ':num' => $orderNum]);
                    $totalUpdated += $stmt->rowCount();
                }
                $db->commit();
            } catch (Exception $e) {
                $db->rollBack();
                logMsg("Tenant {$tenantId}: erro ao atualizar batch: " . $e->getMessage());
            }

            if (count($items) < 100) break;
            $page++;
            usleep(350000); // 350ms entre requests para respeitar rate limit

        } while ($page <= 20);

        usleep(500000); // 500ms entre janelas de data
    }

    logMsg("Tenant {$tenantId}: {$totalFetched} pedidos verificados, {$totalUpdated} atualizados.");

    // Exibir resumo de status
    $stmt = $db->query(
        "SELECT status, COUNT(*) as cnt FROM orders WHERE tenant_id = {$tenantId} GROUP BY status ORDER BY cnt DESC"
    );
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $row) {
        logMsg("  Status '{$row['status']}': {$row['cnt']} pedidos");
    }
}

logMsg('Re-sync de status concluído.');
