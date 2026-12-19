<?php
// complaints.php
// Public feedback/complaints log management

include_once __DIR__ . '/includes/header.php';

$message = '';
$message_type = 'success';

// Handle status updates and deletes
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        $complaint_id = intval($_POST['complaint_id'] ?? 0);
        
        if ($complaint_id > 0) {
            try {
                if ($action === 'update_status') {
                    $status = trim($_POST['status'] ?? 'Pending');
                    $stmt = $pdo->prepare("UPDATE complaints SET status = ? WHERE complaint_id = ?");
                    $stmt->execute([$status, $complaint_id]);
                    $message = "Complaint #$complaint_id status updated to '$status'.";
                    $message_type = "success";
                } 
                elseif ($action === 'delete') {
                    $stmt = $pdo->prepare("DELETE FROM complaints WHERE complaint_id = ?");
                    $stmt->execute([$complaint_id]);
                    $message = "Complaint #$complaint_id successfully deleted.";
                    $message_type = "success";
                }
            } catch (PDOException $e) {
                $message = "Error: " . $e->getMessage();
                $message_type = "danger";
            }
        }
    }
}

// Fetch complaints
$search = trim($_GET['search'] ?? '');
$complaints = [];

try {
    $search_query = "";
    $params = [];
    if (!empty($search)) {
        $search_query = "WHERE name LIKE :search OR location LIKE :search OR description LIKE :search";
        $params['search'] = "%$search%";
    }
    
    $sql = "
        SELECT * 
        FROM complaints 
        $search_query 
        ORDER BY FIELD(status, 'Pending', 'In Progress', 'Resolved') ASC, created_at DESC
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $complaints = $stmt->fetchAll();
    
} catch (PDOException $e) {
    echo "<div class='alert alert-danger'>Query failed: " . htmlspecialchars($e->getMessage()) . "</div>";
    exit;
}
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h2 class="fw-bold text-white m-0">Complaints Registry</h2>
        <p class="text-secondary m-0">Monitor and resolve municipal citizen reporting logs.</p>
    </div>
    
    <div>
        <form method="GET" class="input-group" style="width: 280px;">
            <input type="text" name="search" class="form-control form-control-premium" placeholder="Search report contents..." value="<?= htmlspecialchars($search) ?>">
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
                    <th style="width: 120px;">Complaint ID</th>
                    <th>Reporter Name</th>
                    <th>Location</th>
                    <th>Short Description</th>
                    <th>Reported Date</th>
                    <th>Status</th>
                    <th class="text-end" style="width: 180px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($complaints)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-secondary py-5">
                            <i class="fa-solid fa-clipboard-question fs-2 mb-2 d-block"></i>
                            No complaints lodged.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($complaints as $comp): ?>
                        <tr>
                            <td class="fw-bold">#<?= $comp['complaint_id'] ?></td>
                            <td>
                                <strong class="text-white"><?= htmlspecialchars($comp['name']) ?></strong>
                                <span class="text-secondary small d-block" style="font-size:0.75rem;"><i class="fa-solid fa-envelope me-1"></i><?= htmlspecialchars($comp['email']) ?></span>
                            </td>
                            <td><?= htmlspecialchars($comp['location']) ?></td>
                            <td style="max-width: 250px;" class="text-truncate"><?= htmlspecialchars($comp['description']) ?></td>
                            <td class="small text-secondary"><?= $comp['created_at'] ?></td>
                            <td>
                                <?php if ($comp['status'] === 'Pending'): ?>
                                    <span class="badge bg-danger text-white rounded-5 px-3 py-1">Pending</span>
                                <?php elseif ($comp['status'] === 'In Progress'): ?>
                                    <span class="badge bg-warning text-dark rounded-5 px-3 py-1">In Progress</span>
                                <?php else: ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-5 px-3 py-1">Resolved</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="btn-group gap-1">
                                    <button class="btn btn-sm btn-outline-info" onclick="viewComplaint(<?= htmlspecialchars(json_encode($comp)) ?>)" title="View Description">
                                        <i class="fa-solid fa-eye me-1"></i>Details
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger" onclick="deleteComplaint(<?= $comp['complaint_id'] ?>)" title="Delete Complaint">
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

<!-- View and Manage Complaint Modal -->
<div class="modal fade" id="viewComplaintModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-content-premium">
            <div class="modal-header modal-header-premium">
                <h5 class="modal-title fw-bold text-white"><i class="fa-solid fa-envelope-open-text me-2 text-info"></i>Complaint details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="complaint_id" id="viewCompId">
                <div class="modal-body p-4 text-start">
                    <div class="d-flex justify-content-between mb-3 small">
                        <span class="text-secondary">Submitted By:</span>
                        <strong class="text-white" id="viewCompReporter">--</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-3 small">
                        <span class="text-secondary">Email ID:</span>
                        <strong class="text-white" id="viewCompEmail">--</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-3 small">
                        <span class="text-secondary">Location:</span>
                        <strong class="text-white" id="viewCompLocation">--</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-3 small">
                        <span class="text-secondary">Reported On:</span>
                        <strong class="text-white" id="viewCompCreated">--</strong>
                    </div>
                    
                    <hr class="border-secondary-subtle my-3">
                    
                    <label class="text-secondary small fw-bold mb-2">DESCRIPTION / STATEMENT</label>
                    <div class="p-3 border border-secondary-subtle rounded-3 mb-4 text-secondary small bg-dark-subtle" id="viewCompDesc" style="white-space: pre-wrap; background-color: rgba(0,0,0,0.1);">
                        --
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">UPDATE RESOLUTION STATUS</label>
                        <select name="status" id="viewCompStatus" class="form-select form-control-premium">
                            <option value="Pending">Pending</option>
                            <option value="In Progress">In Progress</option>
                            <option value="Resolved">Resolved</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer modal-footer-premium">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-premium-primary">Update Status</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Complaint Modal Confirmation -->
<div class="modal fade" id="deleteComplaintModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-content-premium border-0">
            <div class="modal-header modal-header-premium border-0">
                <h5 class="modal-title fw-bold text-danger"><i class="fa-solid fa-triangle-exclamation me-2"></i>Delete Complaint</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="complaint_id" id="deleteCompId">
                <div class="modal-body p-4 text-center">
                    <i class="fa-solid fa-circle-exclamation text-danger fs-1 mb-3"></i>
                    <p class="m-0">Are you sure you want to permanently delete Complaint <strong class="text-white" id="deleteCompIdText">#--</strong>?</p>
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
    function viewComplaint(comp) {
        document.getElementById('viewCompId').value = comp.complaint_id;
        document.getElementById('viewCompReporter').innerText = comp.name;
        document.getElementById('viewCompEmail').innerText = comp.email;
        document.getElementById('viewCompLocation').innerText = comp.location;
        document.getElementById('viewCompCreated').innerText = comp.created_at;
        document.getElementById('viewCompDesc').innerText = comp.description;
        document.getElementById('viewCompStatus').value = comp.status;
        
        new bootstrap.Modal(document.getElementById('viewComplaintModal')).show();
    }
    
    function deleteComplaint(id) {
        document.getElementById('deleteCompId').value = id;
        document.getElementById('deleteCompIdText').innerText = '#' + id;
        
        new bootstrap.Modal(document.getElementById('deleteComplaintModal')).show();
    }
</script>

<?php
include_once __DIR__ . '/includes/footer.php';
?>
