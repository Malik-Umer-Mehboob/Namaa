ALTER TABLE invoices
    ADD COLUMN expiry_date DATE NULL AFTER invoice_date;

UPDATE invoices SET expiry_date = DATE_ADD(invoice_date, INTERVAL 30 DAY) WHERE expiry_date IS NULL;
