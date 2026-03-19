<?php
// ============================================
// View: Integração Bling
// ============================================
$pageTitle = 'Integração Bling';
$isConnected   = $integration && $integration['status'] === 'active';
$isPending     = $integration && $integration['status'] === 'pending';
$isError       = $integration && $integration['status'] === 'error';
$isDisconnected = $integration && $integration['status'] === 'disconnected';
ob_start();
?>

<div class="page-header">
  <div>
    <h1 class="page-title">
      <img src="/assets/images/bling-logo.svg" alt="Bling" style="height:28px;vertical-align:middle;margin-right:10px;" onerror="this.style.display='none'">
      Integração Bling ERP
    </h1>
    <p class="page-subtitle">Sincronize pedidos e produtos do Bling automaticamente</p>
  </div>
  <div class="page-actions">
    <a href="/integrations/bling/status" class="btn btn-sm btn-outline" id="btn-refresh-status" title="Verificar status">
      <i class="fas fa-sync-alt"></i>
    </a>
  </div>
</div>

<?php if ($error): ?>
  <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
  <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<!-- STATUS CARD -->
<div class="cards-grid cards-grid-2" style="margin-bottom:24px;">

  <!-- Status da Integração -->
  <div class="card">
    <div class="card-header">
      <span class="card-title">Status da Conexão</span>
      <?php if ($isConnected): ?>
        <span class="badge badge-success"><i class="fas fa-circle" style="font-size:8px;"></i> Conectado</span>
      <?php elseif ($isPending): ?>
        <span class="badge badge-warning"><i class="fas fa-clock" style="font-size:8px;"></i> Pendente</span>
      <?php elseif ($isError): ?>
        <span class="badge badge-danger"><i class="fas fa-exclamation-circle" style="font-size:8px;"></i> Erro</span>
      <?php else: ?>
        <span class="badge badge-gray"><i class="fas fa-minus-circle" style="font-size:8px;"></i> Desconectado</span>
      <?php endif; ?>
    </div>
    <div class="card-body">
      <?php if ($isConnected): ?>
        <div class="integration-info">
          <div class="info-row">
            <span class="info-label"><i class="fas fa-shopping-cart"></i> Pedidos importados</span>
            <span class="info-value text-primary"><?= number_format($integration['sync_orders_total'] ?? 0) ?></span>
          </div>
          <div class="info-row">
            <span class="info-label"><i class="fas fa-box"></i> Produtos importados</span>
            <span class="info-value text-primary"><?= number_format($integration['sync_products_total'] ?? 0) ?></span>
          </div>
          <?php if (!empty($integration['last_sync_at'])): ?>
          <div class="info-row">
            <span class="info-label"><i class="fas fa-clock"></i> Última sincronização</span>
            <span class="info-value"><?= date('d/m/Y H:i', strtotime($integration['last_sync_at'])) ?></span>
          </div>
          <?php endif; ?>
          <?php if (!empty($integration['last_sync_orders'])): ?>
          <div class="info-row">
            <span class="info-label"><i class="fas fa-calendar-check"></i> Pedidos sincronizados em</span>
            <span class="info-value"><?= date('d/m/Y H:i', strtotime($integration['last_sync_orders'])) ?></span>
          </div>
          <?php endif; ?>
        </div>

        <!-- Ações rápidas -->
        <div class="btn-group mt-12" style="margin-top:16px;">
          <button class="btn btn-primary btn-sm" id="btn-sync-full" onclick="syncBling('full')">
            <i class="fas fa-sync-alt"></i> Sincronizar Tudo
          </button>
          <button class="btn btn-outline btn-sm" onclick="syncBling('orders')">
            <i class="fas fa-shopping-cart"></i> Só Pedidos
          </button>
          <button class="btn btn-outline btn-sm" onclick="syncBling('products')">
            <i class="fas fa-box"></i> Só Produtos
          </button>
        </div>

        <!-- Sincronizar pedidos por data -->
        <form method="POST" action="/integrations/bling/sync-orders" style="margin-top:16px;" class="sync-form">
          <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
          <div class="form-row">
            <div class="form-group" style="flex:1;margin:0;">
              <label class="form-label">Sincronizar desde</label>
              <input type="date" name="data_inicio" class="form-control form-control-sm"
                     value="<?= date('Y-m-d', strtotime('-30 days')) ?>"
                     max="<?= date('Y-m-d') ?>">
            </div>
            <div style="display:flex;align-items:flex-end;">
              <button type="submit" class="btn btn-secondary btn-sm">
                <i class="fas fa-calendar-alt"></i> Importar
              </button>
            </div>
          </div>
        </form>

      <?php elseif ($isError): ?>
        <div class="alert alert-error" style="margin-bottom:16px;">
          <i class="fas fa-exclamation-triangle"></i>
          <?= htmlspecialchars($integration['error_message'] ?? 'Erro desconhecido') ?>
        </div>
        <a href="/integrations/bling/connect" class="btn btn-primary btn-sm">
          <i class="fas fa-redo"></i> Reconectar
        </a>

      <?php elseif ($isPending): ?>
        <p class="text-muted" style="margin-bottom:16px;">Credenciais configuradas. Clique para autorizar o acesso ao Bling.</p>
        <a href="/integrations/bling/connect" class="btn btn-primary">
          <i class="fas fa-link"></i> Conectar ao Bling
        </a>

      <?php else: ?>
        <p class="text-muted">Configure suas credenciais do Bling para iniciar a integração.</p>
      <?php endif; ?>

      <!-- Desconectar -->
      <?php if ($integration && $isConnected): ?>
      <div style="margin-top:16px;padding-top:16px;border-top:1px solid var(--gray-200);">
        <form method="POST" action="/integrations/bling/disconnect" onsubmit="return confirm('Deseja mesmo desconectar o Bling? Os dados importados serão mantidos.')">
          <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
          <button type="submit" class="btn btn-sm" style="color:var(--danger);background:transparent;border:1px solid var(--danger);">
            <i class="fas fa-unlink"></i> Desconectar
          </button>
        </form>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Configurar Credenciais -->
  <div class="card">
    <div class="card-header">
      <span class="card-title">Configurar Credenciais</span>
      <a href="https://developer.bling.com.br/aplicativos" target="_blank" class="btn btn-sm btn-outline">
        <i class="fas fa-external-link-alt"></i> Criar App Bling
      </a>
    </div>
    <div class="card-body">
      <div class="bling-howto" style="margin-bottom:20px;">
        <h4 style="font-size:13px;font-weight:600;color:var(--gray-700);margin-bottom:8px;">
          <i class="fas fa-info-circle text-primary"></i> Como obter as credenciais
        </h4>
        <ol class="howto-list">
          <li>Acesse <strong>developer.bling.com.br</strong></li>
          <li>Faça login com sua conta Bling</li>
          <li>Vá em <strong>Aplicativos → Novo Aplicativo</strong></li>
          <li>Configure a URL de callback: <br>
            <code class="url-code"><?= htmlspecialchars(APP_URL) ?>/integrations/bling/callback</code>
          </li>
          <li>Copie o <strong>Client ID</strong> e <strong>Client Secret</strong></li>
        </ol>
      </div>

      <form method="POST" action="/integrations/bling/save" id="form-credentials">
        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">

        <div class="form-group">
          <label class="form-label">Client ID <span class="required">*</span></label>
          <input type="text" name="client_id" class="form-control"
                 value="<?= htmlspecialchars($integration['client_id'] ?? '') ?>"
                 placeholder="Ex: 12345678901234567890"
                 autocomplete="off" required>
          <span class="form-hint">Identificador público do seu app Bling</span>
        </div>

        <div class="form-group" style="margin-top:12px;">
          <label class="form-label">Client Secret <span class="required">*</span></label>
          <div class="input-with-toggle">
            <input type="password" name="client_secret" id="client-secret" class="form-control"
                   value="<?= htmlspecialchars($integration['client_secret'] ?? '') ?>"
                   placeholder="••••••••••••••••••••••••••••••••"
                   autocomplete="new-password" required>
            <button type="button" class="input-toggle-btn" onclick="toggleSecret()" title="Mostrar/ocultar">
              <i class="fas fa-eye" id="secret-eye"></i>
            </button>
          </div>
          <span class="form-hint">Mantenha em segredo — nunca compartilhe</span>
        </div>

        <div style="display:flex;gap:8px;margin-top:16px;">
          <button type="submit" class="btn btn-primary">
            <i class="fas fa-save"></i> Salvar Credenciais
          </button>
          <?php if ($isPending || $isError || $isDisconnected): ?>
          <a href="/integrations/bling/connect" class="btn btn-success">
            <i class="fas fa-link"></i> Conectar Agora
          </a>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- SYNC PROGRESS (aparece durante sincronização) -->
