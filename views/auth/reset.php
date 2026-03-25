<div class="auth-page">
  <div class="auth-card">
    <div class="auth-logo">
      <h1>SellSense</h1>
      <p>Criar nova senha</p>
    </div>

    <?php if (!empty($error)): ?>
      <div class="alert alert-error" style="margin-bottom:16px;">
        <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="/reset-password" id="resetForm" onsubmit="return validateReset()">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
      <input type="hidden" name="token"      value="<?= htmlspecialchars($token) ?>">

      <div class="form-group">
        <label class="form-label">Nova senha</label>
        <input type="password" name="password" id="rPwd" class="form-control"
               placeholder="Mínimo 8 caracteres" minlength="8" required autocomplete="new-password">
        <!-- Barra de força -->
        <div style="margin-top:6px;">
          <div style="height:4px;background:var(--gray-200);border-radius:4px;overflow:hidden;">
            <div id="pwd-strength-bar" style="height:100%;width:0%;transition:width .3s,background .3s;border-radius:4px;background:#ef4444;"></div>
          </div>
          <span id="pwd-strength-label" style="font-size:11px;color:var(--gray-400);"></span>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Confirmar nova senha</label>
        <input type="password" name="password_confirm" id="rPwdC" class="form-control"
               placeholder="Repita a nova senha" minlength="8" required autocomplete="new-password">
        <span id="pwd-match-msg" style="font-size:12px;margin-top:4px;display:none;"></span>
      </div>

      <button type="submit" id="btn-submit" class="btn btn-primary w-full" style="justify-content:center;padding:11px;">
        <i class="fas fa-key"></i> Redefinir Senha
      </button>
    </form>

    <div class="auth-footer">
      <a href="/forgot-password">← Solicitar novo link</a>
      &nbsp;·&nbsp;
      <a href="/login">Fazer login</a>
    </div>
  </div>
</div>

<script>
const rPwd  = document.getElementById('rPwd');
const rPwdC = document.getElementById('rPwdC');
const bar   = document.getElementById('pwd-strength-bar');
const lbl   = document.getElementById('pwd-strength-label');
const msg   = document.getElementById('pwd-match-msg');

rPwd.addEventListener('input', function() {
  const val = this.value;
  let strength = 0;
  if (val.length >= 8)           strength++;
  if (/[A-Z]/.test(val))         strength++;
  if (/[0-9]/.test(val))         strength++;
  if (/[^A-Za-z0-9]/.test(val))  strength++;

  const levels = [
    { pct:'25%', color:'#ef4444', label:'Muito fraca' },
    { pct:'50%', color:'#f59e0b', label:'Fraca' },
    { pct:'75%', color:'#3b82f6', label:'Boa' },
    { pct:'100%',color:'#10b981', label:'Forte ✓' },
  ];
  const lvl = val.length ? (levels[Math.max(0, strength - 1)] || levels[0]) : null;
  bar.style.width      = lvl ? lvl.pct  : '0%';
  bar.style.background = lvl ? lvl.color : '#ef4444';
  lbl.textContent      = lvl ? lvl.label : '';
  lbl.style.color      = lvl ? lvl.color : '';
  checkMatch();
});

rPwdC.addEventListener('input', checkMatch);

function checkMatch() {
  const p1 = rPwd.value;
  const p2 = rPwdC.value;
  if (!p2) { msg.style.display = 'none'; return; }
  msg.style.display = 'block';
  if (p1 === p2) {
    msg.textContent = '✓ Senhas conferem';
    msg.style.color = '#10b981';
  } else {
    msg.textContent = '✗ Senhas não conferem';
    msg.style.color = '#ef4444';
  }
}

function validateReset() {
  const p1 = rPwd.value;
  const p2 = rPwdC.value;
  if (p1.length < 8) {
    alert('A senha deve ter no mínimo 8 caracteres.');
    rPwd.focus();
    return false;
  }
  if (p1 !== p2) {
    alert('As senhas não conferem. Verifique e tente novamente.');
    rPwdC.focus();
    return false;
  }
  // Desabilitar botão para evitar duplo clique
  document.getElementById('btn-submit').disabled = true;
  document.getElementById('btn-submit').innerHTML = '<i class="fas fa-spinner fa-spin"></i> Aguarde...';
  return true;
}
</script>
