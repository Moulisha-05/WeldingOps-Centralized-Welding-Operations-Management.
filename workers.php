<?php
/**
 * Supervisor Workers View
 * Centralized Welding Operations Management System
 */

require_once '../includes/auth_check.php';
requireSupervisor();

$pdo = getDBConnection();

// Get all active workers with their current job info
$stmt = $pdo->query("SELECT w.*, u.full_name, u.email, u.phone,
                     (SELECT COUNT(*) FROM jobs WHERE worker_id = w.id AND status IN ('assigned', 'in_progress')) as active_jobs,
                     (SELECT job_title FROM jobs WHERE worker_id = w.id AND status = 'in_progress' ORDER BY started_at DESC LIMIT 1) as current_job
                     FROM workers w 
                     JOIN users u ON w.user_id = u.id 
                     WHERE u.status = 'active'
                     ORDER BY w.availability, w.performance_score DESC");
$workers = $stmt->fetchAll();

$pageTitle = 'Workers';
require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-people me-2"></i>Workers</h2>
    <span class="text-muted"><?php echo count($workers); ?> active workers</span>
</div>

<div class="row g-4">
    <?php foreach ($workers as $worker): 
        $availabilityClass = $worker['availability'] === 'available' ? 'success' : 
                            ($worker['availability'] === 'busy' ? 'warning' : 'secondary');
    ?>
        <div class="col-md-6 col-lg-4">
            <div class="card h-100 shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="badge bg-<?php echo $availabilityClass; ?>">
                        <?php echo ucfirst(str_replace('_', ' ', $worker['availability'])); ?>
                    </span>
                    <span class="text-muted small"><?php echo htmlspecialchars($worker['employee_id']); ?></span>
                </div>
                <div class="card-body">
                    <h5 class="card-title"><?php echo htmlspecialchars($worker['full_name']); ?></h5>
                    <p class="text-muted mb-2"><?php echo htmlspecialchars($worker['specialization'] ?? 'General Welder'); ?></p>
                    
                    <div class="mb-3">
                        <small class="text-muted">Performance Score</small>
                        <div class="d-flex align-items-center">
                            <div class="progress flex-grow-1 me-2" style="height: 8px;">
                                <div class="progress-bar bg-<?php echo $worker['performance_score'] >= 80 ? 'success' : ($worker['performance_score'] >= 60 ? 'warning' : 'danger'); ?>" 
                                     style="width: <?php echo $worker['performance_score']; ?>%"></div>
                            </div>
                            <span class="small fw-bold"><?php echo number_format($worker['performance_score'], 1); ?></span>
                        </div>
                    </div>
                    
                    <div class="row text-center">
                        <div class="col-4">
                            <h6 class="mb-0"><?php echo $worker['experience_years']; ?></h6>
                            <small class="text-muted">Years</small>
                        </div>
                        <div class="col-4">
                            <h6 class="mb-0"><?php echo $worker['total_jobs_completed']; ?></h6>
                            <small class="text-muted">Jobs</small>
                        </div>
                        <div class="col-4">
                            <h6 class="mb-0"><?php echo $worker['active_jobs']; ?></h6>
                            <small class="text-muted">Active</small>
                        </div>
                    </div>
                    
                    <?php if ($worker['current_job']): ?>
                        <hr>
                        <small class="text-muted">Current Job:</small>
                        <p class="mb-0 small"><?php echo htmlspecialchars(truncateText($worker['current_job'], 40)); ?></p>
                    <?php endif; ?>
                    
                    <?php if ($worker['skills']): ?>
                        <hr>
                        <small class="text-muted">Skills:</small>
                        <p class="mb-0 small"><?php echo htmlspecialchars(truncateText($worker['skills'], 50)); ?></p>
                    <?php endif; ?>
                </div>
                <div class="card-footer bg-transparent">
                    <a href="assign_job.php?worker_id=<?php echo $worker['id']; ?>" 
                       class="btn btn-sm btn-primary <?php echo $worker['availability'] !== 'available' ? 'disabled' : ''; ?>">
                        <i class="bi bi-plus-circle me-1"></i>Assign Job
                    </a>
                    <button class="btn btn-sm btn-info" onclick='viewWorker(<?php echo json_encode($worker); ?>)'>
                        <i class="bi bi-eye"></i> View
                    </button>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- View Worker Modal -->
<div class="modal fade" id="viewWorkerModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Worker Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="viewWorkerContent">
                <!-- Content loaded dynamically -->
            </div>
        </div>
    </div>
</div>

<script>
function viewWorker(worker) {
    let content = `
        <table class="table table-borderless">
            <tr><td><strong>Name:</strong></td><td>${worker.full_name}</td></tr>
            <tr><td><strong>Employee ID:</strong></td><td>${worker.employee_id}</td></tr>
            <tr><td><strong>Email:</strong></td><td>${worker.email}</td></tr>
            <tr><td><strong>Phone:</strong></td><td>${worker.phone || 'N/A'}</td></tr>
            <tr><td><strong>Specialization:</strong></td><td>${worker.specialization || 'N/A'}</td></tr>
            <tr><td><strong>Experience:</strong></td><td>${worker.experience_years} years</td></tr>
            <tr><td><strong>Skills:</strong></td><td>${worker.skills || 'N/A'}</td></tr>
            <tr><td><strong>Certification:</strong></td><td>${worker.certification || 'N/A'}</td></tr>
            <tr><td><strong>Hourly Rate:</strong></td><td>$${worker.hourly_rate}</td></tr>
            <tr><td><strong>Performance Score:</strong></td><td>${worker.performance_score}</td></tr>
            <tr><td><strong>Jobs Completed:</strong></td><td>${worker.total_jobs_completed}</td></tr>
            <tr><td><strong>Active Jobs:</strong></td><td>${worker.active_jobs}</td></tr>
            <tr><td><strong>Availability:</strong></td><td>${worker.availability}</td></tr>
            <tr><td><strong>Join Date:</strong></td><td>${worker.join_date}</td></tr>
        </table>
    `;
    document.getElementById('viewWorkerContent').innerHTML = content;
    new bootstrap.Modal(document.getElementById('viewWorkerModal')).show();
}
</script>

<?php require_once '../includes/footer.php'; ?>
