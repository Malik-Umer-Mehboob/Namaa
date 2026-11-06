(function () {
  // Reporting page: salesman search, date range dropdown, invoice search and the invoice details box.
  // Everything here is read-only.
  document.addEventListener('DOMContentLoaded', function () {
    const root = document.querySelector('[data-report]');
    if (!root) return;

    /* ---------- Search salesman ---------- */
    const salesmanSearch = root.querySelector('[data-salesman-search]');
    const salesmanItems = Array.from(root.querySelectorAll('[data-salesman-list] > li'));
    const salesmanEmpty = root.querySelector('[data-salesman-empty]');
    salesmanSearch?.addEventListener('input', () => {
      const q = salesmanSearch.value.trim().toLowerCase();
      let shown = 0;
      salesmanItems.forEach((li) => {
        const match = q === '' || li.dataset.name.includes(q);
        li.hidden = !match;
        if (match) shown++;
      });
      if (salesmanEmpty) salesmanEmpty.hidden = shown > 0;
    });

    /* ---------- Date range dropdown ---------- */
    const rangeToggle = root.querySelector('[data-range-toggle]');
    const rangePop = root.querySelector('[data-range-pop]');
    const closeRange = () => {
      if (!rangePop || rangePop.hidden) return;
      rangePop.hidden = true;
      rangeToggle.setAttribute('aria-expanded', 'false');
    };
    rangeToggle?.addEventListener('click', (e) => {
      e.stopPropagation();
      const open = rangePop.hidden;
      rangePop.hidden = !open;
      rangeToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    rangePop?.addEventListener('click', (e) => e.stopPropagation());
    rangePop?.querySelectorAll('[data-preset-from]').forEach((btn) => {
      btn.addEventListener('click', () => {
        rangePop.querySelector('[name="from"]').value = btn.dataset.presetFrom;
        rangePop.querySelector('[name="to"]').value = btn.dataset.presetTo;
        rangePop.requestSubmit ? rangePop.requestSubmit() : rangePop.submit();
      });
    });
    document.addEventListener('click', closeRange);
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeRange(); });

    /* ---------- Search invoice ---------- */
    const rowsBody = root.querySelector('[data-invoice-rows]');
    const rows = rowsBody ? Array.from(rowsBody.querySelectorAll('tr[data-invoice-id]')) : [];
    const invoiceSearch = root.querySelector('[data-invoice-search]');
    const invoiceEmpty = root.querySelector('[data-invoice-empty]');
    invoiceSearch?.addEventListener('input', () => {
      const q = invoiceSearch.value.trim().toLowerCase();
      let shown = 0;
      rows.forEach((tr) => {
        const match = q === '' || tr.dataset.search.includes(q);
        tr.hidden = !match;
        if (match) shown++;
      });
      if (invoiceEmpty) invoiceEmpty.hidden = shown > 0;
    });

    /* ---------- Invoice details ---------- */
    const detail = root.querySelector('[data-detail]');
    if (!detail || !rows.length) return;

    const field = (name) => detail.querySelector(`[data-f="${name}"]`);
    const itemsBody = detail.querySelector('[data-items]');
    const printLink = detail.querySelector('[data-print-link]');
    const pdfButton = detail.querySelector('[data-export-pdf]');
    const pdfLabel = detail.querySelector('[data-pdf-label]');
    let controller = null;
    let current = null;

    const cell = (text, cls) => {
      const td = document.createElement('td');
      td.textContent = text;
      if (cls) td.className = cls;
      return td;
    };

    async function show(tr, scroll) {
      rows.forEach((r) => r.classList.toggle('is-selected', r === tr));
      controller?.abort();
      controller = new AbortController();
      detail.classList.add('is-loading');
      try {
        const res = await fetch(`${detail.dataset.detailUrl}?id=${encodeURIComponent(tr.dataset.invoiceId)}`, {
          credentials: 'same-origin',
          headers: { Accept: 'application/json' },
          signal: controller.signal,
        });
        const data = await res.json();
        if (!data.ok) throw new Error(data.error || 'Not found');

        ['company', 'invoice_number', 'date', 'day', 'subtotal', 'vat', 'total'].forEach((k) => {
          const el = field(k);
          if (el) el.textContent = data[k] ?? '';
        });
        const discountRow = detail.querySelector('[data-discount-row]');
        if (discountRow) {
          discountRow.hidden = !data.discount;
          field('discount').textContent = data.discount || '';
        }

        itemsBody.innerHTML = '';
        data.items.forEach((item, i) => {
          const row = document.createElement('tr');
          row.append(
            cell(String(i + 1), 'c-n'),
            cell(item.description),
            cell(item.quantity, 'num'),
            cell(item.unit_price, 'num'),
            cell(item.total, 'num'),
          );
          itemsBody.appendChild(row);
        });

        printLink.href = data.print_url;
        pdfButton.dataset.url = data.pdf_url;
        current = data;
        detail.hidden = false;
        if (scroll) detail.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      } catch (err) {
        if (err.name !== 'AbortError') {
          detail.hidden = false;
          itemsBody.innerHTML = '<tr><td colspan="5">Could not load this invoice. Reload the page and try again.</td></tr>';
        }
      } finally {
        detail.classList.remove('is-loading');
      }
    }

    rows.forEach((tr) => {
      tr.addEventListener('click', () => show(tr, true));
      tr.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          show(tr, true);
        } else if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
          e.preventDefault();
          const visible = rows.filter((r) => !r.hidden);
          const next = visible[visible.indexOf(tr) + (e.key === 'ArrowDown' ? 1 : -1)];
          if (next) { next.focus(); show(next, false); }
        }
      });
    });

    // The first invoice is shown straight away, like in the design.
    show(rows[0], false);

    /* ---------- Export PDF: build the PDF in a hidden frame and download it ---------- */
    pdfButton?.addEventListener('click', () => {
      if (!current || pdfButton.disabled) return;
      pdfButton.disabled = true;
      pdfLabel.textContent = (document.documentElement.lang === 'ar' ? 'جارٍ التحضير…' : 'Preparing…');

      const frame = document.createElement('iframe');
      frame.setAttribute('aria-hidden', 'true');
      frame.tabIndex = -1;
      frame.style.cssText = 'position:fixed;left:-10000px;top:0;width:820px;height:1200px;border:0;';

      const finish = (ok) => {
        if (ok === false) window.open(current.print_url, '_blank', 'noopener');
        window.removeEventListener('message', onMessage);
        clearTimeout(timer);
        setTimeout(() => frame.remove(), 1000);
        pdfButton.disabled = false;
        pdfLabel.textContent = 'Export PDF';
      };
      const onMessage = (e) => {
        if (e.source === frame.contentWindow && e.data && e.data.type === 'pdf-done') finish(e.data.ok !== false);
      };
      window.addEventListener('message', onMessage);
      const timer = setTimeout(() => finish(false), 45000);
      frame.src = pdfButton.dataset.url;
      document.body.appendChild(frame);
    });
  });
})();
