<?php
// ============================================
// Controller: Orders — Módulo de Pedidos
// ============================================

class OrdersController {

    private OrderModel $orderModel;
    private int $tenantId;

    public function __construct() {
        AuthMiddleware::require();
        $this->tenantId   = AuthMiddleware::getTenantId();
        $this->orderModel = new OrderModel($this->tenantId);
    }

    // GET /orders
    public function index(): void {
        $period     = sanitize($_GET['period']      ?? '30');
        $page       = max(1, (int)($_GET['page']    ?? 1));
        $perPage    = 50;
        $search     = sanitize($_GET['search']      ?? '');
        $status     = sanitize($_GET['status']      ?? '');
        $marketplace = sanitize($_GET['marketplace'] ?? '');

        if (!in_array($period, ['7', '30', '60', '90', '180', 'all'])) $period = '30';

        if ($period === 'all') {
            $startDate = '2000-01-01';
        } else {
            $startDate = date('Y-m-d', strtotime("-{$period} days"));
        }
        $endDate = date('Y-m-d');

        // KPIs do período (sem filtro de search/status para ter o panorama geral)
        $kpis = $this->orderModel->getKpis($startDate, $endDate);

        // Gráfico por dia
        $byDay = $this->orderModel->getByDay($startDate, $endDate);

        // Por marketplace
        $byMarketplace = $this->orderModel->getByMarketplace($startDate, $endDate);

        // Listagem paginada
        $total  = $this->orderModel->countOrders($search, $status, $marketplace, $startDate, $endDate);
        $orders = $this->orderModel->getOrders($page, $perPage, $search, $status, $marketplace, $startDate, $endDate);

        $totalPages = max(1, (int)ceil($total / $perPage));

        // Listas para filtros
        $statuses     = $this->orderModel->getStatuses();
        $marketplaces = $this->orderModel->getMarketplaces();

        $company = AuthMiddleware::getCompany();

        render('orders/index', compact(
            'orders', 'kpis', 'byDay', 'byMarketplace',
            'period', 'page', 'totalPages', 'total', 'perPage',
            'search', 'status', 'marketplace',
            'startDate', 'endDate',
            'statuses', 'marketplaces',
            'company'
        ));
    }

    // GET /orders/show?id=X
    public function show(): void {
        $id    = (int)($_GET['id'] ?? 0);
        $order = $this->orderModel->getById($id);

        if (!$order) {
            redirect('/orders');
        }

        $company = AuthMiddleware::getCompany();
        render('orders/show', compact('order', 'company'));
    }

    // GET /api/orders  (JSON para chamadas AJAX)
    public function apiList(): void {
        $page       = max(1, (int)($_GET['page']     ?? 1));
        $perPage    = (int)($_GET['per_page']         ?? 50);
        $search     = sanitize($_GET['search']        ?? '');
        $status     = sanitize($_GET['status']        ?? '');
        $marketplace = sanitize($_GET['marketplace']  ?? '');
        $startDate  = sanitize($_GET['start']         ?? date('Y-m-d', strtotime('-30 days')));
        $endDate    = sanitize($_GET['end']           ?? date('Y-m-d'));

        $total  = $this->orderModel->countOrders($search, $status, $marketplace, $startDate, $endDate);
        $orders = $this->orderModel->getOrders($page, $perPage, $search, $status, $marketplace, $startDate, $endDate);

        jsonResponse([
            'data'        => $orders,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => max(1, (int)ceil($total / $perPage)),
        ]);
    }
}
