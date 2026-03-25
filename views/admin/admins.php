<?php $pageTitle = 'Administradores'; ?>

<div style="display:grid;grid-template-columns:1fr 380px;gap:20px;">

  <!-- Lista de admins -->
  <div class="card">
    <div class="card-header"><h3 style="margin:0;"><i class="fas fa-user-shield"></i> Administradores</h3></div>
    <table class="table">
      <thead>
        <tr><th>Nome</th><th>Email</th><th>Papel</th><th>Último Login</th><th>Status</th></tr>
      </thead>
      <tbody>
        <?php foreach ($admins as $a): ?>
        <tr>
          <td style="font-weight:600;"><?= htmlspecialchars($a['name']) ?></td>
          <td style="font-size:12px;"><?= htmlspecialchars($a['email']) ?></td>
          <td>
            <span style="background:<?= $a['role']==='superadmin' ? '#fef3c7' : '#eff6ff' ?>;color:<?= $a['role']==='superadmin' ? '#92400e' : '#1d4ed8' ?>;padding:3px 8px;border-radius:20px;font-size:11px;font-weight:600;">
              <?= $a['role'] ?>
            </span>
          </td>
          <td style="font-size:12px;"><?= $a['last_login'] ? date('d/m/Y H:i', strtotime($a['last_login'])) : '—' ?></td>
          <td>
            <span style="background:<?= $a['status']==='active' ? '#d1fae5' : '#fee2e2' ?>;color:<?= $a['status']==='active' ? '#065f46' : '#991b1b' ?>;padding:3px 8px;border-radius:20px;font-size:11px;font-weight:600;">
              <?= $a['status'] === 'active' ? 'Ativo' : 'Inativo' ?>
            </span>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Criar novo admin -->
  <div class="card">
    <div class="card-header"><h3 style="margin:0;"><i class="fas fa-plus"></i> Novo Administrador</h3></div>
    <div class="card-body">
      <form method="POST" action="/admin/admins/create">
        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
        <div class="form-group">
          <label class="form-label">Nome</label>
          <input type="text" name="name" class="form-control" required placeholder="Nome completo">
        </div>
        <div class="form-group">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control" required placeholder="email@sellsense.com.br">
        </div>
        <div class="form-group">
          <label class="form-label">Senha</label>
          <input type="password" name="password" class="form-control" required minlength="8" placeholder="Mín. 8 caracteres">
        </div>
        <div class="form-group">
          <label class="form-label">Papel</label>
          <select name="role" class="form-control form-select">
            <option value="admin">Admin</option>
            <option value="superadmin">Super Admin</option>
          </select>
        </div>
        <button type="submit" class="btn btn-primary w-full" style="justify-content:center;">
          <i class="fas fa-user-plus"></i> Criar Admin
        </button>
      </form>
    </div>
  </div>
</div>
