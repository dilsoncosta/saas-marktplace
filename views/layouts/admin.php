<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle ?? 'Admin') ?> — SellSense Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css" rel="stylesheet">
  <link href="/assets/css/app.css" rel="stylesheet">
  <link rel="icon" href="/favicon.svg" type="image/svg+xml">
  <style>
    body { background:var(--gray-50);font-family:'Inter',sans-serif;margin:0; }
    .admin-topbar {
      background:linear-gradient(135deg,#0f172a 0%,#1e293b 100%);
      color:#fff;padding:0 24px;height:60px;display:flex;align-items:center;justify-content:space-between;
      box-shadow:0 2px 8px rgba(0,0,0,.2);position:sticky;top:0;z-index:100;
    }
    .admin-topbar .brand { font-size:15px;font-weight:800;letter-spacing:-.5px;display:flex;align-items:center;gap:8px; }
    .admin-topbar .brand span { color:#f59e0b; }
    .admin-topbar .brand-badge { background:#f59e0b;color:#0f172a;font-size:9px;font-weight:800;padding:2px 6px;border-radius:4px;letter-spacing:.5px; }
    .admin-nav {
      background:#1e293b;padding:0 24px;display:flex;align-items:center;gap:2px;
      border-bottom:1px solid rgba(255,255,255,.08);
    }
    .admin-nav a {
      color:rgba(255,255,255,.55);text-decoration:none;font-size:12px;font-weight:600;
      padding:12px 14px;border-bottom:2px solid transparent;transition:all .2s;display:flex;align-items:center;gap:6px;
    }
    .admin-nav a:hover { color:#fff;border-bottom-color:rgba(255,255,255,.3); }
    .admin-nav a.active { color:#fff;border-bottom-color:#f59e0b; }
    .admin-body { padding:28px;min-height:calc(100vh - 120px); }
    .admin-badge { display:inline-flex;align-items:center;gap:4px;padding:3px 8px;border-radius:20px;font-size:11px;font-weight:600; }
    .admin-badge-active    { background:#d1fae5;color:#065f46; }
    .admin-badge-trial     { background:#dbeafe;color:#1e40af; }
    .admin-badge-expired   { background:#fee2e2;color:#991b1b; }
    .admin-badge-suspended { background:#fef3c7;color:#92400e; }
    .admin-badge-cancelled { background:#f3f4f6;color:#6b7280; }
  </style>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>

<div class="admin-topbar">
  <div class="brand">
    <i class="fas fa-shield-alt" style="color:#f59e0b;font-size:18px;"></i>
    SellSense <span>Admin</span>
    <span class="admin-badge-badge brand-badge">PAINEL</span>
  </div>
  <div style="display:flex;align-items:center;gap:16px;">
    <!-- Info do admin logado -->
    <div style="display:flex;align-items:center;gap:10px;cursor:pointer;" onclick="toggleAdminMenu()" title="Seu perfil">
      <div style="width:32px;height:32px;border-radius:8px;background:rgba(245,158,11,.2);display:flex;align-items:center;justify-content:center;">
        <span style="font-size:12px;font-weight:700;color:#f59e0b;"><?= strtoupper(substr($admin['name'] ?? 'A', 0, 1)) ?></span>
      </div>
      <div style="line-height:1.3;">
        <div style="font-size:12px;font-weight:600;color:#fff;"><?= htmlspecialchars($admin['name'] ?? '') ?></div>
        <div style="font-size:10px;color:rgba(255,255,255,.4);text-transform:uppercase;letter-spacing:.5px;"><?= htmlspecialchars($admin['role'] ?? 'admin') ?></div>
      </div>
      <i class="fas fa-chevron-down" style="font-size:9px;color:rgba(255,255,255,.4);"></i>
    </div>
    <!-- Dropdown menu admin -->
    <div id="adminMenu" style="display:none;position:absolute;top:58px;right:24px;background:#1e293b;border:1px solid rgba(255,255,255,.1);border-radius:10px;min-width:180px;box-shadow:0 10px 30px rgba(0,0,0,.3);z-index:200;overflow:hidden;">
      <a href="/admin/profile" style="display:flex;align-items:center;gap:10px;padding:12px 16px;color:rgba(255,255,255,.8);text-decoration:none;font-size:13px;transition:background .15s;" onmouseover="this.style.background='rgba(255,255,255,.07)'" onmouseout="this.style.background=''">
        <i class="fas fa-user-edit" style="color:#f59e0b;width:14px;"></i> Meu Perfil
      </a>
      <div style="height:1px;background:rgba(255,255,255,.08);"></div>
      <a href="/admin/logout" style="display:flex;align-items:center;gap:10px;padding:12px 16px;color:#f87171;text-decoration:none;font-size:13px;transition:background .15s;" onmouseover="this.style.background='rgba(239,68,68,.1)'" onmouseout="this.style.background=''">
        <i class="fas fa-sign-out-alt" style="width:14px;"></i> Sair
      </a>
    </div>
  </div>
</div>

<nav class="admin-nav">
  <?php
    $ap = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (!function_exists('adminActive')) {
        function adminActive(string $path): string { global $ap; return str_starts_with($ap, $path) ? 'active' : ''; }
    }
  ?>
  <a href="/admin/dashboard" class="<?= adminActive('/admin/dashboard') ?>">
    <i class="fas fa-users"></i> Clientes
  </a>
  <a href="/admin/admins" class="<?= adminActive('/admin/admins') ?>">
    <i class="fas fa-user-shield"></i> Admins
  </a>
  <a href="/admin/profile" class="<?= adminActive('/admin/profile') ?>">
    <i class="fas fa-user-cog"></i> Meu Perfil
  </a>
</nav>

<div class="admin-body">
  <?php if ($flash = getFlash('success')): ?>
    <div class="alert alert-success" style="margin-bottom:20px;border-radius:10px;display:flex;align-items:center;gap:10px;" id="adminAlert">
      <i class="fas fa-check-circle" style="font-size:16px;"></i>
      <span><?= $flash ?></span>
    </div>
  <?php endif; ?>
  <?php if ($flash = getFlash('error')): ?>
    <div class="alert alert-error" style="margin-bottom:20px;border-radius:10px;display:flex;align-items:center;gap:10px;" id="adminAlert">
      <i class="fas fa-exclamation-circle" style="font-size:16px;"></i>
      <span><?= htmlspecialchars($flash) ?></span>
    </div>
  <?php endif; ?>
  <?= $pageContent ?>
</div>

<script src="/assets/js/app.js"></script>
<script>
// Toggle menu admin
function toggleAdminMenu() {
  const m = document.getElementById('adminMenu');
  m.style.display = m.style.display === 'none' ? 'block' : 'none';
}
document.addEventListener('click', function(e) {
  if (!e.target.closest('[onclick="toggleAdminMenu()"]') && !e.target.closest('#adminMenu')) {
    const m = document.getElementById('adminMenu');
    if (m) m.style.display = 'none';
  }
});
// Auto-fechar alerta
const aa = document.getElementById('adminAlert');
if (aa) {
  setTimeout(() => {
    aa.style.transition = 'opacity .5s';
    aa.style.opacity = '0';
    setTimeout(() => aa.remove(), 500);
  }, 4000);
}
</script>
</body>
</html>
