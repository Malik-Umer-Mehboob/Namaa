-- Card subscriptions with automatic renewal (Moyasar saved card), the client's agreement,
-- and editable website content for the public landing page.
ALTER TABLE organizations
    ADD COLUMN auto_renew TINYINT(1) NOT NULL DEFAULT 1,
    ADD COLUMN card_token TEXT NULL,
    ADD COLUMN card_brand VARCHAR(20) NULL,
    ADD COLUMN card_last4 VARCHAR(4) NULL,
    ADD COLUMN card_updated_at DATETIME NULL,
    ADD COLUMN subscription_started_at DATE NULL,
    ADD COLUMN terms_accepted_at DATETIME NULL,
    ADD COLUMN renew_attempts INT NOT NULL DEFAULT 0,
    ADD COLUMN renew_last_error VARCHAR(255) NULL,
    ADD COLUMN renew_last_try_at DATETIME NULL;

ALTER TABLE payments
    ADD COLUMN purpose VARCHAR(12) NOT NULL DEFAULT 'subscription' AFTER period,
    ADD COLUMN refunded_at DATETIME NULL;

CREATE TABLE site_settings (
    setting_key VARCHAR(60) PRIMARY KEY,
    setting_value TEXT NULL,
    updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
