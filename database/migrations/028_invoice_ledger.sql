-- Commission rule per salesman: the company's share of each invoice =
-- subtotal (after discount) x subtotal_pct + VAT x vat_pct + grand total x total_pct.
ALTER TABLE salesmen
    ADD COLUMN inv_subtotal_pct DECIMAL(6,3) NULL,
    ADD COLUMN inv_vat_pct DECIMAL(6,3) NULL,
    ADD COLUMN inv_total_pct DECIMAL(6,3) NULL,
    ADD COLUMN inv_rule_updated_at DATETIME NULL;

CREATE TABLE salesman_rule_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    salesman_id BIGINT UNSIGNED NOT NULL,
    old_rule VARCHAR(60) NULL,
    new_rule VARCHAR(60) NOT NULL,
    changed_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    KEY srh_salesman (organization_id, salesman_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The rule is locked on the invoice when it is issued; the company's share is paid / pending per invoice.
ALTER TABLE invoices
    ADD COLUMN rule_subtotal_pct DECIMAL(6,3) NULL,
    ADD COLUMN rule_vat_pct DECIMAL(6,3) NULL,
    ADD COLUMN rule_total_pct DECIMAL(6,3) NULL,
    ADD COLUMN company_share DECIMAL(14,2) NULL,
    ADD COLUMN share_status VARCHAR(10) NOT NULL DEFAULT 'pending',
    ADD COLUMN share_paid_at DATETIME NULL;
