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
}
