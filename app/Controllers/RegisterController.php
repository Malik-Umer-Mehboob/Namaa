<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Services\AuthService;

final class RegisterController
{
    public function show(Request $request): void
    {
        Auth::guestRedirectIfAuthenticated();
        View::render('auth/register', [
            'title' => 'Create company account',
        ], 'layouts/auth');
    }

    public function store(Request $request): void
    {
        Auth::guestRedirectIfAuthenticated();
        $input = [
            'company_name' => $request->string('company_name'),
            'contact_person_name' => $request->string('contact_person_name'),
            'username' => strtolower($request->string('username')),
            'email' => $request->string('email'),
            'mobile_country' => $request->string('mobile_country') ?: '+966',
            'mobile_number' => $request->string('mobile_number'),
            'password' => (string) $request->input('password', ''),
            'password_confirmation' => (string) $request->input('password_confirmation', ''),
            'terms' => $request->input('terms'),
        ];

        $result = AuthService::register($input, $request->ip);
        if (!$result['ok']) {
            Session::flashErrors($result['errors'], $input);
            redirect('/register');
        }

        if (!empty($result['pending'])) {
            Session::toast('success', 'Account created. It is waiting for approval; you can sign in as soon as it is approved.');
            redirect('/login');
        }
        Session::toast('success', 'Account created. Complete your organization profile to continue.');
        if (($intended = Session::get('intended')) && str_starts_with((string) $intended, '/billing')) {
            Session::forget('intended');
            redirect((string) $intended);
        }
        redirect('/settings/organization');
    }
}
