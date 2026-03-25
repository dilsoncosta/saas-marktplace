<?php
$pageTitle = 'Produtos';
$totalActive   = 0;
$totalInactive = 0;
$totalValue    = 0.0;
$totalZeroStock = 0;
foreach ($products as $p) {
    if ($p['status'] === 'active')   $totalActive++;
    else                             $totalInactive++;
    $totalValue += (float)$p['stock_quantity'] * (float)$p['cost_price'];
    if ((int)$p['stock_quantity'] === 0) $totalZeroStock++;
}
ob_start();
?>

<!-- HEADER — full width, fora de qualquer container -->
<div class="page-header" style="padding:0;margin-bottom:20px;">
  <div>
    <h1 class="page-title"><i class="fas fa-box"></i> Produtos</h1>
    <p class="page-subtitle">Gerencie seu catálogo de produtos</p>
  </div>
  <div class="page-actions">
    <button class="btn btn-primary" onclick="openModal('modal-create')">
      <i class="fas fa-plus"></i> Novo Produto
    </button>
    <a href="/settings#bling" class="btn btn-secondary">
      <i class="fas fa-plug"></i> Importar do Bling
    </a>
  </div>
</div>

<!-- MÉTRICAS DO BANCO -->
<div class="metrics-grid mb-16">
  <div class="metric-card fade-in">
    <div class="metric-label"><i class="fas fa-box" style="color:var(--primary)"></i> Total de Produtos</div>
    <div class="metric-value"><?= number_format(count($products)) ?></div>
    <div class="metric-sub"><?= $totalActive ?> ativos · <?= $totalInactive ?> inativos</div>
  </div>
  <div class="metric-card <?= $totalZeroStock > 0 ? 'danger' : 'success' ?> fade-in">
    <div class="metric-label"><i class="fas fa-exclamation-triangle" style="color:var(--danger)"></i> Sem Estoque</div>
    <div class="metric-value" style="color:<?= $totalZeroStock > 0 ? 'var(--danger)' : 'var(--success)' ?>">
      <?= $totalZeroStock ?>
    </div>
    <div class="metric-sub">produtos com estoque zerado</div>
  </div>
  <div class="metric-card fade-in">
    <div class="metric-label"><i class="fas fa-dollar-sign" style="color:var(--success)"></i> Valor em Estoque</div>
    <div class="metric-value"><?= formatMoney($totalValue) ?></div>
    <div class="metric-sub">custo total do inventário</div>
  </div>
  <div class="metric-card info fade-in">
    <div class="metric-label"><i class="fas fa-tags" style="color:var(--info)"></i> Categorias</div>
    <div class="metric-value">
      <?= count(array_unique(array_filter(array_column($products, 'category')))) ?>
    </div>
    <div class="metric-sub">categorias distintas</div>
  </div>
</div>

<!-- BARRA DE BUSCA + FILTROS -->
<div class="filters-bar" style="justify-content:space-between;flex-wrap:wrap;gap:10px;">
  <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
    <div class="search-box">
      <i class="fas fa-search search-icon"></i>
      <input type="text" id="search-input" placeholder="Buscar por nome, SKU ou categoria..."
             oninput="filterTable()" class="form-control" style="padding-left:32px;width:280px;">
    </div>
    <select id="filter-status" onchange="filterTable()" class="form-control" style="width:140px;height:36px;">
      <option value="">Todos os status</option>
      <option value="active">Ativos</option>
      <option value="inactive">Inativos</option>
      <option value="discontinued">Descontinuados</option>
    </select>
    <select id="filter-stock" onchange="filterTable()" class="form-control" style="width:160px;height:36px;">
      <option value="">Qualquer estoque</option>
      <option value="zero">Sem estoque</option>
      <option value="low">Estoque baixo (≤5)</option>
      <option value="ok">Estoque OK (&gt;5)</option>
    </select>
  </div>
  <div style="display:flex;align-items:center;gap:8px;">
    <span id="filter-count" style="font-size:12px;color:var(--gray-500)"></span>
    <a href="/settings#bling" class="btn btn-sm btn-outline">
      <i class="fas fa-sync-alt"></i> Importar do Bling
    </a>
  </div>
