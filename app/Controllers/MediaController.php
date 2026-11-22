<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Models\Organization;

final class MediaController
{
    public function logo(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireOrganization();
        if (!Organization::userBelongs((int) $org['id'], (int) $user['id'])) {
            http_response_code(403);
            echo 'Forbidden';
            return;
        }
        $path = (string) ($org['logo_path'] ?? '');
        if ($path === '' || str_contains($path, '..')) {
            http_response_code(404);
            echo 'Not found';
            return;
        }
        $full = STORAGE_PATH . '/uploads/logos/' . $path;
        if (!is_file($full)) {
            http_response_code(404);
            echo 'Not found';
            return;
        }
        $mime = $org['logo_mime'] ?: 'image/jpeg';
        header('Content-Type: ' . $mime);
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=3600');
        readfile($full);
        exit;
    }

    public function stamp(Request $request): void
    {
        $this->sendStamp('stamp_path', 'stamp_mime');
    }

    /** The stamp printed on invoices. */
    public function invoiceStamp(Request $request): void
    {
        $this->sendStamp('invoice_stamp_path', 'invoice_stamp_mime');
    }

    public function contractStamp(Request $request): void
    {
        $this->sendStamp('contract_stamp_path', 'contract_stamp_mime');
    }

    /** Bank logo printed in the contract footer. */
    public function memoStamp(Request $request): void
    {
        $this->sendStamp('memo_stamp_path', 'memo_stamp_mime');
    }

    public function bankLogo(Request $request): void
    {
        $this->sendStamp('bank_logo_path', 'bank_logo_mime');
    }

    /** QR code uploaded for the contract footer (location, website…). */
    public function footerQr(Request $request): void
    {
        $this->sendStamp('footer_qr_path', 'footer_qr_mime');
    }

    private function sendStamp(string $pathColumn, string $mimeColumn): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireOrganization();
        if (!Organization::userBelongs((int) $org['id'], (int) $user['id'])) {
            http_response_code(403);
            echo 'Forbidden';
            return;
        }
        $path = (string) ($org[$pathColumn] ?? '');
        if ($path === '' || str_contains($path, '..')) {
            http_response_code(404);
            echo 'Not found';
            return;
        }
        $full = STORAGE_PATH . '/uploads/stamps/' . $path;
        if (!is_file($full)) {
            http_response_code(404);
            echo 'Not found';
            return;
        }
        header('Content-Type: ' . (($org[$mimeColumn] ?? '') ?: 'image/png'));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=3600');
        readfile($full);
        exit;
    }
}
