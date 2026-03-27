<?php
// ============================================
// Controller: Dashboard
// ============================================

class DashboardController {

    private OrderModel $orderModel;
    private ProductModel $productModel;
    private int $tenantId;

    public function __construct() {
        AuthMiddleware::require();
        $this->tenantId     = AuthMiddleware::getTenantId();
        $this->orderModel   = new OrderModel($this->tenantId);
        $this->productModel = new ProductModel($this->tenantId);
    }

    // GET /dashboard
    public function index(): void {
        // Período selecionado
        $period = sanitize($_GET['period'] ?? '30');
        if (!in_array($period, ['7', '30', '90', 'custom'])) $period = '30';

        if ($period === 'custom') {
            $startDate  = sanitize($_GET['start'] ?? date('Y-m-d', strtotime('-30 days')));
            $endDate    = sanitize($_GET['end']   ?? date('Y-m-d'));
            // Para comparações no período custom: calcular dias
            $diffDays   = max(1, (int)round((strtotime($endDate) - strtotime($startDate)) / 86400));
        } else {
            $endDate   = date('Y-m-d');
            $startDate = date('Y-m-d', strtotime("-{$period} days"));
            $diffDays  = (int)$period;
        }

        // Dados do dashboard
        $today        = $this->orderModel->getRevenueToday();
        $thisWeek     = $this->orderModel->getRevenueThisWeek();
        $thisMonth    = $this->orderModel->getRevenueThisMonth();
        $lastMonth    = $this->orderModel->getRevenueLastMonth();
        $forecast     = $this->orderModel->getMonthForecast();
        $comparison   = $this->orderModel->getPeriodComparison($diffDays, $startDate, $endDate);
        $dailyChart   = $this->orderModel->getDailyRevenue($startDate, $endDate);
        $byMarket     = $this->orderModel->getByMarketplace($startDate, $endDate);
        $recentOrders = $this->orderModel->getRecentOrders(5);

        // Calcular crescimento mês
        $monthGrowth  = 0;
        $lastMonthRev = (float)($lastMonth['total_revenue'] ?? 0);
        $thisMonthRev = (float)($thisMonth['total_revenue'] ?? 0);
        if ($lastMonthRev > 0) {
            $monthGrowth = round((($thisMonthRev - $lastMonthRev) / $lastMonthRev) * 100, 1);
        }

        $company = AuthMiddleware::getCompany();
        $pageCss = ['dashboard'];

        render('dashboard/index', compact(
            'today', 'thisWeek', 'thisMonth', 'lastMonth',
            'forecast', 'comparison', 'dailyChart', 'byMarket',
            'recentOrders', 'period', 'startDate', 'endDate',
            'monthGrowth', 'company', 'pageCss', 'diffDays'
        ));
    }

    // GET /api/dashboard/chart (Ajax)
    public function chartData(): void {
        AuthMiddleware::require();

        $period    = sanitize($_GET['period'] ?? '30');
        $endDate   = date('Y-m-d');
        $startDate = date('Y-m-d', strtotime("-{$period} days"));

        $daily = $this->orderModel->getDailyRevenue($startDate, $endDate);

        $labels  = array_column($daily, 'day');
        $revenue = array_column($daily, 'revenue');
        $orders  = array_column($daily, 'total_orders');

        jsonResponse([
            'labels'  => $labels,
            'revenue' => $revenue,
            'orders'  => $orders,
        ]);
    }
}
