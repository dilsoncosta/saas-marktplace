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
    .admin-topbar { background:var(--gray-900);color:#fff;padding:0 24px;height:56px;display:flex;align-items:center;justify-content:space-between; }
    .admin-topbar .brand { font-size:14px;font-weight:700;letter-spacing:-0.3px; }
    .admin-topbar .brand span { color:#f59e0b; }
    .admin-nav { background:var(--gray-800);padding:8px 24px;display:flex;gap:4px; }
    .admin-nav a { color:var(--gray-300);text-decoration:none;font-size:12px;font-weight:500;padding:6px 12px;border-radius:6px;transition:all .2s; }
    .admin-nav a:hover, .admin-nav a.active { background:var(--gray-700);color:#fff; }
    .admin-body { padding:24px;min-height:calc(100vh - 120px); }
    .admin-badge { display:inline-flex;align-items:center;gap:4px;padding:3px 8px;border-radius:20px;font-size:11px;font-weight:600; }
    .admin-badge-active { background:#d1fae5;color:#065f46; }
    .admin-badge-trial { background:#dbeafe;color:#1e40af; }
    .admin-badge-expired { background:#fee2e2;color:#991b1b; }
    .admin-badge-suspended { background:#fef3c7;color:#92400e; }
    .admin-badge-cancelled { background:#f3f4f6;color:#6b7280; }
  </style>
</head>
<body style="background:var(--gray-50);font-family:'Inter',sans-serif;">

<div class="admin-topbar">
  <div class="brand">SellSense <span>Admin</span></div>
  <div style="display:flex;align-items:center;gap:16px;font-size:12px;">
    <span style="color:var(--gray-400);"><?= htmlspecialchars(($admin['name'] ?? '') . ' (' . ($admin['role'] ?? '') . ')') ?></span>
    <a href="/admin/logout" style="color:#f87171;text-decoration:none;"><i class="fas fa-sign-out-alt"></i> Sair</a>
  </div>
</div>

<nav class="admin-nav">
  <?php
    $ap = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    function adminActive(string $path) { global $ap; return str_starts_with($ap, $path) ? 'active' : ''; }
  ?>
  <a href="/admin/dashboard" class="<?= adminActive('/admin/dashboard') ?>"><i class="fas fa-users"></i> Clientes</a>
  <a href="/admin/admins"    class="<?= adminActive('/admin/admins') ?>"><i class="fas fa-user-shield"></i> Admins</a>
</nav>

<div class="admin-body">
  <?php if ($flash = getFlash('success')): ?>
    <div class="alert alert-success" style="margin-bottom:16px;"><i class="fas fa-check-circle"></i> <?= $flash ?></div>
  <?php endif; ?>
  <?php if ($flash = getFlash('error')): ?>
    <div class="alert alert-error" style="margin-bottom:16px;"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($flash) ?></div>
  <?php endif; ?>
  <?= $pageContent ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="/assets/js/app.js"></script>
</body>
</html>
