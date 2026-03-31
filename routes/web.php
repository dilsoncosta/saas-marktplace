<?php
// ============================================
// Routes: Web
// ============================================

$router = new Router();

// ==========================================
// Auth
// ==========================================
$router->get('/',                  [AuthController::class, 'loginForm']);
$router->get('/login',             [AuthController::class, 'loginForm']);
$router->post('/login',            [AuthController::class, 'login']);
$router->get('/register',          [AuthController::class, 'registerForm']);
$router->post('/register',         [AuthController::class, 'register']);
$router->get('/logout',            [AuthController::class, 'logout']);
$router->get('/forgot-password',   [AuthController::class, 'forgotForm']);
$router->post('/forgot-password',  [AuthController::class, 'forgot']);
$router->get('/reset-password',    [AuthController::class, 'resetForm']);
$router->post('/reset-password',   [AuthController::class, 'reset']);

// ==========================================
// Dashboard
// ==========================================
$router->get('/dashboard',         [DashboardController::class, 'index']);
$router->get('/api/chart-data',    [DashboardController::class, 'chartData']);

// ==========================================
// Products
// ==========================================
$router->get('/products',          [ProductsController::class, 'list']);
$router->get('/products/ranking',  [ProductsController::class, 'ranking']);
$router->get('/products/abc',      [ProductsController::class, 'abcCurve']);
$router->get('/products/slow',     [ProductsController::class, 'slowMoving']);
$router->post('/products/create',  [ProductsController::class, 'create']);
$router->post('/products/update',  [ProductsController::class, 'update']);

// ==========================================
// Orders — Módulo de Pedidos
// ==========================================
$router->get('/orders',            [OrdersController::class, 'index']);
$router->get('/orders/show',       [OrdersController::class, 'show']);
$router->get('/api/orders',        [OrdersController::class, 'apiList']);

// ==========================================
// Customers — Módulo de Clientes
// ==========================================
$router->get('/customers',         [CustomersController::class, 'index']);
$router->get('/customers/show',    [CustomersController::class, 'show']);
$router->post('/customers/create', [CustomersController::class, 'create']);
$router->post('/customers/update', [CustomersController::class, 'update']);
$router->post('/customers/delete', [CustomersController::class, 'delete']);

// ==========================================
// Profitability & Stock
// ==========================================
$router->get('/profitability',     [ProfitabilityController::class, 'index']);
$router->get('/stock',             [StockController::class, 'index']);

// ==========================================
// Settings — Configurações do usuário
// ==========================================
$router->get('/settings',                    [SettingsController::class, 'index']);
$router->post('/settings/profile',           [SettingsController::class, 'saveProfile']);
$router->post('/settings/password',          [SettingsController::class, 'changePassword']);

// Settings — Bling ERP (reusa BlingController)
$router->post('/settings/bling/save',        [BlingController::class, 'saveCredentials']);
$router->get('/settings/bling/connect',      [BlingController::class, 'connect']);
$router->get('/settings/bling/callback',     [BlingController::class, 'callback']);
$router->post('/settings/bling/disconnect',  [BlingController::class, 'disconnect']);
$router->post('/settings/bling/sync-products', [BlingController::class, 'syncProductsForm']);
$router->post('/settings/bling/sync-orders',   [BlingController::class, 'syncOrdersForm']);
$router->get('/settings/bling/status',       [BlingController::class, 'status']);
$router->post('/settings/bling/auto-sync',   [BlingController::class, 'saveAutoSync']);

// ==========================================
// Admin — Painel Administrativo
// ==========================================
$router->get('/admin/login',                 [AdminController::class, 'loginForm']);
$router->post('/admin/login',                [AdminController::class, 'login']);
$router->get('/admin/logout',                [AdminController::class, 'logout']);
$router->get('/admin/dashboard',             [AdminController::class, 'dashboard']);
$router->get('/admin/companies',             [AdminController::class, 'showCompany']);
$router->post('/admin/companies/update',     [AdminController::class, 'updateCompany']);
$router->post('/admin/subscription/update',  [AdminController::class, 'updateSubscription']);
$router->get('/admin/admins',                [AdminController::class, 'listAdmins']);
$router->post('/admin/admins/create',        [AdminController::class, 'createAdmin']);
$router->post('/admin/admins/delete',        [AdminController::class, 'deleteAdmin']);
$router->get('/admin/profile',               [AdminController::class, 'profileForm']);
$router->post('/admin/profile/update',       [AdminController::class, 'updateProfile']);
$router->post('/admin/profile/password',     [AdminController::class, 'updateAdminPassword']);

// ==========================================
// API — Bling (legado, mantido para compatibilidade)
// ==========================================
$router->get('/integrations/bling',                  [BlingController::class, 'index']);
$router->post('/integrations/bling/save',            [BlingController::class, 'saveCredentials']);
$router->get('/integrations/bling/connect',          [BlingController::class, 'connect']);
$router->get('/integrations/bling/callback',         [BlingController::class, 'callback']);
$router->post('/integrations/bling/disconnect',      [BlingController::class, 'disconnect']);
$router->post('/integrations/bling/sync',            [BlingController::class, 'sync']);
$router->get('/api/sync-status',                     function() {
    $jobId = sanitize($_GET['job_id'] ?? '');
    if (empty($jobId) || !preg_match('/^[a-f0-9]{16}$/', $jobId)) {
        jsonResponse(['status' => 'error', 'error' => 'job_id inválido'], 400);
    }
    $jobFile = sys_get_temp_dir() . '/sync_job_' . $jobId . '.json';
    if (!file_exists($jobFile)) {
        jsonResponse(['status' => 'not_found'], 404);
    }
    $data = json_decode(file_get_contents($jobFile), true) ?? [];
    // Limpar arquivo se concluído há mais de 5 minutos
    if (in_array($data['status'] ?? '', ['done', 'error'])) {
        if ((time() - (int)($data['ts'] ?? 0)) > 300) {
            @unlink($jobFile);
        }
    }
    jsonResponse($data);
});
$router->post('/integrations/bling/sync-orders',     [BlingController::class, 'syncOrdersForm']);
$router->post('/integrations/bling/sync-products',   [BlingController::class, 'syncProductsForm']);
$router->get('/integrations/bling/status',           [BlingController::class, 'status']);
$router->post('/integrations/bling/auto-sync',       [BlingController::class, 'saveAutoSync']);
$router->get('/integrations/bling/auto-sync-status', [BlingController::class, 'autoSyncStatus']);

return $router;
