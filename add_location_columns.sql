-- Add Location Columns to survey_responses
-- Run this if your database doesn't have these columns yet
-- Select your database in phpMyAdmin before running

-- Add survey_location if missing
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'survey_responses' 
    AND COLUMN_NAME = 'survey_location');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE survey_responses ADD COLUMN survey_location VARCHAR(255) AFTER enumerator_location',
    'SELECT ''Column survey_location already exists'' AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add latitude if missing
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'survey_responses' 
    AND COLUMN_NAME = 'latitude');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE survey_responses ADD COLUMN latitude DECIMAL(10, 8) AFTER survey_location',
    'SELECT ''Column latitude already exists'' AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add longitude if missing
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'survey_responses' 
    AND COLUMN_NAME = 'longitude');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE survey_responses ADD COLUMN longitude DECIMAL(11, 8) AFTER latitude',
    'SELECT ''Column longitude already exists'' AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add location_accuracy if missing
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'survey_responses' 
    AND COLUMN_NAME = 'location_accuracy');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE survey_responses ADD COLUMN location_accuracy DECIMAL(10, 2) AFTER longitude',
    'SELECT ''Column location_accuracy already exists'' AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add location_method if missing
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'survey_responses' 
    AND COLUMN_NAME = 'location_method');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE survey_responses ADD COLUMN location_method VARCHAR(50) DEFAULT ''manual'' AFTER location_accuracy',
    'SELECT ''Column location_method already exists'' AS message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
