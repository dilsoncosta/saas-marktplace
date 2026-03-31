<?php
$pageTitle    = 'Clientes';
$pageSubtitle = 'Cadastro e histórico de clientes';
?>

<!-- RESUMO -->
<div class="metrics-grid mb-16">
  <div class="metric-card fade-in">
    <div class="metric-label"><i class="fas fa-users" style="color:var(--primary)"></i> Total de Clientes</div>
    <div class="metric-value"><?= number_format((int)($summary['total_customers'] ?? 0), 0, ',', '.') ?></div>
    <div class="metric-sub"><?= number_format((int)($summary['active_30d'] ?? 0)) ?> ativos nos últimos 30 dias</div>
  </div>
  <div class="metric-card success fade-in">
    <div class="metric-label"><i class="fas fa-dollar-sign" style="color:var(--success)"></i> Receita Total</div>
    <div class="metric-value"><?= formatMoney((float)($summary['total_revenue'] ?? 0)) ?></div>
    <div class="metric-sub">de todos os clientes</div>
  </div>
  <div class="metric-card fade-in">
    <div class="metric-label"><i class="fas fa-receipt" style="color:var(--info)"></i> Ticket Médio</div>
    <div class="metric-value"><?= formatMoney((float)($summary['avg_ticket'] ?? 0)) ?></div>
    <div class="metric-sub">por pedido</div>
  </div>
  <div class="metric-card fade-in">
    <div class="metric-label"><i class="fas fa-search" style="color:var(--gray-400)"></i> Resultados</div>
    <div class="metric-value"><?= number_format($total, 0, ',', '.') ?></div>
    <div class="metric-sub"><?= ($search || $inactive) ? 'correspondentes ao filtro' : 'clientes cadastrados' ?></div>
  </div>
</div>

<!-- FILTROS DE INATIVIDADE -->
<div class="filters-bar mb-16" style="flex-wrap:wrap;gap:8px;">
  <span style="font-size:0.8rem;font-weight:600;color:var(--gray-500);">Clientes sem pedidos há:</span>
  <a href="/customers?search=<?= urlencode($search) ?>&order=<?= $orderBy ?>"
     class="filter-btn <?= $inactive === '' ? 'active' : '' ?>">
    Todos (<?= number_format((int)($summary['total_customers'] ?? 0)) ?>)
  </a>
  <a href="/customers?search=<?= urlencode($search) ?>&order=<?= $orderBy ?>&inactive=15"
     class="filter-btn <?= $inactive === '15' ? 'active' : '' ?>" style="<?= $inactive === '15' ? '' : 'border-color:var(--warning);color:var(--warning)' ?>">
    +15 dias (<?= number_format((int)($inactivity['inactive_15'] ?? 0)) ?>)
  </a>
  <a href="/customers?search=<?= urlencode($search) ?>&order=<?= $orderBy ?>&inactive=30"
     class="filter-btn <?= $inactive === '30' ? 'active' : '' ?>" style="<?= $inactive === '30' ? '' : 'border-color:var(--danger);color:var(--danger)' ?>">
    +30 dias (<?= number_format((int)($inactivity['inactive_30'] ?? 0)) ?>)
  </a>
  <a href="/customers?search=<?= urlencode($search) ?>&order=<?= $orderBy ?>&inactive=60"
     class="filter-btn <?= $inactive === '60' ? 'active' : '' ?>" style="<?= $inactive === '60' ? '' : 'border-color:#7c3aed;color:#7c3aed' ?>">
    +60 dias (<?= number_format((int)($inactivity['inactive_60'] ?? 0)) ?>)
  </a>
</div>

