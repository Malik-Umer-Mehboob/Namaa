<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AdminAuth;
use App\Core\Database;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Models\AdminClients;
use App\Models\AppSetting;
use App\Models\Organization;
use App\Models\SuperAdmin;
use App\Models\User;
use App\Models\ZatcaDevice;
use App\Models\Invoice;
use App\Models\ZatcaDocument;
use App\Services\OrganizationService;
use App\Services\ZatcaSubmission;
use App\Services\ZatcaQr;
use App\Services\AuthService;
use App\Services\PhoneNormalizer;
use App\Services\ZatcaHealth;

/** Super admin panel: all client companies, their accounts, users and ZATCA. */
final class AdminController
{
    /* ---------------- Sign in / out / password ---------------- */

    public function loginForm(Request $request): void
    {
        AdminAuth::gate();
        if (AdminAuth::admin()) {
            redirect(admin_path());
        }
        View::render('admin/login', ['title' => 'Super admin sign in'], 'layouts/auth');
    }

    public function login(Request $request): void
    {
        AdminAuth::gate();
        $email = mb_strtolower(trim($request->string('email')));
        $password = (string) $request->input('password', '');
        $key = 'admin:' . $email;

        if (RateLimiter::tooManyAttempts($request->ip, $key)) {
            Session::flashErrors(['email' => 'Too many attempts. Wait 15 minutes and try again.'], ['email' => $email]);
            redirect(admin_path('/login'));
        }
        $admin = $email !== '' ? SuperAdmin::findByEmail($email) : null;
        $ok = $admin && password_verify($password, $admin['password_hash']);
        RateLimiter::hit($request->ip, $key, $ok);
        if (!$ok) {
            SuperAdmin::log(null, null, 'admin.login_failed', $email, $request->ip);
            Session::flashErrors(['email' => 'Invalid credentials.'], ['email' => $email]);
            redirect(admin_path('/login'));
        }
        RateLimiter::clear($request->ip, $key);
        AdminAuth::login($admin);
        SuperAdmin::log((int) $admin['id'], null, 'admin.login', '', $request->ip);
        redirect((int) $admin['must_change_password'] === 1 ? admin_path('/password') : admin_path());
    }

    public function logout(Request $request): void
    {
        AdminAuth::gate();
        $id = AdminAuth::id();
        SuperAdmin::log($id, null, 'admin.logout', '', $request->ip);
        AdminAuth::logout();
        Session::toast('success', 'Signed out.');
        redirect(admin_path('/login'));
    }

    public function passwordForm(Request $request): void
    {
        $admin = AdminAuth::require(true);
        View::render('admin/password', ['title' => 'Change password', 'admin' => $admin, 'forced' => (int) $admin['must_change_password'] === 1], 'layouts/admin');
    }

