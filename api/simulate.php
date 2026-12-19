<?php
// api/simulate.php
// Interactive IoT sensor simulator for demonstration and testing

require_once __DIR__ . '/../config/db.php';

// Fetch bins for selection
$bins = [];
try {
    $stmt_bins = $pdo->query("SELECT * FROM bins ORDER BY bin_id ASC");
    $bins = $stmt_bins->fetchAll();
} catch (PDOException $e) {
    // Fail silently
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WasteWise - ESP32 Hardware Simulator</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body {
            background: radial-gradient(circle at center, #0f172a, #020617);
            color: #f8fafc;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }
        .simulator-card {
            background: rgba(15, 23, 42, 0.65);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 1.5rem;
            box-shadow: 0 20px 40px rgba(0,0,0,0.5);
            max-width: 850px;
            width: 100%;
        }
        .header-gradient {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            padding: 2rem;
            border-top-left-radius: 1.5rem;
            border-top-right-radius: 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        .console-box {
            background-color: #020617;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 0.5rem;
            font-family: 'Courier New', Courier, monospace;
            height: 200px;
            overflow-y: auto;
            font-size: 0.85rem;
            padding: 1rem;
            color: #10b981;
        }
    </style>
</head>
<body>
    <div class="container p-4">
        <div class="simulator-card">
            <div class="header-gradient text-white d-flex justify-content-between align-items-center">
                <div>
                    <h3 class="fw-bold m-0"><i class="fa-solid fa-microchip me-2"></i>ESP32 Node Simulator</h3>
                    <p class="m-0 text-white-50 small">Simulate sensor data feeds sent to the WasteWise PHP API</p>
                </div>
                <a href="../dashboard.php" class="btn btn-dark btn-sm"><i class="fa-solid fa-gauge me-2"></i>Go to Dashboard</a>
            </div>
            
            <div class="p-4 p-md-5">
                <div class="row g-4">
                    <!-- Sliders & Inputs -->
                    <div class="col-lg-6">
                        <h5 class="fw-bold text-white mb-3"><i class="fa-solid fa-sliders text-warning me-2"></i>Adjust Sensor Inputs</h5>
                        <form id="simulatorForm">
                            <!-- Target Bin -->
                            <div class="mb-3">
                                <label class="form-label text-secondary small fw-bold">SELECT BIN NODE</label>
                                <select class="form-select form-control-premium" name="bin_id" id="simBinId">
                                    <?php foreach ($bins as $bin): ?>
                                        <option value="<?= $bin['bin_id'] ?>"><?= htmlspecialchars($bin['bin_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <!-- Fill Level -->
                            <div class="mb-3">
                                <div class="d-flex justify-content-between">
                                    <label class="form-label text-secondary small fw-bold">FILL LEVEL (%)</label>
                                    <span id="lblFillLevel" class="text-warning fw-bold">50%</span>
                                </div>
                                <input type="range" class="form-range" min="0" max="100" value="50" id="simFillLevel" name="fill_level">
                            </div>
                            
                            <!-- Gas PPM -->
                            <div class="mb-3">
                                <div class="d-flex justify-content-between">
                                    <label class="form-label text-secondary small fw-bold">GAS LEVEL (MQ135 PPM)</label>
                                    <span id="lblGasPPM" class="text-warning fw-bold">250 PPM</span>
                                </div>
                                <input type="range" class="form-range" min="50" max="800" value="250" id="simGasPPM" name="gas_ppm">
                            </div>
                            
                            <!-- Temperature -->
                            <div class="mb-3">
                                <div class="d-flex justify-content-between">
                                    <label class="form-label text-secondary small fw-bold">TEMPERATURE (DHT11 °C)</label>
                                    <span id="lblTemp" class="text-warning fw-bold">26.0 °C</span>
                                </div>
                                <input type="range" class="form-range" min="10" max="50" step="0.5" value="26.0" id="simTemp" name="temperature">
                            </div>
                            
                            <!-- Humidity -->
                            <div class="mb-4">
                                <div class="d-flex justify-content-between">
                                    <label class="form-label text-secondary small fw-bold">HUMIDITY (DHT11 %)</label>
                                    <span id="lblHumidity" class="text-warning fw-bold">65.0 %</span>
                                </div>
                                <input type="range" class="form-range" min="20" max="95" step="0.5" value="65.0" id="simHumidity" name="humidity">
                            </div>

                            <input type="hidden" name="api_key" value="wastewise_secure_key">
                            
                            <div class="row g-2">
                                <div class="col-6">
                                    <button type="button" class="btn btn-outline-warning w-100" id="btnRandomize"><i class="fa-solid fa-shuffle me-2"></i>Randomize</button>
                                </div>
                                <div class="col-6">
                                    <button type="submit" class="btn btn-warning w-100 fw-bold text-dark" id="btnSend"><i class="fa-solid fa-paper-plane me-2"></i>Send Packet</button>
                                </div>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Serial Monitor Console -->
                    <div class="col-lg-6 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold text-white m-0"><i class="fa-solid fa-terminal text-success me-2"></i>API Serial Console</h5>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input" type="checkbox" role="switch" id="autoSimSwitch">
                                <label class="form-check-label text-secondary small fw-bold" for="autoSimSwitch">AUTO SEND (3s)</label>
                            </div>
                        </div>
                        
                        <div class="console-box flex-grow-1" id="serialConsole">
                            [SYSTEM] WasteWise Serial Simulator started...
                            [SYSTEM] Ready to send packets to: api/post_data.php
                        </div>
                        
                        <button type="button" class="btn btn-outline-secondary btn-sm mt-2 align-self-end" id="btnClearConsole"><i class="fa-solid fa-trash-can me-1"></i>Clear Logs</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const sliders = [
                { input: 'simFillLevel', label: 'lblFillLevel', suffix: '%' },
                { input: 'simGasPPM', label: 'lblGasPPM', suffix: ' PPM' },
                { input: 'simTemp', label: 'lblTemp', suffix: ' °C' },
                { input: 'simHumidity', label: 'lblHumidity', suffix: ' %' }
            ];

            // Sync Slider text values
            sliders.forEach(slider => {
                const elInput = document.getElementById(slider.input);
                const elLabel = document.getElementById(slider.label);
                elInput.addEventListener('input', (e) => {
                    elLabel.innerText = e.target.value + slider.suffix;
                });
            });

            // Console helpers
            const consoleBox = document.getElementById('serialConsole');
            function logToConsole(message, type = 'info') {
                const timestamp = new Date().toLocaleTimeString();
                let colorClass = '#10b981'; // green
                if (type === 'error') colorClass = '#ef4444'; // red
                if (type === 'warn') colorClass = '#f59e0b'; // orange
                if (type === 'sys') colorClass = '#3b82f6'; // blue
                
                consoleBox.innerHTML += `<div style="color: ${colorClass};">[${timestamp}] ${message}</div>`;
                consoleBox.scrollTop = consoleBox.scrollHeight;
            }

            document.getElementById('btnClearConsole').addEventListener('click', () => {
                consoleBox.innerHTML = '<div style="color: #3b82f6;">[SYSTEM] Console cleared.</div>';
            });

            // Randomize inputs
            document.getElementById('btnRandomize').addEventListener('click', () => {
                document.getElementById('simFillLevel').value = Math.floor(Math.random() * 100);
                document.getElementById('simGasPPM').value = Math.floor(Math.random() * 700) + 50;
                document.getElementById('simTemp').value = (Math.random() * 25 + 15).toFixed(1);
                document.getElementById('simHumidity').value = (Math.random() * 60 + 30).toFixed(1);

                // Trigger inputs change event to update labels
                sliders.forEach(slider => {
                    const elInput = document.getElementById(slider.input);
                    elInput.dispatchEvent(new Event('input'));
                });
                
                logToConsole("Randomized sensor controls.", "sys");
            });

            // Send packet via AJAX
            const form = document.getElementById('simulatorForm');
            form.addEventListener('submit', (e) => {
                if (e) e.preventDefault();
                
                const formData = new FormData(form);
                logToConsole(`Sending HTTP POST payload: bin_id=${formData.get('bin_id')}, fill_level=${formData.get('fill_level')}%, gas=${formData.get('gas_ppm')} PPM...`, "sys");

                fetch('post_data.php', {
                    method: 'POST',
                    body: formData
                })
                .then(res => {
                    if (!res.ok) {
                        throw new Error(`HTTP ${res.status}`);
                    }
                    return res.json();
                })
                .then(data => {
                    if (data.status === 'success') {
                        logToConsole(`SUCCESS: Telemetry logged! Reading ID: ${data.data.reading_id}.`, 'info');
                        if (data.data.alerts_triggered.length > 0) {
                            logToConsole(`WARNING: ALERTS TRIGGERED: ${data.data.alerts_triggered.join(', ')}`, 'warn');
                        }
                    } else {
                        logToConsole(`ERROR: ${data.message}`, 'error');
                    }
                })
                .catch(err => {
                    logToConsole(`API Error: ${err.message}`, 'error');
                });
            });

            // Auto-Simulate Interval
            let autoInterval = null;
            document.getElementById('autoSimSwitch').addEventListener('change', (e) => {
                if (e.target.checked) {
                    logToConsole("Auto-Simulate mode enabled. Sending readings every 3s...", "warn");
                    autoInterval = setInterval(() => {
                        // Fluctuate inputs slightly for organic chart movements
                        const fill = document.getElementById('simFillLevel');
                        let currentFill = parseInt(fill.value);
                        currentFill += Math.floor(Math.random() * 11) - 5; // +/- 5%
                        fill.value = Math.max(0, minVal = Math.min(100, currentFill));

                        const gas = document.getElementById('simGasPPM');
                        let currentGas = parseInt(gas.value);
                        currentGas += Math.floor(Math.random() * 31) - 15; // +/- 15 PPM
                        gas.value = Math.max(50, Math.min(800, currentGas));

                        const temp = document.getElementById('simTemp');
                        let currentTemp = parseFloat(temp.value);
                        currentTemp += (Math.random() * 1.0 - 0.5);
                        temp.value = currentTemp.toFixed(1);

                        const hum = document.getElementById('simHumidity');
                        let currentHum = parseFloat(hum.value);
                        currentHum += (Math.random() * 2.0 - 1.0);
                        hum.value = currentHum.toFixed(1);

                        // Update sliders label display
                        sliders.forEach(slider => {
                            const elInput = document.getElementById(slider.input);
                            elInput.dispatchEvent(new Event('input'));
                        });

                        // Submit form programmatically
                        document.getElementById('btnSend').click();
                    }, 3000);
                } else {
                    logToConsole("Auto-Simulate mode disabled.", "warn");
                    clearInterval(autoInterval);
                    autoInterval = null;
                }
            });
        });
    </script>
</body>
</html>
