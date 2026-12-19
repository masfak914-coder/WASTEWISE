<?php
// settings.php
// User profile settings, password update, and preferences

include_once __DIR__ . '/includes/header.php';

$message = '';
$message_type = 'success';

$user_id = $_SESSION['user_id'];

// Handle profile or password updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $fullname = trim($_POST['full_name'] ?? '');
        
        if (empty($fullname)) {
            $message = "Full Name is required.";
            $message_type = "danger";
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE users SET full_name = ? WHERE user_id = ?");
                $stmt->execute([$fullname, $user_id]);
                $_SESSION['full_name'] = $fullname; // Update session value
                $message = "Profile details successfully updated.";
                $message_type = "success";
            } catch (PDOException $e) {
                $message = "Database error: " . $e->getMessage();
                $message_type = "danger";
            }
        }
    } 
    elseif (isset($_POST['change_password'])) {
        $curr_pass = $_POST['current_password'] ?? '';
        $new_pass = $_POST['new_password'] ?? '';
        $confirm_pass = $_POST['confirm_password'] ?? '';
        
        if (empty($curr_pass) || empty($new_pass) || empty($confirm_pass)) {
            $message = "Please fill in all password fields.";
            $message_type = "danger";
        } elseif ($new_pass !== $confirm_pass) {
            $message = "New password and confirmation password do not match.";
            $message_type = "danger";
        } else {
            try {
                // Get current password hash
                $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE user_id = ?");
                $stmt->execute([$user_id]);
                $hash = $stmt->fetchColumn();
                
                if (password_verify($curr_pass, $hash)) {
                    $new_hash = password_hash($new_pass, PASSWORD_BCRYPT);
                    $stmt_update = $pdo->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
                    $stmt_update->execute([$new_hash, $user_id]);
                    $message = "Password successfully changed.";
                    $message_type = "success";
                } else {
                    $message = "Current password is incorrect.";
                    $message_type = "danger";
                }
            } catch (PDOException $e) {
                $message = "Database error: " . $e->getMessage();
                $message_type = "danger";
            }
        }
    }
}

