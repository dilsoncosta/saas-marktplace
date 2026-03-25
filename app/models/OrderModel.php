<?php
// ============================================
// Model: Orders com Multitenant
// ============================================

class OrderModel extends BaseModel {
    protected string $table = 'orders';

    public function __construct(int $tenantId) {
        parent::__construct($tenantId);
    }

    // ==========================================
    // Listagem paginada com filtros
    // ==========================================
    public function getOrders(
        int    $page       = 1,
        int    $perPage    = 50,
        string $search     = '',
        string $status     = '',
        string $marketplace = '',
        string $startDate  = '',
        string $endDate    = ''
    ): array {
        $offset = ($page - 1) * $perPage;
        $where  = ['o.tenant_id = :tenant_id'];
        $params = [':tenant_id' => $this->tenantId];

        if ($search !== '') {
            $where[]           = "(o.order_number LIKE :search OR o.customer_name LIKE :search)";
            $params[':search'] = "%$search%";
        }
        if ($status !== '') {
            $where[]           = "o.status = :status";
            $params[':status'] = $status;
        }
        if ($marketplace !== '') {
            $where[]               = "o.marketplace = :marketplace";
            $params[':marketplace'] = $marketplace;
        }
        if ($startDate !== '') {
            $where[]              = "date(o.order_date) >= :start";
            $params[':start']     = $startDate;
        }
        if ($endDate !== '') {
            $where[]             = "date(o.order_date) <= :end";
            $params[':end']      = $endDate;
        }

        $whereSQL = implode(' AND ', $where);

        $sql = "
            SELECT 
                o.*,
                COALESCE(cnt.items_count, 0) as items_count
            FROM orders o
            LEFT JOIN (
                SELECT order_id, COUNT(*) as items_count
                FROM order_items
                WHERE tenant_id = :tenant_id2
                GROUP BY order_id
            ) cnt ON cnt.order_id = o.id
            WHERE $whereSQL
            ORDER BY o.order_date DESC, o.id DESC
            LIMIT :limit OFFSET :offset
        ";
        $params[':tenant_id2'] = $this->tenantId;
        $params[':limit']      = $perPage;
        $params[':offset']     = $offset;

        return $this->query($sql, $params);
    }

    // Total de pedidos com filtros (para paginação)
    public function countOrders(
        string $search     = '',
        string $status     = '',
        string $marketplace = '',
        string $startDate  = '',
        string $endDate    = ''
    ): int {
        $where  = ['tenant_id = :tenant_id'];
        $params = [':tenant_id' => $this->tenantId];

        if ($search !== '') {
            $where[]           = "(order_number LIKE :search OR customer_name LIKE :search)";
            $params[':search'] = "%$search%";
        }
        if ($status !== '') {
            $where[]           = "status = :status";
            $params[':status'] = $status;
        }
        if ($marketplace !== '') {
            $where[]               = "marketplace = :marketplace";
            $params[':marketplace'] = $marketplace;
        }
        if ($startDate !== '') {
            $where[]          = "date(order_date) >= :start";
            $params[':start'] = $startDate;
        }
        if ($endDate !== '') {
            $where[]         = "date(order_date) <= :end";
            $params[':end']  = $endDate;
        }

        $whereSQL = implode(' AND ', $where);
        $row = $this->query("SELECT COUNT(*) as cnt FROM orders WHERE $whereSQL", $params);
        return (int)($row[0]['cnt'] ?? 0);
    }

