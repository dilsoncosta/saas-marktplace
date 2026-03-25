<?php $pageTitle = 'Empresa: ' . htmlspecialchars($company['name']); ?>

<div style="margin-bottom:16px;">
  <a href="/admin/dashboard" style="color:var(--gray-500);text-decoration:none;font-size:13px;">
    <i class="fas fa-arrow-left"></i> Voltar
  </a>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">

  <!-- Card: Dados da empresa -->
  <div class="card">
    <div class="card-header"><h3 style="margin:0;"><i class="fas fa-building"></i> Dados da Empresa</h3></div>
    <div class="card-body">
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
        <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-save"></i> Salvar</button>
      </form>
    </div>
  </div>

  <!-- Card: Assinatura -->
  <div class="card">
    <div class="card-header"><h3 style="margin:0;"><i class="fas fa-calendar-check"></i> Assinatura</h3></div>
    <div class="card-body">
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
            <label class="form-label">Situação</label>
            <select name="subscription_status" class="form-control form-select">
              <option value="active"    <?= ($company['subscription_status'] ?? '') === 'active'    ? 'selected' : '' ?>>Ativo</option>
              <option value="expired"   <?= ($company['subscription_status'] ?? '') === 'expired'   ? 'selected' : '' ?>>Expirado</option>
              <option value="suspended" <?= ($company['subscription_status'] ?? '') === 'suspended' ? 'selected' : '' ?>>Suspenso</option>
              <option value="cancelled" <?= ($company['subscription_status'] ?? '') === 'cancelled' ? 'selected' : '' ?>>Cancelado</option>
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

        <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-save"></i> Salvar Assinatura</button>
      </form>
    </div>
  </div>
</div>

<!-- Integração Bling -->
<?php if ($blingIntegration): ?>
<div class="card" style="margin-top:20px;">
  <div class="card-header"><h3 style="margin:0;"><i class="fas fa-plug"></i> Integração Bling</h3></div>
  <div class="card-body">
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;font-size:12px;">
      <div><strong>Status:</strong> <?= $blingIntegration['status'] ?></div>
      <div><strong>Produtos:</strong> <?= $blingIntegration['sync_products_total'] ?></div>
      <div><strong>Pedidos:</strong> <?= $blingIntegration['sync_orders_total'] ?></div>
      <div><strong>Último sync:</strong> <?= $blingIntegration['last_sync_at'] ? date('d/m/Y H:i', strtotime($blingIntegration['last_sync_at'])) : '—' ?></div>
      <div><strong>Produtos sync:</strong> <?= $blingIntegration['last_sync_products'] ? date('d/m/Y H:i', strtotime($blingIntegration['last_sync_products'])) : '—' ?></div>
      <div><strong>Pedidos sync:</strong> <?= $blingIntegration['last_sync_orders'] ? date('d/m/Y H:i', strtotime($blingIntegration['last_sync_orders'])) : '—' ?></div>
    </div>
    <?php if ($blingIntegration['error_message']): ?>
      <div style="background:#fef2f2;border:1px solid #fecaca;padding:10px;border-radius:8px;font-size:12px;color:#dc2626;margin-top:12px;">
        <i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($blingIntegration['error_message']) ?>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<!-- Logs de sincronização -->
<?php if ($syncLogs): ?>
<div class="card" style="margin-top:20px;">
  <div class="card-header"><h3 style="margin:0;"><i class="fas fa-history"></i> Logs de Sincronização (últimos 20)</h3></div>
  <div style="overflow-x:auto;">
    <table class="table" style="font-size:12px;">
      <thead>
        <tr><th>Data</th><th>Tipo</th><th>Status</th><th>Processados</th><th>Criados</th><th>Atualizados</th><th>Duração</th></tr>
      </thead>
      <tbody>
        <?php foreach ($syncLogs as $log): ?>
        <tr>
          <td><?= date('d/m/Y H:i', strtotime($log['started_at'])) ?></td>
          <td><?= $log['type'] ?></td>
          <td>
            <?php if ($log['status'] === 'success'): ?>
              <span style="color:#15803d;font-weight:600;">✓ Sucesso</span>
            <?php elseif ($log['status'] === 'error'): ?>
              <span style="color:#dc2626;font-weight:600;">✗ Erro</span>
            <?php else: ?>
              <span style="color:#9ca3af;">Em andamento</span>
            <?php endif; ?>
          </td>
          <td><?= $log['records_processed'] ?></td>
          <td><?= $log['records_created'] ?></td>
          <td><?= $log['records_updated'] ?></td>
          <td>
            <?php if ($log['finished_at']): ?>
              <?= round((strtotime($log['finished_at']) - strtotime($log['started_at'])), 1) ?>s
            <?php else: ?>—<?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>
