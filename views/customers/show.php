<?php
$pageTitle    = 'Cliente: ' . htmlspecialchars($customer['name']);
$pageSubtitle = 'Histórico de pedidos e informações do cliente';

$statusLabels = [
    'completed'  => ['label' => 'Concluído',    'color' => 'var(--success)', 'bg' => '#d1fae5'],
    'processing' => ['label' => 'Em andamento',  'color' => '#92400e',       'bg' => '#fef3c7'],
    'returned'   => ['label' => 'Devolvido',     'color' => '#dc2626',       'bg' => '#fee2e2'],
    'cancelled'  => ['label' => 'Cancelado',     'color' => '#6B7280',       'bg' => '#f3f4f6'],
    'pending'    => ['label' => 'Pendente',      'color' => '#1d4ed8',       'bg' => '#dbeafe'],
];
?>

<!-- VOLTAR -->
<div style="margin-bottom:16px;">
  <a href="/customers" style="color:var(--gray-500);font-size:0.85rem;text-decoration:none;">
    <i class="fas fa-arrow-left"></i> Voltar para Clientes
  </a>
</div>

<div style="display:grid;grid-template-columns:340px 1fr;gap:20px;align-items:start;">

  <!-- PAINEL ESQUERDO: INFO DO CLIENTE -->
  <div>

    <!-- Card principal -->
    <div class="card mb-16">
      <div style="padding:20px;border-bottom:1px solid var(--gray-100);">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;">
          <div>
            <div style="width:52px;height:52px;border-radius:50%;background:var(--primary);color:#fff;display:flex;align-items:center;justify-content:center;font-size:1.4rem;font-weight:700;margin-bottom:12px;">
              <?= mb_strtoupper(mb_substr($customer['name'], 0, 1)) ?>
            </div>
            <h2 style="margin:0;font-size:1.1rem;font-weight:700;color:var(--gray-900)"><?= htmlspecialchars($customer['name']) ?></h2>
            <?php if ($customer['city']): ?>
              <div style="font-size:0.8rem;color:var(--gray-500);margin-top:4px;">
                <i class="fas fa-map-marker-alt"></i>
                <?= htmlspecialchars($customer['city']) ?><?= $customer['state'] ? '/' . htmlspecialchars($customer['state']) : '' ?>
              </div>
            <?php endif; ?>
          </div>
          <button onclick="openEditModal()" class="btn btn-sm" title="Editar">
            <i class="fas fa-pencil-alt"></i>
          </button>
        </div>
      </div>

      <!-- Contato -->
      <div style="padding:16px 20px;border-bottom:1px solid var(--gray-100);">
        <div style="font-size:0.72rem;font-weight:700;color:var(--gray-400);text-transform:uppercase;letter-spacing:.5px;margin-bottom:10px;">Contato</div>
        <?php if ($customer['email']): ?>
          <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;font-size:0.85rem;">
            <i class="fas fa-envelope" style="color:var(--gray-400);width:16px;"></i>
            <a href="mailto:<?= htmlspecialchars($customer['email']) ?>" style="color:var(--primary);"><?= htmlspecialchars($customer['email']) ?></a>
          </div>
        <?php endif; ?>
        <?php if ($customer['phone']): ?>
          <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;font-size:0.85rem;">
            <i class="fas fa-phone" style="color:var(--gray-400);width:16px;"></i>
            <span><?= htmlspecialchars($customer['phone']) ?></span>
          </div>
        <?php endif; ?>
        <?php if ($customer['document']): ?>
          <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;font-size:0.85rem;">
            <i class="fas fa-id-card" style="color:var(--gray-400);width:16px;"></i>
            <span><?= htmlspecialchars($customer['document']) ?></span>
          </div>
        <?php endif; ?>
        <?php if ($customer['address']): ?>
          <div style="display:flex;align-items:center;gap:8px;font-size:0.85rem;">
            <i class="fas fa-home" style="color:var(--gray-400);width:16px;"></i>
            <span><?= htmlspecialchars($customer['address']) ?></span>
          </div>
        <?php endif; ?>
        <?php if (!$customer['email'] && !$customer['phone'] && !$customer['document'] && !$customer['address']): ?>
          <span style="color:var(--gray-300);font-size:0.85rem;">Nenhuma informação de contato</span>
        <?php endif; ?>
      </div>

      <!-- Notas -->
      <?php if ($customer['notes']): ?>
      <div style="padding:16px 20px;border-bottom:1px solid var(--gray-100);">
        <div style="font-size:0.72rem;font-weight:700;color:var(--gray-400);text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px;">Observações</div>
        <p style="margin:0;font-size:0.85rem;color:var(--gray-600);line-height:1.5;"><?= nl2br(htmlspecialchars($customer['notes'])) ?></p>
      </div>
      <?php endif; ?>

      <!-- Cadastro -->
      <div style="padding:12px 20px;">
        <div style="font-size:0.72rem;color:var(--gray-400);">
          Cliente desde <?= date('d/m/Y', strtotime($customer['created_at'] . ' UTC')) ?>
        </div>
      </div>
    </div>

    <!-- KPIs -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
      <div class="metric-card fade-in" style="padding:14px;">
        <div class="metric-label" style="font-size:0.72rem;"><i class="fas fa-shopping-cart" style="color:var(--primary)"></i> Pedidos</div>
        <div class="metric-value" style="font-size:1.5rem;"><?= (int)$customer['total_orders'] ?></div>
        <div class="metric-sub" style="font-size:0.7rem;"><?= (int)$customer['cancelled_orders'] ?> cancelados</div>
      </div>
      <div class="metric-card success fade-in" style="padding:14px;">
        <div class="metric-label" style="font-size:0.72rem;"><i class="fas fa-dollar-sign" style="color:var(--success)"></i> Total Gasto</div>
        <div class="metric-value" style="font-size:1.1rem;"><?= formatMoney((float)$customer['total_spent']) ?></div>
        <div class="metric-sub" style="font-size:0.7rem;">TM: <?= formatMoney((float)$customer['avg_ticket']) ?></div>
      </div>
    </div>

    <?php if ($customer['last_order_date']): ?>
    <div class="card" style="padding:12px 16px;margin-top:12px;">
      <div style="font-size:0.72rem;color:var(--gray-400);margin-bottom:4px;">Último pedido</div>
      <div style="font-weight:600;font-size:0.9rem;"><?= date('d/m/Y', strtotime($customer['last_order_date'])) ?></div>
    </div>
    <?php endif; ?>

  </div>

  <!-- PAINEL DIREITO: PEDIDOS -->
  <div>
    <div class="card">
      <div style="padding:16px 20px;border-bottom:1px solid var(--gray-100);display:flex;justify-content:space-between;align-items:center;">
        <span class="card-title" style="margin:0;">Histórico de Pedidos</span>
        <span style="font-size:12px;color:var(--gray-400);"><?= $totalOrders ?> pedido(s)</span>
      </div>

      <?php if (empty($orders)): ?>
        <div class="empty-state" style="padding:40px;">
          <i class="fas fa-shopping-cart" style="font-size:2rem;color:var(--gray-300)"></i>
          <p>Nenhum pedido encontrado para este cliente</p>
        </div>
      <?php else: ?>
        <div class="table-container">
          <table class="data-table">
            <thead>
              <tr>
                <th>Pedido</th>
                <th>Data</th>
                <th>Marketplace</th>
                <th>Itens</th>
                <th class="text-right">Valor</th>
                <th>Status</th>
                <th style="text-align:center">Ver</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($orders as $o):
                $st = $statusLabels[$o['status']] ?? ['label' => ucfirst($o['status']), 'color' => '#6B7280', 'bg' => '#f3f4f6'];
              ?>
              <tr>
                <td>
                  <span style="font-weight:600;font-size:0.85rem;"><?= htmlspecialchars($o['order_number'] ?? '#' . $o['id']) ?></span>
                </td>
                <td style="font-size:0.82rem;">
                  <?= $o['order_date'] ? date('d/m/Y', strtotime($o['order_date'])) : '—' ?>
                </td>
                <td><?= marketplaceBadge($o['marketplace'] ?? 'manual') ?></td>
                <td>
                  <span class="badge badge-gray"><?= (int)$o['items_count'] ?></span>
                </td>
                <td class="text-right fw-700"><?= formatMoney((float)$o['total_amount']) ?></td>
                <td>
                  <span class="badge" style="background:<?= $st['bg'] ?>;color:<?= $st['color'] ?>;font-size:11px;">
                    <?= $st['label'] ?>
                  </span>
                </td>
                <td style="text-align:center;">
                  <a href="/orders/show?id=<?= $o['id'] ?>" class="btn btn-sm"
                     style="padding:4px 8px;font-size:0.72rem;background:var(--gray-100);color:var(--gray-700);">
                    <i class="fas fa-eye"></i>
                  </a>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <!-- Paginação -->
        <?php if ($totalPages > 1): ?>
        <div style="padding:12px 20px;display:flex;justify-content:center;gap:6px;">
          <?php for ($p = 1; $p <= $totalPages; $p++): ?>
            <a href="?id=<?= $customer['id'] ?>&opage=<?= $p ?>"
               style="padding:5px 10px;border-radius:6px;font-size:0.8rem;text-decoration:none;
                      background:<?= $p === $orderPage ? 'var(--primary)' : 'var(--gray-100)' ?>;
                      color:<?= $p === $orderPage ? '#fff' : 'var(--gray-600)' ?>;">
              <?= $p ?>
            </a>
          <?php endfor; ?>
        </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>

