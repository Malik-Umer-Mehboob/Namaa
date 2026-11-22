<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Models\AuditLog;
use App\Models\InvoiceLedger;

/** Invoices → Commission rules and Invoice ledger. */
final class InvoiceLedgerController
{
    public function rules(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $search = mb_substr($request->string('q'), 0, 100);
        View::render('invoices/rules', [
            'title' => 'Salesman invoice rules',
            'user' => $user,
            'organization' => $org,
            'salesmen' => InvoiceLedger::rules((int) $org['id'], $search),
            'search' => $search,
            'breadcrumbs' => [
                ['label' => 'Invoices', 'href' => url('/invoices')],
                ['label' => 'Salesman invoice rules'],
            ],
        ]);
    }

    public function saveRule(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $id = (int) $request->string('salesman_id');
        $vals = [];
        foreach (['subtotal_pct', 'vat_pct', 'total_pct'] as $f) {
            $raw = str_replace([',', ' ', '%'], '', $request->string($f));
            $raw = $raw === '' ? '0' : $raw;
            if (!preg_match('/^\d{1,3}(\.\d{1,3})?$/', $raw) || (float) $raw > 100) {
                Session::toast('error', 'Use percentages from 0 to 100, e.g. 2, 15 or 100.');
                redirect('/invoices/rules');
            }
            $vals[$f] = (float) $raw;
        }
        // VAT share: only none, 50%, 75% or 100% of the VAT amount.
        if ($request->string('vat_pct') === '' || !in_array((int) $vals['vat_pct'], [0, 50, 75, 100], true) || (float) (int) $vals['vat_pct'] !== $vals['vat_pct']) {
            Session::toast('error', 'For VAT choose None, 50%, 75% or 100% of the VAT amount.');
            redirect('/invoices/rules');
        }
        if (!InvoiceLedger::setRule((int) $org['id'], $id, $vals['subtotal_pct'], $vals['vat_pct'], $vals['total_pct'], (int) $user['id'])) {
            Session::toast('error', 'Salesman not found.');
            redirect('/invoices/rules');
        }
        AuditLog::record((int) $org['id'], (int) $user['id'], 'salesman.invoice_rule', ['salesman_id' => $id] + $vals, $request->ip);
        Session::toast('success', 'Rule saved. New invoices of this salesman use: ' . InvoiceLedger::ruleText($vals['subtotal_pct'], $vals['vat_pct'], $vals['total_pct']) . '.');
        redirect('/invoices/rules');
    }

    public function ledger(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $month = $request->string('month', date('Y-m'));
        $month = $month === 'all' || preg_match('/^\d{4}-\d{2}$/', $month) ? $month : date('Y-m');
        $status = $request->string('status', 'all');
        $salesmen = InvoiceLedger::rules((int) $org['id'], '', true);   // deleted salesmen keep their ledger
        $selected = null;
        foreach ($salesmen as $s) {
            if ((int) $s['id'] === (int) $request->string('salesman')) {
                $selected = $s;
            }
        }
        $rows = $selected ? InvoiceLedger::invoices((int) $org['id'], (int) $selected['id'], $month === 'all' ? '' : $month, $status) : [];
        View::render('invoices/ledger', [
            'title' => 'Invoice ledger',
            'user' => $user,
            'organization' => $org,
            'salesmen' => $salesmen,
            'selected' => $selected,
            'rows' => $rows,
            'totals' => InvoiceLedger::totals($rows),
            'summary' => $selected ? [] : InvoiceLedger::summary((int) $org['id'], $month === 'all' ? '' : $month),
            'month' => $month,
            'status' => $status,
            'breadcrumbs' => [
                ['label' => 'Invoices', 'href' => url('/invoices')],
                ['label' => 'Invoice ledger'],
            ],
        ]);
    }

    public function payment(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $id = (int) $request->string('id');
        $status = $request->string('status') === 'paid' ? 'paid' : 'pending';
        if (InvoiceLedger::setPayment((int) $org['id'], $id, $status)) {
            AuditLog::record((int) $org['id'], (int) $user['id'], 'invoice.share_payment', ['invoice_id' => $id, 'status' => $status], $request->ip);
            Session::toast('success', $status === 'paid' ? 'Marked as paid.' : 'Marked as pending.');
        } else {
            Session::toast('error', 'Could not update: set the salesman rule first.');
        }
        $back = $request->string('back');
        redirect(str_starts_with($back, '/invoices/ledger') ? $back : '/invoices/ledger');
    }

    /** Refill tracking: refill invoices with their next refill date and days remaining. */
    public function refills(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $from = $request->string('from');
        $to = $request->string('to');
        $search = mb_substr($request->string('q'), 0, 100);
        $show = $request->string('show', 'open');
        $show = in_array($show, ['open', 'all', 'active', 'soon', 'expired', 'refilled'], true) ? $show : 'open';
        $all = \App\Models\RefillTracker::all((int) $org['id'], $from, $to, $search);
        $counts = ['active' => 0, 'soon' => 0, 'expired' => 0, 'refilled' => 0];
        foreach ($all as &$r) {
            $r['state'] = \App\Models\RefillTracker::status($r);
            $r['days'] = \App\Models\RefillTracker::daysLeft($r);
            $counts[$r['state']]++;
        }
        unset($r);
        $rows = array_values(array_filter($all, static fn (array $r): bool => $show === 'all'
            || ($show === 'open' ? $r['state'] !== 'refilled' : $r['state'] === $show)));
        View::render('invoices/refills', [
            'title' => 'Refill tracking',
            'user' => $user,
            'organization' => $org,
            'rows' => $rows,
            'counts' => $counts,
            'from' => $from,
            'to' => $to,
            'search' => $search,
            'show' => $show,
            'breadcrumbs' => [
                ['label' => 'Invoices', 'href' => url('/invoices')],
                ['label' => 'Refill tracking'],
            ],
        ]);
    }
}
