-- Client payments: the subscription can be added as "to pay" on its own every month (or year).
ALTER TABLE organizations
    ADD COLUMN billing_auto TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN billing_amount DECIMAL(12,2) NULL,
    ADD COLUMN billing_every VARCHAR(10) NOT NULL DEFAULT 'month',
    ADD COLUMN billing_day TINYINT UNSIGNED NOT NULL DEFAULT 1,
    ADD COLUMN billing_next DATE NULL;

ALTER TABLE client_billing
    ADD COLUMN is_auto TINYINT(1) NOT NULL DEFAULT 0 AFTER description;
