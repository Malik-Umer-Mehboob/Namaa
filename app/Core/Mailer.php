<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Sends e-mail. With MAIL_HOST in .env it uses SMTP (e.g. Gmail, Outlook, Zoho, your hosting);
 * without it, PHP's mail() (which on XAMPP usually sends nothing). Every message is also written
 * to storage/logs/mail.log, so a reset link can always be found there by the administrator.
 *
 * .env example (Gmail, needs a Google "App password"):
 *   MAIL_HOST=smtp.gmail.com
 *   MAIL_PORT=587
 *   MAIL_ENCRYPTION=tls        (tls = STARTTLS on 587, ssl = 465, none)
 *   MAIL_USERNAME=you@gmail.com
 *   MAIL_PASSWORD=your-app-password
 *   MAIL_FROM_ADDRESS=you@gmail.com
 *   MAIL_FROM_NAME="Namaa"
 */
final class Mailer
{
    /** Last SMTP / mail() error (shown to the super admin after a test or a failed send). */
    public static string $lastError = '';

    /**
     * Mail settings: the ones saved in Super Admin → Settings → Email win over .env, so the SMTP
     * account (e.g. a Hostinger mailbox) can be set without touching the server files.
     */
    public static function config(): array
    {
        $db = [];
        try {
            $db = \App\Models\SiteSettings::all();
        } catch (\Throwable) {
            $db = [];
        }
        $pick = static fn (string $k, string $env, string $d = '') => trim((string) ($db[$k] ?? '')) !== '' ? trim((string) $db[$k]) : (string) (Env::get($env, $d) ?: $d);
        $pass = trim((string) ($db['smtp_password'] ?? '')) !== '' ? (string) (Crypto::decrypt((string) $db['smtp_password']) ?? '') : (string) Env::get('MAIL_PASSWORD', '');
        return [
            'host' => $pick('smtp_host', 'MAIL_HOST'),
            'port' => (int) ($pick('smtp_port', 'MAIL_PORT', '465') ?: 465),
            'encryption' => strtolower($pick('smtp_encryption', 'MAIL_ENCRYPTION', '')),
            'username' => $pick('smtp_username', 'MAIL_USERNAME'),
            'password' => $pass,
            'from' => $pick('mail_from_address', 'MAIL_FROM_ADDRESS', 'noreply@localhost'),
            'from_name' => $pick('mail_from_name', 'MAIL_FROM_NAME', 'Namaa'),
        ];
    }

    /** HTML e-mail (with a plain-text copy for mail apps that do not show HTML). */
    public static function sendHtml(string $to, string $subject, string $html, string $text = ''): bool
    {
        if ($text === '') {
            $text = trim(html_entity_decode(strip_tags(preg_replace('#<(br|/p|/div|/tr|/h\d)[^>]*>#i', "\n", $html) ?? $html), ENT_QUOTES, 'UTF-8'));
            $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;
        }
        return self::send($to, $subject, $text, $html);
    }

    public static function send(string $to, string $subject, string $body, ?string $html = null): bool
    {
        $c = self::config();
        $from = $c['from'];
        $name = $c['from_name'];
        $host = $c['host'];
        $error = '';

        if ($host !== '') {
            $sent = self::smtp($host, $from, $name, $to, $subject, $body, $error, $c, $html);
        } else {
            $headers = [
                'From: ' . self::encodeName($name) . ' <' . $from . '>',
                'Reply-To: ' . $from,
                'MIME-Version: 1.0',
                'Content-Type: ' . ($html !== null ? 'text/html' : 'text/plain') . '; charset=UTF-8',
                'X-Mailer: Namaa',
            ];
            $sent = @mail($to, self::encodeName($subject), $html ?? $body, implode("\r\n", $headers));
            if (!$sent) {
                $error = 'mail() failed: no e-mail account is set (Super Admin → Emails → E-mail settings)';
            }
        }

        $logDir = STORAGE_PATH . '/logs';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        $line = sprintf("[%s] to=%s subject=%s sent=%s%s\n%s\n\n", date('c'), $to, $subject, $sent ? '1' : '0', $error !== '' ? ' error=' . $error : '', $body);
        file_put_contents($logDir . '/mail.log', $line, FILE_APPEND | LOCK_EX);
        self::$lastError = $error;

        return $sent;
    }

