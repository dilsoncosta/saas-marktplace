<?php
$pageTitle    = 'Curva ABC';
$pageSubtitle = 'Classificação automática por participação na receita';
?>

<!-- PERÍODO -->
<div class="filters-bar" style="flex-wrap:wrap;gap:6px">
  <span style="font-size:0.8rem;font-weight:600;color:var(--gray-500)">Período:</span>
  <a href="?period=30"  class="filter-btn <?= $period === '30'  ? 'active':'' ?>">30 dias</a>
  <a href="?period=60"  class="filter-btn <?= $period === '60'  ? 'active':'' ?>">60 dias</a>
  <a href="?period=90"  class="filter-btn <?= $period === '90'  ? 'active':'' ?>">90 dias</a>
  <a href="?period=180" class="filter-btn <?= $period === '180' ? 'active':'' ?>">180 dias</a>

  <!-- Filtro de data personalizada -->
  <form method="GET" action="/products/abc" style="display:inline-flex;align-items:center;gap:6px;margin-left:4px">
    <span style="font-size:0.78rem;color:var(--gray-500)">De:</span>
    <input type="date" name="startDate" value="<?= htmlspecialchars($startDate) ?>"
      style="font-size:0.78rem;padding:3px 7px;border:1px solid var(--gray-300);border-radius:6px;color:var(--gray-700);background:#fff;height:28px">
    <span style="font-size:0.78rem;color:var(--gray-500)">até:</span>
    <input type="date" name="endDate" value="<?= htmlspecialchars($endDate) ?>"
      style="font-size:0.78rem;padding:3px 7px;border:1px solid var(--gray-300);border-radius:6px;color:var(--gray-700);background:#fff;height:28px">
    <button type="submit" class="filter-btn <?= $period === 'custom' ? 'active':'' ?>" style="height:28px;padding:0 10px">
      <i class="fas fa-filter"></i> Filtrar
    </button>
  </form>
</div>
<?php if ($period === 'custom'): ?>
<div style="font-size:0.78rem;color:var(--gray-500);margin-bottom:8px;padding:0 2px">
  <i class="fas fa-calendar-alt"></i> Período personalizado: <strong><?= date('d/m/Y', strtotime($startDate)) ?></strong> até <strong><?= date('d/m/Y', strtotime($endDate)) ?></strong>
</div>
<?php endif; ?>

<!-- STATS ABC -->
<div class="grid-3 mb-16">
  <?php
    // Pareto: A=80%, B=15% (80-95%), C=5% (>95%)
    $classes = [
      'A' => ['🥇 Classe A', 'Vitais — 80% da receita (Pareto)', 'warning', 'Os ~20% de produtos que geram 80% do faturamento'],
      'B' => ['🥈 Classe B', 'Importantes — 80–95% da receita', 'info', 'Produtos relevantes de suporte ao negócio'],
      'C' => ['🥉 Classe C', 'Marginais — últimos 5%', 'gray', 'Cauda longa: produtos de baixo impacto'],
    ];
    $totalRev = array_sum(array_column($products, 'total_revenue'));
  ?>
  <?php foreach ($classes as $cls => [$title, $sub, $style, $tip]): ?>
  <div class="metric-card <?= $style ?> fade-in">
    <div class="metric-label"><?= $title ?></div>
    <div style="display:flex;align-items:baseline;gap:8px;margin-bottom:6px">
      <span class="metric-value" style="font-size:1.4rem"><?= $stats[$cls]['count'] ?></span>
      <span style="font-size:0.8rem;color:var(--gray-500)">produtos</span>
    </div>
    <div style="font-size:0.875rem;font-weight:700;color:var(--gray-800);margin-bottom:4px">
      <?= formatMoney($stats[$cls]['revenue']) ?>
    </div>
    <div style="font-size:0.72rem;color:var(--gray-500)"><?= $sub ?></div>
    <div style="font-size:0.7rem;color:var(--gray-400);margin-top:4px" data-tooltip="<?= $tip ?>">ℹ️ <?= $tip ?></div>
  </div>
  <?php endforeach; ?>
</div>

<!-- TABELA ABC -->
<div class="card">
  <div class="card-title">Classificação completa</div>
  <?php if (empty($products)): ?>
    <div class="empty-state"><p>Sem dados no período selecionado</p></div>
  <?php else: ?>
    <div class="table-container">
      <table class="data-table">
        <thead>
          <tr>
            <th style="width:36px">ABC</th>
            <th>Produto</th>
            <th class="text-right">Receita</th>
            <th class="text-right">% Individual</th>
            <th class="text-right">% Acumulado</th>
            <th class="text-right">Qtd</th>
            <th class="text-right">Margem</th>
            <th class="text-right">Estoque</th>
          </tr>
        </thead>
        <tbody>
          <?php $prevClass = null; ?>
          <?php foreach ($products as $p): ?>
          <?php if ($p['abc_class'] !== $prevClass): ?>
            <tr>
              <td colspan="8" style="background:var(--gray-50);padding:6px 14px">
                <span style="font-size:0.72rem;font-weight:700;text-transform:uppercase;color:var(--gray-500)">
                  <?php
                    echo match($p['abc_class']) {
                      'A' => '🥇 CLASSE A — Produtos Vitais (80% da receita — Regra de Pareto)',
                      'B' => '🥈 CLASSE B — Produtos Importantes (80–95%)',
                      'C' => '🥉 CLASSE C — Produtos Marginais (95–100%)',
                    };
                  ?>
                </span>
              </td>
            </tr>
            <?php $prevClass = $p['abc_class']; ?>
          <?php endif; ?>
          <tr>
            <td><?= abcClass($p['abc_class']) ?></td>
            <td>
              <div style="font-weight:600"><?= htmlspecialchars($p['name']) ?></div>
              <div style="font-size:0.72rem;color:var(--gray-400)"><?= htmlspecialchars($p['sku']) ?></div>
            </td>
            <td class="text-right fw-700"><?= formatMoney((float)$p['total_revenue']) ?></td>
            <td class="text-right">
              <div style="display:flex;align-items:center;justify-content:flex-end;gap:8px;">
                <span style="font-size:0.8rem;color:var(--gray-700);font-weight:600"><?= $p['revenue_pct'] ?>%</span>
                <div class="progress-bar" style="width:60px;margin-top:0;height:4px">
                  <div class="progress-bar-fill" style="width:<?= min(100, $p['revenue_pct'] * 3) ?>%;height:4px"></div>
                </div>
              </div>
            </td>
            <td class="text-right">
              <span style="font-size:0.8rem;
                color: <?= $p['cumulative_pct'] <= 50 ? 'var(--warning)' : ($p['cumulative_pct'] <= 80 ? 'var(--primary)' : 'var(--gray-500)') ?>;
                font-weight: 600">
                <?= $p['cumulative_pct'] ?>%
              </span>
            </td>
            <td class="text-right"><?= formatNumber((float)$p['total_qty']) ?></td>
            <td class="text-right <?= $p['margin_pct'] < 0 ? 'text-danger' : ($p['margin_pct'] < 20 ? 'text-warning' : 'text-success') ?> fw-600">
              <?= number_format((float)$p['margin_pct'], 1, ',', '.') ?>%
            </td>
            <td class="text-right"><?= formatNumber($p['stock_quantity']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?= paginationHtml($page, $totalPages, $total, '/products/abc', ['period' => $period]) ?>
  <?php endif; ?>
</div>
