-- Quick Table Existence Check
-- Run this first to see which tables exist

SELECT 
    'Table Status' AS check_type,
    TABLE_NAME AS table_name,
    '✓ EXISTS' AS status
FROM INFORMATION_SCHEMA.TABLES 
WHERE TABLE_SCHEMA = DATABASE()
AND TABLE_NAME IN ('questionnaire_types', 'survey_responses', 'admin_users')
ORDER BY TABLE_NAME;

-- If no results appear, it means the tables don't exist yet
-- You need to run database_multi_questionnaire.sql first!

