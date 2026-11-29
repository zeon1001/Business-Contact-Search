-- For existing installations; run once, or use the application's additive schema updater.
-- WebsiteDownload media columns are maintained in schema_application.sql.
ALTER TABLE managed_businesses
    ADD COLUMN favicon_url VARCHAR(2048) NULL,
    ADD COLUMN favicon_path VARCHAR(512) NULL,
    ADD COLUMN business_images JSON NULL;
