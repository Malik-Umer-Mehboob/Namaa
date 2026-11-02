(function () {
  // Suggestions under an item description: items used before in this company's quotations and
  // invoices, plus the lines already on this page. Picking one fills the description and, when
  // they are still empty, the price and VAT rate.
  document.addEventListener('DOMContentLoaded', function () {
    const form = document.querySelector('form[data-preview-url]');
    if (!form) return;
    const endpoint = form.dataset.suggestUrl;
    if (!endpoint) return;

    const box = document.createElement('ul');
    box.className = 'wf-suggest';
    box.setAttribute('role', 'listbox');
    box.hidden = true;
    document.body.appendChild(box);

    let field = null;
    let items = [];
    let active = -1;
    let timer = null;
    let lastQuery = null;
    const cache = new Map();

    const isDesc = (el) => el && el.matches && el.matches('textarea[name$="[description]"]');
    const esc = (s) => s.replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

    function pageLines(q) {
      const out = [];
      form.querySelectorAll('textarea[name$="[description]"]').forEach((t) => {
        if (t === field) return;
        const v = t.value.trim();
        if (!v || (q && !v.toLowerCase().includes(q.toLowerCase()))) return;
        const row = t.closest('[data-line]');
        out.push({
          description: v,
          unit_price: row?.querySelector('[name$="[unit_price]"]')?.value || '',
          vat_rate: row?.querySelector('[name$="[vat_rate]"]')?.value || '',
        });
      });
      return out;
    }

    function place() {
      if (!field) return;
      const r = field.getBoundingClientRect();
      box.style.left = `${r.left + window.scrollX}px`;
      box.style.top = `${r.bottom + window.scrollY + 4}px`;
      box.style.minWidth = `${Math.max(r.width, 260)}px`;
    }

    function render() {
      if (!field || items.length === 0) { box.hidden = true; return; }
      const q = field.value.trim().toLowerCase();
      box.innerHTML = items.map((it, i) => {
        const d = esc(it.description);
        const k = q ? d.replace(new RegExp(`(${q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'i'), '<mark>$1</mark>') : d;
        const price = it.unit_price ? `<small>SAR ${esc(it.unit_price)}</small>` : '';
        return `<li role="option" data-i="${i}" class="${i === active ? 'is-active' : ''}" dir="auto"><span>${k}</span>${price}</li>`;
      }).join('');
      place();
      box.hidden = false;
    }

    async function load() {
      const q = field.value.trim();
      if (q === lastQuery) return render();
      lastQuery = q;
      let remote = cache.get(q);
      if (!remote) {
        try {
          const res = await fetch(`${endpoint}?q=${encodeURIComponent(q)}`, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
          const json = await res.json();
          remote = json.items || [];
          cache.set(q, remote);
        } catch (e) { remote = []; }
      }
      if (!field || field.value.trim() !== q) return;
      const seen = new Set();
      items = [...pageLines(q), ...remote].filter((it) => {
        const key = it.description.trim().toLowerCase();
        if (!key || key === q.toLowerCase() || seen.has(key)) return false;
        seen.add(key);
        return true;
      }).slice(0, 8);
      active = -1;
      render();
    }

    function choose(i) {
      const it = items[i];
      if (!it || !field) return;
      const row = field.closest('[data-line]');
      field.value = it.description;
      field.dispatchEvent(new Event('input', { bubbles: true }));
      const qty = row?.querySelector('[name$="[quantity]"]');
      const price = row?.querySelector('[name$="[unit_price]"]');
      const rate = row?.querySelector('select[name$="[vat_rate]"]');
      if (qty && qty.value.trim() === '') { qty.value = '1'; qty.dispatchEvent(new Event('input', { bubbles: true })); }
      if (price && price.value.trim() === '' && it.unit_price !== '') { price.value = it.unit_price; price.dispatchEvent(new Event('input', { bubbles: true })); }
      if (rate && it.vat_rate !== '' && Array.from(rate.options).some((o) => o.value === it.vat_rate)) {
        rate.value = it.vat_rate;
        rate.dispatchEvent(new Event('change', { bubbles: true }));
      }
      close();
      (price && price.value === '' ? price : qty || field).focus();
    }

    function close() { box.hidden = true; active = -1; }

    form.addEventListener('focusin', (e) => {
      if (!isDesc(e.target)) return;
      field = e.target;
      lastQuery = null;
      clearTimeout(timer);
      timer = setTimeout(load, 120);
    });
    form.addEventListener('input', (e) => {
      if (!isDesc(e.target) || e.target !== field) return;
      clearTimeout(timer);
      timer = setTimeout(load, 150);
    });
    form.addEventListener('keydown', (e) => {
      if (!isDesc(e.target) || box.hidden) return;
      if (e.key === 'ArrowDown') { e.preventDefault(); active = Math.min(active + 1, items.length - 1); render(); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); active = Math.max(active - 1, 0); render(); }
      else if (e.key === 'Enter' && active >= 0) { e.preventDefault(); choose(active); }
      else if (e.key === 'Escape') { close(); }
    });
    form.addEventListener('focusout', (e) => { if (isDesc(e.target)) setTimeout(() => { if (document.activeElement !== field) close(); }, 150); });
    box.addEventListener('mousedown', (e) => {
      const li = e.target.closest('li[data-i]');
      if (!li) return;
      e.preventDefault();
      choose(Number(li.dataset.i));
    });
    window.addEventListener('resize', () => { if (!box.hidden) place(); });
    window.addEventListener('scroll', () => { if (!box.hidden) place(); }, true);
  });
})();
