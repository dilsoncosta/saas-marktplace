<?php
// ============================================
// Controller: Settings — Configurações do Usuário
// ============================================

class SettingsController {

    private CompanyModel $companyModel;

    public function __construct() {
        AuthMiddleware::require();
        $this->companyModel = new CompanyModel();
    }

    // ==========================================
    // GET /settings — Perfil + dados empresa
    // ==========================================
    public function index(): void {
        $tenantId  = AuthMiddleware::getTenantId();
        $company   = $this->companyModel->findById($tenantId);
        $csrf      = AuthMiddleware::csrf();
        $success   = getFlash('success');
        $error     = getFlash('error');
        $pageTitle = 'Configurações';

        // Integração Bling resumida
        $blingIntegration = null;
        try {
            $stmt = Database::getInstance()->prepare(
                "SELECT * FROM bling_integrations WHERE tenant_id = :tid LIMIT 1"
            );
            $stmt->execute([':tid' => $tenantId]);
            $blingIntegration = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (Exception $e) {}

        render('settings/index', compact('company', 'csrf', 'success', 'error', 'pageTitle', 'blingIntegration', 'tenantId'));
    }

    // ==========================================
    // POST /settings/profile — Salvar dados
    // ==========================================
    public function saveProfile(): void {
        $token = sanitize($_POST['csrf_token'] ?? '');
        if (!AuthMiddleware::verifyCsrf($token)) {
            setFlash('error', 'Requisição inválida.');
            redirect('/settings');
        }

        $tenantId = AuthMiddleware::getTenantId();
        $name     = sanitize($_POST['name']  ?? '');
        $cnpj     = sanitize($_POST['cnpj']  ?? '');
        $phone    = sanitize($_POST['phone'] ?? '');
        $email    = sanitize($_POST['email'] ?? '');

        if (empty($name) || empty($email)) {
            setFlash('error', 'Nome e email são obrigatórios.');
            redirect('/settings');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            setFlash('error', 'Email inválido.');
            redirect('/settings');
        }

        // Verificar email duplicado
        if ($this->companyModel->emailExists($email, $tenantId)) {
            setFlash('error', 'Este email já está em uso por outra empresa.');
            redirect('/settings');
        }

        // Upload de avatar
        $avatarPath = null;
        if (!empty($_FILES['avatar']['name']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $avatarPath = $this->uploadAvatar($_FILES['avatar'], $tenantId);
            if (!$avatarPath) {
                setFlash('error', 'Erro ao fazer upload da imagem. Use JPG, PNG ou WEBP até 2MB.');
                redirect('/settings');
            }
        }

        $updateData = ['name' => $name, 'cnpj' => $cnpj, 'phone' => $phone, 'email' => $email];
        if ($avatarPath) {
            $updateData['avatar_path'] = $avatarPath;
        }

        $this->companyModel->updateProfile($tenantId, $updateData);

        // Atualizar sessão
        $company = $this->companyModel->findById($tenantId);
        AuthMiddleware::refreshCompany($company);

        setFlash('success', 'Dados atualizados com sucesso!');
        redirect('/settings');
    }

    // ==========================================
    // POST /settings/password — Alterar senha
    // ==========================================
    public function changePassword(): void {
        $token = sanitize($_POST['csrf_token'] ?? '');
        if (!AuthMiddleware::verifyCsrf($token)) {
            setFlash('error', 'Requisição inválida.');
            redirect('/settings');
        }

        $tenantId    = AuthMiddleware::getTenantId();
        $current     = $_POST['current_password'] ?? '';
        $newPwd      = $_POST['new_password'] ?? '';
        $confirm     = $_POST['confirm_password'] ?? '';

        if (empty($current) || empty($newPwd) || empty($confirm)) {
            setFlash('error', 'Preencha todos os campos de senha.');
            redirect('/settings');
        }

        $company = $this->companyModel->findById($tenantId);
        if (!password_verify($current, $company['password'])) {
            setFlash('error', 'Senha atual incorreta.');
            redirect('/settings');
        }

        if (strlen($newPwd) < 8) {
            setFlash('error', 'A nova senha deve ter no mínimo 8 caracteres.');
            redirect('/settings');
        }

        if ($newPwd !== $confirm) {
            setFlash('error', 'As senhas não conferem.');
            redirect('/settings');
        }

        $this->companyModel->updatePassword($tenantId, $newPwd);
        setFlash('success', 'Senha alterada com sucesso!');
        redirect('/settings');
    }

    // ==========================================
    // Privado: upload de avatar
    // ==========================================
    private function uploadAvatar(array $file, int $tenantId): ?string {
        $allowed  = ['image/jpeg', 'image/png', 'image/webp'];
        $maxSize  = 2 * 1024 * 1024; // 2MB
        $mimeType = mime_content_type($file['tmp_name']);

        if (!in_array($mimeType, $allowed)) return null;
        if ($file['size'] > $maxSize) return null;

        $ext     = match($mimeType) {
            'image/png'  => 'png',
            'image/webp' => 'webp',
            default      => 'jpg',
        };
        $dir     = __DIR__ . '/../../public/uploads/avatars/';
        $filename = 'company_' . $tenantId . '_' . time() . '.' . $ext;
        $path     = $dir . $filename;

        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        if (!move_uploaded_file($file['tmp_name'], $path)) return null;
        return '/uploads/avatars/' . $filename;
    }
}
