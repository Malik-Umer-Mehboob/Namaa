<?php
/**
 * Client agreement (undertaking) ticked on sign-up and before paying for a subscription.
 * @var string $agreeName  checkbox name
 */
$agreeName = $agreeName ?? 'terms';
$agreeChecked = !empty($agreeChecked);
?>
<label class="agree-box">
    <input type="checkbox" name="<?= e($agreeName) ?>" value="1" <?= $agreeChecked ? 'checked' : '' ?> required>
    <span>
        <strong>Agreement.</strong>
        I confirm that the company information I enter is accurate and I agree to the Namaa terms of use.
        I understand that Namaa keeps my data secure and may view and use it only for good purposes: to provide, support and improve the service.
        My subscription renews automatically with my saved card until I turn automatic renewal off; if it ends, access stops after a few days, but my data is kept and never deleted.
    </span>
</label>