// Fetch current user info
$user_info = [];
try {
    $stmt = $pdo->prepare("SELECT username, full_name, role, created_at FROM users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $user_info = $stmt->fetch();
} catch (PDOException $e) {
    // Fail silently
}
?>

<div class="mb-4">
    <h2 class="fw-bold text-white m-0">Settings Panel</h2>
    <p class="text-secondary m-0">Manage profile data, credentials, and notification thresholds.</p>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= $message_type ?> border-<?= $message_type ?>-subtle bg-<?= $message_type ?>-subtle text-<?= $message_type ?>-emphasis p-3 rounded-3 mb-4 small" role="alert">
        <i class="fa-solid fa-circle-info me-2"></i><?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Profile & Preferences Column -->
    <div class="col-lg-6">
        <!-- 1. Profile Card -->
        <div class="card card-glass p-4 mb-4">
            <h5 class="fw-bold text-white mb-3"><i class="fa-solid fa-user-gear text-emerald me-2"></i>Operator Profile</h5>
            <hr class="mt-0 mb-4 border-secondary-subtle">
            
            <form method="POST" action="">
                <input type="hidden" name="update_profile" value="1">
                
                <div class="mb-3">
                    <label class="form-label text-secondary small fw-bold">USERNAME (READ-ONLY)</label>
                    <input type="text" class="form-control form-control-premium" value="<?= htmlspecialchars($user_info['username'] ?? '') ?>" disabled>
                    <div class="form-text text-secondary" style="font-size:0.75rem;">Username is locked for security tracking.</div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label text-secondary small fw-bold">FULL NAME *</label>
                    <input type="text" name="full_name" class="form-control form-control-premium" value="<?= htmlspecialchars($user_info['full_name'] ?? '') ?>" required>
                </div>
                
                <div class="mb-4">
                    <label class="form-label text-secondary small fw-bold">ROLE</label>
                    <input type="text" class="form-control form-control-premium" value="<?= htmlspecialchars($user_info['role'] ?? '') ?>" disabled>
                </div>
                
                <button type="submit" class="btn btn-premium-primary"><i class="fa-solid fa-circle-check me-2"></i>Save Details</button>
            </form>
        </div>

        <!-- 2. UI Theme & General Card -->
        <div class="card card-glass p-4">
            <h5 class="fw-bold text-white mb-3"><i class="fa-solid fa-palette text-info me-2"></i>Global Styling</h5>
            <hr class="mt-0 mb-4 border-secondary-subtle">
            
            <div class="mb-4">
                <label class="text-secondary small fw-bold d-block mb-3">VISUAL INTERFACE MODE</label>
                <div class="btn-group w-100" role="group" aria-label="Visual Mode toggle">
                    <input type="radio" class="btn-check" name="visual_theme" id="themeBtnLight" autocomplete="off">
                    <label class="btn btn-outline-secondary py-2" for="themeBtnLight"><i class="fa-solid fa-sun me-2"></i>Smart City Light</label>

                    <input type="radio" class="btn-check" name="visual_theme" id="themeBtnDark" autocomplete="off" checked>
                    <label class="btn btn-outline-secondary py-2" for="themeBtnDark"><i class="fa-solid fa-moon me-2"></i>Futuristic Dark</label>
                </div>
            </div>
            
            <div class="p-3 border border-secondary-subtle rounded-3 bg-dark-subtle small" style="background-color: rgba(0,0,0,0.1);">
                <i class="fa-solid fa-circle-info text-info me-2"></i>Theme preference is automatically synchronised with your local browser cache configurations.
            </div>
        </div>
    </div>

    <!-- Security & Notifications Column -->
    <div class="col-lg-6">
        <!-- 3. Password Card -->
        <div class="card card-glass p-4 mb-4">
            <h5 class="fw-bold text-white mb-3"><i class="fa-solid fa-shield-halved text-warning me-2"></i>Modify Password</h5>
            <hr class="mt-0 mb-4 border-secondary-subtle">
            
            <form method="POST" action="">
                <input type="hidden" name="change_password" value="1">
                
                <div class="mb-3">
                    <label class="form-label text-secondary small fw-bold">CURRENT PASSWORD *</label>
                    <input type="password" name="current_password" class="form-control form-control-premium" placeholder="Enter current password" required>
                </div>
                
                <div class="mb-3">
                    <label class="form-label text-secondary small fw-bold">NEW PASSWORD *</label>
                    <input type="password" name="new_password" class="form-control form-control-premium" placeholder="Enter new password" required>
                </div>
                
                <div class="mb-4">
                    <label class="form-label text-secondary small fw-bold">CONFIRM NEW PASSWORD *</label>
                    <input type="password" name="confirm_password" class="form-control form-control-premium" placeholder="Confirm new password" required>
                </div>
                
                <button type="submit" class="btn btn-premium-primary"><i class="fa-solid fa-key me-2"></i>Change Password</button>
            </form>
        </div>

        <!-- 4. Notification Settings Card -->
        <div class="card card-glass p-4">
            <h5 class="fw-bold text-white mb-3"><i class="fa-solid fa-bell text-purple me-2"></i>Notification Triggers</h5>
            <hr class="mt-0 mb-4 border-secondary-subtle">
            
            <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" role="switch" id="prefAlertEmail" checked>
                <label class="form-check-label fw-bold small text-white-50" for="prefAlertEmail">EMAIL DISPATCH NOTIFICATIONS</label>
                <div class="text-secondary small" style="font-size:0.75rem;">Email collection officers instantly when fill rates reach 80%.</div>
            </div>
            
            <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" role="switch" id="prefAlertGas" checked>
                <label class="form-check-label fw-bold small text-white-50" for="prefAlertGas">GAS CONCENTRATION ALERTS</label>
                <div class="text-secondary small" style="font-size:0.75rem;">Trigger emergency popups if MQ135 values exceed 500 PPM.</div>
            </div>
            
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="prefSmsSchedule">
                <label class="form-check-label fw-bold small text-white-50" for="prefSmsSchedule">SMS COLLECTOR DISPATCH</label>
                <div class="text-secondary small" style="font-size:0.75rem;">Automatically dispatch SMS notes when a schedule is assigned.</div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const lightThemeRadio = document.getElementById('themeBtnLight');
        const darkThemeRadio = document.getElementById('themeBtnDark');
        const checkboxToggle = document.querySelector('.theme-switch input[type="checkbox"]');
        
        // Sync radio buttons state on page load
        const currentTheme = localStorage.getItem('theme') || 'dark';
        if (currentTheme === 'light') {
            lightThemeRadio.checked = true;
        } else {
            darkThemeRadio.checked = true;
        }
        
        // Trigger theme change from settings radio buttons
        lightThemeRadio.addEventListener('change', () => {
            document.documentElement.setAttribute('data-theme', 'light');
            localStorage.setItem('theme', 'light');
            if (checkboxToggle) checkboxToggle.checked = false;
        });
        
        darkThemeRadio.addEventListener('change', () => {
            document.documentElement.setAttribute('data-theme', 'dark');
            localStorage.setItem('theme', 'dark');
            if (checkboxToggle) checkboxToggle.checked = true;
        });
    });
</script>

<?php
include_once __DIR__ . '/includes/footer.php';
?>
