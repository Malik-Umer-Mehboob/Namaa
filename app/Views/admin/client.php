<?php
/** @var array $org */
/** @var array $details */
/** @var array|null $device */
/** @var array $waiting */

use App\Models\AdminClients;
use App\Models\ZatcaDevice;

$state = AdminClients::state($org);
$c = $details['counts'];
$id = (int) $org['id'];
$docWord = ['invoice' => 'Invoice', 'credit_note' => 'Credit note', 'debit_note' => 'Debit note'];
$tab = $tab ?? 'overview';
$tabs = ['overview' => 'Overview', 'customers' => 'Customers (' . $c['customers'] . ')', 'salesmen' => 'Salesmen (' . $c['salesmen'] . ')',
    'quotations' => 'Quotations (' . $c['quotations'] . ')', 'invoices' => 'Invoices & notes', 'users' => 'Users (' . count($details['users']) . ')', 'account' => 'Account'];
$tabUrl = static fn (string $t, array $extra = []) => url(admin_path('/clients/view')) . '?' . http_build_query(['id' => $id, 'tab' => $t] + $extra);
$docUrl = static fn (int $docId) => url(admin_path('/clients/document')) . '?' . http_build_query(['org' => $id, 'id' => $docId]);
?>
<div class="page-head page-head-row">
    <div>
        <h1 dir="auto"><?= e(AdminClients::name($org)) ?> <span class="ad-badge ad-<?= e($state) ?>"><?= e(ucfirst($state)) ?></span></h1>
        <?php if (\App\Services\Tenancy::enabled()): ?><p class="muted" dir="ltr">🌐 Address: <b><?= e(\App\Services\Tenancy::slugFor($org)) ?>.<?= e(\App\Services\Tenancy::mainHost()) ?></b></p><?php endif; ?>
        <p>Client #<?= $id ?> · created <?= e((string) $org['created_at']) ?><?= !empty($org['company_name_ar']) ? ' · ' . e((string) $org['company_name_ar']) : '' ?></p>
    </div>
    <div class="ad-head-actions">
        <form method="post" action="<?= e(url(admin_path('/clients/impersonate'))) ?>">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
            <button class="btn btn-primary btn-sm" type="submit" title="Open this client's workspace as its owner">Login as client</button>
        </form>
        <a class="btn btn-secondary btn-sm" href="<?= e(url(admin_path('/clients/zatca?org=') . $id)) ?>">ZATCA settings</a>
        <form method="post" action="<?= e(url(admin_path('/clients/toggle'))) ?>"
              onsubmit="return confirm('<?= (int) $org['is_active'] === 1 ? 'Block this client? Its users cannot sign in; all data is kept.' : 'Activate this client again?' ?>');">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
            <button class="btn <?= (int) $org['is_active'] === 1 ? 'btn-danger' : 'btn-secondary' ?> btn-sm" type="submit"><?= (int) $org['is_active'] === 1 ? 'Block' : 'Activate' ?></button>
        </form>
    </div>
</div>


<?php if (in_array($state, ['pending', 'rejected'], true)): ?>
    <div class="ad-approval <?= $state === 'pending' ? 'is-pending' : 'is-rejected' ?>">
        <span><?= $state === 'pending' ? 'This company signed up and is waiting for your approval. It cannot sign in until you approve it.' : 'This company was rejected. It cannot sign in.' ?></span>
        <form method="post" action="<?= e(url(admin_path('/clients/approval'))) ?>">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
            <button class="btn btn-primary btn-sm" type="submit" name="decision" value="approve">✓ Approve</button>
            <?php if ($state === 'pending'): ?><button class="btn btn-danger btn-sm" type="submit" name="decision" value="reject" onclick="return confirm('Reject this company?');">Reject</button><?php endif; ?>
        </form>
    </div>
