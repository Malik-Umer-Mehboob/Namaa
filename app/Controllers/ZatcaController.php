<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Core\AdminAuth;
use App\Models\AdminClients;
use App\Models\Organization;
use App\Models\SuperAdmin;
use App\Models\ZatcaDevice;
use App\Services\OrganizationService;
use App\Services\ZatcaApi;
use App\Services\ZatcaOnboarding;
use App\Services\ZatcaHealth;

/**
 * ZATCA settings of a client company: environment, EGS device details and onboarding.
 * Managed only by the super admin (Super admin → client → ZATCA); clients do not see these settings.
 */
final class ZatcaController
{
    public function show(Request $request): void
    {
        [$admin, $org] = $this->context($request);

        $device = ZatcaDevice::active((int) $org['id']);
        View::render('settings/zatca', [
            'zBase' => admin_path('/clients/zatca'),
            'orgId' => (int) $org['id'],
            'clientName' => AdminClients::name($org),
            'admin' => $admin,
            'title' => 'ZATCA e-invoicing',
            'organization' => $org,
            'displayName' => OrganizationService::displayName($org),
            'device' => $device,
            'checklist' => ZatcaOnboarding::sellerChecklist($org),
            'sellerReady' => ZatcaOnboarding::sellerReady($org),
            'events' => ZatcaDevice::events((int) $org['id']),
            'apiUrl' => ZatcaApi::baseUrl($device['environment'] ?? 'sandbox'),
            'health' => ZatcaHealth::checks((int) $org['id'], $device,
                (($_SERVER['HTTPS'] ?? '') !== '' && ($_SERVER['HTTPS'] ?? '') !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'),
            'breadcrumbs' => [
                ['label' => 'Clients', 'href' => url(admin_path())],
                ['label' => AdminClients::name($org), 'href' => url(admin_path('/clients/view?id=') . (int) $org['id'])],
                ['label' => 'ZATCA'],
            ],
        ], 'layouts/admin');
    }

    /** Saves the environment and device details (only while no key has been made for the device). */
    public function save(Request $request): void
    {
        [$admin, $org] = $this->context($request);

        $input = [
            'environment' => $request->string('environment'),
            'common_name' => $request->string('common_name'),
            'branch_name' => $request->string('branch_name'),
            'location' => $request->string('location'),
            'industry' => $request->string('industry'),
            'standard' => $request->string('type_standard') === '1',
            'simplified' => $request->string('type_simplified') === '1',
        ];
        $errors = self::validateDetails($input);
        if ($errors) {
            Session::flashErrors($errors, [
                'environment' => $input['environment'], 'common_name' => $input['common_name'], 'branch_name' => $input['branch_name'],
                'location' => $input['location'], 'industry' => $input['industry'],
                'type_standard' => $input['standard'] ? '1' : '0', 'type_simplified' => $input['simplified'] ? '1' : '0',
            ]);
            Session::toast('error', 'Please correct the highlighted fields.');
            redirect($this->back($org));
        }
        $data = [
            'environment' => $input['environment'],
            'common_name' => $input['common_name'],
            'branch_name' => $input['branch_name'],
            'location' => $input['location'],
            'industry' => $input['industry'],
            'invoice_type_code' => ($input['standard'] ? '1' : '0') . ($input['simplified'] ? '1' : '0') . '00',
        ];

        $device = ZatcaDevice::active((int) $org['id']);
        if (!$device) {
            ZatcaDevice::create((int) $org['id'], $data + ['serial_number' => ZatcaOnboarding::newSerial()]);
        } elseif (!ZatcaDevice::updateDetails((int) $org['id'], (int) $device['id'], $data)) {
            Session::toast('error', 'This device already has a key and certificate request. Use “Start over” to change its details or environment.');
            redirect($this->back($org));
        }
        SuperAdmin::log((int) $admin['id'], (int) $org['id'], 'zatca.settings_saved', json_encode(['environment' => $data['environment']]), $request->ip);
        Session::toast('success', 'ZATCA settings saved.');
        redirect($this->back($org));
    }

    /** "Connect to ZATCA": creates the key and CSR if needed, then requests the Compliance CSID with the OTP. */
    public function connect(Request $request): void
    {
        [$admin, $org] = $this->context($request);

        $device = ZatcaDevice::active((int) $org['id']);
        if (!$device) {
            Session::toast('error', 'Save the environment and device details first.');
            redirect($this->back($org));
        }
        if (!ZatcaOnboarding::sellerReady($org)) {
            Session::toast('error', 'Complete the seller details in Settings → Organization first.');
            redirect($this->back($org));
        }
        if (!in_array($device['status'], ['new', 'keys_ready'], true)) {
            Session::toast('error', 'This device already has its compliance certificate.');
            redirect($this->back($org));
        }

        try {
            $keys = ZatcaOnboarding::prepareKeys($org, $device);
            if (!$keys['ok']) {
                Session::toast('error', 'Could not create the key and CSR: ' . $keys['error']);
                redirect($this->back($org));
            }
            $device = ZatcaDevice::active((int) $org['id']);
            $result = ZatcaOnboarding::requestComplianceCsid($org, $device, $request->string('otp'));
        } catch (\RuntimeException $e) {
            // e.g. APP_KEY missing: a clear message, no secrets in it.
            Session::toast('error', $e->getMessage());
            redirect($this->back($org));
        }

        SuperAdmin::log((int) $admin['id'], (int) $org['id'], 'zatca.compliance_csid', json_encode(['ok' => $result['ok']]), $request->ip);
        if ($result['ok']) {
            Session::toast('success', 'ZATCA issued the compliance certificate (Compliance CSID) for this device.');
        } else {
            Session::toast('error', 'ZATCA step failed: ' . $result['error'] . ' The key and CSR are kept, so you can try again with a new OTP.');
        }
        redirect($this->back($org));
    }

    /** Steps 3 and 4: compliance checks, then the production certificate. */
    public function finish(Request $request): void
    {
        [$admin, $org] = $this->context($request);

        $device = ZatcaDevice::active((int) $org['id']);
        if (!$device || !in_array($device['status'], ['compliance_csid', 'compliance_passed'], true)) {
            Session::toast('error', 'Get the compliance certificate first.');
            redirect($this->back($org));
        }

        try {
            if ($device['status'] === 'compliance_csid') {
                $checks = ZatcaOnboarding::runComplianceChecks($org, $device);
                if (!$checks['ok']) {
                    $failed = array_filter($checks['results'], static fn ($r) => !$r['ok']);
                    $first = $failed ? reset($failed) : null;
                    Session::toast('error', 'Compliance checks did not all pass' . ($first ? ' (' . $first['label'] . ': ' . mb_substr($first['summary'], 0, 300) . ')' : '') . '. See Activity for every result.');
                    redirect($this->back($org));
                }
                $device = ZatcaDevice::active((int) $org['id']);
            }
            $prod = ZatcaOnboarding::requestProductionCsid($org, $device);
        } catch (\RuntimeException $e) {
            Session::toast('error', $e->getMessage());
            redirect($this->back($org));
        }

        SuperAdmin::log((int) $admin['id'], (int) $org['id'], 'zatca.onboarding_finished', json_encode(['ok' => $prod['ok']]), $request->ip);
        Session::toast($prod['ok'] ? 'success' : 'error', $prod['ok']
            ? 'All compliance checks passed and ZATCA issued the production certificate. This device is connected.'
            : 'Compliance checks passed, but the production certificate failed: ' . $prod['error'] . ' You can try again.');
        redirect($this->back($org));
    }

    /** "Start over": a new device with new details/keys. The old one is kept (inactive) for the audit trail. */
    public function reset(Request $request): void
    {
        [$admin, $org] = $this->context($request);

        if (strtoupper($request->string('confirm')) !== 'START OVER') {
            Session::toast('error', 'Type START OVER to confirm.');
            redirect($this->back($org));
        }
        $device = ZatcaDevice::active((int) $org['id']);
        if ($device) {
            ZatcaDevice::create((int) $org['id'], [
                'environment' => $device['environment'],
                'common_name' => $device['common_name'],
                'branch_name' => $device['branch_name'],
                'location' => $device['location'],
                'industry' => $device['industry'],
                'invoice_type_code' => $device['invoice_type_code'],
                'serial_number' => ZatcaOnboarding::newSerial(),
            ]);
            ZatcaDevice::log((int) $org['id'], (int) $device['id'], 'device_replaced', null, 'Started over; device ' . $device['common_name'] . ' kept as inactive.');
        }
        SuperAdmin::log((int) $admin['id'], (int) $org['id'], 'zatca.start_over', json_encode([]), $request->ip);
        Session::toast('success', 'Started over. You can change the details and environment, then connect again.');
        redirect($this->back($org));
    }

    /** @return array<string,string> */
    private static function validateDetails(array $in): array
    {
        $errors = [];
        if (!isset(ZatcaDevice::ENVIRONMENTS[$in['environment']])) {
            $errors['environment'] = 'Choose an environment.';
        }
        if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9 _-]{2,63}$/', $in['common_name'])) {
            $errors['common_name'] = 'Use 3–64 letters, numbers, spaces, - or _.';
        }
        foreach (['branch_name' => 'Branch', 'location' => 'Location', 'industry' => 'Industry'] as $f => $label) {
            $v = $in[$f];
            if (mb_strlen($v) < 2 || mb_strlen($v) > 100) {
                $errors[$f] = $label . ' must be 2–100 characters.';
            } elseif (\App\Services\ZatcaCsr::clean($v, 100) !== $v) {
                $errors[$f] = $label . ' may use letters, numbers, spaces and - _ . | / ( ) & only.';
            }
        }
        if (!$in['standard'] && !$in['simplified']) {
            $errors['types'] = 'Choose at least one invoice type.';
        }
        return $errors;
    }

    /** Clients no longer manage ZATCA themselves. */
    public function clientNotice(Request $request): void
    {
        \App\Core\Auth::requireUser();
        Session::toast('info', 'ZATCA e-invoicing is set up and managed by your software provider.');
        redirect('/settings');
    }

    /** Super admin + the client company given in ?org= / org field. */
    private function context(Request $request): array
    {
        $admin = AdminAuth::require();
        $org = Organization::find((int) $request->string('org'));
        if (!$org) {
            Session::toast('error', 'Client not found.');
            redirect(admin_path());
        }
        return [$admin, $org];
    }

    private function back(array $org): string
    {
        return admin_path('/clients/zatca?org=') . (int) $org['id'];
    }
}
