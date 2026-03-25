<?php $pageTitle = 'Minha Conta'; ?>

<div style="max-width:860px;">

  <!-- Cabeçalho -->
  <div style="display:flex;align-items:center;gap:16px;margin-bottom:28px;">
    <div style="width:64px;height:64px;border-radius:16px;background:var(--primary);display:flex;align-items:center;justify-content:center;flex-shrink:0;overflow:hidden;">
      <?php if (!empty($company['avatar_path']) && file_exists(__DIR__ . '/../../../public' . $company['avatar_path'])): ?>
        <img src="<?= htmlspecialchars($company['avatar_path']) ?>" style="width:100%;height:100%;object-fit:cover;">
      <?php else: ?>
        <span style="font-size:28px;font-weight:700;color:#fff;"><?= strtoupper(substr($company['name'] ?? 'E', 0, 1)) ?></span>
      <?php endif; ?>
    </div>
    <div>
      <h1 style="font-size:1.4rem;font-weight:700;color:var(--gray-800);margin:0 0 4px;"><?= htmlspecialchars($company['name'] ?? '') ?></h1>
      <div style="font-size:12px;color:var(--gray-500);"><?= htmlspecialchars($company['email'] ?? '') ?> &nbsp;|&nbsp; <?= htmlspecialchars($company['cnpj'] ?? '—') ?></div>
    </div>
  </div>

  <!-- Alertas flash inline -->
  <?php if (!empty($success)): ?>
    <div class="alert alert-success" style="margin-bottom:16px;" id="settingsAlert">
      <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
    </div>
  <?php endif; ?>
  <?php if (!empty($error)): ?>
    <div class="alert alert-error" style="margin-bottom:16px;" id="settingsAlert">
      <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
    </div>
  <?php endif; ?>

  <!-- Tabs -->
  <div style="display:flex;border-bottom:2px solid var(--gray-200);margin-bottom:24px;gap:0;">
    <button class="settings-tab active" data-tab="profile"><i class="fas fa-user"></i> Meu Perfil</button>
    <button class="settings-tab" data-tab="subscription"><i class="fas fa-calendar-check"></i> Assinatura</button>
    <button class="settings-tab" data-tab="password"><i class="fas fa-lock"></i> Senha</button>
    <button class="settings-tab" data-tab="bling"><i class="fas fa-plug"></i> Bling ERP</button>
  </div>

  <!-- TAB: Perfil -->
  <div class="settings-panel" id="panel-profile">
    <div class="card">
      <div class="card-header"><h3><i class="fas fa-user"></i> Dados da Empresa</h3></div>
      <div class="card-body">
        <form method="POST" action="/settings/profile" enctype="multipart/form-data" id="profileForm">
          <input type="hidden" name="csrf_token" value="<?= $csrf ?>">

          <!-- Avatar upload -->
          <div style="display:flex;align-items:center;gap:20px;margin-bottom:24px;padding-bottom:24px;border-bottom:1px solid var(--gray-100);">
            <div id="avatarPreview" style="width:80px;height:80px;border-radius:16px;background:var(--primary);display:flex;align-items:center;justify-content:center;overflow:hidden;flex-shrink:0;cursor:pointer;" onclick="document.getElementById('avatarInput').click();">
              <?php if (!empty($company['avatar_path']) && file_exists(__DIR__ . '/../../../public' . $company['avatar_path'])): ?>
                <img src="<?= htmlspecialchars($company['avatar_path']) ?>" style="width:100%;height:100%;object-fit:cover;" id="avatarImg">
              <?php else: ?>
                <span style="font-size:32px;font-weight:700;color:#fff;" id="avatarInitial"><?= strtoupper(substr($company['name'] ?? 'E', 0, 1)) ?></span>
              <?php endif; ?>
            </div>
            <div>
              <label class="btn btn-secondary btn-sm" style="cursor:pointer;display:inline-flex;align-items:center;gap:6px;">
                <i class="fas fa-camera"></i> Alterar foto
                <input type="file" name="avatar" id="avatarInput" accept="image/*" style="display:none;" onchange="previewAvatar(this)">
              </label>
              <div style="font-size:11px;color:var(--gray-400);margin-top:6px;">JPG, PNG ou WEBP · máx. 2MB</div>
            </div>
          </div>

          <!-- Campos -->
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
            <div class="form-group" style="grid-column:1/-1;">
              <label class="form-label">Nome da Empresa <span style="color:var(--danger);">*</span></label>
              <input type="text" name="name" class="form-control" required maxlength="200"
                     value="<?= htmlspecialchars($company['name'] ?? '') ?>">
            </div>

            <div class="form-group">
              <label class="form-label">CNPJ</label>
              <input type="text" name="cnpj" id="cnpjField" class="form-control" maxlength="18"
                     placeholder="00.000.000/0001-00"
                     value="<?= htmlspecialchars($company['cnpj'] ?? '') ?>"
                     oninput="maskCnpj(this)">
            </div>

            <div class="form-group">
              <label class="form-label">Celular / WhatsApp</label>
              <input type="tel" name="phone" class="form-control" maxlength="20"
                     placeholder="(11) 99999-0000"
                     value="<?= htmlspecialchars($company['phone'] ?? '') ?>"
                     oninput="maskPhone(this)">
            </div>

            <div class="form-group" style="grid-column:1/-1;">
              <label class="form-label">Email <span style="color:var(--danger);">*</span></label>
              <input type="email" name="email" class="form-control" required maxlength="200"
                     value="<?= htmlspecialchars($company['email'] ?? '') ?>">
            </div>
          </div>

          <div style="display:flex;justify-content:flex-end;margin-top:8px;">
            <button type="submit" class="btn btn-primary">
              <i class="fas fa-save"></i> Salvar Dados
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- TAB: Assinatura -->
  <div class="settings-panel" id="panel-subscription" style="display:none;">
    <div class="card">
      <div class="card-header"><h3><i class="fas fa-calendar-check"></i> Dados da Assinatura</h3></div>
      <div class="card-body">
        <?php
          $subStatus  = $company['subscription_status'] ?? 'active';
          $subType    = $company['subscription_type']   ?? 'trial';
          $subPeriod  = $company['subscription_period'] ?? 'monthly';
          $subStart   = $company['subscription_start']  ?? '';
          $subEnd     = $company['subscription_end']    ?? '';
          $stColors   = ['active'=>'#10b981','expired'=>'#ef4444','suspended'=>'#f59e0b','cancelled'=>'#6b7280'];
          $stLabels   = ['active'=>'Ativa','expired'=>'Expirada','suspended'=>'Suspensa','cancelled'=>'Cancelada'];
          $typeLabels = ['trial'=>'Trial','production'=>'Produção'];
          $perLabels  = ['monthly'=>'Mensal','biannual'=>'Semestral','annual'=>'Anual'];
          $stColor    = $stColors[$subStatus]  ?? '#6b7280';
          $stLabel    = $stLabels[$subStatus]  ?? $subStatus;
          $typeLabel  = $typeLabels[$subType]  ?? $subType;
          $perLabel   = $perLabels[$subPeriod] ?? $subPeriod;

          // Dias restantes
          $daysLeft = null;
          if ($subEnd) {
            $diff = (int)ceil((strtotime($subEnd) - time()) / 86400);
            $daysLeft = $diff;
          }
        ?>

        <!-- Grid de informações -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:24px;">

          <div style="background:var(--gray-50);border-radius:10px;padding:16px;border:1px solid var(--gray-200);">
            <div style="font-size:11px;font-weight:600;color:var(--gray-500);text-transform:uppercase;letter-spacing:.5px;margin-bottom:6px;">Situação</div>
            <div style="display:flex;align-items:center;gap:8px;">
              <span style="width:10px;height:10px;border-radius:50%;background:<?= $stColor ?>;display:inline-block;"></span>
              <span style="font-size:15px;font-weight:700;color:<?= $stColor ?>;"><?= $stLabel ?></span>
            </div>
          </div>

          <div style="background:var(--gray-50);border-radius:10px;padding:16px;border:1px solid var(--gray-200);">
            <div style="font-size:11px;font-weight:600;color:var(--gray-500);text-transform:uppercase;letter-spacing:.5px;margin-bottom:6px;">Tipo de Conta</div>
            <div style="font-size:15px;font-weight:700;color:var(--gray-800);"><?= $typeLabel ?></div>
            <div style="font-size:11px;color:var(--gray-400);margin-top:2px;"><?= $perLabel ?></div>
          </div>

          <div style="background:var(--gray-50);border-radius:10px;padding:16px;border:1px solid var(--gray-200);">
            <div style="font-size:11px;font-weight:600;color:var(--gray-500);text-transform:uppercase;letter-spacing:.5px;margin-bottom:6px;">Data de Início</div>
            <div style="font-size:15px;font-weight:700;color:var(--gray-800);">
              <?= $subStart ? date('d/m/Y', strtotime($subStart)) : '—' ?>
            </div>
          </div>

          <div style="background:var(--gray-50);border-radius:10px;padding:16px;border:1px solid var(--gray-200);">
            <div style="font-size:11px;font-weight:600;color:var(--gray-500);text-transform:uppercase;letter-spacing:.5px;margin-bottom:6px;">Data de Vencimento</div>
            <div style="font-size:15px;font-weight:700;color:<?= ($daysLeft !== null && $daysLeft <= 7 && $daysLeft >= 0) ? '#f59e0b' : (($daysLeft !== null && $daysLeft < 0) ? '#ef4444' : 'var(--gray-800)') ?>;">
              <?= $subEnd ? date('d/m/Y', strtotime($subEnd)) : '—' ?>
            </div>
            <?php if ($daysLeft !== null): ?>
              <div style="font-size:11px;margin-top:2px;color:<?= $daysLeft < 0 ? '#ef4444' : ($daysLeft <= 7 ? '#f59e0b' : 'var(--gray-400)') ?>;">
                <?php if ($daysLeft < 0): ?>
                  Vencida há <?= abs($daysLeft) ?> dia<?= abs($daysLeft) !== 1 ? 's' : '' ?>
                <?php elseif ($daysLeft === 0): ?>
                  Vence hoje!
                <?php else: ?>
                  <?= $daysLeft ?> dia<?= $daysLeft !== 1 ? 's' : '' ?> restante<?= $daysLeft !== 1 ? 's' : '' ?>
                <?php endif; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Alerta de expiração -->
        <?php if ($subStatus !== 'active'): ?>
          <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:10px;padding:16px;display:flex;align-items:flex-start;gap:12px;">
            <i class="fas fa-exclamation-triangle" style="color:#dc2626;margin-top:2px;"></i>
            <div>
              <div style="font-weight:600;color:#dc2626;margin-bottom:4px;">Assinatura <?= $stLabel ?></div>
              <div style="font-size:13px;color:#b91c1c;">Entre em contato com o suporte para renovar ou reativar sua conta.</div>
              <a href="mailto:suporte@sellsense.com.br" class="btn btn-sm" style="background:#dc2626;color:#fff;border:none;margin-top:10px;display:inline-flex;">
                <i class="fas fa-envelope"></i> Contatar Suporte
              </a>
            </div>
          </div>
        <?php elseif ($daysLeft !== null && $daysLeft <= 7 && $daysLeft >= 0): ?>
          <div style="background:#fffbeb;border:1px solid #fcd34d;border-radius:10px;padding:16px;display:flex;align-items:flex-start;gap:12px;">
            <i class="fas fa-clock" style="color:#d97706;margin-top:2px;"></i>
            <div>
              <div style="font-weight:600;color:#92400e;margin-bottom:4px;">Assinatura próxima do vencimento</div>
              <div style="font-size:13px;color:#78350f;">Sua assinatura vence em <?= $daysLeft ?> dia<?= $daysLeft !== 1 ? 's' : '' ?>. Renove para não perder o acesso.</div>
              <a href="mailto:suporte@sellsense.com.br" class="btn btn-sm" style="background:#d97706;color:#fff;border:none;margin-top:10px;display:inline-flex;">
                <i class="fas fa-envelope"></i> Renovar Assinatura
              </a>
            </div>
          </div>
        <?php else: ?>
          <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:16px;display:flex;align-items:center;gap:12px;">
            <i class="fas fa-check-circle" style="color:#16a34a;font-size:18px;"></i>
            <div style="font-size:13px;color:#15803d;font-weight:500;">Sua assinatura está ativa e em dia.</div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- TAB: Senha -->
  <div class="settings-panel" id="panel-password" style="display:none;">
    <div class="card">
      <div class="card-header"><h3><i class="fas fa-lock"></i> Alterar Senha</h3></div>
      <div class="card-body">
        <form method="POST" action="/settings/password" id="passwordForm">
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
            <button type="submit" class="btn btn-primary" onclick="return validatePasswords()">
              <i class="fas fa-key"></i> Alterar Senha
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- TAB: Bling ERP -->
  <div class="settings-panel" id="panel-bling" style="display:none;">
    <div class="card">
      <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;">
        <h3><i class="fas fa-plug"></i> Integração Bling ERP</h3>
        <?php if ($blingIntegration && $blingIntegration['status'] === 'active'): ?>
          <span class="badge" style="background:#10b981;color:#fff;font-size:11px;"><i class="fas fa-circle" style="font-size:8px;"></i> Conectado</span>
        <?php elseif ($blingIntegration && $blingIntegration['status'] === 'error'): ?>
          <span class="badge" style="background:#ef4444;color:#fff;font-size:11px;"><i class="fas fa-exclamation-triangle" style="font-size:9px;"></i> Erro</span>
        <?php else: ?>
          <span class="badge" style="background:#9ca3af;color:#fff;font-size:11px;"><i class="fas fa-unlink" style="font-size:9px;"></i> Desconectado</span>
        <?php endif; ?>
      </div>
      <div class="card-body">

        <?php if ($blingIntegration && $blingIntegration['status'] === 'active'): ?>
        <!-- Conectado -->
        <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:16px;margin-bottom:20px;">
          <div style="display:flex;justify-content:space-between;align-items:start;gap:12px;">
            <div>
              <div style="font-weight:600;color:#15803d;font-size:13px;margin-bottom:6px;"><i class="fas fa-check-circle"></i> Integração Ativa</div>
              <?php if ($blingIntegration['last_sync_products']): ?>
                <div style="font-size:12px;color:var(--gray-600);">Produtos sincronizados: <?= date('d/m/Y H:i', strtotime($blingIntegration['last_sync_products'])) ?> (<?= $blingIntegration['sync_products_total'] ?> produtos)</div>
              <?php endif; ?>
              <?php if ($blingIntegration['last_sync_orders']): ?>
                <div style="font-size:12px;color:var(--gray-600);">Pedidos sincronizados: <?= date('d/m/Y H:i', strtotime($blingIntegration['last_sync_orders'])) ?> (<?= $blingIntegration['sync_orders_total'] ?> pedidos)</div>
              <?php endif; ?>
            </div>
            <form method="POST" action="/settings/bling/disconnect" style="margin:0;">
              <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
              <button type="submit" class="btn btn-sm" style="background:#fef2f2;color:#dc2626;border:1px solid #fecaca;" onclick="return confirm('Desconectar do Bling?')">
                <i class="fas fa-unlink"></i> Desconectar
              </button>
            </form>
          </div>
        </div>

        <!-- Sincronização -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:20px;">
          <form method="POST" action="/settings/bling/sync-products" style="margin:0;">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <button type="submit" class="btn btn-secondary w-full" style="justify-content:center;">
              <i class="fas fa-boxes"></i> Sincronizar Produtos
            </button>
          </form>
          <form method="POST" action="/settings/bling/sync-orders" style="margin:0;">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <button type="submit" class="btn btn-secondary w-full" style="justify-content:center;">
              <i class="fas fa-shopping-cart"></i> Sincronizar Pedidos
            </button>
          </form>
        </div>

        <?php elseif ($blingIntegration && $blingIntegration['status'] === 'error'): ?>
        <!-- Erro -->
        <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:10px;padding:16px;margin-bottom:20px;">
          <div style="font-weight:600;color:#dc2626;margin-bottom:4px;"><i class="fas fa-exclamation-triangle"></i> Erro na integração</div>
          <div style="font-size:12px;color:#b91c1c;"><?= htmlspecialchars($blingIntegration['error_message'] ?? '') ?></div>
        </div>
        <?php endif; ?>

        <?php if (!$blingIntegration || $blingIntegration['status'] !== 'active'): ?>
        <!-- Formulário de credenciais -->
        <?php
          // Callback URL dinâmica
          $callbackUrl = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http')
                       . '://' . $_SERVER['HTTP_HOST'] . '/settings/bling/callback';
        ?>
        <form method="POST" action="/settings/bling/save" id="blingForm">
          <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
          <div class="form-group">
            <label class="form-label">Client ID <span style="color:var(--danger);">*</span></label>
            <input type="text" name="client_id" class="form-control" required
                   placeholder="Seu Client ID do Bling"
                   value="<?= htmlspecialchars($blingIntegration['client_id'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Client Secret <span style="color:var(--danger);">*</span></label>
            <input type="password" name="client_secret" class="form-control" required placeholder="Seu Client Secret">
          </div>
          <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;padding:12px;font-size:12px;color:#1d4ed8;margin-bottom:16px;">
            <strong><i class="fas fa-info-circle"></i> URL de Callback para o Bling:</strong><br>
            Configure esta URL no seu app Bling (<a href="https://developer.bling.com.br" target="_blank" style="color:#1d4ed8;">developer.bling.com.br</a>):
            <br>
            <div style="margin-top:6px;display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
              <code id="callbackUrl" style="background:#dbeafe;padding:4px 8px;border-radius:4px;font-size:11px;word-break:break-all;"><?= htmlspecialchars($callbackUrl) ?></code>
              <button type="button" onclick="copyCallback()" class="btn btn-sm" style="background:#dbeafe;color:#1d4ed8;border:1px solid #bfdbfe;padding:3px 10px;font-size:11px;">
                <i class="fas fa-copy"></i> Copiar
              </button>
            </div>
          </div>
          <div style="display:flex;gap:10px;">
            <button type="submit" class="btn btn-secondary">
              <i class="fas fa-save"></i> Salvar Credenciais
            </button>
            <?php if ($blingIntegration): ?>
            <a href="/settings/bling/connect" class="btn btn-primary">
              <i class="fas fa-plug"></i> Conectar ao Bling
            </a>
            <?php endif; ?>
          </div>
        </form>
        <?php else: ?>
        <!-- Se ativo, mostrar botão de reautorizar -->
        <?php
          $callbackUrl = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http')
                       . '://' . $_SERVER['HTTP_HOST'] . '/settings/bling/callback';
        ?>
        <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;padding:12px;font-size:12px;color:#1d4ed8;margin-bottom:16px;">
          <strong><i class="fas fa-info-circle"></i> URL de Callback:</strong><br>
          <code id="callbackUrl" style="background:#dbeafe;padding:4px 8px;border-radius:4px;font-size:11px;word-break:break-all;display:inline-block;margin-top:4px;"><?= htmlspecialchars($callbackUrl) ?></code>
          <button type="button" onclick="copyCallback()" class="btn btn-sm" style="background:#dbeafe;color:#1d4ed8;border:1px solid #bfdbfe;padding:3px 10px;font-size:11px;margin-top:4px;">
            <i class="fas fa-copy"></i> Copiar
          </button>
        </div>
        <form method="POST" action="/settings/bling/save" id="blingForm">
          <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
          <div class="form-group">
            <label class="form-label">Client ID</label>
            <input type="text" name="client_id" class="form-control"
                   value="<?= htmlspecialchars(str_repeat('•', 20)) ?>" readonly>
          </div>
          <div class="form-group">
            <label class="form-label">Client Secret</label>
            <input type="password" name="client_secret" class="form-control"
                   value="<?= htmlspecialchars(str_repeat('•', 30)) ?>" readonly>
          </div>
          <a href="/settings/bling/connect" class="btn btn-outline-primary btn-sm">
            <i class="fas fa-sync"></i> Reautorizar
          </a>
        </form>
        <?php endif; ?>
      </div>
    </div>
  </div>

