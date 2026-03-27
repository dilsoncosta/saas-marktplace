<?php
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
        $filterStatus = sanitize($_GET['status'] ?? '');  // '', 'critical', 'warning', 'healthy'
        $sortQty      = sanitize($_GET['sort']   ?? '');  // '', 'asc', 'desc'

        $allowedStatus = ['', 'critical', 'warning', 'healthy'];
        $allowedSort   = ['', 'asc', 'desc'];
        if (!in_array($filterStatus, $allowedStatus)) $filterStatus = '';
        if (!in_array($sortQty, $allowedSort))         $sortQty = '';

        $allProducts = $this->productModel->getStockProjection();
        $summary     = $this->productModel->getStockSummary();
        $company     = AuthMiddleware::getCompany();

        // Classificar por criticidade (nova lógica: <15, 15-30, >30)
        $critical = array_values(array_filter($allProducts, fn($p) => (int)$p['days_remaining'] < 15 && (int)$p['days_remaining'] < 9999));
        $warning  = array_values(array_filter($allProducts, fn($p) => (int)$p['days_remaining'] >= 15 && (int)$p['days_remaining'] <= 30));
        $healthy  = array_values(array_filter($allProducts, fn($p) => (int)$p['days_remaining'] > 30 || (int)$p['days_remaining'] >= 9999));

        // Filtro de status
        $products = match($filterStatus) {
            'critical' => $critical,
            'warning'  => $warning,
            'healthy'  => $healthy,
            default    => $allProducts,
        };

        // Ordenar por quantidade (estoque)
        if ($sortQty === 'asc') {
            usort($products, fn($a, $b) => (int)$a['stock_quantity'] <=> (int)$b['stock_quantity']);
        } elseif ($sortQty === 'desc') {
            usort($products, fn($a, $b) => (int)$b['stock_quantity'] <=> (int)$a['stock_quantity']);
        }

        render('stock/index', compact(
            'products', 'summary', 'company',
            'critical', 'warning', 'healthy',
            'filterStatus', 'sortQty'
        ));
    }
}
