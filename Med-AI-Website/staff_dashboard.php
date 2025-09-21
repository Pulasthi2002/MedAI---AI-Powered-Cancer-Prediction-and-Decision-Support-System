<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and has staff role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header('Location: login.php');
    exit;
}

include 'config.php';

// Get user information
$user_id = $_SESSION['user_id'];
$sql = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// Get recent scan history
$sql = "SELECT * FROM scan_history WHERE user_id = ? ORDER BY scan_date DESC LIMIT 10";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$scan_history = $stmt->get_result();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medical Dashboard - Cancer Detection</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- ApexCharts for advanced visualizations -->
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <!-- Custom CSS -->
    <style>
        :root {
            --primary-color: #2563eb;
            --secondary-color: #1e40af;
            --accent-color: #ef4444;
            --light-color: #f3f4f6;
            --dark-color: #1f2937;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --info-color: #3b82f6;
            --border-radius: 10px;
            --box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            --transition: all 0.3s ease;
        }
        
        body {
            background-color: #f8fafc;
            color: #334155;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            overflow-x: hidden;
        }
        
        .sidebar {
            background: linear-gradient(180deg, var(--secondary-color) 0%, var(--primary-color) 100%);
            color: white;
            height: 100vh;
            position: fixed;
            padding-top: 1.5rem;
            transition: var(--transition);
            z-index: 1000;
            width: 250px;
        }
        
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.85);
            padding: 0.75rem 1.25rem;
            margin: 0.25rem 0.75rem;
            border-radius: var(--border-radius);
            transition: var(--transition);
            display: flex;
            align-items: center;
        }
        
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background-color: rgba(255, 255, 255, 0.15);
            color: white;
            transform: translateX(5px);
        }
        
        .sidebar .nav-link i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        
        .main-content {
            margin-left: 250px;
            padding: 1.5rem;
            transition: var(--transition);
        }
        
        .card {
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            margin-bottom: 1.5rem;
            border: none;
            transition: var(--transition);
            overflow: hidden;
        }
        
        .card:hover {
            box-shadow: 0 10px 15px rgba(0, 0, 0, 0.1);
            transform: translateY(-3px);
        }
        
        .card-header {
            background-color: white;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            font-weight: 600;
            padding: 1rem 1.25rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .card-header i {
            color: var(--primary-color);
            margin-right: 0.5rem;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            border-radius: var(--border-radius);
            padding: 0.5rem 1rem;
            transition: var(--transition);
        }
        
        .btn-primary:hover {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
            transform: translateY(-2px);
        }
        
        .btn-danger {
            background-color: var(--accent-color);
            border-color: var(--accent-color);
            border-radius: var(--border-radius);
        }
        
        .btn-danger:hover {
            background-color: #dc2626;
            border-color: #dc2626;
        }
        
        .prediction-box {
            padding: 1.25rem;
            border-radius: var(--border-radius);
            margin-top: 1.25rem;
            display: none;
            transition: var(--transition);
        }
        
        .prediction-box.benign {
            background-color: rgba(16, 185, 129, 0.1);
            color: #065f46;
            border: 1px solid rgba(16, 185, 129, 0.2);
        }
        
        .prediction-box.malignant {
            background-color: rgba(239, 68, 68, 0.1);
            color: #991b1b;
            border: 1px solid rgba(239, 68, 68, 0.2);
        }
        
        .prediction-box.normal {
            background-color: rgba(59, 130, 246, 0.1);
            color: #1e40af;
            border: 1px solid rgba(59, 130, 246, 0.2);
        }
        
        .progress {
            height: 1.5rem;
            font-size: 0.875rem;
            font-weight: 600;
            border-radius: var(--border-radius);
            background-color: #e5e7eb;
            margin-bottom: 1rem;
        }
        
        .progress-bar {
            transition: width 1s ease;
        }
        
        .scan-history-item {
            border-left: 4px solid var(--primary-color);
            padding: 1rem;
            margin-bottom: 1rem;
            background-color: white;
            border-radius: 0 var(--border-radius) var(--border-radius) 0;
            transition: var(--transition);
        }
        
        .scan-history-item:hover {
            transform: translateX(5px);
            box-shadow: var(--box-shadow);
        }
        
        .scan-history-item.malignant {
            border-left-color: var(--accent-color);
        }
        
        .scan-history-item.benign {
            border-left-color: var(--success-color);
        }
        
        .scan-history-item.normal {
            border-left-color: var(--info-color);
        }
        
        #scanPreview {
            max-width: 100%;
            max-height: 300px;
            border-radius: var(--border-radius);
            object-fit: contain;
            transition: var(--transition);
        }
        
        .comparison-container {
            display: flex;
            gap: 1.25rem;
            margin-top: 1.25rem;
            flex-wrap: wrap;
        }
        
        .comparison-item {
            flex: 1;
            min-width: 250px;
            text-align: center;
            background-color: white;
            padding: 1rem;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            transition: var(--transition);
        }
        
        .comparison-item:hover {
            transform: scale(1.02);
        }
        
        .comparison-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: var(--border-radius);
            margin-bottom: 0.75rem;
        }
        
        .stat-card {
            position: relative;
            overflow: hidden;
            border-radius: var(--border-radius);
        }
        
        .stat-card .icon-bg {
            position: absolute;
            right: -15px;
            bottom: -15px;
            font-size: 5rem;
            opacity: 0.1;
            transform: rotate(-15deg);
            transition: var(--transition);
        }
        
        .stat-card:hover .icon-bg {
            transform: rotate(0deg) scale(1.1);
            opacity: 0.15;
        }
        
        .trend-indicator {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
            border-radius: 1rem;
            margin-left: 0.5rem;
            display: inline-flex;
            align-items: center;
        }
        
        .trend-up {
            background-color: rgba(16, 185, 129, 0.1);
            color: #065f46;
        }
        
        .trend-down {
            background-color: rgba(239, 68, 68, 0.1);
            color: #991b1b;
        }
        
        .heatmap-container {
            height: 300px;
            position: relative;
        }
        
        .tooltip-custom {
            position: absolute;
            background-color: rgba(0, 0, 0, 0.8);
            color: white;
            padding: 0.5rem;
            border-radius: 4px;
            font-size: 0.75rem;
            z-index: 100;
            pointer-events: none;
            display: none;
        }
        
        .timeline {
            position: relative;
            padding-left: 2rem;
        }
        
        .timeline::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 2px;
            background-color: #e5e7eb;
        }
        
        .timeline-item {
            position: relative;
            padding-bottom: 1.5rem;
        }
        
        .timeline-item::before {
            content: '';
            position: absolute;
            left: -2rem;
            top: 0.25rem;
            height: 1rem;
            width: 1rem;
            border-radius: 50%;
            background-color: var(--primary-color);
        }
        
        .timeline-item.malignant::before {
            background-color: var(--accent-color);
        }
        
        .timeline-item.benign::before {
            background-color: var(--success-color);
        }
        
        .timeline-item.normal::before {
            background-color: var(--info-color);
        }
        
        .timeline-date {
            font-size: 0.75rem;
            color: #6b7280;
            margin-bottom: 0.25rem;
        }
        
        .badge-custom {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
            border-radius: 1rem;
            font-weight: 600;
        }
        
        .badge-malignant {
            background-color: rgba(239, 68, 68, 0.1);
            color: #991b1b;
        }
        
        .badge-benign {
            background-color: rgba(16, 185, 129, 0.1);
            color: #065f46;
        }
        
        .badge-normal {
            background-color: rgba(59, 130, 246, 0.1);
            color: #1e40af;
        }
        
        .search-container {
            position: relative;
            margin-bottom: 1rem;
        }
        
        .search-container i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #6b7280;
        }
        
        .search-input {
            padding-left: 2.5rem;
            border-radius: var(--border-radius);
            border: 1px solid #e5e7eb;
            width: 100%;
            transition: var(--transition);
        }
        
        .search-input:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }
        
        .filter-container {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1rem;
            flex-wrap: wrap;
        }
        
        .filter-btn {
            padding: 0.25rem 0.75rem;
            border-radius: 1rem;
            background-color: #e5e7eb;
            color: #4b5563;
            font-size: 0.875rem;
            border: none;
            transition: var(--transition);
        }
        
        .filter-btn:hover, .filter-btn.active {
            background-color: var(--primary-color);
            color: white;
        }
        
        .dropdown-menu {
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            border: none;
            padding: 0.5rem;
        }
        
        .dropdown-item {
            border-radius: var(--border-radius);
            padding: 0.5rem 1rem;
            transition: var(--transition);
        }
        
        .dropdown-item:hover {
            background-color: rgba(37, 99, 235, 0.1);
        }
        
        .form-control, .form-select {
            border-radius: var(--border-radius);
            padding: 0.5rem 1rem;
            border: 1px solid #e5e7eb;
            transition: var(--transition);
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }
        
        .form-label {
            font-weight: 500;
            margin-bottom: 0.5rem;
            color: #4b5563;
        }
        
        .nav-tabs {
            border-bottom: none;
            margin-bottom: 1rem;
        }
        
        .nav-tabs .nav-link {
            border: none;
            border-radius: var(--border-radius);
            padding: 0.5rem 1rem;
            margin-right: 0.5rem;
            color: #4b5563;
            transition: var(--transition);
        }
        
        .nav-tabs .nav-link:hover {
            background-color: rgba(37, 99, 235, 0.05);
        }
        
        .nav-tabs .nav-link.active {
            background-color: var(--primary-color);
            color: white;
        }
        
        .table-responsive {
            border-radius: var(--border-radius);
            overflow: hidden;
        }
        
        .table {
            margin-bottom: 0;
        }
        
        .table th {
            background-color: #f9fafb;
            font-weight: 600;
            color: #4b5563;
            border-bottom-width: 1px;
        }
        
        .table td {
            vertical-align: middle;
        }
        
        .avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: var(--primary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }
        
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
                width: 100%;
                max-width: 250px;
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .comparison-item {
                min-width: 100%;
            }
        }
        
        @media (max-width: 768px) {
            .card-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .card-header .btn {
                margin-top: 0.5rem;
                width: 100%;
            }
            
            .filter-container {
                flex-wrap: nowrap;
                overflow-x: auto;
                padding-bottom: 0.5rem;
                -webkit-overflow-scrolling: touch;
            }
            
            .filter-btn {
                flex: 0 0 auto;
            }
        }
        
        /* Animation classes */
        .fade-in {
            animation: fadeIn 0.5s ease-in-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .pulse {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        
        .skeleton {
            background: linear-gradient(90deg, #f3f4f6 0%, #e5e7eb 50%, #f3f4f6 100%);
            background-size: 200% 100%;
            animation: skeleton 1.5s infinite;
        }
        
        @keyframes skeleton {
            0% { background-position: -100% 0; }
            100% { background-position: 100% 0; }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-auto sidebar d-none d-lg-block" id="sidebar">
                <div class="text-center mb-4">
                    <h4 class="fw-bold">Med AI</h4>
                    <p class="small text-white-50">Medical Decision Support</p>
                </div>
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link active" href="#dashboard-section" data-bs-toggle="tab">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#scan-section" data-bs-toggle="tab">
                            <i class="fas fa-lungs"></i> Scan Analysis
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#history-section" data-bs-toggle="tab">
                            <i class="fas fa-history"></i> Scan History
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#comparison-section" data-bs-toggle="tab">
                            <i class="fas fa-chart-bar"></i> Comparison Tool
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#analytics-section" data-bs-toggle="tab">
                            <i class="fas fa-chart-line"></i> Advanced Analytics
                        </a>
                    </li>
                    <li class="nav-item mt-5">
                        <a class="nav-link" href="signoff.php">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </li>
                </ul>
                <div class="mt-auto text-center text-white-50 small py-3">
                    <p>© 2025 Lung AI</p>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="fw-bold mb-0">Welcome, Dr. <?php echo htmlspecialchars($user['name']); ?></h2>
                        <p class="text-muted">Today is <?php echo date('l, F j, Y'); ?></p>
                    </div>
                    <div class="d-flex align-items-center">
                        <div class="dropdown me-3">
                            <button class="btn btn-light" type="button" id="notificationsDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-bell"></i>
                                <span class="badge bg-danger rounded-pill position-absolute top-0 end-0 translate-middle">3</span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="notificationsDropdown" style="width: 300px;">
                                <li><h6 class="dropdown-header">Notifications</h6></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="#">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-shrink-0">
                                            <i class="fas fa-exclamation-circle text-warning"></i>
                                        </div>
                                        <div class="flex-grow-1 ms-2">
                                            <p class="mb-0">New malignant case detected</p>
                                            <small class="text-muted">5 minutes ago</small>
                                        </div>
                                    </div>
                                </a></li>
                                <li><a class="dropdown-item" href="#">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-shrink-0">
                                            <i class="fas fa-info-circle text-info"></i>
                                        </div>
                                        <div class="flex-grow-1 ms-2">
                                            <p class="mb-0">System update completed</p>
                                            <small class="text-muted">1 hour ago</small>
                                        </div>
                                    </div>
                                </a></li>
                                <li><a class="dropdown-item" href="#">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-shrink-0">
                                            <i class="fas fa-check-circle text-success"></i>
                                        </div>
                                        <div class="flex-grow-1 ms-2">
                                            <p class="mb-0">AI model updated to version 2.3</p>
                                            <small class="text-muted">Yesterday</small>
                                        </div>
                                    </div>
                                </a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-center" href="#">View all notifications</a></li>
                            </ul>
                        </div>
                        <div class="d-lg-none">
                            <button class="btn btn-primary" type="button" id="sidebarToggle">
                                <i class="fas fa-bars"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Tab Content -->
                <div class="tab-content">
                    <!-- Dashboard Section -->
                    <div class="tab-pane fade show active" id="dashboard-section">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="card stat-card bg-white">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <h6 class="text-muted mb-1">Total Scans</h6>
                                                <h3 class="fw-bold mb-0" id="totalScans">0</h3>
                                                <span class="trend-indicator trend-up">
                                                    <i class="fas fa-arrow-up me-1"></i> 12%
                                                </span>
                                            </div>
                                            <div class="rounded-circle p-3 bg-primary bg-opacity-10">
                                                <i class="fas fa-lungs text-primary fs-4"></i>
                                            </div>
                                        </div>
                                        <i class="fas fa-lungs icon-bg text-primary"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card stat-card bg-white">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <h6 class="text-muted mb-1">Malignant Cases</h6>
                                                <h3 class="fw-bold mb-0" id="malignantCount">0</h3>
                                                <span class="trend-indicator trend-down">
                                                    <i class="fas fa-arrow-down me-1"></i> 3%
                                                </span>
                                            </div>
                                            <div class="rounded-circle p-3 bg-danger bg-opacity-10">
                                                <i class="fas fa-exclamation-triangle text-danger fs-4"></i>
                                            </div>
                                        </div>
                                        <i class="fas fa-exclamation-triangle icon-bg text-danger"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card stat-card bg-white">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <h6 class="text-muted mb-1">Benign Cases</h6>
                                                <h3 class="fw-bold mb-0" id="benignCount">0</h3>
                                                <span class="trend-indicator trend-up">
                                                    <i class="fas fa-arrow-up me-1"></i> 8%
                                                </span>
                                            </div>
                                            <div class="rounded-circle p-3 bg-success bg-opacity-10">
                                                <i class="fas fa-check-circle text-success fs-4"></i>
                                            </div>
                                        </div>
                                        <i class="fas fa-check-circle icon-bg text-success"></i>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row mt-4">
                            <div class="col-lg-8">
                                <div class="card">
                                    <div class="card-header">
                                        <div class="d-flex justify-content-between align-items-center w-100">
                                            <h5 class="mb-0"><i class="fas fa-chart-pie"></i> Scan Distribution Trends</h5>
                                            <div class="btn-group">
                                                <button type="button" class="btn btn-sm btn-outline-secondary active" data-period="week">Week</button>
                                                <button type="button" class="btn btn-sm btn-outline-secondary" data-period="month">Month</button>
                                                <button type="button" class="btn btn-sm btn-outline-secondary" data-period="year">Year</button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <div id="scanTrendChart" style="height: 300px;"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-4">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="mb-0"><i class="fas fa-chart-pie"></i> Case Distribution</h5>
                                    </div>
                                    <div class="card-body">
                                        <canvas id="scanDistributionChart" height="220"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row mt-4">
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="mb-0"><i class="fas fa-clock"></i> Recent Activity</h5>
                                    </div>
                                    <div class="card-body p-0">
                                        <div class="timeline p-3">
                                            <div id="recentActivity">
                                                <p class="text-muted text-center py-3">No recent activity</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="mb-0"><i class="fas fa-tasks"></i> Quick Actions</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="row g-3">
                                            <div class="col-6">
                                                <a href="#scan-section" data-bs-toggle="tab" class="btn btn-light w-100 h-100 d-flex flex-column align-items-center justify-content-center p-3">
                                                    <i class="fas fa-upload fs-4 mb-2 text-primary"></i>
                                                    <span>Upload New Scan</span>
                                                </a>
                                            </div>
                                            <div class="col-6">
                                                <a href="#history-section" data-bs-toggle="tab" class="btn btn-light w-100 h-100 d-flex flex-column align-items-center justify-content-center p-3">
                                                    <i class="fas fa-history fs-4 mb-2 text-primary"></i>
                                                    <span>View History</span>
                                                </a>
                                            </div>
                                            <div class="col-6">
                                                <a href="#comparison-section" data-bs-toggle="tab" class="btn btn-light w-100 h-100 d-flex flex-column align-items-center justify-content-center p-3">
                                                    <i class="fas fa-chart-bar fs-4 mb-2 text-primary"></i>
                                                    <span>Compare Scans</span>
                                                </a>
                                            </div>
                                            <div class="col-6">
                                                <a href="#analytics-section" data-bs-toggle="tab" class="btn btn-light w-100 h-100 d-flex flex-column align-items-center justify-content-center p-3">
                                                    <i class="fas fa-chart-line fs-4 mb-2 text-primary"></i>
                                                    <span>Advanced Analytics</span>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Scan Analysis Section -->
                    <div class="tab-pane fade" id="scan-section">
                        <div class="row">
                            <div class="col-lg-5">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="mb-0"><i class="fas fa-upload"></i> Upload Lung Scan</h5>
                                    </div>
                                    <div class="card-body">
                                        <form id="scanUploadForm" enctype="multipart/form-data">
                                            <div class="mb-3">
                                                <label for="scanImage" class="form-label">Select CT Scan Image</label>
                                                <input type="file" class="form-control" id="scanImage" name="scanImage" accept="image/*" required>
                                            </div>
                                            <div class="mb-3">
                                                <label for="scanNotes" class="form-label">Clinical Notes</label>
                                                <textarea class="form-control" id="scanNotes" name="scanNotes" rows="3" placeholder="Enter any relevant clinical information or observations..."></textarea>
                                            </div>
                                            <div class="text-center mb-3">
                                                <div class="position-relative">
                                                    <img id="scanPreview" src="" alt="" style="display: none;" class="mb-3 img-fluid">
                                                    <div class="position-absolute top-50 start-50 translate-middle" id="imageOverlay" style="display: none;">
                                                        <div class="d-flex gap-2">
                                                            <button type="button" class="btn btn-sm btn-light" id="zoomIn">
                                                                <i class="fas fa-search-plus"></i>
                                                            </button>
                                                            <button type="button" class="btn btn-sm btn-light" id="zoomOut">
                                                                <i class="fas fa-search-minus"></i>
                                                            </button>
                                                            <button type="button" class="btn btn-sm btn-light" id="resetZoom">
                                                                <i class="fas fa-undo"></i>
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <button type="submit" class="btn btn-primary w-100">
                                                <i class="fas fa-microscope me-2"></i> Analyze Scan
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-7">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="mb-0"><i class="fas fa-chart-pie"></i> Analysis Results</h5>
                                    </div>
                                    <div class="card-body">
                                        <div id="loadingIndicator" style="display: none;" class="text-center py-5">
                                            <div class="spinner-border text-primary" role="status">
                                                <span class="visually-hidden">Loading...</span>
                                            </div>
                                            <p class="mt-3">Analyzing scan with AI model...</p>
                                            <div class="progress mt-3" style="height: 10px;">
                                                <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%" id="analysisProgress"></div>
                                            </div>
                                        </div>
                                        
                                        <div id="predictionResult" style="display: none;">
                                            <div class="text-center mb-4">
                                                <div class="d-inline-block p-3 rounded-circle mb-3" id="resultIconContainer">
                                                    <i id="resultIcon" class="fas fa-check-circle fs-1"></i>
                                                </div>
                                                <h4 class="mb-1">Prediction: <span id="predictionClass" class="fw-bold"></span></h4>
                                                <p class="text-muted">Confidence: <span id="predictionConfidence"></span></p>
                                            </div>
                                            
                                            <h5 class="mb-3">Probability Distribution</h5>
                                            <div class="mb-3">
                                                <div class="d-flex justify-content-between mb-1">
                                                    <label class="form-label mb-0">Normal</label>
                                                    <span id="normalProb">0%</span>
                                                </div>
                                                                                                <div class="progress">
                                                    <div id="benignProbBar" class="progress-bar bg-success" role="progressbar" style="width: 0%"></div>
                                                </div>
                                            </div>
                                            <div class="mb-3">
                                                <div class="d-flex justify-content-between mb-1">
                                                    <label class="form-label mb-0">Malignant</label>
                                                    <span id="malignantProb">0%</span>
                                                </div>
                                                <div class="progress">
                                                    <div id="malignantProbBar" class="progress-bar bg-danger" role="progressbar" style="width: 0%"></div>
                                                </div>
                                            </div>
                                            
                                            <div id="predictionSummary" class="prediction-box mt-4">
                                                <h5 class="mb-3"><i class="fas fa-info-circle me-2"></i> Analysis Summary</h5>
                                                <p id="predictionText" class="mb-0"></p>
                                            </div>
                                            
                                            <div class="d-flex gap-2 mt-4">
                                                <button id="saveScanBtn" class="btn btn-primary flex-grow-1">
                                                    <i class="fas fa-save me-2"></i> Save Analysis
                                                </button>
                                                <button id="exportPdfBtn" class="btn btn-outline-primary">
                                                    <i class="fas fa-file-pdf"></i>
                                                </button>
                                                <button id="shareAnalysisBtn" class="btn btn-outline-primary">
                                                    <i class="fas fa-share-alt"></i>
                                                </button>
                                            </div>
                                        </div>
                                        
                                        <div id="noPrediction" class="text-center py-5">
                                            <i class="fas fa-cloud-upload-alt fa-4x text-muted mb-3"></i>
                                            <h5>No Scan Analyzed Yet</h5>
                                            <p class="text-muted">Upload a lung CT scan to see AI-powered analysis results</p>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="card mt-4" id="clinicalGuidelines" style="display: none;">
                                    <div class="card-header">
                                        <h5 class="mb-0"><i class="fas fa-stethoscope"></i> Clinical Guidelines</h5>
                                    </div>
                                    <div class="card-body">
                                        <div id="guidelinesContent"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Scan History Section -->
                    <div class="tab-pane fade" id="history-section">
                        <div class="card">
                            <div class="card-header">
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                                    <h5 class="mb-0"><i class="fas fa-history"></i> Scan History</h5>
                                    <div class="d-flex gap-2 flex-wrap">
                                        <div class="search-container">
                                            <i class="fas fa-search"></i>
                                            <input type="text" class="form-control search-input" id="searchHistory" placeholder="Search history...">
                                        </div>
                                        <div class="dropdown">
                                            <button class="btn btn-outline-secondary dropdown-toggle" type="button" id="filterDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                                <i class="fas fa-filter me-1"></i> Filter
                                            </button>
                                            <ul class="dropdown-menu" aria-labelledby="filterDropdown">
                                                <li><h6 class="dropdown-header">By Diagnosis</h6></li>
                                                <li><a class="dropdown-item" href="#" data-filter="all">All Scans</a></li>
                                                <li><a class="dropdown-item" href="#" data-filter="normal">Normal</a></li>
                                                <li><a class="dropdown-item" href="#" data-filter="benign">Benign</a></li>
                                                <li><a class="dropdown-item" href="#" data-filter="malignant">Malignant</a></li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li><h6 class="dropdown-header">By Date</h6></li>
                                                <li><a class="dropdown-item" href="#" data-date="week">Last 7 Days</a></li>
                                                <li><a class="dropdown-item" href="#" data-date="month">Last 30 Days</a></li>
                                                <li><a class="dropdown-item" href="#" data-date="year">Last Year</a></li>
                                            </ul>
                                        </div>
                                        <button class="btn btn-outline-secondary" id="exportHistoryBtn">
                                            <i class="fas fa-download me-1"></i> Export
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Prediction</th>
                                                <th>Confidence</th>
                                                <th>Notes</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody id="scanHistoryTable">
                                            <?php if ($scan_history->num_rows > 0): ?>
                                                <?php while ($scan = $scan_history->fetch_assoc()): ?>
                                                    <tr class="scan-history-row" data-scan-id="<?php echo $scan['id']; ?>" data-prediction="<?php echo strtolower($scan['prediction']); ?>">
                                                        <td><?php echo date('M d, Y - h:i A', strtotime($scan['scan_date'])); ?></td>
                                                        <td>
                                                            <span class="badge-custom badge-<?php echo strtolower($scan['prediction']); ?>">
                                                                <?php echo ucfirst($scan['prediction']); ?>
                                                            </span>
                                                        </td>
                                                        <td><?php echo $scan['confidence']; ?></td>
                                                        <td class="text-truncate" style="max-width: 200px;"><?php echo !empty($scan['notes']) ? htmlspecialchars($scan['notes']) : 'No notes provided'; ?></td>
                                                        <td>
                                                            <div class="btn-group btn-group-sm">
                                                                <button class="btn btn-outline-primary view-scan-btn" data-scan-id="<?php echo $scan['id']; ?>">
                                                                    <i class="fas fa-eye"></i>
                                                                </button>
                                                                <button class="btn btn-outline-primary add-to-comparison-btn" data-scan-id="<?php echo $scan['id']; ?>">
                                                                    <i class="fas fa-plus"></i>
                                                                </button>
                                                                <button class="btn btn-outline-danger delete-scan-btn" data-scan-id="<?php echo $scan['id']; ?>">
                                                                    <i class="fas fa-trash"></i>
                                                                </button>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endwhile; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="5" class="text-center py-4">No scan history available</td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Comparison Tool Section -->
                    <div class="tab-pane fade" id="comparison-section">
                        <div class="card">
                            <div class="card-header">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0"><i class="fas fa-chart-bar"></i> Scan Comparison Tool</h5>
                                    <button id="clearComparisonBtn" class="btn btn-outline-secondary" disabled>
                                        <i class="fas fa-trash me-1"></i> Clear Comparison
                                    </button>
                                </div>
                            </div>
                            <div class="card-body">
                                <p class="text-muted mb-4">Add scans from your history to compare them side by side. This tool helps identify changes over time and compare different cases.</p>
                                
                                <div id="comparisonContainer" class="comparison-container">
                                    <div class="text-center w-100 py-5">
                                        <i class="fas fa-images fa-4x text-muted mb-3"></i>
                                        <h5>No Scans Selected</h5>
                                        <p class="text-muted">Go to Scan History and click <i class="fas fa-plus"></i> on the scans you want to compare</p>
                                    </div>
                                </div>
                                
                                <div id="comparisonAnalysis" style="display: none;" class="mt-4">
                                    <h5 class="mb-3">Comparative Analysis</h5>
                                    <div class="card bg-light">
                                        <div class="card-body">
                                            <div id="comparisonChart" style="height: 300px;"></div>
                                        </div>
                                    </div>
                                    
                                    <div class="mt-4">
                                        <h5 class="mb-3">Key Observations</h5>
                                        <div class="card bg-light">
                                            <div class="card-body" id="comparisonObservations">
                                                <p class="text-muted text-center">Select at least two scans to see comparative observations</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Advanced Analytics Section -->
                    <div class="tab-pane fade" id="analytics-section">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="mb-0"><i class="fas fa-chart-line"></i> Trend Analysis</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <label class="form-label">Select Metric</label>
                                            <select class="form-select" id="trendMetricSelect">
                                                <option value="cases">Case Distribution</option>
                                                <option value="confidence">Confidence Scores</option>
                                                <option value="accuracy">Prediction Accuracy</option>
                                            </select>
                                        </div>
                                        <div id="trendAnalysisChart" style="height: 300px;"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="mb-0"><i class="fas fa-th"></i> Heatmap Analysis</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <label class="form-label">Select Dimension</label>
                                            <select class="form-select" id="heatmapDimensionSelect">
                                                <option value="monthly">Monthly Distribution</option>
                                                <option value="confidence">Confidence Levels</option>
                                                <option value="correlation">Feature Correlation</option>
                                            </select>
                                        </div>
                                        <div class="heatmap-container">
                                            <div id="heatmapChart"></div>
                                            <div class="tooltip-custom" id="heatmapTooltip"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scan View Modal -->
    <div class="modal fade" id="scanViewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Scan Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 text-center">
                            <img id="modalScanImage" src="" alt="Scan Image" class="img-fluid rounded">
                            <div class="btn-group mt-2">
                                <button class="btn btn-sm btn-outline-secondary" id="modalZoomIn">
                                    <i class="fas fa-search-plus"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-secondary" id="modalZoomOut">
                                    <i class="fas fa-search-minus"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-secondary" id="modalResetZoom">
                                    <i class="fas fa-undo"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="mb-0">Analysis Results</h5>
                                <span id="modalDate" class="text-muted small"></span>
                            </div>
                            
                            <div class="mb-3 p-2 rounded" id="modalPredictionBox">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h6 class="mb-0">Prediction:</h6>
                                    <span id="modalPrediction" class="fw-bold"></span>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <h6>Confidence: <span id="modalConfidence"></span></h6>
                            </div>
                            
                            <h6 class="mt-4 mb-2">Probability Distribution</h6>
                            <div class="mb-2">
                                <div class="d-flex justify-content-between mb-1">
                                    <label class="small mb-0">Normal</label>
                                    <span id="modalNormalProb" class="small"></span>
                                </div>
                                <div class="progress" style="height: 8px;">
                                    <div id="modalNormalProbBar" class="progress-bar bg-info" role="progressbar" style="width: 0%"></div>
                                </div>
                            </div>
                            <div class="mb-2">
                                <div class="d-flex justify-content-between mb-1">
                                    <label class="small mb-0">Benign</label>
                                    <span id="modalBenignProb" class="small"></span>
                                </div>
                                <div class="progress" style="height: 8px;">
                                    <div id="modalBenignProbBar" class="progress-bar bg-success" role="progressbar" style="width: 0%"></div>
                                </div>
                            </div>
                            <div class="mb-2">
                                <div class="d-flex justify-content-between mb-1">
                                    <label class="small mb-0">Malignant</label>
                                    <span id="modalMalignantProb" class="small"></span>
                                </div>
                                <div class="progress" style="height: 8px;">
                                    <div id="modalMalignantProbBar" class="progress-bar bg-danger" role="progressbar" style="width: 0%"></div>
                                </div>
                            </div>
                            
                            <div class="mt-4">
                                <h6>Clinical Notes</h6>
                                <p id="modalNotes" class="border p-2 rounded bg-light small"></p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-primary" id="exportModalBtn">
                        <i class="fas fa-file-pdf me-1"></i> Export Report
                    </button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteConfirmModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-sm">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Deletion</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete this scan record? This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" id="confirmDeleteBtn">Delete</button>
                </div>
            </div>
        </div>
    </div>

    <!-- jQuery and Bootstrap JS -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/js/bootstrap.bundle.min.js"></script>

<script>
    $(document).ready(function() {
        // Toggle sidebar on mobile
        $('#sidebarToggle').click(function() {
            $('#sidebar').toggleClass('show');
        });
        
        // Initialize dashboard data
        updateDashboardStats();
        
        // Initialize charts
        initializeCharts();
        
        // Show image preview when file is selected
        $('#scanImage').change(function() {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    $('#scanPreview').attr('src', e.target.result).show();
                    $('#imageOverlay').show();
                }
                reader.readAsDataURL(file);
            }
        });
        
        // Image zoom functionality
        let zoomLevel = 1;
        $('#zoomIn').click(function() {
            zoomLevel += 0.1;
            $('#scanPreview').css('transform', `scale(${zoomLevel})`);
        });
        
        $('#zoomOut').click(function() {
            if (zoomLevel > 0.5) zoomLevel -= 0.1;
            $('#scanPreview').css('transform', `scale(${zoomLevel})`);
        });
        
        $('#resetZoom').click(function() {
            zoomLevel = 1;
            $('#scanPreview').css('transform', 'scale(1)');
        });
        
        // Modal image zoom functionality
        let modalZoomLevel = 1;
        $('#modalZoomIn').click(function() {
            modalZoomLevel += 0.1;
            $('#modalScanImage').css('transform', `scale(${modalZoomLevel})`);
        });
        
        $('#modalZoomOut').click(function() {
            if (modalZoomLevel > 0.5) modalZoomLevel -= 0.1;
            $('#modalScanImage').css('transform', `scale(${modalZoomLevel})`);
        });
        
        $('#modalResetZoom').click(function() {
            modalZoomLevel = 1;
            $('#modalScanImage').css('transform', 'scale(1)');
        });
        
        // Handle scan upload form submission
        $('#scanUploadForm').submit(function(e) {
            e.preventDefault();
            
            if (!$('#scanImage')[0].files[0]) {
                alert('Please select an image to upload');
                return;
            }
            
            // Show loading indicator
            $('#noPrediction').hide();
            $('#predictionResult').hide();
            $('#loadingIndicator').show();
            
            // Simulate progress bar animation
            let progress = 0;
            const progressInterval = setInterval(function() {
                progress += 5;
                if (progress > 100) {
                    clearInterval(progressInterval);
                } else {
                    $('#analysisProgress').css('width', progress + '%');
                }
            }, 100);
            
            // Create form data
            const formData = new FormData();
            formData.append('image', $('#scanImage')[0].files[0]);
            
            // Send to Flask API
            $.ajax({
                url: 'http://localhost:5000/predict',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    // Clear progress interval
                    clearInterval(progressInterval);
                    $('#analysisProgress').css('width', '100%');
                    
                    // Hide loading indicator after a short delay
                    setTimeout(function() {
                        $('#loadingIndicator').hide();
                        
                        // Display prediction results
                        displayPredictionResults(response);
                        
                        // Show clinical guidelines based on prediction
                        showClinicalGuidelines(response.prediction);
                    }, 500);
                },
                error: function(xhr, status, error) {
                    clearInterval(progressInterval);
                    $('#loadingIndicator').hide();
                    alert('Error analyzing scan: ' + error);
                    console.error(xhr.responseText);
                }
            });
        });
        
        // Save scan to history
        $('#saveScanBtn').click(function() {
            const scanData = {
                image: $('#scanPreview').attr('src'),
                prediction: $('#predictionClass').text(),
                confidence: $('#predictionConfidence').text(),
                probabilities: {
                    normal: $('#normalProb').text(),
                    benign: $('#benignProb').text(),
                    malignant: $('#malignantProb').text()
                },
                notes: $('#scanNotes').val()
            };
            
            $.ajax({
                url: 'processes/save_scan.php',
                type: 'POST',
                data: scanData,
                success: function(response) {
                    try {
                        const result = JSON.parse(response);
                        if (result.status === 'success') {
                            // Show success message
                            const toast = `
                                <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1050">
                                    <div class="toast show" role="alert" aria-live="assertive" aria-atomic="true">
                                        <div class="toast-header bg-success text-white">
                                            <i class="fas fa-check-circle me-2"></i>
                                            <strong class="me-auto">Success</strong>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Close"></button>
                                        </div>
                                        <div class="toast-body">
                                            Scan saved successfully to your history.
                                        </div>
                                    </div>
                                </div>
                            `;
                            
                            $('body').append(toast);
                            setTimeout(function() {
                                $('.toast').toast('hide');
                                $('.toast').remove();
                            }, 3000);
                            
                            // Update dashboard stats
                            updateDashboardStats();
                            
                            // Clear form
                            $('#scanUploadForm')[0].reset();
                            $('#scanPreview').hide();
                            $('#imageOverlay').hide();
                            $('#predictionResult').hide();
                            $('#noPrediction').show();
                            $('#clinicalGuidelines').hide();
                            
                            // Refresh scan history if we're on that tab
                            loadScanHistory();
                        } else {
                            alert('Error saving scan: ' + result.message);
                        }
                    } catch (e) {
                        console.error('Error parsing response:', e);
                        alert('Error saving scan. Please try again.');
                    }
                },
                error: function() {
                    alert('Error saving scan. Please try again.');
                }
            });
        });
        
        // View scan details
        $(document).on('click', '.view-scan-btn', function() {
            const scanId = $(this).data('scan-id');
            
            $.ajax({
                url: 'processes/get_scan_details.php',
                type: 'GET',
                data: { id: scanId },
                success: function(response) {
                    try {
                        const scan = JSON.parse(response);
                        
                        // Populate modal with scan details
                        $('#modalScanImage').attr('src', 'uploads/' + scan.image_path);
                        $('#modalPrediction').text(scan.prediction);
                        $('#modalConfidence').text(scan.confidence);
                        $('#modalDate').text(scan.scan_date);
                        $('#modalNotes').text(scan.notes || 'No notes provided');
                        
                        // Set prediction box color
                        $('#modalPredictionBox').removeClass('bg-info-subtle bg-success-subtle bg-danger-subtle');
                        if (scan.prediction.toLowerCase() === 'normal') {
                            $('#modalPredictionBox').addClass('bg-info-subtle');
                        } else if (scan.prediction.toLowerCase() === 'benign') {
                            $('#modalPredictionBox').addClass('bg-success-subtle');
                        } else {
                            $('#modalPredictionBox').addClass('bg-danger-subtle');
                        }
                        
                        // Set probability bars
                        $('#modalNormalProb').text(scan.normal_prob);
                        $('#modalBenignProb').text(scan.benign_prob);
                        $('#modalMalignantProb').text(scan.malignant_prob);
                        
                        $('#modalNormalProbBar').css('width', scan.normal_prob);
                        $('#modalBenignProbBar').css('width', scan.benign_prob);
                        $('#modalMalignantProbBar').css('width', scan.malignant_prob);
                        
                        // Reset zoom level
                        modalZoomLevel = 1;
                        $('#modalScanImage').css('transform', 'scale(1)');
                        
                        // Show modal
                        $('#scanViewModal').modal('show');
                    } catch (e) {
                        console.error('Error parsing response:', e);
                        alert('Error retrieving scan details');
                    }
                },
                error: function() {
                    alert('Error retrieving scan details');
                }
            });
        });
        
       // Add scan to comparison - FIXED
$(document).on('click', '.add-to-comparison-btn', function() {
    const scanId = $(this).data('scan-id');
    console.log("Adding scan to comparison:", scanId);
    
    $.ajax({
        url: 'processes/get_scan_details.php',
        type: 'GET',
        data: { id: scanId },
        // Set these parameters to avoid potential issues with complex data
        processData: true,  
        traditional: true,   
        success: function(response) {
            try {
                const scan = JSON.parse(response);
                addScanToComparison(scan);
                
                // FIX: Properly activate the comparison tab
                var tabElement = document.querySelector('a[href="#comparison-section"]');
                var tab = new bootstrap.Tab(tabElement);
                tab.show();
                
                // Show a toast notification
                const toast = `
                    <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1050">
                        <div class="toast show" role="alert" aria-live="assertive" aria-atomic="true">
                            <div class="toast-header bg-primary text-white">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong class="me-auto">Scan Added</strong>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Close"></button>
                            </div>
                            <div class="toast-body">
                                Scan added to comparison tool.
                            </div>
                        </div>
                    </div>
                `;
                
                $('body').append(toast);
                setTimeout(function() {
                    $('.toast').toast('hide');
                    $('.toast').remove();
                }, 3000);
            } catch (e) {
                console.error('Error parsing response:', e);
                alert('Error retrieving scan details for comparison');
            }
        },
        error: function() {
            alert('Error retrieving scan details for comparison');
        }
    });
});

        
        // Delete scan - FIXED
        $(document).on('click', '.delete-scan-btn', function() {
            const scanId = $(this).data('scan-id');
            $('#confirmDeleteBtn').data('scan-id', scanId);
            $('#deleteConfirmModal').modal('show');
        });
        
        // Confirm delete - FIXED
        $('#confirmDeleteBtn').click(function() {
            const scanId = $(this).data('scan-id');
            
            $.ajax({
                url: 'processes/delete_scan.php',
                type: 'POST',
                data: { id: scanId },
                success: function(response) {
                    try {
                        const result = JSON.parse(response);
                        if (result.status === 'success') {
                            $('#deleteConfirmModal').modal('hide');
                            
                            // Remove the row from the table
                            $(`tr[data-scan-id="${scanId}"]`).fadeOut(300, function() {
                                $(this).remove();
                                
                                // If no more rows, show empty message
                                if ($('#scanHistoryTable tr').length === 0) {
                                    $('#scanHistoryTable').html('<tr><td colspan="5" class="text-center py-4">No scan history available</td></tr>');
                                }
                            });
                            
                            // Update dashboard stats
                            updateDashboardStats();
                            
                            // Show success message
                            const toast = `
                                <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1050">
                                    <div class="toast show" role="alert" aria-live="assertive" aria-atomic="true">
                                        <div class="toast-header bg-success text-white">
                                            <i class="fas fa-check-circle me-2"></i>
                                            <strong class="me-auto">Success</strong>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Close"></button>
                                        </div>
                                        <div class="toast-body">
                                            Scan record deleted successfully.
                                        </div>
                                    </div>
                                </div>
                            `;
                            
                            $('body').append(toast);
                            setTimeout(function() {
                                $('.toast').toast('hide');
                                $('.toast').remove();
                            }, 3000);
                        } else {
                            alert('Error deleting scan: ' + result.message);
                        }
                    } catch (e) {
                        console.error('Error parsing response:', e);
                        alert('Error deleting scan. Please try again.');
                    }
                },
                error: function() {
                    alert('Error deleting scan. Please try again.');
                }
            });
        });
        
        // Clear comparison - FIXED
        $('#clearComparisonBtn').click(function() {
            $('#comparisonContainer').html(`
                <div class="text-center w-100 py-5">
                    <i class="fas fa-images fa-4x text-muted mb-3"></i>
                    <h5>No Scans Selected</h5>
                    <p class="text-muted">Go to Scan History and click <i class="fas fa-plus"></i> on the scans you want to compare</p>
                </div>
            `);
            $('#comparisonAnalysis').hide();
            $(this).prop('disabled', true);
        });
        
        // Search history functionality
        $('#searchHistory').on('keyup', function() {
            const searchTerm = $(this).val().toLowerCase();
            
            $('.scan-history-row').each(function() {
                const itemText = $(this).text().toLowerCase();
                if (itemText.includes(searchTerm)) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        });
        
        // Filter dropdown functionality
        $('.dropdown-item[data-filter]').click(function(e) {
            e.preventDefault();
            const filter = $(this).data('filter');
            
            if (filter === 'all') {
                $('.scan-history-row').show();
            } else {
                $('.scan-history-row').hide();
                $(`.scan-history-row[data-prediction="${filter}"]`).show();
            }
        });
        
        // Function to display prediction results
        function displayPredictionResults(response) {
            // Extract probabilities
            const normalProb = response.probabilities.normal;
            const benignProb = response.probabilities.benign;
            const malignantProb = response.probabilities.malignant;
            
            // Update UI elements
            $('#predictionClass').text(response.prediction);
            $('#predictionConfidence').text(response.confidence);
            
            // Set probability bars
            $('#normalProb').text(normalProb);
            $('#benignProb').text(benignProb);
            $('#malignantProb').text(malignantProb);
            
            $('#normalProbBar').css('width', normalProb);
            $('#benignProbBar').css('width', benignProb);
            $('#malignantProbBar').css('width', malignantProb);
            
            // Set result icon and container color
            $('#resultIconContainer').removeClass('bg-info-subtle bg-success-subtle bg-danger-subtle');
            $('#resultIcon').removeClass('fa-check-circle fa-exclamation-circle fa-times-circle text-info text-success text-danger');
            
            switch(response.prediction.toLowerCase()) {
                case 'normal':
                    $('#resultIconContainer').addClass('bg-info-subtle');
                    $('#resultIcon').addClass('fa-check-circle text-info');
                    break;
                case 'benign':
                    $('#resultIconContainer').addClass('bg-success-subtle');
                    $('#resultIcon').addClass('fa-exclamation-circle text-success');
                    break;
                case 'malignant':
                    $('#resultIconContainer').addClass('bg-danger-subtle');
                    $('#resultIcon').addClass('fa-times-circle text-danger');
                    break;
            }
            
            // Set prediction summary box
            const predictionBox = $('#predictionSummary');
            predictionBox.removeClass('benign malignant normal');
            predictionBox.addClass(response.prediction.toLowerCase());
            
            // Set prediction text based on result
            let predictionText = '';
            switch(response.prediction.toLowerCase()) {
                case 'normal':
                    predictionText = 'The scan appears to be normal with no significant abnormalities detected. The lung tissue shows normal architecture without evidence of nodules or masses. Regular follow-up as per standard protocol is recommended.';
                    break;
                case 'benign':
                    predictionText = 'The scan shows characteristics consistent with benign nodules. Features suggest non-malignant growth patterns, regular borders, and absence of invasive characteristics. While likely non-cancerous, clinical correlation and follow-up imaging in 3-6 months may be warranted to monitor for any changes.';
                    break;
                case 'malignant':
                    predictionText = 'The scan shows features highly suspicious for malignancy. The AI model has detected irregular borders, spiculated margins, and density patterns consistent with cancerous growth. Immediate clinical correlation, additional diagnostic procedures (biopsy), and potential intervention should be considered. Urgent referral to oncology is recommended.';
                    break;
            }
            $('#predictionText').text(predictionText);
            
            // Show prediction result
            $('#predictionResult').show();
        }
        
        // Function to show clinical guidelines
        function showClinicalGuidelines(prediction) {
            let guidelinesContent = '';
            
            switch(prediction.toLowerCase()) {
                case 'normal':
                    guidelinesContent = `
                        <h6 class="mb-3">Recommended Actions for Normal Scan</h6>
                        <ul class="list-group mb-3">
                            <li class="list-group-item d-flex align-items-center">
                                <i class="fas fa-check-circle text-success me-2"></i>
                                <div>
                                    <strong>Regular Screening</strong>
                                    <p class="mb-0 small text-muted">Continue routine screening as per age and risk factor guidelines</p>
                                </div>
                            </li>
                            <li class="list-group-item d-flex align-items-center">
                                <i class="fas fa-check-circle text-success me-2"></i>
                                <div>
                                    <strong>Risk Assessment</strong>
                                    <p class="mb-0 small text-muted">Review smoking history and other risk factors</p>
                                </div>
                            </li>
                            <li class="list-group-item d-flex align-items-center">
                                <i class="fas fa-check-circle text-success me-2"></i>
                                <div>
                                    <strong>Patient Education</strong>
                                    <p class="mb-0 small text-muted">Discuss importance of continued screening and risk reduction</p>
                                </div>
                            </li>
                        </ul>
                        <p class="small text-muted">Based on ACR Lung-RADS® version 1.1 and NCCN Guidelines®</p>
                    `;
                    break;
                case 'benign':
                    guidelinesContent = `
                        <h6 class="mb-3">Recommended Actions for Benign Finding</h6>
                        <ul class="list-group mb-3">
                            <li class="list-group-item d-flex align-items-center">
                                <i class="fas fa-exclamation-circle text-warning me-2"></i>
                                <div>
                                    <strong>Follow-up Imaging</strong>
                                    <p class="mb-0 small text-muted">Repeat CT scan in 3-6 months to assess stability</p>
                                </div>
                            </li>
                            <li class="list-group-item d-flex align-items-center">
                                <i class="fas fa-exclamation-circle text-warning me-2"></i>
                                <div>
                                    <strong>Clinical Correlation</strong>
                                    <p class="mb-0 small text-muted">Review patient symptoms and risk factors</p>
                                </div>
                            </li>
                            <li class="list-group-item d-flex align-items-center">
                                <i class="fas fa-exclamation-circle text-warning me-2"></i>
                                <div>
                                    <strong>Consider PET/CT</strong>
                                    <p class="mb-0 small text-muted">For nodules >8mm or with concerning features</p>
                                </div>
                            </li>
                        </ul>
                        <p class="small text-muted">Based on Fleischner Society 2017 Guidelines and NCCN Guidelines®</p>
                    `;
                    break;
                case 'malignant':
                    guidelinesContent = `
                        <h6 class="mb-3">Recommended Actions for Suspected Malignancy</h6>
                        <ul class="list-group mb-3">
                            <li class="list-group-item d-flex align-items-center">
                                <i class="fas fa-exclamation-triangle text-danger me-2"></i>
                                <div>
                                    <strong>Urgent Referral</strong>
                                    <p class="mb-0 small text-muted">Immediate referral to pulmonology/thoracic surgery</p>
                                </div>
                            </li>
                            <li class="list-group-item d-flex align-items-center">
                                <i class="fas fa-exclamation-triangle text-danger me-2"></i>
                                <div>
                                    <strong>Tissue Diagnosis</strong>
                                    <p class="mb-0 small text-muted">Consider CT-guided biopsy, EBUS, or surgical biopsy</p>
                                </div>
                            </li>
                            <li class="list-group-item d-flex align-items-center">
                                <i class="fas fa-exclamation-triangle text-danger me-2"></i>
                                <div>
                                    <strong>Staging Workup</strong>
                                    <p class="mb-0 small text-muted">PET/CT scan, brain MRI, pulmonary function tests</p>
                                </div>
                            </li>
                            <li class="list-group-item d-flex align-items-center">
                                <i class="fas fa-exclamation-triangle text-danger me-2"></i>
                                <div>
                                    <strong>Multidisciplinary Discussion</strong>
                                    <p class="mb-0 small text-muted">Present at tumor board for treatment planning</p>
                                </div>
                            </li>
                        </ul>
                        <p class="small text-muted">Based on NCCN Guidelines® for Non-Small Cell Lung Cancer v3.2022</p>
                    `;
                    break;
            }
            
            $('#guidelinesContent').html(guidelinesContent);
            $('#clinicalGuidelines').fadeIn();
        }
        
        // Function to update dashboard statistics
        function updateDashboardStats() {
            $.ajax({
                url: 'processes/get_dashboard_stats.php',
                type: 'GET',
                success: function(response) {
                    try {
                        const stats = JSON.parse(response);
                        
                        // Update counters with animation
                        animateCounter('#totalScans', stats.total || 0);
                        animateCounter('#malignantCount', stats.malignant || 0);
                        animateCounter('#benignCount', stats.benign || 0);
                        
                        // Update recent activity
                        if (stats.recent_activity && stats.recent_activity.length > 0) {
                            let activityHtml = '';
                            stats.recent_activity.forEach(function(activity) {
                                activityHtml += `
                                    <div class="timeline-item ${activity.prediction.toLowerCase()}">
                                        <div class="timeline-date">${activity.time_ago}</div>
                                        <div class="d-flex align-items-center">
                                            <span class="badge-custom badge-${activity.prediction.toLowerCase()} me-2">${activity.prediction}</span>
                                            <span>scan analyzed</span>
                                        </div>
                                    </div>
                                `;
                            });
                            $('#recentActivity').html(activityHtml);
                        }
                        
                        // Update chart data
                        updateChartData(stats);
                    } catch (e) {
                        console.error('Error parsing dashboard statistics:', e);
                    }
                },
                error: function() {
                    console.error('Error fetching dashboard statistics');
                }
            });
        }
        
        // Function to initialize charts
        function initializeCharts() {
            // Distribution chart
            const ctx = document.getElementById('scanDistributionChart').getContext('2d');
            window.scanDistributionChart = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['Normal', 'Benign', 'Malignant'],
                    datasets: [{
                        data: [0, 0, 0],
                        backgroundColor: ['#3b82f6', '#10b981', '#ef4444'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '70%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                usePointStyle: true,
                                padding: 15
                            }
                        }
                    }
                }
            });
            
            // Initialize trend chart with ApexCharts
            window.scanTrendChart = new ApexCharts(document.querySelector("#scanTrendChart"), {
                chart: {
                    type: 'area',
                    height: 300,
                    toolbar: {
                        show: false
                    },
                    fontFamily: 'Inter, sans-serif'
                },
                series: [
                    {
                        name: 'Normal',
                        data: [0, 0, 0, 0, 0, 0, 0]
                    },
                    {
                        name: 'Benign',
                        data: [0, 0, 0, 0, 0, 0, 0]
                    },
                    {
                        name: 'Malignant',
                        data: [0, 0, 0, 0, 0, 0, 0]
                    }
                ],
                colors: ['#3b82f6', '#10b981', '#ef4444'],
                fill: {
                    type: 'gradient',
                    gradient: {
                        shadeIntensity: 1,
                        opacityFrom: 0.7,
                        opacityTo: 0.3,
                        stops: [0, 100]
                    }
                },
                stroke: {
                    curve: 'smooth',
                    width: 3
                },
                dataLabels: {
                    enabled: false
                },
                xaxis: {
                    categories: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                    labels: {
                        style: {
                            colors: '#64748b'
                        }
                    }
                },
                yaxis: {
                    labels: {
                        style: {
                            colors: '#64748b'
                        }
                    }
                },
                legend: {
                    position: 'top',
                    horizontalAlign: 'right'
                },
                grid: {
                    borderColor: '#e2e8f0',
                    strokeDashArray: 5
                }
            });
            
            window.scanTrendChart.render();
            
            // Initialize comparison chart (ready for comparison functionality)
            window.comparisonChart = new ApexCharts(document.querySelector("#comparisonChart"), {
                chart: {
                    type: 'bar',
                    height: 300,
                    stacked: true,
                    toolbar: {
                        show: false
                    },
                    fontFamily: 'Inter, sans-serif'
                },
                series: [
                    {
                        name: 'Normal',
                        data: [0, 0, 0]
                    },
                    {
                        name: 'Benign',
                        data: [0, 0, 0]
                    },
                    {
                        name: 'Malignant',
                        data: [0, 0, 0]
                    }
                ],
                colors: ['#3b82f6', '#10b981', '#ef4444'],
                plotOptions: {
                    bar: {
                        horizontal: false,
                        columnWidth: '55%',
                        borderRadius: 5
                    },
                },
                dataLabels: {
                    enabled: false
                },
                xaxis: {
                    categories: ['Scan 1', 'Scan 2', 'Scan 3'],
                    labels: {
                        style: {
                            colors: '#64748b'
                        }
                    }
                },
                yaxis: {
                    labels: {
                        style: {
                            colors: '#64748b'
                        },
                        formatter: function(value) {
                            return value.toFixed(0) + '%';
                        }
                    }
                },
                legend: {
                    position: 'top',
                    horizontalAlign: 'right'
                },
                grid: {
                    borderColor: '#e2e8f0',
                    strokeDashArray: 5
                }
            });
            
            window.comparisonChart.render();
            
            // Initialize trend analysis chart
            window.trendAnalysisChart = new ApexCharts(document.querySelector("#trendAnalysisChart"), {
                chart: {
                    type: 'line',
                    height: 300,
                    toolbar: {
                        show: false
                    },
                    fontFamily: 'Inter, sans-serif'
                },
                series: [
                    {
                        name: 'Normal',
                        data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
                    },
                    {
                        name: 'Benign',
                        data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
                    },
                    {
                        name: 'Malignant',
                        data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
                    }
                ],
                colors: ['#3b82f6', '#10b981', '#ef4444'],
                stroke: {
                    curve: 'smooth',
                    width: 3
                },
                markers: {
                    size: 4,
                    strokeWidth: 0
                },
                xaxis: {
                    categories: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                    labels: {
                        style: {
                            colors: '#64748b'
                        }
                    }
                },
                yaxis: {
                    labels: {
                        style: {
                            colors: '#64748b'
                        }
                    }
                },
                legend: {
                    position: 'top',
                    horizontalAlign: 'right'
                },
                grid: {
                    borderColor: '#e2e8f0',
                    strokeDashArray: 5
                }
            });
            
            window.trendAnalysisChart.render();
            
            // Initialize heatmap chart
            window.heatmapChart = new ApexCharts(document.querySelector("#heatmapChart"), {
                chart: {
                    type: 'heatmap',
                    height: 300,
                    toolbar: {
                        show: false
                    },
                    fontFamily: 'Inter, sans-serif'
                },
                series: generateHeatmapData(),
                dataLabels: {
                    enabled: false
                },
                colors: ["#2563eb"],
                xaxis: {
                    categories: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                    labels: {
                        style: {
                            colors: '#64748b'
                        }
                    }
                },
                yaxis: {
                    labels: {
                        style: {
                            colors: '#64748b'
                        }
                    }
                },
                tooltip: {
                    y: {
                        formatter: function(value) {
                            return value + " cases";
                        }
                    }
                }
            });
            
            window.heatmapChart.render();
        }
        
        // Function to update chart data
        function updateChartData(stats) {
            // Update distribution chart
            window.scanDistributionChart.data.datasets[0].data = [
                stats.normal || 0,
                stats.benign || 0,
                stats.malignant || 0
            ];
            window.scanDistributionChart.update();
            
            // Update trend data
            generateDemoTrendData();
        }
        
        // Function to load scan history
        function loadScanHistory() {
            $.ajax({
                url: 'processes/get_scan_history.php',
                type: 'GET',
                success: function(response) {
                    try {
                        const history = JSON.parse(response);
                        
                        if (history.length > 0) {
                            let historyHtml = '';
                            history.forEach(function(scan) {
                                historyHtml += `
                                    <tr class="scan-history-row" data-scan-id="${scan.id}" data-prediction="${scan.prediction.toLowerCase()}">
                                        <td>${scan.scan_date}</td>
                                        <td>
                                            <span class="badge-custom badge-${scan.prediction.toLowerCase()}">
                                                ${scan.prediction}
                                            </span>
                                        </td>
                                        <td>${scan.confidence}</td>
                                        <td class="text-truncate" style="max-width: 200px;">${scan.notes || 'No notes provided'}</td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-outline-primary view-scan-btn" data-scan-id="${scan.id}">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button class="btn btn-outline-primary add-to-comparison-btn" data-scan-id="${scan.id}">
                                                    <i class="fas fa-plus"></i>
                                                </button>
                                                <button class="btn btn-outline-danger delete-scan-btn" data-scan-id="${scan.id}">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                `;
                            });
                            $('#scanHistoryTable').html(historyHtml);
                        }
                    } catch (e) {
                        console.error('Error parsing response:', e);
                    }
                },
                error: function() {
                    console.error('Error loading scan history');
                }
            });
        }
        
        // Function to add scan to comparison - FIXED
        function addScanToComparison(scan) {
            // Clear placeholder if it exists
            if ($('#comparisonContainer .text-center.w-100').length) {
                $('#comparisonContainer').empty();
            }
            
            // Check if we already have 3 scans for comparison
            if ($('#comparisonContainer .comparison-item').length >= 3) {
                alert('You can compare up to 3 scans at a time. Please clear the comparison first.');
                return;
            }
            
            // Check if this scan is already in the comparison
            if ($(`#comparisonContainer .comparison-item[data-scan-id="${scan.id}"]`).length) {
                alert('This scan is already in the comparison.');
                return;
            }
            
            // Convert probability strings to numbers for visualization
            const normalProb = parseFloat(scan.normal_prob);
            const benignProb = parseFloat(scan.benign_prob);
            const malignantProb = parseFloat(scan.malignant_prob);
            
            // Get badge color based on prediction
            let badgeClass = 'bg-info';
            if (scan.prediction.toLowerCase() === 'benign') {
                badgeClass = 'bg-success';
            } else if (scan.prediction.toLowerCase() === 'malignant') {
                badgeClass = 'bg-danger';
            }
            
            // Create comparison item
            const comparisonItem = `
                <div class="comparison-item" data-scan-id="${scan.id}">
                    <div class="position-relative">
                        <img src="uploads/${scan.image_path}" class="comparison-image" alt="Scan Image">
                        <span class="position-absolute top-0 end-0 m-2 badge ${badgeClass}">
                            ${scan.prediction}
                        </span>
                    </div>
                    <div class="mt-3">
                        <h6 class="mb-1">Confidence: ${scan.confidence}</h6>
                        <p class="small text-muted mb-2">${scan.scan_date}</p>
                        
                        <div class="mb-2">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="small">Normal</span>
                                <span class="small">${scan.normal_prob}</span>
                            </div>
                            <div class="progress" style="height: 6px;">
                                <div class="progress-bar bg-info" role="progressbar" style="width: ${scan.normal_prob}"></div>
                            </div>
                        </div>
                        
                        <div class="mb-2">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="small">Benign</span>
                                <span class="small">${scan.benign_prob}</span>
                            </div>
                            <div class="progress" style="height: 6px;">
                                <div class="progress-bar bg-success" role="progressbar" style="width: ${scan.benign_prob}"></div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="small">Malignant</span>
                                <span class="small">${scan.malignant_prob}</span>
                            </div>
                            <div class="progress" style="height: 6px;">
                                <div class="progress-bar bg-danger" role="progressbar" style="width: ${scan.malignant_prob}"></div>
                            </div>
                        </div>
                        
                        <button class="btn btn-sm btn-outline-danger w-100 remove-comparison-item">
                            <i class="fas fa-times me-1"></i> Remove
                        </button>
                    </div>
                </div>
            `;
            
            // Add to container
            $('#comparisonContainer').append(comparisonItem);
            
            // Enable clear button
            $('#clearComparisonBtn').prop('disabled', false);
            
            // Handle remove button
            $('.remove-comparison-item').off('click').on('click', function() {
                $(this).closest('.comparison-item').remove();
                
                // If no items left, show placeholder
                if ($('#comparisonContainer .comparison-item').length === 0) {
                    $('#comparisonContainer').html(`
                        <div class="text-center w-100 py-5">
                            <i class="fas fa-images fa-4x text-muted mb-3"></i>
                            <h5>No Scans Selected</h5>
                            <p class="text-muted">Go to Scan History and click <i class="fas fa-plus"></i> on the scans you want to compare</p>
                        </div>
                    `);
                    $('#comparisonAnalysis').hide();
                    $('#clearComparisonBtn').prop('disabled', true);
                } else {
                    updateComparisonAnalysis();
                }
            });
            
            // Update comparison analysis if we have at least 2 scans
            if ($('#comparisonContainer .comparison-item').length >= 2) {
                updateComparisonAnalysis();
            }
        }
        
        // Function to update comparison analysis
        function updateComparisonAnalysis() {
            // Get data from comparison items
            const comparisonData = [];
            
            $('#comparisonContainer .comparison-item').each(function() {
                const scanId = $(this).data('scan-id');
                const date = $(this).find('.small.text-muted').text();
                
                // Parse probability values (remove % if present)
                const normalText = $(this).find('.d-flex:eq(0) .small:eq(1)').text();
                const benignText = $(this).find('.d-flex:eq(1) .small:eq(1)').text();
                const malignantText = $(this).find('.d-flex:eq(2) .small:eq(1)').text();
                
                const parseProb = (text) => {
                    return parseFloat(text.replace('%', ''));
                };
                
                comparisonData.push({
                    id: scanId,
                    date: date,
                    normal: parseProb(normalText),
                    benign: parseProb(benignText),
                    malignant: parseProb(malignantText)
                });
            });
            
            if (comparisonData.length >= 2) {
                // Show comparison analysis
                $('#comparisonAnalysis').show();
                
                // Update comparison chart
                updateComparisonChart(comparisonData);
                
                // Generate observations based on the comparison
                updateComparisonObservations(comparisonData);
            } else {
                $('#comparisonAnalysis').hide();
            }
        }
        
        // Function to update comparison chart
        function updateComparisonChart(data) {
            // Prepare data for chart
            const categories = data.map(item => {
                // Format date to something shorter
                return item.date.split(' - ')[0]; // Get just the date part
            });
            
            const normalData = data.map(item => item.normal);
            const benignData = data.map(item => item.benign);
            const malignantData = data.map(item => item.malignant);
            
            // Update chart
            window.comparisonChart.updateOptions({
                xaxis: {
                    categories: categories
                },
                series: [
                    {
                        name: 'Normal',
                        data: normalData
                    },
                    {
                        name: 'Benign',
                        data: benignData
                    },
                    {
                        name: 'Malignant',
                        data: malignantData
                    }
                ]
            });
        }
        
        // Function to update comparison observations
        function updateComparisonObservations(data) {
            // Generate observations HTML
            let observationsHtml = '';
            
            // Check for changes in most probable class
            const predictions = data.map(item => {
                const probs = [
                    { class: 'normal', value: item.normal },
                    { class: 'benign', value: item.benign },
                    { class: 'malignant', value: item.malignant }
                ];
                return probs.reduce((prev, current) => (prev.value > current.value) ? prev : current).class;
            });
            
            const uniquePredictions = [...new Set(predictions)];
            
            if (uniquePredictions.length === 1) {
                // All scans have same prediction
                observationsHtml += `
                    <div class="alert alert-info">
                        <h6 class="mb-2"><i class="fas fa-info-circle me-2"></i>Consistent Classification</h6>
                        <p class="mb-0">All selected scans have been classified as <strong>${uniquePredictions[0]}</strong>, 
                        indicating consistency in the findings across these images.</p>
                    </div>
                `;
            } else {
                // Mixed predictions
                observationsHtml += `
                    <div class="alert alert-warning">
                        <h6 class="mb-2"><i class="fas fa-exclamation-circle me-2"></i>Varied Classifications</h6>
                        <p class="mb-0">The selected scans show different classifications, which may indicate disease progression 
                        or different views/qualities of the scan images. Clinical correlation is recommended.</p>
                    </div>
                `;
            }
            
            // Check for trends in malignancy if more than 2 scans and ordered by date
            if (data.length > 2) {
                // Sort by date (assuming the date is consistently formatted)
                const sortedData = [...data].sort((a, b) => new Date(a.date) - new Date(b.date));
                
                // Check malignant probability trend
                const firstScan = sortedData[0];
                const lastScan = sortedData[sortedData.length - 1];
                const malignantChange = lastScan.malignant - firstScan.malignant;
                
                if (Math.abs(malignantChange) > 5) {
                    const trendDirection = malignantChange > 0 ? 'increasing' : 'decreasing';
                    const alertClass = malignantChange > 0 ? 'danger' : 'success';
                    const iconClass = malignantChange > 0 ? 'arrow-up' : 'arrow-down';
                    
                    observationsHtml += `
                        <div class="alert alert-${alertClass}">
                            <h6 class="mb-2"><i class="fas fa-${iconClass} me-2"></i>Malignancy Probability ${trendDirection.charAt(0).toUpperCase() + trendDirection.slice(1)}</h6>
                            <p class="mb-0">The probability of malignancy has been ${trendDirection} from ${firstScan.malignant.toFixed(1)}% 
                            to ${lastScan.malignant.toFixed(1)}% over time. This may indicate ${malignantChange > 0 ? 
                            'disease progression requiring closer follow-up' : 
                            'improvement or response to treatment'}.</p>
                        </div>
                    `;
                }
            }
            
            // Add clinical recommendations
            observationsHtml += `
                <div class="alert alert-light border">
                    <h6 class="mb-2"><i class="fas fa-stethoscope me-2"></i>Clinical Recommendation</h6>
                    <p class="mb-0">Based on the comparison of these scans, consider: 
                    ${uniquePredictions.includes('malignant') ? 
                    '<strong>Close follow-up and potential intervention</strong> due to malignant features detected in at least one scan.' : 
                    '<strong>Routine follow-up</strong> as the scans do not show clearly malignant features.'}
                    </p>
                </div>
            `;
            
            // Update the HTML
            $('#comparisonObservations').html(observationsHtml);
        }
        
        // Function to generate heatmap data
        function generateHeatmapData() {
            const categories = ['Normal', 'Benign', 'Malignant'];
            const series = [];
            
            categories.forEach(function(category) {
                const data = [];
                for (let i = 0; i < 12; i++) {
                    data.push({
                        x: i,
                        y: Math.floor(Math.random() * 10) + 1
                    });
                }
                series.push({
                    name: category,
                    data: data
                });
            });
            
            return series;
        }
        
        // Function to animate counter
        function animateCounter(selector, target) {
            const $counter = $(selector);
            const current = parseInt($counter.text()) || 0;
            const increment = (target - current) / 20;
            
            if (increment === 0) return;
            
            let count = current;
            const timer = setInterval(function() {
                count += increment;
                if ((increment > 0 && count >= target) || (increment < 0 && count <= target)) {
                    clearInterval(timer);
                    $counter.text(target);
                } else {
                    $counter.text(Math.round(count));
                }
            }, 50);
        }
        
        // Function to generate demo trend data
        function generateDemoTrendData() {
            // Generate some random data for demonstration
            const normalData = [15, 12, 18, 20, 15, 10, 14];
            const benignData = [8, 10, 12, 15, 10, 8, 9];
            const malignantData = [5, 7, 4, 6, 8, 5, 3];
            
            // Update trend chart
            window.scanTrendChart.updateSeries([
                { name: 'Normal', data: normalData },
                { name: 'Benign', data: benignData },
                { name: 'Malignant', data: malignantData }
            ]);
        }
        
        // Setup trend analysis options
        $('#trendMetricSelect').change(function() {
            const selected = $(this).val();
            let series = [];
            
            switch (selected) {
                case 'cases':
                    series = [
                        { name: 'Normal', data: [12, 15, 10, 14, 18, 12, 15, 10, 12, 15, 10, 14] },
                        { name: 'Benign', data: [8, 10, 12, 9, 10, 8, 12, 10, 8, 10, 12, 9] },
                        { name: 'Malignant', data: [5, 7, 4, 6, 8, 5, 3, 7, 5, 7, 4, 6] }
                    ];
                    break;
                case 'confidence':
                    series = [
                        { name: 'Normal', data: [75, 78, 72, 80, 76, 75, 79, 75, 78, 72, 80, 77] },
                        { name: 'Benign', data: [70, 72, 68, 74, 70, 72, 76, 70, 72, 68, 74, 70] },
                        { name: 'Malignant', data: [88, 85, 90, 87, 89, 91, 86, 88, 85, 90, 87, 89] }
                    ];
                    break;
                case 'accuracy':
                    series = [
                        { name: 'Overall Accuracy', data: [92, 91, 93, 92, 94, 93, 95, 92, 91, 93, 92, 94] }
                    ];
                    break;
            }
            
            window.trendAnalysisChart.updateSeries(series);
        });
        
        // Setup heatmap dimensions
        $('#heatmapDimensionSelect').change(function() {
            const selected = $(this).val();
            let series = [];
            
            switch (selected) {
                case 'monthly':
                    series = generateHeatmapData();
                    break;
                case 'confidence':
                    const confidenceLevels = ['90-100%', '80-90%', '70-80%', '60-70%', '50-60%'];
                    const diagnoses = ['Normal', 'Benign', 'Malignant'];
                    
                    series = confidenceLevels.map((level, i) => {
                        return {
                            name: level,
                            data: diagnoses.map((diagnosis, j) => {
                                let value;
                                if (j === 0) { // Normal
                                    value = Math.floor(Math.random() * 15) + (5 - i) * 5;
                                } else if (j === 1) { // Benign
                                    value = Math.floor(Math.random() * 12) + (5 - i) * 4;
                                } else { // Malignant
                                    value = Math.floor(Math.random() * 10) + (5 - i) * 3;
                                }
                                return { x: diagnosis, y: value };
                            })
                        };
                    });
                    break;
                case 'correlation':
                    const features = ['Size', 'Borders', 'Density', 'Location', 'Texture'];
                    series = features.map((feature) => {
                        return {
                            name: feature,
                            data: [
                                { x: 'Normal', y: Math.random() * 0.4 },
                                { x: 'Benign', y: Math.random() * 0.3 + 0.3 },
                                { x: 'Malignant', y: Math.random() * 0.3 + 0.6 }
                            ]
                        };
                    });
                    break;
            }
            
            window.heatmapChart.updateSeries(series);
        });
        
        // Initialize with demo data
        setTimeout(function() {
            generateDemoTrendData();
            
            // Update distribution chart with sample data
            window.scanDistributionChart.data.datasets[0].data = [35, 45, 20];
            window.scanDistributionChart.update();
            
            // Set counters
            $('#totalScans').text('100');
            $('#malignantCount').text('20');
            $('#benignCount').text('45');
        }, 1000);
        
        // Load scan history on page load
        loadScanHistory();
    });
</script>