<div id="sync-progress" class="card" style="display:none;margin-bottom:24px;">
  <div class="card-body" style="text-align:center;padding:32px;">
    <div class="spinner-large" style="margin:0 auto 16px;"></div>
    <p class="text-primary" style="font-weight:600;font-size:16px;" id="sync-status-text">Sincronizando...</p>
    <p class="text-muted" id="sync-detail-text">Aguarde enquanto importamos os dados do Bling</p>
    <div id="sync-results" style="margin-top:16px;display:none;"></div>
  </div>
</div>

<!-- LOGS DE SINCRONIZAÇÃO -->
<?php if (!empty($logs)): ?>
<div class="card">
  <div class="card-header">
    <span class="card-title">Histórico de Sincronizações</span>
    <span class="badge badge-gray"><?= count($logs) ?> registros</span>
  </div>
  <div class="card-body p-0">
    <div class="data-table-wrapper">
      <table class="data-table">
        <thead>
          <tr>
            <th>Tipo</th>
            <th>Início</th>
            <th>Duração</th>
            <th>Status</th>
            <th>Processados</th>
            <th>Criados</th>
            <th>Atualizados</th>
            <th>Detalhes</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($logs as $log): ?>
          <?php
            $startTs = strtotime($log['started_at']);
            $endTs   = !empty($log['finished_at']) ? strtotime($log['finished_at']) : null;
            $duration = $endTs ? ($endTs - $startTs) . 's' : '—';
          ?>
          <tr>
            <td>
              <?php if ($log['type'] === 'orders'): ?>
                <span class="badge badge-info"><i class="fas fa-shopping-cart"></i> Pedidos</span>
              <?php else: ?>
                <span class="badge badge-purple"><i class="fas fa-box"></i> Produtos</span>
              <?php endif; ?>
            </td>
            <td class="text-sm"><?= date('d/m/Y H:i:s', strtotime($log['started_at'])) ?></td>
            <td class="text-sm text-muted"><?= $duration ?></td>
            <td>
              <?php if ($log['status'] === 'success'): ?>
                <span class="badge badge-success"><i class="fas fa-check"></i> Sucesso</span>
              <?php elseif ($log['status'] === 'running'): ?>
                <span class="badge badge-warning"><i class="fas fa-spinner fa-spin"></i> Rodando</span>
              <?php else: ?>
                <span class="badge badge-danger"><i class="fas fa-times"></i> Erro</span>
              <?php endif; ?>
            </td>
            <td class="text-center"><?= number_format($log['records_processed'] ?? 0) ?></td>
            <td class="text-center text-success"><?= number_format($log['records_created'] ?? 0) ?></td>
            <td class="text-center text-primary"><?= number_format($log['records_updated'] ?? 0) ?></td>
            <td class="text-sm text-muted">
              <?php if (!empty($log['error_message'])): ?>
                <span title="<?= htmlspecialchars($log['error_message']) ?>" style="cursor:help;color:var(--danger);">
                  <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars(substr($log['error_message'], 0, 60)) ?>...
                </span>
              <?php elseif ($log['records_skipped'] > 0): ?>
                <span class="text-warning"><?= $log['records_skipped'] ?> ignorados</span>
              <?php else: ?>
                <span class="text-success"><i class="fas fa-check"></i> OK</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- GUIA COMPLETO -->
