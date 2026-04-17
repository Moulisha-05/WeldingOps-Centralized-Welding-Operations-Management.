<?php
/**
 * Registration Page
 * Centralized Welding Operations Management System
 * Note: Only admins can create new accounts
 */

require_once 'includes/auth_check.php';
requireAdmin();

$pdo = getDBConnection();
$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $username = sanitizeInput($_POST['username'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $fullName = sanitizeInput($_POST['full_name'] ?? '');
        $role = sanitizeInput($_POST['role'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');
        
        // Validation
        if (empty($username) || empty($email) || empty($password) || empty($fullName) || empty($role)) {
            $error = 'Please fill in all required fields';
        } elseif (!isValidEmail($email)) {
            $error = 'Please enter a valid email address';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters long';
        } elseif ($password !== $confirmPassword) {
            $error = 'Passwords do not match';
        } elseif (!in_array($role, ['admin', 'supervisor', 'worker'])) {
            $error = 'Invalid role selected';
        } else {
            // Check if username or email already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            
            if ($stmt->fetch()) {
                $error = 'Username or email already exists';
            } else {
                // Hash password
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                
                try {
                    $pdo->beginTransaction();
                    
                    // Insert user
                    $stmt = $pdo->prepare("INSERT INTO users (username, email, password, full_name, role, phone, status) VALUES (?, ?, ?, ?, ?, ?, 'active')");
                    $stmt->execute([$username, $email, $hashedPassword, $fullName, $role, $phone]);
                    $userId = $pdo->lastInsertId();
                    
                    // If worker, create worker profile
                    if ($role === 'worker') {
                        $employeeId = 'EMP' . str_pad($userId, 3, '0', STR_PAD_LEFT);
                        $skills = sanitizeInput($_POST['skills'] ?? '');
                        $experience = (int)($_POST['experience_years'] ?? 0);
                        $specialization = sanitizeInput($_POST['specialization'] ?? '');
                        $hourlyRate = (float)($_POST['hourly_rate'] ?? 0);
                        
                        $stmt = $pdo->prepare("INSERT INTO workers (user_id, employee_id, skills, experience_years, specialization, hourly_rate, join_date) VALUES (?, ?, ?, ?, ?, ?, CURDATE())");
                        $stmt->execute([$userId, $employeeId, $skills, $experience, $specialization, $hourlyRate]);
                    }
                    
                    $pdo->commit();
                    
                    $success = 'User registered successfully!';
                    logActivity('User Registration', "Created new $role account: $username");
                    
                    // Clear form
                    $username = $email = $fullName = $phone = '';
                    
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $error = 'Registration failed: ' . $e->getMessage();
                }
            }
        }
    }
}

$pageTitle = 'Register New User';
require_once 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0"><i class="bi bi-person-plus me-2"></i>Register New User</h4>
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
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="full_name" class="form-label">Full Name *</label>
                            <input type="text" class="form-control" id="full_name" name="full_name" required 
                                   value="<?php echo isset($fullName) ? htmlspecialchars($fullName) : ''; ?>">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="username" class="form-label">Username *</label>
                            <input type="text" class="form-control" id="username" name="username" required 
                                   value="<?php echo isset($username) ? htmlspecialchars($username) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email *</label>
                            <input type="email" class="form-control" id="email" name="email" required 
                                   value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label">Phone</label>
                            <input type="tel" class="form-control" id="phone" name="phone" 
                                   value="<?php echo isset($phone) ? htmlspecialchars($phone) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label">Password *</label>
                            <input type="password" class="form-control" id="password" name="password" required minlength="6">
                            <div class="form-text">Minimum 6 characters</div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="confirm_password" class="form-label">Confirm Password *</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="role" class="form-label">Role *</label>
                        <select class="form-select" id="role" name="role" required onchange="toggleWorkerFields()">
                            <option value="">Select Role</option>
                            <option value="admin">Admin</option>
                            <option value="supervisor">Supervisor</option>
                            <option value="worker">Worker</option>
                        </select>
                    </div>
                    
                    <!-- Worker-specific fields -->
                    <div id="workerFields" style="display: none;">
                        <hr>
                        <h5 class="mb-3">Worker Details</h5>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="skills" class="form-label">Skills</label>
                                <input type="text" class="form-control" id="skills" name="skills" 
                                       placeholder="e.g., MIG Welding, TIG Welding">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="experience_years" class="form-label">Experience (Years)</label>
                                <input type="number" class="form-control" id="experience_years" name="experience_years" 
                                       min="0" max="50" value="0">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="specialization" class="form-label">Specialization</label>
                                <input type="text" class="form-control" id="specialization" name="specialization" 
                                       placeholder="e.g., Structural Welding">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="hourly_rate" class="form-label">Hourly Rate ($)</label>
                                <input type="number" class="form-control" id="hourly_rate" name="hourly_rate" 
                                       min="0" step="0.01" value="0">
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="admin/dashboard.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-person-plus me-2"></i>Register User
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function toggleWorkerFields() {
    const role = document.getElementById('role').value;
    const workerFields = document.getElementById('workerFields');
    
    if (role === 'worker') {
        workerFields.style.display = 'block';
    } else {
        workerFields.style.display = 'none';
    }
}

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

<?php require_once 'includes/footer.php'; ?>