</div>

<!-- MODAL EDITAR -->
<div id="modal-edit" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:9999;overflow-y:auto;">
  <div style="background:#fff;max-width:560px;margin:40px auto;border-radius:12px;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,.25);">
    <div style="padding:18px 20px;border-bottom:1px solid var(--gray-100);display:flex;justify-content:space-between;align-items:center;">
      <span style="font-weight:700;font-size:1rem;">Editar Cliente</span>
      <button onclick="document.getElementById('modal-edit').style.display='none'" style="background:none;border:none;font-size:1.3rem;cursor:pointer;color:var(--gray-400);">&times;</button>
    </div>
    <form onsubmit="submitEdit(event)" style="padding:20px;">
      <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
      <input type="hidden" name="id" value="<?= $customer['id'] ?>">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div style="grid-column:1/-1;">
          <label class="form-label">Nome *</label>
          <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($customer['name']) ?>">
        </div>
        <div>
          <label class="form-label">E-mail</label>
          <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($customer['email'] ?? '') ?>">
        </div>
        <div>
          <label class="form-label">Telefone</label>
          <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($customer['phone'] ?? '') ?>">
        </div>
        <div>
          <label class="form-label">CPF / CNPJ</label>
          <input type="text" name="document" class="form-control" value="<?= htmlspecialchars($customer['document'] ?? '') ?>">
        </div>
        <div>
          <label class="form-label">Estado</label>
          <select name="state" class="form-control">
            <option value="">Selecione...</option>
            <?php foreach (['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'] as $uf): ?>
              <option value="<?= $uf ?>" <?= ($customer['state'] ?? '') === $uf ? 'selected' : '' ?>><?= $uf ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="form-label">Cidade</label>
          <input type="text" name="city" class="form-control" value="<?= htmlspecialchars($customer['city'] ?? '') ?>">
        </div>
        <div style="grid-column:1/-1;">
          <label class="form-label">Endereço</label>
          <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($customer['address'] ?? '') ?>">
        </div>
        <div style="grid-column:1/-1;">
          <label class="form-label">Observações</label>
          <textarea name="notes" class="form-control" rows="2"><?= htmlspecialchars($customer['notes'] ?? '') ?></textarea>
        </div>
      </div>
      <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:16px;">
        <button type="button" onclick="document.getElementById('modal-edit').style.display='none'" class="btn btn-sm" style="background:var(--gray-100);color:var(--gray-600);">Cancelar</button>
        <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-save"></i> Atualizar</button>
      </div>
    </form>
  </div>
</div>

<script>
function openEditModal() {
  document.getElementById('modal-edit').style.display = 'block';
}
document.getElementById('modal-edit').addEventListener('click', e => {
  if (e.target === document.getElementById('modal-edit')) document.getElementById('modal-edit').style.display = 'none';
});
async function submitEdit(e) {
  e.preventDefault();
  const btn = e.target.querySelector('[type=submit]');
  btn.disabled = true;
  const fd = new FormData(e.target);
  const res = await fetch('/customers/update', { method: 'POST', body: fd });
  const data = await res.json();
  if (data.success) { location.reload(); }
  else { alert(data.error || 'Erro ao atualizar'); btn.disabled = false; }
}
</script>
