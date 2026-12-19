<?php
// bins.php
// Smart Bin management - CRUD actions

include_once __DIR__ . '/includes/header.php';

// Check if user is Admin for modification privileges
$is_admin = ($_SESSION['role'] === 'Admin');

$message = '';
$message_type = 'success';

// Handle Add/Edit/Delete actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        
        // Ensure only admin can modify
        if (!$is_admin && in_array($action, ['add', 'edit', 'delete'])) {
            $message = "Unauthorized: Only Admins can modify bin configurations.";
            $message_type = "danger";
        } else {
            try {
                if ($action === 'add') {
                    $name = trim($_POST['bin_name'] ?? '');
                    $location = trim($_POST['location'] ?? '');
                    $capacity = intval($_POST['capacity_cm'] ?? 100);
                    $status = trim($_POST['status'] ?? 'Active');
                    
                    if (empty($name) || empty($location) || $capacity <= 0) {
                        throw new Exception("Please fill in all required fields. Capacity must be greater than zero.");
                    }
                    
                    $stmt = $pdo->prepare("INSERT INTO bins (bin_name, location, capacity_cm, status) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$name, $location, $capacity, $status]);
                    $message = "Smart Bin '$name' successfully added.";
                    $message_type = "success";
                } 
                elseif ($action === 'edit') {
                    $id = intval($_POST['bin_id'] ?? 0);
                    $name = trim($_POST['bin_name'] ?? '');
                    $location = trim($_POST['location'] ?? '');
                    $capacity = intval($_POST['capacity_cm'] ?? 100);
                    $status = trim($_POST['status'] ?? 'Active');
                    
                    if ($id <= 0 || empty($name) || empty($location) || $capacity <= 0) {
                        throw new Exception("Invalid inputs for editing. Capacity must be greater than zero.");
                    }
                    
                    $stmt = $pdo->prepare("UPDATE bins SET bin_name = ?, location = ?, capacity_cm = ?, status = ? WHERE bin_id = ?");
                    $stmt->execute([$name, $location, $capacity, $status, $id]);
                    $message = "Smart Bin '$name' successfully updated.";
                    $message_type = "success";
                }
                elseif ($action === 'delete') {
                    $id = intval($_POST['bin_id'] ?? 0);
                    if ($id <= 0) {
                        throw new Exception("Invalid Bin ID.");
                    }
                    
                    // Fetch name before deleting for confirmation message
                    $stmt_info = $pdo->prepare("SELECT bin_name FROM bins WHERE bin_id = ?");
                    $stmt_info->execute([$id]);
                    $name = $stmt_info->fetchColumn();
                    
                    $stmt = $pdo->prepare("DELETE FROM bins WHERE bin_id = ?");
                    $stmt->execute([$id]);
                    $message = "Smart Bin '$name' successfully deleted.";
                    $message_type = "success";
                }
            } catch (Exception $e) {
                $message = "Error: " . $e->getMessage();
                $message_type = "danger";
            }
        }
    }
}

