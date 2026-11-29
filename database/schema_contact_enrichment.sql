-- Add enrichment columns to BusinessDirectoryListApolloPeople
-- Email: Revealed email address from Apollo enrichment
-- DirectPhone: Revealed direct phone number from Apollo enrichment
-- TimeEnriched: Timestamp of last enrichment call

ALTER TABLE BusinessDirectoryListApolloPeople
    ADD COLUMN Email VARCHAR(255) NULL DEFAULT NULL AFTER PhoneStatus,
    ADD COLUMN DirectPhone VARCHAR(100) NULL DEFAULT NULL AFTER Email,
    ADD COLUMN TimeEnriched DATETIME NULL DEFAULT NULL AFTER DirectPhone;
