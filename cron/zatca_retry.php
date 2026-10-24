<?php

declare(strict_types=1);

/*
 * Sends ZATCA documents that are still Pending or need a retry (e.g. the internet was down).
 * Run it every 10–15 minutes:
 *   Windows (Task Scheduler):  C:\xampp\php\php.exe C:\xampp\htdocs\Pos\cron\zatca_retry.php
 *   Linux (crontab):           *\/10 * * * * php /path/to/Pos/cron/zatca_retry.php
 * Simplified documents must reach ZATCA within 24 hours of issuing.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../app/bootstrap.php';

use App\Core\Database;
use App\Models\ZatcaDocument;
use App\Services\ZatcaHealth;
use App\Services\ZatcaSubmission;

ZatcaHealth::heartbeat();

$orgs = [];
$done = 0;
foreach (ZatcaDocument::waiting(50) as $doc) {
    $orgId = (int) $doc['organization_id'];
    if (!isset($orgs[$orgId])) {
        $stmt = Database::pdo()->prepare('SELECT * FROM organizations WHERE id = ?');
        $stmt->execute([$orgId]);
        $orgs[$orgId] = $stmt->fetch();
    }
    if (!$orgs[$orgId]) {
        continue;
    }
    $result = ZatcaSubmission::submit($orgs[$orgId], $doc);
    $done++;
    echo date('Y-m-d H:i:s'), ' invoice ', $doc['invoice_id'], ': ', $result['status'], ' - ', $result['message'], PHP_EOL;
}
echo date('Y-m-d H:i:s'), " done, {$done} document(s) processed", PHP_EOL;
