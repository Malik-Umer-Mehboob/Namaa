ALTER TABLE quotations
    ADD COLUMN date_pending TINYINT(1) NOT NULL DEFAULT 0 AFTER expiry_date;

ALTER TABLE invoices
    ADD COLUMN date_pending TINYINT(1) NOT NULL DEFAULT 0 AFTER expiry_date;
