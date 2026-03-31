<?php
$pageTitle    = 'Dashboard';
$pageSubtitle = 'Visão geral das suas vendas em tempo real';
?>

<!-- FILTROS DE PERÍODO -->
<div class="filters-bar">
  <span style="font-size:0.8rem;font-weight:600;color:var(--gray-500);margin-right:4px;">Período:</span>
  <a href="/dashboard?period=7"  class="filter-btn <?= $period === '7'  ? 'active' : '' ?>">7 dias</a>
  <a href="/dashboard?period=30" class="filter-btn <?= $period === '30' ? 'active' : '' ?>">30 dias</a>
  <a href="/dashboard?period=90" class="filter-btn <?= $period === '90' ? 'active' : '' ?>">90 dias</a>
  <span style="display:flex;align-items:center;gap:6px;margin-left:8px;">
    <input type="date" id="startDate" value="<?= $startDate ?>" style="padding:5px 10px;border:1px solid var(--gray-300);border-radius:6px;font-size:0.8rem;" max="<?= date('Y-m-d') ?>">
    <span style="color:var(--gray-400);font-size:0.8rem;">até</span>
    <input type="date" id="endDate" value="<?= $endDate ?>" style="padding:5px 10px;border:1px solid var(--gray-300);border-radius:6px;font-size:0.8rem;" max="<?= date('Y-m-d') ?>">
    <button onclick="applyDateFilter()" class="btn btn-sm btn-secondary">Aplicar</button>
  </span>
</div>

<!-- MÉTRICAS PRINCIPAIS -->
<div class="metrics-grid">

  <!-- Hoje -->
  <div class="metric-card fade-in">
    <div class="metric-label"><i class="fas fa-sun" style="color:var(--warning)"></i> Hoje</div>
    <div class="metric-value"><?= formatMoney((float)($today['total_revenue'] ?? 0)) ?></div>
    <div class="metric-sub">
      <i class="fas fa-check-circle" style="font-size:0.7rem;color:var(--success)"></i>
      <?= formatNumber((float)($today['completed_orders'] ?? $today['total_orders'] ?? 0)) ?> atendidos
      &nbsp;·&nbsp;
      TM: <?= formatMoney((float)($today['avg_ticket'] ?? 0)) ?>
    </div>
  </div>

  <!-- Semana -->
  <div class="metric-card success fade-in">
    <div class="metric-label"><i class="fas fa-calendar-week" style="color:var(--success)"></i> Esta semana</div>
    <div class="metric-value"><?= formatMoney((float)($thisWeek['total_revenue'] ?? 0)) ?></div>
    <div class="metric-sub">
      <?= formatNumber((float)($thisWeek['completed_orders'] ?? $thisWeek['total_orders'] ?? 0)) ?> atendidos
      &nbsp;·&nbsp;
      TM: <?= formatMoney((float)($thisWeek['avg_ticket'] ?? 0)) ?>
    </div>
  </div>

  <!-- Mês -->
  <div class="metric-card info fade-in">
    <div class="metric-label"><i class="fas fa-calendar-alt" style="color:var(--info)"></i> Este mês</div>
    <div class="metric-value"><?= formatMoney((float)($thisMonth['total_revenue'] ?? 0)) ?></div>
    <div class="metric-sub">
      <?= growthIcon($monthGrowth) ?>
      &nbsp;vs mês anterior · <?= formatNumber((float)($thisMonth['completed_orders'] ?? 0)) ?> atendidos
    </div>
    <div class="progress-bar mt-8">
      <div class="progress-bar-fill" style="width: <?= min(100, $forecast['progress_pct'] ?? 0) ?>%"></div>
    </div>
    <div style="font-size:0.7rem;color:var(--gray-400);margin-top:4px"><?= $forecast['progress_pct'] ?? 0 ?>% do mês decorrido</div>
  </div>

  <!-- Previsão -->
  <div class="forecast-card fade-in">
    <div class="forecast-label">🎯 Previsão do mês</div>
    <div class="forecast-value"><?= formatMoney((float)($forecast['forecast'] ?? 0)) ?></div>
    <div style="font-size:0.78rem;opacity:0.8;">
      Média diária: <?= formatMoney((float)($forecast['avg_daily'] ?? 0)) ?>
      &nbsp;·&nbsp; Faltam <?= $forecast['days_remaining'] ?? 0 ?> dias
    </div>
    <div style="font-size:0.72rem;opacity:0.7;margin-top:4px;">
      Receita acumulada: <?= formatMoney((float)($forecast['revenue_so_far'] ?? 0)) ?>
    </div>
  </div>

  <!-- Pedidos atendidos no período -->
  <div class="metric-card fade-in">
    <div class="metric-label"><i class="fas fa-check-circle" style="color:var(--success)"></i> Atendidos (<?= $period === 'custom' ? $diffDays.'d' : $period.'d' ?>)</div>
    <div class="metric-value"><?= formatNumber((float)($comparison['current']['completed_orders'] ?? $comparison['current']['total_orders'] ?? 0)) ?></div>
    <div class="metric-sub">
      <?= growthIcon((float)($comparison['growth'] ?? 0)) ?> vs período anterior
      &nbsp;·&nbsp; <?= formatNumber((float)($comparison['current']['total_orders'] ?? 0)) ?> total
    </div>
  </div>

  <!-- Receita líquida + Ticket médio -->
  <div class="metric-card warning fade-in">
    <div class="metric-label"><i class="fas fa-tag" style="color:var(--warning)"></i> Ticket Médio</div>
    <div class="metric-value"><?= formatMoney((float)($comparison['current']['avg_ticket'] ?? 0)) ?></div>
    <div class="metric-sub">
      Receita líquida: <?= formatMoney((float)($comparison['current']['net_revenue'] ?? 0)) ?>
    </div>
  </div>

