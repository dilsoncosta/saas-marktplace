// ============================================
// SellSense - Main App JS
// ============================================

document.addEventListener('DOMContentLoaded', () => {
  // Animação de contagem nos valores
  animateMetrics();
});

// Anima os valores numéricos ao carregar
function animateMetrics() {
  document.querySelectorAll('.metric-value').forEach(el => {
    const text = el.textContent.trim();
    // Apenas valores monetários simples
    const match = text.match(/R\$ ([\d.,]+)/);
    if (!match) return;
    
    const finalVal = parseFloat(match[1].replace(/\./g, '').replace(',', '.'));
    if (isNaN(finalVal) || finalVal === 0) return;

    let start = 0;
    const duration = 800;
    const step = 16;
    const steps = duration / step;
    const increment = finalVal / steps;
    let current = 0;

    const timer = setInterval(() => {
      current += increment;
      if (current >= finalVal) {
        current = finalVal;
        clearInterval(timer);
      }
      el.textContent = 'R$ ' + current.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }, step);
  });
}

// ============================================
// Modal global — acessível de qualquer parte da página
// ============================================
function openModal(id) {
  const el = document.getElementById(id);
  if (el) { el.style.display = 'flex'; document.body.style.overflow = 'hidden'; }
}
function closeModal(id) {
  const el = document.getElementById(id);
  if (el) { el.style.display = 'none'; document.body.style.overflow = ''; }
  const form = el ? el.querySelector('form') : null;
  if (form) form.reset();
}
// Fechar clicando fora
document.addEventListener('click', e => {
  if (e.target.classList.contains('modal-overlay')) closeModal(e.target.id);
});
// Fechar com ESC
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') {
    document.querySelectorAll('.modal-overlay').forEach(m => {
      if (m.style.display === 'flex') closeModal(m.id);
    });
  }
});

// Toast notification
function showToast(message, type = 'success') {
  const toast = document.createElement('div');
  toast.className = `alert alert-${type}`;
  toast.style.cssText = `
    position: fixed; top: 20px; right: 20px; z-index: 9999;
    min-width: 300px; max-width: 400px;
    animation: fadeIn 0.3s ease;
    box-shadow: 0 10px 25px rgba(0,0,0,0.15);
  `;
  toast.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i> ${message}`;
  document.body.appendChild(toast);
  setTimeout(() => toast.remove(), 4000);
}

// Sidebar ativo
(function() {
  const path = window.location.pathname;
  document.querySelectorAll('.nav-item').forEach(link => {
    const href = link.getAttribute('href');
    if (href && path.startsWith(href) && href !== '/') {
      link.classList.add('active');
    }
  });
})();
