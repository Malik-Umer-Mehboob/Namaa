<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Models\Billing;
use App\Models\SiteSettings;

/** Public JSON for the separate website: plans, prices and texts set in Super Admin. */
final class SiteApiController
{
    public function show(Request $request): void
    {
        $plans = array_map(static fn (array $p): array => [
            'code' => (string) $p['code'],
            'featured' => (int) $p['is_featured'] === 1,
            'monthly' => (float) $p['price_monthly'],
            'yearly' => (float) $p['price_yearly'],
            'name_en' => (string) $p['name_en'],
            'name_ar' => (string) $p['name_ar'],
            'features_en' => Billing::features($p, false),
            'features_ar' => Billing::features($p, true),
        ], Billing::plans());
        $seller = Billing::seller();
        header('Content-Type: application/json; charset=utf-8');
        header('Access-Control-Allow-Origin: *');
        header('Cache-Control: public, max-age=300');
        echo json_encode([
            'plans' => $plans,
            'trial_days' => Billing::trialDays(),
            'hero' => [
                'title_en' => SiteSettings::get('hero_title_en'), 'title_ar' => SiteSettings::get('hero_title_ar'),
                'lead_en' => SiteSettings::get('hero_lead_en'), 'lead_ar' => SiteSettings::get('hero_lead_ar'),
            ],
            'company' => [
                'name_en' => $seller['name_en'], 'name_ar' => $seller['name_ar'], 'cr' => $seller['cr'], 'vat' => $seller['vat'],
                'address_en' => $seller['address'], 'address_ar' => SiteSettings::get('address_ar'),
                'email' => $seller['email'], 'phone' => $seller['phone'], 'whatsapp' => $seller['whatsapp'],
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
