<?php
/**
 * My Jobs - Worker View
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

// Get filter
$statusFilter = $_GET['status'] ?? '';

// Build query
$query = "SELECT j.*, m.machine_name, m.machine_code 
          FROM jobs j 
          LEFT JOIN machines m ON j.machine_id = m.id 
          WHERE j.worker_id = ?";
$params = [$workerId];

if ($statusFilter) {
    $query .= " AND j.status = ?";
    $params[] = $statusFilter;
}

$query .= " ORDER BY 
    CASE j.status 
        WHEN 'in_progress' THEN 1 
        WHEN 'assigned' THEN 2 
        WHEN 'pending' THEN 3 
        WHEN 'completed' THEN 4 
        ELSE 5 
    END, 
    j.deadline ASC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$jobs = $stmt->fetchAll();

// Get job counts by status
$counts = [
    'all' => $pdo->query("SELECT COUNT(*) FROM jobs WHERE worker_id = $workerId")->fetchColumn(),
    'assigned' => $pdo->query("SELECT COUNT(*) FROM jobs WHERE worker_id = $workerId AND status = 'assigned'")->fetchColumn(),
    'in_progress' => $pdo->query("SELECT COUNT(*) FROM jobs WHERE worker_id = $workerId AND status = 'in_progress'")->fetchColumn(),
    'completed' => $pdo->query("SELECT COUNT(*) FROM jobs WHERE worker_id = $workerId AND status = 'completed'")->fetchColumn()
];

$pageTitle = 'My Jobs';
require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-briefcase me-2"></i>My Jobs</h2>
    <span class="badge bg-primary fs-6"><?php echo $counts['all']; ?> Total Jobs</span>
</div>

<!-- Status Filter Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <a href="?status=" class="card text-decoration-none <?php echo $statusFilter === '' ? 'bg-primary text-white' : 'border-primary'; ?>">
            <div class="card-body text-center py-3">
                <h4 class="mb-0"><?php echo $counts['all']; ?></h4>
                <small>All Jobs</small>
            </div>
        </a>
    </div>
    <div class="col-md-3">
        <a href="?status=assigned" class="card text-decoration-none <?php echo $statusFilter === 'assigned' ? 'bg-warning text-white' : 'border-warning'; ?>">
            <div class="card-body text-center py-3">
                <h4 class="mb-0"><?php echo $counts['assigned']; ?></h4>
                <small>Assigned</small>
            </div>
        </a>
    </div>
    <div class="col-md-3">
        <a href="?status=in_progress" class="card text-decoration-none <?php echo $statusFilter === 'in_progress' ? 'bg-info text-white' : 'border-info'; ?>">
            <div class="card-body text-center py-3">
                <h4 class="mb-0"><?php echo $counts['in_progress']; ?></h4>
                <small>In Progress</small>
            </div>
        </a>
    </div>
    <div class="col-md-3">
        <a href="?status=completed" class="card text-decoration-none <?php echo $statusFilter === 'completed' ? 'bg-success text-white' : 'border-success'; ?>">
            <div class="card-body text-center py-3">
                <h4 class="mb-0"><?php echo $counts['completed']; ?></h4>
                <small>Completed</small>
            </div>
        </a>
    </div>
</div>

<!-- Jobs List -->
<div class="row g-4">
    <?php foreach ($jobs as $job): 
        $cardBorderClass = '';
        $headerClass = '';
        
        switch ($job['status']) {
            case 'in_progress':
                $cardBorderClass = 'border-info';
                $headerClass = 'bg-info text-white';
                break;
            case 'assigned':
                $cardBorderClass = 'border-warning';
                $headerClass = 'bg-warning text-white';
                break;
            case 'completed':
                $cardBorderClass = 'border-success';
                $headerClass = 'bg-success text-white';
                break;
            default:
                $cardBorderClass = 'border-secondary';
                $headerClass = 'bg-secondary text-white';
        }
        
        $deadlineClass = '';
        if ($job['deadline'] && $job['status'] !== 'completed') {
            $daysUntil = (strtotime($job['deadline']) - time()) / (60 * 60 * 24);
            if ($daysUntil < 0) {
                $deadlineClass = 'text-danger fw-bold';
            } elseif ($daysUntil < 3) {
                $deadlineClass = 'text-warning fw-bold';
            }
        }
    ?>
        <div class="col-md-6 col-lg-4">
            <div class="card h-100 shadow-sm <?php echo $cardBorderClass; ?>">
                <div class="card-header <?php echo $headerClass; ?> d-flex justify-content-between align-items-center">
                    <span class="text-truncate"><?php echo htmlspecialchars($job['job_code']); ?></span>
                    <?php echo getStatusBadge($job['priority']); ?>
                </div>
                <div class="card-body">
                    <h5 class="card-title"><?php echo htmlspecialchars(truncateText($job['job_title'], 50)); ?></h5>
                    <p class="card-text text-muted small"><?php echo htmlspecialchars(truncateText($job['description'] ?? 'No description', 100)); ?></p>
                    
                    <hr>
                    
                    <div class="mb-2">
                        <small class="text-muted">Material:</small>
                        <span><?php echo htmlspecialchars($job['material_type'] ?? 'N/A'); ?> (<?php echo htmlspecialchars($job['material_thickness'] ?? 'N/A'); ?>)</span>
                    </div>
                    
                    <div class="mb-2">
                        <small class="text-muted">Welding Type:</small>
                        <span><?php echo htmlspecialchars($job['welding_type'] ?? 'N/A'); ?></span>
                    </div>
                    
                    <div class="mb-2">
                        <small class="text-muted">Machine:</small>
                        <span><?php echo htmlspecialchars($job['machine_name'] ?? 'Not assigned'); ?></span>
                    </div>
                    
                    <div class="mb-2">
                        <small class="text-muted">Deadline:</small>
                        <span class="<?php echo $deadlineClass; ?>"><?php echo $job['deadline'] ? formatDate($job['deadline']) : 'N/A'; ?></span>
                    </div>
                    
                    <?php if ($job['estimated_hours']): ?>
                        <div class="mb-2">
                            <small class="text-muted">Est. Hours:</small>
                            <span><?php echo $job['estimated_hours']; ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($job['status'] === 'completed'): ?>
                        <hr>
                        <div class="mb-2">
                            <small class="text-muted">Completed:</small>
                            <span><?php echo formatDateTime($job['completed_at']); ?></span>
                        </div>
                        <?php if ($job['quality_rating']): ?>
                            <div class="mb-0">
                                <small class="text-muted">Quality Rating:</small>
                                <span>
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="bi bi-star<?php echo $i <= $job['quality_rating'] ? '-fill' : ''; ?> text-warning"></i>
                                    <?php endfor; ?>
                                </span>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                <div class="card-footer bg-transparent">
                    <?php if ($job['status'] === 'assigned'): ?>
                        <a href="update_status.php?job_id=<?php echo $job['id']; ?>&action=start" class="btn btn-primary w-100">
                            <i class="bi bi-play-circle me-2"></i>Start Job
                        </a>
                    <?php elseif ($job['status'] === 'in_progress'): ?>
                        <a href="update_status.php?job_id=<?php echo $job['id']; ?>" class="btn btn-success w-100">
                            <i class="bi bi-check-circle me-2"></i>Mark Complete
                        </a>
                    <?php else: ?>
                        <button class="btn btn-secondary w-100" disabled>
                            <i class="bi bi-check-circle-fill me-2"></i>Completed
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    
    <?php if (count($jobs) === 0): ?>
        <div class="col-12">
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="bi bi-inbox fs-1 text-muted"></i>
                    <h5 class="mt-3 text-muted">No jobs found</h5>
                    <p class="text-muted">You don't have any <?php echo $statusFilter ? $statusFilter : ''; ?> jobs assigned to you.</p>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
