-- Managed business tables. Additive and safe to retry after a partial installation.
-- All application-written timestamps use UTC. Geocode is POINT(longitude, latitude).
CREATE TABLE IF NOT EXISTS managed_businesses (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    legal_name VARCHAR(255) NULL,
    unit_suite VARCHAR(100) NULL,
    street_address VARCHAR(255) NULL,
    address_line_2 VARCHAR(255) NULL,
    suburb VARCHAR(100) NULL,
    city VARCHAR(100) NULL,
    region VARCHAR(100) NULL,
    postcode VARCHAR(32) NULL,
    country_code CHAR(2) NULL,
    geocode POINT NULL,
    phone VARCHAR(100) NULL,
    email VARCHAR(320) NULL,
    website_url VARCHAR(2048) NULL,
    description TEXT NULL,
    logo_url VARCHAR(2048) NULL,
    logo_path VARCHAR(512) NULL,
    favicon_url VARCHAR(2048) NULL,
    favicon_path VARCHAR(512) NULL,
    business_images JSON NULL,
    industry_code VARCHAR(32) NULL,
    industry_name VARCHAR(255) NULL,
    additional_industries JSON NULL,
    opening_hours JSON NULL,
    notes TEXT NULL,
    created_at DATETIME(6) NOT NULL DEFAULT (UTC_TIMESTAMP(6)),
    updated_at DATETIME(6) NOT NULL DEFAULT (UTC_TIMESTAMP(6)),
    archived_at DATETIME(6) NULL,
    deleted_at DATETIME(6) NULL COMMENT 'Soft deletion timestamp, UTC. NULL means not deleted.',
    KEY idx_mb_deleted (deleted_at),
    KEY idx_mb_name (name),
    KEY idx_mb_location (city, suburb)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE IF NOT EXISTS managed_business_sources (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    managed_business_id BIGINT UNSIGNED NOT NULL,
    source_type VARCHAR(32) NOT NULL,
    source_record_id VARCHAR(512) COLLATE utf8mb4_bin NOT NULL,
    relationship_type VARCHAR(32) NOT NULL,
    status ENUM('suggested','confirmed','rejected','unlinked') NOT NULL DEFAULT 'suggested',
    match_method VARCHAR(100) NULL,
    match_confidence DECIMAL(5,4) NULL,
    linked_at DATETIME(6) NOT NULL DEFAULT (UTC_TIMESTAMP(6)),
    confirmed_at DATETIME(6) NULL,
    last_checked_at DATETIME(6) NULL,
    UNIQUE KEY uq_mbs_record (managed_business_id, source_type, source_record_id),
    KEY idx_mbs_external (source_type, source_record_id),
    CONSTRAINT fk_mbs_business FOREIGN KEY (managed_business_id) REFERENCES managed_businesses(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS managed_business_enrichment_runs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    source_link_id BIGINT UNSIGNED NOT NULL,
    started_at DATETIME(6) NOT NULL DEFAULT (UTC_TIMESTAMP(6)),
    completed_at DATETIME(6) NULL,
    status ENUM('running','succeeded','failed','source_missing') NOT NULL DEFAULT 'running',
    source_updated_at DATETIME(6) NULL,
    source_version VARCHAR(255) NULL,
    source_hash CHAR(64) NULL,
    source_snapshot JSON NULL,
    error_message TEXT NULL,
    KEY idx_mber_latest (source_link_id, status, completed_at),
    CONSTRAINT fk_mber_source FOREIGN KEY (source_link_id) REFERENCES managed_business_sources(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS managed_business_field_state (
    managed_business_id BIGINT UNSIGNED NOT NULL,
    field_name VARCHAR(64) NOT NULL,
    origin ENUM('manual','source') NOT NULL,
    source_link_id BIGINT UNSIGNED NULL,
    enrichment_run_id BIGINT UNSIGNED NULL,
    refresh_policy ENUM('manual_only','fill_if_empty','follow_source') NOT NULL DEFAULT 'manual_only',
    value_set_at DATETIME(6) NOT NULL DEFAULT (UTC_TIMESTAMP(6)),
    enriched_at DATETIME(6) NULL,
    last_verified_at DATETIME(6) NULL,
    PRIMARY KEY (managed_business_id, field_name),
    CONSTRAINT fk_mbfs_business FOREIGN KEY (managed_business_id) REFERENCES managed_businesses(id),
    CONSTRAINT fk_mbfs_source FOREIGN KEY (source_link_id) REFERENCES managed_business_sources(id),
    CONSTRAINT fk_mbfs_run FOREIGN KEY (enrichment_run_id) REFERENCES managed_business_enrichment_runs(id),
    CONSTRAINT chk_mbfs_origin CHECK (
        (origin = 'manual' AND source_link_id IS NULL AND enrichment_run_id IS NULL AND enriched_at IS NULL)
        OR (origin = 'source' AND source_link_id IS NOT NULL AND enrichment_run_id IS NOT NULL AND enriched_at IS NOT NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS managed_business_field_history (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    managed_business_id BIGINT UNSIGNED NOT NULL,
    field_name VARCHAR(64) NOT NULL,
    old_value JSON NULL,
    new_value JSON NULL,
    origin ENUM('manual','source') NOT NULL,
    source_link_id BIGINT UNSIGNED NULL,
    enrichment_run_id BIGINT UNSIGNED NULL,
    action ENUM('applied','suggested','rejected','cleared') NOT NULL,
    recorded_at DATETIME(6) NOT NULL DEFAULT (UTC_TIMESTAMP(6)),
    changed_by VARCHAR(255) NULL,
    KEY idx_mbfh_business_field (managed_business_id, field_name, recorded_at),
    CONSTRAINT fk_mbfh_business FOREIGN KEY (managed_business_id) REFERENCES managed_businesses(id),
    CONSTRAINT fk_mbfh_source FOREIGN KEY (source_link_id) REFERENCES managed_business_sources(id),
    CONSTRAINT fk_mbfh_run FOREIGN KEY (enrichment_run_id) REFERENCES managed_business_enrichment_runs(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS managed_business_notes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    managed_business_id BIGINT UNSIGNED NOT NULL,
    content_delta JSON NOT NULL,
    plain_text MEDIUMTEXT NOT NULL,
    revision INT UNSIGNED NOT NULL DEFAULT 1,
    created_at DATETIME(6) NOT NULL DEFAULT (UTC_TIMESTAMP(6)),
    updated_at DATETIME(6) NOT NULL DEFAULT (UTC_TIMESTAMP(6)),
    KEY idx_mbn_business (managed_business_id, updated_at, id),
    CONSTRAINT fk_mbn_business FOREIGN KEY (managed_business_id) REFERENCES managed_businesses(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS managed_business_note_attachments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    note_id BIGINT UNSIGNED NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    stored_path VARCHAR(512) NOT NULL,
    extension VARCHAR(32) NOT NULL,
    mime_type VARCHAR(255) NOT NULL,
    size_bytes BIGINT UNSIGNED NOT NULL,
    created_at DATETIME(6) NOT NULL DEFAULT (UTC_TIMESTAMP(6)),
    deleted_at DATETIME(6) NULL,
    KEY idx_mbna_note (note_id, deleted_at),
    CONSTRAINT fk_mbna_note FOREIGN KEY (note_id) REFERENCES managed_business_notes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
