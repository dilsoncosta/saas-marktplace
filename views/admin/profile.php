<?php $pageTitle = 'Meu Perfil'; ?>

<div style="max-width:700px;">

  <!-- Cabeçalho -->
  <div style="display:flex;align-items:center;gap:16px;margin-bottom:28px;">
    <div style="width:60px;height:60px;border-radius:14px;background:linear-gradient(135deg,#f59e0b,#d97706);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
      <span style="font-size:24px;font-weight:800;color:#fff;"><?= strtoupper(substr($adminFull['name'] ?? 'A', 0, 1)) ?></span>
    </div>
    <div>
      <h1 style="font-size:1.3rem;font-weight:700;color:var(--gray-800);margin:0 0 4px;"><?= htmlspecialchars($adminFull['name'] ?? '') ?></h1>
      <div style="font-size:12px;color:var(--gray-500);"><?= htmlspecialchars($adminFull['email'] ?? '') ?> &nbsp;·&nbsp;
        <span style="background:<?= ($adminFull['role'] ?? '') === 'superadmin' ? '#fef3c7' : '#eff6ff' ?>;color:<?= ($adminFull['role'] ?? '') === 'superadmin' ? '#92400e' : '#1d4ed8' ?>;padding:2px 7px;border-radius:20px;font-size:11px;font-weight:600;"><?= htmlspecialchars($adminFull['role'] ?? 'admin') ?></span>
      </div>
    </div>
  </div>

  <!-- Alertas -->
  <?php if (!empty($success)): ?>
    <div class="alert alert-success" style="margin-bottom:16px;border-radius:10px;" id="profileAlert">
      <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
    </div>
  <?php endif; ?>
  <?php if (!empty($error)): ?>
    <div class="alert alert-error" style="margin-bottom:16px;border-radius:10px;" id="profileAlert">
      <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
    </div>
  <?php endif; ?>

  <!-- Tabs -->
  <div style="display:flex;border-bottom:2px solid var(--gray-200);margin-bottom:24px;gap:0;">
    <button class="settings-tab active" data-tab="info" style="background:none;border:none;cursor:pointer;padding:10px 18px;font-size:13px;font-weight:500;color:var(--primary);border-bottom:2px solid var(--primary);margin-bottom:-2px;display:flex;align-items:center;gap:7px;" onclick="switchTab('info')">
      <i class="fas fa-user"></i> Dados Pessoais
    </button>
    <button class="settings-tab" data-tab="password" style="background:none;border:none;cursor:pointer;padding:10px 18px;font-size:13px;font-weight:500;color:var(--gray-500);border-bottom:2px solid transparent;margin-bottom:-2px;display:flex;align-items:center;gap:7px;" onclick="switchTab('password')">
      <i class="fas fa-lock"></i> Alterar Senha
    </button>
  </div>

  <!-- Dados Pessoais -->
  <div id="tab-info">
    <div style="background:#fff;border-radius:14px;border:1px solid var(--gray-200);box-shadow:0 1px 4px rgba(0,0,0,.05);overflow:hidden;">
      <div style="padding:16px 20px;border-bottom:1px solid var(--gray-100);">
        <h3 style="margin:0;font-size:14px;font-weight:700;color:var(--gray-800);"><i class="fas fa-user" style="color:var(--primary);margin-right:8px;"></i>Informações do Administrador</h3>
      </div>
      <div style="padding:20px;">
        <form method="POST" action="/admin/profile/update">
          <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
            <div class="form-group">
              <label class="form-label">Nome completo <span style="color:var(--danger);">*</span></label>
              <input type="text" name="name" class="form-control" required
                     value="<?= htmlspecialchars($adminFull['name'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label class="form-label">Email <span style="color:var(--danger);">*</span></label>
              <input type="email" name="email" class="form-control" required
                     value="<?= htmlspecialchars($adminFull['email'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label class="form-label">Função</label>
              <input type="text" class="form-control" value="<?= htmlspecialchars($adminFull['role'] ?? 'admin') ?>" readonly style="background:var(--gray-50);color:var(--gray-500);cursor:default;">
            </div>
            <div class="form-group">
              <label class="form-label">Último login</label>
              <input type="text" class="form-control" value="<?= $adminFull['last_login'] ? date('d/m/Y H:i', strtotime($adminFull['last_login'])) : '—' ?>" readonly style="background:var(--gray-50);color:var(--gray-500);cursor:default;">
            </div>
          </div>
          <div style="display:flex;justify-content:flex-end;margin-top:8px;">
            <button type="submit" class="btn btn-primary">
              <i class="fas fa-save"></i> Salvar Alterações
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Alterar Senha -->
  <div id="tab-password" style="display:none;">
    <div style="background:#fff;border-radius:14px;border:1px solid var(--gray-200);box-shadow:0 1px 4px rgba(0,0,0,.05);overflow:hidden;">
      <div style="padding:16px 20px;border-bottom:1px solid var(--gray-100);">
        <h3 style="margin:0;font-size:14px;font-weight:700;color:var(--gray-800);"><i class="fas fa-lock" style="color:var(--primary);margin-right:8px;"></i>Alterar Senha</h3>
      </div>
      <div style="padding:20px;">
        <form method="POST" action="/admin/profile/password">
          <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
          <div class="form-group">
            <label class="form-label">Senha Atual</label>
            <input type="password" name="current_password" class="form-control" required placeholder="••••••••">
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
            <div class="form-group">
              <label class="form-label">Nova Senha</label>
              <input type="password" name="new_password" id="newPwd" class="form-control" required minlength="8" placeholder="Mín. 8 caracteres">
            </div>
            <div class="form-group">
              <label class="form-label">Confirmar Nova Senha</label>
              <input type="password" name="confirm_password" id="confirmPwd" class="form-control" required placeholder="Repita a nova senha">
            </div>
          </div>
          <div style="display:flex;justify-content:flex-end;margin-top:8px;">
            <button type="submit" class="btn btn-primary" onclick="return validatePwd()">
              <i class="fas fa-key"></i> Alterar Senha
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

</div>

<script>
function switchTab(tab) {
  document.getElementById('tab-info').style.display = tab === 'info' ? 'block' : 'none';
  document.getElementById('tab-password').style.display = tab === 'password' ? 'block' : 'none';
  document.querySelectorAll('[data-tab]').forEach(btn => {
    const active = btn.dataset.tab === tab;
    btn.style.color = active ? 'var(--primary)' : 'var(--gray-500)';
    btn.style.borderBottomColor = active ? 'var(--primary)' : 'transparent';
  });
}
function validatePwd() {
  const p1 = document.getElementById('newPwd').value;
  const p2 = document.getElementById('confirmPwd').value;
  if (p1 !== p2) { alert('As senhas não conferem!'); return false; }
  if (p1.length < 8) { alert('A senha deve ter no mínimo 8 caracteres.'); return false; }
  return true;
}
// Auto-fechar alerta
const pa = document.getElementById('profileAlert');
if (pa) {
  setTimeout(() => { pa.style.transition='opacity .5s'; pa.style.opacity='0'; setTimeout(()=>pa.remove(),500); }, 4000);
}
</script>
