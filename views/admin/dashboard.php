<?php $pageTitle = 'Painel Administrativo'; ?>

<!-- Stats modernos -->
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:28px;">
  <div style="background:#fff;border-radius:14px;padding:20px;border:1px solid var(--gray-200);box-shadow:0 1px 4px rgba(0,0,0,.05);">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
      <div style="font-size:11px;font-weight:700;color:var(--gray-400);text-transform:uppercase;letter-spacing:.8px;">Total</div>
      <div style="width:36px;height:36px;border-radius:10px;background:#eff6ff;display:flex;align-items:center;justify-content:center;">
        <i class="fas fa-building" style="color:#3b82f6;font-size:14px;"></i>
      </div>
    </div>
    <div style="font-size:32px;font-weight:800;color:var(--gray-900);line-height:1;"><?= $stats['total'] ?></div>
    <div style="font-size:11px;color:var(--gray-400);margin-top:4px;">empresas cadastradas</div>
  </div>

  <div style="background:#fff;border-radius:14px;padding:20px;border:1px solid #bbf7d0;box-shadow:0 1px 4px rgba(0,0,0,.05);">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
      <div style="font-size:11px;font-weight:700;color:#15803d;text-transform:uppercase;letter-spacing:.8px;">Ativas</div>
      <div style="width:36px;height:36px;border-radius:10px;background:#f0fdf4;display:flex;align-items:center;justify-content:center;">
        <i class="fas fa-check-circle" style="color:#16a34a;font-size:14px;"></i>
      </div>
    </div>
    <div style="font-size:32px;font-weight:800;color:#15803d;line-height:1;"><?= $stats['active'] ?></div>
    <div style="font-size:11px;color:#86efac;margin-top:4px;">assinaturas ativas</div>
  </div>

  <div style="background:#fff;border-radius:14px;padding:20px;border:1px solid #bfdbfe;box-shadow:0 1px 4px rgba(0,0,0,.05);">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
      <div style="font-size:11px;font-weight:700;color:#1d4ed8;text-transform:uppercase;letter-spacing:.8px;">Trial</div>
      <div style="width:36px;height:36px;border-radius:10px;background:#eff6ff;display:flex;align-items:center;justify-content:center;">
        <i class="fas fa-clock" style="color:#3b82f6;font-size:14px;"></i>
      </div>
    </div>
    <div style="font-size:32px;font-weight:800;color:#1d4ed8;line-height:1;"><?= $stats['trial'] ?></div>
    <div style="font-size:11px;color:#93c5fd;margin-top:4px;">em período trial</div>
  </div>

  <div style="background:#fff;border-radius:14px;padding:20px;border:1px solid #fecaca;box-shadow:0 1px 4px rgba(0,0,0,.05);">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
      <div style="font-size:11px;font-weight:700;color:#dc2626;text-transform:uppercase;letter-spacing:.8px;">Expiradas</div>
      <div style="width:36px;height:36px;border-radius:10px;background:#fef2f2;display:flex;align-items:center;justify-content:center;">
        <i class="fas fa-exclamation-circle" style="color:#dc2626;font-size:14px;"></i>
      </div>
    </div>
    <div style="font-size:32px;font-weight:800;color:#dc2626;line-height:1;"><?= $stats['expired'] ?></div>
    <div style="font-size:11px;color:#fca5a5;margin-top:4px;">expiradas/canceladas</div>
  </div>
</div>

