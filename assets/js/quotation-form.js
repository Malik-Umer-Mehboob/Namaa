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

    const discountBox = form.querySelector('[data-discount]');
    const discountToggle = form.querySelector('[data-discount-toggle]');
    const discountInput = document.getElementById('discount_amount');
    const discountOut = form.querySelector('[data-discount-total]');
    const discountLine = form.querySelector('[data-discount-line]');
    // Mode 2 form (free-text quantity, optional price, VAT switch).
    const isMode2 = form.dataset.mode === '2' || form.dataset.mode === '3';   // Mode 3 uses the same free lines
    const MODE2_VAT_RATE = 15;
    const vatToggle = form.querySelector('[data-vat-toggle]');
    const vatBox = form.querySelector('[data-vat-box]');
    const vatLine = form.querySelector('[data-vat-line]');

    const toLatinDigits = (t) => t.replace(/[٠-٩]/g, (d) => String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)));

    /* ---------- Totals ---------- */
    function recalc() {
      let subtotal = 0;
      let vatTotal = 0;
      body.querySelectorAll('[data-line]').forEach((row) => {
        const priceRaw = row.querySelector('[name$="[unit_price]"]').value.trim();
        const out = row.querySelector('[data-line-total]');

        if (isMode2) {
          // Mode 2: everything is optional. A numeric quantity multiplies the price; a worded one does not.
          if (priceRaw === '') {
            out.textContent = '—';
            return;
          }
          const qtyRaw = toLatinDigits(row.querySelector('[name$="[quantity]"]').value.trim()).replace(/,/g, '');
          const qtyN = /^\d{1,9}(\.\d{1,3})?$/.test(qtyRaw) ? parseFloat(qtyRaw) : 1;
          const taxable = round2(qtyN * num(priceRaw));
          const rateSel = row.querySelector('[name$="[vat_rate]"]');
          const lineVat = rateSel && rateSel.value !== '' ? round2((taxable * num(rateSel.value)) / 100) : 0;
          subtotal += taxable;
          vatTotal += lineVat;
          out.textContent = fmt(round2(taxable + lineVat));
          return;
        }

        // Mode 1: an empty quantity counts as 1 and a line without a price has no amount.
        const qtyRaw = row.querySelector('[name$="[quantity]"]').value.trim();
        const qty = qtyRaw === '' ? 1 : num(qtyRaw);
        const rate = num(row.querySelector('select').value);
        if (priceRaw === '') {
          out.textContent = '—';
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

      // Discount is a fixed amount taken off before VAT (same rule as the server).
      let discount = discountToggle?.checked ? round2(num(discountInput?.value || '')) : 0;
      discount = Math.min(Math.max(discount, 0), subtotal);

      if (isMode2) {
        // Mode 2: a typed subtotal replaces the sum of the lines; the switch charges 15% on the subtotal,
        // otherwise only the VAT chosen on lines counts (and none with a typed subtotal).
        const manualEl = form.querySelector('[data-manual-subtotal]');
        const linesSum = subtotal;
        if (manualEl) manualEl.placeholder = linesSum > 0 ? fmt(linesSum) : 'Type amount';
        const manualRaw = manualEl ? manualEl.value.trim().replace(/,/g, '') : '';
        const hasManual = manualRaw !== '' && !isNaN(parseFloat(manualRaw));
        if (hasManual) subtotal = round2(parseFloat(manualRaw));
        discount = Math.min(discount, subtotal);
        if (vatToggle?.checked) vatTotal = round2(((subtotal - discount) * MODE2_VAT_RATE) / 100);
        else if (hasManual) vatTotal = 0;
        else vatTotal = subtotal > 0 ? round2((vatTotal * (subtotal - discount)) / subtotal) : 0;
      } else if (discount > 0 && subtotal > 0) {
        vatTotal = round2((vatTotal * (subtotal - discount)) / subtotal);
      }

      form.querySelector('[data-subtotal]').textContent = fmt(subtotal);
      if (discountOut) discountOut.textContent = fmt(discount);
      form.querySelector('[data-vat-total]').textContent = fmt(vatTotal);
      form.querySelector('[data-grand-total]').textContent = fmt(round2(subtotal - discount + vatTotal));
    }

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
    form.querySelector('[data-manual-subtotal]')?.addEventListener('input', recalc);
    body.addEventListener('change', recalc);
    renumber();
    recalc();

    /* ---------- Expiry date follows the date of issue ---------- */
    const issueInput = form.querySelector('[data-issue-date]');
    const expiryInput = form.querySelector('[data-expiry-date]');
    // Gap to use when there is no expiry date yet (a copy keeps the gap of its original).
    const DEFAULT_VALID_DAYS = Number(expiryInput?.dataset.defaultGap || 30);
    const addDays = (iso, days) => {
      const d = new Date(`${iso}T00:00:00`);
      d.setDate(d.getDate() + days);
      return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    };
    // Keep the same gap when the issue date moves, unless the user changed the expiry date by hand.
    let gapDays = null;
    const dayDiff = (a, b) => Math.round((new Date(`${b}T00:00:00`) - new Date(`${a}T00:00:00`)) / 86400000);
    if (issueInput?.value && expiryInput?.value) gapDays = dayDiff(issueInput.value, expiryInput.value);

    // A copy's date of issue blinks until a date is picked.
    const pendingField = form.querySelector('[data-date-field]');
    const syncPending = () => pendingField?.classList.toggle('is-empty', !issueInput?.value);
    issueInput?.addEventListener('input', syncPending);
    issueInput?.addEventListener('change', syncPending);

    issueInput?.addEventListener('change', () => {
      if (!issueInput.value || !expiryInput) return;
      const gap = gapDays !== null && gapDays >= 0 ? gapDays : DEFAULT_VALID_DAYS;
      expiryInput.value = addDays(issueInput.value, gap);
    });
    expiryInput?.addEventListener('change', () => {
      if (issueInput?.value && expiryInput.value) gapDays = dayDiff(issueInput.value, expiryInput.value);
    });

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
    /* ---------- VAT toggle (Mode 2 only) ---------- */
    vatToggle?.addEventListener('change', () => {
      const on = vatToggle.checked;
      vatBox?.classList.toggle('is-on', on);
      if (vatLine && !isMode2) vatLine.hidden = !on;
      recalc();
    });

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

    /* ---------- Tax rate: × clears the choice ---------- */
    form.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-rate-clear]');
      if (!btn) return;
      // × means "no VAT": the line is counted at 0%.
      const select = btn.parentElement.querySelector('select');
      select.value = '0';
      select.dispatchEvent(new Event('change', { bubbles: true }));
      select.focus();
    });
    const markRate = (select) => select.closest('.wf-rate')?.classList.toggle('has-value', select.value !== '' && select.value !== '0');
    form.querySelectorAll('.wf-rate select').forEach(markRate);
    form.addEventListener('change', (e) => { if (e.target.matches('.wf-rate select')) markRate(e.target); });
    new MutationObserver(() => form.querySelectorAll('.wf-rate select').forEach(markRate))
      .observe(form.querySelector('[data-lines]'), { childList: true });

    /* ---------- Quantity and price are required on every used line ---------- */
    function lineUsed(row) {
      return ['textarea', '[name$="[quantity]"]', '[name$="[unit_price]"]']
        .some((sel) => (row.querySelector(sel)?.value || '').trim() !== '');
    }
    form.addEventListener('input', (e) => {
      if (e.target.matches('[data-line-required]') && e.target.value.trim() !== '') e.target.setAttribute('aria-invalid', 'false');
    });
    // Capture phase: runs before the shared "busy" handler, so a blocked save never leaves the button disabled.
    document.addEventListener('submit', (e) => {
      if (e.target !== form) return;
      const missing = [];
      body.querySelectorAll('[data-line]').forEach((row) => {
        if (!lineUsed(row)) return;
        row.querySelectorAll('[data-line-required]').forEach((el) => {
          if (el.value.trim() === '') missing.push(el);
        });
      });
      if (missing.length === 0) return;
      e.preventDefault();
      e.stopPropagation();
      missing.forEach((el) => el.setAttribute('aria-invalid', 'true'));
      missing[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
      setTimeout(() => missing[0].focus({ preventScroll: true }), 250);
    }, true);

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
          // Full customer form: show each field's message next to it.
          quick.querySelectorAll('[data-error-for]').forEach((p) => { p.hidden = true; p.textContent = ''; });
          quick.querySelectorAll('[aria-invalid="true"]').forEach((el) => el.setAttribute('aria-invalid', 'false'));
          if (!json.ok && json.errors) {
            Object.entries(json.errors).forEach(([name, msg]) => {
              const slot = quick.querySelector(`[data-error-for="${name}"]`);
              const input = quick.querySelector(`[name="${name}"]`);
              if (slot) { slot.textContent = msg; slot.hidden = false; }
              input?.setAttribute('aria-invalid', 'true');
            });
            const count = Object.keys(json.errors).length;
            throw new Error(`Details to fix: ${count}`);
          }
          if (!json.ok) throw new Error(json.error || 'Unable to save.');

          const select = document.getElementById(quick.dataset.target);
          const label = quick.dataset.kind === 'salesman' ? `${json.name} (${json.code})` : json.name;
          const option = new Option(label, String(json.id), true, true);
          select.add(option);
          select.value = String(json.id);
          select.setAttribute('aria-invalid', 'false');
          select.dispatchEvent(new Event('change', { bubbles: true }));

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
