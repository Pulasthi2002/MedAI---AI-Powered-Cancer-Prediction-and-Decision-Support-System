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

// Get date range filter
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-30 days'));
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Get scan type filter
$scan_type = isset($_GET['scan_type']) ? $_GET['scan_type'] : 'all';

// Prepare SQL conditions
$conditions = ["doctor_id = ?"];
$params = [$doctor_id];
$types = "i";

if ($scan_type !== 'all') {
    $conditions[] = "scan_type = ?";
    $params[] = $scan_type;
    $types .= "s";
}

$conditions[] = "created_at BETWEEN ? AND ?";
$params[] = $start_date . " 00:00:00";
$params[] = $end_date . " 23:59:59";
$types .= "ss";

$where_clause = implode(" AND ", $conditions);

// Get prediction statistics
$stmt = $conn->prepare("
    SELECT 
        scan_type, 
        prediction_result, 
        COUNT(*) as count 
    FROM predictions 
    WHERE $where_clause
    GROUP BY scan_type, prediction_result
");
$stmt->bind_param($types, ...$params);
$stmt->execute();
$stats_result = $stmt->get_result();

$stats = [
    'lung' => ['benign' => 0, 'malignant' => 0, 'normal' => 0, 'total' => 0],
    'breast' => ['benign' => 0, 'malignant' => 0, 'normal' => 0, 'total' => 0]
];

while ($row = $stats_result->fetch_assoc()) {
    $stats[$row['scan_type']][$row['prediction_result']] = $row['count'];
    $stats[$row['scan_type']]['total'] += $row['count'];
}

// Get monthly statistics
$stmt = $conn->prepare("
    SELECT 
        DATE_FORMAT(created_at, '%Y-%m') as month,
        scan_type,
        prediction_result,
        COUNT(*) as count
    FROM predictions 
    WHERE $where_clause
    GROUP BY month, scan_type, prediction_result
    ORDER BY month
");
$stmt->bind_param($types, ...$params);
$stmt->execute();
$monthly_result = $stmt->get_result();

$monthly_stats = [];

while ($row = $monthly_result->fetch_assoc()) {
    if (!isset($monthly_stats[$row['month']])) {
        $monthly_stats[$row['month']] = [
            'lung' => ['benign' => 0, 'malignant' => 0, 'normal' => 0, 'total' => 0],
            'breast' => ['benign' => 0, 'malignant' => 0, 'normal' => 0, 'total' => 0]
        ];
    }
    
    $monthly_stats[$row['month']][$row['scan_type']][$row['prediction_result']] = $row['count'];
    $monthly_stats[$row['month']][$row['scan_type']]['total'] += $row['count'];
}

// Get patient age distribution
$stmt = $conn->prepare("
    SELECT 
        CASE
            WHEN patient_age < 20 THEN 'Under 20'
            WHEN patient_age BETWEEN 20 AND 29 THEN '20-29'
            WHEN patient_age BETWEEN 30 AND 39 THEN '30-39'
            WHEN patient_age BETWEEN 40 AND 49 THEN '40-49'
            WHEN patient_age BETWEEN 50 AND 59 THEN '50-59'
            WHEN patient_age BETWEEN 60 AND 69 THEN '60-69'
            WHEN patient_age >= 70 THEN '70+'
            ELSE 'Unknown'
        END as age_group,
        COUNT(*) as count
    FROM predictions 
    WHERE $where_clause
    GROUP BY age_group
    ORDER BY 
        CASE age_group
            WHEN 'Under 20' THEN 1
            WHEN '20-29' THEN 2
            WHEN '30-39' THEN 3
            WHEN '40-49' THEN 4
            WHEN '50-59' THEN 5
            WHEN '60-69' THEN 6
            WHEN '70+' THEN 7
            ELSE 8
        END
");
$stmt->bind_param($types, ...$params);
$stmt->execute();
$age_result = $stmt->get_result();

$age_stats = [];
while ($row = $age_result->fetch_assoc()) {
    $age_stats[$row['age_group']] = $row['count'];
}

// Get gender distribution
$stmt = $conn->prepare("
    SELECT 
        COALESCE(patient_gender, 'Unknown') as gender,
        COUNT(*) as count
    FROM predictions 
    WHERE $where_clause
    GROUP BY gender
");
$stmt->bind_param($types, ...$params);
$stmt->execute();
$gender_result = $stmt->get_result();

$gender_stats = [];
while ($row = $gender_result->fetch_assoc()) {
    $gender_stats[$row['gender']] = $row['count'];
}

// Get recent predictions
$stmt = $conn->prepare("
    SELECT * FROM predictions 
    WHERE $where_clause
    ORDER BY created_at DESC 
    LIMIT 10
");
$stmt->bind_param($types, ...$params);
$stmt->execute();
$recent_predictions = $stmt->get_result();

// Format months for chart
$months = array_keys($monthly_stats);
$formatted_months = [];

foreach ($months as $month) {
    $date = new DateTime($month . '-01');
    $formatted_months[] = $date->format('M Y');
}

// Prepare data for monthly charts
$monthly_lung_benign = [];
$monthly_lung_malignant = [];
$monthly_lung_normal = [];
$monthly_breast_benign = [];
$monthly_breast_malignant = [];
$monthly_breast_normal = [];

foreach ($monthly_stats as $month => $data) {
    $monthly_lung_benign[] = $data['lung']['benign'];
    $monthly_lung_malignant[] = $data['lung']['malignant'];
    $monthly_lung_normal[] = $data['lung']['normal'];
    $monthly_breast_benign[] = $data['breast']['benign'];
    $monthly_breast_malignant[] = $data['breast']['malignant'];
    $monthly_breast_normal[] = $data['breast']['normal'];
}
?>

<div class="page-header">
    <h1 class="page-title">Reports</h1>
    <div class="page-actions">
        <button class="btn btn-outline-primary me-2" id="exportReportBtn">
            <i class="fas fa-file-export me-2"></i> Export Report
        </button>
        <button class="btn btn-primary" id="printReportBtn">
            <i class="fas fa-print me-2"></i> Print Report
        </button>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form id="reportFiltersForm" class="row g-3">
            <div class="col-md-4">
                <label for="start_date" class="form-label">Start Date</label>
                <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo $start_date; ?>">
            </div>
            <div class="col-md-4">
                <label for="end_date" class="form-label">End Date</label>
                <input type="date" class="form-control" id="end_date" name="end_date" value="<?php echo $end_date; ?>">
            </div>
            <div class="col-md-4">
                <label for="scan_type" class="form-label">Scan Type</label>
                <select class="form-select" id="scan_type" name="scan_type">
                    <option value="all" <?php echo $scan_type === 'all' ? 'selected' : ''; ?>>All Scan Types</option>
                    <option value="lung" <?php echo $scan_type === 'lung' ? 'selected' : ''; ?>>Lung CT Scans</option>
                    <option value="breast" <?php echo $scan_type === 'breast' ? 'selected' : ''; ?>>Breast Ultrasound</option>
                </select>
            </div>
            <div class="col-12 text-end">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-filter me-2"></i> Apply Filters
                </button>
            </div>
        </form>
    </div>
</div>

<div id="reportContent">
    <!-- Report Header -->
    <div class="report-header mb-4">
        <h2>Cancer Prediction Report</h2>
        <p class="text-muted">
            Period: <?php echo date('F d, Y', strtotime($start_date)); ?> - <?php echo date('F d, Y', strtotime($end_date)); ?>
            <?php if ($scan_type !== 'all'): ?>
                | Scan Type: <?php echo ucfirst($scan_type); ?>
            <?php endif; ?>
        </p>
    </div>
    
    <!-- Summary Stats -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="stat-card">
                <div class="stat-card-title">Total Predictions</div>
                <div class="stat-card-value"><?php echo $stats['lung']['total'] + $stats['breast']['total']; ?></div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="stat-card">
                <div class="stat-card-title">Malignant Cases</div>
                <div class="stat-card-value"><?php echo $stats['lung']['malignant'] + $stats['breast']['malignant']; ?></div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="stat-card">
                <div class="stat-card-title">Benign Cases</div>
                <div class="stat-card-value"><?php echo $stats['lung']['benign'] + $stats['breast']['benign']; ?></div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="stat-card">
                <div class="stat-card-title">Normal Cases</div>
                <div class="stat-card-value"><?php echo $stats['lung']['normal'] + $stats['breast']['normal']; ?></div>
            </div>
        </div>
    </div>
    
    <!-- Prediction Distribution -->
    <div class="row mb-4">
        <div class="col-md-6 mb-4">
            <div class="chart-card">
                <div class="chart-card-header">
                    <div class="chart-card-title">Lung Cancer Prediction Distribution</div>
                </div>
                <canvas id="lungDistributionChart" height="250"></canvas>
            </div>
        </div>
        <div class="col-md-6 mb-4">
            <div class="chart-card">
                <div class="chart-card-header">
                    <div class="chart-card-title">Breast Cancer Prediction Distribution</div>
                </div>
                <canvas id="breastDistributionChart" height="250"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Monthly Trends -->
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="chart-card">
                <div class="chart-card-header">
                    <div class="chart-card-title">Monthly Prediction Trends</div>
                </div>
                <canvas id="monthlyTrendChart" height="250"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Demographics -->
    <div class="row mb-4">
        <div class="col-md-6 mb-4">
            <div class="chart-card">
                <div class="chart-card-header">
                    <div class="chart-card-title">Patient Age Distribution</div>
                </div>
                <canvas id="ageDistributionChart" height="250"></canvas>
            </div>
        </div>
        <div class="col-md-6 mb-4">
            <div class="chart-card">
                <div class="chart-card-header">
                    <div class="chart-card-title">Patient Gender Distribution</div>
                </div>
                <canvas id="genderDistributionChart" height="250"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Recent Predictions Table -->
    <div class="chart-card mb-4">
        <div class="chart-card-header">
            <div class="chart-card-title">Recent Predictions</div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Patient</th>
                        <th>Age/Gender</th>
                        <th>Scan Type</th>
                        <th>Result</th>
                        <th>Confidence</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recent_predictions->num_rows > 0): ?>
                        <?php while ($prediction = $recent_predictions->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div class="fw-medium"><?php echo htmlspecialchars($prediction['patient_name']); ?></div>
                                    <div class="small text-muted"><?php echo htmlspecialchars($prediction['patient_id']); ?></div>
                                </td>
                                <td>
                                    <?php echo $prediction['patient_age'] ? $prediction['patient_age'] . ' yrs' : 'N/A'; ?> / 
                                    <?php echo $prediction['patient_gender'] ? ucfirst($prediction['patient_gender']) : 'N/A'; ?>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo $prediction['scan_type'] === 'lung' ? 'primary' : 'info'; ?>">
                                        <?php echo ucfirst($prediction['scan_type']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge-result <?php echo $prediction['prediction_result']; ?>">
                                        <?php echo ucfirst($prediction['prediction_result']); ?>
                                    </span>
                                </td>
                                <td><?php echo number_format($prediction['confidence_score'] * 100, 2); ?>%</td>
                                <td><?php echo date('M d, Y', strtotime($prediction['created_at'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center">No predictions found for the selected period</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Report Footer -->
    <div class="report-footer text-center text-muted mb-4">
        <p>Report generated on <?php echo date('F d, Y H:i:s'); ?></p>
        <p>MedAI Cancer Prediction System</p>
    </div>
</div>

<script>
$(document).ready(function() {
    // Initialize charts
    const lungDistributionCtx = document.getElementById('lungDistributionChart').getContext('2d');
    const lungDistributionChart = new Chart(lungDistributionCtx, {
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
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
    
    const breastDistributionCtx = document.getElementById('breastDistributionChart').getContext('2d');
    const breastDistributionChart = new Chart(breastDistributionCtx, {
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
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
    
    const monthlyTrendCtx = document.getElementById('monthlyTrendChart').getContext('2d');
    const monthlyTrendChart = new Chart(monthlyTrendCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($formatted_months); ?>,
            datasets: [
                {
                    label: 'Lung - Benign',
                    data: <?php echo json_encode($monthly_lung_benign); ?>,
                    borderColor: '#36a2eb',
                    backgroundColor: 'transparent',
                    tension: 0.3
                },
                {
                    label: 'Lung - Malignant',
                    data: <?php echo json_encode($monthly_lung_malignant); ?>,
                    borderColor: '#ff6384',
                    backgroundColor: 'transparent',
                    tension: 0.3
                },
                {
                    label: 'Lung - Normal',
                    data: <?php echo json_encode($monthly_lung_normal); ?>,
                    borderColor: '#4bc0c0',
                    backgroundColor: 'transparent',
                    tension: 0.3
                },
                {
                    label: 'Breast - Benign',
                    data: <?php echo json_encode($monthly_breast_benign); ?>,
                    borderColor: '#ffcd56',
                    backgroundColor: 'transparent',
                    tension: 0.3,
                    hidden: true
                },
                {
                    label: 'Breast - Malignant',
                    data: <?php echo json_encode($monthly_breast_malignant); ?>,
                    borderColor: '#ff9f40',
                    backgroundColor: 'transparent',
                    tension: 0.3,
                    hidden: true
                },
                {
                    label: 'Breast - Normal',
                    data: <?php echo json_encode($monthly_breast_normal); ?>,
                    borderColor: '#9966ff',
                    backgroundColor: 'transparent',
                    tension: 0.3,
                    hidden: true
                }
            ]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'top'
                },
                title: {
                    display: true,
                    text: 'Monthly Prediction Trends'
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
    
    const ageDistributionCtx = document.getElementById('ageDistributionChart').getContext('2d');
    const ageDistributionChart = new Chart(ageDistributionCtx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode(array_keys($age_stats)); ?>,
            datasets: [{
                label: 'Patients',
                data: <?php echo json_encode(array_values($age_stats)); ?>,
                backgroundColor: '#4f8cff',
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    display: false
                },
                title: {
                    display: true,
                    text: 'Patient Age Distribution'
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
    
    const genderDistributionCtx = document.getElementById('genderDistributionChart').getContext('2d');
    const genderDistributionChart = new Chart(genderDistributionCtx, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode(array_map('ucfirst', array_keys($gender_stats))); ?>,
            datasets: [{
                data: <?php echo json_encode(array_values($gender_stats)); ?>,
                backgroundColor: [
                    '#4f8cff',
                    '#ff6384',
                    '#ffcd56'
                ],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom'
                },
                title: {
                    display: true,
                    text: 'Patient Gender Distribution'
                }
            }
        }
    });
    
    // Print report
    $('#printReportBtn').on('click', function() {
        window.print();
    });
    
    // Export report
    $('#exportReportBtn').on('click', function() {
        window.location.href = 'export_report.php?start_date=' + $('#start_date').val() + 
                              '&end_date=' + $('#end_date').val() + 
                              '&scan_type=' + $('#scan_type').val();
    });
});
</script>

<style>
@media print {
    body * {
        visibility: hidden;
    }
    
    #reportContent, #reportContent * {
        visibility: visible;
    }
    
    #reportContent {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
    }
    
    .page-header, .card:first-child {
        display: none;
    }
}

.report-header {
    text-align: center;
    padding: 1rem 0;
}

.report-footer {
    margin-top: 2rem;
    padding-top: 1rem;
    border-top: 1px solid #e2e8f0;
}

.badge-result {
    font-size: 0.75rem;
    font-weight: 500;
    padding: 0.35rem 0.65rem;
    border-radius: 50px;
}

.badge-result.benign {
    background: rgba(46, 196, 182, 0.1);
    color: #2ec4b6;
}

.badge-result.malignant {
    background: rgba(248, 113, 113, 0.1);
    color: #f87171;
}

.badge-result.normal {
    background: rgba(79, 140, 255, 0.1);
    color: #4f8cff;
}
</style>
