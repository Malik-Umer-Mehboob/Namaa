<?php
/** @var array $organization */
$o = $organization;
$v = static fn (string $k): string => (string) old($k, (string) ($o[$k] ?? ''));
$pageClass = 'is-centered';
?>
<div class="cr-head">
    <h1>Contract footer</h1>
    <p>Printed at the bottom of every contract paper: your bank details with the bank's logo, a short note, a QR code, and your contact details.</p>
</div>

<form method="post" action="<?= e(url('/settings/contract-footer')) ?>" enctype="multipart/form-data" class="cf-form" data-busy>
    <?= csrf_field() ?>
    <section class="ct-card cr-section">
        <header class="ct-card-head"><h2>Row 1 · Bank details</h2></header>
        <div class="cf-grid">
            <label class="field"><span>Beneficiary name</span><input name="footer_beneficiary" value="<?= e($v('footer_beneficiary')) ?>" dir="auto" maxlength="190" placeholder="e.g. مؤسسة عالم إنذار لأجهزة السلامة"></label>
            <label class="field"><span>Bank name</span><input name="footer_bank_name" value="<?= e($v('footer_bank_name')) ?>" dir="auto" maxlength="120" placeholder="e.g. Alinma Bank"></label>
            <label class="field"><span>Account number</span><input name="footer_account_no" value="<?= e($v('footer_account_no')) ?>" dir="ltr" maxlength="60" placeholder="e.g. 68204509341000"></label>
            <label class="field"><span>IBAN</span><input name="footer_iban" value="<?= e($v('footer_iban')) ?>" dir="ltr" maxlength="40" placeholder="SA00 0000 0000 0000 0000 0000"></label>
            <label class="field cf-span"><span>Note (shown next to the bank details)</span><input name="footer_note" value="<?= e($v('footer_note')) ?>" dir="auto" maxlength="255" placeholder="e.g. The company is not responsible for money transferred to any other account"></label>
        </div>
        <div class="cf-images">
            <div class="cf-img">
                <span class="cf-img-label">Bank logo</span>
                <?php if (!empty($o['bank_logo_path'])): ?><img src="<?= e(media_url('bank-logo')) ?>" alt="Bank logo"><?php endif; ?>
                <input type="file" name="bank_logo" accept="image/png,image/jpeg,image/webp">
                <?php if (!empty($o['bank_logo_path'])): ?><label class="cf-remove"><input type="checkbox" name="remove_bank_logo" value="1"> Remove</label><?php endif; ?>
            </div>
            <div class="cf-img">
                <span class="cf-img-label">QR code (corner)</span>
                <?php if (!empty($o['footer_qr_path'])): ?><img src="<?= e(media_url('footer-qr')) ?>" alt="QR code"><?php endif; ?>
                <input type="file" name="footer_qr" accept="image/png,image/jpeg,image/webp">
                <small class="hint">Your location, website or any QR code. If you do not add one, a QR to the Encoders Den website is printed.</small>
                <?php if (!empty($o['footer_qr_path'])): ?><label class="cf-remove"><input type="checkbox" name="remove_footer_qr" value="1"> Remove</label><?php endif; ?>
            </div>
        </div>
    </section>

    <section class="ct-card cr-section">
        <header class="ct-card-head"><h2>Row 2 · Contact details</h2></header>
        <div class="cf-grid">
            <label class="field"><span>Phone 1</span><input name="contact_phone" value="<?= e($v('contact_phone')) ?>" dir="ltr" maxlength="30" placeholder="e.g. 0557676748"></label>
            <label class="field"><span>Phone 2</span><input name="footer_phone2" value="<?= e($v('footer_phone2')) ?>" dir="ltr" maxlength="30" placeholder="Optional"></label>
            <label class="field"><span>Email</span><input name="contact_email" type="email" value="<?= e($v('contact_email')) ?>" dir="ltr" maxlength="191" placeholder="info@yourcompany.com"></label>
            <label class="field"><span>Website</span><input name="footer_website" value="<?= e($v('footer_website')) ?>" dir="ltr" maxlength="191" placeholder="www.yourcompany.com"></label>
        </div>
        <p class="hint cf-note">The address comes from Settings → Organization. Only the details you fill in are printed.</p>
    </section>

    <div class="cf-actions"><a class="btn btn-secondary" href="<?= e(url('/settings')) ?>">Back</a><button class="btn btn-primary" type="submit">Save footer</button></div>
</form>
