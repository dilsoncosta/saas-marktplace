<?php
// ============================================
// Controller: Profitability & Stock
// ============================================

class ProfitabilityController {

    private ProductModel $productModel;
    private OrderModel $orderModel;
    private int $tenantId;

    public function __construct() {
        AuthMiddleware::require();
        $this->tenantId     = AuthMiddleware::getTenantId();
        $this->productModel = new ProductModel($this->tenantId);
        $this->orderModel   = new OrderModel($this->tenantId);
    }

    // GET /profitability
    public function index(): void {
        $period = sanitize($_GET['period'] ?? '30');
        if (!in_array($period, ['7', '30', '90', '180'])) $period = '30';

        $endDate   = date('Y-m-d');
        $startDate = date('Y-m-d', strtotime("-{$period} days"));

        $products    = $this->productModel->getProfitability($startDate, $endDate);
        $company     = AuthMiddleware::getCompany();

        // Resumo geral
        $totalRevenue = array_sum(array_column($products, 'gross_revenue'));
        $totalCost    = array_sum(array_column($products, 'cogs'));
        $totalProfit  = array_sum(array_column($products, 'gross_profit'));
        $avgMargin    = $totalRevenue > 0 ? round(($totalProfit / $totalRevenue) * 100, 1) : 0;

        // Top performers e underperformers
        $topProducts  = array_slice($products, 0, 5);
        $lowMargin    = array_filter($products, fn($p) => $p['gross_margin_pct'] < 20 && $p['gross_margin_pct'] >= 0);
        $negMargin    = array_filter($products, fn($p) => $p['gross_margin_pct'] < 0);

        render('profitability/index', compact(
            'products', 'period', 'company',
            'totalRevenue', 'totalCost', 'totalProfit', 'avgMargin',
            'topProducts', 'lowMargin', 'negMargin',
            'startDate', 'endDate'
        ));
    }
}

// ============================================
// Controller: Stock Projection
// ============================================

class StockController {

    private ProductModel $productModel;
    private int $tenantId;

    public function __construct() {
        AuthMiddleware::require();
        $this->tenantId     = AuthMiddleware::getTenantId();
        $this->productModel = new ProductModel($this->tenantId);
    }

    // GET /stock
    public function index(): void {
        $products = $this->productModel->getStockProjection();
        $summary  = $this->productModel->getStockSummary();
        $company  = AuthMiddleware::getCompany();

        // Classificar por criticidade
        $critical  = array_filter($products, fn($p) => $p['days_remaining'] < 7 && $p['days_remaining'] < 9999);
        $warning   = array_filter($products, fn($p) => $p['days_remaining'] >= 7 && $p['days_remaining'] <= 15);
        $healthy   = array_filter($products, fn($p) => $p['days_remaining'] > 15 || $p['days_remaining'] >= 9999);

        render('stock/index', compact(
            'products', 'summary', 'company',
            'critical', 'warning', 'healthy'
        ));
    }
}
