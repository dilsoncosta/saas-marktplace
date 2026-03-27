<?php
// ============================================
// Helpers globais
// ============================================

function sanitize(mixed $input): string {
    if (is_array($input)) return '';
    return trim(htmlspecialchars((string)$input, ENT_QUOTES, 'UTF-8'));
}

function render(string $view, array $data = []): void {
    $viewPath = __DIR__ . '/../../views/' . $view . '.php';
    if (!file_exists($viewPath)) {
        die("View não encontrada: $viewPath");
    }

    // Escolher layout baseado no prefixo da view
    if (str_starts_with($view, 'auth/')) {
        // Views de auth: captura conteúdo e inclui layout
        $pageContent = (function() use ($viewPath, $data) {
            extract($data);
            ob_start();
            include $viewPath;
            return ob_get_clean();
        })();
        include __DIR__ . '/../../views/layouts/auth.php';

    } elseif ($view === 'admin/login') {
        // Login admin tem HTML próprio
        (function() use ($viewPath, $data) {
            extract($data);
            include $viewPath;
        })();

    } elseif (str_starts_with($view, 'admin/')) {
        $pageContent = (function() use ($viewPath, $data) {
            extract($data);
            ob_start();
            include $viewPath;
            return ob_get_clean();
        })();
        include __DIR__ . '/../../views/layouts/admin.php';

    } else {
        // Views normais (main layout):
        // A view pode usar ob_start()/ob_get_clean() internamente para definir
        // $pageContent, ou pode simplesmente produzir output direto.
        // Variáveis de layout ($pageTitle, $pageSubtitle, $pageActions) são
        // definidas na view e ficam disponíveis via referência ao mesmo escopo.

        // Inicializar variáveis de layout com defaults
        $pageTitle    = $data['pageTitle']    ?? APP_NAME;
        $pageSubtitle = $data['pageSubtitle'] ?? '';
        $pageActions  = $data['pageActions']  ?? '';
        $pageContent  = '';

        // Incluir a view no escopo atual para que ela possa definir/sobrescrever
        // $pageTitle, $pageSubtitle, $pageActions e $pageContent
        extract($data);
        ob_start();
        include $viewPath;
        $viewOutput = ob_get_clean();

        // Se a view usou ob_start()/ob_get_clean() internamente e definiu
        // $pageContent, usa esse valor; caso contrário usa o output direto.
        if (empty($pageContent)) {
            $pageContent = $viewOutput;
        }

        include __DIR__ . '/../../views/layouts/main.php';
    }
}

function redirect(string $url): never {
    header("Location: $url");
    exit;
}

function jsonResponse(array $data, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function setFlash(string $type, string $message): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_start();
    }
    $_SESSION['flash'][$type] = $message;
}

function getFlash(string $type): ?string {
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_start();
    }
    $msg = $_SESSION['flash'][$type] ?? null;
    unset($_SESSION['flash'][$type]);
    return $msg;
}

function formatMoney(float $value): string {
    return 'R$ ' . number_format($value, 2, ',', '.');
}

function formatPercent(float $value, int $decimals = 1): string {
    $sign = $value > 0 ? '+' : '';
    return $sign . number_format($value, $decimals, ',', '.') . '%';
}

function formatNumber(float $value, int $decimals = 0): string {
    return number_format($value, $decimals, ',', '.');
}

function marketplaceBadge(string $marketplace): string {
    $map = [
        'mercadolivre' => ['Mercado Livre', '#FFE600', '#333'],
        'shopee'       => ['Shopee', '#EE4D2D', '#fff'],
        'amazon'       => ['Amazon', '#FF9900', '#333'],
        'magalu'       => ['Magalu', '#0086FF', '#fff'],
        'americanas'   => ['Americanas', '#E63027', '#fff'],
        'manual'       => ['Manual', '#6B7280', '#fff'],
        'outro'        => ['Outro', '#9CA3AF', '#fff'],
    ];
    $m = $map[$marketplace] ?? ['Outro', '#9CA3AF', '#fff'];
    return "<span class=\"badge\" style=\"background:{$m[1]};color:{$m[2]}\">{$m[0]}</span>";
}

