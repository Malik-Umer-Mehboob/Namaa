<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\View;
use App\Models\ContractLedger;
use App\Models\Salesman;

/**
 * Statement of account of a salesman for any dates: his contract papers (company, number, duration,
 * dates, price, paid / unpaid with cash or bank) or his invoices, with totals. Print / PDF and Excel.
 */
final class StatementController
{
    public function contracts(Request $request): void
    {
        $this->page($request, 'contracts');
    }

    public function invoices(Request $request): void
    {
        $this->page($request, 'invoices');
    }

    private function filters(Request $request): array
    {
        $ok = static fn (string $d): bool => (bool) \DateTime::createFromFormat('!Y-m-d', $d);
        $from = $request->string('from');
        $to = $request->string('to');
        if (!$ok($from) || !$ok($to)) {
            $from = date('Y-m-01');
            $to = date('Y-m-d');
        }
        return [min($from, $to), max($from, $to), (int) $request->string('salesman')];
    }

    private function rows(string $kind, int $orgId, int $salesmanId, string $from, string $to): array
    {
        if ($salesmanId <= 0) {
            return [];
        }
        $pdo = Database::pdo();
        if ($kind === 'contracts') {
            $st = $pdo->prepare("SELECT c.id, c.contract_number, c.customer_name, c.duration_years, c.created_at, c.start_date, c.end_date,
                        c.salesman_price, c.amount, c.payment_status, c.paid_at, c.payment_method, s.contract_price AS current_price
                 FROM contracts c JOIN salesmen s ON s.id = c.salesman_id
                 WHERE c.organization_id = ? AND c.salesman_id = ? AND c.deleted_at IS NULL AND DATE(c.created_at) BETWEEN ? AND ?
                 ORDER BY c.created_at, c.id");
        } else {
            $st = $pdo->prepare("SELECT i.id, COALESCE(i.invoice_number, CONCAT('Draft #', i.id)) AS number, i.invoice_date, i.status, i.vat_total, i.total,
                        i.payment_status, i.paid_at, i.payment_method, COALESCE(cu.contact_name, i.customer_name) AS customer
                 FROM invoices i LEFT JOIN customers cu ON cu.id = i.customer_id
                 WHERE i.organization_id = ? AND i.salesman_id = ? AND i.deleted_at IS NULL AND i.document_type = 'invoice'
                   AND i.status IN ('issued', 'draft') AND i.invoice_date BETWEEN ? AND ?
                 ORDER BY i.invoice_date, i.id");
        }
        $st->execute([$orgId, $salesmanId, $from, $to]);
        return $st->fetchAll();
    }

    /** Row amount, paid flag, and totals (count, total, paid, unpaid, cash, bank). */
    private function totals(string $kind, array &$rows): array
    {
        $t = ['count' => count($rows), 'total' => 0.0, 'paid' => 0.0, 'unpaid' => 0.0, 'cash' => 0.0, 'bank' => 0.0, 'vat' => 0.0];
        foreach ($rows as &$r) {
            $r['_amount'] = $kind === 'contracts' ? (float) (ContractLedger::amount($r) ?? 0) : (float) $r['total'];
            $r['_paid'] = $r['payment_status'] === 'paid';
            $t['total'] += $r['_amount'];
            $t['vat'] += (float) ($r['vat_total'] ?? 0);
            if ($r['_paid']) {
                $t['paid'] += $r['_amount'];
                $t[$r['payment_method'] === 'bank' ? 'bank' : 'cash'] += $r['_amount'];
            } else {
                $t['unpaid'] += $r['_amount'];
            }
        }
        unset($r);
        return $t;
    }

    private function page(Request $request, string $kind): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        [$from, $to, $sid] = $this->filters($request);
        $salesmen = Salesman::everyone((int) $org['id']);
        $salesman = null;
        foreach ($salesmen as $s) {
            if ((int) $s['id'] === $sid) {
                $salesman = $s;
            }
        }
        $rows = $salesman ? $this->rows($kind, (int) $org['id'], $sid, $from, $to) : [];
        $totals = $this->totals($kind, $rows);
        $label = $kind === 'contracts' ? 'Contract statement of account' : 'Invoice statement of account';

        if ($request->string('export') === '1' && $salesman) {
            $this->csv($kind, $salesman, $rows, $totals, $from, $to);
        }
        $print = $request->string('print') === '1';
        View::render('reports/statement', [
            'title' => $label,
            'user' => $user,
            'organization' => $org,
            'kind' => $kind,
            'label' => $label,
            'salesmen' => $salesmen,
            'salesman' => $salesman,
            'rows' => $rows,
            'totals' => $totals,
            'from' => $from,
            'to' => $to,
            'printView' => $print,
            'breadcrumbs' => [['label' => 'Reporting', 'href' => url('/reports')], ['label' => $label]],
        ], $print ? null : 'layouts/app');
    }

    private function csv(string $kind, array $salesman, array $rows, array $t, string $from, string $to): never
    {
        $d = static fn (?string $v): string => $v ? date('d-m-Y', strtotime($v)) : '';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="Statement-' . ($kind === 'contracts' ? 'contracts' : 'invoices') . '-' . preg_replace('/[^A-Za-z0-9]+/', '-', (string) $salesman['name']) . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Statement of account', $kind === 'contracts' ? 'Contract papers' : 'Invoices', (string) $salesman['name'], $d($from) . ' to ' . $d($to)]);
        fputcsv($out, []);
        if ($kind === 'contracts') {
            fputcsv($out, ['#', 'Company', 'Contract number', 'Duration (years)', 'Made on', 'Expires on', 'Price', 'Status', 'Paid on', 'Paid by']);
            foreach ($rows as $i => $r) {
                fputcsv($out, [$i + 1, $r['customer_name'], $r['contract_number'], (int) $r['duration_years'], $d($r['created_at']), $d($r['end_date']),
                    number_format($r['_amount'], 2, '.', ''), $r['_paid'] ? 'Paid' : 'Unpaid', $r['_paid'] ? $d($r['paid_at']) : '', $r['_paid'] ? ($r['payment_method'] === 'bank' ? 'Bank' : 'Cash') : '']);
            }
        } else {
            fputcsv($out, ['#', 'Invoice', 'Customer', 'Date', 'Status', 'VAT', 'Total', 'Payment', 'Received on', 'Received by']);
            foreach ($rows as $i => $r) {
                fputcsv($out, [$i + 1, $r['number'], $r['customer'], $d($r['invoice_date']), ucfirst((string) $r['status']), number_format((float) $r['vat_total'], 2, '.', ''),
                    number_format($r['_amount'], 2, '.', ''), $r['_paid'] ? 'Received' : 'Not received', $r['_paid'] ? $d($r['paid_at']) : '', $r['_paid'] ? ($r['payment_method'] === 'bank' ? 'Bank' : 'Cash') : '']);
            }
        }
        fputcsv($out, []);
        fputcsv($out, ['Total', $t['count'], number_format($t['total'], 2, '.', '')]);
        fputcsv($out, ['Paid', number_format($t['paid'], 2, '.', ''), 'Cash', number_format($t['cash'], 2, '.', ''), 'Bank', number_format($t['bank'], 2, '.', '')]);
        fputcsv($out, ['Unpaid', number_format($t['unpaid'], 2, '.', '')]);
        fclose($out);
        exit;
    }
}
