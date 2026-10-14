(function () {
  document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('quotation-form');
    if (!form) return;

    const body = form.querySelector('[data-lines]');
    const template = document.getElementById('line-template');
    const token = form.querySelector('input[name="_token"]')?.value || '';
    let counter = Number(body.dataset.next || body.children.length);

    const round2 = (n) => Math.round((n + 1e-9) * 100) / 100;
    const fmt = (n) => n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const num = (v) => {
      const n = parseFloat(String(v).replace(/,/g, ''));
      return Number.isFinite(n) ? n : 0;
    };

    /* ---------- Totals ---------- */
    function recalc() {
      let subtotal = 0;
      let vatTotal = 0;
      body.querySelectorAll('[data-line]').forEach((row) => {
        const desc = row.querySelector('textarea').value.trim();
        const qty = num(row.querySelector('[name$="[quantity]"]').value);
        const priceRaw = row.querySelector('[name$="[unit_price]"]').value.trim();
        const rate = num(row.querySelector('select').value);
        const out = row.querySelector('[data-line-total]');

        if (desc === '' && priceRaw === '') {
          out.textContent = '0.00';
          return;
        }
        const taxable = round2(qty * num(priceRaw));
        const vat = round2((taxable * rate) / 100);
        subtotal += taxable;
        vatTotal += vat;
        out.textContent = fmt(round2(taxable + vat));
      });
      subtotal = round2(subtotal);
      vatTotal = round2(vatTotal);
      form.querySelector('[data-subtotal]').textContent = fmt(subtotal);
      form.querySelector('[data-vat-total]').textContent = fmt(vatTotal);
      form.querySelector('[data-grand-total]').textContent = fmt(round2(subtotal + vatTotal));
    }

    /* ---------- Lines ---------- */
    function addLine(focus) {
      body.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__I__', String(counter++)));
      if (focus) body.lastElementChild.querySelector('textarea')?.focus();
      recalc();
    }

    form.querySelector('[data-add-line]')?.addEventListener('click', () => addLine(true));

    form.querySelector('[data-clear-lines]')?.addEventListener('click', () => {
      body.innerHTML = '';
      addLine(false);
    });

    body.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-remove-line]');
      if (!btn) return;
      btn.closest('[data-line]').remove();
      if (!body.querySelector('[data-line]')) addLine(false);
      recalc();
    });

    body.addEventListener('input', recalc);
    body.addEventListener('change', recalc);
    recalc();

    /* ---------- Customer search box ---------- */
    document.querySelectorAll('[data-filter-for]').forEach((box) => {
      const select = document.getElementById(box.dataset.filterFor);
      if (!select) return;

      const visibleOptions = () =>
        Array.from(select.options).filter((o) => o.value !== '' && !o.hidden);

      box.addEventListener('input', () => {
        const q = box.value.trim().toLowerCase();
        Array.from(select.options).forEach((o) => {
          if (o.value === '') return;
          o.hidden = q !== '' && !o.textContent.toLowerCase().includes(q);
        });
        const visible = visibleOptions();
        if (q !== '' && visible.length === 1) select.value = visible[0].value;
      });

      box.addEventListener('keydown', (e) => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        const first = visibleOptions()[0];
        if (first) select.value = first.value;
      });
    });

    /* ---------- Dialogs + quick add ---------- */
    document.querySelectorAll('[data-open-dialog]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const dialog = document.getElementById(btn.getAttribute('data-open-dialog'));
        if (!dialog) return;
        dialog.showModal();
        dialog.querySelector('input[type="text"]')?.focus();
      });
    });

    document.querySelectorAll('dialog.modal').forEach((dialog) => {
      dialog.querySelectorAll('[data-close-dialog]').forEach((btn) => {
        btn.addEventListener('click', () => dialog.close());
      });
      dialog.addEventListener('click', (e) => {
        if (e.target === dialog) dialog.close();
      });
    });

    document.querySelectorAll('[data-quick-form]').forEach((quick) => {
      const dialog = quick.closest('dialog');
      const errorBox = quick.querySelector('[data-quick-error]');
      const submit = quick.querySelector('[type="submit"]');

      quick.addEventListener('submit', async (e) => {
        e.preventDefault();
        errorBox.hidden = true;
        submit.disabled = true;

        const data = new FormData(quick);
        data.append('_token', token);

        try {
          const res = await fetch(quick.dataset.url, {
            method: 'POST',
            body: data,
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token },
          });
          const json = await res.json();
          if (!json.ok) throw new Error(json.error || 'Unable to save.');

          const select = document.getElementById(quick.dataset.target);
          const label = quick.dataset.kind === 'salesman' ? `${json.name} (${json.code})` : json.name;
          const option = new Option(label, String(json.id), true, true);
          select.add(option);
          select.value = String(json.id);
          select.setAttribute('aria-invalid', 'false');

          quick.reset();
          dialog.close();
        } catch (err) {
          errorBox.textContent = err instanceof SyntaxError
            ? 'Your session may have expired. Reload the page and try again.'
            : err.message;
          errorBox.hidden = false;
        } finally {
          submit.disabled = false;
        }
      });
    });
  });
})();
