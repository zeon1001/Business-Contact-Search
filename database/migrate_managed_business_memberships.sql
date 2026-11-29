-- Alternatively use Settings > Check & update schema. Safe to retry.
CREATE TABLE IF NOT EXISTS managed_business_memberships (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    managed_business_id BIGINT UNSIGNED NOT NULL,
    starts_on DATE NOT NULL,
    ends_on DATE NULL COMMENT 'Inclusive; NULL means ongoing membership',
    revision INT UNSIGNED NOT NULL DEFAULT 1,
    created_at DATETIME(6) NOT NULL DEFAULT (UTC_TIMESTAMP(6)),
    updated_at DATETIME(6) NOT NULL DEFAULT (UTC_TIMESTAMP(6)),
    KEY idx_mb_membership_period (managed_business_id, starts_on, ends_on),
    CONSTRAINT fk_mb_membership_business FOREIGN KEY (managed_business_id) REFERENCES managed_businesses(id),
    CONSTRAINT chk_mb_membership_dates CHECK (ends_on IS NULL OR ends_on >= starts_on)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
