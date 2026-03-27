<?php
$pageTitle    = 'Projeção de Estoque';
$pageSubtitle = 'Previsão de ruptura com base na média de vendas dos últimos 30 dias';
?>

<!-- LEGENDA -->
<div class="d-flex gap-16 mb-16" style="flex-wrap:wrap">
  <div style="display:flex;align-items:center;gap:6px;font-size:0.82rem">
    <span class="status-dot red"></span> <strong>Crítico</strong> — Menos de 15 dias
  </div>
  <div style="display:flex;align-items:center;gap:6px;font-size:0.82rem">
    <span class="status-dot yellow"></span> <strong>Atenção</strong> — 15 a 30 dias
  </div>
  <div style="display:flex;align-items:center;gap:6px;font-size:0.82rem">
    <span class="status-dot green"></span> <strong>Saudável</strong> — Mais de 30 dias
  </div>
</div>

<!-- MÉTRICAS RESUMO -->
<div class="metrics-grid mb-16">
  <div class="metric-card fade-in">
    <div class="metric-label"><i class="fas fa-boxes" style="color:var(--primary)"></i> Total em Estoque</div>
    <div class="metric-value"><?= formatNumber((float)($summary['total_units'] ?? 0)) ?></div>
    <div class="metric-sub">unidades · <?= formatMoney((float)($summary['total_value'] ?? 0)) ?> em valor</div>
  </div>
  <div class="metric-card <?= count($critical) > 0 ? 'danger' : '' ?> fade-in">
    <div class="metric-label"><i class="fas fa-exclamation-circle" style="color:var(--danger)"></i> Críticos</div>
    <div class="metric-value" style="color:var(--danger)"><?= count($critical) ?></div>
    <div class="metric-sub">produtos com &lt;15 dias de estoque</div>
  </div>
  <div class="metric-card warning fade-in">
    <div class="metric-label"><i class="fas fa-clock" style="color:var(--warning)"></i> Atenção</div>
    <div class="metric-value" style="color:var(--warning)"><?= count($warning) ?></div>
    <div class="metric-sub">produtos entre 15–30 dias</div>
  </div>
  <div class="metric-card success fade-in">
    <div class="metric-label"><i class="fas fa-check-circle" style="color:var(--success)"></i> Saudáveis</div>
    <div class="metric-value" style="color:var(--success)"><?= count($healthy) ?></div>
    <div class="metric-sub">produtos com +30 dias</div>
  </div>
</div>

<!-- FILTROS -->
<div class="filters-bar mb-16">
  <span style="font-size:0.8rem;font-weight:600;color:var(--gray-500)">Status:</span>
  <a href="?status=&sort=<?= urlencode($sortQty) ?>"         class="filter-btn <?= $filterStatus === '' ? 'active' : '' ?>">Todos</a>
  <a href="?status=critical&sort=<?= urlencode($sortQty) ?>" class="filter-btn <?= $filterStatus === 'critical' ? 'active' : '' ?>">🔴 Crítico</a>
  <a href="?status=warning&sort=<?= urlencode($sortQty) ?>"  class="filter-btn <?= $filterStatus === 'warning'  ? 'active' : '' ?>">🟡 Atenção</a>
  <a href="?status=healthy&sort=<?= urlencode($sortQty) ?>"  class="filter-btn <?= $filterStatus === 'healthy'  ? 'active' : '' ?>">🟢 Saudável</a>

  <span style="width:1px;height:20px;background:var(--gray-200);margin:0 4px"></span>
  <span style="font-size:0.8rem;font-weight:600;color:var(--gray-500)">Qtd Estoque:</span>
  <a href="?status=<?= urlencode($filterStatus) ?>&sort="    class="filter-btn <?= $sortQty === '' ? 'active' : '' ?>">Padrão</a>
  <a href="?status=<?= urlencode($filterStatus) ?>&sort=asc" class="filter-btn <?= $sortQty === 'asc' ? 'active' : '' ?>"><i class="fas fa-sort-amount-up-alt"></i> Menor</a>
  <a href="?status=<?= urlencode($filterStatus) ?>&sort=desc" class="filter-btn <?= $sortQty === 'desc' ? 'active' : '' ?>"><i class="fas fa-sort-amount-down"></i> Maior</a>
