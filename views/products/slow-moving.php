<?php
$pageTitle    = 'Produtos Parados';
$pageSubtitle = 'Produtos com estoque e sem vendas no período — capital imobilizado';
?>

<!-- FILTROS -->
<div class="filters-bar" style="flex-wrap:wrap;gap:6px">
  <span style="font-size:0.8rem;font-weight:600;color:var(--gray-500)">Sem venda há:</span>
  <a href="?days=7"   class="filter-btn <?= $days === 7   ? 'active':'' ?>">7 dias</a>
  <a href="?days=30"  class="filter-btn <?= $days === 30  ? 'active':'' ?>">30 dias</a>
  <a href="?days=90"  class="filter-btn <?= $days === 90  ? 'active':'' ?>">90 dias</a>
  <a href="?days=180" class="filter-btn <?= $days === 180 ? 'active':'' ?>">180 dias</a>

  <!-- Filtro de data personalizada -->
  <form method="GET" action="/products/slow" style="display:inline-flex;align-items:center;gap:6px;margin-left:4px">
    <span style="font-size:0.78rem;color:var(--gray-500)">De:</span>
    <input type="date" name="startDate" value="<?= htmlspecialchars($startDate ?? '') ?>"
      style="font-size:0.78rem;padding:3px 7px;border:1px solid var(--gray-300);border-radius:6px;color:var(--gray-700);background:#fff;height:28px">
    <span style="font-size:0.78rem;color:var(--gray-500)">até:</span>
    <input type="date" name="endDate" value="<?= htmlspecialchars($endDate ?? '') ?>"
      style="font-size:0.78rem;padding:3px 7px;border:1px solid var(--gray-300);border-radius:6px;color:var(--gray-700);background:#fff;height:28px">
    <button type="submit" class="filter-btn" style="height:28px;padding:0 10px">
      <i class="fas fa-filter"></i> Filtrar
    </button>
  </form>
</div>

<!-- SUMMARY -->
<?php if (!empty($products)): ?>
<div class="card mb-16" style="display:flex;align-items:center;gap:24px;padding:16px 20px;background:var(--danger-light);border-color:#FECACA;">
  <div>
    <div style="font-size:0.72rem;font-weight:700;text-transform:uppercase;color:#991B1B;margin-bottom:4px">⚠️ Capital Imobilizado</div>
    <div style="font-size:1.6rem;font-weight:800;color:#991B1B"><?= formatMoney($totalValue) ?></div>
    <div style="font-size:0.78rem;color:#B91C1C"><?= count($products) ?> produtos parados há mais de <?= $days ?> dias</div>
  </div>
  <div style="flex:1;border-left:1px solid #FECACA;padding-left:24px">
    <p style="font-size:0.82rem;color:#7F1D1D;line-height:1.6">
      Produtos parados significam dinheiro imobilizado, risco de obsolescência e custo de armazenagem. Considere estratégias de liquidação, combos ou promoções para girar este estoque.
    </p>
  </div>
</div>
<?php endif; ?>

<!-- TABELA -->
<div class="card">
  <?php if (empty($products)): ?>
    <div class="empty-state">
      <i class="fas fa-check-circle" style="font-size:2rem;color:var(--success)"></i>
      <h3 style="color:var(--success)">Nenhum produto parado!</h3>
      <p>Todos os produtos com estoque tiveram vendas nos últimos <?= $days ?> dias.</p>
    </div>
  <?php else: ?>
    <div class="table-container">
      <table class="data-table">
        <thead>
          <tr>
            <th>Produto</th>
            <th class="text-right">Estoque</th>
            <th class="text-right">Custo Unit.</th>
            <th class="text-right">Valor Parado</th>
            <th>Última Venda</th>
            <th>Dias Parado</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($products as $p): ?>
          <?php
            $daysNum = (float)$p['days_since_sale'];
            $badgeClass = $daysNum >= 90 ? 'badge-danger' : ($daysNum >= 30 ? 'badge-warning' : 'badge-gray');
          ?>
          <tr>
            <td>
              <div style="font-weight:600"><?= htmlspecialchars($p['name']) ?></div>
              <div style="font-size:0.72rem;color:var(--gray-400)">SKU: <?= htmlspecialchars($p['sku']) ?></div>
            </td>
            <td class="text-right fw-600"><?= formatNumber($p['stock_quantity']) ?> un</td>
            <td class="text-right"><?= formatMoney((float)$p['cost_price']) ?></td>
            <td class="text-right fw-700 text-danger"><?= formatMoney((float)$p['stock_value']) ?></td>
            <td>
              <?php if ($p['last_sale_date']): ?>
                <span style="font-size:0.82rem"><?= date('d/m/Y', strtotime($p['last_sale_date'])) ?></span>
              <?php else: ?>
                <span style="color:var(--gray-400);font-style:italic;font-size:0.8rem">Nunca vendido</span>
              <?php endif; ?>
            </td>
            <td>
              <span class="badge <?= $badgeClass ?>">
                <?php if ($p['days_since_sale'] >= 9999): ?>
                  Nunca vendido
                <?php else: ?>
                  <?= (int)$p['days_since_sale'] ?> dias
                <?php endif; ?>
              </span>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr style="background:var(--gray-50)">
            <td style="padding:12px 14px;font-weight:700" colspan="3">Total</td>
            <td class="text-right" style="padding:12px 14px;font-weight:800;color:var(--danger)"><?= formatMoney($totalValue) ?></td>
            <td colspan="2"></td>
          </tr>
        </tfoot>
      </table>
    </div>
    <?= paginationHtml($page, $totalPages, $total, '/products/slow', ['days' => $days]) ?>
  <?php endif; ?>
</div>
