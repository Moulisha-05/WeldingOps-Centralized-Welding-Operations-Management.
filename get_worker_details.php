<?php
/**
 * API Endpoint: Get Worker Details
 * Centralized Welding Operations Management System
 */

require_once '../includes/auth_check.php';
requireSupervisor();

header('Content-Type: application/json');

$pdo = getDBConnection();
$workerId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$workerId) {
    http_response_code(400);
    echo json_encode(['error' => 'Worker ID required']);
    exit;
}

$stmt = $pdo->prepare("SELECT w.*, u.full_name, u.email, u.phone, u.status as user_status
                       FROM workers w 
                       JOIN users u ON w.user_id = u.id 
                       WHERE w.id = ?");
$stmt->execute([$workerId]);
$worker = $stmt->fetch();

if (!$worker) {
    http_response_code(404);
    echo json_encode(['error' => 'Worker not found']);
    exit;
}

echo json_encode($worker);
?>
