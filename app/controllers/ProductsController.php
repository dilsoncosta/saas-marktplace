<?php
// ============================================
// Controller: Products
// ============================================

class ProductsController {

    private ProductModel $productModel;
    private int $tenantId;

    public function __construct() {
        AuthMiddleware::require();
        $this->tenantId     = AuthMiddleware::getTenantId();
        $this->productModel = new ProductModel($this->tenantId);
    }

    // GET /products/ranking
    public function ranking(): void {
        $period  = sanitize($_GET['period'] ?? '30');
        $orderBy = sanitize($_GET['order'] ?? 'revenue');
        if (!in_array($period, ['7', '30', '90', '180'])) $period = '30';
        if (!in_array($orderBy, ['revenue', 'quantity', 'margin'])) $orderBy = 'revenue';

        $endDate   = date('Y-m-d');
        $startDate = date('Y-m-d', strtotime("-{$period} days"));

        $products = $this->productModel->getRanking($startDate, $endDate, $orderBy);
        $company  = AuthMiddleware::getCompany();

        render('products/ranking', compact('products', 'period', 'orderBy', 'company', 'startDate', 'endDate'));
    }

    // GET /products/abc
    public function abcCurve(): void {
        $period = sanitize($_GET['period'] ?? '90');
        if (!in_array($period, ['30', '60', '90', '180'])) $period = '90';

        $endDate   = date('Y-m-d');
        $startDate = date('Y-m-d', strtotime("-{$period} days"));

        $products = $this->productModel->getAbcCurve($startDate, $endDate);
        $company  = AuthMiddleware::getCompany();

        // Estatísticas ABC
        $stats = ['A' => ['count' => 0, 'revenue' => 0], 'B' => ['count' => 0, 'revenue' => 0], 'C' => ['count' => 0, 'revenue' => 0]];
        foreach ($products as $p) {
            $c = $p['abc_class'];
            $stats[$c]['count']++;
            $stats[$c]['revenue'] += $p['total_revenue'];
        }

        render('products/abc', compact('products', 'period', 'stats', 'company', 'startDate', 'endDate'));
    }

    // GET /products/slow-moving
    public function slowMoving(): void {
        $days = (int)sanitize($_GET['days'] ?? '30');
        if (!in_array($days, [7, 30, 90, 180])) $days = 30;

        $products = $this->productModel->getSlowMoving($days);
        $company  = AuthMiddleware::getCompany();

        // Total em estoque parado
        $totalValue = array_sum(array_column($products, 'stock_value'));

        render('products/slow-moving', compact('products', 'days', 'totalValue', 'company'));
    }

    // GET /products/list
    public function list(): void {
        $products = $this->productModel->getAll();
        $company  = AuthMiddleware::getCompany();
        $csrf     = AuthMiddleware::csrf();
        render('products/list', compact('products', 'company', 'csrf'));
    }

    // POST /products/create
    public function create(): void {
        $csrf = sanitize($_POST['csrf_token'] ?? '');
        if (!AuthMiddleware::verifyCsrf($csrf)) jsonResponse(['error' => 'Token inválido'], 403);

        $data = [
            'sku'            => sanitize($_POST['sku'] ?? ''),
            'name'           => sanitize($_POST['name'] ?? ''),
            'category'       => sanitize($_POST['category'] ?? ''),
            'cost_price'     => (float)($_POST['cost_price'] ?? 0),
            'sale_price'     => (float)($_POST['sale_price'] ?? 0),
            'stock_quantity' => (int)($_POST['stock_quantity'] ?? 0),
            'marketplace'    => sanitize($_POST['marketplace'] ?? 'all'),
            'status'         => 'active',
        ];

        if (empty($data['sku']) || empty($data['name'])) {
            jsonResponse(['error' => 'SKU e nome são obrigatórios'], 422);
        }

        $id = $this->productModel->create($data);
        jsonResponse(['success' => true, 'id' => $id]);
    }

    // POST /products/update
    public function update(): void {
        $csrf = sanitize($_POST['csrf_token'] ?? '');
        if (!AuthMiddleware::verifyCsrf($csrf)) jsonResponse(['error' => 'Token inválido'], 403);

        $id   = (int)($_POST['id'] ?? 0);
        $data = [
            'name'           => sanitize($_POST['name'] ?? ''),
            'category'       => sanitize($_POST['category'] ?? ''),
            'cost_price'     => (float)($_POST['cost_price'] ?? 0),
            'sale_price'     => (float)($_POST['sale_price'] ?? 0),
            'stock_quantity' => (int)($_POST['stock_quantity'] ?? 0),
            'status'         => sanitize($_POST['status'] ?? 'active'),
        ];

        $ok = $this->productModel->update($id, $data);
        jsonResponse(['success' => $ok]);
    }
}
