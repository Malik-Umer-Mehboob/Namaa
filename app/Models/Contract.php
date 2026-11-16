<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Services\CounterService;

/** Contracts made from saved contract content (Contract → Contract paper). */
final class Contract
{
    public const PREFIX = 'CON-';
    public const PER_PAGE = 10;

    /** Saudi Arabia's 13 administrative regions: key => [English, Arabic]. */
    public const REGIONS = [
        'riyadh' => ['Riyadh', 'الرياض'],
        'makkah' => ['Makkah', 'مكة المكرمة'],
        'madinah' => ['Madinah', 'المدينة المنورة'],
        'eastern' => ['Eastern Province', 'المنطقة الشرقية'],
        'qassim' => ['Al-Qassim', 'القصيم'],
        'asir' => ['Asir', 'عسير'],
        'tabuk' => ['Tabuk', 'تبوك'],
        'hail' => ['Hail', 'حائل'],
        'northern_borders' => ['Northern Borders', 'الحدود الشمالية'],
        'jazan' => ['Jazan', 'جازان'],
        'najran' => ['Najran', 'نجران'],
        'al_bahah' => ['Al-Bahah', 'الباحة'],
        'al_jawf' => ['Al-Jawf', 'الجوف'],
    ];

    public static function regionLabel(?string $key): string
    {
        $r = self::REGIONS[(string) $key] ?? null;
        return $r ? $r[1] . ' · ' . $r[0] : '';
    }

    public static function nextNumberPreview(int $organizationId): string
    {
        $stmt = Database::pdo()->prepare('SELECT value FROM organization_counters WHERE organization_id = ? AND counter_key = ?');
        $stmt->execute([$organizationId, 'contract']);
        return self::PREFIX . str_pad((string) ((int) $stmt->fetchColumn() + 1), 6, '0', STR_PAD_LEFT);
    }

