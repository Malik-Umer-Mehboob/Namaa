(function () {
  // Three-dot menu on each row of the quotation and invoice lists.
  // While open, the menu is moved to the end of <body>: a parent with an animation could otherwise
  // trap a position: fixed element and push it off screen.
  document.addEventListener('DOMContentLoaded', function () {
    const menus = Array.from(document.querySelectorAll('[data-row-menu]'));
    if (!menus.length) return;

    let open = null;

    function place(toggle, list) {
      const r = toggle.getBoundingClientRect();
      const w = list.offsetWidth;
      const h = list.offsetHeight;
      let left = Math.min(r.right - w, window.innerWidth - w - 8);
      let top = r.bottom + 6;
      if (left < 8) left = 8;
      // Open upwards when there is no room below.
      if (top + h > window.innerHeight - 8) top = Math.max(8, r.top - h - 6);
      list.style.left = `${left}px`;
      list.style.top = `${top}px`;
    }

    function close() {
      if (!open) return;
      const { menu, toggle, list } = open;
      list.hidden = true;
      menu.appendChild(list); // put it back in its row
      toggle.setAttribute('aria-expanded', 'false');
      menu.classList.remove('is-open');
      open = null;
    }

    function show(menu, toggle, list) {
      close();
      document.body.appendChild(list);
      list.hidden = false;
      place(toggle, list);
      toggle.setAttribute('aria-expanded', 'true');
      menu.classList.add('is-open');
      open = { menu, toggle, list };
      list.querySelector('[role="menuitem"]:not(:disabled)')?.focus({ preventScroll: true });
    }

    menus.forEach((menu) => {
      const toggle = menu.querySelector('[data-row-menu-toggle]');
      const list = menu.querySelector('[data-row-menu-list]');
      if (!toggle || !list) return;

      toggle.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        if (open && open.menu === menu) close();
        else show(menu, toggle, list);
      });

      // Clicks inside the menu should not reach the "click outside" handler.
      list.addEventListener('click', (e) => e.stopPropagation());

      list.addEventListener('keydown', (e) => {
        const items = Array.from(list.querySelectorAll('[role="menuitem"]:not(:disabled)'));
        const index = items.indexOf(document.activeElement);
        if (e.key === 'Escape') {
          close();
          toggle.focus();
        } else if (e.key === 'ArrowDown' && items.length) {
          e.preventDefault();
          items[(index + 1) % items.length].focus();
        } else if (e.key === 'ArrowUp' && items.length) {
          e.preventDefault();
          items[(index - 1 + items.length) % items.length].focus();
        } else if (e.key === 'Tab') {
          close();
        }
      });

      /* ---------- Print / Download: build the PDF in a hidden frame and download it ---------- */
      list.querySelectorAll('[data-download-pdf]').forEach((btn) => {
        btn.addEventListener('click', () => {
          if (btn.disabled) return;
          const state = btn.querySelector('[data-pdf-state]');
          btn.disabled = true;
          if (state) state.textContent = (document.documentElement.lang === 'ar' ? 'جارٍ التحضير…' : 'Preparing…');

          const frame = document.createElement('iframe');
          frame.setAttribute('aria-hidden', 'true');
          frame.tabIndex = -1;
          // Off screen but full A4 width, so the page is drawn exactly like the print.
          frame.style.cssText = 'position:fixed;left:-10000px;top:0;width:820px;height:1200px;border:0;';

          const finish = (ok) => {
            // If the PDF could not be built, fall back to the print page in a new tab.
            if (ok === false) window.open(btn.dataset.url.replace('pdf=1', 'print=1'), '_blank', 'noopener');
            window.removeEventListener('message', onMessage);
            clearTimeout(timer);
            setTimeout(() => frame.remove(), 1000);
            btn.disabled = false;
            if (state) state.textContent = '';
            close();
          };
          const onMessage = (e) => {
            if (e.source === frame.contentWindow && e.data && e.data.type === 'pdf-done') finish(e.data.ok !== false);
          };
          window.addEventListener('message', onMessage);
          const timer = setTimeout(() => finish(false), 45000);

          frame.src = btn.dataset.url;
          document.body.appendChild(frame);
        });
      });
    });

    document.addEventListener('click', () => close());
    window.addEventListener('resize', close);
    // The menu is fixed on screen, so close it when the page or the table scrolls.
    window.addEventListener('scroll', (e) => {
      if (open && !open.list.contains(e.target)) close();
    }, true);
  });
})();

/* Clicking a row opens the document in the side panel; the panel's preview grows to its full height. */
(function () {
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('tr[data-open-url]').forEach((row) => {
      row.addEventListener('click', (e) => {
        if (e.target.closest('a, button, form, input, select, [data-row-menu]')) return;
        window.location.href = row.dataset.openUrl;
      });
    });
    document.querySelectorAll('iframe[data-auto-height]').forEach((frame) => {
      const fit = () => {
        try {
          const doc = frame.contentDocument;
          if (doc && doc.body) frame.style.height = Math.max(doc.documentElement.scrollHeight, doc.body.scrollHeight) + 'px';
        } catch (err) { /* other origin: keep the default height */ }
      };
      frame.addEventListener('load', () => { fit(); setTimeout(fit, 300); });
    });
  });
})();

/* Side panel: expand the document to a full-screen viewer with zoom. */
(function () {
  const PAGE_WIDTH = 794;
  document.addEventListener('DOMContentLoaded', function () {
    const viewer = document.querySelector('[data-doc-viewer]');
    const opener = document.querySelector('[data-panel-expand]');
    if (!viewer || !opener) return;
    const frame = viewer.querySelector('[data-viewer-frame]');
    const paper = viewer.querySelector('[data-viewer-paper]');
    const label = viewer.querySelector('[data-zoom-label]');
    let zoom = 1;
    let height = 1123;
    function apply() {
      frame.style.width = `${PAGE_WIDTH}px`;
      frame.style.height = `${height}px`;
      frame.style.transform = `scale(${zoom})`;
      paper.style.width = `${Math.ceil(PAGE_WIDTH * zoom)}px`;
      paper.style.height = `${Math.ceil(height * zoom)}px`;
      label.textContent = `${Math.round(zoom * 100)}%`;
    }
    frame.addEventListener('load', () => {
      try {
        const d = frame.contentDocument;
        height = Math.max(d.documentElement.scrollHeight, d.body.scrollHeight, 600);
      } catch (e) { /* keep A4 height */ }
      apply();
    });
    const close = () => { viewer.hidden = true; document.body.classList.remove('wf-viewer-open'); };
    opener.addEventListener('click', () => {
      if (!frame.getAttribute('src')) frame.setAttribute('src', frame.dataset.src);
      viewer.hidden = false;
      document.body.classList.add('wf-viewer-open');
      apply();
    });
    viewer.querySelector('[data-viewer-close]').addEventListener('click', close);
    viewer.querySelectorAll('[data-zoom]').forEach((b) => b.addEventListener('click', () => {
      zoom = Math.min(2, Math.max(0.5, Math.round((zoom + (b.dataset.zoom === '+' ? 0.1 : -0.1)) * 10) / 10));
      apply();
    }));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !viewer.hidden) close(); });
  });
})();
