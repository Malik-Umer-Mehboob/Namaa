<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AdminAuth;
use App\Core\Crypto;
use App\Core\Database;
use App\Core\Mailer;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Models\SiteSettings;
use App\Models\SuperAdmin;
use App\Services\EmailTemplates;

/** Super admin → Emails: SMTP settings (e.g. a Hostinger mailbox), writing to a client, sent log. */
final class AdminEmailController
{
    public function index(Request $request): void
    {
        $admin = AdminAuth::require();
        $cfg = Mailer::config();
        $sentToday = 0;
        try {
            $sentToday = (int) Database::pdo()->query('SELECT COUNT(*) FROM email_log WHERE created_at >= CURDATE()')->fetchColumn();
        } catch (\Throwable) {
        }
        View::render('admin/emails', [
            'title' => 'Emails',
            'admin' => $admin,
            'clients' => EmailTemplates::recipients(),
            'templates' => EmailTemplates::TEMPLATES,
            'sentToday' => $sentToday,
            'cfg' => $cfg,
            'prefill' => [
                'mode' => $request->string('to') === 'other' ? 'other' : 'client',
                'template' => isset(EmailTemplates::TEMPLATES[$request->string('template')]) ? $request->string('template') : '',
                'amount' => mb_substr($request->string('amount'), 0, 30),
                'period' => mb_substr($request->string('period'), 0, 120),
                'due_date' => mb_substr($request->string('due_date'), 0, 30),
            ],
            'hasPassword' => trim(SiteSettings::get('smtp_password')) !== '' || $cfg['password'] !== '',
            'selected' => (int) $request->string('client'),
        ], 'layouts/admin');
    }

    public function saveSettings(Request $request): void
    {
        $admin = AdminAuth::require();
        $put = Database::pdo()->prepare('INSERT INTO site_settings (setting_key, setting_value, updated_at) VALUES (?, ?, NOW())
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()');
        $vals = [
            'smtp_host' => trim($request->string('smtp_host')),
            'smtp_port' => (string) max(1, min(65535, (int) $request->string('smtp_port') ?: 465)),
            'smtp_encryption' => in_array($request->string('smtp_encryption'), ['ssl', 'tls'], true) ? $request->string('smtp_encryption') : 'ssl',
            'smtp_username' => trim($request->string('smtp_username')),
            'mail_from_address' => trim($request->string('mail_from_address')),
            'mail_from_name' => trim(mb_substr($request->string('mail_from_name'), 0, 80)) ?: 'Namaa',
        ];
        if ($vals['mail_from_address'] !== '' && !filter_var($vals['mail_from_address'], FILTER_VALIDATE_EMAIL)) {
            Session::toast('error', 'The "From" e-mail is not valid.');
            redirect(admin_path('/emails') . '#settings');
        }
        foreach ($vals as $k => $v) {
            $put->execute([$k, $v]);
        }
        // The password is stored encrypted; empty keeps the saved one.
        if (($pw = $request->string('smtp_password')) !== '') {
            $put->execute(['smtp_password', Crypto::encrypt($pw)]);
        }
        SuperAdmin::log((int) $admin['id'], null, 'email.settings', $vals['smtp_host'] . ' / ' . $vals['smtp_username'], $request->ip);
        Session::toast('success', 'E-mail settings saved. Send a test e-mail to check them.');
        redirect(admin_path('/emails') . '#settings');
    }

    public function test(Request $request): void
    {
        $admin = AdminAuth::require();
        $to = trim($request->string('test_to')) ?: (string) ($admin['email'] ?? '');
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            Session::toast('error', 'Enter the e-mail address for the test.');
            redirect(admin_path('/emails') . '#settings');
        }
        $ok = Mailer::sendHtml($to, 'Namaa test e-mail', EmailTemplates::html('Namaa test e-mail', "This is a test e-mail from the Namaa super admin.\n\nIf you can read this, the e-mail settings work."));
        Session::toast($ok ? 'success' : 'error', $ok ? 'Test e-mail sent to ' . $to . '. Check the inbox (and spam).' : 'The test e-mail failed: ' . (Mailer::$lastError ?: 'unknown error') . '. Check host, port, username and password.');
        redirect(admin_path('/emails') . '#settings');
    }

    /** Preview of the e-mail as the client will see it (opened in a new tab). */
    public function preview(Request $request): void
    {
        AdminAuth::require();
        $other = $request->string('mode') === 'other';
        $client = $other
            ? ['name' => $request->string('other_name') ?: ($request->string('other_email') ?: 'Name'), 'company' => $request->string('other_company'), 'email' => $request->string('other_email'), 'username' => '']
            : (EmailTemplates::recipient((int) $request->string('client')) ?? ['name' => 'Client name', 'company' => 'Company', 'email' => 'client@example.com', 'username' => 'username']);
        $tpl = EmailTemplates::TEMPLATES[$request->string('template')] ?? EmailTemplates::TEMPLATES['custom'];
        if ($other) {
            $tpl['button'] = '';
        }
        $extra = $this->extra($request);
        $subject = EmailTemplates::fill($request->string('subject') ?: $tpl['subject'], $client, $extra);
        $body = EmailTemplates::fill((string) $request->input('body', '') ?: $tpl['body'], $client, $extra);
        header('Content-Type: text/html; charset=utf-8');
        echo EmailTemplates::html($subject, $body, $tpl['button'], rtrim(url(''), '/') . '/login');
        exit;
    }

