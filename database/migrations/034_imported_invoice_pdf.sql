-- The original PDF of an imported invoice (from Wafeq, Zoho or another program).
ALTER TABLE imported_invoices ADD COLUMN pdf_path VARCHAR(255) NULL AFTER total;
