<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= APP_NAME ?> — Dashboard</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css" rel="stylesheet">
  <link href="/assets/css/app.css" rel="stylesheet">
  <link rel="icon" href="/favicon.svg" type="image/svg+xml">
</head>
<body>
<div class="app-layout">

  <!-- SIDEBAR -->
  <aside class="sidebar">
    <div class="sidebar-logo">
      <div class="logo-text">Sell<span>Sense</span></div>
      <div class="logo-sub">E-commerce Intelligence</div>
    </div>

    <nav class="sidebar-nav">
      <div class="nav-section">Visão Geral</div>
      <a href="/dashboard" class="nav-item <?= active('/dashboard') ?>">
        <i class="fas fa-chart-line nav-icon"></i>
        Dashboard
      </a>

      <div class="nav-section">Produtos</div>
      <a href="/products/ranking" class="nav-item <?= active('/products/ranking') ?>">
        <i class="fas fa-trophy nav-icon"></i>
        Ranking
      </a>
      <a href="/products/abc" class="nav-item <?= active('/products/abc') ?>">
        <i class="fas fa-layer-group nav-icon"></i>
        Curva ABC
      </a>
      <a href="/products/slow" class="nav-item <?= active('/products/slow') ?>">
        <i class="fas fa-clock nav-icon"></i>
        Produtos Parados
      </a>

      <div class="nav-section">Financeiro</div>
      <a href="/profitability" class="nav-item <?= active('/profitability') ?>">
        <i class="fas fa-coins nav-icon"></i>
        Lucratividade
      </a>
      <a href="/stock" class="nav-item <?= active('/stock') ?>">
        <i class="fas fa-boxes nav-icon"></i>
        Projeção Estoque
      </a>

      <div class="nav-section">Gestão</div>
      <a href="/products" class="nav-item <?= (parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) === '/products') ? 'active' : '' ?>">
        <i class="fas fa-box nav-icon"></i>
        Produtos
      </a>

      <div class="nav-section">Integrações</div>
      <a href="/integrations/bling" class="nav-item <?= active('/integrations/bling') ?>">
        <i class="fas fa-plug nav-icon"></i>
        Bling ERP
        <?php
          // Badge de status da integração (mini ponto verde/cinza)
          try {
            $blingStatusCheck = Database::getInstance()->prepare(
              "SELECT status FROM bling_integrations WHERE tenant_id = :tid LIMIT 1"
            );
            $blingStatusCheck->execute([':tid' => AuthMiddleware::getTenantId()]);
            $bRow = $blingStatusCheck->fetch();
            if ($bRow && $bRow['status'] === 'active'): ?>
              <span class="nav-badge nav-badge-active" title="Conectado"></span>
            <?php elseif ($bRow && $bRow['status'] === 'error'): ?>
              <span class="nav-badge nav-badge-error" title="Erro"></span>
            <?php endif;
          } catch (Exception $e) { /* silenciar */ }
        ?>
      </a>
    </nav>

    <div class="sidebar-footer">
      <div class="sidebar-company">
        <div class="sidebar-avatar">
          <?= strtoupper(substr($company['name'] ?? 'E', 0, 1)) ?>
        </div>
        <div>
          <div class="sidebar-company-name"><?= htmlspecialchars($company['name'] ?? '') ?></div>
          <div class="sidebar-company-plan">
            <?= planBadge($company['plan'] ?? 'free') ?>
          </div>
        </div>
      </div>
      <a href="/logout" class="nav-item mt-8" style="margin: 8px 0 0; color: var(--gray-500);">
        <i class="fas fa-sign-out-alt nav-icon"></i>
        Sair
      </a>
    </div>
  </aside>

  <!-- MAIN -->
  <div class="main-content">
    <!-- TOP BAR -->
    <header class="topbar">
      <div class="topbar-title">
        <?= $pageTitle ?? APP_NAME ?>
      </div>
      <div class="topbar-actions">
        <?php if (($company['plan'] ?? 'free') === 'free'): ?>
        <a href="#" class="btn btn-sm btn-upgrade">
          <i class="fas fa-rocket"></i> Upgrade Pro
        </a>
        <?php endif; ?>
        <span class="text-sm text-muted">
          <?= htmlspecialchars($company['name'] ?? '') ?>
        </span>
      </div>
    </header>

    <!-- PAGE CONTENT -->
    <main class="page-content">
      <?php if ($flash = getFlash('success')): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($flash) ?></div>
      <?php endif; ?>
      <?php if ($flash = getFlash('error')): ?>
        <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($flash) ?></div>
      <?php endif; ?>

      <?= $pageContent ?>
    </main>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="/assets/js/app.js"></script>
</body>
</html>
