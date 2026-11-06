-- Template 2: which layout to print, the customer's CR number, the first party's mobile,
-- and whether the fixed system lines are also printed in English.
ALTER TABLE contracts
    ADD COLUMN template TINYINT UNSIGNED NOT NULL DEFAULT 1 AFTER contract_number,
    ADD COLUMN second_party_cr VARCHAR(30) NULL AFTER contact_phone,
    ADD COLUMN first_party_mobile VARCHAR(30) NULL AFTER second_party_cr,
    ADD COLUMN show_english TINYINT(1) NOT NULL DEFAULT 1 AFTER first_party_mobile;
