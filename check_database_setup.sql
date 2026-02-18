-- Database Setup Verification Script (Safe Version)
-- This script safely checks if all required tables and columns exist

-- ============================================
-- CHECK 1: Verify Tables Exist
-- ============================================
SELECT 
    'TABLE CHECK' AS check_type,
    TABLE_NAME AS name,
    CASE 
        WHEN TABLE_NAME IN ('questionnaire_types', 'survey_responses', 'admin_users') 
        THEN '✓ EXISTS' 
        ELSE '✗ MISSING' 
    END AS status
FROM INFORMATION_SCHEMA.TABLES 
WHERE TABLE_SCHEMA = DATABASE()
AND TABLE_NAME IN ('questionnaire_types', 'survey_responses', 'admin_users')
ORDER BY TABLE_NAME;

-- ============================================
-- CHECK 2: Verify questionnaire_types columns (if table exists)
-- ============================================
SELECT 
    'questionnaire_types COLUMNS' AS check_type,
    COLUMN_NAME AS column_name,
    DATA_TYPE AS data_type,
    '✓ EXISTS' AS status
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_SCHEMA = DATABASE()
AND TABLE_NAME = 'questionnaire_types'
ORDER BY ORDINAL_POSITION;

-- ============================================
-- CHECK 3: Verify survey_responses REQUIRED columns
-- ============================================
SELECT 
    'survey_responses REQUIRED COLUMNS' AS check_type,
    COLUMN_NAME AS column_name,
    DATA_TYPE AS data_type,
    '✓ EXISTS' AS status
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_SCHEMA = DATABASE()
AND TABLE_NAME = 'survey_responses'
AND COLUMN_NAME IN (
    'id', 'questionnaire_type', 'session_id',
    'enumerator_name', 'enumerator_location', 'survey_location',
    'latitude', 'longitude', 'location_accuracy', 'location_method',
    'gender', 'age', 'education', 'occupation', 'occupation_other', 'income',
    'sub_county', 'ward', 'estate', 'residence_privacy',
    'questionnaire_data', 'submission_time', 'ip_address', 'user_agent',
    'created_at', 'updated_at'
)
ORDER BY ORDINAL_POSITION;

-- ============================================
-- CHECK 4: Verify admin_users columns (if table exists)
-- ============================================
SELECT 
    'admin_users COLUMNS' AS check_type,
    COLUMN_NAME AS column_name,
    DATA_TYPE AS data_type,
    '✓ EXISTS' AS status
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_SCHEMA = DATABASE()
AND TABLE_NAME = 'admin_users'
ORDER BY ORDINAL_POSITION;

-- ============================================
-- CHECK 5: Check for Missing Required Columns
-- ============================================
SELECT 
    'MISSING COLUMNS CHECK' AS check_type,
    'survey_responses' AS table_name,
    'questionnaire_type' AS missing_column,
    CASE 
        WHEN EXISTS (
            SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = DATABASE() 
            AND TABLE_NAME = 'survey_responses' 
            AND COLUMN_NAME = 'questionnaire_type'
        ) THEN '✓ EXISTS' 
        ELSE '✗ MISSING - REQUIRED!' 
    END AS status
UNION ALL
SELECT 
    'MISSING COLUMNS CHECK',
    'survey_responses',
    'session_id',
    CASE 
        WHEN EXISTS (
            SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = DATABASE() 
            AND TABLE_NAME = 'survey_responses' 
            AND COLUMN_NAME = 'session_id'
        ) THEN '✓ EXISTS' 
        ELSE '✗ MISSING - REQUIRED!' 
    END
UNION ALL
SELECT 
    'MISSING COLUMNS CHECK',
    'survey_responses',
    'enumerator_name',
    CASE 
        WHEN EXISTS (
            SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = DATABASE() 
            AND TABLE_NAME = 'survey_responses' 
            AND COLUMN_NAME = 'enumerator_name'
        ) THEN '✓ EXISTS' 
        ELSE '✗ MISSING - REQUIRED!' 
    END
UNION ALL
SELECT 
    'MISSING COLUMNS CHECK',
    'survey_responses',
    'questionnaire_data',
    CASE 
        WHEN EXISTS (
            SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = DATABASE() 
            AND TABLE_NAME = 'survey_responses' 
            AND COLUMN_NAME = 'questionnaire_data'
        ) THEN '✓ EXISTS' 
        ELSE '✗ MISSING - REQUIRED!' 
    END;

-- ============================================
-- CHECK 6: Verify Indexes Exist
-- ============================================
SELECT 
    'INDEX CHECK' AS check_type,
    TABLE_NAME AS table_name,
    INDEX_NAME AS index_name,
    COLUMN_NAME AS column_name,
    '✓ EXISTS' AS status
FROM INFORMATION_SCHEMA.STATISTICS 
WHERE TABLE_SCHEMA = DATABASE()
AND TABLE_NAME = 'survey_responses'
AND INDEX_NAME IN ('idx_questionnaire_type', 'idx_session_id', 'idx_submission_time')
ORDER BY TABLE_NAME, INDEX_NAME;

-- ============================================
-- CHECK 7: Count Records in Tables (only if tables exist)
-- ============================================
-- Check questionnaire_types count
SELECT 
    'RECORD COUNT' AS check_type,
    'questionnaire_types' AS table_name,
    (SELECT COUNT(*) FROM questionnaire_types) AS record_count,
    CASE 
        WHEN (SELECT COUNT(*) FROM questionnaire_types) >= 4 
        THEN '✓ OK (4 types expected)' 
        ELSE CONCAT('⚠ WARNING (', (SELECT COUNT(*) FROM questionnaire_types), ' found, expected 4)') 
    END AS status
WHERE EXISTS (
    SELECT 1 FROM INFORMATION_SCHEMA.TABLES 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'questionnaire_types'
)
UNION ALL
-- Check admin_users count
SELECT 
    'RECORD COUNT',
    'admin_users',
    (SELECT COUNT(*) FROM admin_users),
    CASE 
        WHEN (SELECT COUNT(*) FROM admin_users) >= 1 
        THEN '✓ OK (At least 1 admin)' 
        ELSE '⚠ WARNING (No admin user)' 
    END
WHERE EXISTS (
    SELECT 1 FROM INFORMATION_SCHEMA.TABLES 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'admin_users'
)
UNION ALL
-- Check survey_responses count
SELECT 
    'RECORD COUNT',
    'survey_responses',
    (SELECT COUNT(*) FROM survey_responses),
    '✓ OK' AS status
WHERE EXISTS (
    SELECT 1 FROM INFORMATION_SCHEMA.TABLES 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'survey_responses'
);

-- ============================================
-- CHECK 8: Summary Report
-- ============================================
SELECT 
    'SUMMARY' AS report_section,
    CONCAT(
        'Tables Found: ',
        (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('questionnaire_types', 'survey_responses', 'admin_users')),
        '/3'
    ) AS summary;
