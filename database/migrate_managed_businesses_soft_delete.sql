-- Existing installations only. New installations use schema_managed_businesses.sql.
-- The managed-businesses-install endpoint also applies this upgrade, checking for
-- the column and index first so it is safe to rerun after a partial upgrade.
ALTER TABLE managed_businesses
    ADD COLUMN deleted_at DATETIME(6) NULL COMMENT 'Soft deletion timestamp, UTC. NULL means not deleted.' AFTER archived_at,
    ADD KEY idx_mb_deleted (deleted_at);