    public static function find(int $organizationId, int $id): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT c.*, s.name AS salesman_name, s.code AS salesman_code, u.contact_person_name AS creator_name
             FROM contracts c LEFT JOIN salesmen s ON s.id = c.salesman_id LEFT JOIN users u ON u.id = c.created_by
             WHERE c.id = ? AND c.organization_id = ? AND c.deleted_at IS NULL'
        );
        $stmt->execute([$id, $organizationId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function paginate(int $organizationId, string $search, int $page): array
    {
        $where = 'c.organization_id = ? AND c.deleted_at IS NULL';
        $params = [$organizationId];
        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $where .= ' AND (c.contract_number LIKE ? OR c.customer_name LIKE ? OR c.content_title LIKE ? OR c.city LIKE ? OR c.contact_phone LIKE ? OR s.name LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like, $like);
        }
        $from = "FROM contracts c LEFT JOIN salesmen s ON s.id = c.salesman_id WHERE $where";
        $count = Database::pdo()->prepare('SELECT COUNT(*) ' . $from);
        $count->execute($params);
        $stmt = Database::pdo()->prepare(
            'SELECT c.id, c.contract_number, c.customer_name, c.city, c.region, c.content_title, c.start_date, c.end_date,
                    c.duration_years, c.start_hijri, c.end_hijri, c.contact_phone, c.renewed_by_id, s.name AS salesman_name ' . $from .
            // Newest contract first (the order they were made), even when a number was changed by hand.
            ' ORDER BY c.id DESC LIMIT ' . self::PER_PAGE . ' OFFSET ' . ((max(1, $page) - 1) * self::PER_PAGE)
        );
        $stmt->execute($params);
        return ['rows' => $stmt->fetchAll(), 'total' => (int) $count->fetchColumn()];
    }

    /** Saves a new contract; its number comes from the company's own gap-free series. */
    public static function create(int $organizationId, int $userId, array $d): int
    {
        return (int) Database::transaction(static function (\PDO $pdo) use ($organizationId, $userId, $d): int {
            $number = self::PREFIX . str_pad((string) CounterService::next($organizationId, 'contract', 1), 6, '0', STR_PAD_LEFT);
            $pdo->prepare(
                'INSERT INTO contracts (organization_id, contract_number, template, second_party_cr, first_party_mobile, show_english, content_id, content_title, contract_type, content_html, customer_id, customer_name,
                    region, city, district, street, contact_phone, salesman_id, salesman_price, amount, start_date, end_date, duration_years, start_hijri, end_hijri,
                    created_by, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())'
            )->execute([
                $organizationId, $number, $d['template'], $d['second_party_cr'], $d['first_party_mobile'], $d['show_english'], $d['content_id'], $d['content_title'], $d['contract_type'], $d['content_html'], $d['customer_id'], $d['customer_name'],
                $d['region'], $d['city'], $d['district'], $d['street'], $d['contact_phone'], $d['salesman_id'], $d['salesman_price'], $d['amount'], $d['start_date'], $d['end_date'],
                $d['duration_years'], $d['start_hijri'], $d['end_hijri'], $userId,
            ]);
            return (int) $pdo->lastInsertId();
        });
    }

    /** True when another contract of the company already uses this number. */
    public static function numberTaken(int $organizationId, string $number, int $exceptId = 0): bool
    {
        $stmt = Database::pdo()->prepare('SELECT 1 FROM contracts WHERE organization_id = ? AND contract_number = ? AND id <> ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$organizationId, $number, $exceptId]);
        return (bool) $stmt->fetchColumn();
    }

    /** Changes the contract number (pencil button); null keeps the current one. */
    public static function setNumber(int $organizationId, int $id, ?string $number): void
    {
        if ($number === null || $number === '') {
            return;
        }
        Database::pdo()->prepare('UPDATE contracts SET contract_number = ?, updated_at = NOW() WHERE id = ? AND organization_id = ?')
            ->execute([$number, $id, $organizationId]);
    }

    public static function update(int $organizationId, int $id, array $d): void
    {
        Database::pdo()->prepare(
            'UPDATE contracts SET template = ?, second_party_cr = ?, first_party_mobile = ?, show_english = ?, content_id = ?, content_title = ?, contract_type = ?, content_html = ?, customer_id = ?, customer_name = ?, region = ?, city = ?,
                district = ?, street = ?, contact_phone = ?, salesman_id = ?, salesman_price = ?, amount = ?, start_date = ?, end_date = ?, duration_years = ?, start_hijri = ?, end_hijri = ?,
                updated_at = NOW()
             WHERE id = ? AND organization_id = ? AND deleted_at IS NULL'
        )->execute([
            $d['template'], $d['second_party_cr'], $d['first_party_mobile'], $d['show_english'], $d['content_id'], $d['content_title'], $d['contract_type'], $d['content_html'], $d['customer_id'], $d['customer_name'], $d['region'], $d['city'],
            $d['district'], $d['street'], $d['contact_phone'], $d['salesman_id'], $d['salesman_price'], $d['amount'], $d['start_date'], $d['end_date'], $d['duration_years'], $d['start_hijri'],
            $d['end_hijri'], $id, $organizationId,
        ]);
    }

    public static function delete(int $organizationId, int $id): bool
    {
        $stmt = Database::pdo()->prepare('UPDATE contracts SET deleted_at = NOW() WHERE id = ? AND organization_id = ? AND deleted_at IS NULL');
        $stmt->execute([$id, $organizationId]);
        return $stmt->rowCount() > 0;
    }

    /** Customers with the address parts used to fill the contract. */
    public static function customerChoices(int $organizationId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT id, contact_name, city, district, street_address FROM customers
             WHERE organization_id = ? AND deleted_at IS NULL ORDER BY contact_name'
        );
        $stmt->execute([$organizationId]);
        return $stmt->fetchAll();
    }

    /** active | expiring (30 days) | expired | renewed */
    public static function status(array $c, int $soonDays = 30): string
    {
        if (!empty($c['renewed_by_id'])) {
            return 'renewed';
        }
        $today = date('Y-m-d');
        if ((string) $c['end_date'] < $today) {
            return 'expired';
        }
        if ((string) $c['end_date'] <= date('Y-m-d', strtotime("+$soonDays days"))) {
            return 'expiring';
        }
        return 'active';
    }

    public static function daysLeft(array $c): int
    {
        return (int) floor((strtotime((string) $c['end_date']) - strtotime(date('Y-m-d'))) / 86400);
    }

    /** Contracts ending in the next $days days that were not renewed yet (dashboard reminder). */
    public static function endingSoon(int $organizationId, int $days = 10): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT c.id, c.contract_number, c.customer_name, c.contact_phone, c.end_date, c.end_hijri, c.content_title
             FROM contracts c
             WHERE c.organization_id = ? AND c.deleted_at IS NULL AND c.renewed_by_id IS NULL
               AND c.end_date BETWEEN ? AND ?
             ORDER BY c.end_date, c.id'
        );
        $stmt->execute([$organizationId, date('Y-m-d'), date('Y-m-d', strtotime("+$days days"))]);
        return $stmt->fetchAll();
    }

    /** Figures for the report cards. */
    public static function reportTotals(int $organizationId): array
    {
        $pdo = Database::pdo();
        $today = date('Y-m-d');
        $q = static function (string $where, array $params) use ($pdo, $organizationId): int {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM contracts WHERE organization_id = ? AND deleted_at IS NULL AND $where");
            $stmt->execute(array_merge([$organizationId], $params));
            return (int) $stmt->fetchColumn();
        };
        return [
            'all' => $q('1 = 1', []),
            'active' => $q('renewed_by_id IS NULL AND end_date >= ?', [$today]),
            'next30' => $q('renewed_by_id IS NULL AND end_date BETWEEN ? AND ?', [$today, date('Y-m-d', strtotime('+30 days'))]),
            'next90' => $q('renewed_by_id IS NULL AND end_date BETWEEN ? AND ?', [$today, date('Y-m-d', strtotime('+90 days'))]),
            'expired_year' => $q('renewed_by_id IS NULL AND end_date < ? AND end_date >= ?', [$today, date('Y-01-01')]),
            'expired' => $q('renewed_by_id IS NULL AND end_date < ?', [$today]),
            'renewed' => $q('renewed_by_id IS NOT NULL', []),
        ];
    }

    /** How many contracts each company has (all, active, ending soon, expired). */
    public static function byCustomer(int $organizationId): array
    {
        $today = date('Y-m-d');
        $soon = date('Y-m-d', strtotime('+30 days'));
        $stmt = Database::pdo()->prepare(
            "SELECT customer_name,
                    COUNT(*) AS total,
                    SUM(renewed_by_id IS NULL AND end_date > ?) AS active,
                    SUM(renewed_by_id IS NULL AND end_date BETWEEN ? AND ?) AS expiring,
                    SUM(renewed_by_id IS NULL AND end_date < ?) AS expired,
                    MAX(end_date) AS last_end,
                    MAX(contact_phone) AS phone
             FROM contracts WHERE organization_id = ? AND deleted_at IS NULL
             GROUP BY customer_name ORDER BY total DESC, customer_name"
        );
        $stmt->execute([$soon, $today, $soon, $today, $organizationId]);
        return $stmt->fetchAll();
    }

    /** Detailed list for the report: filter all | active | expiring | expired | renewed. */
    public static function reportList(int $organizationId, string $filter, string $search, string $customer, int $page, int $perPage = 15): array
    {
        $today = date('Y-m-d');
        $where = 'c.organization_id = ? AND c.deleted_at IS NULL';
        $params = [$organizationId];
        switch ($filter) {
            case 'active':
                $where .= ' AND c.renewed_by_id IS NULL AND c.end_date >= ?';
                $params[] = $today;
                break;
            case 'expiring':
                $where .= ' AND c.renewed_by_id IS NULL AND c.end_date BETWEEN ? AND ?';
                array_push($params, $today, date('Y-m-d', strtotime('+30 days')));
                break;
            case 'expired':
                $where .= ' AND c.renewed_by_id IS NULL AND c.end_date < ?';
                $params[] = $today;
                break;
            case 'renewed':
                $where .= ' AND c.renewed_by_id IS NOT NULL';
                break;
        }
        if ($customer !== '') {
            $where .= ' AND c.customer_name = ?';
            $params[] = $customer;
        }
        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $where .= ' AND (c.contract_number LIKE ? OR c.customer_name LIKE ? OR c.content_title LIKE ? OR c.contact_phone LIKE ? OR s.name LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like);
        }
        $from = "FROM contracts c LEFT JOIN salesmen s ON s.id = c.salesman_id WHERE $where";
        $count = Database::pdo()->prepare('SELECT COUNT(*) ' . $from);
        $count->execute($params);
        $order = $filter === 'expired' ? 'c.end_date DESC' : 'c.end_date ASC';
        $stmt = Database::pdo()->prepare(
            'SELECT c.*, s.name AS salesman_name ' . $from . " ORDER BY $order, c.id DESC LIMIT " . (int) $perPage . ' OFFSET ' . ((max(1, $page) - 1) * $perPage)
        );
        $stmt->execute($params);
        return ['rows' => $stmt->fetchAll(), 'total' => (int) $count->fetchColumn()];
    }

    /** After a renewal is saved: the old contract no longer counts as expiring/expired. */
    public static function markRenewed(int $organizationId, int $oldId, int $newId): void
    {
        Database::pdo()->prepare('UPDATE contracts SET renewed_by_id = ? WHERE id = ? AND organization_id = ?')->execute([$newId, $oldId, $organizationId]);
        Database::pdo()->prepare('UPDATE contracts SET renewal_of_id = ? WHERE id = ? AND organization_id = ?')->execute([$oldId, $newId, $organizationId]);
    }

    /**
     * Values typed before, offered again in the contract form drop-downs:
     * companies, cities, neighbourhoods, streets and contract types (from contracts and customers).
     */
    public static function suggestions(int $organizationId): array
    {
        $pdo = Database::pdo();
        $pick = static function (string $sql) use ($pdo, $organizationId): array {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$organizationId, $organizationId]);
            $out = [];
            foreach ($stmt->fetchAll(\PDO::FETCH_COLUMN) as $v) {
                $v = trim((string) $v);
                if ($v !== '' && !in_array(mb_strtolower($v), array_map('mb_strtolower', $out), true)) {
                    $out[] = $v;
                }
            }
            return array_slice($out, 0, 300);
        };
        return [
            'cities' => $pick('SELECT city FROM contracts WHERE organization_id = ? AND deleted_at IS NULL
                               UNION SELECT city FROM customers WHERE organization_id = ? AND deleted_at IS NULL ORDER BY 1'),
            'districts' => $pick('SELECT district FROM contracts WHERE organization_id = ? AND deleted_at IS NULL
                                  UNION SELECT district FROM customers WHERE organization_id = ? AND deleted_at IS NULL ORDER BY 1'),
            'streets' => $pick('SELECT street FROM contracts WHERE organization_id = ? AND deleted_at IS NULL
                                UNION SELECT street_address FROM customers WHERE organization_id = ? AND deleted_at IS NULL ORDER BY 1'),
            'types' => $pick('SELECT DISTINCT contract_type FROM contracts WHERE organization_id = ? AND deleted_at IS NULL AND organization_id = ? ORDER BY 1'),
            'companies' => $pick('SELECT customer_name FROM contracts WHERE organization_id = ? AND deleted_at IS NULL
                                  UNION SELECT contact_name FROM customers WHERE organization_id = ? AND deleted_at IS NULL ORDER BY 1'),
        ];
    }

    /** Arabic wording of a duration in years (1–6+). */
    public static function durationArabic(int $years): string
    {
        return [1 => 'سنة واحدة', 2 => 'سنتان', 3 => 'ثلاث سنوات', 4 => 'أربع سنوات', 5 => 'خمس سنوات', 6 => 'ست سنوات'][$years]
            ?? ($years > 0 ? $years . ' سنوات' : '');
    }
}
