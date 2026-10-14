(function () {
  document.addEventListener('DOMContentLoaded', function () {
    const country = document.getElementById('country_code');
    const fields = {
      building_number: { sa: 4, other: 10 },
      address_additional_number: { sa: 4, other: 10 },
      postal_code: { sa: 5, other: 10 },
    };

    function limitFor(name) {
      return country && country.value === 'SA' ? fields[name].sa : fields[name].other;
    }

    function apply() {
      Object.keys(fields).forEach((name) => {
        const el = document.getElementById(name);
        if (!el) return;
        const max = limitFor(name);
        el.maxLength = max;
        el.value = el.value.replace(/\D+/g, '').slice(0, max);
      });
    }

    Object.keys(fields).forEach((name) => {
      const el = document.getElementById(name);
      el?.addEventListener('input', () => {
        el.value = el.value.replace(/\D+/g, '').slice(0, limitFor(name));
      });
    });

    country?.addEventListener('change', apply);
    apply();
  });
})();