<?php endif; ?>
<nav class="ad-tabs" aria-label="Client sections">
    <?php foreach ($tabs as $key => $label): ?>
        <a href="<?= e($tabUrl($key)) ?>" class="<?= $tab === $key ? 'is-active' : '' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
    <a href="<?= e(url(admin_path('/clients/zatca?org=') . $id)) ?>">ZATCA</a>
</nav>

<?php if ($tab === 'overview'): ?>
<div class="ad-stats">
    <div class="ad-stat"><small>Customers</small><strong><?= $c['customers'] ?></strong></div>
    <div class="ad-stat"><small>Salesmen</small><strong><?= $c['salesmen'] ?></strong></div>
    <div class="ad-stat"><small>Quotations</small><strong><?= $c['quotations'] ?></strong></div>
    <div class="ad-stat"><small>Issued invoices</small><strong><?= $c['invoices_issued'] ?></strong><span><?= $c['drafts'] ?> drafts · <?= $c['notes'] ?> notes</span></div>
    <div class="ad-stat"><small>Sales (issued invoices)</small><strong>SAR <?= e(fmt_money($c['sales_total'])) ?></strong></div>
</div>

<div class="ad-grid">
    <section class="card">
        <h2>Company</h2>
        <dl class="ad-dl">
            <div><dt>Name (EN)</dt><dd dir="auto"><?= e((string) ($org['company_name_en'] ?: $org['signup_company_name'])) ?></dd></div>
            <div><dt>Name (AR)</dt><dd dir="rtl"><?= e((string) ($org['company_name_ar'] ?: '—')) ?></dd></div>
            <div><dt>VAT</dt><dd><?= e((string) ($org['vat_number'] ?: '—')) ?></dd></div>
            <div><dt>CR</dt><dd><?= e((string) ($org['crn'] ?: '—')) ?></dd></div>
            <div><dt>Address</dt><dd dir="auto"><?= e(trim(implode(', ', array_filter([(string) ($org['building_number'] ?? ''), (string) ($org['street_address'] ?? ''), (string) ($org['district'] ?? ''), (string) ($org['city'] ?? ''), (string) ($org['postal_code'] ?? '')])))) ?: '—' ?></dd></div>
            <div><dt>Profile</dt><dd><?= \App\Services\OrganizationService::isComplete($org) ? 'Complete' : 'Not complete yet' ?></dd></div>
        </dl>
    </section>

    <section class="card">
        <div class="zt-card-head">
            <h2>ZATCA</h2>
            <a class="btn btn-secondary btn-sm" href="<?= e(url(admin_path('/clients/zatca?org=') . $id)) ?>">Open ZATCA settings</a>
        </div>
        <?php if (!$device): ?>
            <p class="section-copy">Not set up yet.</p>
        <?php else: ?>
            <dl class="ad-dl">
                <div><dt>Environment</dt><dd><?= e(ZatcaDevice::ENVIRONMENTS[$device['environment']] ?? $device['environment']) ?></dd></div>
                <div><dt>Status</dt><dd><?= e(ZatcaDevice::STATUSES[$device['status']] ?? $device['status']) ?></dd></div>
                <div><dt>Device</dt><dd><?= e((string) $device['common_name']) ?></dd></div>
                <div><dt>Documents sent</dt><dd><?= (int) $device['icv_counter'] ?></dd></div>
                <div><dt>Waiting</dt><dd><?= (int) $waiting['count'] ?><?= $waiting['count'] ? ' (oldest ' . e((string) $waiting['oldest_hours']) . ' h)' : '' ?></dd></div>
                <div><dt>Certificate until</dt><dd><?= e((string) ($device['certificate_expires_at'] ?: '—')) ?></dd></div>
            </dl>
        <?php endif; ?>
        <?php if ($waiting['count'] > 0): ?>
            <form method="post" action="<?= e(url(admin_path('/clients/zatca-send'))) ?>" style="margin-top:10px" data-busy>
                <?= csrf_field() ?><input type="hidden" name="org" value="<?= $id ?>">
                <button class="btn btn-primary btn-sm" type="submit">Send <?= (int) $waiting['count'] ?> waiting document<?= $waiting['count'] === 1 ? '' : 's' ?> to ZATCA now</button>
            </form>
        <?php endif; ?>
    </section>