function stockStatus(int $days): array {
    if ($days >= 9999) return ['label' => 'Sem Venda', 'class' => 'status-grey',   'icon' => '⚪'];
    if ($days < 15)    return ['label' => 'Crítico',   'class' => 'status-red',    'icon' => '🔴'];
    if ($days <= 30)   return ['label' => 'Atenção',   'class' => 'status-yellow', 'icon' => '🟡'];
    return ['label' => 'Saudável', 'class' => 'status-green', 'icon' => '🟢'];
}

function abcClass(string $class): string {
    return match($class) {
        'A' => '<span class="abc-badge abc-a">A</span>',
        'B' => '<span class="abc-badge abc-b">B</span>',
        'C' => '<span class="abc-badge abc-c">C</span>',
        default => ''
    };
}

function planBadge(string $plan): string {
    return match($plan) {
        'pro'   => '<span class="plan-badge plan-pro">Pro</span>',
        'basic' => '<span class="plan-badge plan-basic">Basic</span>',
        default => '<span class="plan-badge plan-free">Free</span>',
    };
}

function growthIcon(float $value): string {
    if ($value > 0) return '<span class="growth-up">▲ ' . number_format(abs($value), 1, ',', '.') . '%</span>';
    if ($value < 0) return '<span class="growth-down">▼ ' . number_format(abs($value), 1, ',', '.') . '%</span>';
    return '<span class="growth-neutral">— 0%</span>';
}

// Gera HTML de paginação padronizado
function paginationHtml(int $page, int $totalPages, int $total, string $baseUrl, array $extraParams = []): string {
    if ($totalPages <= 1) return '';

    $qs = $extraParams ? '&' . http_build_query($extraParams) : '';
    $maxPages = 7;
    $half     = (int)floor($maxPages / 2);
    $pStart   = max(1, min($page - $half, $totalPages - $maxPages + 1));
    $pEnd     = min($totalPages, $pStart + $maxPages - 1);

    $html  = '<div style="display:flex;justify-content:center;align-items:center;gap:6px;padding:16px;border-top:1px solid var(--gray-100);">';

    if ($page > 1) {
        $html .= "<a href=\"{$baseUrl}?page=1{$qs}\" class=\"btn btn-outline btn-sm\" style=\"font-size:12px;\" title=\"Primeira\">&laquo;</a>";
        $html .= "<a href=\"{$baseUrl}?page=" . ($page - 1) . "{$qs}\" class=\"btn btn-outline btn-sm\" style=\"font-size:12px;\">&lsaquo;</a>";
    }

    for ($p = $pStart; $p <= $pEnd; $p++) {
        $active = $p === $page ? 'btn-primary' : 'btn-outline';
        $html  .= "<a href=\"{$baseUrl}?page={$p}{$qs}\" class=\"btn btn-sm {$active}\" style=\"font-size:12px;min-width:32px;\">{$p}</a>";
    }

    if ($page < $totalPages) {
        $html .= "<a href=\"{$baseUrl}?page=" . ($page + 1) . "{$qs}\" class=\"btn btn-outline btn-sm\" style=\"font-size:12px;\">&rsaquo;</a>";
        $html .= "<a href=\"{$baseUrl}?page={$totalPages}{$qs}\" class=\"btn btn-outline btn-sm\" style=\"font-size:12px;\" title=\"Última\">&raquo;</a>";
    }

    $html .= "<span style=\"font-size:12px;color:var(--gray-400);margin-left:8px;\">" . number_format($total) . " registros</span>";
    $html .= '</div>';
    return $html;
}

function active(string $path): string {
    $current = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    return str_starts_with($current, $path) ? 'active' : '';
}

// isActive — helper de menu ativo (definido globalmente para evitar redeclaração)
if (!function_exists('isActive')) {
    function isActive(string $path, bool $exact = false): string {
        $cp = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        if ($exact) return $cp === $path ? 'active' : '';
        return str_starts_with($cp, $path) ? 'active' : '';
    }
}
