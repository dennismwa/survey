<?php
/**
 * Admin Index - Entry point for /admin
 * Redirects to login if not authenticated, or dashboard if logged in
 */
session_start();

// Check if user is logged in
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    // User is logged in, redirect to dashboard
    header('Location: dashboard.php');
    exit;
} else {
    // User is not logged in, redirect to login
    header('Location: login.php');
    exit;
}

