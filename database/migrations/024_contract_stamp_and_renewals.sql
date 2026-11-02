-- Separate stamp printed on contracts (like the quotation and invoice stamps).
ALTER TABLE organizations
    ADD COLUMN contract_stamp_path VARCHAR(255) NULL AFTER invoice_stamp_mime,
    ADD COLUMN contract_stamp_mime VARCHAR(40) NULL AFTER contract_stamp_path;

-- Renewals: the new contract points to the one it renews; the old one records its renewal.
ALTER TABLE contracts
    ADD COLUMN renewal_of_id BIGINT UNSIGNED NULL AFTER end_hijri,
    ADD COLUMN renewed_by_id BIGINT UNSIGNED NULL AFTER renewal_of_id,
    ADD KEY contracts_end (organization_id, end_date);
