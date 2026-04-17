<?php
/**
 * Supervisor Jobs Management
 * Centralized Welding Operations Management System
 */

require_once '../includes/auth_check.php';
requireSupervisor();

$pdo = getDBConnection();
$currentUserId = getCurrentUserId();

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $jobId = (int)$_POST['job_id'];
    $newStatus = sanitizeInput($_POST['new_status'] ?? '');
    $notes = sanitizeInput($_POST['status_notes'] ?? '');
    $qualityRating = !empty($_POST['quality_rating']) ? (int)$_POST['quality_rating'] : null;
    $actualHours = !empty($_POST['actual_hours']) ? (float)$_POST['actual_hours'] : null;
    
    try {
        $pdo->beginTransaction();
        
        // Get current job info
        $stmt = $pdo->prepare("SELECT status, worker_id, machine_id FROM jobs WHERE id = ?");
        $stmt->execute([$jobId]);
        $job = $stmt->fetch();
        
        if ($job) {
            // Update job status
            $updateFields = ["status = ?"];
            $params = [$newStatus];
            
            if ($newStatus === 'in_progress' && $job['status'] !== 'in_progress') {
                $updateFields[] = "started_at = NOW()";
            }
            
            if ($newStatus === 'completed') {
                $updateFields[] = "completed_at = NOW()";
                if ($qualityRating) {
                    $updateFields[] = "quality_rating = ?";
                    $params[] = $qualityRating;
                }
                if ($actualHours) {
                    $updateFields[] = "actual_hours = ?";
                    $params[] = $actualHours;
                }
                
                // Free up worker and machine
                if ($job['worker_id']) {
                    $stmt = $pdo->prepare("UPDATE workers SET availability = 'available' WHERE id = ?");
                    $stmt->execute([$job['worker_id']]);
                }
                if ($job['machine_id']) {
                    $stmt = $pdo->prepare("UPDATE machines SET status = 'available' WHERE id = ?");
                    $stmt->execute([$job['machine_id']]);
                }
            }
            
            $params[] = $jobId;
            $stmt = $pdo->prepare("UPDATE jobs SET " . implode(', ', $updateFields) . " WHERE id = ?");
            $stmt->execute($params);
            
            // Log status change
            $stmt = $pdo->prepare("INSERT INTO job_status_history (job_id, old_status, new_status, changed_by, notes) 
                                  VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$jobId, $job['status'], $newStatus, $currentUserId, $notes]);
            
            $pdo->commit();
            setFlashMessage('Job status updated successfully', 'success');
            logActivity('Job Status Updated', "Job ID: $jobId, New Status: $newStatus");
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        setFlashMessage('Failed to update job status: ' . $e->getMessage(), 'error');
    }
    
    redirect($_SERVER['PHP_SELF']);
}

// Get filter parameters
$statusFilter = $_GET['status'] ?? '';
$priorityFilter = $_GET['priority'] ?? '';

// Build query
$query = "SELECT j.*, wu.full_name as worker_name, m.machine_name, m.machine_code
          FROM jobs j 
          LEFT JOIN workers w ON j.worker_id = w.id 
          LEFT JOIN users wu ON w.user_id = wu.id 
          LEFT JOIN machines m ON j.machine_id = m.id 
          WHERE 1=1";
$params = [];

if ($statusFilter) {
    $query .= " AND j.status = ?";
    $params[] = $statusFilter;
}

if ($priorityFilter) {
    $query .= " AND j.priority = ?";
    $params[] = $priorityFilter;
}

$query .= " ORDER BY j.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$jobs = $stmt->fetchAll();

$pageTitle = 'Jobs Management';
require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-briefcase me-2"></i>Jobs Management</h2>
    <a href="assign_job.php" class="btn btn-primary">
        <i class="bi bi-plus-circle me-2"></i>Assign New Job
    </a>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-4">
                <select class="form-select" name="status">
                    <option value="">All Status</option>
                    <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="assigned" <?php echo $statusFilter === 'assigned' ? 'selected' : ''; ?>>Assigned</option>
                    <option value="in_progress" <?php echo $statusFilter === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                    <option value="completed" <?php echo $statusFilter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                </select>
            </div>
            <div class="col-md-4">
                <select class="form-select" name="priority">
                    <option value="">All Priorities</option>
                    <option value="low" <?php echo $priorityFilter === 'low' ? 'selected' : ''; ?>>Low</option>
                    <option value="medium" <?php echo $priorityFilter === 'medium' ? 'selected' : ''; ?>>Medium</option>
                    <option value="high" <?php echo $priorityFilter === 'high' ? 'selected' : ''; ?>>High</option>
                    <option value="urgent" <?php echo $priorityFilter === 'urgent' ? 'selected' : ''; ?>>Urgent</option>
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="jobs.php" class="btn btn-secondary">Clear</a>
            </div>
        </form>
    </div>
</div>

