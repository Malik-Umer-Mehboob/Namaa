<?php
/**
 * Customer's email and contact number on a quotation / invoice (optional, printed when filled).
 * @var array $doc
 */
$dcEmail = (string) old('contact_email', (string) ($doc['contact_email'] ?? ''));
$dcPhone = (string) old('contact_phone', (string) ($doc['contact_phone'] ?? ''));
?>
<div class="field">
    <label for="contact_email">Email</label>
    <input id="contact_email" name="contact_email" type="email" maxlength="191" dir="ltr" value="<?= e($dcEmail) ?>" placeholder="Optional. Customer's email">
</div>
<div class="field">
    <label for="contact_phone">Contact number</label>
    <input id="contact_phone" name="contact_phone" type="tel" inputmode="tel" maxlength="30" dir="ltr" value="<?= e($dcPhone) ?>" placeholder="Optional. e.g. 05XXXXXXXX">
</div>
