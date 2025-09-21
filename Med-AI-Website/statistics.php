<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is a doctor
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
    header("Location: login.php");
    exit;
}

include 'config.php';

// Get doctor information
$doctor_id = $_SESSION['user_id'];

// Get prediction statistics
$stmt = $conn->prepare("
    SELECT 
        scan_type, 
        prediction_result, 
        COUNT(*) as count,
        AVG(confidence_score) as avg_confidence
    FROM predictions 
    WHERE doctor_id = ? 
    GROUP BY scan_type, prediction_result
");
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$stats_result = $stmt->get_result();

$stats = [
    'lung' => ['benign' => 0, 'malignant' => 0, 'normal' => 0, 'total' => 0, 'confidence' => []],
    'breast' => ['benign' => 0, 'malignant' => 0, 'normal' => 0, 'total' => 0, 'confidence' => []]
];

while ($row = $stats_result->fetch_assoc()) {
    $stats[$row['scan_type']][$row['prediction_result']] = $row['count'];
    $stats[$row['scan_type']]['total'] += $row['count'];
    $stats[$row['scan_type']]['confidence'][$row['prediction_result']] = $row['avg_confidence'];
}

// Get daily statistics for the past 30 days for real-time charts
$stmt = $conn->prepare("
    SELECT 
        DATE(created_at) as date,
        scan_type,
        prediction_result,
        COUNT(*) as count
    FROM predictions 
    WHERE doctor_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY date, scan_type, prediction_result
    ORDER BY date
");
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$daily_result = $stmt->get_result();

$daily_stats = [];

while ($row = $daily_result->fetch_assoc()) {
    if (!isset($daily_stats[$row['date']])) {
        $daily_stats[$row['date']] = [
            'lung' => ['benign' => 0, 'malignant' => 0, 'normal' => 0, 'total' => 0],
            'breast' => ['benign' => 0, 'malignant' => 0, 'normal' => 0, 'total' => 0]
        ];
    }
    
    $daily_stats[$row['date']][$row['scan_type']][$row['prediction_result']] = $row['count'];
    $daily_stats[$row['date']][$row['scan_type']]['total'] += $row['count'];
}

// Fill missing dates with zeros for the past 30 days
$start_date = new DateTime('-30 days');
$end_date = new DateTime();

while ($start_date <= $end_date) {
    $date_str = $start_date->format('Y-m-d');
    if (!isset($daily_stats[$date_str])) {
        $daily_stats[$date_str] = [
            'lung' => ['benign' => 0, 'malignant' => 0, 'normal' => 0, 'total' => 0],
            'breast' => ['benign' => 0, 'malignant' => 0, 'normal' => 0, 'total' => 0]
        ];
    }
    $start_date->add(new DateInterval('P1D'));
}

// Sort by date
ksort($daily_stats);

// Format dates for chart
$daily_labels = [];
$daily_lung_benign = [];
$daily_lung_malignant = [];
$daily_lung_normal = [];
$daily_breast_benign = [];
$daily_breast_malignant = [];
$daily_breast_normal = [];

foreach ($daily_stats as $date => $data) {
    $date_obj = new DateTime($date);
    $daily_labels[] = $date_obj->format('M d');
    $daily_lung_benign[] = $data['lung']['benign'];
    $daily_lung_malignant[] = $data['lung']['malignant'];
    $daily_lung_normal[] = $data['lung']['normal'];
    $daily_breast_benign[] = $data['breast']['benign'];
    $daily_breast_malignant[] = $data['breast']['malignant'];
    $daily_breast_normal[] = $data['breast']['normal'];
}
?>

<div class="page-header">
    <h1 class="page-title">Real-Time Statistics & Analytics</h1>
    <div class="page-actions">
        <button class="btn btn-outline-success me-2" id="toggleRealTime">
            <i class="fas fa-play me-2"></i> Start Real-Time Updates
        </button>
        <a href="#" class="btn btn-outline-primary" data-page="dashboard">
            <i class="fas fa-arrow-left me-2"></i> Back to Dashboard
        </a>
    </div>
</div>

<!-- Real-time status indicator -->
<div class="alert alert-info mb-4" id="realTimeStatus" style="display: none;">
    <div class="d-flex align-items-center">
        <div class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></div>
        <span>Real-time updates active - Last updated: <span id="lastUpdateTime">Never</span></span>
        <button class="btn btn-sm btn-outline-danger ms-auto" id="stopRealTime">
            <i class="fas fa-stop me-1"></i> Stop
        </button>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Lung Cancer Predictions</h5>
                <button class="btn btn-sm btn-outline-primary" id="exportLungChart">
                    <i class="fas fa-download me-1"></i> Export
                </button>
            </div>
            <div class="card-body">
                <canvas id="lungStatsChart" height="300"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Breast Cancer Predictions</h5>
                <button class="btn btn-sm btn-outline-primary" id="exportBreastChart">
                    <i class="fas fa-download me-1"></i> Export
                </button>
            </div>
            <div class="card-body">
                <canvas id="breastStatsChart" height="300"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Daily Prediction Trends (Last 30 Days)</h5>
                <div class="btn-group">
                    <button type="button" class="btn btn-sm btn-outline-primary active" id="showLungTrend">Lung</button>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="showBreastTrend">Breast</button>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="showBothTrends">Both</button>
                </div>
            </div>
            <div class="card-body">
                <canvas id="dailyTrendChart" height="300"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="mb-0">Prediction Confidence</h5>
            </div>
            <div class="card-body">
                <table class="table" id="confidenceTable">
                    <thead>
                        <tr>
                            <th>Scan Type</th>
                            <th>Result</th>
                            <th>Avg. Confidence</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td rowspan="3">Lung</td>
                            <td>Benign</td>
                            <td id="lung-benign-confidence"><?php echo isset($stats['lung']['confidence']['benign']) ? number_format($stats['lung']['confidence']['benign'] * 100, 2) . '%' : 'N/A'; ?></td>
                        </tr>
                        <tr>
                            <td>Malignant</td>
                            <td id="lung-malignant-confidence"><?php echo isset($stats['lung']['confidence']['malignant']) ? number_format($stats['lung']['confidence']['malignant'] * 100, 2) . '%' : 'N/A'; ?></td>
                        </tr>
                        <tr>
                            <td>Normal</td>
                            <td id="lung-normal-confidence"><?php echo isset($stats['lung']['confidence']['normal']) ? number_format($stats['lung']['confidence']['normal'] * 100, 2) . '%' : 'N/A'; ?></td>
                        </tr>
                        <tr>
                            <td rowspan="3">Breast</td>
                            <td>Benign</td>
                            <td id="breast-benign-confidence"><?php echo isset($stats['breast']['confidence']['benign']) ? number_format($stats['breast']['confidence']['benign'] * 100, 2) . '%' : 'N/A'; ?></td>
                        </tr>
                        <tr>
                            <td>Malignant</td>
                            <td id="breast-malignant-confidence"><?php echo isset($stats['breast']['confidence']['malignant']) ? number_format($stats['breast']['confidence']['malignant'] * 100, 2) . '%' : 'N/A'; ?></td>
                        </tr>
                        <tr>
                            <td>Normal</td>
                            <td id="breast-normal-confidence"><?php echo isset($stats['breast']['confidence']['normal']) ? number_format($stats['breast']['confidence']['normal'] * 100, 2) . '%' : 'N/A'; ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="mb-0">Summary Statistics</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="p-3 bg-light rounded">
                            <h6>Total Predictions</h6>
                            <h2 id="total-predictions"><?php echo $stats['lung']['total'] + $stats['breast']['total']; ?></h2>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="p-3 bg-light rounded">
                            <h6>Malignant Cases</h6>
                            <h2 id="malignant-cases"><?php echo $stats['lung']['malignant'] + $stats['breast']['malignant']; ?></h2>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="p-3 bg-light rounded">
                            <h6>Lung Scans</h6>
                            <h2 id="lung-scans"><?php echo $stats['lung']['total']; ?></h2>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="p-3 bg-light rounded">
                            <h6>Breast Scans</h6>
                            <h2 id="breast-scans"><?php echo $stats['breast']['total']; ?></h2>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    let realTimeInterval = null;
    let isRealTimeActive = false;
    let lungStatsChart, breastStatsChart, dailyTrendChart;
    
    // Initialize charts
    initializeCharts();
    
    // Real-time toggle functionality
    $('#toggleRealTime').on('click', function() {
        if (!isRealTimeActive) {
            startRealTimeUpdates();
        } else {
            stopRealTimeUpdates();
        }
    });
    
    $('#stopRealTime').on('click', function() {
        stopRealTimeUpdates();
    });
    
    function startRealTimeUpdates() {
        isRealTimeActive = true;
        $('#toggleRealTime').html('<i class="fas fa-pause me-2"></i> Pause Real-Time Updates').removeClass('btn-outline-success').addClass('btn-outline-warning');
        $('#realTimeStatus').fadeIn();
        
        // Update immediately
        updateChartsData();
        
        // Set interval for updates every 30 seconds
        realTimeInterval = setInterval(updateChartsData, 30000);
    }
    
    function stopRealTimeUpdates() {
        isRealTimeActive = false;
        $('#toggleRealTime').html('<i class="fas fa-play me-2"></i> Start Real-Time Updates').removeClass('btn-outline-warning').addClass('btn-outline-success');
        $('#realTimeStatus').fadeOut();
        
        if (realTimeInterval) {
            clearInterval(realTimeInterval);
            realTimeInterval = null;
        }
    }
    
    function updateChartsData() {
        $.ajax({
            url: 'get_realtime_stats.php',
            type: 'GET',
            dataType: 'json',
            success: function(data) {
                // Update pie charts
                updatePieChart(lungStatsChart, [data.stats.lung.benign, data.stats.lung.malignant, data.stats.lung.normal]);
                updatePieChart(breastStatsChart, [data.stats.breast.benign, data.stats.breast.malignant, data.stats.breast.normal]);
                
                // Update daily trend chart
                updateDailyTrendChart(data.daily_stats);
                
                // Update summary statistics
                updateSummaryStats(data.stats);
                
                // Update confidence table
                updateConfidenceTable(data.stats);
                
                // Update last update time
                $('#lastUpdateTime').text(new Date().toLocaleTimeString());
            },
            error: function() {
                console.error('Failed to fetch real-time data');
            }
        });
    }
    
    function initializeCharts() {
        // Lung Stats Chart
        const lungCtx = document.getElementById('lungStatsChart').getContext('2d');
        lungStatsChart = new Chart(lungCtx, {
            type: 'pie',
            data: {
                labels: ['Benign', 'Malignant', 'Normal'],
                datasets: [{
                    data: [
                        <?php echo $stats['lung']['benign']; ?>,
                        <?php echo $stats['lung']['malignant']; ?>,
                        <?php echo $stats['lung']['normal']; ?>
                    ],
                    backgroundColor: [
                        '#2ec4b6',
                        '#f87171',
                        '#4f8cff'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                animation: {
                    duration: 1000,
                    easing: 'easeInOutQuart'
                },
                plugins: {
                    legend: {
                        position: 'bottom'
                    },
                    title: {
                        display: true,
                        text: 'Lung Cancer Prediction Results'
                    }
                }
            }
        });
        
        // Breast Stats Chart
        const breastCtx = document.getElementById('breastStatsChart').getContext('2d');
        breastStatsChart = new Chart(breastCtx, {
            type: 'pie',
            data: {
                labels: ['Benign', 'Malignant', 'Normal'],
                datasets: [{
                    data: [
                        <?php echo $stats['breast']['benign']; ?>,
                        <?php echo $stats['breast']['malignant']; ?>,
                        <?php echo $stats['breast']['normal']; ?>
                    ],
                    backgroundColor: [
                        '#2ec4b6',
                        '#f87171',
                        '#4f8cff'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                animation: {
                    duration: 1000,
                    easing: 'easeInOutQuart'
                },
                plugins: {
                    legend: {
                        position: 'bottom'
                    },
                    title: {
                        display: true,
                        text: 'Breast Cancer Prediction Results'
                    }
                }
            }
        });
        
        // Daily Trend Chart
        const dailyCtx = document.getElementById('dailyTrendChart').getContext('2d');
        dailyTrendChart = new Chart(dailyCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($daily_labels); ?>,
                datasets: [
                    {
                        label: 'Lung Benign',
                        data: <?php echo json_encode($daily_lung_benign); ?>,
                        borderColor: '#2ec4b6',
                        backgroundColor: 'rgba(46, 196, 182, 0.1)',
                        tension: 0.3,
                        fill: false
                    },
                    {
                        label: 'Lung Malignant',
                        data: <?php echo json_encode($daily_lung_malignant); ?>,
                        borderColor: '#f87171',
                        backgroundColor: 'rgba(248, 113, 113, 0.1)',
                        tension: 0.3,
                        fill: false
                    },
                    {
                        label: 'Lung Normal',
                        data: <?php echo json_encode($daily_lung_normal); ?>,
                        borderColor: '#4f8cff',
                        backgroundColor: 'rgba(79, 140, 255, 0.1)',
                        tension: 0.3,
                        fill: false
                    },
                    {
                        label: 'Breast Benign',
                        data: <?php echo json_encode($daily_breast_benign); ?>,
                        borderColor: '#2ec4b6',
                        backgroundColor: 'rgba(46, 196, 182, 0.1)',
                        tension: 0.3,
                        fill: false,
                        hidden: true
                    },
                    {
                        label: 'Breast Malignant',
                        data: <?php echo json_encode($daily_breast_malignant); ?>,
                        borderColor: '#f87171',
                        backgroundColor: 'rgba(248, 113, 113, 0.1)',
                        tension: 0.3,
                        fill: false,
                        hidden: true
                    },
                    {
                        label: 'Breast Normal',
                        data: <?php echo json_encode($daily_breast_normal); ?>,
                        borderColor: '#4f8cff',
                        backgroundColor: 'rgba(79, 140, 255, 0.1)',
                        tension: 0.3,
                        fill: false,
                        hidden: true
                    }
                ]
            },
            options: {
                responsive: true,
                animation: {
                    duration: 1000,
                    easing: 'easeInOutQuart'
                },
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    title: {
                        display: true,
                        text: 'Daily Prediction Trends (Last 30 Days)'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                }
            }
        });
    }
    
    function updatePieChart(chart, newData) {
        chart.data.datasets[0].data = newData;
        chart.update('none'); // No animation for real-time updates
    }
    
    function updateDailyTrendChart(dailyStats) {
        const labels = Object.keys(dailyStats).map(date => {
            const dateObj = new Date(date);
            return dateObj.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
        });
        
        const lungBenign = Object.values(dailyStats).map(data => data.lung.benign);
        const lungMalignant = Object.values(dailyStats).map(data => data.lung.malignant);
        const lungNormal = Object.values(dailyStats).map(data => data.lung.normal);
        const breastBenign = Object.values(dailyStats).map(data => data.breast.benign);
        const breastMalignant = Object.values(dailyStats).map(data => data.breast.malignant);
        const breastNormal = Object.values(dailyStats).map(data => data.breast.normal);
        
        dailyTrendChart.data.labels = labels;
        dailyTrendChart.data.datasets[0].data = lungBenign;
        dailyTrendChart.data.datasets[1].data = lungMalignant;
        dailyTrendChart.data.datasets[2].data = lungNormal;
        dailyTrendChart.data.datasets[3].data = breastBenign;
        dailyTrendChart.data.datasets[4].data = breastMalignant;
        dailyTrendChart.data.datasets[5].data = breastNormal;
        
        dailyTrendChart.update('none');
    }
    
    function updateSummaryStats(stats) {
        $('#total-predictions').text(stats.lung.total + stats.breast.total);
        $('#malignant-cases').text(stats.lung.malignant + stats.breast.malignant);
        $('#lung-scans').text(stats.lung.total);
        $('#breast-scans').text(stats.breast.total);
    }
    
    function updateConfidenceTable(stats) {
        $('#lung-benign-confidence').text(stats.lung.confidence.benign ? (stats.lung.confidence.benign * 100).toFixed(2) + '%' : 'N/A');
        $('#lung-malignant-confidence').text(stats.lung.confidence.malignant ? (stats.lung.confidence.malignant * 100).toFixed(2) + '%' : 'N/A');
        $('#lung-normal-confidence').text(stats.lung.confidence.normal ? (stats.lung.confidence.normal * 100).toFixed(2) + '%' : 'N/A');
        $('#breast-benign-confidence').text(stats.breast.confidence.benign ? (stats.breast.confidence.benign * 100).toFixed(2) + '%' : 'N/A');
        $('#breast-malignant-confidence').text(stats.breast.confidence.malignant ? (stats.breast.confidence.malignant * 100).toFixed(2) + '%' : 'N/A');
        $('#breast-normal-confidence').text(stats.breast.confidence.normal ? (stats.breast.confidence.normal * 100).toFixed(2) + '%' : 'N/A');
    }
    
    // Chart view toggles
    $('#showLungTrend').on('click', function() {
        $(this).addClass('active');
        $('#showBreastTrend, #showBothTrends').removeClass('active');
        
        // Show only lung datasets
        dailyTrendChart.data.datasets[0].hidden = false; // Lung Benign
        dailyTrendChart.data.datasets[1].hidden = false; // Lung Malignant
        dailyTrendChart.data.datasets[2].hidden = false; // Lung Normal
        dailyTrendChart.data.datasets[3].hidden = true;  // Breast Benign
        dailyTrendChart.data.datasets[4].hidden = true;  // Breast Malignant
        dailyTrendChart.data.datasets[5].hidden = true;  // Breast Normal
        
        dailyTrendChart.options.plugins.title.text = 'Lung Cancer Daily Trends (Last 30 Days)';
        dailyTrendChart.update();
    });
    
    $('#showBreastTrend').on('click', function() {
        $(this).addClass('active');
        $('#showLungTrend, #showBothTrends').removeClass('active');
        
        // Show only breast datasets
        dailyTrendChart.data.datasets[0].hidden = true;  // Lung Benign
        dailyTrendChart.data.datasets[1].hidden = true;  // Lung Malignant
        dailyTrendChart.data.datasets[2].hidden = true;  // Lung Normal
        dailyTrendChart.data.datasets[3].hidden = false; // Breast Benign
        dailyTrendChart.data.datasets[4].hidden = false; // Breast Malignant
        dailyTrendChart.data.datasets[5].hidden = false; // Breast Normal
        
        dailyTrendChart.options.plugins.title.text = 'Breast Cancer Daily Trends (Last 30 Days)';
        dailyTrendChart.update();
    });
    
    $('#showBothTrends').on('click', function() {
        $(this).addClass('active');
        $('#showLungTrend, #showBreastTrend').removeClass('active');
        
        // Show all datasets
        dailyTrendChart.data.datasets.forEach(dataset => {
            dataset.hidden = false;
        });
        
        dailyTrendChart.options.plugins.title.text = 'All Cancer Types Daily Trends (Last 30 Days)';
        dailyTrendChart.update();
    });
    
    // Export functionality
    $('#exportLungChart').on('click', function() {
        const url = lungStatsChart.toBase64Image();
        const link = document.createElement('a');
        link.download = 'lung-cancer-stats.png';
        link.href = url;
        link.click();
    });
    
    $('#exportBreastChart').on('click', function() {
        const url = breastStatsChart.toBase64Image();
        const link = document.createElement('a');
        link.download = 'breast-cancer-stats.png';
        link.href = url;
        link.click();
    });
});
</script>
