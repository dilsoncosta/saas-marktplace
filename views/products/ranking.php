<?php
$pageTitle    = 'Ranking de Produtos';
$pageSubtitle = 'Produtos ordenados por performance no período selecionado';
?>

<!-- FILTROS -->
<div class="filters-bar" style="flex-wrap:wrap;gap:6px">
  <span style="font-size:0.8rem;font-weight:600;color:var(--gray-500)">Período:</span>
  <a href="?period=7&order=<?= $orderBy ?>"   class="filter-btn <?= $period === '7'   ? 'active':'' ?>">7 dias</a>
  <a href="?period=30&order=<?= $orderBy ?>"  class="filter-btn <?= $period === '30'  ? 'active':'' ?>">30 dias</a>
  <a href="?period=90&order=<?= $orderBy ?>"  class="filter-btn <?= $period === '90'  ? 'active':'' ?>">90 dias</a>
  <a href="?period=180&order=<?= $orderBy ?>" class="filter-btn <?= $period === '180' ? 'active':'' ?>">180 dias</a>

  <!-- Filtro de data personalizada -->
  <form method="GET" action="/products/ranking" style="display:inline-flex;align-items:center;gap:6px;margin-left:4px">
    <input type="hidden" name="order" value="<?= htmlspecialchars($orderBy) ?>">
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

  <span style="width:1px;height:20px;background:var(--gray-200);margin:0 4px"></span>
  <span style="font-size:0.8rem;font-weight:600;color:var(--gray-500)">Ordenar:</span>
  <a href="?period=<?= $period ?>&startDate=<?= $startDate ?>&endDate=<?= $endDate ?>&order=revenue"  class="filter-btn <?= $orderBy === 'revenue'  ? 'active':'' ?>">Receita</a>
  <a href="?period=<?= $period ?>&startDate=<?= $startDate ?>&endDate=<?= $endDate ?>&order=quantity" class="filter-btn <?= $orderBy === 'quantity' ? 'active':'' ?>">Quantidade</a>
  <a href="?period=<?= $period ?>&startDate=<?= $startDate ?>&endDate=<?= $endDate ?>&order=margin"   class="filter-btn <?= $orderBy === 'margin'   ? 'active':'' ?>">Margem</a>
</div>
<?php if ($period === 'custom'): ?>
<div style="font-size:0.78rem;color:var(--gray-500);margin-bottom:8px;padding:0 2px">
  <i class="fas fa-calendar-alt"></i> Período personalizado: <strong><?= date('d/m/Y', strtotime($startDate)) ?></strong> até <strong><?= date('d/m/Y', strtotime($endDate)) ?></strong>
</div>
<?php endif; ?>

<div class="card">
  <?php if (empty($products)): ?>
    <div class="empty-state">
      <i class="fas fa-box-open" style="font-size:2rem;color:var(--gray-300)"></i>
      <h3>Nenhum produto encontrado</h3>
      <p>Adicione produtos e pedidos para ver o ranking</p>
    </div>
  <?php else: ?>
    <div class="table-container">
      <table class="data-table">
        <thead>
          <tr>
            <th style="width:40px">#</th>
            <th>Produto</th>
            <th class="text-right">Qtd Vendida</th>
            <th class="text-right">Receita Bruta</th>
            <th class="text-right">Custo Total</th>
            <th class="text-right">Lucro Bruto</th>
            <th class="text-right">Margem</th>
            <th class="text-right">Estoque</th>
          </tr>
        </thead>
        <tbody>
          <?php
            $totalRevenue = array_sum(array_column($products, 'total_revenue'));
          ?>
          <?php foreach ($products as $i => $p): ?>
          <?php
            $rank   = $i + 1;
            $rankClass = $rank === 1 ? 'top1' : ($rank === 2 ? 'top2' : ($rank === 3 ? 'top3' : ''));
            $margin = (float)$p['margin_pct'];
            $marginClass = $margin < 0 ? 'text-danger' : ($margin < 20 ? 'text-warning' : 'text-success');
            $revPct = $totalRevenue > 0 ? round(($p['total_revenue'] / $totalRevenue * 100), 1) : 0;
          ?>
          <tr>
            <td><span class="rank-num <?= $rankClass ?>"><?= $rank ?></span></td>
            <td>
              <div style="font-weight:600;color:var(--gray-800)"><?= htmlspecialchars($p['name']) ?></div>
              <div style="font-size:0.72rem;color:var(--gray-400)">
                SKU: <?= htmlspecialchars($p['sku']) ?>
                <?php if ($p['category']): ?>
                  · <span class="badge badge-gray"><?= htmlspecialchars($p['category']) ?></span>
                <?php endif; ?>
              </div>
              <div class="progress-bar" style="margin-top:5px;width:120px">
                <div class="progress-bar-fill" style="width:<?= $revPct ?>%"></div>
              </div>
              <div style="font-size:0.68rem;color:var(--gray-400);margin-top:2px"><?= $revPct ?>% da receita total</div>
            </td>
            <td class="text-right fw-600"><?= formatNumber((float)$p['total_qty']) ?></td>
            <td class="text-right fw-700"><?= formatMoney((float)$p['total_revenue']) ?></td>
            <td class="text-right text-muted"><?= formatMoney((float)$p['total_cost']) ?></td>
            <td class="text-right fw-600"><?= formatMoney((float)$p['gross_profit']) ?></td>
            <td class="text-right <?= $marginClass ?> fw-700"><?= number_format($margin, 1, ',', '.') ?>%</td>
            <td class="text-right">
              <?php if ($p['stock_quantity'] <= 0): ?>
                <span class="badge badge-danger">Esgotado</span>
              <?php elseif ($p['stock_quantity'] <= 5): ?>
                <span class="badge badge-warning"><?= $p['stock_quantity'] ?> un</span>
              <?php else: ?>
                <span style="font-weight:600"><?= formatNumber($p['stock_quantity']) ?> un</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr style="background:var(--gray-50);font-weight:700;">
            <td colspan="2" style="padding:12px 14px;font-weight:700;color:var(--gray-700)">
              Total (<?= count($products) ?> produtos)
            </td>
            <td class="text-right" style="padding:12px 14px"><?= formatNumber(array_sum(array_column($products, 'total_qty'))) ?></td>
            <td class="text-right" style="padding:12px 14px"><?= formatMoney(array_sum(array_column($products, 'total_revenue'))) ?></td>
            <td class="text-right" style="padding:12px 14px"><?= formatMoney(array_sum(array_column($products, 'total_cost'))) ?></td>
            <td class="text-right" style="padding:12px 14px"><?= formatMoney(array_sum(array_column($products, 'gross_profit'))) ?></td>
            <td colspan="2"></td>
          </tr>
        </tfoot>
      </table>
    </div>
    <?= paginationHtml($page, $totalPages, $total, '/products/ranking', ['period' => $period, 'order' => $orderBy]) ?>
  <?php endif; ?>
</div>
