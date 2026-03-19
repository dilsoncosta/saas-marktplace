<?php
// ============================================
// Controller: BlingController
// Gerencia OAuth2, configuração e sincronização
// ============================================

class BlingController {

    private BlingService $blingService;
    private int $tenantId;

    public function __construct() {
        AuthMiddleware::require();
        $this->tenantId     = AuthMiddleware::getTenantId();
        $this->blingService = new BlingService($this->tenantId);
    }

    // ==========================================
    // GET /integrations/bling
    // Página de configuração da integração
    // ==========================================
    public function index(): void {
        $company     = AuthMiddleware::getCompany();
        $csrf        = AuthMiddleware::csrf();
        $integration = $this->blingService->getIntegration();
        $logs        = $integration ? $this->blingService->getSyncLogs(10) : [];
        $error       = getFlash('error');
        $success     = getFlash('success');

        render('integrations/bling', compact(
            'company', 'csrf', 'integration', 'logs', 'error', 'success'
        ));
    }

    // ==========================================
    // POST /integrations/bling/save
    // Salva Client ID e Client Secret
    // ==========================================
    public function saveCredentials(): void {
        $csrf = sanitize($_POST['csrf_token'] ?? '');
        if (!AuthMiddleware::verifyCsrf($csrf)) {
            setFlash('error', 'Token de segurança inválido.');
            redirect('/integrations/bling');
        }

        $clientId     = sanitize($_POST['client_id']     ?? '');
        $clientSecret = sanitize($_POST['client_secret'] ?? '');

        if (empty($clientId) || empty($clientSecret)) {
            setFlash('error', 'Client ID e Client Secret são obrigatórios.');
            redirect('/integrations/bling');
        }

        $this->blingService->saveCredentials($clientId, $clientSecret);
        setFlash('success', 'Credenciais salvas! Agora clique em "Conectar ao Bling" para autorizar o acesso.');
        redirect('/integrations/bling');
    }

    // ==========================================
    // GET /integrations/bling/connect
    // Redireciona para página de autorização do Bling
    // ==========================================
    public function connect(): void {
        if (!$this->blingService->getIntegration()) {
            setFlash('error', 'Configure as credenciais antes de conectar.');
            redirect('/integrations/bling');
        }

        // Gerar state anti-CSRF (incluindo tenant_id)
        $state = base64_encode(json_encode([
            'tenant_id' => $this->tenantId,
            'token'     => bin2hex(random_bytes(16)),
            'ts'        => time(),
        ]));

        // Salvar state na sessão para validação no callback
        $_SESSION['bling_oauth_state'] = $state;

        try {
            $authorizeUrl = $this->blingService->buildAuthorizeUrl($state);
            header("Location: $authorizeUrl");
            exit;
        } catch (Exception $e) {
            setFlash('error', 'Erro ao iniciar conexão: ' . $e->getMessage());
            redirect('/integrations/bling');
        }
    }

    // ==========================================
    // GET /integrations/bling/callback
    // Recebe o authorization_code do Bling
    // ==========================================
    public function callback(): void {
        $code  = sanitize($_GET['code']  ?? '');
        $state = $_GET['state'] ?? '';
        $error = sanitize($_GET['error'] ?? '');

        // Usuário recusou a autorização
        if ($error || empty($code)) {
            $desc = sanitize($_GET['error_description'] ?? 'Autorização negada.');
            setFlash('error', "Conexão negada pelo Bling: $desc");
            redirect('/integrations/bling');
        }

        // Validar state
        $savedState = $_SESSION['bling_oauth_state'] ?? '';
        if (empty($savedState) || $state !== $savedState) {
            setFlash('error', 'State OAuth inválido. Possível ataque CSRF. Tente novamente.');
            redirect('/integrations/bling');
        }
        unset($_SESSION['bling_oauth_state']);

        // Validar que state pertence ao tenant correto
        $stateData = json_decode(base64_decode($state), true);
        if (empty($stateData) || (int)($stateData['tenant_id'] ?? 0) !== $this->tenantId) {
            setFlash('error', 'State inválido para este tenant.');
            redirect('/integrations/bling');
        }

        // Verificar expiração do state (10 min)
        if (time() - (int)($stateData['ts'] ?? 0) > 600) {
            setFlash('error', 'Link de autorização expirado. Tente novamente.');
            redirect('/integrations/bling');
        }

        try {
            $this->blingService->exchangeCode($code);
            setFlash('success', '✅ Bling conectado com sucesso! Faça a primeira sincronização.');
        } catch (Exception $e) {
            setFlash('error', 'Erro ao obter token: ' . $e->getMessage());
        }

        redirect('/integrations/bling');
    }

