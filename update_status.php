<?php
/**
 * Update Job Status - Worker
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

// Get job ID
$jobId = isset($_GET['job_id']) ? (int)$_GET['job_id'] : 0;
$action = $_GET['action'] ?? '';

if (!$jobId) {
    setFlashMessage('Invalid job', 'error');
    redirect(BASE_URL . 'worker/my_jobs.php');
}

// Verify job belongs to this worker
$stmt = $pdo->prepare("SELECT j.*, m.machine_name FROM jobs j LEFT JOIN machines m ON j.machine_id = m.id WHERE j.id = ? AND j.worker_id = ?");
$stmt->execute([$jobId, $workerId]);
$job = $stmt->fetch();

if (!$job) {
    setFlashMessage('Job not found or not assigned to you', 'error');
    redirect(BASE_URL . 'worker/my_jobs.php');
}

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newStatus = sanitizeInput($_POST['new_status'] ?? '');
    $notes = sanitizeInput($_POST['notes'] ?? '');
    $actualHours = !empty($_POST['actual_hours']) ? (float)$_POST['actual_hours'] : null;
    $qualityIssues = isset($_POST['quality_issues']) ? 1 : 0;
    $qualityNotes = sanitizeInput($_POST['quality_notes'] ?? '');
    
    try {
        $pdo->beginTransaction();
        
        $oldStatus = $job['status'];
        $updateFields = ["status = ?"];
        $params = [$newStatus];
        
        if ($newStatus === 'in_progress' && $oldStatus !== 'in_progress') {
            $updateFields[] = "started_at = NOW()";
        }
        
        if ($newStatus === 'completed') {
            $updateFields[] = "completed_at = NOW()";
            
            if ($actualHours) {
                $updateFields[] = "actual_hours = ?";
                $params[] = $actualHours;
            }
            
            // Free up worker and machine
            $stmt = $pdo->prepare("UPDATE workers SET availability = 'available' WHERE id = ?");
            $stmt->execute([$workerId]);
            
            if ($job['machine_id']) {
                $stmt = $pdo->prepare("UPDATE machines SET status = 'available' WHERE id = ?");
                $stmt->execute([$job['machine_id']]);
            }
            
            // Calculate performance metrics
            $efficiencyScore = null;
            if ($job['estimated_hours'] && $actualHours) {
                $efficiencyScore = min(100, round(($job['estimated_hours'] / $actualHours) * 100, 2));
            }
            
            // Insert performance score
            $stmt = $pdo->prepare("INSERT INTO performance_scores 
                (worker_id, job_id, efficiency_score, timeliness_score, overall_score, notes) 
                VALUES (?, ?, ?, ?, ?, ?)");
            
            $timelinessScore = 100; // Can be enhanced based on deadline
            $overallScore = $efficiencyScore ? min(100, $efficiencyScore) : 80;
            
            $stmt->execute([$workerId, $jobId, $efficiencyScore, $timelinessScore, $overallScore, $qualityNotes]);
            
            // Update worker's total jobs and performance
            $stmt = $pdo->prepare("UPDATE workers SET 
                total_jobs_completed = total_jobs_completed + 1,
                performance_score = (SELECT AVG(overall_score) FROM performance_scores WHERE worker_id = ?)
                WHERE id = ?");
            $stmt->execute([$workerId, $workerId]);
        }
        
        $params[] = $jobId;
        $stmt = $pdo->prepare("UPDATE jobs SET " . implode(', ', $updateFields) . " WHERE id = ?");
        $stmt->execute($params);
        
        // Log status change
        $stmt = $pdo->prepare("INSERT INTO job_status_history (job_id, old_status, new_status, changed_by, notes) 
                              VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$jobId, $oldStatus, $newStatus, $currentUserId, $notes]);
        
        $pdo->commit();
        
        $success = 'Job status updated successfully!';
        logActivity('Job Status Updated by Worker', "Job ID: $jobId, New Status: $newStatus");
        
        // Redirect after success
        setFlashMessage($success, 'success');
        redirect(BASE_URL . 'worker/my_jobs.php');
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = 'Failed to update job status: ' . $e->getMessage();
    }
}

// Determine default action based on current status
if ($action === 'start' && $job['status'] === 'assigned') {
    $defaultStatus = 'in_progress';
    $pageTitle = 'Start Job';
} elseif ($job['status'] === 'in_progress') {
    $defaultStatus = 'completed';
    $pageTitle = 'Complete Job';
} else {
    $defaultStatus = $job['status'];
    $pageTitle = 'Update Job Status';
}

require_once '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow">
            <div class="card-header bg-<?php echo $defaultStatus === 'completed' ? 'success' : 'info'; ?> text-white">
                <h4 class="mb-0">
                    <i class="bi bi-<?php echo $defaultStatus === 'completed' ? 'check-circle' : 'play-circle'; ?> me-2"></i>
                    <?php echo $pageTitle; ?>
                </h4>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                
                <!-- Job Details -->
                <div class="card bg-light mb-4">
                    <div class="card-body">
                        <h5><?php echo htmlspecialchars($job['job_title']); ?></h5>
                        <p class="text-muted mb-2"><?php echo htmlspecialchars($job['description'] ?? 'No description'); ?></p>
                        <div class="row">
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Job Code:</strong> <code><?php echo htmlspecialchars($job['job_code']); ?></code></p>
                                <p class="mb-1"><strong>Material:</strong> <?php echo htmlspecialchars($job['material_type'] ?? 'N/A'); ?></p>
                                <p class="mb-1"><strong>Welding Type:</strong> <?php echo htmlspecialchars($job['welding_type'] ?? 'N/A'); ?></p>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Machine:</strong> <?php echo htmlspecialchars($job['machine_name'] ?? 'Not assigned'); ?></p>
                                <p class="mb-1"><strong>Deadline:</strong> <?php echo $job['deadline'] ? formatDate($job['deadline']) : 'N/A'; ?></p>
                                <p class="mb-0"><strong>Est. Hours:</strong> <?php echo $job['estimated_hours'] ?? 'N/A'; ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <form method="POST" action="" class="needs-validation" novalidate>
                    <input type="hidden" name="new_status" value="<?php echo $defaultStatus; ?>">
                    
                    <?php if ($defaultStatus === 'completed'): ?>
                        <h5 class="mb-3">Completion Details</h5>
                        
                        <div class="mb-3">
                            <label class="form-label">Actual Hours Spent *</label>
                            <input type="number" class="form-control" name="actual_hours" step="0.5" min="0" required 
                                   placeholder="Enter actual hours worked">
                            <div class="form-text">This helps calculate your efficiency score</div>
                        </div>
                        
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="quality_issues" id="quality_issues" value="1">
                                <label class="form-check-label" for="quality_issues">
                                    Any quality issues or rework required?
                                </label>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Quality Notes</label>
                            <textarea class="form-control" name="quality_notes" rows="2" 
                                      placeholder="Describe any quality observations or issues..."></textarea>
                        </div>
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label class="form-label">Status Update Notes</label>
                        <textarea class="form-control" name="notes" rows="3" 
                                  placeholder="Add any notes about this status change..."></textarea>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="my_jobs.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-<?php echo $defaultStatus === 'completed' ? 'success' : 'primary'; ?>">
                            <i class="bi bi-<?php echo $defaultStatus === 'completed' ? 'check-circle' : 'play-circle'; ?> me-2"></i>
                            <?php echo $defaultStatus === 'completed' ? 'Mark as Complete' : 'Start Job'; ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Form validation
(function() {
    'use strict';
    var forms = document.querySelectorAll('.needs-validation');
    Array.prototype.slice.call(forms).forEach(function(form) {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });
})();
</script>

<?php require_once '../includes/footer.php'; ?>
