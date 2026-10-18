ALTER TABLE quotations
    MODIFY salesman_id BIGINT UNSIGNED NULL;

ALTER TABLE quotation_items
    MODIFY quantity DECIMAL(12,3) NULL;