    public function passwordSave(Request $request): void
    {
        $admin = AdminAuth::require(true);
        $current = (string) $request->input('current_password', '');
        $new = (string) $request->input('password', '');
        $confirm = (string) $request->input('password_confirmation', '');
        $errors = [];
        if (!password_verify($current, $admin['password_hash'])) {
            $errors['current_password'] = 'Current password is not correct.';
        }
        if (strlen($new) < 10 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new)) {
            $errors['password'] = 'Use at least 10 characters with letters and numbers.';
        } elseif (password_verify($new, $admin['password_hash'])) {
            $errors['password'] = 'Choose a password different from the current one.';
        }
        if ($new !== $confirm) {
            $errors['password_confirmation'] = 'Passwords do not match.';
        }
        if ($errors) {
            Session::flashErrors($errors);
            redirect(admin_path('/password'));
        }
        SuperAdmin::updatePassword((int) $admin['id'], password_hash($new, PASSWORD_DEFAULT));
        SuperAdmin::log((int) $admin['id'], null, 'admin.password_changed', '', $request->ip);
        Session::regenerate();
        Session::toast('success', 'Password changed.');
        redirect(admin_path());
    }

    /* ---------------- Clients ---------------- */

    public function dashboard(Request $request): void
    {
        $admin = AdminAuth::require();
        $search = mb_substr($request->string('q'), 0, 100);
        $page = max(1, (int) $request->string('page', '1'));
        $filter = $request->string('filter') === 'pending' ? 'pending' : '';
        $result = AdminClients::paginate($search, $page, $filter);

        View::render('admin/dashboard', [
            'title' => 'Dashboard',
            'admin' => $admin,
            'totals' => AdminClients::totals(),
            'clients' => $result['rows'],
            'total' => $result['total'],
            'page' => $page,
            'pages' => max(1, (int) ceil($result['total'] / AdminClients::PER_PAGE)),
            'search' => $search,
            'filter' => $filter,
            'approvalOn' => AppSetting::signupRequiresApproval(),
            'log' => SuperAdmin::recentLog(12),
            'retryLastRun' => ZatcaHealth::lastRetryRun(),
            'revenue' => \App\Models\Billing::revenue(),
            'subCounts' => array_count_values(array_column(\App\Models\Billing::subscriptions(), 'status')),
        ], 'layouts/admin');
    }

    public function createForm(Request $request): void
    {
        $admin = AdminAuth::require();
        View::render('admin/create', ['title' => 'New client', 'admin' => $admin], 'layouts/admin');
    }

    /** New client company with its first user (the public sign-up page is closed). */
    public function create(Request $request): void
    {
        $admin = AdminAuth::require();
        $input = [
            'company_name' => $request->string('company_name'),
            'contact_person_name' => $request->string('contact_person_name'),
            'email' => $request->string('email'),
            'mobile_country' => '+966',
            'mobile_number' => $request->string('mobile_number'),
            'password' => (string) $request->input('password', ''),
            'password_confirmation' => (string) $request->input('password_confirmation', ''),
            'terms' => '1',
            'subscription_ends_at' => $request->string('subscription_ends_at'),
        ];
        $v = AuthService::validateRegistration($input);
        $endsAt = self::validDate($input['subscription_ends_at']);
        if ($input['subscription_ends_at'] !== '' && $endsAt === null) {
            $v->fail('subscription_ends_at', 'Pick a valid date or leave it empty.');
        }
        if ($v->fails()) {
            Session::flashErrors($v->errors(), array_diff_key($input, ['password' => 1, 'password_confirmation' => 1]));
            redirect(admin_path('/clients/create'));
        }

        $email = strtolower(trim($input['email']));
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $userId = User::create([
                'contact_person_name' => trim($input['contact_person_name']),
                'username' => User::uniqueUsername(explode('@', $email)[0] ?: 'user'),
                'email' => $email,
                'mobile_number' => PhoneNormalizer::normalize($input['mobile_number']),
                'password_hash' => password_hash($input['password'], PASSWORD_DEFAULT),
            ]);
            $orgId = Organization::create([
                'owner_user_id' => $userId,
                'signup_company_name' => trim($input['company_name']),
                'country_code' => 'SA',
            ]);
            Organization::attachUser($orgId, $userId, 'owner');
            AdminClients::updateAccount($orgId, true, $endsAt, '');
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Session::flashErrors(['_form' => 'The client could not be created: ' . $e->getMessage()], array_diff_key($input, ['password' => 1, 'password_confirmation' => 1]));
            redirect(admin_path('/clients/create'));
        }
        SuperAdmin::log((int) $admin['id'], $orgId, 'client.created', $input['company_name'] . ' / ' . $email, $request->ip);
        Session::toast('success', 'Client created. Give the client the e-mail and password to sign in at /login.');
        redirect(admin_path('/clients/view?id=') . $orgId);
    }

    public function view(Request $request): void
    {
        $admin = AdminAuth::require();
        $org = $this->client((int) $request->string('id'));
        $tab = $request->string('tab', 'overview');
        $tab = in_array($tab, ['overview', 'customers', 'salesmen', 'quotations', 'invoices', 'users', 'account'], true) ? $tab : 'overview';
        $search = mb_substr($request->string('q'), 0, 100);
        $page = max(1, (int) $request->string('page', '1'));
        $list = in_array($tab, ['customers', 'salesmen', 'quotations', 'invoices'], true)
            ? AdminClients::tab((int) $org['id'], $tab, $search, $page) : ['rows' => [], 'total' => 0];
        View::render('admin/client', [
            'title' => AdminClients::name($org),
            'admin' => $admin,
            'org' => $org,
            'tab' => $tab,
            'search' => $search,
            'page' => $page,
            'list' => $list,
            'details' => AdminClients::details((int) $org['id']),
            'device' => ZatcaDevice::active((int) $org['id']),
            'waiting' => ZatcaHealth::waiting((int) $org['id']),
        ], 'layouts/admin');
    }

    /** A client's invoice / credit note / debit note, read-only print view. */
    public function document(Request $request): void
    {
        AdminAuth::require();
        $org = $this->client((int) $request->string('org'));
        $invoice = Invoice::find((int) $org['id'], (int) $request->string('id'));
        if (!$invoice) {
            Session::toast('error', 'Document not found.');
            redirect(admin_path('/clients/view?tab=invoices&id=') . (int) $org['id']);
        }
        $zatcaDoc = ZatcaDocument::forInvoice((int) $org['id'], (int) $invoice['id']);
        $qr = null;
        if (Invoice::isIssued($invoice)) {
            $qr = ZatcaDocument::qrFromXml($zatcaDoc['cleared_xml'] ?? null) ?: ($zatcaDoc['qr'] ?? null) ?: ZatcaQr::forInvoice($org, $invoice);
        }
        View::render('invoices/print', [
            'title' => Invoice::label($invoice),
            'organization' => $org,
            'invoice' => $invoice,
            'qr' => $qr,
            'zatcaDoc' => $zatcaDoc,
            'preview' => true,
            'countryAr' => \App\Services\QuotationService::COUNTRY_AR,
            'countries' => \App\Services\CustomerService::COUNTRIES,
        ], null);
    }

    /** Every client's invoices and notes in one list. */
    public function documents(Request $request): void
    {
        $admin = AdminAuth::require();
        $search = mb_substr($request->string('q'), 0, 100);
        $orgId = (int) $request->string('org');
        $zatca = $request->string('zatca');
        $page = max(1, (int) $request->string('page', '1'));
        $result = AdminClients::documents($search, $orgId, $zatca, $page);
        View::render('admin/documents', [
            'title' => 'All documents',
            'admin' => $admin,
            'rows' => $result['rows'],
            'total' => $result['total'],
            'page' => $page,
            'pages' => max(1, (int) ceil($result['total'] / 25)),
            'search' => $search,
            'orgId' => $orgId,
            'zatca' => $zatca,
            'orgs' => AdminClients::options(),
        ], 'layouts/admin');
    }

    /** ZATCA status of every client. */
    public function zatca(Request $request): void
    {
        $admin = AdminAuth::require();
        View::render('admin/zatca', [
            'title' => 'ZATCA',
            'admin' => $admin,
            'rows' => AdminClients::zatcaOverview(),
            'retryLastRun' => ZatcaHealth::lastRetryRun(),
        ], 'layouts/admin');
    }

    /** Sends every waiting document of one client to ZATCA now. */
    public function zatcaSend(Request $request): void
    {
        $admin = AdminAuth::require();
        $org = $this->client((int) $request->string('org'));
        $sent = 0;
        $ok = 0;
        foreach (ZatcaDocument::waiting(200) as $doc) {
            if ((int) $doc['organization_id'] !== (int) $org['id']) {
                continue;
            }
            $r = $doc['status'] === 'FAILED' ? ZatcaSubmission::retry($org, (int) $doc['invoice_id']) : ZatcaSubmission::submit($org, $doc);
            $sent++;
            $ok += $r['sent'] ? 1 : 0;
        }
        SuperAdmin::log((int) $admin['id'], (int) $org['id'], 'zatca.send_waiting', $ok . ' of ' . $sent . ' accepted', $request->ip);
        Session::toast($sent === $ok ? 'success' : 'error', $sent === 0 ? 'Nothing was waiting.' : $ok . ' of ' . $sent . ' waiting documents were accepted by ZATCA.');
        redirect($request->string('back') === 'zatca' ? admin_path('/zatca') : admin_path('/clients/view?id=') . (int) $org['id']);
    }

    /** Full super admin audit trail. */
    /** Every client's subscription: plan, start, months paying, renewal date, card, auto renewal and status. */
    public function subscriptions(Request $request): void
    {
        $admin = AdminAuth::require();
        $filter = $request->string('status');
        $all = \App\Models\Billing::subscriptions();
        $counts = array_count_values(array_column($all, 'status'));
        View::render('admin/subscriptions', [
            'title' => 'Subscriptions',
            'admin' => $admin,
            'rows' => $filter !== '' ? array_values(array_filter($all, static fn ($r) => $r['status'] === $filter)) : $all,
            'counts' => $counts,
            'total' => count($all),
            'filter' => $filter,
            'graceDays' => \App\Models\Billing::graceDays(),
            'breadcrumbs' => [['label' => 'Subscriptions']],
        ], 'layouts/admin');
    }

    /** Plans shown on the website and the payments received through Moyasar. */
    public function plans(Request $request): void
    {
        $admin = AdminAuth::require();
        View::render('admin/plans', [
            'title' => 'Plans & payments',
            'admin' => $admin,
            'plans' => \App\Models\Billing::plans(false),
            'payments' => \App\Models\Billing::history(null, 200),
            'breadcrumbs' => [['label' => 'Plans & payments']],
        ], 'layouts/admin');
    }

    public function planSave(Request $request): void
    {
        $admin = AdminAuth::require();
        $id = (int) $request->string('id');
        $money = static fn (string $v): ?float => preg_match('/^\d{1,7}(\.\d{1,2})?$/', str_replace(',', '', trim($v))) ? (float) str_replace(',', '', trim($v)) : null;
        $monthly = $money($request->string('price_monthly'));
        $yearly = $money($request->string('price_yearly'));
        $nameEn = mb_substr(trim($request->string('name_en')), 0, 60);
        $nameAr = mb_substr(trim($request->string('name_ar')), 0, 60);
        if ($monthly === null || $yearly === null || $nameEn === '' || $nameAr === '') {
            Session::toast('error', 'Enter both names and valid prices.');
            redirect(admin_path('/plans'));
        }
        \App\Core\Database::pdo()->prepare(
            'UPDATE subscription_plans SET name_en = ?, name_ar = ?, price_monthly = ?, price_yearly = ?, features_en = ?, features_ar = ?,
                is_featured = ?, is_active = ?, sort_order = ?, updated_at = NOW() WHERE id = ?'
        )->execute([$nameEn, $nameAr, $monthly, $yearly, mb_substr((string) $request->input('features_en', ''), 0, 2000), mb_substr((string) $request->input('features_ar', ''), 0, 2000),
            $request->string('is_featured') === '1' ? 1 : 0, $request->string('is_active') === '1' ? 1 : 0, (int) $request->string('sort_order'), $id]);
        // Feature toggles and the monthly invoice limit (empty = unlimited).
        $keys = array_values(array_intersect(array_keys(\App\Services\Features::ALL), (array) ($_POST['features'] ?? [])));
        $limitRaw = trim($request->string('invoice_limit'));
        $limit = $limitRaw !== '' && ctype_digit($limitRaw) ? (int) $limitRaw : null;
        \App\Core\Database::pdo()->prepare('UPDATE subscription_plans SET feature_keys = ?, invoice_limit = ? WHERE id = ?')
            ->execute([json_encode($keys), $limit, $id]);
        SuperAdmin::log((int) $admin['id'], null, 'plan.updated', $nameEn . ' ' . $monthly . '/' . $yearly, $request->ip);
        Session::toast('success', 'Plan saved. The website shows the new prices.');
        redirect(admin_path('/plans'));
    }

    /** Texts and contact details of the public website. */
    public function website(Request $request): void
    {
        $admin = AdminAuth::require();
        View::render('admin/website', [
            'title' => 'Website',
            'admin' => $admin,
            'values' => \App\Models\SiteSettings::all(),
            'apiUrl' => url('/api/site'),
            'breadcrumbs' => [['label' => 'Website']],
        ], 'layouts/admin');
    }

    public function websiteSave(Request $request): void
    {
        $admin = AdminAuth::require();
        $values = [];
        foreach (array_keys(\App\Models\SiteSettings::FIELDS) as $k) {
            $values[$k] = (string) $request->input($k, '');
        }
        if ($values['trial_days'] !== '' && !ctype_digit($values['trial_days'])) {
            Session::toast('error', 'Free trial days must be a number.');
            redirect(admin_path('/website'));
        }
        \App\Models\SiteSettings::save($values);
        SuperAdmin::log((int) $admin['id'], null, 'website.updated', '', $request->ip);
        Session::toast('success', 'Website content saved.');
        redirect(admin_path('/website'));
    }

    public function activity(Request $request): void
    {
        $admin = AdminAuth::require();
        $page = max(1, (int) $request->string('page', '1'));
        $result = SuperAdmin::logPage($page);
        View::render('admin/activity', [
            'title' => 'Activity',
            'admin' => $admin,
            'rows' => $result['rows'],
            'page' => $page,
            'pages' => max(1, (int) ceil($result['total'] / 40)),
        ], 'layouts/admin');
    }

    /** Super admin settings: sign-up approval switch. */
    public function settings(Request $request): void
    {
        $admin = AdminAuth::require();
        View::render('admin/settings', [
            'title' => 'Settings',
            'admin' => $admin,
            'approvalOn' => AppSetting::signupRequiresApproval(),
        ], 'layouts/admin');
    }

    public function settingsSave(Request $request): void
    {
        $admin = AdminAuth::require();
        $on = $request->string('signup_requires_approval') === '1';
        AppSetting::set('signup_requires_approval', $on ? '1' : '0');
        SuperAdmin::log((int) $admin['id'], null, 'settings.signup_approval', $on ? 'on' : 'off', $request->ip);
        Session::toast('success', $on
            ? 'Approval is ON: new companies that sign up must be approved before they can sign in.'
            : 'Approval is OFF: new companies can sign in right after signing up.');
        redirect(admin_path('/settings'));
    }

    /** Approve or reject a company that signed up. */
    public function approval(Request $request): void
    {
        $admin = AdminAuth::require();
        $org = $this->client((int) $request->string('id'));
        $decision = $request->string('decision') === 'reject' ? 'rejected' : 'approved';
        AdminClients::setApproval((int) $org['id'], $decision);
        SuperAdmin::log((int) $admin['id'], (int) $org['id'], 'client.' . $decision, AdminClients::name($org), $request->ip);
        Session::toast('success', $decision === 'approved'
            ? AdminClients::name($org) . ' approved. They can sign in now.'
            : AdminClients::name($org) . ' rejected. They cannot sign in.');
        redirect($request->string('back') === 'list' ? admin_path() . '?filter=pending' : admin_path('/clients/view?id=') . (int) $org['id']);
    }

    /** Active / blocked, subscription end date and private notes. */
    /** Client's package and the extra features switched on for him only. */
    public function features(Request $request): void
    {
        $admin = AdminAuth::require();
        $org = $this->client((int) $request->string('id'));
        $planId = (int) $request->string('plan_id');
        $allowed = array_merge(array_keys(\App\Services\Features::ALL), ['unlimited_invoices']);
        $extra = array_values(array_intersect($allowed, (array) ($_POST['extra'] ?? [])));
        \App\Core\Database::pdo()->prepare('UPDATE organizations SET plan_id = ?, extra_features = ? WHERE id = ?')
            ->execute([$planId > 0 ? $planId : null, json_encode($extra), (int) $org['id']]);
        SuperAdmin::log((int) $admin['id'], (int) $org['id'], 'client.features', 'plan ' . $planId . ' extra ' . implode(',', $extra), $request->ip);
        Session::toast('success', 'Package and features saved.');
        redirect(admin_path('/clients/view?id=') . (int) $org['id'] . '&tab=account');
    }

    public function account(Request $request): void
    {
        $admin = AdminAuth::require();
        $org = $this->client((int) $request->string('id'));
        $endsRaw = $request->string('subscription_ends_at');
        $endsAt = self::validDate($endsRaw);
        if ($endsRaw !== '' && $endsAt === null) {
            Session::toast('error', 'Pick a valid subscription end date or leave it empty.');
            redirect(admin_path('/clients/view?id=') . (int) $org['id']);
        }
        $active = $request->string('is_active') === '1';
        AdminClients::updateAccount((int) $org['id'], $active, $endsAt, trim($request->string('admin_notes')));
        SuperAdmin::log((int) $admin['id'], (int) $org['id'], 'client.account_saved', ($active ? 'active' : 'blocked') . ', ends ' . ($endsAt ?? 'never'), $request->ip);
        Session::toast('success', 'Account saved.');
        redirect(admin_path('/clients/view?tab=account&id=') . (int) $org['id']);
    }

    /** Quick block / unblock from the client page. */
    public function toggle(Request $request): void
    {
        $admin = AdminAuth::require();
        $org = $this->client((int) $request->string('id'));
        // Explicit "block" / "activate" (buttons in lists), or switch the current state.
        $set = $request->string('set');
        $active = $set === 'activate' ? true : ($set === 'block' ? false : (int) $org['is_active'] !== 1);
        AdminClients::setActive((int) $org['id'], $active);
        SuperAdmin::log((int) $admin['id'], (int) $org['id'], $active ? 'client.unblocked' : 'client.blocked', '', $request->ip);
        Session::toast('success', $active ? 'Client activated: they can sign in again.' : 'Client blocked: they cannot sign in. All their data is kept.');
        $back = $request->string('back');
        redirect(in_array($back, ['/', '/subscriptions'], true) ? admin_path($back === '/' ? '' : $back) : admin_path('/clients/view?id=') . (int) $org['id']);
    }

    /** Sets a new password for one of the client's users. */
    public function userPassword(Request $request): void
    {
        $admin = AdminAuth::require();
        $org = $this->client((int) $request->string('id'));
        $userId = (int) $request->string('user_id');
        if (!Organization::userBelongs((int) $org['id'], $userId)) {
            Session::toast('error', 'User not found in this client.');
            redirect(admin_path('/clients/view?id=') . (int) $org['id']);
        }
        $password = (string) $request->input('password', '');
        $v = Validator::make(['password' => $password]);
        $v->required('password', 'Password')->password('password');
        if ($v->fails()) {
            Session::toast('error', implode(' ', $v->errors()));
            redirect(admin_path('/clients/view?id=') . (int) $org['id']);
        }
        User::updatePassword($userId, password_hash($password, PASSWORD_DEFAULT));
        Database::pdo()->prepare('DELETE FROM remember_tokens WHERE user_id = ?')->execute([$userId]);
        SuperAdmin::log((int) $admin['id'], (int) $org['id'], 'client.user_password_reset', 'user ' . $userId, $request->ip);
        Session::toast('success', 'New password saved. Give it to the user.');
        redirect(admin_path('/clients/view?tab=users&id=') . (int) $org['id']);
    }

    /** Opens the client's workspace as its owner, without knowing their password. */
    public function impersonate(Request $request): void
    {
        $admin = AdminAuth::require();
        $org = $this->client((int) $request->string('id'));
        $userId = (int) ($org['owner_user_id'] ?? 0);
        if (!$userId || !Organization::userBelongs((int) $org['id'], $userId)) {
            Session::toast('error', 'This client has no owner user.');
            redirect(admin_path('/clients/view?id=') . (int) $org['id']);
        }
        Session::put('user_id', $userId);
        Session::put('organization_id', (int) $org['id']);
        Session::put('impersonating', true);
        SuperAdmin::log((int) $admin['id'], (int) $org['id'], 'client.login_as', '', $request->ip);
        Session::toast('info', 'You are now working inside ' . AdminClients::name($org) . '.');
        redirect('/dashboard');
    }

    /** Leaves the client's workspace and returns to the super admin panel. */
    public function stopImpersonate(Request $request): void
    {
        AdminAuth::require();
        $orgId = (int) Session::get('organization_id');
        Session::forget('user_id');
        Session::forget('organization_id');
        Session::forget('impersonating');
        redirect($orgId ? admin_path('/clients/view?id=') . $orgId : admin_path());
    }

    private function client(int $id): array
    {
        $org = Organization::find($id);
        if (!$org) {
            Session::toast('error', 'Client not found.');
            redirect(admin_path());
        }
        return $org;
    }

    private static function validDate(string $value): ?string
    {
        $d = \DateTime::createFromFormat('Y-m-d', $value);
        return $d && $d->format('Y-m-d') === $value ? $value : null;
    }
}
