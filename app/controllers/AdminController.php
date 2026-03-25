<?php
// ============================================
// Controller: Admin — Painel Administrativo
// ============================================

class AdminController {

    private AdminModel   $adminModel;
    private CompanyModel $companyModel;

    public function __construct() {
        $this->adminModel   = new AdminModel();
        $this->companyModel = new CompanyModel();
    }

    // ==========================================
    // GET /admin/login
    // ==========================================
    public function loginForm(): void {
        if (AuthMiddleware::isAdmin()) {
            redirect('/admin/dashboard');
        }
        $csrf  = AuthMiddleware::csrf();
        $error = getFlash('error');
        render('admin/login', compact('csrf', 'error'));
    }

    // ==========================================
    // POST /admin/login
    // ==========================================
    public function login(): void {
        $token = sanitize($_POST['csrf_token'] ?? '');
        if (!AuthMiddleware::verifyCsrf($token)) {
            setFlash('error', 'Requisição inválida.');
            redirect('/admin/login');
        }

        $email    = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $admin = $this->adminModel->verifyPassword($email, $password);
        if (!$admin) {
            setFlash('error', 'Credenciais inválidas.');
            redirect('/admin/login');
        }

        AuthMiddleware::loginAdmin($admin);
        $this->adminModel->updateLastLogin($admin['id']);
        redirect('/admin/dashboard');
    }

    // ==========================================
    // GET /admin/logout
    // ==========================================
    public function logout(): void {
        AuthMiddleware::logout();
        redirect('/admin/login');
    }

