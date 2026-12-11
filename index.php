<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Core\Request;
use App\Core\Router;
use App\Controllers\CustomerController;
use App\Controllers\DashboardController;
use App\Controllers\HomeController;
use App\Controllers\InvoiceController;
use App\Controllers\LoginController;
use App\Controllers\LogoutController;
use App\Controllers\MediaController;
use App\Controllers\OrganizationController;
use App\Controllers\PasswordResetController;
use App\Controllers\QuotationController;
use App\Controllers\ReportController;
use App\Controllers\ProfileController;
use App\Controllers\RegisterController;
use App\Controllers\SalesmanController;
use App\Controllers\SettingsController;
use App\Controllers\ZatcaController;
use App\Controllers\AdminController;
use App\Controllers\AdminEmailController;
use App\Controllers\ContractController;
use App\Controllers\InvoiceLedgerController;
use App\Controllers\LocaleController;
use App\Controllers\DeliveryNoteController;
use App\Controllers\InvoiceImportController;
use App\Controllers\ContractFooterController;
use App\Controllers\BillingController;
use App\Controllers\ItemController;
use App\Controllers\MemoBookController;
use App\Controllers\LandingController;
use App\Controllers\CashVoucherController;
use App\Controllers\LetterController;
use App\Controllers\ShareController;
use App\Controllers\StatementController;
use App\Controllers\PurchaseController;
use App\Controllers\SiteApiController;
use App\Controllers\AdminPaymentController;

$router = new Router();

// Public website: the domain opens on the landing page; Sign in leads into the software.
$router->get('/', [LandingController::class, 'home']);
$router->get('/terms', [LandingController::class, 'terms']);
$router->get('/privacy', [LandingController::class, 'privacy']);
$router->get('/refund', [LandingController::class, 'refund']);
$router->get('/register', [RegisterController::class, 'show']);
$router->post('/register', [RegisterController::class, 'store']);
$router->get('/login', [LoginController::class, 'show']);
$router->post('/login', [LoginController::class, 'store']);
$router->post('/logout', [LogoutController::class, 'store']);
$router->get('/forgot-password', [PasswordResetController::class, 'requestForm']);
$router->post('/forgot-password', [PasswordResetController::class, 'sendLink']);
$router->get('/reset-password', [PasswordResetController::class, 'resetForm']);
$router->post('/reset-password', [PasswordResetController::class, 'reset']);

