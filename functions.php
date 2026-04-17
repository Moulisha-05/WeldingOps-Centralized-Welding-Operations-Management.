<?php
/**
 * Common Utility Functions
 * Centralized Welding Operations Management System
 */

require_once 'config.php';

/**
 * Sanitize user input
 * @param string $data
 * @return string
 */
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Generate CSRF token
 * @return string
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate CSRF token
 * @param string $token
 * @return bool
 */
function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Display flash message
 * @param string $message
 * @param string $type (success, error, warning, info)
 */
function setFlashMessage($message, $type = 'info') {
    $_SESSION['flash_message'] = [
        'message' => $message,
        'type' => $type
    ];
}

/**
 * Get and clear flash message
 * @return array|null
 */
function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $message;
    }
    return null;
}

/**
 * Display flash message HTML
 */
function displayFlashMessage() {
    $flash = getFlashMessage();
    if ($flash) {
        $alertClass = [
            'success' => 'alert-success',
            'error' => 'alert-danger',
            'warning' => 'alert-warning',
            'info' => 'alert-info'
        ][$flash['type']] ?? 'alert-info';
        
        echo '<div class="alert ' . $alertClass . ' alert-dismissible fade show" role="alert">';
        echo htmlspecialchars($flash['message']);
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
        echo '</div>';
    }
}

/**
 * Redirect to URL
 * @param string $url
 */
function redirect($url) {
    header("Location: " . $url);
    exit();
}

/**
 * Check if user is logged in
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current user role
 * @return string|null
 */
function getCurrentUserRole() {
    return $_SESSION['role'] ?? null;
}

/**
 * Get current user ID
 * @return int|null
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Format date
 * @param string $date
 * @param string $format
 * @return string
 */
function formatDate($date, $format = 'M d, Y') {
    if (empty($date)) return 'N/A';
    return date($format, strtotime($date));
}

/**
 * Format datetime
 * @param string $datetime
 * @param string $format
 * @return string
 */
function formatDateTime($datetime, $format = 'M d, Y h:i A') {
    if (empty($datetime)) return 'N/A';
    return date($format, strtotime($datetime));
}

/**
 * Get status badge HTML
 * @param string $status
 * @return string
 */
function getStatusBadge($status) {
    $badges = [
        'active' => 'bg-success',
        'inactive' => 'bg-secondary',
        'available' => 'bg-success',
        'in_use' => 'bg-primary',
        'maintenance' => 'bg-warning',
        'out_of_order' => 'bg-danger',
        'pending' => 'bg-warning',
        'assigned' => 'bg-info',
        'in_progress' => 'bg-primary',
        'completed' => 'bg-success',
        'cancelled' => 'bg-danger',
        'low' => 'bg-success',
        'medium' => 'bg-info',
        'high' => 'bg-warning',
        'urgent' => 'bg-danger',
        'busy' => 'bg-warning',
        'off_duty' => 'bg-secondary'
    ];
    
    $class = $badges[$status] ?? 'bg-secondary';
    $label = ucwords(str_replace('_', ' ', $status));
    
    return '<span class="badge ' . $class . '">' . $label . '</span>';
}

/**
 * Calculate performance score
 * @param int $completedJobs
 * @param float $onTimeRate
 * @param float $avgQuality
 * @return float
 */
function calculatePerformanceScore($completedJobs, $onTimeRate, $avgQuality) {
    // Base score from completed jobs (max 40 points)
    $jobScore = min($completedJobs * 0.5, 40);
    
    // On-time delivery score (max 30 points)
    $timeScore = ($onTimeRate / 100) * 30;
    
    // Quality score (max 30 points)
    $qualityScore = ($avgQuality / 5) * 30;
    
    return round($jobScore + $timeScore + $qualityScore, 2);
}

/**
 * Generate unique code
 * @param string $prefix
 * @return string
 */
function generateUniqueCode($prefix = '') {
    return $prefix . date('Y') . strtoupper(substr(uniqid(), -6));
}

/**
 * Get unread notification count
 * @param int $userId
 * @return int
 */
function getUnreadNotificationCount($userId) {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$userId]);
    return $stmt->fetchColumn();
}

/**
 * Create notification
 * @param int $userId
 * @param string $title
 * @param string $message
 * @param string $type
 * @param string $relatedType
 * @param int $relatedId
 */
function createNotification($userId, $title, $message, $type = 'info', $relatedType = null, $relatedId = null) {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, related_type, related_id) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$userId, $title, $message, $type, $relatedType, $relatedId]);
}

/**
 * Log activity
 * @param string $action
 * @param string $details
 */
function logActivity($action, $details = '') {
    // Simple activity logging - can be extended to database table
    $logFile = __DIR__ . '/../logs/activity.log';
    $logDir = dirname($logFile);
    
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $userId = getCurrentUserId() ?? 'GUEST';
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
    $logEntry = "[$timestamp] [User: $userId] [IP: $ip] $action - $details" . PHP_EOL;
    
    file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
}

/**
 * Validate email
 * @param string $email
 * @return bool
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate phone number
 * @param string $phone
 * @return bool
 */
function isValidPhone($phone) {
    return preg_match('/^[0-9]{10,15}$/', preg_replace('/[^0-9]/', '', $phone));
}

/**
 * Truncate text
 * @param string $text
 * @param int $length
 * @return string
 */
function truncateText($text, $length = 100) {
    if (strlen($text) <= $length) {
        return $text;
    }
    return substr($text, 0, $length) . '...';
}

/**
 * Get pagination
 * @param int $total
 * @param int $page
 * @param int $perPage
 * @return array
 */
function getPagination($total, $page = 1, $perPage = 10) {
    $totalPages = ceil($total / $perPage);
    $page = max(1, min($page, $totalPages));
    $offset = ($page - 1) * $perPage;
    
    return [
        'page' => $page,
        'perPage' => $perPage,
        'totalPages' => $totalPages,
        'offset' => $offset,
        'hasPrevious' => $page > 1,
        'hasNext' => $page < $totalPages
    ];
}

/**
 * Upload file
 * @param array $file
 * @param string $directory
 * @param array $allowedTypes
 * @return array
 */
function uploadFile($file, $directory = 'uploads/', $allowedTypes = ['jpg', 'jpeg', 'png', 'pdf']) {
    $result = ['success' => false, 'message' => '', 'filename' => ''];
    
    if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
        $result['message'] = 'No file uploaded';
        return $result;
    }
    
    $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($fileExt, $allowedTypes)) {
        $result['message'] = 'Invalid file type. Allowed: ' . implode(', ', $allowedTypes);
        return $result;
    }
    
    $uploadDir = __DIR__ . '/../' . $directory;
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $newFilename = uniqid() . '_' . time() . '.' . $fileExt;
    $uploadPath = $uploadDir . $newFilename;
    
    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
        $result['success'] = true;
        $result['filename'] = $newFilename;
    } else {
        $result['message'] = 'Failed to upload file';
    }
    
    return $result;
}
?>
