-- The salesman whose rule is locked on an invoice: the rule is now locked when the invoice is first
-- saved (draft or final), so a later rule change only affects invoices made after it.
ALTER TABLE invoices ADD COLUMN rule_salesman_id BIGINT UNSIGNED NULL AFTER rule_total_pct;
-- Invoices issued before this change already carry their rule from issue time.
UPDATE invoices SET rule_salesman_id = salesman_id WHERE rule_subtotal_pct IS NOT NULL OR rule_vat_pct IS NOT NULL OR rule_total_pct IS NOT NULL;
-- Drafts made before this change keep the salesman's rule of today.
UPDATE invoices i JOIN salesmen s ON s.id = i.salesman_id
   SET i.rule_subtotal_pct = s.inv_subtotal_pct, i.rule_vat_pct = s.inv_vat_pct, i.rule_total_pct = s.inv_total_pct, i.rule_salesman_id = i.salesman_id
 WHERE i.status = 'draft' AND i.rule_salesman_id IS NULL;
