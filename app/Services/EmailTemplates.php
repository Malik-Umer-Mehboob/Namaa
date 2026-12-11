<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Mailer;
use App\Models\SiteSettings;

/**
 * E-mails to clients from the super admin: ready templates (welcome, invoice / payment, account
 * details) or a free one, in a branded layout. {placeholders} are filled for the chosen client.
 */
final class EmailTemplates
{
    public const TEMPLATES = [
        'welcome' => [
            'label' => 'Welcome',
            'subject' => 'Welcome to Namaa, {client_name}',
            'body' => "Dear {client_name},\n\nWelcome to Namaa! Your account for {company} is ready.\n\nYou can sign in at any time with your e-mail ({email}) or your username ({username}).\n\nCreate quotations, ZATCA tax invoices, contracts and delivery notes in Arabic and English, all in one place.\n\nIf you need any help, just reply to this e-mail or message us on WhatsApp.\n\nBest regards,\nThe Namaa team",
            'button' => 'Sign in to Namaa',
        ],
        'invoice' => [
            'label' => 'Invoice / payment',
            'subject' => 'Your Namaa invoice {invoice_number}',
            'body' => "Dear {client_name},\n\nThank you for using Namaa. Here are the details of your invoice:\n\nInvoice: {invoice_number}\nPlan: {plan}\nPeriod: {period}\nAmount: SAR {amount} (VAT included)\nDue date: {due_date}\n\nYou can pay or review your subscription from the Subscription page in Namaa.\n\nBest regards,\nThe Namaa team",
            'button' => 'Open my subscription',
        ],
        'account' => [
            'label' => 'Account details',
            'subject' => 'Your Namaa sign-in details',
            'body' => "Dear {client_name},\n\nHere are the sign-in details for {company}:\n\nAddress: {login_url}\nE-mail: {email}\nUsername: {username}\nPassword: {password}\n\nFor your safety, please change the password after you sign in (Profile → Change password).\n\nBest regards,\nThe Namaa team",
            'button' => 'Sign in now',
        ],
        'reminder' => [
            'label' => 'Payment reminder',
            'subject' => 'Payment reminder: SAR {amount} is still due',
            'body' => "Dear {client_name},\n\nThis is a friendly reminder that a payment for {company} is still open in Namaa.\n\nAmount due: SAR {amount}\nFor: {period}\nDue date: {due_date}\n\nYou can pay by cash or bank transfer. If you have already paid, please reply to this e-mail so we can update our records.\n\nThank you,\nThe Namaa team",
            'button' => '',
        ],
        'custom' => [
            'label' => 'Custom message',
            'subject' => '',
            'body' => "Dear {client_name},\n\n\n\nBest regards,\nThe Namaa team",
            'button' => '',
        ],
    ];

    /** Clients to choose from: company, owner name, e-mail, username. */
    public static function recipients(): array
    {
        return Database::pdo()->query(
            'SELECT o.id, COALESCE(NULLIF(o.company_name_en, ""), o.company_name_ar, o.signup_company_name) AS company, u.contact_person_name AS name, u.email, u.username
             FROM organizations o
             JOIN users u ON u.id = (SELECT ou.user_id FROM organization_users ou WHERE ou.organization_id = o.id ORDER BY ou.id LIMIT 1)
             ORDER BY company'
        )->fetchAll();
    }

    public static function recipient(int $orgId): ?array
    {
        foreach (self::recipients() as $r) {
            if ((int) $r['id'] === $orgId) {
                return $r;
            }
        }
        return null;
    }

    /** {placeholders} → values (extra values typed in the form win). */
    public static function fill(string $text, array $client, array $extra = []): string
    {
        $base = rtrim(url(''), '/');
        $vars = [
            'client_name' => (string) ($client['name'] ?? ''), 'company' => (string) ($client['company'] ?? ''),
            'email' => (string) ($client['email'] ?? ''), 'username' => (string) ($client['username'] ?? ''),
            'login_url' => $base . '/login', 'password' => '', 'plan' => '', 'amount' => '', 'period' => '', 'invoice_number' => '', 'due_date' => '',
        ];
        foreach ($extra as $k => $v) {
            if (array_key_exists($k, $vars) && trim((string) $v) !== '') {
                $vars[$k] = trim((string) $v);
            }
        }
        return preg_replace_callback('/\{([a-z_]+)\}/', static fn ($m) => array_key_exists($m[1], $vars) ? $vars[$m[1]] : $m[0], $text) ?? $text;
    }

