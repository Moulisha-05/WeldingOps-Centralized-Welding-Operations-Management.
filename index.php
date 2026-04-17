<?php
/**
 * Main Entry Point
 * Centralized Welding Operations Management System
 */

require_once 'includes/auth_check.php';

// Redirect based on authentication status and role
if (isLoggedIn()) {
    redirect(getDashboardUrl());
} else {
    redirect(BASE_URL . 'login.php');
}
?>
