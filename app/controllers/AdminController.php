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

        // Auto-expirar assinaturas vencidas pela data
        foreach ($companies as &$c) {
            if (($c['subscription_status'] ?? '') === 'active'
                && !empty($c['subscription_end'])
                && strtotime($c['subscription_end']) < strtotime(date('Y-m-d'))
            ) {
                $db->prepare("UPDATE companies SET subscription_status='expired', updated_at=CURRENT_TIMESTAMP WHERE id=:id")
                   ->execute([':id' => $c['id']]);
                $c['subscription_status'] = 'expired';
            }
        }
        unset($c);

        $stats = [
            'total'   => count($companies),
            'active'  => count(array_filter($companies, fn($c) => $c['subscription_status'] === 'active')),
            'trial'   => count(array_filter($companies, fn($c) => $c['subscription_type'] === 'trial')),
            'expired' => count(array_filter($companies, fn($c) => in_array($c['subscription_status'], ['expired','cancelled','suspended']))),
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
        setFlash('success', 'Dados da empresa atualizados com sucesso.');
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
            setFlash('error', 'Este email já está cadastrado.');
            redirect('/admin/admins');
        }

        $this->adminModel->create(['name' => $name, 'email' => $email, 'password' => $password, 'role' => $role]);
        setFlash('success', "Administrador \"{$name}\" criado com sucesso!");
        redirect('/admin/admins');
    }

    // ==========================================
    // POST /admin/admins/delete — Remover admin
    // ==========================================
    public function deleteAdmin(): void {
        AuthMiddleware::requireAdmin();
        $token = sanitize($_POST['csrf_token'] ?? '');
        if (!AuthMiddleware::verifyCsrf($token)) {
            setFlash('error', 'Requisição inválida.');
            redirect('/admin/admins');
        }

        $id      = (int)($_POST['admin_id'] ?? 0);
        $current = AuthMiddleware::getAdmin();

        if ($id === (int)($current['id'] ?? 0)) {
            setFlash('error', 'Você não pode remover sua própria conta.');
            redirect('/admin/admins');
        }

        $db = Database::getInstance();
        $db->prepare("DELETE FROM admins WHERE id = :id")->execute([':id' => $id]);
        setFlash('success', 'Administrador removido com sucesso.');
        redirect('/admin/admins');
    }

    // ==========================================
    // GET /admin/profile — Perfil do admin logado
    // ==========================================
    public function profileForm(): void {
        AuthMiddleware::requireAdmin();
        $adminData = AuthMiddleware::getAdmin();
        // Buscar dados completos do banco
        $db    = Database::getInstance();
        $stmt  = $db->prepare("SELECT * FROM admins WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $adminData['id']]);
        $adminFull = $stmt->fetch(PDO::FETCH_ASSOC);

        $csrf      = AuthMiddleware::csrf();
        $admin     = $adminData;
        $success   = getFlash('success');
        $error     = getFlash('error');
        $pageTitle = 'Meu Perfil';
        render('admin/profile', compact('adminFull', 'csrf', 'admin', 'success', 'error', 'pageTitle'));
    }

    // ==========================================
    // POST /admin/profile/update — Salvar perfil do admin
    // ==========================================
    public function updateProfile(): void {
        AuthMiddleware::requireAdmin();
        $token = sanitize($_POST['csrf_token'] ?? '');
        if (!AuthMiddleware::verifyCsrf($token)) {
            setFlash('error', 'Requisição inválida.');
            redirect('/admin/profile');
        }

        $adminData = AuthMiddleware::getAdmin();
        $id        = (int)($adminData['id'] ?? 0);
        $name      = sanitize($_POST['name']  ?? '');
        $email     = sanitize($_POST['email'] ?? '');

        if (empty($name) || empty($email)) {
            setFlash('error', 'Nome e email são obrigatórios.');
            redirect('/admin/profile');
        }

        // Verificar email duplicado (excluindo o próprio)
        $db   = Database::getInstance();
        $chk  = $db->prepare("SELECT id FROM admins WHERE email = :email AND id != :id LIMIT 1");
        $chk->execute([':email' => $email, ':id' => $id]);
        if ($chk->fetch()) {
            setFlash('error', 'Este email já está em uso por outro administrador.');
            redirect('/admin/profile');
        }

        $db->prepare("UPDATE admins SET name=:name, email=:email, updated_at=CURRENT_TIMESTAMP WHERE id=:id")
           ->execute([':name' => $name, ':email' => $email, ':id' => $id]);

        // Atualizar sessão
        $session       = AuthMiddleware::getAdmin();
        $session['name']  = $name;
        $session['email'] = $email;
        $_SESSION['admin'] = $session;

        setFlash('success', 'Perfil atualizado com sucesso!');
        redirect('/admin/profile');
    }

    // ==========================================
    // POST /admin/profile/password — Alterar senha do admin
    // ==========================================
    public function updateAdminPassword(): void {
        AuthMiddleware::requireAdmin();
        $token = sanitize($_POST['csrf_token'] ?? '');
        if (!AuthMiddleware::verifyCsrf($token)) {
            setFlash('error', 'Requisição inválida.');
            redirect('/admin/profile');
        }

        $adminData = AuthMiddleware::getAdmin();
        $id        = (int)($adminData['id'] ?? 0);
        $current   = $_POST['current_password'] ?? '';
        $newPwd    = $_POST['new_password'] ?? '';
        $confirm   = $_POST['confirm_password'] ?? '';

        if (empty($current) || empty($newPwd) || empty($confirm)) {
            setFlash('error', 'Preencha todos os campos de senha.');
            redirect('/admin/profile');
        }

        $db   = Database::getInstance();
        $stmt = $db->prepare("SELECT password FROM admins WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row  = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row || !password_verify($current, $row['password'])) {
            setFlash('error', 'Senha atual incorreta.');
            redirect('/admin/profile');
        }

        if (strlen($newPwd) < 8) {
            setFlash('error', 'A nova senha deve ter no mínimo 8 caracteres.');
            redirect('/admin/profile');
        }

        if ($newPwd !== $confirm) {
            setFlash('error', 'As senhas não conferem.');
            redirect('/admin/profile');
        }

        $hash = password_hash($newPwd, PASSWORD_BCRYPT, ['cost' => 12]);
        $db->prepare("UPDATE admins SET password=:pwd, updated_at=CURRENT_TIMESTAMP WHERE id=:id")
           ->execute([':pwd' => $hash, ':id' => $id]);

        setFlash('success', 'Senha alterada com sucesso!');
        redirect('/admin/profile');
    }
}
