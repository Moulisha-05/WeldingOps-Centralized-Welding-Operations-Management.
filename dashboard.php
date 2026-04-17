<?php
/**
 * Worker Dashboard
 * Centralized Welding Operations Management System
 */

require_once '../includes/auth_check.php';
requireWorker();

$pdo = getDBConnection();
$currentUserId = getCurrentUserId();

// Get worker ID
$stmt = $pdo->prepare("SELECT id FROM workers WHERE user_id = ?");
$stmt->execute([$currentUserId]);
$worker = $stmt->fetch();

if (!$worker) {
    setFlashMessage('Worker profile not found', 'error');
    redirect(BASE_URL . 'logout.php');
}

$workerId = $worker['id'];

// Get worker statistics
$stats = [
    'total_jobs' => $pdo->query("SELECT COUNT(*) FROM jobs WHERE worker_id = $workerId")->fetchColumn(),
    'completed_jobs' => $pdo->query("SELECT COUNT(*) FROM jobs WHERE worker_id = $workerId AND status = 'completed'")->fetchColumn(),
    'in_progress' => $pdo->query("SELECT COUNT(*) FROM jobs WHERE worker_id = $workerId AND status = 'in_progress'")->fetchColumn(),
    'pending_jobs' => $pdo->query("SELECT COUNT(*) FROM jobs WHERE worker_id = $workerId AND status = 'assigned'")->fetchColumn(),
    'performance_score' => $pdo->query("SELECT performance_score FROM workers WHERE id = $workerId")->fetchColumn()
];

