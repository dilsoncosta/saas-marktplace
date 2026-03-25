<?php
// View sem layout principal – inclui seu próprio HTML mínimo
// O render usa layout 'admin' mas como é login, precisamos de layout simples
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login — SellSense</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css" rel="stylesheet">
  <link href="/assets/css/app.css" rel="stylesheet">
</head>
<body style="background:#111827;display:flex;align-items:center;justify-content:center;min-height:100vh;font-family:'Inter',sans-serif;">
  <div style="background:#1f2937;border-radius:16px;padding:40px;width:100%;max-width:380px;box-shadow:0 25px 50px rgba(0,0,0,0.5);">
    <div style="text-align:center;margin-bottom:28px;">
      <div style="font-size:22px;font-weight:800;color:#fff;margin-bottom:4px;">
        SellSense <span style="color:#f59e0b;">Admin</span>
      </div>
      <p style="font-size:13px;color:#6b7280;">Acesso restrito à equipe</p>
    </div>

    <?php if ($error): ?>
      <div style="background:#7f1d1d;color:#fca5a5;padding:12px;border-radius:8px;font-size:13px;margin-bottom:16px;">
        <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="/admin/login">
      <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
      <div style="margin-bottom:16px;">
        <label style="display:block;color:#d1d5db;font-size:12px;font-weight:500;margin-bottom:6px;">Email</label>
        <input type="email" name="email" required style="width:100%;padding:10px 14px;background:#374151;border:1px solid #4b5563;border-radius:8px;color:#fff;font-size:14px;box-sizing:border-box;" placeholder="admin@sellsense.com.br">
      </div>
      <div style="margin-bottom:24px;">
        <label style="display:block;color:#d1d5db;font-size:12px;font-weight:500;margin-bottom:6px;">Senha</label>
        <input type="password" name="password" required style="width:100%;padding:10px 14px;background:#374151;border:1px solid #4b5563;border-radius:8px;color:#fff;font-size:14px;box-sizing:border-box;" placeholder="••••••••">
      </div>
      <button type="submit" style="width:100%;padding:12px;background:#2563eb;color:#fff;border:none;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;">
        <i class="fas fa-shield-alt"></i> Entrar no Painel
      </button>
    </form>

    <div style="text-align:center;margin-top:20px;">
      <a href="/login" style="color:#6b7280;font-size:12px;text-decoration:none;"><i class="fas fa-arrow-left"></i> Voltar ao app</a>
    </div>
  </div>
</body>
</html>
<?php exit; ?>