</div>
<section class="card">
    <h2>Latest documents</h2>
    <?php if (!$details['recent']): ?>
        <p class="section-copy">No invoices yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Number</th><th>Type</th><th>Date</th><th>Customer</th><th class="num">Total</th><th>Status</th><th>ZATCA</th></tr></thead>
                <tbody>
                <?php foreach ($details['recent'] as $r): ?>
                    <tr>
                        <td><a href="<?= e($docUrl((int) $r['id'])) ?>" target="_blank" rel="noopener"><?= e((string) ($r['invoice_number'] ?: 'Draft #' . (int) $r['id'])) ?></a></td>
                        <td><?= e($docWord[$r['document_type']] ?? $r['document_type']) ?> · <?= e(ucfirst((string) $r['invoice_type'])) ?></td>
                        <td><?= e((string) $r['invoice_date']) ?></td>
                        <td dir="auto"><?= e((string) $r['customer_name']) ?></td>
                        <td class="num">SAR <?= e(fmt_money($r['total'])) ?></td>
                        <td><?= e(ucfirst((string) $r['status'])) ?></td>
                        <td><?= e((string) ($r['zatca_status'] ?? '—')) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="hint">Click a number to open the document. To change or correct something, use “Login as client”.</p>
    <?php endif; ?>
</section>
<?php endif; ?>

<?php if ($tab === 'users'): ?>
<section class="card">
    <h2>Users</h2>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Name</th><th>Username</th><th>E-mail</th><th>Mobile</th><th>Role</th><th>Last sign-in</th><th>New password</th></tr></thead>
            <tbody>
            <?php foreach ($details['users'] as $u): ?>
                <tr>
                    <td dir="auto"><?= e((string) $u['contact_person_name']) ?></td>
                    <td><?= e((string) $u['username']) ?></td>
                    <td><?= e((string) $u['email']) ?></td>
                    <td><?= e((string) ($u['mobile_number'] ?? '')) ?></td>
                    <td><?= e(ucfirst((string) $u['role'])) ?></td>
                    <td><?= e((string) ($u['last_login_at'] ?: '—')) ?></td>
                    <td>
                        <form method="post" action="<?= e(url(admin_path('/clients/user-password'))) ?>" class="ad-inline"
                              onsubmit="return confirm('Set this new password for <?= e((string) $u['email']) ?>?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= $id ?>">
                            <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                            <input type="text" name="password" placeholder="New password" autocomplete="off" minlength="8" required aria-label="New password">
                            <button class="btn btn-secondary btn-sm" type="submit">Set</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php endif; ?>

<?php if ($tab === 'account'): ?>
<?php
// Package of this client and extra features switched on for him (paid separately).
$plansAll = \App\Models\Billing::plans(false);
$extra = (array) json_decode((string) ($org['extra_features'] ?? '[]'), true);
$pkg = \App\Services\Features::forOrganization($org);
$usage = \App\Services\Features::invoiceUsage($org);
?>
<?php
// Owner (sign-in) of this client: the super admin can change name, username, e-mail, mobile and password.
$ownSt = \App\Core\Database::pdo()->prepare('SELECT u.* FROM users u JOIN organization_users ou ON ou.user_id = u.id WHERE ou.organization_id = ? ORDER BY ou.id LIMIT 1');
$ownSt->execute([(int) $org['id']]);
$owner = $ownSt->fetch() ?: null;
$coName = (string) ($org['company_name_en'] ?: $org['company_name_ar']);
?>
<?php if ($owner): ?>
<section class="card ad-owner">
    <h2>Sign-in details</h2>
    <p class="muted">The client cannot change the e-mail or username from his own profile; change them here. He signs in with the e-mail <b>or</b> the username.</p>
    <form method="post" action="<?= e(url(admin_path('/clients/owner'))) ?>" class="ad-owner-form" data-busy autocomplete="off">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="user_id" value="<?= (int) $owner['id'] ?>">
        <label>Contact person name<input name="contact_person_name" value="<?= e((string) $owner['contact_person_name']) ?>" required maxlength="150"></label>
        <label>Username<input name="username" value="<?= e((string) $owner['username']) ?>" required maxlength="40" dir="ltr"></label>
        <label>E-mail<input type="email" name="email" value="<?= e((string) $owner['email']) ?>" required dir="ltr"></label>
        <label>Mobile<input name="mobile_number" value="<?= e((string) $owner['mobile_number']) ?>" dir="ltr" placeholder="+9665XXXXXXXX"></label>
        <label class="ad-wide">New password <small>(leave empty to keep the current one)</small><input type="password" name="new_password" minlength="8" autocomplete="new-password" placeholder="At least 8 characters"></label>
        <div class="ad-plan-foot"><button class="btn btn-primary btn-sm" type="submit">Save sign-in details</button></div>
    </form>
