-- Backup-first migration for existing MySQL installations.
-- Before running: verify that legacy water_level_m values are meters from the
-- actual database and that water_level_cm values, when present, are centimeters.
-- This script deliberately fails if its backup tables already exist.
-- Per-reading sensor_height_cm calibration values and all other record fields
-- are preserved in the backup tables and left unchanged by the data updates.

CREATE TABLE water_readings_cm_backup LIKE water_readings;
INSERT INTO water_readings_cm_backup SELECT * FROM water_readings;

CREATE TABLE flood_alerts_cm_backup LIKE flood_alerts;
INSERT INTO flood_alerts_cm_backup SELECT * FROM flood_alerts;

SET @add_readings_cm = (
	SELECT IF(
		EXISTS (
			SELECT 1 FROM information_schema.columns
			WHERE table_schema = DATABASE()
				AND table_name = 'water_readings'
				AND column_name = 'water_level_cm'
		),
		'SELECT 1',
		'ALTER TABLE water_readings ADD COLUMN water_level_cm DECIMAL(8,2) NULL AFTER water_level_m'
	)
);
PREPARE add_readings_cm_stmt FROM @add_readings_cm;
EXECUTE add_readings_cm_stmt;
DEALLOCATE PREPARE add_readings_cm_stmt;

SET @add_alerts_cm = (
	SELECT IF(
		EXISTS (
			SELECT 1 FROM information_schema.columns
			WHERE table_schema = DATABASE()
				AND table_name = 'flood_alerts'
				AND column_name = 'water_level_cm'
		),
		'SELECT 1',
		'ALTER TABLE flood_alerts ADD COLUMN water_level_cm DECIMAL(8,2) NULL AFTER water_level_m'
	)
);
PREPARE add_alerts_cm_stmt FROM @add_alerts_cm;
EXECUTE add_alerts_cm_stmt;
DEALLOCATE PREPARE add_alerts_cm_stmt;

-- Fill only unset cm values. Existing centimeter readings are never overwritten.
UPDATE water_readings
SET water_level_cm = ROUND(water_level_m * 100, 2)
WHERE water_level_cm IS NULL;

UPDATE flood_alerts
SET water_level_cm = ROUND(water_level_m * 100, 2)
WHERE water_level_cm IS NULL;
