<?php
// ============================================
// Service: BlingService
// API v3 — OAuth2 + Endpoints completos
// Base: https://api.bling.com.br/Api/v3
// Auth: https://www.bling.com.br/Api/v3/oauth/token
// ============================================

class BlingService {

    // URLs oficiais da API Bling v3
    const BASE_URL       = 'https://api.bling.com.br/Api/v3';
    const TOKEN_URL      = 'https://www.bling.com.br/Api/v3/oauth/token';
    const AUTHORIZE_URL  = 'https://www.bling.com.br/Api/v3/oauth/authorize';

    // Limites oficiais
    const RATE_LIMIT_PER_SEC = 3;
    const RATE_LIMIT_PER_DAY = 120000;
    const PER_PAGE           = 100;

    private PDO $db;
    private int $tenantId;
    private ?array $integration = null;

    public function __construct(int $tenantId) {
        $this->db       = Database::getInstance();
        $this->tenantId = $tenantId;
        $this->integration = $this->loadIntegration();
    }

    // ==========================================
    // Gerenciamento da Integração
    // ==========================================

    private function loadIntegration(): ?array {
        $stmt = $this->db->prepare(
            "SELECT * FROM bling_integrations WHERE tenant_id = :tenant_id LIMIT 1"
        );
        $stmt->execute([':tenant_id' => $this->tenantId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getIntegration(): ?array {
        return $this->integration;
    }

    public function isConnected(): bool {
        return $this->integration !== null
            && $this->integration['status'] === 'active'
            && !empty($this->integration['access_token']);
    }

    public function saveCredentials(string $clientId, string $clientSecret): void {
        $stmt = $this->db->prepare("
            INSERT INTO bling_integrations (tenant_id, client_id, client_secret, status)
            VALUES (:tenant_id, :client_id, :client_secret, 'pending')
            ON CONFLICT(tenant_id) DO UPDATE SET
                client_id = excluded.client_id,
                client_secret = excluded.client_secret,
                status = 'pending',
                access_token = NULL,
                refresh_token = NULL,
                token_expires_at = NULL,
                error_message = NULL,
                updated_at = CURRENT_TIMESTAMP
        ");
        $stmt->execute([
            ':tenant_id'     => $this->tenantId,
            ':client_id'     => $clientId,
            ':client_secret' => $clientSecret,
        ]);
        $this->integration = $this->loadIntegration();
    }

    public function saveTokens(string $accessToken, string $refreshToken, int $expiresIn = 3600): void {
        $expiresAt = date('Y-m-d H:i:s', time() + $expiresIn - 60); // 1 min de margem
        $stmt = $this->db->prepare("
            UPDATE bling_integrations
            SET access_token    = :access_token,
                refresh_token   = :refresh_token,
                token_expires_at = :expires_at,
                status          = 'active',
                error_message   = NULL,
                updated_at      = CURRENT_TIMESTAMP
            WHERE tenant_id = :tenant_id
        ");
        $stmt->execute([
            ':access_token'  => $accessToken,
            ':refresh_token' => $refreshToken,
            ':expires_at'    => $expiresAt,
            ':tenant_id'     => $this->tenantId,
        ]);
        $this->integration = $this->loadIntegration();
    }

    public function setError(string $message): void {
        $stmt = $this->db->prepare("
            UPDATE bling_integrations
            SET status = 'error', error_message = :msg, updated_at = CURRENT_TIMESTAMP
            WHERE tenant_id = :tenant_id
        ");
        $stmt->execute([':msg' => $message, ':tenant_id' => $this->tenantId]);
        $this->integration = $this->loadIntegration();
    }

    public function disconnect(): void {
        $stmt = $this->db->prepare("
            UPDATE bling_integrations
            SET status = 'disconnected',
                access_token = NULL,
                refresh_token = NULL,
                token_expires_at = NULL,
                updated_at = CURRENT_TIMESTAMP
            WHERE tenant_id = :tenant_id
        ");
        $stmt->execute([':tenant_id' => $this->tenantId]);
        $this->integration = $this->loadIntegration();
    }

    // ==========================================
    // OAuth2 — Fluxo de Autorização
    // ==========================================

    /**
     * Gera a URL de autorização para redirecionar o usuário ao Bling
     */
    public function buildAuthorizeUrl(string $state): string {
        if (!$this->integration) {
            throw new RuntimeException('Credenciais não configuradas.');
        }

        $params = http_build_query([
            'response_type' => 'code',
            'client_id'     => $this->integration['client_id'],
            'state'         => $state,
        ]);

        return self::AUTHORIZE_URL . '?' . $params;
    }

    /**
     * Troca o authorization_code por access_token + refresh_token
     */
    public function exchangeCode(string $code): array {
        if (!$this->integration) {
            throw new RuntimeException('Credenciais não configuradas.');
        }

        $response = $this->postToken([
            'grant_type' => 'authorization_code',
            'code'       => $code,
        ]);

        $this->saveTokens(
            $response['access_token'],
            $response['refresh_token'],
            (int)($response['expires_in'] ?? 3600)
        );

        return $response;
    }

    /**
     * Renova o access_token usando o refresh_token
     */
    public function refreshAccessToken(): bool {
        if (!$this->integration || empty($this->integration['refresh_token'])) {
            return false;
        }

        try {
            $response = $this->postToken([
                'grant_type'    => 'refresh_token',
                'refresh_token' => $this->integration['refresh_token'],
            ]);

            $this->saveTokens(
                $response['access_token'],
                $response['refresh_token'] ?? $this->integration['refresh_token'],
                (int)($response['expires_in'] ?? 3600)
            );

            return true;
        } catch (Exception $e) {
            $this->setError('Erro ao renovar token: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * POST para o endpoint de token (com Basic Auth)
     */
    private function postToken(array $params): array {
        $credentials = base64_encode(
            $this->integration['client_id'] . ':' . $this->integration['client_secret']
        );

        $ch = curl_init(self::TOKEN_URL);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query($params),
            CURLOPT_HTTPHEADER     => [
                'Authorization: Basic ' . $credentials,
                'Content-Type: application/x-www-form-urlencoded',
                'Accept: application/json',
            ],
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $body   = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error  = curl_error($ch);
        curl_close($ch);

        if ($error) {
            throw new RuntimeException("cURL error: $error");
        }

        $data = json_decode($body, true);

        if ($status !== 200 || empty($data['access_token'])) {
            $msg = $data['error_description'] ?? $data['error'] ?? "HTTP $status";
            throw new RuntimeException("Falha na autenticação Bling: $msg");
        }

        return $data;
    }

    // ==========================================
    // HTTP Client — GET/POST autenticados
    // ==========================================

    /**
     * Garante que o token está válido (auto-refresh se expirado)
     */
    private function ensureValidToken(): void {
        if (!$this->integration) {
            throw new RuntimeException('Integração Bling não configurada.');
        }

        if ($this->integration['status'] !== 'active') {
            throw new RuntimeException('Integração Bling não está ativa. Status: ' . $this->integration['status']);
        }

        // Verificar se o token vai expirar nos próximos 2 minutos
        if (!empty($this->integration['token_expires_at'])) {
            $expiresAt = strtotime($this->integration['token_expires_at']);
            if (time() >= $expiresAt - 120) {
                if (!$this->refreshAccessToken()) {
                    throw new RuntimeException('Não foi possível renovar o token de acesso.');
                }
            }
        }
    }

    /**
     * GET autenticado na API Bling
     */
    public function get(string $endpoint, array $params = []): array {
        $this->ensureValidToken();

        $url = self::BASE_URL . $endpoint;
        if (!empty($params)) {
            $url .= '?' . http_build_query($params);
        }

        return $this->request('GET', $url);
    }

    /**
     * POST autenticado na API Bling
     */
    public function post(string $endpoint, array $body = []): array {
        $this->ensureValidToken();
        return $this->request('POST', self::BASE_URL . $endpoint, $body);
    }

    /**
     * PATCH autenticado na API Bling
     */
    public function patch(string $endpoint, array $body = []): array {
        $this->ensureValidToken();
        return $this->request('PATCH', self::BASE_URL . $endpoint, $body);
    }

    /**
     * Executa a requisição HTTP com retry em 401
     */
    private function request(string $method, string $url, array $body = [], int $retry = 0): array {
        $headers = [
            'Authorization: Bearer ' . $this->integration['access_token'],
            'Content-Type: application/json',
            'Accept: application/json',
        ];

        $ch = curl_init($url);
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_USERAGENT      => 'SellSense/1.0',
        ];

        if ($method === 'POST') {
            $opts[CURLOPT_POST]       = true;
            $opts[CURLOPT_POSTFIELDS] = json_encode($body);
        } elseif ($method === 'PATCH') {
            $opts[CURLOPT_CUSTOMREQUEST] = 'PATCH';
            $opts[CURLOPT_POSTFIELDS]    = json_encode($body);
        }

        curl_setopt_array($ch, $opts);
        $responseBody = curl_exec($ch);
        $statusCode   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError    = curl_error($ch);
        curl_close($ch);

        if ($curlError) {
            throw new RuntimeException("cURL error: $curlError");
        }

        // Token expirado — tentar refresh uma vez
        if ($statusCode === 401 && $retry === 0) {
            if ($this->refreshAccessToken()) {
                return $this->request($method, $url, $body, 1);
            }
            throw new RuntimeException('Token expirado e não foi possível renovar.');
        }

        if ($statusCode === 429) {
            // Rate limit — backoff exponencial: 2s, 4s, 8s
            $wait = (int)pow(2, $retry + 1);
            sleep($wait);
            if ($retry < 4) {
                return $this->request($method, $url, $body, $retry + 1);
            }
            throw new RuntimeException('Rate limit da API Bling atingido após várias tentativas.');
        }

        $data = json_decode($responseBody, true);

        if ($statusCode >= 400) {
            $errorMsg = '';
            if (isset($data['error']['fields'])) {
                $errorMsg = implode(', ', array_column($data['error']['fields'], 'msg'));
            } elseif (isset($data['error']['message'])) {
                $errorMsg = $data['error']['message'];
            } else {
                $errorMsg = "HTTP $statusCode";
            }
            throw new RuntimeException("Bling API error: $errorMsg");
        }

        return $data ?? [];
    }

    // ==========================================
    // Endpoints de Produtos
    // ==========================================

    /**
     * Lista produtos do Bling com paginação automática
     */
    public function getProdutos(int $pagina = 1, array $filtros = []): array {
        return $this->get('/produtos', array_merge([
            'pagina'   => $pagina,
            'limite'   => self::PER_PAGE,
            'situacao' => 'A', // Apenas ativos
        ], $filtros));
    }

    /**
     * Busca produto por ID
     */
    public function getProduto(int $id): array {
        return $this->get("/produtos/{$id}");
    }

    /**
     * Busca saldo de estoque de um produto
     */
    public function getEstoqueProduto(int $produtoId): array {
        return $this->get("/estoques/{$produtoId}");
    }

    /**
     * Lista todos os produtos (todas as páginas)
     */
    public function getAllProdutos(array $filtros = []): array {
        $all    = [];
        $pagina = 1;

        do {
            $response = $this->getProdutos($pagina, $filtros);
            $items    = $response['data'] ?? [];
            $all      = array_merge($all, $items);
            $pagina++;

            // Respeitar rate limit (max 3 req/seg)
            if (!empty($items)) usleep(350000); // 350ms
        } while (count($items) >= self::PER_PAGE);

        return $all;
    }

    // ==========================================
    // Endpoints de Pedidos
    // ==========================================

    /**
     * Lista pedidos com paginação
     */
    public function getPedidos(int $pagina = 1, array $filtros = []): array {
        return $this->get('/pedidos/vendas', array_merge([
            'pagina'  => $pagina,
            'limite'  => self::PER_PAGE,
        ], $filtros));
    }

    /**
     * Busca pedido por ID (com itens)
     */
    public function getPedido(int $id): array {
        return $this->get("/pedidos/vendas/{$id}");
    }

    /**
     * Lista todos os pedidos a partir de uma data
     */
    public function getAllPedidos(string $dataInicio = '', string $dataFim = ''): array {
        $all     = [];
        $pagina  = 1;
        $filtros = [];

        if ($dataInicio) $filtros['dataInicial'] = $dataInicio;
        if ($dataFim)    $filtros['dataFinal']   = $dataFim;

        do {
            $response = $this->getPedidos($pagina, $filtros);
            $items    = $response['data'] ?? [];
            $all      = array_merge($all, $items);
            $pagina++;

            if (!empty($items)) usleep(350000);
        } while (count($items) >= self::PER_PAGE);

        return $all;
    }

    // ==========================================
    // Endpoint de Contatos (clientes)
    // ==========================================

    public function getContato(int $id): array {
        return $this->get("/contatos/{$id}");
    }

    /**
     * Lista contatos paginado
     */
    public function getContatos(int $pagina = 1, array $filtros = []): array {
        return $this->get('/contatos', array_merge([
            'pagina' => $pagina,
            'limite' => self::PER_PAGE,
        ], $filtros));
    }

    /**
     * Lista todos os contatos (clientes) do Bling
     */
    public function getAllContatos(): array {
        $all    = [];
        $pagina = 1;

        do {
            $response = $this->getContatos($pagina);
            $items    = $response['data'] ?? [];
            $all      = array_merge($all, $items);
            $pagina++;

            if (!empty($items)) usleep(350000); // respeitar rate limit
        } while (count($items) >= self::PER_PAGE);

        return $all;
    }

    /**
     * Busca um pedido pelo número (campo 'numero' do Bling)
     */
    public function getPedidoByNumero(string $numero): array {
        $response = $this->getPedidos(1, ['numero' => $numero]);
        $items    = $response['data'] ?? [];
        return !empty($items) ? $items[0] : [];
    }

    // ==========================================
    // Atualizar sync stats
    // ==========================================

    public function updateSyncStats(string $type, int $total): void {
        $field = $type === 'orders' ? 'last_sync_orders' : 'last_sync_products';
        $count = $type === 'orders' ? 'sync_orders_total' : 'sync_products_total';

        $stmt = $this->db->prepare("
            UPDATE bling_integrations
            SET {$field} = CURRENT_TIMESTAMP,
                {$count} = {$count} + :total,
                last_sync_at = CURRENT_TIMESTAMP,
                status = 'active',
                error_message = NULL,
                updated_at = CURRENT_TIMESTAMP
            WHERE tenant_id = :tenant_id
        ");
        $stmt->execute([':total' => $total, ':tenant_id' => $this->tenantId]);
        $this->integration = $this->loadIntegration();
    }

    // ==========================================
    // Logs de Sincronização
    // ==========================================

    public function startSyncLog(string $type): int {
        $stmt = $this->db->prepare("
            INSERT INTO bling_sync_logs (tenant_id, type, status)
            VALUES (:tenant_id, :type, 'running')
        ");
        $stmt->execute([':tenant_id' => $this->tenantId, ':type' => $type]);
        return (int)$this->db->lastInsertId();
    }

    public function finishSyncLog(int $logId, string $status, array $stats = [], ?string $error = null): void {
        $stmt = $this->db->prepare("
            UPDATE bling_sync_logs
            SET status             = :status,
                records_processed  = :processed,
                records_created    = :created,
                records_updated    = :updated,
                records_skipped    = :skipped,
                error_message      = :error,
                finished_at        = CURRENT_TIMESTAMP
            WHERE id = :id
        ");
        $stmt->execute([
            ':status'    => $status,
            ':processed' => $stats['processed'] ?? 0,
            ':created'   => $stats['created']   ?? 0,
            ':updated'   => $stats['updated']   ?? 0,
            ':skipped'   => $stats['skipped']   ?? 0,
            ':error'     => $error,
            ':id'        => $logId,
        ]);
    }

    public function getSyncLogs(int $limit = 20): array {
        $stmt = $this->db->prepare("
            SELECT * FROM bling_sync_logs
            WHERE tenant_id = :tenant_id
            ORDER BY started_at DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':tenant_id', $this->tenantId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
