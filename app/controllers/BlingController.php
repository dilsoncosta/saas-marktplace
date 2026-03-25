<?php
// ============================================
// Controller: BlingController
// Gerencia OAuth2, configuração e sincronização
// ============================================

class BlingController {

    private BlingService $blingService;
    private int $tenantId;
    private string $returnUrl;

    public function __construct() {
        AuthMiddleware::require();
        $this->tenantId     = AuthMiddleware::getTenantId();
        $this->blingService = new BlingService($this->tenantId);

        // Detectar qual URL de retorno usar
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $this->returnUrl = str_starts_with($path, '/settings') ? '/settings#bling' : '/integrations/bling';
    }

    // ==========================================
    // GET /integrations/bling (legado)
    // ==========================================
    public function index(): void {
        redirect('/settings#bling');
    }

    // ==========================================
    // POST .../bling/save
    // Salva Client ID e Client Secret
    // ==========================================
    public function saveCredentials(): void {
        $csrf = sanitize($_POST['csrf_token'] ?? '');
        if (!AuthMiddleware::verifyCsrf($csrf)) {
            setFlash('error', 'Token de segurança inválido.');
            redirect($this->returnUrl);
        }

        $clientId     = sanitize($_POST['client_id']     ?? '');
        $clientSecret = sanitize($_POST['client_secret'] ?? '');

        if (empty($clientId) || empty($clientSecret)) {
            setFlash('error', 'Client ID e Client Secret são obrigatórios.');
            redirect($this->returnUrl);
        }

        $this->blingService->saveCredentials($clientId, $clientSecret);
        setFlash('success', 'Credenciais salvas! Agora clique em "Conectar ao Bling" para autorizar o acesso.');
        redirect($this->returnUrl);
    }

    // ==========================================
    // GET .../bling/connect
    // ==========================================
    public function connect(): void {
        if (!$this->blingService->getIntegration()) {
            setFlash('error', 'Configure as credenciais antes de conectar.');
            redirect($this->returnUrl);
        }

        $state = base64_encode(json_encode([
            'tenant_id'  => $this->tenantId,
            'token'      => bin2hex(random_bytes(16)),
            'ts'         => time(),
            'return_url' => $this->returnUrl,
        ]));

        $_SESSION['bling_oauth_state'] = $state;

        try {
            $authorizeUrl = $this->blingService->buildAuthorizeUrl($state);
            header("Location: $authorizeUrl");
            exit;
        } catch (Exception $e) {
            setFlash('error', 'Erro ao iniciar conexão: ' . $e->getMessage());
            redirect($this->returnUrl);
        }
    }

    // ==========================================
    // GET .../bling/callback
    // ==========================================
    public function callback(): void {
        $code  = sanitize($_GET['code']  ?? '');
        $state = $_GET['state'] ?? '';
        $error = sanitize($_GET['error'] ?? '');

        if ($error || empty($code)) {
            $desc = sanitize($_GET['error_description'] ?? 'Autorização negada.');
            setFlash('error', "Conexão negada pelo Bling: $desc");
            redirect('/settings#bling');
        }

        $savedState = $_SESSION['bling_oauth_state'] ?? '';
        if (empty($savedState) || $state !== $savedState) {
            setFlash('error', 'State OAuth inválido. Possível ataque CSRF. Tente novamente.');
            redirect('/settings#bling');
        }
        unset($_SESSION['bling_oauth_state']);

        $stateData = json_decode(base64_decode($state), true);
        if (empty($stateData) || (int)($stateData['tenant_id'] ?? 0) !== $this->tenantId) {
            setFlash('error', 'State inválido para este tenant.');
            redirect('/settings#bling');
        }

        if (time() - (int)($stateData['ts'] ?? 0) > 600) {
            setFlash('error', 'Link de autorização expirado. Tente novamente.');
            redirect('/settings#bling');
        }

        try {
            $this->blingService->exchangeCode($code);
            setFlash('success', '✅ Bling conectado com sucesso! Faça a primeira sincronização.');
        } catch (Exception $e) {
            setFlash('error', 'Erro ao obter token: ' . $e->getMessage());
        }

        $retUrl = $stateData['return_url'] ?? '/settings#bling';
        redirect($retUrl);
    }

    // ==========================================
    // POST .../bling/disconnect
    // ==========================================
    public function disconnect(): void {
        $csrf = sanitize($_POST['csrf_token'] ?? '');
        if (!AuthMiddleware::verifyCsrf($csrf)) {
            jsonResponse(['error' => 'Token inválido'], 403);
        }

        $this->blingService->disconnect();
        setFlash('success', 'Integração com o Bling desconectada.');
        redirect($this->returnUrl);
    }

