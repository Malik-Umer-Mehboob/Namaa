<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Read model for the super admin: every client company with its figures. */
final class AdminClients
{
    public const PER_PAGE = 20;

    /** Display name of a client company. */
    public static function name(array $org): string
    {
        foreach (['company_name_en', 'signup_company_name', 'company_name_ar'] as $k) {
            if (trim((string) ($org[$k] ?? '')) !== '') {
                return (string) $org[$k];
            }
        }
        return 'Company #' . (int) $org['id'];
    }

    /** active | pending | rejected | blocked | expired */
    public static function state(array $org): string
    {
        $approval = (string) ($org['approval_status'] ?? 'approved');
        if ($approval === 'pending' || $approval === 'rejected') {
            return $approval;
        }
        if ((int) ($org['is_active'] ?? 1) !== 1) {
            return 'blocked';
        }
        // After the end date the client keeps working for a few grace days; then access stops (data is kept).
        if (!empty($org['subscription_ends_at'])
            && (string) $org['subscription_ends_at'] < date('Y-m-d', strtotime('-' . \App\Models\Billing::graceDays() . ' days'))) {
            return 'expired';
        }
        return 'active';
    }

    public static function paginate(string $search, int $page, string $filter = ''): array
    {
        $where = '1 = 1';
        $params = [];
        if ($filter === 'pending') {
            $where .= " AND o.approval_status = 'pending'";
        }
        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $where .= ' AND (o.signup_company_name LIKE ? OR o.company_name_en LIKE ? OR o.company_name_ar LIKE ? OR o.vat_number LIKE ? OR u.email LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like);
        }
        $count = Database::pdo()->prepare("SELECT COUNT(*) FROM organizations o LEFT JOIN users u ON u.id = o.owner_user_id WHERE $where");
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $offset = (max(1, $page) - 1) * self::PER_PAGE;
        $stmt = Database::pdo()->prepare(
            "SELECT o.*, u.email AS owner_email, u.contact_person_name AS owner_name,
                (SELECT COUNT(*) FROM organization_users ou WHERE ou.organization_id = o.id) AS users_count,
                (SELECT COUNT(*) FROM invoices i WHERE i.organization_id = o.id AND i.deleted_at IS NULL AND i.status = 'issued') AS issued_count,
                (SELECT MAX(us.last_login_at) FROM organization_users ou2 JOIN users us ON us.id = ou2.user_id WHERE ou2.organization_id = o.id) AS last_login,
                (SELECT CONCAT(d.environment, '|', d.status) FROM zatca_devices d WHERE d.organization_id = o.id AND d.is_active = 1 ORDER BY d.id DESC LIMIT 1) AS zatca,
                (SELECT COUNT(*) FROM zatca_documents z WHERE z.organization_id = o.id AND z.status IN ('PENDING', 'RETRY_REQUIRED', 'FAILED')) AS zatca_waiting
             FROM organizations o LEFT JOIN users u ON u.id = o.owner_user_id
             WHERE $where ORDER BY o.id DESC LIMIT " . self::PER_PAGE . " OFFSET $offset"
        );
        $stmt->execute($params);
        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    /** Figures for the dashboard cards. */
    public static function totals(): array
    {
        $pdo = Database::pdo();
        $today = date('Y-m-d');
        return [
            'clients' => (int) $pdo->query('SELECT COUNT(*) FROM organizations')->fetchColumn(),
            'active' => (int) $pdo->query("SELECT COUNT(*) FROM organizations WHERE approval_status = 'approved' AND is_active = 1 AND (subscription_ends_at IS NULL OR subscription_ends_at >= '$today')")->fetchColumn(),
            'blocked' => (int) $pdo->query("SELECT COUNT(*) FROM organizations WHERE approval_status = 'approved' AND (is_active = 0 OR subscription_ends_at < '$today')")->fetchColumn(),
            'pending' => (int) $pdo->query("SELECT COUNT(*) FROM organizations WHERE approval_status = 'pending'")->fetchColumn(),
            'zatca_connected' => (int) $pdo->query("SELECT COUNT(DISTINCT organization_id) FROM zatca_devices WHERE is_active = 1 AND status = 'connected'")->fetchColumn(),
            'zatca_production' => (int) $pdo->query("SELECT COUNT(DISTINCT organization_id) FROM zatca_devices WHERE is_active = 1 AND status = 'connected' AND environment = 'production'")->fetchColumn(),
            'waiting' => (int) $pdo->query("SELECT COUNT(*) FROM zatca_documents WHERE status IN ('PENDING', 'RETRY_REQUIRED', 'FAILED')")->fetchColumn(),
            'issued_month' => (int) $pdo->query("SELECT COUNT(*) FROM invoices WHERE status = 'issued' AND deleted_at IS NULL AND issued_at >= '" . date('Y-m-01') . "'")->fetchColumn(),
        ];
    }

