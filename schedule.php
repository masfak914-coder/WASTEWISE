<?php
// schedule.php
// Garbage Collection Schedules - CRUD management

include_once __DIR__ . '/includes/header.php';

$message = '';
$message_type = 'success';

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        
        try {
            if ($action === 'add') {
                $bin_id = intval($_POST['bin_id'] ?? 0);
                $collector = trim($_POST['collector_name'] ?? '');
                $scheduled_time = trim($_POST['scheduled_time'] ?? '');
                $status = trim($_POST['status'] ?? 'Scheduled');
                $notes = trim($_POST['notes'] ?? '');
                
                if ($bin_id <= 0 || empty($collector) || empty($scheduled_time)) {
                    throw new Exception("Please fill in all required fields (Bin, Collector, Time).");
                }
                
                $stmt = $pdo->prepare("
                    INSERT INTO collection_schedule (bin_id, scheduled_time, collector_name, status, notes) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([$bin_id, $scheduled_time, $collector, $status, $notes]);
                $message = "Collection schedule successfully created.";
                $message_type = "success";
            }
            elseif ($action === 'edit') {
                $id = intval($_POST['schedule_id'] ?? 0);
                $bin_id = intval($_POST['bin_id'] ?? 0);
                $collector = trim($_POST['collector_name'] ?? '');
                $scheduled_time = trim($_POST['scheduled_time'] ?? '');
                $status = trim($_POST['status'] ?? 'Scheduled');
                $notes = trim($_POST['notes'] ?? '');
                
                if ($id <= 0 || $bin_id <= 0 || empty($collector) || empty($scheduled_time)) {
                    throw new Exception("Invalid data for schedule update.");
                }
                
                $stmt = $pdo->prepare("
                    UPDATE collection_schedule 
                    SET bin_id = ?, scheduled_time = ?, collector_name = ?, status = ?, notes = ? 
                    WHERE schedule_id = ?
                ");
                $stmt->execute([$bin_id, $scheduled_time, $collector, $status, $notes, $id]);
                $message = "Collection schedule successfully updated.";
                $message_type = "success";
            }
            elseif ($action === 'delete') {
                $id = intval($_POST['schedule_id'] ?? 0);
                if ($id <= 0) {
                    throw new Exception("Invalid Schedule ID.");
                }
                
                $stmt = $pdo->prepare("DELETE FROM collection_schedule WHERE schedule_id = ?");
                $stmt->execute([$id]);
                $message = "Schedule successfully deleted.";
                $message_type = "success";
            }
        } catch (Exception $e) {
            $message = "Error: " . $e->getMessage();
            $message_type = "danger";
        }
    }
}

// Fetch list of bins for dropdown selectors
$bins = [];
try {
    $bins = $pdo->query("SELECT bin_id, bin_name, location FROM bins ORDER BY bin_name ASC")->fetchAll();
} catch (PDOException $e) {
    // Fail silently
}

// Fetch schedules with search
$search = trim($_GET['search'] ?? '');
$schedules = [];

