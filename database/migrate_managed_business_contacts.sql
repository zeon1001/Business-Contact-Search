-- Alternatively use Settings > Check & update schema. Safe to retry.
CREATE TABLE IF NOT EXISTS managed_business_contacts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    managed_business_id BIGINT UNSIGNED NOT NULL,
    first_name VARCHAR(100) NULL,
    last_name VARCHAR(100) NULL,
    position VARCHAR(255) NULL,
    phone VARCHAR(100) NULL,
    email VARCHAR(320) NULL,
    notes TEXT NULL,
    is_key_contact TINYINT(1) NOT NULL DEFAULT 0,
    revision INT UNSIGNED NOT NULL DEFAULT 1,
    created_at DATETIME(6) NOT NULL DEFAULT (UTC_TIMESTAMP(6)),
    updated_at DATETIME(6) NOT NULL DEFAULT (UTC_TIMESTAMP(6)),
    KEY idx_mbc_business (managed_business_id, is_key_contact),
    CONSTRAINT fk_mbc_business FOREIGN KEY (managed_business_id) REFERENCES managed_businesses(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
