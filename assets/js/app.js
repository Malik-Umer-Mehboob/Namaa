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

/*
 * Turns off the Grammarly browser extension inside the app's text fields (it opens pop-ups and
 * asks for an account) and keeps the browser's own spell check on: misspelled words are underlined
 * and a right click offers the correction on the same page.
 */
(function () {
  function quiet(el) {
    if (!el || el.dataset.noGrammarly) return;
    el.setAttribute('data-gramm', 'false');
    el.setAttribute('data-gramm_editor', 'false');
    el.setAttribute('data-enable-grammarly', 'false');
    if (el.tagName === 'TEXTAREA' || el.isContentEditable) el.setAttribute('spellcheck', 'true');
    el.dataset.noGrammarly = '1';
  }
  function scan(root) {
    (root.querySelectorAll ? root : document).querySelectorAll('textarea, input[type="text"], [contenteditable="true"]').forEach(quiet);
  }
  function start() {
    scan(document);
    new MutationObserver(function (list) {
      list.forEach(function (m) { m.addedNodes.forEach(function (n) { if (n.nodeType === 1) { if (n.matches && n.matches('textarea, input[type="text"], [contenteditable="true"]')) quiet(n); scan(n); } }); });
    }).observe(document.body, { childList: true, subtree: true });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();

/*
 * Live checks for Saudi address and VAT fields (customers, invoices, settings): digits only,
 * no typing beyond the allowed length, and a red border with the message as soon as the user
 * leaves the field, instead of only after Save. Skipped when the form's country is not Saudi Arabia.
 */
(function () {
  var rules = [
    { re: /(^|_)postal_code$/, len: 5, test: function (v) { return /^\d{5}$/.test(v); }, msg: 'Postal code must be exactly 5 digits.', ar: 'يجب أن يتكون الرمز البريدي من 5 أرقام.' },
    { re: /(^|_)building_number$/, len: 4, test: function (v) { return /^\d{4}$/.test(v); }, msg: 'Building number must be exactly 4 digits.', ar: 'يجب أن يتكون رقم المبنى من 4 أرقام.' },
    { re: /additional_number$/, len: 4, test: function (v) { return /^\d{4}$/.test(v); }, msg: 'Additional number must be exactly 4 digits.', ar: 'يجب أن يتكون الرقم الإضافي من 4 أرقام.' },
    { re: /(^|_)vat_number$/, len: 15, test: function (v) { return /^3\d{13}3$/.test(v); }, msg: 'VAT number: 15 digits, starting and ending with 3.', ar: 'الرقم الضريبي: 15 رقماً يبدأ وينتهي بالرقم 3.' }
  ];
  var isAr = (document.documentElement.getAttribute('lang') || '').indexOf('ar') === 0;
  function ruleFor(el) {
    var n = el.getAttribute('name') || '';
    for (var i = 0; i < rules.length; i++) if (rules[i].re.test(n)) return rules[i];
    return null;
  }
  function saudi(el) {
    var f = el.form; if (!f) return true;
    var c = f.querySelector('[name="country_code"], [name="customer_country_code"]');
    return !c || !c.value || c.value === 'SA';
  }
  function msgEl(el) {
    var m = el.parentNode.querySelector('.live-error[data-for="' + el.name + '"]');
    if (!m) { m = document.createElement('p'); m.className = 'error live-error'; m.dataset.for = el.name; el.insertAdjacentElement('afterend', m); }
    return m;
  }
  function check(el, strict) {
    var r = ruleFor(el); if (!r) return;
    var v = el.value.trim(), bad = saudi(el) && v !== '' && !r.test(v);
    var m = el.parentNode.querySelector('.live-error[data-for="' + el.name + '"]');
    if (bad && (strict || v.length >= r.len)) {
      el.setAttribute('aria-invalid', 'true'); el.classList.add('is-invalid');
      msgEl(el).textContent = isAr ? r.ar : r.msg;
    } else if (!bad) {
      el.removeAttribute('aria-invalid'); el.classList.remove('is-invalid');
      if (m) m.remove();
    }
  }
  document.addEventListener('input', function (e) {
    var el = e.target, r = el && el.name ? ruleFor(el) : null;
    if (!r || !saudi(el)) return;
    var digits = el.value.replace(/\D/g, '').slice(0, r.len);   // digits only, never longer than allowed
    if (digits !== el.value) el.value = digits;
    check(el, false);
  });
  document.addEventListener('focusout', function (e) { if (e.target && e.target.name && ruleFor(e.target)) check(e.target, true); });
  document.addEventListener('change', function (e) { if (e.target && e.target.name && ruleFor(e.target)) check(e.target, true); });
})();
