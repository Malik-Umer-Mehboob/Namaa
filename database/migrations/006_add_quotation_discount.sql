ALTER TABLE quotations
    ADD COLUMN discount_amount DECIMAL(14,2) NOT NULL DEFAULT 0 AFTER subtotal;
