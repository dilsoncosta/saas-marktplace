<?php
// ============================================
// Model: Products com Multitenant
// ============================================

class ProductModel extends BaseModel {
    protected string $table = 'products';

    public function __construct(int $tenantId) {
        parent::__construct($tenantId);
    }

    public function getAll(): array {
        return $this->findAll(orderBy: 'name ASC');
    }

    public function getById(int $id): ?array {
        return $this->findById($id);
    }

    public function create(array $data): int {
        return $this->insert($data);
    }

    public function update(int $id, array $data): bool {
        return parent::update($id, $data);
    }

    // ==========================================
    // Ranking de Produtos
    // ==========================================

    public function getRanking(string $startDate, string $endDate, string $orderBy = 'revenue'): array {
        $orderClause = match($orderBy) {
            'quantity' => 'total_qty DESC',
            'margin'   => 'margin_pct DESC',
            default    => 'total_revenue DESC',
        };

        // total_price calculado: quantity * unit_price - discount (não existe coluna total_price)
        $sql = "
            SELECT 
                p.id,
                p.sku,
                p.name,
                p.cost_price,
                p.stock_quantity,
                p.category,
                COALESCE(SUM(oi.quantity), 0) as total_qty,
                COALESCE(SUM(oi.quantity * oi.unit_price - oi.discount), 0) as total_revenue,
                COALESCE(SUM(oi.quantity * oi.cost_price), 0) as total_cost,
                COALESCE(SUM(oi.quantity * oi.unit_price - oi.discount) - SUM(oi.quantity * oi.cost_price), 0) as gross_profit,
                CASE 
                    WHEN SUM(oi.quantity * oi.unit_price - oi.discount) > 0 
                    THEN ROUND(((SUM(oi.quantity * oi.unit_price - oi.discount) - SUM(oi.quantity * oi.cost_price)) / SUM(oi.quantity * oi.unit_price - oi.discount)) * 100, 1)
                    ELSE 0 
                END as margin_pct
            FROM products p
            LEFT JOIN order_items oi ON oi.product_id = p.id 
                AND oi.tenant_id = p.tenant_id
            LEFT JOIN orders o ON o.id = oi.order_id 
                AND o.status != 'cancelled'
                AND date(o.order_date) BETWEEN :start AND :end
            WHERE p.tenant_id = :tenant_id
              AND p.status = 'active'
            GROUP BY p.id
            ORDER BY $orderClause
        ";
        return $this->query($sql, [
            ':tenant_id' => $this->tenantId,
            ':start'     => $startDate,
            ':end'       => $endDate,
        ]);
    }

    // ==========================================
    // Curva ABC automática
    // ==========================================

    public function getAbcCurve(string $startDate, string $endDate): array {
        $products = $this->getRanking($startDate, $endDate, 'revenue');

        if (empty($products)) return [];

        $totalRevenue = array_sum(array_column($products, 'total_revenue'));
        if ($totalRevenue <= 0) return array_map(fn($p) => array_merge($p, ['abc_class' => 'C', 'revenue_pct' => 0, 'cumulative_pct' => 0]), $products);

        // Regra de Pareto (80/20):
        // Classe A: produtos que representam 80% da receita (os mais importantes)
        // Classe B: próximos 15% (até 95%)
        // Classe C: últimos 5% (cauda longa)
        $cumulative = 0;
        $result     = [];

        foreach ($products as $p) {
            $pct        = ($p['total_revenue'] / $totalRevenue) * 100;
            $cumulative += $pct;

            $class = 'C';
            if ($cumulative <= 80) {
                $class = 'A'; // top 80% da receita → classe A
            } elseif ($cumulative <= 95) {
                $class = 'B'; // 80–95% → classe B
            }
            // > 95% → classe C

            $result[] = array_merge($p, [
                'abc_class'      => $class,
                'revenue_pct'    => round($pct, 2),
                'cumulative_pct' => round($cumulative, 2),
            ]);
        }

        return $result;
    }

    // ==========================================
    // Produtos Parados
    // ==========================================