</section>
<?php endif; ?>

<section class="card ad-danger">
    <h2>Data &amp; delete</h2>
    <div class="ad-danger-row">
        <div><strong>Backup</strong><p class="muted">Download every record of this company (customers, documents, contracts…) as a file. Do this before clearing or deleting.</p></div>
        <a class="btn btn-secondary btn-sm" href="<?= e(url(admin_path('/clients/backup?id=' . $id))) ?>">Download backup</a>
    </div>
    <div class="ad-danger-row">
        <div><strong>Clear all data (fresh start)</strong><p class="muted">Removes customers, salesmen, products, quotations, purchase orders, proforma and tax invoices, delivery notes, contracts, memo books, cash vouchers, purchases and letters. <b>Kept:</b> company settings (name, CR, VAT, address, logo, stamps), users, subscription and the ZATCA connection; invoice numbers and the ZATCA chain continue.</p></div>
        <form method="post" action="<?= e(url(admin_path('/clients/clear-data'))) ?>" class="ad-confirm-form" data-confirm="Remove ALL data of <?= e($coName) ?>? This cannot be undone." data-confirm-ok="Clear all data" data-confirm-danger="1">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
            <input name="confirm_name" placeholder="Type the company name to confirm" required>
            <button class="btn btn-danger btn-sm" type="submit">Clear all data</button>
        </form>
    </div>
    <div class="ad-danger-row is-red">
        <div><strong>Delete this client permanently</strong><p class="muted">Removes the company completely: all data, settings, ZATCA connection, users and files. It cannot be undone.</p></div>
        <form method="post" action="<?= e(url(admin_path('/clients/delete'))) ?>" class="ad-confirm-form" data-confirm="Delete <?= e($coName) ?> and everything in it permanently?" data-confirm-ok="Delete permanently" data-confirm-danger="1">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
            <input name="confirm_name" placeholder="Type the company name to confirm" required>
            <button class="btn btn-danger btn-sm" type="submit">Delete client</button>
        </form>
    </div>
    <p class="muted ad-name-hint">Company name: <b dir="auto"><?= e($coName) ?></b></p>
</section>

