<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle ?? APP_NAME) ?> — SellSense</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css" rel="stylesheet">
  <link href="/assets/css/app.css" rel="stylesheet">
  <link rel="icon" href="/favicon.svg" type="image/svg+xml">
</head>
<body>
<?php
  $currentPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
  $company     = $company ?? AuthMiddleware::getCompany();
  $subStatus   = $company['subscription_status'] ?? 'active';
  $subEnd      = $company['subscription_end']    ?? '';
  $isExpired   = in_array($subStatus, ['expired','cancelled','suspended']);

  // Verificar badge Bling na sidebar
  $blingActive = false;
  $blingError  = false;
  try {
      $bRow = Database::getInstance()->prepare(
          "SELECT status FROM bling_integrations WHERE tenant_id = :tid LIMIT 1"
      );
      $bRow->execute([':tid' => AuthMiddleware::getTenantId()]);
      $br = $bRow->fetch();
      if ($br) {
          $blingActive = $br['status'] === 'active';
          $blingError  = $br['status'] === 'error';
      }
  } catch (Exception $e) {}

  // Helper de active
  function isActive(string $path, bool $exact = false): string {
      global $currentPath;
      if ($exact) return $currentPath === $path ? 'active' : '';
      return str_starts_with($currentPath, $path) ? 'active' : '';
  }
?>

<?php if ($isExpired): ?>
<!-- BANNER ASSINATURA EXPIRADA -->
<div style="position:fixed;top:0;left:0;right:0;z-index:9999;background:#ef4444;color:#fff;text-align:center;padding:10px 20px;font-size:13px;font-weight:600;">
  <i class="fas fa-exclamation-triangle"></i>
  Sua assinatura expirou em <?= $subEnd ? date('d/m/Y', strtotime($subEnd)) : '' ?>.
  Entre em contato para renovar e manter o acesso.
  &nbsp;|&nbsp;
  <a href="mailto:suporte@sellsense.com.br" style="color:#fff;text-decoration:underline;">Falar com suporte</a>
</div>
<div style="height:40px;"></div>
<?php endif; ?>

