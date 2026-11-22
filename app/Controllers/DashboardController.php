<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\View;
use App\Models\Salesman;
use App\Services\DashboardStats;
use App\Services\OrganizationService;

final class DashboardController
{
    public function index(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        // Whole company, or one salesman's own dashboard.
        $salesmen = Salesman::everyone((int) $org['id']);   // inactive salesmen keep their dashboard
        $salesmanId = (int) $request->string('salesman');
        $salesman = null;
        foreach ($salesmen as $sm) {
            if ((int) $sm['id'] === $salesmanId) {
                $salesman = $sm;
            }
        }

        // Period of the stat boxes: today (default), this week / month / year, or two dates picked by the user.
        $rangeKey = $request->string('range');
        $today = date('Y-m-d');
        $range = match ($rangeKey) {
            'week' => ['from' => date('Y-m-d', strtotime('monday this week')), 'to' => $today],
            'month' => ['from' => date('Y-m-01'), 'to' => $today],
            'year' => ['from' => date('Y-01-01'), 'to' => $today],
            'custom' => null,
            default => null,
        };
        if ($rangeKey === 'custom') {
            $f = $request->string('from');
            $t = $request->string('to');
            $ok = static fn (string $d): bool => (bool) \DateTime::createFromFormat('!Y-m-d', $d);
            if ($ok($f) && $ok($t)) {
                $range = $f <= $t ? ['from' => $f, 'to' => $t] : ['from' => $t, 'to' => $f];
            } else {
                $rangeKey = '';
            }
        }
        if ($range === null && $rangeKey !== 'custom') {
            $rangeKey = '';
        }

        View::render('dashboard/index', [
            'title' => 'Dashboard',
            'user' => $user,
            'organization' => $org,
            'displayName' => OrganizationService::displayName($org),
            'salesmen' => $salesmen,
            'salesman' => $salesman,
            'stats' => DashboardStats::collect((int) $org['id'], $salesman ? (int) $salesman['id'] : null, $range),
            'range' => $range,
            'rangeKey' => $rangeKey,
            'breadcrumbs' => [['label' => 'Dashboard']],
        ]);
    }
}
