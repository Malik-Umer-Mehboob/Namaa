ALTER TABLE organizations
    ADD COLUMN invoice_stamp_path VARCHAR(255) NULL AFTER stamp_mime,
    ADD COLUMN invoice_stamp_mime VARCHAR(40) NULL AFTER invoice_stamp_path;
