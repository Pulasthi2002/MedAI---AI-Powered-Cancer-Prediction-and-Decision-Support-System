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
$stmt = $conn->prepare("SELECT name FROM users WHERE id = ?");
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
$doctor = $result->fetch_assoc();
$doctor_name = $doctor['name'];

// Get recent predictions
$stmt = $conn->prepare("SELECT * FROM predictions WHERE doctor_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$recent_predictions = $stmt->get_result();

// Get prediction statistics
$stmt = $conn->prepare("
    SELECT 
        scan_type, 
        prediction_result, 
        COUNT(*) as count 
    FROM predictions 
    WHERE doctor_id = ? 
    GROUP BY scan_type, prediction_result
");
$stmt->bind_param("i", $doctor_id);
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

// Get total predictions
$total_predictions = $stats['lung']['total'] + $stats['breast']['total'];

// API endpoint configuration
$api_url = "http://localhost:5000"; // Update with your actual API URL
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard - Cancer Prediction System</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Custom CSS -->
    <style>
        :root {
            --primary-color: #4f8cff;
            --primary-dark: #3a75e0;
            --secondary-color: #6c757d;
            --success-color: #2ec4b6;
            --danger-color: #f87171;
            --warning-color: #fbbf24;
            --light-color: #f8fafc;
            --dark-color: #1e293b;
            --border-color: #e2e8f0;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: #f5f7fa;
            color: var(--dark-color);
            min-height: 100vh;
        }
        
        .dashboard-wrapper {
            display: flex;
            min-height: 100vh;
        }
        
        .sidebar {
            width: 280px;
            background: white;
            box-shadow: 0 0 20px rgba(0,0,0,0.05);
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000;
        }
        
        .sidebar-logo {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--border-color);
        }
        
        .sidebar-logo img {
            width: 40px;
            height: 40px;
        }
        
        .sidebar-logo-text {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--primary-color);
        }
        
        .sidebar-menu {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            margin-bottom: 2rem;
        }
        
        .sidebar-menu-title {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--secondary-color);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 0.5rem;
        }
        
        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            border-radius: 8px;
            color: var(--dark-color);
            text-decoration: none;
            transition: all 0.2s ease;
        }
        
        .sidebar-link:hover, .sidebar-link.active {
            background: rgba(79, 140, 255, 0.1);
            color: var(--primary-color);
        }
        
        .sidebar-link.active {
            font-weight: 500;
        }
        
        .sidebar-link i {
            font-size: 1.1rem;
            width: 24px;
            text-align: center;
        }
        
        .sidebar-footer {
            margin-top: auto;
            padding-top: 1rem;
            border-top: 1px solid var(--border-color);
        }
        
        .sidebar-user {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1rem;
        }
        
        .sidebar-user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }
        
        .sidebar-user-info {
            display: flex;
            flex-direction: column;
        }
        
        .sidebar-user-name {
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .sidebar-user-role {
            font-size: 0.8rem;
            color: var(--secondary-color);
        }
        
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 2rem;
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        
        .page-title {
            font-size: 1.75rem;
            font-weight: 600;
            color: var(--dark-color);
        }
        
        .page-actions {
            display: flex;
            gap: 1rem;
        }
        
        .stat-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            padding: 1.5rem;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.08);
        }
        
        .stat-card-title {
            font-size: 0.9rem;
            color: var(--secondary-color);
            margin-bottom: 0.5rem;
        }
        
        .stat-card-value {
            font-size: 2rem;
            font-weight: 600;
            color: var(--dark-color);
        }
        
        .stat-card-icon {
            font-size: 2.5rem;
            color: var(--primary-color);
            opacity: 0.2;
            position: absolute;
            top: 1rem;
            right: 1rem;
        }
        
        .chart-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .chart-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        
        .chart-card-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark-color);
        }
        
        .chart-card-actions {
            display: flex;
            gap: 0.5rem;
        }
        
        .prediction-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .prediction-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        
        .prediction-card-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark-color);
        }
        
        .prediction-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            border-radius: 8px;
            background: var(--light-color);
            margin-bottom: 1rem;
            transition: transform 0.2s ease;
        }
        
        .prediction-item:hover {
            transform: translateX(5px);
        }
        
        .prediction-item-icon {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        
        .prediction-item-icon.lung {
            background: rgba(79, 140, 255, 0.1);
            color: var(--primary-color);
        }
        
        .prediction-item-icon.breast {
            background: rgba(251, 191, 36, 0.1);
            color: var(--warning-color);
        }
        
        .prediction-item-info {
            flex: 1;
        }
        
        .prediction-item-patient {
            font-weight: 500;
            margin-bottom: 0.25rem;
        }
        
        .prediction-item-details {
            font-size: 0.85rem;
            color: var(--secondary-color);
        }
        
        .prediction-item-result {
            font-weight: 600;
            padding: 0.35rem 0.75rem;
            border-radius: 50px;
            font-size: 0.8rem;
        }
        
        .prediction-item-result.benign {
            background: rgba(46, 196, 182, 0.1);
            color: var(--success-color);
        }
        
        .prediction-item-result.malignant {
            background: rgba(248, 113, 113, 0.1);
            color: var(--danger-color);
        }
        
        .prediction-item-result.normal {
            background: rgba(79, 140, 255, 0.1);
            color: var(--primary-color);
        }
        
        .prediction-form {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .prediction-form-header {
            margin-bottom: 1.5rem;
        }
        
        .prediction-form-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
        }
        
        .prediction-form-description {
            color: var(--secondary-color);
            font-size: 0.9rem;
        }
        
        .prediction-result {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            padding: 1.5rem;
            margin-top: 2rem;
            display: none;
        }
        
        .prediction-result-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        
        .prediction-result-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark-color);
        }
        
        .prediction-result-summary {
            display: flex;
            gap: 2rem;
            margin-bottom: 1.5rem;
        }
        
        .prediction-result-image {
            width: 200px;
            height: 200px;
            border-radius: 8px;
            object-fit: cover;
            border: 1px solid var(--border-color);
        }
        
        .prediction-result-details {
            flex: 1;
        }
        
        .prediction-result-diagnosis {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }
        
        .prediction-result-diagnosis.benign {
            color: var(--success-color);
        }
        
        .prediction-result-diagnosis.malignant {
            color: var(--danger-color);
        }
        
        .prediction-result-diagnosis.normal {
            color: var(--primary-color);
        }
        
        .prediction-result-confidence {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }
        
        .prediction-result-confidence-bar {
            height: 8px;
            background: #e2e8f0;
            border-radius: 4px;
            width: 200px;
            overflow: hidden;
        }
        
        .prediction-result-confidence-fill {
            height: 100%;
            border-radius: 4px;
        }
        
        .prediction-result-confidence-fill.high {
            background: var(--success-color);
        }
        
        .prediction-result-confidence-fill.medium {
            background: var(--warning-color);
        }
        
        .prediction-result-confidence-fill.low {
            background: var(--danger-color);
        }
        
        .prediction-result-probabilities {
            margin-bottom: 1.5rem;
        }
        
        .probability-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
        }
        
        .probability-label {
            width: 100px;
            font-weight: 500;
        }
        
        .probability-bar {
            height: 8px;
            background: #e2e8f0;
            border-radius: 4px;
            flex: 1;
            overflow: hidden;
        }
        
        .probability-bar-fill {
            height: 100%;
            border-radius: 4px;
        }
        
        .probability-bar-fill.benign {
            background: var(--success-color);
        }
        
        .probability-bar-fill.malignant {
            background: var(--danger-color);
        }
        
        .probability-bar-fill.normal {
            background: var(--primary-color);
        }
        
        .probability-value {
            width: 60px;
            text-align: right;
            font-weight: 500;
        }
        
        .clinical-insights {
            background: #f8fafc;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .clinical-insights-title {
            font-weight: 600;
            margin-bottom: 1rem;
        }
        
        .clinical-insight-item {
            margin-bottom: 0.75rem;
        }
        
        .clinical-insight-label {
            font-weight: 500;
            margin-bottom: 0.25rem;
        }
        
        .clinical-insight-value {
            color: var(--secondary-color);
        }
        
        .clinical-insight-list {
            list-style-type: disc;
            padding-left: 1.5rem;
            color: var(--secondary-color);
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover, .btn-primary:focus {
            background-color: var(--primary-dark);
            border-color: var(--primary-dark);
        }
        
        .btn-outline-primary {
            color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-outline-primary:hover, .btn-outline-primary:focus {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(79, 140, 255, 0.25);
        }
        
        .comparison-tool {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .comparison-tool-header {
            margin-bottom: 1.5rem;
        }
        
        .comparison-tool-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
        }
        
        .comparison-tool-description {
            color: var(--secondary-color);
            font-size: 0.9rem;
        }
        
        .comparison-items {
            display: flex;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .comparison-item {
            flex: 1;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 1rem;
            position: relative;
        }
        
        .comparison-item-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .comparison-item-title {
            font-weight: 500;
        }
        
        .comparison-item-remove {
            color: var(--danger-color);
            cursor: pointer;
        }
        
        .comparison-item-image {
            width: 100%;
            height: 150px;
            object-fit: cover;
            border-radius: 4px;
            margin-bottom: 1rem;
        }
        
        .comparison-item-details {
            font-size: 0.9rem;
        }
        
        .comparison-item-detail {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }
        
        .comparison-item-label {
            color: var(--secondary-color);
        }
        
        .comparison-item-value {
            font-weight: 500;
        }
        
        .comparison-item-value.benign {
            color: var(--success-color);
        }
        
        .comparison-item-value.malignant {
            color: var(--danger-color);
        }
        
        .comparison-item-value.normal {
            color: var(--primary-color);
        }
        
        .comparison-add {
            flex: 1;
            border: 2px dashed var(--border-color);
            border-radius: 8px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        
        .comparison-add:hover {
            border-color: var(--primary-color);
            background: rgba(79, 140, 255, 0.05);
        }
        
        .comparison-add i {
            font-size: 2rem;
            color: var(--primary-color);
            margin-bottom: 1rem;
        }
        
        .comparison-add-text {
            color: var(--secondary-color);
            text-align: center;
        }
        
        .comparison-results {
            margin-top: 2rem;
        }
        
        .comparison-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .comparison-table th, .comparison-table td {
            padding: 0.75rem 1rem;
            border: 1px solid var(--border-color);
        }
        
        .comparison-table th {
            background: var(--light-color);
            font-weight: 500;
        }
        
        .comparison-table td.highlight {
            background: rgba(79, 140, 255, 0.05);
        }
        
        .comparison-notes {
            margin-top: 1.5rem;
        }
        
        .comparison-notes-title {
            font-weight: 500;
            margin-bottom: 0.5rem;
        }
        
        @media (max-width: 992px) {
            .sidebar {
                width: 240px;
            }
            
            .main-content {
                margin-left: 240px;
            }
        }
        
        @media (max-width: 768px) {
            .dashboard-wrapper {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
                padding: 1rem;
            }
            
            .sidebar-menu {
                flex-direction: row;
                flex-wrap: wrap;
                gap: 0.5rem;
            }
            
            .sidebar-link {
                padding: 0.5rem 0.75rem;
                font-size: 0.9rem;
            }
            
            .sidebar-link i {
                font-size: 1rem;
            }
            
            .sidebar-footer {
                display: none;
            }
            
            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
            
            .comparison-items {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-logo">
                <i class="fas fa-microscope fa-lg"></i>
                <div class="sidebar-logo-text">MedAI</div>
            </div>
            
            <div class="sidebar-menu">
                <div class="sidebar-menu-title">Main</div>
                <a href="#" class="sidebar-link active" data-page="dashboard">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
                <a href="#" class="sidebar-link" data-page="new-prediction">
                    <i class="fas fa-plus-circle"></i>
                    <span>New Prediction</span>
                </a>
                <a href="#" class="sidebar-link" data-page="prediction-history">
                    <i class="fas fa-history"></i>
                    <span>Prediction History</span>
                </a>
                <a href="#" class="sidebar-link" data-page="comparison-tool">
                    <i class="fas fa-exchange-alt"></i>
                    <span>Comparison Tool</span>
                </a>
            </div>
            
            <div class="sidebar-menu">
                <div class="sidebar-menu-title">Analytics</div>
                <a href="#" class="sidebar-link" data-page="statistics">
                    <i class="fas fa-chart-bar"></i>
                    <span>Statistics</span>
                </a>
                <a href="#" class="sidebar-link" data-page="reports">
                    <i class="fas fa-file-medical-alt"></i>
                    <span>Reports</span>
                </a>
            </div>
            
            <div class="sidebar-menu">
                <div class="sidebar-menu-title">Settings</div>
                <a href="#" class="sidebar-link" data-page="profile">
                    <i class="fas fa-user-md"></i>
                    <span>My Profile</span>
                </a>
                <a href="#" class="sidebar-link" data-page="settings">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
                </a>
                <a href="logout.php" class="sidebar-link">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
            
            <div class="sidebar-footer">
                <div class="sidebar-user">
                    <div class="sidebar-user-avatar">
                        <?php echo substr($doctor_name, 0, 1); ?>
                    </div>
                    <div class="sidebar-user-info">
                        <div class="sidebar-user-name"><?php echo htmlspecialchars($doctor_name); ?></div>
                        <div class="sidebar-user-role">Doctor</div>
                    </div>
                </div>
            </div>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content" id="mainContent">
            <!-- Dashboard Content -->
            <div class="page-header">
                <h1 class="page-title">Dashboard</h1>
                <div class="page-actions">
                    <button class="btn btn-primary" id="newPredictionBtn">
                        <i class="fas fa-plus-circle me-2"></i> New Prediction
                    </button>
                </div>
            </div>
            
            <!-- Stats Row -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="stat-card position-relative">
                        <div class="stat-card-title">Total Predictions</div>
                        <div class="stat-card-value"><?php echo $total_predictions; ?></div>
                        <i class="fas fa-microscope stat-card-icon"></i>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card position-relative">
                        <div class="stat-card-title">Lung Cancer Scans</div>
                        <div class="stat-card-value"><?php echo $stats['lung']['total']; ?></div>
                        <i class="fas fa-lungs stat-card-icon"></i>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card position-relative">
                        <div class="stat-card-title">Breast Cancer Scans</div>
                        <div class="stat-card-value"><?php echo $stats['breast']['total']; ?></div>
                        <i class="fas fa-venus stat-card-icon"></i>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card position-relative">
                        <div class="stat-card-title">Malignant Cases</div>
                        <div class="stat-card-value"><?php echo ($stats['lung']['malignant'] + $stats['breast']['malignant']); ?></div>
                        <i class="fas fa-exclamation-triangle stat-card-icon"></i>
                    </div>
                </div>
            </div>
            
            <!-- Charts Row -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="chart-card">
                        <div class="chart-card-header">
                            <div class="chart-card-title">Lung Cancer Predictions</div>
                            <div class="chart-card-actions">
                                <button class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-download me-1"></i> Export
                                </button>
                            </div>
                        </div>
                        <canvas id="lungChart" height="250"></canvas>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="chart-card">
                        <div class="chart-card-header">
                            <div class="chart-card-title">Breast Cancer Predictions</div>
                            <div class="chart-card-actions">
                                <button class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-download me-1"></i> Export
                                </button>
                            </div>
                        </div>
                        <canvas id="breastChart" height="250"></canvas>
                    </div>
                </div>
            </div>
            
            <!-- Recent Predictions -->
            <div class="prediction-card">
                <div class="prediction-card-header">
                    <div class="prediction-card-title">Recent Predictions</div>
                    <a href="#" class="btn btn-sm btn-outline-primary" data-page="prediction-history">
                        View All
                    </a>
                </div>
                
                <?php if ($recent_predictions->num_rows > 0): ?>
                    <?php while ($prediction = $recent_predictions->fetch_assoc()): ?>
                        <div class="prediction-item">
                            <div class="prediction-item-icon <?php echo $prediction['scan_type']; ?>">
                                <i class="fas fa-<?php echo $prediction['scan_type'] === 'lung' ? 'lungs' : 'venus'; ?>"></i>
                            </div>
                            <div class="prediction-item-info">
                                <div class="prediction-item-patient"><?php echo htmlspecialchars($prediction['patient_name']); ?></div>
                                <div class="prediction-item-details">
                                    <?php echo $prediction['scan_type'] === 'lung' ? 'Lung' : 'Breast'; ?> Cancer Scan • 
                                    <?php echo date('M d, Y', strtotime($prediction['created_at'])); ?>
                                </div>
                            </div>
                            <div class="prediction-item-result <?php echo $prediction['prediction_result']; ?>">
                                <?php echo ucfirst($prediction['prediction_result']); ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="alert alert-info">
                        No predictions have been made yet. Start by creating a new prediction.
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- jQuery and Bootstrap JS -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            // Initialize charts
            const lungCtx = document.getElementById('lungChart').getContext('2d');
            const lungChart = new Chart(lungCtx, {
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
            
            const breastCtx = document.getElementById('breastChart').getContext('2d');
            const breastChart = new Chart(breastCtx, {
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
            
            // Sidebar navigation
            $('.sidebar-link').on('click', function(e) {
                if ($(this).attr('href') !== 'logout.php') {
                    e.preventDefault();
                    
                    // Update active state
                    $('.sidebar-link').removeClass('active');
                    $(this).addClass('active');
                    
                    // Get the page to load
                    const page = $(this).data('page');
                    
                    // Load the page content
                    if (page === 'dashboard') {
                        // Just reload the current page
                        location.reload();
                    } else {
                        loadPage(page);
                    }
                }
            });
            
            // New prediction button
            $('#newPredictionBtn').on('click', function() {
                loadPage('new-prediction');
                $('.sidebar-link').removeClass('active');
                $('.sidebar-link[data-page="new-prediction"]').addClass('active');
            });
            
            // Function to load page content
            function loadPage(page) {
                $('#mainContent').fadeOut(200, function() {
                    $.ajax({
                        url: page + '.php',
                        success: function(data) {
                            $('#mainContent').html(data).fadeIn(200);
                        },
                        error: function() {
                            $('#mainContent').html(`
                                <div class="page-header">
                                    <h1 class="page-title">${page.replace('-', ' ').replace(/\b\w/g, l => l.toUpperCase())}</h1>
                                </div>
                                <div class="alert alert-warning">
                                    <i class="fas fa-exclamation-circle me-2"></i>
                                    This page is under development.
                                </div>
                            `).fadeIn(200);
                        }
                    });
                });
            }
        });
    </script>
</body>
</html>
