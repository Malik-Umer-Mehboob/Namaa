<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Services\OrganizationService;

final class HomeController
{
    public function index(Request $request): void
    {
        if (!Auth::check()) {
            redirect('/login');
        }
        $org = Auth::organization();
        if ($org && !OrganizationService::isComplete($org)) {
            redirect('/settings/organization');
        }
        redirect('/dashboard');
    }
}
