-- Additive upgrade after 008. Back up the target database before applying.
-- Run exactly once on the verified TEST database, never on live during staging.
SET NAMES utf8mb4;
ALTER TABLE sd_dealer_access_requests
 ADD dealer_number VARCHAR(100) NULL,
 ADD vat_id VARCHAR(100) NULL,
 ADD contact_name VARCHAR(200) NULL,
 ADD terms_version VARCHAR(64) NULL,
 ADD terms_accepted_at DATETIME(6) NULL;
