-- Each client company gets its own address (ali.yourdomain.com), made once at sign-up and never changed.
ALTER TABLE organizations ADD COLUMN subdomain VARCHAR(63) NULL AFTER id,
    ADD UNIQUE KEY organizations_subdomain (subdomain);

-- One-time hand-over of a sign-in from the main address to the company's own address (valid 2 minutes).
CREATE TABLE IF NOT EXISTS login_handoffs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    token CHAR(64) NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    organization_id BIGINT UNSIGNED NOT NULL,
    next_path VARCHAR(255) NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    UNIQUE KEY login_handoffs_token (token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
