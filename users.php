<?php
// users.php
// User Account Management (Admin Privileges required for changes)

include_once __DIR__ . '/includes/header.php';

$is_admin = ($_SESSION['role'] === 'Admin');
$message = '';
$message_type = 'success';

// Handle Add/Edit/Delete/Reset Password
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        
        if (!$is_admin) {
            $message = "Unauthorized: Only administrators can modify user accounts.";
            $message_type = "danger";
        } else {
            try {
                if ($action === 'add') {
                    $username = trim($_POST['username'] ?? '');
                    $fullname = trim($_POST['full_name'] ?? '');
                    $password = trim($_POST['password'] ?? '');
                    $role = trim($_POST['role'] ?? 'Collector');
                    
                    if (empty($username) || empty($fullname) || empty($password)) {
                        throw new Exception("Please fill in all required fields.");
                    }
                    
                    // Check if username already exists
                    $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
                    $stmt_check->execute([$username]);
                    if ($stmt_check->fetchColumn() > 0) {
                        throw new Exception("Username '$username' is already registered.");
                    }
                    
                    $hash = password_hash($password, PASSWORD_BCRYPT);
                    $stmt = $pdo->prepare("INSERT INTO users (username, password_hash, full_name, role) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$username, $hash, $fullname, $role]);
                    $message = "User '$fullname' successfully registered.";
                    $message_type = "success";
                }
                elseif ($action === 'edit') {
                    $id = intval($_POST['user_id'] ?? 0);
                    $fullname = trim($_POST['full_name'] ?? '');
                    $role = trim($_POST['role'] ?? 'Collector');
                    
                    if ($id <= 0 || empty($fullname)) {
                        throw new Exception("Please specify full name.");
                    }
                    
                    $stmt = $pdo->prepare("UPDATE users SET full_name = ?, role = ? WHERE user_id = ?");
                    $stmt->execute([$fullname, $role, $id]);
                    
                    // If editing own profile, update session variables
                    if ($id === $_SESSION['user_id']) {
                        $_SESSION['full_name'] = $fullname;
                        $_SESSION['role'] = $role;
                    }
                    
                    $message = "User account successfully updated.";
                    $message_type = "success";
                }
                elseif ($action === 'reset_password') {
                    $id = intval($_POST['user_id'] ?? 0);
                    $password = trim($_POST['password'] ?? '');
                    
                    if ($id <= 0 || empty($password)) {
                        throw new Exception("Password cannot be empty.");
                    }
                    
                    $hash = password_hash($password, PASSWORD_BCRYPT);
                    $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
                    $stmt->execute([$hash, $id]);
                    $message = "Password for User #$id successfully reset.";
                    $message_type = "success";
                }
                elseif ($action === 'delete') {
                    $id = intval($_POST['user_id'] ?? 0);
                    if ($id <= 0) {
                        throw new Exception("Invalid User ID.");
                    }
                    
                    // Prevent deleting own account
                    if ($id === $_SESSION['user_id']) {
                        throw new Exception("Self-deletion is not permitted. You cannot delete your logged-in session.");
                    }
                    
                    $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
                    $stmt->execute([$id]);
                    $message = "User account successfully removed.";
                    $message_type = "success";
                }
            } catch (Exception $e) {
                $message = "Error: " . $e->getMessage();
                $message_type = "danger";
            }
        }
    }
}

// Fetch users
$search = trim($_GET['search'] ?? '');
$users = [];

