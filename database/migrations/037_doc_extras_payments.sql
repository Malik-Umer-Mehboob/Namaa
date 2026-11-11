-- Quotations / invoices: renamable quantity column (e.g. "Hours") and the customer's email / contact number.
ALTER TABLE quotations
    ADD COLUMN qty_label VARCHAR(30) NULL,
    ADD COLUMN qty_label_ar VARCHAR(30) NULL,
    ADD COLUMN contact_email VARCHAR(191) NULL,
    ADD COLUMN contact_phone VARCHAR(30) NULL;
ALTER TABLE invoices
    ADD COLUMN qty_label VARCHAR(30) NULL,
    ADD COLUMN qty_label_ar VARCHAR(30) NULL,
    ADD COLUMN contact_email VARCHAR(191) NULL,
    ADD COLUMN contact_phone VARCHAR(30) NULL,
    -- Whether the customer has paid the invoice (for the dashboard).
    ADD COLUMN payment_status VARCHAR(10) NOT NULL DEFAULT 'unpaid',
    ADD COLUMN paid_at DATETIME NULL;
-- Delivery notes: project / branch of the customer.
ALTER TABLE delivery_notes ADD COLUMN project_name VARCHAR(191) NULL AFTER reference;
