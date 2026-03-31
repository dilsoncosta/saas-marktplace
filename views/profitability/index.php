<?php
$pageTitle    = 'Lucratividade';
$pageSubtitle = 'Análise de margem e lucro por produto no período selecionado';
?>

<!-- FILTROS DE PERÍODO -->
<div class="filters-bar" style="flex-wrap:wrap;gap:6px">
  <span style="font-size:0.8rem;font-weight:600;color:var(--gray-500)">Período:</span>
  <a href="?period=7&margin=<?= urlencode($sortMargin) ?>&search=<?= urlencode($search) ?>"   class="filter-btn <?= $period === '7'   ? 'active':'' ?>">7 dias</a>
  <a href="?period=30&margin=<?= urlencode($sortMargin) ?>&search=<?= urlencode($search) ?>"  class="filter-btn <?= $period === '30'  ? 'active':'' ?>">30 dias</a>
  <a href="?period=90&margin=<?= urlencode($sortMargin) ?>&search=<?= urlencode($search) ?>"  class="filter-btn <?= $period === '90'  ? 'active':'' ?>">90 dias</a>
  <a href="?period=180&margin=<?= urlencode($sortMargin) ?>&search=<?= urlencode($search) ?>" class="filter-btn <?= $period === '180' ? 'active':'' ?>">180 dias</a>

  <!-- Filtro de data personalizada -->
  <form method="GET" action="/profitability" style="display:inline-flex;align-items:center;gap:6px;margin-left:4px">
    <input type="hidden" name="margin" value="<?= htmlspecialchars($sortMargin) ?>">
    <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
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
  <span style="font-size:0.8rem;font-weight:600;color:var(--gray-500)">Margem:</span>
  <?php $dateQs = $period === 'custom' ? "&startDate={$startDate}&endDate={$endDate}" : ""; ?>
  <a href="?period=<?= $period ?>&margin=&search=<?= urlencode($search) ?><?= $dateQs ?>"    class="filter-btn <?= $sortMargin === '' ? 'active':'' ?>">Padrão</a>
  <a href="?period=<?= $period ?>&margin=desc&search=<?= urlencode($search) ?><?= $dateQs ?>" class="filter-btn <?= $sortMargin === 'desc' ? 'active':'' ?>"><i class="fas fa-sort-amount-down"></i> Maior → Menor</a>
  <a href="?period=<?= $period ?>&margin=asc&search=<?= urlencode($search) ?><?= $dateQs ?>"  class="filter-btn <?= $sortMargin === 'asc' ? 'active':'' ?>"><i class="fas fa-sort-amount-up-alt"></i> Menor → Maior</a>
</div>
<?php if ($period === 'custom'): ?>
<div style="font-size:0.78rem;color:var(--gray-500);margin-bottom:8px;padding:0 2px">
  <i class="fas fa-calendar-alt"></i> Período personalizado: <strong><?= date('d/m/Y', strtotime($startDate)) ?></strong> até <strong><?= date('d/m/Y', strtotime($endDate)) ?></strong>
</div>
<?php endif; ?>

