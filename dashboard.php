<?php
// dashboard.php
// Main IoT WasteWise Dashboard Home

include_once __DIR__ . '/includes/header.php';

// Fetch list of bins for the dropdown selector
$bins = [];
try {
    $stmt_bins = $pdo->query("SELECT * FROM bins ORDER BY bin_id ASC");
    $bins = $stmt_bins->fetchAll();
} catch (PDOException $e) {
    echo "<div class='alert alert-danger'>Error loading bins list: " . htmlspecialchars($e->getMessage()) . "</div>";
}
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h2 class="fw-bold text-gradient text-white m-0">System Overview</h2>
        <p class="text-secondary m-0">Monitor live telemetry and statistics of municipal smart bins.</p>
    </div>
    
    <!-- Bin Selection Dropdown -->
    <div class="d-flex align-items-center gap-2">
        <label for="binSelector" class="fw-bold text-secondary small text-nowrap"><i class="fa-solid fa-satellite-dish me-1"></i>SELECT NODE:</label>
        <select class="form-select border-secondary-subtle bg-dark-subtle fw-semibold text-emerald rounded-3" id="binSelector" style="background-color: var(--bg-secondary); border: 1px solid var(--border-color); width: 250px;">
            <?php foreach ($bins as $bin): ?>
                <option value="<?= $bin['bin_id'] ?>"><?= htmlspecialchars($bin['bin_name']) ?> (<?= htmlspecialchars($bin['status']) ?>)</option>
            <?php endforeach; ?>
        </select>
        <a href="api/simulate.php" target="_blank" class="btn btn-outline-warning" title="Open ESP32 Sensor Simulator"><i class="fa-solid fa-bolt"></i> Sim</a>
    </div>
</div>

<?php if (empty($bins)): ?>
    <div class="alert alert-warning border-warning-subtle bg-warning-subtle text-warning-emphasis p-4 rounded-3 text-center">
        <i class="fa-solid fa-circle-exclamation fs-1 mb-3"></i>
        <h4 class="fw-bold">No Smart Bins Registered</h4>
        <p class="mb-3">To begin displaying telemetry readings, you must first register a smart bin node in the database.</p>
        <a href="bins.php" class="btn btn-warning px-4"><i class="fa-solid fa-plus me-2"></i>Register Bin</a>
    </div>