<div class="app-layout">

  <!-- ========== SIDEBAR ========== -->
  <aside class="sidebar">
    <div class="sidebar-logo">
      <div class="logo-text">Sell<span>Sense</span></div>
      <div class="logo-sub">E-commerce Intelligence</div>
    </div>

    <nav class="sidebar-nav">

      <?php if ($isExpired): ?>
      <!-- Assinatura expirada: só mostra dashboard -->
      <a href="/dashboard" class="nav-item <?= isActive('/dashboard', true) ?>">
        <i class="fas fa-chart-line nav-icon"></i> Dashboard
      </a>
      <div style="margin:12px 16px;padding:12px;background:rgba(239,68,68,0.15);border-radius:8px;font-size:11px;color:#fca5a5;line-height:1.5;">
        <i class="fas fa-lock" style="margin-right:4px;"></i>
        Acesso suspenso.<br>Renove sua assinatura.
      </div>

      <?php else: ?>
      <!-- Menu completo -->
      <div class="nav-section">Visão Geral</div>
      <a href="/dashboard" class="nav-item <?= isActive('/dashboard', true) ?>">
        <i class="fas fa-chart-line nav-icon"></i> Dashboard
      </a>

      <div class="nav-section">Produtos</div>
      <a href="/products/ranking" class="nav-item <?= isActive('/products/ranking', true) ?>">
        <i class="fas fa-trophy nav-icon"></i> Ranking
      </a>
      <a href="/products/abc" class="nav-item <?= isActive('/products/abc', true) ?>">
        <i class="fas fa-layer-group nav-icon"></i> Curva ABC
      </a>
      <a href="/products/slow" class="nav-item <?= isActive('/products/slow', true) ?>">
        <i class="fas fa-clock nav-icon"></i> Produtos Parados
      </a>

      <div class="nav-section">Financeiro</div>
      <a href="/profitability" class="nav-item <?= isActive('/profitability', true) ?>">
        <i class="fas fa-coins nav-icon"></i> Lucratividade
      </a>
      <a href="/stock" class="nav-item <?= isActive('/stock', true) ?>">
        <i class="fas fa-boxes nav-icon"></i> Projeção Estoque
      </a>

      <div class="nav-section">Gestão</div>
      <a href="/products" class="nav-item <?= isActive('/products', true) ?>">
        <i class="fas fa-box nav-icon"></i> Produtos
      </a>

      <div class="nav-section">Configurações</div>
      <a href="/settings" class="nav-item <?= isActive('/settings') ?>">
        <i class="fas fa-cog nav-icon"></i> Minha Conta
      </a>
      <a href="/settings/bling" class="nav-item <?= isActive('/settings/bling', true) ?>">
        <i class="fas fa-plug nav-icon"></i> Bling ERP
        <?php if ($blingActive): ?>
          <span class="nav-badge-active" title="Conectado"></span>
        <?php elseif ($blingError): ?>
          <span class="nav-badge-error" title="Erro na integração"></span>
        <?php endif; ?>
      </a>
      <?php endif; ?>

    </nav>

    <!-- Rodapé sidebar -->
    <div class="sidebar-footer">
      <a href="/settings" style="text-decoration:none;display:flex;align-items:center;gap:10px;margin-bottom:8px;">
        <?php if (!empty($company['avatar_path']) && file_exists(__DIR__ . '/../../public' . $company['avatar_path'])): ?>
          <img src="<?= htmlspecialchars($company['avatar_path']) ?>"
               style="width:34px;height:34px;border-radius:8px;object-fit:cover;flex-shrink:0;" alt="Avatar">
        <?php else: ?>
          <div class="sidebar-avatar">
            <?= strtoupper(substr($company['name'] ?? 'E', 0, 1)) ?>
          </div>
        <?php endif; ?>
        <div style="min-width:0;">
          <div class="sidebar-company-name"><?= htmlspecialchars($company['name'] ?? '') ?></div>
          <div class="sidebar-company-plan">
            <?php
              $st = $company['subscription_status'] ?? 'active';
              $tp = $company['subscription_type']   ?? 'trial';
              $colors = ['active'=>'#10b981','expired'=>'#ef4444','suspended'=>'#f59e0b','cancelled'=>'#6b7280'];
              $labels = ['active'=>'Ativo','expired'=>'Expirado','suspended'=>'Suspenso','cancelled'=>'Cancelado'];
              $tpLabel = $tp === 'production' ? 'Produção' : 'Trial';
            ?>
            <span style="font-size:10px;font-weight:600;color:<?= $colors[$st] ?? '#6b7280' ?>;">
              ● <?= $labels[$st] ?? $st ?>
            </span>
            <span style="font-size:10px;color:var(--gray-500);margin-left:4px;"><?= $tpLabel ?></span>
          </div>
        </div>
      </a>
      <a href="/logout" class="nav-item" style="margin:0;color:var(--gray-500);font-size:0.8rem;">
        <i class="fas fa-sign-out-alt nav-icon"></i> Sair
      </a>
    </div>
  </aside>

  <!-- ========== MAIN ========== -->
  <div class="main-content">

    <!-- TOPBAR -->
    <header class="topbar">
      <div class="topbar-title">
        <?= htmlspecialchars($pageTitle ?? APP_NAME) ?>
      </div>
      <div class="topbar-actions">
        <!-- Alerta de assinatura próxima do vencimento -->
        <?php
          $daysLeft = 9999;
          if ($subEnd) $daysLeft = (int)ceil((strtotime($subEnd) - time()) / 86400);
        ?>
        <?php if ($daysLeft <= 7 && $daysLeft >= 0 && !$isExpired): ?>
          <span style="font-size:11px;background:#fef3c7;color:#92400e;padding:4px 10px;border-radius:20px;font-weight:600;">
            <i class="fas fa-clock"></i> Assinatura expira em <?= $daysLeft ?> dia<?= $daysLeft !== 1 ? 's' : '' ?>
          </span>
        <?php endif; ?>

        <!-- Foto do usuário -->
        <a href="/settings" style="display:flex;align-items:center;gap:8px;text-decoration:none;color:var(--gray-700);">
          <?php if (!empty($company['avatar_path']) && file_exists(__DIR__ . '/../../public' . $company['avatar_path'])): ?>
            <img src="<?= htmlspecialchars($company['avatar_path']) ?>"
                 style="width:32px;height:32px;border-radius:50%;object-fit:cover;border:2px solid var(--gray-200);" alt="Avatar">
          <?php else: ?>
            <div style="width:32px;height:32px;border-radius:50%;background:var(--primary);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;border:2px solid var(--gray-200);">
              <?= strtoupper(substr($company['name'] ?? 'U', 0, 1)) ?>
            </div>
          <?php endif; ?>
          <span class="text-sm" style="font-size:12px;font-weight:500;"><?= htmlspecialchars($company['name'] ?? '') ?></span>
        </a>
      </div>
    </header>

    <!-- CONTEÚDO DA PÁGINA -->
    <main class="page-content">
      <?php if ($flash = getFlash('success')): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $flash ?></div>
      <?php endif; ?>
      <?php if ($flash = getFlash('error')): ?>
        <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($flash) ?></div>
      <?php endif; ?>

      <?php if ($isExpired && $currentPath !== '/dashboard'): ?>
        <!-- Bloqueio de módulos para assinatura expirada -->
        <div style="text-align:center;padding:80px 20px;">
          <i class="fas fa-lock" style="font-size:3rem;color:var(--gray-300);margin-bottom:16px;display:block;"></i>
          <h2 style="color:var(--gray-700);margin-bottom:8px;">Acesso Suspenso</h2>
          <p style="color:var(--gray-500);margin-bottom:24px;">Sua assinatura expirou. Renove para voltar a usar todos os módulos.</p>
          <a href="mailto:suporte@sellsense.com.br" class="btn btn-primary">
            <i class="fas fa-envelope"></i> Falar com suporte
          </a>
        </div>
      <?php else: ?>
        <?= $pageContent ?>
      <?php endif; ?>
    </main>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="/assets/js/app.js"></script>
</body>
</html>
