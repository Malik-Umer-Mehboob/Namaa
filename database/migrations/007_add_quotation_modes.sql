ALTER TABLE quotations
    ADD COLUMN quote_mode TINYINT UNSIGNED NOT NULL DEFAULT 1 AFTER quote_number,
    ADD COLUMN vat_enabled TINYINT(1) NOT NULL DEFAULT 1 AFTER discount_amount,
    ADD KEY quotations_org_mode (organization_id, quote_mode, deleted_at);

ALTER TABLE quotation_items
    ADD COLUMN quantity_text VARCHAR(100) NULL AFTER quantity,
    MODIFY unit_price DECIMAL(14,2) NULL;
