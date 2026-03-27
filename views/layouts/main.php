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
  <!-- Chart.js carregado no head para garantir disponibilidade nos scripts inline das views -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>
<?php
  $currentPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
  $company     = $company ?? AuthMiddleware::getCompany();

  // ─── Verificar expiração pela data real (não só pelo campo status) ───
  $subStatus = $company['subscription_status'] ?? 'active';
  $subEnd    = $company['subscription_end']    ?? '';
  $subStart  = $company['subscription_start']  ?? '';

  // Expirado se: status já está como expirado/cancelado/suspenso
  // OU se a data fim já passou (mesmo que status ainda diga 'active')
  $isExpiredByStatus = in_array($subStatus, ['expired','cancelled','suspended']);
  $isExpiredByDate   = $subEnd && strtotime($subEnd) < strtotime(date('Y-m-d'));
  $isExpired         = $isExpiredByStatus || $isExpiredByDate;

  // Se expirou pela data mas status ainda 'active' → auto-expirar silenciosamente
  if ($isExpiredByDate && !$isExpiredByStatus) {
      try {
          $dbChk = Database::getInstance();
          $dbChk->prepare(
              "UPDATE companies SET subscription_status='expired', updated_at=CURRENT_TIMESTAMP WHERE id=:id"
          )->execute([':id' => $company['id']]);
          // Atualizar sessão
          $company['subscription_status'] = 'expired';
          AuthMiddleware::refreshCompany($company + ['subscription_status' => 'expired']);
      } catch (Exception $e) {}
      $subStatus = 'expired';
  }

  // Badge Bling na sidebar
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

  // Dias restantes
  $daysLeft = 9999;
  if ($subEnd) $daysLeft = (int)ceil((strtotime($subEnd) - time()) / 86400);
?>

<?php if ($isExpired): ?>
<!-- BANNER ASSINATURA EXPIRADA/VENCIDA -->
<div style="position:fixed;top:0;left:0;right:0;z-index:9999;background:linear-gradient(90deg,#dc2626,#b91c1c);color:#fff;text-align:center;padding:10px 20px;font-size:13px;font-weight:600;display:flex;align-items:center;justify-content:center;gap:12px;">
  <i class="fas fa-exclamation-triangle"></i>
  <span>
    <?php if ($isExpiredByDate && $subEnd): ?>
      Sua assinatura venceu em <?= date('d/m/Y', strtotime($subEnd)) ?> —
    <?php else: ?>
      Acesso <?= $subStatus === 'suspended' ? 'suspenso' : 'cancelado' ?> —
    <?php endif; ?>
    Entre em contato para renovar.
  </span>
  <a href="mailto:suporte@sellsense.com.br" style="color:#fef2f2;border:1px solid rgba(255,255,255,.4);padding:3px 10px;border-radius:12px;text-decoration:none;font-size:11px;">
    <i class="fas fa-envelope"></i> Suporte
  </a>
