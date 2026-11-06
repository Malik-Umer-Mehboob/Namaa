<?php
/** "Add customer" window: the full customer form, saved without leaving the page. */
use App\Core\Icon;

$countryList = \App\Services\CustomerService::COUNTRIES;
?>
<dialog class="modal wf-modal" id="customer-dialog">
    <form data-quick-form data-url="<?= e(url('/quotations/quick-customer')) ?>" data-target="customer_id" data-kind="customer" novalidate>
        <header class="wf-modal-head">
            <button type="button" class="wf-top-close" data-close-dialog aria-label="Close"><?= Icon::svg('close', 20) ?></button>
            <h2>Add customer</h2>
            <button class="btn btn-primary" type="submit">Save</button>
        </header>
        <div class="wf-modal-body">
            <div class="wf-alert" data-quick-error hidden></div>

            <section class="wf-section">
                <div class="wf-section-bar">Identity and tax</div>
                <div class="wf-rows">
                    <div class="wf-row">
                        <span class="wf-label">Contact type*</span>
                        <div class="wf-radios">
                            <label><input type="radio" name="contact_type" value="business" checked> Business</label>
                            <label><input type="radio" name="contact_type" value="individual"> Individual</label>
                        </div>
                    </div>
                    <div class="wf-row">
                        <label class="wf-label" for="qc_contact_name">Contact name*</label>
                        <div class="field"><input id="qc_contact_name" name="contact_name" type="text" maxlength="191" dir="auto" placeholder="Required" required><p class="error" data-error-for="contact_name" hidden></p></div>
                    </div>
                    <div class="wf-row">
                        <label class="wf-label" for="qc_country_code">Country*</label>
                        <div class="field">
                            <select id="qc_country_code" name="country_code">
                                <?php foreach ($countryList as $code => $label): ?>
                                    <option value="<?= e($code) ?>" <?= $code === 'SA' ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <p class="error" data-error-for="country_code" hidden></p>
                        </div>
                    </div>
                    <div class="wf-divider" role="presentation"></div>
                    <div class="wf-row">
                        <span class="wf-label">VAT treatment*</span>
                        <div class="wf-radios">
                            <label><input type="radio" name="vat_treatment" value="vat_registered"> VAT registered</label>
                            <label><input type="radio" name="vat_treatment" value="not_vat_registered" checked> Not VAT registered</label>
                        </div>
                    </div>
                    <div class="wf-row">
                        <label class="wf-label" for="qc_vat_number">VAT number</label>
                        <div class="field">
                            <input id="qc_vat_number" name="vat_number" type="text" inputmode="numeric" maxlength="15" placeholder="Required if VAT registered: 15 digits, 3…3">
                            <p class="error" data-error-for="vat_number" hidden></p>
                        </div>
                    </div>
                </div>
            </section>

            <details class="wf-section" open>
                <summary class="wf-section-bar">Address <span class="wf-chev"><?= Icon::svg('chevron-up', 18) ?></span></summary>
                <div class="wf-rows">
                    <?php foreach ([
                        ['city', 'City', 'text', '', 150],
                        ['street_address', 'Street address', 'text', '', 255],
                        ['district', 'District', 'text', '', 150],
                        ['building_number', 'Building number', 'text', 'numeric', 10],
                        ['address_additional_number', 'Additional number', 'text', 'numeric', 10],
                        ['postal_code', 'Postal code', 'text', 'numeric', 10],
                    ] as [$n, $l, $t, $im, $max]): ?>
                        <div class="wf-row">
                            <label class="wf-label" for="qc_<?= e($n) ?>"><?= e($l) ?></label>
                            <div class="field">
                                <input id="qc_<?= e($n) ?>" name="<?= e($n) ?>" type="<?= e($t) ?>" maxlength="<?= (int) $max ?>" placeholder="Optional" <?= $im ? 'inputmode="' . e($im) . '"' : 'dir="auto"' ?>>
                                <p class="error" data-error-for="<?= e($n) ?>" hidden></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </details>
        </div>
    </form>
</dialog>