<div class="card" style="margin-top:24px;">
  <div class="card-header" onclick="toggleGuia()" style="cursor:pointer;">
    <span class="card-title"><i class="fas fa-book text-primary"></i> Guia de Configuração Completo</span>
    <i class="fas fa-chevron-down" id="guia-arrow" style="transition:transform 0.2s;"></i>
  </div>
  <div class="card-body" id="guia-content" style="display:none;">
    <div class="guide-grid">
      <div class="guide-step">
        <div class="step-num">1</div>
        <div class="step-content">
          <h4>Criar Aplicativo no Bling</h4>
          <p>Acesse <a href="https://developer.bling.com.br/aplicativos" target="_blank">developer.bling.com.br</a>, faça login e crie um novo aplicativo.</p>
        </div>
      </div>
      <div class="guide-step">
        <div class="step-num">2</div>
        <div class="step-content">
          <h4>Configurar URL de Callback</h4>
          <p>No campo <strong>URL de Redirecionamento</strong> do app Bling, use exatamente:</p>
          <code class="url-code"><?= htmlspecialchars(APP_URL) ?>/integrations/bling/callback</code>
        </div>
      </div>
      <div class="guide-step">
        <div class="step-num">3</div>
        <div class="step-content">
          <h4>Copiar as Credenciais</h4>
          <p>Copie o <strong>Client ID</strong> e <strong>Client Secret</strong> exibidos na tela do app Bling e cole nos campos acima.</p>
        </div>
      </div>
      <div class="guide-step">
        <div class="step-num">4</div>
        <div class="step-content">
          <h4>Autorizar o Acesso</h4>
          <p>Clique em <strong>Salvar Credenciais</strong> e depois em <strong>Conectar ao Bling</strong>. Você será redirecionado para a página de autorização do Bling.</p>
        </div>
      </div>
      <div class="guide-step">
        <div class="step-num">5</div>
        <div class="step-content">
          <h4>Sincronizar Dados</h4>
          <p>Após a autorização, clique em <strong>Sincronizar Tudo</strong> para importar seus produtos e pedidos.</p>
        </div>
      </div>
      <div class="guide-step">
        <div class="step-num">6</div>
        <div class="step-content">
          <h4>Sincronização Automática</h4>
          <p>Configure um <strong>cron job</strong> para sincronização automática diária:</p>
          <code class="url-code">0 * * * * curl -X POST <?= htmlspecialchars(APP_URL) ?>/integrations/bling/sync</code>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Estilos específicos desta página -->
