<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Models\AuditLog;
use App\Models\Salesman;
use App\Services\OrganizationService;
use App\Services\SalesmanService;

final class SalesmanController
{
    public function index(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $search = mb_substr($request->string('q'), 0, 100);

        View::render('salesmen/index', [
            'title' => 'Salesmen',
            'user' => $user,
            'organization' => $org,
            'displayName' => OrganizationService::displayName($org),
            'salesmen' => Salesman::search((int) $org['id'], $search),
            'search' => $search,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'href' => url('/dashboard')],
                ['label' => 'Salesmen'],
            ],
        ]);
    }

    public function store(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $input = ['name' => $request->string('name')];
        $errors = SalesmanService::validate($input);
        if ($errors) {
            Session::flashErrors($errors, $input);
            Session::toast('error', $errors['name'] ?? 'Please correct the salesman name.');
            redirect('/salesmen');
        }

        $created = Salesman::create((int) $org['id'], $input['name']);
        if ($created) {
            Salesman::setWhatsapp((int) $org['id'], (int) $created['id'], $request->string('whatsapp'));
        }
        if ($created && ($iqErr = Salesman::setIqama((int) $org['id'], (int) $created['id'], $request->string('iqama_number')))) {
            Session::toast('error', 'Salesman added, but the iqama number was not saved: ' . $iqErr);
            redirect('/salesmen');
        }
        if ($created === null) {
            Session::toast('error', 'All 4-digit salesman IDs are in use.');
            redirect('/salesmen');
        }

        AuditLog::record((int) $org['id'], (int) $user['id'], 'salesman.created', ['salesman_id' => $created['id'], 'code' => $created['code']], $request->ip);
        Session::toast('success', 'Salesman added. ID: ' . $created['code']);
        redirect('/salesmen');
    }

    public function update(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $id = (int) $request->string('id');
        if (!Salesman::find((int) $org['id'], $id)) {
            Session::toast('error', 'Salesman not found.');
            redirect('/salesmen');
        }

        $input = ['name' => $request->string('name')];
        $errors = SalesmanService::validate($input);
        if ($errors) {
            Session::toast('error', $errors['name'] ?? 'Please correct the salesman name.');
            redirect('/salesmen');
        }

        Salesman::updateName((int) $org['id'], $id, $input['name']);
        Salesman::setWhatsapp((int) $org['id'], $id, $request->string('whatsapp'));
        if ($iqErr = Salesman::setIqama((int) $org['id'], $id, $request->string('iqama_number'))) {
            Session::toast('error', $iqErr);
            redirect('/salesmen');
        }
        AuditLog::record((int) $org['id'], (int) $user['id'], 'salesman.updated', ['salesman_id' => $id], $request->ip);
        Session::toast('success', 'Salesman updated.');
        redirect('/salesmen');
    }

    public function delete(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $id = (int) $request->string('id');
        // A salesman with any record is never deleted (audit and owner protection): deactivate instead.
        $records = Salesman::records((int) $org['id'], $id);
        if (array_sum($records) > 0) {
            $parts = [];
            foreach ($records as $k => $n) {
                if ($n > 0) {
                    $parts[] = $n . ' ' . $k;
                }
            }
            Session::toast('error', 'This salesman cannot be deleted: ' . implode(', ', $parts) . ' are in his name. Deactivate him instead; all his records stay.');
            redirect('/salesmen');
        }
        if (Salesman::delete((int) $org['id'], $id)) {
            AuditLog::record((int) $org['id'], (int) $user['id'], 'salesman.deleted', ['salesman_id' => $id], $request->ip);
            Session::toast('success', 'Salesman deleted.');
        } else {
            Session::toast('error', 'Salesman not found.');
        }
        redirect('/salesmen');
    }

    /** Quick add from the quotation form. Answers with JSON. */
    /** Activate / deactivate a salesman (his records always stay). */
    public function status(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $id = (int) $request->string('id');
        $active = $request->string('active') === '1';
        if (Salesman::setActive((int) $org['id'], $id, $active)) {
            AuditLog::record((int) $org['id'], (int) $user['id'], $active ? 'salesman.activated' : 'salesman.deactivated', ['salesman_id' => $id], $request->ip);
            Session::toast('success', $active ? 'Salesman activated.' : 'Salesman deactivated. His records stay; no new documents can be made in his name.');
        } else {
            Session::toast('error', 'Salesman not found.');
        }
        redirect('/salesmen');
    }

    public function quick(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $input = ['name' => $request->string('name')];
        $errors = SalesmanService::validate($input);
        if ($errors) {
            $this->json(['ok' => false, 'error' => $errors['name'] ?? 'Enter a valid name.'], 422);
        }

        $created = Salesman::create((int) $org['id'], $input['name']);
        if ($created === null) {
            $this->json(['ok' => false, 'error' => 'All 4-digit salesman IDs are in use.'], 422);
        }

        AuditLog::record((int) $org['id'], (int) $user['id'], 'salesman.created', ['salesman_id' => $created['id'], 'code' => $created['code']], $request->ip);
        $this->json(['ok' => true, 'id' => $created['id'], 'code' => $created['code'], 'name' => $input['name']]);
    }

    private function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
