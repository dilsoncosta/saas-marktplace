<?php $pageTitle = 'Administradores'; ?>

<div style="display:grid;grid-template-columns:1fr 380px;gap:20px;">

  <!-- Lista de admins -->
  <div style="background:#fff;border-radius:14px;border:1px solid var(--gray-200);box-shadow:0 1px 4px rgba(0,0,0,.05);overflow:hidden;">
    <div style="padding:16px 20px;border-bottom:1px solid var(--gray-100);">
      <h3 style="margin:0;font-size:14px;font-weight:700;color:var(--gray-800);"><i class="fas fa-user-shield" style="color:var(--primary);margin-right:8px;"></i>Administradores</h3>
    </div>
    <div style="overflow-x:auto;">
      <table style="width:100%;border-collapse:collapse;">
        <thead>
          <tr style="background:var(--gray-50);">
            <th style="padding:10px 16px;font-size:11px;font-weight:700;color:var(--gray-400);text-transform:uppercase;text-align:left;">Nome</th>
            <th style="padding:10px 16px;font-size:11px;font-weight:700;color:var(--gray-400);text-transform:uppercase;text-align:left;">Email</th>
            <th style="padding:10px 16px;font-size:11px;font-weight:700;color:var(--gray-400);text-transform:uppercase;text-align:center;">Função</th>
            <th style="padding:10px 16px;font-size:11px;font-weight:700;color:var(--gray-400);text-transform:uppercase;text-align:center;">Último Login</th>
            <th style="padding:10px 16px;font-size:11px;font-weight:700;color:var(--gray-400);text-transform:uppercase;text-align:center;">Status</th>
            <th style="padding:10px 16px;font-size:11px;font-weight:700;color:var(--gray-400);text-transform:uppercase;text-align:center;">Ações</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($admins as $a): ?>
          <?php $isMe = (int)($a['id']) === (int)($admin['id'] ?? 0); ?>
          <tr style="border-top:1px solid var(--gray-100);<?= $isMe ? 'background:#fffbeb;' : '' ?>">
            <td style="padding:14px 16px;">
              <div style="display:flex;align-items:center;gap:10px;">
                <div style="width:32px;height:32px;border-radius:8px;background:<?= $a['role']==='superadmin' ? '#fef3c7' : '#eff6ff' ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                  <span style="font-size:12px;font-weight:700;color:<?= $a['role']==='superadmin' ? '#92400e' : '#1d4ed8' ?>;"><?= strtoupper(substr($a['name'], 0, 1)) ?></span>
                </div>
                <div>
                  <div style="font-weight:600;font-size:13px;color:var(--gray-800);"><?= htmlspecialchars($a['name']) ?></div>
                  <?php if ($isMe): ?>
                    <div style="font-size:10px;color:#d97706;font-weight:600;">você</div>
                  <?php endif; ?>
                </div>
              </div>
            </td>
            <td style="padding:14px 16px;font-size:12px;color:var(--gray-600);"><?= htmlspecialchars($a['email']) ?></td>
            <td style="padding:14px 16px;text-align:center;">
              <span style="background:<?= $a['role']==='superadmin' ? '#fef3c7' : '#eff6ff' ?>;color:<?= $a['role']==='superadmin' ? '#92400e' : '#1d4ed8' ?>;padding:3px 8px;border-radius:20px;font-size:11px;font-weight:600;">
                <?= $a['role'] === 'superadmin' ? 'Super Admin' : 'Admin' ?>
              </span>
            </td>
            <td style="padding:14px 16px;font-size:12px;color:var(--gray-500);text-align:center;"><?= $a['last_login'] ? date('d/m/Y H:i', strtotime($a['last_login'])) : '—' ?></td>
            <td style="padding:14px 16px;text-align:center;">
              <span style="background:<?= $a['status']==='active' ? '#d1fae5' : '#fee2e2' ?>;color:<?= $a['status']==='active' ? '#065f46' : '#991b1b' ?>;padding:3px 8px;border-radius:20px;font-size:11px;font-weight:600;">
                <?= $a['status'] === 'active' ? 'Ativo' : 'Inativo' ?>
              </span>
            </td>
            <td style="padding:14px 16px;text-align:center;">
              <?php if (!$isMe): ?>
                <form method="POST" action="/admin/admins/delete" style="display:inline;" onsubmit="return confirm('Remover este administrador?')">
                  <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                  <input type="hidden" name="admin_id" value="<?= $a['id'] ?>">
                  <button type="submit" style="background:#fee2e2;color:#dc2626;border:none;padding:5px 10px;border-radius:7px;font-size:11px;font-weight:600;cursor:pointer;transition:background .15s;" onmouseover="this.style.background='#fecaca'" onmouseout="this.style.background='#fee2e2'">
                    <i class="fas fa-trash"></i>
                  </button>
                </form>
              <?php else: ?>
                <span style="font-size:11px;color:var(--gray-300);">—</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Criar novo admin -->
  <div style="background:#fff;border-radius:14px;border:1px solid var(--gray-200);box-shadow:0 1px 4px rgba(0,0,0,.05);overflow:hidden;">
    <div style="padding:16px 20px;border-bottom:1px solid var(--gray-100);">
      <h3 style="margin:0;font-size:14px;font-weight:700;color:var(--gray-800);"><i class="fas fa-user-plus" style="color:var(--primary);margin-right:8px;"></i>Novo Administrador</h3>
    </div>
    <div style="padding:20px;">
      <form method="POST" action="/admin/admins/create">
        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
        <div class="form-group">
          <label class="form-label">Nome completo</label>
          <input type="text" name="name" class="form-control" required placeholder="Nome completo">
        </div>
        <div class="form-group">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control" required placeholder="admin@sellsense.com.br">
        </div>
        <div class="form-group">
          <label class="form-label">Senha</label>
          <input type="password" name="password" class="form-control" required minlength="8" placeholder="Mín. 8 caracteres">
        </div>
        <div class="form-group">
          <label class="form-label">Função</label>
          <select name="role" class="form-control form-select">
            <option value="admin">Admin</option>
            <option value="superadmin">Super Admin</option>
          </select>
        </div>
        <button type="submit" class="btn btn-primary w-full" style="justify-content:center;">
          <i class="fas fa-user-plus"></i> Criar Administrador
        </button>
      </form>
    </div>
  </div>
</div>