    public function getSlowMoving(int $days = 30): array {
        $limitDate = date('Y-m-d', strtotime("-{$days} days"));

        $sql = "
            SELECT 
                p.id,
                p.sku,
                p.name,
                p.stock_quantity,
                p.cost_price,
                ABS(p.stock_quantity) * p.cost_price as stock_value,
                MAX(o.order_date) as last_sale_date,
                CASE 
                    WHEN MAX(o.order_date) IS NULL THEN 'Nunca vendido'
                    ELSE CAST(ROUND(julianday('now') - julianday(MAX(o.order_date))) AS TEXT) || ' dias'
                END as days_without_sale,
                COALESCE(julianday('now') - julianday(MAX(o.order_date)), 9999) as days_since_sale
            FROM products p
            LEFT JOIN order_items oi ON oi.product_id = p.id AND oi.tenant_id = p.tenant_id
            LEFT JOIN orders o ON o.id = oi.order_id 
                AND o.status NOT IN ('cancelled','returned')
            WHERE p.tenant_id = :tenant_id
              AND p.status = 'active'
            GROUP BY p.id
            HAVING MAX(o.order_date) IS NULL OR MAX(o.order_date) < :limit_date
            ORDER BY days_since_sale DESC
        ";
        return $this->query($sql, [
            ':tenant_id'  => $this->tenantId,
            ':limit_date' => $limitDate,
        ]);
    }

    // ==========================================
    // Lucratividade por produto
    // ==========================================

    public function getProfitability(string $startDate, string $endDate): array {
        // Tenta primeiro via order_items (dados reais de vendas)
        $sqlWithItems = "
            SELECT 
                p.id,
                p.sku,
                p.name,
                p.cost_price,
                p.sale_price,
                p.category,
                COALESCE(SUM(oi.quantity), 0) as total_qty,
                COALESCE(SUM(oi.quantity * oi.unit_price - oi.discount), 0) as gross_revenue,
                COALESCE(SUM(o.fee_amount / NULLIF((SELECT COUNT(*) FROM order_items WHERE order_id = o.id AND tenant_id = oi.tenant_id), 0)), 0) as marketplace_fees,
                COALESCE(SUM(oi.quantity * COALESCE(oi.cost_price, p.cost_price)), 0) as cogs,
                COALESCE(SUM(oi.quantity * oi.unit_price - oi.discount) - SUM(oi.quantity * COALESCE(oi.cost_price, p.cost_price)), 0) as gross_profit,
                CASE 
                    WHEN SUM(oi.quantity * oi.unit_price - oi.discount) > 0 
                    THEN ROUND(((SUM(oi.quantity * oi.unit_price - oi.discount) - SUM(oi.quantity * COALESCE(oi.cost_price, p.cost_price))) / SUM(oi.quantity * oi.unit_price - oi.discount)) * 100, 1)
                    ELSE 0 
                END as gross_margin_pct,
                COALESCE(AVG(oi.unit_price), p.sale_price) as avg_sale_price
            FROM products p
            INNER JOIN order_items oi ON oi.product_id = p.id AND oi.tenant_id = p.tenant_id
            INNER JOIN orders o ON o.id = oi.order_id 
                AND o.tenant_id = p.tenant_id
                AND o.status NOT IN ('cancelled', 'returned')
                AND date(o.order_date) BETWEEN :start AND :end
            WHERE p.tenant_id = :tenant_id
              AND p.status = 'active'
            GROUP BY p.id
            ORDER BY gross_revenue DESC
        ";
        $withItems = $this->query($sqlWithItems, [
            ':tenant_id' => $this->tenantId,
            ':start'     => $startDate,
            ':end'       => $endDate,
        ]);

        if (!empty($withItems)) {
            return $withItems;
        }

        // Fallback: sem order_items — mostrar margem potencial por produto
        // usando preço de venda e custo cadastrados (análise de catálogo)
        $sqlFallback = "
            SELECT 
                p.id,
                p.sku,
                p.name,
                p.cost_price,
                p.sale_price,
                p.category,
                p.stock_quantity as total_qty,
                ROUND(p.stock_quantity * p.sale_price, 2) as gross_revenue,
                0.0 as marketplace_fees,
                ROUND(p.stock_quantity * p.cost_price, 2) as cogs,
                ROUND(p.stock_quantity * (p.sale_price - p.cost_price), 2) as gross_profit,
                CASE 
                    WHEN p.sale_price > 0 
                    THEN ROUND(((p.sale_price - p.cost_price) / p.sale_price) * 100, 1)
                    ELSE 0 
                END as gross_margin_pct,
                p.sale_price as avg_sale_price
            FROM products p
            WHERE p.tenant_id = :tenant_id
              AND p.status = 'active'
              AND p.sale_price > 0
              AND p.cost_price > 0
              AND p.stock_quantity > 0
            ORDER BY gross_profit DESC
        ";
        return $this->query($sqlFallback, [':tenant_id' => $this->tenantId]);
    }

