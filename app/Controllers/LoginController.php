<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Services\AuthService;
use App\Services\OrganizationService;

final class LoginController
{
    public function show(Request $request): void
    {
        Auth::guestRedirectIfAuthenticated();
        View::render('auth/login', [
            'title' => 'Sign in',
        ], 'layouts/auth');
    }

    public function store(Request $request): void
    {
        Auth::guestRedirectIfAuthenticated();
        $login = $request->string('login');
        $password = (string) $request->input('password', '');
        // Always kept signed in on this browser until "Sign out" (client's request).
        $remember = true;

        if ($login === '' || $password === '') {
            Session::flashErrors(['login' => 'Invalid credentials.'], ['login' => $login, 'remember' => $remember ? '1' : '']);
            Session::toast('error', 'Invalid credentials.');
            redirect('/login');
        }

        $result = AuthService::login($login, $password, $remember, $request->ip);
        if (!$result['ok']) {
            Session::flashErrors(['login' => $result['message']], ['login' => $login]);
            Session::toast('error', $result['message']);
            redirect('/login');
        }

        Session::toast('success', 'Welcome back.');
        // A plan chosen on the website before signing in: go straight to paying for it.
        if (($intended = Session::get('intended')) && str_starts_with((string) $intended, '/billing')) {
            Session::forget('intended');
            redirect((string) $intended);
        }
        $org = Auth::organization();
        if ($org && !OrganizationService::isComplete($org)) {
            redirect('/settings/organization');
        }
        redirect('/dashboard');
    }

    /** Arrival on the company's own address with a one-time sign-in from the main address. */
    public function handoff(Request $request): void
    {
        $tenant = \App\Services\Tenancy::tenant();
        $got = $tenant ? \App\Services\Tenancy::takeHandoff($request->string('t'), (int) $tenant['id']) : null;
        $user = $got ? \App\Models\User::find($got['user_id']) : null;
        if (!$tenant || !$got || !$user) {
            Session::toast('error', 'This sign-in link has expired. Please sign in again.');
            redirect('/login');
        }
        \App\Core\Auth::login($user, (int) $tenant['id'], true);
        redirect($got['next']);
    }
}
