// assets/js/dashboard.js
// Live Telemetry dashboard controller: AJAX polling & Chart.js rendering

let fillChart = null;
let tempChart = null;
let humChart = null;
let gasChart = null;
let currentBinId = null;
let pollingInterval = null;

// Initialize all charts with clean styling
function initCharts() {
    const ctxFill = document.getElementById('fillHistoryChart').getContext('2d');
    const ctxTemp = document.getElementById('tempHistoryChart').getContext('2d');
    const ctxHum = document.getElementById('humHistoryChart').getContext('2d');
    const ctxGas = document.getElementById('gasHistoryChart').getContext('2d');

    // Chart styles & common options
    const chartOptions = (yLabel) => ({
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false }
        },
        scales: {
            x: {
                grid: { display: false },
                ticks: { color: '#94a3b8', font: { family: 'Outfit' } }
            },
            y: {
                grid: { color: 'rgba(148, 163, 184, 0.1)' },
                ticks: { color: '#94a3b8', font: { family: 'Outfit' } },
                title: { display: true, text: yLabel, color: '#94a3b8', font: { family: 'Outfit', weight: 'bold' } }
            }
        }
    });

    // Create Fill Chart
    fillChart = new Chart(ctxFill, {
        type: 'line',
        data: { labels: [], datasets: [{ label: 'Fill Level (%)', data: [], borderColor: '#10b981', backgroundColor: 'rgba(16, 185, 129, 0.1)', fill: true, tension: 0.4 }] },
        options: chartOptions('Percentage (%)')
    });

    // Create Temp Chart
    tempChart = new Chart(ctxTemp, {
        type: 'line',
        data: { labels: [], datasets: [{ label: 'Temperature (°C)', data: [], borderColor: '#f59e0b', backgroundColor: 'rgba(245, 158, 11, 0.1)', fill: true, tension: 0.4 }] },
        options: chartOptions('Temperature (°C)')
    });

    // Create Humidity Chart
    humChart = new Chart(ctxHum, {
        type: 'line',
        data: { labels: [], datasets: [{ label: 'Humidity (%)', data: [], borderColor: '#06b6d4', backgroundColor: 'rgba(6, 182, 212, 0.1)', fill: true, tension: 0.4 }] },
        options: chartOptions('Humidity (%)')
    });

    // Create Gas Chart
    gasChart = new Chart(ctxGas, {
        type: 'line',
        data: { labels: [], datasets: [{ label: 'Gas (PPM)', data: [], borderColor: '#a855f7', backgroundColor: 'rgba(168, 85, 247, 0.1)', fill: true, tension: 0.4 }] },
        options: chartOptions('Gas Level (PPM)')
    });
}

// Fetch live data and update UI
function updateDashboard() {
    if (!currentBinId) return;

    fetch(`api/get_live_data.php?bin_id=${currentBinId}`)
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                const latest = data.latest;
                const bin = data.bin;
                const history = data.history;

                // 1. Update Header / Meta Information
                document.getElementById('currentBinTitle').innerText = bin.bin_name;
                document.getElementById('currentBinLocation').innerText = bin.location;
                
                // 2. Update Stats Cards (Numbers)
                document.getElementById('valFillLevel').innerText = latest.fill_level + '%';
                document.getElementById('valDistance').innerText = latest.fill_cm + ' cm';
                document.getElementById('valTemp').innerText = parseFloat(latest.temperature).toFixed(1) + ' °C';
                document.getElementById('valHumidity').innerText = parseFloat(latest.humidity).toFixed(1) + ' %';
                document.getElementById('valGas').innerText = latest.gas_ppm + ' PPM';
                document.getElementById('valLastUpdated').innerText = 'Last reading: ' + latest.created_at;

                // 3. Smart Bin Status Logic & Graphics
                const statusBadge = document.getElementById('binStatusBadge');
                const fillGraphic = document.getElementById('binFillGraphic');
                const fillPercent = latest.fill_level;
                
                // Set graphic height
                fillGraphic.style.height = fillPercent + '%';

                if (fillPercent >= 80) {
                    statusBadge.innerText = 'BIN FULL';
                    statusBadge.className = 'badge badge-premium badge-full';
                    fillGraphic.style.backgroundColor = '#f43f5e'; // Red
                } else if (fillPercent >= 50) {
                    statusBadge.innerText = 'HALF FULL';
                    statusBadge.className = 'badge badge-premium badge-half';
                    fillGraphic.style.backgroundColor = '#f59e0b'; // Orange
                } else {
                    statusBadge.innerText = 'EMPTY';
                    statusBadge.className = 'badge badge-premium badge-empty';
                    fillGraphic.style.backgroundColor = '#10b981'; // Green
                }

                // 4. Update Charts
                const labels = history.map(item => {
                    const date = new Date(item.created_at);
                    return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
                });

                // Update datasets
                fillChart.data.labels = labels;
                fillChart.data.datasets[0].data = history.map(item => item.fill_level);
                fillChart.update();

                tempChart.data.labels = labels;
                tempChart.data.datasets[0].data = history.map(item => item.temperature);
                tempChart.update();

                humChart.data.labels = labels;
                humChart.data.datasets[0].data = history.map(item => item.humidity);
                humChart.update();

                gasChart.data.labels = labels;
                gasChart.data.datasets[0].data = history.map(item => item.gas_ppm);
                gasChart.update();

                // 5. Update global notifications badges in layout
                updateSystemBadges(data.system);
            } else {
                console.error('API Error:', data.message);
            }
        })
        .catch(err => console.error('Fetch error:', err));
}

// Keep the global alerts and complaints count badges updated dynamically
function updateSystemBadges(system) {
    // Top nav alerts badge
    const navAlertsBadge = document.querySelector('#navbar .hover-emerald .badge');
    if (navAlertsBadge) {
        if (system.alerts_count > 0) {
            navAlertsBadge.innerText = system.alerts_count;
            navAlertsBadge.style.display = 'inline-block';
        } else {
            navAlertsBadge.style.display = 'none';
        }
    }
    
    // Sidebar alerts badge
    const sidebarAlertsBadge = document.querySelector('#sidebar a[href="alerts.php"] .badge');
    if (sidebarAlertsBadge) {
        if (system.alerts_count > 0) {
            sidebarAlertsBadge.innerText = system.alerts_count;
            sidebarAlertsBadge.style.display = 'inline-block';
        } else {
            sidebarAlertsBadge.style.display = 'none';
        }
    }

    // Sidebar complaints badge
    const sidebarComplaintsBadge = document.querySelector('#sidebar a[href="complaints.php"] .badge');
    if (sidebarComplaintsBadge) {
        if (system.complaints_count > 0) {
            sidebarComplaintsBadge.innerText = system.complaints_count;
            sidebarComplaintsBadge.style.display = 'inline-block';
        } else {
            sidebarComplaintsBadge.style.display = 'none';
        }
    }
}

// Setup listeners
document.addEventListener('DOMContentLoaded', () => {
    initCharts();

    const binSelect = document.getElementById('binSelector');
    if (binSelect) {
        currentBinId = binSelect.value;
        updateDashboard();

        // Change bin handler
        binSelect.addEventListener('change', (e) => {
            currentBinId = e.target.value;
            // Clear current charts data for a cleaner transition feel
            [fillChart, tempChart, humChart, gasChart].forEach(chart => {
                chart.data.labels = [];
                chart.data.datasets[0].data = [];
                chart.update();
            });
            updateDashboard();
        });
    }

    // Set polling interval: 3 seconds
    pollingInterval = setInterval(updateDashboard, 3000);
});
