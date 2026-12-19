<?php
// alerts.php
// Alerts Log Panel - Resolve & Delete alerts

include_once __DIR__ . '/includes/header.php';

$message = '';
$message_type = 'success';

// Handle Resolve/Delete actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        $alert_id = intval($_POST['alert_id'] ?? 0);
        
        if ($alert_id > 0) {
            try {
                if ($action === 'resolve') {
                    $stmt = $pdo->prepare("UPDATE alerts SET is_resolved = 1, resolved_at = CURRENT_TIMESTAMP WHERE alert_id = ?");
                    $stmt->execute([$alert_id]);
                    $message = "Alert #$alert_id marked as Resolved.";
                    $message_type = "success";
                } 
                elseif ($action === 'delete') {
                    $stmt = $pdo->prepare("DELETE FROM alerts WHERE alert_id = ?");
                    $stmt->execute([$alert_id]);
                    $message = "Alert #$alert_id successfully deleted.";
                    $message_type = "success";
                }
            } catch (PDOException $e) {
                $message = "Error: " . $e->getMessage();
                $message_type = "danger";
            }
        }
    }
}

// Fetch Alerts with Search
$search = trim($_GET['search'] ?? '');
$alerts = [];

try {
    $search_query = "";
    $params = [];
    if (!empty($search)) {
        $search_query = "WHERE b.bin_name LIKE :search OR a.alert_type LIKE :search OR a.message LIKE :search";
        $params['search'] = "%$search%";
    }
    
    $sql = "
        SELECT a.*, b.bin_name, b.location 
        FROM alerts a
        JOIN bins b ON a.bin_id = b.bin_id
        $search_query
        ORDER BY a.is_resolved ASC, a.created_at DESC
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $alerts = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $message = "Query failure: " . $e->getMessage();
    $message_type = "danger";
}
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h2 class="fw-bold text-white m-0">Alerts Management</h2>
        <p class="text-secondary m-0">View automated sensor thresholds flags and take actions.</p>
    </div>
    
    <div>
        <form method="GET" class="input-group" style="width: 280px;">
            <input type="text" name="search" class="form-control form-control-premium" placeholder="Search bin or type..." value="<?= htmlspecialchars($search) ?>">
            <button type="submit" class="btn btn-outline-secondary"><i class="fa-solid fa-magnifying-glass"></i></button>
        </form>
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
                    <th style="width: 100px;">Alert ID</th>
                    <th>Bin Name</th>
                    <th>Alert Type</th>
                    <th>Message</th>
                    <th>Created Date</th>
                    <th>Status</th>
                    <th class="text-end" style="width: 180px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($alerts)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-secondary py-5">
                            <i class="fa-solid fa-bell-slash fs-2 mb-2 d-block"></i>
                            No alerts triggered.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($alerts as $alert): ?>
                        <tr style="<?= !$alert['is_resolved'] ? 'background-color: var(--alert-unread-bg);' : '' ?>">
                            <td class="fw-bold">#<?= $alert['alert_id'] ?></td>
                            <td>
                                <strong class="text-white"><?= htmlspecialchars($alert['bin_name']) ?></strong>
                                <span class="text-secondary small d-block" style="font-size:0.75rem;">Location: <?= htmlspecialchars($alert['location']) ?></span>
                            </td>
                            <td>
                                <?php if ($alert['alert_type'] === 'FULL_BIN'): ?>
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-3"><i class="fa-solid fa-trash-can-arrow-up me-1"></i>FULL_BIN</span>
                                <?php else: ?>
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-3"><i class="fa-solid fa-smog me-1"></i>GAS_ALERT</span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($alert['message']) ?></td>
                            <td class="small text-secondary"><?= $alert['created_at'] ?></td>
                            <td>
                                <?php if ($alert['is_resolved']): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-5 px-3 py-1">Resolved</span>
                                    <span class="text-secondary d-block small mt-1" style="font-size:0.7rem;">At: <?= $alert['resolved_at'] ?></span>
                                <?php else: ?>
                                    <span class="badge bg-danger text-white rounded-5 px-3 py-1 animate-pulse">Active</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="btn-group gap-1">
                                    <?php if (!$alert['is_resolved']): ?>
                                        <form method="POST" action="" class="m-0">
                                            <input type="hidden" name="action" value="resolve">
                                            <input type="hidden" name="alert_id" value="<?= $alert['alert_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-success" title="Mark as Resolved">
                                                <i class="fa-solid fa-check me-1"></i>Resolve
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    
                                    <button class="btn btn-sm btn-outline-danger" onclick="confirmDeleteAlert(<?= $alert['alert_id'] ?>)" title="Delete Alert">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Delete Alert Modal -->
<div class="modal fade" id="deleteAlertModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-content-premium border-0">
            <div class="modal-header modal-header-premium border-0">
                <h5 class="modal-title fw-bold text-danger"><i class="fa-solid fa-triangle-exclamation me-2"></i>Remove Alert Record</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="alert_id" id="deleteAlertId">
                <div class="modal-body p-4 text-center">
                    <i class="fa-solid fa-bell-slash text-danger fs-1 mb-3"></i>
                    <p class="m-0">Are you sure you want to delete Alert Log <strong class="text-white" id="deleteAlertIdText">#--</strong>?</p>
                    <p class="text-secondary small mt-2">This action is irreversible and permanently removes the warning logs from database archives.</p>
                </div>
                <div class="modal-footer modal-footer-premium border-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger"><i class="fa-solid fa-trash me-2"></i>Confirm Delete</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function confirmDeleteAlert(id) {
        document.getElementById('deleteAlertId').value = id;
        document.getElementById('deleteAlertIdText').innerText = '#' + id;
        
        new bootstrap.Modal(document.getElementById('deleteAlertModal')).show();
    }
</script>

<?php
include_once __DIR__ . '/includes/footer.php';
?>