</div>
<div style="height:42px;"></div>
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
      <!-- Assinatura vencida: menu bloqueado -->
      <a href="/dashboard" class="nav-item <?= isActive('/dashboard', true) ?>">
        <i class="fas fa-chart-line nav-icon"></i> Dashboard
      </a>
      <a href="/settings" class="nav-item <?= isActive('/settings', true) ?>">
        <i class="fas fa-cog nav-icon"></i> Minha Conta
      </a>
      <div style="margin:12px 16px;padding:12px;background:rgba(239,68,68,.15);border-radius:8px;font-size:11px;color:#fca5a5;line-height:1.6;">
        <div style="font-weight:700;margin-bottom:4px;"><i class="fas fa-lock"></i> Acesso bloqueado</div>
        Assinatura vencida. Renove para desbloquear todos os módulos.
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
      <a href="/orders" class="nav-item <?= isActive('/orders') ?>">
        <i class="fas fa-shopping-cart nav-icon"></i> Pedidos
      </a>
      <a href="/customers" class="nav-item <?= isActive('/customers') ?>">
        <i class="fas fa-users nav-icon"></i> Clientes
      </a>
      <a href="/products" class="nav-item <?= isActive('/products', true) ?>">
        <i class="fas fa-box nav-icon"></i> Produtos
      </a>

      <div class="nav-section">Configurações</div>
      <a href="/settings" class="nav-item <?= isActive('/settings') ?>">
        <i class="fas fa-cog nav-icon"></i> Minha Conta
        <?php if ($blingActive): ?>
          <span class="nav-badge-active" title="Bling conectado" style="margin-left:auto;width:7px;height:7px;border-radius:50%;background:#10b981;display:inline-block;"></span>
        <?php elseif ($blingError): ?>
          <span style="margin-left:auto;width:7px;height:7px;border-radius:50%;background:#ef4444;display:inline-block;" title="Erro Bling"></span>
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
              $stColors = ['active'=>'#10b981','expired'=>'#ef4444','suspended'=>'#f59e0b','cancelled'=>'#6b7280'];
              $stLabels = ['active'=>'Ativo','expired'=>'Expirado','suspended'=>'Suspenso','cancelled'=>'Cancelado'];
              $tpLabel  = ($company['subscription_type'] ?? 'trial') === 'production' ? 'Produção' : 'Trial';
              $stColor  = $stColors[$subStatus] ?? '#6b7280';
              $stLabel  = $stLabels[$subStatus] ?? $subStatus;
            ?>
            <span style="font-size:10px;font-weight:600;color:<?= $stColor ?>;">● <?= $stLabel ?></span>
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

    <!-- TOPBAR — título da página + ações + avatar -->
    <header class="topbar">
      <!-- Lado esquerdo: título + subtítulo -->
      <div class="topbar-left" style="flex:1;min-width:0;">
        <div style="font-size:1.05rem;font-weight:700;color:var(--gray-900);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
          <?= htmlspecialchars($pageTitle ?? APP_NAME) ?>
        </div>
        <?php if (!empty($pageSubtitle)): ?>
          <div style="font-size:0.75rem;color:var(--gray-400);font-weight:400;margin-top:1px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
            <?= htmlspecialchars($pageSubtitle) ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- Centro/direita: botões de ação da página (opcional) -->
      <?php if (!empty($pageActions)): ?>
        <div class="topbar-page-actions" style="display:flex;align-items:center;gap:8px;flex-shrink:0;">
          <?= $pageActions ?>
        </div>
      <?php endif; ?>

      <div class="topbar-actions" style="display:flex;align-items:center;gap:12px;flex-shrink:0;">

        <!-- Alerta: assinatura próxima do vencimento -->
        <?php if ($daysLeft <= 7 && $daysLeft >= 0 && !$isExpired): ?>
          <span style="font-size:11px;background:#fef3c7;color:#92400e;padding:4px 10px;border-radius:20px;font-weight:600;white-space:nowrap;">
            <i class="fas fa-clock"></i> Expira em <?= $daysLeft ?> dia<?= $daysLeft !== 1 ? 's' : '' ?>
          </span>
        <?php endif; ?>

        <!-- Avatar do usuário (só foto) -->
        <a href="/settings" title="<?= htmlspecialchars($company['name'] ?? '') ?>"
           style="display:flex;align-items:center;text-decoration:none;flex-shrink:0;">
          <?php if (!empty($company['avatar_path']) && file_exists(__DIR__ . '/../../public' . $company['avatar_path'])): ?>
            <img src="<?= htmlspecialchars($company['avatar_path']) ?>"
                 style="width:34px;height:34px;border-radius:50%;object-fit:cover;border:2px solid var(--gray-200);" alt="Avatar">
          <?php else: ?>
            <div style="width:34px;height:34px;border-radius:50%;background:var(--primary);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:14px;border:2px solid var(--gray-200);flex-shrink:0;">
              <?= strtoupper(substr($company['name'] ?? 'U', 0, 1)) ?>
            </div>
          <?php endif; ?>
        </a>
      </div>
    </header>

    <!-- CONTEÚDO DA PÁGINA -->
    <main class="page-content">
      <!-- Flash messages -->
      <?php if ($flash = getFlash('success')): ?>
        <div class="alert alert-success" style="margin-bottom:16px;">
          <i class="fas fa-check-circle"></i> <?= $flash ?>
        </div>
      <?php endif; ?>
      <?php if ($flash = getFlash('error')): ?>
        <div class="alert alert-error" style="margin-bottom:16px;">
          <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($flash) ?>
        </div>
      <?php endif; ?>

      <?php if ($isExpired && !in_array($currentPath, ['/dashboard', '/settings', '/logout'])): ?>
        <!-- Bloqueio: assinatura vencida -->
        <div style="text-align:center;padding:80px 20px;max-width:480px;margin:0 auto;">
          <div style="width:72px;height:72px;border-radius:50%;background:#fee2e2;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;">
            <i class="fas fa-lock" style="font-size:28px;color:#dc2626;"></i>
          </div>
          <h2 style="color:var(--gray-800);margin-bottom:8px;font-size:1.4rem;">Acesso Bloqueado</h2>
          <p style="color:var(--gray-500);margin-bottom:6px;">
            <?php if ($isExpiredByDate && $subEnd): ?>
              Sua assinatura venceu em <strong><?= date('d/m/Y', strtotime($subEnd)) ?></strong>.
            <?php else: ?>
              Sua conta está <?= $subStatus === 'suspended' ? 'suspensa' : 'cancelada' ?>.
            <?php endif; ?>
          </p>
          <p style="color:var(--gray-400);font-size:13px;margin-bottom:28px;">Entre em contato com o suporte para renovar e voltar a usar todos os módulos.</p>
          <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;">
            <a href="mailto:suporte@sellsense.com.br" class="btn btn-primary">
              <i class="fas fa-envelope"></i> Falar com suporte
            </a>
            <a href="/settings" class="btn btn-secondary">
              <i class="fas fa-user"></i> Minha Conta
            </a>
          </div>
        </div>
      <?php else: ?>
        <?= $pageContent ?>
      <?php endif; ?>
    </main>
  </div>
</div>

<script src="/assets/js/app.js"></script>
</body>
</html>
