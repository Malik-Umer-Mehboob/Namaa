<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Models\AuditLog;
use App\Models\PurchaseInvoice;
use App\Models\Salesman;

/**
 * Purchase invoices. The form can be filled from a PDF, a photo, or a photo taken on a phone
 * through a short-lived link; the reading (PDF text, ZATCA QR, OCR) runs free in the browser.
 */
final class PurchaseController
{
    public function index(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $search = trim(mb_substr($request->string('q'), 0, 60));
        $rows = PurchaseInvoice::all((int) $org['id'], $search);
        View::render('purchases/index', [
            'title' => 'Purchase invoices',
            'user' => $user,
            'organization' => $org,
            'rows' => $rows,
            'search' => $search,
            'breadcrumbs' => [['label' => 'Purchase invoices']],
        ]);
    }

    public function form(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $id = (int) $request->string('id');
        $p = $id > 0 ? PurchaseInvoice::find((int) $org['id'], $id) : null;
        View::render('purchases/form', [
            'title' => $p ? 'Edit purchase invoice' : 'New purchase invoice',
            'user' => $user,
            'organization' => $org,
            'purchase' => $p,
            'salesmen' => Salesman::options((int) $org['id'], $p ? (int) ($p['salesman_id'] ?? 0) : 0),
            'breadcrumbs' => [['label' => 'Purchase invoices', 'href' => url('/purchases')], ['label' => $p ? 'Edit' : 'New']],
        ]);
    }

    public function store(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $id = (int) $request->string('id');
        $existing = $id > 0 ? PurchaseInvoice::find((int) $org['id'], $id) : null;
        $in = [];
        foreach (['supplier_name', 'supplier_vat', 'supplier_address', 'invoice_number', 'invoice_date', 'salesman_id', 'payment_method', 'notes'] as $k) {
            $in[$k] = $request->string($k);
        }
        $rows = is_array($_POST['items'] ?? null) ? array_values($_POST['items']) : [];
        // The original: a file chosen in the form, or the photo sent from the phone link.
        $file = null;
        if (!empty($_FILES['attachment']['tmp_name'])) {
            $file = PurchaseInvoice::storeFile($_FILES['attachment'], (int) $org['id']);
        } elseif (($scan = $request->string('scan_token')) !== '') {
            $file = $this->scanFile((int) $org['id'], $scan);
        }
        $res = PurchaseInvoice::save((int) $org['id'], (int) $user['id'], $in, $rows, $existing, $file);
        if (!$res['ok']) {
            Session::flashErrors($res['errors'], $in);
            Session::toast('error', reset($res['errors']) ?: 'Please check the highlighted fields.');
            redirect('/purchases/edit' . ($existing ? '?id=' . $id : ''));
        }
        AuditLog::record((int) $org['id'], (int) $user['id'], $existing ? 'purchase.updated' : 'purchase.created', ['id' => $res['id']], $request->ip);
        Session::toast('success', 'Purchase invoice saved.');
        redirect('/purchases');
    }

    public function delete(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $id = (int) $request->string('id');
        Database::pdo()->prepare('UPDATE purchase_invoices SET deleted_at = NOW() WHERE id = ? AND organization_id = ?')->execute([$id, (int) $org['id']]);
        AuditLog::record((int) $org['id'], (int) $user['id'], 'purchase.deleted', ['id' => $id], $request->ip);
        Session::toast('success', 'Purchase invoice removed.');
        redirect('/purchases');
    }

    /** The attached original (PDF / image) of a purchase invoice. */
    public function file(Request $request): void
    {
        Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $p = PurchaseInvoice::find((int) $org['id'], (int) $request->string('id'));
        $this->send($p['attachment_path'] ?? null, $p['attachment_mime'] ?? null);
    }

    // ---- Scan with phone ----

