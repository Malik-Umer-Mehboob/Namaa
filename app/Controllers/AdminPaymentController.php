<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AdminAuth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Models\ClientBilling;
use App\Models\SuperAdmin;
use App\Services\EmailTemplates;

/**
 * Super admin → Client payments: who has paid (cash or bank) and who has not; reminders by e-mail.
 */
final class AdminPaymentController
{
    public function index(Request $request): void
    {
        $admin = AdminAuth::require();
        ClientBilling::runAuto();
        $all = ClientBilling::summary();
        $status = in_array($request->string('status'), ['unpaid', 'overdue', 'paid', 'none'], true) ? $request->string('status') : '';
        $q = trim(mb_strtolower($request->string('q')));
        $rows = array_values(array_filter($all, static function ($r) use ($status, $q) {
            if ($status === 'unpaid' && !in_array($r['status'], ['unpaid', 'overdue'], true)) return false;
            if ($status === 'paid' && !in_array($r['status'], ['paid', 'credit'], true)) return false;
            if (in_array($status, ['overdue', 'none'], true) && $r['status'] !== $status) return false;
            if ($q !== '' && !str_contains(mb_strtolower($r['company'] . ' ' . $r['name'] . ' ' . $r['email']), $q)) return false;
            return true;
        }));
        View::render('admin/payments', [
            'title' => 'Client payments',
            'admin' => $admin,
            'rows' => $rows,
            'totals' => ClientBilling::totals($all),
            'status' => $status,
            'q' => $request->string('q'),
            'breadcrumbs' => [['label' => 'Client payments']],
        ], 'layouts/admin');
    }

    /** One client: add a charge or a payment, the full history, reminders sent. */
    public function client(Request $request): void
    {
        $admin = AdminAuth::require();
        $orgId = (int) $request->string('id');
        $client = $this->client_or_404($orgId);
        ClientBilling::runAuto();
        $entries = ClientBilling::entries($orgId);
        $balance = $entries ? (float) end($entries)['balance'] : 0.0;
        $open = ClientBilling::openCharges($orgId);
        $lastDue = null;
        foreach ($entries as $en) {
            if ($en['kind'] === 'charge') {
                $lastDue = $en['due_date'] ?: $en['entry_date'];
            }
        }
        $mails = [];
        try {
            $st = Database::pdo()->prepare("SELECT id, to_email, template, subject, sent, created_at FROM email_log WHERE organization_id = ? ORDER BY id DESC LIMIT 10");
            $st->execute([$orgId]);
            $mails = $st->fetchAll();
        } catch (\Throwable) {
        }
        $plan = null;
        try {
            $st = Database::pdo()->prepare('SELECT p.name_en, p.price_monthly, p.price_yearly, o.plan_period FROM organizations o LEFT JOIN subscription_plans p ON p.id = o.plan_id WHERE o.id = ?');
            $st->execute([$orgId]);
            $plan = $st->fetch() ?: null;
        } catch (\Throwable) {
        }
        View::render('admin/payment_client', [
            'title' => 'Payments · ' . $client['company'],
            'admin' => $admin,
            'client' => $client,
            'entries' => array_reverse($entries),
            'balance' => $balance,
            'status' => ClientBilling::status($balance, count($entries), $lastDue),
            'open' => $open,
            'mails' => $mails,
            'plan' => $plan,
            'auto' => ClientBilling::autoSettings($orgId),
            'breadcrumbs' => [['label' => 'Client payments', 'url' => admin_path('/payments')], ['label' => (string) $client['company']]],
        ], 'layouts/admin');
    }

    public function store(Request $request): void
    {
        $admin = AdminAuth::require();
        $orgId = (int) $request->string('organization_id');
        $client = $this->client_or_404($orgId);
        $kind = $request->string('kind') === 'charge' ? 'charge' : 'payment';
        $back = admin_path('/payments/client?id=' . $orgId);
        $amount = (float) str_replace([',', ' '], '', $request->string('amount'));
        $date = self::date($request->string('entry_date')) ?: date('Y-m-d');
        $due = self::date($request->string('due_date'));
        $method = array_key_exists($request->string('method'), ClientBilling::METHODS) ? $request->string('method') : 'cash';
        $desc = trim(mb_substr($request->string('description'), 0, 255));
        if ($amount <= 0 || $amount > 9999999) {
            Session::toast('error', 'Write the amount (more than 0).');
            redirect($back . '#' . $kind);
        }
        ClientBilling::add($orgId, $kind, $date, $amount, $method, $desc, $due ?: null, (int) $admin['id']);
        SuperAdmin::log((int) $admin['id'], $orgId, 'billing.' . $kind, fmt_money($amount) . ' SAR' . ($kind === 'payment' ? ' (' . $method . ')' : '') . ($desc !== '' ? ' · ' . $desc : ''), $request->ip);
        Session::toast('success', $kind === 'charge'
            ? 'Amount to pay added for ' . $client['company'] . '.'
            : 'Payment of SAR ' . fmt_money($amount) . ' (' . ClientBilling::METHODS[$method] . ') saved for ' . $client['company'] . '.');
        redirect($request->string('back') === 'list' ? admin_path('/payments') : $back);
    }

