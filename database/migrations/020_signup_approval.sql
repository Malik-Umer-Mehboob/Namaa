CREATE TABLE app_settings (
    setting_key VARCHAR(64) PRIMARY KEY,
    setting_value VARCHAR(255) NOT NULL,
    updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO app_settings (setting_key, setting_value, updated_at) VALUES ('signup_requires_approval', '0', NOW());

-- Existing companies are already approved.
ALTER TABLE organizations
    ADD COLUMN approval_status VARCHAR(12) NOT NULL DEFAULT 'approved',
    ADD COLUMN approved_at DATETIME NULL;
