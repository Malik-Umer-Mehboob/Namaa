<?php
/**
 * Automatic subscription renewal: charges the saved card of clients whose plan ends today or tomorrow
 * (auto renewal on). Run once a day, e.g. Windows Task Scheduler:
 *   C:\xampp\php\php.exe C:\xampp\htdocs\Pos\cron\billing_renew.php
 */
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

$appUrl = rtrim((string) (\App\Core\Env::get('APP_URL', 'http://localhost/Pos') ?: 'http://localhost/Pos'), '/');
if (!\App\Services\Moyasar::configured()) {
    echo "Moyasar keys are not set in .env; nothing to do.\n";
    exit(0);
}
foreach (\App\Models\Billing::renewDue($appUrl . '/billing/callback') as $line) {
    echo date('Y-m-d H:i:s') . ' ' . $line . "\n";
}
echo date('Y-m-d H:i:s') . " done\n";
