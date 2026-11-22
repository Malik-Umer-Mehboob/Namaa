(function () {
  document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('invoice-form');
    if (!form) return;

    const body = form.querySelector('[data-lines]');
    const template = document.getElementById('line-template');
    let counter = Number(body.dataset.next || body.children.length);

    const round2 = (n) => Math.round((n + 1e-9) * 100) / 100;
    const fmt = (n) => n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const num = (v) => {
      const n = parseFloat(String(v).replace(/,/g, ''));
      return Number.isFinite(n) ? n : 0;
    };

    const discountBox = form.querySelector('[data-discount]');
    const discountToggle = form.querySelector('[data-discount-toggle]');
    const discountInput = document.getElementById('discount_amount');
    const discountOut = form.querySelector('[data-discount-total]');
    const discountLine = form.querySelector('[data-discount-line]');
    const dateField = form.querySelector('[data-date-field]');
    const dateInput = document.getElementById('invoice_date');
    const formAlert = form.querySelector('[data-form-alert]');

    /* ---------- Totals (same rules as the server) ---------- */
    function recalc() {
      let subtotal = 0;
      let taxable15 = 0;
      let vatTotal = 0;
      body.querySelectorAll('[data-line]').forEach((row) => {
        const desc = row.querySelector('textarea').value.trim();
        const qtyRaw = row.querySelector('[name$="[quantity]"]').value.trim();
        const priceRaw = row.querySelector('[name$="[unit_price]"]').value.trim();
        const rate = num(row.querySelector('select').value);
        const out = row.querySelector('[data-line-total]');
        if (desc === '' && qtyRaw === '' && priceRaw === '') {
          out.textContent = '0.00';
          return;
        }
        const taxable = round2(num(qtyRaw) * num(priceRaw));
        const vat = round2((taxable * rate) / 100);
        subtotal += taxable;
        vatTotal += vat;
        if (rate > 0) taxable15 += taxable;
        out.textContent = fmt(round2(taxable + vat));
      });
      subtotal = round2(subtotal);
      vatTotal = round2(vatTotal);

      // Discount is a fixed amount taken off before VAT.
      let discount = discountToggle?.checked ? round2(num(discountInput?.value || '')) : 0;
      discount = Math.min(Math.max(discount, 0), subtotal);
      // Same rule as the server: VAT on the total after discount (15% lines only).
      if (subtotal > 0) {
        const share = taxable15 / subtotal;
        vatTotal = round2(Math.max(0, taxable15 - discount * share) * 0.15);
      }

      form.querySelector('[data-subtotal]').textContent = fmt(subtotal);
      if (discountOut) discountOut.textContent = fmt(discount);
      form.querySelector('[data-vat-total]').textContent = fmt(vatTotal);
      const grand = round2(subtotal - discount + vatTotal);
      form.querySelector('[data-grand-total]').textContent = fmt(grand);

      // Retention: % of the subtotal after discount, or a fixed amount; total and VAT do not change.
      const retToggle = form.querySelector('[data-retention-toggle]');
      if (retToggle) {
        const on = retToggle.checked;
        const val = num(form.querySelector('[data-retention-value]')?.value || '');
        const mode = form.querySelector('[data-retention-mode]')?.value || 'percent';
        let ret = on ? (mode === 'amount' ? round2(val) : round2((subtotal - discount) * val / 100)) : 0;
        ret = Math.min(Math.max(ret, 0), grand);
        form.querySelector('[data-retention-total]').textContent = fmt(ret);
        form.querySelector('[data-net-due]').textContent = fmt(round2(grand - ret));
        form.querySelector('[data-retention-line]').hidden = !on;
        form.querySelector('[data-retention-net]').hidden = !on;
      }
    }

    /* Retention switch: enable the fields and recalculate. */
    const retBox = form.querySelector('[data-retention]');
    form.querySelector('[data-retention-toggle]')?.addEventListener('change', (e) => {
      const on = e.target.checked;
      retBox.classList.toggle('is-on', on);
      retBox.querySelectorAll('[data-retention-value], [data-retention-mode]').forEach((el) => { el.disabled = !on; });
      if (on) retBox.querySelector('[data-retention-value]').focus();
      recalc();
    });

    /* ---------- Line numbers (1, 2, 3 …) while typing, not only after saving ---------- */
    function renumber() {
      body.querySelectorAll('[data-line]').forEach((row, i) => {
        const no = row.querySelector('[data-line-no]');
        if (no) no.textContent = String(i + 1);
      });
    }

    /* ---------- Lines ---------- */
    function addLine(focus) {
      body.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__I__', String(counter++)));
      if (focus) body.lastElementChild.querySelector('textarea')?.focus();
      renumber();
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
      renumber();
      recalc();
    });

    body.addEventListener('input', recalc);
    body.addEventListener('change', recalc);
    renumber();
    recalc();

    /* ---------- Discount toggle ---------- */
    discountToggle?.addEventListener('change', () => {
      const on = discountToggle.checked;
      discountBox?.classList.toggle('is-on', on);
      if (discountLine) discountLine.hidden = !on;
      if (discountInput) {
        discountInput.disabled = !on;
        // Wait for the open animation before focusing the field.
        if (on) setTimeout(() => discountInput.focus(), 180);
      }
      recalc();
    });
    discountInput?.addEventListener('input', recalc);
    form.querySelector('[data-retention-value]')?.addEventListener('input', recalc);
    form.querySelector('[data-retention-mode]')?.addEventListener('change', recalc);

    /* ---------- Date: blinks until a date is picked ---------- */
    const syncDate = () => dateField?.classList.toggle('is-empty', !dateInput.value);
    dateInput?.addEventListener('input', syncDate);
    dateInput?.addEventListener('change', syncDate);
    syncDate();

    /* ---------- Expiry date follows the date of issue ---------- */
    const expiryInput = form.querySelector('[data-expiry-date]');
    // Gap to use when there is no expiry date yet (a copy keeps the gap of its original).
    const DEFAULT_VALID_DAYS = Number(expiryInput?.dataset.defaultGap || 30);
    const addDays = (iso, days) => {
      const d = new Date(`${iso}T00:00:00`);
      d.setDate(d.getDate() + days);
      return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    };
    const dayDiff = (a, b) => Math.round((new Date(`${b}T00:00:00`) - new Date(`${a}T00:00:00`)) / 86400000);
    // Keep the same gap when the issue date moves, unless the user set the expiry date by hand.
    let gapDays = dateInput?.value && expiryInput?.value ? dayDiff(dateInput.value, expiryInput.value) : null;

    dateInput?.addEventListener('change', () => {
      if (!dateInput.value || !expiryInput) return;
      const gap = gapDays !== null && gapDays >= 0 ? gapDays : DEFAULT_VALID_DAYS;
      expiryInput.value = addDays(dateInput.value, gap);
      expiryInput.setAttribute('aria-invalid', 'false');
      expiryInput.closest('.field')?.querySelector('.error')?.remove();
    });
    expiryInput?.addEventListener('change', () => {
      if (dateInput?.value && expiryInput.value) gapDays = dayDiff(dateInput.value, expiryInput.value);
    });

    /* ---------- Customer: search, quotation check, fill saved details ---------- */
    const customerSelect = form.querySelector('[data-customer-select]');
    const mismatchMsg = form.querySelector('[data-customer-mismatch]');
    const customerFields = form.querySelector('[data-customer-fields]');
    const countryChip = form.querySelector('[data-country-chip]');
    const quotationCustomer = customerSelect?.dataset.quotationCustomer || '';

    // A converted invoice must keep the quotation's customer.
    function customerMismatch() {
      return quotationCustomer !== '' && customerSelect.value !== '' && customerSelect.value !== quotationCustomer;
    }

    function syncMismatch() {
      if (!mismatchMsg) return;
      const bad = customerMismatch();
      mismatchMsg.hidden = !bad;
      if (bad) customerSelect.setAttribute('aria-invalid', 'true');
    }

    // Saudi National Address numbers have fixed lengths; other GCC countries are more flexible.
    function applyCountry(code, label) {
      if (countryChip && label) countryChip.textContent = label;
      if (!customerFields) return;
      customerFields.dataset.country = code;
      const sa = code === 'SA';
      const limits = { customer_building_number: sa ? 4 : 10, customer_postal_code: sa ? 5 : 10, customer_additional_number: sa ? 4 : 10 };
      Object.entries(limits).forEach(([id, max]) => {
        const input = document.getElementById(id);
        if (input) input.maxLength = max;
      });
    }

    // Short summary under the customer (VAT number and address from the customer record) with an edit link.
    const summary = form.querySelector('[data-cust-summary]');
    function renderSummary() {
      if (!summary) return;
      const body = summary.querySelector('[data-cust-summary-body]');
      const v = (id) => (document.getElementById(id)?.value || '').trim();
      const addr = [v('customer_building_number'), v('customer_street_address'), v('customer_district'), v('customer_city'), v('customer_postal_code')].filter(Boolean).join(', ');
      const vat = v('customer_vat_number');
      const id = customerSelect?.value || '';
      if (!id) { body.innerHTML = ''; return; }
      const esc = (t) => t.replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
      body.innerHTML =
        '<span><b>VAT</b> ' + (vat ? esc(vat) : '<em>not added</em>') + '</span>' +
        '<span><b>Address</b> ' + (addr ? esc(addr) : '<em>not added</em>') + '</span>' +
        '<a href="' + summary.dataset.editUrl + '?id=' + encodeURIComponent(id) + '" target="_blank" rel="noopener">✎ Edit customer</a>';
    }
    // Back from editing the customer in another tab: load the saved details again.
    window.addEventListener('focus', () => { if (customerSelect?.value) loadCustomer(customerSelect.value, true); });

    async function loadCustomer(id, fillFields) {
      if (!id || !form.dataset.customerUrl) return;
      try {
        const res = await fetch(`${form.dataset.customerUrl}?id=${encodeURIComponent(id)}`, {
          credentials: 'same-origin',
          headers: { Accept: 'application/json' },
        });
        const json = await res.json();
        if (!json.ok || customerSelect.value !== String(id)) return;
        applyCountry(json.country_code, json.country);
        if (!fillFields) return;
        Object.entries(json.fields).forEach(([name, value]) => {
          const input = document.getElementById(name);
          if (!input) return;
          input.value = value;
          input.setAttribute('aria-invalid', 'false');
          input.closest('.field')?.querySelector('.error')?.remove();
        });
        renderSummary();
        // Tell the live preview that the customer details changed.
        form.dispatchEvent(new Event('input', { bubbles: true }));
        customerFields?.classList.remove('is-filled');
        void customerFields?.offsetWidth;
        customerFields?.classList.add('is-filled');
      } catch (err) {
        // Leave the fields as they are; the user can still type the details.
      }
    }

    customerSelect?.addEventListener('change', () => {
      form.querySelector('[data-customer-error]')?.remove();
      if (customerSelect.value !== '') customerSelect.setAttribute('aria-invalid', 'false');
      syncMismatch();
      loadCustomer(customerSelect.value, true);
    });
    syncMismatch();
    // After a failed save the typed details stay; only refresh the country.
    if (customerSelect?.value) loadCustomer(customerSelect.value, false);
    renderSummary();

    document.querySelectorAll('[data-filter-for]').forEach((box) => {
      const select = document.getElementById(box.dataset.filterFor);
      if (!select) return;

      const visibleOptions = () => Array.from(select.options).filter((o) => o.value !== '' && !o.hidden);
      const pick = (value) => {
        if (select.value === value) return;
        select.value = value;
        select.dispatchEvent(new Event('change', { bubbles: true }));
      };

      box.addEventListener('input', () => {
        const q = box.value.trim().toLowerCase();
        Array.from(select.options).forEach((o) => {
          if (o.value === '') return;
          o.hidden = q !== '' && !o.textContent.toLowerCase().includes(q);
        });
        const visible = visibleOptions();
        if (q !== '' && visible.length === 1) pick(visible[0].value);
      });

      box.addEventListener('keydown', (e) => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        const first = visibleOptions()[0];
        if (first) pick(first.value);
      });
    });

    /* ---------- Clear the red state as soon as a field is filled ---------- */
    form.addEventListener('input', (e) => {
      const el = e.target;
      if (el.matches('[data-required]') && el.value.trim() !== '') el.setAttribute('aria-invalid', 'false');
    });
    form.addEventListener('change', (e) => {
      const el = e.target;
      if (el === customerSelect) return;
      if (el.matches('[data-required]') && el.value.trim() !== '') el.setAttribute('aria-invalid', 'false');
    });

    /* ---------- Invoice type: standard (B2B) or simplified (B2C) ---------- */
    // On a simplified invoice the customer's VAT number and address are optional.
    function syncType() {
      // A credit/debit note has a fixed type (a hidden field) taken from its invoice.
      const type = form.querySelector('[data-type-radio]:checked')?.value ?? form.querySelector('[data-fixed-type]')?.value;
      const simplified = type === 'simplified';
      form.classList.toggle('is-simplified', simplified);
      form.querySelectorAll('[data-std-required]').forEach((input) => {
        if (simplified) {
          input.removeAttribute('data-required');
          input.setAttribute('aria-invalid', 'false');
          input.closest('.field')?.querySelector('.error')?.remove();
        } else {
          input.setAttribute('data-required', '');
        }
      });
    }
    form.querySelectorAll('[data-type-radio]').forEach((radio) => radio.addEventListener('change', syncType));
    syncType();

    /* ---------- Save draft / Save & issue ---------- */
    const saveAction = form.querySelector('[data-save-action]');
    // The save buttons live in the top bar (outside the form).
    document.querySelectorAll('[data-save]').forEach((btn) => {
      btn.addEventListener('click', (e) => {
        if (btn.dataset.save === 'issue') {
          const ok = window.confirm('Finalize this document now?\n\nIt gets its number and the ZATCA QR code, and after that it can no longer be edited or deleted.');
          if (!ok) {
            e.preventDefault();
            return;
          }
        }
        if (saveAction) saveAction.value = btn.dataset.save;
      });
    });

    /* ---------- "+ Add salesman" without leaving the invoice ---------- */
    const csrf = form.querySelector('input[name="_token"]')?.value || '';
    document.querySelectorAll('[data-open-dialog]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const dialog = document.getElementById(btn.getAttribute('data-open-dialog'));
        if (!dialog) return;
        dialog.showModal();
        dialog.querySelector('input[type="text"]')?.focus();
      });
    });
    document.querySelectorAll('dialog.modal').forEach((dialog) => {
      dialog.querySelectorAll('[data-close-dialog]').forEach((b) => b.addEventListener('click', () => dialog.close()));
      dialog.addEventListener('click', (e) => { if (e.target === dialog) dialog.close(); });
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
        data.append('_token', csrf);
        try {
          const res = await fetch(quick.dataset.url, {
            method: 'POST', body: data, credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
          });
          const json = await res.json();
          quick.querySelectorAll('[data-error-for]').forEach((p) => { p.hidden = true; p.textContent = ''; });
          if (!json.ok && json.errors) {
            Object.entries(json.errors).forEach(([name, msg]) => {
              const slot = quick.querySelector(`[data-error-for="${name}"]`);
              if (slot) { slot.textContent = msg; slot.hidden = false; }
              quick.querySelector(`[name="${name}"]`)?.setAttribute('aria-invalid', 'true');
            });
            throw new Error(`Details to fix: ${Object.keys(json.errors).length}`);
          }
          if (!json.ok) throw new Error(json.error || 'Unable to save.');
          const select = document.getElementById(quick.dataset.target);
          // Salesmen show their code; customers just their name.
          const option = new Option(json.code ? `${json.name} (${json.code})` : json.name, String(json.id), true, true);
          select.add(option);
          select.value = String(json.id);
          select.setAttribute('aria-invalid', 'false');
          select.dispatchEvent(new Event('change', { bubbles: true }));
          quick.reset();
          dialog.close();
        } catch (err) {
          errorBox.textContent = err instanceof SyntaxError ? 'Your session may have expired. Reload the page and try again.' : err.message;
          errorBox.hidden = false;
        } finally {
          submit.disabled = false;
        }
      });
    });

    /* ---------- Tax rate: × clears the choice ---------- */
    form.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-rate-clear]');
      if (!btn) return;
      const select = btn.parentElement.querySelector('select');
      select.value = '';
      select.dispatchEvent(new Event('change', { bubbles: true }));
    });
    const markRate = (select) => select.closest('.wf-rate')?.classList.toggle('has-value', select.value !== '');
    form.querySelectorAll('.wf-rate select').forEach(markRate);
    form.addEventListener('change', (e) => { if (e.target.matches('.wf-rate select')) markRate(e.target); });
    const linesBox = form.querySelector('[data-lines]');
    if (linesBox) new MutationObserver(() => form.querySelectorAll('.wf-rate select').forEach(markRate)).observe(linesBox, { childList: true });

    /* ---------- Check required fields before sending ---------- */
    function lineIsEmpty(row) {
      return ['textarea', '[name$="[quantity]"]', '[name$="[unit_price]"]']
        .every((sel) => row.querySelector(sel).value.trim() === '');
    }

    function missingFields() {
      const missing = [];
      form.querySelectorAll('[data-required]').forEach((el) => {
        const row = el.closest('[data-line]');
        // A fully empty line is skipped by the server, so it is not an error.
        if (row && lineIsEmpty(row)) return;
        if (el.value.trim() === '') missing.push(el);
      });
      if (customerMismatch() && !missing.includes(customerSelect)) missing.unshift(customerSelect);
      // At least one line is needed.
      const rows = Array.from(form.querySelectorAll('[data-line]'));
      if (rows.length && rows.every(lineIsEmpty)) {
        rows[0].querySelectorAll('[data-required]').forEach((el) => missing.push(el));
      }
      return missing;
    }

    // Capture phase on the document runs before the shared "busy" handler, so a blocked
    // submit never leaves the Save button disabled.
    document.addEventListener('submit', (e) => {
      if (e.target !== form) return;
      const missing = missingFields();
      if (missing.length === 0) {
        if (formAlert) formAlert.hidden = true;
        return;
      }
      e.preventDefault();
      e.stopPropagation();
      missing.forEach((el) => el.setAttribute('aria-invalid', 'true'));
      if (formAlert) formAlert.hidden = false;

      const first = missing[0];
      first.scrollIntoView({ behavior: 'smooth', block: 'center' });
      setTimeout(() => first.focus({ preventScroll: true }), 250);
    }, true);
  });
})();

