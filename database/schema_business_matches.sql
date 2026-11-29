-- Business Matches: stores confirmed links between Companies Office and Google Maps businesses
CREATE TABLE IF NOT EXISTS business_matches (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    co_nzbn     BIGINT       NOT NULL COMMENT 'NZBN from nzbn_registered_office_address',
    gm_id       VARCHAR(255) NOT NULL COMMENT 'id from google_maps_entities',
    linked_at   DATETIME     NOT NULL DEFAULT (UTC_TIMESTAMP()),
    UNIQUE KEY uq_co_gm (co_nzbn, gm_id),
    INDEX idx_co_nzbn (co_nzbn),
    INDEX idx_gm_id (gm_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
