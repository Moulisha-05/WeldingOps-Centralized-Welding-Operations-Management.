<?php
/**
 * Assign Job
 * Centralized Welding Operations Management System
 */

require_once '../includes/auth_check.php';
requireSupervisor();

$pdo = getDBConnection();
$currentUserId = getCurrentUserId();

$error = '';
$success = '';

// Get available workers and machines
$stmt = $pdo->query("SELECT w.id, u.full_name, w.specialization, w.experience_years, w.hourly_rate 
                     FROM workers w 
                     JOIN users u ON w.user_id = u.id 
                     WHERE w.availability = 'available' AND u.status = 'active'
                     ORDER BY u.full_name");
$workers = $stmt->fetchAll();

$stmt = $pdo->query("SELECT id, machine_code, machine_name, machine_type 
                     FROM machines 
                     WHERE status = 'available'
                     ORDER BY machine_code");
$machines = $stmt->fetchAll();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jobTitle = sanitizeInput($_POST['job_title'] ?? '');
    $description = sanitizeInput($_POST['description'] ?? '');
    $materialType = sanitizeInput($_POST['material_type'] ?? '');
    $materialThickness = sanitizeInput($_POST['material_thickness'] ?? '');
    $weldingType = sanitizeInput($_POST['welding_type'] ?? '');
    $priority = sanitizeInput($_POST['priority'] ?? 'medium');
    $workerId = !empty($_POST['worker_id']) ? (int)$_POST['worker_id'] : null;
    $machineId = !empty($_POST['machine_id']) ? (int)$_POST['machine_id'] : null;
    $estimatedHours = !empty($_POST['estimated_hours']) ? (float)$_POST['estimated_hours'] : null;
    $deadline = $_POST['deadline'] ?? null;
    $notes = sanitizeInput($_POST['notes'] ?? '');
    
    if (empty($jobTitle)) {
        $error = 'Job title is required';
    } else {
        try {
            $pdo->beginTransaction();
            
            // Generate job code
            $jobCode = 'JOB' . date('Y') . strtoupper(substr(uniqid(), -6));
            
            // Insert job
            $stmt = $pdo->prepare("INSERT INTO jobs (job_code, job_title, description, material_type, material_thickness, 
                                  welding_type, priority, status, worker_id, machine_id, assigned_by, 
                                  estimated_hours, deadline, notes) 
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            $status = $workerId ? 'assigned' : 'pending';
            $stmt->execute([$jobCode, $jobTitle, $description, $materialType, $materialThickness, 
                           $weldingType, $priority, $status, $workerId, $machineId, $currentUserId, 
                           $estimatedHours, $deadline, $notes]);
            
            $jobId = $pdo->lastInsertId();
            
            // Update worker availability if assigned
            if ($workerId) {
                $stmt = $pdo->prepare("UPDATE workers SET availability = 'busy' WHERE id = ?");
                $stmt->execute([$workerId]);
                
                // Create notification for worker
                $stmt = $pdo->prepare("SELECT user_id FROM workers WHERE id = ?");
                $stmt->execute([$workerId]);
                $worker = $stmt->fetch();
                
                if ($worker) {
                    createNotification($worker['user_id'], 'New Job Assigned', 
                        "You have been assigned to job $jobCode: $jobTitle", 
                        $priority === 'urgent' ? 'warning' : 'info', 'job', $jobId);
                }
            }
            
            // Update machine status if assigned
            if ($machineId) {
                $stmt = $pdo->prepare("UPDATE machines SET status = 'in_use' WHERE id = ?");
                $stmt->execute([$machineId]);
            }
            
            // Log job status history
            $stmt = $pdo->prepare("INSERT INTO job_status_history (job_id, old_status, new_status, changed_by, notes) 
                                  VALUES (?, NULL, ?, ?, ?)");
            $stmt->execute([$jobId, $status, $currentUserId, 'Job created and ' . ($workerId ? 'assigned' : 'set as pending')]);
            
            $pdo->commit();
            
            $success = "Job '$jobCode' created successfully!";
            logActivity('Job Created', "Job Code: $jobCode");
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Failed to create job: ' . $e->getMessage();
        }
    }
}

// Pre-select worker or machine if provided in URL
$preselectedWorker = isset($_GET['worker_id']) ? (int)$_GET['worker_id'] : '';
$preselectedMachine = isset($_GET['machine_id']) ? (int)$_GET['machine_id'] : '';

$pageTitle = 'Assign New Job';
require_once '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0"><i class="bi bi-plus-circle me-2"></i>Assign New Job</h4>
            </div>
            <div class="card-body">
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="bi bi-check-circle me-2"></i><?php echo htmlspecialchars($success); ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" class="needs-validation" novalidate>
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label class="form-label">Job Title *</label>
                            <input type="text" class="form-control" name="job_title" required 
                                   placeholder="e.g., Steel Frame Assembly">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Priority</label>
                            <select class="form-select" name="priority">
                                <option value="low">Low</option>
                                <option value="medium" selected>Medium</option>
                                <option value="high">High</option>
                                <option value="urgent">Urgent</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="3" 
                                  placeholder="Describe the job requirements..."></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Material Type</label>
                            <input type="text" class="form-control" name="material_type" 
                                   placeholder="e.g., Carbon Steel">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Material Thickness</label>
                            <input type="text" class="form-control" name="material_thickness" 
                                   placeholder="e.g., 10mm">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Welding Type</label>
                            <select class="form-select" name="welding_type">
                                <option value="">Select Type</option>
                                <option value="MIG Welding">MIG Welding</option>
                                <option value="TIG Welding">TIG Welding</option>
                                <option value="Stick Welding">Stick Welding</option>
                                <option value="Flux Core">Flux Core</option>
                                <option value="Submerged Arc">Submerged Arc</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                    </div>
                    
                    <hr class="my-4">
                    
                    <h5>Assignment</h5>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Assign Worker</label>
                            <select class="form-select" name="worker_id">
                                <option value="">-- Select Worker --</option>
                                <?php foreach ($workers as $worker): ?>
                                    <option value="<?php echo $worker['id']; ?>" 
                                            <?php echo $preselectedWorker == $worker['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($worker['full_name']); ?> 
                                        (<?php echo htmlspecialchars($worker['specialization'] ?? 'General'); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text">Leave empty to create as pending job</div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Assign Machine</label>
                            <select class="form-select" name="machine_id">
                                <option value="">-- Select Machine --</option>
                                <?php foreach ($machines as $machine): ?>
                                    <option value="<?php echo $machine['id']; ?>"
                                            <?php echo $preselectedMachine == $machine['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($machine['machine_name']); ?> 
                                        (<?php echo htmlspecialchars($machine['machine_type']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Estimated Hours</label>
                            <input type="number" class="form-control" name="estimated_hours" 
                                   step="0.5" min="0" placeholder="e.g., 8.0">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Deadline</label>
                            <input type="date" class="form-control" name="deadline" 
                                   min="<?php echo date('Y-m-d'); ?>">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Notes</label>
                        <textarea class="form-control" name="notes" rows="2" 
                                  placeholder="Additional notes or instructions..."></textarea>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-plus-circle me-2"></i>Create Job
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
