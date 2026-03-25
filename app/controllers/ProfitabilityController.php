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
        $period  = sanitize($_GET['period'] ?? '30');
        $page    = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 50;

        if (!in_array($period, ['7', '30', '90', '180'])) $period = '30';

        $endDate   = date('Y-m-d');
        $startDate = date('Y-m-d', strtotime("-{$period} days"));

        $allProducts = $this->productModel->getProfitability($startDate, $endDate);
        $company     = AuthMiddleware::getCompany();

        // Detectar se está usando fallback (sem order_items reais)
        $isFallback = !empty($allProducts) && ($allProducts[0]['total_qty'] ?? 0) == ($allProducts[0]['stock_quantity'] ?? -1)
                      || (empty($allProducts) ? false : isset($allProducts[0]['sale_price']) && ($allProducts[0]['gross_revenue'] ?? 0) == round(($allProducts[0]['total_qty'] ?? 0) * ($allProducts[0]['sale_price'] ?? 0), 2));

        // Mais simples: checar se algum item tem sale_price como dado auxiliar
        // Se total_qty == stock_quantity → é fallback
        if (!empty($allProducts)) {
            $first = $allProducts[0];
            $isFallback = isset($first['sale_price']) &&
                          abs(($first['gross_revenue'] ?? 0) - round(($first['total_qty'] ?? 0) * ($first['sale_price'] ?? 0), 2)) < 0.01;
        } else {
            $isFallback = false;
        }

        // Resumo geral (sobre todos os produtos)
        $totalRevenue = array_sum(array_column($allProducts, 'gross_revenue'));
        $totalCost    = array_sum(array_column($allProducts, 'cogs'));
        $totalProfit  = array_sum(array_column($allProducts, 'gross_profit'));
        $avgMargin    = $totalRevenue > 0 ? round(($totalProfit / $totalRevenue) * 100, 1) : 0;

        // Alertas (sobre todos)
        $topProducts = array_slice($allProducts, 0, 5);
        $lowMargin   = array_filter($allProducts, fn($p) => $p['gross_margin_pct'] < 20 && $p['gross_margin_pct'] >= 0);
        $negMargin   = array_filter($allProducts, fn($p) => $p['gross_margin_pct'] < 0);

        // Paginação
        $total      = count($allProducts);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $products   = array_slice($allProducts, ($page - 1) * $perPage, $perPage);

        render('profitability/index', compact(
            'products', 'period', 'company',
            'totalRevenue', 'totalCost', 'totalProfit', 'avgMargin',
            'topProducts', 'lowMargin', 'negMargin',
            'startDate', 'endDate',
            'isFallback', 'page', 'totalPages', 'total', 'perPage'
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
