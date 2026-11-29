-- Packages: which features each plan has (JSON list) and the monthly invoice limit (NULL = unlimited).
ALTER TABLE subscription_plans
    ADD COLUMN feature_keys TEXT NULL,
    ADD COLUMN invoice_limit INT UNSIGNED NULL;
-- Extra features switched on by the super admin for one client (paid separately).
ALTER TABLE organizations ADD COLUMN extra_features TEXT NULL;

UPDATE subscription_plans SET name_en = 'Basic', name_ar = 'الأساسية', invoice_limit = 100, feature_keys = '[]' WHERE code = 'basic';
UPDATE subscription_plans SET name_en = 'Premium', name_ar = 'المميزة', invoice_limit = NULL,
    feature_keys = '["quote_modes","delivery_notes","po_proforma","contracts","refills","reporting","open_letters"]' WHERE code = 'pro';
UPDATE subscription_plans SET name_en = 'Advanced', name_ar = 'المتقدمة', invoice_limit = NULL,
    feature_keys = '["quote_modes","delivery_notes","po_proforma","contracts","refills","reporting","open_letters","salesman_ledger","contract_ledger","memo_books","cash_vouchers","imported_invoices","salesman_dashboard"]' WHERE code = 'business';

UPDATE subscription_plans SET features_en = NULL, features_ar = NULL WHERE code IN ('basic', 'pro', 'business');

-- Open letters: free text on the company's letterhead (A4).
CREATE TABLE IF NOT EXISTS letters (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    letter_number VARCHAR(20) NOT NULL,
    letter_date DATE NOT NULL,
    subject VARCHAR(255) NOT NULL,
    recipient VARCHAR(255) NULL,
    body MEDIUMTEXT NOT NULL,
    created_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    deleted_at DATETIME NULL,
    UNIQUE KEY letters_org_no (organization_id, letter_number),
    CONSTRAINT letters_org_fk FOREIGN KEY (organization_id) REFERENCES organizations (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
