(function () {
  // Small text editor for notes: bold, italic, underline, colours and lists.
  // The HTML is copied into a hidden textarea so it is sent with the form; the server keeps only safe formatting.
  function init(editor) {
    const area = editor.querySelector('[data-rt-area]');
    const input = editor.querySelector('[data-rt-input]');
    const colorInput = editor.querySelector('[data-color-input]');
    if (!area || !input) return;

    let savedRange = null;

    const sync = () => {
      // An editor with only empty lines counts as empty.
      const empty = area.textContent.trim() === '' && !area.querySelector('li');
      input.value = empty ? '' : area.innerHTML;
      area.classList.toggle('is-empty', empty);
    };

    const saveSelection = () => {
      const sel = window.getSelection();
      if (sel && sel.rangeCount && area.contains(sel.anchorNode)) savedRange = sel.getRangeAt(0).cloneRange();
    };

    const restoreSelection = () => {
      area.focus();
      if (!savedRange) return;
      const sel = window.getSelection();
      sel.removeAllRanges();
      sel.addRange(savedRange);
    };

    const refreshButtons = () => {
      editor.querySelectorAll('[data-cmd]').forEach((btn) => {
        const cmd = btn.dataset.cmd;
        if (cmd === 'removeFormat') return;
        let on = false;
        try { on = document.queryCommandState(cmd); } catch (e) { on = false; }
        btn.classList.toggle('is-active', on && area.contains(window.getSelection()?.anchorNode));
        btn.setAttribute('aria-pressed', on ? 'true' : 'false');
      });
    };

    const run = (cmd, value) => {
      restoreSelection();
      try { document.execCommand('styleWithCSS', false, true); } catch (e) { /* older browsers */ }
      document.execCommand(cmd, false, value ?? null);
      saveSelection();
      sync();
      refreshButtons();
      // Let the live preview know the notes changed.
      area.dispatchEvent(new Event('input', { bubbles: true }));
    };

    // Keep the text selection when a toolbar button is pressed.
    editor.querySelectorAll('.rt-toolbar button').forEach((btn) => {
      btn.addEventListener('mousedown', (e) => e.preventDefault());
    });

    editor.querySelectorAll('[data-cmd]').forEach((btn) => {
      btn.addEventListener('click', () => run(btn.dataset.cmd));
    });

    editor.querySelectorAll('[data-color]').forEach((btn) => {
      btn.addEventListener('click', () => run('foreColor', btn.dataset.color));
    });

    colorInput?.addEventListener('mousedown', saveSelection);
    colorInput?.addEventListener('input', () => run('foreColor', colorInput.value));

    area.addEventListener('input', sync);
    area.addEventListener('keyup', () => { saveSelection(); refreshButtons(); });
    area.addEventListener('mouseup', () => { saveSelection(); refreshButtons(); });
    area.addEventListener('blur', saveSelection);

    // Pasted text keeps its words but not the formatting of the page it came from.
    area.addEventListener('paste', (e) => {
      const text = e.clipboardData?.getData('text/plain');
      if (text === undefined) return;
      e.preventDefault();
      document.execCommand('insertText', false, text);
    });

    // Make sure the latest notes are sent even if the last change came from the keyboard only.
    editor.closest('form')?.addEventListener('submit', sync, true);

    sync();
  }

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-rich-text]').forEach(init);

    // Stamp switch under the notes: highlight the card while it is on.
    document.querySelectorAll('[data-stamp-toggle]').forEach((toggle) => {
      toggle.addEventListener('change', () => {
        toggle.closest('[data-stamp-box]')?.classList.toggle('is-on', toggle.checked);
      });
    });
  });
})();
