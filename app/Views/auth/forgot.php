<h1>Forgot password</h1>
<p class="lede">Enter your email and we will send reset instructions if the account exists.</p>
<form method="post" action="<?= e(url('/forgot-password')) ?>" data-busy>
    <?= csrf_field() ?>
    <div class="form-grid">
        <?php $name='email'; $label='Email address'; $type='email'; $required=true; $autocomplete='email'; $hint=null; include VIEW_PATH . '/partials/field.php'; ?>
        <button class="btn btn-primary" type="submit">Send reset link</button>
        <p class="hint" style="text-align:center"><a href="<?= e(url('/login')) ?>">Back to sign in</a></p>
        <?php if (!empty($debugLink)): ?>
            <p class="hint">Local debug link: <a href="<?= e($debugLink) ?>"><?= e($debugLink) ?></a></p>
        <?php endif; ?>
    </div>
</form>
