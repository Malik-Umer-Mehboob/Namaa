<?php
/** @var array $clients */
/** @var array $templates */
/** @var int $sentToday */
/** @var array $cfg */
/** @var bool $hasPassword */
/** @var int $selected */
/** @var array $prefill */
$mode = $prefill['mode'] ?? 'client';
?>
<div class="page-head em-head">
    <div>
        <h1>Emails</h1>
        <p class="section-copy">Write to a client, or to anyone else, in a ready design. Emails go out from your own mailbox (set it below).</p>
    </div>
    <a class="btn btn-secondary em-ledger-btn" href="<?= e(url(admin_path('/emails/ledger'))) ?>">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5h16v14H4z"/><path d="M4 9h16M9 9v10"/></svg>
        Email ledger<?php if ($sentToday > 0): ?> <span class="em-count"><?= (int) $sentToday ?> today</span><?php endif; ?>
    </a>
</div>

<?php if ($cfg['host'] === ''): ?>
    <div class="alert alert-warning">No e-mail account is set yet. Fill in <a href="#settings">E-mail settings</a> below (e.g. your Hostinger mailbox), then send a test.</div>
<?php endif; ?>

<section class="card em-compose">
    <h2>New e-mail</h2>
    <form method="post" action="<?= e(url(admin_path('/emails'))) ?>" data-em-form data-busy novalidate>
        <?= csrf_field() ?>
        <div class="em-mode" role="radiogroup" aria-label="Send to">
            <span class="em-mode-label">Send to</span>
            <label class="em-mode-opt"><input type="radio" name="mode" value="client" <?= $mode === 'client' ? 'checked' : '' ?> data-em-mode>
                <span><svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16"/><path d="M16 9h2a2 2 0 0 1 2 2v10M8 7h4M8 11h4M8 15h4M2 21h20"/></svg>A client</span></label>
            <label class="em-mode-opt"><input type="radio" name="mode" value="other" <?= $mode === 'other' ? 'checked' : '' ?> data-em-mode>
                <span><svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>Someone else (any e-mail)</span></label>
        </div>

        <div class="em-grid" data-em-box="client">
            <label>Client *
                <select name="client" data-em-client>
                    <option value="">Choose a client</option>
                    <?php foreach ($clients as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" data-name="<?= e((string) $c['name']) ?>" data-email="<?= e((string) $c['email']) ?>" <?= $selected === (int) $c['id'] ? 'selected' : '' ?>><?= e((string) $c['company']) ?> · <?= e((string) $c['email']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>To (e-mail)
                <input type="email" name="to_email" data-em-to placeholder="The client's e-mail comes here" dir="ltr" autocomplete="off">
                <small class="em-help">You can change it for this e-mail only.</small>
            </label>
        </div>

        <div class="em-grid" data-em-box="other" hidden>
            <label>Name<input name="other_name" maxlength="120" placeholder="e.g. Ahmed Ali" autocomplete="off"></label>
            <label>E-mail *<input type="email" name="other_email" placeholder="name@company.com" dir="ltr" autocomplete="off"></label>
            <label>Company (optional)<input name="other_company" maxlength="120" placeholder="e.g. Al Noor Trading"></label>
        </div>

        <div class="em-grid em-grid-2">
            <label>Template
                <select name="template" data-em-template>
                    <?php foreach ($templates as $k => $t): ?><option value="<?= e($k) ?>" <?= ($prefill['template'] ?? '') === $k ? 'selected' : '' ?>><?= e($t['label']) ?></option><?php endforeach; ?>
                </select>
            </label>
            <label>Subject *<input name="subject" maxlength="200" data-em-subject></label>
        </div>

        <div class="em-extra" data-em-extra="invoice" hidden>
            <label>Invoice number<input name="invoice_number" placeholder="e.g. NM-2026-0012"></label>
            <label>Plan<input name="plan" placeholder="e.g. Premium (monthly)"></label>
            <label>Period<input name="period" placeholder="e.g. 01-12-2026 to 31-12-2026"></label>
            <label>Amount (SAR)<input name="amount" inputmode="decimal" placeholder="199.00"></label>
            <label>Due date<input name="due_date" placeholder="e.g. 05-12-2026"></label>
        </div>
        <div class="em-extra" data-em-extra="reminder" hidden>
            <label>Amount due (SAR)<input name="amount" inputmode="decimal" placeholder="199.00" value="<?= e($prefill['amount'] ?? '') ?>"></label>
            <label>For<input name="period" placeholder="e.g. Premium plan, December 2026" value="<?= e($prefill['period'] ?? '') ?>"></label>
            <label>Due date<input name="due_date" placeholder="e.g. 10-12-2026" value="<?= e($prefill['due_date'] ?? '') ?>"></label>
        </div>
        <div class="em-extra" data-em-extra="account" hidden>
            <label>Password to send<input name="password" placeholder="The password you set for the client" autocomplete="off"></label>
            <p class="muted">Set or change the password first: Clients → the client → Account → Sign-in details.</p>
        </div>

        <label class="em-wide">Message *<textarea name="body" rows="12" data-em-body dir="auto"></textarea></label>
        <p class="muted em-ph">You can use: <code>{client_name}</code> <code>{company}</code> <code>{email}</code> <code>{username}</code> <code>{login_url}</code> <code>{password}</code> <code>{plan}</code> <code>{amount}</code> <code>{period}</code> <code>{invoice_number}</code> <code>{due_date}</code></p>
        <p class="em-err" data-em-err role="alert" hidden></p>
        <div class="em-actions">
            <button class="btn btn-secondary" type="button" data-em-preview>Preview</button>
            <button class="btn btn-primary" type="submit">Send e-mail</button>
        </div>
    </form>
</section>

<section class="card" id="settings">
    <h2>E-mail settings</h2>
    <p class="section-copy">The mailbox the e-mails are sent from. For Hostinger: hPanel → Emails → your mailbox; server <b>smtp.hostinger.com</b>, port <b>465</b>, SSL, the full e-mail as username and its password.</p>
    <form method="post" action="<?= e(url(admin_path('/emails/settings'))) ?>" class="em-grid" data-busy autocomplete="off">
        <?= csrf_field() ?>
        <label>SMTP server<input name="smtp_host" value="<?= e($cfg['host']) ?>" placeholder="smtp.hostinger.com"></label>
        <label>Port<input name="smtp_port" value="<?= e((string) $cfg['port']) ?>" inputmode="numeric" placeholder="465"></label>
        <label>Security
            <select name="smtp_encryption">
                <?php $enc = $cfg['encryption'] ?: ((int) $cfg['port'] === 587 ? 'tls' : 'ssl'); ?>
                <option value="ssl" <?= $enc === 'ssl' ? 'selected' : '' ?>>SSL (port 465)</option>
                <option value="tls" <?= $enc === 'tls' ? 'selected' : '' ?>>TLS (port 587)</option>
            </select></label>
        <label>Username (e-mail)<input name="smtp_username" value="<?= e($cfg['username']) ?>" placeholder="info@yourdomain.com" dir="ltr"></label>
        <label>Password<input type="password" name="smtp_password" placeholder="<?= $hasPassword ? '•••••••• saved (leave empty to keep)' : 'Mailbox password' ?>" autocomplete="new-password"></label>
        <label>"From" e-mail<input name="mail_from_address" value="<?= e($cfg['from'] === 'noreply@localhost' ? '' : $cfg['from']) ?>" placeholder="info@yourdomain.com" dir="ltr"></label>
        <label>"From" name<input name="mail_from_name" value="<?= e($cfg['from_name']) ?>" placeholder="Namaa"></label>
        <div class="em-actions em-wide"><button class="btn btn-primary" type="submit">Save settings</button></div>
    </form>
    <form method="post" action="<?= e(url(admin_path('/emails/test'))) ?>" class="em-test" data-busy>
        <?= csrf_field() ?>
        <input type="email" name="test_to" placeholder="Send a test to (your e-mail)" required dir="ltr">
        <button class="btn btn-secondary" type="submit">Send test e-mail</button>
    </form>
</section>

<script>
  (function () {
    var T = <?= json_encode(array_map(static fn ($t) => ['subject' => $t['subject'], 'body' => $t['body']], $templates), JSON_UNESCAPED_UNICODE) ?>;
    var f = document.querySelector('[data-em-form]');
    if (!f) return;
    var client = f.querySelector('[data-em-client]'), tpl = f.querySelector('[data-em-template]');
    var subj = f.querySelector('[data-em-subject]'), body = f.querySelector('[data-em-body]'), to = f.querySelector('[data-em-to]');
    var err = f.querySelector('[data-em-err]');
    function mode() { var r = f.querySelector('[data-em-mode]:checked'); return r ? r.value : 'client'; }
    function showMode() {
      var m = mode();
      f.querySelectorAll('[data-em-box]').forEach(function (b) {
        var on = b.dataset.emBox === m;
        b.hidden = !on;
        // Fields of the hidden box are not sent.
        b.querySelectorAll('input,select').forEach(function (i) { i.disabled = !on; });
      });
    }
    function showTo() { var o = client.selectedOptions[0]; to.value = o && o.value ? o.dataset.email : ''; }
    function useTemplate() {
      var t = T[tpl.value] || { subject: '', body: '' };
      subj.value = t.subject; body.value = t.body;
      f.querySelectorAll('[data-em-extra]').forEach(function (box) {
        var on = box.dataset.emExtra === tpl.value;
        box.hidden = !on;
        box.querySelectorAll('input').forEach(function (i) { i.disabled = !on; });
      });
    }
    f.querySelectorAll('[data-em-mode]').forEach(function (r) { r.addEventListener('change', showMode); });
    client.addEventListener('change', showTo);
    tpl.addEventListener('change', useTemplate);
    showMode(); showTo(); useTemplate();
    f.addEventListener('submit', function (e) {
      var msg = '';
      var mail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
      if (mode() === 'client') {
        if (!client.value) msg = 'Choose the client.';
        else if (to.value && !mail.test(to.value)) msg = 'The e-mail in "To" is not valid.';
      } else if (!mail.test(f.other_email.value.trim())) msg = 'Write a valid e-mail address.';
      if (!msg && !subj.value.trim()) msg = 'Write the subject.';
      if (!msg && !body.value.trim()) msg = 'Write the message.';
      err.hidden = !msg; err.textContent = msg;
      if (msg) { e.preventDefault(); e.stopImmediatePropagation(); }
    }, true);
    f.querySelector('[data-em-preview]').addEventListener('click', function () {
      var p = new URLSearchParams(new FormData(f)); p.delete('_token');
      window.open(<?= json_encode(url(admin_path('/emails/preview'))) ?> + '?' + p.toString(), '_blank');
    });
  })();
</script>
