<?php $pageTitle = 'Painel Administrativo'; ?>

<!-- Stats -->
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:24px;">
  <div class="card" style="padding:20px;">
    <div style="font-size:11px;font-weight:600;color:var(--gray-500);text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px;">Total Empresas</div>
    <div style="font-size:28px;font-weight:800;color:var(--gray-900);"><?= $stats['total'] ?></div>
  </div>
  <div class="card" style="padding:20px;background:#f0fdf4;">
    <div style="font-size:11px;font-weight:600;color:#15803d;text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px;">Ativas</div>
    <div style="font-size:28px;font-weight:800;color:#15803d;"><?= $stats['active'] ?></div>
  </div>
  <div class="card" style="padding:20px;background:#eff6ff;">
    <div style="font-size:11px;font-weight:600;color:#1d4ed8;text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px;">Em Trial</div>
    <div style="font-size:28px;font-weight:800;color:#1d4ed8;"><?= $stats['trial'] ?></div>
  </div>
  <div class="card" style="padding:20px;background:#fef2f2;">
    <div style="font-size:11px;font-weight:600;color:#dc2626;text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px;">Expiradas/Canceladas</div>
    <div style="font-size:28px;font-weight:800;color:#dc2626;"><?= $stats['expired'] ?></div>
  </div>
</div>

<!-- Tabela de empresas -->
<div class="card">
  <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;">
    <h3 style="margin:0;"><i class="fas fa-building"></i> Empresas Cadastradas</h3>
    <input type="text" id="searchInput" placeholder="Buscar empresa..." class="form-control" style="width:220px;padding:7px 12px;font-size:13px;" onkeyup="filterTable()">
  </div>
  <div style="overflow-x:auto;">
    <table class="table" id="companiesTable">
      <thead>
        <tr>
          <th>Empresa</th>
          <th>Email / Telefone</th>
          <th>Assinatura</th>
          <th>Tipo / Período</th>
          <th>Validade</th>
          <th>Produtos / Pedidos</th>
          <th>Bling</th>
          <th>Ações</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($companies as $c): ?>
        <?php
          $ss    = $c['subscription_status'] ?? 'active';
          $st    = $c['subscription_type']   ?? 'trial';
          $sp    = $c['subscription_period'] ?? 'monthly';
          $ssBadge = [
            'active'    => 'admin-badge-active',
            'trial'     => 'admin-badge-trial',
            'expired'   => 'admin-badge-expired',
            'suspended' => 'admin-badge-suspended',
            'cancelled' => 'admin-badge-cancelled',
          ][$ss] ?? 'admin-badge-cancelled';
          $ssLabels = ['active'=>'Ativo','expired'=>'Expirado','suspended'=>'Suspenso','cancelled'=>'Cancelado'];
          $stLabel  = $st === 'production' ? 'Produção' : 'Trial';
          $spLabel  = ['monthly'=>'Mensal','biannual'=>'Semestral','annual'=>'Anual'][$sp] ?? $sp;
          $blingBadge = match($c['bling_status'] ?? '') {
            'active' => '<span class="admin-badge" style="background:#d1fae5;color:#065f46;font-size:10px;"><i class="fas fa-circle" style="font-size:7px;"></i> On</span>',
            'error'  => '<span class="admin-badge" style="background:#fee2e2;color:#991b1b;font-size:10px;"><i class="fas fa-exclamation-triangle" style="font-size:7px;"></i> Erro</span>',
            default  => '<span style="color:var(--gray-300);font-size:11px;">—</span>',
          };
        ?>
        <tr>
          <td>
            <div style="font-weight:600;font-size:13px;"><?= htmlspecialchars($c['name']) ?></div>
            <div style="font-size:11px;color:var(--gray-400);"><?= htmlspecialchars($c['cnpj'] ?? '—') ?></div>
          </td>
          <td>
            <div style="font-size:12px;"><?= htmlspecialchars($c['email']) ?></div>
            <div style="font-size:11px;color:var(--gray-400);"><?= htmlspecialchars($c['phone'] ?? '—') ?></div>
          </td>
          <td><span class="admin-badge <?= $ssBadge ?>"><?= $ssLabels[$ss] ?? $ss ?></span></td>
          <td>
            <div style="font-size:12px;"><?= $stLabel ?></div>
            <div style="font-size:11px;color:var(--gray-400);"><?= $spLabel ?></div>
          </td>
          <td style="font-size:12px;">
            <?php if ($c['subscription_end']): ?>
              <?= date('d/m/Y', strtotime($c['subscription_end'])) ?>
            <?php else: ?>—<?php endif; ?>
          </td>
          <td style="font-size:12px;text-align:center;">
            <?= $c['products_count'] ?> / <?= $c['orders_count'] ?>
          </td>
          <td><?= $blingBadge ?></td>
          <td>
            <a href="/admin/companies?id=<?= $c['id'] ?>" class="btn btn-sm btn-secondary" style="padding:4px 10px;font-size:11px;">
              <i class="fas fa-edit"></i> Gerenciar
            </a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
function filterTable() {
  const q = document.getElementById('searchInput').value.toLowerCase();
  document.querySelectorAll('#companiesTable tbody tr').forEach(row => {
    row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
  });
}
</script>
