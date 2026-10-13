<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;

final class LogoutController
{
    public function store(Request $request): void
    {
        Auth::logout();
        Session::start();
        Session::toast('success', 'You have been signed out.');
        redirect('/login');
    }
}
