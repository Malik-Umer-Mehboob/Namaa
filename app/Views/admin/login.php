<span class="admin-badge">Super admin</span>
<h1>Sign in</h1>
<p class="lede">Provider access to all client companies.</p>
<?php if (error('email')): ?><div class="form-error" role="alert"><?= e(error('email')) ?></div><?php endif; ?>
<form method="post" action="<?= e(url(admin_path('/login'))) ?>" data-busy>
    <?= csrf_field() ?>
    <div class="form-grid">
        <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="<?= e((string) old('email')) ?>" autocomplete="username" required>
        </div>
        <div class="field">
            <label for="password">Password</label>
            <div class="password-wrap">
                <input id="password" name="password" type="password" autocomplete="current-password" required>
                <button class="toggle-visibility" type="button" data-toggle-password aria-controls="password" aria-label="Show password">••</button>
            </div>
        </div>
        <button class="btn btn-primary" type="submit">Sign in</button>
    </div>
</form>
