<?php
$pageTitle    = 'Lucratividade';
$pageSubtitle = 'Análise de margem e lucro por produto no período selecionado';
?>

<!-- FILTROS -->
<div class="filters-bar">
  <span style="font-size:0.8rem;font-weight:600;color:var(--gray-500)">Período:</span>
  <a href="?period=7"   class="filter-btn <?= $period === '7'   ? 'active':'' ?>">7 dias</a>
  <a href="?period=30"  class="filter-btn <?= $period === '30'  ? 'active':'' ?>">30 dias</a>
  <a href="?period=90"  class="filter-btn <?= $period === '90'  ? 'active':'' ?>">90 dias</a>
  <a href="?period=180" class="filter-btn <?= $period === '180' ? 'active':'' ?>">180 dias</a>
</div>

<!-- MÉTRICAS RESUMO -->
<div class="metrics-grid mb-16">
  <div class="metric-card info fade-in">
    <div class="metric-label"><i class="fas fa-dollar-sign" style="color:var(--info)"></i> Receita Bruta</div>
    <div class="metric-value"><?= formatMoney($totalRevenue) ?></div>
    <div class="metric-sub"><?= count($products) ?> produtos ativos</div>
  </div>
  <div class="metric-card fade-in">
    <div class="metric-label"><i class="fas fa-shopping-cart" style="color:var(--gray-400)"></i> Custo Total (CMV)</div>
    <div class="metric-value"><?= formatMoney($totalCost) ?></div>
    <div class="metric-sub"><?= $totalRevenue > 0 ? round(($totalCost/$totalRevenue)*100,1) : 0 ?>% da receita</div>
  </div>
  <div class="metric-card success fade-in">
    <div class="metric-label"><i class="fas fa-chart-line" style="color:var(--success)"></i> Lucro Bruto</div>
    <div class="metric-value"><?= formatMoney($totalProfit) ?></div>
    <div class="metric-sub">Margem média: <strong><?= $avgMargin ?>%</strong></div>
  </div>
  <div class="metric-card <?= count($negMargin) > 0 ? 'danger' : 'warning' ?> fade-in">
    <div class="metric-label">
      <i class="fas fa-exclamation-triangle" style="color:<?= count($negMargin) > 0 ? 'var(--danger)' : 'var(--warning)' ?>"></i>
      Alertas
    </div>
    <div class="metric-value" style="font-size:1.4rem">
      <?= count($negMargin) ?>
      <?php if (count($negMargin) > 0): ?>
        <span style="font-size:1rem;color:var(--danger);font-weight:700">⚠️</span>
      <?php endif; ?>
    </div>
    <div class="metric-sub">
      <?= count($negMargin) ?> margem negativa
      &nbsp;·&nbsp;
      <?= count($lowMargin) ?> margem baixa (&lt;20%)
    </div>
  </div>
</div>

<!-- Aviso modo fallback (sem order_items) -->
<?php if (!empty($isFallback)): ?>
<div class="alert" style="background:#fef9c3;color:#854d0e;border:1px solid #fde047;margin-bottom:16px;border-radius:8px;padding:12px 16px;">
  <i class="fas fa-info-circle"></i>
  <strong>Dados de catálogo:</strong> Os itens dos pedidos ainda não foram importados do Bling. 
  Os valores abaixo mostram a <strong>margem potencial</strong> com base no estoque e preços cadastrados. 
  <a href="/settings#bling" style="color:#854d0e;text-decoration:underline;">Sincronize o Bling</a> para ver dados reais de vendas.
</div>
<?php endif; ?>

<!-- ALERTAS DE MARGEM NEGATIVA -->
<?php if (!empty($negMargin)): ?>
<div class="alert alert-error mb-16">
  <i class="fas fa-exclamation-triangle"></i>
  <strong><?= count($negMargin) ?> produto(s) com margem negativa</strong> — você está vendendo abaixo do custo!
  Revise preços imediatamente.
</div>
<?php endif; ?>

