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
 *   MAIL_FROM_NAME="Mash POS"
 */
final class Mailer
{
    public static function send(string $to, string $subject, string $body): bool
    {
        $from = Env::get('MAIL_FROM_ADDRESS', 'noreply@localhost') ?: 'noreply@localhost';
        $name = Env::get('MAIL_FROM_NAME', 'Mash POS') ?: 'Mash POS';
        $host = trim((string) Env::get('MAIL_HOST', ''));
        $error = '';

        if ($host !== '') {
            $sent = self::smtp($host, $from, $name, $to, $subject, $body, $error);
        } else {
            $headers = [
                'From: ' . self::encodeName($name) . ' <' . $from . '>',
                'Reply-To: ' . $from,
                'MIME-Version: 1.0',
                'Content-Type: text/plain; charset=UTF-8',
                'X-Mailer: MashPOS',
            ];
            $sent = @mail($to, self::encodeName($subject), $body, implode("\r\n", $headers));
            if (!$sent) {
                $error = 'mail() failed: no MAIL_HOST set in .env';
            }
        }

        $logDir = STORAGE_PATH . '/logs';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        $line = sprintf("[%s] to=%s subject=%s sent=%s%s\n%s\n\n", date('c'), $to, $subject, $sent ? '1' : '0', $error !== '' ? ' error=' . $error : '', $body);
        file_put_contents($logDir . '/mail.log', $line, FILE_APPEND | LOCK_EX);

        return $sent;
    }

    private static function encodeName(string $s): string
    {
        return preg_match('/[^\x20-\x7E]/', $s) ? '=?UTF-8?B?' . base64_encode($s) . '?=' : $s;
    }

    /** Minimal SMTP client: EHLO, STARTTLS / SSL, AUTH LOGIN, one message. */
    private static function smtp(string $host, string $from, string $name, string $to, string $subject, string $body, string &$error): bool
    {
        $port = (int) (Env::get('MAIL_PORT', '587') ?: 587);
        $enc = strtolower((string) (Env::get('MAIL_ENCRYPTION', $port === 465 ? 'ssl' : 'tls') ?: 'tls'));
        $user = (string) Env::get('MAIL_USERNAME', '');
        $pass = (string) Env::get('MAIL_PASSWORD', '');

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
                'Content-Type: text/plain; charset=UTF-8',
                'Content-Transfer-Encoding: 8bit',
                'X-Mailer: MashPOS',
            ];
            $text = str_replace(["\r\n", "\r"], "\n", $body);
            $text = preg_replace('/^\./m', '..', $text) ?? $text;
            $ok = $cmd(implode("\r\n", $headers) . "\r\n\r\n" . str_replace("\n", "\r\n", $text) . "\r\n.", [250]);
        }
        @fwrite($fp, "QUIT\r\n");
        fclose($fp);
        return $ok;
    }
}
