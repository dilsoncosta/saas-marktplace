<?php
$pageTitle    = 'Pedidos';
$pageSubtitle = 'Gestão e análise de pedidos do período';

// Query string base para links de paginação
$qsBase = http_build_query(array_filter([
    'period'      => $period,
    'search'      => $search,
    'status'      => $status,
    'marketplace' => $marketplace,
]));

$statusLabels = [
    'completed'  => ['label' => 'Concluído',   'color' => 'var(--success)', 'bg' => '#d1fae5'],
    'processing' => ['label' => 'Em andamento', 'color' => '#92400e',       'bg' => '#fef3c7'],
    'returned'   => ['label' => 'Devolvido',    'color' => '#dc2626',       'bg' => '#fee2e2'],
    'cancelled'  => ['label' => 'Cancelado',    'color' => '#6B7280',       'bg' => '#f3f4f6'],
    'pending'    => ['label' => 'Pendente',     'color' => '#1d4ed8',       'bg' => '#dbeafe'],
];
?>

<!-- =========================================
     KPI CARDS
========================================= -->
<div class="metrics-grid mb-16">
  <div class="metric-card fade-in">
    <div class="metric-label"><i class="fas fa-shopping-cart" style="color:var(--primary)"></i> Total de Pedidos</div>
    <div class="metric-value"><?= number_format($kpis['total_orders'] ?? 0) ?></div>
    <div class="metric-sub"><?= $kpis['completed'] ?? 0 ?> concluídos · <?= $kpis['processing'] ?? 0 ?> em andamento</div>
  </div>
  <div class="metric-card fade-in">
    <div class="metric-label"><i class="fas fa-dollar-sign" style="color:var(--success)"></i> Receita Bruta</div>
    <div class="metric-value"><?= formatMoney($kpis['gross_revenue'] ?? 0) ?></div>
    <div class="metric-sub">Ticket médio: <?= formatMoney($kpis['avg_ticket'] ?? 0) ?></div>
  </div>
  <div class="metric-card fade-in">
    <div class="metric-label"><i class="fas fa-hand-holding-usd" style="color:var(--info)"></i> Receita Líquida</div>
    <div class="metric-value"><?= formatMoney($kpis['net_revenue'] ?? 0) ?></div>
    <div class="metric-sub">Taxas: <?= formatMoney($kpis['total_fees'] ?? 0) ?></div>
  </div>
  <div class="metric-card <?= ($kpis['returned'] ?? 0) > 0 ? 'danger' : '' ?> fade-in">
    <div class="metric-label"><i class="fas fa-undo" style="color:var(--danger)"></i> Devoluções</div>
    <div class="metric-value" style="color:<?= ($kpis['returned'] ?? 0) > 0 ? 'var(--danger)' : 'var(--success)' ?>">
      <?= $kpis['returned'] ?? 0 ?>
    </div>
    <div class="metric-sub"><?= $kpis['cancelled'] ?? 0 ?> cancelados no período</div>
  </div>
</div>

<!-- =========================================
     GRÁFICO + MARKETPLACE
========================================= -->
<div style="display:grid;grid-template-columns:1fr 280px;gap:16px;margin-bottom:16px;">
  <!-- Gráfico de Receita por Dia -->
  <div class="card" style="padding:20px;">
    <div style="font-size:0.85rem;font-weight:600;color:var(--gray-700);margin-bottom:14px;">
      <i class="fas fa-chart-bar" style="color:var(--primary)"></i> Receita por Dia
    </div>
    <canvas id="chart-orders" style="height:200px;max-height:200px;"></canvas>
  </div>

  <!-- Por Marketplace -->
  <div class="card" style="padding:20px;">
    <div style="font-size:0.85rem;font-weight:600;color:var(--gray-700);margin-bottom:14px;">
      <i class="fas fa-store" style="color:var(--primary)"></i> Por Canal
    </div>
    <?php if (empty($byMarketplace)): ?>
      <p style="color:var(--gray-400);font-size:13px;text-align:center;margin-top:40px;">Sem dados</p>
    <?php else: ?>
      <?php
        $totalRev = array_sum(array_column($byMarketplace, 'revenue')) ?: 1;
        foreach ($byMarketplace as $mp):
          $pct = round(($mp['revenue'] / $totalRev) * 100, 1);
      ?>
      <div style="margin-bottom:12px;">
        <div style="display:flex;justify-content:space-between;margin-bottom:4px;">
          <span style="font-size:12px;font-weight:600;color:var(--gray-700);">
            <?= htmlspecialchars(ucfirst($mp['marketplace'])) ?>
          </span>
          <span style="font-size:12px;color:var(--gray-500);"><?= $pct ?>%</span>
        </div>
        <div style="background:var(--gray-100);border-radius:4px;height:6px;">
          <div style="width:<?= $pct ?>%;background:var(--primary);border-radius:4px;height:6px;"></div>
        </div>
        <div style="font-size:11px;color:var(--gray-400);margin-top:2px;">
          <?= number_format($mp['orders']) ?> pedidos · <?= formatMoney($mp['revenue']) ?>
        </div>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<!-- =========================================
     FILTROS
