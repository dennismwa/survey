-- Simple Database Verification - Safe Check
-- This checks if tables exist before querying them

-- ============================================
-- STEP 1: Check if tables exist
-- ============================================
SELECT 
    'Table Existence Check' AS check_type,
    TABLE_NAME AS table_name,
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
-- STEP 2: Check critical columns (only if survey_responses exists)
-- ============================================
SELECT 
    'Critical Columns Check' AS check_type,
    COLUMN_NAME AS column_name,
    '✓ EXISTS' AS status
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_SCHEMA = DATABASE()
AND TABLE_NAME = 'survey_responses'
AND COLUMN_NAME IN (
    'questionnaire_type',
    'session_id', 
    'enumerator_name',
    'questionnaire_data'
)
ORDER BY COLUMN_NAME;

-- ============================================
-- STEP 3: Check questionnaire types (only if table exists)
-- ============================================
SELECT 
    'Questionnaire Types Check' AS check_type,
    COUNT(*) AS count,
    CASE 
        WHEN COUNT(*) >= 4 THEN '✓ OK (4 types found)' 
        WHEN COUNT(*) > 0 THEN CONCAT('⚠ PARTIAL (', COUNT(*), ' types found, expected 4)')
        ELSE '✗ NO DATA (Table may not exist or is empty)' 
    END AS status
FROM INFORMATION_SCHEMA.TABLES 
WHERE TABLE_SCHEMA = DATABASE()
AND TABLE_NAME = 'questionnaire_types'
HAVING COUNT(*) > 0;

-- If questionnaire_types table exists, show the types
SELECT 
    'Questionnaire Types Data' AS check_type,
    name,
    key_name,
    '✓ EXISTS' AS status
FROM questionnaire_types
ORDER BY id;

-- ============================================
-- STEP 4: Check admin users (only if table exists)
-- ============================================
SELECT 
    'Admin Users Check' AS check_type,
    COUNT(*) AS count,
    CASE 
        WHEN COUNT(*) >= 1 THEN '✓ OK (Admin user exists)' 
        ELSE '✗ NO ADMIN USER' 
    END AS status
FROM INFORMATION_SCHEMA.TABLES 
WHERE TABLE_SCHEMA = DATABASE()
AND TABLE_NAME = 'admin_users'
HAVING COUNT(*) > 0;

-- If admin_users table exists, show the users
SELECT 
    'Admin Users Data' AS check_type,
    username,
    role,
    '✓ EXISTS' AS status
FROM admin_users;
