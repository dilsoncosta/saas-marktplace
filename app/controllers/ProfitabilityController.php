<?php
// ============================================
// Controller: Profitability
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
        $period      = sanitize($_GET['period']    ?? '30');
        $sortMargin  = sanitize($_GET['margin']    ?? '');   // 'desc' | 'asc'
        $search      = sanitize($_GET['search']    ?? '');
        $page        = max(1, (int)($_GET['page']  ?? 1));
        $perPage     = 50;
        $startDate   = sanitize($_GET['startDate'] ?? '');
        $endDate     = sanitize($_GET['endDate']   ?? '');

        if (!in_array($sortMargin, ['', 'desc', 'asc'])) $sortMargin = '';

        // Datas customizadas têm prioridade
        if (!empty($startDate) && !empty($endDate) && strtotime($startDate) && strtotime($endDate)) {
            $period = 'custom';
        } else {
            if (!in_array($period, ['7', '30', '90', '180'])) $period = '30';
            $endDate   = date('Y-m-d');
            $startDate = date('Y-m-d', strtotime("-{$period} days"));
        }

        $allProducts = $this->productModel->getProfitability($startDate, $endDate);
        $company     = AuthMiddleware::getCompany();

        // Detectar fallback (sem order_items reais)
        if (!empty($allProducts)) {
            $first = $allProducts[0];
            $isFallback = isset($first['sale_price']) &&
                          abs(($first['gross_revenue'] ?? 0) - round(($first['total_qty'] ?? 0) * ($first['sale_price'] ?? 0), 2)) < 0.01;
        } else {
            $isFallback = false;
        }

        // Resumo geral (sobre TODOS, antes de filtros)
        $totalRevenue = array_sum(array_column($allProducts, 'gross_revenue'));
        $totalCost    = array_sum(array_column($allProducts, 'cogs'));
        $totalProfit  = array_sum(array_column($allProducts, 'gross_profit'));
        $avgMargin    = $totalRevenue > 0 ? round(($totalProfit / $totalRevenue) * 100, 1) : 0;

        // Alertas (sobre todos)
        $topProducts = array_slice($allProducts, 0, 5);
        $lowMargin   = array_filter($allProducts, fn($p) => $p['gross_margin_pct'] < 20 && $p['gross_margin_pct'] >= 0);
        $negMargin   = array_filter($allProducts, fn($p) => $p['gross_margin_pct'] < 0);

        // --- Filtros sobre os dados ---

        // Busca por nome ou código (SKU)
        if ($search !== '') {
            $searchLower = mb_strtolower($search);
            $allProducts = array_values(array_filter($allProducts, function($p) use ($searchLower) {
                return str_contains(mb_strtolower($p['name'] ?? ''), $searchLower)
                    || str_contains(mb_strtolower($p['sku']  ?? ''), $searchLower);
            }));
        }

        // Ordenação por margem
        if ($sortMargin === 'desc') {
            usort($allProducts, fn($a, $b) => $b['gross_margin_pct'] <=> $a['gross_margin_pct']);
        } elseif ($sortMargin === 'asc') {
            usort($allProducts, fn($a, $b) => $a['gross_margin_pct'] <=> $b['gross_margin_pct']);
        }

        // Paginação (após filtros)
        $total      = count($allProducts);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $products   = array_slice($allProducts, ($page - 1) * $perPage, $perPage);

        render('profitability/index', compact(
            'products', 'period', 'company',
            'totalRevenue', 'totalCost', 'totalProfit', 'avgMargin',
            'topProducts', 'lowMargin', 'negMargin',
            'startDate', 'endDate',
            'isFallback', 'page', 'totalPages', 'total', 'perPage',
            'sortMargin', 'search'
        ));
    }
}
