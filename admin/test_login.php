<?php
/**
 * Test Admin Login Connection
 * This file helps diagnose login issues
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Admin Login Diagnostic Test</h2>";
echo "<pre>";

// Test 1: Database Connection
echo "=== TEST 1: Database Connection ===\n";
$servername = "localhost";
$db_username = "vxjtgclw_nairobi_survey";
$db_password = "FB=4x?80r=]wK;03";
$dbname = "vxjtgclw_nairobi_survey";

try {
    $conn = new mysqli($servername, $db_username, $db_password, $dbname);
    
    if ($conn->connect_error) {
        echo "✗ FAILED: " . $conn->connect_error . "\n";
    } else {
        echo "✓ SUCCESS: Database connection works\n";
    }
} catch (Exception $e) {
    echo "✗ FAILED: " . $e->getMessage() . "\n";
}

// Test 2: Check if admin_users table exists
echo "\n=== TEST 2: Check admin_users Table ===\n";
if (isset($conn) && !$conn->connect_error) {
    $result = $conn->query("SHOW TABLES LIKE 'admin_users'");
    if ($result && $result->num_rows > 0) {
        echo "✓ SUCCESS: admin_users table exists\n";
    } else {
        echo "✗ FAILED: admin_users table does NOT exist\n";
        echo "  → Run fix_admin_user.sql to create it\n";
    }
} else {
    echo "✗ SKIPPED: Cannot check (database connection failed)\n";
}

// Test 3: Check if admin user exists
echo "\n=== TEST 3: Check Admin User ===\n";
if (isset($conn) && !$conn->connect_error) {
    $result = $conn->query("SELECT * FROM admin_users WHERE username = 'admin'");
    if ($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();
        echo "✓ SUCCESS: Admin user exists\n";
        echo "  Username: " . $user['username'] . "\n";
        echo "  Role: " . $user['role'] . "\n";
        echo "  Full Name: " . $user['full_name'] . "\n";
        echo "  Password Hash: " . substr($user['password_hash'], 0, 20) . "...\n";
    } else {
        echo "✗ FAILED: Admin user does NOT exist\n";
        echo "  → Run fix_admin_user.sql to create it\n";
    }
} else {
    echo "✗ SKIPPED: Cannot check (database connection failed)\n";
}

// Test 4: Test password verification
echo "\n=== TEST 4: Password Verification ===\n";
if (isset($conn) && !$conn->connect_error) {
    $result = $conn->query("SELECT password_hash FROM admin_users WHERE username = 'admin'");
    if ($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $hash = $user['password_hash'];
        
        // Test with 'admin123'
        if (password_verify('admin123', $hash)) {
            echo "✓ SUCCESS: Password 'admin123' works\n";
        } else {
            echo "✗ FAILED: Password 'admin123' does NOT work\n";
        }
        
        // Show hash info
        echo "  Hash Algorithm: " . (strpos($hash, '$2y$') === 0 ? 'bcrypt' : 'unknown') . "\n";
    } else {
        echo "✗ SKIPPED: No admin user found\n";
    }
} else {
    echo "✗ SKIPPED: Cannot check (database connection failed)\n";
}

// Test 5: Check PHP password functions
echo "\n=== TEST 5: PHP Password Functions ===\n";
if (function_exists('password_verify')) {
    echo "✓ SUCCESS: password_verify() function exists\n";
} else {
    echo "✗ FAILED: password_verify() function NOT available\n";
    echo "  → Your PHP version may be too old (need PHP 5.5+)\n";
}

if (function_exists('password_hash')) {
    echo "✓ SUCCESS: password_hash() function exists\n";
} else {
    echo "✗ FAILED: password_hash() function NOT available\n";
}

// Test 6: Session test
echo "\n=== TEST 6: Session Test ===\n";
session_start();
if (session_status() === PHP_SESSION_ACTIVE) {
    echo "✓ SUCCESS: Sessions are working\n";
} else {
    echo "✗ FAILED: Sessions are NOT working\n";
}

echo "\n=== SUMMARY ===\n";
echo "If all tests pass, try logging in with:\n";
echo "  Username: admin\n";
echo "  Password: admin123\n";
echo "\nIf tests fail, fix the issues shown above.\n";

if (isset($conn)) {
    $conn->close();
}

echo "</pre>";
?>

