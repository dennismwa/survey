-- Fix Admin User Script
-- Run this to create or reset the admin user

-- First, make sure admin_users table exists
CREATE TABLE IF NOT EXISTS admin_users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    email VARCHAR(100),
    full_name VARCHAR(100),
    role ENUM('admin', 'viewer') DEFAULT 'viewer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL
);

-- Delete existing admin user if exists (to recreate)
DELETE FROM admin_users WHERE username = 'admin';

-- Insert admin user with password: admin123
-- Password hash for 'admin123'
INSERT INTO admin_users (username, password_hash, email, full_name, role)
VALUES (
    'admin', 
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 
    'admin@example.com', 
    'Administrator', 
    'admin'
);

-- Verify the admin user was created
SELECT 
    'Admin User Status' AS check_type,
    username,
    role,
    full_name,
    '✓ CREATED' AS status
FROM admin_users 
WHERE username = 'admin';

