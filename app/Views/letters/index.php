<?php
/** @var array $letters */
/** @var string $search */
use App\Core\Icon;

$pageClass = 'is-wide';
$saved = (int) ($_GET['saved'] ?? 0);
?>
<div class="cr-head vr-head">
    <div><h1>Open letters</h1><p>Write anything on your letterhead (header and footer come from your settings), then print it or save it as a PDF. No need for Word.</p></div>
    <a class="btn btn-primary" href="<?= e(url('/letters/edit')) ?>">Create letter</a>
</div>
<?php if ($saved > 0): ?>
    <div class="mb-issued">
        <span>✓ Letter saved.</span>
        <button type="button" class="btn btn-secondary btn-sm" data-print-url="<?= e(url('/letters/view?id=' . $saved)) ?>"><?= Icon::svg('print', 16) ?> Print</button>
        <button type="button" class="btn btn-primary btn-sm" data-pdf-url="<?= e(url('/letters/view?id=' . $saved . '&pdf=1')) ?>"><?= Icon::svg('download', 16) ?> <span data-pdf-label>Download PDF</span></button>
    </div>
<?php endif; ?>
<section class="ct-card cr-section">
    <header class="ct-card-head"><h2>Letters</h2><span class="ct-badge"><?= count($letters) ?></span>
        <form method="get" action="<?= e(url('/letters')) ?>" class="it-search"><label class="ct-search"><?= Icon::svg('search', 16) ?><input type="search" name="q" value="<?= e($search) ?>" placeholder="Search number, subject, recipient"></label></form>
    </header>
    <?php if (!$letters): ?>
        <p class="ct-empty">No letters yet. Press <b>Create letter</b> to write your first one.</p>
    <?php else: ?>
        <div class="wf-table-wrap"><table class="wf-table">
            <thead><tr><th>Number</th><th>Date</th><th>Subject</th><th>To</th><th class="col-actions"></th></tr></thead>
            <tbody>
            <?php foreach ($letters as $l): ?>
                <tr>
                    <td><strong><?= e((string) $l['letter_number']) ?></strong></td>
                    <td><?= e((string) $l['letter_date']) ?></td>
                    <td dir="auto"><?= e((string) $l['subject']) ?></td>
                    <td dir="auto"><?= e((string) ($l['recipient'] ?? '—')) ?></td>
                    <td class="col-actions mb-acts">
                        <a class="mb-ico" href="<?= e(url('/letters/edit?id=' . (int) $l['id'])) ?>" title="Edit" aria-label="Edit"><?= Icon::svg('edit', 17) ?></a>
                        <a class="mb-ico" href="<?= e(url('/letters/view?id=' . (int) $l['id'])) ?>" target="_blank" rel="noopener" title="View" aria-label="View"><?= Icon::svg('eye', 17) ?></a>
                        <button type="button" class="mb-ico" data-print-url="<?= e(url('/letters/view?id=' . (int) $l['id'])) ?>" title="Print" aria-label="Print"><?= Icon::svg('print', 17) ?></button>
                        <button type="button" class="mb-ico" data-pdf-url="<?= e(url('/letters/view?id=' . (int) $l['id'] . '&pdf=1')) ?>" title="Download PDF" aria-label="Download PDF"><?= Icon::svg('download', 17) ?></button>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</section>
<script src="<?= e(asset('js/pdf-download.js')) ?>" defer></script>
