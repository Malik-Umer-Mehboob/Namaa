<?php /** @var bool $forced */ ?>
<div class="page-head">
    <h1>Change password</h1>
    <p><?= $forced ? 'This is your first sign-in. Choose your own password before continuing.' : 'Use a long password that you do not use anywhere else.' ?></p>
</div>
<section class="card" style="max-width:520px">
    <form method="post" action="<?= e(url(admin_path('/password'))) ?>" data-busy>
        <?= csrf_field() ?>
        <div class="form-grid">
        <div class="field">
            <label for="current_password">Current password</label>
            <input id="current_password" name="current_password" type="password" autocomplete="current-password" required aria-invalid="<?= error('current_password') ? 'true' : 'false' ?>">
            <?php if (error('current_password')): ?><p class="error"><?= e(error('current_password')) ?></p><?php endif; ?>
        </div>
        <div class="field">
            <label for="password">New password</label>
            <input id="password" name="password" type="password" autocomplete="new-password" required aria-invalid="<?= error('password') ? 'true' : 'false' ?>">
            <?php if (error('password')): ?><p class="error"><?= e(error('password')) ?></p><?php else: ?><p class="hint">At least 10 characters, letters and numbers.</p><?php endif; ?>
        </div>
        <div class="field">
            <label for="password_confirmation">Repeat new password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required aria-invalid="<?= error('password_confirmation') ? 'true' : 'false' ?>">
            <?php if (error('password_confirmation')): ?><p class="error"><?= e(error('password_confirmation')) ?></p><?php endif; ?>
        </div>
        <div><button class="btn btn-primary" type="submit">Save password</button></div>
        </div>
    </form>
</section>