    // ==========================================
    // KPIs do período
    // ==========================================
    public function getKpis(string $startDate, string $endDate): array {
        $sql = "
            SELECT
                COUNT(*)                                            as total_orders,
                COUNT(CASE WHEN status='completed' THEN 1 END)     as completed,
                COUNT(CASE WHEN status='processing' THEN 1 END)    as processing,
                COUNT(CASE WHEN status='returned' THEN 1 END)      as returned,
                COUNT(CASE WHEN status='cancelled' THEN 1 END)     as cancelled,
                COALESCE(SUM(CASE WHEN status != 'cancelled' AND status != 'returned' THEN total_amount END), 0) as gross_revenue,
                COALESCE(SUM(CASE WHEN status != 'cancelled' AND status != 'returned' THEN net_amount END), 0)   as net_revenue,
                COALESCE(SUM(CASE WHEN status != 'cancelled' AND status != 'returned' THEN fee_amount END), 0)   as total_fees,
                COALESCE(AVG(CASE WHEN status != 'cancelled' AND status != 'returned' THEN total_amount END), 0) as avg_ticket
            FROM orders
            WHERE tenant_id = :tenant_id
              AND date(order_date) BETWEEN :start AND :end
        ";
        $rows = $this->query($sql, [
            ':tenant_id' => $this->tenantId,
            ':start'     => $startDate,
            ':end'       => $endDate,
        ]);
        return $rows[0] ?? [];
    }

    // ==========================================
    // Pedidos por dia (para gráfico)
    // ==========================================
    public function getByDay(string $startDate, string $endDate): array {
        $sql = "
            SELECT
                date(order_date) as day,
                COUNT(*)          as orders,
                COALESCE(SUM(CASE WHEN status != 'cancelled' AND status != 'returned' THEN total_amount END), 0) as revenue
            FROM orders
            WHERE tenant_id = :tenant_id
              AND date(order_date) BETWEEN :start AND :end
            GROUP BY date(order_date)
            ORDER BY day ASC
        ";
        return $this->query($sql, [
            ':tenant_id' => $this->tenantId,
            ':start'     => $startDate,
            ':end'       => $endDate,
        ]);
    }

    // ==========================================
    // Detalhes de um pedido + itens
    // ==========================================
    public function getById(int $id): ?array {
        $rows = $this->query(
            "SELECT * FROM orders WHERE id = :id AND tenant_id = :tid",
            [':id' => $id, ':tid' => $this->tenantId]
        );
        if (empty($rows)) return null;
        $order = $rows[0];

        // Itens do pedido
        $items = $this->query("
            SELECT oi.*, p.name as product_name, p.sku
            FROM order_items oi
            LEFT JOIN products p ON p.id = oi.product_id AND p.tenant_id = oi.tenant_id
            WHERE oi.order_id = :order_id AND oi.tenant_id = :tid
        ", [':order_id' => $id, ':tid' => $this->tenantId]);

        $order['items'] = $items;
        return $order;
    }

    // ==========================================
    // Por marketplace
    // ==========================================
    public function getByMarketplace(string $startDate, string $endDate): array {
        $sql = "
            SELECT
                marketplace,
                COUNT(*) as orders,
                COALESCE(SUM(CASE WHEN status != 'cancelled' AND status != 'returned' THEN total_amount END), 0) as revenue
            FROM orders
            WHERE tenant_id = :tenant_id
              AND date(order_date) BETWEEN :start AND :end
            GROUP BY marketplace
            ORDER BY revenue DESC
        ";
        return $this->query($sql, [
            ':tenant_id' => $this->tenantId,
            ':start'     => $startDate,
            ':end'       => $endDate,
        ]);
    }

    // ==========================================
    // Status disponíveis para filtro
    // ==========================================
    public function getStatuses(): array {
        $rows = $this->query(
            "SELECT DISTINCT status FROM orders WHERE tenant_id = :tid ORDER BY status",
            [':tid' => $this->tenantId]
        );
        return array_column($rows, 'status');
    }

    // ==========================================
    // Marketplaces disponíveis
    // ==========================================
    public function getMarketplaces(): array {
        $rows = $this->query(
            "SELECT DISTINCT marketplace FROM orders WHERE tenant_id = :tid ORDER BY marketplace",
            [':tid' => $this->tenantId]
        );
        return array_column($rows, 'marketplace');
    }
}
