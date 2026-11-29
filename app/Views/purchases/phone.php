<?php
/** Phone page of "Scan with phone": take a photo of the invoice and send it (no sign-in; the link is the key). */
/** @var string $token */
/** @var bool $valid */
/** @var bool $done */
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Namaa · Scan invoice</title>
<style>
  * { box-sizing: border-box; } body { margin: 0; font-family: system-ui, -apple-system, 'Segoe UI', sans-serif; background: #f3f4f8; color: #1f2937; }
  .wrap { max-width: 460px; margin: 0 auto; padding: 28px 18px; text-align: center; }
  .logo { display: inline-grid; place-items: center; width: 46px; height: 46px; border-radius: 12px; background: #4f46e5; color: #fff; font-weight: 800; font-size: 22px; }
  h1 { font-size: 21px; margin: 14px 0 6px; } p { color: #475467; line-height: 1.5; margin: 0 0 18px; }
  .big { display: flex; align-items: center; justify-content: center; gap: 10px; width: 100%; padding: 18px; border-radius: 14px; border: 0; background: #4f46e5; color: #fff; font-size: 18px; font-weight: 700; cursor: pointer; margin-bottom: 12px; }
  .alt { background: #fff; color: #344054; border: 1px solid #d0d5dd; font-size: 15px; padding: 14px; }
  img { max-width: 100%; border-radius: 12px; margin: 8px 0 14px; box-shadow: 0 8px 20px -8px rgba(0,0,0,.3); }
  .msg { padding: 14px; border-radius: 12px; font-weight: 600; } .ok { background: #ecfdf3; color: #067647; } .err { background: #fef3f2; color: #b42318; }
</style>
</head>
<body><div class="wrap">
  <span class="logo">N</span>
  <?php if (!$valid): ?>
    <h1>Link expired</h1><p>Make a new link on the computer (Purchase invoices → Scan with phone).</p>
  <?php elseif ($done): ?>
    <h1>Photo already sent</h1><p class="msg ok">✓ The computer has the photo. You can close this page.</p>
  <?php else: ?>
    <h1>Photo of the purchase invoice</h1>
    <p>Put the invoice flat in good light, fill the screen with it, and keep the QR code visible.</p>
    <label class="big">📷 Take photo<input type="file" accept="image/*" capture="environment" id="cam" hidden></label>
    <label class="big alt">Choose from gallery / PDF<input type="file" accept="image/*,application/pdf" id="pick" hidden></label>
    <div id="preview"></div>
    <div id="msg"></div>
    <script>
      (function () {
        var token = <?= json_encode($token) ?>;
        function send(file) {
          var msg = document.getElementById('msg'), pv = document.getElementById('preview');
          if (file.type.indexOf('image/') === 0) { pv.innerHTML = ''; var img = document.createElement('img'); img.src = URL.createObjectURL(file); pv.appendChild(img); }
          msg.className = 'msg'; msg.textContent = 'Sending…';
          var fd = new FormData(); fd.append('photo', file);
          fetch(location.pathname + '?t=' + encodeURIComponent(token), { method: 'POST', body: fd })
            .then(function (r) { return r.json(); })
            .then(function (r) { msg.className = 'msg ' + (r.ok ? 'ok' : 'err'); msg.textContent = r.ok ? '✓ Sent. The form on the computer is filling now. You can close this page.' : r.error; })
            .catch(function () { msg.className = 'msg err'; msg.textContent = 'Could not send. Check the internet and try again.'; });
        }
        ['cam', 'pick'].forEach(function (id) { document.getElementById(id).addEventListener('change', function (e) { if (e.target.files[0]) send(e.target.files[0]); }); });
      })();
    </script>
  <?php endif; ?>
</div></body></html>
