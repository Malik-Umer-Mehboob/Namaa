<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Package features: what a company may use depends on its plan (Basic / Premium / Advanced),
 * plus any extra feature the super admin switched on for that company. Companies without a plan
 * (trial, older accounts, set by the super admin) get everything.
 */
final class Features
{
    /** key => [English label, Arabic label] (Basic always has the core: dashboard, customers, salesmen, items, Mode 1 quotations, invoices) */
    public const ALL = [
        'quote_modes' => ['Quotation Mode 2 & 3', 'عروض الأسعار الوضع 2 و 3'],
        'delivery_notes' => ['Delivery notes', 'إشعارات التسليم'],
        'po_proforma' => ['Purchase orders & proforma invoices', 'أوامر الشراء والفواتير المبدئية'],
        'contracts' => ['Contracts (content, contract paper, report)', 'العقود (المحتوى، ورقة العقد، التقرير)'],
        'refills' => ['Refill tracking', 'متابعة إعادة التعبئة'],
        'reporting' => ['Reporting (salesman & VAT)', 'التقارير (المندوبين والضريبة)'],
        'open_letters' => ['Open letters', 'الخطابات المفتوحة'],
        'salesman_ledger' => ['Salesman invoice rules & ledger', 'قواعد ودفتر فواتير المندوبين'],
        'contract_ledger' => ['Contract price list & ledger', 'أسعار ودفتر العقود'],
        'memo_books' => ['Memo books', 'دفاتر السندات'],
        'cash_vouchers' => ['Cash vouchers', 'سندات القبض'],
        'imported_invoices' => ['Imported invoices (Wafeq / Zoho)', 'الفواتير المستوردة (وافق / زوهو)'],
        'salesman_dashboard' => ['Salesman dashboards', 'لوحات المندوبين'],
    ];

    /** Pages of each feature (path prefixes). */
    private const ROUTES = [
        'delivery_notes' => ['/delivery-notes'],
        'po_proforma' => ['/purchase-orders', '/proforma-invoices', '/quotations/convert'],
        'contract_ledger' => ['/contracts/prices', '/contracts/ledger'],
        'contracts' => ['/contracts'],
        'refills' => ['/invoices/refills'],
        'reporting' => ['/reports'],
        'open_letters' => ['/letters'],
        'salesman_ledger' => ['/invoices/rules', '/invoices/ledger'],
        'memo_books' => ['/memo-books'],
        'cash_vouchers' => ['/cash-vouchers'],
        'imported_invoices' => ['/invoices/imported', '/invoices/import'],
    ];

    private static ?array $cache = null;

    /** @return array{features: string[], limit: ?int, plan: ?string} */
    public static function forOrganization(?array $org): array
    {
        if ($org === null) {
            return ['features' => array_keys(self::ALL), 'limit' => null, 'plan' => null];
        }
        if (self::$cache !== null && self::$cache['org'] === (int) $org['id']) {
            return self::$cache['data'];
        }
        $features = array_keys(self::ALL);
        $limit = null;
        $planName = null;
        if (!empty($org['plan_id'])) {
            $st = Database::pdo()->prepare('SELECT name_en, feature_keys, invoice_limit FROM subscription_plans WHERE id = ?');
            $st->execute([(int) $org['plan_id']]);
            if ($p = $st->fetch()) {
                $planName = (string) $p['name_en'];
                if ($p['feature_keys'] !== null) {
                    $features = array_values(array_intersect(array_keys(self::ALL), (array) json_decode((string) $p['feature_keys'], true)));
                    $limit = $p['invoice_limit'] !== null ? (int) $p['invoice_limit'] : null;
                }
            }
        }
        $extra = (array) json_decode((string) ($org['extra_features'] ?? '[]'), true);
        $features = array_values(array_unique(array_merge($features, array_intersect(array_keys(self::ALL), $extra))));
        if (in_array('unlimited_invoices', $extra, true)) {
            $limit = null;
        }
        $data = ['features' => $features, 'limit' => $limit, 'plan' => $planName];
        self::$cache = ['org' => (int) $org['id'], 'data' => $data];
        return $data;
    }

    public static function on(?array $org, string $key): bool
    {
        return in_array($key, self::forOrganization($org)['features'], true);
    }

    /** Feature needed for a page (null = core page). Quotation modes 2/3 and salesman dashboards depend on the query. */
    public static function forPath(string $path, array $query): ?string
    {
        if (str_starts_with($path, '/quotations') && in_array((string) ($query['mode'] ?? ''), ['2', '3'], true)) {
            return 'quote_modes';
        }
        if ($path === '/dashboard' && !empty($query['salesman'])) {
            return 'salesman_dashboard';
        }
        foreach (self::ROUTES as $key => $prefixes) {
            foreach ($prefixes as $p) {
                if ($path === $p || str_starts_with($path, $p . '/') || str_starts_with($path, $p . '?')) {
                    return $key;
                }
            }
        }
        return null;
    }

    /** Invoices made this month (drafts included) against the plan's monthly limit. */
    public static function invoiceUsage(array $org): array
    {
        $limit = self::forOrganization($org)['limit'];
        $st = Database::pdo()->prepare("SELECT COUNT(*) FROM invoices WHERE organization_id = ? AND document_type = 'invoice' AND deleted_at IS NULL AND created_at >= ?");
        $st->execute([(int) $org['id'], date('Y-m-01 00:00:00')]);
        $used = (int) $st->fetchColumn();
        return ['used' => $used, 'limit' => $limit, 'left' => $limit === null ? null : max(0, $limit - $used)];
    }

    public static function canCreateInvoice(array $org): bool
    {
        $u = self::invoiceUsage($org);
        return $u['limit'] === null || $u['used'] < $u['limit'];
    }

    public static function labels(array $keys, bool $arabic): array
    {
        return array_values(array_map(static fn ($k) => self::ALL[$k][$arabic ? 1 : 0], array_filter($keys, static fn ($k) => isset(self::ALL[$k]))));
    }
}
