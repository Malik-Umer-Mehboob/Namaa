-- Salesman iqama (residence) number: entered once, printed on cash vouchers.
ALTER TABLE salesmen ADD COLUMN iqama_number VARCHAR(20) NULL AFTER name;

-- Payment received for the company's own records (not ZATCA): date and method, drafts included.
ALTER TABLE invoices ADD COLUMN payment_method VARCHAR(10) NULL AFTER paid_at;

-- Purchase orders and proforma invoices are quotations with another title (made from a Mode 1 quotation).
ALTER TABLE quotations ADD COLUMN doc_kind VARCHAR(20) NOT NULL DEFAULT 'quotation' AFTER quote_mode,
    ADD COLUMN source_quotation_id BIGINT UNSIGNED NULL AFTER doc_kind;

-- Cash vouchers (receipt vouchers) like the printed receipt book.
CREATE TABLE IF NOT EXISTS cash_vouchers (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    voucher_number VARCHAR(20) NOT NULL,
    voucher_date DATE NOT NULL,
    received_from VARCHAR(191) NOT NULL,
    customer_id BIGINT UNSIGNED NULL,
    amount DECIMAL(14,2) NOT NULL,
    method VARCHAR(10) NOT NULL DEFAULT 'cash',
    cheque_number VARCHAR(40) NULL,
    bank_name VARCHAR(120) NULL,
    purpose VARCHAR(255) NULL,
    salesman_id BIGINT UNSIGNED NULL,
    salesman_name VARCHAR(191) NULL,
    salesman_iqama VARCHAR(20) NULL,
    invoice_id BIGINT UNSIGNED NULL,
    created_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    deleted_at DATETIME NULL,
    UNIQUE KEY cash_vouchers_org_no (organization_id, voucher_number),
    KEY cash_vouchers_date (organization_id, voucher_date),
    CONSTRAINT cash_vouchers_org_fk FOREIGN KEY (organization_id) REFERENCES organizations (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
