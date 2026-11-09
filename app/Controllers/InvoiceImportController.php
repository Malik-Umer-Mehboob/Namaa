<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Models\AuditLog;
use App\Services\InvoiceImport;
use App\Services\SheetReader;

/** Invoices → Imported invoices: upload a Wafeq export, match columns, check, import. */
final class InvoiceImportController
{
    private const MAX_BYTES = 10485760; // 10 MB

    public function index(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $search = mb_substr($request->string('q'), 0, 100);
        $page = max(1, (int) $request->string('page', '1'));
        $list = InvoiceImport::list((int) $org['id'], $search, $page);
        View::render('invoices/imported', [
            'title' => 'Imported invoices',
            'user' => $user,
            'organization' => $org,
            'list' => $list,
            'batches' => InvoiceImport::batches((int) $org['id']),
            'search' => $search,
            'page' => $page,
            'pages' => max(1, (int) ceil($list['count'] / 25)),
            'breadcrumbs' => [['label' => 'Invoices', 'href' => url('/invoices')], ['label' => 'Imported invoices']],
        ]);
    }

    /** Step 1: the file is read and kept for a moment while the columns are matched. */
    public function upload(Request $request): void
    {
        Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $file = $request->file('file');
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            Session::toast('error', 'Choose a CSV or Excel file to upload.');
            redirect('/invoices/imported');
        }
        if ((int) $file['size'] > self::MAX_BYTES) {
            Session::toast('error', 'The file is larger than 10 MB.');
            redirect('/invoices/imported');
        }
        try {
            $sheet = SheetReader::read((string) $file['tmp_name'], (string) $file['name']);
        } catch (\Throwable $e) {
            Session::toast('error', $e->getMessage());
            redirect('/invoices/imported');
        }
        $token = bin2hex(random_bytes(16));
        $dir = STORAGE_PATH . '/imports';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $source = $request->string('source');
        file_put_contents($dir . '/' . $token . '.json', json_encode([
            'organization_id' => (int) $org['id'],
            'source' => array_key_exists($source, InvoiceImport::SOURCES) ? $source : 'other',
            'file_name' => basename((string) $file['name']),
            'headers' => $sheet['headers'],
            'rows' => $sheet['rows'],
            'created' => time(),
        ], JSON_UNESCAPED_UNICODE));
        redirect('/invoices/import/map?t=' . $token);
    }

    /** Step 2: match columns and see what will be imported. */
    public function map(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $token = $request->string('t');
        $data = $this->load($token, (int) $org['id']);
        $map = $this->mapping($request, $data['headers']);
        $prepared = InvoiceImport::prepare($data['rows'], $map);
        View::render('invoices/import_map', [
            'title' => 'Import invoices',
            'user' => $user,
            'organization' => $org,
            'token' => $token,
            'fileName' => $data['file_name'],
            'source' => InvoiceImport::SOURCES[$data['source'] ?? 'other'] ?? 'Other program',
            'headers' => $data['headers'],
            'totalRows' => count($data['rows']),
            'map' => $map,
            'missing' => array_keys(array_filter(InvoiceImport::FIELDS, static fn ($f, $k) => $f['required'] && $map[$k] === null, ARRAY_FILTER_USE_BOTH)),
            'prepared' => $prepared,
            'breadcrumbs' => [['label' => 'Imported invoices', 'href' => url('/invoices/imported')], ['label' => 'Import']],
        ]);
    }

    /** Step 3: import the rows that passed the checks. */
    public function run(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $token = $request->string('t');
        $data = $this->load($token, (int) $org['id']);
        $map = $this->mapping($request, $data['headers']);
        foreach (InvoiceImport::FIELDS as $k => $f) {
            if ($f['required'] && $map[$k] === null) {
                Session::toast('error', 'Choose the column for: ' . $f['label'] . '.');
                redirect('/invoices/import/map?t=' . $token);
            }
        }
        $prepared = InvoiceImport::prepare($data['rows'], $map);
        if (!$prepared['rows']) {
            Session::toast('error', 'No row can be imported. Check the columns.');
            redirect('/invoices/import/map?t=' . $token);
        }
        $result = InvoiceImport::run((int) $org['id'], (int) $user['id'], (string) ($data['source'] ?? 'other'), (string) $data['file_name'], $prepared['rows']);
        @unlink($this->path($token));
        AuditLog::record((int) $org['id'], (int) $user['id'], 'invoices.imported', $result + ['file' => $data['file_name']], $request->ip);
        Session::toast('success', sprintf('Imported %d invoices. Skipped %d already imported, %d rows with errors. New customers: %d.',
            $result['imported'], $result['skipped'], count($prepared['errors']), $result['customers']));
        redirect('/invoices/imported');
    }

    public function deleteBatch(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $id = (int) $request->string('id');
        if (InvoiceImport::deleteBatch((int) $org['id'], $id)) {
            AuditLog::record((int) $org['id'], (int) $user['id'], 'invoices.import_deleted', ['batch' => $id], $request->ip);
            Session::toast('success', 'The import was removed.');
        }
        redirect('/invoices/imported');
    }

    /** Many PDFs at once: each is matched to an imported invoice by the number in its file name. */
    public function uploadPdfs(Request $request): void
    {
        Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $files = $_FILES['pdfs'] ?? null;
        if (!is_array($files) || !is_array($files['name'] ?? null)) {
            Session::toast('error', 'Choose one or more PDF files.');
            redirect('/invoices/imported');
        }
        $saved = 0;
        $unmatched = [];
        foreach ($files['name'] as $i => $name) {
            if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || (int) $files['size'][$i] > self::MAX_BYTES) {
                $unmatched[] = (string) $name;
                continue;
            }
            $id = InvoiceImport::matchByFileName((int) $org['id'], (string) $name);
            if ($id === null || !InvoiceImport::attachPdf((int) $org['id'], $id, (string) $files['tmp_name'][$i])) {
                $unmatched[] = (string) $name;
                continue;
            }
            $saved++;
        }
        Session::toast($saved ? 'success' : 'error', sprintf('PDFs attached: %d.', $saved)
            . ($unmatched ? ' Not matched: ' . implode(', ', array_slice($unmatched, 0, 5)) . (count($unmatched) > 5 ? ' …' : '') . '. The file name must contain the invoice number.' : ''));
        redirect('/invoices/imported');
    }

    /** One PDF for one imported invoice (the upload button in its row). */
    public function uploadPdf(Request $request): void
    {
        Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $id = (int) $request->string('id');
        $file = $request->file('pdf');
        $ok = $file && ($file['error'] ?? 1) === UPLOAD_ERR_OK && (int) $file['size'] <= self::MAX_BYTES
            && InvoiceImport::find((int) $org['id'], $id) && InvoiceImport::attachPdf((int) $org['id'], $id, (string) $file['tmp_name']);
        Session::toast($ok ? 'success' : 'error', $ok ? 'PDF attached.' : 'Choose a PDF file (up to 10 MB).');
        redirect('/invoices/imported');
    }

    /** Opens the attached PDF in the browser. */
    public function pdf(Request $request): void
    {
        Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $inv = InvoiceImport::find((int) $org['id'], (int) $request->string('id'));
        $file = $inv ? InvoiceImport::pdfFile($inv) : null;
        if (!$file) {
            Session::toast('error', 'No PDF attached to this invoice.');
            redirect('/invoices/imported');
        }
        header('Content-Type: application/pdf');
        header('Content-Length: ' . filesize($file));
        header('Content-Disposition: inline; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $inv['external_number']) . '.pdf"');
        header('X-Content-Type-Options: nosniff');
        readfile($file);
        exit;
    }

    private function path(string $token): string
    {
        return STORAGE_PATH . '/imports/' . $token . '.json';
    }

    private function load(string $token, int $organizationId): array
    {
        $file = preg_match('/^[a-f0-9]{32}$/', $token) ? $this->path($token) : '';
        $data = $file !== '' && is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
        if (!is_array($data) || (int) ($data['organization_id'] ?? 0) !== $organizationId || time() - (int) ($data['created'] ?? 0) > 7200) {
            Session::toast('error', 'The uploaded file has expired. Upload it again.');
            redirect('/invoices/imported');
        }
        return $data;
    }

    /** Column choices from the form, or guessed from the header names. @return array<string,int|null> */
    private function mapping(Request $request, array $headers): array
    {
        $posted = $request->input('map');
        if (!is_array($posted)) {
            return InvoiceImport::guessMapping($headers);
        }
        $map = [];
        foreach (array_keys(InvoiceImport::FIELDS) as $k) {
            $v = (string) ($posted[$k] ?? '');
            $map[$k] = $v !== '' && ctype_digit($v) && (int) $v < count($headers) ? (int) $v : null;
        }
        return $map;
    }
}