    /** Branded HTML e-mail: Namaa header, the message, an optional button, a small footer. */
    public static function html(string $subject, string $body, string $button = '', string $buttonUrl = ''): string
    {
        $paras = array_filter(preg_split("/\n{2,}/", trim(str_replace("\r", '', $body))) ?: []);
        $content = '';
        foreach ($paras as $p) {
            $isAr = (bool) preg_match('/[\x{0600}-\x{06FF}]/u', $p);
            $content .= '<p style="margin:0 0 14px;line-height:1.65;font-size:15px;color:#1f2937;' . ($isAr ? 'direction:rtl;text-align:right;' : '') . '">' . nl2br(htmlspecialchars($p, ENT_QUOTES, 'UTF-8')) . '</p>';
        }
        $btn = $button !== '' ? '<p style="margin:22px 0 6px"><a href="' . htmlspecialchars($buttonUrl, ENT_QUOTES) . '" style="display:inline-block;background:#4f46e5;color:#ffffff;text-decoration:none;font-weight:600;padding:12px 22px;border-radius:10px;font-size:15px">' . htmlspecialchars($button, ENT_QUOTES) . '</a></p>' : '';
        $wa = preg_replace('/\D/', '', SiteSettings::get('support_whatsapp', '')) ?: '';
        $year = date('Y');
        return '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>' . htmlspecialchars($subject, ENT_QUOTES) . '</title></head>'
            . '<body style="margin:0;padding:0;background:#f3f4f8;font-family:Inter,Segoe UI,Arial,sans-serif">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f8;padding:28px 12px"><tr><td align="center">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 8px 24px -12px rgba(16,24,40,.25)">'
            . '<tr><td style="background:#4f46e5;padding:20px 28px"><table role="presentation" cellpadding="0" cellspacing="0"><tr>'
            . '<td style="background:#ffffff;color:#4f46e5;font-weight:800;font-size:18px;width:36px;height:36px;text-align:center;border-radius:9px">N</td>'
            . '<td style="padding-left:10px;color:#ffffff;font-weight:700;font-size:20px">Namaa <span style="font-weight:400;opacity:.85">· نماء</span></td></tr></table></td></tr>'
            . '<tr><td style="padding:28px 28px 10px"><h1 style="margin:0 0 16px;font-size:20px;color:#111827">' . htmlspecialchars($subject, ENT_QUOTES) . '</h1>' . $content . $btn . '</td></tr>'
            . '<tr><td style="padding:16px 28px 24px;border-top:1px solid #eef0f4;color:#98a2b3;font-size:12px;line-height:1.6">Namaa · ZATCA e-invoicing for Saudi businesses'
            . ($wa !== '' ? ' · <a href="https://wa.me/' . $wa . '" style="color:#16a34a;text-decoration:none">WhatsApp support</a>' : '') . '<br>© ' . $year . ' Namaa</td></tr>'
            . '</table></td></tr></table></body></html>';
    }

    /** Sends one e-mail to a client and records it. @return array{ok:bool, error:string} */
    public static function send(int $orgId, string $template, string $subject, string $body, array $extra = [], ?int $adminId = null, string $toEmail = ''): array
    {
        $client = self::recipient($orgId);
        if (!$client) {
            return ['ok' => false, 'error' => 'This client was not found.'];
        }
        // The address can be changed for one e-mail (e.g. the accountant of the client).
        if (trim($toEmail) !== '') {
            $client['email'] = trim($toEmail);
        }
        return self::deliver($client, $orgId, 'client', $template, $subject, $body, $extra, $adminId);
    }

    /** Sends one e-mail to any address (not a client of Namaa) and records it. */
    public static function sendOther(string $name, string $email, string $template, string $subject, string $body, array $extra = [], ?int $adminId = null): array
    {
        $to = ['name' => trim($name) !== '' ? trim($name) : $email, 'company' => trim((string) ($extra['company'] ?? '')), 'email' => trim($email), 'username' => ''];
        return self::deliver($to, null, 'other', $template, $subject, $body, $extra, $adminId);
    }

    /** @return array{ok:bool, error:string} */
    private static function deliver(array $to, ?int $orgId, string $type, string $template, string $subject, string $body, array $extra, ?int $adminId): array
    {
        if (!filter_var((string) $to['email'], FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => 'The e-mail address is not valid.'];
        }
        $tpl = self::TEMPLATES[$template] ?? self::TEMPLATES['custom'];
        $subject = self::fill($subject !== '' ? $subject : $tpl['subject'], $to, $extra);
        $body = self::fill($body !== '' ? $body : $tpl['body'], $to, $extra);
        $buttonUrl = rtrim(url(''), '/') . ($template === 'invoice' ? '/billing' : '/login');
        $button = $type === 'other' ? '' : $tpl['button'];
        $ok = Mailer::sendHtml((string) $to['email'], $subject, self::html($subject, $body, $button, $buttonUrl), $body);
        self::log($orgId, (string) $to['email'], (string) $to['name'], $type, $template, $subject, $body, $ok, $ok ? null : Mailer::$lastError, $adminId);
        return ['ok' => $ok, 'error' => $ok ? '' : (Mailer::$lastError ?: 'The e-mail could not be sent.')];
    }

    /** One line in the e-mail ledger (works also before migration 053, without the new columns). */
    public static function log(?int $orgId, string $email, string $name, string $type, string $template, string $subject, string $body, bool $ok, ?string $error, ?int $adminId): void
    {
        $pdo = Database::pdo();
        try {
            $pdo->prepare('INSERT INTO email_log (organization_id, to_email, to_name, recipient_type, template, subject, body, sent, error, sent_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())')
                ->execute([$orgId, $email, $name, $type, $template, mb_substr($subject, 0, 255), $body, $ok ? 1 : 0, $ok ? null : mb_substr((string) $error, 0, 500), $adminId]);
        } catch (\Throwable) {
            try {
                $pdo->prepare('INSERT INTO email_log (organization_id, to_email, to_name, template, subject, sent, error, sent_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())')
                    ->execute([$orgId, $email, $name, $template, mb_substr($subject, 0, 255), $ok ? 1 : 0, $ok ? null : mb_substr((string) $error, 0, 500), $adminId]);
            } catch (\Throwable) {
            }
        }
    }
}
