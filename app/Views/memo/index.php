<?php
/** @var array $salesmen */
/** @var string $track */
/** @var array|null $found */
/** @var array $books */
/** @var string $search */
/** @var int $issued */
/** @var array|null $editing */
/** @var array $organization */
use App\Core\Icon;
use App\Models\MemoBook;

$pageClass = 'is-wide';
$pg = static fn (array $b, int $n): string => MemoBook::page($n, (int) $b['page_digits']);
// Editing a book: the form is filled with its details and saves to /memo-books/update.
$ed = $editing ?? null;
$ov = static fn (string $k, string $d = '') => (string) old($k, $ed !== null ? (string) ($ed[$k] ?? $d) : $d);
$cap = $ov('capacity', '50');
$startOld = (string) old('start_page', '');
$startVal = $startOld !== '' ? $startOld : ($ed !== null ? MemoBook::page((int) $ed['start_page'], (int) $ed['page_digits']) : '');
$err = static function (string $k): void { if ($m = error($k)) { echo '<p class="error">' . e($m) . '</p>'; } };
$wa = static fn (?string $n): string => 'https://wa.me/' . preg_replace('/\D/', '', (string) $n);
?>
<div class="cr-head">
    <h1>Memo Book Management</h1>
    <p>Salesman allocation &amp; tracking: issue receipt memo books to salesmen, then find any page number in seconds.</p>
</div>

<?php if ($issued > 0): ?>
    <div class="mb-issued">
        <span>✓ Book issued. Print the custody voucher for the salesman to sign.</span>
        <button type="button" class="btn btn-secondary btn-sm" data-print-url="<?= e(url('/memo-books/voucher?id=' . $issued)) ?>"><?= Icon::svg('print', 16) ?> Print voucher</button>
        <button type="button" class="btn btn-primary btn-sm" data-pdf-url="<?= e(url('/memo-books/voucher?id=' . $issued . '&pdf=1')) ?>"><?= Icon::svg('download', 16) ?> <span data-pdf-label>Download PDF</span></button>
    </div>
<?php endif; ?>

