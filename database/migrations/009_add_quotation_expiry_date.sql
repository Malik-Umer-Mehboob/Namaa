ALTER TABLE quotations
    ADD COLUMN expiry_date DATE NULL AFTER quote_date;

UPDATE quotations SET expiry_date = DATE_ADD(quote_date, INTERVAL 30 DAY) WHERE expiry_date IS NULL;