<!-- BARRA DE AÇÕES -->
<div class="card mb-16" style="padding:14px 16px;">
  <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
    <!-- Busca -->
    <form method="GET" action="/customers" style="display:flex;gap:8px;flex:1;min-width:240px;">
      <input type="hidden" name="inactive" value="<?= htmlspecialchars($inactive) ?>">
      <input type="hidden" name="order" value="<?= htmlspecialchars($orderBy) ?>">
      <div style="position:relative;flex:1;">
        <i class="fas fa-search" style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--gray-400);font-size:0.8rem;"></i>
        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
               placeholder="Buscar por nome, e-mail, telefone ou documento..."
               style="padding:8px 10px 8px 32px;border:1px solid var(--gray-300);border-radius:8px;font-size:0.85rem;width:100%;outline:none;"
               onfocus="this.style.borderColor='var(--primary)'" onblur="this.style.borderColor='var(--gray-300)'">
      </div>
      <button type="submit" class="btn btn-secondary btn-sm">Buscar</button>
      <?php if ($search || $inactive): ?>
        <a href="/customers" class="btn btn-sm" style="background:var(--gray-100);color:var(--gray-600);">✕ Limpar</a>
      <?php endif; ?>
    </form>

    <!-- Ordenação -->
    <div style="display:flex;align-items:center;gap:6px;font-size:0.82rem;color:var(--gray-500);">
      <span>Ordenar:</span>
      <?php
      $ordersMap = ['name' => 'Nome', 'total_orders' => 'Pedidos', 'total_spent' => 'Receita', 'last_order_date' => 'Último pedido'];
      foreach ($ordersMap as $k => $label): ?>
        <a href="?search=<?= urlencode($search) ?>&order=<?= $k ?>&inactive=<?= urlencode($inactive) ?>"
           style="padding:4px 10px;border-radius:6px;font-size:0.78rem;font-weight:600;text-decoration:none;
                  background:<?= $orderBy === $k ? 'var(--primary)' : 'var(--gray-100)' ?>;
                  color:<?= $orderBy === $k ? '#fff' : 'var(--gray-600)' ?>;">
          <?= $label ?>
        </a>
      <?php endforeach; ?>
    </div>

    <!-- Novo cliente -->
    <button onclick="openCreateModal()" class="btn btn-primary btn-sm">
      <i class="fas fa-plus"></i> Novo Cliente
    </button>
  </div>
</div>

