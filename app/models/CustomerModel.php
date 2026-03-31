<?php
// ============================================
// Model: Customers com Multitenant
// ============================================

class CustomerModel extends BaseModel {
    protected string $table = 'customers';

    public function __construct(int $tenantId) {
        parent::__construct($tenantId);
    }

    // Listagem paginada com busca e filtro de inatividade
    public function getCustomers(
        int    $page     = 1,
        int    $perPage  = 50,
        string $search   = '',
        string $orderBy  = 'name',
        string $inactive = ''   // '15', '30', '60'
    ): array {
        $offset = ($page - 1) * $perPage;
        $where  = ['c.tenant_id = :tenant_id'];
        $params = [':tenant_id' => $this->tenantId];

        if ($search !== '') {
            $where[]           = "(c.name LIKE :search OR c.email LIKE :search OR c.phone LIKE :search OR c.document LIKE :search)";
            $params[':search'] = "%$search%";
        }

        // Filtro de inatividade: clientes sem pedidos nos últimos N dias
        $inactiveHaving = '';
        if ($inactive !== '' && in_array($inactive, ['15', '30', '60'])) {
            $inactiveHaving = "HAVING (last_order_date IS NULL OR last_order_date < date('now','-{$inactive} days'))";
        }

        $allowedOrder = ['name', 'total_orders', 'total_spent', 'last_order_date', 'created_at'];
        if (!in_array($orderBy, $allowedOrder)) $orderBy = 'name';
        $orderDir = ($orderBy === 'name' || $orderBy === 'created_at') ? 'ASC' : 'DESC';
        if ($orderBy === 'last_order_date') $orderDir = 'DESC';

        $whereSQL = implode(' AND ', $where);

        $sql = "
            SELECT
                c.*,
                COUNT(DISTINCT o.id)                        AS total_orders,
                COALESCE(SUM(CASE WHEN o.status NOT IN ('cancelled','returned') THEN o.total_amount END), 0) AS total_spent,
                MAX(o.order_date)                           AS last_order_date,
                COALESCE(AVG(CASE WHEN o.status NOT IN ('cancelled','returned') THEN o.total_amount END), 0) AS avg_ticket
            FROM customers c
            LEFT JOIN orders o ON o.customer_id = c.id AND o.tenant_id = c.tenant_id
            WHERE $whereSQL
            GROUP BY c.id
            $inactiveHaving
            ORDER BY $orderBy $orderDir
            LIMIT :limit OFFSET :offset
        ";
        $params[':limit']  = $perPage;
        $params[':offset'] = $offset;

        return $this->query($sql, $params);
    }

    // Total de clientes (para paginação) com filtro de inatividade
    public function countCustomers(string $search = '', string $inactive = ''): int {
        $where  = ['c.tenant_id = :tenant_id'];
        $params = [':tenant_id' => $this->tenantId];

        if ($search !== '') {
            $where[]           = "(c.name LIKE :search OR c.email LIKE :search OR c.phone LIKE :search OR c.document LIKE :search)";
            $params[':search'] = "%$search%";
        }

        $whereSQL     = implode(' AND ', $where);
        $inactiveHaving = '';
        if ($inactive !== '' && in_array($inactive, ['15', '30', '60'])) {
            $inactiveHaving = "HAVING (last_order_date IS NULL OR last_order_date < date('now','-{$inactive} days'))";
        }

        $sql = "
            SELECT COUNT(*) AS cnt FROM (
                SELECT c.id, MAX(o.order_date) AS last_order_date
                FROM customers c
                LEFT JOIN orders o ON o.customer_id = c.id AND o.tenant_id = c.tenant_id
                WHERE $whereSQL
                GROUP BY c.id
                $inactiveHaving
            )
        ";
        $row = $this->query($sql, $params);
        return (int)($row[0]['cnt'] ?? 0);
    }

