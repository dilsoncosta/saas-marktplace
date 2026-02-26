<div class="auth-page">
  <div class="auth-card">
    <div class="auth-logo">
      <h1>SellSense</h1>
      <p>Inteligência para seu e-commerce</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success = getFlash('success')): ?>
      <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <form method="POST" action="/login" id="loginForm">
      <input type="hidden" name="csrf_token" value="<?= $csrf ?>">

      <div class="form-group">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" placeholder="seu@email.com" required autocomplete="email">
      </div>

      <div class="form-group">
        <label class="form-label" style="display:flex;justify-content:space-between">
          <span>Senha</span>
          <a href="/forgot-password" style="color:var(--primary);font-weight:500;text-decoration:none;font-size:0.8rem;">Esqueci a senha</a>
        </label>
        <input type="password" name="password" class="form-control" placeholder="••••••••" required autocomplete="current-password">
      </div>

      <button type="submit" class="btn btn-primary w-full" style="justify-content:center;padding:11px;" id="loginBtn">
        Entrar
      </button>
    </form>

    <div class="auth-footer">
      Não tem conta? <a href="/register">Criar conta grátis</a>
    </div>

    <!-- Demo hint -->
    <div style="margin-top:20px;padding:14px;background:var(--primary-50);border-radius:8px;font-size:0.78rem;color:var(--primary-dark);border:1px solid var(--primary-100);">
      <strong>Demo:</strong> Use <strong>demo@sellsense.com.br</strong> / <strong>demo123456</strong> ou crie uma conta nova com dados de demonstração automáticos.
    </div>
  </div>
</div>
