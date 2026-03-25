<?php
// Interpretar o código do flash e preparar o estado da tela
$state     = null;  // 'email_sent' | 'link_ready' | 'generic' | null
$sentEmail = '';
$resetLink = '';

if (!empty($success)) {
    if (str_starts_with($success, 'email_sent:')) {
        $state     = 'email_sent';
        $sentEmail = substr($success, strlen('email_sent:'));
    } elseif ($success === 'link_ready') {
        $state     = 'link_ready';
        $resetLink = $_SESSION['reset_link'] ?? '';
        // Consumir o link da sessão após ler
        unset($_SESSION['reset_link']);
    } else {
        $state = 'generic';
    }
}
?>
<div class="auth-page">
  <div class="auth-card">
    <div class="auth-logo">
      <h1>SellSense</h1>
      <p>Recuperar senha</p>
    </div>

    <?php if (!empty($error)): ?>
      <div class="alert alert-error" style="margin-bottom:16px;">
        <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>

    <?php if ($state === 'email_sent'): ?>
      <!-- ✅ Email enviado com sucesso -->
      <div style="text-align:center;padding:8px 0 20px;">
        <div style="width:64px;height:64px;background:linear-gradient(135deg,#10b981,#059669);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
          <i class="fas fa-envelope-open-text" style="font-size:1.6rem;color:#fff;"></i>
        </div>
        <h3 style="font-size:1rem;font-weight:700;color:var(--gray-900);margin-bottom:8px;">Email enviado!</h3>
        <p style="font-size:0.85rem;color:var(--gray-500);line-height:1.5;margin-bottom:20px;">
          Enviamos as instruções para<br>
          <strong style="color:var(--gray-800);"><?= htmlspecialchars($sentEmail) ?></strong><br>
          Verifique sua caixa de entrada e spam.
        </p>
        <a href="/forgot-password"
           class="btn btn-outline w-full"
           style="justify-content:center;padding:11px;display:flex;gap:8px;">
          <i class="fas fa-redo"></i> Reenviar para outro email
        </a>
      </div>

    <?php elseif ($state === 'link_ready' && !empty($resetLink)): ?>
      <!-- 🔗 Link gerado — exibir botão -->
      <div style="text-align:center;padding:8px 0 20px;">
        <div style="width:64px;height:64px;background:linear-gradient(135deg,#2563eb,#1d4ed8);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
          <i class="fas fa-key" style="font-size:1.6rem;color:#fff;"></i>
        </div>
        <h3 style="font-size:1rem;font-weight:700;color:var(--gray-900);margin-bottom:8px;">Link de redefinição pronto!</h3>
        <p style="font-size:0.82rem;color:var(--gray-500);line-height:1.5;margin-bottom:20px;">
          Clique no botão abaixo para criar sua nova senha.<br>
          <span style="color:var(--warning);font-weight:600;">⏱ Válido por 1 hora.</span>
        </p>

        <!-- Botão principal -->
        <a href="<?= htmlspecialchars($resetLink) ?>"
           class="btn btn-primary w-full"
           style="justify-content:center;padding:13px;display:flex;gap:8px;font-size:0.95rem;margin-bottom:12px;">
          <i class="fas fa-lock-open"></i> Redefinir minha senha
        </a>

        <!-- Botão copiar link -->
        <button type="button" onclick="copyLink()"
           id="btn-copy"
           class="btn btn-outline w-full"
           style="justify-content:center;padding:10px;display:flex;gap:8px;font-size:0.82rem;">
          <i class="fas fa-copy"></i> Copiar link
        </button>

        <input type="hidden" id="reset-link-value" value="<?= htmlspecialchars($resetLink) ?>">
      </div>

    <?php elseif ($state === 'generic'): ?>
      <!-- ℹ️ Mensagem genérica de segurança -->
      <div style="text-align:center;padding:8px 0 20px;">
        <div style="width:64px;height:64px;background:linear-gradient(135deg,#10b981,#059669);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
          <i class="fas fa-check" style="font-size:1.6rem;color:#fff;"></i>
        </div>
        <h3 style="font-size:1rem;font-weight:700;color:var(--gray-900);margin-bottom:8px;">Solicitação enviada!</h3>
        <p style="font-size:0.85rem;color:var(--gray-500);line-height:1.5;margin-bottom:20px;">
          Se o email estiver cadastrado, você receberá<br>as instruções de redefinição em breve.
        </p>
        <a href="/forgot-password"
           class="btn btn-outline w-full"
           style="justify-content:center;padding:11px;display:flex;gap:8px;">
          <i class="fas fa-redo"></i> Tentar com outro email
        </a>
      </div>

    <?php else: ?>
      <!-- 📝 Formulário inicial -->
      <form method="POST" action="/forgot-password" id="forgotForm">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
        <div class="form-group">
          <label class="form-label">Seu email cadastrado</label>
          <input type="email" name="email" id="email-input" class="form-control"
                 placeholder="seu@email.com" required autocomplete="email">
        </div>
        <button type="submit" id="btn-forgot" class="btn btn-primary w-full"
                style="justify-content:center;padding:11px;">
          <i class="fas fa-paper-plane"></i> Enviar link de redefinição
        </button>
      </form>
    <?php endif; ?>

    <div class="auth-footer" style="margin-top:16px;">
      <a href="/login">← Voltar ao login</a>
    </div>
  </div>
</div>

<script>
// Submit com loading
const form = document.getElementById('forgotForm');
if (form) {
  form.addEventListener('submit', function() {
    const btn = document.getElementById('btn-forgot');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Aguarde...';
  });
}

// Copiar link
function copyLink() {
  const link = document.getElementById('reset-link-value')?.value;
  if (!link) return;
  navigator.clipboard.writeText(link).then(() => {
    const btn = document.getElementById('btn-copy');
    btn.innerHTML = '<i class="fas fa-check"></i> Link copiado!';
    btn.style.color      = 'var(--success)';
    btn.style.borderColor = 'var(--success)';
    setTimeout(() => {
      btn.innerHTML = '<i class="fas fa-copy"></i> Copiar link';
      btn.style.color      = '';
      btn.style.borderColor = '';
    }, 2500);
  }).catch(() => {
    // Fallback para navegadores antigos
    const el = document.createElement('textarea');
    el.value = link;
    document.body.appendChild(el);
    el.select();
    document.execCommand('copy');
    document.body.removeChild(el);
    const btn = document.getElementById('btn-copy');
    btn.innerHTML = '<i class="fas fa-check"></i> Copiado!';
    setTimeout(() => { btn.innerHTML = '<i class="fas fa-copy"></i> Copiar link'; }, 2500);
  });
}
</script>
