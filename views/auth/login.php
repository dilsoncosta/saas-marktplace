<div class="auth-page">
  <div class="auth-card">
    <div class="auth-logo">
      <h1>SellSense</h1>
      <p>Inteligência para seu e-commerce</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
      <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $success ?></div>
    <?php endif; ?>

    <form method="POST" action="/login" id="loginForm">
      <input type="hidden" name="csrf_token" value="<?= $csrf ?>">

      <div class="form-group">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" placeholder="seu@email.com"
               required autocomplete="email">
      </div>

      <div class="form-group">
        <label class="form-label" style="display:flex;justify-content:space-between">
          <span>Senha</span>
          <a href="/forgot-password" style="color:var(--primary);font-weight:500;text-decoration:none;font-size:0.8rem;">
            Esqueci a senha
          </a>
        </label>
        <input type="password" name="password" class="form-control" placeholder="••••••••"
               required autocomplete="current-password">
      </div>

      <button type="submit" class="btn btn-primary w-full" style="justify-content:center;padding:11px;" id="loginBtn">
        <i class="fas fa-sign-in-alt"></i> Entrar
      </button>
    </form>

    <div class="auth-footer">
      Não tem conta? <a href="/register">Criar conta grátis</a>
    </div>
  </div>
</div>
