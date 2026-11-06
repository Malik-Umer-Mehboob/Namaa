(function () {
  // Delivery note form: lines (add / remove / number), totals, "with / without prices", and "+ Create contact".
  document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('delivery-form');
    if (!form) return;
    const body = form.querySelector('[data-dn-lines]');
    const tpl = document.getElementById('dn-row-template');
    const money = (n) => (Math.round(n * 100) / 100).toFixed(2);

    function renumber() {
      body.querySelectorAll('[data-dn-line]').forEach((tr, i) => { const s = tr.querySelector('[data-dn-no]'); if (s) s.textContent = String(i + 1); });
    }
    function totals() {
      let sub = 0; let vat = 0;
      body.querySelectorAll('[data-dn-line]').forEach((tr) => {
        const q = parseFloat(tr.querySelector('[data-dn-qty]').value);
        const p = parseFloat(tr.querySelector('[data-dn-price]').value || '0');
        const r = parseFloat(tr.querySelector('[data-dn-rate]').value || '0');
        const taxable = (isNaN(q) ? 1 : q) * (isNaN(p) ? 0 : p);
        const v = Math.round(taxable * r) / 100;
        sub += taxable; vat += v;
        tr.querySelector('[data-dn-total]').textContent = money(taxable + v);
      });
      form.querySelector('[data-dn-sub]').textContent = money(sub);
      form.querySelector('[data-dn-vat]').textContent = money(vat);
      form.querySelector('[data-dn-grand]').textContent = money(sub + vat);
    }
    form.querySelector('[data-dn-add]').addEventListener('click', () => {
      const i = Number(body.dataset.next || body.children.length);
      body.dataset.next = String(i + 1);
      body.insertAdjacentHTML('beforeend', tpl.innerHTML.replace(/__I__/g, String(i)));
      renumber(); totals();
      body.lastElementChild.querySelector('textarea').focus();
    });
    body.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-dn-remove]');
      if (!btn) return;
      if (body.querySelectorAll('[data-dn-line]').length > 1) btn.closest('[data-dn-line]').remove();
      else btn.closest('[data-dn-line]').querySelectorAll('textarea, input').forEach((el) => { el.value = ''; });
      renumber(); totals();
    });
    form.addEventListener('input', totals);
    form.addEventListener('change', totals);
    form.querySelectorAll('[data-dn-type]').forEach((r) => r.addEventListener('change', () => {
      form.classList.toggle('dn-no-prices', form.querySelector('[data-dn-type]:checked').value === '0');
    }));
    renumber(); totals();

    /* "+ Create contact" window (full customer form). */
    document.querySelectorAll('[data-open-dialog]').forEach((b) => b.addEventListener('click', () => {
      const d = document.getElementById(b.getAttribute('data-open-dialog'));
      d?.showModal();
      d?.querySelector('input[type="text"]')?.focus();
    }));
    document.querySelectorAll('dialog.modal').forEach((d) => {
      d.querySelectorAll('[data-close-dialog]').forEach((b) => b.addEventListener('click', () => d.close()));
    });
    const csrf = form.querySelector('input[name="_token"]')?.value || '';
    document.querySelectorAll('[data-quick-form]').forEach((quick) => quick.addEventListener('submit', async (e) => {
      e.preventDefault();
      const errorBox = quick.querySelector('[data-quick-error]');
      if (errorBox) errorBox.hidden = true;
      const data = new FormData(quick);
      data.append('_token', csrf);
      try {
        const res = await fetch(quick.dataset.url, { method: 'POST', body: data, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf } });
        const json = await res.json();
        quick.querySelectorAll('[data-error-for]').forEach((p) => { p.hidden = true; });
        if (!json.ok) {
          Object.entries(json.errors || {}).forEach(([name, msg]) => {
            const slot = quick.querySelector(`[data-error-for="${name}"]`);
            if (slot) { slot.textContent = msg; slot.hidden = false; }
          });
          throw new Error(json.error || 'Unable to save.');
        }
        const select = document.getElementById(quick.dataset.target);
        select.add(new Option(json.name, String(json.id), true, true));
        select.value = String(json.id);
        select.dispatchEvent(new Event('change', { bubbles: true }));
        quick.reset();
        quick.closest('dialog').close();
      } catch (err) {
        if (errorBox) { errorBox.textContent = err.message; errorBox.hidden = false; }
      }
    }));
  });
})();
