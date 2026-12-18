-- HA Metals Accounts — MySQL 8.0+ / utf8mb4. Idempotent install, explicit UTF-8 tables, safe with existing schema.
SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(150) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('admin','accountant','viewer') NOT NULL DEFAULT 'viewer',
 active TINYINT(1) NOT NULL DEFAULT 1,
 session_version INT UNSIGNED NOT NULL DEFAULT 1,
 last_login_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS customers (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 account_code VARCHAR(40) NOT NULL UNIQUE,
 name VARCHAR(190) NOT NULL,
 phone VARCHAR(40) NULL,
 notes TEXT NULL,
 source_sheet VARCHAR(190) NULL UNIQUE,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_customer_name (name), INDEX idx_customer_active (is_active)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS entries (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 customer_id BIGINT UNSIGNED NOT NULL,
 entry_date DATE NULL,
 description VARCHAR(255) NOT NULL DEFAULT '',
 metal ENUM('none','gold','silver') NOT NULL DEFAULT 'none',
 karat TINYINT UNSIGNED NULL,
 weight DECIMAL(20,6) NOT NULL DEFAULT 0,
 weight_direction ENUM('owed_to','owed_by') NULL,
 unit_price DECIMAL(20,4) NULL,
 weight_notes TEXT NULL,
 cash_amount DECIMAL(20,2) NOT NULL DEFAULT 0,
 cash_direction ENUM('owed_to','owed_by') NULL,
 cash_notes TEXT NULL,
 gold21_delta DECIMAL(23,8) NOT NULL DEFAULT 0,
 silver_delta DECIMAL(23,6) NOT NULL DEFAULT 0,
 cash_delta DECIMAL(23,2) NOT NULL DEFAULT 0,
 date_raw VARCHAR(80) NULL,
 source_sheet VARCHAR(190) NULL,
 source_row INT UNSIGNED NULL,
 version INT UNSIGNED NOT NULL DEFAULT 1,
 voided_at DATETIME NULL,
 voided_by BIGINT UNSIGNED NULL,
 void_reason VARCHAR(500) NULL,
 created_by BIGINT UNSIGNED NULL,
 updated_by BIGINT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_entries_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
 CONSTRAINT fk_entries_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
 CONSTRAINT fk_entries_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
 CONSTRAINT fk_entries_voided_by FOREIGN KEY (voided_by) REFERENCES users(id) ON DELETE SET NULL,
 UNIQUE KEY uq_source_row (source_sheet,source_row),
 INDEX idx_entries_date (entry_date), INDEX idx_entries_customer_date (customer_id,entry_date),
 INDEX idx_entries_voided (voided_at), INDEX idx_entries_metal (metal),
 CONSTRAINT chk_entry_amounts CHECK (weight >= 0 AND cash_amount >= 0)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS settings (
 setting_key VARCHAR(100) NOT NULL PRIMARY KEY,
 setting_value VARCHAR(255) NOT NULL,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS rate_history (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 gold21 DECIMAL(18,4) NOT NULL,
 silver999 DECIMAL(18,4) NOT NULL,
 usd_egp DECIMAL(18,4) NOT NULL,
 changed_by BIGINT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS audit_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NULL,
 action VARCHAR(90) NOT NULL,
 object_type VARCHAR(50) NOT NULL,
 object_id BIGINT UNSIGNED NULL,
 before_json JSON NULL,
 after_json JSON NULL,
 ip_address VARCHAR(45) NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_audit_created (created_at), INDEX idx_audit_object (object_type,object_id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS login_attempts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 email VARCHAR(190) NOT NULL,
 ip_address VARCHAR(45) NOT NULL,
 succeeded TINYINT(1) NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_login_email_time (email,created_at), INDEX idx_login_ip_time (ip_address,created_at)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
