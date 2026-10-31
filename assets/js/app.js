(function () {
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function ready(fn) {
    if (document.readyState !== 'loading') fn();
    else document.addEventListener('DOMContentLoaded', fn);
  }

  ready(function () {
    const sidebar = document.querySelector('[data-sidebar]');
    const backdrop = document.querySelector('[data-backdrop]');
    document.querySelectorAll('[data-toggle-sidebar]').forEach((btn) => {
      btn.addEventListener('click', () => {
        sidebar?.classList.toggle('open');
        backdrop?.classList.toggle('show');
      });
    });
    backdrop?.addEventListener('click', () => {
      sidebar?.classList.remove('open');
      backdrop?.classList.remove('show');
    });

    document.querySelectorAll('[data-menu]').forEach((root) => {
      const toggle = root.querySelector('[data-menu-toggle]');
      const panel = root.querySelector('[data-menu-panel]');
      toggle?.addEventListener('click', (e) => {
        e.stopPropagation();
        panel?.classList.toggle('open');
      });
      document.addEventListener('click', () => panel?.classList.remove('open'));
    });

    const firstInvalid = document.querySelector('[aria-invalid="true"]');
    firstInvalid?.focus();

    document.querySelectorAll('form[data-busy]').forEach((form) => {
      form.addEventListener('submit', (e) => {
        // The button may sit outside the form (e.g. Save in the top bar).
        const btn = e.submitter || form.querySelector('[type="submit"]') || document.querySelector('[type="submit"][form="' + form.id + '"]');
        if (!btn) return;
        btn.disabled = true;
        if (!btn.querySelector('.spinner')) {
          const spin = document.createElement('span');
          spin.className = 'spinner';
          btn.prepend(spin);
        }
      });
    });

    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const input = document.getElementById(btn.getAttribute('aria-controls'));
        if (!input) return;
        input.type = input.type === 'password' ? 'text' : 'password';
        btn.setAttribute('aria-label', input.type === 'password' ? 'Show password' : 'Hide password');
      });
    });

    const pw = document.getElementById('password');
    const bar = document.querySelector('[data-strength]');
    if (pw && bar) {
      pw.addEventListener('input', () => {
        const v = pw.value;
        let score = 0;
        if (v.length >= 8) score += 1;
        if (/[A-Z]/.test(v) && /[a-z]/.test(v)) score += 1;
        if (/\d/.test(v)) score += 1;
        if (/[^A-Za-z0-9]/.test(v) || v.length >= 12) score += 1;
        bar.className = 'strength s' + score;
        bar.querySelector('span').style.width = '';
      });
    }

    const toasts = window.__TOASTS || [];
    const host = document.querySelector('[data-toasts]');
    toasts.forEach((t) => {
      const el = document.createElement('div');
      el.className = 'toast ' + (t.type || 'info');
      el.setAttribute('role', 'status');
      el.textContent = t.message;
      host?.appendChild(el);
      if (!reduced) {
        setTimeout(() => el.remove(), 5200);
      }
    });
  });
})();
