<?php
/**
 * Logout Page
 * Centralized Welding Operations Management System
 */

require_once 'includes/config.php';
require_once 'includes/functions.php';

startSecureSession();

// Log the logout activity
if (isset($_SESSION['user_id'])) {
    logActivity('User Logout', 'User logged out successfully');
}

// Clear all session data
$_SESSION = array();

// Destroy session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Destroy session
session_destroy();

// Redirect to login page with message
setFlashMessage('You have been logged out successfully', 'success');
redirect(BASE_URL . 'login.php');
?>
