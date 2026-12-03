USE visitor_slideshow;

-- Run this once on an existing project database before using the updated dashboard.
ALTER TABLE photos
  MODIFY status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  ADD COLUMN consent_given TINYINT(1) NOT NULL DEFAULT 0 AFTER status,
  ADD COLUMN consent_at DATETIME NULL AFTER consent_given;

-- Existing photos have no recorded consent, so they remain hidden from the public slideshow
-- until visitors re-upload with consent or the administrator verifies permission.
