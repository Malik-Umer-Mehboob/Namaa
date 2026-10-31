(function () {
  // Shows the printable document next to the form and refreshes it while the user types.
  // Nothing is saved: the form is sent to a preview address that only renders the page.
  const PAGE_WIDTH = 794; // A4 width used by the print layout
  const DELAY = 450;

  document.addEventListener('DOMContentLoaded', function () {
    const form = document.querySelector('form[data-preview-url]');
    const panel = document.querySelector('[data-preview]');
    if (!form || !panel) return;

    const split = document.querySelector('[data-doc-split]');
    const status = panel.querySelector('[data-preview-status]');
    const holder = panel.querySelector('[data-preview-holder]');
    const body = panel.querySelector('[data-preview-body]');
    // The "Hide preview" button may sit in the top bar, outside the panel.
    const toggle = document.querySelector('[data-preview-toggle]');
    const frames = Array.from(panel.querySelectorAll('[data-preview-frame]'));
    let visible = frames[0];
    let timer = null;
    let controller = null;
    let pageHeight = 1123;

    const setStatus = (text, state) => {
      if (!status) return;
      status.textContent = text;
      status.dataset.state = state || '';
    };

    // Scale the A4 page down to the width of the panel.
    function fit() {
      const width = holder.clientWidth || PAGE_WIDTH;
      const scale = Math.min(1, width / PAGE_WIDTH);
      frames.forEach((f) => {
        f.style.width = `${PAGE_WIDTH}px`;
        f.style.height = `${pageHeight}px`;
        f.style.transform = `scale(${scale})`;
      });
      holder.style.height = `${Math.ceil(pageHeight * scale)}px`;
    }

    async function refresh() {
      if (split?.classList.contains('preview-hidden')) return;
      controller?.abort();
      controller = new AbortController();
      setStatus('Updating…', 'busy');

      // The notes editor writes into its hidden field on every change.
      const data = new FormData(form);
      try {
        const res = await fetch(form.dataset.previewUrl, {
          method: 'POST',
          body: data,
          credentials: 'same-origin',
          signal: controller.signal,
          headers: { Accept: 'text/html' },
        });
        const html = await res.text();
        if (!res.ok || !html.includes('class="sheet"')) throw new Error('bad response');

        // Load into the hidden frame, then swap, so the page never flashes empty.
        const next = frames.find((f) => f !== visible);
        next.onload = () => {
          try {
            const doc = next.contentDocument;
            pageHeight = Math.max(doc.documentElement.scrollHeight, doc.body.scrollHeight, 400);
          } catch (e) {
            pageHeight = 1123;
          }
          next.classList.add('is-active');
          visible.classList.remove('is-active');
          visible = next;
          fit();
          setStatus('Up to date', 'ok');
        };
        next.srcdoc = html;
      } catch (err) {
        if (err.name === 'AbortError') return;
        setStatus('Preview unavailable. Reload the page if this continues.', 'error');
      }
    }

    const schedule = () => {
      clearTimeout(timer);
      timer = setTimeout(refresh, DELAY);
    };

    form.addEventListener('input', schedule);
    form.addEventListener('change', schedule);

    // Lines added, removed or cleared.
    const lines = form.querySelector('[data-lines]');
    if (lines) new MutationObserver(schedule).observe(lines, { childList: true });

    toggle?.addEventListener('click', () => {
      const hide = !split.classList.contains('preview-hidden');
      split.classList.toggle('preview-hidden', hide);
      const label = toggle.querySelector('[data-preview-toggle-label]') || toggle;
      label.textContent = hide ? (label === toggle ? 'Show' : 'Show preview') : (label === toggle ? 'Hide' : 'Hide preview');
      toggle.setAttribute('aria-expanded', hide ? 'false' : 'true');
      body.hidden = hide;
      if (!hide) refresh();
    });

    /* Full-screen viewer (expand button) with zoom. */
    const viewer = document.querySelector('[data-viewer]');
    const viewerFrame = viewer?.querySelector('[data-viewer-frame]');
    const viewerPaper = viewer?.querySelector('[data-viewer-paper]');
    const zoomLabel = viewer?.querySelector('[data-zoom-label]');
    let zoom = 1;
    function applyZoom() {
      if (!viewerPaper) return;
      viewerFrame.style.width = `${PAGE_WIDTH}px`;
      viewerFrame.style.height = `${pageHeight}px`;
      viewerFrame.style.transform = `scale(${zoom})`;
      viewerPaper.style.width = `${Math.ceil(PAGE_WIDTH * zoom)}px`;
      viewerPaper.style.height = `${Math.ceil(pageHeight * zoom)}px`;
      if (zoomLabel) zoomLabel.textContent = `${Math.round(zoom * 100)}%`;
    }
    function openViewer() {
      if (!viewer) return;
      viewerFrame.srcdoc = visible.srcdoc || '';
      viewer.hidden = false;
      document.body.classList.add('wf-viewer-open');
      applyZoom();
      viewer.querySelector('[data-viewer-close]')?.focus();
    }
    function closeViewer() {
      if (!viewer) return;
      viewer.hidden = true;
      document.body.classList.remove('wf-viewer-open');
    }
    panel.querySelector('[data-preview-expand]')?.addEventListener('click', openViewer);
    viewer?.querySelector('[data-viewer-close]')?.addEventListener('click', closeViewer);
    viewer?.querySelectorAll('[data-zoom]').forEach((b) => b.addEventListener('click', () => {
      zoom = Math.min(2, Math.max(0.5, Math.round((zoom + (b.dataset.zoom === '+' ? 0.1 : -0.1)) * 10) / 10));
      applyZoom();
    }));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && viewer && !viewer.hidden) closeViewer(); });

    if ('ResizeObserver' in window) new ResizeObserver(fit).observe(holder);
    window.addEventListener('resize', fit);

    fit();
    refresh();
  });
})();