</div>

<!-- CRÍTICOS PRIMEIRO (só quando não há filtro ativo) -->
<?php if (!empty($critical) && $filterStatus === ''): ?>
<div class="card mb-16" style="border-color:#FECACA">
  <div class="card-title" style="color:var(--danger)">🚨 URGENTE — Reabastecer já (menos de 15 dias)</div>
  <div class="table-container">
    <table class="data-table">
      <thead>
        <tr>
          <th>Produto</th>
          <th class="text-right">Estoque</th>
          <th class="text-right">Vendas/dia (30d)</th>
          <th class="text-right">Dias Restantes</th>
          <th class="text-right">Valor Estoque</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($critical as $p): ?>
        <tr style="background:#FFF5F5">
          <td>
            <div style="font-weight:600"><?= htmlspecialchars($p['name']) ?></div>
            <div style="font-size:0.72rem;color:var(--gray-400)"><?= htmlspecialchars($p['sku']) ?></div>
          </td>
          <td class="text-right fw-700"><?= $p['stock_quantity'] ?> un</td>
          <td class="text-right"><?= number_format((float)$p['daily_avg_30d'], 1, ',', '.') ?>/dia</td>
          <td class="text-right">
            <span class="badge badge-danger">🔴 <?= $p['days_remaining'] >= 9999 ? '∞' : $p['days_remaining'] ?> dias</span>
          </td>
          <td class="text-right"><?= formatMoney((float)$p['stock_value']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<!-- TABELA COMPLETA -->
<div class="card">
  <div class="card-title">
    <?php if ($filterStatus === 'critical'): ?>
      🔴 Produtos Críticos — Menos de 15 dias
    <?php elseif ($filterStatus === 'warning'): ?>
      🟡 Produtos em Atenção — 15 a 30 dias
    <?php elseif ($filterStatus === 'healthy'): ?>
      🟢 Produtos Saudáveis — Mais de 30 dias
    <?php else: ?>
      Projeção completa de todos os produtos
    <?php endif; ?>
    <span style="font-size:0.8rem;font-weight:normal;color:var(--gray-400);margin-left:8px;">(<?= count($products) ?> produtos)</span>
  </div>
  <?php if (empty($products)): ?>
    <div class="empty-state"><p>Nenhum produto encontrado com os filtros selecionados</p></div>
  <?php else: ?>
    <div class="table-container">
      <table class="data-table">
        <thead>
          <tr>
            <th>Produto</th>
            <th class="text-right">Estoque</th>
            <th class="text-right">Média 30d</th>
            <th class="text-right">Média 60d</th>
            <th class="text-right">Média 90d</th>
            <th class="text-right">Dias Restantes</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($products as $p): ?>
          <?php
            $st    = stockStatus((int)min($p['days_remaining'], 9999));
            $days  = (int)$p['days_remaining'];
          ?>
          <tr>
            <td>
              <div style="font-weight:600"><?= htmlspecialchars($p['name']) ?></div>
              <div style="font-size:0.72rem;color:var(--gray-400)"><?= htmlspecialchars($p['sku']) ?></div>
            </td>
            <td class="text-right fw-600"><?= formatNumber($p['stock_quantity']) ?></td>
            <td class="text-right text-muted"><?= number_format((float)$p['daily_avg_30d'], 1, ',', '.') ?>/d</td>
            <td class="text-right text-muted"><?= number_format((float)$p['daily_avg_60d'], 1, ',', '.') ?>/d</td>
            <td class="text-right text-muted"><?= number_format((float)$p['daily_avg_90d'], 1, ',', '.') ?>/d</td>
            <td class="text-right fw-700 <?= $st['class'] ?>">
              <?= $days >= 9999 ? '—' : $days ?> <?= $days < 9999 ? 'dias' : '' ?>
            </td>
            <td>
              <span style="font-size:1rem"><?= $st['icon'] ?></span>
              <span class="badge <?= match($st['class']) {'status-red'=>'badge-danger','status-yellow'=>'badge-warning','status-green'=>'badge-success',default=>'badge-gray'} ?>">
                <?= $st['label'] ?>
              </span>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