$router->get('/dashboard', [DashboardController::class, 'index']);
$router->get('/customers', [CustomerController::class, 'index']);
$router->get('/customers/create', [CustomerController::class, 'create']);
$router->post('/customers', [CustomerController::class, 'store']);
$router->get('/customers/edit', [CustomerController::class, 'edit']);
$router->post('/customers/update', [CustomerController::class, 'update']);
$router->post('/customers/delete', [CustomerController::class, 'delete']);
$router->get('/salesmen', [SalesmanController::class, 'index']);
$router->post('/salesmen', [SalesmanController::class, 'store']);
$router->post('/salesmen/update', [SalesmanController::class, 'update']);
$router->post('/salesmen/delete', [SalesmanController::class, 'delete']);
$router->post('/salesmen/status', [SalesmanController::class, 'status']);
$router->post('/salesmen/quick', [SalesmanController::class, 'quick']);
$router->get('/quotations', [QuotationController::class, 'index']);
$router->get('/purchase-orders', [QuotationController::class, 'purchaseOrders']);
$router->get('/proforma-invoices', [QuotationController::class, 'proformas']);
$router->post('/quotations/convert', [QuotationController::class, 'convert']);
$router->get('/quotations/create', [QuotationController::class, 'create']);
$router->post('/quotations', [QuotationController::class, 'store']);
$router->get('/quotations/edit', [QuotationController::class, 'edit']);
$router->post('/quotations/update', [QuotationController::class, 'update']);
$router->post('/quotations/delete', [QuotationController::class, 'delete']);
$router->get('/quotations/view', [QuotationController::class, 'show']);
$router->get('/contracts/content', [ContractController::class, 'content']);
$router->post('/contracts/content', [ContractController::class, 'store']);
$router->post('/contracts/content/update', [ContractController::class, 'update']);
$router->post('/contracts/content/delete', [ContractController::class, 'delete']);
$router->get('/contracts/papers', [ContractController::class, 'papers']);
$router->get('/contracts/create', [ContractController::class, 'create']);
$router->post('/contracts', [ContractController::class, 'storeContract']);
$router->get('/contracts/edit', [ContractController::class, 'edit']);
$router->post('/contracts/update', [ContractController::class, 'updateContract']);
$router->post('/contracts/delete', [ContractController::class, 'deleteContract']);
$router->get('/contracts/renew', [ContractController::class, 'renew']);
$router->get('/contracts/report', [ContractController::class, 'report']);
$router->get('/contracts/prices', [ContractController::class, 'prices']);
$router->get('/lang', [LocaleController::class, 'switch']);
$router->get('/billing', [BillingController::class, 'index']);
$router->get('/billing/checkout', [BillingController::class, 'checkout']);
$router->post('/billing/checkout', [BillingController::class, 'checkout']);
$router->get('/billing/card', [BillingController::class, 'changeCard']);
$router->post('/billing/auto-renew', [BillingController::class, 'autoRenew']);
$router->post('/billing/stop', [BillingController::class, 'stop']);
$router->get('/billing/callback', [BillingController::class, 'callback']);
$router->post('/billing/webhook', [BillingController::class, 'webhook']);
$router->get('/billing/receipt', [BillingController::class, 'receipt']);
// Public data for the separate website (plans, prices and texts set in Super Admin).
$router->get('/api/site', [SiteApiController::class, 'show']);
$router->get('/delivery-notes', [DeliveryNoteController::class, 'index']);
$router->get('/delivery-notes/create', [DeliveryNoteController::class, 'create']);
$router->post('/delivery-notes', [DeliveryNoteController::class, 'store']);
$router->get('/delivery-notes/edit', [DeliveryNoteController::class, 'edit']);
$router->post('/delivery-notes/update', [DeliveryNoteController::class, 'update']);
$router->post('/delivery-notes/delete', [DeliveryNoteController::class, 'delete']);
$router->get('/delivery-notes/view', [DeliveryNoteController::class, 'show']);
$router->get('/invoices/refills', [InvoiceLedgerController::class, 'refills']);
$router->post('/invoices/payment-status', [InvoiceController::class, 'paymentStatus']);
$router->get('/invoices/imported', [InvoiceImportController::class, 'index']);
$router->post('/invoices/import', [InvoiceImportController::class, 'upload']);
$router->get('/invoices/import/map', [InvoiceImportController::class, 'map']);
$router->post('/invoices/import/run', [InvoiceImportController::class, 'run']);
$router->post('/invoices/import/delete', [InvoiceImportController::class, 'deleteBatch']);
$router->post('/invoices/imported/pdfs', [InvoiceImportController::class, 'uploadPdfs']);
$router->post('/invoices/imported/pdf', [InvoiceImportController::class, 'uploadPdf']);
$router->get('/invoices/imported/pdf', [InvoiceImportController::class, 'pdf']);
$router->get('/invoices/rules', [InvoiceLedgerController::class, 'rules']);
$router->post('/invoices/rules', [InvoiceLedgerController::class, 'saveRule']);
$router->get('/invoices/ledger', [InvoiceLedgerController::class, 'ledger']);
$router->post('/invoices/ledger/payment', [InvoiceLedgerController::class, 'payment']);
$router->post('/contracts/prices', [ContractController::class, 'savePrice']);
$router->get('/contracts/ledger', [ContractController::class, 'ledger']);
$router->post('/contracts/ledger/payment', [ContractController::class, 'payment']);
$router->get('/contracts/view', [ContractController::class, 'show']);
$router->get('/items/suggest', [QuotationController::class, 'itemSuggest']);
$router->get('/items', [ItemController::class, 'index']);
$router->get('/memo-books', [MemoBookController::class, 'index']);
$router->get('/cash-vouchers', [CashVoucherController::class, 'index']);
$router->get('/purchases', [PurchaseController::class, 'index']);
$router->get('/purchases/edit', [PurchaseController::class, 'form']);
$router->post('/purchases', [PurchaseController::class, 'store']);
$router->post('/purchases/delete', [PurchaseController::class, 'delete']);
$router->get('/purchases/file', [PurchaseController::class, 'file']);
$router->post('/purchases/scan-link', [PurchaseController::class, 'scanLink']);
$router->get('/purchases/scan-status', [PurchaseController::class, 'scanStatus']);
$router->get('/purchases/scan-file', [PurchaseController::class, 'scanFileGet']);
$router->get('/scan', [PurchaseController::class, 'phonePage']);
$router->post('/scan', [PurchaseController::class, 'phoneUpload']);
$router->get('/auth/handoff', [LoginController::class, 'handoff']);
$router->get('/share', [ShareController::class, 'show']);
$router->post('/share/whatsapp', [ShareController::class, 'whatsapp']);
$router->get('/letters', [LetterController::class, 'index']);
$router->get('/letters/edit', [LetterController::class, 'form']);
$router->post('/letters', [LetterController::class, 'store']);
$router->get('/letters/view', [LetterController::class, 'view']);
$router->post('/cash-vouchers', [CashVoucherController::class, 'store']);
$router->get('/cash-vouchers/voucher', [CashVoucherController::class, 'voucher']);
$router->post('/memo-books', [MemoBookController::class, 'store']);
$router->get('/memo-books/voucher', [MemoBookController::class, 'voucher']);
$router->post('/memo-books/delete', [MemoBookController::class, 'delete']);
$router->post('/items', [ItemController::class, 'store']);
$router->post('/items/update', [ItemController::class, 'update']);
$router->post('/items/delete', [ItemController::class, 'delete']);
$router->post('/quotations/quick-customer', [QuotationController::class, 'quickCustomer']);
$router->post('/quotations/preview', [QuotationController::class, 'preview']);
$router->post('/quotations/copy', [QuotationController::class, 'copy']);
$router->post('/invoices/copy', [InvoiceController::class, 'copy']);
$router->post('/invoices/delete', [InvoiceController::class, 'delete']);
$router->post('/invoices/issue', [InvoiceController::class, 'issue']);
$router->get('/invoices/zatca-xml', [InvoiceController::class, 'zatcaXml']);
$router->post('/invoices/zatca-retry', [InvoiceController::class, 'zatcaRetry']);
$router->get('/invoices/credit-note', [InvoiceController::class, 'creditNote']);
$router->get('/invoices/debit-note', [InvoiceController::class, 'debitNote']);
$router->post('/invoices/preview', [InvoiceController::class, 'preview']);
$router->get('/invoices', [InvoiceController::class, 'index']);
$router->get('/invoices/create', [InvoiceController::class, 'create']);
$router->get('/invoices/convert', [InvoiceController::class, 'convert']);
$router->post('/invoices', [InvoiceController::class, 'store']);
$router->get('/invoices/edit', [InvoiceController::class, 'edit']);
$router->post('/invoices/update', [InvoiceController::class, 'update']);
$router->get('/invoices/view', [InvoiceController::class, 'show']);
$router->get('/invoices/customer', [InvoiceController::class, 'customerDetails']);
$router->get('/reports', [ReportController::class, 'index']);
$router->get('/reports/invoice', [ReportController::class, 'invoice']);
$router->get('/reports/export', [ReportController::class, 'export']);
$router->get('/reports/vat', [ReportController::class, 'vat']);
$router->get('/reports/statement/contracts', [StatementController::class, 'contracts']);
$router->get('/reports/statement/invoices', [StatementController::class, 'invoices']);
$router->get('/reports/vat/export', [ReportController::class, 'vatExport']);
$router->get('/settings', [SettingsController::class, 'index']);
$router->get('/settings/profile', [ProfileController::class, 'edit']);
$router->post('/settings/profile', [ProfileController::class, 'update']);
$router->get('/settings/organization', [OrganizationController::class, 'edit']);
$router->get('/settings/zatca', [ZatcaController::class, 'clientNotice']);

