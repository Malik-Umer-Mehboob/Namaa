(function () {
  // Contract form: Hijri dates from the Gregorian ones (Umm al-Qura), ending date from the duration,
  // company suggestions from the customer list, and "+ Create salesman".
  document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('contract-form');
    if (!form) return;
    const $ = (sel) => form.querySelector(sel);
    const start = $('[data-ct-start]');
    const end = $('[data-ct-end]');
    const years = $('[data-ct-years]');
    const startH = $('[data-ct-start-hijri]');
    const endH = $('[data-ct-end-hijri]');

    const parse = (v) => { const [y, m, d] = (v || '').split('-').map(Number); return y ? new Date(Date.UTC(y, m - 1, d)) : null; };
    const iso = (d) => d.toISOString().slice(0, 10);
    // Hijri (Umm al-Qura) as dd-mm-yyyy (field and hint).
    function hijri(value, style) {
      const d = parse(value);
      if (!d) return '';
      try {
        if (style === 'numeric') {
          const parts = new Intl.DateTimeFormat('en-u-ca-islamic-umalqura-nu-latn', { day: '2-digit', month: '2-digit', year: 'numeric', timeZone: 'UTC' }).formatToParts(d);
          const get = (t) => (parts.find((p) => p.type === t) || {}).value || '';
          // Day-month-year in digits, like every other date in the app.
          return `${get('day')}-${get('month')}-${get('year').replace(/\D/g, '')}`;
        }
        // Hint under the field: the same date in digits, Western and Arabic numerals.
        const p = new Intl.DateTimeFormat('en-u-ca-islamic-umalqura-nu-latn', { day: '2-digit', month: '2-digit', year: 'numeric', timeZone: 'UTC' }).formatToParts(d);
        const g = (t) => (p.find((x) => x.type === t) || {}).value || '';
        const latin = `${g('day')}-${g('month')}-${g('year').replace(/\D/g, '')}`;
        const arabicDigits = latin.replace(/\d/g, (c) => '٠١٢٣٤٥٦٧٨٩'[c]);
        return latin + ' AH · ' + arabicDigits + ' هـ';
      } catch (e) { return ''; }
    }
    // A Hijri field follows its Gregorian date until the user types in it.
    function syncHijri(input, gregorian, hintSel) {
      if (!input) return;
      if (input.dataset.manual !== '1') input.value = hijri(gregorian.value, 'numeric');
      const hint = form.querySelector(hintSel);
      if (hint) hint.textContent = hijri(gregorian.value, 'words');
    }
    [startH, endH].forEach((el) => el?.addEventListener('input', () => { el.dataset.manual = el.value.trim() === '' ? '' : '1'; }));
    if (startH && startH.value.trim() !== '' && startH.value !== hijri(start.value, 'numeric')) startH.dataset.manual = '1';
    if (endH && endH.value.trim() !== '' && endH.value !== hijri(end.value, 'numeric')) endH.dataset.manual = '1';

    function fillEnd() {
      const y = Number(years.value);
      const s = parse(start.value);
      if (!y || !s) return;
      const e = new Date(Date.UTC(s.getUTCFullYear() + y, s.getUTCMonth(), s.getUTCDate()));
      e.setUTCDate(e.getUTCDate() - 1);
      end.value = iso(e);
    }
    start.addEventListener('change', () => { fillEnd(); syncHijri(startH, start, '[data-ct-start-hint]'); syncHijri(endH, end, '[data-ct-end-hint]'); });
    years.addEventListener('change', () => { fillEnd(); syncHijri(endH, end, '[data-ct-end-hint]'); });
    end.addEventListener('change', () => { years.value = ''; syncHijri(endH, end, '[data-ct-end-hint]'); });
    syncHijri(startH, start, '[data-ct-start-hint]');
    syncHijri(endH, end, '[data-ct-end-hint]');

    /*
     * Pick-or-type fields (company, city, neighbourhood, street, contract type): clicking shows the values
     * used before; typing filters them; "+ Add …" keeps a new value. Picking a customer as company fills
     * its address.
     */
    let customers = [];
    let suggest = {};
    try { customers = JSON.parse(form.dataset.customers || '[]'); } catch (e) { customers = []; }
    try { suggest = JSON.parse(form.dataset.suggest || '{}'); } catch (e) { suggest = {}; }
    const customerId = $('[data-ct-customer-id]');
    const esc = (s) => String(s).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
    const box = document.createElement('ul');
    box.className = 'wf-suggest ct-pick-list';
    box.hidden = true;
    document.body.appendChild(box);
    let field = null;
    let items = [];
    let active = -1;

    function valuesFor(input) {
      const key = input.dataset.ctPick;
      if (key === 'companies') {
        const seen = new Set();
        const list = [];
        customers.forEach((c) => { seen.add(c.name.toLowerCase()); list.push({ label: c.name, sub: c.city || '', customer: c }); });
        (suggest.companies || []).forEach((n) => { if (!seen.has(n.toLowerCase())) { seen.add(n.toLowerCase()); list.push({ label: n, sub: '' }); } });
        return list;
      }
      return (suggest[key] || []).map((v) => ({ label: v, sub: '' }));
    }
    function place() {
      const r = field.getBoundingClientRect();
      box.style.left = `${r.left + window.scrollX}px`;
      box.style.top = `${r.bottom + window.scrollY + 4}px`;
      box.style.minWidth = `${r.width}px`;
      box.style.maxWidth = `${Math.max(r.width, 320)}px`;
    }
    function render() {
      const q = field.value.trim();
      const ql = q.toLowerCase();
      items = valuesFor(field).filter((it) => !ql || it.label.toLowerCase().includes(ql)).slice(0, 50);
      const exact = valuesFor(field).some((it) => it.label.toLowerCase() === ql);
      let html = items.map((it, i) => `<li data-i="${i}" class="${i === active ? 'is-active' : ''}${it.label === field.value ? ' is-chosen' : ''}" dir="auto"><span>${esc(it.label)}</span>${it.sub ? `<small>${esc(it.sub)}</small>` : ''}</li>`).join('');
      if (!items.length && !q) html = '<li class="ct-pick-empty">Nothing saved yet — type to add.</li>';
      const addLabel = field.dataset.ctAddLabel || 'Add';
      html += q && !exact
        ? `<li class="ct-pick-add" data-add="1">+ ${esc(addLabel)}: <strong dir="auto">${esc(q)}</strong></li>`
        : `<li class="ct-pick-add is-hint" data-add="0">+ ${esc(addLabel)} — type the new name above</li>`;
      box.innerHTML = html;
      place();
      box.hidden = false;
    }
    function close() { box.hidden = true; active = -1; }
    function choose(i) {
      const it = items[i];
      if (!it) return;
      field.value = it.label;
      if (field.dataset.ctPick === 'companies') {
        customerId.value = it.customer ? String(it.customer.id) : '';
        if (it.customer) {
          const fill = (sel, v) => { const el = $(sel); if (el && v) el.value = v; };
          fill('[data-ct-city]', it.customer.city);
          fill('[data-ct-district]', it.customer.district);
          fill('[data-ct-street]', it.customer.street);
        }
      }
      close();
    }
    form.querySelectorAll('[data-ct-pick]').forEach((input) => {
      input.closest('.field')?.classList.add('ct-pick');
      const open = () => { field = input; active = -1; render(); };
      input.addEventListener('focus', open);
      input.addEventListener('click', open);
      input.addEventListener('input', () => {
        if (input.dataset.ctPick === 'companies') customerId.value = '';
        field = input; active = -1; render();
      });
      input.addEventListener('keydown', (e) => {
        if (box.hidden || field !== input) return;
        if (e.key === 'ArrowDown') { e.preventDefault(); active = Math.min(active + 1, items.length - 1); render(); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); active = Math.max(active - 1, 0); render(); }
        else if (e.key === 'Enter') { e.preventDefault(); if (active >= 0) choose(active); else close(); }
        else if (e.key === 'Escape' || e.key === 'Tab') { close(); }
      });
      input.addEventListener('blur', () => setTimeout(() => { if (field === input && document.activeElement !== input) close(); }, 150));
    });
    box.addEventListener('mousedown', (e) => {
      const li = e.target.closest('li');
      if (!li) return;
      e.preventDefault();
      if (li.dataset.i !== undefined) { choose(Number(li.dataset.i)); return; }
      if (li.dataset.add === '1') { close(); field.blur(); }   // keep the typed new value
      else if (li.dataset.add === '0') { field.focus(); }
    });
    window.addEventListener('scroll', () => { if (!box.hidden && field) place(); }, true);
    window.addEventListener('resize', () => { if (!box.hidden && field) place(); });

    /* Fields used only by Template 2 show when Template 2 is chosen. */
    const tplRadios = form.querySelectorAll('[data-ct-template]');
    const syncTemplate = () => {
      const two = Array.from(tplRadios).some((r) => r.checked && r.value === '2');
      form.querySelectorAll('[data-t2-only]').forEach((el) => { el.hidden = !two; });
    };
    tplRadios.forEach((r) => r.addEventListener('change', syncTemplate));
    syncTemplate();

    /* "+ Create salesman" window */
    const csrf = form.querySelector('input[name="_token"]')?.value || '';
    document.querySelectorAll('[data-open-dialog]').forEach((btn) => btn.addEventListener('click', () => {
      const dialog = document.getElementById(btn.getAttribute('data-open-dialog'));
      dialog?.showModal();
      dialog?.querySelector('input[type="text"]')?.focus();
    }));
    document.querySelectorAll('dialog.modal').forEach((dialog) => {
      dialog.querySelectorAll('[data-close-dialog]').forEach((b) => b.addEventListener('click', () => dialog.close()));
      dialog.addEventListener('click', (e) => { if (e.target === dialog) dialog.close(); });
    });
    const quick = document.querySelector('[data-ct-quick-salesman]');
    quick?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const errorBox = quick.querySelector('[data-quick-error]');
      const submit = quick.querySelector('[type="submit"]');
      errorBox.hidden = true;
      submit.disabled = true;
      const data = new FormData(quick);
      data.append('_token', csrf);
      try {
        const res = await fetch(quick.dataset.url, { method: 'POST', body: data, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf } });
        const json = await res.json();
        if (!json.ok) throw new Error(json.error || 'Unable to save.');
        const select = document.getElementById('salesman_id');
        select.add(new Option(`${json.name} (${json.code})`, String(json.id), true, true));
        select.value = String(json.id);
        select.dispatchEvent(new Event('change', { bubbles: true }));
        quick.reset();
        quick.closest('dialog').close();
      } catch (err) {
        errorBox.textContent = err instanceof SyntaxError ? 'Your session may have expired. Reload the page and try again.' : err.message;
        errorBox.hidden = false;
      } finally {
        submit.disabled = false;
      }
    });
  });
})();
