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
    // Only the newest answer is shown; the form as last drawn is remembered so a missed change is caught.
    let seq = 0;
    let rendered = '';
    let busy = false;
    const snapshot = () => {
      const parts = [];
      new FormData(form).forEach((v, k) => { if (k !== '_token' && typeof v === 'string') parts.push(k + '=' + v); });
      return parts.join('&');
    };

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

    async function refresh(attempt = 0) {
      if (split?.classList.contains('preview-hidden')) return;
      controller?.abort();
      controller = new AbortController();
      setStatus('Updating…', 'busy');
      const mine = ++seq;
      busy = true;

      // The notes editor writes into its hidden field on every change.
      const data = new FormData(form);
      const state = snapshot();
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
        if (mine !== seq) return;   // a newer request is on its way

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
          rendered = state;
          setStatus('Up to date', 'ok');
        };
        next.srcdoc = html;
        busy = false;
      } catch (err) {
        if (err.name === 'AbortError') return;
        busy = false;
        // A slow or busy server: try again a moment later before giving up.
        if (attempt < 2 && mine === seq) { setTimeout(() => refresh(attempt + 1), 900 * (attempt + 1)); return; }
        setStatus('Preview unavailable. Reload the page if this continues.', 'error');
      }
    }

    const schedule = () => {
      clearTimeout(timer);
      lastSchedule = Date.now();
      timer = setTimeout(() => refresh(), DELAY);
    };

    form.addEventListener('input', schedule);
    form.addEventListener('change', schedule);
    form.addEventListener('keyup', schedule);
    // Safety net: if the form differs from what the preview shows (a change no event reported,
    // a translation, a dragged line), draw it again.
    setInterval(() => {
      if (!busy && !timer_pending() && snapshot() !== rendered) refresh();
    }, 1500);
    function timer_pending() { return timer !== null && Date.now() - lastSchedule < DELAY + 50; }
    let lastSchedule = 0;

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