// Super admin: only on the secret address set in ADMIN_PATH (.env); otherwise it does not exist.
if (admin_enabled()) {
    $router->get(admin_path('/login'), [AdminController::class, 'loginForm']);
    $router->post(admin_path('/login'), [AdminController::class, 'login']);
    $router->post(admin_path('/logout'), [AdminController::class, 'logout']);
    $router->get(admin_path('/password'), [AdminController::class, 'passwordForm']);
    $router->post(admin_path('/password'), [AdminController::class, 'passwordSave']);
    $router->get(admin_path(), [AdminController::class, 'dashboard']);
    $router->get(admin_path('/clients/create'), [AdminController::class, 'createForm']);
    $router->post(admin_path('/clients'), [AdminController::class, 'create']);
    $router->get(admin_path('/clients/view'), [AdminController::class, 'view']);
    $router->post(admin_path('/clients/account'), [AdminController::class, 'account']);
    $router->post(admin_path('/clients/toggle'), [AdminController::class, 'toggle']);
    $router->post(admin_path('/clients/features'), [AdminController::class, 'features']);
    $router->post(admin_path('/clients/owner'), [AdminController::class, 'owner']);
    $router->get(admin_path('/clients/backup'), [AdminController::class, 'backup']);
    $router->post(admin_path('/clients/clear-data'), [AdminController::class, 'clearData']);
    $router->post(admin_path('/clients/delete'), [AdminController::class, 'deleteClient']);
    $router->get(admin_path('/emails'), [AdminEmailController::class, 'index']);
    $router->post(admin_path('/emails'), [AdminEmailController::class, 'send']);
    $router->get(admin_path('/emails/preview'), [AdminEmailController::class, 'preview']);
    $router->post(admin_path('/emails/settings'), [AdminEmailController::class, 'saveSettings']);
    $router->post(admin_path('/emails/test'), [AdminEmailController::class, 'test']);
    $router->get(admin_path('/emails/ledger'), [AdminEmailController::class, 'ledger']);
    $router->get(admin_path('/emails/ledger/view'), [AdminEmailController::class, 'ledgerView']);
    $router->post(admin_path('/emails/resend'), [AdminEmailController::class, 'resend']);
    $router->get(admin_path('/payments'), [AdminPaymentController::class, 'index']);
    $router->post(admin_path('/payments'), [AdminPaymentController::class, 'store']);
    $router->get(admin_path('/payments/client'), [AdminPaymentController::class, 'client']);
    $router->post(admin_path('/payments/delete'), [AdminPaymentController::class, 'delete']);
    $router->post(admin_path('/payments/auto'), [AdminPaymentController::class, 'auto']);
    $router->post(admin_path('/payments/remind'), [AdminPaymentController::class, 'remind']);
    $router->post(admin_path('/clients/user-password'), [AdminController::class, 'userPassword']);
    $router->post(admin_path('/clients/impersonate'), [AdminController::class, 'impersonate']);
    $router->post(admin_path('/impersonate/stop'), [AdminController::class, 'stopImpersonate']);
    $router->get(admin_path('/clients/document'), [AdminController::class, 'document']);
    $router->get(admin_path('/documents'), [AdminController::class, 'documents']);
    $router->get(admin_path('/zatca'), [AdminController::class, 'zatca']);
    $router->post(admin_path('/clients/zatca-send'), [AdminController::class, 'zatcaSend']);
    $router->get(admin_path('/subscriptions'), [AdminController::class, 'subscriptions']);
    $router->get(admin_path('/plans'), [AdminController::class, 'plans']);
    $router->post(admin_path('/plans'), [AdminController::class, 'planSave']);
    $router->get(admin_path('/website'), [AdminController::class, 'website']);
    $router->post(admin_path('/website'), [AdminController::class, 'websiteSave']);
    $router->get(admin_path('/settings'), [AdminController::class, 'settings']);
    $router->post(admin_path('/settings'), [AdminController::class, 'settingsSave']);
    $router->post(admin_path('/settings/subdomains'), [AdminController::class, 'subdomains']);
    $router->post(admin_path('/clients/approval'), [AdminController::class, 'approval']);
    $router->get(admin_path('/clients/zatca'), [ZatcaController::class, 'show']);
    $router->post(admin_path('/clients/zatca'), [ZatcaController::class, 'save']);
    $router->post(admin_path('/clients/zatca/connect'), [ZatcaController::class, 'connect']);
    $router->post(admin_path('/clients/zatca/finish'), [ZatcaController::class, 'finish']);
    $router->post(admin_path('/clients/zatca/reset'), [ZatcaController::class, 'reset']);
}
$router->post('/settings/organization', [OrganizationController::class, 'update']);
$router->post('/settings/organization/logo/remove', [OrganizationController::class, 'removeLogo']);
$router->post('/settings/organization/stamp/remove', [OrganizationController::class, 'removeStamp']);
$router->post('/settings/organization/invoice-stamp/remove', [OrganizationController::class, 'removeInvoiceStamp']);
$router->post('/settings/organization/contract-stamp/remove', [OrganizationController::class, 'removeContractStamp']);
$router->get('/media/logo', [MediaController::class, 'logo']);
$router->post('/settings/logo', [OrganizationController::class, 'quickLogo']);
$router->get('/media/stamp', [MediaController::class, 'stamp']);
$router->get('/media/invoice-stamp', [MediaController::class, 'invoiceStamp']);
$router->get('/media/contract-stamp', [MediaController::class, 'contractStamp']);
$router->get('/media/bank-logo', [MediaController::class, 'bankLogo']);
$router->get('/media/memo-stamp', [MediaController::class, 'memoStamp']);
$router->post('/memo-books/stamp', [MemoBookController::class, 'stamp']);
$router->post('/memo-books/update', [MemoBookController::class, 'update']);
$router->get('/media/footer-qr', [MediaController::class, 'footerQr']);
$router->get('/settings/contract-footer', [ContractFooterController::class, 'edit']);
$router->post('/settings/contract-footer', [ContractFooterController::class, 'update']);

