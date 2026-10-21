ALTER TABLE invoices
    ADD COLUMN invoice_type VARCHAR(10) NOT NULL DEFAULT 'standard' AFTER invoice_number,
    ADD COLUMN status VARCHAR(10) NOT NULL DEFAULT 'draft' AFTER invoice_type,
    ADD COLUMN issued_at DATETIME NULL AFTER status,
    MODIFY invoice_number VARCHAR(20) NULL,
    MODIFY customer_vat_number VARCHAR(15) NULL,
    MODIFY customer_building_number VARCHAR(10) NULL,
    MODIFY customer_street_address VARCHAR(255) NULL,
    MODIFY customer_district VARCHAR(150) NULL,
    MODIFY customer_city VARCHAR(150) NULL,
    MODIFY customer_postal_code VARCHAR(10) NULL;

UPDATE invoices SET status = 'issued', issued_at = created_at
WHERE invoice_number IS NOT NULL AND date_pending = 0;
