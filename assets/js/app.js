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

/*
 * "WhatsApp" button on documents: choose the customer or the salesman, check / type the number,
 * then WhatsApp opens with the document's number, total and a link to view or download it.
 * A number typed here is saved to the customer / salesman for next time.
 */
(function () {
  var ar = (document.documentElement.getAttribute('lang') || '').indexOf('ar') === 0;
  var T = function (en, a) { return ar ? a : en; };
  function token() { var m = document.querySelector('meta[name="csrf-token"]'); var i = document.querySelector('input[name="_token"]'); return (m && m.content) || (i && i.value) || ''; }
  function openDialog(btn) {
    // Documents go to the salesman's WhatsApp; he sends them on to his customer.
    var d = btn.dataset;
    var list = [];
    try { list = JSON.parse(d.salesmen || '[]'); } catch (e) { list = []; }
    var wrap = document.createElement('div');
    wrap.className = 'ok-modal app-dialog wa-dialog';
    wrap.innerHTML = '<div class="ok-box is-info"><span class="wa-head"><svg viewBox="0 0 32 32" width="34" height="34"><circle cx="16" cy="16" r="16" fill="#25d366"/><path fill="#fff" d="M16 7.5a8.5 8.5 0 0 0-7.3 12.8L7.6 24l3.8-1a8.5 8.5 0 1 0 4.6-15.5zm4 11.1c-.2.5-1 .9-1.4 1-.4 0-.9.1-2.6-.6-2.2-.9-3.6-3.1-3.7-3.3-.1-.1-.9-1.2-.9-2.3s.6-1.6.8-1.8c.2-.2.4-.3.6-.3h.4c.1 0 .3 0 .5.4l.6 1.6c0 .1.1.3 0 .4-.4.8-.8.8-.6 1.1a5.7 5.7 0 0 0 2.9 2.5c.2.1.3.1.5-.1l.7-.8c.1-.2.3-.2.5-.1l1.5.7c.2.1.3.1.3.2s0 .6-.2 1z"/></svg></span>' +
      '<strong>' + T('Send to the salesman on WhatsApp', 'إرسال إلى المندوب عبر واتساب') + '</strong>' +
      '<div class="wa-to"></div>' +
      '<label class="wa-num"><span>' + T('Salesman\'s WhatsApp number', 'رقم واتساب المندوب') + '</span><input type="tel" dir="ltr" inputmode="tel" maxlength="20" placeholder="05X XXX XXXX"></label>' +
      '<p class="wa-err" hidden></p>' +
      '<div class="app-dialog-actions"><button type="button" class="btn btn-secondary" data-x>' + T('Cancel', 'إلغاء') + '</button><button type="button" class="btn btn-wa-send" data-go>' + T('Open WhatsApp', 'فتح واتساب') + '</button></div></div>';
    var to = wrap.querySelector('.wa-to');
    var input = wrap.querySelector('input');
    var err = wrap.querySelector('.wa-err');
    var chosen = { id: 0, phone: d.salesmanPhone || '' };
    if (d.hasSalesman === '1') {
      to.innerHTML = '<div class="wa-opt is-fixed"><span><b></b><small></small></span></div>';
      to.querySelector('b').textContent = T('Salesman', 'المندوب') + ': ' + (d.salesman || '');
      to.querySelector('small').textContent = d.salesmanPhone ? d.salesmanPhone : T('no number yet: type it below', 'لا يوجد رقم: اكتبه أدناه');
    } else {
      // Made without a salesman: choose who receives it.
      var sel = document.createElement('select');
      sel.className = 'wa-pick';
      sel.innerHTML = '<option value="">' + T('Choose the salesman', 'اختر المندوب') + '</option>';
      list.forEach(function (s) { var o = document.createElement('option'); o.value = s.id; o.textContent = s.name + (s.phone ? ' · ' + s.phone : ''); o.dataset.phone = s.phone || ''; sel.appendChild(o); });
      sel.addEventListener('change', function () { var o = sel.selectedOptions[0]; chosen = { id: +sel.value || 0, phone: (o && o.dataset.phone) || '' }; input.value = chosen.phone; err.hidden = true; });
      to.appendChild(sel);
    }
    input.value = chosen.phone;
    function close() { wrap.classList.add('is-out'); setTimeout(function () { wrap.remove(); }, 200); }
    wrap.querySelector('[data-x]').addEventListener('click', close);
    wrap.addEventListener('click', function (e) { if (e.target === wrap) close(); });
    wrap.querySelector('[data-go]').addEventListener('click', function () {
      if (d.hasSalesman !== '1' && !chosen.id) { err.textContent = T('Choose the salesman.', 'اختر المندوب.'); err.hidden = false; return; }
      var fd = new FormData();
      fd.append('_token', token()); fd.append('type', d.type); fd.append('id', d.id); fd.append('to', 'salesman');
      if (chosen.id) fd.append('salesman_id', chosen.id);
      if (input.value.trim() !== chosen.phone) fd.append('phone', input.value.trim());
      var win = window.open('', '_blank');
      fetch(document.querySelector('meta[name="app-base"]').content + '/share/whatsapp', { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (!res.ok) { if (win) win.close(); err.textContent = res.error || 'Error'; err.hidden = false; input.focus(); return; }
          if (d.hasSalesman === '1') btn.dataset.salesmanPhone = input.value.trim() || chosen.phone;
          if (win) win.location.href = res.url; else window.location.href = res.url;
          close();
        })
        .catch(function () { if (win) win.close(); err.textContent = T('Could not reach the server. Try again.', 'تعذر الاتصال. حاول مرة أخرى.'); err.hidden = false; });
    });
    document.body.appendChild(wrap);
    setTimeout(function () { (wrap.querySelector('.wa-pick') || input).focus(); }, 40);
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-wa-send]');
    if (b && !b.closest('.wa-dialog')) { e.preventDefault(); openDialog(b); }
  });
})();