    /** Everything shown on one client's page. */
    public static function details(int $orgId): array
    {
        $pdo = Database::pdo();
        $one = static function (string $sql) use ($pdo, $orgId) {
            $s = $pdo->prepare($sql);
            $s->execute([$orgId]);
            return $s->fetchColumn();
        };
        $users = $pdo->prepare(
            'SELECT u.id, u.contact_person_name, u.username, u.email, u.mobile_number, u.last_login_at, ou.role
             FROM organization_users ou JOIN users u ON u.id = ou.user_id WHERE ou.organization_id = ? ORDER BY u.id'
        );
        $users->execute([$orgId]);
        $recent = $pdo->prepare(
            "SELECT i.id, i.invoice_number, i.document_type, i.invoice_type, i.status, i.invoice_date, i.customer_name, i.total, z.status AS zatca_status
             FROM invoices i LEFT JOIN zatca_documents z ON z.invoice_id = i.id
             WHERE i.organization_id = ? AND i.deleted_at IS NULL ORDER BY i.id DESC LIMIT 10"
        );
        $recent->execute([$orgId]);

        return [
            'users' => $users->fetchAll(),
            'recent' => $recent->fetchAll(),
            'counts' => [
                'customers' => (int) $one('SELECT COUNT(*) FROM customers WHERE organization_id = ? AND deleted_at IS NULL'),
                'salesmen' => (int) $one('SELECT COUNT(*) FROM salesmen WHERE organization_id = ? AND deleted_at IS NULL'),
                'quotations' => (int) $one('SELECT COUNT(*) FROM quotations WHERE organization_id = ? AND deleted_at IS NULL'),
                'invoices_issued' => (int) $one("SELECT COUNT(*) FROM invoices WHERE organization_id = ? AND deleted_at IS NULL AND status = 'issued' AND document_type = 'invoice'"),
                'drafts' => (int) $one("SELECT COUNT(*) FROM invoices WHERE organization_id = ? AND deleted_at IS NULL AND status = 'draft'"),
                'notes' => (int) $one("SELECT COUNT(*) FROM invoices WHERE organization_id = ? AND deleted_at IS NULL AND status = 'issued' AND document_type <> 'invoice'"),
                'sales_total' => (float) $one("SELECT COALESCE(SUM(total), 0) FROM invoices WHERE organization_id = ? AND deleted_at IS NULL AND status = 'issued' AND document_type = 'invoice'"),
            ],
        ];
    }

    public static function updateAccount(int $orgId, bool $active, ?string $endsAt, string $notes): void
    {
        Database::pdo()->prepare('UPDATE organizations SET is_active = ?, subscription_ends_at = ?, admin_notes = ? WHERE id = ?')
            ->execute([$active ? 1 : 0, $endsAt, $notes !== '' ? mb_substr($notes, 0, 2000) : null, $orgId]);
    }

    public static function setActive(int $orgId, bool $active): void
    {
        Database::pdo()->prepare('UPDATE organizations SET is_active = ? WHERE id = ?')->execute([$active ? 1 : 0, $orgId]);
    }

