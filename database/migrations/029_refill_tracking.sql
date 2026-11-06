-- Kind of each invoice line (refill / supply / maintenance). Not printed; used for refill tracking.
ALTER TABLE invoice_items ADD COLUMN line_kind VARCHAR(12) NULL AFTER description;

-- An invoice with at least one refill line is a refill invoice; it comes back for refilling on next_refill_date.
ALTER TABLE invoices
    ADD COLUMN is_refill TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN last_refill_date DATE NULL,
    ADD COLUMN next_refill_date DATE NULL,
    ADD KEY invoices_refill (organization_id, is_refill, next_refill_date);
