-- Subscription plans shown on the landing page, and payments made through Moyasar.
-- Prices are in SAR and include 15% VAT (placeholders until the real prices are set in Super Admin).
CREATE TABLE subscription_plans (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    name_en VARCHAR(60) NOT NULL,
    name_ar VARCHAR(60) NOT NULL,
    price_monthly DECIMAL(10,2) NOT NULL,
    price_yearly DECIMAL(10,2) NOT NULL,
    features_en TEXT NULL,
    features_ar TEXT NULL,
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO subscription_plans (code, name_en, name_ar, price_monthly, price_yearly, features_en, features_ar, is_featured, sort_order, created_at, updated_at) VALUES
('basic', 'Basic', 'الأساسية', 99.00, 990.00,
 'Quotations and invoices\nZATCA Phase 1 and Phase 2\nCredit and debit notes\n1 user',
 'عروض الأسعار والفواتير\nزاتكا المرحلة الأولى والثانية\nالإشعارات الدائنة والمدينة\nمستخدم واحد', 0, 1, NOW(), NOW()),
('pro', 'Professional', 'الاحترافية', 199.00, 1990.00,
 'Everything in Basic\nContracts with Hijri dates\nDelivery notes and refill tracking\nSalesman ledgers and reports\nImport from Wafeq and Zoho',
 'كل مزايا الأساسية\nالعقود بالتاريخ الهجري\nإشعارات التسليم ومتابعة إعادة التعبئة\nدفاتر المندوبين والتقارير\nالاستيراد من وافق وزوهو', 1, 2, NOW(), NOW()),
('business', 'Business', 'الأعمال', 349.00, 3490.00,
 'Everything in Professional\nPriority support\nHelp moving your data\nSetup of ZATCA for you',
 'كل مزايا الاحترافية\nدعم بأولوية\nمساعدة في نقل بياناتك\nنقوم بإعداد زاتكا لك', 0, 3, NOW(), NOW());

CREATE TABLE payments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    plan_id INT UNSIGNED NOT NULL,
    period VARCHAR(8) NOT NULL,
    reference VARCHAR(40) NOT NULL UNIQUE,
    amount DECIMAL(10,2) NOT NULL,
    currency CHAR(3) NOT NULL DEFAULT 'SAR',
    status VARCHAR(12) NOT NULL DEFAULT 'initiated',
    provider VARCHAR(20) NOT NULL DEFAULT 'moyasar',
    provider_payment_id VARCHAR(64) NULL,
    card_brand VARCHAR(20) NULL,
    card_last4 VARCHAR(4) NULL,
    message VARCHAR(255) NULL,
    receipt_number VARCHAR(20) NULL,
    period_start DATE NULL,
    period_end DATE NULL,
    paid_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    UNIQUE KEY payments_provider_id (provider, provider_payment_id),
    KEY payments_org (organization_id, created_at),
    CONSTRAINT payments_org_fk FOREIGN KEY (organization_id) REFERENCES organizations (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE organizations
    ADD COLUMN plan_id INT UNSIGNED NULL,
    ADD COLUMN plan_period VARCHAR(8) NULL;
