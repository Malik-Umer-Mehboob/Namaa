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

$router = new Router();

$router->get('/', [HomeController::class, 'index']);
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
$router->post('/salesmen/quick', [SalesmanController::class, 'quick']);
$router->get('/quotations', [QuotationController::class, 'index']);
$router->get('/quotations/create', [QuotationController::class, 'create']);
$router->post('/quotations', [QuotationController::class, 'store']);
$router->get('/quotations/edit', [QuotationController::class, 'edit']);
$router->post('/quotations/update', [QuotationController::class, 'update']);
$router->post('/quotations/delete', [QuotationController::class, 'delete']);
$router->get('/quotations/view', [QuotationController::class, 'show']);
$router->post('/quotations/quick-customer', [QuotationController::class, 'quickCustomer']);
$router->post('/quotations/preview', [QuotationController::class, 'preview']);
$router->post('/quotations/copy', [QuotationController::class, 'copy']);
$router->post('/invoices/copy', [InvoiceController::class, 'copy']);
$router->post('/invoices/delete', [InvoiceController::class, 'delete']);
$router->post('/invoices/issue', [InvoiceController::class, 'issue']);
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
$router->get('/settings', [SettingsController::class, 'index']);
$router->get('/settings/profile', [ProfileController::class, 'edit']);
$router->post('/settings/profile', [ProfileController::class, 'update']);
$router->get('/settings/organization', [OrganizationController::class, 'edit']);
$router->post('/settings/organization', [OrganizationController::class, 'update']);
$router->post('/settings/organization/logo/remove', [OrganizationController::class, 'removeLogo']);
$router->post('/settings/organization/stamp/remove', [OrganizationController::class, 'removeStamp']);
$router->post('/settings/organization/invoice-stamp/remove', [OrganizationController::class, 'removeInvoiceStamp']);
$router->get('/media/logo', [MediaController::class, 'logo']);
$router->get('/media/stamp', [MediaController::class, 'stamp']);
$router->get('/media/invoice-stamp', [MediaController::class, 'invoiceStamp']);

$router->dispatch(Request::capture());
