-- Page Sessions table
-- Tracks each page load with a unique GUID that is embedded as a SQL comment
-- in all SELECT queries, enabling identification and cleanup of zombie queries.

CREATE TABLE IF NOT EXISTS page_sessions (
    session_id     CHAR(36)     NOT NULL COMMENT 'UUID v4 generated per page load',
    ip_address     VARCHAR(45)  NOT NULL COMMENT 'Client IP address (supports IPv6)',
    page_requested VARCHAR(255) NOT NULL COMMENT 'Route path e.g. map, businesses, api/maps/list',
    time_requested DATETIME     NOT NULL DEFAULT (UTC_TIMESTAMP()) COMMENT 'Stored in UTC',
    client_os      VARCHAR(50)  NOT NULL DEFAULT '' COMMENT 'Parsed OS e.g. Windows 10/11, macOS 14.2',
    client_browser VARCHAR(50)  NOT NULL DEFAULT '' COMMENT 'Parsed browser e.g. Chrome 131, Firefox 132',
    user_agent     VARCHAR(512) NOT NULL DEFAULT '' COMMENT 'Raw User-Agent header',
    PRIMARY KEY (session_id),
    INDEX idx_time_requested (time_requested)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- If upgrading from an existing table, add the new columns:
-- ALTER TABLE page_sessions
--     ADD COLUMN client_os      VARCHAR(50)  NOT NULL DEFAULT '' AFTER time_requested,
--     ADD COLUMN client_browser VARCHAR(50)  NOT NULL DEFAULT '' AFTER client_os,
--     ADD COLUMN user_agent     VARCHAR(512) NOT NULL DEFAULT '' AFTER client_browser;