<!-- TABELA -->
<div class="card">
  <?php if (empty($customers)): ?>
    <div class="empty-state">
      <i class="fas fa-users" style="font-size:2.5rem;color:var(--gray-300)"></i>
      <h3>Nenhum cliente encontrado</h3>
      <p><?= ($search || $inactive) ? 'Tente outros filtros.' : 'Importe pedidos do Bling ou cadastre manualmente.' ?></p>
      <button onclick="openCreateModal()" class="btn btn-primary">
        <i class="fas fa-plus"></i> Cadastrar Cliente
      </button>
    </div>
  <?php else: ?>
    <div class="table-container">
      <table class="data-table">
        <thead>
          <tr>
            <th>Cliente</th>
            <th>Contato</th>
            <th class="text-right">Pedidos</th>
            <th class="text-right">Total Gasto</th>
            <th class="text-right">Ticket Médio</th>
            <th>Último Pedido</th>
            <th style="width:80px;text-align:center">Ações</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($customers as $c): ?>
          <?php
            $lastDate = $c['last_order_date'] ? strtotime($c['last_order_date']) : null;
            $daysAgo  = $lastDate ? (int)floor((time() - $lastDate) / 86400) : null;
            $rowStyle = '';
            if ($daysAgo === null || $daysAgo > 60) $rowStyle = 'background:#fdf4ff;';
            elseif ($daysAgo > 30) $rowStyle = 'background:#fff7ed;';
          ?>
          <tr style="<?= $rowStyle ?>">
            <td>
              <a href="/customers/show?id=<?= $c['id'] ?>" style="font-weight:600;color:var(--primary);text-decoration:none;">
                <?= htmlspecialchars($c['name']) ?>
              </a>
              <?php if ($c['city']): ?>
                <div style="font-size:0.72rem;color:var(--gray-400)">
                  <i class="fas fa-map-marker-alt"></i>
                  <?= htmlspecialchars($c['city']) ?><?= $c['state'] ? '/' . htmlspecialchars($c['state']) : '' ?>
                </div>
              <?php endif; ?>
            </td>
            <td>
              <?php if ($c['email']): ?>
                <div style="font-size:0.8rem;color:var(--gray-600)">
                  <i class="fas fa-envelope" style="font-size:0.72rem;color:var(--gray-400)"></i>
                  <?= htmlspecialchars($c['email']) ?>
                </div>
              <?php endif; ?>
              <?php if ($c['phone']): ?>
                <div style="font-size:0.8rem;color:var(--gray-600)">
                  <i class="fas fa-phone" style="font-size:0.72rem;color:var(--gray-400)"></i>
                  <?= htmlspecialchars($c['phone']) ?>
                </div>
              <?php endif; ?>
              <?php if (!$c['email'] && !$c['phone']): ?>
                <span style="color:var(--gray-300);font-size:0.8rem;">—</span>
              <?php endif; ?>
            </td>
            <td class="text-right fw-700"><?= (int)$c['total_orders'] ?></td>
            <td class="text-right fw-700"><?= formatMoney((float)$c['total_spent']) ?></td>
            <td class="text-right"><?= formatMoney((float)$c['avg_ticket']) ?></td>
            <td>
              <?php if ($c['last_order_date']): ?>
                <?php
                  $badge = '';
                  if ($daysAgo > 60)     $badge = '<span style="font-size:0.68rem;background:#f3e8ff;color:#7c3aed;border-radius:4px;padding:1px 5px;margin-left:4px;">+60d</span>';
                  elseif ($daysAgo > 30) $badge = '<span style="font-size:0.68rem;background:#fff3cd;color:#92400e;border-radius:4px;padding:1px 5px;margin-left:4px;">+30d</span>';
                  elseif ($daysAgo > 15) $badge = '<span style="font-size:0.68rem;background:#fef3c7;color:#b45309;border-radius:4px;padding:1px 5px;margin-left:4px;">+15d</span>';
                ?>
                <span style="font-size:0.82rem;"><?= date('d/m/Y', strtotime($c['last_order_date'])) ?></span>
                <?= $badge ?>
              <?php else: ?>
                <span style="color:var(--gray-300)">Nunca</span>
              <?php endif; ?>
            </td>
            <td style="text-align:center">
              <div style="display:flex;gap:6px;justify-content:center;">
                <a href="/customers/show?id=<?= $c['id'] ?>" class="btn btn-sm"
                   style="padding:4px 8px;font-size:0.75rem;background:var(--primary);color:#fff;"
                   title="Ver detalhes">
                  <i class="fas fa-eye"></i>
                </a>
                <button onclick="openEditModal(<?= htmlspecialchars(json_encode($c)) ?>)"
                        class="btn btn-sm" style="padding:4px 8px;font-size:0.75rem;" title="Editar">
                  <i class="fas fa-pencil-alt"></i>
                </button>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?= paginationHtml($page, $totalPages, $total, '/customers', ['search' => $search, 'order' => $orderBy, 'inactive' => $inactive]) ?>
  <?php endif; ?>
</div>

<!-- ========== MODAL CRIAR ========== -->
<div id="modal-create" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:9999;overflow-y:auto;">
  <div style="background:#fff;max-width:560px;margin:40px auto;border-radius:12px;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,.25);">
    <div style="padding:18px 20px;border-bottom:1px solid var(--gray-100);display:flex;justify-content:space-between;align-items:center;">
      <span style="font-weight:700;font-size:1rem;">Novo Cliente</span>
      <button onclick="closeModal('modal-create')" style="background:none;border:none;font-size:1.3rem;cursor:pointer;color:var(--gray-400);">&times;</button>
    </div>
    <form id="form-create" onsubmit="submitCreate(event)" style="padding:20px;">
      <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
      <?= customerFormFields() ?>
      <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:16px;">
        <button type="button" onclick="closeModal('modal-create')" class="btn btn-sm" style="background:var(--gray-100);color:var(--gray-600);">Cancelar</button>
        <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-save"></i> Salvar</button>
      </div>
    </form>
  </div>
</div>

<!-- ========== MODAL EDITAR ========== -->
<div id="modal-edit" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:9999;overflow-y:auto;">
  <div style="background:#fff;max-width:560px;margin:40px auto;border-radius:12px;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,.25);">
    <div style="padding:18px 20px;border-bottom:1px solid var(--gray-100);display:flex;justify-content:space-between;align-items:center;">
      <span style="font-weight:700;font-size:1rem;">Editar Cliente</span>
      <button onclick="closeModal('modal-edit')" style="background:none;border:none;font-size:1.3rem;cursor:pointer;color:var(--gray-400);">&times;</button>
    </div>
    <form id="form-edit" onsubmit="submitEdit(event)" style="padding:20px;">
      <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
      <input type="hidden" name="id" id="edit-id">
      <?= customerFormFields('edit-') ?>
      <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:16px;">
        <button type="button" onclick="closeModal('modal-edit')" class="btn btn-sm" style="background:var(--gray-100);color:var(--gray-600);">Cancelar</button>
        <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-save"></i> Atualizar</button>
      </div>
    </form>
  </div>