    // ==========================================
    // GET /admin/dashboard — Listagem de clientes
    // ==========================================
    public function dashboard(): void {
        AuthMiddleware::requireAdmin();
        $db        = Database::getInstance();
        $companies = $db->query("
            SELECT c.*,
                   (SELECT COUNT(*) FROM products p WHERE p.tenant_id = c.id) AS products_count,
                   (SELECT COUNT(*) FROM orders o   WHERE o.tenant_id = c.id) AS orders_count,
                   (SELECT status  FROM bling_integrations bi WHERE bi.tenant_id = c.id LIMIT 1) AS bling_status
            FROM companies c
            ORDER BY c.created_at DESC
        ")->fetchAll(PDO::FETCH_ASSOC);

        $stats = [
            'total'     => count($companies),
            'active'    => count(array_filter($companies, fn($c) => $c['subscription_status'] === 'active')),
            'trial'     => count(array_filter($companies, fn($c) => $c['subscription_type'] === 'trial')),
            'expired'   => count(array_filter($companies, fn($c) => in_array($c['subscription_status'], ['expired','cancelled','suspended']))),
        ];

        $admin     = AuthMiddleware::getAdmin();
        $pageTitle = 'Painel Administrativo';
        render('admin/dashboard', compact('companies', 'stats', 'admin', 'pageTitle'));
    }

    // ==========================================
    // GET /admin/companies/{id} — Detalhes
    // ==========================================
    public function showCompany(): void {
        AuthMiddleware::requireAdmin();
        $id      = (int)($_GET['id'] ?? 0);
        $company = $this->companyModel->findById($id);
        if (!$company) {
            setFlash('error', 'Empresa não encontrada.');
            redirect('/admin/dashboard');
        }

        $db   = Database::getInstance();
        $logs = $db->prepare("SELECT * FROM bling_sync_logs WHERE tenant_id = :tid ORDER BY started_at DESC LIMIT 20");
        $logs->execute([':tid' => $id]);
        $syncLogs = $logs->fetchAll(PDO::FETCH_ASSOC);

        $blingStmt = $db->prepare("SELECT * FROM bling_integrations WHERE tenant_id = :tid LIMIT 1");
        $blingStmt->execute([':tid' => $id]);
        $blingIntegration = $blingStmt->fetch(PDO::FETCH_ASSOC) ?: null;

        $csrf      = AuthMiddleware::csrf();
        $admin     = AuthMiddleware::getAdmin();
        $success   = getFlash('success');
        $error     = getFlash('error');
        $pageTitle = 'Empresa: ' . $company['name'];

        render('admin/company', compact('company', 'syncLogs', 'blingIntegration', 'csrf', 'admin', 'success', 'error', 'pageTitle'));
    }

    // ==========================================
    // POST /admin/companies/update — Editar empresa
    // ==========================================
    public function updateCompany(): void {
        AuthMiddleware::requireAdmin();
        $token = sanitize($_POST['csrf_token'] ?? '');
        if (!AuthMiddleware::verifyCsrf($token)) {
            setFlash('error', 'Requisição inválida.');
            redirect('/admin/dashboard');
        }

        $id   = (int)($_POST['company_id'] ?? 0);
        $data = [
            'name'  => sanitize($_POST['name']  ?? ''),
            'cnpj'  => sanitize($_POST['cnpj']  ?? ''),
            'phone' => sanitize($_POST['phone'] ?? ''),
            'email' => sanitize($_POST['email'] ?? ''),
        ];
        $this->companyModel->updateProfile($id, $data);
        setFlash('success', 'Dados da empresa atualizados.');
        redirect('/admin/companies?id=' . $id);
    }

    // ==========================================
    // POST /admin/subscription/update — Editar assinatura
    // ==========================================
    public function updateSubscription(): void {
        AuthMiddleware::requireAdmin();
        $token = sanitize($_POST['csrf_token'] ?? '');
        if (!AuthMiddleware::verifyCsrf($token)) {
            setFlash('error', 'Requisição inválida.');
            redirect('/admin/dashboard');
        }

        $id   = (int)($_POST['company_id'] ?? 0);
        $data = [
            'subscription_start'  => sanitize($_POST['subscription_start']  ?? ''),
            'subscription_end'    => sanitize($_POST['subscription_end']    ?? ''),
            'subscription_type'   => sanitize($_POST['subscription_type']   ?? 'trial'),
            'subscription_period' => sanitize($_POST['subscription_period'] ?? 'monthly'),
            'subscription_status' => sanitize($_POST['subscription_status'] ?? 'active'),
            'status'              => sanitize($_POST['company_status']       ?? 'active'),
        ];

        $this->companyModel->updateSubscription($id, $data);

        // Marcar como expirado/suspenso automaticamente
        if (in_array($data['subscription_status'], ['expired','cancelled'])) {
            $this->companyModel->expireSubscription($id);
        }

        setFlash('success', 'Assinatura atualizada com sucesso.');
        redirect('/admin/companies?id=' . $id);
    }

    // ==========================================
    // GET /admin/admins — Listar admins
    // ==========================================
    public function listAdmins(): void {
        AuthMiddleware::requireAdmin();
        $admins    = $this->adminModel->getAll();
        $csrf      = AuthMiddleware::csrf();
        $admin     = AuthMiddleware::getAdmin();
        $success   = getFlash('success');
        $error     = getFlash('error');
        $pageTitle = 'Administradores';
        render('admin/admins', compact('admins', 'csrf', 'admin', 'success', 'error', 'pageTitle'));
    }

    // ==========================================
    // POST /admin/admins/create — Criar admin
    // ==========================================
    public function createAdmin(): void {
        AuthMiddleware::requireAdmin();
        $token = sanitize($_POST['csrf_token'] ?? '');
        if (!AuthMiddleware::verifyCsrf($token)) {
            setFlash('error', 'Requisição inválida.');
            redirect('/admin/admins');
        }

        $name     = sanitize($_POST['name']  ?? '');
        $email    = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role     = sanitize($_POST['role']  ?? 'admin');

        if (empty($name) || empty($email) || empty($password)) {
            setFlash('error', 'Preencha todos os campos.');
            redirect('/admin/admins');
        }

        if ($this->adminModel->emailExists($email)) {
            setFlash('error', 'Email já cadastrado.');
            redirect('/admin/admins');
        }

        $this->adminModel->create(['name' => $name, 'email' => $email, 'password' => $password, 'role' => $role]);
        setFlash('success', "Admin {$name} criado com sucesso! Email: {$email}");
        redirect('/admin/admins');
    }
}
