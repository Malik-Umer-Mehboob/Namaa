-- Stamp printed on memo book issue vouchers (uploaded on the Memo books page).
ALTER TABLE organizations
    ADD COLUMN memo_stamp_path VARCHAR(255) NULL,
    ADD COLUMN memo_stamp_mime VARCHAR(50) NULL,
-- District and city in Arabic for the Arabic side of document headers.
    ADD COLUMN district_ar VARCHAR(150) NULL,
    ADD COLUMN city_ar VARCHAR(150) NULL;
