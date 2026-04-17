<?php
/**
 * API Endpoint: Notifications
 * Centralized Welding Operations Management System
 */

require_once '../includes/auth_check.php';
requireAuth();

header('Content-Type: application/json');

$pdo = getDBConnection();
$currentUserId = getCurrentUserId();
$action = $_GET['action'] ?? 'list';

$response = [];

switch ($action) {
    case 'list':
        // Get notifications for current user
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        $unreadOnly = isset($_GET['unread']) && $_GET['unread'] === '1';
        
        $query = "SELECT * FROM notifications WHERE user_id = ?";
        $params = [$currentUserId];
        
        if ($unreadOnly) {
            $query .= " AND is_read = 0";
        }
        
        $query .= " ORDER BY created_at DESC LIMIT ?";
        $params[] = $limit;
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $notifications = $stmt->fetchAll();
        
        $response = [
            'notifications' => $notifications,
            'unread_count' => getUnreadNotificationCount($currentUserId),
            'total_count' => $pdo->query("SELECT COUNT(*) FROM notifications WHERE user_id = $currentUserId")->fetchColumn()
        ];
        break;
        
    case 'mark_read':
        // Mark notification as read
        $notificationId = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        
        if ($notificationId) {
            $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1, read_at = NOW() WHERE id = ? AND user_id = ?");
            $stmt->execute([$notificationId, $currentUserId]);
            
            $response = [
                'success' => true,
                'unread_count' => getUnreadNotificationCount($currentUserId)
            ];
        } else {
            http_response_code(400);
            $response = ['error' => 'Notification ID required'];
        }
        break;
        
    case 'mark_all_read':
        // Mark all notifications as read
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1, read_at = NOW() WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$currentUserId]);
        
        $response = [
            'success' => true,
            'marked_count' => $stmt->rowCount(),
            'unread_count' => 0
        ];
        break;
        
    case 'delete':
        // Delete notification
        $notificationId = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        
        if ($notificationId) {
            $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
            $stmt->execute([$notificationId, $currentUserId]);
            
            $response = [
                'success' => true,
                'unread_count' => getUnreadNotificationCount($currentUserId)
            ];
        } else {
            http_response_code(400);
            $response = ['error' => 'Notification ID required'];
        }
        break;
        
    case 'create':
        // Create notification (admin/supervisor only)
        if (!in_array(getCurrentUserRole(), ['admin', 'supervisor'])) {
            http_response_code(403);
            $response = ['error' => 'Permission denied'];
            break;
        }
        
        $userId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
        $title = sanitizeInput($_POST['title'] ?? '');
        $message = sanitizeInput($_POST['message'] ?? '');
        $type = sanitizeInput($_POST['type'] ?? 'info');
        $relatedType = sanitizeInput($_POST['related_type'] ?? null);
        $relatedId = isset($_POST['related_id']) ? (int)$_POST['related_id'] : null;
        
        if ($userId && $title && $message) {
            createNotification($userId, $title, $message, $type, $relatedType, $relatedId);
            
            $response = [
                'success' => true,
                'message' => 'Notification created successfully'
            ];
        } else {
            http_response_code(400);
            $response = ['error' => 'User ID, title, and message are required'];
        }
        break;
        
    case 'unread_count':
        // Get unread count only
        $response = [
            'unread_count' => getUnreadNotificationCount($currentUserId)
        ];
        break;
        
    default:
        http_response_code(400);
        $response = ['error' => 'Invalid action'];
}

echo json_encode($response);
?>