    private static function encodeName(string $s): string
    {
        return preg_match('/[^\x20-\x7E]/', $s) ? '=?UTF-8?B?' . base64_encode($s) . '?=' : $s;
    }

    /** Minimal SMTP client: EHLO, STARTTLS / SSL, AUTH LOGIN, one message. */
    private static function smtp(string $host, string $from, string $name, string $to, string $subject, string $body, string &$error, array $c = [], ?string $html = null): bool
    {
        $port = (int) ($c['port'] ?? 587);
        $enc = (string) ($c['encryption'] ?? '') !== '' ? (string) $c['encryption'] : ($port === 465 ? 'ssl' : 'tls');
        $user = (string) ($c['username'] ?? '');
        $pass = (string) ($c['password'] ?? '');

        $remote = ($enc === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true]]);
        $fp = @stream_socket_client($remote, $errno, $errstr, 20, STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) {
            $error = "connect failed: $errstr ($errno)";
            return false;
        }
        stream_set_timeout($fp, 20);

        $read = static function () use ($fp): string {
            $data = '';
            while (($line = fgets($fp, 515)) !== false) {
                $data .= $line;
                if (strlen($line) < 4 || $line[3] === ' ') {
                    break;
                }
            }
            return $data;
        };
        $cmd = static function (string $c, array $ok, ?string $label = null) use ($fp, $read, &$error): bool {
            fwrite($fp, $c . "\r\n");
            $r = $read();
            if (!in_array((int) substr($r, 0, 3), $ok, true)) {
                // Never write the username or password to the log: only a label for those steps.
                $shown = $label ?? (str_starts_with($c, 'AUTH') || strlen($c) > 60 ? strtok($c, ' ') : $c);
                $error = trim($shown . ' -> ' . $r);
                return false;
            }
            return true;
        };

        $ok = (int) substr($read(), 0, 3) === 220;
        $helo = gethostname() ?: 'localhost';
        $ok = $ok && $cmd('EHLO ' . $helo, [250]);
        if ($ok && $enc === 'tls') {
            $ok = $cmd('STARTTLS', [220])
                && stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)
                && $cmd('EHLO ' . $helo, [250]);
            if (!$ok && $error === '') {
                $error = 'STARTTLS failed';
            }
        }
        if ($ok && $user !== '') {
            $ok = $cmd('AUTH LOGIN', [334]) && $cmd(base64_encode($user), [334], 'AUTH username') && $cmd(base64_encode($pass), [235], 'AUTH password');
        }
        $ok = $ok && $cmd('MAIL FROM:<' . $from . '>', [250]) && $cmd('RCPT TO:<' . $to . '>', [250, 251]) && $cmd('DATA', [354]);
        if ($ok) {
            $headers = [
                'Date: ' . date('r'),
                'From: ' . self::encodeName($name) . ' <' . $from . '>',
                'To: <' . $to . '>',
                'Subject: ' . self::encodeName($subject),
                'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . (explode('@', $from)[1] ?? 'localhost') . '>',
                'MIME-Version: 1.0',
                'X-Mailer: Namaa',
            ];
            $text = str_replace(["\r\n", "\r"], "\n", $body);
            if ($html !== null) {
                // HTML with a plain-text copy (base64 keeps long lines and Arabic safe).
                $b = 'nb' . bin2hex(random_bytes(8));
                $headers[] = 'Content-Type: multipart/alternative; boundary="' . $b . '"';
                $msg = "--$b\nContent-Type: text/plain; charset=UTF-8\nContent-Transfer-Encoding: base64\n\n" . chunk_split(base64_encode($text), 76, "\n")
                    . "--$b\nContent-Type: text/html; charset=UTF-8\nContent-Transfer-Encoding: base64\n\n" . chunk_split(base64_encode($html), 76, "\n") . "--$b--";
            } else {
                $headers[] = 'Content-Type: text/plain; charset=UTF-8';
                $headers[] = 'Content-Transfer-Encoding: 8bit';
                $msg = preg_replace('/^\./m', '..', $text) ?? $text;
            }
            $ok = $cmd(implode("\r\n", $headers) . "\r\n\r\n" . str_replace("\n", "\r\n", $msg) . "\r\n.", [250]);
        }
        @fwrite($fp, "QUIT\r\n");
        fclose($fp);
        return $ok;
    }
}
