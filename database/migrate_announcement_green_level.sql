-- Backup-first migration to support the official Alert Level 1 announcement type.
-- The backup table preserves all existing announcement records and fields.
-- This statement intentionally fails if the backup table already exists.

CREATE TABLE announcements_green_level_backup LIKE announcements;
INSERT INTO announcements_green_level_backup SELECT * FROM announcements;

ALTER TABLE announcements
	MODIFY COLUMN level ENUM('info','green','yellow','red') NOT NULL DEFAULT 'info';
