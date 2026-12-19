<?php
// includes/header.php
// Header layout, session validation, and styling links

require_once __DIR__ . '/../config/db.php';

// Check user login session
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit;
}

// Get count of active (unresolved) alerts
$active_alerts_count = 0;
try {
    $stmt_alert_count = $pdo->query("SELECT COUNT(*) FROM `alerts` WHERE `is_resolved` = 0");
    $active_alerts_count = $stmt_alert_count->fetchColumn();
} catch (PDOException $e) {
    // Fail silently or handle
}

// Get count of pending complaints
$pending_complaints_count = 0;
try {
    $stmt_complaint_count = $pdo->query("SELECT COUNT(*) FROM `complaints` WHERE `status` = 'Pending'");
    $pending_complaints_count = $stmt_complaint_count->fetchColumn();
} catch (PDOException $e) {
    // Fail silently
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WasteWise - Smart Waste Management IoT Dashboard</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6.4.0 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div id="wrapper">
        <!-- Include Sidebar -->
        <?php include_once __DIR__ . '/sidebar.php'; ?>

        <!-- Content Wrapper -->
        <div id="content-wrapper">
            <!-- Navbar -->
            <nav id="navbar">
                <div class="d-flex align-items-center gap-3">
                    <button class="toggle-sidebar-btn d-lg-none" id="sidebarToggle" aria-label="Toggle Sidebar">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <h5 class="fw-bold m-0 d-none d-sm-block text-emerald">
                        <span class="text-secondary fw-normal">Smart City /</span> WasteWise Panel
                    </h5>
                </div>
                
                <div class="d-flex align-items-center gap-4">
                    <!-- Dark Mode Toggle -->
                    <div class="theme-switch-wrapper">
                        <label class="theme-switch" for="checkbox">
                            <input type="checkbox" id="checkbox" checked />
                            <div class="slider">
                                <i class="fas fa-sun text-warning"></i>
                                <i class="fas fa-moon text-white"></i>
                            </div>
                        </label>
                    </div>

                    <!-- Alerts Dropdown/Icon -->
                    <a href="alerts.php" class="position-relative text-decoration-none text-secondary hover-emerald">
                        <i class="fa-solid fa-bell fs-5"></i>
                        <?php if ($active_alerts_count > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-light" style="font-size: 0.65rem; padding: 0.25em 0.5em;">
                                <?= $active_alerts_count ?>
                            </span>
                        <?php endif; ?>
                    </a>

                    <!-- User Profile Dropdown -->
                    <div class="dropdown">
                        <a class="d-flex align-items-center gap-2 text-decoration-none text-primary dropdown-toggle cursor-pointer" href="#" role="button" id="userMenuDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            <div class="rounded-circle bg-emerald text-white d-flex align-items-center justify-content-center fw-bold" style="width: 38px; height: 38px; font-size: 1.1rem; background-color: var(--accent-emerald);">
                                <?= strtoupper(substr($_SESSION['username'], 0, 1)) ?>
                            </div>
                            <div class="d-none d-md-block text-start">
                                <div class="fw-bold small lh-1 text-primary"><?= htmlspecialchars($_SESSION['full_name']) ?></div>
                                <span class="text-secondary small" style="font-size: 0.75rem;"><?= htmlspecialchars($_SESSION['role']) ?></span>
                            </div>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-secondary-subtle bg-dark-subtle" aria-labelledby="userMenuDropdown" style="background-color: var(--bg-secondary); border: 1px solid var(--border-color);">
                            <li><a class="dropdown-item py-2" href="settings.php"><i class="fa-solid fa-gears me-2 text-secondary"></i>Settings</a></li>
                            <li><hr class="dropdown-divider border-secondary-subtle"></li>
                            <li><a class="dropdown-item py-2 text-danger" href="auth/logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i>Sign Out</a></li>
                        </ul>
                    </div>
                </div>
            </nav>
            
            <!-- Main Content Container -->
            <div id="main-content">
