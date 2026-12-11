<h1>Sign in</h1>
<p class="lede">Access your Namaa workspace with email or username.</p>
<?php if (error('login')): ?><div class="form-error" role="alert"><?= e(error('login')) ?></div><?php endif; ?>
<form method="post" action="<?= e(url('/login')) ?>" data-busy>
    <?= csrf_field() ?>
    <div class="form-grid">
        <div class="field">
            <label for="login">Username or email</label>
            <input id="login" name="login" type="text" value="<?= e((string) old('login')) ?>" autocomplete="username" required>
        </div>
        <div class="field">
            <label for="password">Password</label>
            <div class="password-wrap">
                <input id="password" name="password" type="password" autocomplete="current-password" required>
                <button class="toggle-visibility" type="button" data-toggle-password aria-controls="password" aria-label="Show password">••</button>
            </div>
        </div>
        <div class="auth-links">
            <span class="hint login-keep">You stay signed in on this device until you press Sign out.</span>
            <a class="login-forgot" href="<?= e(url('/forgot-password')) ?>">Forgot password</a>
        </div>
        <button class="btn btn-primary" type="submit">Sign in</button>
        <p class="hint" style="text-align:center">Need an account? <a href="<?= e(url('/register')) ?>">Create account</a></p>
    </div>
</form>
