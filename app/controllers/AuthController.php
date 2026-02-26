<?php
// ============================================
// Controller: Auth (login, cadastro, logout)
// ============================================

class AuthController {

    private CompanyModel $companyModel;

    public function __construct() {
        $this->companyModel = new CompanyModel();
    }

    // GET /login
    public function loginForm(): void {
        AuthMiddleware::requireGuest();
        $csrf = AuthMiddleware::csrf();
        $error = $_SESSION['auth_error'] ?? null;
        unset($_SESSION['auth_error']);
        render('auth/login', compact('csrf', 'error'));
    }

    // POST /login
    public function login(): void {
        AuthMiddleware::requireGuest();

        $token = sanitize($_POST['csrf_token'] ?? '');
        if (!AuthMiddleware::verifyCsrf($token)) {
            setFlash('error', 'Requisição inválida. Tente novamente.');
            redirect('/login');
        }

        $email    = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            setFlash('error', 'Preencha email e senha.');
            redirect('/login');
        }

        $company = $this->companyModel->verifyPassword($email, $password);

        if (!$company) {
            setFlash('error', 'Email ou senha inválidos.');
            redirect('/login');
        }

        if ($company['status'] === 'suspended') {
            setFlash('error', 'Conta suspensa. Entre em contato com o suporte.');
            redirect('/login');
        }

        AuthMiddleware::login($company);
        $this->companyModel->updateLastLogin($company['id']);
        redirect('/dashboard');
    }

    // GET /register
    public function registerForm(): void {
        AuthMiddleware::requireGuest();
        $csrf  = AuthMiddleware::csrf();
        $error = getFlash('error');
        render('auth/register', compact('csrf', 'error'));
    }

    // POST /register
    public function register(): void {
        AuthMiddleware::requireGuest();

        $token = sanitize($_POST['csrf_token'] ?? '');
        if (!AuthMiddleware::verifyCsrf($token)) {
            setFlash('error', 'Requisição inválida.');
            redirect('/register');
        }

        $name     = sanitize($_POST['name'] ?? '');
        $cnpj     = sanitize($_POST['cnpj'] ?? '');
        $email    = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['password_confirm'] ?? '';

        // Validações
        if (empty($name) || empty($email) || empty($password)) {
            setFlash('error', 'Preencha todos os campos obrigatórios.');
            redirect('/register');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            setFlash('error', 'Email inválido.');
            redirect('/register');
        }

        if (strlen($password) < 8) {
            setFlash('error', 'A senha deve ter no mínimo 8 caracteres.');
            redirect('/register');
        }

        if ($password !== $confirm) {
            setFlash('error', 'As senhas não conferem.');
            redirect('/register');
        }

        if ($this->companyModel->emailExists($email)) {
            setFlash('error', 'Este email já está cadastrado.');
            redirect('/register');
        }

        try {
            $id = $this->companyModel->create([
                'name'     => $name,
                'cnpj'     => $cnpj ?: null,
                'email'    => $email,
                'password' => $password,
                'plan'     => 'free',
            ]);

            $company = $this->companyModel->findById($id);
            AuthMiddleware::login($company);

            // Criar dados demo para novo usuário
            $seeder = new DemoSeeder($id);
            $seeder->seed();

            redirect('/dashboard');
        } catch (Exception $e) {
            setFlash('error', 'Erro ao criar conta. Tente novamente.');
            redirect('/register');
        }
    }

    // GET /logout
    public function logout(): void {
        AuthMiddleware::logout();
        redirect('/login');
    }

    // GET /forgot-password
    public function forgotForm(): void {
        AuthMiddleware::requireGuest();
        $csrf  = AuthMiddleware::csrf();
        $error = getFlash('error');
        $success = getFlash('success');
        render('auth/forgot', compact('csrf', 'error', 'success'));
    }

    // POST /forgot-password
    public function forgot(): void {
        $email = sanitize($_POST['email'] ?? '');
        $company = $this->companyModel->findByEmail($email);

        if ($company) {
            $token = bin2hex(random_bytes(32));
            $this->companyModel->setResetToken($company['id'], $token);
            // Em produção: enviar email com link
            setFlash('success', "Link de redefinição enviado para {$email}. (Demo: /reset-password?token={$token})");
        } else {
            setFlash('success', 'Se o email existir, você receberá as instruções.');
        }

        redirect('/forgot-password');
    }

    // GET /reset-password
    public function resetForm(): void {
        $token   = sanitize($_GET['token'] ?? '');
        $company = $this->companyModel->findByResetToken($token);

        if (!$company) {
            setFlash('error', 'Token inválido ou expirado.');
            redirect('/login');
        }

        $csrf = AuthMiddleware::csrf();
        render('auth/reset', compact('csrf', 'token'));
    }

    // POST /reset-password
    public function reset(): void {
        $token    = sanitize($_POST['token'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['password_confirm'] ?? '';

        $company = $this->companyModel->findByResetToken($token);
        if (!$company) {
            setFlash('error', 'Token inválido ou expirado.');
            redirect('/login');
        }

        if (strlen($password) < 8 || $password !== $confirm) {
            setFlash('error', 'Senha inválida ou não confere.');
            redirect('/reset-password?token=' . $token);
        }

        $this->companyModel->resetPassword($company['id'], $password);
        setFlash('success', 'Senha alterada com sucesso!');
        redirect('/login');
    }
}
