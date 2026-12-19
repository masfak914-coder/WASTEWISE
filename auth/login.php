<?php
// auth/login.php
// Login screen with verification and sessions

require_once __DIR__ . '/../config/db.php';

// If already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: ../dashboard.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    
    if (empty($username) || empty($password)) {
        $error = "Please fill in all fields.";
    } else {
        try {
            // Find user in DB
            $stmt = $pdo->prepare("SELECT * FROM `users` WHERE `username` = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password_hash'])) {
                // Set session variables
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role'];
                
                header("Location: ../dashboard.php");
                exit;
            } else {
                $error = "Invalid username or password.";
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - WasteWise Smart Waste Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="login-body">
    <div class="container d-flex justify-content-center p-3">
        <div class="login-card">
            <div class="login-header text-white">
                <i class="fa-solid fa-trash-can-arrow-up"></i>
                <h3 class="fw-bold m-0 mt-2">WasteWise</h3>
                <p class="text-white-50 m-0 small mt-1">Smart Waste Management IoT Dashboard</p>
            </div>
            <div class="p-4 p-md-5">
                <h4 class="fw-bold mb-4 text-center">Sign In</h4>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger border-danger-subtle bg-danger-subtle text-danger-emphasis p-3 mb-4 small" role="alert">
                        <i class="fa-solid fa-circle-exclamation me-2"></i><?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="username" class="form-label text-secondary small fw-bold uppercase">Username</label>
                        <div class="input-group">
                            <span class="input-group-text border-secondary-subtle bg-dark-subtle text-secondary"><i class="fa-solid fa-user"></i></span>
                            <input type="text" name="username" id="username" class="form-control form-control-premium" placeholder="Enter username" required value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label for="password" class="form-label text-secondary small fw-bold uppercase">Password</label>
                        <div class="input-group">
                            <span class="input-group-text border-secondary-subtle bg-dark-subtle text-secondary"><i class="fa-solid fa-lock"></i></span>
                            <input type="password" name="password" id="password" class="form-control form-control-premium" placeholder="Enter password" required>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-premium-primary w-100 py-2.5 fs-5">
                        <i class="fa-solid fa-arrow-right-to-bracket me-2"></i>Sign In
                    </button>
                </form>
                
                <div class="mt-4 text-center text-secondary small">
                    <p class="mb-1"><i class="fa-solid fa-shield-halved text-success me-1"></i> Demo credentials can be initialized using</p>
                    <a href="../setup.php" class="text-success text-decoration-none fw-bold"><i class="fa-solid fa-gears me-1"></i>Database Setup Wizard</a>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
