-- Contract paper footer: bank details with the bank's logo, a note, a QR code (location / website),
-- and contact details (up to two phones, email, website, address).
ALTER TABLE organizations
    ADD COLUMN footer_bank_name VARCHAR(120) NULL,
    ADD COLUMN footer_beneficiary VARCHAR(191) NULL,
    ADD COLUMN footer_account_no VARCHAR(60) NULL,
    ADD COLUMN footer_iban VARCHAR(40) NULL,
    ADD COLUMN footer_note VARCHAR(255) NULL,
    ADD COLUMN footer_phone2 VARCHAR(30) NULL,
    ADD COLUMN footer_website VARCHAR(191) NULL,
    ADD COLUMN bank_logo_path VARCHAR(255) NULL,
    ADD COLUMN bank_logo_mime VARCHAR(50) NULL,
    ADD COLUMN footer_qr_path VARCHAR(255) NULL,
    ADD COLUMN footer_qr_mime VARCHAR(50) NULL;
