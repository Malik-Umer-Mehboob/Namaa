<?php
// "Save changes" sits in the top bar and submits the form below.
$topActions = '<button class="btn btn-primary" type="submit" form="profile-form">Save changes</button>';
?>
<div class="page-head">
    <div>
        <h1>Profile</h1>
        <p>Update the contact person on this account. Email and username are used for sign-in.</p>
    </div>
</div>
<form method="post" id="profile-form" action="<?= e(url('/settings/profile')) ?>" data-busy>
    <?= csrf_field() ?>
    <section class="card">
        <div class="form-grid two">
            <?php
            $name = 'contact_person_name';
            $label = 'Contact person name';
            $required = true;
            $value = $user['contact_person_name'];
            include VIEW_PATH . '/partials/field.php';
            ?>
            <div class="field">
                <label>Email</label>
                <input value="<?= e($user['email']) ?>" disabled>
            </div>
            <div class="field">
                <label>Username</label>
                <input value="<?= e($user['username']) ?>" disabled>
            </div>
            <div class="field">
                <label>Mobile</label>
                <input value="<?= e($user['mobile_number']) ?>" disabled>
            </div>
        </div>
    </section>
    <section class="card">
        <h2>Change password</h2>
        <p class="section-copy">Leave blank to keep the current password.</p>
        <div class="form-grid two">
            <div class="field">
                <label for="current_password">Current password</label>
                <input id="current_password" name="current_password" type="password" autocomplete="current-password">
                <?php if (error('current_password')): ?><p class="error"><?= e(error('current_password')) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="password">New password</label>
                <input id="password" name="new_password" type="password" autocomplete="new-password">
                <div class="strength" data-strength><span></span></div>
                <?php if (error('new_password')): ?><p class="error"><?= e(error('new_password')) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="new_password_confirmation">Confirm new password</label>
                <input id="new_password_confirmation" name="new_password_confirmation" type="password" autocomplete="new-password">
                <?php if (error('new_password_confirmation')): ?><p class="error"><?= e(error('new_password_confirmation')) ?></p><?php endif; ?>
            </div>
        </div>
    </section>
</form>