<style>
.integration-info { display:flex;flex-direction:column;gap:8px; }
.info-row { display:flex;justify-content:space-between;align-items:center;padding:6px 0;border-bottom:1px solid var(--gray-100); }
.info-row:last-child { border-bottom:none; }
.info-label { font-size:13px;color:var(--gray-600);display:flex;align-items:center;gap:6px; }
.info-value { font-size:14px;font-weight:600;color:var(--gray-800); }
.info-value.text-primary { color:var(--primary); }

.howto-list { padding-left:20px;margin:0; }
.howto-list li { font-size:13px;color:var(--gray-600);margin-bottom:6px;line-height:1.5; }
.url-code { display:inline-block;background:var(--gray-100);border:1px solid var(--gray-200);border-radius:6px;padding:6px 10px;font-size:11px;font-family:monospace;color:var(--primary);word-break:break-all;margin-top:4px; }

.input-with-toggle { position:relative;display:flex;align-items:center; }
.input-with-toggle .form-control { padding-right:40px; }
.input-toggle-btn { position:absolute;right:10px;background:none;border:none;cursor:pointer;color:var(--gray-400);padding:4px; }
.input-toggle-btn:hover { color:var(--primary); }

.required { color:var(--danger);margin-left:2px; }
.form-hint { font-size:11px;color:var(--gray-400);margin-top:4px;display:block; }
.form-row { display:flex;gap:8px;align-items:flex-end; }