<div class="mb-grid">
    <section class="ct-card cr-section">
        <header class="ct-card-head"><h2><?= $ed ? 'Edit memo book ' . e((string) $ed['book_number']) : 'Issue new memo book' ?></h2>
            <?php if ($ed): ?><a class="cr-btn" href="<?= e(url('/memo-books')) ?>">Cancel edit</a><?php endif; ?></header>
        <form method="post" action="<?= e(url($ed ? '/memo-books/update' : '/memo-books')) ?>" class="mb-form<?= $ed ? ' is-editing' : '' ?>" data-memo-form>
            <?= csrf_field() ?>
            <?php if ($ed): ?><input type="hidden" name="id" value="<?= (int) $ed['id'] ?>"><?php endif; ?>
            <div class="mb-row">
                <label class="field"><span>Salesman name *</span>
                    <select name="salesman_id" data-memo-salesman aria-invalid="<?= error('salesman_id') ? 'true' : 'false' ?>">
                        <option value="">Choose salesman</option>
                        <?php foreach ($salesmen as $s): ?>
                            <option value="<?= (int) $s['id'] ?>" <?= $ov('salesman_id') === (string) $s['id'] ? 'selected' : '' ?>><?= e((string) $s['name']) ?> (<?= e((string) $s['code']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <?php $err('salesman_id'); ?>
                </label>
                <label class="field"><span>WhatsApp number</span>
                    <input name="whatsapp" type="tel" inputmode="tel" dir="ltr" maxlength="20" value="<?= e($ov('whatsapp')) ?>" placeholder="+966 5X XXX XXXX">
                    <?php $err('whatsapp'); ?>
                </label>
            </div>
            <div class="mb-row">
                <label class="field"><span>Book number *</span>
                    <input name="book_number" dir="ltr" maxlength="30" value="<?= e($ov('book_number')) ?>" placeholder="e.g. 0013" data-memo-book aria-invalid="<?= error('book_number') ? 'true' : 'false' ?>">
                    <?php $err('book_number'); ?>
                </label>
                <label class="field"><span>Starting page *</span>
                    <input name="start_page" dir="ltr" inputmode="numeric" maxlength="9" value="<?= e($startVal) ?>" placeholder="e.g. 1301" data-memo-start aria-invalid="<?= error('start_page') ? 'true' : 'false' ?>">
                    <small class="hint">The first page number printed in the book.</small>
                    <?php $err('start_page'); ?>
                </label>
            </div>
            <div class="mb-row">
                <div class="field"><span>Book capacity *</span>
                    <div class="mb-radios">
                        <?php foreach (MemoBook::CAPACITIES as $c): ?>
                            <label class="mb-radio"><input type="radio" name="capacity" value="<?= $c ?>" data-memo-cap <?= $cap === (string) $c ? 'checked' : '' ?>> <?= $c ?> pages</label>
                        <?php endforeach; ?>
                    </div>
                    <?php $err('capacity'); ?>
                </div>
                <label class="field"><span>Ending page</span>
                    <input dir="ltr" readonly data-memo-end placeholder="Worked out automatically">
                </label>
            </div>
            <div class="mb-actions"><button class="btn btn-primary" type="submit"><?= $ed ? 'Save changes' : 'Issue book' ?></button></div>
        </form>
    </section>

    <section class="ct-card cr-section">
        <header class="ct-card-head"><h2>Track a page</h2></header>
        <form method="get" action="<?= e(url('/memo-books')) ?>" class="mb-track">
            <div class="mb-track-input"><?= Icon::svg('search', 16) ?><input type="search" name="track" value="<?= e($track) ?>" inputmode="numeric" placeholder="Enter a page number, e.g. 0017" aria-label="Page number"></div>
            <button class="btn btn-primary" type="submit">Track</button>
        </form>
        <?php if ($track !== ''): ?>
            <?php if ($found): ?>
                <div class="mb-found">
                    <div class="mb-found-head"><strong>Page <?= e($track) ?></strong><span class="cr-pill is-active">Found</span></div>
                    <dl>
                        <div><dt>Salesman</dt><dd dir="auto"><?= e((string) $found['salesman_name']) ?></dd></div>
                        <div><dt>Book number</dt><dd><?= e((string) $found['book_number']) ?></dd></div>
                        <div><dt>Pages</dt><dd><?= e($pg($found, (int) $found['start_page'])) ?> – <?= e($pg($found, (int) $found['end_page'])) ?> (<?= (int) $found['capacity'] ?>)</dd></div>
                        <div><dt>Issued on</dt><dd><?= e(date('d M Y', strtotime((string) $found['issued_on']))) ?></dd></div>
                        <div><dt>WhatsApp</dt><dd dir="ltr"><?= $found['whatsapp'] ? e((string) $found['whatsapp']) : '—' ?></dd></div>
                        <div><dt>Voucher</dt><dd><?= e((string) $found['voucher_number']) ?></dd></div>
                    </dl>
                    <?php if ($found['whatsapp']): ?>
                        <a class="btn btn-wa" href="<?= e($wa($found['whatsapp'])) ?>?text=<?= rawurlencode('Hello ' . $found['salesman_name'] . ', about page ' . $track . ' of memo book ' . $found['book_number'] . '.') ?>" target="_blank" rel="noopener">WhatsApp the salesman</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <p class="mb-none">No issued book contains page <strong><?= e($track) ?></strong>.</p>
            <?php endif; ?>
        <?php else: ?>
            <p class="hint mb-track-hint">Type any page number a customer gives you; you see at once which salesman has that book.</p>
        <?php endif; ?>
    </section>
</div>

<section class="ct-card cr-section">
    <header class="ct-card-head">
        <h2>Issued books</h2><span class="ct-badge"><?= count($books) ?></span>
        <form method="get" action="<?= e(url('/memo-books')) ?>" class="it-search"><label class="ct-search"><?= Icon::svg('search', 16) ?><input type="search" name="q" value="<?= e($search) ?>" placeholder="Search book, salesman, voucher"></label></form>
    </header>
    <?php if (!$books): ?>
        <p class="ct-empty">No books issued yet.</p>
    <?php else: ?>
        <div class="wf-table-wrap">
            <table class="wf-table">
                <thead><tr><th>Voucher</th><th>Book number</th><th>Salesman</th><th>WhatsApp</th><th>Pages</th><th>Issued on</th><th class="col-actions"></th></tr></thead>
                <tbody>
                <?php foreach ($books as $b): ?>
                    <tr>
                        <td><?= e((string) $b['voucher_number']) ?></td>
                        <td><strong><?= e((string) $b['book_number']) ?></strong></td>
                        <td dir="auto"><?= e((string) $b['salesman_name']) ?></td>
                        <td dir="ltr"><?= $b['whatsapp'] ? '<a href="' . e($wa($b['whatsapp'])) . '" target="_blank" rel="noopener">' . e((string) $b['whatsapp']) . '</a>' : '—' ?></td>
                        <td><?= e($pg($b, (int) $b['start_page'])) ?> – <?= e($pg($b, (int) $b['end_page'])) ?> <span class="wf-muted">(<?= (int) $b['capacity'] ?>)</span></td>
                        <td><?= e(date('d M Y', strtotime((string) $b['issued_on']))) ?></td>
                        <td class="col-actions mb-acts">
                            <a class="mb-ico" href="<?= e(url('/memo-books?edit=' . (int) $b['id'])) ?>" title="Edit" aria-label="Edit book <?= e((string) $b['book_number']) ?>"><?= Icon::svg('edit', 17) ?></a>
                            <a class="mb-ico" href="<?= e(url('/memo-books/voucher?id=' . (int) $b['id'])) ?>" target="_blank" rel="noopener" title="View voucher" aria-label="View voucher"><?= Icon::svg('eye', 17) ?></a>
                            <button type="button" class="mb-ico" data-print-url="<?= e(url('/memo-books/voucher?id=' . (int) $b['id'])) ?>" title="Print voucher" aria-label="Print voucher"><?= Icon::svg('print', 17) ?></button>
                            <button type="button" class="mb-ico" data-pdf-url="<?= e(url('/memo-books/voucher?id=' . (int) $b['id'] . '&pdf=1')) ?>" title="Download PDF" aria-label="Download PDF"><?= Icon::svg('download', 17) ?></button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<section class="ct-card cr-section mb-stamp">
    <header class="ct-card-head"><h2>Voucher stamp</h2><span class="ct-badge">Printed under "Issued by"</span></header>
    <div class="mb-stamp-body">
        <div class="mb-stamp-prev"><?php if (!empty($organization['memo_stamp_path'])): ?><img src="<?= e(media_url('memo-stamp', $organization)) ?>" alt="Voucher stamp"><?php else: ?><span>No stamp yet</span><?php endif; ?></div>
        <form method="post" action="<?= e(url('/memo-books/stamp')) ?>" enctype="multipart/form-data" class="mb-stamp-form">
            <?= csrf_field() ?>
            <input type="file" name="stamp" accept="image/png,image/jpeg,image/webp" required>
            <button class="btn btn-primary btn-sm" type="submit">Upload stamp</button>
        </form>
        <?php if (!empty($organization['memo_stamp_path'])): ?>
        <form method="post" action="<?= e(url('/memo-books/stamp')) ?>" data-confirm="Remove the voucher stamp?" data-confirm-ok="Remove" data-confirm-danger="1">
            <?= csrf_field() ?><input type="hidden" name="remove" value="1">
            <button class="cr-btn is-danger" type="submit">Remove</button>
        </form>
        <?php endif; ?>
    </div>
    <p class="hint mb-stamp-hint">PNG with a transparent background looks best. It is printed on every memo book issue voucher.</p>
</section>
<script src="<?= e(asset('js/pdf-download.js')) ?>" defer></script>
<script>
  // The user types the starting page; the ending page = start + pages - 1 (same number width).
  (function () {
    var f = document.querySelector('[data-memo-form]');
    if (!f) return;
    var start = f.querySelector('[data-memo-start]'), end = f.querySelector('[data-memo-end]');
    function calc() {
      var s = start.value.replace(/\D/g, '');
      if (s !== start.value) start.value = s;
      var cap = (f.querySelector('[data-memo-cap]:checked') || {}).value;
      if (!s || !cap) { end.value = ''; return; }
      var e = String(parseInt(s, 10) + parseInt(cap, 10) - 1);
      end.value = e.padStart(Math.max(4, s.length, e.length), '0');
    }
    start.addEventListener('input', calc);
    f.querySelectorAll('[data-memo-cap]').forEach(function (r) { r.addEventListener('change', calc); });
    calc();
  })();
</script>
