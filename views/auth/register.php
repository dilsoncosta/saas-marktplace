<div class="auth-page">
  <div class="auth-card">
    <div class="auth-logo">
      <h1>SellSense</h1>
      <p>Crie sua conta grátis — sem cartão de crédito</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="/register">
      <input type="hidden" name="csrf_token" value="<?= $csrf ?>">

      <div class="form-group">
        <label class="form-label">Nome da empresa *</label>
        <input type="text" name="name" class="form-control" placeholder="Minha Loja LTDA" required>
      </div>

      <div class="form-group">
        <label class="form-label">CNPJ <span style="color:var(--gray-400)">(opcional)</span></label>
        <input type="text" name="cnpj" class="form-control" placeholder="00.000.000/0001-00" id="cnpj">
      </div>

      <div class="form-group">
        <label class="form-label">Email *</label>
        <input type="email" name="email" class="form-control" placeholder="contato@minhaloja.com.br" required>
      </div>

      <div class="grid-2" style="gap:12px;">
        <div class="form-group">
          <label class="form-label">Senha *</label>
          <input type="password" name="password" class="form-control" placeholder="Mín. 8 caracteres" required minlength="8">
        </div>
        <div class="form-group">
          <label class="form-label">Confirmar *</label>
          <input type="password" name="password_confirm" class="form-control" placeholder="Repita a senha" required>
        </div>
      </div>

      <div style="background:var(--gray-50);border-radius:8px;padding:12px;font-size:0.78rem;color:var(--gray-500);margin-bottom:16px;">
        ✅ Plano <strong>Free</strong> inclui: 50 produtos, 200 pedidos/mês, dashboard completo.<br>
        Dados de demonstração serão gerados automaticamente.
      </div>

      <button type="submit" class="btn btn-primary w-full" style="justify-content:center;padding:11px;">
        Criar conta grátis
      </button>
    </form>

    <div class="auth-footer">
      Já tem conta? <a href="/login">Fazer login</a>
    </div>
  </div>
</div>
