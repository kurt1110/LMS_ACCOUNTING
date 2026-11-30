CREATE DATABASE IF NOT EXISTS lms_accounting
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE lms_accounting;

CREATE TABLE IF NOT EXISTS clients (
    id INT NOT NULL AUTO_INCREMENT,
    company_name VARCHAR(150) NOT NULL,
    company_address VARCHAR(255) DEFAULT '',
    company_tin VARCHAR(50) DEFAULT '',
    brand_logo_path VARCHAR(255) DEFAULT NULL,
    brand_logo_shape VARCHAR(20) NOT NULL DEFAULT 'rounded',
    brand_logo_size SMALLINT UNSIGNED NOT NULL DEFAULT 40,
    fiscal_year_start VARCHAR(10) DEFAULT '01-01',
    default_currency VARCHAR(10) DEFAULT 'PHP',
    enable_lms TINYINT(1) NOT NULL DEFAULT 1,
    enable_accounting TINYINT(1) NOT NULL DEFAULT 1,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS roles (
    id INT NOT NULL AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY roles_name_unique (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS permissions (
    id INT NOT NULL AUTO_INCREMENT,
    perm_key VARCHAR(60) NOT NULL,
    description VARCHAR(150) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY permissions_perm_key_unique (perm_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS role_permissions (
    role_id INT NOT NULL,
    permission_id INT NOT NULL,
    PRIMARY KEY (role_id, permission_id),
    KEY role_permissions_permission_id_idx (permission_id),
    CONSTRAINT role_permissions_role_fk
        FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE CASCADE,
    CONSTRAINT role_permissions_permission_fk
        FOREIGN KEY (permission_id) REFERENCES permissions (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
    setting_key VARCHAR(100) NOT NULL,
    setting_value VARCHAR(255) NOT NULL,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
    id INT NOT NULL AUTO_INCREMENT,
    role_id INT NOT NULL,
    client_id INT DEFAULT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL,
    profile_picture VARCHAR(255) DEFAULT NULL,
    password_hash VARCHAR(255) NOT NULL,
    is_trial TINYINT(1) DEFAULT 0,
    trial_expires_at DATETIME DEFAULT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY users_email_unique (email),
    KEY users_role_id_idx (role_id),
    KEY users_client_id_idx (client_id),
    CONSTRAINT users_role_fk
        FOREIGN KEY (role_id) REFERENCES roles (id),
    CONSTRAINT users_client_fk
        FOREIGN KEY (client_id) REFERENCES clients (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
    id BIGINT NOT NULL AUTO_INCREMENT,
    user_id INT DEFAULT NULL,
    client_id INT DEFAULT NULL,
    action VARCHAR(50) NOT NULL,
    target_table VARCHAR(60) DEFAULT NULL,
    record_id INT DEFAULT NULL,
    details TEXT DEFAULT NULL,
    ip_address VARCHAR(45) NOT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY audit_logs_user_id_idx (user_id),
    KEY audit_logs_created_at_idx (created_at),
    KEY audit_logs_client_id_idx (client_id),
    CONSTRAINT audit_logs_client_fk
        FOREIGN KEY (client_id) REFERENCES clients (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rate_limits (
    id BIGINT NOT NULL AUTO_INCREMENT,
    identifier VARCHAR(150) NOT NULL,
    action VARCHAR(50) NOT NULL,
    attempted_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY rate_limits_lookup_idx (identifier, action, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO roles (name) VALUES
    ('Super Admin'),
    ('Administrator'),
    ('Loan Officer'),
    ('Accountant'),
    ('Viewer');

INSERT IGNORE INTO permissions (perm_key, description) VALUES
    ('view_dashboard', 'View the dashboard'),
    ('manage_users', 'Create and manage user accounts'),
    ('manage_settings', 'Manage company and system settings'),
    ('view_audit_logs', 'View audit log entries'),
    ('access_lms', 'Access Loan Management features'),
    ('access_accounting', 'Access Accounting features'),
    ('manage_modules', 'Manage client companies and module packages');

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
JOIN permissions p
WHERE
    (r.name = 'Super Admin' AND p.perm_key IN (
        'view_dashboard', 'manage_users', 'manage_settings', 'view_audit_logs',
        'access_lms', 'access_accounting', 'manage_modules'
    ))
    OR (r.name = 'Administrator' AND p.perm_key IN (
        'view_dashboard', 'manage_users', 'manage_settings', 'view_audit_logs',
        'access_lms', 'access_accounting'
    ))
    OR (r.name = 'Loan Officer' AND p.perm_key IN (
        'view_dashboard', 'access_lms'
    ))
    OR (r.name = 'Accountant' AND p.perm_key IN (
        'view_dashboard', 'access_accounting'
    ))
    OR (r.name = 'Viewer' AND p.perm_key = 'view_dashboard');

INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
    ('company_name', 'Your Company'),
    ('company_address', ''),
    ('company_tin', ''),
    ('fiscal_year_start', '01-01'),
    ('default_currency', 'PHP'),
    ('brand_logo_path', ''),
    ('brand_logo_shape', 'rounded'),
    ('brand_logo_size', '40');
