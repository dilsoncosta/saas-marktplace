<div class="auth-page">
  <div class="auth-card">
    <div class="auth-logo">
      <h1>SellSense</h1>
      <p>Recuperar senha</p>
    </div>

    <?php if ($error = getFlash('error')): ?>
      <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success = getFlash('success')): ?>
      <div class="alert alert-success" style="font-size:0.82rem">
        <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="/forgot-password">
      <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
      <div class="form-group">
        <label class="form-label">Seu email cadastrado</label>
        <input type="email" name="email" class="form-control" placeholder="seu@email.com" required>
      </div>
      <button type="submit" class="btn btn-primary w-full" style="justify-content:center;padding:11px;">
        Enviar instruções
      </button>
    </form>

    <div class="auth-footer">
      <a href="/login">← Voltar ao login</a>
    </div>
  </div>
</div>