.badge-info { background:rgba(59,130,246,0.1);color:#3b82f6; }
.badge-purple { background:rgba(139,92,246,0.1);color:#8b5cf6; }
.badge-gray { background:var(--gray-100);color:var(--gray-600); }
.badge-warning { background:rgba(245,158,11,0.1);color:#f59e0b; }
.badge-danger { background:rgba(239,68,68,0.1);color:#ef4444; }

.sync-form .form-control-sm { height:34px;font-size:13px;padding:4px 10px; }
.btn-group { display:flex;gap:6px;flex-wrap:wrap; }

.spinner-large { width:48px;height:48px;border:4px solid var(--gray-200);border-top:4px solid var(--primary);border-radius:50%;animation:spin 0.8s linear infinite; }
@keyframes spin { to { transform:rotate(360deg); } }

.guide-grid { display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:20px; }
.guide-step { display:flex;gap:12px; }
.step-num { width:32px;height:32px;min-width:32px;background:var(--primary);color:#fff;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:14px; }
.step-content h4 { font-size:14px;font-weight:600;color:var(--gray-800);margin-bottom:6px; }
.step-content p { font-size:13px;color:var(--gray-600);line-height:1.5; }
.step-content a { color:var(--primary); }

.text-success { color:var(--success) !important; }
.text-primary { color:var(--primary) !important; }
.text-warning { color:#f59e0b !important; }
.mt-12 { margin-top:12px; }
</style>

<script>
// CSRF token
const CSRF = '<?= $csrf ?>';
const IS_CONNECTED = <?= $isConnected ? 'true' : 'false' ?>;

// Toggle secret visibility
function toggleSecret() {
  const input = document.getElementById('client-secret');
  const eye   = document.getElementById('secret-eye');
  if (input.type === 'password') {
    input.type = 'text';
    eye.className = 'fas fa-eye-slash';
  } else {
    input.type = 'password';
    eye.className = 'fas fa-eye';
  }
}

// Toggle guia
function toggleGuia() {
  const content = document.getElementById('guia-content');
  const arrow   = document.getElementById('guia-arrow');
  const visible = content.style.display !== 'none';
  content.style.display = visible ? 'none' : 'block';
  arrow.style.transform = visible ? '' : 'rotate(180deg)';
}

// Sincronização via AJAX
async function syncBling(type) {
  if (!IS_CONNECTED) {
    alert('O Bling precisa estar conectado para sincronizar.');
    return;
  }

  const progress  = document.getElementById('sync-progress');
  const statusTxt = document.getElementById('sync-status-text');
  const detailTxt = document.getElementById('sync-detail-text');
  const resultsEl = document.getElementById('sync-results');
  const syncBtn   = document.getElementById('btn-sync-full');

  // Mostrar progresso
  progress.style.display = 'block';
  resultsEl.style.display = 'none';
  if (syncBtn) syncBtn.disabled = true;
  progress.scrollIntoView({ behavior: 'smooth', block: 'center' });

  const labels = {
    full:     'Sincronizando produtos e pedidos...',
    products: 'Sincronizando produtos...',
    orders:   'Sincronizando pedidos...',
  };
  statusTxt.textContent = labels[type] || 'Sincronizando...';
  detailTxt.textContent = 'Aguarde enquanto importamos os dados do Bling. Isso pode levar alguns minutos.';

  try {
    const form = new FormData();
    form.append('csrf_token', CSRF);
    form.append('type', type);

    const res  = await fetch('/integrations/bling/sync', { method: 'POST', body: form });
    const data = await res.json();

    if (data.success) {
      statusTxt.textContent = '✅ Sincronização concluída!';
      statusTxt.style.color = 'var(--success)';
      detailTxt.textContent = data.message || 'Dados importados com sucesso.';

      // Exibir resumo
      let html = '<div style="display:flex;gap:16px;justify-content:center;flex-wrap:wrap;margin-top:12px;">';
      if (data.results?.products) {
        const p = data.results.products;
        html += `<div class="sync-stat"><div class="sync-stat-num text-primary">${p.processed}</div><div class="sync-stat-label">Produtos processados</div></div>`;
        html += `<div class="sync-stat"><div class="sync-stat-num text-success">${p.created}</div><div class="sync-stat-label">Novos</div></div>`;
        html += `<div class="sync-stat"><div class="sync-stat-num">${p.updated}</div><div class="sync-stat-label">Atualizados</div></div>`;
      }
      if (data.results?.orders) {
        const o = data.results.orders;
        html += `<div class="sync-stat"><div class="sync-stat-num text-primary">${o.processed}</div><div class="sync-stat-label">Pedidos processados</div></div>`;
        html += `<div class="sync-stat"><div class="sync-stat-num text-success">${o.created}</div><div class="sync-stat-label">Novos</div></div>`;
        html += `<div class="sync-stat"><div class="sync-stat-num">${o.updated}</div><div class="sync-stat-label">Atualizados</div></div>`;
      }
      html += '</div>';
      html += `<div style="margin-top:16px;"><a href="/dashboard" class="btn btn-primary btn-sm"><i class="fas fa-chart-line"></i> Ver Dashboard</a>&nbsp;<button onclick="location.reload()" class="btn btn-outline btn-sm"><i class="fas fa-redo"></i> Recarregar</button></div>`;
      resultsEl.innerHTML = html;
      resultsEl.style.display = 'block';

    } else {
      statusTxt.textContent = '❌ Erro na sincronização';
      statusTxt.style.color = 'var(--danger)';
      detailTxt.textContent = data.error || 'Erro desconhecido. Verifique os logs.';
    }
  } catch (err) {
    statusTxt.textContent = '❌ Erro de conexão';
    statusTxt.style.color = 'var(--danger)';
    detailTxt.textContent = err.message;
  } finally {
    if (syncBtn) syncBtn.disabled = false;
  }
}

// Verificar status a cada 30s se sincronização estiver rodando
let statusInterval = null;
function checkStatus() {
  fetch('/integrations/bling/status')
    .then(r => r.json())
    .then(d => {
      // Atualizar badge dinamicamente se necessário
      console.log('Bling status:', d.status);
    })
    .catch(() => {});
}
</script>

<style>
.sync-stat { text-align:center;padding:8px 16px;background:var(--gray-50);border-radius:8px;min-width:100px; }
.sync-stat-num { font-size:24px;font-weight:700;color:var(--gray-800); }
.sync-stat-label { font-size:11px;color:var(--gray-500);margin-top:2px; }
</style>

<?php
$pageContent = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>