    /** Creates a 30-minute link the phone opens to send a photo. */
    public function scanLink(Request $request): void
    {
        Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $token = bin2hex(random_bytes(20));
        Database::pdo()->prepare('INSERT INTO purchase_scans (organization_id, token, expires_at, created_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE), NOW())')
            ->execute([(int) $org['id'], $token]);
        header('Content-Type: application/json');
        echo json_encode(['token' => $token, 'url' => url('/scan?t=' . $token)]);
        exit;
    }

    /** Desktop asks whether the phone has sent the photo yet. */
    public function scanStatus(Request $request): void
    {
        Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $st = Database::pdo()->prepare('SELECT file_path, expires_at > NOW() AS alive FROM purchase_scans WHERE token = ? AND organization_id = ?');
        $st->execute([$request->string('t'), (int) $org['id']]);
        $r = $st->fetch();
        header('Content-Type: application/json');
        echo json_encode(['ready' => $r && $r['file_path'] !== null, 'expired' => !$r || !(int) $r['alive'],
            'file' => $r && $r['file_path'] ? url('/purchases/scan-file?t=' . rawurlencode($request->string('t'))) : null]);
        exit;
    }

    public function scanFileGet(Request $request): void
    {
        Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $st = Database::pdo()->prepare('SELECT file_path, file_mime FROM purchase_scans WHERE token = ? AND organization_id = ?');
        $st->execute([$request->string('t'), (int) $org['id']]);
        $r = $st->fetch();
        $this->send($r['file_path'] ?? null, $r['file_mime'] ?? null);
    }

    /** Phone page (no sign-in; the link itself is the permission). */
    public function phonePage(Request $request): void
    {
        $scan = $this->liveScan($request->string('t'));
        View::render('purchases/phone', ['token' => $request->string('t'), 'valid' => $scan !== null, 'done' => $scan && $scan['file_path'] !== null], null);
    }

    public function phoneUpload(Request $request): void
    {
        $token = $request->string('t');
        $scan = $this->liveScan($token);
        header('Content-Type: application/json');
        if (!$scan) {
            echo json_encode(['ok' => false, 'error' => 'This link has expired. Make a new one on the computer.']);
            exit;
        }
        $file = !empty($_FILES['photo']['tmp_name']) ? PurchaseInvoice::storeFile($_FILES['photo'], (int) $scan['organization_id']) : null;
        if (!$file) {
            echo json_encode(['ok' => false, 'error' => 'Send a photo (JPG / PNG) or a PDF, up to 10 MB.']);
            exit;
        }
        Database::pdo()->prepare('UPDATE purchase_scans SET file_path = ?, file_mime = ? WHERE id = ?')->execute([$file['path'], $file['mime'], (int) $scan['id']]);
        echo json_encode(['ok' => true]);
        exit;
    }

    private function liveScan(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{40}$/', $token)) {
            return null;
        }
        $st = Database::pdo()->prepare('SELECT * FROM purchase_scans WHERE token = ? AND expires_at > NOW()');
        $st->execute([$token]);
        return $st->fetch() ?: null;
    }

    private function scanFile(int $orgId, string $token): ?array
    {
        $st = Database::pdo()->prepare('SELECT file_path, file_mime FROM purchase_scans WHERE token = ? AND organization_id = ? AND file_path IS NOT NULL');
        $st->execute([$token, $orgId]);
        $r = $st->fetch();
        return $r ? ['path' => $r['file_path'], 'mime' => $r['file_mime']] : null;
    }

    private function send(?string $path, ?string $mime): never
    {
        $full = $path ? BASE_PATH . '/storage/uploads/' . $path : '';
        if ($path === null || !preg_match('#^purchases/\d+/[a-f0-9]{24}\.(pdf|jpg|png|webp)$#', $path) || !is_file($full)) {
            http_response_code(404);
            exit;
        }
        header('Content-Type: ' . ($mime ?: 'application/octet-stream'));
        header('Content-Length: ' . filesize($full));
        header('Cache-Control: private, max-age=600');
        readfile($full);
        exit;
    }
}