    // ==========================================
    // POST /integrations/bling/disconnect
    // Desconecta a integração
    // ==========================================
    public function disconnect(): void {
        $csrf = sanitize($_POST['csrf_token'] ?? '');
        if (!AuthMiddleware::verifyCsrf($csrf)) {
            jsonResponse(['error' => 'Token inválido'], 403);
        }

        $this->blingService->disconnect();
        setFlash('success', 'Integração com o Bling desconectada.');
        redirect('/integrations/bling');
    }

    // ==========================================
    // POST /integrations/bling/sync
    // Sincronização manual (pedidos + produtos)
    // ==========================================
    public function sync(): void {
        $csrf = sanitize($_POST['csrf_token'] ?? '');
        if (!AuthMiddleware::verifyCsrf($csrf)) {
            jsonResponse(['error' => 'Token inválido'], 403);
        }

        if (!$this->blingService->isConnected()) {
            jsonResponse(['error' => 'Bling não está conectado.'], 422);
        }

        $type       = sanitize($_POST['type'] ?? 'full');     // 'orders', 'products', 'full'
        $dataInicio = sanitize($_POST['data_inicio'] ?? '');   // opcional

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
    // POST /integrations/bling/sync-orders-only
    // Sync apenas de pedidos (via form tradicional)
    // ==========================================
    public function syncOrdersForm(): void {
        $csrf = sanitize($_POST['csrf_token'] ?? '');
        if (!AuthMiddleware::verifyCsrf($csrf)) {
            setFlash('error', 'Token inválido.');
            redirect('/integrations/bling');
        }

        if (!$this->blingService->isConnected()) {
            setFlash('error', 'Bling não está conectado.');
            redirect('/integrations/bling');
        }

        $dataInicio = sanitize($_POST['data_inicio'] ?? date('Y-m-d', strtotime('-30 days')));

        try {
            $syncer  = new BlingSync($this->tenantId);
            $stats   = $syncer->syncOrders($dataInicio);

            setFlash('success', sprintf(
                '✅ Pedidos sincronizados: %d processados, %d criados, %d atualizados.',
                $stats['processed'],
                $stats['created'],
                $stats['updated']
            ));
        } catch (Exception $e) {
            setFlash('error', '❌ Erro na sincronização: ' . $e->getMessage());
        }

        redirect('/integrations/bling');
    }

    // ==========================================
    // POST /integrations/bling/sync-products-only
    // ==========================================
    public function syncProductsForm(): void {
        $csrf = sanitize($_POST['csrf_token'] ?? '');
        if (!AuthMiddleware::verifyCsrf($csrf)) {
            setFlash('error', 'Token inválido.');
            redirect('/integrations/bling');
        }

        if (!$this->blingService->isConnected()) {
            setFlash('error', 'Bling não está conectado.');
            redirect('/integrations/bling');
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

        redirect('/integrations/bling');
    }

    // ==========================================
    // GET /integrations/bling/status (API JSON)
    // ==========================================
    public function status(): void {
        $integration = $this->blingService->getIntegration();

        if (!$integration) {
            jsonResponse(['connected' => false, 'status' => 'not_configured']);
        }

        jsonResponse([
            'connected'          => $this->blingService->isConnected(),
            'status'             => $integration['status'],
            'last_sync_at'       => $integration['last_sync_at'],
            'last_sync_orders'   => $integration['last_sync_orders'],
            'last_sync_products' => $integration['last_sync_products'],
            'sync_orders_total'  => $integration['sync_orders_total'],
            'sync_products_total'=> $integration['sync_products_total'],
            'error_message'      => $integration['error_message'],
        ]);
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
