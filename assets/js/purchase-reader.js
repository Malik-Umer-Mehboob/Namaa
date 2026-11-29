/*
 * Reads a purchase invoice for free, in the browser:
 *  - PDF with text (Wafeq, Zoho, Excel…): the text itself (PDF.js);
 *  - photo / scanned PDF: the ZATCA QR code (jsQR) for supplier, VAT number, date, total and VAT,
 *    and OCR (Tesseract, Arabic + English) for the invoice number, date, lines and subtotal.
 * Returns the fields for the purchase form; the user checks them before saving.
 */
(function () {
  var BASE = (document.querySelector('meta[name="app-base"]') || {}).content || '';
  var V = BASE + '/assets/vendor';
  var ocrWorker = null;

  function loadScript(src) {
    return new Promise(function (ok, bad) {
      if (document.querySelector('script[data-src="' + src + '"]')) return ok();
      var s = document.createElement('script'); s.src = src; s.dataset.src = src; s.onload = ok; s.onerror = function () { bad(new Error('Could not load ' + src)); };
      document.head.appendChild(s);
    });
  }

  // ---------- helpers ----------
  var AR_DIGITS = '٠١٢٣٤٥٦٧٨٩';
  function latin(t) {
    return String(t || '').replace(/[٠-٩]/g, function (d) { return String(AR_DIGITS.indexOf(d)); }).replace(/[٫]/g, '.').replace(/[\u200e\u200f\u202a-\u202e\u2066-\u2069]/g, '')
      // OCR glues neighbouring columns: "55.0055.00" → "55.00 55.00"
      .replace(/(\d\.\d{2})(?=\d)/g, '$1 ');
  }
  function nums(line) {
    var out = [];
    line = line.replace(/\d{1,4}[-\/.]\d{1,2}[-\/.]\d{2,4}/g, function (d) { return d.replace(/./g, ' '); });   // dates are not amounts
    var re = /(^|[^\d.])(\d{1,3}(?:,\d{3})+(?:\.\d+)?|\d+(?:\.\d+)?)(?![\d])/g, m;
    while ((m = re.exec(line))) {
      var raw = m[2];
      if (raw.replace(/\D/g, '').length >= 9) continue;          // VAT / CR / phone / account numbers are not amounts
      out.push({ v: parseFloat(raw.replace(/,/g, '')), raw: raw, at: m.index + m[1].length });
    }
    return out;
  }
  function near(a, b) { return Math.abs(a - b) <= Math.max(0.02, Math.abs(b) * 0.004); }
  var KEY = {
    sub: /(sub\s*-?\s*total|المجموع\s*(?:الجزئي|الفرعي)|الإجمالي\s*قبل|اجمالي\s*قبل)/i,
    vat: /(total\s*vat|vat\s*amount|vat\b(?!\s*(?:no|number|reg))|ضريبة\s*القيمة|القيمة\s*المضافة|الضريبة)/i,
    total: /(grand\s*total|total\b|الإجمالي|الاجمالي|المجموع\s*شامل|المبلغ\s*الإجمالي|الصافي)/i,
    skip: /(vat\s*(?:no|number|reg)|رقم\s*(?:التسجيل|ضريبي|السجل)|cr\s*number|iban|account|مصرف|بنك|page\s*\d|phone|mobile|جوال|هاتف|email|@)/i
  };

  // ---------- ZATCA QR (TLV, base64) ----------
  function parseQr(text) {
    try {
      var bin = atob(String(text).trim()), bytes = new Uint8Array(bin.length), i;
      for (i = 0; i < bin.length; i++) bytes[i] = bin.charCodeAt(i);
      var out = {}, p = 0, dec = new TextDecoder('utf-8');
      while (p + 2 <= bytes.length) {
        var tag = bytes[p], len = bytes[p + 1], val = bytes.slice(p + 2, p + 2 + len); p += 2 + len;
        if (tag >= 1 && tag <= 5) out[tag] = dec.decode(val);
      }
      if (!out[2] || !/^3\d{13}3$/.test(out[2])) return null;
      return { seller: out[1] || '', vat: out[2], time: out[3] || '', total: parseFloat(out[4]), vatTotal: parseFloat(out[5]) };
    } catch (e) { return null; }
  }
  function findQr(canvas) {
    if (!window.jsQR) return null;
    var ctx = canvas.getContext('2d'), tries = [1, 0.6, 1.6], i;
    for (i = 0; i < tries.length; i++) {
      var c = canvas;
      if (tries[i] !== 1) {
        c = document.createElement('canvas'); c.width = Math.round(canvas.width * tries[i]); c.height = Math.round(canvas.height * tries[i]);
        c.getContext('2d').drawImage(canvas, 0, 0, c.width, c.height);
      }
      var data = c.getContext('2d').getImageData(0, 0, c.width, c.height);
      var r = window.jsQR(data.data, c.width, c.height, { inversionAttempts: 'attemptBoth' });
      if (r && r.data) { var q = parseQr(r.data); if (q) return q; }
    }
    return null;
  }

  // ---------- reading files ----------
  async function pdfDoc(buf) {
    await loadScript(V + '/pdfjs/pdf.min.js');
    window.pdfjsLib.GlobalWorkerOptions.workerSrc = V + '/pdfjs/pdf.worker.min.js';
    return window.pdfjsLib.getDocument({ data: buf }).promise;
  }
  async function pdfLines(doc) {
    var lines = [], p;
    for (p = 1; p <= Math.min(doc.numPages, 3); p++) {
      var page = await doc.getPage(p), tc = await page.getTextContent(), rows = {};
      tc.items.forEach(function (it) {
        if (!it.str) return;
        if (!it.str.trim()) it = { str: ' ', dir: 'ltr', transform: it.transform, width: it.width };   // spaces separate Arabic words
        var y = Math.round(it.transform[5] / 3);
        (rows[y] = rows[y] || []).push({ x: it.transform[4], w: it.width || 0, h: Math.abs(it.transform[0]) || 10, s: String(it.str).normalize('NFKC'),
          rtl: it.dir === 'rtl' && /[\u0600-\u06FF]/.test(String(it.str).normalize('NFKC')) });
      });
      Object.keys(rows).map(Number).sort(function (a, b) { return b - a; }).forEach(function (y) {
        lines.push(buildLine(rows[y].sort(function (a, b) { return a.x - b.x; })));
      });
    }
    return lines;
  }
  async function pdfCanvas(doc) {
    var page = await doc.getPage(1), base = page.getViewport({ scale: 1 });
    // About 220 dpi for an A4 page: enough for OCR, not too slow.
    var vp = page.getViewport({ scale: Math.min(3.2, 1900 / Math.max(base.width, base.height) * 1.0 + 0.6) });
    var c = document.createElement('canvas'); c.width = Math.round(vp.width); c.height = Math.round(vp.height);
    var ctx = c.getContext('2d'); ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, c.width, c.height);
    await page.render({ canvasContext: ctx, viewport: vp, background: 'rgb(255,255,255)' }).promise;
    return c;
  }
  /*
   * One line of a PDF from its pieces (left to right). Arabic pieces are in visual order: a stretch of
   * Arabic pieces is turned around into reading order (letter by letter, or word by word when the
   * PDF gives whole words). Spaces come from the gaps between pieces.
   */
  function buildLine(parts) {
    var out = '', i = 0;
    var gapText = function (prev, it) { var g = it.x - (prev.x + prev.w); return g > prev.h * 1.2 ? '  ' : (g > prev.h * 0.18 ? ' ' : ''); };
    while (i < parts.length) {
      if (out && i > 0 && parts[i].s !== ' ' && parts[i - 1].s !== ' ') out += gapText(parts[i - 1], parts[i]);
      if (!parts[i].rtl) { out += parts[i].s; i++; continue; }
      var j = i, run = [];
      while (j < parts.length && (parts[j].rtl || /^[\s،,.\u064B-\u065F]$/.test(parts[j].s))) { run.push(parts[j]); j++; }
      var single = run.filter(function (p) { return p.s.length === 1; }).length >= run.length * 0.6;
      var text = '';
      // Inside Arabic, letters touch; only a clear gap is a space between words.
      run.forEach(function (p) { text += p.s; });
      text = (single ? text.split('').reverse().join('') : text.split(/(\s+)/).reverse().join('')).replace(/\s{2,}/g, ' ');
      out += text.trim();
      i = j;
    }
    return out;
  }
  function imageCanvas(blob) {
    return new Promise(function (ok, bad) {
      var img = new Image();
      img.onload = function () {
        var max = 2600, k = Math.min(1, max / Math.max(img.width, img.height));
        var c = document.createElement('canvas'); c.width = Math.round(img.width * k); c.height = Math.round(img.height * k);
        var ctx = c.getContext('2d'); ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, c.width, c.height); ctx.drawImage(img, 0, 0, c.width, c.height);
        URL.revokeObjectURL(img.src); ok(c);
      };
      img.onerror = function () { bad(new Error('This image could not be opened.')); };
      img.src = URL.createObjectURL(blob);
    });
  }
  async function ocrLines(canvas, progress) {
    await loadScript(V + '/ocr/tesseract.min.js');
    if (!ocrWorker) {
      ocrWorker = await window.Tesseract.createWorker('ara+eng', 1, {
        workerPath: V + '/ocr/worker.min.js', corePath: V + '/ocr/core', langPath: V + '/ocr/lang', gzip: false,
        logger: function (m) { if (m.status === 'recognizing text' && progress) progress(Math.round(m.progress * 100)); }
      });
      await ocrWorker.setParameters({ tessedit_pageseg_mode: '6', preserve_interword_spaces: '1' });
    }
    var res = await ocrWorker.recognize(canvas);
    return res.data.text.split('\n').filter(function (l) { return l.trim() !== ''; });
  }

  // ---------- understanding the text ----------
  function parse(lines, qr, ownVat) {
    var text = latin(lines.join('\n'));
    var L = lines.map(latin);
    var out = { supplier_name: '', supplier_vat: '', invoice_number: '', invoice_date: '', subtotal: null, vat_total: null, total: null, items: [], checks: [] };

    // VAT numbers: the supplier's is the one that is not ours.
    var vats = (text.match(/(?<!\d)3\d{13}3(?!\d)/g) || []).filter(function (v, i, a) { return a.indexOf(v) === i; });
    var supplierVat = qr ? qr.vat : (vats.filter(function (v) { return v !== ownVat; })[0] || vats[0] || '');
    out.supplier_vat = supplierVat;

    // Supplier name: from the QR, else the first line with letters at the top.
    if (qr && qr.seller) out.supplier_name = qr.seller.trim();
    else {
      for (var i = 0; i < Math.min(L.length, 6); i++) {
        var t = L[i].replace(/\s{2,}.*/, '').trim();
        if (/[A-Za-z\u0600-\u06FF]{3}/.test(t) && !/(tax\s*invoice|فاتورة|invoice|receipt|page)/i.test(t)) { out.supplier_name = t; break; }
      }
    }

    // Invoice number.
    var m = text.match(/\b(INV[-\s]?\d[\w-]*)/i) || text.match(/(?:invoice\s*(?:no\.?|number|#)|رقم\s*الفاتورة|bill\s*no\.?)\s*[:#]?\s*([A-Za-z]{0,4}-?\d[\w-]*)/i) || text.match(/#\s?(\d{3,})/);
    if (m) out.invoice_number = (m[1] || '').replace(/\s/g, '');

    // Date: QR first, else the first date written on the invoice.
    if (qr && /^\d{4}-\d{2}-\d{2}/.test(qr.time)) out.invoice_date = qr.time.slice(0, 10);
    else {
      var d = text.match(/(\d{4})[-\/.](\d{1,2})[-\/.](\d{1,2})/) , d2 = text.match(/(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{4})/);
      var pad = function (x) { return String(x).padStart(2, '0'); };
      if (d && (!d2 || text.indexOf(d[0]) < text.indexOf(d2[0]))) out.invoice_date = d[1] + '-' + pad(d[2]) + '-' + pad(d[3]);
      else if (d2) out.invoice_date = d2[3] + '-' + pad(d2[2]) + '-' + pad(d2[1]);
    }

    // Totals (lines with Subtotal / VAT / Total words).
    var pick = function (line) {
      var n = nums(line).map(function (x) { return x.v; }).filter(function (v) { return v !== 15 || /15\.\d\d/.test(line); });
      return n.length ? Math.max.apply(null, n) : null;
    };
    L.forEach(function (line) {
      if (KEY.skip.test(line)) return;
      if (out.subtotal === null && KEY.sub.test(line)) { out.subtotal = pick(line); return; }
      if (out.vat_total === null && KEY.vat.test(line) && !KEY.sub.test(line) && !/المجموع\s*شامل|^\s*total\s+(?!vat)/i.test(line)) { var v = pick(line); if (v !== null) { out.vat_total = v; return; } }
      var isTotal = /(^|\s)(grand\s*)?total(?!\s*vat)\b/i.test(line) || /المجموع\s*شامل|الإجمالي(?!\s*قبل)|الاجمالي(?!\s*قبل)/.test(line);
      if (out.total === null && isTotal && !/total\s*vat|إجمالي\s*ضريبة|اجمالي\s*ضريبة/i.test(line)) { out.total = pick(line); }
    });
    if (qr) {
      if (isFinite(qr.total)) out.total = qr.total;
      if (isFinite(qr.vatTotal)) out.vat_total = qr.vatTotal;
    }

    // Lines: qty × price = amount somewhere in the line.
    var last = null;
    L.forEach(function (line, idx) {
      if (KEY.sub.test(line) || KEY.total.test(line) || KEY.skip.test(line) || /^\s*(#|description|الوصف|qty|الكمية)/i.test(line)) { last = null; return; }
      var n = nums(line), best = null, a, b, c;
      for (a = 0; a < n.length; a++) for (b = 0; b < n.length; b++) for (c = 0; c < n.length; c++) {
        if (a === b || b === c || a === c || n[c].v <= 0) continue;
        if (n[a].v > 0 && n[b].v > 0 && near(n[a].v * n[b].v, n[c].v)) {
          var start = Math.min(n[a].at, n[b].at, n[c].at);
          // Bigger amount wins; on the same amount, numbers further along the line (not a row number at the start).
          if (best && (n[c].v < best.amount || (n[c].v === best.amount && start <= best.start))) continue;
          var qa = n[a].v, qb = n[b].v, da = n[a].raw.indexOf('.') >= 0, db = n[b].raw.indexOf('.') >= 0;
          var qtyIsA = (!da && db) || (da === db && qa <= qb);
          best = { qty: qtyIsA ? qa : qb, price: qtyIsA ? qb : qa, amount: n[c].v, used: [a, b, c], start: start };
        }
      }
      if (best) {
        var desc = line.replace(/\d{1,4}[-\/.]\d{1,2}[-\/.]\d{2,4}/g, function (d) { return d.replace(/./g, ' '); }), drop = best.used.map(function (k) { return n[k]; });
        // Also drop amounts written after the line amount (VAT and line total) and a row number at the start.
        n.forEach(function (x) { if (x.at > n[best.used[2]].at && x.raw.indexOf('.') >= 0 && best.used.indexOf(n.indexOf(x)) < 0) drop.push(x); });
        drop.sort(function (p, q) { return q.at - p.at; }).forEach(function (x) { desc = desc.slice(0, x.at) + ' ' + desc.slice(x.at + x.raw.length); });
        desc = desc.replace(/^\s*\d{1,3}\s+/, '').replace(/\d+(\.\d+)?\s*%/g, '').replace(/[|_=~]+/g, ' ').replace(/^[\s,.;:+\/-]+|[\s,.;:+\/-]+$/g, '').replace(/\s{2,}/g, ' ').trim();
        last = { description: desc || 'Item', quantity: best.qty, unit_price: best.price, amount: best.amount, vat_rate: 15 };
        out.items.push(last);
      } else if (last && /[A-Za-z\u0600-\u06FF]{2}/.test(line) && nums(line).length <= 2) {
        // A second line of the same description (often the Arabic text).
        last.description = (last.description + ' ' + line.replace(/\d+(\.\d+)?\s*%/g, '').replace(/\s{2,}/g, ' ').trim()).trim();
        last = null;
      } else { last = null; }
    });

    // A stray line read from the header (e.g. "5 5 1") is dropped when the lines then match the subtotal.
    var sumOf = function () { return out.items.reduce(function (s, it) { return s + it.amount; }, 0); };
    if (out.subtotal !== null && out.items.length > 1 && !near(sumOf(), out.subtotal)) {
      for (var k = 0; k < out.items.length; k++) {
        if (near(sumOf() - out.items[k].amount, out.subtotal)) { out.items.splice(k, 1); break; }
      }
    }
    // Checks: lines against the subtotal, subtotal + VAT against the total.
    var linesSum = sumOf();
    if (out.subtotal === null && out.items.length) out.subtotal = Math.round(linesSum * 100) / 100;
    if (out.subtotal === null && out.total !== null && out.vat_total !== null) out.subtotal = Math.round((out.total - out.vat_total) * 100) / 100;
    if (out.items.length && out.subtotal !== null && !near(linesSum, out.subtotal)) out.checks.push('lines');
    if (out.subtotal !== null && out.vat_total !== null && out.total !== null && !near(out.subtotal + out.vat_total, out.total)) out.checks.push('total');
    if (!out.items.length && out.subtotal !== null) {
      out.items.push({ description: 'Purchase' + (out.invoice_number ? ' as per invoice ' + out.invoice_number : ''), quantity: 1, unit_price: out.subtotal, amount: out.subtotal, vat_rate: out.vat_total ? 15 : 0, whole: true });
    }
    return out;
  }

  /** Reads a File / Blob. progress(text) gets short status messages. */
  async function read(file, ownVat, progress) {
    progress = progress || function () {};
    var isPdf = file.type === 'application/pdf' || /\.pdf$/i.test(file.name || '');
    var canvas = null, lines = [], source = '';
    if (isPdf) {
      progress('Reading the PDF…');
      var doc = await pdfDoc(await file.arrayBuffer());
      lines = await pdfLines(doc);
      var chars = lines.join('').replace(/\s/g, '').length;
      canvas = await pdfCanvas(doc);
      source = chars > 80 ? 'pdf-text' : 'scan';
    } else {
      canvas = await imageCanvas(file);
      source = 'scan';
    }
    await loadScript(V + '/ocr/jsQR.js');
    progress('Looking for the ZATCA QR code…');
    var qr = findQr(canvas);
    if (source === 'scan') {
      progress('Reading the text (Arabic and English)… this takes a few seconds');
      lines = await ocrLines(canvas, function (p) { progress('Reading the text… ' + p + '%'); });
    }
    var out = parse(lines, qr, ownVat);
    out.source = source;
    out.lines = lines;
    out.qr = !!qr;
    return out;
  }

  window.PurchaseReader = { read: read, parse: parse, parseQr: parseQr };
})();
