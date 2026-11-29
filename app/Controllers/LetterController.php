<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Models\AuditLog;
use App\Models\Letter;

/** Open letters: write on the company's letterhead, save, print or download as PDF (A4). */
final class LetterController
{
    public function index(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $search = trim(mb_substr($request->string('q'), 0, 60));
        View::render('letters/index', [
            'title' => 'Open letters',
            'user' => $user,
            'organization' => $org,
            'letters' => Letter::all((int) $org['id'], $search),
            'search' => $search,
            'breadcrumbs' => [['label' => 'Open letters']],
        ]);
    }

    public function form(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $id = (int) $request->string('id');
        $letter = $id > 0 ? Letter::find((int) $org['id'], $id) : null;
        View::render('letters/form', [
            'title' => $letter ? 'Edit letter' : 'New letter',
            'user' => $user,
            'organization' => $org,
            'letter' => $letter,
            'breadcrumbs' => [['label' => 'Open letters', 'href' => url('/letters')], ['label' => $letter ? $letter['letter_number'] : 'New letter']],
        ]);
    }

    public function store(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $id = (int) $request->string('id');
        $existing = $id > 0 ? Letter::find((int) $org['id'], $id) : null;
        $in = ['letter_date' => $request->string('letter_date'), 'subject' => $request->string('subject'), 'recipient' => $request->string('recipient'), 'body' => (string) $request->input('body', '')];
        $res = Letter::save((int) $org['id'], (int) $user['id'], $in, $existing);
        if (!$res['ok']) {
            Session::flashErrors($res['errors'], $in);
            Session::toast('error', 'Please check the highlighted fields.');
            redirect('/letters/edit' . ($existing ? '?id=' . $id : ''));
        }
        AuditLog::record((int) $org['id'], (int) $user['id'], $existing ? 'letter.updated' : 'letter.created', ['id' => $res['id']], $request->ip);
        Session::toast('success', 'Letter saved.');
        redirect('/letters?saved=' . (int) $res['id']);
    }

    public function view(Request $request): void
    {
        Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $letter = Letter::find((int) $org['id'], (int) $request->string('id'));
        if (!$letter) {
            Session::toast('error', 'Letter not found.');
            redirect('/letters');
        }
        View::render('letters/print', [
            'organization' => $org,
            'letter' => $letter,
            'countries' => \App\Services\CustomerService::COUNTRIES,
            'countryAr' => \App\Services\QuotationService::COUNTRY_AR,
            'isPdf' => $request->string('pdf') === '1',
        ], null);
    }
}
