(function () {
  document.addEventListener('DOMContentLoaded', function () {
    const bar = document.querySelector('[data-bulk-bar]');
    if (!bar) return;

    const mode = bar.dataset.mode;
    const status = bar.querySelector('[data-bulk-status]');
    const clearBtn = bar.querySelector('[data-bulk-clear]');
    const toggle = bar.querySelector('[data-kebab-toggle]');
    const menu = bar.querySelector('[data-kebab-menu]');
    const toInvoice = menu.querySelector('[data-action="to-invoice"]');
    const toInvoiceHint = menu.querySelector('[data-hint="to-invoice"]');
    const checkAll = document.querySelector('[data-check-all]');
    const rowChecks = Array.from(document.querySelectorAll('[data-row-check]'));

    const selected = () => rowChecks.filter((c) => c.checked);

    /* ---------- Selection ---------- */
    function sync() {
      const picked = selected();
      const count = picked.length;

      rowChecks.forEach((c) => c.closest('[data-row]')?.classList.toggle('is-selected', c.checked));
      if (checkAll) {
        checkAll.checked = count > 0 && count === rowChecks.length;
        checkAll.indeterminate = count > 0 && count < rowChecks.length;
      }

      bar.classList.toggle('has-selection', count > 0);
      status.textContent = count === 0
        ? 'Tick a quotation to see actions.'
        : count === 1
          ? `${picked[0].dataset.number} selected`
          : `${count} quotations selected`;
      clearBtn.hidden = count === 0;
      toggle.disabled = count === 0;
      if (count === 0) closeMenu();

      // To invoice works on one Mode 1 quotation at a time.
      let hint = '';
      if (mode !== '1') hint = 'Mode 1 only';
      else if (count !== 1) hint = 'Select one quotation';
      toInvoice.disabled = hint !== '';
      toInvoiceHint.textContent = hint;
    }

    rowChecks.forEach((c) => c.addEventListener('change', sync));
    checkAll?.addEventListener('change', () => {
      rowChecks.forEach((c) => { c.checked = checkAll.checked; });
      sync();
    });
    clearBtn.addEventListener('click', () => {
      rowChecks.forEach((c) => { c.checked = false; });
      sync();
    });

    /* ---------- Three-dot menu ---------- */
    function openMenu() {
      menu.hidden = false;
      toggle.setAttribute('aria-expanded', 'true');
      menu.querySelector('[role="menuitem"]:not(:disabled)')?.focus();
    }

    function closeMenu() {
      if (menu.hidden) return;
      menu.hidden = true;
      toggle.setAttribute('aria-expanded', 'false');
    }

    toggle.addEventListener('click', () => (menu.hidden ? openMenu() : closeMenu()));

    document.addEventListener('click', (e) => {
      if (!e.target.closest('[data-kebab]')) closeMenu();
    });

    menu.addEventListener('keydown', (e) => {
      const items = Array.from(menu.querySelectorAll('[role="menuitem"]:not(:disabled)'));
      const index = items.indexOf(document.activeElement);
      if (e.key === 'Escape') {
        closeMenu();
        toggle.focus();
      } else if (e.key === 'ArrowDown' && items.length) {
        e.preventDefault();
        items[(index + 1) % items.length].focus();
      } else if (e.key === 'ArrowUp' && items.length) {
        e.preventDefault();
        items[(index - 1 + items.length) % items.length].focus();
      }
    });

    /* ---------- Menu actions ---------- */
    toInvoice.addEventListener('click', () => {
      const picked = selected();
      if (toInvoice.disabled || picked.length !== 1) return;
      window.location.href = picked[0].dataset.convertUrl;
    });

    sync();
  });
})();
