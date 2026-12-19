<?php
// sensor_data.php
// Historical sensor readings list with search, sorting, paging, and export

include_once __DIR__ . '/includes/header.php';

// Sorting configurations
$allowed_columns = [
    'reading_id' => 'r.reading_id',
    'bin_id' => 'r.bin_id',
    'fill_level' => 'r.fill_level',
    'fill_cm' => 'r.fill_cm',
    'gas_ppm' => 'r.gas_ppm',
    'temperature' => 'r.temperature',
    'humidity' => 'r.humidity',
    'created_at' => 'r.created_at'
];

$sort_col = $_GET['sort'] ?? 'created_at';
$sort_order = $_GET['order'] ?? 'DESC';

// Validate sort parameters
if (!array_key_exists($sort_col, $allowed_columns)) {
    $sort_col = 'created_at';
}
$order_sql = ($sort_order === 'ASC') ? 'ASC' : 'DESC';
$sort_sql = $allowed_columns[$sort_col];

// Search configuration
$search = trim($_GET['search'] ?? '');
$search_query = "";
$params = [];

if (!empty($search)) {
    $search_query = "WHERE b.bin_name LIKE :search OR b.location LIKE :search OR r.reading_id = :exact_id";
    $params['search'] = "%$search%";
    $params['exact_id'] = is_numeric($search) ? intval($search) : -1;
}

// Pagination configurations
$limit = 15;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

try {
    // 1. Get total count for paging
    $count_sql = "
        SELECT COUNT(*) 
        FROM sensor_readings r
        JOIN bins b ON r.bin_id = b.bin_id
        $search_query
    ";
    $stmt_count = $pdo->prepare($count_sql);
    $stmt_count->execute($params);
    $total_readings = $stmt_count->fetchColumn();
    $total_pages = ceil($total_readings / $limit);
    
    // 2. Fetch paginated records
    $data_sql = "
        SELECT r.*, b.bin_name, b.location 
        FROM sensor_readings r
        JOIN bins b ON r.bin_id = b.bin_id
        $search_query
        ORDER BY $sort_sql $order_sql
        LIMIT $limit OFFSET $offset
    ";
    
    $stmt_data = $pdo->prepare($data_sql);
    $stmt_data->execute($params);
    $readings = $stmt_data->fetchAll();
    
} catch (PDOException $e) {
    echo "<div class='alert alert-danger'>Database query failure: " . htmlspecialchars($e->getMessage()) . "</div>";
    exit;
}

// Helper function to build toggle sort URLs
function getSortUrl($column, $current_col, $current_order) {
    $new_order = ($current_col === $column && $current_order === 'DESC') ? 'ASC' : 'DESC';
    $query_params = $_GET;
    $query_params['sort'] = $column;
    $query_params['order'] = $new_order;
    return '?' . http_build_query($query_params);
}
?>

<div class="d-print-none d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h2 class="fw-bold text-white m-0">Live Sensor Logs</h2>
        <p class="text-secondary m-0">Detailed historical data collected from bin sensors.</p>
    </div>
    
    <div class="d-flex flex-wrap gap-2">
        <form method="GET" class="input-group" style="width: 250px;">
            <input type="text" name="search" class="form-control form-control-premium" placeholder="Search by name/id..." value="<?= htmlspecialchars($search) ?>">
            <button type="submit" class="btn btn-outline-secondary"><i class="fa-solid fa-magnifying-glass"></i></button>
        </form>
        
        <button onclick="exportTableToCSV('sensor_logs.csv')" class="btn btn-outline-success">
            <i class="fa-solid fa-file-csv me-2"></i>Export CSV
        </button>
        <button onclick="window.print()" class="btn btn-outline-info">
            <i class="fa-solid fa-file-pdf me-2"></i>Export PDF / Print
        </button>
    </div>
</div>