</div>

<!-- LINHA 2: GRÁFICO + MARKETPLACES -->
<div class="grid-2" style="gap:16px; margin-bottom:16px;">

  <!-- Gráfico de Faturamento -->
  <div class="card" style="grid-column: span 2 / auto">
    <div class="chart-header">
      <div>
        <div class="card-title">📈 Faturamento diário</div>
        <div style="font-size:0.78rem;color:var(--gray-500)">Receita bruta × quantidade de pedidos</div>
      </div>
      <div class="d-flex gap-8">
        <span style="font-size:0.75rem;color:var(--primary);font-weight:600;display:flex;align-items:center;gap:4px">
          <span style="width:12px;height:3px;background:var(--primary);display:inline-block;border-radius:2px"></span> Receita
        </span>
        <span style="font-size:0.75rem;color:var(--success);font-weight:600;display:flex;align-items:center;gap:4px">
          <span style="width:12px;height:3px;background:var(--success);display:inline-block;border-radius:2px"></span> Pedidos
        </span>
      </div>
    </div>
    <div class="chart-container" style="height:240px">
      <canvas id="revenueChart"></canvas>
    </div>
  </div>

</div>

<div class="grid-2" style="gap:16px;margin-bottom:16px;">

  <!-- Marketplaces -->
  <div class="card">
    <div class="card-title">🛒 Por Marketplace</div>
    <?php if (empty($byMarket)): ?>
      <div class="empty-state" style="padding:24px">
        <p>Sem dados no período</p>
      </div>
    <?php else: ?>
      <?php
        $maxRev = max(array_column($byMarket, 'revenue'));
        $colors = ['mercadolivre'=>'#FFE600','shopee'=>'#EE4D2D','amazon'=>'#FF9900','magalu'=>'#0086FF','americanas'=>'#E63027','manual'=>'#6B7280','outro'=>'#9CA3AF'];
      ?>
      <?php foreach ($byMarket as $m): ?>
        <?php $pct = $maxRev > 0 ? ($m['revenue'] / $maxRev * 100) : 0; ?>
        <div class="market-item">
          <span class="market-dot" style="background:<?= $colors[$m['marketplace']] ?? '#9CA3AF' ?>"></span>
          <div style="flex:1">
            <div style="display:flex;justify-content:space-between;margin-bottom:4px;">
              <span style="font-size:0.8rem;font-weight:600;color:var(--gray-700)"><?= ucfirst($m['marketplace']) ?></span>
              <span style="font-size:0.8rem;font-weight:700;color:var(--gray-900)"><?= formatMoney((float)$m['revenue']) ?></span>
            </div>
            <div class="progress-bar">
              <div class="progress-bar-fill" style="width:<?= $pct ?>%;background:<?= $colors[$m['marketplace']] ?? 'var(--primary)' ?>"></div>
            </div>
            <div style="font-size:0.7rem;color:var(--gray-400);margin-top:3px"><?= $m['total_orders'] ?> pedidos · TM <?= formatMoney((float)$m['avg_ticket']) ?></div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- Últimos Pedidos -->
  <div class="card">
    <div class="card-title">🕐 Últimos Pedidos</div>
    <?php if (empty($recentOrders)): ?>
      <div class="empty-state" style="padding:24px"><p>Nenhum pedido encontrado</p></div>
    <?php else: ?>
      <div class="table-container">
        <table class="data-table">
          <thead>
            <tr>
              <th>Pedido</th>
              <th>Marketplace</th>
              <th class="text-right">Valor</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentOrders as $o): ?>
            <tr>
              <td>
                <div style="font-weight:600;font-size:0.8rem"><?= htmlspecialchars($o['order_number']) ?></div>
                <div style="font-size:0.72rem;color:var(--gray-400)"><?= date('d/m H:i', strtotime(($o['created_at'] ?? $o['order_date']) . (strlen($o['created_at'] ?? '') > 10 ? ' UTC' : ''))) ?></div>
              </td>
              <td><?= marketplaceBadge($o['marketplace']) ?></td>
              <td class="text-right" style="font-weight:700"><?= formatMoney((float)$o['total_amount']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

</div>

<script>
// Dados do gráfico
const chartData = {
  labels:  <?= json_encode(array_column($dailyChart, 'day')) ?>,
  revenue: <?= json_encode(array_map(fn($d) => round($d['revenue'], 2), $dailyChart)) ?>,
  orders:  <?= json_encode(array_map(fn($d) => (int)$d['total_orders'], $dailyChart)) ?>,
};

// Formatar datas para exibição
const labels = chartData.labels.map(d => {
  const [y, m, day] = d.split('-');
  return `${day}/${m}`;
});

const ctx = document.getElementById('revenueChart').getContext('2d');
const revenueChart = new Chart(ctx, {
  type: 'line',
  data: {
    labels,
    datasets: [
      {
        label: 'Receita (R$)',
        data: chartData.revenue,
        borderColor: '#2563EB',
        backgroundColor: 'rgba(37,99,235,0.06)',
        borderWidth: 2,
        fill: true,
        tension: 0.4,
        pointBackgroundColor: '#2563EB',
        pointRadius: chartData.labels.length > 30 ? 0 : 3,
        pointHoverRadius: 5,
        yAxisID: 'y',
      },
      {
        label: 'Pedidos',
        data: chartData.orders,
        borderColor: '#10B981',
        backgroundColor: 'transparent',
        borderWidth: 2,
        fill: false,
        tension: 0.4,
        pointBackgroundColor: '#10B981',
        pointRadius: chartData.labels.length > 30 ? 0 : 3,
        pointHoverRadius: 5,
        yAxisID: 'y1',
        borderDash: [5, 3],
      }
    ]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    interaction: { mode: 'index', intersect: false },
    plugins: {
      legend: { display: false },
      tooltip: {
        callbacks: {
          label: (ctx) => {
            if (ctx.datasetIndex === 0) return ` R$ ${ctx.parsed.y.toLocaleString('pt-BR', {minimumFractionDigits:2})}`;
            return ` ${ctx.parsed.y} pedidos`;
          }
        }
      }
    },
    scales: {
      x: {
        grid: { display: false },
        ticks: { font: { size: 11 }, color: '#9CA3AF', maxTicksLimit: 12 }
      },
      y: {
        position: 'left',
        grid: { color: '#F3F4F6' },
        ticks: {
          font: { size: 11 }, color: '#9CA3AF',
          callback: v => 'R$ ' + (v >= 1000 ? (v/1000).toFixed(1) + 'k' : v)
        }
      },
      y1: {
        position: 'right',
        grid: { drawOnChartArea: false },
        ticks: { font: { size: 11 }, color: '#10B981' }
      }
    }
  }
});

function applyDateFilter() {
  const start = document.getElementById('startDate').value;
  const end   = document.getElementById('endDate').value;
  if (start && end) window.location.href = `/dashboard?period=custom&start=${start}&end=${end}`;
}
</script>
