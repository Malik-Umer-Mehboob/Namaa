<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Core\Uploader;
use App\Core\View;
use App\Models\AuditLog;

/** Settings → Contract footer: bank details, bank logo, QR code and contact lines printed on contract papers. */
final class ContractFooterController
{
    public const TEXT = [
        'footer_beneficiary' => 190, 'footer_bank_name' => 120, 'footer_account_no' => 60, 'footer_iban' => 40,
        'footer_note' => 255, 'contact_phone' => 30, 'footer_phone2' => 30, 'contact_email' => 191, 'footer_website' => 191,
    ];

    public function edit(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        View::render('settings/contract_footer', [
            'title' => 'Contract footer',
            'user' => $user,
            'organization' => $org,
            'breadcrumbs' => [['label' => 'Settings', 'href' => url('/settings')], ['label' => 'Contract footer']],
        ]);
    }

    public function update(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $orgId = (int) $org['id'];
        $set = [];
        $params = [];
        foreach (self::TEXT as $col => $max) {
            $v = mb_substr(trim($request->string($col)), 0, $max);
            if ($col === 'contact_email' && $v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
                Session::toast('error', 'Enter a valid email address.');
                redirect('/settings/contract-footer');
            }
            if ($col === 'footer_website' && $v !== '' && !preg_match('#^https?://#i', $v)) {
                $v = 'https://' . $v;
            }
            if ($col === 'footer_iban') {
                $v = strtoupper(str_replace(' ', '', $v));
            }
            $set[] = "$col = ?";
            $params[] = $v !== '' ? $v : null;
        }
        // Images: bank logo and QR code (uploaded, or removed with the tick box).
        foreach (['bank_logo' => 'Bank logo', 'footer_qr' => 'QR code'] as $key => $label) {
            $file = $request->file($key);
            if ($request->string('remove_' . $key) === '1') {
                Uploader::deleteStamp($org[$key . '_path'] ?? null);
                $set[] = "{$key}_path = NULL, {$key}_mime = NULL";
            } elseif ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $stored = Uploader::storeStamp($file, $orgId);
                if (!$stored['ok']) {
                    Session::toast('error', $label . ': ' . $stored['error']);
                    redirect('/settings/contract-footer');
                }
                Uploader::deleteStamp($org[$key . '_path'] ?? null);
                $set[] = "{$key}_path = ?, {$key}_mime = ?";
                array_push($params, $stored['path'], $stored['mime']);
            }
        }
        $params[] = $orgId;
        Database::pdo()->prepare('UPDATE organizations SET ' . implode(', ', $set) . ', updated_at = NOW() WHERE id = ?')->execute($params);
        AuditLog::record($orgId, (int) $user['id'], 'organization.contract_footer', [], $request->ip);
        Session::toast('success', 'Contract footer saved.');
        redirect('/settings/contract-footer');
    }
}