    public function send(Request $request): void
    {
        $admin = AdminAuth::require();
        $mode = $request->string('mode') === 'other' ? 'other' : 'client';
        $orgId = (int) $request->string('client');
        $template = $request->string('template');
        if (!isset(EmailTemplates::TEMPLATES[$template])) {
            $template = 'custom';
        }
        $subject = trim($request->string('subject'));
        $body = trim((string) $request->input('body', ''));
        $back = admin_path('/emails') . ($mode === 'other' ? '?to=other' : '?client=' . $orgId);
        if ($subject === '' || $body === '') {
            Session::toast('error', 'Write the subject and the message.');
            redirect($back);
        }
        if ($mode === 'client') {
            $toEmail = trim($request->string('to_email'));
            if ($orgId <= 0) {
                Session::toast('error', 'Choose the client, or pick "Someone else" to write any e-mail address.');
                redirect($back);
            }
            if ($toEmail !== '' && !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
                Session::toast('error', 'The e-mail address in "To" is not valid.');
                redirect($back);
            }
            $res = EmailTemplates::send($orgId, $template, $subject, $body, $this->extra($request), (int) $admin['id'], $toEmail);
            $who = $orgId;
        } else {
            $name = trim(mb_substr($request->string('other_name'), 0, 120));
            $email = trim($request->string('other_email'));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                Session::toast('error', 'Write a valid e-mail address for the person.');
                redirect($back);
            }
            $extra = $this->extra($request) + ['company' => mb_substr($request->string('other_company'), 0, 120)];
            $res = EmailTemplates::sendOther($name, $email, $template, $subject, $body, $extra, (int) $admin['id']);
            $who = null;
        }
        SuperAdmin::log((int) $admin['id'], $who, 'email.sent', $template . ($mode === 'other' ? ' to ' . ($email ?? '') : '') . ($res['ok'] ? '' : ' (failed)'), $request->ip);
        Session::toast($res['ok'] ? 'success' : 'error', $res['ok'] ? 'E-mail sent. You can see it in the e-mail ledger.' : 'Not sent: ' . $res['error']);
        redirect($back);
    }

    /** E-mail ledger: every e-mail sent, with filters. */
    public function ledger(Request $request): void
    {
        $admin = AdminAuth::require();
        $f = [
            'from' => self::date($request->string('from')),
            'to' => self::date($request->string('to')),
            'client' => (int) $request->string('client'),
            'type' => in_array($request->string('type'), ['client', 'other'], true) ? $request->string('type') : '',
            'template' => isset(EmailTemplates::TEMPLATES[$request->string('template')]) ? $request->string('template') : '',
            'status' => in_array($request->string('status'), ['sent', 'failed'], true) ? $request->string('status') : '',
            'q' => trim(mb_substr($request->string('q'), 0, 80)),
        ];
        $where = ['1=1'];
        $p = [];
        if ($f['from'] !== '') { $where[] = 'l.created_at >= ?'; $p[] = $f['from'] . ' 00:00:00'; }
        if ($f['to'] !== '') { $where[] = 'l.created_at <= ?'; $p[] = $f['to'] . ' 23:59:59'; }
        if ($f['client'] > 0) { $where[] = 'l.organization_id = ?'; $p[] = $f['client']; }
        if ($f['type'] === 'other') { $where[] = "(l.recipient_type = 'other' OR l.organization_id IS NULL)"; }
        if ($f['type'] === 'client') { $where[] = "l.recipient_type = 'client' AND l.organization_id IS NOT NULL"; }
        if ($f['template'] !== '') { $where[] = 'l.template = ?'; $p[] = $f['template']; }
        if ($f['status'] !== '') { $where[] = 'l.sent = ?'; $p[] = $f['status'] === 'sent' ? 1 : 0; }
        if ($f['q'] !== '') {
            $where[] = '(l.to_email LIKE ? OR l.to_name LIKE ? OR l.subject LIKE ?)';
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $f['q']) . '%';
            array_push($p, $like, $like, $like);
        }
        $w = implode(' AND ', $where);
        $pdo = Database::pdo();
        $perPage = 25;
        $page = max(1, (int) $request->string('page'));
        $rows = [];
        $total = 0;
        $counts = ['all' => 0, 'sent' => 0, 'failed' => 0, 'other' => 0];
        try {
            $st = $pdo->prepare("SELECT COUNT(*) n, COALESCE(SUM(l.sent = 1),0) s, COALESCE(SUM(l.sent = 0),0) f, COALESCE(SUM(l.recipient_type = 'other' OR l.organization_id IS NULL),0) o FROM email_log l WHERE $w");
            $st->execute($p);
            $c = $st->fetch() ?: [];
            $total = (int) ($c['n'] ?? 0);
            $counts = ['all' => $total, 'sent' => (int) ($c['s'] ?? 0), 'failed' => (int) ($c['f'] ?? 0), 'other' => (int) ($c['o'] ?? 0)];
            $st = $pdo->prepare("SELECT l.*, COALESCE(NULLIF(o.company_name_en, ''), o.company_name_ar, o.signup_company_name) AS company, a.email AS admin_email
                FROM email_log l LEFT JOIN organizations o ON o.id = l.organization_id LEFT JOIN super_admins a ON a.id = l.sent_by
                WHERE $w ORDER BY l.id DESC LIMIT $perPage OFFSET " . (($page - 1) * $perPage));
            $st->execute($p);
            $rows = $st->fetchAll();
        } catch (\Throwable) {
        }
        View::render('admin/email_ledger', [
            'title' => 'Email ledger',
            'admin' => $admin,
            'rows' => $rows,
            'f' => $f,
            'counts' => $counts,
            'page' => $page,
            'pages' => max(1, (int) ceil($total / $perPage)),
            'clients' => EmailTemplates::recipients(),
            'templates' => EmailTemplates::TEMPLATES,
            'breadcrumbs' => [['label' => 'Emails', 'url' => admin_path('/emails')], ['label' => 'Email ledger']],
        ], 'layouts/admin');
    }

    /** One e-mail from the ledger, as it was sent (opened in a new tab). */
    public function ledgerView(Request $request): void
    {
        AdminAuth::require();
        $st = Database::pdo()->prepare('SELECT * FROM email_log WHERE id = ?');
        $st->execute([(int) $request->string('id')]);
        $row = $st->fetch();
        if (!$row) {
            http_response_code(404);
            echo 'E-mail not found.';
            exit;
        }
        $tpl = EmailTemplates::TEMPLATES[$row['template']] ?? EmailTemplates::TEMPLATES['custom'];
        $body = (string) ($row['body'] ?? '');
        if ($body === '') {
            $body = 'The text of this e-mail was not kept (it was sent before the e-mail ledger was added).';
        }
        $isOther = ($row['recipient_type'] ?? 'client') === 'other' || $row['organization_id'] === null;
        $bar = '<div style="font:13px Inter,Arial,sans-serif;background:#eef0ff;color:#3730a3;padding:10px 16px;text-align:center">To: <b>' . htmlspecialchars((string) $row['to_name'] . ' <' . $row['to_email'] . '>', ENT_QUOTES) . '</b> · '
            . htmlspecialchars(date('d-m-Y H:i', strtotime((string) $row['created_at'])), ENT_QUOTES) . ' · ' . ((int) $row['sent'] ? 'Sent' : 'Failed: ' . htmlspecialchars((string) $row['error'], ENT_QUOTES)) . '</div>';
        $html = EmailTemplates::html((string) $row['subject'], $body, $isOther ? '' : $tpl['button'], rtrim(url(''), '/') . '/login');
        header('Content-Type: text/html; charset=utf-8');
        echo preg_replace('/<body([^>]*)>/', '<body$1>' . $bar, $html, 1);
        exit;
    }

    /** Sends an e-mail from the ledger again (same address, subject and text). */
    public function resend(Request $request): void
    {
        $admin = AdminAuth::require();
        $st = Database::pdo()->prepare('SELECT * FROM email_log WHERE id = ?');
        $st->execute([(int) $request->string('id')]);
        $row = $st->fetch();
        parse_str(ltrim($request->string('back'), '?'), $keep);
        $back = admin_path('/emails/ledger') . ($keep ? '?' . http_build_query($keep) : '');
        if (!$row || trim((string) ($row['body'] ?? '')) === '') {
            Session::toast('error', 'This e-mail cannot be sent again (its text was not kept).');
            redirect($back);
        }
        $template = (string) $row['template'];
        $tpl = EmailTemplates::TEMPLATES[$template] ?? EmailTemplates::TEMPLATES['custom'];
        $isOther = ($row['recipient_type'] ?? 'client') === 'other' || $row['organization_id'] === null;
        $subject = (string) $row['subject'];
        $body = (string) $row['body'];
        $ok = \App\Core\Mailer::sendHtml((string) $row['to_email'], $subject, EmailTemplates::html($subject, $body, $isOther ? '' : $tpl['button'], rtrim(url(''), '/') . ($template === 'invoice' ? '/billing' : '/login')), $body);
        EmailTemplates::log($row['organization_id'] !== null ? (int) $row['organization_id'] : null, (string) $row['to_email'], (string) $row['to_name'], $isOther ? 'other' : 'client', $template, $subject, $body, $ok, $ok ? null : Mailer::$lastError, (int) $admin['id']);
        Session::toast($ok ? 'success' : 'error', $ok ? 'E-mail sent again to ' . $row['to_email'] . '.' : 'Not sent: ' . (Mailer::$lastError ?: 'unknown error'));
        redirect($back);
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

    private function extra(Request $request): array
    {
        $out = [];
        foreach (['password', 'plan', 'amount', 'period', 'invoice_number', 'due_date'] as $k) {
            $out[$k] = mb_substr($request->string($k), 0, 120);
        }
        return $out;
    }
}