</div>

<!-- TABELA 100% BANCO -->
<div class="card">
  <?php if (empty($products)): ?>
    <div class="empty-state" style="padding:60px 20px;text-align:center;">
      <i class="fas fa-box-open" style="font-size:3rem;color:var(--gray-300);margin-bottom:16px;display:block;"></i>
      <h3 style="color:var(--gray-600);margin-bottom:8px;">Nenhum produto cadastrado</h3>
      <p style="color:var(--gray-400);margin-bottom:20px;">Adicione produtos manualmente ou importe do Bling ERP.</p>
      <div style="display:flex;gap:10px;justify-content:center;">
        <button class="btn btn-primary" onclick="openModal('modal-create')">
          <i class="fas fa-plus"></i> Novo Produto
        </button>
        <a href="/settings#bling" class="btn btn-outline">
          <i class="fas fa-sync-alt"></i> Importar do Bling
        </a>
      </div>
    </div>
  <?php else: ?>
  <div class="table-container">
    <table class="data-table" id="products-table">
      <thead>
        <tr>
          <th style="width:48px;"></th>
          <th onclick="sortTable(1)" style="cursor:pointer;" title="Clique para ordenar">
            Produto <i class="fas fa-sort" style="font-size:10px;opacity:0.4"></i>
          </th>
          <th onclick="sortTable(2)" style="cursor:pointer;text-align:right;" title="Clique para ordenar">
            Estoque <i class="fas fa-sort" style="font-size:10px;opacity:0.4"></i>
          </th>
          <th class="text-right" onclick="sortTable(3)" style="cursor:pointer;" title="Clique para ordenar">
            Preço Custo <i class="fas fa-sort" style="font-size:10px;opacity:0.4"></i>
          </th>
          <th class="text-right" onclick="sortTable(4)" style="cursor:pointer;" title="Clique para ordenar">
            Preço Venda <i class="fas fa-sort" style="font-size:10px;opacity:0.4"></i>
          </th>
          <th class="text-right">Margem</th>
          <th>Categoria</th>
          <th>Status</th>
          <th style="width:80px;text-align:center;">Ações</th>
        </tr>
      </thead>
      <tbody id="products-tbody">
        <?php foreach ($products as $p):
          $margin = (float)$p['sale_price'] > 0
            ? round((((float)$p['sale_price'] - (float)$p['cost_price']) / (float)$p['sale_price']) * 100, 1)
            : 0;
          $marginClass = $margin < 0 ? 'text-danger' : ($margin < 20 ? 'text-warning' : 'text-success');
          $stockClass  = (int)$p['stock_quantity'] <= 0 ? 'danger'
                       : ((int)$p['stock_quantity'] <= 5 ? 'warning' : 'ok');
        ?>
        <tr data-status="<?= $p['status'] ?>"
            data-stock="<?= $stockClass ?>"
            data-search="<?= strtolower(htmlspecialchars($p['name'] . ' ' . $p['sku'] . ' ' . $p['category'])) ?>">

          <td style="text-align:center;">
            <div style="width:36px;height:36px;background:var(--primary-50);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:0.7rem;font-weight:700;color:var(--primary);">
              <?= strtoupper(substr($p['name'], 0, 2)) ?>
            </div>
          </td>

          <td>
            <div style="font-weight:600;color:var(--gray-800)"><?= htmlspecialchars($p['name']) ?></div>
            <div style="font-size:0.72rem;color:var(--gray-400)">
              SKU: <span style="font-family:monospace;color:var(--gray-500)"><?= htmlspecialchars($p['sku']) ?></span>
            </div>
          </td>

          <td class="text-right">
            <?php if ((int)$p['stock_quantity'] <= 0): ?>
              <span class="badge badge-danger">Zerado</span>
            <?php elseif ((int)$p['stock_quantity'] <= 5): ?>
              <span class="badge badge-warning"><?= number_format($p['stock_quantity']) ?> un</span>
            <?php else: ?>
              <span style="font-weight:600;"><?= number_format($p['stock_quantity']) ?> un</span>
            <?php endif; ?>
          </td>

          <td class="text-right">
            <?= (float)$p['cost_price'] > 0 ? formatMoney((float)$p['cost_price']) : '<span style="color:var(--gray-300)">—</span>' ?>
          </td>

          <td class="text-right fw-700">
            <?= (float)$p['sale_price'] > 0 ? formatMoney((float)$p['sale_price']) : '<span style="color:var(--gray-300)">—</span>' ?>
          </td>

          <td class="text-right">
            <?php if ((float)$p['cost_price'] > 0 && (float)$p['sale_price'] > 0): ?>
              <span class="<?= $marginClass ?>" style="font-weight:600;font-size:0.82rem;"><?= $margin ?>%</span>
            <?php else: ?>
              <span style="color:var(--gray-300)">—</span>
            <?php endif; ?>
          </td>

          <td>
            <?php if (!empty($p['category'])): ?>
              <span class="badge badge-gray" style="font-size:0.7rem;"><?= htmlspecialchars($p['category']) ?></span>
            <?php else: ?>
              <span style="color:var(--gray-300);font-size:0.78rem;">—</span>
            <?php endif; ?>
          </td>

          <td>
            <?php if ($p['status'] === 'active'): ?>
              <span class="badge badge-success"><i class="fas fa-circle" style="font-size:6px;"></i> Ativo</span>
            <?php elseif ($p['status'] === 'inactive'): ?>
              <span class="badge badge-gray">Inativo</span>
            <?php else: ?>
              <span class="badge" style="background:#f3f4f6;color:#6b7280;">Descont.</span>
            <?php endif; ?>
          </td>

          <td style="text-align:center;">
            <button class="btn-icon" title="Editar produto"
              onclick="openEdit(<?= htmlspecialchars(json_encode([
                'id'             => $p['id'],
                'name'           => $p['name'],
                'sku'            => $p['sku'],
                'category'       => $p['category'] ?? '',
                'cost_price'     => $p['cost_price'],
                'sale_price'     => $p['sale_price'],
                'stock_quantity' => $p['stock_quantity'],
                'status'         => $p['status'],
              ])) ?>)">
              <i class="fas fa-pencil-alt"></i>
            </button>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div style="padding:12px 16px;border-top:1px solid var(--gray-100);font-size:0.78rem;color:var(--gray-400);display:flex;justify-content:space-between;align-items:center;">
    <span id="table-count"><?= count($products) ?> produtos no total</span>
    <span>Última atualização: <?= date('d/m/Y H:i') ?></span>
  </div>
  <?php endif; ?>
