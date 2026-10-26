<?php /** @var bool $approvalOn */ ?>
<div class="page-head">
    <h1>Settings</h1>
    <p>Rules for the whole installation.</p>
</div>
<section class="card" style="max-width:720px">
    <h2>New company sign-ups</h2>
    <form method="post" action="<?= e(url(admin_path('/settings'))) ?>" data-busy>
        <?= csrf_field() ?>
        <input type="hidden" name="signup_requires_approval" value="0">
        <label class="ad-toggle">
            <input type="checkbox" name="signup_requires_approval" value="1" <?= $approvalOn ? 'checked' : '' ?>>
            <span class="ad-toggle-track" aria-hidden="true"><span class="ad-toggle-thumb"></span></span>
            <span>
                <strong>Approve new companies before they can sign in</strong>
                <small>ON: a company that signs up at <code><?= e(url('/register')) ?></code> waits in “Waiting for approval” until you approve it.
                OFF: it can sign in and work straight away.</small>
            </span>
        </label>
        <div class="ad-toggle-state">Currently: <strong><?= $approvalOn ? 'ON — approval required' : 'OFF — no approval needed' ?></strong></div>
        <button class="btn btn-primary btn-sm" type="submit">Save</button>
    </form>
    <p class="hint" style="margin-top:12px">Companies you create yourself with “+ New client” are always approved. Switching approval ON does not affect companies that are already approved.</p>
</section>