========================================= -->
<div class="card" style="padding:16px 20px;margin-bottom:16px;">
  <form method="GET" action="/orders" style="display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end;">
    <!-- Período -->
    <div>
      <label style="font-size:11px;font-weight:600;color:var(--gray-500);display:block;margin-bottom:4px;">PERÍODO</label>
      <select name="period" class="form-control" style="min-width:130px;font-size:13px;" onchange="this.form.submit()">
        <option value="7"   <?= $period==='7'   ? 'selected':'' ?>>Últimos 7 dias</option>
        <option value="30"  <?= $period==='30'  ? 'selected':'' ?>>Últimos 30 dias</option>
        <option value="60"  <?= $period==='60'  ? 'selected':'' ?>>Últimos 60 dias</option>
        <option value="90"  <?= $period==='90'  ? 'selected':'' ?>>Últimos 90 dias</option>
        <option value="180" <?= $period==='180' ? 'selected':'' ?>>Últimos 180 dias</option>
        <option value="all" <?= $period==='all' ? 'selected':'' ?>>Todo período</option>
      </select>
    </div>

    <!-- Status -->
    <div>
      <label style="font-size:11px;font-weight:600;color:var(--gray-500);display:block;margin-bottom:4px;">STATUS</label>
      <select name="status" class="form-control" style="min-width:150px;font-size:13px;">
        <option value="">Todos</option>
        <?php foreach ($statuses as $s): ?>
          <option value="<?= htmlspecialchars($s) ?>" <?= $status===$s?'selected':'' ?>>
            <?= htmlspecialchars($statusLabels[$s]['label'] ?? ucfirst($s)) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <!-- Marketplace -->
    <div>
      <label style="font-size:11px;font-weight:600;color:var(--gray-500);display:block;margin-bottom:4px;">CANAL</label>
      <select name="marketplace" class="form-control" style="min-width:130px;font-size:13px;">
        <option value="">Todos</option>
        <?php foreach ($marketplaces as $m): ?>
          <option value="<?= htmlspecialchars($m) ?>" <?= $marketplace===$m?'selected':'' ?>>
            <?= htmlspecialchars(ucfirst($m)) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <!-- Busca -->
    <div style="flex:1;min-width:200px;">
      <label style="font-size:11px;font-weight:600;color:var(--gray-500);display:block;margin-bottom:4px;">BUSCAR</label>
      <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
             class="form-control" placeholder="Nº pedido ou cliente..." style="font-size:13px;">
    </div>

    <button type="submit" class="btn btn-primary btn-sm">
      <i class="fas fa-search"></i> Filtrar
    </button>
    <?php if ($search || $status || $marketplace): ?>
      <a href="/orders?period=<?= $period ?>" class="btn btn-outline btn-sm">
        <i class="fas fa-times"></i> Limpar
      </a>
    <?php endif; ?>
  </form>
</div>

<!-- =========================================
     TABELA DE PEDIDOS
