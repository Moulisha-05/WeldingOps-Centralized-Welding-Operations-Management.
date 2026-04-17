<?php
/**
 * Machines Management
 * Centralized Welding Operations Management System
 */

require_once '../includes/auth_check.php';
requireAdmin();

$pdo = getDBConnection();
$error = '';
$success = '';

// Handle add/edit machine
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $machineId = isset($_POST['machine_id']) ? (int)$_POST['machine_id'] : 0;
    $machineCode = sanitizeInput($_POST['machine_code'] ?? '');
    $machineName = sanitizeInput($_POST['machine_name'] ?? '');
    $machineType = sanitizeInput($_POST['machine_type'] ?? '');
    $manufacturer = sanitizeInput($_POST['manufacturer'] ?? '');
    $modelNumber = sanitizeInput($_POST['model_number'] ?? '');
    $serialNumber = sanitizeInput($_POST['serial_number'] ?? '');
    $status = sanitizeInput($_POST['status'] ?? 'available');
    $location = sanitizeInput($_POST['location'] ?? '');
    $specifications = sanitizeInput($_POST['specifications'] ?? '');
    $purchaseDate = $_POST['purchase_date'] ?? null;
    $lastMaintenance = $_POST['last_maintenance_date'] ?? null;
    $nextMaintenance = $_POST['next_maintenance_date'] ?? null;
    
    try {
        if ($machineId > 0) {
            // Update existing machine
            $stmt = $pdo->prepare("UPDATE machines SET machine_code = ?, machine_name = ?, machine_type = ?, 
                                  manufacturer = ?, model_number = ?, serial_number = ?, status = ?, 
                                  location = ?, specifications = ?, purchase_date = ?, 
                                  last_maintenance_date = ?, next_maintenance_date = ? WHERE id = ?");
            $stmt->execute([$machineCode, $machineName, $machineType, $manufacturer, $modelNumber, 
                           $serialNumber, $status, $location, $specifications, $purchaseDate, 
                           $lastMaintenance, $nextMaintenance, $machineId]);
            $success = 'Machine updated successfully';
            logActivity('Machine Updated', "Machine ID: $machineId");
        } else {
            // Add new machine
            $stmt = $pdo->prepare("INSERT INTO machines (machine_code, machine_name, machine_type, manufacturer, 
                                  model_number, serial_number, status, location, specifications, purchase_date, 
                                  last_maintenance_date, next_maintenance_date) 
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$machineCode, $machineName, $machineType, $manufacturer, $modelNumber, 
                           $serialNumber, $status, $location, $specifications, $purchaseDate, 
                           $lastMaintenance, $nextMaintenance]);
            $success = 'Machine added successfully';
            logActivity('Machine Added', "Machine Code: $machineCode");
        }
    } catch (Exception $e) {
        $error = 'Failed to save machine: ' . $e->getMessage();
    }
}

// Handle delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $machineId = (int)$_GET['delete'];
    try {
        // Check if machine has active jobs
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM jobs WHERE machine_id = ? AND status IN ('assigned', 'in_progress')");
        $stmt->execute([$machineId]);
        $activeJobs = $stmt->fetchColumn();
        
        if ($activeJobs > 0) {
            $error = 'Cannot delete machine with active jobs';
        } else {
            $stmt = $pdo->prepare("DELETE FROM machines WHERE id = ?");
            $stmt->execute([$machineId]);
            $success = 'Machine deleted successfully';
            logActivity('Machine Deleted', "Machine ID: $machineId");
        }
    } catch (Exception $e) {
        $error = 'Failed to delete machine: ' . $e->getMessage();
    }
}

