<?php /** @var bool $approvalOn */ ?>
<div class="page-head">
    <h1>Settings</h1>
    <p>Rules for the whole installation.</p>
</div>
<section class="card" style="max-width:720px">
    <h2>New company sign-ups</h2>
    <form method="post" action="<?= e(url(admin_path('/settings'))) ?>" data-busy>
        <?= csrf_field() ?>
        <input type="hidden" name="signup_requires_approval" value="0">
        <label class="ad-toggle">
            <input type="checkbox" name="signup_requires_approval" value="1" <?= $approvalOn ? 'checked' : '' ?>>
            <span class="ad-toggle-track" aria-hidden="true"><span class="ad-toggle-thumb"></span></span>
            <span>
                <strong>Approve new companies before they can sign in</strong>
                <small>ON: a company that signs up at <code><?= e(url('/register')) ?></code> waits in “Waiting for approval” until you approve it.
                OFF: it can sign in and work straight away.</small>
            </span>
        </label>
        <div class="ad-toggle-state">Currently: <strong><?= $approvalOn ? 'ON — approval required' : 'OFF — no approval needed' ?></strong></div>
        <button class="btn btn-primary btn-sm" type="submit">Save</button>
    </form>
    <p class="hint" style="margin-top:12px">Companies you create yourself with “+ New client” are always approved. Switching approval ON does not affect companies that are already approved.</p>
</section>

<?php
// Client addresses: every company at its own subdomain of this domain (one folder, one database).
$subOn = \App\Models\SiteSettings::get('tenant_subdomains') === '1';
$mainHost = \App\Services\Tenancy::mainHost();
?>
<section class="card sub-card" style="max-width:720px">
    <h2>Client addresses (subdomains)</h2>
    <p class="section-copy">Each company opens Namaa at its own address made from its username, e.g. <b dir="ltr">alitrading.<?= e($mainHost) ?></b>. One folder and one database serve every company; nothing is uploaded per client. The super admin stays on <b dir="ltr"><?= e($mainHost) ?></b>.</p>
    <ol class="sub-steps">
        <li>Hostinger hPanel → <b>Domains → Subdomains</b>: create the subdomain <code>*</code> (star) and point it to <b>the same folder</b> as <b dir="ltr"><?= e($mainHost) ?></b>.</li>
        <li>Make sure SSL covers <code dir="ltr">*.<?= e($mainHost) ?></code> (hPanel → Security → SSL, or Cloudflare).</li>
        <li>Press <b>Check</b> below. When it says the address works, switch client addresses on.</li>
    </ol>
    <div class="sub-check">
        <button type="button" class="btn btn-secondary btn-sm" data-sub-check>Check</button>
        <span data-sub-result class="muted">Not checked yet.</span>
    </div>
    <form method="post" action="<?= e(url(admin_path('/settings/subdomains'))) ?>" data-busy class="sub-form"
          data-confirm="<?= $subOn ? 'Switch client addresses off? Everyone will use the main address again.' : 'Switch client addresses on? Clients will be moved to their own address when they sign in.' ?>" data-confirm-ok="<?= $subOn ? 'Switch off' : 'Switch on' ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="on" value="<?= $subOn ? '0' : '1' ?>">
        <span class="sub-state <?= $subOn ? 'is-on' : '' ?>"><?= $subOn ? 'ON: each company uses its own address' : 'OFF: everyone uses the main address' ?></span>
        <button class="btn <?= $subOn ? 'btn-danger' : 'btn-primary' ?> btn-sm" type="submit"><?= $subOn ? 'Switch off' : 'Switch on' ?></button>
    </form>
</section>
<script>
  (function () {
    var b = document.querySelector('[data-sub-check]'), out = document.querySelector('[data-sub-result]');
    if (!b) return;
    b.addEventListener('click', function () {
      var test = 'check' + Math.random().toString(36).slice(2, 8) + '.' + <?= json_encode($mainHost) ?>;
      var img = new Image(), done = false;
      out.textContent = 'Checking ' + test + ' …';
      var finish = function (ok) {
        if (done) return; done = true;
        out.className = ok ? 'sub-ok' : 'sub-bad';
        out.textContent = ok ? '✓ Works: any subdomain reaches this software. You can switch on.' : '✕ Not reachable yet: create the * subdomain to this folder (and SSL), wait up to an hour, then check again.';
      };
      img.onload = function () { finish(true); };
      img.onerror = function () { finish(false); };
      setTimeout(function () { finish(false); }, 12000);
      img.src = location.protocol + '//' + test + <?= json_encode(rtrim((string) parse_url((string) \App\Core\Env::get('APP_URL', ''), PHP_URL_PATH), '/') . '/assets/icons/menu/dashboard.svg') ?> + '?t=' + Date.now();
    });
  })();
</script>
