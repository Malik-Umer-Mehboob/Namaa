-- What the contract covers, e.g. fire alarm, fire fighting, or both (printed as "نوع العقد").
ALTER TABLE contracts ADD COLUMN contract_type VARCHAR(150) NULL AFTER content_title;