// Fetch Bins list with search capability
$search = trim($_GET['search'] ?? '');
$bins = [];
try {
    if (!empty($search)) {
        $stmt_search = $pdo->prepare("SELECT * FROM bins WHERE bin_name LIKE ? OR location LIKE ? ORDER BY bin_id ASC");
        $stmt_search->execute(["%$search%", "%$search%"]);
        $bins = $stmt_search->fetchAll();
    } else {
        $bins = $pdo->query("SELECT * FROM bins ORDER BY bin_id ASC")->fetchAll();
    }
} catch (PDOException $e) {
    $message = "Database error: " . $e->getMessage();
    $message_type = "danger";
}
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h2 class="fw-bold text-white m-0">Bins Management</h2>
        <p class="text-secondary m-0">Add, configure, and monitor smart waste nodes.</p>
    </div>
    
    <div class="d-flex gap-2">
        <form method="GET" class="input-group" style="width: 250px;">
            <input type="text" name="search" class="form-control form-control-premium" placeholder="Search bin or location..." value="<?= htmlspecialchars($search) ?>">
            <button type="submit" class="btn btn-outline-secondary"><i class="fa-solid fa-magnifying-glass"></i></button>
        </form>
        <?php if ($is_admin): ?>
            <button class="btn btn-premium-primary" data-bs-toggle="modal" data-bs-target="#addBinModal">
                <i class="fa-solid fa-plus me-2"></i>Add Smart Bin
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
                    <th>Bin Name</th>
                    <th>Location</th>
                    <th>Sensor Capacity</th>
                    <th>Status</th>
                    <th class="text-end" style="width: 200px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($bins)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-secondary py-5">
                            <i class="fa-solid fa-inbox fs-2 mb-2 d-block"></i>
                            No bins found.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($bins as $bin): ?>
                        <tr>
                            <td class="fw-bold">#<?= $bin['bin_id'] ?></td>
                            <td class="fw-semibold text-white"><?= htmlspecialchars($bin['bin_name']) ?></td>
                            <td><?= htmlspecialchars($bin['location']) ?></td>
                            <td><?= htmlspecialchars($bin['capacity_cm']) ?> cm</td>
                            <td>
                                <?php if ($bin['status'] === 'Active'): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-5 px-3 py-1">Active</span>
                                <?php elseif ($bin['status'] === 'Maintenance'): ?>
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-5 px-3 py-1">Maintenance</span>
                                <?php else: ?>
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-5 px-3 py-1">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="btn-group gap-1">
                                    <button class="btn btn-sm btn-outline-info" onclick="viewBinDetails(<?= htmlspecialchars(json_encode($bin)) ?>)" title="View Telemetry Status">
                                        <i class="fa-solid fa-eye"></i>
                                    </button>
                                    <?php if ($is_admin): ?>
                                        <button class="btn btn-sm btn-outline-warning" onclick="editBin(<?= htmlspecialchars(json_encode($bin)) ?>)" title="Edit Configuration">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger" onclick="deleteBin(<?= $bin['bin_id'] ?>, '<?= htmlspecialchars(addslashes($bin['bin_name'])) ?>')" title="Remove Bin Node">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Bin Modal -->
<div class="modal fade" id="addBinModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-content-premium">
            <div class="modal-header modal-header-premium">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-dumpster me-2 text-emerald"></i>Add Smart Bin</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="add">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">BIN NAME *</label>
                        <input type="text" name="bin_name" class="form-control form-control-premium" placeholder="e.g. Bin 5 - Block C Gate" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">LOCATION/SECTOR *</label>
                        <input type="text" name="location" class="form-control form-control-premium" placeholder="e.g. Sector 4 Campus Garden" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">CAPACITY / EMPTY SENSOR DISTANCE (CM) *</label>
                        <input type="number" name="capacity_cm" class="form-control form-control-premium" value="100" min="10" max="500" required>
                        <div class="form-text text-secondary" style="font-size:0.75rem;">Height of bin in cm. This will represent 0% fill level.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">OPERATIONAL STATUS</label>
                        <select name="status" class="form-select form-control-premium">
                            <option value="Active">Active</option>
                            <option value="Maintenance">Maintenance</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer modal-footer-premium">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-premium-primary"><i class="fa-solid fa-circle-check me-2"></i>Save Node</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Bin Modal -->
<div class="modal fade" id="editBinModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-content-premium">
            <div class="modal-header modal-header-premium">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-pen-to-square me-2 text-warning"></i>Edit Smart Bin</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="bin_id" id="editBinId">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">BIN NAME *</label>
                        <input type="text" name="bin_name" id="editBinName" class="form-control form-control-premium" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">LOCATION/SECTOR *</label>
                        <input type="text" name="location" id="editBinLocation" class="form-control form-control-premium" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">CAPACITY / EMPTY SENSOR DISTANCE (CM) *</label>
                        <input type="number" name="capacity_cm" id="editBinCapacity" class="form-control form-control-premium" min="10" max="500" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">OPERATIONAL STATUS</label>
                        <select name="status" id="editBinStatus" class="form-select form-control-premium">
                            <option value="Active">Active</option>
                            <option value="Maintenance">Maintenance</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer modal-footer-premium">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-premium-primary">Update Node</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Bin Details Modal -->
