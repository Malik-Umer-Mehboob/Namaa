<h1>Create company account</h1>
<p class="lede">Register your organization to start managing sales, inventory, and compliance records.</p>
<?php if (error('_form')): ?><div class="form-error"><?= e(error('_form')) ?></div><?php endif; ?>
<form method="post" action="<?= e(url('/register')) ?>" data-busy novalidate>
    <?= csrf_field() ?>
    <div class="form-grid">
        <?php $name='company_name'; $label='Company name'; $required=true; $autocomplete='organization'; $hint='English or Arabic. Stored exactly as entered.'; include VIEW_PATH . '/partials/field.php'; ?>
        <?php $name='contact_person_name'; $label='Contact person name'; $required=true; $autocomplete='name'; $hint=null; include VIEW_PATH . '/partials/field.php'; ?>
        <?php $name='email'; $label='Email address'; $type='email'; $required=true; $autocomplete='email'; include VIEW_PATH . '/partials/field.php'; ?>

        <div class="field">
            <label for="mobile_number">Mobile number <span class="req">*</span></label>
            <div class="input-row">
                <select name="mobile_country" id="mobile_country" aria-label="Country code">
                    <option value="+966" selected>+966 KSA</option>
                </select>
                <input id="mobile_number" name="mobile_number" type="tel" inputmode="numeric" autocomplete="tel"
                       value="<?= e((string) old('mobile_number')) ?>" placeholder="5XXXXXXXX"
                       aria-invalid="<?= error('mobile_number') ? 'true' : 'false' ?>">
            </div>
            <?php if (error('mobile_number')): ?><p class="error"><?= e(error('mobile_number')) ?></p><?php endif; ?>
            <p class="hint">Saudi format: +966 5XXXXXXXX</p>
        </div>

        <div class="field">
            <label for="password">Password <span class="req">*</span></label>
            <div class="password-wrap">
                <input id="password" name="password" type="password" autocomplete="new-password" required
                       aria-invalid="<?= error('password') ? 'true' : 'false' ?>">
                <button class="toggle-visibility" type="button" data-toggle-password aria-controls="password" aria-label="Show password">••</button>
            </div>
            <div class="strength" data-strength><span></span></div>
            <?php if (error('password')): ?><p class="error"><?= e(error('password')) ?></p><?php endif; ?>
            <p class="hint">At least 8 characters, including a letter and a number.</p>
        </div>

        <div class="field">
            <label for="password_confirmation">Confirm password <span class="req">*</span></label>
            <div class="password-wrap">
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required
                       aria-invalid="<?= error('password_confirmation') ? 'true' : 'false' ?>">
                <button class="toggle-visibility" type="button" data-toggle-password aria-controls="password_confirmation" aria-label="Show password">••</button>
            </div>
            <?php if (error('password_confirmation')): ?><p class="error"><?= e(error('password_confirmation')) ?></p><?php endif; ?>
        </div>

        <label class="checkbox">
            <input type="checkbox" name="terms" value="1" <?= old('terms') ? 'checked' : '' ?>>
            <span>I agree to the terms of use and confirm this information is accurate.</span>
        </label>
        <?php if (error('terms')): ?><p class="error"><?= e(error('terms')) ?></p><?php endif; ?>

        <button class="btn btn-primary" type="submit">Create account</button>
        <p class="hint" style="text-align:center">Already registered? <a href="<?= e(url('/login')) ?>">Sign in</a></p>
    </div>
</form>
