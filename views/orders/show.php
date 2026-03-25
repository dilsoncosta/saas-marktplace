<?php
$pageTitle    = 'Pedido #' . htmlspecialchars($order['order_number']);
$pageSubtitle = 'Detalhes do pedido';
$pageActions  = '<a href="/orders" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> Voltar</a>';

$statusLabels = [
    'completed'  => ['label' => 'Concluído',    'color' => 'var(--success)', 'bg' => '#d1fae5'],
    'processing' => ['label' => 'Em andamento',  'color' => '#92400e',       'bg' => '#fef3c7'],
    'returned'   => ['label' => 'Devolvido',     'color' => '#dc2626',       'bg' => '#fee2e2'],
    'cancelled'  => ['label' => 'Cancelado',     'color' => '#6B7280',       'bg' => '#f3f4f6'],
    'pending'    => ['label' => 'Pendente',      'color' => '#1d4ed8',       'bg' => '#dbeafe'],
];
$st = $statusLabels[$order['status']] ?? ['label' => ucfirst($order['status']), 'color' => '#6B7280', 'bg' => '#f3f4f6'];
?>

<div style="display:grid;grid-template-columns:1fr 320px;gap:16px;align-items:start;">

  <!-- Coluna principal -->
  <div>
    <!-- Cabeçalho do Pedido -->
    <div class="card" style="padding:24px;margin-bottom:16px;">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:20px;">
        <div>
          <h2 style="font-size:1.4rem;font-weight:700;color:var(--gray-900);margin-bottom:4px;">
            Pedido #<?= htmlspecialchars($order['order_number']) ?>
          </h2>
          <p style="font-size:13px;color:var(--gray-500);">
            <?= $order['order_date'] ? date('d/m/Y', strtotime($order['order_date'])) : '—' ?>
          </p>
        </div>
        <span class="badge" style="background:<?= $st['bg'] ?>;color:<?= $st['color'] ?>;font-size:13px;padding:6px 14px;">
          <?= $st['label'] ?>
        </span>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;">
        <div>
          <div style="font-size:11px;font-weight:600;color:var(--gray-400);margin-bottom:4px;">CLIENTE</div>
          <div style="font-size:14px;font-weight:500;color:var(--gray-800);">
            <?= htmlspecialchars($order['customer_name'] ?: 'Não informado') ?>
          </div>
        </div>
        <div>
          <div style="font-size:11px;font-weight:600;color:var(--gray-400);margin-bottom:4px;">CANAL DE VENDA</div>
          <div><?= marketplaceBadge($order['marketplace'] ?? 'outro') ?></div>
        </div>
        <div>
          <div style="font-size:11px;font-weight:600;color:var(--gray-400);margin-bottom:4px;">DATA DO PEDIDO</div>
          <div style="font-size:14px;color:var(--gray-800);">
            <?= $order['order_date'] ? date('d/m/Y', strtotime($order['order_date'])) : '—' ?>
          </div>
        </div>
      </div>
    </div>

    <!-- Itens do Pedido -->
    <div class="card" style="padding:0;margin-bottom:16px;overflow:hidden;">
      <div style="padding:16px 20px;border-bottom:1px solid var(--gray-100);">
        <span style="font-size:0.85rem;font-weight:600;color:var(--gray-700);">
          <i class="fas fa-box" style="color:var(--primary)"></i> Itens do Pedido
        </span>
      </div>
      <?php if (empty($order['items'])): ?>
        <div style="padding:40px;text-align:center;color:var(--gray-400);">
          <i class="fas fa-box-open" style="font-size:2rem;margin-bottom:12px;display:block;"></i>
          Itens não disponíveis — sincronize novamente para importar detalhes.
        </div>
      <?php else: ?>
        <table class="data-table">
          <thead>
            <tr>
              <th>Produto</th>
              <th style="width:80px;">SKU</th>
              <th style="width:70px;text-align:center;">Qtd</th>
              <th style="width:110px;text-align:right;">Preço Unit.</th>
              <th style="width:70px;text-align:right;">Desc.</th>
              <th style="width:120px;text-align:right;">Total</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($order['items'] as $item):
              $total = $item['quantity'] * $item['unit_price'] - ($item['discount'] ?? 0);
            ?>
            <tr>
              <td>
                <span style="font-weight:500;color:var(--gray-800);">
                  <?= htmlspecialchars($item['product_name'] ?? 'Produto #' . $item['product_id']) ?>
                </span>
              </td>
              <td style="font-size:12px;color:var(--gray-500);"><?= htmlspecialchars($item['sku'] ?? '—') ?></td>
              <td style="text-align:center;font-weight:600;"><?= (int)$item['quantity'] ?></td>
              <td style="text-align:right;"><?= formatMoney($item['unit_price']) ?></td>
              <td style="text-align:right;color:var(--danger);font-size:12px;">
                <?= $item['discount'] > 0 ? '-' . formatMoney($item['discount']) : '—' ?>
              </td>
              <td style="text-align:right;font-weight:600;"><?= formatMoney($total) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </div>

  <!-- Coluna lateral: Resumo financeiro -->
  <div>
    <div class="card" style="padding:20px;margin-bottom:16px;">
      <div style="font-size:0.85rem;font-weight:600;color:var(--gray-700);margin-bottom:16px;padding-bottom:12px;border-bottom:1px solid var(--gray-100);">
        <i class="fas fa-receipt" style="color:var(--primary)"></i> Resumo Financeiro
      </div>

      <div style="display:flex;flex-direction:column;gap:12px;">
        <div style="display:flex;justify-content:space-between;">
          <span style="font-size:13px;color:var(--gray-600);">Valor Bruto</span>
          <span style="font-size:13px;font-weight:600;"><?= formatMoney($order['total_amount']) ?></span>
        </div>
        <?php if ($order['discount_amount'] > 0): ?>
        <div style="display:flex;justify-content:space-between;">
          <span style="font-size:13px;color:var(--gray-600);">Desconto</span>
          <span style="font-size:13px;color:var(--danger);">-<?= formatMoney($order['discount_amount']) ?></span>
        </div>
        <?php endif; ?>
        <?php if ($order['shipping_amount'] > 0): ?>
        <div style="display:flex;justify-content:space-between;">
          <span style="font-size:13px;color:var(--gray-600);">Frete</span>
          <span style="font-size:13px;"><?= formatMoney($order['shipping_amount']) ?></span>
        </div>
        <?php endif; ?>
        <?php if ($order['fee_amount'] > 0): ?>
        <div style="display:flex;justify-content:space-between;">
          <span style="font-size:13px;color:var(--gray-600);">Taxas/Comissões</span>
          <span style="font-size:13px;color:var(--danger);">-<?= formatMoney($order['fee_amount']) ?></span>
        </div>
        <?php endif; ?>
        <div style="border-top:2px solid var(--gray-200);padding-top:12px;display:flex;justify-content:space-between;">
          <span style="font-size:14px;font-weight:700;color:var(--gray-900);">Valor Líquido</span>
          <span style="font-size:16px;font-weight:700;color:var(--success);">
            <?= formatMoney($order['net_amount'] ?? $order['total_amount']) ?>
          </span>
        </div>
      </div>
    </div>

    <!-- Informações adicionais -->
    <div class="card" style="padding:20px;">
      <div style="font-size:0.85rem;font-weight:600;color:var(--gray-700);margin-bottom:16px;padding-bottom:12px;border-bottom:1px solid var(--gray-100);">
        <i class="fas fa-info-circle" style="color:var(--primary)"></i> Informações
      </div>
      <div style="display:flex;flex-direction:column;gap:10px;">
        <div>
          <div style="font-size:11px;font-weight:600;color:var(--gray-400);">ID INTERNO</div>
          <div style="font-size:13px;color:var(--gray-700);">#<?= $order['id'] ?></div>
        </div>
        <div>
          <div style="font-size:11px;font-weight:600;color:var(--gray-400);">CRIADO EM</div>
          <div style="font-size:13px;color:var(--gray-700);">
            <?= $order['created_at'] ? date('d/m/Y H:i', strtotime($order['created_at'] . ' UTC')) : '—' ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