<!-- Tabela moderna de empresas -->
<div style="background:#fff;border-radius:14px;border:1px solid var(--gray-200);box-shadow:0 1px 4px rgba(0,0,0,.05);overflow:hidden;">
  <div style="padding:20px 24px;border-bottom:1px solid var(--gray-100);display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;">
    <div>
      <h3 style="margin:0;font-size:15px;font-weight:700;color:var(--gray-900);"><i class="fas fa-building" style="color:var(--primary);margin-right:8px;"></i>Empresas Cadastradas</h3>
      <div style="font-size:12px;color:var(--gray-400);margin-top:2px;"><?= $stats['total'] ?> empresa<?= $stats['total'] !== 1 ? 's' : '' ?> no total</div>
    </div>
    <div style="display:flex;align-items:center;gap:10px;">
      <div style="position:relative;">
        <i class="fas fa-search" style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--gray-400);font-size:12px;"></i>
        <input type="text" id="searchInput" placeholder="Buscar empresa..." class="form-control"
               style="width:220px;padding:8px 12px 8px 32px;font-size:13px;border-radius:8px;"
               onkeyup="filterTable()">
      </div>
    </div>
  </div>

  <div style="overflow-x:auto;">
    <table style="width:100%;border-collapse:collapse;" id="companiesTable">
      <thead>
        <tr style="background:var(--gray-50);">
          <th style="padding:10px 16px;font-size:11px;font-weight:700;color:var(--gray-400);text-transform:uppercase;letter-spacing:.5px;text-align:left;white-space:nowrap;">Empresa</th>
          <th style="padding:10px 16px;font-size:11px;font-weight:700;color:var(--gray-400);text-transform:uppercase;letter-spacing:.5px;text-align:left;">Contato</th>
          <th style="padding:10px 16px;font-size:11px;font-weight:700;color:var(--gray-400);text-transform:uppercase;letter-spacing:.5px;text-align:center;">Situação</th>
          <th style="padding:10px 16px;font-size:11px;font-weight:700;color:var(--gray-400);text-transform:uppercase;letter-spacing:.5px;text-align:center;">Tipo / Período</th>
          <th style="padding:10px 16px;font-size:11px;font-weight:700;color:var(--gray-400);text-transform:uppercase;letter-spacing:.5px;text-align:center;">Validade</th>
          <th style="padding:10px 16px;font-size:11px;font-weight:700;color:var(--gray-400);text-transform:uppercase;letter-spacing:.5px;text-align:center;">Dados</th>
          <th style="padding:10px 16px;font-size:11px;font-weight:700;color:var(--gray-400);text-transform:uppercase;letter-spacing:.5px;text-align:center;">Bling</th>
          <th style="padding:10px 16px;font-size:11px;font-weight:700;color:var(--gray-400);text-transform:uppercase;letter-spacing:.5px;text-align:center;">Ações</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($companies as $c): ?>
        <?php
          $ss    = $c['subscription_status'] ?? 'active';
          $st    = $c['subscription_type']   ?? 'trial';
          $sp    = $c['subscription_period'] ?? 'monthly';
          $isExpiredRow = in_array($ss, ['expired','cancelled','suspended'])
                       || ($c['subscription_end'] && strtotime($c['subscription_end']) < strtotime(date('Y-m-d')));

          $statusStyles = [
            'active'    => ['bg'=>'#d1fae5','color'=>'#065f46','dot'=>'#10b981'],
            'expired'   => ['bg'=>'#fee2e2','color'=>'#991b1b','dot'=>'#ef4444'],
            'suspended' => ['bg'=>'#fef3c7','color'=>'#92400e','dot'=>'#f59e0b'],
            'cancelled' => ['bg'=>'#f3f4f6','color'=>'#6b7280','dot'=>'#9ca3af'],
          ];
          $ssStyle  = $statusStyles[$ss] ?? $statusStyles['cancelled'];
          $ssLabels = ['active'=>'Ativa','expired'=>'Expirada','suspended'=>'Suspensa','cancelled'=>'Cancelada'];
          $stLabel  = $st === 'production' ? 'Produção' : 'Trial';
          $spLabel  = ['monthly'=>'Mensal','biannual'=>'Semestral','annual'=>'Anual'][$sp] ?? $sp;

          // Dias restantes
          $daysLeft = null;
          if ($c['subscription_end']) {
            $daysLeft = (int)ceil((strtotime($c['subscription_end']) - time()) / 86400);
          }

          $blingBadge = match($c['bling_status'] ?? '') {
            'active' => '<span style="display:inline-flex;align-items:center;gap:4px;background:#d1fae5;color:#065f46;padding:3px 8px;border-radius:20px;font-size:10px;font-weight:600;"><i class="fas fa-circle" style="font-size:6px;"></i> On</span>',
            'error'  => '<span style="display:inline-flex;align-items:center;gap:4px;background:#fee2e2;color:#991b1b;padding:3px 8px;border-radius:20px;font-size:10px;font-weight:600;"><i class="fas fa-exclamation-triangle" style="font-size:6px;"></i> Erro</span>',
            default  => '<span style="color:var(--gray-300);font-size:12px;">—</span>',
          };
        ?>
        <tr style="border-top:1px solid var(--gray-100);<?= $isExpiredRow ? 'background:#fffbf9;' : '' ?>transition:background .15s;" onmouseover="this.style.background='<?= $isExpiredRow ? '#fff5f0' : '#fafafa' ?>'" onmouseout="this.style.background='<?= $isExpiredRow ? '#fffbf9' : '' ?>'">
          <td style="padding:14px 16px;">
            <div style="display:flex;align-items:center;gap:10px;">
              <div style="width:34px;height:34px;border-radius:8px;background:<?= $isExpiredRow ? '#fee2e2' : '#eff6ff' ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <span style="font-size:13px;font-weight:700;color:<?= $isExpiredRow ? '#dc2626' : '#3b82f6' ?>;"><?= strtoupper(substr($c['name'], 0, 1)) ?></span>
              </div>
              <div>
                <div style="font-weight:600;font-size:13px;color:var(--gray-800);"><?= htmlspecialchars($c['name']) ?></div>
                <div style="font-size:11px;color:var(--gray-400);"><?= htmlspecialchars($c['cnpj'] ?? '—') ?></div>
              </div>
            </div>
          </td>
          <td style="padding:14px 16px;">
            <div style="font-size:12px;color:var(--gray-700);"><?= htmlspecialchars($c['email']) ?></div>
            <div style="font-size:11px;color:var(--gray-400);margin-top:1px;"><?= htmlspecialchars($c['phone'] ?? '—') ?></div>
          </td>
          <td style="padding:14px 16px;text-align:center;">
            <span style="display:inline-flex;align-items:center;gap:5px;background:<?= $ssStyle['bg'] ?>;color:<?= $ssStyle['color'] ?>;padding:4px 10px;border-radius:20px;font-size:11px;font-weight:600;">
              <span style="width:6px;height:6px;border-radius:50%;background:<?= $ssStyle['dot'] ?>;flex-shrink:0;"></span>
              <?= $ssLabels[$ss] ?? $ss ?>
            </span>
          </td>
          <td style="padding:14px 16px;text-align:center;">
            <div style="font-size:12px;font-weight:600;color:var(--gray-700);"><?= $stLabel ?></div>
            <div style="font-size:11px;color:var(--gray-400);margin-top:1px;"><?= $spLabel ?></div>
          </td>
          <td style="padding:14px 16px;text-align:center;">
            <?php if ($c['subscription_end']): ?>
              <div style="font-size:12px;font-weight:600;color:<?= $daysLeft !== null && $daysLeft < 0 ? '#dc2626' : ($daysLeft !== null && $daysLeft <= 7 ? '#d97706' : 'var(--gray-700)') ?>;">
                <?= date('d/m/Y', strtotime($c['subscription_end'])) ?>
              </div>
              <div style="font-size:10px;margin-top:1px;color:<?= $daysLeft !== null && $daysLeft < 0 ? '#ef4444' : 'var(--gray-400)' ?>;">
                <?php if ($daysLeft !== null && $daysLeft < 0): ?>
                  Vencida
                <?php elseif ($daysLeft !== null): ?>
                  <?= $daysLeft ?> dias
                <?php endif; ?>
              </div>
            <?php else: ?>
              <span style="color:var(--gray-300);">—</span>
            <?php endif; ?>
          </td>
          <td style="padding:14px 16px;text-align:center;">
            <div style="font-size:12px;color:var(--gray-600);font-weight:500;">
              <span title="Produtos" style="margin-right:6px;"><i class="fas fa-box" style="color:var(--gray-400);font-size:10px;"></i> <?= $c['products_count'] ?></span>
              <span title="Pedidos"><i class="fas fa-shopping-cart" style="color:var(--gray-400);font-size:10px;"></i> <?= $c['orders_count'] ?></span>
            </div>
          </td>
          <td style="padding:14px 16px;text-align:center;"><?= $blingBadge ?></td>
          <td style="padding:14px 16px;text-align:center;">
            <a href="/admin/companies?id=<?= $c['id'] ?>"
               style="display:inline-flex;align-items:center;gap:5px;background:var(--primary);color:#fff;padding:6px 12px;border-radius:7px;font-size:12px;font-weight:600;text-decoration:none;transition:opacity .15s;"
               onmouseover="this.style.opacity='.85'" onmouseout="this.style.opacity='1'">
              <i class="fas fa-pen" style="font-size:10px;"></i> Gerenciar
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