try {
    $search_query = "";
    $params = [];
    if (!empty($search)) {
        $search_query = "WHERE cs.collector_name LIKE :search OR b.bin_name LIKE :search OR cs.status LIKE :search";
        $params['search'] = "%$search%";
    }
    
    $sql = "
        SELECT cs.*, b.bin_name, b.location 
        FROM collection_schedule cs
        JOIN bins b ON cs.bin_id = b.bin_id
        $search_query
        ORDER BY cs.scheduled_time ASC
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $schedules = $stmt->fetchAll();
    
} catch (PDOException $e) {
    echo "<div class='alert alert-danger'>Query failed: " . htmlspecialchars($e->getMessage()) . "</div>";
    exit;
}
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h2 class="fw-bold text-white m-0">Collection Schedule</h2>
        <p class="text-secondary m-0">Schedule and dispatch garbage collection teams to bin sites.</p>
    </div>
    
    <div class="d-flex gap-2">
        <form method="GET" class="input-group" style="width: 250px;">
            <input type="text" name="search" class="form-control form-control-premium" placeholder="Search collector or bin..." value="<?= htmlspecialchars($search) ?>">
            <button type="submit" class="btn btn-outline-secondary"><i class="fa-solid fa-magnifying-glass"></i></button>
        </form>
        <button class="btn btn-premium-primary" data-bs-toggle="modal" data-bs-target="#addScheduleModal">
            <i class="fa-solid fa-calendar-plus me-2"></i>Create Schedule
        </button>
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
                    <th>Bin Site</th>
                    <th>Scheduled Date/Time</th>
                    <th>Collector Name</th>
                    <th>Status</th>
                    <th>Notes</th>
                    <th class="text-end" style="width: 180px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($schedules)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-secondary py-5">
                            <i class="fa-solid fa-calendar-xmark fs-2 mb-2 d-block"></i>
                            No schedules defined.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($schedules as $sched): ?>
                        <tr>
                            <td class="fw-bold">#<?= $sched['schedule_id'] ?></td>
                            <td>
                                <strong class="text-white"><?= htmlspecialchars($sched['bin_name']) ?></strong>
                                <span class="text-secondary small d-block" style="font-size:0.75rem;">Location: <?= htmlspecialchars($sched['location']) ?></span>
                            </td>
                            <td class="text-info fw-semibold"><?= date('Y-m-d H:i', strtotime($sched['scheduled_time'])) ?></td>
                            <td class="text-white"><?= htmlspecialchars($sched['collector_name']) ?></td>
                            <td>
                                <?php if ($sched['status'] === 'Scheduled'): ?>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-5 px-3 py-1">Scheduled</span>
                                <?php elseif ($sched['status'] === 'Completed'): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-5 px-3 py-1">Completed</span>
                                <?php else: ?>
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-5 px-3 py-1">Cancelled</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($sched['notes'])): ?>
                                    <button class="btn btn-sm btn-link text-emerald p-0 text-decoration-none" onclick="viewNotes('<?= htmlspecialchars(addslashes($sched['notes'])) ?>')">
                                        <i class="fa-solid fa-comment-dots me-1"></i>View Notes
                                    </button>
                                <?php else: ?>
                                    <span class="text-secondary small">None</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="btn-group gap-1">
                                    <button class="btn btn-sm btn-outline-warning" onclick="editSchedule(<?= htmlspecialchars(json_encode($sched)) ?>)" title="Edit Schedule">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger" onclick="deleteSchedule(<?= $sched['schedule_id'] ?>)" title="Delete Schedule">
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