<!-- Jobs Table -->
<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Job Code</th>
                        <th>Title</th>
                        <th>Worker</th>
                        <th>Machine</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Deadline</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($jobs as $job): 
                        $deadlineClass = '';
                        if ($job['deadline'] && $job['status'] !== 'completed') {
                            $daysUntil = (strtotime($job['deadline']) - time()) / (60 * 60 * 24);
                            if ($daysUntil < 0) {
                                $deadlineClass = 'table-danger';
                            } elseif ($daysUntil < 3) {
                                $deadlineClass = 'table-warning';
                            }
                        }
                    ?>
                        <tr class="<?php echo $deadlineClass; ?>">
                            <td><code><?php echo htmlspecialchars($job['job_code']); ?></code></td>
                            <td><?php echo htmlspecialchars(truncateText($job['job_title'], 30)); ?></td>
                            <td><?php echo htmlspecialchars($job['worker_name'] ?? 'Unassigned'); ?></td>
                            <td><?php echo htmlspecialchars($job['machine_name'] ?? 'N/A'); ?></td>
                            <td><?php echo getStatusBadge($job['priority']); ?></td>
                            <td><?php echo getStatusBadge($job['status']); ?></td>
                            <td><?php echo $job['deadline'] ? formatDate($job['deadline']) : 'N/A'; ?></td>
                            <td>
                                <button class="btn btn-sm btn-primary" onclick='updateStatus(<?php echo json_encode($job); ?>)'>
                                    <i class="bi bi-arrow-repeat"></i> Update
                                </button>
                                <button class="btn btn-sm btn-info" onclick='viewDetails(<?php echo json_encode($job); ?>)'>
                                    <i class="bi bi-eye"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Update Status Modal -->
<div class="modal fade" id="updateStatusModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Update Job Status</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="job_id" id="update_job_id">
                    
                    <div class="mb-3">
                        <label class="form-label">Current Status</label>
                        <input type="text" class="form-control" id="current_status" readonly>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">New Status *</label>
                        <select class="form-select" name="new_status" id="new_status" required>
                            <option value="pending">Pending</option>
                            <option value="assigned">Assigned</option>
                            <option value="in_progress">In Progress</option>
                            <option value="completed">Completed</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                    
                    <div id="completionFields" style="display: none;">
                        <div class="mb-3">
                            <label class="form-label">Quality Rating</label>
                            <select class="form-select" name="quality_rating">
                                <option value="">Select Rating</option>
                                <option value="5">5 - Excellent</option>
                                <option value="4">4 - Good</option>
                                <option value="3">3 - Average</option>
                                <option value="2">2 - Below Average</option>
                                <option value="1">1 - Poor</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Actual Hours</label>
                            <input type="number" class="form-control" name="actual_hours" step="0.5" min="0">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Notes</label>
                        <textarea class="form-control" name="status_notes" rows="2" placeholder="Reason for status change..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Status</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Details Modal -->
<div class="modal fade" id="viewDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Job Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="viewDetailsContent">
                <!-- Content loaded dynamically -->
            </div>
        </div>
    </div>
</div>

<script>
function updateStatus(job) {
    document.getElementById('update_job_id').value = job.id;
    document.getElementById('current_status').value = job.status;
    document.getElementById('new_status').value = job.status;
    
    // Show/hide completion fields
    document.getElementById('new_status').addEventListener('change', function() {
        document.getElementById('completionFields').style.display = this.value === 'completed' ? 'block' : 'none';
    });
    
    new bootstrap.Modal(document.getElementById('updateStatusModal')).show();
}

function viewDetails(job) {
    let content = `
        <table class="table table-borderless">
            <tr><td><strong>Job Code:</strong></td><td><code>${job.job_code}</code></td></tr>
            <tr><td><strong>Title:</strong></td><td>${job.job_title}</td></tr>
            <tr><td><strong>Description:</strong></td><td>${job.description || 'N/A'}</td></tr>
            <tr><td><strong>Material:</strong></td><td>${job.material_type || 'N/A'} (${job.material_thickness || 'N/A'})</td></tr>
            <tr><td><strong>Welding Type:</strong></td><td>${job.welding_type || 'N/A'}</td></tr>
            <tr><td><strong>Priority:</strong></td><td><span class="badge bg-${job.priority === 'urgent' ? 'danger' : (job.priority === 'high' ? 'warning' : 'info')}">${job.priority}</span></td></tr>
            <tr><td><strong>Status:</strong></td><td>${job.status}</td></tr>
            <tr><td><strong>Worker:</strong></td><td>${job.worker_name || 'Unassigned'}</td></tr>
            <tr><td><strong>Machine:</strong></td><td>${job.machine_name || 'N/A'}</td></tr>
            <tr><td><strong>Estimated Hours:</strong></td><td>${job.estimated_hours || 'N/A'}</td></tr>
            <tr><td><strong>Actual Hours:</strong></td><td>${job.actual_hours || 'N/A'}</td></tr>
            <tr><td><strong>Deadline:</strong></td><td>${job.deadline || 'N/A'}</td></tr>
            <tr><td><strong>Notes:</strong></td><td>${job.notes || 'N/A'}</td></tr>
        </table>
    `;
    document.getElementById('viewDetailsContent').innerHTML = content;
    new bootstrap.Modal(document.getElementById('viewDetailsModal')).show();
}
</script>

<?php require_once '../includes/footer.php'; ?>
