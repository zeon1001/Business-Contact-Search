CREATE TABLE IF NOT EXISTS business_social_media (
    nzbn BIGINT NOT NULL COMMENT 'NZBN associated with the business',
    social_media LONGTEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL
        COMMENT 'JSON object keyed by platform, for direct social profile URLs'
        CHECK (social_media IS NULL OR json_valid(social_media)),
    PRIMARY KEY (nzbn)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
