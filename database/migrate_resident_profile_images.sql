-- Run this on an existing MDRRMO_DULAG database.
-- Skip the ALTER TABLE statement if the profile_image column already exists.

USE `MDRRMO_DULAG`;

ALTER TABLE `users`
	ADD COLUMN `profile_image` VARCHAR(64) NULL AFTER `name`;
