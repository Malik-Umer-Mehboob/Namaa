ALTER TABLE invoices
    ADD COLUMN document_type VARCHAR(12) NOT NULL DEFAULT 'invoice' AFTER invoice_type,
    ADD COLUMN original_invoice_id BIGINT UNSIGNED NULL AFTER quotation_number,
    ADD COLUMN original_invoice_number VARCHAR(20) NULL AFTER original_invoice_id,
    ADD COLUMN original_invoice_date DATE NULL AFTER original_invoice_number,
    ADD COLUMN note_reason VARCHAR(255) NULL AFTER original_invoice_date,
    ADD KEY invoices_org_doc (organization_id, document_type, deleted_at),
    ADD KEY invoices_original (original_invoice_id);
