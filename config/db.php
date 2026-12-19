<?php
// config/db.php
// Database configuration and connection handler

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$db_host = '127.0.0.1';
$db_user = 'root';
$db_pass = '';
$db_name = 'wastewise_db';

try {
    // Try to connect to MySQL without specifying db first, to see if server is online
    $pdo = new PDO("mysql:host=$db_host;charset=utf8mb4", $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    // Check if wastewise_db exists
    $stmt = $pdo->query("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = '$db_name'");
    $db_exists = $stmt->fetch();

    if ($db_exists) {
        // Select database
        $pdo->exec("USE `$db_name`");
    } else {
        // Database does not exist yet. Check if we're currently on the setup.php page.
        // If not, we'll suggest or redirect to setup.php.
        $current_script = basename($_SERVER['SCRIPT_NAME']);
        if ($current_script !== 'setup.php' && strpos($_SERVER['REQUEST_URI'], '/api/') === false) {
            header("Location: setup.php");
            exit;
        }
    }
} catch (PDOException $e) {
    // Connection failed (MySQL might be down or credentials wrong)
    $error_message = $e->getMessage();
    
    // If it's an API request, return JSON error
    if (strpos($_SERVER['REQUEST_URI'], '/api/') !== false) {
        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'error',
            'message' => 'Database connection failed: ' . $error_message
        ]);
        exit;
    }
    
    // Otherwise show a premium diagnostic page
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Database Connection Error - WasteWise</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <style>
            body {
                background: radial-gradient(circle at center, #1e293b, #0f172a);
                color: #f8fafc;
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            }
            .card {
                background: rgba(30, 41, 59, 0.7);
                backdrop-filter: blur(10px);
                border: 1px solid rgba(255, 255, 255, 0.1);
                border-radius: 1rem;
                box-shadow: 0 10px 30px rgba(0,0,0,0.5);
                max-width: 550px;
                width: 100%;
            }
            .icon-box {
                width: 80px;
                height: 80px;
                background: rgba(239, 68, 68, 0.1);
                border: 2px solid #ef4444;
                color: #ef4444;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 2.5rem;
                margin: 0 auto 1.5rem;
                box-shadow: 0 0 20px rgba(239, 68, 68, 0.3);
            }
            .btn-primary {
                background: linear-gradient(135deg, #10b981, #059669);
                border: none;
            }
            .btn-primary:hover {
                background: linear-gradient(135deg, #059669, #047857);
            }
        </style>
    </head>
    <body>
        <div class="container p-4">
            <div class="card p-5 text-center">
                <div class="icon-box">
                    <i class="fa-solid fa-database-error fa-triangle-exclamation"></i>
                </div>
                <h2 class="mb-3 text-danger fw-bold">Database Connection Failed</h2>
                <p class="text-secondary mb-4">
                    WasteWise could not establish a connection to the MySQL database server. Let's make sure MySQL is running on your system with the correct credentials.
                </p>
                <div class="alert alert-dark text-start border-secondary bg-dark-subtle p-3 mb-4">
                    <strong class="text-warning">Error Details:</strong>
                    <code class="text-danger d-block mt-2" style="word-break: break-all;"><?= htmlspecialchars($error_message) ?></code>
                </div>
                <div class="d-flex justify-content-center gap-3">
                    <a href="" class="btn btn-outline-light px-4 py-2"><i class="fa-solid fa-arrows-rotate me-2"></i>Retry Connection</a>
                    <a href="setup.php" class="btn btn-primary px-4 py-2"><i class="fa-solid fa-gears me-2"></i>Run Database Setup</a>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}
?>
