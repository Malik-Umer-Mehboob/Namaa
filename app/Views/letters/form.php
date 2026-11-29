<?php
/** @var array|null $letter */
$l = $letter;
$v = static fn (string $k, string $d = '') => (string) old($k, $l !== null ? (string) ($l[$k] ?? $d) : $d);
$err = static function (string $k): void { if ($m = error($k)) { echo '<p class="error">' . e($m) . '</p>'; } };
$pageClass = 'is-wide';
?>
<div class="cr-head vr-head">
    <div><h1><?= $l ? 'Edit letter ' . e((string) $l['letter_number']) : 'New letter' ?></h1><p>Your company header and footer are added on the printed page (A4).</p></div>
    <a class="btn btn-secondary" href="<?= e(url('/letters')) ?>">Back to letters</a>
</div>
<form method="post" action="<?= e(url('/letters')) ?>" class="ct-card cr-section lt-form" data-busy>
    <?= csrf_field() ?>
    <?php if ($l): ?><input type="hidden" name="id" value="<?= (int) $l['id'] ?>"><?php endif; ?>
    <div class="lt-row">
        <label class="field"><span>Date *</span><input type="date" name="letter_date" value="<?= e($v('letter_date', date('Y-m-d'))) ?>" required><?php $err('letter_date'); ?></label>
        <label class="field"><span>Subject *</span><input name="subject" dir="auto" maxlength="255" value="<?= e($v('subject')) ?>" placeholder="e.g. Experience certificate · شهادة خبرة" required><?php $err('subject'); ?></label>
        <label class="field"><span>To (optional)</span><input name="recipient" dir="auto" maxlength="255" value="<?= e($v('recipient')) ?>" placeholder="e.g. To whom it may concern · إلى من يهمه الأمر"></label>
    </div>
    <div class="field lt-body">
        <span>Letter *</span>
        <textarea id="lt-body" name="body" data-ct-content placeholder="Write your letter here…"><?= e(\App\Core\ContractHtml::sanitize($v('body'))) ?></textarea>
        <?php $err('body'); ?>
    </div>
    <div class="mb-actions"><button class="btn btn-primary" type="submit">Save letter</button></div>
</form>
<script src="<?= e(asset('vendor/tinymce/tinymce.min.js')) ?>"></script>
<script>
  // Same editor as the contract content (bold, colours, sizes, lists, tables, Arabic / English).
  (function () {
    var box = document.querySelector('[data-ct-content]');
    if (!box || !window.tinymce) return;
    var ar = document.documentElement.lang === 'ar';
    tinymce.init({
      target: box,
      base_url: <?= json_encode(rtrim(url('assets/vendor/tinymce'), '/')) ?>,
      suffix: '.min', promotion: false, branding: false, menubar: false, statusbar: false, elementpath: false,
      directionality: ar ? 'rtl' : 'ltr', language: 'en', language_load: false,
      height: 560, min_height: 380, resize: true,
      plugins: 'lists advlist table directionality searchreplace',
      toolbar: 'undo redo | blocks fontfamily fontsize | bold italic underline | forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | ltr rtl | table | removeformat',
      toolbar_mode: 'wrap',
      font_family_formats: 'Inter=Inter, sans-serif; IBM Plex Sans Arabic="IBM Plex Sans Arabic", sans-serif; Tajawal=Tajawal, sans-serif; Arial=arial, helvetica, sans-serif; Times New Roman="times new roman", times, serif',
      font_size_formats: '10pt 11pt 12pt 14pt 16pt 18pt 20pt 24pt',
      block_formats: 'Paragraph=p; Heading 1=h1; Heading 2=h2; Heading 3=h3',
      content_style: "@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=IBM+Plex+Sans+Arabic:wght@400;600;700&display=swap'); body { font-family: Inter, 'IBM Plex Sans Arabic', sans-serif; font-size: 12pt; line-height: 1.7; color: #1f2430; margin: 16px 22px; } table { border-collapse: collapse; } td, th { border: 1px solid #c4c9d4; padding: 6px 8px; }",
      placeholder: box.getAttribute('placeholder') || '',
      setup: function (editor) { editor.on('change input undo redo', function () { editor.save(); }); }
    });
  })();
</script>
