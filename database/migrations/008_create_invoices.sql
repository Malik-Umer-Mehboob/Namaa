ALTER TABLE customers
    ADD COLUMN vat_number VARCHAR(15) NULL AFTER vat_treatment;

ALTER TABLE quotations
    ADD COLUMN invoice_id BIGINT UNSIGNED NULL AFTER quote_mode,
    ADD KEY quotations_invoice (invoice_id);

CREATE TABLE invoices (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    invoice_number VARCHAR(20) NOT NULL,
    quotation_id BIGINT UNSIGNED NULL,
    quotation_number VARCHAR(20) NULL,
    customer_id BIGINT UNSIGNED NOT NULL,
    salesman_id BIGINT UNSIGNED NOT NULL,
    invoice_date DATE NOT NULL,
    project_name VARCHAR(191) NULL,
    currency CHAR(3) NOT NULL DEFAULT 'SAR',
    notes TEXT NULL,
    customer_name VARCHAR(191) NOT NULL,
    customer_country_code CHAR(2) NOT NULL DEFAULT 'SA',
    customer_vat_number VARCHAR(15) NOT NULL,
    customer_building_number VARCHAR(10) NOT NULL,
    customer_street_address VARCHAR(255) NOT NULL,
    customer_district VARCHAR(150) NOT NULL,
    customer_city VARCHAR(150) NOT NULL,
    customer_postal_code VARCHAR(10) NOT NULL,
    customer_additional_number VARCHAR(10) NULL,
    subtotal DECIMAL(14,2) NOT NULL DEFAULT 0,
    discount_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
    vat_total DECIMAL(14,2) NOT NULL DEFAULT 0,
    total DECIMAL(14,2) NOT NULL DEFAULT 0,
    deleted_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    UNIQUE KEY invoices_org_number (organization_id, invoice_number),
    KEY invoices_org_list (organization_id, deleted_at, invoice_date),
    KEY invoices_quotation (quotation_id),
    KEY invoices_customer (customer_id),
    KEY invoices_salesman (salesman_id),
    CONSTRAINT invoices_org_fk FOREIGN KEY (organization_id) REFERENCES organizations (id) ON DELETE CASCADE,
    CONSTRAINT invoices_customer_fk FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE RESTRICT,
    CONSTRAINT invoices_salesman_fk FOREIGN KEY (salesman_id) REFERENCES salesmen (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE invoice_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_id BIGINT UNSIGNED NOT NULL,
    position SMALLINT UNSIGNED NOT NULL,
    description VARCHAR(1000) NOT NULL,
    quantity DECIMAL(12,3) NOT NULL,
    unit_price DECIMAL(14,2) NOT NULL,
    vat_rate DECIMAL(5,2) NOT NULL DEFAULT 15.00,
    taxable_amount DECIMAL(14,2) NOT NULL,
    vat_amount DECIMAL(14,2) NOT NULL,
    line_total DECIMAL(14,2) NOT NULL,
    KEY invoice_items_invoice (invoice_id, position),
    CONSTRAINT invoice_items_invoice_fk FOREIGN KEY (invoice_id) REFERENCES invoices (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