========================================= -->
<div class="card">
  <div style="padding:16px 20px;border-bottom:1px solid var(--gray-100);display:flex;justify-content:space-between;align-items:center;">
    <span style="font-size:0.85rem;font-weight:600;color:var(--gray-700);">
      <i class="fas fa-list"></i>
      <?= number_format($total) ?> pedido<?= $total !== 1 ? 's' : '' ?>
      <?php if ($search || $status || $marketplace): ?>
        <span style="font-size:11px;color:var(--gray-400);font-weight:400;"> filtrados</span>
      <?php endif; ?>
    </span>
    <span style="font-size:12px;color:var(--gray-400);">
      Página <?= $page ?> de <?= $totalPages ?>
    </span>
  </div>

  <?php if (empty($orders)): ?>
    <div style="text-align:center;padding:60px 20px;">
      <i class="fas fa-inbox" style="font-size:3rem;color:var(--gray-300);display:block;margin-bottom:16px;"></i>
      <h3 style="color:var(--gray-500);margin-bottom:8px;">Nenhum pedido encontrado</h3>
      <p style="color:var(--gray-400);">Tente ajustar os filtros ou sincronize com o Bling.</p>
      <a href="/settings#bling" class="btn btn-primary" style="margin-top:12px;">
        <i class="fas fa-sync-alt"></i> Sincronizar Bling
      </a>
    </div>
  <?php else: ?>
    <div class="table-container" style="overflow-x:auto;">
      <table class="data-table" id="orders-table">
        <thead>
          <tr>
            <th style="width:110px;">Nº Pedido</th>
            <th>Cliente</th>
            <th style="width:100px;">Canal</th>
            <th style="width:90px;">Data</th>
            <th style="width:110px;text-align:right;">Valor Bruto</th>
            <th style="width:100px;text-align:right;">Taxa</th>
            <th style="width:110px;text-align:right;">Valor Líquido</th>
            <th style="width:80px;">Itens</th>
            <th style="width:120px;">Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($orders as $o):
            $st = $statusLabels[$o['status']] ?? ['label' => ucfirst($o['status']), 'color' => '#6B7280', 'bg' => '#f3f4f6'];
          ?>
          <tr style="cursor:pointer;" onclick="window.location='/orders/show?id=<?= $o['id'] ?>'">
            <td>
              <span style="font-weight:600;color:var(--primary);">#<?= htmlspecialchars($o['order_number']) ?></span>
            </td>
            <td>
              <span style="font-size:13px;color:var(--gray-800);"><?= htmlspecialchars($o['customer_name'] ?: '—') ?></span>
            </td>
            <td>
              <?= marketplaceBadge($o['marketplace'] ?? 'outro') ?>
            </td>
            <td style="font-size:12px;color:var(--gray-500);">
              <?= $o['order_date'] ? date('d/m/Y', strtotime($o['order_date'])) : '—' ?>
            </td>
            <td style="text-align:right;font-weight:600;">
              <?= formatMoney($o['total_amount']) ?>
            </td>
            <td style="text-align:right;font-size:12px;color:var(--danger);">
              <?= $o['fee_amount'] > 0 ? '-' . formatMoney($o['fee_amount']) : '—' ?>
            </td>
            <td style="text-align:right;font-weight:600;color:var(--success);">
              <?= formatMoney($o['net_amount'] ?? $o['total_amount']) ?>
            </td>
            <td style="text-align:center;">
              <?php if ($o['items_count'] > 0): ?>
                <span class="badge badge-gray"><?= $o['items_count'] ?></span>
              <?php else: ?>
                <span style="color:var(--gray-300);font-size:12px;">—</span>
              <?php endif; ?>
            </td>
            <td>
              <span class="badge" style="background:<?= $st['bg'] ?>;color:<?= $st['color'] ?>;font-size:11px;">
                <?= $st['label'] ?>
              </span>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- PAGINAÇÃO -->
    <?php if ($totalPages > 1): ?>
    <div style="display:flex;justify-content:center;align-items:center;gap:6px;padding:16px;border-top:1px solid var(--gray-100);">
      <?php
        $maxPages = 7;
        $half     = (int)floor($maxPages / 2);
        $pStart   = max(1, min($page - $half, $totalPages - $maxPages + 1));
        $pEnd     = min($totalPages, $pStart + $maxPages - 1);
      ?>

      <?php if ($page > 1): ?>
        <a href="?<?= $qsBase ?>&page=1" class="btn btn-outline btn-sm" style="font-size:12px;" title="Primeira">&laquo;</a>
        <a href="?<?= $qsBase ?>&page=<?= $page-1 ?>" class="btn btn-outline btn-sm" style="font-size:12px;">&lsaquo;</a>
      <?php endif; ?>

      <?php for ($p = $pStart; $p <= $pEnd; $p++): ?>
        <a href="?<?= $qsBase ?>&page=<?= $p ?>"
           class="btn btn-sm <?= $p === $page ? 'btn-primary' : 'btn-outline' ?>"
           style="font-size:12px;min-width:32px;">
          <?= $p ?>
        </a>
      <?php endfor; ?>

      <?php if ($page < $totalPages): ?>
        <a href="?<?= $qsBase ?>&page=<?= $page+1 ?>" class="btn btn-outline btn-sm" style="font-size:12px;">&rsaquo;</a>
        <a href="?<?= $qsBase ?>&page=<?= $totalPages ?>" class="btn btn-outline btn-sm" style="font-size:12px;" title="Última">&raquo;</a>
      <?php endif; ?>

      <span style="font-size:12px;color:var(--gray-400);margin-left:8px;">
        <?= number_format($total) ?> registros
      </span>
    </div>
    <?php endif; ?>
  <?php endif; ?>
</div>

<!-- =========================================
     GRÁFICO JS
========================================= -->
<script>
(function() {
  const ctx = document.getElementById('chart-orders');
  if (!ctx) return;

  const days = <?= json_encode(array_column($byDay, 'day')) ?>;
  const revs = <?= json_encode(array_map(fn($r) => round((float)$r['revenue'], 2), $byDay)) ?>;

  new Chart(ctx, {
    type: 'bar',
    data: {
      labels: days.map(d => {
        const [y,m,dd] = d.split('-');
        return `${dd}/${m}`;
      }),
      datasets: [{
        label: 'Receita (R$)',
        data: revs,
        backgroundColor: 'rgba(99,102,241,0.7)',
        borderRadius: 4,
        borderSkipped: false,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        y: {
          ticks: {
            callback: v => 'R$' + v.toLocaleString('pt-BR'),
            font: { size: 10 }
          },
          grid: { color: '#f3f4f6' }
        },
        x: {
          ticks: { font: { size: 10 }, maxTicksLimit: 15 },
          grid: { display: false }
        }
      }
    }
  });
})();
</script>
