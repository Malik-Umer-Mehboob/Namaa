-- WhatsApp numbers: customers (documents are sent to them) and salesmen.
ALTER TABLE customers ADD COLUMN phone VARCHAR(25) NULL AFTER contact_name;
ALTER TABLE salesmen ADD COLUMN whatsapp VARCHAR(25) NULL AFTER iqama_number;
-- Contract papers: payment received (date and cash / bank), for the contract statement of account.
ALTER TABLE contracts ADD COLUMN payment_method VARCHAR(10) NULL AFTER paid_at;
