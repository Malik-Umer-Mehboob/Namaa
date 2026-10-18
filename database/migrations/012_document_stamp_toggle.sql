ALTER TABLE quotations
    ADD COLUMN show_stamp TINYINT(1) NOT NULL DEFAULT 1 AFTER vat_enabled;

ALTER TABLE invoices
    ADD COLUMN show_stamp TINYINT(1) NOT NULL DEFAULT 1 AFTER total;
