<?php
/**
 * Notes (small text editor) and the per-document stamp switch.
 *
 * @var string $notesValue        Saved or typed notes (HTML or old plain text)
 * @var bool   $stampOn           Whether the stamp is switched on for this document
 * @var bool   $hasStamp          Whether the organization has uploaded this stamp
 * @var string $stampLabel        "Quotation stamp" or "Invoice stamp"
 * @var string $notesPlaceholder  Placeholder text for the editor
 */
$notesEditorHtml = \App\Core\RichText::forEditor($notesValue);
$eNotes = error('notes');
$swatches = ['#0b1f3a' => 'Dark blue', '#2563eb' => 'Blue', '#047857' => 'Green', '#b42318' => 'Red', '#b54708' => 'Orange', '#6b21a8' => 'Purple'];
?>
<section class="card">
    <div class="card-head-row">
        <h2>Notes</h2>
    </div>

    <div class="rt-editor<?= $eNotes ? ' is-invalid' : '' ?>" data-rich-text>
        <div class="rt-toolbar" role="toolbar" aria-label="Text formatting">
            <button type="button" class="rt-btn" data-cmd="bold" title="Bold (Ctrl+B)" aria-label="Bold"><strong>B</strong></button>
            <button type="button" class="rt-btn" data-cmd="italic" title="Italic (Ctrl+I)" aria-label="Italic"><em>I</em></button>
            <button type="button" class="rt-btn" data-cmd="underline" title="Underline (Ctrl+U)" aria-label="Underline"><u>U</u></button>
            <span class="rt-sep" aria-hidden="true"></span>
            <div class="rt-colors" role="group" aria-label="Text colour">
                <?php foreach ($swatches as $hex => $name): ?>
                    <button type="button" class="rt-swatch" data-color="<?= e($hex) ?>" style="--swatch: <?= e($hex) ?>" title="<?= e($name) ?>" aria-label="<?= e($name) ?> text"></button>
                <?php endforeach; ?>
                <label class="rt-color-pick" title="More colours">
                    <input type="color" value="#2563eb" data-color-input aria-label="Pick any colour">
                </label>
            </div>
            <span class="rt-sep" aria-hidden="true"></span>
            <button type="button" class="rt-btn" data-cmd="insertUnorderedList" title="Bullet list" aria-label="Bullet list">&bull; List</button>
            <button type="button" class="rt-btn" data-cmd="insertOrderedList" title="Numbered list" aria-label="Numbered list">1. List</button>
            <span class="rt-sep" aria-hidden="true"></span>
            <button type="button" class="rt-btn" data-cmd="removeFormat" title="Clear formatting" aria-label="Clear formatting">Clear</button>
        </div>
        <div class="rt-area" contenteditable="true" role="textbox" aria-multiline="true" aria-label="Notes" dir="auto"
             data-rt-area data-placeholder="<?= e($notesPlaceholder) ?>"><?= $notesEditorHtml ?></div>
        <textarea id="notes" name="notes" hidden data-rt-input><?= e($notesEditorHtml) ?></textarea>
    </div>
    <?php if ($eNotes): ?><p class="error"><?= e($eNotes) ?></p><?php endif; ?>

    <div class="stamp-toggle">
        <?php if ($hasStamp): ?>
            <div class="discount-box<?= $stampOn ? ' is-on' : '' ?>" data-stamp-box>
                <label class="switch">
                    <input type="hidden" name="show_stamp" value="0">
                    <input type="checkbox" name="show_stamp" value="1" data-stamp-toggle <?= $stampOn ? 'checked' : '' ?>>
                    <span class="switch-track" aria-hidden="true"><span class="switch-thumb"></span></span>
                    <span class="switch-text">
                        <strong><?= e($stampLabel) ?></strong>
                        <small>Print the stamp at the bottom of this document</small>
                    </span>
                </label>
            </div>
        <?php else: ?>
            <!-- No stamp uploaded yet: the switch is shown but cannot be used until one is uploaded. -->
            <input type="hidden" name="show_stamp" value="<?= $stampOn ? '1' : '0' ?>">
            <div class="discount-box is-disabled" data-stamp-box>
                <label class="switch">
                    <input type="checkbox" disabled aria-describedby="stamp-missing-note">
                    <span class="switch-track" aria-hidden="true"><span class="switch-thumb"></span></span>
                    <span class="switch-text">
                        <strong><?= e($stampLabel) ?></strong>
                        <small id="stamp-missing-note">No <?= e(strtolower($stampLabel)) ?> uploaded yet.
                            <a href="<?= e(url('/settings/organization')) ?>">Upload it in Settings → Organization</a></small>
                    </span>
                </label>
            </div>
        <?php endif; ?>
    </div>
</section>