<!-- TABELA DE LUCRATIVIDADE -->
<div class="card">
  <div style="padding:16px 20px;border-bottom:1px solid var(--gray-100);display:flex;justify-content:space-between;align-items:center;">
    <span class="card-title" style="margin:0;">
      <?= !empty($isFallback) ? 'Análise por catálogo (sem dados de venda)' : 'Detalhamento por produto' ?>
    </span>
    <span style="font-size:12px;color:var(--gray-400);"><?= count($products) ?> produtos</span>
  </div>
  <?php if (empty($products)): ?>
    <div class="empty-state"><p>Nenhum dado no período</p></div>
  <?php else: ?>
    <div class="table-container">
      <table class="data-table">
        <thead>
          <tr>
            <th>Produto</th>
            <th class="text-right">Qtd</th>
            <th class="text-right">Receita Bruta</th>
            <th class="text-right">CMV</th>
            <th class="text-right">Lucro Bruto</th>
            <th class="text-right">Margem Bruta</th>
            <th class="text-right">PM Venda</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($products as $p): ?>
          <?php
            $margin = (float)$p['gross_margin_pct'];
            if ($margin < 0)      { $mClass = 'badge-danger';  $barClass = 'danger'; }
            elseif ($margin < 20) { $mClass = 'badge-warning'; $barClass = 'warning'; }
            elseif ($margin < 40) { $mClass = 'badge-info';    $barClass = ''; }
            else                  { $mClass = 'badge-success'; $barClass = 'success'; }
          ?>
          <tr>
            <td>
              <div style="font-weight:600"><?= htmlspecialchars($p['name']) ?></div>
              <div style="font-size:0.72rem;color:var(--gray-400)">
                <?= htmlspecialchars($p['sku']) ?>
                <?php if ($p['category']): ?>
                  · <?= htmlspecialchars($p['category']) ?>
                <?php endif; ?>
              </div>
            </td>
            <td class="text-right"><?= formatNumber((float)$p['total_qty']) ?></td>
            <td class="text-right fw-700"><?= formatMoney((float)$p['gross_revenue']) ?></td>
            <td class="text-right text-muted"><?= formatMoney((float)$p['cogs']) ?></td>
            <td class="text-right fw-700 <?= $margin < 0 ? 'text-danger' : '' ?>"><?= formatMoney((float)$p['gross_profit']) ?></td>
            <td class="text-right">
              <div style="display:flex;align-items:center;justify-content:flex-end;gap:8px">
                <span class="badge <?= $mClass ?>"><?= number_format($margin, 1, ',', '.') ?>%</span>
              </div>
              <div class="progress-bar" style="margin-top:4px">
                <div class="progress-bar-fill <?= $barClass ?>" style="width:<?= min(100, max(0, $margin)) ?>%"></div>
              </div>
            </td>
            <td class="text-right"><?= formatMoney((float)$p['avg_sale_price']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr style="background:var(--gray-50);font-weight:700">
            <td style="padding:12px 14px">TOTAL</td>
            <td class="text-right" style="padding:12px 14px"><?= formatNumber(array_sum(array_column($products, 'total_qty'))) ?></td>
            <td class="text-right" style="padding:12px 14px"><?= formatMoney($totalRevenue) ?></td>
            <td class="text-right" style="padding:12px 14px"><?= formatMoney($totalCost) ?></td>
            <td class="text-right" style="padding:12px 14px;color:var(--success)"><?= formatMoney($totalProfit) ?></td>
            <td class="text-right" style="padding:12px 14px">
              <span class="badge <?= $avgMargin >= 30 ? 'badge-success' : ($avgMargin >= 15 ? 'badge-warning' : 'badge-danger') ?>">
                <?= $avgMargin ?>%
              </span>
            </td>
            <td></td>
          </tr>
        </tfoot>
      </table>
    </div>
    <?= paginationHtml($page, $totalPages, $total, '/profitability', ['period' => $period]) ?>
  <?php endif; ?>
</div>
