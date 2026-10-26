<div class="page-head">
    <h1>Activity</h1>
    <p>Everything done in the super admin panel: sign-ins, clients, accounts, passwords, ZATCA.</p>
</div>
<section class="card">
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Time</th><th>Admin</th><th>Action</th><th>Client</th><th>Details</th><th>IP</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $l): ?>
                <tr>
                    <td><?= e((string) $l['created_at']) ?></td>
                    <td><?= e((string) ($l['admin_email'] ?? '—')) ?></td>
                    <td><?= e(str_replace(['.', '_'], [' · ', ' '], (string) $l['action'])) ?></td>
                    <td dir="auto"><?= e((string) ($l['company_name_en'] ?: ($l['signup_company_name'] ?? ''))) ?></td>
                    <td dir="auto"><?= e((string) $l['details']) ?></td>
                    <td><?= e((string) $l['ip_address']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pages > 1): ?>
        <nav class="pagination" aria-label="Pagination">
            <?php if ($page > 1): ?><a class="btn btn-secondary btn-sm" href="<?= e(url(admin_path('/activity')) . '?page=' . ($page - 1)) ?>">← Previous</a><?php endif; ?>
            <span>Page <?= (int) $page ?> of <?= (int) $pages ?></span>
            <?php if ($page < $pages): ?><a class="btn btn-secondary btn-sm" href="<?= e(url(admin_path('/activity')) . '?page=' . ($page + 1)) ?>">Next →</a><?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