</div>

<!-- ============================================ -->
<!-- MODAL: CRIAR PRODUTO                         -->
<!-- ============================================ -->
<div id="modal-create" class="modal-overlay" style="display:none;">
  <div class="modal-box">
    <div class="modal-header">
      <span class="modal-title"><i class="fas fa-plus-circle text-primary"></i> Novo Produto</span>
      <button class="modal-close" onclick="closeModal('modal-create')">&times;</button>
    </div>
    <form id="form-create" onsubmit="submitCreate(event)">
      <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
      <div class="modal-body">
        <div class="form-row-2">
          <div class="form-group">
            <label class="form-label">SKU <span class="required">*</span></label>
            <input type="text" name="sku" class="form-control" placeholder="Ex: PROD-001" required maxlength="100">
            <span class="form-hint">Código único do produto</span>
          </div>
          <div class="form-group">
            <label class="form-label">Nome <span class="required">*</span></label>
            <input type="text" name="name" class="form-control" placeholder="Nome do produto" required maxlength="255">
          </div>
        </div>
        <div class="form-row-2">
          <div class="form-group">
            <label class="form-label">Preço de Custo (R$)</label>
            <input type="number" name="cost_price" class="form-control" placeholder="0,00"
                   step="0.01" min="0" value="0">
          </div>
          <div class="form-group">
            <label class="form-label">Preço de Venda (R$)</label>
            <input type="number" name="sale_price" class="form-control" placeholder="0,00"
                   step="0.01" min="0" value="0">
          </div>
        </div>
        <div class="form-row-2">
          <div class="form-group">
            <label class="form-label">Estoque Inicial</label>
            <input type="number" name="stock_quantity" class="form-control" placeholder="0"
                   step="1" min="0" value="0">
          </div>
          <div class="form-group">
            <label class="form-label">Categoria</label>
            <input type="text" name="category" class="form-control" placeholder="Ex: Eletrônicos" maxlength="100">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Marketplace Principal</label>
          <select name="marketplace" class="form-control">
            <option value="all">Todos / Geral</option>
            <option value="mercadolivre">Mercado Livre</option>
            <option value="shopee">Shopee</option>
            <option value="amazon">Amazon</option>
            <option value="magalu">Magalu</option>
            <option value="americanas">Americanas</option>
            <option value="manual">Manual / Loja Própria</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('modal-create')">Cancelar</button>
        <button type="submit" class="btn btn-primary" id="btn-create-submit">
          <i class="fas fa-save"></i> Salvar Produto
        </button>
      </div>
    </form>
  </div>