// Get current job
$stmt = $pdo->prepare("SELECT j.*, m.machine_name, m.machine_code 
                       FROM jobs j 
                       LEFT JOIN machines m ON j.machine_id = m.id 
                       WHERE j.worker_id = ? AND j.status = 'in_progress' 
                       ORDER BY j.started_at DESC LIMIT 1");
$stmt->execute([$workerId]);
$currentJob = $stmt->fetch();

// Get upcoming jobs
$stmt = $pdo->prepare("SELECT j.*, m.machine_name 
                       FROM jobs j 
                       LEFT JOIN machines m ON j.machine_id = m.id 
                       WHERE j.worker_id = ? AND j.status IN ('assigned', 'pending') 
                       ORDER BY j.deadline ASC LIMIT 5");
$stmt->execute([$workerId]);
$upcomingJobs = $stmt->fetchAll();

// Get recent completed jobs
$stmt = $pdo->prepare("SELECT j.*, m.machine_name 
                       FROM jobs j 
                       LEFT JOIN machines m ON j.machine_id = m.id 
                       WHERE j.worker_id = ? AND j.status = 'completed' 
                       ORDER BY j.completed_at DESC LIMIT 5");
$stmt->execute([$workerId]);
$completedJobs = $stmt->fetchAll();

// Get performance history
$stmt = $pdo->prepare("SELECT * FROM performance_scores WHERE worker_id = ? ORDER BY calculated_at DESC LIMIT 6");
$stmt->execute([$workerId]);
$performanceHistory = $stmt->fetchAll();

$pageTitle = 'Worker Dashboard';
require_once '../includes/header.php';
?>

<!-- Welcome Section -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="mb-1">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</h4>
                        <p class="mb-0 opacity-75">Here's your work overview for today</p>
                    </div>
                    <div class="text-end">
                        <h2 class="mb-0"><?php echo number_format($stats['performance_score'], 1); ?></h2>
                        <small>Performance Score</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card border-primary h-100">
            <div class="card-body text-center">
                <i class="bi bi-briefcase text-primary fs-1 mb-2"></i>
                <h4 class="mb-0"><?php echo $stats['total_jobs']; ?></h4>
                <small class="text-muted">Total Jobs</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-success h-100">
            <div class="card-body text-center">
                <i class="bi bi-check-circle text-success fs-1 mb-2"></i>
                <h4 class="mb-0"><?php echo $stats['completed_jobs']; ?></h4>
                <small class="text-muted">Completed</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-info h-100">
            <div class="card-body text-center">
                <i class="bi bi-arrow-repeat text-info fs-1 mb-2"></i>
                <h4 class="mb-0"><?php echo $stats['in_progress']; ?></h4>
                <small class="text-muted">In Progress</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-warning h-100">
            <div class="card-body text-center">
                <i class="bi bi-clock text-warning fs-1 mb-2"></i>
                <h4 class="mb-0"><?php echo $stats['pending_jobs']; ?></h4>
                <small class="text-muted">Pending</small>
            </div>
        </div>
    </div>
</div>

<!-- Current Job Section -->
<?php if ($currentJob): ?>
<div class="row mb-4">
    <div class="col-12">
        <div class="card border-success shadow-sm">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="bi bi-lightning me-2"></i>Current Job In Progress</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-8">
                        <h5><?php echo htmlspecialchars($currentJob['job_title']); ?></h5>
                        <p class="text-muted"><?php echo htmlspecialchars($currentJob['description'] ?? 'No description'); ?></p>
                        <p><strong>Job Code:</strong> <code><?php echo htmlspecialchars($currentJob['job_code']); ?></code></p>
                        <p><strong>Material:</strong> <?php echo htmlspecialchars($currentJob['material_type'] ?? 'N/A'); ?> (<?php echo htmlspecialchars($currentJob['material_thickness'] ?? 'N/A'); ?>)</p>
                        <p><strong>Welding Type:</strong> <?php echo htmlspecialchars($currentJob['welding_type'] ?? 'N/A'); ?></p>
                        <p><strong>Machine:</strong> <?php echo htmlspecialchars($currentJob['machine_name'] ?? 'Not assigned'); ?></p>
                    </div>
                    <div class="col-md-4">
                        <div class="card bg-light">
                            <div class="card-body">
                                <h6>Job Details</h6>
                                <p class="mb-1"><strong>Started:</strong><br><?php echo formatDateTime($currentJob['started_at']); ?></p>
                                <p class="mb-1"><strong>Deadline:</strong><br><?php echo $currentJob['deadline'] ? formatDate($currentJob['deadline']) : 'N/A'; ?></p>
                                <p class="mb-1"><strong>Est. Hours:</strong> <?php echo $currentJob['estimated_hours'] ?? 'N/A'; ?></p>
                                <p class="mb-0"><strong>Priority:</strong> <?php echo getStatusBadge($currentJob['priority']); ?></p>
                            </div>
                        </div>
                        <a href="update_status.php?job_id=<?php echo $currentJob['id']; ?>" class="btn btn-success w-100 mt-3">
                            <i class="bi bi-check-circle me-2"></i>Mark as Complete
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Upcoming Jobs & Performance -->
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-calendar me-2"></i>Upcoming Jobs</h5>
                <a href="my_jobs.php" class="btn btn-sm btn-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <?php if (count($upcomingJobs) > 0): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($upcomingJobs as $job): 
                            $deadlineClass = '';
                            if ($job['deadline']) {
                                $daysUntil = (strtotime($job['deadline']) - time()) / (60 * 60 * 24);
                                if ($daysUntil < 0) {
                                    $deadlineClass = 'text-danger';
                                } elseif ($daysUntil < 3) {
                                    $deadlineClass = 'text-warning';
                                }
                            }
                        ?>
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-1"><?php echo htmlspecialchars(truncateText($job['job_title'], 40)); ?></h6>
                                        <small class="text-muted"><?php echo htmlspecialchars($job['job_code']); ?></small>
                                    </div>
                                    <?php echo getStatusBadge($job['priority']); ?>
                                </div>
                                <div class="mt-2">
                                    <small class="text-muted">Deadline: <span class="<?php echo $deadlineClass; ?>"><?php echo $job['deadline'] ? formatDate($job['deadline']) : 'N/A'; ?></span></small>
                                    <?php if ($job['status'] === 'assigned'): ?>
                                        <a href="update_status.php?job_id=<?php echo $job['id']; ?>&action=start" class="btn btn-sm btn-primary float-end">Start Job</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-calendar-x fs-1"></i>
                        <p class="mt-2">No upcoming jobs assigned</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-graph-up me-2"></i>Performance History</h5>
            </div>
            <div class="card-body">
                <?php if (count($performanceHistory) > 0): ?>
                    <canvas id="performanceChart" height="200"></canvas>
                <?php else: ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-graph-down fs-1"></i>
                        <p class="mt-2">No performance data available yet</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Recent Completed Jobs -->
<div class="row mt-4">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-check-circle me-2"></i>Recently Completed Jobs</h5>
            </div>
            <div class="card-body p-0">
                <?php if (count($completedJobs) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Job Code</th>
                                    <th>Title</th>
                                    <th>Completed Date</th>
                                    <th>Quality Rating</th>
                                    <th>Actual Hours</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($completedJobs as $job): ?>
                                    <tr>
                                        <td><code><?php echo htmlspecialchars($job['job_code']); ?></code></td>
                                        <td><?php echo htmlspecialchars(truncateText($job['job_title'], 40)); ?></td>
                                        <td><?php echo formatDateTime($job['completed_at']); ?></td>
                                        <td>
                                            <?php if ($job['quality_rating']): ?>
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <i class="bi bi-star<?php echo $i <= $job['quality_rating'] ? '-fill' : ''; ?> text-warning"></i>
                                                <?php endfor; ?>
                                            <?php else: ?>
                                                <span class="text-muted">Not rated</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $job['actual_hours'] ?? 'N/A'; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5 text-muted">
                        <p>No completed jobs yet</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if (count($performanceHistory) > 0): ?>
<script>
const ctx = document.getElementById('performanceChart').getContext('2d');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_map(function($p) {
            return date('M d', strtotime($p['calculated_at']));
        }, array_reverse($performanceHistory))); ?>,
        datasets: [{
            label: 'Overall Score',
            data: <?php echo json_encode(array_map(function($p) {
                return $p['overall_score'];
            }, array_reverse($performanceHistory))); ?>,
            borderColor: '#28a745',
            backgroundColor: 'rgba(40, 167, 69, 0.1)',
            tension: 0.4,
            fill: true
        }, {
            label: 'Efficiency',
            data: <?php echo json_encode(array_map(function($p) {
                return $p['efficiency_score'];
            }, array_reverse($performanceHistory))); ?>,
            borderColor: '#007bff',
            backgroundColor: 'rgba(0, 123, 255, 0.1)',
            tension: 0.4,
            fill: true
        }, {
            label: 'Quality',
            data: <?php echo json_encode(array_map(function($p) {
                return $p['quality_score'];
            }, array_reverse($performanceHistory))); ?>,
            borderColor: '#ffc107',
            backgroundColor: 'rgba(255, 193, 7, 0.1)',
            tension: 0.4,
            fill: true
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'top',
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
</script>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
