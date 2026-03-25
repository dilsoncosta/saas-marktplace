<?php
// ============================================
// Controller: Auth — v2 (cadastro completo)
// ============================================

class AuthController {

    private CompanyModel $companyModel;

    public function __construct() {
        $this->companyModel = new CompanyModel();
    }

    // ==========================================
    // GET /login
    // ==========================================
    public function loginForm(): void {
        AuthMiddleware::requireGuest();
        $csrf    = AuthMiddleware::csrf();
        $error   = getFlash('error');
        $success = getFlash('success');
        render('auth/login', compact('csrf', 'error', 'success'));
    }

    // ==========================================
    // POST /login
    // ==========================================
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

    // ==========================================
    // GET /register
    // ==========================================
    public function registerForm(): void {
        AuthMiddleware::requireGuest();
        $csrf  = AuthMiddleware::csrf();
        $error = getFlash('error');
        $old   = $_SESSION['register_old'] ?? [];
        unset($_SESSION['register_old']);
        render('auth/register', compact('csrf', 'error', 'old'));
    }

    // ==========================================
    // POST /register
    // ==========================================
    public function register(): void {
        AuthMiddleware::requireGuest();

        $token = sanitize($_POST['csrf_token'] ?? '');
        if (!AuthMiddleware::verifyCsrf($token)) {
            setFlash('error', 'Requisição inválida.');
            redirect('/register');
        }

        $name     = sanitize($_POST['name']             ?? '');
        $cnpj     = sanitize($_POST['cnpj']             ?? '');
        $phone    = sanitize($_POST['phone']            ?? '');
        $email    = sanitize($_POST['email']            ?? '');
        $password = $_POST['password']                  ?? '';
        $confirm  = $_POST['password_confirm']          ?? '';

        // Guardar dados para repopular form em caso de erro
        $_SESSION['register_old'] = compact('name','cnpj','phone','email');

        // Validações
        if (empty($name) || empty($email) || empty($password) || empty($phone)) {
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

        // Validar CNPJ se informado
        if (!empty($cnpj)) {
            $cnpjClean = preg_replace('/\D/', '', $cnpj);
            if (strlen($cnpjClean) !== 14) {
                setFlash('error', 'CNPJ inválido. Digite os 14 dígitos.');
                redirect('/register');
            }
            if ($this->companyModel->cnpjExists($cnpj)) {
                setFlash('error', 'Este CNPJ já está cadastrado.');
                redirect('/register');
            }
        }

        // Verificar email duplicado
        if ($this->companyModel->emailExists($email)) {
            setFlash('error', 'Este email já está cadastrado. Faça login ou recupere sua senha.');
            redirect('/register');
        }

        try {
            $id = $this->companyModel->create([
                'name'     => $name,
                'cnpj'     => $cnpj ?: null,
                'phone'    => $phone,
                'email'    => $email,
                'password' => $password,
            ]);

            $company = $this->companyModel->findById($id);
            AuthMiddleware::login($company);
            unset($_SESSION['register_old']);

            setFlash('success', 'Conta criada com sucesso! Bem-vindo ao SellSense.');
            redirect('/dashboard');
        } catch (Exception $e) {
            setFlash('error', 'Erro ao criar conta. Tente novamente.');
            redirect('/register');
        }
    }

    // ==========================================
    // GET /logout
    // ==========================================
    public function logout(): void {
        AuthMiddleware::logout();
        redirect('/login');
    }

    // ==========================================
    // GET /forgot-password
    // ==========================================
    public function forgotForm(): void {
        // Não bloqueia usuários logados — eles também podem redefinir senha
        AuthMiddleware::init();
        $csrf    = AuthMiddleware::csrf();
        $error   = getFlash('error');
        $success = getFlash('success');
        render('auth/forgot', compact('csrf', 'error', 'success'));
    }

    // ==========================================
    // POST /forgot-password
    // ==========================================
    public function forgot(): void {
        AuthMiddleware::init();

        $token = sanitize($_POST['csrf_token'] ?? '');
        if (!AuthMiddleware::verifyCsrf($token)) {
            setFlash('error', 'Sessão expirada. Tente novamente.');
            redirect('/forgot-password');
        }

        $email   = sanitize($_POST['email'] ?? '');

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            setFlash('error', 'Informe um email válido.');
            redirect('/forgot-password');
        }

        $company = $this->companyModel->findByEmail($email);

        if ($company) {
            $resetToken = bin2hex(random_bytes(32));
            $this->companyModel->setResetToken($company['id'], $resetToken);

            // Usar APP_URL (detectado automaticamente com host real)
            $link = APP_URL . '/reset-password?token=' . $resetToken;

            // Tentar enviar email real
            $sent = false;
            try {
                $subject = 'Redefinição de senha — SellSense';
                $body    = "Olá, {$company['name']}!\n\n"
                         . "Recebemos uma solicitação de redefinição de senha para sua conta.\n\n"
                         . "Clique no link abaixo para criar uma nova senha (válido por 1 hora):\n"
                         . "{$link}\n\n"
                         . "Se você não solicitou isso, ignore este e-mail.\n\n"
                         . "Equipe SellSense";

                $headers = "From: noreply@sellsense.com.br\r\n"
                         . "Reply-To: suporte@sellsense.com.br\r\n"
                         . "Content-Type: text/plain; charset=UTF-8\r\n"
                         . "X-Mailer: PHP/" . phpversion();

                $sent = @mail($company['email'], $subject, $body, $headers);
            } catch (\Exception $e) {
                // Silencioso
            }

            if ($sent) {
                setFlash('success', "email_sent:{$email}");
            } else {
                // Fallback: passar o link via sessão para exibir botão na view
                $_SESSION['reset_link'] = $link;
                setFlash('success', 'link_ready');
            }
        } else {
            // Por segurança, mensagem genérica (não revelar se email existe)
            setFlash('success', 'generic');
        }

        redirect('/forgot-password');
    }