    /** Automatic charge: every month (or year) the subscription is added as "to pay" on its own. */
    public function auto(Request $request): void
    {
        $admin = AdminAuth::require();
        $orgId = (int) $request->string('organization_id');
        $client = $this->client_or_404($orgId);
        $back = admin_path('/payments/client?id=' . $orgId) . '#auto';
        $on = $request->string('billing_auto') === '1';
        $raw = trim(str_replace([',', ' '], '', $request->string('billing_amount')));
        $amount = $raw === '' ? null : (float) $raw;
        $every = $request->string('billing_every') === 'year' ? 'year' : 'month';
        $cur = ClientBilling::autoSettings($orgId);
        $price = $every === 'year' ? (float) ($cur['plan_price'] ?: 0) : (float) ($cur['plan_price'] ?: 0);
        if ($on && ($amount ?? 0) <= 0 && $price <= 0) {
            Session::toast('error', 'This client has no plan price. Write the amount to add every ' . $every . '.');
            redirect($back);
        }
        if ($amount !== null && ($amount <= 0 || $amount > 9999999)) {
            Session::toast('error', 'Write a correct amount, or leave it empty to use the plan price.');
            redirect($back);
        }
        $start = preg_match('/^\d{4}-\d{2}$/', $request->string('billing_start')) ? $request->string('billing_start') : date('Y-m');
        // Turning it on again keeps the next month already planned, unless a start month is picked.
        $startFor = $on && (!$cur['on'] || $request->string('billing_start') !== '') ? $start : '';
        ClientBilling::saveAuto($orgId, $on, $amount, $every, (int) $request->string('billing_day'), $startFor !== '' ? $startFor : ($cur['next'] ? substr((string) $cur['next'], 0, 7) : date('Y-m')));
        $added = $on ? ClientBilling::runAuto() : 0;
        SuperAdmin::log((int) $admin['id'], $orgId, 'billing.auto', $on ? 'on, every ' . $every . ($amount !== null ? ', SAR ' . fmt_money($amount) : ', plan price') : 'off', $request->ip);
        Session::toast('success', $on
            ? 'Automatic charge is on for ' . $client['company'] . '.' . ($added > 0 ? ' ' . $added . ' amount(s) to pay added now.' : '')
            : 'Automatic charge is off for ' . $client['company'] . '. You can still add amounts by hand.');
        redirect($back);
    }

    public function delete(Request $request): void
    {
        $admin = AdminAuth::require();
        $row = ClientBilling::find((int) $request->string('id'));
        if (!$row) {
            Session::toast('error', 'This line was not found.');
            redirect(admin_path('/payments'));
        }
        ClientBilling::delete((int) $row['id']);
        SuperAdmin::log((int) $admin['id'], (int) $row['organization_id'], 'billing.delete', $row['kind'] . ' ' . fmt_money((float) $row['amount']) . ' SAR of ' . $row['entry_date'], $request->ip);
        Session::toast('success', 'The line was removed.');
        redirect(admin_path('/payments/client?id=' . (int) $row['organization_id']));
    }

    /** Payment reminder by e-mail with the open amount; it is kept in the e-mail ledger. */
    public function remind(Request $request): void
    {
        $admin = AdminAuth::require();
        $orgId = (int) $request->string('organization_id');
        $client = $this->client_or_404($orgId);
        $back = $request->string('back') === 'list' ? admin_path('/payments') : admin_path('/payments/client?id=' . $orgId);
        $vals = self::reminderValues($orgId);
        if ($vals['amount'] === '') {
            Session::toast('error', $client['company'] . ' has nothing to pay. No reminder sent.');
            redirect($back);
        }
        $res = EmailTemplates::send($orgId, 'reminder', '', '', $vals, (int) $admin['id']);
        SuperAdmin::log((int) $admin['id'], $orgId, 'billing.reminder', 'SAR ' . $vals['amount'] . ($res['ok'] ? '' : ' (failed)'), $request->ip);
        Session::toast($res['ok'] ? 'success' : 'error', $res['ok']
            ? 'Payment reminder (SAR ' . $vals['amount'] . ') sent to ' . $client['email'] . '.'
            : 'Reminder not sent: ' . $res['error']);
        redirect($back);
    }

    /** {amount}, {period}, {due_date} for the reminder e-mail. */
    public static function reminderValues(int $orgId): array
    {
        $entries = ClientBilling::entries($orgId);
        $balance = $entries ? (float) end($entries)['balance'] : 0.0;
        if ($balance <= 0.004) {
            return ['amount' => '', 'period' => '', 'due_date' => ''];
        }
        $open = ClientBilling::openCharges($orgId);
        $names = array_values(array_filter(array_map(static fn ($c) => trim((string) $c['description']), $open)));
        $due = null;
        foreach ($open as $c) {
            $d = $c['due_date'] ?: $c['entry_date'];
            $due = $due === null || $d < $due ? $d : $due;
        }
        return [
            'amount' => fmt_money($balance),
            'period' => $names ? implode(', ', array_slice($names, 0, 4)) : 'Namaa subscription',
            'due_date' => $due ? date('d-m-Y', strtotime($due)) : date('d-m-Y'),
        ];
    }

    private function client_or_404(int $orgId): array
    {
        $c = $orgId > 0 ? EmailTemplates::recipient($orgId) : null;
        if (!$c) {
            Session::toast('error', 'Client not found.');
            redirect(admin_path('/payments'));
        }
        return $c;
    }

    private static function date(string $d): string
    {
        $d = trim($d);
        foreach (['!Y-m-d', '!d-m-Y'] as $fmt) {
            $dt = \DateTime::createFromFormat($fmt, $d);
            if ($dt && $dt->format(substr($fmt, 1)) === $d) {
                return $dt->format('Y-m-d');
            }
        }
        return '';
    }
}
