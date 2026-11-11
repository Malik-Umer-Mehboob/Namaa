<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Env;
use App\Core\I18n;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Models\AuditLog;
use App\Models\Billing;
use App\Services\Moyasar;

/** Settings → Billing: plans, paying with Moyasar (mada / Visa / Mastercard), receipts. */
final class BillingController
{
    public function index(Request $request): void
    {
        $this->rememberIfGuest($request);
        $user = Auth::requireUser();
        $org = Auth::requireOrganization();
        View::render('billing/index', [
            'title' => 'Subscription & billing',
            'user' => $user,
            'organization' => $org,
            'plans' => Billing::plans(),
            'current' => !empty($org['plan_id']) ? Billing::plan((int) $org['plan_id']) : null,
            'daysLeft' => Billing::daysLeft($org),
            'history' => Billing::history((int) $org['id']),
            'period' => $request->string('period') === 'yearly' ? 'yearly' : ($request->string('period') === 'monthly' ? 'monthly' : (($org['plan_period'] ?? '') === 'yearly' ? 'yearly' : 'monthly')),
            'graceDays' => Billing::graceDays(),
            'chosen' => $request->string('plan'),
            'configured' => Moyasar::configured(),
            'breadcrumbs' => [['label' => 'Subscription']],
        ]);
    }

    /** Card form (Moyasar) for one plan and period; the agreement must be ticked first. */
    public function checkout(Request $request): void
    {
        $this->rememberIfGuest($request);
        $user = Auth::requireUser();
        $org = Auth::requireOrganization();
        $plan = Billing::plan($request->string('plan'));
        $period = $request->string('period') === 'yearly' ? 'yearly' : 'monthly';
        if (!$plan || (int) $plan['is_active'] !== 1) {
            Session::toast('error', 'Choose a plan.');
            redirect('/billing');
        }
        if ($request->method !== 'POST' || $request->string('agree') !== '1') {
            Session::toast('error', 'Please read and accept the agreement first.');
            redirect('/billing?' . http_build_query(['plan' => $plan['code'], 'period' => $period]));
        }
        if (!Moyasar::configured()) {
            Session::toast('error', 'Online payment is not set up yet. Please contact us.');
            redirect('/billing');
        }
        Billing::acceptTerms((int) $org['id']);
        $this->renderCheckout($user, $org, $plan, $period, 'subscription');
    }

    /** Change the saved card: a small check payment (refunded at once) saves the new card. */
    public function changeCard(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireOrganization();
        $plan = !empty($org['plan_id']) ? Billing::plan((int) $org['plan_id']) : null;
        if (!$plan || !Moyasar::configured()) {
            Session::toast('error', 'Subscribe to a plan first.');
            redirect('/billing');
        }
        $this->renderCheckout($user, $org, $plan, (string) ($org['plan_period'] ?: 'monthly'), 'card_update');
    }

    /** Turns automatic renewal on or off. */
    public function autoRenew(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireOrganization();
        $on = $request->string('on') === '1';
        Billing::setAutoRenew((int) $org['id'], $on);
        AuditLog::record((int) $org['id'], (int) $user['id'], 'billing.auto_renew', ['on' => $on], $request->ip);
        Session::toast('success', $on ? 'Automatic renewal is on.' : 'Automatic renewal is off. Your plan runs until its end date.');
        redirect('/billing');
    }

    /** Removes the saved card or stops the subscription (access ends after the relief day; data is kept). */
    public function stop(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireOrganization();
        $removeCard = $request->string('what') === 'card';
        Billing::stop((int) $org['id'], $removeCard);
        AuditLog::record((int) $org['id'], (int) $user['id'], $removeCard ? 'billing.card_removed' : 'billing.cancelled', [], $request->ip);
        Session::toast('success', ($removeCard ? 'Card removed and subscription stopped.' : 'Subscription stopped.')
            . ' You can work until the end of today; after that the account is locked until you subscribe again with a card. Your data is kept.');
        redirect('/billing');
    }

