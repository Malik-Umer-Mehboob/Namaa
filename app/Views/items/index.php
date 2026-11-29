<?php
/** @var array $items */
/** @var string $search */
use App\Core\Icon;

$pageClass = 'is-wide';
?>
<div class="cr-head">
    <h1>Products &amp; Services</h1>
    <p>Products and services you sell. While you type a line description in a quotation, invoice or delivery note, matching items are suggested; only the name is filled in, you enter the quantity and price yourself.</p>
</div>

<div class="it-grid">
    <section class="ct-card cr-section">
        <header class="ct-card-head"><h2>Add items</h2></header>
        <form method="post" action="<?= e(url('/items')) ?>" class="it-add">
            <?= csrf_field() ?>
            <label class="field">
                <span>Item names <small>(one per line)</small></span>
                <textarea name="names" rows="6" dir="auto" placeholder="Heat detector&#10;Smoke detector&#10;Fire extinguisher 6kg" required></textarea>
            </label>
            <button class="btn btn-primary" type="submit">Add items</button>
        </form>
    </section>

    <section class="ct-card cr-section">
        <header class="ct-card-head">
            <h2>Saved items</h2><span class="ct-badge"><?= count($items) ?></span>
            <form method="get" action="<?= e(url('/items')) ?>" class="it-search">
                <label class="ct-search"><?= Icon::svg('search', 16) ?><input type="search" name="q" value="<?= e($search) ?>" placeholder="Search items" aria-label="Search items"></label>
            </form>
        </header>
        <?php if (!$items): ?>
            <p class="ct-empty"><?= $search !== '' ? 'Nothing matches your search.' : 'No items yet. Add the products and services you sell on the left.' ?></p>
        <?php else: ?>
            <ul class="it-list">
                <?php foreach ($items as $it): ?>
                    <li>
                        <form method="post" action="<?= e(url('/items/update')) ?>" class="it-row">
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $it['id'] ?>">
                            <input name="name" value="<?= e((string) $it['name']) ?>" dir="auto" maxlength="255" aria-label="Item name">
                            <button class="cr-btn" type="submit">Save</button>
                        </form>
                        <form method="post" action="<?= e(url('/items/delete')) ?>" onsubmit="return confirm('Remove this item from the suggestions?');">
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $it['id'] ?>">
                            <button class="cr-btn is-danger" type="submit" aria-label="Remove"><?= Icon::svg('delete', 15) ?></button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