    // Buscar cliente por ID com stats
    public function getById(int $id): ?array {
        $sql = "
            SELECT
                c.*,
                COUNT(DISTINCT o.id)                        AS total_orders,
                COALESCE(SUM(CASE WHEN o.status NOT IN ('cancelled','returned') THEN o.total_amount END), 0) AS total_spent,
                MAX(o.order_date)                           AS last_order_date,
                COALESCE(AVG(CASE WHEN o.status NOT IN ('cancelled','returned') THEN o.total_amount END), 0) AS avg_ticket,
                COUNT(CASE WHEN o.status = 'cancelled' THEN 1 END) AS cancelled_orders
            FROM customers c
            LEFT JOIN orders o ON o.customer_id = c.id AND o.tenant_id = c.tenant_id
            WHERE c.id = :id AND c.tenant_id = :tenant_id
            GROUP BY c.id
        ";
        $rows = $this->query($sql, [':id' => $id, ':tenant_id' => $this->tenantId]);
        return $rows[0] ?? null;
    }

    // Pedidos de um cliente
    public function getOrders(int $customerId, int $page = 1, int $perPage = 20): array {
        $offset = ($page - 1) * $perPage;
        $sql = "
            SELECT o.*, COALESCE(cnt.items_count, 0) AS items_count
            FROM orders o
            LEFT JOIN (
                SELECT order_id, COUNT(*) AS items_count
                FROM order_items WHERE tenant_id = :tid2
                GROUP BY order_id
            ) cnt ON cnt.order_id = o.id
            WHERE o.customer_id = :customer_id AND o.tenant_id = :tenant_id
            ORDER BY o.order_date DESC
            LIMIT :limit OFFSET :offset
        ";
        return $this->query($sql, [
            ':customer_id' => $customerId,
            ':tenant_id'   => $this->tenantId,
            ':tid2'        => $this->tenantId,
            ':limit'       => $perPage,
            ':offset'      => $offset,
        ]);
    }

    public function countOrders(int $customerId): int {
        $row = $this->query(
            "SELECT COUNT(*) AS cnt FROM orders WHERE customer_id = :cid AND tenant_id = :tid",
            [':cid' => $customerId, ':tid' => $this->tenantId]
        );
        return (int)($row[0]['cnt'] ?? 0);
    }

    // Criar cliente
    public function create(array $data): int {
        return $this->insert($data);
    }

    // Atualizar cliente
    public function updateCustomer(int $id, array $data): bool {
        $data['updated_at'] = gmdate('Y-m-d H:i:s');
        return parent::update($id, $data);
    }

    // Excluir cliente
    public function deleteCustomer(int $id): bool {
        $stmt = $this->db->prepare(
            "DELETE FROM customers WHERE id = :id AND tenant_id = :tid"
        );
        $stmt->execute([':id' => $id, ':tid' => $this->tenantId]);
        return $stmt->rowCount() > 0;
    }

    // Resumo geral
    public function getSummary(): array {
        $sql = "
            SELECT
                COUNT(DISTINCT c.id) AS total_customers,
                COUNT(DISTINCT CASE WHEN o.order_date >= date('now','-30 days') THEN c.id END) AS active_30d,
                COALESCE(SUM(CASE WHEN o.status NOT IN ('cancelled','returned') THEN o.total_amount END), 0) AS total_revenue,
                COALESCE(AVG(CASE WHEN o.status NOT IN ('cancelled','returned') THEN o.total_amount END), 0) AS avg_ticket
            FROM customers c
            LEFT JOIN orders o ON o.customer_id = c.id AND o.tenant_id = c.tenant_id
            WHERE c.tenant_id = :tid
        ";
        $rows = $this->query($sql, [':tid' => $this->tenantId]);
        return $rows[0] ?? [];
    }

    // Contagem de clientes inativos por período
    public function getInactivityCounts(): array {
        $sql = "
            SELECT
                COUNT(CASE WHEN (last_order_date IS NULL OR last_order_date < date('now','-15 days')) THEN 1 END)  AS inactive_15,
                COUNT(CASE WHEN (last_order_date IS NULL OR last_order_date < date('now','-30 days')) THEN 1 END)  AS inactive_30,
                COUNT(CASE WHEN (last_order_date IS NULL OR last_order_date < date('now','-60 days')) THEN 1 END)  AS inactive_60
            FROM (
                SELECT c.id, MAX(o.order_date) AS last_order_date
                FROM customers c
                LEFT JOIN orders o ON o.customer_id = c.id AND o.tenant_id = c.tenant_id
                WHERE c.tenant_id = :tid
                GROUP BY c.id
            )
        ";
        $rows = $this->query($sql, [':tid' => $this->tenantId]);
        return $rows[0] ?? ['inactive_15' => 0, 'inactive_30' => 0, 'inactive_60' => 0];
    }
}
