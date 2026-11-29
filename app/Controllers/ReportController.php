<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Models\Invoice;
use App\Models\SalesReport;
use App\Models\Salesman;
use App\Services\OrganizationService;
use App\Services\XlsxWriter;

/**
 * Reporting: each salesman's datasheet of invoices.
 * View, search, print and download only; nothing can be changed here.
 */
final class ReportController
{
    public function index(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        [$from, $to] = $this->range($request);
        $salesmanId = (int) $request->string('salesman');
        $salesman = $salesmanId > 0 ? SalesReport::salesman((int) $org['id'], $salesmanId) : null;

        $rows = $salesman ? SalesReport::invoices((int) $org['id'], (int) $salesman['id'], $from, $to) : [];

        View::render('reports/index', [
            'title' => $salesman ? $salesman['name'] . ' · Reporting' : 'Reporting',
            'user' => $user,
            'organization' => $org,
            'displayName' => OrganizationService::displayName($org),
            'salesmen' => Salesman::options((int) $org['id'], $salesman ? (int) $salesman['id'] : null),
            'salesman' => $salesman,
            'rows' => $rows,
            'totals' => SalesReport::totals($rows),
            'from' => $from,
            'to' => $to,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'href' => url('/dashboard')],
                ['label' => 'Reporting'],
            ],
        ]);
    }

    /** Details of one invoice for the box under the table (JSON). */
    public function invoice(Request $request): void
    {
        Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $invoice = Invoice::find((int) $org['id'], (int) $request->string('id'));
        if (!$invoice) {
            $this->json(['ok' => false, 'error' => 'Invoice not found.'], 404);
        }

        $items = [];
        foreach ($invoice['items'] as $item) {
            $items[] = [
                'description' => $item['description'],
                'quantity' => fmt_qty($item['quantity']),
                'unit_price' => fmt_money($item['unit_price']),
                'total' => fmt_money($item['taxable_amount']),
            ];
        }

        $this->json([
            'ok' => true,
            'id' => (int) $invoice['id'],
            'company' => $invoice['customer_name'],
            'invoice_number' => $invoice['invoice_number'],
            'date' => $invoice['invoice_date'],
            'day' => date('D', strtotime($invoice['invoice_date'])),
            'subtotal' => fmt_money($invoice['subtotal']),
            'discount' => (float) $invoice['discount_amount'] > 0 ? fmt_money($invoice['discount_amount']) : null,
            'vat' => fmt_money($invoice['vat_total']),
            'total' => fmt_money($invoice['total']),
            'items' => $items,
            'print_url' => url('/invoices/view?id=' . (int) $invoice['id'] . '&print=1'),
            'pdf_url' => url('/invoices/view?id=' . (int) $invoice['id'] . '&pdf=1'),
        ]);
    }

    /** The salesman's datasheet for the chosen dates as an Excel file (CSV if the zip extension is missing). */
    public function export(Request $request): void
    {
        Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        [$from, $to] = $this->range($request);
        $salesman = SalesReport::salesman((int) $org['id'], (int) $request->string('salesman'));
        if (!$salesman) {
            Session::toast('error', 'Salesman not found.');
            redirect('/reports');
        }

        $rows = SalesReport::invoices((int) $org['id'], (int) $salesman['id'], $from, $to);
        $totals = SalesReport::totals($rows);

        $headers = ['Salesman', 'Day', 'Date', 'Company', 'Invoice No', 'Sub Total', 'VAT', 'Total'];
        $data = [];
        foreach ($rows as $row) {
            $data[] = [$salesman['name'], $row['day'], $row['date'], $row['company'], $row['invoice_number'], $row['subtotal'], $row['vat'], $row['total']];
        }
        $totalRow = ['Total', '', '', $totals['count'] . ' invoices', '', $totals['subtotal'], $totals['vat'], $totals['total']];

        $base = 'datasheet-' . preg_replace('/[^A-Za-z0-9]+/', '-', trim($salesman['name'])) . '-' . $from . '-to-' . $to;
        $base = trim($base, '-');

        if (class_exists(\ZipArchive::class)) {
            $file = XlsxWriter::build($salesman['name'], $headers, $data, $totalRow);
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $base . '.xlsx"');
            header('Content-Length: ' . strlen($file));
            header('Cache-Control: no-store');
            echo $file;
            exit;
        }

        // Fallback: CSV with a BOM so Excel shows Arabic names correctly.
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $base . '.csv"');
        header('Cache-Control: no-store');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $headers);
        foreach ($data as $line) {
            fputcsv($out, array_map(static fn ($v) => is_float($v) ? number_format($v, 2, '.', '') : $v, $line));
        }
        fputcsv($out, array_map(static fn ($v) => is_float($v) ? number_format($v, 2, '.', '') : $v, $totalRow));
        fclose($out);
        exit;
    }

    /** Date range from the query string; the current month when missing or invalid. */
    private function range(Request $request): array
    {
        $valid = static function (string $d): bool {
            $p = \DateTime::createFromFormat('Y-m-d', $d);
            return $p !== false && $p->format('Y-m-d') === $d;
        };
        $from = $request->string('from');
        $to = $request->string('to');
        if (!$valid($from) || !$valid($to)) {
            return [date('Y-m-01'), date('Y-m-t')];
        }
        return $from <= $to ? [$from, $to] : [$to, $from];
    }

    private function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /** Period of the VAT report: a quarter of a year (default: this quarter) or two dates. */
    private function vatPeriod(Request $request): array
    {
        $year = (int) $request->string('year') ?: (int) date('Y');
        $q = (int) $request->string('q');
        $f = $request->string('from');
        $t = $request->string('to');
        $ok = static fn (string $d): bool => (bool) \DateTime::createFromFormat('!Y-m-d', $d);
        if ($q === 0 && $ok($f) && $ok($t)) {
            return [min($f, $t), max($f, $t), $year, 0];
        }
        $q = $q >= 1 && $q <= 4 ? $q : (int) ceil((int) date('n') / 3);
        [$from, $to] = \App\Services\VatReport::quarter($year, $q);
        return [$from, $to, $year, $q];
    }

    public function vat(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        [$from, $to, $year, $q] = $this->vatPeriod($request);
        $who = $request->string('who');
        $drafts = $request->string('drafts', '1') !== '0';
        $rows = \App\Services\VatReport::rows((int) $org['id'], $from, $to, $who, $drafts);
        View::render('reports/vat', [
            'title' => 'VAT report',
            'user' => $user,
            'organization' => $org,
            'rows' => $rows,
            'totals' => \App\Services\VatReport::totals($rows),
            'purchases' => \App\Models\PurchaseInvoice::totals((int) $org['id'], $from, $to),
            'from' => $from, 'to' => $to, 'year' => $year, 'q' => $q, 'who' => $who, 'drafts' => $drafts,
            'salesmen' => \App\Models\Salesman::everyone((int) $org['id']),
            'printView' => $request->string('print') === '1',
            'breadcrumbs' => [['label' => 'Reporting', 'href' => url('/reports')], ['label' => 'VAT report']],
        ], $request->string('print') === '1' ? null : 'layouts/app');
    }

    /** Excel (CSV, opens in Excel with Arabic text) of the VAT report: every document and the totals. */
    public function vatExport(Request $request): void
    {
        Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        [$from, $to] = $this->vatPeriod($request);
        $rows = \App\Services\VatReport::rows((int) $org['id'], $from, $to, $request->string('who'), $request->string('drafts', '1') !== '0');
        $t = \App\Services\VatReport::totals($rows);
        $d = static fn (?string $v): string => $v ? date('d-m-Y', strtotime($v)) : '';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="VAT-report-' . $d($from) . '-to-' . $d($to) . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['VAT report', $d($from) . ' to ' . $d($to)]);
        fputcsv($out, []);
        fputcsv($out, ['Date', 'Number', 'Type', 'Status', 'Customer', 'Customer VAT', 'Salesman', 'Taxable amount', 'VAT', 'Total', 'Payment', 'Received on', 'Method']);
        foreach ($rows as $r) {
            $sign = $r['document_type'] === 'credit_note' ? -1 : 1;
            $kind = ['credit_note' => 'Credit note', 'debit_note' => 'Debit note'][$r['document_type']] ?? (ucfirst((string) $r['invoice_type']) . ' invoice');
            fputcsv($out, [
                $d($r['invoice_date']), $r['invoice_number'] ?: 'Draft #' . $r['id'], $kind, ucfirst((string) $r['status']), $r['customer'], $r['customer_vat'],
                $r['salesman_name'] ?: 'Myself', number_format($sign * ((float) $r['subtotal'] - (float) $r['discount_amount']), 2, '.', ''),
                number_format($sign * (float) $r['vat_total'], 2, '.', ''), number_format($sign * (float) $r['total'], 2, '.', ''),
                $r['document_type'] === 'invoice' ? ($r['payment_status'] === 'paid' ? 'Received' : 'Not received') : '',
                $r['payment_status'] === 'paid' ? $d($r['paid_at']) : '', $r['payment_status'] === 'paid' ? ($r['payment_method'] === 'bank' ? 'Bank transfer' : 'Cash') : '',
            ]);
        }
        fputcsv($out, []);
        fputcsv($out, ['Invoices', $t['invoices'], 'Credit notes', $t['credit_notes'], 'Debit notes', $t['debit_notes']]);
        fputcsv($out, ['Total taxable amount', number_format($t['taxable'], 2, '.', '')]);
        fputcsv($out, ['Total VAT', number_format($t['vat'], 2, '.', '')]);
        fputcsv($out, ['Total with VAT', number_format($t['total'], 2, '.', '')]);
        $pu = \App\Models\PurchaseInvoice::totals((int) $org['id'], $from, $to);
        fputcsv($out, ['Purchases (input VAT)', $pu['count'], 'Before VAT', number_format($pu['taxable'], 2, '.', ''), 'VAT', number_format($pu['vat'], 2, '.', '')]);
        fputcsv($out, ['Net VAT to pay (sales VAT - purchases VAT)', number_format($t['vat'] - $pu['vat'], 2, '.', '')]);
        fputcsv($out, ['Payments received', $t['received'], number_format($t['received_total'], 2, '.', '')]);
        fputcsv($out, ['  Cash', $t['cash'], number_format($t['cash_total'], 2, '.', '')]);
        fputcsv($out, ['  Bank transfer', $t['bank'], number_format($t['bank_total'], 2, '.', '')]);
        fputcsv($out, ['Not received', $t['not_received'], number_format($t['not_received_total'], 2, '.', '')]);
        fclose($out);
        exit;
    }
}