    /**
     * One list of a client's data for the super admin tabs.
     *
     * @return array{rows:array,total:int}
     */
    public static function tab(int $orgId, string $tab, string $search, int $page, int $perPage = 25): array
    {
        $like = '%' . addcslashes($search, '%_\\') . '%';
        $offset = (max(1, $page) - 1) * $perPage;
        switch ($tab) {
            case 'customers':
                $from = 'FROM customers c WHERE c.organization_id = ? AND c.deleted_at IS NULL';
                $params = [$orgId];
                if ($search !== '') { $from .= ' AND (c.contact_name LIKE ? OR c.city LIKE ?)'; array_push($params, $like, $like); }
                $select = 'SELECT c.id, c.contact_name, c.contact_type, c.vat_treatment, c.city, c.created_at';
                $order = 'ORDER BY c.contact_name';
                break;
            case 'salesmen':
                $from = 'FROM salesmen s WHERE s.organization_id = ? AND s.deleted_at IS NULL';
                $params = [$orgId];
                if ($search !== '') { $from .= ' AND (s.name LIKE ? OR s.code LIKE ?)'; array_push($params, $like, $like); }
                $select = "SELECT s.id, s.code, s.name, s.created_at,
                    (SELECT COUNT(*) FROM invoices i WHERE i.salesman_id = s.id AND i.status = 'issued' AND i.deleted_at IS NULL AND i.document_type = 'invoice') AS invoices,
                    (SELECT COALESCE(SUM(i.total), 0) FROM invoices i WHERE i.salesman_id = s.id AND i.status = 'issued' AND i.deleted_at IS NULL AND i.document_type = 'invoice') AS sales";
                $order = 'ORDER BY s.name';
                break;
            case 'quotations':
                $from = 'FROM quotations q LEFT JOIN customers c ON c.id = q.customer_id WHERE q.organization_id = ? AND q.deleted_at IS NULL';
                $params = [$orgId];
                if ($search !== '') { $from .= ' AND (q.quote_number LIKE ? OR c.contact_name LIKE ?)'; array_push($params, $like, $like); }
                $select = 'SELECT q.id, q.quote_number, q.quote_mode, q.quote_date, q.status, q.total, q.invoice_id, c.contact_name AS customer_name';
                $order = 'ORDER BY q.id DESC';
                break;
            case 'invoices':
            default:
                $from = 'FROM invoices i LEFT JOIN zatca_documents z ON z.invoice_id = i.id WHERE i.organization_id = ? AND i.deleted_at IS NULL';
                $params = [$orgId];
                if ($search !== '') { $from .= ' AND (i.invoice_number LIKE ? OR i.customer_name LIKE ? OR i.original_invoice_number LIKE ?)'; array_push($params, $like, $like, $like); }
                $select = 'SELECT i.id, i.invoice_number, i.document_type, i.invoice_type, i.status, i.invoice_date, i.issued_at, i.customer_name, i.total, i.vat_total, z.status AS zatca_status';
                $order = 'ORDER BY i.id DESC';
        }
        $count = Database::pdo()->prepare('SELECT COUNT(*) ' . $from);
        $count->execute($params);
        $stmt = Database::pdo()->prepare($select . ' ' . $from . ' ' . $order . ' LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset);
        $stmt->execute($params);
        return ['rows' => $stmt->fetchAll(), 'total' => (int) $count->fetchColumn()];
    }

    /** Invoices and notes of every client (super admin "Documents" page). */
    public static function documents(string $search, int $orgId, string $zatca, int $page, int $perPage = 25): array
    {
        $where = 'i.deleted_at IS NULL';
        $params = [];
        if ($orgId > 0) { $where .= ' AND i.organization_id = ?'; $params[] = $orgId; }
        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $where .= ' AND (i.invoice_number LIKE ? OR i.customer_name LIKE ?)';
            array_push($params, $like, $like);
        }
        if ($zatca === 'waiting') {
            $where .= " AND z.status IN ('PENDING', 'RETRY_REQUIRED', 'FAILED')";
        } elseif ($zatca === 'rejected') {
            $where .= " AND z.status = 'REJECTED'";
        } elseif ($zatca === 'accepted') {
            $where .= " AND z.status IN ('CLEARED', 'REPORTED')";
        } elseif ($zatca === 'not_sent') {
            $where .= " AND i.status = 'issued' AND z.id IS NULL";
        }
        $from = "FROM invoices i JOIN organizations o ON o.id = i.organization_id LEFT JOIN zatca_documents z ON z.invoice_id = i.id WHERE $where";
        $count = Database::pdo()->prepare('SELECT COUNT(*) ' . $from);
        $count->execute($params);
        $stmt = Database::pdo()->prepare(
            'SELECT i.id, i.organization_id, i.invoice_number, i.document_type, i.invoice_type, i.status, i.invoice_date, i.customer_name, i.total,
                    z.status AS zatca_status, z.environment AS zatca_env,
                    o.company_name_en, o.signup_company_name, o.company_name_ar ' . $from .
            ' ORDER BY i.id DESC LIMIT ' . (int) $perPage . ' OFFSET ' . ((max(1, $page) - 1) * $perPage)
        );
        $stmt->execute($params);
        return ['rows' => $stmt->fetchAll(), 'total' => (int) $count->fetchColumn()];
    }

    /** ZATCA overview: one row per client. */
    public static function zatcaOverview(): array
    {
        return Database::pdo()->query(
            "SELECT o.id, o.company_name_en, o.signup_company_name, o.company_name_ar, o.vat_number, o.is_active, o.subscription_ends_at,
                    d.environment, d.status AS device_status, d.common_name, d.icv_counter, d.certificate_expires_at, d.last_error,
                    (SELECT COUNT(*) FROM zatca_documents z WHERE z.organization_id = o.id AND z.status IN ('PENDING', 'RETRY_REQUIRED', 'FAILED')) AS waiting,
                    (SELECT COUNT(*) FROM zatca_documents z WHERE z.organization_id = o.id AND z.status = 'REJECTED') AS rejected,
                    (SELECT COUNT(*) FROM zatca_documents z WHERE z.organization_id = o.id AND z.status IN ('CLEARED', 'REPORTED')) AS accepted
             FROM organizations o
             LEFT JOIN zatca_devices d ON d.organization_id = o.id AND d.is_active = 1
             ORDER BY o.id DESC"
        )->fetchAll();
    }

    /** Organizations for filter drop-downs. */
    public static function options(): array
    {
        return Database::pdo()->query('SELECT id, company_name_en, signup_company_name, company_name_ar FROM organizations ORDER BY id DESC')->fetchAll();
    }

    /** Approve (can sign in) or reject a company that signed up. */
    public static function setApproval(int $orgId, string $status): void
    {
        Database::pdo()->prepare('UPDATE organizations SET approval_status = ?, approved_at = ? WHERE id = ?')
            ->execute([$status, $status === 'approved' ? date('Y-m-d H:i:s') : null, $orgId]);
    }
}
