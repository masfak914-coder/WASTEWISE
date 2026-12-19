<?php
// api/get_live_data.php
// Returns latest reading, history for charts, and active alerts for a selected bin as JSON

require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$bin_id = isset($_GET['bin_id']) ? intval($_GET['bin_id']) : 0;

if ($bin_id <= 0) {
    // Default to the first active bin
    try {
        $stmt_first = $pdo->query("SELECT bin_id FROM bins ORDER BY bin_id ASC LIMIT 1");
        $bin_id = $stmt_first->fetchColumn();
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        exit;
    }
}

if (!$bin_id) {
    echo json_encode(['status' => 'error', 'message' => 'No bins available. Please create a bin first.']);
    exit;
}

try {
    // 1. Fetch bin info
    $stmt_bin = $pdo->prepare("SELECT * FROM bins WHERE bin_id = ?");
    $stmt_bin->execute([$bin_id]);
    $bin_info = $stmt_bin->fetch();
    
    if (!$bin_info) {
        echo json_encode(['status' => 'error', 'message' => 'Bin not found.']);
        exit;
    }
    
    // 2. Fetch latest reading
    $stmt_latest = $pdo->prepare("SELECT * FROM sensor_readings WHERE bin_id = ? ORDER BY created_at DESC LIMIT 1");
    $stmt_latest->execute([$bin_id]);
    $latest_reading = $stmt_latest->fetch();
    
    // If no readings exist, return defaults
    if (!$latest_reading) {
        $latest_reading = [
            'fill_level' => 0,
            'fill_cm' => $bin_info['capacity_cm'],
            'gas_ppm' => 0,
            'temperature' => 0.00,
            'humidity' => 0.00,
            'created_at' => date('Y-m-d H:i:s')
        ];
    }
    
    // 3. Fetch historical logs (last 12 readings) in chronological order for graphs
    $stmt_history = $pdo->prepare("
        SELECT * FROM (
            SELECT fill_level, fill_cm, gas_ppm, temperature, humidity, created_at 
            FROM sensor_readings 
            WHERE bin_id = ? 
            ORDER BY created_at DESC 
            LIMIT 12
        ) sub 
        ORDER BY created_at ASC
    ");
    $stmt_history->execute([$bin_id]);
    $history = $stmt_history->fetchAll();
    
    // 4. Fetch active alerts count for this bin
    $stmt_alerts = $pdo->prepare("SELECT COUNT(*) FROM alerts WHERE bin_id = ? AND is_resolved = 0");
    $stmt_alerts->execute([$bin_id]);
    $active_alerts = $stmt_alerts->fetchColumn();
    
    // 5. System wide updates (to synchronize client-side badges)
    $sys_alerts = $pdo->query("SELECT COUNT(*) FROM alerts WHERE is_resolved = 0")->fetchColumn();
    $sys_complaints = $pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'Pending'")->fetchColumn();

    echo json_encode([
        'status' => 'success',
        'bin' => $bin_info,
        'latest' => $latest_reading,
        'history' => $history,
        'active_alerts' => $active_alerts,
        'system' => [
            'alerts_count' => $sys_alerts,
            'complaints_count' => $sys_complaints
        ]
    ]);
    
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Query error: ' . $e->getMessage()]);
}
?>
