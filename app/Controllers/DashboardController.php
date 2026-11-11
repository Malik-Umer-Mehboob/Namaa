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
        $salesmen = Salesman::options((int) $org['id']);
        $salesmanId = (int) $request->string('salesman');
        $salesman = null;
        foreach ($salesmen as $sm) {
            if ((int) $sm['id'] === $salesmanId) {
                $salesman = $sm;
            }
        }

        View::render('dashboard/index', [
            'title' => 'Dashboard',
            'user' => $user,
            'organization' => $org,
            'displayName' => OrganizationService::displayName($org),
            'salesmen' => $salesmen,
            'salesman' => $salesman,
            'stats' => DashboardStats::collect((int) $org['id'], $salesman ? (int) $salesman['id'] : null),
            'breadcrumbs' => [['label' => 'Dashboard']],
        ]);
    }
}
