<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Models\AuditLog;
use App\Models\CashVoucher;
use App\Models\Salesman;

/** Cash vouchers: record money received (cash / cheque / bank), print the receipt voucher. */
final class CashVoucherController
{
    public function index(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $search = trim(mb_substr($request->string('q'), 0, 60));
        $editing = (int) $request->string('edit') > 0 ? CashVoucher::find((int) $org['id'], (int) $request->string('edit')) : null;
        $pdo = Database::pdo();
        $cust = $pdo->prepare('SELECT contact_name FROM customers WHERE organization_id = ? AND deleted_at IS NULL ORDER BY contact_name LIMIT 500');
        $cust->execute([(int) $org['id']]);
        $inv = $pdo->prepare("SELECT invoice_number FROM invoices WHERE organization_id = ? AND deleted_at IS NULL AND document_type = 'invoice' AND invoice_number IS NOT NULL ORDER BY id DESC LIMIT 300");
        $inv->execute([(int) $org['id']]);
        View::render('cash/index', [
            'title' => 'Cash vouchers',
            'user' => $user,
            'organization' => $org,
            'vouchers' => CashVoucher::all((int) $org['id'], $search),
            'search' => $search,
            'editing' => $editing,
            'salesmen' => Salesman::options((int) $org['id'], $editing ? (int) ($editing['salesman_id'] ?? 0) : 0),
            'customers' => array_column($cust->fetchAll(), 'contact_name'),
            'invoiceNumbers' => array_column($inv->fetchAll(), 'invoice_number'),
            'saved' => (int) $request->string('saved'),
            'breadcrumbs' => [['label' => 'Cash vouchers']],
        ]);
    }

    public function store(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $id = (int) $request->string('id');
        $existing = $id > 0 ? CashVoucher::find((int) $org['id'], $id) : null;
        $in = [];
        foreach (['voucher_date', 'received_from', 'amount', 'method', 'cheque_number', 'bank_name', 'purpose', 'salesman_id', 'invoice_number'] as $k) {
            $in[$k] = $request->string($k);
        }
        $res = CashVoucher::save((int) $org['id'], (int) $user['id'], $in, $existing);
        if (!$res['ok']) {
            Session::flashErrors($res['errors'], $in);
            Session::toast('error', 'Please check the highlighted fields.');
            redirect('/cash-vouchers' . ($existing ? '?edit=' . $id : ''));
        }
        AuditLog::record((int) $org['id'], (int) $user['id'], $existing ? 'cash_voucher.updated' : 'cash_voucher.created', ['id' => $res['id']], $request->ip);
        Session::toast('success', $existing ? 'Cash voucher updated.' : 'Cash voucher saved.' . ($in['invoice_number'] !== '' ? ' Invoice ' . $in['invoice_number'] . ' is marked as payment received.' : ''));
        redirect('/cash-vouchers?saved=' . (int) $res['id']);
    }

    public function voucher(Request $request): void
    {
        Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $v = CashVoucher::find((int) $org['id'], (int) $request->string('id'));
        if (!$v) {
            Session::toast('error', 'Voucher not found.');
            redirect('/cash-vouchers');
        }
        View::render('cash/voucher', [
            'organization' => $org,
            'v' => $v,
            'isPdf' => $request->string('pdf') === '1',
        ], null);
    }
}
