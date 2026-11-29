/* Purchase invoice form: lines and totals, filling from a file (free reading), and "Scan with phone". */
(function () {
  var form = document.querySelector('[data-pu-form]');
  if (!form) return;
  var BASE = (document.querySelector('meta[name="app-base"]') || {}).content || '';
  var body = form.querySelector('[data-lines]');
  var tpl = document.querySelector('[data-pu-tpl]');
  var status = document.querySelector('[data-pu-status]');
  var check = form.querySelector('[data-pu-check]');
  var counter = body.children.length + 1;
  var fmt = function (n) { return (Math.round(n * 100) / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
  var num = function (v) { var x = parseFloat(String(v || '').replace(/,/g, '')); return isFinite(x) ? x : 0; };

  function addLine(it) {
    body.insertAdjacentHTML('beforeend', tpl.innerHTML.split('__I__').join(String(counter++)));
    var row = body.lastElementChild;
    if (it) {
      row.querySelector('textarea').value = it.description || '';
      row.querySelector('[data-q]').value = it.quantity != null ? it.quantity : 1;
      row.querySelector('[data-p]').value = it.unit_price != null ? Number(it.unit_price).toFixed(2) : '';
      row.querySelector('[data-r]').value = String(it.vat_rate === 0 ? 0 : 15);
      if (it.warn) row.classList.add('pu-warn');
    }
    return row;
  }
  function recalc() {
    var sub = 0, vat = 0;
    body.querySelectorAll('[data-line]').forEach(function (row, i) {
      row.querySelector('[data-line-no]').textContent = String(i + 1);
      var q = num(row.querySelector('[data-q]').value) || 0, p = num(row.querySelector('[data-p]').value), r = num(row.querySelector('[data-r]').value);
      var amt = Math.round(q * p * 100) / 100;
      sub += amt; vat += Math.round(amt * r) / 100;
      row.querySelector('[data-amt]').textContent = p ? fmt(amt) : '—';
    });
    form.querySelector('[data-t-sub]').textContent = fmt(sub);
    form.querySelector('[data-t-vat]').textContent = fmt(vat);
    form.querySelector('[data-t-tot]').textContent = fmt(sub + vat);
    return { sub: sub, vat: vat };
  }
  body.addEventListener('input', recalc);
  body.addEventListener('change', recalc);
  body.addEventListener('click', function (e) {
    if (e.target.closest('[data-del]')) { e.target.closest('[data-line]').remove(); if (!body.children.length) addLine(); recalc(); }
  });
  form.querySelector('[data-pu-add]').addEventListener('click', function () { addLine().querySelector('textarea').focus(); recalc(); });
  recalc();

  function say(msg, kind) { status.hidden = !msg; status.className = 'pu-status' + (kind ? ' is-' + kind : ''); status.textContent = msg || ''; }
  function setField(name, value) {
    var el = form.querySelector('[data-f="' + name + '"]');
    if (!el || value == null || value === '') return;
    el.value = value;
    el.dispatchEvent(new Event('change', { bubbles: true }));
    el.classList.add('pu-filled');
  }

  async function fill(file, fromPhone) {
    try {
      say('Starting…');
      var r = await window.PurchaseReader.read(file, form.dataset.ownVat || '', function (m) { say(m); });
      setField('supplier_name', r.supplier_name);
      setField('supplier_vat', r.supplier_vat);
      setField('invoice_number', r.invoice_number);
      setField('invoice_date', r.invoice_date);
      if (r.items.length) {
        body.innerHTML = '';
        r.items.forEach(function (it) { addLine(it); });
      }
      var t = recalc();
      var notes = [];
      if (r.qr) notes.push('ZATCA QR read: supplier, VAT number, date and totals are exact.');
      notes.push(r.source === 'pdf-text' ? 'Read from the PDF text.' : 'Read from the picture: please check the lines (Arabic words may need a small correction).');
      var problems = [];
      if (r.total !== null && Math.abs(t.sub + t.vat - r.total) > 0.05) problems.push('The lines add up to SAR ' + fmt(t.sub + t.vat) + ' but the invoice total is SAR ' + fmt(r.total) + '.');
      if (r.vat_total !== null && Math.abs(t.vat - r.vat_total) > 0.05) problems.push('VAT on the invoice: SAR ' + fmt(r.vat_total) + '.');
      if (r.subtotal !== null && r.subtotal - t.sub > 0.05) problems.push('About SAR ' + fmt(r.subtotal - t.sub) + ' (before VAT) is not in the lines: a line may be missing.');
      check.hidden = !problems.length;
      check.textContent = problems.join(' ') + (problems.length ? ' Check the lines marked in yellow or the amounts.' : '');
      say('✓ Filled. ' + notes.join(' '), 'ok');
      if (!fromPhone) {
        var dt = new DataTransfer(); dt.items.add(file);
        form.querySelector('[data-pu-attach]').files = dt.files;
        form.querySelector('[data-pu-file-name]').textContent = 'Attached: ' + (file.name || 'photo');
      }
    } catch (e) {
      say('This file could not be read (' + (e && e.message ? e.message : 'error') + '). You can still type the invoice.', 'err');
    }
  }
  document.querySelectorAll('[data-pu-file]').forEach(function (inp) {
    inp.addEventListener('change', function () { if (inp.files[0]) fill(inp.files[0], false); inp.value = ''; });
  });
  var drop = document.querySelector('[data-pu-drop]');
  ['dragover', 'dragenter'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('is-over'); }); });
  ['dragleave', 'drop'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.remove('is-over'); }); });
  drop.addEventListener('drop', function (e) { var f = e.dataTransfer.files[0]; if (f) fill(f, false); });

  // ---- Scan with phone ----
  var dlg = document.querySelector('[data-pu-phone-dlg]'), timer = null;
  function token() { return (document.querySelector('meta[name="csrf-token"]') || {}).content || form.querySelector('input[name="_token"]').value; }
  document.querySelector('[data-pu-phone]').addEventListener('click', async function () {
    var fd = new FormData(); fd.append('_token', token());
    var res = await (await fetch(BASE + '/purchases/scan-link', { method: 'POST', body: fd, credentials: 'same-origin' })).json();
    var box = dlg.querySelector('[data-pu-qr]');
    if (window.qrcode) { var q = window.qrcode(0, 'M'); q.addData(res.url); q.make(); box.innerHTML = q.createImgTag(5, 10); }
    dlg.querySelector('[data-pu-link]').value = res.url;
    dlg.querySelector('[data-pu-wa]').href = 'https://wa.me/?text=' + encodeURIComponent('Take a photo of the purchase invoice here: ' + res.url);
    dlg.querySelector('[data-pu-wait]').textContent = 'Waiting for the photo…';
    dlg.showModal();
    clearInterval(timer);
    timer = setInterval(async function () {
      var s = await (await fetch(BASE + '/purchases/scan-status?t=' + res.token, { credentials: 'same-origin' })).json();
      if (s.expired) { clearInterval(timer); dlg.querySelector('[data-pu-wait]').textContent = 'The link has expired. Close and make a new one.'; return; }
      if (s.ready) {
        clearInterval(timer);
        dlg.querySelector('[data-pu-wait]').textContent = 'Photo received. Reading…';
        var blob = await (await fetch(s.file, { credentials: 'same-origin' })).blob();
        form.querySelector('[data-pu-scan-token]').value = res.token;
        form.querySelector('[data-pu-file-name]').textContent = 'Attached: photo from the phone';
        dlg.close();
        fill(new File([blob], 'phone-photo', { type: blob.type }), true);
      }
    }, 2500);
  });
  dlg.querySelector('[data-pu-close]').addEventListener('click', function () { clearInterval(timer); dlg.close(); });
  dlg.querySelector('[data-pu-copy]').addEventListener('click', function () { var i = dlg.querySelector('[data-pu-link]'); i.select(); try { navigator.clipboard.writeText(i.value); } catch (e) { document.execCommand('copy'); } });
})();
