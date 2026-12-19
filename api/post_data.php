<?php
// api/post_data.php
// API endpoint for receiving sensor readings from ESP32 or simulation

require_once __DIR__ . '/../config/db.php';

// Turn off session verification for ESP32 hardware client, but allow if simulation session exists
$is_authenticated_hardware = false;
$api_key = $_POST['api_key'] ?? $_GET['api_key'] ?? '';

// Simple API Key security (default 'wastewise_secure_key')
$expected_key = 'wastewise_secure_key';

if (isset($_SESSION['user_id']) || $api_key === $expected_key) {
    $is_authenticated_hardware = true;
}

if (!$is_authenticated_hardware) {
    header('HTTP/1.1 401 Unauthorized');
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized API Access. Provide valid api_key.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('HTTP/1.1 405 Method Not Allowed');
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Only HTTP POST requests are allowed.']);
    exit;
}

// Read parameters
$bin_id = isset($_POST['bin_id']) ? intval($_POST['bin_id']) : 0;
$fill_level = isset($_POST['fill_level']) ? intval($_POST['fill_level']) : -1;
$fill_cm = isset($_POST['fill_cm']) ? intval($_POST['fill_cm']) : -1;
$gas_ppm = isset($_POST['gas_ppm']) ? intval($_POST['gas_ppm']) : -1;
$temperature = isset($_POST['temperature']) ? floatval($_POST['temperature']) : -999;
$humidity = isset($_POST['humidity']) ? floatval($_POST['humidity']) : -999;

if ($bin_id <= 0 || ($fill_level === -1 && $fill_cm === -1) || $gas_ppm === -1 || $temperature === -999 || $humidity === -999) {
    header('HTTP/1.1 400 Bad Request');
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'error', 
        'message' => 'Missing required parameters. Required: bin_id, gas_ppm, temperature, humidity. Also must provide fill_level or fill_cm.'
    ]);
    exit;
}

try {
    // 1. Fetch bin info to resolve dimensions
    $stmt_bin = $pdo->prepare("SELECT * FROM bins WHERE bin_id = ?");
    $stmt_bin->execute([$bin_id]);
    $bin = $stmt_bin->fetch();
    
    if (!$bin) {
        header('HTTP/1.1 404 Not Found');
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Target bin_id not found in registry.']);
        exit;
    }
    
    // 2. Resolve fill percentage and distance
    $capacity = $bin['capacity_cm'];
    if ($fill_level === -1 && $fill_cm !== -1) {
        // Calculate fill level from ultrasonic distance
        // e.g. empty distance is capacity_cm. if reading is fill_cm:
        // fill percentage = ((capacity - fill_cm) / capacity) * 100
        $fill_level = round((($capacity - $fill_cm) / $capacity) * 100);
        $fill_level = max(0, min(100, $fill_level)); // Clamp to 0-100%
    } elseif ($fill_level !== -1 && $fill_cm === -1) {
        // Calculate fill distance from percentage
        $fill_cm = round($capacity * (1 - ($fill_level / 100)));
        $fill_cm = max(0, $fill_cm);
    }
    
    // 3. Log sensor readings
    $stmt_insert = $pdo->prepare("
        INSERT INTO sensor_readings (bin_id, fill_level, fill_cm, gas_ppm, temperature, humidity) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt_insert->execute([$bin_id, $fill_level, $fill_cm, $gas_ppm, $temperature, $humidity]);
    $reading_id = $pdo->lastInsertId();
    
    // 4. Evaluate Alert Logic
    $alerts_triggered = [];
    
    // Rule 1: Full Bin Alert
    if ($fill_level >= 80) {
        // Check if an unresolved FULL_BIN alert already exists for this bin
        $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM alerts WHERE bin_id = ? AND alert_type = 'FULL_BIN' AND is_resolved = 0");
        $stmt_check->execute([$bin_id]);
        if ($stmt_check->fetchColumn() == 0) {
            $stmt_alert = $pdo->prepare("INSERT INTO alerts (bin_id, alert_type, message) VALUES (?, 'FULL_BIN', 'Bin is Full')");
            $stmt_alert->execute([$bin_id]);
            $alerts_triggered[] = 'FULL_BIN';
        }
    }
    
    // Rule 2: High Gas Level Alert
    if ($gas_ppm >= 500) {
        // Check if an unresolved GAS_ALERT already exists
        $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM alerts WHERE bin_id = ? AND alert_type = 'GAS_ALERT' AND is_resolved = 0");
        $stmt_check->execute([$bin_id]);
        if ($stmt_check->fetchColumn() == 0) {
            $stmt_alert = $pdo->prepare("INSERT INTO alerts (bin_id, alert_type, message) VALUES (?, 'GAS_ALERT', 'Gas Level High')");
            $stmt_alert->execute([$bin_id]);
            $alerts_triggered[] = 'GAS_ALERT';
        }
    }
    
    // Return Success Response
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'success',
        'message' => 'Telemetry logged successfully',
        'data' => [
            'reading_id' => $reading_id,
            'fill_level' => $fill_level,
            'fill_cm' => $fill_cm,
            'alerts_triggered' => $alerts_triggered
        ]
    ]);
    
} catch (PDOException $e) {
    header('HTTP/1.1 500 Internal Server Error');
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
