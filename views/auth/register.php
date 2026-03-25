<div class="auth-page">
  <div class="auth-card" style="max-width:460px;">
    <div class="auth-logo">
      <h1>SellSense</h1>
      <p>Crie sua conta e comece agora</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
    <?php endif; ?>

    <form method="POST" action="/register" id="registerForm" novalidate>
      <input type="hidden" name="csrf_token" value="<?= $csrf ?>">

      <!-- Nome da Empresa -->
      <div class="form-group">
        <label class="form-label">Nome da Empresa <span class="req">*</span></label>
        <input type="text" name="name" class="form-control"
               placeholder="Minha Loja LTDA" required maxlength="200"
               value="<?= htmlspecialchars($old['name'] ?? '') ?>">
      </div>

      <!-- CNPJ -->
      <div class="form-group">
        <label class="form-label">CNPJ <span class="req">*</span></label>
        <input type="text" name="cnpj" id="cnpj" class="form-control"
               placeholder="00.000.000/0001-00" required maxlength="18"
               value="<?= htmlspecialchars($old['cnpj'] ?? '') ?>"
               oninput="maskCnpj(this)">
        <span class="form-hint">14 dígitos — deve ser único</span>
      </div>

      <!-- Celular -->
      <div class="form-group">
        <label class="form-label">Celular / WhatsApp <span class="req">*</span></label>
        <input type="tel" name="phone" id="phone" class="form-control"
               placeholder="(11) 99999-0000" required maxlength="20"
               value="<?= htmlspecialchars($old['phone'] ?? '') ?>"
               oninput="maskPhone(this)">
      </div>

      <!-- Email -->
      <div class="form-group">
        <label class="form-label">Email <span class="req">*</span></label>
        <input type="email" name="email" class="form-control"
               placeholder="contato@minhaloja.com.br" required maxlength="200"
               value="<?= htmlspecialchars($old['email'] ?? '') ?>">
        <span class="form-hint">Deve ser único — usado para login</span>
      </div>

      <!-- Senha -->
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="form-group">
          <label class="form-label">Senha <span class="req">*</span></label>
          <div class="input-pw">
            <input type="password" name="password" id="pw1" class="form-control"
                   placeholder="Mín. 8 caracteres" required minlength="8">
            <button type="button" class="pw-eye" onclick="togglePw('pw1','eye1')"><i class="fas fa-eye" id="eye1"></i></button>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Confirmar <span class="req">*</span></label>
          <div class="input-pw">
            <input type="password" name="password_confirm" id="pw2" class="form-control"
                   placeholder="Repita a senha" required>
            <button type="button" class="pw-eye" onclick="togglePw('pw2','eye2')"><i class="fas fa-eye" id="eye2"></i></button>
          </div>
        </div>
      </div>

      <!-- Força da senha -->
      <div id="pw-strength" style="margin:-8px 0 12px;display:none;">
        <div style="height:4px;border-radius:4px;background:var(--gray-200);overflow:hidden;">
          <div id="pw-bar" style="height:100%;width:0;transition:width 0.3s,background 0.3s;border-radius:4px;"></div>
        </div>
        <span id="pw-label" style="font-size:11px;color:var(--gray-400);margin-top:2px;display:block;"></span>
      </div>

      <button type="submit" class="btn btn-primary w-full" style="justify-content:center;padding:12px;margin-top:4px;" id="btnRegister">
        <i class="fas fa-user-plus"></i> Criar Conta
      </button>
    </form>

    <div class="auth-footer">
      Já tem conta? <a href="/login">Fazer login</a>
    </div>
  </div>
</div>

<style>
.req { color:var(--danger);margin-left:2px; }
.form-hint { font-size:11px;color:var(--gray-400);margin-top:3px;display:block; }
.input-pw { position:relative; }
.input-pw .form-control { padding-right:38px; }
.pw-eye { position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--gray-400);padding:4px; }
.pw-eye:hover { color:var(--primary); }
</style>

<script>
function maskCnpj(el) {
  let v = el.value.replace(/\D/g,'').slice(0,14);
  if (v.length > 12) v = v.replace(/^(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})$/,'$1.$2.$3/$4-$5');
  else if (v.length > 8) v = v.replace(/^(\d{2})(\d{3})(\d{3})(\d{0,4})/,'$1.$2.$3/$4');
  else if (v.length > 5) v = v.replace(/^(\d{2})(\d{3})(\d{0,3})/,'$1.$2.$3');
  else if (v.length > 2) v = v.replace(/^(\d{2})(\d{0,3})/,'$1.$2');
  el.value = v;
}

function maskPhone(el) {
  let v = el.value.replace(/\D/g,'').slice(0,11);
  if (v.length > 10) v = v.replace(/^(\d{2})(\d{5})(\d{4})$/,'($1) $2-$3');
  else if (v.length > 6) v = v.replace(/^(\d{2})(\d{4,5})(\d{0,4})/,'($1) $2-$3');
  else if (v.length > 2) v = v.replace(/^(\d{2})(\d*)/,'($1) $2');
  el.value = v;
}

function togglePw(id, eyeId) {
  const input = document.getElementById(id);
  const eye   = document.getElementById(eyeId);
  input.type  = input.type === 'password' ? 'text' : 'password';
  eye.className = input.type === 'password' ? 'fas fa-eye' : 'fas fa-eye-slash';
}

// Força da senha
document.getElementById('pw1').addEventListener('input', function() {
  const v = this.value;
  const bar = document.getElementById('pw-bar');
  const lbl = document.getElementById('pw-label');
  const wrap = document.getElementById('pw-strength');
  if (!v) { wrap.style.display='none'; return; }
  wrap.style.display='block';

  let score = 0;
  if (v.length >= 8) score++;
  if (/[A-Z]/.test(v)) score++;
  if (/[0-9]/.test(v)) score++;
  if (/[^A-Za-z0-9]/.test(v)) score++;

  const levels = [
    {w:'25%', bg:'#ef4444', t:'Fraca'},
    {w:'50%', bg:'#f59e0b', t:'Razoável'},
    {w:'75%', bg:'#3b82f6', t:'Boa'},
    {w:'100%',bg:'#10b981', t:'Forte'},
  ];
  const l = levels[score - 1] || levels[0];
  bar.style.width      = l.w;
  bar.style.background = l.bg;
  lbl.textContent      = l.t;
  lbl.style.color      = l.bg;
});

// Validar formulário antes de submit
document.getElementById('registerForm').addEventListener('submit', function(e) {
  const pw1 = document.getElementById('pw1').value;
  const pw2 = document.getElementById('pw2').value;
  if (pw1 !== pw2) {
    e.preventDefault();
    alert('As senhas não conferem!');
    return;
  }
  const btn = document.getElementById('btnRegister');
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Criando conta...';
});
</script>
