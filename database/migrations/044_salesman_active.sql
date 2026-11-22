-- Salesmen are deactivated instead of deleted, so their records and ledgers are always kept.
ALTER TABLE salesmen ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER name;
-- Salesmen deleted before this rule come back as inactive, with all their records.
UPDATE salesmen SET is_active = 0, deleted_at = NULL WHERE deleted_at IS NOT NULL;