<?php else: ?>
    <!-- Top Telemetry Row -->
    <div class="row g-3 mb-4">
        <!-- 1. Fill Level Percent Card -->
        <div class="col-md-4 col-xl-2.4 col-sm-6">
            <div class="card card-glass stat-card stat-card-emerald p-4">
                <div class="stat-icon"><i class="fa-solid fa-trash-arrow-up"></i></div>
                <div class="card-title-premium mb-1">Fill Level</div>
                <h2 class="fw-bold m-0 text-white" id="valFillLevel">--%</h2>
                <div class="small text-secondary mt-1">Ultrasonic Rate</div>
            </div>
        </div>
        
        <!-- 2. Sensor Distance Card -->
        <div class="col-md-4 col-xl-2.4 col-sm-6">
            <div class="card card-glass stat-card stat-card-info p-4">
                <div class="stat-icon"><i class="fa-solid fa-ruler-vertical"></i></div>
                <div class="card-title-premium mb-1">Distance</div>
                <h2 class="fw-bold m-0 text-white" id="valDistance">-- cm</h2>
                <div class="small text-secondary mt-1">Sensor Value</div>
            </div>
        </div>
        
        <!-- 3. Temperature Card -->
        <div class="col-md-4 col-xl-2.4 col-sm-6">
            <div class="card card-glass stat-card stat-card-amber p-4">
                <div class="stat-icon"><i class="fa-solid fa-temperature-half"></i></div>
                <div class="card-title-premium mb-1">Temperature</div>
                <h2 class="fw-bold m-0 text-white" id="valTemp">-- °C</h2>
                <div class="small text-secondary mt-1">DHT11 Core</div>
            </div>
        </div>
        
        <!-- 4. Humidity Card -->
        <div class="col-md-4 col-xl-2.4 col-sm-6">
            <div class="card card-glass stat-card stat-card-info p-4">
                <div class="stat-icon"><i class="fa-solid fa-droplet"></i></div>
                <div class="card-title-premium mb-1">Humidity</div>
                <h2 class="fw-bold m-0 text-white" id="valHumidity">-- %</h2>
                <div class="small text-secondary mt-1">Air Moisture</div>
            </div>
        </div>
        
        <!-- 5. Air Quality (Gas Level) Card -->
        <div class="col-md-4 col-xl-2.4 col-sm-6">
            <div class="card card-glass stat-card stat-card-purple p-4">
                <div class="stat-icon"><i class="fa-solid fa-wind"></i></div>
                <div class="card-title-premium mb-1">Gas Level</div>
                <h2 class="fw-bold m-0 text-white" id="valGas">-- PPM</h2>
                <div class="small text-secondary mt-1">MQ135 Gas</div>
            </div>
        </div>
    </div>

    <!-- Live Graphic & Info Row -->
    <div class="row g-4 mb-4">
        <!-- Smart Bin Graphic Visualization -->
        <div class="col-xl-4 col-md-5">
            <div class="card card-glass p-4 h-100 text-center">
                <h5 class="fw-bold mb-3 text-start"><i class="fa-solid fa-cubes-stacked text-emerald me-2"></i>Status Logic</h5>
                <hr class="mt-0 mb-4 border-secondary-subtle">
                
                <div class="d-flex align-items-center justify-content-center gap-4 py-3">
                    <div class="bin-graphic-container">
                        <div class="bin-graphic-fill" id="binFillGraphic" style="height: 0%; background-color: #10b981;"></div>
                    </div>
                    
                    <div class="text-start">
                        <span id="binStatusBadge" class="badge badge-premium badge-empty mb-2">--</span>
                        <h5 class="fw-bold text-white mb-0" id="currentBinTitle">--</h5>
                        <p class="text-secondary small mb-2" id="currentBinLocation">--</p>
                        <span class="badge bg-secondary-subtle text-secondary-emphasis rounded-3 px-2 py-1 small" style="font-size:0.75rem;"><i class="fa-solid fa-microchip me-1"></i>Node Enabled</span>
                    </div>
                </div>
                
                <div class="mt-4 p-3 border border-secondary-subtle rounded-3 text-start bg-dark-subtle" style="background-color: rgba(0,0,0,0.15);">
                    <div class="d-flex justify-content-between mb-1 small">
                        <span class="text-secondary">Full Level Trigger:</span>
                        <span class="fw-bold text-danger">&ge; 80%</span>
                    </div>
                    <div class="d-flex justify-content-between mb-1 small">
                        <span class="text-secondary">Gas Alert Trigger:</span>
                        <span class="fw-bold text-warning">&ge; 500 PPM</span>
                    </div>
                    <div class="d-flex justify-content-between small">
                        <span class="text-secondary">Network Interval:</span>
                        <span class="fw-bold text-info">3.0 Secs AJAX</span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Live History Charts Section -->
        <div class="col-xl-8 col-md-7">
            <div class="card card-glass p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold m-0"><i class="fa-solid fa-chart-line text-emerald me-2"></i>Fill Level History</h5>
                    <span class="text-secondary small" id="valLastUpdated">Last reading: --</span>
                </div>
                <div class="chart-container" style="position: relative; height: 215px;">
                    <canvas id="fillHistoryChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Secondary Charts Row -->
    <div class="row g-4 mb-4">
        <!-- Temperature Chart -->
        <div class="col-md-4">
            <div class="card card-glass p-4">
                <h5 class="fw-bold mb-3"><i class="fa-solid fa-temperature-empty text-warning me-2"></i>DHT11 Temperature</h5>
                <div class="chart-container" style="position: relative; height: 180px;">
                    <canvas id="tempHistoryChart"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Humidity Chart -->
        <div class="col-md-4">
            <div class="card card-glass p-4">
                <h5 class="fw-bold mb-3"><i class="fa-solid fa-droplet text-info me-2"></i>DHT11 Humidity</h5>
                <div class="chart-container" style="position: relative; height: 180px;">
                    <canvas id="humHistoryChart"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Gas Level Chart -->
        <div class="col-md-4">
            <div class="card card-glass p-4">
                <h5 class="fw-bold mb-3"><i class="fa-solid fa-smog text-purple me-2"></i>MQ135 Gas PPM</h5>
                <div class="chart-container" style="position: relative; height: 180px;">
                    <canvas id="gasHistoryChart"></canvas>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Chart.js CDN inclusion -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<!-- Dashboard JS -->
<script src="assets/js/dashboard.js"></script>

<?php
include_once __DIR__ . '/includes/footer.php';
?>
