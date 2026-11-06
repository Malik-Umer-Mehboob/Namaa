(function () {
  // Buttons with data-pdf-url: build the PDF in a hidden frame (the page saves it itself) and download it.
  document.addEventListener('click', function (e) {
    const btn = e.target.closest('[data-pdf-url]');
    if (!btn || btn.disabled) return;
    e.preventDefault();
    const label = btn.querySelector('[data-pdf-label]') || btn;
    const original = label.textContent;
    btn.disabled = true;
    btn.setAttribute('aria-busy', 'true');
    label.textContent = (document.documentElement.lang === 'ar' ? 'جارٍ التحضير…' : 'Preparing…');

    const frame = document.createElement('iframe');
    frame.setAttribute('aria-hidden', 'true');
    frame.tabIndex = -1;
    frame.style.cssText = 'position:fixed;left:-10000px;top:0;width:820px;height:1200px;border:0;';
    const finish = (ok) => {
      if (ok === false) window.open(btn.dataset.pdfUrl.replace('pdf=1', 'print=1'), '_blank', 'noopener');
      window.removeEventListener('message', onMessage);
      clearTimeout(timer);
      setTimeout(() => frame.remove(), 1000);
      btn.disabled = false;
      btn.removeAttribute('aria-busy');
      label.textContent = original;
    };
    const onMessage = (ev) => {
      if (ev.source === frame.contentWindow && ev.data && ev.data.type === 'pdf-done') finish(ev.data.ok !== false);
    };
    window.addEventListener('message', onMessage);
    const timer = setTimeout(() => finish(false), 45000);
    frame.src = btn.dataset.pdfUrl;
    document.body.appendChild(frame);
  });
})();
