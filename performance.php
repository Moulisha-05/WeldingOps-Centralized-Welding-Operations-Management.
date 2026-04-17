<?php
/**
 * Performance Analytics
 * Centralized Welding Operations Management System
 */

require_once '../includes/auth_check.php';
requireAdmin();

$pdo = getDBConnection();

// Get worker performance data
$stmt = $pdo->query("SELECT w.id, u.full_name, w.employee_id, w.performance_score, 
                     w.total_jobs_completed, w.experience_years, w.specialization,
                     AVG(ps.efficiency_score) as avg_efficiency,
                     AVG(ps.quality_score) as avg_quality,
                     COUNT(ps.id) as scored_jobs
                     FROM workers w
                     JOIN users u ON w.user_id = u.id
                     LEFT JOIN performance_scores ps ON w.id = ps.worker_id
                     WHERE u.status = 'active'
                     GROUP BY w.id
                     ORDER BY w.performance_score DESC");
$workers = $stmt->fetchAll();

// Get overall statistics
$stats = [
    'avg_performance' => $pdo->query("SELECT AVG(performance_score) FROM workers w JOIN users u ON w.user_id = u.id WHERE u.status = 'active'")->fetchColumn(),
    'total_completed' => $pdo->query("SELECT SUM(total_jobs_completed) FROM workers w JOIN users u ON w.user_id = u.id WHERE u.status = 'active'")->fetchColumn(),
    'avg_efficiency' => $pdo->query("SELECT AVG(efficiency_score) FROM performance_scores WHERE efficiency_score IS NOT NULL")->fetchColumn(),
    'avg_quality' => $pdo->query("SELECT AVG(quality_score) FROM performance_scores WHERE quality_score IS NOT NULL")->fetchColumn()
];

// Get monthly job completion data
$stmt = $pdo->query("SELECT 
                     DATE_FORMAT(completed_at, '%Y-%m') as month,
                     COUNT(*) as completed_count,
                     AVG(quality_rating) as avg_quality
                     FROM jobs 
                     WHERE status = 'completed' AND completed_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                     GROUP BY DATE_FORMAT(completed_at, '%Y-%m')
                     ORDER BY month");
$monthlyData = $stmt->fetchAll();

$pageTitle = 'Performance Analytics';
require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-graph-up me-2"></i>Performance Analytics</h2>
    <button class="btn btn-primary" onclick="generateReport()">
        <i class="bi bi-download me-2"></i>Export Report
    </button>
</div>

<!-- Overview Statistics -->
<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white h-100">
            <div class="card-body text-center">
                <h6>Avg Performance Score</h6>
                <h2><?php echo number_format($stats['avg_performance'], 1); ?></h2>
                <small>out of 100</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white h-100">
            <div class="card-body text-center">
                <h6>Total Jobs Completed</h6>
                <h2><?php echo $stats['total_completed']; ?></h2>
                <small>all workers</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white h-100">
            <div class="card-body text-center">
                <h6>Avg Efficiency</h6>
                <h2><?php echo number_format($stats['avg_efficiency'], 1); ?>%</h2>
                <small>time-based</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-white h-100">
            <div class="card-body text-center">
                <h6>Avg Quality Rating</h6>
                <h2><?php echo number_format($stats['avg_quality'], 1); ?>/5</h2>
                <small>quality-based</small>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-bar-chart me-2"></i>Worker Performance Scores</h5>
            </div>
            <div class="card-body">
                <canvas id="performanceChart" height="250"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-line-chart me-2"></i>Monthly Job Completion</h5>
            </div>
            <div class="card-body">
                <canvas id="monthlyChart" height="250"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Performance Table -->
<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="bi bi-table me-2"></i>Detailed Performance Report</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="performanceTable">
                <thead class="table-light">
                    <tr>
                        <th>Rank</th>
                        <th>Worker</th>
                        <th>Specialization</th>
                        <th>Experience</th>
                        <th>Jobs Completed</th>
                        <th>Performance Score</th>
                        <th>Avg Efficiency</th>
                        <th>Avg Quality</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($workers as $index => $worker): 
                        $performanceClass = $worker['performance_score'] >= 80 ? 'success' : 
                                          ($worker['performance_score'] >= 60 ? 'warning' : 'danger');
                    ?>
                        <tr>
                            <td>
                                <?php if ($index < 3): ?>
                                    <i class="bi bi-trophy text-<?php echo ['gold', 'silver', 'warning'][$index]; ?>"></i>
                                <?php endif; ?>
                                #<?php echo $index + 1; ?>
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars($worker['full_name']); ?></strong>
                                <br><small class="text-muted"><?php echo htmlspecialchars($worker['employee_id']); ?></small>
                            </td>
                            <td><?php echo htmlspecialchars($worker['specialization'] ?? 'N/A'); ?></td>
                            <td><?php echo $worker['experience_years']; ?> years</td>
                            <td><?php echo $worker['total_jobs_completed']; ?></td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="progress flex-grow-1 me-2" style="height: 10px;">
                                        <div class="progress-bar bg-<?php echo $performanceClass; ?>" 
                                             style="width: <?php echo $worker['performance_score']; ?>%"></div>
                                    </div>
                                    <span class="fw-bold"><?php echo number_format($worker['performance_score'], 1); ?></span>
                                </div>
                            </td>
                            <td><?php echo $worker['avg_efficiency'] ? number_format($worker['avg_efficiency'], 1) . '%' : 'N/A'; ?></td>
                            <td><?php echo $worker['avg_quality'] ? number_format($worker['avg_quality'], 1) . '/5' : 'N/A'; ?></td>
                            <td>
                                <?php if ($worker['performance_score'] >= 80): ?>
                                    <span class="badge bg-success">Excellent</span>
                                <?php elseif ($worker['performance_score'] >= 60): ?>
                                    <span class="badge bg-warning">Good</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Needs Improvement</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
// Performance Chart
const performanceCtx = document.getElementById('performanceChart').getContext('2d');
new Chart(performanceCtx, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_column($workers, 'full_name')); ?>,
        datasets: [{
            label: 'Performance Score',
            data: <?php echo json_encode(array_column($workers, 'performance_score')); ?>,
            backgroundColor: <?php echo json_encode(array_map(function($w) {
                return $w['performance_score'] >= 80 ? 'rgba(40, 167, 69, 0.8)' : 
                       ($w['performance_score'] >= 60 ? 'rgba(255, 193, 7, 0.8)' : 'rgba(220, 53, 69, 0.8)');
            }, $workers)); ?>,
            borderColor: <?php echo json_encode(array_map(function($w) {
                return $w['performance_score'] >= 80 ? '#28a745' : 
                       ($w['performance_score'] >= 60 ? '#ffc107' : '#dc3545');
            }, $workers)); ?>,
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                max: 100
            }
        }
    }
});