/* Refill tracking: shown when any line is a "Refill"; next refill = last refill + 6 months; days left in red. */
(function () {
  document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('invoice-form');
    const box = document.querySelector('[data-refill-box]');
    if (!form || !box) return;
    const last = box.querySelector('[data-refill-last]');
    const next = box.querySelector('[data-refill-next]');
    const out = box.querySelector('[data-refill-remaining]');
    const parse = (v) => { const [y, m, d] = (v || '').split('-').map(Number); return y ? new Date(Date.UTC(y, m - 1, d)) : null; };
    const iso = (d) => d.toISOString().slice(0, 10);
    function sync() {
      const refill = Array.from(form.querySelectorAll('[data-line-kind]')).some((s) => s.value === 'refill');
      box.hidden = !refill;
    }
    function remaining() {
      const n = parse(next.value);
      if (!n) { out.textContent = ''; return; }
      const t = new Date(); const today = Date.UTC(t.getFullYear(), t.getMonth(), t.getDate());
      const days = Math.round((n.getTime() - today) / 86400000);
      const ar = document.documentElement.lang === 'ar';
      out.textContent = ar
        ? (days > 0 ? `الخدمة القادمة بعد ${days} يوم` : (days === 0 ? 'الخدمة القادمة اليوم' : `متأخرة ${-days} يوم`))
        : (days > 0 ? `Next service in ${days} day${days === 1 ? '' : 's'}` : (days === 0 ? 'Next service is today' : `Overdue by ${-days} day${days === -1 ? '' : 's'}`));
    }
    last.addEventListener('change', () => {
      const d = parse(last.value);
      if (!d) return;
      const n = new Date(Date.UTC(d.getUTCFullYear(), d.getUTCMonth() + 6, d.getUTCDate()));
      next.value = iso(n);
      remaining();
    });
    next.addEventListener('change', remaining);
    form.addEventListener('change', (e) => { if (e.target.matches('[data-line-kind]')) sync(); });
    new MutationObserver(sync).observe(form.querySelector('[data-lines]'), { childList: true });
    sync();
    remaining();
  });
})();
