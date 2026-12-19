<?php
// setup.php
// Database setup wizard and data seeder

error_reporting(E_ALL);
ini_set('display_errors', 1);

$db_host = '127.0.0.1';
$db_user = 'root';
$db_pass = '';
$db_name = 'wastewise_db';
$setup_status = '';
$setup_success = false;

if (isset($_POST['run_setup'])) {
    try {
        // Connect to MySQL server
        $pdo = new PDO("mysql:host=$db_host;charset=utf8mb4", $db_user, $db_pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        
        // 1. Read and execute schema.sql
        $schema_file = __DIR__ . '/schema.sql';
        if (!file_exists($schema_file)) {
            throw new Exception("schema.sql not found at $schema_file");
        }
        
        $sql = file_get_contents($schema_file);
        
        // Execute schema queries
        $pdo->exec($sql);
        
        // Connect directly to the new database to seed data
        $pdo->exec("USE `$db_name`");
        
        // 2. Clear existing records to start fresh if clicked
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
        $pdo->exec("TRUNCATE TABLE `collection_schedule`");
        $pdo->exec("TRUNCATE TABLE `complaints`");
        $pdo->exec("TRUNCATE TABLE `alerts`");
        $pdo->exec("TRUNCATE TABLE `sensor_readings`");
        $pdo->exec("TRUNCATE TABLE `bins`");
        $pdo->exec("TRUNCATE TABLE `users`");
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
        
        // 3. Seed Users
        $admin_hash = password_hash('admin123', PASSWORD_BCRYPT);
        $collector_hash = password_hash('collector123', PASSWORD_BCRYPT);
        
        $stmt_user = $pdo->prepare("INSERT INTO `users` (username, password_hash, full_name, role) VALUES (?, ?, ?, ?)");
        $stmt_user->execute(['admin', $admin_hash, 'Alex Carter (Admin)', 'Admin']);
        $stmt_user->execute(['collector1', $collector_hash, 'Marcus Vance', 'Collector']);
        $stmt_user->execute(['collector2', $collector_hash, 'Sarah Jenkins', 'Collector']);
        
        // 4. Seed Bins
        $stmt_bin = $pdo->prepare("INSERT INTO `bins` (bin_id, bin_name, location, capacity_cm, status) VALUES (?, ?, ?, ?, ?)");
        $stmt_bin->execute([1, 'Bin A - Main Entrance', 'Main Gate Sector 1', 120, 'Active']);
        $stmt_bin->execute([2, 'Bin B - Food Court', 'Cafeteria Courtyard', 100, 'Active']);
        $stmt_bin->execute([3, 'Bin C - Block D Labs', 'Science Block East Wing', 80, 'Active']);
        $stmt_bin->execute([4, 'Bin D - Central Library', 'Library Main Lobby', 110, 'Maintenance']);
        
        // 5. Seed historical readings for charts (going back 12 hours)
        $stmt_reading = $pdo->prepare("INSERT INTO `sensor_readings` (bin_id, fill_level, fill_cm, gas_ppm, temperature, humidity, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)");
        
        $now = time();
        // Generate readings at hourly intervals
        for ($bin_id = 1; $bin_id <= 4; $bin_id++) {
            // Pick some different patterns per bin
            $base_temp = ($bin_id == 2) ? 28.5 : 24.2; // Food court is warmer
            $base_gas = ($bin_id == 2) ? 350 : 120;   // Food court has more organic waste/gas
            $base_fill = ($bin_id == 2) ? 30 : 10;
            
            for ($hour = 12; $hour >= 0; $hour--) {
                $reading_time = date('Y-m-d H:i:s', $now - ($hour * 3600));
                
                // Gradually increase fill level over time
                $hourly_increase = (12 - $hour) * (5 + $bin_id * 2);
                $fill_level = min(95, $base_fill + $hourly_increase);
                
                // Capacity calculations
                // capacity_cm when empty. if fill_level is X%, distance = capacity * (1 - X/100)
                $capacity = ($bin_id == 1) ? 120 : (($bin_id == 2) ? 100 : (($bin_id == 3) ? 80 : 110));
                $fill_cm = round($capacity * (1 - ($fill_level / 100)));
                
                // Gas levels increase slightly as waste accumulates
                $gas_ppm = round($base_gas + ($fill_level * 1.5) + rand(-15, 15));
                
                // DHT11 temperature fluctuation
                $temp = $base_temp + sin($hour) * 2 + rand(-5, 5)/10;
                $humidity = 60 + cos($hour) * 10 + rand(-20, 20)/10;
                
                $stmt_reading->execute([$bin_id, $fill_level, $fill_cm, $gas_ppm, $temp, $humidity, $reading_time]);
            }
        }
        
        // 6. Seed Alerts
        $stmt_alert = $pdo->prepare("INSERT INTO `alerts` (bin_id, alert_type, message, is_resolved, resolved_at, created_at) VALUES (?, ?, ?, ?, ?, ?)");
        // Add a resolved alert
        $stmt_alert->execute([1, 'FULL_BIN', 'Bin is Full', 1, date('Y-m-d H:i:s', $now - 7200), date('Y-m-d H:i:s', $now - 14400)]);
        // Add active alerts (Rules check: Bin 2 is high gas, Bin 3 is full)
        // Let's create an active GAS_ALERT
        $stmt_alert->execute([2, 'GAS_ALERT', 'Gas Level High', 0, null, date('Y-m-d H:i:s', $now - 1800)]);
        // Let's create an active FULL_BIN alert
        $stmt_alert->execute([3, 'FULL_BIN', 'Bin is Full', 0, null, date('Y-m-d H:i:s', $now - 600)]);
        
        // 7. Seed Complaints
        $stmt_complaint = $pdo->prepare("INSERT INTO `complaints` (name, email, location, description, status, created_at) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt_complaint->execute(['John Doe', 'john.doe@example.com', 'Cafeteria Courtyard', 'Bin B is overflowing and spreading bad odor.', 'Pending', date('Y-m-d H:i:s', $now - 3600)]);
        $stmt_complaint->execute(['Emma Watson', 'emma@example.com', 'Science Block East Wing', 'The lid of Bin C is jammed.', 'Resolved', date('Y-m-d H:i:s', $now - 86400)]);
        
        // 8. Seed Schedules
        $stmt_schedule = $pdo->prepare("INSERT INTO `collection_schedule` (bin_id, scheduled_time, collector_name, status, notes, created_at) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt_schedule->execute([1, date('Y-m-d H:i:s', $now + 7200), 'Marcus Vance', 'Scheduled', 'Routine morning pickup.', date('Y-m-d H:i:s')]);
        $stmt_schedule->execute([2, date('Y-m-d H:i:s', $now + 14400), 'Sarah Jenkins', 'Scheduled', 'High priority - odor complaint received.', date('Y-m-d H:i:s')]);
        $stmt_schedule->execute([3, date('Y-m-d H:i:s', $now - 18000), 'Marcus Vance', 'Completed', 'Cleared overflowing waste.', date('Y-m-d H:i:s', $now - 20000)]);
        
        $setup_success = true;
        $setup_status = "Database setup completed successfully! Seeded tables with clean mock data.";
        
    } catch (Exception $e) {
        $setup_success = false;
        $setup_status = "Error occurred during setup: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WasteWise - Database Installation Wizard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: radial-gradient(circle at center, #0f172a, #020617);
            color: #f8fafc;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }
        .setup-card {
            background: rgba(30, 41, 59, 0.4);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 1.5rem;
            box-shadow: 0 20px 50px rgba(0,0,0,0.6);
            max-width: 650px;
            width: 100%;
            overflow: hidden;
        }
        .brand-header {
            background: linear-gradient(135deg, #10b981, #059669);
            padding: 2.5rem;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        .brand-logo {
            font-size: 3rem;
            color: white;
            text-shadow: 0 4px 10px rgba(0,0,0,0.25);
            margin-bottom: 0.5rem;
        }
        .step-box {
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid rgba(255,255,255,0.05);
            border-radius: 0.75rem;
            padding: 1rem 1.25rem;
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .step-icon {
            font-size: 1.25rem;
            color: #10b981;
            width: 32px;
            height: 32px;
            background: rgba(16, 185, 129, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .btn-setup {
            background: linear-gradient(135deg, #10b981, #059669);
            border: none;
            padding: 0.75rem 2rem;
            font-weight: 600;
            border-radius: 0.5rem;
            transition: all 0.2s ease-in-out;
            color: white;
        }
        .btn-setup:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(16, 185, 129, 0.4);
            color: white;
        }
    </style>
</head>
<body>
    <div class="container p-4 d-flex justify-content-center">
        <div class="setup-card">
            <div class="brand-header">
                <div class="brand-logo"><i class="fa-solid fa-trash-can-arrow-up"></i></div>
                <h2 class="fw-bold m-0 text-white">WasteWise Setup</h2>
                <p class="text-white-50 m-0 mt-1">IoT Smart Waste Management Database Installer</p>
            </div>
            
            <div class="p-4 p-md-5">
                <?php if ($setup_status): ?>
                    <?php if ($setup_success): ?>
                        <div class="alert alert-success d-flex align-items-center mb-4" role="alert">
                            <i class="fa-solid fa-circle-check fs-4 me-3"></i>
                            <div>
                                <h5 class="alert-heading fw-bold mb-1">Success!</h5>
                                <?= htmlspecialchars($setup_status) ?>
                            </div>
                        </div>
                        
                        <h5 class="fw-bold mb-3 text-emerald"><i class="fa-solid fa-database me-2"></i>Database Installed Modules:</h5>
                        <div class="row g-2 mb-4">
                            <div class="col-sm-6">
                                <div class="p-2 border border-secondary-subtle rounded bg-dark-subtle"><i class="fa-solid fa-users text-info me-2"></i>3 Users Seeded</div>
                            </div>
                            <div class="col-sm-6">
                                <div class="p-2 border border-secondary-subtle rounded bg-dark-subtle"><i class="fa-solid fa-dumpster text-success me-2"></i>4 Smart Bins Configured</div>
                            </div>
                            <div class="col-sm-6">
                                <div class="p-2 border border-secondary-subtle rounded bg-dark-subtle"><i class="fa-solid fa-chart-line text-warning me-2"></i>52 Sensor Data Logs Seeding</div>
                            </div>
                            <div class="col-sm-6">
                                <div class="p-2 border border-secondary-subtle rounded bg-dark-subtle"><i class="fa-solid fa-bell-exclamation text-danger me-2"></i>3 Alerts Preloaded</div>
                            </div>
                        </div>

                        <div class="alert alert-info border-info-subtle bg-info-subtle text-info-emphasis p-3 mb-4 small">
                            <i class="fa-solid fa-circle-info me-2"></i><strong>Default Admin Credentials:</strong><br>
                            Username: <code class="bg-light px-1 py-0.5 rounded">admin</code> | Password: <code class="bg-light px-1 py-0.5 rounded">admin123</code>
                        </div>

                        <div class="text-center">
                            <a href="auth/login.php" class="btn btn-setup btn-lg w-100">
                                <i class="fa-solid fa-right-to-bracket me-2"></i>Proceed to Login
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-danger d-flex align-items-center mb-4" role="alert">
                            <i class="fa-solid fa-circle-exclamation fs-4 me-3 text-danger"></i>
                            <div>
                                <h5 class="alert-heading fw-bold mb-1 text-danger">Setup Failed</h5>
                                <?= htmlspecialchars($setup_status) ?>
                            </div>
                        </div>
                        <div class="text-center">
                            <a href="setup.php" class="btn btn-secondary px-4 py-2"><i class="fa-solid fa-rotate me-2"></i>Retry Setup</a>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="text-secondary mb-4">
                        This installer script will verify connection to MySQL, build the database <strong>`wastewise_db`</strong>, create all the necessary schema tables, and populate it with sample bins and dynamic sensor readings to make your Expo demonstration instantly functional.
                    </p>

                    <h5 class="fw-bold mb-3">Database Setup Overview</h5>
                    <div class="step-box">
                        <div class="step-icon"><i class="fa-solid fa-shield-halved"></i></div>
                        <div>
                            <div class="fw-bold">Users Table (`users`)</div>
                            <div class="text-secondary small">Registers system administrators and garbage collection officers.</div>
                        </div>
                    </div>
                    <div class="step-box">
                        <div class="step-icon"><i class="fa-solid fa-dumpster"></i></div>
                        <div>
                            <div class="fw-bold">Smart Bins Table (`bins`)</div>
                            <div class="text-secondary small">Stores smart bins inventory, capacities, and locations.</div>
                        </div>
                    </div>
                    <div class="step-box">
                        <div class="step-icon"><i class="fa-solid fa-gauge"></i></div>
                        <div>
                            <div class="fw-bold">Sensor Readings Table (`sensor_readings`)</div>
                            <div class="text-secondary small">Logs ultrasonic fill rates, humidity, DHT11 temp, & gas PPM.</div>
                        </div>
                    </div>
                    
                    <form method="POST" action="" class="mt-4">
                        <button type="submit" name="run_setup" class="btn btn-setup w-100 py-3 fs-5">
                            <i class="fa-solid fa-play me-2"></i>Initialize & Seed Database
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
