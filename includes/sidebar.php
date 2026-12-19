<?php
// includes/sidebar.php
// Sidebar layout with active page state calculation

$current_page = basename($_SERVER['SCRIPT_NAME']);
?>

<div id="sidebar">
    <div class="brand">
        <i class="fa-solid fa-dumpster-fire"></i>
        <span>WasteWise</span>
    </div>
    
    <ul class="menu-list">
        <!-- Dashboard Home -->
        <li class="menu-item <?= ($current_page == 'dashboard.php') ? 'active' : '' ?>">
            <a href="dashboard.php">
                <i class="fa-solid fa-chart-pie"></i>
                <span>Dashboard</span>
            </a>
        </li>
        
        <!-- Bins CRUD -->
        <li class="menu-item <?= ($current_page == 'bins.php') ? 'active' : '' ?>">
            <a href="bins.php">
                <i class="fa-solid fa-dumpster"></i>
                <span>Bins</span>
            </a>
        </li>
        
        <!-- Sensor Log -->
        <li class="menu-item <?= ($current_page == 'sensor_data.php') ? 'active' : '' ?>">
            <a href="sensor_data.php">
                <i class="fa-solid fa-gauge-high"></i>
                <span>Sensor Data</span>
            </a>
        </li>
        
        <!-- Alerts Module -->
        <li class="menu-item <?= ($current_page == 'alerts.php') ? 'active' : '' ?>">
            <a href="alerts.php" class="d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <span>Alerts</span>
                </div>
                <?php if (isset($active_alerts_count) && $active_alerts_count > 0): ?>
                    <span class="badge rounded-pill bg-danger" style="font-size: 0.75rem;"><?= $active_alerts_count ?></span>
                <?php endif; ?>
            </a>
        </li>
        
        <!-- Complaints -->
        <li class="menu-item <?= ($current_page == 'complaints.php') ? 'active' : '' ?>">
            <a href="complaints.php" class="d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <i class="fa-solid fa-envelope-open-text"></i>
                    <span>Complaints</span>
                </div>
                <?php if (isset($pending_complaints_count) && $pending_complaints_count > 0): ?>
                    <span class="badge rounded-pill bg-warning text-dark" style="font-size: 0.75rem;"><?= $pending_complaints_count ?></span>
                <?php endif; ?>
            </a>
        </li>
        
        <!-- Collection Schedules -->
        <li class="menu-item <?= ($current_page == 'schedule.php') ? 'active' : '' ?>">
            <a href="schedule.php">
                <i class="fa-solid fa-calendar-days"></i>
                <span>Schedule</span>
            </a>
        </li>
        
        <!-- User management (Only admin should edit users normally, but let's list it and show/hide or restrict) -->
        <li class="menu-item <?= ($current_page == 'users.php') ? 'active' : '' ?>">
            <a href="users.php">
                <i class="fa-solid fa-user-group"></i>
                <span>Users</span>
            </a>
        </li>
        
        <!-- Settings -->
        <li class="menu-item <?= ($current_page == 'settings.php') ? 'active' : '' ?>">
            <a href="settings.php">
                <i class="fa-solid fa-sliders"></i>
                <span>Settings</span>
            </a>
        </li>
        
        <!-- Spacer -->
        <li class="mt-auto"></li>
        
        <!-- Sign Out -->
        <li class="menu-item">
            <a href="auth/logout.php" class="text-danger-emphasis">
                <i class="fa-solid fa-right-from-bracket text-danger"></i>
                <span class="text-danger">Logout</span>
            </a>
        </li>
    </ul>
    
    <div class="sidebar-footer">
        <span class="small text-secondary">IoT WasteWise v1.0</span>
    </div>
</div>
