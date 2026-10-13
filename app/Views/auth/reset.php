<h1>Reset password</h1>
<p class="lede">Choose a new password for <?= e($email ?? '') ?>.</p>
<form method="post" action="<?= e(url('/reset-password')) ?>" data-busy>
    <?= csrf_field() ?>
    <input type="hidden" name="email" value="<?= e($email ?? '') ?>">
    <input type="hidden" name="token" value="<?= e($token ?? '') ?>">
    <div class="form-grid">
        <div class="field">
            <label for="password">New password</label>
            <div class="password-wrap">
                <input id="password" name="password" type="password" autocomplete="new-password" required>
                <button class="toggle-visibility" type="button" data-toggle-password aria-controls="password" aria-label="Show password">••</button>
            </div>
            <div class="strength" data-strength><span></span></div>
            <?php if (error('password')): ?><p class="error"><?= e(error('password')) ?></p><?php endif; ?>
        </div>
        <div class="field">
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
            <?php if (error('password_confirmation')): ?><p class="error"><?= e(error('password_confirmation')) ?></p><?php endif; ?>
        </div>
        <button class="btn btn-primary" type="submit">Update password</button>
    </div>
</form>
