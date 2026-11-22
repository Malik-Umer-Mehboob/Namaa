<?php
/** @var array $contents */
/** @var string $search */
/** @var array|null $editing */

use App\Core\ContractHtml;
use App\Core\Icon;

$isEdit = $editing !== null;
$titleVal = (string) old('title', $editing['title'] ?? '');
$contentVal = ContractHtml::forEditor((string) old('content', $editing['content'] ?? ''));
$pageClass = 'is-wide';
?>
<div class="ct-grid">
    <section class="ct-card ct-editor" aria-labelledby="ct-editor-title">
        <header class="ct-card-head">
            <h1 id="ct-editor-title"><?= $isEdit ? 'Edit Contract Content' : 'Add New Contract Content' ?></h1>
            <?php if ($isEdit): ?><span class="wf-status">EDITING</span><?php endif; ?>
        </header>

        <form method="post" action="<?= e(url($isEdit ? '/contracts/content/update' : '/contracts/content')) ?>" data-busy novalidate>
            <?= csrf_field() ?>
            <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $editing['id'] ?>"><?php endif; ?>

            <div class="field">
                <label for="ct-title">Content name</label>
                <input id="ct-title" name="title" type="text" maxlength="150" dir="auto" value="<?= e($titleVal) ?>"
                       placeholder="e.g. Maintenance contract — عقد صيانة" aria-invalid="<?= error('title') ? 'true' : 'false' ?>">
                <?php if (error('title')): ?><p class="error"><?= e(error('title')) ?></p><?php endif; ?>
            </div>

            <div class="field ct-paste">
                <label for="ct-content" class="sr-only">Contract content</label>
                <div class="ct-paste-box<?= error('content') ? ' is-invalid' : '' ?>">
                    <div class="ct-paste-hint">Paste or type your contract content here (Arabic supported). Use the toolbar for bold, italic, fonts, sizes, colours, alignment, lists and tables.</div>
                    <textarea id="ct-content" name="content" dir="rtl" lang="ar" spellcheck="false"
                              placeholder="الصق نص العقد هنا…" aria-invalid="<?= error('content') ? 'true' : 'false' ?>" data-ct-content><?= e($contentVal) ?></textarea>
                </div>
                <div class="ct-meta">
                    <?php if (error('content')): ?><p class="error"><?= e(error('content')) ?></p><?php else: ?><span></span><?php endif; ?>
                    <span class="ct-count" data-ct-count><?= number_format(ContractHtml::textLength($contentVal)) ?> characters</span>
                </div>
            </div>

            <div class="ct-actions">
                <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Save changes' : 'Save' ?></button>
                <a class="btn btn-ghost" href="<?= e(url('/contracts/content')) ?>">Cancel</a>
            </div>
        </form>
    </section>

    <aside class="ct-card ct-list" aria-labelledby="ct-list-title">
        <header class="ct-card-head">
            <h2 id="ct-list-title">Saved contents</h2>
            <span class="ct-badge"><?= count($contents) ?></span>
        </header>
        <form class="ct-search" method="get" action="<?= e(url('/contracts/content')) ?>" role="search">
            <?= Icon::svg('search', 16) ?>
            <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search contents" aria-label="Search contents">
        </form>
        <?php if (!$contents): ?>
            <p class="ct-empty"><?= $search !== '' ? 'Nothing matches your search.' : 'No content yet. Paste your first contract text and press Save.' ?></p>
        <?php else: ?>
            <ul class="ct-items">
                <?php foreach ($contents as $c): ?>
                    <?php $plain = trim((string) preg_replace('/\s+/u', ' ', ContractHtml::text((string) $c['content']))); $snippet = mb_substr($plain, 0, 140); ?>
                    <li class="ct-item<?= $isEdit && (int) $editing['id'] === (int) $c['id'] ? ' is-active' : '' ?>">
                        <a class="ct-item-main" href="<?= e(url('/contracts/content?edit=' . (int) $c['id'])) ?>">
                            <strong dir="auto"><?= e((string) $c['title']) ?></strong>
                            <span class="ct-snippet" dir="rtl" lang="ar"><?= e($snippet) ?><?= mb_strlen($plain) > 140 ? '…' : '' ?></span>
                            <small>Updated <?= e(substr((string) $c['updated_at'], 0, 10)) ?> · <?= number_format(mb_strlen($plain)) ?> characters</small>
                        </a>
                        <span class="ct-item-actions">
                            <a class="icon-action" href="<?= e(url('/contracts/content?edit=' . (int) $c['id'])) ?>" title="Edit" aria-label="Edit <?= e((string) $c['title']) ?>"><?= Icon::svg('edit') ?></a>
                            <form method="post" action="<?= e(url('/contracts/content/delete')) ?>" onsubmit="return confirm('Delete “<?= e((string) $c['title']) ?>”?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                <button class="icon-action icon-danger" type="submit" title="Delete" aria-label="Delete <?= e((string) $c['title']) ?>"><?= Icon::svg('delete') ?></button>
                            </form>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </aside>