/*
 * Drag lines up and down in quotations, invoices and delivery notes (like Wafeq): hold the handle
 * at the start of a line and move it; numbering, totals and the live preview follow the new order.
 */
(function () {
  var ROW = '[data-line], [data-dn-line]';
  var dragging = null;
  function lineRows(body) { return Array.prototype.filter.call(body.children, function (r) { return r.matches && r.matches(ROW); }); }
  function renumber(body) {
    lineRows(body).forEach(function (row, i) {
      var no = row.querySelector('[data-line-no]');
      if (no) no.textContent = String(i + 1);
    });
  }
  function addHandle(row) {
    if (row.querySelector('.drag-handle')) return;
    var cell = row.querySelector('td');
    if (!cell) return;
    var h = document.createElement('span');
    h.className = 'drag-handle';
    h.title = 'Drag to move this line';
    h.setAttribute('aria-hidden', 'true');
    h.innerHTML = '<svg viewBox="0 0 12 18" width="10" height="16"><g fill="currentColor"><circle cx="3" cy="3" r="1.6"/><circle cx="9" cy="3" r="1.6"/><circle cx="3" cy="9" r="1.6"/><circle cx="9" cy="9" r="1.6"/><circle cx="3" cy="15" r="1.6"/><circle cx="9" cy="15" r="1.6"/></g></svg>';
    cell.insertBefore(h, cell.firstChild);
    h.addEventListener('mousedown', function () { row.draggable = true; });
    h.addEventListener('touchstart', function () { row.draggable = true; }, { passive: true });
    // A click on the handle without dragging must not leave the line in "drag" mode (it blocks typing).
    var release = function () { if (!dragging) row.draggable = false; };
    document.addEventListener('mouseup', release);
    document.addEventListener('touchend', release);
    row.addEventListener('dragstart', function (e) {
      if (!row.draggable) { e.preventDefault(); return; }
      dragging = row;
      row.classList.add('is-dragging');
      e.dataTransfer.effectAllowed = 'move';
      try { e.dataTransfer.setData('text/plain', ''); } catch (x) {}
    });
    row.addEventListener('dragend', function () {
      row.draggable = false;
      row.classList.remove('is-dragging');
      var body = row.parentNode;
      dragging = null;
      renumber(body);
      // Totals, hidden positions and the live preview read the new order.
      row.dispatchEvent(new Event('input', { bubbles: true }));
      row.dispatchEvent(new Event('change', { bubbles: true }));
    });
  }
  function setup(body) {
    if (body.dataset.dragReady) return;
    body.dataset.dragReady = '1';
    lineRows(body).forEach(addHandle);
    body.addEventListener('dragover', function (e) {
      if (!dragging || dragging.parentNode !== body) return;
      e.preventDefault();
      var after = null;
      lineRows(body).forEach(function (r) {
        if (r === dragging) return;
        var box = r.getBoundingClientRect();
        if (after === null && e.clientY < box.top + box.height / 2) after = r;
      });
      if (after) body.insertBefore(dragging, after); else body.appendChild(dragging);
    });
    new MutationObserver(function () { lineRows(body).forEach(addHandle); }).observe(body, { childList: true });
  }
  function start() {
    document.querySelectorAll('tbody').forEach(function (b) { if (b.querySelector(ROW)) setup(b); });
    // Bodies that start empty get their first line a moment later.
    new MutationObserver(function () { document.querySelectorAll('tbody').forEach(function (b) { if (!b.dataset.dragReady && b.querySelector(ROW)) setup(b); }); })
      .observe(document.body, { childList: true, subtree: true });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();

/*
 * "Amount after discount" in the totals of quotation / invoice forms: subtotal − discount, shown
 * between the discount and the VAT (VAT is always worked out on this amount).
 */
(function () {
  function num(t) { var x = parseFloat(String(t || '').replace(/[^\d.-]/g, '')); return isFinite(x) ? x : 0; }
  function update() {
    document.querySelectorAll('[data-after-disc-line]').forEach(function (line) {
      var box = line.closest('dl, .totals-box, form') || document;
      var discLine = box.querySelector('[data-discount-line]');
      var sub = box.querySelector('[data-subtotal]'), manual = box.querySelector('[data-manual-subtotal]'), disc = box.querySelector('[data-discount-total]');
      var s = manual && manual.value.trim() !== '' ? num(manual.value) : num(sub && sub.textContent);
      var d = num(disc && disc.textContent);
      line.hidden = !discLine || discLine.hidden || d <= 0;
      var out = line.querySelector('[data-after-disc]');
      if (out) out.textContent = Math.max(0, s - d).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    });
  }
  ['input', 'change', 'click'].forEach(function (ev) { document.addEventListener(ev, function () { setTimeout(update, 30); }); });
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', update); else update();
})();

/*
 * Translate a line description English ↔ Arabic (like Wafeq): a small button next to each
 * description in quotations, invoices, purchase invoices and delivery notes. The translation is
 * added on a new line, so the description shows both languages. Free: the browser's own
 * translator (new Chrome, on this computer) or the free MyMemory service.
 */
(function () {
  var ar = (document.documentElement.getAttribute('lang') || '').indexOf('ar') === 0;
  var T = function (en, a) { return ar ? a : en; };
  var FIELD = '[data-line] textarea[name$="[description]"], [data-dn-line] textarea[name$="[description]"]';
  var cache = {};

  function within(ms, p) { return Promise.race([p, new Promise(function (ok) { setTimeout(function () { ok(null); }, ms); })]); }
  async function viaBrowser(text, from, to) {
    if (!('Translator' in self)) return null;
    try {
      var av = await within(1500, self.Translator.availability({ sourceLanguage: from, targetLanguage: to }));
      // Use the browser's translator only when its language pack is already on this computer;
      // otherwise start the download for next time and use the free online service now.
      if (av !== 'available') {
        if (av === 'downloadable') { try { self.Translator.create({ sourceLanguage: from, targetLanguage: to }).catch(function () {}); } catch (e) {} }
        return null;
      }
      var key = from + to;
      cache[key] = cache[key] || await within(4000, self.Translator.create({ sourceLanguage: from, targetLanguage: to }));
      if (!cache[key]) { delete cache[key]; return null; }
      return await within(6000, cache[key].translate(text));
    } catch (e) { return null; }
  }
  async function viaMyMemory(text, from, to) {
    var url = 'https://api.mymemory.translated.net/get?q=' + encodeURIComponent(text.slice(0, 480)) + '&langpair=' + from + '|' + to;
    var r = await fetch(url);
    var j = await r.json();
    var out = j && j.responseData && j.responseData.translatedText;
    if (!out || /MYMEMORY WARNING|QUERY LENGTH LIMIT/i.test(out)) throw new Error(j && j.responseDetails || 'limit');
    return out;
  }
  // Words of one language in a line; codes and numbers (DN 6, 4+6, 1/1/2) are left as they are.
  function partOf(line, lang) {
    var re = lang === 'ar' ? /[\u0600-\u06FF][\u0600-\u06FF\u064B-\u065F\s]*[\u0600-\u06FF]|[\u0600-\u06FF]/g : /[A-Za-z][A-Za-z'\-\s]*[A-Za-z]|[A-Za-z]/g;
    return (line.match(re) || []).map(function (w) { return w.trim(); }).filter(function (w) { return w.length > 1 || lang === 'ar'; }).join(' ').replace(/\s{2,}/g, ' ').trim();
  }
  async function translate(text) {
    var lines = text.split('\n').map(function (l) { return l.trim(); }).filter(Boolean);
    var hasAr = /[\u0600-\u06FF]/.test(text), hasEn = /[A-Za-z]{2}/.test(text);
    // Already in both languages on separate lines: nothing to do.
    if (lines.length > 1 && hasAr && hasEn && lines.some(function (l) { return !/[\u0600-\u06FF]/.test(l); }) && lines.some(function (l) { return /[\u0600-\u06FF]/.test(l) && !/[A-Za-z]{2}/.test(l); })) return { skip: true };
    // The language with more letters is the one to translate from.
    var arCount = (text.match(/[\u0600-\u06FF]/g) || []).length, enCount = (text.match(/[A-Za-z]/g) || []).length;
    // Arabic with only a code or one stray Latin word (e.g. "DN 6 pled فلنشه") is translated from Arabic.
    var enWords = (text.match(/[A-Za-z]{3,}/g) || []).length;
    var from = arCount > 0 && (arCount >= enCount || enWords <= 1) ? 'ar' : 'en', to = from === 'ar' ? 'en' : 'ar';
    var src = partOf(lines[0], from) || partOf(text, from);
    if (!src) return { skip: true };
    var out = await viaBrowser(src, from, to);
    if (!out) out = await viaMyMemory(src, from, to);
    out = String(out).replace(/\s{2,}/g, ' ').trim();
    if (!out || out.toLowerCase() === src.toLowerCase()) throw new Error('no translation');
    return { text: out };
  }
  // Grow a description box so every line of it shows (the translation is added on a new line).
  function grow(ta) { ta.style.height = 'auto'; ta.style.height = Math.max(ta.scrollHeight + 2, 38) + 'px'; }
  function addButton(ta) {
    if (ta.dataset.tr) return;
    ta.dataset.tr = '1';
    var cell = ta.parentNode;
    cell.classList.add('tr-cell');
    var b = document.createElement('button');
    b.type = 'button';
    b.className = 'tr-btn';
    b.title = T('Translate English ↔ Arabic', 'ترجمة إنجليزي ↔ عربي');
    b.setAttribute('aria-label', b.title);
    b.innerHTML = '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5h8M8 3v2M6 5c0 4 2 7 6 9M10 5c0 3-2 7-6 9"/><path d="M13 21l4-9 4 9M14.5 18h5"/></svg><span>' + T('Translate', 'ترجمة') + '</span>';
    cell.appendChild(b);
    b.addEventListener('click', async function () {
      var text = ta.value.trim();
      if (!text) { ta.focus(); return; }
      b.classList.add('is-busy');
      try {
        var r = await translate(text);
        if (r.skip) { window.appNotice && window.appNotice('info', T('This line already has both languages (or has no words to translate).', 'هذا السطر يحتوي على اللغتين بالفعل (أو لا توجد كلمات للترجمة).')); return; }
        ta.value = text + '\n' + r.text;
        grow(ta);
        ta.dispatchEvent(new Event('input', { bubbles: true }));
        ta.dispatchEvent(new Event('change', { bubbles: true }));
      } catch (e) {
        window.appNotice && window.appNotice('error', T('Translation is not available right now (no internet or the free daily limit is used). You can type it yourself.', 'الترجمة غير متاحة الآن (لا يوجد إنترنت أو انتهى الحد اليومي المجاني). يمكنك كتابتها بنفسك.'));
      } finally { b.classList.remove('is-busy'); }
    });
  }
  function scan() {
    document.querySelectorAll(FIELD).forEach(function (ta) {
      addButton(ta);
      if (!ta.dataset.grow) { ta.dataset.grow = '1'; if (ta.value.indexOf('\n') >= 0) grow(ta); ta.addEventListener('input', function () { if (ta.value.indexOf('\n') >= 0 || ta.scrollHeight > ta.clientHeight + 2) grow(ta); }); }
    });
  }
  function start() {
    scan();
    new MutationObserver(function () { scan(); }).observe(document.body, { childList: true, subtree: true });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();

/*
 * Phones: every table can turn into cards. Each cell gets the name of its column (data-th) from the
 * table head; tables of document lines get "m-lines", the others "m-cards" (styles in mobile.css).
 */
(function () {
  function label(table) {
    var head = table.tHead && table.tHead.rows[0];
    if (!head) return;
    var names = [];
    Array.prototype.forEach.call(head.cells, function (th) {
      var sel = th.querySelector('select');
      var text = sel ? (sel.selectedOptions[0] ? sel.selectedOptions[0].textContent : '') : th.textContent;
      text = text.replace(/\s+/g, ' ').replace(/\*/g, '').trim();
      for (var k = 0; k < (th.colSpan || 1); k++) names.push(k === 0 ? text : '');
    });
    Array.prototype.forEach.call(table.tBodies, function (tb) {
      Array.prototype.forEach.call(tb.rows, function (tr) {
        var i = 0;
        Array.prototype.forEach.call(tr.cells, function (td) {
          if (!td.hasAttribute('data-th')) td.setAttribute('data-th', names[i] === '#' ? '' : (names[i] || ''));
          i += td.colSpan || 1;
        });
      });
    });
    if (table.tFoot) Array.prototype.forEach.call(table.tFoot.rows, function (tr) {
      Array.prototype.forEach.call(tr.cells, function (c, k) { if (!c.hasAttribute('data-th')) c.setAttribute('data-th', k === 0 ? '' : (names[k] || '')); });
    });
  }
  function mark() {
    document.querySelectorAll('table').forEach(function (t) {
      if (t.closest('.sheet, .doc-sheet, template, [data-preview], .no-cards')) return;
      var isLines = !!t.querySelector('tbody[data-lines], tr[data-line], tr[data-dn-line]');
      if (isLines) { t.classList.add('m-lines'); label(t); return; }
      if (t.matches('.wf-table, .data-table, .vr-table, .wf-list, table.list, .ad-table, .table')) { t.classList.add('m-cards'); label(t); }
    });
  }
  function start() {
    mark();
    var pending = false;
    new MutationObserver(function () { if (pending) return; pending = true; setTimeout(function () { pending = false; mark(); }, 120); })
      .observe(document.body, { childList: true, subtree: true });
    document.addEventListener('change', function (e) { if (e.target.closest && e.target.closest('thead')) { var t = e.target.closest('table'); t.querySelectorAll('[data-th]').forEach(function (c) { c.removeAttribute('data-th'); }); label(t); } });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
