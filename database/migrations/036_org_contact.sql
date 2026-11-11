-- Company email and phone printed in the header of invoices, quotations and delivery notes (like Wafeq).
ALTER TABLE organizations
    ADD COLUMN contact_email VARCHAR(191) NULL,
    ADD COLUMN contact_phone VARCHAR(30) NULL;
