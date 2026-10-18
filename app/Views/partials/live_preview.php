<?php
/** Live preview panel shown next to a quotation or invoice form. */
?>
<aside class="doc-preview" data-preview aria-label="Live preview">
    <div class="doc-preview-head">
        <div>
            <strong>Live preview</strong>
            <span class="doc-preview-status" data-preview-status>Loading…</span>
        </div>
        <button type="button" class="link-btn" data-preview-toggle aria-expanded="true">Hide</button>
    </div>
    <div class="doc-preview-body" data-preview-body>
        <div class="doc-preview-page" data-preview-holder>
            <iframe title="Document preview" class="is-active" data-preview-frame tabindex="-1"></iframe>
            <iframe title="Document preview" data-preview-frame tabindex="-1" aria-hidden="true"></iframe>
        </div>
    </div>
</aside>