<!-- MÉTRICAS RESUMO -->
<div class="metrics-grid mb-16">
  <div class="metric-card info fade-in">
    <div class="metric-label"><i class="fas fa-dollar-sign" style="color:var(--info)"></i> Receita Bruta</div>
    <div class="metric-value"><?= formatMoney($totalRevenue) ?></div>
    <div class="metric-sub"><?= count($products) ?> produtos</div>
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
  <!-- Barra de busca + título -->
  <div style="padding:16px 20px;border-bottom:1px solid var(--gray-100);">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
      <span class="card-title" style="margin:0;">
        <?= !empty($isFallback) ? 'Análise por catálogo (sem dados de venda)' : 'Detalhamento por produto' ?>
      </span>
      <!-- Campo de busca dinâmica -->
      <div style="display:flex;align-items:center;gap:8px;">
        <div style="position:relative;">
          <i class="fas fa-search" style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--gray-400);font-size:0.8rem;"></i>
          <input type="text" id="profSearch" value="<?= htmlspecialchars($search) ?>"
                 placeholder="Buscar por nome ou código..."
                 style="padding:7px 10px 7px 32px;border:1px solid var(--gray-300);border-radius:8px;font-size:0.83rem;width:240px;outline:none;"
                 onfocus="this.style.borderColor='var(--primary)'"
                 onblur="this.style.borderColor='var(--gray-300)'"
                 oninput="filterProfitability(this.value)">
        </div>
        <?php if ($search): ?>
          <a href="?period=<?= $period ?>&margin=<?= urlencode($sortMargin) ?>"
             class="btn btn-sm" style="background:var(--gray-100);color:var(--gray-600);padding:6px 10px;font-size:0.8rem;">
            ✕ Limpar
          </a>
        <?php endif; ?>
        <span id="profCount" style="font-size:12px;color:var(--gray-400);"><?= count($products) ?> produtos</span>
      </div>
    </div>
  </div>

  <?php if (empty($products)): ?>
    <div class="empty-state"><p>Nenhum produto encontrado<?= $search ? ' para "' . htmlspecialchars($search) . '"' : ' no período' ?></p></div>
  <?php else: ?>
    <div class="table-container">
      <table class="data-table" id="profTable">
        <thead>
          <tr>
            <th>Produto</th>
            <th class="text-right">Qtd</th>
            <th class="text-right">Receita Bruta</th>
            <th class="text-right">CMV</th>
            <th class="text-right">Lucro Bruto</th>
            <th class="text-right">
              <a href="?period=<?= $period ?>&margin=<?= $sortMargin === 'desc' ? 'asc' : 'desc' ?>&search=<?= urlencode($search) ?>"
                 style="color:inherit;text-decoration:none;">
                Margem Bruta
                <?php if ($sortMargin === 'desc'): ?>
                  <i class="fas fa-sort-down" style="color:var(--primary)"></i>
                <?php elseif ($sortMargin === 'asc'): ?>
                  <i class="fas fa-sort-up" style="color:var(--primary)"></i>
                <?php else: ?>
                  <i class="fas fa-sort" style="color:var(--gray-300)"></i>
                <?php endif; ?>
              </a>
            </th>
            <th class="text-right">PM Venda</th>
          </tr>
        </thead>
        <tbody id="profBody">
          <?php foreach ($products as $p): ?>
          <?php
            $margin = (float)$p['gross_margin_pct'];
            if ($margin < 0)      { $mClass = 'badge-danger';  $barClass = 'danger'; }
            elseif ($margin < 20) { $mClass = 'badge-warning'; $barClass = 'warning'; }
            elseif ($margin < 40) { $mClass = 'badge-info';    $barClass = ''; }
            else                  { $mClass = 'badge-success'; $barClass = 'success'; }
            $searchKey = mb_strtolower(($p['name'] ?? '') . ' ' . ($p['sku'] ?? ''));
          ?>
          <tr data-search="<?= htmlspecialchars($searchKey) ?>">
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
    <?= paginationHtml($page, $totalPages, $total, '/profitability', ['period' => $period, 'margin' => $sortMargin, 'search' => $search]) ?>
  <?php endif; ?>
</div>

<script>
// Busca dinâmica no lado do cliente (para rápida usabilidade sem reload)
let profSearchTimer;
function filterProfitability(value) {
  clearTimeout(profSearchTimer);
  profSearchTimer = setTimeout(() => {
    const q = value.trim().toLowerCase();
    const rows = document.querySelectorAll('#profBody tr');
    let visible = 0;
    rows.forEach(row => {
      const key = row.getAttribute('data-search') || '';
      const match = !q || key.includes(q);
      row.style.display = match ? '' : 'none';
      if (match) visible++;
    });
    const countEl = document.getElementById('profCount');
    if (countEl) countEl.textContent = visible + ' produto' + (visible !== 1 ? 's' : '');

    // Se o usuário parar de digitar por 600ms e mudar a busca, redireciona para novo load
    profSearchTimer = setTimeout(() => {
      const current = new URLSearchParams(window.location.search);
      if (q !== (current.get('search') || '')) {
        current.set('search', q);
        current.set('page', '1');
        window.location.href = '/profitability?' + current.toString();
      }
    }, 600);
  }, 250);
}
</script>
