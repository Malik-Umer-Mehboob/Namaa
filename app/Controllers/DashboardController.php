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
            'breadcrumbs' => [['label' => 'Dashboard']],
        ]);
    }
}
