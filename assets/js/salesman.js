(function () {
  document.addEventListener('DOMContentLoaded', function () {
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
      if (dialog.hasAttribute('data-open')) {
        dialog.showModal();
      }
    });

    const editDialog = document.getElementById('salesman-edit-dialog');
    document.querySelectorAll('[data-edit-salesman]').forEach((btn) => {
      btn.addEventListener('click', () => {
        document.getElementById('edit_salesman_id').value = btn.dataset.id || '';
        const name = document.getElementById('edit_salesman_name');
        name.value = btn.dataset.name || '';
        const iq = document.getElementById('edit_salesman_iqama');
        if (iq) iq.value = btn.dataset.iqama || '';
        const wa = document.getElementById('edit_salesman_wa');
        if (wa) wa.value = btn.dataset.wa || '';
        editDialog?.showModal();
        name.focus();
        name.select();
      });
    });
  });
})();