// Get all machines
$stmt = $pdo->query("SELECT m.*, 
                     COUNT(j.id) as total_jobs,
                     SUM(CASE WHEN j.status = 'in_progress' THEN 1 ELSE 0 END) as active_jobs
                     FROM machines m
                     LEFT JOIN jobs j ON m.id = j.machine_id
                     GROUP BY m.id
                     ORDER BY m.machine_code");
$machines = $stmt->fetchAll();

$pageTitle = 'Machines Management';
require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-gear me-2"></i>Machines Management</h2>
    <button class="btn btn-primary" onclick="openMachineModal()">
        <i class="bi bi-plus-circle me-2"></i>Add New Machine
    </button>
</div>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="bi bi-check-circle me-2"></i><?php echo htmlspecialchars($success); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="bi bi-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <?php foreach ($machines as $machine): ?>
        <div class="col-md-6 col-lg-4">
            <div class="card h-100 shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 text-truncate"><?php echo htmlspecialchars($machine['machine_name']); ?></h6>
                    <?php echo getStatusBadge($machine['status']); ?>
                </div>
                <div class="card-body">
                    <p class="text-muted mb-2"><code><?php echo htmlspecialchars($machine['machine_code']); ?></code></p>
                    <p class="mb-1"><strong>Type:</strong> <?php echo htmlspecialchars($machine['machine_type']); ?></p>
                    <p class="mb-1"><strong>Manufacturer:</strong> <?php echo htmlspecialchars($machine['manufacturer'] ?? 'N/A'); ?></p>
                    <p class="mb-1"><strong>Location:</strong> <?php echo htmlspecialchars($machine['location'] ?? 'N/A'); ?></p>
                    <p class="mb-1"><strong>Total Jobs:</strong> <?php echo $machine['total_jobs']; ?></p>
                    
                    <?php if ($machine['next_maintenance_date']): ?>
                        <?php 
                        $daysUntil = (strtotime($machine['next_maintenance_date']) - time()) / (60 * 60 * 24);
                        $maintenanceClass = $daysUntil < 7 ? 'text-danger' : ($daysUntil < 30 ? 'text-warning' : 'text-success');
                        ?>
                        <p class="mb-0 <?php echo $maintenanceClass; ?>">
                            <strong>Next Maintenance:</strong> <?php echo formatDate($machine['next_maintenance_date']); ?>
                        </p>
                    <?php endif; ?>
                </div>
                <div class="card-footer bg-transparent">
                    <button class="btn btn-sm btn-info" onclick='editMachine(<?php echo json_encode($machine); ?>)'>
                        <i class="bi bi-pencil"></i> Edit
                    </button>
                    <a href="?delete=<?php echo $machine['id']; ?>" class="btn btn-sm btn-danger" 
                       onclick="return confirm('Are you sure you want to delete this machine?')">
                        <i class="bi bi-trash"></i> Delete
                    </a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Machine Modal -->
<div class="modal fade" id="machineModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Add New Machine</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="machine_id" id="machine_id" value="0">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Machine Code *</label>
                            <input type="text" class="form-control" name="machine_code" id="machine_code" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Machine Name *</label>
                            <input type="text" class="form-control" name="machine_name" id="machine_name" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Machine Type *</label>
                            <select class="form-select" name="machine_type" id="machine_type" required>
                                <option value="">Select Type</option>
                                <option value="MIG Welder">MIG Welder</option>
                                <option value="TIG Welder">TIG Welder</option>
                                <option value="Stick Welder">Stick Welder</option>
                                <option value="Multi-Process">Multi-Process</option>
                                <option value="Plasma Cutter">Plasma Cutter</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status" id="status">
                                <option value="available">Available</option>
                                <option value="in_use">In Use</option>
                                <option value="maintenance">Maintenance</option>
                                <option value="out_of_order">Out of Order</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Manufacturer</label>
                            <input type="text" class="form-control" name="manufacturer" id="manufacturer">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Model Number</label>
                            <input type="text" class="form-control" name="model_number" id="model_number">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Serial Number</label>
                            <input type="text" class="form-control" name="serial_number" id="serial_number">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Purchase Date</label>
                            <input type="date" class="form-control" name="purchase_date" id="purchase_date">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Last Maintenance</label>
                            <input type="date" class="form-control" name="last_maintenance_date" id="last_maintenance_date">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Next Maintenance</label>
                            <input type="date" class="form-control" name="next_maintenance_date" id="next_maintenance_date">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Location</label>
                        <input type="text" class="form-control" name="location" id="location" placeholder="e.g., Bay A - Station 1">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Specifications</label>
                        <textarea class="form-control" name="specifications" id="specifications" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Machine</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openMachineModal() {
    document.getElementById('modalTitle').textContent = 'Add New Machine';
    document.getElementById('machine_id').value = '0';
    document.getElementById('machine_code').value = '';
    document.getElementById('machine_name').value = '';
    document.getElementById('machine_type').value = '';
    document.getElementById('manufacturer').value = '';
    document.getElementById('model_number').value = '';
    document.getElementById('serial_number').value = '';
    document.getElementById('status').value = 'available';
    document.getElementById('location').value = '';
    document.getElementById('specifications').value = '';
    document.getElementById('purchase_date').value = '';
    document.getElementById('last_maintenance_date').value = '';
    document.getElementById('next_maintenance_date').value = '';
    
    new bootstrap.Modal(document.getElementById('machineModal')).show();
}

function editMachine(machine) {
    document.getElementById('modalTitle').textContent = 'Edit Machine';
    document.getElementById('machine_id').value = machine.id;
    document.getElementById('machine_code').value = machine.machine_code;
    document.getElementById('machine_name').value = machine.machine_name;
    document.getElementById('machine_type').value = machine.machine_type;
    document.getElementById('manufacturer').value = machine.manufacturer || '';
    document.getElementById('model_number').value = machine.model_number || '';
    document.getElementById('serial_number').value = machine.serial_number || '';
    document.getElementById('status').value = machine.status;
    document.getElementById('location').value = machine.location || '';
    document.getElementById('specifications').value = machine.specifications || '';
    document.getElementById('purchase_date').value = machine.purchase_date || '';
    document.getElementById('last_maintenance_date').value = machine.last_maintenance_date || '';
    document.getElementById('next_maintenance_date').value = machine.next_maintenance_date || '';
    
    new bootstrap.Modal(document.getElementById('machineModal')).show();
}
</script>

<?php require_once '../includes/footer.php'; ?>
