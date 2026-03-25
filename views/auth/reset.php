<div class="auth-page">
  <div class="auth-card">
    <div class="auth-logo">
      <h1>SellSense</h1>
      <p>Criar nova senha</p>
    </div>

    <?php if ($error ?? null): ?>
      <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="/reset-password" id="resetForm" onsubmit="return validateReset()">
      <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
      <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

      <div class="form-group">
        <label class="form-label">Nova senha</label>
        <input type="password" name="password" id="rPwd" class="form-control"
               placeholder="Mínimo 8 caracteres" minlength="8" required>
      </div>

      <div class="form-group">
        <label class="form-label">Confirmar nova senha</label>
        <input type="password" name="password_confirm" id="rPwdC" class="form-control"
               placeholder="Repita a nova senha" minlength="8" required>
        <span id="pwd-match-msg" style="font-size:12px;margin-top:4px;display:none;"></span>
      </div>

      <!-- Indicador de força da senha -->
      <div style="margin-bottom:16px;">
        <div style="height:4px;background:var(--gray-200);border-radius:4px;overflow:hidden;margin-bottom:4px;">
          <div id="pwd-strength-bar" style="height:100%;width:0%;transition:width .3s,background .3s;border-radius:4px;background:#ef4444;"></div>
        </div>
        <span id="pwd-strength-label" style="font-size:11px;color:var(--gray-400);"></span>
      </div>

      <button type="submit" class="btn btn-primary w-full" style="justify-content:center;padding:11px;">
        <i class="fas fa-key"></i> Redefinir Senha
      </button>
    </form>

    <div class="auth-footer">
      <a href="/login">← Voltar ao login</a>
    </div>
  </div>
</div>

<script>
// Indicador de força da senha
document.getElementById('rPwd').addEventListener('input', function() {
  const val = this.value;
  const bar = document.getElementById('pwd-strength-bar');
  const lbl = document.getElementById('pwd-strength-label');
  let strength = 0;
  if (val.length >= 8)            strength++;
  if (/[A-Z]/.test(val))          strength++;
  if (/[0-9]/.test(val))          strength++;
  if (/[^A-Za-z0-9]/.test(val))   strength++;

  const levels = [
    { pct:'25%', color:'#ef4444', label:'Muito fraca' },
    { pct:'50%', color:'#f59e0b', label:'Fraca' },
    { pct:'75%', color:'#3b82f6', label:'Boa' },
    { pct:'100%',color:'#10b981', label:'Forte' },
  ];
  const lvl = levels[Math.max(0, strength - 1)] || levels[0];
  bar.style.width   = val.length ? lvl.pct : '0%';
  bar.style.background = lvl.color;
  lbl.textContent   = val.length ? lvl.label : '';
  lbl.style.color   = lvl.color;
  checkMatch();
});

document.getElementById('rPwdC').addEventListener('input', checkMatch);

function checkMatch() {
  const p1  = document.getElementById('rPwd').value;
  const p2  = document.getElementById('rPwdC').value;
  const msg = document.getElementById('pwd-match-msg');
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
  const p1 = document.getElementById('rPwd').value;
  const p2 = document.getElementById('rPwdC').value;
  if (p1.length < 8) {
    alert('A senha deve ter no mínimo 8 caracteres.');
    return false;
  }
  if (p1 !== p2) {
    alert('As senhas não conferem.');
    return false;
  }
  return true;
}
</script>
