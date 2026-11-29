-- Application schema baseline, derived from the verified 2026-11-04 schema export.
-- Used by the additive schema checker alongside the newer feature schema files.
-- Keep required schema changes in these maintained definitions, not in live exports.
CREATE TABLE `BusinessAdditionalContacts` (
  `Id` int(11) NOT NULL AUTO_INCREMENT,
  `co_nzbn` bigint(20) DEFAULT NULL,
  `gm_id` varchar(100) DEFAULT NULL,
  `value` varchar(100) DEFAULT NULL,
  `Type` enum('phone','email') DEFAULT NULL,
  `TimeAdded` datetime DEFAULT NULL,
  PRIMARY KEY (`Id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `BusinessDirectory` (
  `Id` int(11) NOT NULL AUTO_INCREMENT,
  `Name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `Logo` blob DEFAULT NULL,
  PRIMARY KEY (`Id`),
  UNIQUE KEY `BusinessDirectory_Id_IDX` (`Id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `BusinessDirectoryList` (
  `Id` int(11) NOT NULL AUTO_INCREMENT,
  `Name` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `BusinessDirectoryId` int(11) DEFAULT NULL,
  `DataSource` enum('Companies Office','Google Maps') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `MapId` int(11) DEFAULT NULL,
  `TimeCreated` datetime DEFAULT NULL,
  `TimeLastSync` datetime DEFAULT NULL,
  `ApolloListId` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `DirectoryListId` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  PRIMARY KEY (`Id`),
  UNIQUE KEY `BusinessDirectoryLists_Id_IDX` (`Id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `BusinessDirectoryListApolloPeople` (
  `Id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `BusinessDirectoryListBusinessId` int(11) NOT NULL,
  `ApolloPersonId` varchar(64) DEFAULT NULL,
  `ApolloOrganizationId` varchar(64) DEFAULT NULL,
  `FirstName` varchar(100) DEFAULT NULL,
  `LastName` varchar(100) DEFAULT NULL,
  `FullName` varchar(255) DEFAULT NULL,
  `Title` varchar(255) DEFAULT NULL,
  `Seniority` varchar(100) DEFAULT NULL,
  `Departments` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`Departments`)),
  `LinkedinUrl` varchar(512) DEFAULT NULL,
  `TwitterUrl` varchar(512) DEFAULT NULL,
  `FacebookUrl` varchar(512) DEFAULT NULL,
  `GithubUrl` varchar(512) DEFAULT NULL,
  `PersonalWebsiteUrl` varchar(512) DEFAULT NULL,
  `OrganizationName` varchar(255) DEFAULT NULL,
  `OrganizationDomain` varchar(255) DEFAULT NULL,
  `OrganizationWebsiteUrl` varchar(512) DEFAULT NULL,
  `City` varchar(120) DEFAULT NULL,
  `State` varchar(120) DEFAULT NULL,
  `Country` varchar(120) DEFAULT NULL,
  `PersonLocationRaw` varchar(255) DEFAULT NULL,
  `EmailStatus` varchar(50) DEFAULT NULL,
  `PhoneStatus` varchar(50) DEFAULT NULL,
  `Email` varchar(255) DEFAULT NULL,
  `DirectPhone` varchar(100) DEFAULT NULL,
  `TimeEnriched` datetime DEFAULT NULL,
  `WorkEmail` varchar(320) DEFAULT NULL,
  `WorkEmailStatus` varchar(50) DEFAULT NULL,
  `PersonalEmails` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`PersonalEmails`)),
  `PrimaryEmail` varchar(320) DEFAULT NULL,
  `EmailLastEnrichedAt` datetime DEFAULT NULL,
  `MobilePhone` varchar(50) DEFAULT NULL,
  `DirectDial` varchar(50) DEFAULT NULL,
  `OtherPhones` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`OtherPhones`)),
  `PhoneLastEnrichedAt` datetime DEFAULT NULL,
  `ApolloSource` varchar(50) DEFAULT NULL,
  `RawApolloJson` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`RawApolloJson`)),
  `TimeInserted` datetime NOT NULL DEFAULT current_timestamp(),
  `TimeUpdated` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`Id`),
  UNIQUE KEY `ux_business_apollo_person` (`BusinessDirectoryListBusinessId`,`ApolloPersonId`),
  KEY `idx_bdlb` (`BusinessDirectoryListBusinessId`),
  KEY `idx_apollo_person` (`ApolloPersonId`),
  KEY `idx_apollo_org` (`ApolloOrganizationId`),
  KEY `idx_org_domain` (`OrganizationDomain`),
  KEY `idx_name` (`LastName`,`FirstName`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `BusinessDirectoryListBusiness` (
  `Id` int(11) NOT NULL AUTO_INCREMENT,
  `BusinessDirectoryListId` int(11) DEFAULT NULL,
  `NZBN` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `GoogleMapsId` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `TimeInserted` datetime DEFAULT NULL,
  `TimeUpdated` datetime DEFAULT NULL,
  `TimeLastPeopleSync` datetime DEFAULT NULL,
  `Deleted` int(1) DEFAULT NULL,
  `DirectoryId` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `DirectoryGeneralOrganizationId` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  PRIMARY KEY (`Id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `business_matches` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `co_nzbn` bigint(20) NOT NULL COMMENT 'NZBN from nzbn_registered_office_address',
  `gm_id` varchar(255) NOT NULL COMMENT 'id from google_maps_entities',
  `linked_at` datetime NOT NULL DEFAULT utc_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_co_gm` (`co_nzbn`,`gm_id`),
  KEY `idx_co_nzbn` (`co_nzbn`),
  KEY `idx_gm_id` (`gm_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `google_maps_entities` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `website` varchar(255) DEFAULT NULL,
  `unit_suite` varchar(100) DEFAULT NULL,
  `street_address` varchar(255) DEFAULT NULL,
  `suburb` varchar(100) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `post_code` varchar(20) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `geocode` geometry DEFAULT NULL,
  `primary_industry` varchar(100) DEFAULT NULL,
  `additional_industries` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`additional_industries`)),
  `phone` varchar(50) DEFAULT NULL,
  `opening_hours` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`opening_hours`)),
  `extra_attributes` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`extra_attributes`)),
  `rating_virtual` decimal(3,2) GENERATED ALWAYS AS (json_value(`extra_attributes`,'$.rating')) STORED,
  `TimeInserted` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_primary_industry` (`primary_industry`),
  KEY `idx_website` (`website`),
  KEY `idx_rating` (`rating_virtual`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `maps` (
  `Id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `coordinates` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  UNIQUE KEY `maps_Id_IDX` (`Id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `nzbn_address_for_service` (
  `NZBN` bigint(20) DEFAULT NULL,
  `ENTITYNAME` varchar(256) CHARACTER SET utf8mb3 COLLATE utf8mb3_bin DEFAULT NULL,
  `STARTDATE` date DEFAULT NULL,
  `PAFID` double DEFAULT NULL,
  `CAREOF` varchar(128) CHARACTER SET utf8mb3 COLLATE utf8mb3_bin DEFAULT NULL,
  `ADDRESS1` varchar(128) CHARACTER SET utf8mb3 COLLATE utf8mb3_bin DEFAULT NULL,
  `ADDRESS2` varchar(128) CHARACTER SET utf8mb3 COLLATE utf8mb3_bin DEFAULT NULL,
  `ADDRESS3` varchar(128) CHARACTER SET utf8mb3 COLLATE utf8mb3_bin DEFAULT NULL,
  `ADDRESS4` varchar(128) CHARACTER SET utf8mb3 COLLATE utf8mb3_bin DEFAULT NULL,
  `POSTCODE` varchar(32) CHARACTER SET utf8mb3 COLLATE utf8mb3_bin DEFAULT NULL,
  `COUNTRY` varchar(16) CHARACTER SET utf8mb3 COLLATE utf8mb3_bin DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `nzbn_bic` (
  `NZBN` bigint(20) DEFAULT NULL,
  `ENTITYNAME` varchar(128) CHARACTER SET utf8mb3 COLLATE utf8mb3_bin DEFAULT NULL,
  `STARTDATE` date DEFAULT NULL,
  `CLASSIFICATIONCODE` varchar(32) CHARACTER SET utf8mb3 COLLATE utf8mb3_bin DEFAULT NULL,
  `CLASSIFICATION` varchar(256) CHARACTER SET utf8mb3 COLLATE utf8mb3_bin DEFAULT NULL,
  KEY `nzbn_bic_NZBN_IDX` (`NZBN`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `nzbn_director` (
  `NZBN` bigint(20) DEFAULT NULL,
  `ENTITYNAME` varchar(128) CHARACTER SET utf8mb3 COLLATE utf8mb3_bin DEFAULT NULL,
  `STARTDATE` date DEFAULT NULL,
  `FIRSTNAME` varchar(128) CHARACTER SET utf8mb3 COLLATE utf8mb3_bin DEFAULT NULL,
  `MIDDLENAMES` varchar(128) CHARACTER SET utf8mb3 COLLATE utf8mb3_bin DEFAULT NULL,
  `LASTNAME` varchar(128) CHARACTER SET utf8mb3 COLLATE utf8mb3_bin DEFAULT NULL,
  `ASICDIRYN` varchar(16) CHARACTER SET utf8mb3 COLLATE utf8mb3_bin DEFAULT NULL,
  `ACN` bigint(20) DEFAULT NULL,
  `ASIC` varchar(128) CHARACTER SET utf8mb3 COLLATE utf8mb3_bin DEFAULT NULL,
  KEY `nzbn_director_NZBN_IDX` (`NZBN`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `nzbn_registered_office_address` (
  `NZBN` bigint(20) DEFAULT NULL,
  `ENTITYNAME` varchar(128) DEFAULT NULL,
  `STARTDATE` varchar(16) DEFAULT NULL,
  `PAFID` double DEFAULT NULL,
  `CAREOF` varchar(128) DEFAULT NULL,
  `ADDRESS1` varchar(128) DEFAULT NULL,
  `ADDRESS2` varchar(128) DEFAULT NULL,
  `ADDRESS3` varchar(255) DEFAULT NULL,
  `ADDRESS4` varchar(128) DEFAULT NULL,
  `POSTCODE` varchar(32) DEFAULT NULL,
  `COUNTRY` varchar(16) DEFAULT NULL,
  `geocode_failed` tinyint(1) NOT NULL DEFAULT 0,
  `geocode` geometry DEFAULT NULL,
  KEY `nzbn_registered_office_address_NZBN_IDX` (`NZBN`) USING BTREE,
  KEY `idx_address3_nzbn` (`ADDRESS3`,`NZBN`),
  KEY `idx_address3_covering` (`ADDRESS3`(100),`NZBN`,`ENTITYNAME`(100))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `nzbn_websites` (
  `NZBN` bigint(20) DEFAULT NULL,
  `ENTITYNAME` varchar(128) CHARACTER SET utf8mb3 COLLATE utf8mb3_bin DEFAULT NULL,
  `STARTDATE` date DEFAULT NULL,
  `WEBSITE` varchar(128) CHARACTER SET utf8mb3 COLLATE utf8mb3_bin DEFAULT NULL,
  `PURPOSE` varchar(128) CHARACTER SET utf8mb3 COLLATE utf8mb3_bin DEFAULT NULL,
  KEY `nzbn_websites_NZBN_IDX` (`NZBN`) USING BTREE,
  KEY `idx_w_nzbn_web` (`NZBN`,`WEBSITE`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `page_sessions` (
  `session_id` char(36) NOT NULL COMMENT 'UUID v4 generated per page load',
  `ip_address` varchar(45) NOT NULL COMMENT 'Client IP (supports IPv6)',
  `page_requested` varchar(255) NOT NULL COMMENT 'Route path e.g. map, businesses, enrichment',
  `time_requested` datetime NOT NULL DEFAULT current_timestamp(),
  `client_os` varchar(50) NOT NULL DEFAULT '',
  `client_browser` varchar(50) NOT NULL DEFAULT '',
  `user_agent` varchar(512) NOT NULL DEFAULT '',
  PRIMARY KEY (`session_id`),
  KEY `idx_time_requested` (`time_requested`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `WebsiteDownload` (
  `Type` enum('Companies Office','Google Maps') CHARACTER SET utf8mb3 COLLATE utf8mb3_bin NOT NULL DEFAULT 'Companies Office',
  `NZBN` bigint(20) DEFAULT NULL,
  `GoogleMapsEntitiesId` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_bin DEFAULT NULL,
  `DownloadTimestamp` datetime DEFAULT NULL,
  `Filename` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_bin DEFAULT NULL,
  `Summary` text CHARACTER SET utf8mb3 COLLATE utf8mb3_bin DEFAULT NULL,
  `Logo` blob DEFAULT NULL,
  `SourceURL` varchar(2048) DEFAULT NULL,
  `FinalURL` varchar(2048) DEFAULT NULL,
  `LastAttemptAt` datetime(6) DEFAULT NULL,
  `DownloadStatus` varchar(20) DEFAULT NULL,
  `DownloadError` text DEFAULT NULL,
  `Favicon` mediumblob DEFAULT NULL,
  `FaviconMime` varchar(100) DEFAULT NULL,
  `FaviconURL` varchar(2048) DEFAULT NULL,
  `BusinessImages` JSON DEFAULT NULL,
  `MediaCheckedAt` datetime(6) DEFAULT NULL,
  `MediaError` text DEFAULT NULL,
  `EnrichmentLastRun` char(36) DEFAULT NULL,
  `EnrichmentAttemptedAt` datetime(6) DEFAULT NULL,
  `EnrichmentError` text DEFAULT NULL,
  KEY `idx_wd_download_time` (`Type`,`DownloadTimestamp`),
  KEY `idx_wd_timestamp` (`DownloadTimestamp`),
  KEY `idx_wd_lookup` (`NZBN`,`Type`),
  KEY `idx_wd_type_id` (`Type`,`NZBN`),
  KEY `WebsiteDownload_Id_IDX` (`NZBN`) USING BTREE,
  KEY `WebsiteDownload_GoogleMapsEntitiesId_IDX` (`GoogleMapsEntitiesId`) USING BTREE,
  KEY `WebsiteDownload_NZBN_IDX` (`NZBN`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