<!-- Add Schedule Modal -->
<div class="modal fade" id="addScheduleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-content-premium">
            <div class="modal-header modal-header-premium">
                <h5 class="modal-title fw-bold text-white"><i class="fa-solid fa-calendar-plus me-2 text-emerald"></i>Create Schedule</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="add">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">SELECT TARGET BIN *</label>
                        <select name="bin_id" class="form-select form-control-premium" required>
                            <option value="">-- Choose Bin --</option>
                            <?php foreach ($bins as $bin): ?>
                                <option value="<?= $bin['bin_id'] ?>"><?= htmlspecialchars($bin['bin_name']) ?> (<?= htmlspecialchars($bin['location']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">COLLECTOR OFFICER NAME *</label>
                        <input type="text" name="collector_name" class="form-control form-control-premium" placeholder="e.g. Marcus Vance" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">SCHEDULED DATE & TIME *</label>
                        <input type="datetime-local" name="scheduled_time" class="form-control form-control-premium" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">OPERATIONAL STATUS</label>
                        <select name="status" class="form-select form-control-premium">
                            <option value="Scheduled">Scheduled</option>
                            <option value="Completed">Completed</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">SPECIAL DISPATCH NOTES</label>
                        <textarea name="notes" class="form-control form-control-premium" rows="3" placeholder="e.g. Check for chemical or electronic waste reports..."></textarea>
                    </div>
                </div>
                <div class="modal-footer modal-footer-premium">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-premium-primary"><i class="fa-solid fa-circle-check me-2"></i>Create Task</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Schedule Modal -->
<div class="modal fade" id="editScheduleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-content-premium">
            <div class="modal-header modal-header-premium">
                <h5 class="modal-title fw-bold text-white"><i class="fa-solid fa-pen-to-square me-2 text-warning"></i>Modify Schedule</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="schedule_id" id="editSchedId">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">TARGET BIN NODE *</label>
                        <select name="bin_id" id="editSchedBinId" class="form-select form-control-premium" required>
                            <?php foreach ($bins as $bin): ?>
                                <option value="<?= $bin['bin_id'] ?>"><?= htmlspecialchars($bin['bin_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">COLLECTOR OFFICER NAME *</label>
                        <input type="text" name="collector_name" id="editSchedCollector" class="form-control form-control-premium" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">SCHEDULED DATE & TIME *</label>
                        <input type="datetime-local" name="scheduled_time" id="editSchedTime" class="form-control form-control-premium" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">OPERATIONAL STATUS</label>
                        <select name="status" id="editSchedStatus" class="form-select form-control-premium">
                            <option value="Scheduled">Scheduled</option>
                            <option value="Completed">Completed</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">SPECIAL DISPATCH NOTES</label>
                        <textarea name="notes" id="editSchedNotes" class="form-control form-control-premium" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer modal-footer-premium">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-premium-primary">Update Schedule</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Notes Modal -->
<div class="modal fade" id="viewNotesModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-content-premium">
            <div class="modal-header modal-header-premium border-0">
                <h5 class="modal-title fw-bold text-white"><i class="fa-solid fa-comment-dots text-info me-2"></i>Schedule Notes</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 text-start">
                <div class="p-3 border border-secondary-subtle rounded-3 text-secondary bg-dark-subtle small" id="notesContentText" style="white-space: pre-wrap; background-color: rgba(0,0,0,0.1);">
                    --
                </div>
            </div>
            <div class="modal-footer modal-footer-premium border-0">
                <button type="button" class="btn btn-outline-secondary w-100" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Schedule Confirmation Modal -->
<div class="modal fade" id="deleteScheduleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-content-premium border-0">
            <div class="modal-header modal-header-premium border-0">
                <h5 class="modal-title fw-bold text-danger"><i class="fa-solid fa-triangle-exclamation me-2"></i>Delete Schedule</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="schedule_id" id="deleteSchedId">
                <div class="modal-body p-4 text-center">
                    <i class="fa-solid fa-calendar-xmark text-danger fs-1 mb-3"></i>
                    <p class="m-0">Are you sure you want to permanently delete schedule log <strong class="text-white" id="deleteSchedIdText">#--</strong>?</p>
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
    function viewNotes(notes) {
        document.getElementById('notesContentText').innerText = notes;
        new bootstrap.Modal(document.getElementById('viewNotesModal')).show();
    }

    function editSchedule(sched) {
        document.getElementById('editSchedId').value = sched.schedule_id;
        document.getElementById('editSchedBinId').value = sched.bin_id;
        document.getElementById('editSchedCollector').value = sched.collector_name;
        
        // Format scheduled_time to fit datetime-local input format (YYYY-MM-DDTHH:MM)
        const dateObj = new Date(sched.scheduled_time);
        const yyyy = dateObj.getFullYear();
        const mm = String(dateObj.getMonth() + 1).padStart(2, '0');
        const dd = String(dateObj.getDate()).padStart(2, '0');
        const hh = String(dateObj.getHours()).padStart(2, '0');
        const min = String(dateObj.getMinutes()).padStart(2, '0');
        const formattedDate = `${yyyy}-${mm}-${dd}T${hh}:${min}`;
        
        document.getElementById('editSchedTime').value = formattedDate;
        document.getElementById('editSchedStatus').value = sched.status;
        document.getElementById('editSchedNotes').value = sched.notes || '';
        
        new bootstrap.Modal(document.getElementById('editScheduleModal')).show();
    }

    function deleteSchedule(id) {
        document.getElementById('deleteSchedId').value = id;
        document.getElementById('deleteSchedIdText').innerText = '#' + id;
        
        new bootstrap.Modal(document.getElementById('deleteScheduleModal')).show();
    }
</script>

<?php
include_once __DIR__ . '/includes/footer.php';
?>
