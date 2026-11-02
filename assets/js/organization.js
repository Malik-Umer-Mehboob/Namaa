(function () {
  document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('logo');
    const preview = document.querySelector('[data-logo-preview]');
    const topLogo = document.querySelector('[data-topbar-logo]');
    const vatToggle = document.getElementById('vat_registered');
    const vatField = document.getElementById('vat_number');
    const nameEn = document.getElementById('company_name_en');
    const nameAr = document.getElementById('company_name_ar');

    const topAr = document.querySelector('[data-topbar-names] [data-name-ar]');
    const topEn = document.querySelector('[data-topbar-names] [data-name-en]');
    const prevAr = document.querySelector('[data-preview-ar]');
    const prevEn = document.querySelector('[data-preview-en]');

    function digitsOnly(el, max) {
      el?.addEventListener('input', () => {
        el.value = el.value.replace(/\D+/g, '').slice(0, max);
      });
    }
    digitsOnly(document.getElementById('postal_code'), 5);
    digitsOnly(document.getElementById('crn'), 10);
    digitsOnly(document.getElementById('vat_number'), 15);
    digitsOnly(document.getElementById('building_number'), 4);

    /* ---------- Live company names (Arabic first line, English second) ---------- */
    const initial = {
      ar: topAr ? topAr.textContent.trim() : '',
      en: topEn ? topEn.textContent.trim() : '',
    };

    function setLine(el, text) {
      if (!el) return;
      el.textContent = text;
      el.hidden = text === '';
    }

    function renderNames() {
      let ar = (nameAr?.value || '').trim();
      let en = (nameEn?.value || '').trim();
      if (!ar && !en) {
        ar = initial.ar;
        en = initial.en;
      }
      setLine(topAr, ar);
      setLine(topEn, en);
      setLine(prevAr, ar);
      setLine(prevEn, en);

      // Initial letter on the placeholder (only when no logo image is shown).
      const ph = topLogo?.querySelector('.logo-placeholder');
      if (ph) {
        const src = en || ar || 'C';
        ph.textContent = Array.from(src)[0].toUpperCase();
      }
    }
    nameEn?.addEventListener('input', renderNames);
    nameAr?.addEventListener('input', renderNames);
    renderNames();

    /* ---------- Logo preview (form + header) ---------- */
    input?.addEventListener('change', () => {
      const file = input.files && input.files[0];
      if (!file || !preview) return;
      if (file.size > 5 * 1024 * 1024) {
        alert('Logo must be 5 MB or smaller.');
        input.value = '';
        return;
      }
      const allowed = ['image/png', 'image/jpeg', 'image/jpg'];
      if (!allowed.includes(file.type)) {
        alert('Logo must be a PNG or JPG image.');
        input.value = '';
        return;
      }
      const reader = new FileReader();
      reader.onload = () => {
        preview.innerHTML = '';
        const img = document.createElement('img');
        img.src = reader.result;
        img.alt = 'Logo preview';
        preview.appendChild(img);

        if (topLogo) {
          topLogo.innerHTML = '';
          const chip = document.createElement('img');
          chip.className = 'logo-chip';
          chip.src = reader.result;
          chip.alt = 'Logo preview';
          topLogo.appendChild(chip);
        }
      };
      reader.readAsDataURL(file);
    });

    /* ---------- Stamp previews (quotation stamp and invoice stamp) ---------- */
    function stampPreview(inputId, previewSelector) {
      const input = document.getElementById(inputId);
      const preview = document.querySelector(previewSelector);
      input?.addEventListener('change', () => {
        const file = input.files && input.files[0];
        if (!file || !preview) return;
        if (file.size > 5 * 1024 * 1024) {
          alert('Stamp must be 5 MB or smaller.');
          input.value = '';
          return;
        }
        if (!['image/png', 'image/jpeg', 'image/jpg'].includes(file.type)) {
          alert('Stamp must be a PNG or JPG image.');
          input.value = '';
          return;
        }
        const reader = new FileReader();
        reader.onload = () => {
          preview.innerHTML = '';
          const img = document.createElement('img');
          img.src = reader.result;
          img.alt = 'Stamp preview';
          preview.appendChild(img);
        };
        reader.readAsDataURL(file);
      });
    }
    stampPreview('stamp', '[data-stamp-preview]');
    stampPreview('invoice_stamp', '[data-invoice-stamp-preview]');
    stampPreview('contract_stamp', '[data-contract-stamp-preview]');

    function syncVat() {
      if (!vatField) return;
      vatField.required = !!(vatToggle && vatToggle.checked);
    }
    vatToggle?.addEventListener('change', syncVat);
    syncVat();
  });
})();
