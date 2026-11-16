/*
 * Draws a ZATCA QR code (Base64 TLV text) so that phones scan it reliably:
 * low error-correction level (fewer, bigger modules), a 4-module white quiet zone,
 * and a whole number of screen pixels per module (sharp edges in print and in the PDF).
 */
window.renderZatcaQr = function (box, text, targetPx) {
  if (!box || !text || typeof qrcode !== 'function') return;
  var qr = qrcode(0, 'L');
  qr.addData(text);
  qr.make();
  var modules = qr.getModuleCount() + 8;            // + quiet zone (4 modules on each side)
  var k = Math.max(2, Math.round((targetPx || 150) / modules));
  var size = modules * k;
  // Drawn at twice the display size, then shown at exactly half: crisp on screen and in html2canvas.
  var url = qr.createDataURL(k * 2, k * 2 * 4);
  box.innerHTML = '<img class="zatca-qr" src="' + url + '" width="' + size + '" height="' + size + '" alt="ZATCA QR code">';
  var img = box.firstChild;
  // Exact display size, stronger than any page style (the image itself is drawn at 2x).
  img.style.setProperty('width', size + 'px', 'important');
  img.style.setProperty('height', size + 'px', 'important');
};
