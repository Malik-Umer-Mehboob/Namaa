-- Mode 2 quotations: a subtotal typed by hand (lump sum for all lines), used instead of adding up the lines.
ALTER TABLE quotations ADD COLUMN manual_subtotal DECIMAL(14,2) NULL AFTER subtotal;
-- Mode 2 lines may have no VAT rate at all (the VAT is optional per line).
ALTER TABLE quotation_items MODIFY vat_rate DECIMAL(5,2) NULL DEFAULT 15.00;
