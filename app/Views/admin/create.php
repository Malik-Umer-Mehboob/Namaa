<?php $f = static fn (string $k) => (string) old($k); ?>
<div class="page-head">
    <h1>New client</h1>
    <p>Creates the company and its first user (owner). Give them the e-mail and password to sign in at <code><?= e(url('/login')) ?></code>; they complete their company profile on first sign-in.</p>
</div>
<section class="card" style="max-width:760px">
    <?php if (error('_form')): ?><div class="form-error" role="alert"><?= e(error('_form')) ?></div><?php endif; ?>
    <form method="post" action="<?= e(url(admin_path('/clients'))) ?>" data-busy novalidate>
        <?= csrf_field() ?>
        <div class="form-grid two">
            <?php foreach ([
                ['company_name', 'Company name', 'text', 'organization'],
                ['contact_person_name', 'Owner (contact person) name', 'text', 'name'],
                ['email', 'Owner e-mail (sign-in)', 'email', 'off'],
                ['username', 'Username (also the company web address, never changes)', 'text', 'off'],
                ['mobile_number', 'Owner mobile (+9665XXXXXXXX)', 'tel', 'off'],
            ] as [$name, $label, $type, $ac]): ?>
                <div class="field">
                    <label for="<?= e($name) ?>"><?= e($label) ?> <span class="req">*</span></label>
                    <input id="<?= e($name) ?>" name="<?= e($name) ?>" type="<?= e($type) ?>" value="<?= e($f($name)) ?>" autocomplete="<?= e($ac) ?>" aria-invalid="<?= error($name) ? 'true' : 'false' ?>">
                    <?php if (error($name)): ?><p class="error"><?= e(error($name)) ?></p><?php endif; ?>
                </div>
            <?php endforeach; ?>
            <div class="field">
                <label for="password">Password <span class="req">*</span></label>
                <input id="password" name="password" type="password" autocomplete="new-password" aria-invalid="<?= error('password') ? 'true' : 'false' ?>">
                <?php if (error('password')): ?><p class="error"><?= e(error('password')) ?></p><?php else: ?><p class="hint">At least 8 characters with a letter and a number.</p><?php endif; ?>
            </div>
            <div class="field">
                <label for="password_confirmation">Repeat password <span class="req">*</span></label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" aria-invalid="<?= error('password_confirmation') ? 'true' : 'false' ?>">
                <?php if (error('password_confirmation')): ?><p class="error"><?= e(error('password_confirmation')) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="subscription_ends_at">Subscription ends <span class="muted">(optional)</span></label>
                <input id="subscription_ends_at" name="subscription_ends_at" type="date" value="<?= e($f('subscription_ends_at')) ?>" aria-invalid="<?= error('subscription_ends_at') ? 'true' : 'false' ?>">
                <?php if (error('subscription_ends_at')): ?><p class="error"><?= e(error('subscription_ends_at')) ?></p><?php else: ?><p class="hint">After this date the client cannot sign in. Empty = no end date.</p><?php endif; ?>
            </div>
        </div>
        <div class="actions-bar"><button class="btn btn-primary" type="submit">Create client</button></div>
    </form>
</section>