<div class="modal fade" id="viewBinModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-content-premium">
            <div class="modal-header modal-header-premium">
                <h5 class="modal-title fw-bold text-white"><i class="fa-solid fa-microchip me-2 text-info"></i>Smart Bin Node Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 text-start">
                <div class="text-center mb-3">
                    <i class="fa-solid fa-dumpster text-info fs-1 p-3 bg-info-subtle border border-info-subtle rounded-circle mb-2" style="color: #0dcaf0;"></i>
                    <h5 class="fw-bold text-white mb-0" id="viewBinName">--</h5>
                    <p class="text-secondary small" id="viewBinIdText">Bin ID: #--</p>
                </div>
                <hr class="border-secondary-subtle">
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-secondary">Location:</span>
                    <strong class="text-white" id="viewBinLocation">--</strong>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-secondary">Capacity Distance:</span>
                    <strong class="text-white" id="viewBinCapacity">-- cm</strong>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-secondary">Deployment Status:</span>
                    <span id="viewBinStatus" class="badge">--</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-secondary">Installation Date:</span>
                    <strong class="text-white" id="viewBinCreated">--</strong>
                </div>
            </div>
            <div class="modal-footer modal-footer-premium">
                <button type="button" class="btn btn-outline-secondary w-100" data-bs-dismiss="modal">Close View</button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Bin Modal Confirmation form -->
<div class="modal fade" id="deleteBinModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-content-premium">
            <div class="modal-header modal-header-premium border-0">
                <h5 class="modal-title fw-bold text-danger"><i class="fa-solid fa-triangle-exclamation me-2"></i>Delete Smart Bin</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="bin_id" id="deleteBinId">
                <div class="modal-body p-4 text-center">
                    <i class="fa-solid fa-circle-exclamation text-danger fs-1 mb-3"></i>
                    <p class="m-0">Are you sure you want to permanently delete smart bin node <strong class="text-white" id="deleteBinNameText">--</strong>?</p>
                    <p class="text-danger small mt-2"><i class="fa-solid fa-triangle-exclamation me-1"></i>Warning: This deletes all historical sensor readings, active alerts, and collection logs associated with this node.</p>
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
    // Edit helper
    function editBin(bin) {
        document.getElementById('editBinId').value = bin.bin_id;
        document.getElementById('editBinName').value = bin.bin_name;
        document.getElementById('editBinLocation').value = bin.location;
        document.getElementById('editBinCapacity').value = bin.capacity_cm;
        document.getElementById('editBinStatus').value = bin.status;
        
        new bootstrap.Modal(document.getElementById('editBinModal')).show();
    }
    
    // View helper
    function viewBinDetails(bin) {
        document.getElementById('viewBinName').innerText = bin.bin_name;
        document.getElementById('viewBinIdText').innerText = 'Bin ID: #' + bin.bin_id;
        document.getElementById('viewBinLocation').innerText = bin.location;
        document.getElementById('viewBinCapacity').innerText = bin.capacity_cm + ' cm';
        document.getElementById('viewBinCreated').innerText = bin.created_at;
        
        const statusBadge = document.getElementById('viewBinStatus');
        statusBadge.innerText = bin.status;
        if(bin.status === 'Active') {
            statusBadge.className = 'badge bg-success-subtle text-success border border-success-subtle rounded-5 px-3 py-1';
        } else if(bin.status === 'Maintenance') {
            statusBadge.className = 'badge bg-warning-subtle text-warning border border-warning-subtle rounded-5 px-3 py-1';
        } else {
            statusBadge.className = 'badge bg-danger-subtle text-danger border border-danger-subtle rounded-5 px-3 py-1';
        }
        
        new bootstrap.Modal(document.getElementById('viewBinModal')).show();
    }

    // Delete helper
    function deleteBin(id, name) {
        document.getElementById('deleteBinId').value = id;
        document.getElementById('deleteBinNameText').innerText = name;
        
        new bootstrap.Modal(document.getElementById('deleteBinModal')).show();
    }
</script>

<?php
include_once __DIR__ . '/includes/footer.php';
?>