</div>
<script src="<?= e(asset('vendor/tinymce/tinymce.min.js')) ?>"></script>
<script>
  // Rich editor for the contract text (TinyMCE 6, MIT licence, served from this installation).
  (function () {
    const box = document.querySelector('[data-ct-content]');
    const out = document.querySelector('[data-ct-count]');
    if (!box || !window.tinymce) return;
    // Arabic labels for the editor toolbar (used when the interface is in Arabic).
    tinymce.addI18n('ar', {
      'Undo': 'تراجع', 'Redo': 'إعادة', 'Bold': 'غامق', 'Italic': 'مائل', 'Underline': 'تسطير', 'Strikethrough': 'يتوسطه خط',
      'Blocks': 'الكتل', 'Paragraph': 'فقرة', 'Heading 1': 'عنوان 1', 'Heading 2': 'عنوان 2', 'Heading 3': 'عنوان 3', 'Heading 4': 'عنوان 4',
      'Fonts': 'الخطوط', 'Font sizes': 'أحجام الخط', 'Text color': 'لون النص', 'Background color': 'لون الخلفية',
      'Align left': 'محاذاة لليسار', 'Align center': 'توسيط', 'Align right': 'محاذاة لليمين', 'Justify': 'ضبط',
      'Bullet list': 'قائمة نقطية', 'Numbered list': 'قائمة مرقمة', 'Decrease indent': 'إنقاص المسافة', 'Increase indent': 'زيادة المسافة',
      'Right to left': 'من اليمين لليسار', 'Left to right': 'من اليسار لليمين', 'Table': 'جدول', 'Clear formatting': 'مسح التنسيق',
      'Insert table': 'إدراج جدول', 'Rich Text Area': 'منطقة النص', 'Remove color': 'إزالة اللون', 'Custom color': 'لون مخصص',
      'Find and replace': 'بحث واستبدال', 'Black': 'أسود', 'White': 'أبيض', 'Red': 'أحمر', 'Green': 'أخضر', 'Blue': 'أزرق'
    });
    tinymce.init({
      target: box,
      base_url: <?= json_encode(rtrim(url('assets/vendor/tinymce'), '/')) ?>,
      suffix: '.min',
      promotion: false,
      branding: false,
      menubar: false,
      directionality: 'rtl',
      language: document.documentElement.lang === 'ar' ? 'ar' : 'en',
      language_load: false,
      height: 520,
      min_height: 360,
      resize: true,
      statusbar: false,
      elementpath: false,
      plugins: 'lists advlist table directionality searchreplace',
      toolbar: 'undo redo | blocks fontfamily fontsize | bold italic underline strikethrough | forecolor backcolor | alignright aligncenter alignleft alignjustify | bullist numlist outdent indent | rtl ltr | table | removeformat',
      toolbar_mode: 'wrap',
      font_family_formats: 'IBM Plex Sans Arabic="IBM Plex Sans Arabic", sans-serif; Tajawal=Tajawal, sans-serif; Arial=arial, helvetica, sans-serif; Times New Roman="times new roman", times, serif; Tahoma=tahoma, sans-serif; Inter=Inter, sans-serif',
      font_size_formats: '10pt 11pt 12pt 14pt 16pt 18pt 20pt 24pt 28pt 32pt',
      block_formats: 'Paragraph=p; Heading 1=h1; Heading 2=h2; Heading 3=h3; Heading 4=h4',
      content_style: "@import url('https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;600;700&family=Tajawal:wght@400;700&display=swap'); body { font-family: 'IBM Plex Sans Arabic', Tajawal, Tahoma, sans-serif; font-size: 14pt; line-height: 1.9; color: #1f2430; margin: 16px 20px; } table { border-collapse: collapse; } td, th { border: 1px solid #c4c9d4; padding: 6px 8px; }",
      placeholder: box.getAttribute('placeholder') || '',
      setup(editor) {
        const count = () => { if (out) out.textContent = editor.getContent({ format: 'text' }).trim().length + (document.documentElement.lang === 'ar' ? ' حرف' : ' characters'); };
        editor.on('init input change undo redo keyup SetContent', count);
        // Keep the textarea filled so the normal form submit (and validation) gets the HTML.
        editor.on('change input undo redo', () => editor.save());
      },
    });
  })();
</script>
<?php
// Centred confirmation after saving contract content (green tick), closes by itself.
$savedTitle = \App\Core\Session::get('content_saved');
if ($savedTitle !== null) {
    \App\Core\Session::forget('content_saved');
}
?>
<?php if ($savedTitle !== null): ?>
<div class="ok-modal" role="alertdialog" aria-live="assertive" aria-label="Saved" data-ok-modal>
    <div class="ok-box">
        <span class="ok-tick" aria-hidden="true"><svg viewBox="0 0 52 52" width="64" height="64"><circle cx="26" cy="26" r="24" fill="none" stroke="#12b76a" stroke-width="3"/><path d="M15 27l7 7 15-16" fill="none" stroke="#12b76a" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
        <strong>Content saved</strong>
        <p dir="auto"><?= e((string) $savedTitle) ?></p>
        <button type="button" class="btn btn-primary" data-ok-close>OK</button>
    </div>
</div>
<script>
  (function () {
    var m = document.querySelector('[data-ok-modal]');
    if (!m) return;
    var close = function () { m.classList.add('is-out'); setTimeout(function () { m.remove(); }, 220); };
    m.querySelector('[data-ok-close]').addEventListener('click', close);
    m.addEventListener('click', function (e) { if (e.target === m) close(); });
    setTimeout(close, 2600);
  })();
</script>
<?php endif; ?>
