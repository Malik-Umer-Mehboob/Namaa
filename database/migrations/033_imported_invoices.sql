-- Invoices imported from another program (e.g. Wafeq). Kept apart from Mash POS invoices:
-- they never go to ZATCA again and never touch Mash POS numbering or the invoice hash chain.
CREATE TABLE import_batches (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    source VARCHAR(20) NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    imported_count INT UNSIGNED NOT NULL DEFAULT 0,
    skipped_count INT UNSIGNED NOT NULL DEFAULT 0,
    customers_created INT UNSIGNED NOT NULL DEFAULT 0,
    created_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    KEY import_batches_org (organization_id, created_at),
    CONSTRAINT import_batches_org_fk FOREIGN KEY (organization_id) REFERENCES organizations (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE imported_invoices (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    batch_id BIGINT UNSIGNED NOT NULL,
    source VARCHAR(20) NOT NULL,
    external_number VARCHAR(60) NOT NULL,
    status VARCHAR(10) NOT NULL,
    status_text VARCHAR(60) NULL,
    invoice_date DATE NULL,
    due_date DATE NULL,
    customer_id BIGINT UNSIGNED NULL,
    customer_name VARCHAR(255) NOT NULL,
    customer_vat VARCHAR(20) NULL,
    reference VARCHAR(255) NULL,
    currency VARCHAR(10) NULL,
    subtotal DECIMAL(14,2) NULL,
    vat_total DECIMAL(14,2) NULL,
    total DECIMAL(14,2) NOT NULL DEFAULT 0,
    balance DECIMAL(14,2) NULL,
    created_at DATETIME NOT NULL,
    UNIQUE KEY imported_invoices_number (organization_id, source, external_number),
    KEY imported_invoices_list (organization_id, invoice_date),
    KEY imported_invoices_batch (batch_id),
    CONSTRAINT imported_invoices_batch_fk FOREIGN KEY (batch_id) REFERENCES import_batches (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
