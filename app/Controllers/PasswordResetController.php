<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Services\AuthService;

final class PasswordResetController
{
    public function requestForm(Request $request): void
    {
        Auth::guestRedirectIfAuthenticated();
        View::render('auth/forgot', [
            'title' => 'Forgot password',
            'debugLink' => Session::get('_debug_reset_link'),
        ], 'layouts/auth');
        Session::forget('_debug_reset_link');
    }

    public function sendLink(Request $request): void
    {
        Auth::guestRedirectIfAuthenticated();
        $email = strtolower($request->string('email'));
        $v = Validator::make(['email' => $email])->required('email', 'Email address')->email('email');
        if ($v->fails()) {
            Session::flashErrors($v->errors(), ['email' => $email]);
            redirect('/forgot-password');
        }
        AuthService::sendResetLink($email);
        Session::toast('success', 'If that email is registered, password reset instructions have been sent.');
        redirect('/forgot-password');
    }

    public function resetForm(Request $request): void
    {
        Auth::guestRedirectIfAuthenticated();
        View::render('auth/reset', [
            'title' => 'Reset password',
            'email' => $request->string('email'),
            'token' => $request->string('token'),
        ], 'layouts/auth');
    }

    public function reset(Request $request): void
    {
        Auth::guestRedirectIfAuthenticated();
        $input = [
            'email' => strtolower($request->string('email')),
            'token' => $request->string('token'),
            'password' => (string) $request->input('password', ''),
            'password_confirmation' => (string) $request->input('password_confirmation', ''),
        ];
        $v = Validator::make($input)
            ->required('email', 'Email address')->email('email')
            ->required('token', 'Reset token')
            ->required('password', 'Password')->password('password')
            ->confirmed('password', 'password_confirmation');
        if ($v->fails()) {
            Session::flashErrors($v->errors(), $input);
            redirect('/reset-password?token=' . urlencode($input['token']) . '&email=' . urlencode($input['email']));
        }
        $ok = AuthService::resetPassword($input['email'], $input['token'], $input['password']);
        if (!$ok) {
            Session::toast('error', 'This reset link is invalid or has expired.');
            redirect('/forgot-password');
        }
        Session::toast('success', 'Password updated. You can now sign in.');
        redirect('/login');
    }
}