</div>

<!-- ============================================ -->
<!-- MODAL: EDITAR PRODUTO                        -->
<!-- ============================================ -->
<div id="modal-edit" class="modal-overlay" style="display:none;">
  <div class="modal-box">
    <div class="modal-header">
      <span class="modal-title"><i class="fas fa-pencil-alt text-primary"></i> Editar Produto</span>
      <button class="modal-close" onclick="closeModal('modal-edit')">&times;</button>
    </div>
    <form id="form-edit" onsubmit="submitEdit(event)">
      <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
      <input type="hidden" name="id" id="edit-id">
      <div class="modal-body">
        <div class="form-group" style="background:var(--gray-50);padding:8px 12px;border-radius:8px;margin-bottom:12px;">
          <span style="font-size:0.75rem;color:var(--gray-500);">SKU:</span>
          <span id="edit-sku-display" style="font-weight:600;font-family:monospace;margin-left:6px;"></span>
        </div>
        <div class="form-group">
          <label class="form-label">Nome <span class="required">*</span></label>
          <input type="text" name="name" id="edit-name" class="form-control" required maxlength="255">
        </div>
        <div class="form-row-2">
          <div class="form-group">
            <label class="form-label">Preço de Custo (R$)</label>
            <input type="number" name="cost_price" id="edit-cost" class="form-control" step="0.01" min="0">
          </div>
          <div class="form-group">
            <label class="form-label">Preço de Venda (R$)</label>
            <input type="number" name="sale_price" id="edit-price" class="form-control" step="0.01" min="0">
          </div>
        </div>
        <div class="form-row-2">
          <div class="form-group">
            <label class="form-label">Estoque Atual</label>
            <input type="number" name="stock_quantity" id="edit-stock" class="form-control" step="1" min="0">
          </div>
          <div class="form-group">
            <label class="form-label">Categoria</label>
            <input type="text" name="category" id="edit-category" class="form-control" maxlength="100">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Status</label>
          <select name="status" id="edit-status" class="form-control">
            <option value="active">Ativo</option>
            <option value="inactive">Inativo</option>
            <option value="discontinued">Descontinuado</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('modal-edit')">Cancelar</button>
        <button type="submit" class="btn btn-primary" id="btn-edit-submit">
          <i class="fas fa-save"></i> Salvar Alterações
        </button>
      </div>
    </form>
  </div>
</div>

<!-- ESTILOS DA PÁGINA -->
<style>
.page-title  { font-size:1.4rem;font-weight:700;color:var(--gray-900);margin:0 0 4px; }
.page-subtitle { font-size:0.82rem;color:var(--gray-500);margin:0; }
.page-actions { display:flex;gap:8px; }

.search-box { position:relative;display:flex;align-items:center; }
.search-icon { position:absolute;left:10px;color:var(--gray-400);font-size:12px;pointer-events:none; }

.btn-icon { background:transparent;border:1px solid var(--gray-200);border-radius:6px;padding:6px 8px;cursor:pointer;color:var(--gray-500);transition:all 0.15s; }
.btn-icon:hover { background:var(--primary-50);border-color:var(--primary);color:var(--primary); }

