-- Retention (المحتجزات): part of the invoice the customer holds back until later.
-- The invoice total and VAT (and what goes to ZATCA) stay the same; only the "net due" is lower.
ALTER TABLE invoices
    ADD COLUMN retention_mode VARCHAR(8) NULL,
    ADD COLUMN retention_value DECIMAL(14,3) NULL,
    ADD COLUMN retention_amount DECIMAL(14,2) NOT NULL DEFAULT 0;
