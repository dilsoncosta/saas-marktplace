<?php $pageTitle = 'Empresa: ' . htmlspecialchars($company['name']); ?>

<?php
  $ss = $company['subscription_status'] ?? 'active';
  $isExpiredAdmin = in_array($ss, ['expired','cancelled','suspended'])
                 || (!empty($company['subscription_end']) && strtotime($company['subscription_end']) < strtotime(date('Y-m-d')));
  $ssColors = ['active'=>['#d1fae5','#065f46','#10b981'],'expired'=>['#fee2e2','#991b1b','#ef4444'],'suspended'=>['#fef3c7','#92400e','#f59e0b'],'cancelled'=>['#f3f4f6','#6b7280','#9ca3af']];
  $ssColor  = $ssColors[$ss] ?? $ssColors['cancelled'];
  $ssLabels = ['active'=>'Ativa','expired'=>'Expirada','suspended'=>'Suspensa','cancelled'=>'Cancelada'];
?>

<!-- Cabeçalho -->
<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;flex-wrap:wrap;gap:12px;">
  <div style="display:flex;align-items:center;gap:14px;">
    <a href="/admin/dashboard" style="width:36px;height:36px;border-radius:8px;background:var(--gray-100);display:flex;align-items:center;justify-content:center;color:var(--gray-600);text-decoration:none;transition:background .15s;" onmouseover="this.style.background='var(--gray-200)'" onmouseout="this.style.background='var(--gray-100)'">
      <i class="fas fa-arrow-left"></i>
    </a>
    <div style="width:46px;height:46px;border-radius:12px;background:<?= $isExpiredAdmin ? '#fee2e2' : '#eff6ff' ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
      <span style="font-size:18px;font-weight:800;color:<?= $isExpiredAdmin ? '#dc2626' : '#3b82f6' ?>;"><?= strtoupper(substr($company['name'], 0, 1)) ?></span>
    </div>
    <div>
      <h2 style="font-size:1.2rem;font-weight:700;color:var(--gray-900);margin:0 0 4px;"><?= htmlspecialchars($company['name']) ?></h2>
      <div style="display:flex;align-items:center;gap:8px;">
        <span style="display:inline-flex;align-items:center;gap:4px;background:<?= $ssColor[0] ?>;color:<?= $ssColor[1] ?>;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:600;">
          <span style="width:6px;height:6px;border-radius:50%;background:<?= $ssColor[2] ?>;"></span>
          <?= $ssLabels[$ss] ?? $ss ?>
        </span>
        <span style="font-size:12px;color:var(--gray-400);"><?= htmlspecialchars($company['email']) ?></span>
      </div>
    </div>
  </div>
</div>

<!-- Alertas inline -->
<?php if (!empty($success)): ?>
  <div class="alert alert-success" style="margin-bottom:20px;border-radius:10px;" id="companyAlert">
    <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
  </div>
<?php endif; ?>
<?php if (!empty($error)): ?>
  <div class="alert alert-error" style="margin-bottom:20px;border-radius:10px;" id="companyAlert">
    <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
  </div>
<?php endif; ?>

