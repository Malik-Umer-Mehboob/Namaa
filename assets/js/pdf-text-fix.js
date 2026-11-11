/*
 * Before a page is turned into a PDF (html2canvas): put every word in its own <span>.
 * html2canvas otherwise loses some spaces between words ("Installationof Head valve",
 * "المجموعالفرعي") and misplaces Arabic punctuation; separate spans keep the browser's own layout.
 */
window.pdfKeepSpaces = function (root) {
  if (!root) return;
  var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, {
    acceptNode: function (n) {
      var p = n.parentNode;
      if (!p || /^(SCRIPT|STYLE|svg|SVG|TEXTAREA)$/.test(p.nodeName) || (p.closest && p.closest('svg'))) return NodeFilter.FILTER_REJECT;
      return /\S\s+\S/.test(n.nodeValue) || /[\u0600-\u06FF][.:،؛!?]|[.:،؛!?][\u0600-\u06FF]/.test(n.nodeValue) ? NodeFilter.FILTER_ACCEPT : NodeFilter.FILTER_REJECT;
    }
  });
  var nodes = [];
  while (walker.nextNode()) nodes.push(walker.currentNode);
  nodes.forEach(function (n) {
    var frag = document.createDocumentFragment();
    n.nodeValue.split(/(\s+|[.:،؛!?](?=[\u0600-\u06FF\s]|$))/).forEach(function (part) {
      if (part === '' || part === undefined) return;
      if (/^\s+$/.test(part)) { frag.appendChild(document.createTextNode(part)); return; }
      var s = document.createElement('span');
      s.className = 'pdf-w';
      s.textContent = part;
      frag.appendChild(s);
    });
    n.parentNode.replaceChild(frag, n);
  });
};

/*
 * Saves an html2pdf job without empty trailing pages: when the content is a few pixels taller than
 * the page, html2pdf adds a blank last page. Pages after the ones the content really needs are removed.
 * ratio = page height / page width (A4 portrait: 841.89 / 595.28).
 */
window.pdfSaveTrimmed = function (worker, el, ratio) {
  var pageHeightPx = el.offsetWidth * (ratio || 841.89 / 595.28);
  var needed = Math.max(1, Math.ceil((el.scrollHeight - 8) / pageHeightPx));
  return worker.toPdf().get('pdf').then(function (pdf) {
    for (var n = pdf.internal.getNumberOfPages(); n > needed; n--) {
      pdf.deletePage(n);
    }
  }).save();
};