<section class="card ad-pkg">
    <h2>Package &amp; features</h2>
    <form method="post" action="<?= e(url(admin_path('/clients/features'))) ?>" data-busy>
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
        <div class="ad-pkg-top">
            <label>Package
                <select name="plan_id">
                    <option value="">No package (everything)</option>
                    <?php foreach ($plansAll as $pl): ?><option value="<?= (int) $pl['id'] ?>" <?= (int) ($org['plan_id'] ?? 0) === (int) $pl['id'] ? 'selected' : '' ?>><?= e((string) $pl['name_en']) ?></option><?php endforeach; ?>
                </select>
            </label>
            <span class="ad-pkg-usage">Invoices this month: <b><?= (int) $usage['used'] ?><?= $usage['limit'] !== null ? ' / ' . (int) $usage['limit'] : ' (unlimited)' ?></b></span>
        </div>
        <p class="muted">Features from the package are marked <span class="ad-badge ad-active">In package</span>. Switch on <b>extra features</b> for this client only (charged separately).</p>
        <div class="ad-feat-grid">
            <?php foreach (\App\Services\Features::ALL as $fk => [$fl]): ?>
                <?php $inPkg = in_array($fk, $pkg['features'], true) && !in_array($fk, $extra, true); ?>
                <label class="ad-toggle"><input type="checkbox" name="extra[]" value="<?= e($fk) ?>" <?= in_array($fk, $extra, true) ? 'checked' : '' ?>><span class="ad-sw"></span><?= e($fl) ?><?php if ($inPkg): ?> <span class="ad-badge ad-active">In package</span><?php endif; ?></label>
            <?php endforeach; ?>
            <label class="ad-toggle"><input type="checkbox" name="extra[]" value="unlimited_invoices" <?= in_array('unlimited_invoices', $extra, true) ? 'checked' : '' ?>><span class="ad-sw"></span>Unlimited invoices (no monthly limit)</label>
        </div>
        <div class="ad-plan-foot"><button class="btn btn-primary btn-sm" type="submit">Save package &amp; features</button></div>
    </form>
</section>
<div class="ad-grid ad-grid-2">
    <section class="card">
        <h2>Account</h2>
        <form method="post" action="<?= e(url(admin_path('/clients/account'))) ?>" data-busy>
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
            <div class="field">
                <label>Status</label>
                <div class="zt-types">
                    <label class="choice"><input type="radio" name="is_active" value="1" <?= (int) $org['is_active'] === 1 ? 'checked' : '' ?>> Active</label>
                    <label class="choice"><input type="radio" name="is_active" value="0" <?= (int) $org['is_active'] !== 1 ? 'checked' : '' ?>> Blocked</label>
                </div>
            </div>
            <div class="field">
                <label for="subscription_ends_at">Subscription ends</label>
                <input id="subscription_ends_at" name="subscription_ends_at" type="date" value="<?= e((string) ($org['subscription_ends_at'] ?? '')) ?>">
                <p class="hint">Empty = no end date. After this date the client cannot sign in.</p>
            </div>
            <div class="field">
                <label for="admin_notes">Private notes</label>
                <textarea id="admin_notes" name="admin_notes" rows="3" maxlength="2000" placeholder="Only super admins see this"><?= e((string) ($org['admin_notes'] ?? '')) ?></textarea>
            </div>
            <button class="btn btn-primary btn-sm" type="submit">Save account</button>
        </form>
    </section>

</div>
<?php endif; ?>

