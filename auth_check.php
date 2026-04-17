<?php
/**
 * Authentication and Authorization Check
 * Centralized Welding Operations Management System
 */

require_once 'config.php';
require_once 'functions.php';

// Start secure session
startSecureSession();

/**
 * Require authentication
 * Redirects to login if not authenticated
 */
function requireAuth() {
    if (!isLoggedIn()) {
        setFlashMessage('Please login to access this page', 'warning');
        redirect(BASE_URL . 'login.php');
    }
}

/**
 * Require specific role(s)
 * @param string|array $roles
 */
function requireRole($roles) {
    requireAuth();
    
    if (!is_array($roles)) {
        $roles = [$roles];
    }
    
    if (!in_array(getCurrentUserRole(), $roles)) {
        setFlashMessage('You do not have permission to access this page', 'error');
        
        // Redirect based on role
        $role = getCurrentUserRole();
        if ($role === 'admin') {
            redirect(BASE_URL . 'admin/dashboard.php');
        } elseif ($role === 'supervisor') {
            redirect(BASE_URL . 'supervisor/dashboard.php');
        } elseif ($role === 'worker') {
            redirect(BASE_URL . 'worker/dashboard.php');
        } else {
            redirect(BASE_URL . 'login.php');
        }
    }
}

/**
 * Require admin role
 */
function requireAdmin() {
    requireRole('admin');
}

/**
 * Require supervisor role (supervisors and admins can access)
 */
function requireSupervisor() {
    requireRole(['admin', 'supervisor']);
}

/**
 * Require worker role (all authenticated users)
 */
function requireWorker() {
    requireAuth();
}

/**
 * Get dashboard URL based on role
 * @return string
 */
function getDashboardUrl() {
    $role = getCurrentUserRole();
    
    switch ($role) {
        case 'admin':
            return BASE_URL . 'admin/dashboard.php';
        case 'supervisor':
            return BASE_URL . 'supervisor/dashboard.php';
        case 'worker':
            return BASE_URL . 'worker/dashboard.php';
        default:
            return BASE_URL . 'login.php';
    }
}

/**
 * Check if user has permission
 * @param string $permission
 * @return bool
 */
function hasPermission($permission) {
    $role = getCurrentUserRole();
    
    $permissions = [
        'admin' => [
            'view_dashboard', 'manage_workers', 'manage_machines', 
            'manage_jobs', 'view_performance', 'manage_users',
            'view_all_jobs', 'assign_jobs', 'system_settings'
        ],
        'supervisor' => [
            'view_dashboard', 'view_workers', 'view_machines',
            'assign_jobs', 'view_assigned_jobs', 'update_job_status'
        ],
        'worker' => [
            'view_dashboard', 'view_my_jobs', 'update_my_job_status'
        ]
    ];
    
    return isset($permissions[$role]) && in_array($permission, $permissions[$role]);
}

/**
 * Get user details from session
 * @return array|null
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'] ?? '',
        'full_name' => $_SESSION['full_name'] ?? '',
        'email' => $_SESSION['email'] ?? '',
        'role' => $_SESSION['role'] ?? '',
        'phone' => $_SESSION['phone'] ?? ''
    ];
}

/**
 * Update last login timestamp
 * @param int $userId
 */
function updateLastLogin($userId) {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
    $stmt->execute([$userId]);
}
?>
