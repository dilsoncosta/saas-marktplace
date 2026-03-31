<?php
// ============================================
// Controller: Customers (Clientes)
// ============================================

class CustomersController {

    private CustomerModel $customerModel;
    private int $tenantId;

    public function __construct() {
        AuthMiddleware::require();
        $this->tenantId      = AuthMiddleware::getTenantId();
        $this->customerModel = new CustomerModel($this->tenantId);
    }

    // GET /customers
    public function index(): void {
        $page     = max(1, (int)($_GET['page'] ?? 1));
        $perPage  = 50;
        $search   = sanitize($_GET['search']   ?? '');
        $orderBy  = sanitize($_GET['order']    ?? 'name');
        $inactive = sanitize($_GET['inactive'] ?? ''); // '15', '30', '60'

        $allowedOrder = ['name', 'total_orders', 'total_spent', 'last_order_date', 'created_at'];
        if (!in_array($orderBy, $allowedOrder)) $orderBy = 'name';
        if (!in_array($inactive, ['', '15', '30', '60'])) $inactive = '';

        $total      = $this->customerModel->countCustomers($search, $inactive);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $customers  = $this->customerModel->getCustomers($page, $perPage, $search, $orderBy, $inactive);
        $summary    = $this->customerModel->getSummary();
        $inactivity = $this->customerModel->getInactivityCounts();
        $company    = AuthMiddleware::getCompany();
        $csrf       = AuthMiddleware::csrf();

        render('customers/index', compact(
            'customers', 'summary', 'inactivity', 'company', 'csrf',
            'page', 'totalPages', 'total', 'perPage',
            'search', 'orderBy', 'inactive'
        ));
    }

    // GET /customers/show?id=X
    public function show(): void {
        $id       = (int)($_GET['id'] ?? 0);
        $customer = $this->customerModel->getById($id);

        if (!$customer) {
            header('Location: /customers');
            exit;
        }

        $orderPage  = max(1, (int)($_GET['opage'] ?? 1));
        $perPage    = 20;
        $totalOrders = $this->customerModel->countOrders($id);
        $totalPages  = max(1, (int)ceil($totalOrders / $perPage));
        $orders      = $this->customerModel->getOrders($id, $orderPage, $perPage);
        $company     = AuthMiddleware::getCompany();
        $csrf        = AuthMiddleware::csrf();

        render('customers/show', compact(
            'customer', 'orders', 'company', 'csrf',
            'orderPage', 'totalPages', 'totalOrders', 'perPage'
        ));
    }

    // POST /customers/create
    public function create(): void {
        $csrf = sanitize($_POST['csrf_token'] ?? '');
        if (!AuthMiddleware::verifyCsrf($csrf)) {
            jsonResponse(['error' => 'Token inválido'], 403);
        }

        $data = [
            'tenant_id' => $this->tenantId,
            'name'      => sanitize($_POST['name'] ?? ''),
            'email'     => sanitize($_POST['email'] ?? ''),
            'phone'     => sanitize($_POST['phone'] ?? ''),
            'document'  => sanitize($_POST['document'] ?? ''),
            'address'   => sanitize($_POST['address'] ?? ''),
            'city'      => sanitize($_POST['city'] ?? ''),
            'state'     => sanitize($_POST['state'] ?? ''),
            'notes'     => sanitize($_POST['notes'] ?? ''),
        ];

        if (empty($data['name'])) {
            jsonResponse(['error' => 'Nome é obrigatório'], 422);
        }

        $id = $this->customerModel->create($data);
        jsonResponse(['success' => true, 'id' => $id]);
    }

    // POST /customers/update
    public function update(): void {
        $csrf = sanitize($_POST['csrf_token'] ?? '');
        if (!AuthMiddleware::verifyCsrf($csrf)) {
            jsonResponse(['error' => 'Token inválido'], 403);
        }

        $id   = (int)($_POST['id'] ?? 0);
        $data = [
            'name'     => sanitize($_POST['name'] ?? ''),
            'email'    => sanitize($_POST['email'] ?? ''),
            'phone'    => sanitize($_POST['phone'] ?? ''),
            'document' => sanitize($_POST['document'] ?? ''),
            'address'  => sanitize($_POST['address'] ?? ''),
            'city'     => sanitize($_POST['city'] ?? ''),
            'state'    => sanitize($_POST['state'] ?? ''),
            'notes'    => sanitize($_POST['notes'] ?? ''),
        ];

        if (empty($data['name'])) {
            jsonResponse(['error' => 'Nome é obrigatório'], 422);
        }

        $ok = $this->customerModel->updateCustomer($id, $data);
        jsonResponse(['success' => $ok]);
    }

    // POST /customers/delete
    public function delete(): void {
        $csrf = sanitize($_POST['csrf_token'] ?? '');
        if (!AuthMiddleware::verifyCsrf($csrf)) {
            jsonResponse(['error' => 'Token inválido'], 403);
        }

        $id = (int)($_POST['id'] ?? 0);
        $ok = $this->customerModel->deleteCustomer($id);
        jsonResponse(['success' => $ok]);
    }
}
