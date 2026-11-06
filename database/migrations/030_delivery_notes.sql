-- Delivery notes (إشعار تسليم): own number series (GDN-000001), made directly or from a quotation / invoice.
-- show_prices = 1: like an invoice (price, VAT, totals); 0: description and quantity only.
CREATE TABLE delivery_notes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    note_number VARCHAR(20) NOT NULL,
    show_prices TINYINT(1) NOT NULL DEFAULT 1,
    customer_id BIGINT UNSIGNED NOT NULL,
    note_date DATE NOT NULL,
    reference VARCHAR(150) NULL,
    notes TEXT NULL,
    source_type VARCHAR(12) NULL,
    source_id BIGINT UNSIGNED NULL,
    source_number VARCHAR(30) NULL,
    subtotal DECIMAL(14,2) NOT NULL DEFAULT 0,
    vat_total DECIMAL(14,2) NOT NULL DEFAULT 0,
    total DECIMAL(14,2) NOT NULL DEFAULT 0,
    created_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    deleted_at DATETIME NULL,
    UNIQUE KEY delivery_notes_number (organization_id, note_number),
    KEY delivery_notes_org (organization_id, deleted_at),
    CONSTRAINT delivery_notes_org_fk FOREIGN KEY (organization_id) REFERENCES organizations (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE delivery_note_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    delivery_note_id BIGINT UNSIGNED NOT NULL,
    position SMALLINT UNSIGNED NOT NULL,
    description VARCHAR(1000) NOT NULL,
    quantity VARCHAR(50) NOT NULL,
    unit_price DECIMAL(14,2) NULL,
    vat_rate DECIMAL(5,2) NULL,
    taxable_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
    vat_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
    line_total DECIMAL(14,2) NOT NULL DEFAULT 0,
    KEY dni_note (delivery_note_id, position),
    CONSTRAINT dni_note_fk FOREIGN KEY (delivery_note_id) REFERENCES delivery_notes (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
