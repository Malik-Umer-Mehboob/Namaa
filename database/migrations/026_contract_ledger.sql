-- Contract paper price per salesman (for a one-year contract) and when it last changed.
ALTER TABLE salesmen
    ADD COLUMN contract_price DECIMAL(12,2) NULL,
    ADD COLUMN contract_price_updated_at DATETIME NULL;

-- Every price change, so the history is never lost.
CREATE TABLE salesman_price_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    salesman_id BIGINT UNSIGNED NOT NULL,
    old_price DECIMAL(12,2) NULL,
    new_price DECIMAL(12,2) NOT NULL,
    changed_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    KEY sph_salesman (organization_id, salesman_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The price is locked on the contract when it is made; amount = price x years. Paid / pending per contract.
ALTER TABLE contracts
    ADD COLUMN salesman_price DECIMAL(12,2) NULL AFTER salesman_id,
    ADD COLUMN amount DECIMAL(12,2) NULL AFTER salesman_price,
    ADD COLUMN payment_status VARCHAR(10) NOT NULL DEFAULT 'pending' AFTER amount,
    ADD COLUMN paid_at DATETIME NULL AFTER payment_status,
    ADD KEY contracts_salesman (organization_id, salesman_id, created_at);
