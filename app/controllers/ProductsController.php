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
        $period    = sanitize($_GET['period']    ?? '30');
        $orderBy   = sanitize($_GET['order']     ?? 'revenue');
        $page      = max(1, (int)($_GET['page']  ?? 1));
        $perPage   = 50;
        $startDate = sanitize($_GET['startDate'] ?? '');
        $endDate   = sanitize($_GET['endDate']   ?? '');

        // Datas customizadas têm prioridade sobre period
        if (!empty($startDate) && !empty($endDate) && strtotime($startDate) && strtotime($endDate)) {
            $period = 'custom';
        } else {
            if (!in_array($period, ['7', '30', '90', '180'])) $period = '30';
            $endDate   = date('Y-m-d');
            $startDate = date('Y-m-d', strtotime("-{$period} days"));
        }

        if (!in_array($orderBy, ['revenue', 'quantity', 'margin'])) $orderBy = 'revenue';

        $allProducts = $this->productModel->getRanking($startDate, $endDate, $orderBy);
        $total       = count($allProducts);
        $totalPages  = max(1, (int)ceil($total / $perPage));
        $products    = array_slice($allProducts, ($page - 1) * $perPage, $perPage);
        $company     = AuthMiddleware::getCompany();

        render('products/ranking', compact(
            'products', 'period', 'orderBy', 'company', 'startDate', 'endDate',
            'page', 'totalPages', 'total', 'perPage'
        ));
    }

    // GET /products/abc
    public function abcCurve(): void {
        $period    = sanitize($_GET['period']    ?? '90');
        $page      = max(1, (int)($_GET['page']  ?? 1));
        $perPage   = 50;
        $startDate = sanitize($_GET['startDate'] ?? '');
        $endDate   = sanitize($_GET['endDate']   ?? '');

        // Datas customizadas têm prioridade
        if (!empty($startDate) && !empty($endDate) && strtotime($startDate) && strtotime($endDate)) {
            $period = 'custom';
        } else {
            if (!in_array($period, ['30', '60', '90', '180'])) $period = '90';
            $endDate   = date('Y-m-d');
            $startDate = date('Y-m-d', strtotime("-{$period} days"));
        }

        $allProducts = $this->productModel->getAbcCurve($startDate, $endDate);
        $company     = AuthMiddleware::getCompany();

        // Estatísticas ABC (sobre todos)
        $stats = ['A' => ['count' => 0, 'revenue' => 0], 'B' => ['count' => 0, 'revenue' => 0], 'C' => ['count' => 0, 'revenue' => 0]];
        foreach ($allProducts as $p) {
            $c = $p['abc_class'];
            $stats[$c]['count']++;
            $stats[$c]['revenue'] += $p['total_revenue'];
        }

        // Paginação
        $total      = count($allProducts);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $products   = array_slice($allProducts, ($page - 1) * $perPage, $perPage);

        render('products/abc', compact(
            'products', 'period', 'stats', 'company', 'startDate', 'endDate',
            'page', 'totalPages', 'total', 'perPage'
        ));
    }

    // GET /products/slow-moving
    public function slowMoving(): void {
        $days      = (int)sanitize($_GET['days']      ?? '30');
        $page      = max(1, (int)($_GET['page']       ?? 1));
        $perPage   = 50;
        $startDate = sanitize($_GET['startDate'] ?? '');
        $endDate   = sanitize($_GET['endDate']   ?? '');

        if (!in_array($days, [7, 30, 90, 180])) $days = 30;

        // Datas customizadas: calcular dias entre as datas
        if (!empty($startDate) && !empty($endDate) && strtotime($startDate) && strtotime($endDate)) {
            $diffDays = (int)ceil((strtotime($endDate) - strtotime($startDate)) / 86400);
            if ($diffDays > 0) $days = $diffDays;
        } else {
            $startDate = date('Y-m-d', strtotime("-{$days} days"));
            $endDate   = date('Y-m-d');
        }

        $allProducts = $this->productModel->getSlowMoving($days);
        $company     = AuthMiddleware::getCompany();

        // Total em estoque parado (sobre todos)
        $totalValue = array_sum(array_column($allProducts, 'stock_value'));
        $total      = count($allProducts);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $products   = array_slice($allProducts, ($page - 1) * $perPage, $perPage);

        render('products/slow-moving', compact('products', 'days', 'totalValue', 'company', 'page', 'totalPages', 'total', 'perPage', 'startDate', 'endDate'));
    }

    // GET /products/list
    public function list(): void {
        $page    = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 100;
        $search  = sanitize($_GET['search'] ?? '');
        $statusF = sanitize($_GET['status'] ?? '');
        $stockF  = sanitize($_GET['stock']  ?? '');

        $allProducts = $this->productModel->getAll();

        // Filtros em PHP (simples, já que getAll retorna tudo)
        if ($search !== '') {
            $allProducts = array_filter($allProducts, fn($p) =>
                stripos($p['name'] ?? '', $search) !== false ||
                stripos($p['sku']  ?? '', $search) !== false ||
                stripos($p['category'] ?? '', $search) !== false
            );
        }
        if ($statusF !== '') {
            $allProducts = array_filter($allProducts, fn($p) => ($p['status'] ?? '') === $statusF);
        }
        if ($stockF === 'zero') {
            $allProducts = array_filter($allProducts, fn($p) => (int)($p['stock_quantity'] ?? 0) === 0);
        } elseif ($stockF === 'low') {
            $allProducts = array_filter($allProducts, fn($p) => (int)($p['stock_quantity'] ?? 0) > 0 && (int)($p['stock_quantity'] ?? 0) <= 5);
        } elseif ($stockF === 'ok') {
            $allProducts = array_filter($allProducts, fn($p) => (int)($p['stock_quantity'] ?? 0) > 5);
        }
        $allProducts = array_values($allProducts);

        $total      = count($allProducts);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $products   = array_slice($allProducts, ($page - 1) * $perPage, $perPage);

        $company = AuthMiddleware::getCompany();
        $csrf    = AuthMiddleware::csrf();
        render('products/list', compact('products', 'allProducts', 'company', 'csrf', 'page', 'totalPages', 'total', 'perPage', 'search', 'statusF', 'stockF'));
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