    // ==========================================
    // GET /reset-password
    // ==========================================
    public function resetForm(): void {
        // Iniciar sessão sem exigir login nem bloquear logados
        AuthMiddleware::init();

        $token = sanitize($_GET['token'] ?? '');

        if (empty($token)) {
            setFlash('error', 'Link de redefinição inválido. Solicite um novo.');
            redirect('/forgot-password');
        }

        $company = $this->companyModel->findByResetToken($token);

        if (!$company) {
            setFlash('error', 'Link de redefinição inválido ou expirado. Solicite um novo.');
            redirect('/forgot-password');
        }

        // Gerar CSRF dedicado para o reset (independente da sessão do usuário logado)
        if (!isset($_SESSION['reset_csrf'])) {
            $_SESSION['reset_csrf'] = bin2hex(random_bytes(32));
        }
        $csrf  = $_SESSION['reset_csrf'];
        $error = getFlash('error');
        render('auth/reset', compact('csrf', 'token', 'error'));
    }

    // ==========================================
    // POST /reset-password
    // ==========================================
    public function reset(): void {
        AuthMiddleware::init();

        $token    = sanitize($_POST['token']           ?? '');
        $password = $_POST['password']                 ?? '';
        $confirm  = $_POST['password_confirm']         ?? '';
        $csrf     = sanitize($_POST['csrf_token']      ?? '');

        // Verificar CSRF dedicado do reset
        $validCsrf = isset($_SESSION['reset_csrf']) && hash_equals($_SESSION['reset_csrf'], $csrf);
        // Fallback: aceitar também o CSRF de sessão normal
        if (!$validCsrf) {
            $validCsrf = AuthMiddleware::verifyCsrf($csrf);
        }

        if (!$validCsrf) {
            setFlash('error', 'Sessão expirada. Solicite um novo link de redefinição.');
            redirect('/forgot-password');
        }

        if (empty($token)) {
            setFlash('error', 'Token inválido. Solicite um novo link.');
            redirect('/forgot-password');
        }

        $company = $this->companyModel->findByResetToken($token);
        if (!$company) {
            setFlash('error', 'Link inválido ou expirado. Solicite um novo link de redefinição.');
            redirect('/forgot-password');
        }

        if (strlen($password) < 8) {
            setFlash('error', 'A senha deve ter no mínimo 8 caracteres.');
            redirect('/reset-password?token=' . urlencode($token));
        }

        if ($password !== $confirm) {
            setFlash('error', 'As senhas não conferem.');
            redirect('/reset-password?token=' . urlencode($token));
        }

        // Alterar senha e limpar token
        $this->companyModel->resetPassword($company['id'], $password);

        // Limpar CSRF do reset
        unset($_SESSION['reset_csrf']);

        // Se usuário estava logado com esta conta, deslogar para forçar novo login
        if (isset($_SESSION['company_id']) && $_SESSION['company_id'] == $company['id']) {
            AuthMiddleware::logout();
        }

        setFlash('success', '✅ Senha alterada com sucesso! Faça login com sua nova senha.');
        redirect('/login');
    }
}
