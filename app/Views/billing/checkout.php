<?php
/** @var array $plan */
/** @var string $period */
/** @var array $pay */
/** @var string $publishableKey */
/** @var bool $isTest */
/** @var string $callbackUrl */
/** @var string $description */
/** @var string $purpose */

use App\Core\I18n;

$pageClass = 'is-centered';
$isAr = I18n::isArabic();
$mpf = '1.14.0'; // Moyasar payment form version (cdn.moyasar.com/mpf)
$isCardCheck = ($purpose ?? '') === 'card_update';
?>
<link rel="stylesheet" href="https://cdn.moyasar.com/mpf/<?= e($mpf) ?>/moyasar.css">
<script src="https://cdn.moyasar.com/mpf/<?= e($mpf) ?>/moyasar.js"></script>

<div class="bl-checkout">
    <section class="ct-card cr-section bl-summary">
        <header class="ct-card-head"><h2><?= $isCardCheck ? 'Change card' : 'Order summary' ?></h2></header>
        <?php if ($isCardCheck): ?>
        <p class="bl-cardcheck">To save a new card, Moyasar takes a check payment of <strong>SAR <?= e(fmt_money($pay['amount'])) ?></strong>, which is <strong>refunded at once</strong>. Your plan and its end date do not change.</p>
        <?php else: ?>
        <dl>
            <div><dt>Plan</dt><dd><?= e($isAr ? $plan['name_ar'] : $plan['name_en']) ?></dd></div>
            <div><dt>Period</dt><dd><?= $period === 'yearly' ? 'Yearly' : 'Monthly' ?></dd></div>
            <div><dt>Subtotal</dt><dd>SAR <?= e(fmt_money(round($pay['amount'] / 1.15, 2))) ?></dd></div>
            <div><dt>VAT 15%</dt><dd>SAR <?= e(fmt_money(round($pay['amount'] - $pay['amount'] / 1.15, 2))) ?></dd></div>
            <div class="bl-total"><dt>Total</dt><dd>SAR <?= e(fmt_money($pay['amount'])) ?></dd></div>
        </dl>
        <?php endif; ?>
        <p class="wf-doc-note">Reference <?= e($pay['reference']) ?></p>
    </section>

    <section class="ct-card cr-section bl-card">
        <header class="ct-card-head"><h2>Pay by card</h2><span class="bl-marks"><b>mada</b><b>VISA</b><b>Mastercard</b></span></header>
        <?php if ($isTest): ?>
            <div class="wf-alert bl-test">TEST MODE: no real money is taken. Use a Moyasar test card (e.g. 4111 1111 1111 1111, any future date, any CVC).</div>
        <?php endif; ?>
        <div class="mysr-form" data-no-i18n></div>
        <p class="hint bl-secure">Card details are entered on Moyasar's secure form and never reach Mash POS.</p>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/billing')) ?>">← Back to plans</a>
    </section>
</div>
<script>
  // Moyasar card form: after paying, Moyasar returns to the callback, where the payment is checked again.
  window.addEventListener('load', function () {
    if (!window.Moyasar) {
      document.querySelector('.mysr-form').textContent = <?= json_encode($isAr ? 'تعذر تحميل نموذج الدفع. تحقق من الاتصال بالإنترنت ثم أعد تحميل الصفحة.' : 'The payment form could not load. Check the internet connection and reload the page.') ?>;
      return;
    }
    Moyasar.init({
      element: '.mysr-form',
      amount: <?= (int) round($pay['amount'] * 100) ?>,
      currency: 'SAR',
      description: <?= json_encode($description, JSON_UNESCAPED_UNICODE) ?>,
      publishable_api_key: <?= json_encode($publishableKey) ?>,
      callback_url: <?= json_encode($callbackUrl) ?>,
      methods: ['creditcard'],
      supported_networks: ['mada', 'visa', 'mastercard'],
      language: <?= json_encode($isAr ? 'ar' : 'en') ?>,
      // Saves the card (token) for automatic renewal; the card number stays with Moyasar.
      credit_card: { save_card: true },
      metadata: { payment_ref: <?= json_encode($pay['reference']) ?> }
    });
  });
</script>