</div>

<?php function customerFormFields(string $prefix = '') { ?>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
  <div style="grid-column:1/-1;">
    <label class="form-label">Nome *</label>
    <input type="text" name="name" id="<?= $prefix ?>name" class="form-control" required placeholder="Nome completo">
  </div>
  <div>
    <label class="form-label">E-mail</label>
    <input type="email" name="email" id="<?= $prefix ?>email" class="form-control" placeholder="email@exemplo.com">
  </div>
  <div>
    <label class="form-label">Telefone</label>
    <input type="text" name="phone" id="<?= $prefix ?>phone" class="form-control" placeholder="(11) 99999-9999">
  </div>
  <div>
    <label class="form-label">CPF / CNPJ</label>
    <input type="text" name="document" id="<?= $prefix ?>document" class="form-control" placeholder="000.000.000-00">
  </div>
  <div>
    <label class="form-label">Estado</label>
    <select name="state" id="<?= $prefix ?>state" class="form-control">
      <option value="">Selecione...</option>
      <?php foreach (['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'] as $uf): ?>
        <option value="<?= $uf ?>"><?= $uf ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div>
    <label class="form-label">Cidade</label>
    <input type="text" name="city" id="<?= $prefix ?>city" class="form-control" placeholder="Cidade">
  </div>
  <div style="grid-column:1/-1;">
    <label class="form-label">Endereço</label>
    <input type="text" name="address" id="<?= $prefix ?>address" class="form-control" placeholder="Rua, número, bairro">
  </div>
  <div style="grid-column:1/-1;">
    <label class="form-label">Observações</label>
    <textarea name="notes" id="<?= $prefix ?>notes" class="form-control" rows="2" placeholder="Anotações internas sobre o cliente"></textarea>
  </div>
</div>
<?php } ?>

<script>
function openCreateModal() {
  document.getElementById('form-create').reset();
  document.getElementById('modal-create').style.display = 'block';
}
function openEditModal(c) {
  document.getElementById('edit-id').value       = c.id;
  document.getElementById('edit-name').value     = c.name || '';
  document.getElementById('edit-email').value    = c.email || '';
  document.getElementById('edit-phone').value    = c.phone || '';
  document.getElementById('edit-document').value = c.document || '';
  document.getElementById('edit-address').value  = c.address || '';
  document.getElementById('edit-city').value     = c.city || '';
  document.getElementById('edit-state').value    = c.state || '';
  document.getElementById('edit-notes').value    = c.notes || '';
  document.getElementById('modal-edit').style.display = 'block';
}
function closeModal(id) {
  document.getElementById(id).style.display = 'none';
}
document.querySelectorAll('[id^="modal-"]').forEach(m => {
  m.addEventListener('click', e => { if (e.target === m) closeModal(m.id); });
});

async function submitCreate(e) {
  e.preventDefault();
  const btn = e.target.querySelector('[type=submit]');
  btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Salvando...';
  const fd = new FormData(e.target);
  const res = await fetch('/customers/create', { method: 'POST', body: fd });
  const data = await res.json();
  if (data.success) { location.reload(); }
  else { alert(data.error || 'Erro ao salvar'); btn.disabled = false; btn.innerHTML = '<i class="fas fa-save"></i> Salvar'; }
}
async function submitEdit(e) {
  e.preventDefault();
  const btn = e.target.querySelector('[type=submit]');
  btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Salvando...';
  const fd = new FormData(e.target);
  const res = await fetch('/customers/update', { method: 'POST', body: fd });
  const data = await res.json();
  if (data.success) { location.reload(); }
  else { alert(data.error || 'Erro ao atualizar'); btn.disabled = false; btn.innerHTML = '<i class="fas fa-save"></i> Atualizar'; }
}
</script>
