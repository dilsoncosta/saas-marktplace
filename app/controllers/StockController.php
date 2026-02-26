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
        $products = $this->productModel->getStockProjection();
        $summary  = $this->productModel->getStockSummary();
        $company  = AuthMiddleware::getCompany();

        // Classificar por criticidade
        $critical  = array_filter($products, fn($p) => (int)$p['days_remaining'] < 7 && (int)$p['days_remaining'] < 9999);
        $warning   = array_filter($products, fn($p) => (int)$p['days_remaining'] >= 7 && (int)$p['days_remaining'] <= 15);
        $healthy   = array_filter($products, fn($p) => (int)$p['days_remaining'] > 15 || (int)$p['days_remaining'] >= 9999);

        render('stock/index', compact(
            'products', 'summary', 'company',
            'critical', 'warning', 'healthy'
        ));
    }
}
