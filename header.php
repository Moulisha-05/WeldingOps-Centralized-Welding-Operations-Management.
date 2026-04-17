<?php
/**
 * Header Template
 * Centralized Welding Operations Management System
 */

if (!isset($pageTitle)) {
    $pageTitle = APP_NAME;
}

$currentUser = getCurrentUser();
$unreadCount = $currentUser ? getUnreadNotificationCount($currentUser['id']) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Centralized Welding Operations Management System">
    <title><?php echo htmlspecialchars($pageTitle); ?> - <?php echo APP_NAME; ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- Custom CSS -->
    <link href="<?php echo BASE_URL; ?>assets/css/style.css" rel="stylesheet">
    
    <?php if (isset($extraCSS)): ?>
        <?php echo $extraCSS; ?>
    <?php endif; ?>
</head>
<body>
    <?php if (isLoggedIn()): ?>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo getDashboardUrl(); ?>">
                <i class="bi bi-fire"></i> WeldingOps
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <?php if (getCurrentUserRole() === 'admin'): ?>
                        <!-- Admin Menu -->
                        <li class="nav-item">
                            <a class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], '/admin/dashboard.php') !== false ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>admin/dashboard.php">
                                <i class="bi bi-speedometer2"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], '/admin/workers.php') !== false ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>admin/workers.php">
                                <i class="bi bi-people"></i> Workers
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], '/admin/machines.php') !== false ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>admin/machines.php">
                                <i class="bi bi-gear"></i> Machines
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], '/admin/jobs.php') !== false ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>admin/jobs.php">
                                <i class="bi bi-briefcase"></i> Jobs
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], '/admin/performance.php') !== false ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>admin/performance.php">
                                <i class="bi bi-graph-up"></i> Performance
                            </a>
                        </li>
                    
                    <?php elseif (getCurrentUserRole() === 'supervisor'): ?>
                        <!-- Supervisor Menu -->
                        <li class="nav-item">
                            <a class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], '/supervisor/dashboard.php') !== false ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>supervisor/dashboard.php">
                                <i class="bi bi-speedometer2"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], '/supervisor/assign_job.php') !== false ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>supervisor/assign_job.php">
                                <i class="bi bi-plus-circle"></i> Assign Job
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], '/supervisor/jobs.php') !== false ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>supervisor/jobs.php">
                                <i class="bi bi-briefcase"></i> Jobs
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], '/supervisor/workers.php') !== false ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>supervisor/workers.php">
                                <i class="bi bi-people"></i> Workers
                            </a>
                        </li>
                    
                    <?php elseif (getCurrentUserRole() === 'worker'): ?>
                        <!-- Worker Menu -->
                        <li class="nav-item">
                            <a class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], '/worker/dashboard.php') !== false ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>worker/dashboard.php">
                                <i class="bi bi-speedometer2"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], '/worker/my_jobs.php') !== false ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>worker/my_jobs.php">
                                <i class="bi bi-briefcase"></i> My Jobs
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
                
                <ul class="navbar-nav">
                    <!-- Notifications -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle position-relative" href="#" id="notificationDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-bell"></i>
                            <?php if ($unreadCount > 0): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                    <?php echo $unreadCount; ?>
                                </span>
                            <?php endif; ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="notificationDropdown" style="width: 300px; max-height: 400px; overflow-y: auto;">
                            <li><h6 class="dropdown-header">Notifications</h6></li>
                            <li><hr class="dropdown-divider"></li>
                            <?php
                            if ($currentUser) {
                                $pdo = getDBConnection();
                                $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
                                $stmt->execute([$currentUser['id']]);
                                $notifications = $stmt->fetchAll();
                                
                                if (count($notifications) > 0) {
                                    foreach ($notifications as $notification) {
                                        $iconClass = [
                                            'success' => 'bi-check-circle text-success',
                                            'warning' => 'bi-exclamation-triangle text-warning',
                                            'error' => 'bi-x-circle text-danger',
                                            'info' => 'bi-info-circle text-info'
                                        ][$notification['type']] ?? 'bi-info-circle text-info';
                                        
                                        $bgClass = $notification['is_read'] ? '' : 'bg-light';
                                        echo '<li class="' . $bgClass . '">';
                                        echo '<a class="dropdown-item py-2" href="#">';
                                        echo '<div class="d-flex align-items-start">';
                                        echo '<i class="bi ' . $iconClass . ' me-2 mt-1"></i>';
                                        echo '<div class="small">';
                                        echo '<div class="fw-bold">' . htmlspecialchars($notification['title']) . '</div>';
                                        echo '<div class="text-muted">' . htmlspecialchars(truncateText($notification['message'], 50)) . '</div>';
                                        echo '<div class="text-muted" style="font-size: 0.75rem;">' . formatDateTime($notification['created_at']) . '</div>';
                                        echo '</div>';
                                        echo '</div>';
                                        echo '</a>';
                                        echo '</li>';
                                    }
                                } else {
                                    echo '<li><span class="dropdown-item text-muted">No notifications</span></li>';
                                }
                            }
                            ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-center small" href="#">View all notifications</a></li>
                        </ul>
                    </li>
                    
                    <!-- User Menu -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle"></i> <?php echo htmlspecialchars($currentUser['full_name']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                            <li><h6 class="dropdown-header"><?php echo ucfirst($currentUser['role']); ?></h6></li>
                            <li><a class="dropdown-item" href="#"><i class="bi bi-person"></i> Profile</a></li>
                            <li><a class="dropdown-item" href="#"><i class="bi bi-gear"></i> Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?php echo BASE_URL; ?>logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    <?php endif; ?>
    
    <!-- Main Content Container -->
    <div class="container-fluid py-4">
        <?php displayFlashMessage(); ?>