<?php if (in_array($tab, ['customers', 'salesmen', 'quotations', 'invoices'], true)): ?>
<section class="card">
    <form class="toolbar" method="get" action="<?= e(url(admin_path('/clients/view'))) ?>">
        <input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="tab" value="<?= e($tab) ?>">
        <input type="search" name="q" value="<?= e((string) $search) ?>" placeholder="Search" aria-label="Search">
        <button class="btn btn-secondary btn-sm" type="submit">Search</button>
        <span class="muted"><?= (int) $list['total'] ?> found</span>
    </form>
    <?php if (!$list['rows']): ?>
        <div class="empty-state"><strong>Nothing here.</strong></div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="data-table">
            <?php if ($tab === 'customers'): ?>
                <thead><tr><th>Name</th><th>Type</th><th>VAT</th><th>City</th><th>Added</th></tr></thead>
                <tbody><?php foreach ($list['rows'] as $r): ?>
                    <tr><td dir="auto"><?= e((string) $r['contact_name']) ?></td><td><?= e(ucfirst((string) $r['contact_type'])) ?></td>
                        <td><?= $r['vat_treatment'] === 'vat_registered' ? 'Registered' : '—' ?></td><td dir="auto"><?= e((string) ($r['city'] ?? '')) ?></td><td><?= e(substr((string) $r['created_at'], 0, 10)) ?></td></tr>
                <?php endforeach; ?></tbody>
            <?php elseif ($tab === 'salesmen'): ?>
                <thead><tr><th>Code</th><th>Name</th><th class="num">Issued invoices</th><th class="num">Sales (SAR)</th><th>Added</th></tr></thead>
                <tbody><?php foreach ($list['rows'] as $r): ?>
                    <tr><td>#<?= e((string) $r['code']) ?></td><td dir="auto"><?= e((string) $r['name']) ?></td><td class="num"><?= (int) $r['invoices'] ?></td>
                        <td class="num"><?= e(fmt_money($r['sales'])) ?></td><td><?= e(substr((string) $r['created_at'], 0, 10)) ?></td></tr>
                <?php endforeach; ?></tbody>
            <?php elseif ($tab === 'quotations'): ?>
                <thead><tr><th>Number</th><th>Mode</th><th>Date</th><th>Customer</th><th class="num">Total</th><th>Status</th></tr></thead>
                <tbody><?php foreach ($list['rows'] as $r): ?>
                    <tr><td><?= e((string) $r['quote_number']) ?></td><td>Mode <?= (int) $r['quote_mode'] ?></td><td><?= e((string) $r['quote_date']) ?></td>
                        <td dir="auto"><?= e((string) ($r['customer_name'] ?? '')) ?></td><td class="num">SAR <?= e(fmt_money($r['total'])) ?></td>
                        <td><?= !empty($r['invoice_id']) ? 'Converted to invoice' : e(ucfirst((string) $r['status'])) ?></td></tr>
                <?php endforeach; ?></tbody>
            <?php else: ?>
                <thead><tr><th>Number</th><th>Document</th><th>Date</th><th>Customer</th><th class="num">VAT</th><th class="num">Total</th><th>Status</th><th>ZATCA</th></tr></thead>
                <tbody><?php foreach ($list['rows'] as $r): ?>
                    <tr><td><a href="<?= e($docUrl((int) $r['id'])) ?>" target="_blank" rel="noopener"><?= e((string) ($r['invoice_number'] ?: 'Draft #' . (int) $r['id'])) ?></a></td>
                        <td><?= e($docWord[$r['document_type']] ?? $r['document_type']) ?> · <?= e(ucfirst((string) $r['invoice_type'])) ?></td>
                        <td><?= e((string) $r['invoice_date']) ?></td><td dir="auto"><?= e((string) $r['customer_name']) ?></td>
                        <td class="num"><?= e(fmt_money($r['vat_total'])) ?></td><td class="num">SAR <?= e(fmt_money($r['total'])) ?></td>
                        <td><?= e(ucfirst((string) $r['status'])) ?></td>
                        <td><?php if ($r['zatca_status']): ?><span class="ad-badge <?= in_array($r['zatca_status'], ['CLEARED', 'REPORTED'], true) ? 'ad-active' : (in_array($r['zatca_status'], ['REJECTED', 'FAILED'], true) ? 'ad-blocked' : 'ad-pending') ?>"><?= e((string) $r['zatca_status']) ?></span><?php else: ?>—<?php endif; ?></td></tr>
                <?php endforeach; ?></tbody>
            <?php endif; ?>
        </table>
    </div>
    <?php $pages = max(1, (int) ceil($list['total'] / 25)); ?>
    <?php if ($pages > 1): ?>
        <nav class="pagination" aria-label="Pagination">
            <?php if ($page > 1): ?><a class="btn btn-secondary btn-sm" href="<?= e($tabUrl($tab, ['q' => $search, 'page' => $page - 1])) ?>">← Previous</a><?php endif; ?>
            <span>Page <?= (int) $page ?> of <?= $pages ?></span>
            <?php if ($page < $pages): ?><a class="btn btn-secondary btn-sm" href="<?= e($tabUrl($tab, ['q' => $search, 'page' => $page + 1])) ?>">Next →</a><?php endif; ?>
        </nav>
    <?php endif; ?>
    <?php endif; ?>
</section>
<?php endif; ?>
