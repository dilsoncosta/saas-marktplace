// Auth page extras
document.addEventListener('DOMContentLoaded', () => {
  // Máscara CNPJ
  const cnpjInput = document.getElementById('cnpj');
  if (cnpjInput) {
    cnpjInput.addEventListener('input', (e) => {
      let v = e.target.value.replace(/\D/g, '').slice(0, 14);
      if (v.length > 12) v = v.replace(/^(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})$/, '$1.$2.$3/$4-$5');
      else if (v.length > 8) v = v.replace(/^(\d{2})(\d{3})(\d{3})(\d+)$/, '$1.$2.$3/$4');
      else if (v.length > 5) v = v.replace(/^(\d{2})(\d{3})(\d+)$/, '$1.$2.$3');
      else if (v.length > 2) v = v.replace(/^(\d{2})(\d+)$/, '$1.$2');
      e.target.value = v;
    });
  }

  // Loading button
  const form = document.getElementById('loginForm');
  if (form) {
    form.addEventListener('submit', (e) => {
      const btn = document.getElementById('loginBtn');
      if (btn) {
        btn.innerHTML = '<span class="loading-spinner"></span> Entrando...';
        btn.disabled = true;
      }
    });
  }
});
