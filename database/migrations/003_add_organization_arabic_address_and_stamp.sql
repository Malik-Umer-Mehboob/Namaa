ALTER TABLE organizations
    ADD COLUMN address_ar VARCHAR(255) NULL AFTER street_address,
    ADD COLUMN stamp_path VARCHAR(255) NULL AFTER logo_mime,
    ADD COLUMN stamp_mime VARCHAR(40) NULL AFTER stamp_path;