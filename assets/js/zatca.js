(function () {
  // Settings → ZATCA: confirm "start over" and show a working state while the server talks to ZATCA.
  document.addEventListener('DOMContentLoaded', function () {
    // There can be more than one "Start over" button (environment card and connect card).
    document.querySelectorAll('[data-reset-form]').forEach((reset) => {
      reset.addEventListener('submit', (e) => {
        const typed = window.prompt('This makes a new device with new keys. The current one is kept in the history.\n\nType START OVER to continue.');
        if (!typed || typed.trim().toUpperCase() !== 'START OVER') {
          e.preventDefault();
          return;
        }
        reset.querySelector('[data-reset-confirm]').value = 'START OVER';
      });
    });

    const connect = document.querySelector('[data-connect-form]');
    connect?.addEventListener('submit', () => {
      const btn = connect.querySelector('[data-connect-btn]');
      const label = connect.querySelector('[data-connect-label]');
      btn.disabled = true;
      btn.classList.add('is-working');
      // Only a "working" state: the real result of every step is shown after the server answers.
      if (label) label.textContent = 'Contacting ZATCA…';
    });
  });
})();
