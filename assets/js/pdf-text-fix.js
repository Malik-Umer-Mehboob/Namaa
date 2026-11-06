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