<!-- Alerta de empresa bloqueada -->
<?php if ($isExpiredAdmin): ?>
  <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:10px;padding:14px 18px;margin-bottom:20px;display:flex;align-items:center;gap:12px;">
    <i class="fas fa-lock" style="color:#dc2626;font-size:18px;"></i>
    <div>
      <div style="font-weight:700;color:#dc2626;font-size:13px;">Acesso do cliente bloqueado</div>
      <div style="font-size:12px;color:#b91c1c;margin-top:2px;">
        Assinatura <strong><?= $ssLabels[$ss] ?? $ss ?></strong>
        <?php if (!empty($company['subscription_end'])): ?>
          · Venceu em <?= date('d/m/Y', strtotime($company['subscription_end'])) ?>
        <?php endif; ?>
        — o cliente não consegue acessar os módulos até renovar.
      </div>
    </div>
  </div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">

  <!-- Card: Dados da empresa -->
  <div style="background:#fff;border-radius:14px;border:1px solid var(--gray-200);box-shadow:0 1px 4px rgba(0,0,0,.05);overflow:hidden;">
    <div style="padding:16px 20px;border-bottom:1px solid var(--gray-100);">
      <h3 style="margin:0;font-size:14px;font-weight:700;color:var(--gray-800);"><i class="fas fa-building" style="color:var(--primary);margin-right:8px;"></i>Dados da Empresa</h3>
    </div>
    <div style="padding:20px;">
      <form method="POST" action="/admin/companies/update">
        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
        <input type="hidden" name="company_id" value="<?= $company['id'] ?>">
        <div class="form-group">
          <label class="form-label">Nome</label>
          <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($company['name']) ?>">
        </div>
        <div class="form-group">
          <label class="form-label">CNPJ</label>
          <input type="text" name="cnpj" class="form-control" value="<?= htmlspecialchars($company['cnpj'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Celular</label>
          <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($company['phone'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($company['email']) ?>">
        </div>
        <div style="display:flex;justify-content:flex-end;">
          <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-save"></i> Salvar Dados</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Card: Assinatura -->
  <div style="background:#fff;border-radius:14px;border:1px solid var(--gray-200);box-shadow:0 1px 4px rgba(0,0,0,.05);overflow:hidden;">
    <div style="padding:16px 20px;border-bottom:1px solid var(--gray-100);">
      <h3 style="margin:0;font-size:14px;font-weight:700;color:var(--gray-800);"><i class="fas fa-calendar-check" style="color:var(--primary);margin-right:8px;"></i>Assinatura</h3>
    </div>
    <div style="padding:20px;">
      <form method="POST" action="/admin/subscription/update">
        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
        <input type="hidden" name="company_id" value="<?= $company['id'] ?>">

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
          <div class="form-group">
            <label class="form-label">Data Início</label>
            <input type="date" name="subscription_start" class="form-control"
                   value="<?= $company['subscription_start'] ?? '' ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Data Fim</label>
            <input type="date" name="subscription_end" class="form-control"
                   value="<?= $company['subscription_end'] ?? '' ?>">
          </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
          <div class="form-group">
            <label class="form-label">Tipo</label>
            <select name="subscription_type" class="form-control form-select">
              <option value="trial"      <?= ($company['subscription_type'] ?? '') === 'trial'      ? 'selected' : '' ?>>Trial</option>
              <option value="production" <?= ($company['subscription_type'] ?? '') === 'production' ? 'selected' : '' ?>>Produção</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Período</label>
            <select name="subscription_period" class="form-control form-select">
              <option value="monthly"  <?= ($company['subscription_period'] ?? '') === 'monthly'  ? 'selected' : '' ?>>Mensal</option>
              <option value="biannual" <?= ($company['subscription_period'] ?? '') === 'biannual' ? 'selected' : '' ?>>Semestral</option>
              <option value="annual"   <?= ($company['subscription_period'] ?? '') === 'annual'   ? 'selected' : '' ?>>Anual</option>
            </select>
          </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
          <div class="form-group">
            <label class="form-label">Situação <span style="color:var(--danger);">*</span></label>
            <select name="subscription_status" class="form-control form-select">
              <option value="active"    <?= ($company['subscription_status'] ?? '') === 'active'    ? 'selected' : '' ?>>Ativa</option>
              <option value="expired"   <?= ($company['subscription_status'] ?? '') === 'expired'   ? 'selected' : '' ?>>Expirada</option>
              <option value="suspended" <?= ($company['subscription_status'] ?? '') === 'suspended' ? 'selected' : '' ?>>Suspensa</option>
              <option value="cancelled" <?= ($company['subscription_status'] ?? '') === 'cancelled' ? 'selected' : '' ?>>Cancelada</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Status Conta</label>
            <select name="company_status" class="form-control form-select">
              <option value="active"    <?= $company['status'] === 'active'    ? 'selected' : '' ?>>Ativa</option>
              <option value="suspended" <?= $company['status'] === 'suspended' ? 'selected' : '' ?>>Suspensa</option>
              <option value="cancelled" <?= $company['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelada</option>
            </select>
          </div>
        </div>

        <div style="display:flex;justify-content:flex-end;">
          <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-save"></i> Salvar Assinatura</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Integração Bling -->
<?php if ($blingIntegration): ?>
<div style="background:#fff;border-radius:14px;border:1px solid var(--gray-200);box-shadow:0 1px 4px rgba(0,0,0,.05);overflow:hidden;margin-top:20px;">
  <div style="padding:16px 20px;border-bottom:1px solid var(--gray-100);display:flex;align-items:center;justify-content:space-between;">
    <h3 style="margin:0;font-size:14px;font-weight:700;color:var(--gray-800);"><i class="fas fa-plug" style="color:var(--primary);margin-right:8px;"></i>Integração Bling</h3>
    <?php $bs = $blingIntegration['status'] ?? ''; ?>
    <span style="background:<?= $bs==='active'?'#d1fae5':($bs==='error'?'#fee2e2':'#f3f4f6') ?>;color:<?= $bs==='active'?'#065f46':($bs==='error'?'#991b1b':'#6b7280') ?>;padding:3px 8px;border-radius:20px;font-size:11px;font-weight:600;">
      <?= $bs === 'active' ? '● Ativo' : ($bs === 'error' ? '⚠ Erro' : '○ Inativo') ?>
    </span>
  </div>
  <div style="padding:20px;">
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;font-size:12px;">
      <div><span style="font-size:11px;font-weight:600;color:var(--gray-400);display:block;margin-bottom:3px;">PRODUTOS SYNC</span> <?= $blingIntegration['sync_products_total'] ?? '0' ?></div>
      <div><span style="font-size:11px;font-weight:600;color:var(--gray-400);display:block;margin-bottom:3px;">PEDIDOS SYNC</span> <?= $blingIntegration['sync_orders_total'] ?? '0' ?></div>
      <div><span style="font-size:11px;font-weight:600;color:var(--gray-400);display:block;margin-bottom:3px;">ÚLTIMO SYNC</span> <?= $blingIntegration['last_sync_at'] ? date('d/m/Y H:i', strtotime($blingIntegration['last_sync_at'] . ' UTC')) : '—' ?></div>
    </div>
    <?php if (!empty($blingIntegration['error_message'])): ?>
      <div style="background:#fef2f2;border:1px solid #fecaca;padding:10px;border-radius:8px;font-size:12px;color:#dc2626;margin-top:12px;">
        <i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($blingIntegration['error_message']) ?>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<!-- Logs de sincronização -->
<?php if ($syncLogs): ?>
<div style="background:#fff;border-radius:14px;border:1px solid var(--gray-200);box-shadow:0 1px 4px rgba(0,0,0,.05);overflow:hidden;margin-top:20px;">
  <div style="padding:16px 20px;border-bottom:1px solid var(--gray-100);">
    <h3 style="margin:0;font-size:14px;font-weight:700;color:var(--gray-800);"><i class="fas fa-history" style="color:var(--primary);margin-right:8px;"></i>Logs de Sincronização</h3>
  </div>
  <div style="overflow-x:auto;">
    <table style="width:100%;border-collapse:collapse;font-size:12px;">
      <thead>
        <tr style="background:var(--gray-50);">
          <th style="padding:10px 16px;font-size:11px;font-weight:700;color:var(--gray-400);text-transform:uppercase;text-align:left;">Data</th>
          <th style="padding:10px 16px;font-size:11px;font-weight:700;color:var(--gray-400);text-transform:uppercase;text-align:left;">Tipo</th>
          <th style="padding:10px 16px;font-size:11px;font-weight:700;color:var(--gray-400);text-transform:uppercase;text-align:center;">Status</th>
          <th style="padding:10px 16px;font-size:11px;font-weight:700;color:var(--gray-400);text-transform:uppercase;text-align:center;">Processados</th>
          <th style="padding:10px 16px;font-size:11px;font-weight:700;color:var(--gray-400);text-transform:uppercase;text-align:center;">Criados</th>
          <th style="padding:10px 16px;font-size:11px;font-weight:700;color:var(--gray-400);text-transform:uppercase;text-align:center;">Atualizados</th>
          <th style="padding:10px 16px;font-size:11px;font-weight:700;color:var(--gray-400);text-transform:uppercase;text-align:center;">Duração</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($syncLogs as $log): ?>
        <tr style="border-top:1px solid var(--gray-100);">
          <td style="padding:12px 16px;"><?= date('d/m/Y H:i', strtotime($log['started_at'] . ' UTC')) ?></td>
          <td style="padding:12px 16px;font-weight:500;"><?= htmlspecialchars($log['type']) ?></td>
          <td style="padding:12px 16px;text-align:center;">
            <?php if ($log['status'] === 'success'): ?>
              <span style="color:#15803d;font-weight:700;font-size:11px;"><i class="fas fa-check"></i> Sucesso</span>
            <?php elseif ($log['status'] === 'error'): ?>
              <span style="color:#dc2626;font-weight:700;font-size:11px;"><i class="fas fa-times"></i> Erro</span>
            <?php else: ?>
              <span style="color:var(--gray-400);font-size:11px;">Em andamento</span>
            <?php endif; ?>
          </td>
          <td style="padding:12px 16px;text-align:center;"><?= $log['records_processed'] ?? 0 ?></td>
          <td style="padding:12px 16px;text-align:center;"><?= $log['records_created'] ?? 0 ?></td>
          <td style="padding:12px 16px;text-align:center;"><?= $log['records_updated'] ?? 0 ?></td>
          <td style="padding:12px 16px;text-align:center;">
            <?= $log['finished_at'] ? round(strtotime($log['finished_at'] . ' UTC') - strtotime($log['started_at'] . ' UTC'), 1) . 's' : '—' ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<script>
const ca = document.getElementById('companyAlert');
if (ca) {
  setTimeout(() => { ca.style.transition='opacity .5s'; ca.style.opacity='0'; setTimeout(()=>ca.remove(),500); }, 4000);
}
</script>
