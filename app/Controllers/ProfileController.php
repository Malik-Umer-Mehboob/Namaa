<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Models\User;
use App\Services\OrganizationService;

final class ProfileController
{
    public function edit(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireOrganization();
        View::render('settings/profile', [
            'title' => 'Profile',
            'user' => $user,
            'organization' => $org,
            'displayName' => OrganizationService::displayName($org),
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'href' => OrganizationService::isComplete($org) ? url('/dashboard') : null],
                ['label' => 'Settings', 'href' => url('/settings')],
                ['label' => 'Profile'],
            ],
        ]);
    }

    public function update(Request $request): void
    {
        $user = Auth::requireUser();
        Auth::requireOrganization();

        $name = $request->string('contact_person_name');
        $current = (string) $request->input('current_password', '');
        $new = (string) $request->input('new_password', '');
        $confirm = (string) $request->input('new_password_confirmation', '');

        $v = Validator::make([
            'contact_person_name' => $name,
            'new_password' => $new,
            'new_password_confirmation' => $confirm,
        ]);
        $v->required('contact_person_name', 'Contact person name')
            ->min('contact_person_name', 2, 'Contact person name')
            ->personName('contact_person_name');

        if ($new !== '') {
            $v->password('new_password')->confirmed('new_password', 'new_password_confirmation', 'New password');
            if ($current === '' || !password_verify($current, $user['password_hash'])) {
                $v->fail('current_password', 'Current password is incorrect.');
            }
        }

        if ($v->fails()) {
            Session::flashErrors($v->errors(), ['contact_person_name' => $name]);
            redirect('/settings/profile');
        }

        User::updateProfile((int) $user['id'], $name);
        if ($new !== '') {
            User::updatePassword((int) $user['id'], password_hash($new, PASSWORD_DEFAULT));
        }
        Session::toast('success', 'Profile updated.');
        redirect('/settings/profile');
    }
}
