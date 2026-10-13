<?php

declare(strict_types=1);

namespace App\Core;

final class Mailer
{
    public static function send(string $to, string $subject, string $body): bool
    {
        $from = Env::get('MAIL_FROM_ADDRESS', 'noreply@localhost') ?: 'noreply@localhost';
        $name = Env::get('MAIL_FROM_NAME', 'Mash POS') ?: 'Mash POS';
        $headers = [
            'From: ' . $name . ' <' . $from . '>',
            'Reply-To: ' . $from,
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'X-Mailer: MashPOS',
        ];
        $sent = @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, implode("\r\n", $headers));

        $logDir = STORAGE_PATH . '/logs';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        $line = sprintf("[%s] to=%s subject=%s sent=%s\n%s\n\n", date('c'), $to, $subject, $sent ? '1' : '0', $body);
        file_put_contents($logDir . '/mail.log', $line, FILE_APPEND | LOCK_EX);

        return $sent;
    }
}