.form-row-2 { display:grid;grid-template-columns:1fr 1fr;gap:12px; }
.required { color:var(--danger);margin-left:2px; }
.form-hint { font-size:11px;color:var(--gray-400);margin-top:3px;display:block; }

/* Modal */
.modal-overlay { position:fixed;inset:0;background:rgba(0,0,0,0.45);z-index:1000;display:flex;align-items:center;justify-content:center;padding:20px; }
.modal-box { background:#fff;border-radius:16px;width:100%;max-width:520px;box-shadow:var(--shadow-lg);animation:modalIn 0.2s ease; }
@keyframes modalIn { from{transform:scale(0.95);opacity:0} to{transform:scale(1);opacity:1} }
.modal-header { display:flex;justify-content:space-between;align-items:center;padding:20px 24px 0; }
.modal-title { font-size:1rem;font-weight:700;color:var(--gray-800); }
.modal-close { background:none;border:none;font-size:1.4rem;cursor:pointer;color:var(--gray-400);padding:4px;line-height:1; }
.modal-close:hover { color:var(--gray-700); }
.modal-body { padding:20px 24px; }
.modal-footer { padding:0 24px 20px;display:flex;justify-content:flex-end;gap:10px; }

.badge-success { background:var(--success-light);color:var(--success); }
.badge-danger  { background:var(--danger-light);color:var(--danger); }
.badge-warning { background:var(--warning-light);color:var(--warning); }
.badge-gray    { background:var(--gray-100);color:var(--gray-600); }
.badge-info    { background:rgba(99,102,241,0.1);color:var(--info); }
.text-danger   { color:var(--danger) !important; }
.text-warning  { color:var(--warning) !important; }
.text-success  { color:var(--success) !important; }
.fw-600 { font-weight:600; }
.fw-700 { font-weight:700; }
.mb-16 { margin-bottom:16px; }
</style>

<script>
const CSRF = '<?= $csrf ?>';

// ============================================
// FILTRO + BUSCA em tempo real
// ============================================
function filterTable() {
  const search  = document.getElementById('search-input').value.toLowerCase().trim();
  const status  = document.getElementById('filter-status').value;
  const stock   = document.getElementById('filter-stock').value;
  const rows    = document.querySelectorAll('#products-tbody tr');
  let visible   = 0;

  rows.forEach(row => {
    const rowSearch = row.dataset.search || '';
    const rowStatus = row.dataset.status || '';
    const rowStock  = row.dataset.stock  || '';

    const matchSearch = !search || rowSearch.includes(search);
    const matchStatus = !status || rowStatus === status;
    const matchStock  = !stock  || rowStock  === stock;

    const show = matchSearch && matchStatus && matchStock;
    row.style.display = show ? '' : 'none';
    if (show) visible++;
  });

  const countEl = document.getElementById('filter-count');
  const tableEl = document.getElementById('table-count');
  const total   = rows.length;
  if (countEl) countEl.textContent = visible < total ? `${visible} de ${total} produtos` : '';
  if (tableEl) tableEl.textContent = `${visible} produto${visible !== 1 ? 's' : ''} exibido${visible !== 1 ? 's' : ''}`;
}

// ============================================
// ORDENAÇÃO da tabela
// ============================================
let sortDir = {};
function sortTable(colIndex) {
  const tbody = document.getElementById('products-tbody');
  const rows  = Array.from(tbody.querySelectorAll('tr'));
  const dir   = sortDir[colIndex] === 'asc' ? 'desc' : 'asc';
  sortDir     = {};
  sortDir[colIndex] = dir;

  rows.sort((a, b) => {
    const aCell = a.cells[colIndex]?.textContent.trim() || '';
    const bCell = b.cells[colIndex]?.textContent.trim() || '';
    const aNum  = parseFloat(aCell.replace(/[^\d,.-]/g, '').replace(',', '.'));
    const bNum  = parseFloat(bCell.replace(/[^\d,.-]/g, '').replace(',', '.'));
    const aVal  = isNaN(aNum) ? aCell.toLowerCase() : aNum;
    const bVal  = isNaN(bNum) ? bCell.toLowerCase() : bNum;
    if (aVal < bVal) return dir === 'asc' ? -1 : 1;
    if (aVal > bVal) return dir === 'asc' ? 1 : -1;
    return 0;
  });

  rows.forEach(row => tbody.appendChild(row));
}

// ============================================
// MODAIS
// ============================================
function openModal(id) {
  document.getElementById(id).style.display = 'flex';
  document.body.style.overflow = 'hidden';
}

function closeModal(id) {
  document.getElementById(id).style.display = 'none';
  document.body.style.overflow = '';
  // Limpar form
  const form = document.querySelector(`#${id} form`);
  if (form) form.reset();
}

// Fechar ao clicar fora
document.querySelectorAll('.modal-overlay').forEach(overlay => {
  overlay.addEventListener('click', e => {
    if (e.target === overlay) closeModal(overlay.id);
  });
});

// Fechar com ESC
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') {
    document.querySelectorAll('.modal-overlay[style*="flex"]').forEach(m => closeModal(m.id));
  }
});

