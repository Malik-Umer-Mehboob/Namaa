(function () {
  // Searchable customer list with "+ Create contact". It drives the hidden <select name="customer_id">,
  // so the form, validation and live preview work as before.
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-combo]').forEach((combo) => {
      const select = document.getElementById(combo.dataset.comboTarget);
      const button = combo.querySelector('[data-combo-toggle]');
      const pop = combo.querySelector('[data-combo-pop]');
      const search = combo.querySelector('[data-combo-search]');
      const list = combo.querySelector('[data-combo-list]');
      const empty = combo.querySelector('[data-combo-empty]');
      const label = combo.querySelector('[data-combo-label]');
      if (!select || !button || !pop) return;

      let active = -1;
      const placeholder = combo.dataset.comboPlaceholder || 'Customer';
      const allowEmpty = combo.hasAttribute('data-combo-allow-empty');
      const items = () => Array.from(list.querySelectorAll('li:not([hidden])'));

      function build() {
        list.innerHTML = '';
        Array.from(select.options).forEach((opt) => {
          if (!opt.value && !allowEmpty) return;
          const li = document.createElement('li');
          li.setAttribute('role', 'option');
          li.dataset.value = opt.value;
          if (!opt.value) li.classList.add('is-none');
          li.textContent = opt.textContent;
          li.dir = 'auto';
          if (opt.value === select.value) li.setAttribute('aria-selected', 'true');
          list.appendChild(li);
        });
        filter();
      }
      function syncLabel() {
        const opt = select.selectedOptions[0];
        const has = opt && opt.value !== '';
        label.textContent = has ? opt.textContent : placeholder;
        button.classList.toggle('is-empty', !has);
        if (has) button.setAttribute('aria-invalid', 'false');
      }
      function filter() {
        const q = (search.value || '').trim().toLowerCase();
        let shown = 0;
        list.querySelectorAll('li').forEach((li) => {
          const ok = q === '' || li.textContent.toLowerCase().includes(q);
          li.hidden = !ok;
          if (ok) shown++;
        });
        empty.hidden = shown > 0;
        active = -1;
        highlight();
      }
      function highlight() {
        items().forEach((li, i) => li.classList.toggle('is-active', i === active));
      }
      function open() {
        build();
        pop.hidden = false;
        button.setAttribute('aria-expanded', 'true');
        search.value = '';
        filter();
        setTimeout(() => search.focus(), 0);
      }
      function close() {
        pop.hidden = true;
        button.setAttribute('aria-expanded', 'false');
      }
      function choose(value) {
        select.value = value;
        select.dispatchEvent(new Event('change', { bubbles: true }));
        syncLabel();
        close();
        button.focus();
      }

      button.addEventListener('click', () => (pop.hidden ? open() : close()));
      search.addEventListener('input', filter);
      search.addEventListener('keydown', (e) => {
        const visible = items();
        if (e.key === 'ArrowDown') { e.preventDefault(); active = Math.min(active + 1, visible.length - 1); highlight(); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); active = Math.max(active - 1, 0); highlight(); }
        else if (e.key === 'Enter') { e.preventDefault(); if (visible[active]) choose(visible[active].dataset.value); else if (visible.length === 1) choose(visible[0].dataset.value); }
        else if (e.key === 'Escape') { close(); button.focus(); }
      });
      list.addEventListener('click', (e) => {
        const li = e.target.closest('li[data-value]');
        if (li && li.dataset.value === '' && !allowEmpty) return;
        if (li) choose(li.dataset.value);
      });
      combo.querySelector('[data-combo-create]')?.addEventListener('click', close);
      document.addEventListener('click', (e) => { if (!combo.contains(e.target)) close(); });
      // A customer added in the "Add customer" window (or changed elsewhere) shows up here.
      select.addEventListener('change', syncLabel);
      // Errors put on the hidden select (form checks) show on the visible button.
      new MutationObserver(() => button.setAttribute('aria-invalid', select.getAttribute('aria-invalid') || 'false'))
        .observe(select, { attributes: true, attributeFilter: ['aria-invalid'] });
      select.focus = () => button.focus();
      syncLabel();
    });
  });
})();