// Monthly Chart
const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
new Chart(monthlyCtx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_map(function($m) {
            return date('M Y', strtotime($m['month'] . '-01'));
        }, $monthlyData)); ?>,
        datasets: [{
            label: 'Jobs Completed',
            data: <?php echo json_encode(array_column($monthlyData, 'completed_count')); ?>,
            borderColor: '#007bff',
            backgroundColor: 'rgba(0, 123, 255, 0.1)',
            tension: 0.4,
            fill: true
        }, {
            label: 'Avg Quality',
            data: <?php echo json_encode(array_column($monthlyData, 'avg_quality')); ?>,
            borderColor: '#28a745',
            backgroundColor: 'rgba(40, 167, 69, 0.1)',
            tension: 0.4,
            fill: true,
            yAxisID: 'y1'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                position: 'left'
            },
            y1: {
                beginAtZero: true,
                max: 5,
                position: 'right',
                grid: {
                    drawOnChartArea: false
                }
            }
        }
    }
});

function generateReport() {
    // Simple CSV export
    let csv = 'Rank,Worker,Specialization,Experience,Jobs Completed,Performance Score,Avg Efficiency,Avg Quality\n';
    const rows = document.querySelectorAll('#performanceTable tbody tr');
    rows.forEach(row => {
        const cells = row.querySelectorAll('td');
        csv += Array.from(cells).map(cell => '"' + cell.textContent.trim() + '"').join(',') + '\n';
    });
    
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'performance_report_' + new Date().toISOString().split('T')[0] + '.csv';
    a.click();
}
</script>

<?php require_once '../includes/footer.php'; ?>