    private function renderCheckout(array $user, array $org, array $plan, string $period, string $purpose): void
    {
        $pay = Billing::startPayment((int) $org['id'], $plan, $period, $purpose);
        $arabic = I18n::isArabic();
        View::render('billing/checkout', [
            'title' => $purpose === 'card_update' ? 'Change card' : 'Pay',
            'user' => $user,
            'organization' => $org,
            'plan' => $plan,
            'period' => $period,
            'pay' => $pay,
            'purpose' => $purpose,
            'publishableKey' => Moyasar::publishableKey(),
            'isTest' => Moyasar::isTest(),
            'callbackUrl' => self::origin() . url('/billing/callback'),
            'description' => ($purpose === 'card_update' ? 'Namaa card check' : 'Namaa ' . ($arabic ? $plan['name_ar'] : $plan['name_en']) . ' (' . $period . ')') . ' · ' . $pay['reference'],
            'breadcrumbs' => [['label' => 'Subscription', 'href' => url('/billing')], ['label' => $purpose === 'card_update' ? 'Change card' : 'Pay']],
        ]);
    }

    /** Moyasar sends the payer back here; the payment is checked with Moyasar before anything changes. */
    public function callback(Request $request): void
    {
        Auth::requireUser();
        $id = $request->string('id');
        $result = $id !== '' ? Billing::confirm($id) : ['ok' => false, 'message' => 'The payment was not completed.', 'payment' => null];
        if ($result['ok'] && $result['payment']) {
            AuditLog::record((int) $result['payment']['organization_id'], (int) Auth::id(), 'billing.paid', ['reference' => $result['payment']['reference']], $request->ip);
            Session::toast('success', $result['message']);
            if (($result['payment']['purpose'] ?? '') === 'card_update') {
                redirect('/billing');
            }
            redirect('/billing/receipt?id=' . (int) $result['payment']['id']);
        }
        Session::toast('error', $result['message']);
        redirect('/billing');
    }

    /** Moyasar server-to-server notice (in case the payer closed the browser). */
    public function webhook(Request $request): void
    {
        $raw = (string) file_get_contents('php://input');
        $data = json_decode($raw, true);
        $secret = trim((string) Env::get('MOYASAR_WEBHOOK_SECRET', ''));
        header('Content-Type: application/json');
        if (!is_array($data) || $secret === '' || !hash_equals($secret, (string) ($data['secret_token'] ?? ''))) {
            http_response_code(401);
            echo '{"ok":false}';
            exit;
        }
        $id = (string) ($data['data']['id'] ?? '');
        $result = $id !== '' ? Billing::confirm($id) : ['ok' => false];
        echo json_encode(['ok' => (bool) $result['ok']]);
        exit;
    }

    /** Printable receipt (tax invoice of the subscription). */
    public function receipt(Request $request): void
    {
        Auth::requireUser();
        $org = Auth::requireOrganization();
        $p = Billing::paymentById((int) $org['id'], (int) $request->string('id'));
        if (!$p || $p['status'] !== 'paid') {
            redirect('/billing');
        }
        View::render('billing/receipt', ['payment' => $p, 'organization' => $org, 'seller' => Billing::seller()], null);
    }

    /** A visitor who picked a plan on the website signs up / in first, then comes back here. */
    private function rememberIfGuest(Request $request): void
    {
        if (!Auth::check()) {
            Session::put('intended', '/billing' . ($request->string('plan') !== '' ? '?' . http_build_query(['plan' => $request->string('plan'), 'period' => $request->string('period', 'monthly')]) : ''));
            redirect('/register');
        }
    }

    /** scheme://host of this site (APP_URL in .env when set, otherwise the current request). */
    private static function origin(): string
    {
        $app = (string) Env::get('APP_URL', '');
        $scheme = parse_url($app, PHP_URL_SCHEME);
        $host = parse_url($app, PHP_URL_HOST);
        if ($scheme && $host) {
            $port = parse_url($app, PHP_URL_PORT);
            return $scheme . '://' . $host . ($port ? ':' . $port : '');
        }
        return ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    }
}
