-- E-mails sent from the super admin panel (and automatic welcome e-mails).
CREATE TABLE IF NOT EXISTS email_log (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NULL,
    to_email VARCHAR(191) NOT NULL,
    to_name VARCHAR(191) NULL,
    template VARCHAR(30) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    sent TINYINT(1) NOT NULL DEFAULT 0,
    error VARCHAR(500) NULL,
    sent_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    KEY email_log_date (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
