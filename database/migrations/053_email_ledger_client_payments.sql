-- E-mail ledger: keep the message itself and who it went to (a client or any other address).
ALTER TABLE email_log
    ADD COLUMN body MEDIUMTEXT NULL AFTER subject,
    ADD COLUMN recipient_type VARCHAR(10) NOT NULL DEFAULT 'client' AFTER to_name,
    ADD KEY email_log_org (organization_id);

-- Client payments kept by the super admin: what a client has to pay (charge) and what he paid (payment, cash or bank).
CREATE TABLE IF NOT EXISTS client_billing (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    kind VARCHAR(10) NOT NULL,
    entry_date DATE NOT NULL,
    due_date DATE NULL,
    amount DECIMAL(12,2) NOT NULL,
    method VARCHAR(10) NULL,
    description VARCHAR(255) NULL,
    created_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    KEY client_billing_org (organization_id, entry_date),
    CONSTRAINT client_billing_org_fk FOREIGN KEY (organization_id) REFERENCES organizations (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
