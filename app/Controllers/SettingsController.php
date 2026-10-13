<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\View;
use App\Services\OrganizationService;

final class SettingsController
{
    public function index(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireOrganization();

        View::render('settings/index', [
            'title' => 'Settings',
            'user' => $user,
            'organization' => $org,
            'displayName' => OrganizationService::displayName($org),
            'setupComplete' => OrganizationService::isComplete($org),
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'href' => url('/dashboard')],
                ['label' => 'Settings'],
            ],
        ]);
    }
}