    // ==========================================
    // POST /integrations/bling/sync (API AJAX)
    // ==========================================
    public function sync(): void {
        $csrf = sanitize($_POST['csrf_token'] ?? '');
        if (!AuthMiddleware::verifyCsrf($csrf)) {
            jsonResponse(['error' => 'Token inválido'], 403);
        }

        if (!$this->blingService->isConnected()) {
            jsonResponse(['error' => 'Bling não está conectado.'], 422);
        }

        $type       = sanitize($_POST['type'] ?? 'full');
        $dataInicio = sanitize($_POST['data_inicio'] ?? '');

        try {
            $syncer  = new BlingSync($this->tenantId);
            $results = [];

            if ($type === 'products' || $type === 'full') {
                $results['products'] = $syncer->syncProducts();
            }

            if ($type === 'orders' || $type === 'full') {
                $results['orders'] = $syncer->syncOrders($dataInicio);
            }

            jsonResponse([
                'success' => true,
                'results' => $results,
                'message' => $this->buildSyncSummary($results),
            ]);

        } catch (Exception $e) {
            jsonResponse([
                'success' => false,
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    // ==========================================
    // POST .../bling/sync-orders (form)
    // ==========================================
    public function syncOrdersForm(): void {
        $csrf = sanitize($_POST['csrf_token'] ?? '');
        if (!AuthMiddleware::verifyCsrf($csrf)) {
            setFlash('error', 'Token inválido.');
            redirect($this->returnUrl);
        }

        if (!$this->blingService->isConnected()) {
            setFlash('error', 'Bling não está conectado.');
            redirect($this->returnUrl);
        }

        try {
            $syncer = new BlingSync($this->tenantId);
            $stats  = $syncer->syncOrders();

            setFlash('success', sprintf(
                '✅ Pedidos sincronizados: %d processados, %d criados, %d atualizados.',
                $stats['processed'],
                $stats['created'],
                $stats['updated']
            ));
        } catch (Exception $e) {
            setFlash('error', '❌ Erro na sincronização: ' . $e->getMessage());
        }

        redirect($this->returnUrl);
    }

    // ==========================================
    // POST .../bling/sync-products (form)
    // ==========================================
    public function syncProductsForm(): void {
        $csrf = sanitize($_POST['csrf_token'] ?? '');
        if (!AuthMiddleware::verifyCsrf($csrf)) {
            setFlash('error', 'Token inválido.');
            redirect($this->returnUrl);
        }

        if (!$this->blingService->isConnected()) {
            setFlash('error', 'Bling não está conectado.');
            redirect($this->returnUrl);
        }

        try {
            $syncer = new BlingSync($this->tenantId);
            $stats  = $syncer->syncProducts();

            setFlash('success', sprintf(
                '✅ Produtos sincronizados: %d processados, %d criados, %d atualizados.',
                $stats['processed'],
                $stats['created'],
                $stats['updated']
            ));
        } catch (Exception $e) {
            setFlash('error', '❌ Erro na sincronização: ' . $e->getMessage());
        }

        redirect($this->returnUrl);
    }

    // ==========================================
    // GET .../bling/status (API JSON)
    // ==========================================
    public function status(): void {
        $integration = $this->blingService->getIntegration();

        if (!$integration) {
            jsonResponse(['connected' => false, 'status' => 'not_configured']);
        }

        jsonResponse([
            'connected'           => $this->blingService->isConnected(),
            'status'              => $integration['status'],
            'last_sync_at'        => $integration['last_sync_at'],
            'last_sync_orders'    => $integration['last_sync_orders'],
            'last_sync_products'  => $integration['last_sync_products'],
            'sync_orders_total'   => $integration['sync_orders_total'],
            'sync_products_total' => $integration['sync_products_total'],
            'error_message'       => $integration['error_message'],
        ]);
    }

    // ==========================================
    // POST .../bling/auto-sync
    // Salva configuração de sincronização automática
    // ==========================================
    public function saveAutoSync(): void {
        $csrf = sanitize($_POST['csrf_token'] ?? '');
        if (!AuthMiddleware::verifyCsrf($csrf)) {
            jsonResponse(['error' => 'Token inválido'], 403);
        }

        $enabled  = (bool)($_POST['enabled']  ?? true);
        $interval = (int)($_POST['interval']  ?? 60);

        AutoSyncService::saveConfig($this->tenantId, $enabled, $interval);

        jsonResponse([
            'success' => true,
            'message' => $enabled
                ? "✅ Sincronização automática ativada (a cada {$interval} minutos)."
                : '🔕 Sincronização automática desativada.',
            'status'  => AutoSyncService::getStatus($this->tenantId),
        ]);
    }

    // ==========================================
    // GET .../bling/auto-sync-status (AJAX)
    // ==========================================
    public function autoSyncStatus(): void {
        jsonResponse(AutoSyncService::getStatus($this->tenantId));
    }

    // ==========================================
    // Helpers
    // ==========================================
    private function buildSyncSummary(array $results): string {
        $parts = [];
        if (isset($results['products'])) {
            $p = $results['products'];
            $parts[] = "Produtos: {$p['processed']} processados ({$p['created']} criados, {$p['updated']} atualizados)";
        }
        if (isset($results['orders'])) {
            $o = $results['orders'];
            $parts[] = "Pedidos: {$o['processed']} processados ({$o['created']} criados, {$o['updated']} atualizados)";
        }
        return implode(' | ', $parts);
    }
}