// ============================================
// ABRIR MODAL DE EDIÇÃO com dados do produto
// ============================================
function openEdit(product) {
  document.getElementById('edit-id').value           = product.id;
  document.getElementById('edit-sku-display').textContent = product.sku;
  document.getElementById('edit-name').value          = product.name;
  document.getElementById('edit-cost').value          = product.cost_price;
  document.getElementById('edit-price').value         = product.sale_price;
  document.getElementById('edit-stock').value         = product.stock_quantity;
  document.getElementById('edit-category').value      = product.category;
  document.getElementById('edit-status').value        = product.status;
  openModal('modal-edit');
}

// ============================================
// CRIAR PRODUTO (AJAX)
// ============================================
async function submitCreate(e) {
  e.preventDefault();
  const btn  = document.getElementById('btn-create-submit');
  const form = document.getElementById('form-create');
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Salvando...';

  try {
    const res  = await fetch('/products/create', { method:'POST', body: new FormData(form) });
    const data = await res.json();

    if (data.success) {
      showToast('Produto criado com sucesso!', 'success');
      setTimeout(() => location.reload(), 800);
    } else {
      showToast(data.error || 'Erro ao criar produto.', 'error');
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-save"></i> Salvar Produto';
    }
  } catch (err) {
    showToast('Erro de conexão.', 'error');
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-save"></i> Salvar Produto';
  }
}

// ============================================
// EDITAR PRODUTO (AJAX)
// ============================================
async function submitEdit(e) {
  e.preventDefault();
  const btn  = document.getElementById('btn-edit-submit');
  const form = document.getElementById('form-edit');
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Salvando...';

  try {
    const res  = await fetch('/products/update', { method:'POST', body: new FormData(form) });
    const data = await res.json();

    if (data.success) {
      showToast('Produto atualizado!', 'success');
      setTimeout(() => location.reload(), 800);
    } else {
      showToast(data.error || 'Erro ao atualizar.', 'error');
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-save"></i> Salvar Alterações';
    }
  } catch (err) {
    showToast('Erro de conexão.', 'error');
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-save"></i> Salvar Alterações';
  }
}

// ============================================
// TOAST de notificação
// ============================================
function showToast(msg, type = 'success') {
  const colors = { success: '#10B981', error: '#EF4444', info: '#2563EB' };
  const toast  = document.createElement('div');
  toast.style.cssText = `
    position:fixed;bottom:24px;right:24px;z-index:9999;
    background:${colors[type]};color:#fff;
    padding:12px 20px;border-radius:10px;
    font-size:14px;font-weight:500;
    box-shadow:0 8px 24px rgba(0,0,0,0.2);
    animation:slideUp 0.3s ease;
    display:flex;align-items:center;gap:8px;
    max-width:340px;
  `;
  const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
  toast.innerHTML = `<i class="fas ${icon}"></i> ${msg}`;
  document.body.appendChild(toast);
  setTimeout(() => { toast.style.opacity='0';toast.style.transform='translateY(10px)';toast.style.transition='all 0.3s'; }, 2500);
  setTimeout(() => toast.remove(), 2800);
}

// Inicializar contagem ao carregar
document.addEventListener('DOMContentLoaded', () => filterTable());
</script>

<?php
$pageContent = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>
