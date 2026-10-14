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
        $user = Auth::requireUser();
        $org = Auth::requireOrganization();
        if (!Organization::userBelongs((int) $org['id'], (int) $user['id'])) {
            http_response_code(403);
            echo 'Forbidden';
            return;
        }
        $path = (string) ($org['stamp_path'] ?? '');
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
        header('Content-Type: ' . ($org['stamp_mime'] ?: 'image/png'));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=3600');
        readfile($full);
        exit;
    }
}
