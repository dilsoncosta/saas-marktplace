<?php
// ============================================
// Service: BlingSync
// Sincroniza pedidos, produtos e clientes do Bling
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
        $results['products']  = $this->syncProducts();
        $results['customers'] = $this->syncCustomers();
        $results['orders']    = $this->syncOrders($dataInicio);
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
    // SYNC DE CLIENTES (CONTATOS BLING)
    // ==========================================

    public function syncCustomers(): array {
        $stats = ['processed' => 0, 'created' => 0, 'updated' => 0, 'skipped' => 0];

        try {
            $contatos = $this->bling->getAllContatos();
            $stats['processed'] = count($contatos);

            $batchSize = 50;
            $batches   = array_chunk($contatos, $batchSize);

            foreach ($batches as $batch) {
                $this->db->beginTransaction();
                try {
                    foreach ($batch as $contato) {
                        try {
                            $result = $this->upsertCustomer($contato);
                            $stats[$result]++;
                        } catch (Exception $e) {
                            $stats['skipped']++;
                            error_log("BlingSync::syncCustomers contato {$contato['id']}: " . $e->getMessage());
                        }
                    }
                    $this->db->commit();
                } catch (Exception $e) {
                    $this->db->rollBack();
                    error_log("BlingSync::syncCustomers batch rollback: " . $e->getMessage());
                }
            }

        } catch (Exception $e) {
            error_log("BlingSync::syncCustomers error: " . $e->getMessage());
        }

        return $stats;
    }

    /**
     * Insere ou atualiza cliente no banco local a partir de contato Bling
     */
    private function upsertCustomer(array $c): string {
        $blingId  = (int)($c['id'] ?? 0);
        if ($blingId <= 0) return 'skipped';

        $name     = trim($c['nome']      ?? $c['razaoSocial'] ?? '');
        $email    = trim(strtolower($c['email'] ?? ''));
        $phone    = trim($c['telefone']  ?? $c['celular'] ?? '');
        $document = trim($c['cpfCnpj']   ?? $c['cnpj'] ?? $c['cpf'] ?? '');
        $city     = trim($c['cidade']    ?? '');
        $state    = trim($c['uf']        ?? $c['estado'] ?? '');
        $address  = trim($c['endereco']  ?? '');
        $type     = $c['tipo']           ?? '';

        if (empty($name)) return 'skipped';

        // Verificar se existe pelo bling_id
        $stmt = $this->db->prepare(
            "SELECT id FROM customers WHERE tenant_id = :tid AND bling_id = :bid LIMIT 1"
        );
        $stmt->execute([':tid' => $this->tenantId, ':bid' => $blingId]);
        $row = $stmt->fetch();

        if ($row) {
            $this->db->prepare("
                UPDATE customers
                SET name       = :name,
                    email      = :email,
                    phone      = :phone,
                    document   = :document,
                    city       = :city,
                    state      = :state,
                    address    = :address,
                    bling_type = :type,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = :id AND tenant_id = :tid
            ")->execute([
                ':name'     => $name,
                ':email'    => $email ?: null,
                ':phone'    => $phone ?: null,
                ':document' => $document ?: null,
                ':city'     => $city ?: null,
                ':state'    => $state ?: null,
                ':address'  => $address ?: null,
                ':type'     => $type ?: null,
                ':id'       => $row['id'],
                ':tid'      => $this->tenantId,
            ]);
            return 'updated';
        }

        // Verificar se existe por e-mail (para vincular sem bling_id)
        $existingId = null;
        if (!empty($email)) {
            $stmtEmail = $this->db->prepare(
                "SELECT id FROM customers WHERE tenant_id = :tid AND email = :email AND bling_id IS NULL LIMIT 1"
            );
            $stmtEmail->execute([':tid' => $this->tenantId, ':email' => $email]);
            $rowEmail = $stmtEmail->fetch();
            if ($rowEmail) $existingId = $rowEmail['id'];
        }

        if ($existingId) {
            $this->db->prepare("
                UPDATE customers
                SET name       = :name,
                    phone      = :phone,
                    document   = :document,
                    city       = :city,
                    state      = :state,
                    address    = :address,
                    bling_id   = :bid,
                    bling_type = :type,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = :id AND tenant_id = :tid
            ")->execute([
                ':name'     => $name,
                ':phone'    => $phone ?: null,
                ':document' => $document ?: null,
                ':city'     => $city ?: null,
                ':state'    => $state ?: null,
                ':address'  => $address ?: null,
                ':bid'      => $blingId,
                ':type'     => $type ?: null,
                ':id'       => $existingId,
                ':tid'      => $this->tenantId,
            ]);
            return 'updated';
        }

        // Criar novo cliente
        $this->db->prepare("
            INSERT INTO customers
                (tenant_id, name, email, phone, document, city, state, address, bling_id, bling_type)
            VALUES
                (:tid, :name, :email, :phone, :document, :city, :state, :address, :bid, :type)
        ")->execute([
            ':tid'      => $this->tenantId,
            ':name'     => $name,
            ':email'    => $email ?: null,
            ':phone'    => $phone ?: null,
            ':document' => $document ?: null,
            ':city'     => $city ?: null,
            ':state'    => $state ?: null,
            ':address'  => $address ?: null,
            ':bid'      => $blingId,
            ':type'     => $type ?: null,
        ]);
        return 'created';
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
     * Vincula ao cliente pelo bling_id do contato ou pelo nome
     */
    private function upsertOrder(array $bo): string {
        $orderNumber = $bo['numero']    ?? ('BLING-' . $bo['id']);
        $orderDate   = !empty($bo['data']) ? $bo['data'] : date('Y-m-d');
        // Bling retorna data como "YYYY-MM-DD" ou "DD/MM/YYYY"
        if (str_contains($orderDate, '/')) {
            [$d, $m, $y] = explode('/', $orderDate);
            $orderDate   = "$y-$m-$d";
        }

        $total    = (float)($bo['total']            ?? 0);
        $frete    = (float)($bo['totalFrete']       ?? 0);
        $desconto = (float)($bo['totalDescontos']   ?? 0);

        // Bling v3: situacao.valor indica o tipo genérico (0=Em Aberto, 1=Atendido, 2=Cancelado)
        // situacao.id é customizável por empresa — usar valor como mapeamento primário
        $situacaoId    = (int)($bo['situacao']['id']    ?? 4);
        $situacaoValor = (int)($bo['situacao']['valor'] ?? -1);

        if ($situacaoValor === 1) {
            $status = 'completed';   // Atendido
        } elseif ($situacaoValor === 2) {
            $status = 'cancelled';   // Cancelado
        } elseif ($situacaoValor === 0) {
            // Em Aberto: mapear pelo ID para identificar etapa específica
            $status = self::SITUACAO_MAP[$situacaoId] ?? 'pending';
        } else {
            // Fallback pelo ID
            $status = self::SITUACAO_MAP[$situacaoId] ?? 'processing';
        }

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

        // Taxa do marketplace
        $fee = (float)($bo['taxaComissao'] ?? 0);
        if ($fee === 0.0 && $total > 0) {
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

        $contato      = $bo['contato'] ?? [];
        $customerName = trim($contato['nome'] ?? '');
        $blingContatoId = (int)($contato['id'] ?? 0);

        // Resolver customer_id local
        $customerId = $this->resolveCustomerId($blingContatoId, $customerName, $contato);

        // Verificar se pedido já existe
        $existing = $this->db->prepare(
            "SELECT id FROM orders WHERE tenant_id = :tid AND order_number = :num LIMIT 1"
        );
        $existing->execute([':tid' => $this->tenantId, ':num' => $orderNumber]);
        $row = $existing->fetch();

        if ($row) {
            // Atualizar pedido existente — incluindo status e customer_id
            $this->db->prepare("
                UPDATE orders
                SET status          = :status,
                    total_amount    = :total,
                    fee_amount      = :fee,
                    shipping_amount = :frete,
                    discount_amount = :desconto,
                    marketplace     = :marketplace,
                    customer_name   = :customer,
                    customer_id     = :customer_id
                WHERE id = :id AND tenant_id = :tid
            ")->execute([
                ':status'      => $status,
                ':total'       => $total,
                ':fee'         => $fee,
                ':frete'       => $frete,
                ':desconto'    => $desconto,
                ':marketplace' => $marketplace,
                ':customer'    => $customerName,
                ':customer_id' => $customerId,
                ':id'          => $row['id'],
                ':tid'         => $this->tenantId,
            ]);

            $orderId = $row['id'];
            $this->syncOrderItems($orderId, $bo);
            return 'updated';
        } else {
            // Inserir pedido novo
            $this->db->prepare("
                INSERT INTO orders
                    (tenant_id, order_number, marketplace, customer_name, customer_id, status,
                     total_amount, fee_amount, shipping_amount, discount_amount, order_date)
                VALUES
                    (:tid, :num, :marketplace, :customer, :customer_id, :status,
                     :total, :fee, :frete, :desconto, :date)
            ")->execute([
                ':tid'         => $this->tenantId,
                ':num'         => $orderNumber,
                ':marketplace' => $marketplace,
                ':customer'    => $customerName,
                ':customer_id' => $customerId,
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
     * Resolve customer_id local a partir de dados do contato Bling
     * Prioridade: bling_id → e-mail → nome → criar novo
     */
    private function resolveCustomerId(int $blingContatoId, string $customerName, array $contato): ?int {
        if (empty($customerName)) return null;

        // 1. Buscar pelo bling_id do contato
        if ($blingContatoId > 0) {
            $stmt = $this->db->prepare(
                "SELECT id FROM customers WHERE tenant_id = :tid AND bling_id = :bid LIMIT 1"
            );
            $stmt->execute([':tid' => $this->tenantId, ':bid' => $blingContatoId]);
            $row = $stmt->fetch();
            if ($row) return (int)$row['id'];
        }

        // 2. Buscar pelo e-mail
        $email = trim(strtolower($contato['email'] ?? ''));
        if (!empty($email)) {
            $stmt = $this->db->prepare(
                "SELECT id FROM customers WHERE tenant_id = :tid AND email = :email LIMIT 1"
            );
            $stmt->execute([':tid' => $this->tenantId, ':email' => $email]);
            $row = $stmt->fetch();
            if ($row) {
                // Atualizar bling_id se ainda não tem
                if ($blingContatoId > 0) {
                    $this->db->prepare(
                        "UPDATE customers SET bling_id = :bid WHERE id = :id AND bling_id IS NULL"
                    )->execute([':bid' => $blingContatoId, ':id' => $row['id']]);
                }
                return (int)$row['id'];
            }
        }

        // 3. Buscar pelo nome exato
        $stmt = $this->db->prepare(
            "SELECT id FROM customers WHERE tenant_id = :tid AND LOWER(name) = LOWER(:name) LIMIT 1"
        );
        $stmt->execute([':tid' => $this->tenantId, ':name' => $customerName]);
        $row = $stmt->fetch();
        if ($row) {
            if ($blingContatoId > 0) {
                $this->db->prepare(
                    "UPDATE customers SET bling_id = :bid WHERE id = :id AND bling_id IS NULL"
                )->execute([':bid' => $blingContatoId, ':id' => $row['id']]);
            }
            return (int)$row['id'];
        }

        // 4. Criar cliente automaticamente a partir dos dados do pedido
        $phone    = trim($contato['telefone'] ?? $contato['celular'] ?? '');
        $document = trim($contato['cpfCnpj']  ?? '');
        $city     = trim($contato['cidade']   ?? '');
        $state    = trim($contato['uf']       ?? '');

        $this->db->prepare("
            INSERT INTO customers (tenant_id, name, email, phone, document, city, state, bling_id)
            VALUES (:tid, :name, :email, :phone, :document, :city, :state, :bid)
        ")->execute([
            ':tid'      => $this->tenantId,
            ':name'     => $customerName,
            ':email'    => $email ?: null,
            ':phone'    => $phone ?: null,
            ':document' => $document ?: null,
            ':city'     => $city ?: null,
            ':state'    => $state ?: null,
            ':bid'      => $blingContatoId ?: null,
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Re-sincroniza itens de um pedido específico (público, para uso externo)
     */
    public function resyncOrderItems(int $orderId, array $bo): void {
        $this->syncOrderItems($orderId, $bo);
    }

    /**
     * Reprocessa em lote pedidos sem itens buscando detalhes na API Bling
     * Roda no cron automático para recuperar itens gradualmente
     */
    public function resyncMissingItems(int $batchSize = 50): array {
        $stats = ['processed' => 0, 'updated' => 0, 'errors' => 0];

        // Buscar pedidos sem itens (mais recentes primeiro)
        $stmt = $this->db->prepare("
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
        $stmt->bindValue(':tid',  $this->tenantId, PDO::PARAM_INT);
        $stmt->bindValue(':tid2', $this->tenantId, PDO::PARAM_INT);
        $stmt->bindValue(':lim',  $batchSize,       PDO::PARAM_INT);
        $stmt->execute();
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stats['processed'] = count($orders);
        if (empty($orders)) return $stats;

        foreach ($orders as $order) {
            try {
                $search = $this->bling->getPedidoByNumero($order['order_number']);
                if (empty($search)) { continue; }

                $blingId = (int)($search['id'] ?? 0);
                if ($blingId <= 0) { continue; }

                $resp   = $this->bling->getPedido($blingId);
                $detail = $resp['data'] ?? $resp;

                if (!empty($detail['itens']) || !empty($detail['items'])) {
                    $this->db->beginTransaction();
                    try {
                        $this->syncOrderItems((int)$order['id'], $detail);
                        $this->db->commit();
                        $stats['updated']++;
                    } catch (Exception $e) {
                        $this->db->rollBack();
                        $stats['errors']++;
                    }
                }

                usleep(350000); // respeitar rate limit

            } catch (Exception $e) {
                $stats['errors']++;
                error_log("BlingSync::resyncMissingItems order #{$order['order_number']}: " . $e->getMessage());
            }
        }

        return $stats;
    }

    /**
     * Sincroniza itens do pedido
     * Compatível com Bling API v3 — os itens vêm em $bo['itens']
     */
    private function syncOrderItems(int $orderId, array $bo): void {
        $itens = $bo['itens'] ?? [];
        if (empty($itens)) {
            $itens = $bo['items'] ?? [];
        }
        if (empty($itens)) return;

        // Remover itens existentes deste pedido (para re-sincronizar)
        $this->db->prepare(
            "DELETE FROM order_items WHERE order_id = :oid AND tenant_id = :tid"
        )->execute([':oid' => $orderId, ':tid' => $this->tenantId]);

        foreach ($itens as $item) {
            $produto   = $item['produto'] ?? [];
            $sku       = $item['codigo']     ?? $produto['codigo']    ?? '';
            $descricao = $item['descricao']  ?? $produto['descricao'] ?? $produto['nome'] ?? ('Produto ' . $sku);
            $qty       = (int)(  $item['quantidade'] ?? 1);
            $unitPrice = (float)($item['valor']      ?? $item['preco'] ?? 0);
            $discount  = (float)($item['desconto']   ?? 0);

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
