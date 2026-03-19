<?php
// ============================================
// Routes: Web
// ============================================

$router = new Router();

// Auth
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

// Dashboard
$router->get('/dashboard',         [DashboardController::class, 'index']);
$router->get('/api/chart-data',    [DashboardController::class, 'chartData']);

// Products
$router->get('/products',          [ProductsController::class, 'list']);
$router->get('/products/ranking',  [ProductsController::class, 'ranking']);
$router->get('/products/abc',      [ProductsController::class, 'abcCurve']);
$router->get('/products/slow',     [ProductsController::class, 'slowMoving']);
$router->post('/products/create',  [ProductsController::class, 'create']);
$router->post('/products/update',  [ProductsController::class, 'update']);

// Profitability
$router->get('/profitability',     [ProfitabilityController::class, 'index']);

// Stock
$router->get('/stock',             [StockController::class, 'index']);

// Integrações — Bling
$router->get('/integrations/bling',                  [BlingController::class, 'index']);
$router->post('/integrations/bling/save',            [BlingController::class, 'saveCredentials']);
$router->get('/integrations/bling/connect',          [BlingController::class, 'connect']);
$router->get('/integrations/bling/callback',         [BlingController::class, 'callback']);
$router->post('/integrations/bling/disconnect',      [BlingController::class, 'disconnect']);
$router->post('/integrations/bling/sync',            [BlingController::class, 'sync']);
$router->post('/integrations/bling/sync-orders',     [BlingController::class, 'syncOrdersForm']);
$router->post('/integrations/bling/sync-products',   [BlingController::class, 'syncProductsForm']);
$router->get('/integrations/bling/status',           [BlingController::class, 'status']);

return $router;
