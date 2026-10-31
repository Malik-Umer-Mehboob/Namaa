<?php
/**
 * Full-screen viewer for a saved document shown in a list's side panel.
 *
 * @var string $viewerTitle
 * @var string $viewerSrc       Document URL (embed mode)
 * @var string $viewerDownload  PDF download URL
 */
use App\Core\Icon;
?>
<div class="wf-viewer" data-doc-viewer hidden role="dialog" aria-modal="true" aria-label="<?= e($viewerTitle) ?>">
    <header class="wf-viewer-bar">
        <button type="button" class="wf-top-close" data-viewer-close aria-label="Close"><?= Icon::svg('close', 20) ?></button>
        <h2 class="wf-top-title"><?= e($viewerTitle) ?></h2>
        <div class="wf-zoom" role="group" aria-label="Zoom">
            <button type="button" data-zoom="-" aria-label="Zoom out">−</button>
            <span data-zoom-label>100%</span>
            <button type="button" data-zoom="+" aria-label="Zoom in">+</button>
        </div>
        <a class="btn btn-primary wf-viewer-dl" href="<?= e($viewerDownload) ?>" target="_blank" rel="noopener"><?= Icon::svg('print', 17) ?> Download</a>
    </header>
    <div class="wf-viewer-body">
        <div class="wf-viewer-paper" data-viewer-paper><iframe title="<?= e($viewerTitle) ?>" data-viewer-frame data-src="<?= e($viewerSrc) ?>"></iframe></div>
    </div>
</div>
