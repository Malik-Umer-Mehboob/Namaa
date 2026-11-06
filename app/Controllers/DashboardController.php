<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\View;
use App\Services\OrganizationService;

final class DashboardController
{
    public function index(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        View::render('dashboard/index', [
            'title' => 'Dashboard',
            'user' => $user,
            'organization' => $org,
            'displayName' => OrganizationService::displayName($org),
            // Reminder: contracts that end within 10 days and were not renewed yet.
            'endingContracts' => \App\Models\Contract::endingSoon((int) $org['id'], 10),
            // Reminder: refill invoices whose next refill is within 10 days.
            'dueRefills' => \App\Models\RefillTracker::dueSoon((int) $org['id']),
            'breadcrumbs' => [['label' => 'Dashboard']],
        ]);
    }
}