    // ==========================================
    // Projeção de Estoque
    // ==========================================

    public function getStockProjection(): array {
        $sql = "
            WITH sales_30 AS (
                SELECT 
                    oi.product_id,
                    SUM(oi.quantity) as qty_30d
                FROM order_items oi
                JOIN orders o ON o.id = oi.order_id AND o.status NOT IN ('cancelled','returned')
                WHERE oi.tenant_id = :tenant_id
                  AND date(o.order_date) >= date('now', '-30 days')
                GROUP BY oi.product_id
            ),
            sales_60 AS (
                SELECT 
                    oi.product_id,
                    SUM(oi.quantity) as qty_60d
                FROM order_items oi
                JOIN orders o ON o.id = oi.order_id AND o.status NOT IN ('cancelled','returned')
                WHERE oi.tenant_id = :tenant_id2
                  AND date(o.order_date) >= date('now', '-60 days')
                GROUP BY oi.product_id
            ),
            sales_90 AS (
                SELECT 
                    oi.product_id,
                    SUM(oi.quantity) as qty_90d
                FROM order_items oi
                JOIN orders o ON o.id = oi.order_id AND o.status NOT IN ('cancelled','returned')
                WHERE oi.tenant_id = :tenant_id3
                  AND date(o.order_date) >= date('now', '-90 days')
                GROUP BY oi.product_id
            )
            SELECT 
                p.id,
                p.sku,
                p.name,
                p.stock_quantity,
                p.cost_price,
                p.stock_quantity * p.cost_price as stock_value,
                COALESCE(s30.qty_30d, 0) as qty_30d,
                COALESCE(s60.qty_60d, 0) as qty_60d,
                COALESCE(s90.qty_90d, 0) as qty_90d,
                ROUND(COALESCE(s30.qty_30d, 0) / 30.0, 2) as daily_avg_30d,
                ROUND(COALESCE(s60.qty_60d, 0) / 60.0, 2) as daily_avg_60d,
                ROUND(COALESCE(s90.qty_90d, 0) / 90.0, 2) as daily_avg_90d,
                CASE 
                    WHEN COALESCE(s30.qty_30d, 0) > 0 AND p.stock_quantity > 0
                    THEN ROUND(p.stock_quantity / (COALESCE(s30.qty_30d, 0) / 30.0), 0)
                    WHEN COALESCE(s30.qty_30d, 0) > 0 AND p.stock_quantity <= 0
                    THEN 0
                    ELSE 9999 
                END as days_remaining
            FROM products p
            LEFT JOIN sales_30 s30 ON s30.product_id = p.id
            LEFT JOIN sales_60 s60 ON s60.product_id = p.id
            LEFT JOIN sales_90 s90 ON s90.product_id = p.id
            WHERE p.tenant_id = :tenant_id4
              AND p.status = 'active'
              AND (p.stock_quantity > 0 OR COALESCE(s30.qty_30d, 0) > 0)
            ORDER BY days_remaining ASC
        ";
        return $this->query($sql, [
            ':tenant_id'  => $this->tenantId,
            ':tenant_id2' => $this->tenantId,
            ':tenant_id3' => $this->tenantId,
            ':tenant_id4' => $this->tenantId,
        ]);
    }

    public function getStockSummary(): array {
        $sql = "
            SELECT 
                COUNT(*) as total_products,
                SUM(stock_quantity) as total_units,
                SUM(stock_quantity * cost_price) as total_value,
                SUM(CASE WHEN stock_quantity = 0 THEN 1 ELSE 0 END) as out_of_stock,
                SUM(CASE WHEN stock_quantity > 0 AND stock_quantity <= 5 THEN 1 ELSE 0 END) as low_stock
            FROM products
            WHERE tenant_id = :tenant_id AND status = 'active'
        ";
        return $this->queryOne($sql, [':tenant_id' => $this->tenantId]) ?? [];
    }
}
