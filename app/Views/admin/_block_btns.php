<?php
/**
 * Block / Activate buttons for one client (data is never deleted).
 * @var int $bcId  client id
 * @var bool $bcActive
 * @var string $bcBack  '/' (clients list) or '/subscriptions'
 */
?>
<span class="ad-ba">
    <form method="post" action="<?= e(url(admin_path('/clients/toggle'))) ?>" onsubmit="return confirm('Activate this client? Its users can sign in again.');">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $bcId ?>"><input type="hidden" name="set" value="activate"><input type="hidden" name="back" value="<?= e($bcBack) ?>">
        <button class="ad-ba-btn is-activate" type="submit" <?= $bcActive ? 'disabled' : '' ?>>Activate</button>
    </form>
    <form method="post" action="<?= e(url(admin_path('/clients/toggle'))) ?>" onsubmit="return confirm('Block this client? Its users cannot sign in. All data is kept.');">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $bcId ?>"><input type="hidden" name="set" value="block"><input type="hidden" name="back" value="<?= e($bcBack) ?>">
        <button class="ad-ba-btn is-block" type="submit" <?= $bcActive ? '' : 'disabled' ?>>Block</button>
    </form>
</span>