// Client subdomains (switched on in Super Admin → Settings): each company works at its own address.
(static function (): void {
    if (!\App\Services\Tenancy::enabled()) {
        return;
    }
    $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    $base = rtrim((string) parse_url((string) \App\Core\Env::get('APP_URL', ''), PHP_URL_PATH), '/');
    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base)) ?: '/';
    }
    $adminBase = '/' . trim((string) admin_path(''), '/');
    $isAdmin = $adminBase !== '/' && ($path === $adminBase || str_starts_with($path, $adminBase . '/'));
    $tenant = \App\Services\Tenancy::tenant();
    $public = ['/', '/login', '/logout', '/register', '/terms', '/privacy', '/refund', '/lang', '/share', '/scan', '/auth/handoff',
        '/forgot-password', '/reset-password', '/password/forgot', '/password/reset', '/api/site', '/billing/webhook'];
    $isPublic = in_array($path, $public, true) || str_starts_with($path, '/api/') || str_starts_with($path, '/assets/') || str_starts_with($path, '/site/');

    if ($tenant !== null) {
        // A company's address: no super admin, no sign-up, only this company's users.
        if ($isAdmin) {
            http_response_code(404);
            echo 'Not found';
            exit;
        }
        if ($path === '/register') {
            header('Location: ' . \App\Services\Tenancy::mainUrl('/register'), true, 302);
            exit;
        }
        if (\App\Core\Auth::check()) {
            $org = \App\Core\Auth::organization();
            if (!$org || (int) $org['id'] !== (int) $tenant['id']) {
                \App\Core\Auth::forgetHere();
                redirect('/login');
            }
        }
        if ($path === '/') {
            redirect(\App\Core\Auth::check() ? '/dashboard' : '/login');
        }
        return;
    }

    // Main address: a signed-in client is handed over to his company's own address.
    if (!$isAdmin && !$isPublic && \App\Core\Auth::check()) {
        $user = \App\Core\Auth::user();
        $org = \App\Core\Auth::organization();
        if ($user && $org) {
            $query = (string) ($_SERVER['QUERY_STRING'] ?? '');
            $target = \App\Services\Tenancy::handoffUrl((int) $user['id'], $org, $path . ($query !== '' ? '?' . $query : ''));
            \App\Core\Auth::forgetHere();
            header('Location: ' . $target, true, 302);
            exit;
        }
    }
})();

// Package gate: pages of features that are not in the company's package (Basic / Premium / Advanced).
(static function (): void {
    $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    $base = rtrim((string) parse_url(url(''), PHP_URL_PATH), '/');
    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base)) ?: '/';
    }
    if (!\App\Core\Auth::check()) {
        return;
    }
    $key = \App\Services\Features::forPath($path, $_GET);
    $org = $key !== null ? \App\Core\Auth::organization() : null;
    if ($key !== null && $org && !\App\Services\Features::on($org, $key)) {
        \App\Core\Session::toast('error', '"' . \App\Services\Features::ALL[$key][0] . '" is not in your package. Contact us to upgrade or to add this feature.');
        redirect('/dashboard');
    }
})();

$router->dispatch(Request::capture());
