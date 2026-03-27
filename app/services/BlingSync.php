<?php
// ============================================
// Service: BlingSync
// Sincroniza pedidos e produtos do Bling
// com o banco local multitenant
// ============================================

class BlingSync {

    private BlingService $bling;
    private PDO $db;
    private int $tenantId;

    // Mapeamento de situações do Bling para status local
    const SITUACAO_MAP = [
        0  => 'pending',     // Em aberto
        1  => 'pending',     // Em andamento
        3  => 'cancelled',   // Cancelado
        4  => 'completed',   // Aprovado
        6  => 'processing',  // Em digitação
        7  => 'completed',   // Concluído
        9  => 'processing',  // Aguardando pagamento
        10 => 'processing',  // Verificando pagamento
        11 => 'processing',  // Preparando entrega
        12 => 'processing',  // Em transporte
        13 => 'completed',   // Entregue
        14 => 'cancelled',   // Não entregue
        15 => 'returned',    // Devolvido
        23 => 'pending',     // Aguardando retirada
        24 => 'pending',     // Em separação
        25 => 'pending',     // Em embalagem
    ];

    // Mapeamento de canais de venda para marketplace
    const CANAL_MAP = [
        'Mercado Livre'       => 'mercadolivre',
        'Shopee'              => 'shopee',
        'Amazon'              => 'amazon',
        'Magazine Luiza'      => 'magalu',
        'Americanas'          => 'americanas',
        'Magalu'              => 'magalu',
        'B2W'                 => 'americanas',
        'Via Varejo'          => 'outro',
        'Loja do Mecânico'    => 'outro',
    ];

    public function __construct(int $tenantId) {
        $this->tenantId = $tenantId;
        $this->db       = Database::getInstance();
        $this->bling    = new BlingService($tenantId);
    }

    // ==========================================
    // SYNC COMPLETO
    // ==========================================

    public function syncAll(string $dataInicio = ''): array {
        $results = [];
        $results['products'] = $this->syncProducts();
        $results['orders']   = $this->syncOrders($dataInicio);
        return $results;
    }

    // ==========================================
    // SYNC DE PRODUTOS
    // ==========================================

    public function syncProducts(): array {
        $logId = $this->bling->startSyncLog('products');
        $stats = ['processed' => 0, 'created' => 0, 'updated' => 0, 'skipped' => 0];

        try {
            $blingProducts = $this->bling->getAllProdutos();
            $stats['processed'] = count($blingProducts);

            // Processar em lotes com transação para evitar "database is locked"
            $batchSize = 50;
            $batches   = array_chunk($blingProducts, $batchSize);

            foreach ($batches as $batch) {
                $this->db->beginTransaction();
                try {
                    foreach ($batch as $bp) {
                        try {
                            $result = $this->upsertProduct($bp);
                            $stats[$result]++;
                        } catch (Exception $e) {
                            $stats['skipped']++;
                            error_log("BlingSync::syncProducts product {$bp['id']}: " . $e->getMessage());
                        }
                    }
                    $this->db->commit();
                } catch (Exception $e) {
                    $this->db->rollBack();
                    throw $e;
                }
            }

            $this->bling->updateSyncStats('products', $stats['processed']);
            $this->bling->finishSyncLog($logId, 'success', $stats);

        } catch (Exception $e) {
            $this->bling->setError($e->getMessage());
            $this->bling->finishSyncLog($logId, 'error', $stats, $e->getMessage());
            throw $e;
        }

        return $stats;
    }

