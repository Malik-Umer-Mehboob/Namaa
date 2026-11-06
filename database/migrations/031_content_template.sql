-- Each saved contract content remembers the print template it is made for (1 or 2).
ALTER TABLE contract_contents ADD COLUMN template TINYINT UNSIGNED NOT NULL DEFAULT 1 AFTER title;