</div>

<style>
.settings-tab {
  background:none;border:none;cursor:pointer;padding:10px 18px;font-size:13px;font-weight:500;
  color:var(--gray-500);border-bottom:2px solid transparent;margin-bottom:-2px;display:flex;align-items:center;gap:7px;
  transition:all .2s;
}
.settings-tab:hover { color:var(--primary); }
.settings-tab.active { color:var(--primary);border-bottom-color:var(--primary); }
</style>

<script>
// Tabs
document.querySelectorAll('.settings-tab').forEach(tab => {
  tab.addEventListener('click', () => {
    document.querySelectorAll('.settings-tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.settings-panel').forEach(p => p.style.display = 'none');
    tab.classList.add('active');
    document.getElementById('panel-' + tab.dataset.tab).style.display = 'block';
  });
});

// Verificar hash para abrir tab correta
const hashTab = location.hash.replace('#','');
if (hashTab && document.querySelector('[data-tab="' + hashTab + '"]')) {
  document.querySelector('[data-tab="' + hashTab + '"]').click();
}

// Auto-fechar alerta após 4 segundos
const alertEl = document.getElementById('settingsAlert');
if (alertEl) {
  setTimeout(() => {
    alertEl.style.transition = 'opacity .5s';
    alertEl.style.opacity = '0';
    setTimeout(() => alertEl.remove(), 500);
  }, 4000);
}

function previewAvatar(input) {
  if (!input.files || !input.files[0]) return;
  const reader = new FileReader();
  reader.onload = e => {
    const prev = document.getElementById('avatarPreview');
    prev.innerHTML = `<img src="${e.target.result}" style="width:100%;height:100%;object-fit:cover;">`;
  };
  reader.readAsDataURL(input.files[0]);
}

function validatePasswords() {
  const p1 = document.getElementById('newPwd').value;
  const p2 = document.getElementById('confirmPwd').value;
  if (p1 !== p2) { alert('As senhas não conferem!'); return false; }
  if (p1.length < 8) { alert('A senha deve ter no mínimo 8 caracteres.'); return false; }
  return true;
}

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

function copyCallback() {
  const url = document.getElementById('callbackUrl').textContent.trim();
  navigator.clipboard.writeText(url).then(() => {
    const btn = event.target.closest('button');
    const orig = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-check"></i> Copiado!';
    setTimeout(() => btn.innerHTML = orig, 2000);
  });
}
</script>