try {
    $search_query = "";
    $params = [];
    if (!empty($search)) {
        $search_query = "WHERE username LIKE :search OR full_name LIKE :search OR role LIKE :search";
        $params['search'] = "%$search%";
    }
    
    $sql = "SELECT user_id, username, full_name, role, created_at FROM users $search_query ORDER BY role ASC, username ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll();
    
} catch (PDOException $e) {
    echo "<div class='alert alert-danger'>Query failed: " . htmlspecialchars($e->getMessage()) . "</div>";
    exit;
}
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h2 class="fw-bold text-white m-0">User Accounts</h2>
        <p class="text-secondary m-0">Manage access roles for smart city operators and collectors.</p>
    </div>
    
    <div class="d-flex gap-2">
        <form method="GET" class="input-group" style="width: 250px;">
            <input type="text" name="search" class="form-control form-control-premium" placeholder="Search user..." value="<?= htmlspecialchars($search) ?>">
            <button type="submit" class="btn btn-outline-secondary"><i class="fa-solid fa-magnifying-glass"></i></button>
        </form>
        <?php if ($is_admin): ?>
            <button class="btn btn-premium-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
                <i class="fa-solid fa-user-plus me-2"></i>Add User
            </button>
        <?php endif; ?>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= $message_type ?> border-<?= $message_type ?>-subtle bg-<?= $message_type ?>-subtle text-<?= $message_type ?>-emphasis p-3 rounded-3 mb-4 small" role="alert">
        <i class="fa-solid fa-circle-info me-2"></i><?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<div class="card card-glass p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-premium m-0">
            <thead>
                <tr>
                    <th style="width: 80px;">ID</th>
                    <th>Full Name</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Created Date</th>
                    <?php if ($is_admin): ?>
                        <th class="text-end" style="width: 220px;">Actions</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td class="fw-bold">#<?= $user['user_id'] ?></td>
                        <td>
                            <strong class="text-white"><?= htmlspecialchars($user['full_name']) ?></strong>
                            <?php if ($user['user_id'] === $_SESSION['user_id']): ?>
                                <span class="badge bg-emerald ms-2 small" style="font-size:0.65rem;">You</span>
                            <?php endif; ?>
                        </td>
                        <td><code class="text-emerald"><?= htmlspecialchars($user['username']) ?></code></td>
                        <td>
                            <?php if ($user['role'] === 'Admin'): ?>
                                <span class="badge bg-info-subtle text-info border border-info-subtle rounded-5 px-3 py-1">Admin</span>
                            <?php else: ?>
                                <span class="badge bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle rounded-5 px-3 py-1">Collector</span>
                            <?php endif; ?>
                        </td>
                        <td class="small text-secondary"><?= $user['created_at'] ?></td>
                        
                        <?php if ($is_admin): ?>
                            <td class="text-end">
                                <div class="btn-group gap-1">
                                    <button class="btn btn-sm btn-outline-warning" onclick="editUser(<?= htmlspecialchars(json_encode($user)) ?>)" title="Edit User">
                                        <i class="fa-solid fa-user-pen"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-info" onclick="resetPassword(<?= htmlspecialchars(json_encode($user)) ?>)" title="Reset Password">
                                        <i class="fa-solid fa-key"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger" onclick="deleteUser(<?= $user['user_id'] ?>, '<?= htmlspecialchars(addslashes($user['full_name'])) ?>')" <?= ($user['user_id'] === $_SESSION['user_id']) ? 'disabled' : '' ?> title="Remove Account">
                                        <i class="fa-solid fa-user-xmark"></i>
                                    </button>
                                </div>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-content-premium">
            <div class="modal-header modal-header-premium">
                <h5 class="modal-title fw-bold text-white"><i class="fa-solid fa-user-plus text-emerald me-2"></i>Add User Account</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="add">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">USERNAME *</label>
                        <input type="text" name="username" class="form-control form-control-premium" placeholder="e.g. collector2" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">FULL NAME *</label>
                        <input type="text" name="full_name" class="form-control form-control-premium" placeholder="e.g. John Doe" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">INITIAL PASSWORD *</label>
                        <input type="password" name="password" class="form-control form-control-premium" placeholder="Enter password" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">ASSIGNED SECURITY ROLE</label>
                        <select name="role" class="form-select form-control-premium">
                            <option value="Collector">Collector</option>
                            <option value="Admin">Admin</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer modal-footer-premium">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-premium-primary"><i class="fa-solid fa-circle-check me-2"></i>Create User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-content-premium">
            <div class="modal-header modal-header-premium">
                <h5 class="modal-title fw-bold text-white"><i class="fa-solid fa-user-pen text-warning me-2"></i>Edit User Account</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="user_id" id="editUserId">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">USERNAME (READ-ONLY)</label>
                        <input type="text" id="editUserUsername" class="form-control form-control-premium" disabled>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">FULL NAME *</label>
                        <input type="text" name="full_name" id="editUserFullName" class="form-control form-control-premium" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">ASSIGNED SECURITY ROLE</label>
                        <select name="role" id="editUserRole" class="form-select form-control-premium">
                            <option value="Collector">Collector</option>
                            <option value="Admin">Admin</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer modal-footer-premium">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-premium-primary">Update User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reset Password Modal -->
<div class="modal fade" id="resetPasswordModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-content-premium">
            <div class="modal-header modal-header-premium">
                <h5 class="modal-title fw-bold text-white"><i class="fa-solid fa-key text-info me-2"></i>Reset User Password</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="user_id" id="resetUserId">
                <div class="modal-body p-4">
                    <p class="text-secondary small">Set a new password for user account: <strong class="text-white" id="resetUserFullNameText">--</strong></p>
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">NEW PASSWORD *</label>
                        <input type="password" name="password" class="form-control form-control-premium" placeholder="Enter new password" required>
                    </div>
                </div>
                <div class="modal-footer modal-footer-premium">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-info text-white"><i class="fa-solid fa-circle-check me-2"></i>Update Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete User Modal Confirmation -->
<div class="modal fade" id="deleteUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-content-premium border-0">
            <div class="modal-header modal-header-premium border-0">
                <h5 class="modal-title fw-bold text-danger"><i class="fa-solid fa-triangle-exclamation me-2"></i>Delete User Account</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="user_id" id="deleteUserId">
                <div class="modal-body p-4 text-center">
                    <i class="fa-solid fa-user-xmark text-danger fs-1 mb-3"></i>
                    <p class="m-0">Are you sure you want to permanently delete user account <strong class="text-white" id="deleteUserFullNameText">--</strong>?</p>
                    <p class="text-danger small mt-2">Warning: Deleting this user removes all their scheduling logs and admin panel history records.</p>
                </div>
                <div class="modal-footer modal-footer-premium border-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger"><i class="fa-solid fa-trash-can me-2"></i>Confirm Delete</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function editUser(user) {
        document.getElementById('editUserId').value = user.user_id;
        document.getElementById('editUserUsername').value = user.username;
        document.getElementById('editUserFullName').value = user.full_name;
        document.getElementById('editUserRole').value = user.role;
        
        new bootstrap.Modal(document.getElementById('editUserModal')).show();
    }
    
    function resetPassword(user) {
        document.getElementById('resetUserId').value = user.user_id;
        document.getElementById('resetUserFullNameText').innerText = user.full_name + ' (' + user.username + ')';
        
        new bootstrap.Modal(document.getElementById('resetPasswordModal')).show();
    }
    
    function deleteUser(id, name) {
        document.getElementById('deleteUserId').value = id;
        document.getElementById('deleteUserFullNameText').innerText = name;
        
        new bootstrap.Modal(document.getElementById('deleteUserModal')).show();
    }
</script>

<?php
include_once __DIR__ . '/includes/footer.php';
?>