<!-- Print Header (Hidden in UI) -->
<div class="d-none d-print-block mb-4 text-center">
    <h2 class="fw-bold text-dark">WasteWise Smart Waste Management System</h2>
    <p class="text-secondary">Historical Sensor Readings Report - Generated on <?= date('Y-m-d H:i:s') ?></p>
    <?php if ($search): ?>
        <p class="small">Filtered by: "<?= htmlspecialchars($search) ?>"</p>
    <?php endif; ?>
    <hr>
</div>

<div class="card card-glass p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-premium m-0" id="sensorLogsTable">
            <thead>
                <tr>
                    <th><a href="<?= getSortUrl('reading_id', $sort_col, $sort_order) ?>" class="text-decoration-none text-secondary">Reading ID <?= $sort_col === 'reading_id' ? ($sort_order === 'ASC' ? '▲' : '▼') : '' ?></a></th>
                    <th><a href="<?= getSortUrl('bin_id', $sort_col, $sort_order) ?>" class="text-decoration-none text-secondary">Bin Name/ID <?= $sort_col === 'bin_id' ? ($sort_order === 'ASC' ? '▲' : '▼') : '' ?></a></th>
                    <th><a href="<?= getSortUrl('fill_level', $sort_col, $sort_order) ?>" class="text-decoration-none text-secondary">Fill Level <?= $sort_col === 'fill_level' ? ($sort_order === 'ASC' ? '▲' : '▼') : '' ?></a></th>
                    <th><a href="<?= getSortUrl('fill_cm', $sort_col, $sort_order) ?>" class="text-decoration-none text-secondary">Distance (cm) <?= $sort_col === 'fill_cm' ? ($sort_order === 'ASC' ? '▲' : '▼') : '' ?></a></th>
                    <th><a href="<?= getSortUrl('gas_ppm', $sort_col, $sort_order) ?>" class="text-decoration-none text-secondary">Gas PPM <?= $sort_col === 'gas_ppm' ? ($sort_order === 'ASC' ? '▲' : '▼') : '' ?></a></th>
                    <th><a href="<?= getSortUrl('temperature', $sort_col, $sort_order) ?>" class="text-decoration-none text-secondary">Temp (°C) <?= $sort_col === 'temperature' ? ($sort_order === 'ASC' ? '▲' : '▼') : '' ?></a></th>
                    <th><a href="<?= getSortUrl('humidity', $sort_col, $sort_order) ?>" class="text-decoration-none text-secondary">Humidity (%) <?= $sort_col === 'humidity' ? ($sort_order === 'ASC' ? '▲' : '▼') : '' ?></a></th>
                    <th><a href="<?= getSortUrl('created_at', $sort_col, $sort_order) ?>" class="text-decoration-none text-secondary">Date Time <?= $sort_col === 'created_at' ? ($sort_order === 'ASC' ? '▲' : '▼') : '' ?></a></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($readings)): ?>
                    <tr>
                        <td colspan="8" class="text-center text-secondary py-5">
                            <i class="fa-solid fa-database fs-2 mb-2 d-block"></i>
                            No readings logged.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($readings as $reading): ?>
                        <tr>
                            <td class="fw-semibold">#<?= $reading['reading_id'] ?></td>
                            <td>
                                <strong class="text-white"><?= htmlspecialchars($reading['bin_name']) ?></strong>
                                <span class="text-secondary small d-block" style="font-size:0.75rem;">ID: #<?= $reading['bin_id'] ?> | <?= htmlspecialchars($reading['location']) ?></span>
                            </td>
                            <td>
                                <?php if ($reading['fill_level'] >= 80): ?>
                                    <span class="text-danger fw-bold"><i class="fa-solid fa-triangle-exclamation me-1"></i><?= $reading['fill_level'] ?>%</span>
                                <?php elseif ($reading['fill_level'] >= 50): ?>
                                    <span class="text-warning fw-semibold"><?= $reading['fill_level'] ?>%</span>
                                <?php else: ?>
                                    <span class="text-success fw-medium"><?= $reading['fill_level'] ?>%</span>
                                <?php endif; ?>
                            </td>
                            <td><?= $reading['fill_cm'] ?> cm</td>
                            <td>
                                <?php if ($reading['gas_ppm'] >= 500): ?>
                                    <span class="text-danger fw-bold"><i class="fa-solid fa-biohazard me-1"></i><?= $reading['gas_ppm'] ?></span>
                                <?php else: ?>
                                    <span class="text-white-50"><?= $reading['gas_ppm'] ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-warning"><?= number_format($reading['temperature'], 1) ?> °C</td>
                            <td class="text-info"><?= number_format($reading['humidity'], 1) ?> %</td>
                            <td class="small text-secondary"><?= $reading['created_at'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Pagination Controls -->
<?php if ($total_pages > 1): ?>
    <nav class="d-print-none d-flex justify-content-center mt-4">
        <ul class="pagination pagination-emerald">
            <!-- Previous Button -->
            <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" aria-label="Previous">
                    <span aria-hidden="true">&laquo;</span>
                </a>
            </li>
            
            <!-- Page Numbers -->
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <li class="page-item <?= ($page == $i) ? 'active' : '' ?>">
                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>
            
            <!-- Next Button -->
            <li class="page-item <?= ($page >= $total_pages) ? 'disabled' : '' ?>">
                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" aria-label="Next">
                    <span aria-hidden="true">&raquo;</span>
                </a>
            </li>
        </ul>
    </nav>
<?php endif; ?>

<!-- Client-side CSV Exporter and Print PDF Custom CSS styling -->
<style>
    /* Styling active state pagination */
    .pagination-emerald .page-item.active .page-link {
        background-color: var(--accent-emerald) !important;
        border-color: var(--accent-emerald) !important;
        color: white !important;
    }
    .pagination-emerald .page-link {
        background-color: var(--card-bg);
        border: 1px solid var(--card-border);
        color: var(--text-primary);
        transition: all 0.2s ease;
    }
    .pagination-emerald .page-link:hover {
        background-color: rgba(16, 185, 129, 0.1);
        color: var(--accent-emerald);
    }
    
    @media print {
        #sidebar, #navbar, .d-print-none, .pagination {
            display: none !important;
        }
        #content-wrapper {
            margin-left: 0 !important;
            width: 100% !important;
        }
        body {
            background-color: white !important;
            color: black !important;
        }
        .card-glass {
            background: none !important;
            border: none !important;
            box-shadow: none !important;
        }
        .table-premium {
            border: 1px solid #ddd !important;
            width: 100% !important;
            color: black !important;
        }
        .table-premium th {
            background-color: #f5f5f5 !important;
            color: black !important;
            border-bottom: 2px solid #ddd !important;
        }
        .table-premium td {
            border-bottom: 1px solid #ddd !important;
            color: black !important;
        }
        .text-white {
            color: black !important;
        }
    }
</style>

<script>
    // CSV Exporter
    function exportTableToCSV(filename) {
        const csv = [];
        const rows = document.querySelectorAll("#sensorLogsTable tr");
        
        for (let i = 0; i < rows.length; i++) {
            const row = [], cols = rows[i].querySelectorAll("td, th");
            
            for (let j = 0; j < cols.length; j++) {
                // Clean text content (remove tabs, multi spaces, new lines)
                let cellText = cols[j].innerText.trim();
                cellText = cellText.replace(/\n/g, " ").replace(/\s\s+/g, " ");
                // Escape double quotes
                cellText = cellText.replace(/"/g, '""');
                row.push('"' + cellText + '"');
            }
            csv.push(row.join(","));
        }

        // Download link
        const csvFile = new Blob([csv.join("\n")], { type: "text/csv" });
        const downloadLink = document.createElement("a");
        downloadLink.download = filename;
        downloadLink.href = window.URL.createObjectURL(csvFile);
        downloadLink.style.display = "none";
        document.body.appendChild(downloadLink);
        downloadLink.click();
        document.body.removeChild(downloadLink);
    }
</script>

<?php
include_once __DIR__ . '/includes/footer.php';
?>
