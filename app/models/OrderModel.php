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
    // Dashboard - Resumo de Vendas
    // ==========================================

    public function getSummary(string $startDate, string $endDate): array {
        $sql = "
            SELECT 
                COUNT(*) as total_orders,
                COALESCE(SUM(total_amount), 0) as total_revenue,
                COALESCE(SUM(fee_amount), 0) as total_fees,
                COALESCE(SUM(net_amount), 0) as net_revenue,
                COALESCE(AVG(total_amount), 0) as avg_ticket,
                COALESCE(SUM(total_amount) / NULLIF(COUNT(DISTINCT date(order_date)), 0), 0) as avg_daily_revenue
            FROM orders
            WHERE tenant_id = :tenant_id
              AND status != 'cancelled'
              AND date(order_date) BETWEEN :start AND :end
        ";
        return $this->queryOne($sql, [
            ':tenant_id' => $this->tenantId,
            ':start'     => $startDate,
            ':end'       => $endDate,
        ]) ?? [];
    }

    public function getDailyRevenue(string $startDate, string $endDate): array {
        $sql = "
            SELECT 
                date(order_date) as day,
                COUNT(*) as total_orders,
                COALESCE(SUM(total_amount), 0) as revenue,
                COALESCE(SUM(net_amount), 0) as net_revenue
            FROM orders
            WHERE tenant_id = :tenant_id
              AND status != 'cancelled'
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

    public function getRevenueToday(): array {
        $today = date('Y-m-d');
        return $this->getSummary($today, $today);
    }

    public function getRevenueThisWeek(): array {
        $start = date('Y-m-d', strtotime('monday this week'));
        $end   = date('Y-m-d');
        return $this->getSummary($start, $end);
    }

    public function getRevenueThisMonth(): array {
        $start = date('Y-m-01');
        $end   = date('Y-m-d');
        return $this->getSummary($start, $end);
    }

    public function getRevenueLastMonth(): array {
        $start = date('Y-m-01', strtotime('first day of last month'));
        $end   = date('Y-m-t', strtotime('last day of last month'));
        return $this->getSummary($start, $end);
    }

    public function getMonthForecast(): array {
        $daysInMonth  = (int)date('t');
        $currentDay   = (int)date('j');
        $start        = date('Y-m-01');
        $today        = date('Y-m-d');

        $current = $this->getSummary($start, $today);
        $currentRevenue = (float)($current['total_revenue'] ?? 0);

        $avgDaily    = $currentDay > 0 ? $currentRevenue / $currentDay : 0;
        $forecast    = $avgDaily * $daysInMonth;
        $remaining   = $avgDaily * ($daysInMonth - $currentDay);

        return [
            'current_revenue' => $currentRevenue,
            'avg_daily'       => $avgDaily,
            'forecast'        => $forecast,
            'remaining'       => $remaining,
            'days_remaining'  => $daysInMonth - $currentDay,
            'current_day'     => $currentDay,
            'days_in_month'   => $daysInMonth,
            'progress_pct'    => $daysInMonth > 0 ? round(($currentDay / $daysInMonth) * 100, 1) : 0,
        ];
    }

    public function getByMarketplace(string $startDate, string $endDate): array {
        $sql = "
            SELECT 
                marketplace,
                COUNT(*) as total_orders,
                COALESCE(SUM(total_amount), 0) as revenue,
                COALESCE(SUM(fee_amount), 0) as fees,
                COALESCE(AVG(total_amount), 0) as avg_ticket
            FROM orders
            WHERE tenant_id = :tenant_id
              AND status != 'cancelled'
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

    public function getRecentOrders(int $limit = 10): array {
        $sql = "
            SELECT o.*, 
                   COUNT(oi.id) as item_count
            FROM orders o
            LEFT JOIN order_items oi ON oi.order_id = o.id AND oi.tenant_id = o.tenant_id
            WHERE o.tenant_id = :tenant_id
            GROUP BY o.id
            ORDER BY o.order_date DESC
            LIMIT :limit
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':tenant_id', $this->tenantId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getPeriodComparison(int $days = 30): array {
        $endCurrent   = date('Y-m-d');
        $startCurrent = date('Y-m-d', strtotime("-{$days} days"));
        $endPrev      = date('Y-m-d', strtotime("-{$days} days -1 day"));
        $startPrev    = date('Y-m-d', strtotime("-" . ($days * 2) . " days"));

        $current  = $this->getSummary($startCurrent, $endCurrent);
        $previous = $this->getSummary($startPrev, $endPrev);

        $prevRevenue = (float)($previous['total_revenue'] ?? 0);
        $currRevenue = (float)($current['total_revenue'] ?? 0);

        $growth = $prevRevenue > 0
            ? round((($currRevenue - $prevRevenue) / $prevRevenue) * 100, 1)
            : ($currRevenue > 0 ? 100 : 0);

        return [
            'current'  => $current,
            'previous' => $previous,
            'growth'   => $growth,
        ];
    }

    public function createOrder(array $data): int {
        return $this->insert($data);
    }
}