    /**
     * Insere ou atualiza produto no banco local
     */
    private function upsertProduct(array $bp): string {
        $sku       = $bp['codigo']      ?? ('BLING-' . $bp['id']);
        $name      = $bp['nome']        ?? 'Sem nome';
        $salePrice = (float)($bp['preco'] ?? 0); // Bling: preco = preço de venda

        // Custo: tentar campos específicos de custo, senão 0 (não usar preco de venda como custo)
        $cost = 0.0;
        if (!empty($bp['custoMedio']))     $cost = (float)$bp['custoMedio'];
        elseif (!empty($bp['precoCusto'])) $cost = (float)$bp['precoCusto'];

        $stock    = 0;
        if (!empty($bp['estoque']['saldoVirtualTotal'])) {
            $stock = (int)$bp['estoque']['saldoVirtualTotal'];
        } elseif (!empty($bp['estoque']['saldo'])) {
            $stock = (int)$bp['estoque']['saldo'];
        }

        // Bling v3 pode retornar categoria como objeto {id, descricao} ou string
        if (!empty($bp['categoria'])) {
            if (is_array($bp['categoria'])) {
                $category = $bp['categoria']['descricao'] ?? $bp['categoria']['nome'] ?? '';
            } else {
                $category = (string)$bp['categoria'];
            }
        } else {
            $category = '';
        }
        $status   = isset($bp['situacao']) && $bp['situacao'] === 'I' ? 'inactive' : 'active';

        // Verificar se já existe pelo SKU
        $existing = $this->db->prepare(
            "SELECT id FROM products WHERE tenant_id = :tid AND sku = :sku LIMIT 1"
        );
        $existing->execute([':tid' => $this->tenantId, ':sku' => $sku]);
        $row = $existing->fetch();

        if ($row) {
            // Atualizar
            $this->db->prepare("
                UPDATE products
                SET name           = :name,
                    cost_price     = :cost,
                    sale_price     = :sale_price,
                    stock_quantity = :stock,
                    category       = :category,
                    status         = :status,
                    updated_at     = CURRENT_TIMESTAMP
                WHERE id = :id AND tenant_id = :tid
            ")->execute([
                ':name'       => $name,
                ':cost'       => $cost,
                ':sale_price' => $salePrice,
                ':stock'      => $stock,
                ':category'   => $category,
                ':status'     => $status,
                ':id'         => $row['id'],
                ':tid'        => $this->tenantId,
            ]);
            return 'updated';
        } else {
            // Inserir novo
            $this->db->prepare("
                INSERT INTO products (tenant_id, sku, name, cost_price, sale_price, stock_quantity, category, status)
                VALUES (:tid, :sku, :name, :cost, :sale_price, :stock, :category, :status)
            ")->execute([
                ':tid'        => $this->tenantId,
                ':sku'        => $sku,
                ':name'       => $name,
                ':cost'       => $cost,
                ':sale_price' => $salePrice,
                ':stock'      => $stock,
                ':category'   => $category,
                ':status'     => $status,
            ]);
            return 'created';
        }
    }

    // ==========================================
    // SYNC DE PEDIDOS
    // ==========================================

    public function syncOrders(string $dataInicio = ''): array {
        $logId = $this->bling->startSyncLog('orders');
        $stats = ['processed' => 0, 'created' => 0, 'updated' => 0, 'skipped' => 0];

        // Lógica de datas:
        // - Se nunca sincronizou: busca do dia atual até 6 meses atrás
        // - Se já sincronizou antes: busca apenas últimos 3 dias
        // - Se data manual informada: usa ela
        if (!$dataInicio) {
            $integration = $this->bling->getIntegration();
            if (empty($integration['last_sync_orders'])) {
                // Primeira sincronização: 6 meses atrás
                $dataInicio = date('Y-m-d', strtotime('-180 days'));
            } else {
                // Sincronizações seguintes: últimos 3 dias (com margem de segurança)
                $dataInicio = date('Y-m-d', strtotime('-3 days'));
            }
        }
        $dataFim = date('Y-m-d');

        try {
            // Buscar lista resumida de pedidos (sem itens)
            $blingOrders = $this->bling->getAllPedidos($dataInicio, $dataFim);
            $stats['processed'] = count($blingOrders);

            // Coletar todos os detalhes primeiro (API Bling), depois gravar em transação
            $orderDetails = [];
            foreach ($blingOrders as $boSummary) {
                $boId = (int)($boSummary['id'] ?? 0);
                if ($boId > 0) {
                    try {
                        $detailResponse = $this->bling->getPedido($boId);
                        $orderDetails[] = $detailResponse['data'] ?? $detailResponse;
                        usleep(350000); // respeitar rate limit
                    } catch (Exception $e) {
                        error_log("BlingSync: falha ao buscar detalhe do pedido {$boId}: " . $e->getMessage());
                        $orderDetails[] = $boSummary; // fallback sem itens
                    }
                } else {
                    $orderDetails[] = $boSummary;
                }
            }

            // Gravar todos os pedidos em lotes com transação
            $batchSize = 20;
            $batches   = array_chunk($orderDetails, $batchSize);

            foreach ($batches as $batch) {
                $this->db->beginTransaction();
                try {
                    foreach ($batch as $boDetail) {
                        try {
                            $result = $this->upsertOrder($boDetail);
                            $stats[$result]++;
                        } catch (Exception $e) {
                            $stats['skipped']++;
                            error_log("BlingSync::syncOrders order {$boDetail['id']}: " . $e->getMessage());
                        }
                    }
                    $this->db->commit();
                } catch (Exception $e) {
                    $this->db->rollBack();
                    error_log("BlingSync::syncOrders batch rollback: " . $e->getMessage());
                }
            }

            $this->bling->updateSyncStats('orders', $stats['processed']);
            $this->bling->finishSyncLog($logId, 'success', $stats);

        } catch (Exception $e) {
            $this->bling->setError($e->getMessage());
            $this->bling->finishSyncLog($logId, 'error', $stats, $e->getMessage());
            throw $e;
        }

        return $stats;
    }

    /**
     * Insere ou atualiza pedido no banco local
     */
    private function upsertOrder(array $bo): string {
        $orderNumber = $bo['numero']    ?? ('BLING-' . $bo['id']);
        $orderDate   = !empty($bo['data']) ? $bo['data'] : date('Y-m-d');
        // Bling retorna data como "YYYY-MM-DD" ou "DD/MM/YYYY"
        if (str_contains($orderDate, '/')) {
            [$d, $m, $y] = explode('/', $orderDate);
            $orderDate   = "$y-$m-$d";
        }

        $total       = (float)($bo['total']            ?? 0);
        $frete       = (float)($bo['totalFrete']       ?? 0);
        $desconto    = (float)($bo['totalDescontos']   ?? 0);
        $situacao    = (int)($bo['situacao']['id']      ?? 4);
        $status      = self::SITUACAO_MAP[$situacao]   ?? 'completed';

        // Identificar marketplace pelo canal de venda
        $marketplace = 'manual';
        $canal       = $bo['canalVenda']['descricao']  ?? '';
        if (!empty($canal)) {
            foreach (self::CANAL_MAP as $key => $value) {
                if (stripos($canal, $key) !== false) {
                    $marketplace = $value;
                    break;
                }
            }
        }

        // Taxa do marketplace (Bling guarda em taxaComissao ou não guarda)
        $fee = (float)($bo['taxaComissao'] ?? 0);
        if ($fee === 0.0 && $total > 0) {
            // Usar taxa padrão por marketplace se não veio do Bling
            $defaultFees = [
                'mercadolivre' => 0.15,
                'shopee'       => 0.13,
                'amazon'       => 0.17,
                'magalu'       => 0.14,
                'americanas'   => 0.16,
                'manual'       => 0.0,
            ];
            $fee = $total * ($defaultFees[$marketplace] ?? 0.05);
        }

        $customerName = trim(($bo['contato']['nome'] ?? ''));

        // Verificar se pedido já existe
        $existing = $this->db->prepare(
            "SELECT id FROM orders WHERE tenant_id = :tid AND order_number = :num LIMIT 1"
        );
        $existing->execute([':tid' => $this->tenantId, ':num' => $orderNumber]);
        $row = $existing->fetch();

        if ($row) {
            // Atualizar status
            $this->db->prepare("
                UPDATE orders
                SET status          = :status,
                    total_amount    = :total,
                    fee_amount      = :fee,
                    shipping_amount = :frete,
                    discount_amount = :desconto,
                    marketplace     = :marketplace,
                    customer_name   = :customer
                WHERE id = :id AND tenant_id = :tid
            ")->execute([
                ':status'      => $status,
                ':total'       => $total,
                ':fee'         => $fee,
                ':frete'       => $frete,
                ':desconto'    => $desconto,
                ':marketplace' => $marketplace,
                ':customer'    => $customerName,
                ':id'          => $row['id'],
                ':tid'         => $this->tenantId,
            ]);

            $orderId = $row['id'];
            $this->syncOrderItems($orderId, $bo);
            return 'updated';
        } else {
            // Inserir pedido
            $this->db->prepare("
                INSERT INTO orders
                    (tenant_id, order_number, marketplace, customer_name, status,
                     total_amount, fee_amount, shipping_amount, discount_amount, order_date)
                VALUES
                    (:tid, :num, :marketplace, :customer, :status,
                     :total, :fee, :frete, :desconto, :date)
            ")->execute([
                ':tid'         => $this->tenantId,
                ':num'         => $orderNumber,
                ':marketplace' => $marketplace,
                ':customer'    => $customerName,
                ':status'      => $status,
                ':total'       => $total,
                ':fee'         => $fee,
                ':frete'       => $frete,
                ':desconto'    => $desconto,
                ':date'        => $orderDate,
            ]);

            $orderId = (int)$this->db->lastInsertId();
            $this->syncOrderItems($orderId, $bo);
            return 'created';
        }
    }

    /**
     * Sincroniza itens do pedido
     * Compatível com Bling API v3 — os itens vêm em $bo['itens']
     * Cada item pode ter: codigo, descricao, quantidade, valor, desconto, produto.id
     */
    private function syncOrderItems(int $orderId, array $bo): void {
        // Bling v3: itens em $bo['itens']
        $itens = $bo['itens'] ?? [];
        if (empty($itens)) {
            // Tentar campo alternativo que algumas versões retornam
            $itens = $bo['items'] ?? [];
        }
        if (empty($itens)) return;

        // Remover itens existentes deste pedido (para re-sincronizar)
        $this->db->prepare(
            "DELETE FROM order_items WHERE order_id = :oid AND tenant_id = :tid"
        )->execute([':oid' => $orderId, ':tid' => $this->tenantId]);

        foreach ($itens as $item) {
            // Bling v3 pode ter produto embutido em $item['produto']
            $produto   = $item['produto'] ?? [];
            $sku       = $item['codigo']     ?? $produto['codigo']    ?? '';
            $descricao = $item['descricao']  ?? $produto['descricao'] ?? $produto['nome'] ?? ('Produto ' . $sku);
            $qty       = (int)(  $item['quantidade'] ?? 1);
            $unitPrice = (float)($item['valor']      ?? $item['preco'] ?? 0);
            $discount  = (float)($item['desconto']   ?? 0);

            // total_price = qty * unitPrice - discount
            $totalPrice = ($qty * $unitPrice) - $discount;

            if ($qty <= 0 || $unitPrice <= 0) continue;

            // Buscar produto local pelo SKU
            $productId = $this->findOrCreateProduct($sku, array_merge($item, [
                'descricao' => $descricao,
                'valor'     => $unitPrice,
            ]));

            if (!$productId) continue;

            // Buscar custo atual do produto
            $costStmt = $this->db->prepare(
                "SELECT cost_price FROM products WHERE id = :pid AND tenant_id = :tid"
            );
            $costStmt->execute([':pid' => $productId, ':tid' => $this->tenantId]);
            $costRow   = $costStmt->fetch();
            $costPrice = $costRow ? (float)$costRow['cost_price'] : 0;

            // Inserir item com total_price calculado
            $this->db->prepare("
                INSERT OR REPLACE INTO order_items
                    (tenant_id, order_id, product_id, quantity, unit_price, cost_price, discount)
                VALUES (:tid, :oid, :pid, :qty, :price, :cost, :discount)
            ")->execute([
                ':tid'      => $this->tenantId,
                ':oid'      => $orderId,
                ':pid'      => $productId,
                ':qty'      => $qty,
                ':price'    => $unitPrice,
                ':cost'     => $costPrice,
                ':discount' => $discount,
            ]);
        }
    }

    /**
     * Encontra produto pelo SKU ou cria um básico
     */
    private function findOrCreateProduct(string $sku, array $item): ?int {
        if (empty($sku)) return null;

        $stmt = $this->db->prepare(
            "SELECT id FROM products WHERE tenant_id = :tid AND sku = :sku LIMIT 1"
        );
        $stmt->execute([':tid' => $this->tenantId, ':sku' => $sku]);
        $row = $stmt->fetch();

        if ($row) return (int)$row['id'];

        // Criar produto básico
        $name = $item['descricao'] ?? ('Produto ' . $sku);
        $this->db->prepare("
            INSERT INTO products (tenant_id, sku, name, cost_price, sale_price, stock_quantity, status)
            VALUES (:tid, :sku, :name, 0, :price, 0, 'active')
        ")->execute([
            ':tid'   => $this->tenantId,
            ':sku'   => $sku,
            ':name'  => $name,
            ':price' => (float)($item['valor'] ?? 0),
        ]);

        return (int)$this->db->lastInsertId();
    }
}
