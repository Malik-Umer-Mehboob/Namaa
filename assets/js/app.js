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

    // Messages after an action open as a dialog in the middle of the screen (tick / cross icon).
    const toasts = window.__TOASTS || [];
    if (toasts.length && window.appNotice) {
      const errorFirst = toasts.find((t) => t.type === 'error') || toasts[0];
      window.appNotice(errorFirst.type === 'error' ? 'error' : (errorFirst.type === 'success' ? 'success' : 'info'), toasts.map((t) => t.message).join('\n'));
    }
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
    // Document lines: no browser auto-fill of old values (quantity, price) into a new line.
    if (el.closest && el.closest('[data-line]')) el.setAttribute('autocomplete', 'off');
    el.dataset.noGrammarly = '1';
  }
  function scan(root) {
    (root.querySelectorAll ? root : document).querySelectorAll('textarea, input[type="text"], input[inputmode], [data-line] input, [contenteditable="true"]').forEach(quiet);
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

/*
 * Collapse / expand the sidebar to icons only (like Wafeq). The choice is remembered in this browser;
 * in the collapsed menu every item shows its name as a tooltip.
 */
(function () {
  function start() {
    var btn = document.querySelector('[data-sb-toggle]');
    if (!btn) return;
    document.querySelectorAll('[data-sidebar] a, [data-sidebar] summary, [data-sidebar] button').forEach(function (el) {
      var t = (el.textContent || '').replace(/\s+/g, ' ').trim();
      if (t && !el.getAttribute('title')) el.setAttribute('title', t);
    });
    // Collapsed menu: a group icon (Invoices, Contract) opens its first page.
    document.querySelectorAll('[data-sidebar] .wf-nav-group > summary').forEach(function (sum) {
      sum.addEventListener('click', function (e) {
        if (!document.documentElement.classList.contains('sb-collapsed')) return;
        var first = sum.parentElement.querySelector('a[href]');
        if (first) { e.preventDefault(); window.location.href = first.href; }
      });
    });
    btn.addEventListener('click', function () {
      var on = !document.documentElement.classList.contains('sb-collapsed');
      document.documentElement.classList.toggle('sb-collapsed', on);
      try { localStorage.setItem('sidebar-collapsed', on ? '1' : '0'); } catch (e) {}
      btn.setAttribute('aria-label', on ? 'Expand side menu' : 'Collapse side menu');
      btn.setAttribute('title', on ? 'Expand side menu' : 'Collapse side menu');
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();

/*
 * "Print" buttons (data-print-url): print the document straight away from a hidden frame,
 * without downloading a PDF or opening a new window. "Download PDF" stays a separate button.
 */
(function () {
  document.addEventListener('click', function (e) {
    var btn = e.target.closest && e.target.closest('[data-print-url]');
    if (!btn) return;
    e.preventDefault();
    var old = document.getElementById('print-frame');
    if (old) old.remove();
    var f = document.createElement('iframe');
    f.id = 'print-frame';
    f.setAttribute('aria-hidden', 'true');
    f.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;visibility:hidden';
    f.src = btn.getAttribute('data-print-url');
    f.addEventListener('load', function () {
      var w = f.contentWindow;
      var go = function () { try { w.focus(); w.print(); } catch (err) { window.open(btn.getAttribute('data-print-url'), '_blank'); } };
      // Wait for fonts and the QR image inside the document.
      (w.document.fonts ? w.document.fonts.ready : Promise.resolve()).then(function () { setTimeout(go, 350); });
    });
    document.body.appendChild(f);
  }, true);   // capture: works inside menus that stop the click from bubbling
})();

/*
 * Logo box in the quotation / invoice editor: pick a new logo on the same page (like Wafeq).
 * It is saved as the company logo at once and the live preview shows it.
 */
(function () {
  document.addEventListener('change', function (e) {
    var input = e.target;
    if (!input.matches || !input.matches('[data-quick-logo]') || !input.files || !input.files[0]) return;
    var box = input.closest('[data-quick-logo-box]');
    var tokenEl = document.querySelector('input[name="_token"]');
    var fd = new FormData();
    fd.append('logo', input.files[0]);
    if (tokenEl) fd.append('_token', tokenEl.value);
    box.classList.add('is-busy');
    fetch(input.dataset.url, { method: 'POST', body: fd, credentials: 'same-origin', headers: { Accept: 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        box.classList.remove('is-busy');
        if (!j.ok) { alert(j.error || 'The logo could not be saved.'); return; }
        Array.prototype.slice.call(box.childNodes).forEach(function (n) { if (n !== input) n.remove(); });
        var img = document.createElement('img'); img.src = j.url; img.alt = 'Company logo'; box.appendChild(img);
        document.querySelectorAll('[data-topbar-logo] img').forEach(function (i) { i.src = j.url; });
        // Refresh the live preview.
        var form = box.closest('form');
        var any = form && form.querySelector('input:not([type=file]), textarea, select');
        if (any) any.dispatchEvent(new Event('input', { bubbles: true }));
      })
      .catch(function () { box.classList.remove('is-busy'); alert('The logo could not be saved.'); });
    input.value = '';
  });
})();


/*
 * Centred dialogs for the whole app (instead of the small notice at the top and the browser's
 * own OK / Cancel box):
 *  - appNotice(type, text): success (green tick), error (red cross) or info; closes by itself.
 *  - Forms with data-confirm="question" (or an old onsubmit="return confirm('…')") ask first;
 *    Cancel shows a short "Cancelled" notice.
 *  - Buttons with data-notice / data-notice-text show a notice.
 */
(function () {
  var icons = {
    success: '<svg viewBox="0 0 52 52" width="60" height="60"><circle cx="26" cy="26" r="24" fill="none" stroke="#12b76a" stroke-width="3"/><path d="M15 27l7 7 15-16" fill="none" stroke="#12b76a" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></svg>',
    error: '<svg viewBox="0 0 52 52" width="60" height="60"><circle cx="26" cy="26" r="24" fill="none" stroke="#f04438" stroke-width="3"/><path d="M18 18l16 16M34 18L18 34" fill="none" stroke="#f04438" stroke-width="4" stroke-linecap="round"/></svg>',
    info: '<svg viewBox="0 0 52 52" width="60" height="60"><circle cx="26" cy="26" r="24" fill="none" stroke="#6366f1" stroke-width="3"/><path d="M26 23v13M26 16v.5" fill="none" stroke="#6366f1" stroke-width="4" stroke-linecap="round"/></svg>',
    question: '<svg viewBox="0 0 52 52" width="60" height="60"><circle cx="26" cy="26" r="24" fill="none" stroke="#f79009" stroke-width="3"/><path d="M20 20a6 6 0 1 1 8 5.6c-1.4.6-2 1.6-2 3V30M26 36v.5" fill="none" stroke="#f79009" stroke-width="3.5" stroke-linecap="round"/></svg>'
  };
  var ar = (document.documentElement.getAttribute('lang') || '').indexOf('ar') === 0;
  var t = function (en, arText) { return ar ? arText : en; };
  var titles = { success: t('Done', 'تم'), error: t('Not done', 'لم يتم'), info: t('Notice', 'تنبيه') };

  function box(kind, title, text, buttons) {
    var wrap = document.createElement('div');
    wrap.className = 'ok-modal app-dialog';
    wrap.setAttribute('role', kind === 'question' ? 'alertdialog' : 'dialog');
    wrap.setAttribute('aria-modal', 'true');
    var b = document.createElement('div');
    b.className = 'ok-box is-' + kind;
    b.innerHTML = '<span class="ok-tick">' + (icons[kind] || icons.info) + '</span><strong></strong><p></p><div class="app-dialog-actions"></div>';
    b.querySelector('strong').textContent = title;
    b.querySelector('p').textContent = text;
    var actions = b.querySelector('.app-dialog-actions');
    buttons.forEach(function (btn) {
      var el = document.createElement('button');
      el.type = 'button';
      el.className = 'btn ' + (btn.cls || 'btn-primary');
      el.textContent = btn.label;
      el.addEventListener('click', function () { close(); if (btn.onClick) btn.onClick(); });
      actions.appendChild(el);
    });
    wrap.appendChild(b);
    function close() { wrap.classList.add('is-out'); setTimeout(function () { wrap.remove(); }, 200); document.removeEventListener('keydown', onKey); }
    function onKey(e) { if (e.key === 'Escape') { close(); if (buttons.cancel) buttons.cancel(); } }
    wrap.addEventListener('click', function (e) { if (e.target === wrap && kind !== 'question') close(); });
    document.addEventListener('keydown', onKey);
    document.body.appendChild(wrap);
    setTimeout(function () { var last = actions.lastElementChild; if (last) last.focus(); }, 30);
    return close;
  }

  window.appNotice = function (type, text) {
    var kind = icons[type] ? type : 'info';
    var close = box(kind, titles[kind] || titles.info, text, [{ label: 'OK' }]);
    if (kind !== 'error') setTimeout(close, Math.min(6000, 2200 + text.length * 25));
  };

  window.appConfirm = function (text, okLabel, danger, onOk) {
    box('question', t('Please confirm', 'يرجى التأكيد'), text, [
      { label: t('Cancel', 'إلغاء'), cls: 'btn-secondary', onClick: function () { window.appNotice('info', t('Cancelled. Nothing was changed.', 'تم الإلغاء. لم يتغير شيء.')); } },
      { label: okLabel || t('Confirm', 'تأكيد'), cls: danger ? 'btn-danger' : 'btn-primary', onClick: onOk }
    ]);
  };

  function upgradeConfirms(root) {
    // Old forms: onsubmit="return confirm('…');" becomes data-confirm so the centred dialog is used.
    (root || document).querySelectorAll('form[onsubmit*="confirm("]').forEach(function (f) {
      var m = /confirm\((['"])([\s\S]*?)\1\)/.exec(f.getAttribute('onsubmit') || '');
      if (!m) return;
      f.setAttribute('data-confirm', m[2].replace(/\\'/g, "'"));
      f.removeAttribute('onsubmit');
      f.onsubmit = null;
    });
  }

  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (!(f instanceof HTMLFormElement) || !f.hasAttribute('data-confirm') || f.dataset.confirmed === '1') return;
    e.preventDefault();
    e.stopImmediatePropagation();
    var submitter = e.submitter;
    window.appConfirm(f.getAttribute('data-confirm'), f.getAttribute('data-confirm-ok'), f.getAttribute('data-confirm-danger') === '1', function () {
      f.dataset.confirmed = '1';
      if (f.requestSubmit) f.requestSubmit(submitter || undefined); else f.submit();
    });
  }, true);

  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-notice-text]');
    if (b) { e.preventDefault(); window.appNotice(b.getAttribute('data-notice') || 'info', b.getAttribute('data-notice-text')); }
  });

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { upgradeConfirms(); }); else upgradeConfirms();
})();

/* Sidebar: show a soft fade at the bottom of the menu while more items are hidden below. */
(function () {
  function start() {
    var side = document.querySelector('[data-sidebar]');
    var nav = side && side.querySelector('nav.wf-nav:not(.wf-nav-bottom)');
    if (!nav) return;
    var marker = document.createElement('div');
    marker.className = 'sb-more';
    marker.setAttribute('aria-hidden', 'true');
    nav.after(marker);
    function check() { side.classList.toggle('has-more', nav.scrollHeight - nav.scrollTop - nav.clientHeight > 4); }
    nav.addEventListener('scroll', check, { passive: true });
    window.addEventListener('resize', check);
    nav.querySelectorAll('details').forEach(function (d) { d.addEventListener('toggle', check); });
    check();
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();

/*
 * Date fields show day-month-year (21-11-2026) on every computer, whatever the browser's region:
 * a text box shows the date in that order and opens the browser's calendar; the real date field
 * underneath keeps the value that is sent (2026-11-21).
 */
(function () {
  function toDmy(v) { var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(v || ''); return m ? m[3] + '-' + m[2] + '-' + m[1] : ''; }
  function toIso(t) {
    var m = /^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{4})$/.exec((t || '').trim());
    if (!m) return null;
    var d = m[1].padStart(2, '0'), mo = m[2].padStart(2, '0');
    if (+mo < 1 || +mo > 12 || +d < 1 || +d > 31) return null;
    return m[3] + '-' + mo + '-' + d;
  }
  function enhance(input) {
    if (input.dataset.dmy || input.type !== 'date' || input.closest('[data-no-dmy]')) return;
    input.dataset.dmy = '1';
    var wrap = document.createElement('span');
    wrap.className = 'dmy-wrap';
    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(input);
    var text = document.createElement('input');
    text.type = 'text';
    text.className = 'dmy-text ' + input.className;
    text.placeholder = 'dd-mm-yyyy';
    text.inputMode = 'numeric';
    text.autocomplete = 'off';
    text.setAttribute('aria-label', input.getAttribute('aria-label') || input.name || 'Date');
    if (input.required) text.required = true;
    if (input.disabled) text.disabled = true;
    text.value = toDmy(input.value);
    wrap.insertBefore(text, input);
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'dmy-btn';
    btn.tabIndex = -1;
    btn.setAttribute('aria-label', 'Open calendar');
    btn.innerHTML = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="4" y="5" width="16" height="16" rx="2"/><path d="M8 3v4M16 3v4M4 10h16"/></svg>';
    wrap.appendChild(btn);
    input.classList.add('dmy-native');
    input.tabIndex = -1;
    var last = input.value;
    function fromNative() { last = input.value; text.value = toDmy(input.value); }
    input.addEventListener('change', fromNative);
    input.addEventListener('input', fromNative);
    text.addEventListener('change', function () {
      if (text.value.trim() === '') { input.value = ''; }
      else { var iso = toIso(text.value); if (iso) { input.value = iso; text.value = toDmy(iso); } else { text.value = toDmy(input.value); return; } }
      last = input.value;
      input.dispatchEvent(new Event('input', { bubbles: true }));
      input.dispatchEvent(new Event('change', { bubbles: true }));
    });
    function openPicker() { try { input.showPicker(); } catch (e) { input.focus(); input.click(); } }
    btn.addEventListener('click', openPicker);
    text.addEventListener('dblclick', openPicker);
    // Values set by page scripts (e.g. a contract's ending date) show up too.
    setInterval(function () { if (input.value !== last) fromNative(); }, 400);
  }
  function scan(root) { (root.querySelectorAll ? root : document).querySelectorAll('input[type="date"]').forEach(enhance); }
  function start() {
    scan(document);
    new MutationObserver(function (list) { list.forEach(function (m) { m.addedNodes.forEach(function (n) { if (n.nodeType === 1) { if (n.matches && n.matches('input[type="date"]')) enhance(n); else scan(n); } }); }); })
      .observe(document.body, { childList: true, subtree: true });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
