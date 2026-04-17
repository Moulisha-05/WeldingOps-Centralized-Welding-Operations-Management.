<?php
/**
 * API Endpoint: Get Chart Data
 * Centralized Welding Operations Management System
 */

require_once '../includes/auth_check.php';
requireAuth();

header('Content-Type: application/json');

$pdo = getDBConnection();
$type = $_GET['type'] ?? '';

$response = [];

switch ($type) {
    case 'jobs_monthly':
        // Get monthly job data for the last 6 months
        $stmt = $pdo->query("SELECT 
            DATE_FORMAT(created_at, '%Y-%m') as month,
            DATE_FORMAT(created_at, '%b %Y') as label,
            COUNT(*) as total,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
            SUM(CASE WHEN status IN ('assigned', 'in_progress') THEN 1 ELSE 0 END) as assigned
            FROM jobs 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
            GROUP BY DATE_FORMAT(created_at, '%Y-%m')
            ORDER BY month");
        
        $data = $stmt->fetchAll();
        $response = [
            'labels' => array_column($data, 'label'),
            'total' => array_map('intval', array_column($data, 'total')),
            'completed' => array_map('intval', array_column($data, 'completed')),
            'assigned' => array_map('intval', array_column($data, 'assigned'))
        ];
        break;
        
    case 'worker_performance':
        // Get top 10 workers by performance
        $stmt = $pdo->query("SELECT u.full_name, w.performance_score, w.total_jobs_completed 
                             FROM workers w 
                             JOIN users u ON w.user_id = u.id 
                             WHERE u.status = 'active'
                             ORDER BY w.performance_score DESC 
                             LIMIT 10");
        
        $data = $stmt->fetchAll();
        $response = [
            'names' => array_column($data, 'full_name'),
            'scores' => array_map(function($v) { return round($v, 2); }, array_column($data, 'performance_score')),
            'jobs' => array_map('intval', array_column($data, 'total_jobs_completed'))
        ];
        break;
        
    case 'machine_utilization':
        // Get machine utilization data
        $stmt = $pdo->query("SELECT 
            status,
            COUNT(*) as count,
            ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM machines), 2) as percentage
            FROM machines 
            GROUP BY status");
        
        $response = $stmt->fetchAll();
        break;
        
    case 'job_status_distribution':
        // Get job status distribution
        $stmt = $pdo->query("SELECT 
            status,
            COUNT(*) as count
            FROM jobs 
            GROUP BY status");
        
        $response = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        break;
        
    case 'priority_distribution':
        // Get job priority distribution
        $stmt = $pdo->query("SELECT 
            priority,
            COUNT(*) as count
            FROM jobs 
            GROUP BY priority");
        
        $response = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        break;
        
    case 'worker_efficiency':
        // Get worker efficiency data
        $workerId = $_GET['worker_id'] ?? null;
        
        if ($workerId) {
            $stmt = $pdo->prepare("SELECT 
                DATE_FORMAT(calculated_at, '%b %Y') as month,
                AVG(efficiency_score) as avg_efficiency,
                AVG(quality_score) as avg_quality,
                AVG(overall_score) as avg_overall
                FROM performance_scores 
                WHERE worker_id = ?
                GROUP BY DATE_FORMAT(calculated_at, '%Y-%m')
                ORDER BY calculated_at DESC
                LIMIT 6");
            $stmt->execute([$workerId]);
        } else {
            $stmt = $pdo->query("SELECT 
                DATE_FORMAT(calculated_at, '%b %Y') as month,
                AVG(efficiency_score) as avg_efficiency,
                AVG(quality_score) as avg_quality,
                AVG(overall_score) as avg_overall
                FROM performance_scores 
                GROUP BY DATE_FORMAT(calculated_at, '%Y-%m')
                ORDER BY calculated_at DESC
                LIMIT 6");
        }
        
        $data = $stmt->fetchAll();
        $response = [
            'labels' => array_column($data, 'month'),
            'efficiency' => array_map(function($v) { return $v ? round($v, 2) : 0; }, array_column($data, 'avg_efficiency')),
            'quality' => array_map(function($v) { return $v ? round($v, 2) : 0; }, array_column($data, 'avg_quality')),
            'overall' => array_map(function($v) { return $v ? round($v, 2) : 0; }, array_column($data, 'avg_overall'))
        ];
        break;
        
    case 'dashboard_stats':
        // Get dashboard statistics
        $response = [
            'total_workers' => $pdo->query("SELECT COUNT(*) FROM workers w JOIN users u ON w.user_id = u.id WHERE u.status = 'active'")->fetchColumn(),
            'total_machines' => $pdo->query("SELECT COUNT(*) FROM machines")->fetchColumn(),
            'total_jobs' => $pdo->query("SELECT COUNT(*) FROM jobs")->fetchColumn(),
            'pending_jobs' => $pdo->query("SELECT COUNT(*) FROM jobs WHERE status = 'pending'")->fetchColumn(),
            'in_progress_jobs' => $pdo->query("SELECT COUNT(*) FROM jobs WHERE status = 'in_progress'")->fetchColumn(),
            'completed_jobs' => $pdo->query("SELECT COUNT(*) FROM jobs WHERE status = 'completed'")->fetchColumn(),
            'urgent_jobs' => $pdo->query("SELECT COUNT(*) FROM jobs WHERE priority = 'urgent' AND status != 'completed'")->fetchColumn(),
            'available_machines' => $pdo->query("SELECT COUNT(*) FROM machines WHERE status = 'available'")->fetchColumn(),
            'avg_performance' => round($pdo->query("SELECT AVG(performance_score) FROM workers w JOIN users u ON w.user_id = u.id WHERE u.status = 'active'")->fetchColumn(), 2)
        ];
        break;
        
    default:
        http_response_code(400);
        $response = ['error' => 'Invalid chart type'];
}

echo json_encode($response);
?>
