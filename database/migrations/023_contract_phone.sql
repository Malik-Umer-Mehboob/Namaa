-- Optional contact number of the company the contract is for (shown in the contracts list, not printed).
ALTER TABLE contracts ADD COLUMN contact_phone VARCHAR(30) NULL AFTER street;
