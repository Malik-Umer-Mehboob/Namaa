CREATE TABLE super_admins (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(191) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    must_change_password TINYINT(1) NOT NULL DEFAULT 1,
    last_login_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    UNIQUE KEY super_admins_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- First super admin. Only a password hash is stored; the password must be changed at first sign-in.
INSERT INTO super_admins (name, email, password_hash, must_change_password, created_at, updated_at)
VALUES ('Super Admin', 'malik.umerkhan97@gmail.com', '$2y$10$7i.lOgah91FcdVA39wSsvuFh7IVtx.E2MiXDcN2pkHGqSlvogZ.l6', 1, NOW(), NOW());

ALTER TABLE organizations
    ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1,
    ADD COLUMN subscription_ends_at DATE NULL,
    ADD COLUMN admin_notes TEXT NULL;

CREATE TABLE super_admin_audit (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    super_admin_id BIGINT UNSIGNED NULL,
    organization_id BIGINT UNSIGNED NULL,
    action VARCHAR(60) NOT NULL,
    details VARCHAR(1000) NULL,
    ip_address VARCHAR(45) NULL,
    created_at DATETIME NOT NULL,
    KEY super_admin_audit_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
