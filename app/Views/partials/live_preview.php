<?php
/**
 * Live preview panel shown next to a quotation or invoice form.
 * Optional from the view: $previewTitle (e.g. "Quote QUO-000012") and $previewDownload (URL) for the
 * full-screen viewer opened with the expand button.
 */
use App\Core\Icon;

$previewTitle = $previewTitle ?? 'Preview';
$previewDownload = $previewDownload ?? null;
?>
<aside class="doc-preview" data-preview aria-label="Live preview">
    <span class="sr-only" data-preview-status aria-live="polite">Loading…</span>
    <div class="doc-preview-body" data-preview-body>
        <button type="button" class="wf-expand" data-preview-expand title="Open full screen" aria-label="Open the preview full screen">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg>
        </button>
        <div class="doc-preview-page" data-preview-holder>
            <iframe title="Document preview" class="is-active" data-preview-frame tabindex="-1"></iframe>
            <iframe title="Document preview" data-preview-frame tabindex="-1" aria-hidden="true"></iframe>
        </div>
    </div>
</aside>

<div class="wf-viewer" data-viewer hidden role="dialog" aria-modal="true" aria-label="<?= e($previewTitle) ?>">
    <header class="wf-viewer-bar">
        <button type="button" class="wf-top-close" data-viewer-close aria-label="Close"><?= Icon::svg('close', 20) ?></button>
        <h2 class="wf-top-title"><?= e($previewTitle) ?></h2>
        <div class="wf-zoom" role="group" aria-label="Zoom">
            <button type="button" data-zoom="-" aria-label="Zoom out">−</button>
            <span data-zoom-label>100%</span>
            <button type="button" data-zoom="+" aria-label="Zoom in">+</button>
        </div>
        <?php if ($previewDownload): ?>
            <a class="btn btn-primary wf-viewer-dl" href="<?= e($previewDownload) ?>" target="_blank" rel="noopener"><?= Icon::svg('print', 17) ?> Download</a>
        <?php else: ?>
            <span class="btn btn-primary wf-viewer-dl is-disabled" title="Save first to download"><?= Icon::svg('print', 17) ?> Download</span>
        <?php endif; ?>
    </header>
    <div class="wf-viewer-body" data-viewer-body>
        <div class="wf-viewer-paper" data-viewer-paper><iframe title="<?= e($previewTitle) ?>" data-viewer-frame></iframe></div>
    </div>
</div>
