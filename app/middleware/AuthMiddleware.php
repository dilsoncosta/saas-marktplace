<?php
// ============================================
// Middleware: Auth + Tenant
// ============================================

class AuthMiddleware {

    public static function init(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_name(SESSION_NAME);
            session_set_cookie_params([
                'lifetime' => SESSION_LIFETIME,
                'path'     => '/',
                'secure'   => false, // true em produção com HTTPS
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }

    public static function require(): void {
        self::init();
        if (!self::isAuthenticated()) {
            header('Location: /login');
            exit;
        }
        // Renovar sessão a cada 30 minutos
        if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > 1800) {
            session_regenerate_id(true);
        }
        $_SESSION['last_activity'] = time();
    }

    public static function isAuthenticated(): bool {
        return isset($_SESSION['company_id']) && isset($_SESSION['tenant_id']);
    }

    public static function getTenantId(): int {
        return (int)($_SESSION['tenant_id'] ?? 0);
    }

    public static function getCompany(): array {
        return $_SESSION['company'] ?? [];
    }

    public static function login(array $company): void {
        self::init();
        session_regenerate_id(true);
        $_SESSION['company_id']    = $company['id'];
        $_SESSION['tenant_id']     = $company['id'];
        $_SESSION['company']       = [
            'id'     => $company['id'],
            'name'   => $company['name'],
            'email'  => $company['email'],
            'plan'   => $company['plan'],
            'status' => $company['status'],
        ];
        $_SESSION['last_activity'] = time();
    }

    public static function logout(): void {
        self::init();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }

    public static function csrf(): string {
        self::init();
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function verifyCsrf(string $token): bool {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    public static function requireGuest(): void {
        self::init();
        if (self::isAuthenticated()) {
            header('Location: /dashboard');
            exit;
        }
    }
}
