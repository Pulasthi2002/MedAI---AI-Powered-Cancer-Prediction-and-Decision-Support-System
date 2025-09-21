<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

include 'config.php';

// Get admin information
$admin_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT name FROM users WHERE id = ?");
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$result = $stmt->get_result();
$admin = $result->fetch_assoc();
$admin_name = $admin['name'];

// Get system statistics
// Total users
$stmt = $conn->prepare("SELECT COUNT(*) as total_users FROM users");
$stmt->execute();
$result = $stmt->get_result();
$total_users = $result->fetch_assoc()['total_users'];

// Total doctors
$stmt = $conn->prepare("SELECT COUNT(*) as total_doctors FROM users WHERE role = 'doctor'");
$stmt->execute();
$result = $stmt->get_result();
$total_doctors = $result->fetch_assoc()['total_doctors'];

// Total predictions
$stmt = $conn->prepare("SELECT COUNT(*) as total_predictions FROM predictions");
$stmt->execute();
$result = $stmt->get_result();
$total_predictions = $result->fetch_assoc()['total_predictions'];

// Prediction breakdown
$stmt = $conn->prepare("
    SELECT 
        scan_type, 
        prediction_result, 
        COUNT(*) as count 
    FROM predictions 
    GROUP BY scan_type, prediction_result
");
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

// Recent users
$stmt = $conn->prepare("SELECT * FROM users ORDER BY created_at DESC LIMIT 5");
$stmt->execute();
$recent_users = $stmt->get_result();

// Recent predictions
$stmt = $conn->prepare("
    SELECT p.*, u.name as doctor_name 
    FROM predictions p
    JOIN users u ON p.doctor_id = u.id
    ORDER BY p.created_at DESC LIMIT 5
");
$stmt->execute();
$recent_predictions = $stmt->get_result();

// Daily statistics for the past 30 days (for real-time chart)
$stmt = $conn->prepare("
    SELECT 
        DATE(created_at) as date,
        COUNT(*) as count
    FROM predictions 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY date
    ORDER BY date
");
$stmt->execute();
$daily_result = $stmt->get_result();

$daily_stats = [];

while ($row = $daily_result->fetch_assoc()) {
    $daily_stats[$row['date']] = $row['count'];
}

// Fill missing dates with zeros for the past 30 days
$start_date = new DateTime('-30 days');
$end_date = new DateTime();

while ($start_date <= $end_date) {
    $date_str = $start_date->format('Y-m-d');
    if (!isset($daily_stats[$date_str])) {
        $daily_stats[$date_str] = 0;
    }
    $start_date->add(new DateInterval('P1D'));
}

// Sort by date
ksort($daily_stats);

// Format dates for chart
$daily_labels = [];
$daily_values = [];

foreach ($daily_stats as $date => $count) {
    $date_obj = new DateTime($date);
    $daily_labels[] = $date_obj->format('M d');
    $daily_values[] = $count;
}

// API endpoint configuration
$api_url = "http://localhost:5000"; // Update with your actual API URL
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Real-Time Admin Dashboard - Cancer Prediction System</title>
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
            --info-color: #60a5fa;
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
            height: 100%;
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
            transition: color 0.3s ease;
        }
        
        .stat-card-value.updated {
            color: var(--success-color);
        }
        
        .stat-card-icon {
            font-size: 2.5rem;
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
            height: 100%;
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
        
        .table-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .table-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        
        .table-card-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark-color);
        }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        .table {
            width: 100%;
            margin-bottom: 0;
        }
        
        .table th {
            font-weight: 600;
            color: var(--secondary-color);
        }
        
        .table td {
            vertical-align: middle;
        }
        
        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: var(--primary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .user-name {
            font-weight: 500;
            margin-bottom: 0.25rem;
        }
        
        .user-email {
            font-size: 0.85rem;
            color: var(--secondary-color);
        }
        
        .badge-role {
            font-size: 0.75rem;
            font-weight: 500;
            padding: 0.35rem 0.65rem;
            border-radius: 50px;
        }
        
        .badge-role.admin {
            background: rgba(79, 140, 255, 0.1);
            color: var(--primary-color);
        }
        
        .badge-role.doctor {
            background: rgba(46, 196, 182, 0.1);
            color: var(--success-color);
        }
        
        .badge-result {
            font-size: 0.75rem;
            font-weight: 500;
            padding: 0.35rem 0.65rem;
            border-radius: 50px;
        }
        
        .badge-result.benign {
            background: rgba(46, 196, 182, 0.1);
            color: var(--success-color);
        }
        
        .badge-result.malignant {
            background: rgba(248, 113, 113, 0.1);
            color: var(--danger-color);
        }
        
        .badge-result.normal {
            background: rgba(79, 140, 255, 0.1);
            color: var(--primary-color);
        }
        
        /* Real-time status indicator */
        .real-time-indicator {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1050;
            background: white;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            padding: 0.75rem 1rem;
            display: none;
        }
        
        .real-time-indicator.active {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .pulse-dot {
            width: 8px;
            height: 8px;
            background: #2ec4b6;
            border-radius: 50%;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(46, 196, 182, 0.7); }
            70% { transform: scale(1); box-shadow: 0 0 0 10px rgba(46, 196, 182, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(46, 196, 182, 0); }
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
        
        .btn-outline-success {
            color: var(--success-color);
            border-color: var(--success-color);
        }
        
        .btn-outline-success:hover, .btn-outline-success:focus {
            background-color: var(--success-color);
            border-color: var(--success-color);
            color: white;
        }
        
        .btn-outline-warning {
            color: var(--warning-color);
            border-color: var(--warning-color);
        }
        
        .btn-outline-warning:hover, .btn-outline-warning:focus {
            background-color: var(--warning-color);
            border-color: var(--warning-color);
            color: white;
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
            
            .real-time-indicator {
                top: 10px;
                right: 10px;
                padding: 0.5rem 0.75rem;
            }
        }
    </style>
</head>
<body>
    <!-- Real-time status indicator -->
    <div class="real-time-indicator" id="realTimeIndicator">
        <div class="pulse-dot"></div>
        <span class="small">Live Updates Active</span>
        <button class="btn btn-sm btn-outline-danger ms-2" id="stopRealTime">
            <i class="fas fa-stop"></i>
        </button>
    </div>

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
                <a href="#" class="sidebar-link" data-page="users">
                    <i class="fas fa-users"></i>
                    <span>User Management</span>
                </a>
                <a href="#" class="sidebar-link" data-page="predictions">
                    <i class="fas fa-chart-line"></i>
                    <span>Predictions</span>
                </a>
            </div>
            
            <div class="sidebar-menu">
                <div class="sidebar-menu-title">System</div>
                <a href="#" class="sidebar-link" data-page="api-status">
                    <i class="fas fa-server"></i>
                    <span>API Status</span>
                </a>
                <a href="#" class="sidebar-link" data-page="model-management">
                    <i class="fas fa-brain"></i>
                    <span>Model Management</span>
                </a>
                <a href="#" class="sidebar-link" data-page="logs">
                    <i class="fas fa-clipboard-list"></i>
                    <span>System Logs</span>
                </a>
            </div>
            
            <div class="sidebar-menu">
                <div class="sidebar-menu-title">Settings</div>
                <a href="#" class="sidebar-link" data-page="profile">
                    <i class="fas fa-user"></i>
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
                        <?php echo substr($admin_name, 0, 1); ?>
                    </div>
                    <div class="sidebar-user-info">
                        <div class="sidebar-user-name"><?php echo htmlspecialchars($admin_name); ?></div>
                        <div class="sidebar-user-role">Administrator</div>
                    </div>
                </div>
            </div>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content" id="mainContent">
            <!-- Dashboard Content -->
            <div class="page-header">
                <h1 class="page-title">Real-Time Admin Dashboard</h1>
                <div class="page-actions">
                    <button class="btn btn-outline-success me-2" id="toggleRealTime">
                        <i class="fas fa-play me-2"></i> Start Live Updates
                    </button>
                    <button class="btn btn-primary" id="refreshStatsBtn">
                        <i class="fas fa-sync-alt me-2"></i> Refresh Stats
                    </button>
                </div>
            </div>
            
            <!-- Stats Row -->
            <div class="row mb-4">
                <div class="col-md-3 mb-4">
                    <div class="stat-card position-relative">
                        <div class="stat-card-title">Total Users</div>
                        <div class="stat-card-value" id="totalUsers"><?php echo $total_users; ?></div>
                        <i class="fas fa-users stat-card-icon text-primary"></i>
                    </div>
                </div>
                <div class="col-md-3 mb-4">
                    <div class="stat-card position-relative">
                        <div class="stat-card-title">Total Doctors</div>
                        <div class="stat-card-value" id="totalDoctors"><?php echo $total_doctors; ?></div>
                        <i class="fas fa-user-md stat-card-icon text-success"></i>
                    </div>
                </div>
                <div class="col-md-3 mb-4">
                    <div class="stat-card position-relative">
                        <div class="stat-card-title">Total Predictions</div>
                        <div class="stat-card-value" id="totalPredictions"><?php echo $total_predictions; ?></div>
                        <i class="fas fa-chart-bar stat-card-icon text-info"></i>
                    </div>
                </div>
                <div class="col-md-3 mb-4">
                    <div class="stat-card position-relative">
                        <div class="stat-card-title">Malignant Cases</div>
                        <div class="stat-card-value" id="malignantCases"><?php echo ($stats['lung']['malignant'] + $stats['breast']['malignant']); ?></div>
                        <i class="fas fa-exclamation-triangle stat-card-icon text-danger"></i>
                    </div>
                </div>
            </div>
            
            <!-- Charts Row -->
            <div class="row mb-4">
                <div class="col-md-8 mb-4">
                    <div class="chart-card">
                        <div class="chart-card-header">
                            <div class="chart-card-title">Daily Prediction Trends (Real-Time - Last 30 Days)</div>
                            <div class="chart-card-actions">
                                <button class="btn btn-sm btn-outline-primary" id="exportTrendChart">
                                    <i class="fas fa-download me-1"></i> Export
                                </button>
                            </div>
                        </div>
                        <canvas id="dailyTrendChart" height="250"></canvas>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="chart-card">
                        <div class="chart-card-header">
                            <div class="chart-card-title">Prediction Distribution (Real-Time)</div>
                            <div class="chart-card-actions">
                                <button class="btn btn-sm btn-outline-primary" id="exportDistributionChart">
                                    <i class="fas fa-download me-1"></i> Export
                                </button>
                            </div>
                        </div>
                        <canvas id="predictionDistributionChart" height="250"></canvas>
                    </div>
                </div>
            </div>
            
            <!-- Tables Row -->
            <div class="row">
                <div class="col-md-6 mb-4">
                    <div class="table-card">
                        <div class="table-card-header">
                            <div class="table-card-title">Recent Users</div>
                            <a href="#" class="btn btn-sm btn-outline-primary" data-page="users">
                                View All
                            </a>
                        </div>
                        
                        <div class="table-responsive" id="recentUsersTable">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>User</th>
                                        <th>Role</th>
                                        <th>Joined</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($recent_users->num_rows > 0): ?>
                                        <?php while ($user = $recent_users->fetch_assoc()): ?>
                                            <tr>
                                                <td>
                                                    <div class="user-info">
                                                        <div class="user-avatar">
                                                            <?php echo substr($user['name'], 0, 1); ?>
                                                        </div>
                                                        <div>
                                                            <div class="user-name"><?php echo htmlspecialchars($user['name']); ?></div>
                                                            <div class="user-email"><?php echo htmlspecialchars($user['email']); ?></div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge-role <?php echo $user['role']; ?>">
                                                        <?php echo ucfirst($user['role']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                                <td>
                                                    <div class="btn-group">
                                                        <button type="button" class="btn btn-sm btn-outline-primary view-user" data-id="<?php echo $user['id']; ?>">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-outline-danger delete-user" data-id="<?php echo $user['id']; ?>">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" class="text-center">No users found</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6 mb-4">
                    <div class="table-card">
                        <div class="table-card-header">
                            <div class="table-card-title">Recent Predictions</div>
                            <a href="#" class="btn btn-sm btn-outline-primary" data-page="predictions">
                                View All
                            </a>
                        </div>
                        
                        <div class="table-responsive" id="recentPredictionsTable">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Patient</th>
                                        <th>Doctor</th>
                                        <th>Result</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($recent_predictions->num_rows > 0): ?>
                                        <?php while ($prediction = $recent_predictions->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($prediction['patient_name']); ?></td>
                                                <td><?php echo htmlspecialchars($prediction['doctor_name']); ?></td>
                                                <td>
                                                    <span class="badge-result <?php echo $prediction['prediction_result']; ?>">
                                                        <?php echo ucfirst($prediction['prediction_result']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('M d, Y', strtotime($prediction['created_at'])); ?></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" class="text-center">No predictions found</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- System Status -->
            <div class="row">
                <div class="col-md-12 mb-4">
                    <div class="chart-card">
                        <div class="chart-card-header">
                            <div class="chart-card-title">System Status</div>
                            <button class="btn btn-sm btn-outline-primary" id="checkApiStatusBtn">
                                <i class="fas fa-sync-alt me-1"></i> Check API Status
                            </button>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <div class="p-3 bg-light rounded">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h6 class="mb-0">API Status</h6>
                                        <span class="badge bg-success" id="apiStatusBadge">Online</span>
                                    </div>
                                    <div class="small text-muted" id="apiStatusDetails">Last checked: <?php echo date('M d, Y H:i:s'); ?></div>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="p-3 bg-light rounded">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h6 class="mb-0">Lung Model</h6>
                                        <span class="badge bg-success" id="lungModelBadge">Loaded</span>
                                    </div>
                                    <div class="small text-muted">Version: 1.0 | Accuracy: 92%</div>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="p-3 bg-light rounded">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h6 class="mb-0">Breast Model</h6>
                                        <span class="badge bg-success" id="breastModelBadge">Loaded</span>
                                    </div>
                                    <div class="small text-muted">Version: 1.0 | Accuracy: 91%</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- View User Modal -->
    <div class="modal fade" id="viewUserModal" tabindex="-1" aria-labelledby="viewUserModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewUserModalLabel">User Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center mb-4">
                        <div class="user-avatar mx-auto" style="width: 80px; height: 80px; font-size: 2rem;" id="modalUserAvatar"></div>
                        <h5 class="mt-3 mb-1" id="modalUserName"></h5>
                        <span class="badge-role" id="modalUserRole"></span>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="text" class="form-control" id="modalUserEmail" readonly>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Joined</label>
                        <input type="text" class="form-control" id="modalUserJoined" readonly>
                    </div>
                    
                    <div id="doctorStatsSection" style="display: none;">
                        <h6 class="mt-4">Doctor Statistics</h6>
                        <div class="row">
                            <div class="col-6 mb-3">
                                <div class="p-3 bg-light rounded text-center">
                                    <div class="small text-muted">Total Predictions</div>
                                    <div class="fs-5 fw-bold" id="modalDoctorPredictions">0</div>
                                </div>
                            </div>
                            <div class="col-6 mb-3">
                                <div class="p-3 bg-light rounded text-center">
                                    <div class="small text-muted">Malignant Cases</div>
                                    <div class="fs-5 fw-bold" id="modalDoctorMalignant">0</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" id="editUserBtn">
                        <i class="fas fa-edit me-2"></i> Edit User
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete User Modal -->
    <div class="modal fade" id="deleteUserModal" tabindex="-1" aria-labelledby="deleteUserModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteUserModalLabel">Confirm Deletion</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete this user? This action cannot be undone.</p>
                    <p class="text-danger"><strong>Warning:</strong> Deleting a doctor will also delete all their predictions.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" id="confirmDeleteUserBtn">
                        <i class="fas fa-trash me-2"></i> Delete User
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- jQuery and Bootstrap JS -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            let realTimeInterval = null;
            let isRealTimeActive = false;
            let dailyTrendChart, predictionDistributionChart;
            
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
                $('#toggleRealTime').html('<i class="fas fa-pause me-2"></i> Pause Live Updates').removeClass('btn-outline-success').addClass('btn-outline-warning');
                $('#realTimeIndicator').addClass('active');
                
                // Update immediately
                updateDashboardData();
                
                // Set interval for updates every 30 seconds
                realTimeInterval = setInterval(updateDashboardData, 30000);
            }
            
            function stopRealTimeUpdates() {
                isRealTimeActive = false;
                $('#toggleRealTime').html('<i class="fas fa-play me-2"></i> Start Live Updates').removeClass('btn-outline-warning').addClass('btn-outline-success');
                $('#realTimeIndicator').removeClass('active');
                
                if (realTimeInterval) {
                    clearInterval(realTimeInterval);
                    realTimeInterval = null;
                }
            }
            
            function updateDashboardData() {
                $.ajax({
                    url: 'get_admin_realtime_data.php',
                    type: 'GET',
                    dataType: 'json',
                    success: function(data) {
                        // Update statistics cards with animation
                        updateStatCard('#totalUsers', data.total_users);
                        updateStatCard('#totalDoctors', data.total_doctors);
                        updateStatCard('#totalPredictions', data.total_predictions);
                        updateStatCard('#malignantCases', data.malignant_cases);
                        
                        // Update charts
                        updateDailyTrendChart(data.daily_stats);
                        updateDistributionChart(data.prediction_stats);
                        
                        // Update tables
                        updateRecentUsersTable(data.recent_users);
                        updateRecentPredictionsTable(data.recent_predictions);
                    },
                    error: function() {
                        console.error('Failed to fetch real-time data');
                    }
                });
            }
            
            function updateStatCard(selector, newValue) {
                const $element = $(selector);
                const currentValue = parseInt($element.text());
                
                if (currentValue !== newValue) {
                    $element.addClass('updated');
                    $element.text(newValue);
                    
                    setTimeout(() => {
                        $element.removeClass('updated');
                    }, 2000);
                }
            }
            
            function initializeCharts() {
                // Daily Trend Chart (Real-time)
                const dailyCtx = document.getElementById('dailyTrendChart').getContext('2d');
                dailyTrendChart = new Chart(dailyCtx, {
                    type: 'line',
                    data: {
                        labels: <?php echo json_encode($daily_labels); ?>,
                        datasets: [{
                            label: 'Daily Predictions',
                            data: <?php echo json_encode($daily_values); ?>,
                            borderColor: '#4f8cff',
                            backgroundColor: 'rgba(79, 140, 255, 0.1)',
                            tension: 0.3,
                            fill: true,
                            pointBackgroundColor: '#4f8cff',
                            pointBorderColor: '#ffffff',
                            pointBorderWidth: 2,
                            pointRadius: 4,
                            pointHoverRadius: 6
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
                                position: 'top'
                            },
                            title: {
                                display: true,
                                text: 'Daily Prediction Trends (Real-Time - Last 30 Days)'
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
                
                // Prediction Distribution Chart
                const distributionCtx = document.getElementById('predictionDistributionChart').getContext('2d');
                predictionDistributionChart = new Chart(distributionCtx, {
                    type: 'doughnut',
                    data: {
                        labels: ['Lung - Benign', 'Lung - Malignant', 'Lung - Normal', 'Breast - Benign', 'Breast - Malignant', 'Breast - Normal'],
                        datasets: [{
                            data: [
                                <?php echo $stats['lung']['benign']; ?>,
                                <?php echo $stats['lung']['malignant']; ?>,
                                <?php echo $stats['lung']['normal']; ?>,
                                <?php echo $stats['breast']['benign']; ?>,
                                <?php echo $stats['breast']['malignant']; ?>,
                                <?php echo $stats['breast']['normal']; ?>
                            ],
                            backgroundColor: [
                                '#36a2eb',
                                '#ff6384',
                                '#4bc0c0',
                                '#ffcd56',
                                '#ff9f40',
                                '#9966ff'
                            ],
                            borderWidth: 0,
                            hoverOffset: 10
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
                                position: 'right'
                            }
                        }
                    }
                });
            }
            
            function updateDailyTrendChart(dailyStats) {
                const labels = Object.keys(dailyStats).map(date => {
                    const dateObj = new Date(date);
                    return dateObj.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
                });
                
                const values = Object.values(dailyStats);
                
                // Add new data point and remove old one if we have more than 30 days
                if (labels.length > 30) {
                    labels.shift();
                    values.shift();
                }
                
                dailyTrendChart.data.labels = labels;
                dailyTrendChart.data.datasets[0].data = values;
                dailyTrendChart.update('none');
            }
            
            function updateDistributionChart(stats) {
                const newData = [
                    stats.lung.benign,
                    stats.lung.malignant,
                    stats.lung.normal,
                    stats.breast.benign,
                    stats.breast.malignant,
                    stats.breast.normal
                ];
                
                predictionDistributionChart.data.datasets[0].data = newData;
                predictionDistributionChart.update('none');
            }
            
            function updateRecentUsersTable(users) {
                let tableHTML = `
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Role</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                `;
                
                if (users.length > 0) {
                    users.forEach(user => {
                        tableHTML += `
                            <tr>
                                <td>
                                    <div class="user-info">
                                        <div class="user-avatar">${user.name.charAt(0)}</div>
                                        <div>
                                            <div class="user-name">${user.name}</div>
                                            <div class="user-email">${user.email}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge-role ${user.role}">${user.role.charAt(0).toUpperCase() + user.role.slice(1)}</span>
                                </td>
                                <td>${new Date(user.created_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })}</td>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-sm btn-outline-primary view-user" data-id="${user.id}">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger delete-user" data-id="${user.id}">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        `;
                    });
                } else {
                    tableHTML += '<tr><td colspan="4" class="text-center">No users found</td></tr>';
                }
                
                tableHTML += '</tbody></table>';
                $('#recentUsersTable').html(tableHTML);
            }
            
            function updateRecentPredictionsTable(predictions) {
                let tableHTML = `
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Patient</th>
                                <th>Doctor</th>
                                <th>Result</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                `;
                
                if (predictions.length > 0) {
                    predictions.forEach(prediction => {
                        tableHTML += `
                            <tr>
                                <td>${prediction.patient_name}</td>
                                <td>${prediction.doctor_name}</td>
                                <td>
                                    <span class="badge-result ${prediction.prediction_result}">
                                        ${prediction.prediction_result.charAt(0).toUpperCase() + prediction.prediction_result.slice(1)}
                                    </span>
                                </td>
                                <td>${new Date(prediction.created_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })}</td>
                            </tr>
                        `;
                    });
                } else {
                    tableHTML += '<tr><td colspan="4" class="text-center">No predictions found</td></tr>';
                }
                
                tableHTML += '</tbody></table>';
                $('#recentPredictionsTable').html(tableHTML);
            }
            
            // Export functionality
            $('#exportTrendChart').on('click', function() {
                const url = dailyTrendChart.toBase64Image();
                const link = document.createElement('a');
                link.download = 'daily-trend-chart.png';
                link.href = url;
                link.click();
            });
            
            $('#exportDistributionChart').on('click', function() {
                const url = predictionDistributionChart.toBase64Image();
                const link = document.createElement('a');
                link.download = 'prediction-distribution-chart.png';
                link.href = url;
                link.click();
            });
            
            // Refresh stats button
            $('#refreshStatsBtn').on('click', function() {
                updateDashboardData();
            });
            
            // Sidebar navigation
            $('.sidebar-link').on('click', function(e) {
                if ($(this).attr('href') !== 'logout.php') {
                    e.preventDefault();
                    
                    // Stop real-time updates when navigating away
                    if (isRealTimeActive) {
                        stopRealTimeUpdates();
                    }
                    
                    // Update active state
                    $('.sidebar-link').removeClass('active');
                    $(this).addClass('active');
                    
                    // Get the page to load
                    const page = $(this).data('page');
                    
                    // Load the page content
                    if (page === 'dashboard') {
                        location.reload();
                    } else {
                        loadPage(page);
                    }
                }
            });
            
            // Function to load page content
            function loadPage(page) {
                $('#mainContent').fadeOut(200, function() {
                    $.ajax({
                        url: 'admin_' + page + '.php',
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
            
            // View user
            $(document).on('click', '.view-user', function() {
                const userId = $(this).data('id');
                
                // Fetch user details
                $.ajax({
                    url: 'get_user.php',
                    type: 'GET',
                    data: { id: userId },
                    dataType: 'json',
                    success: function(user) {
                        // Populate modal
                        $('#modalUserAvatar').text(user.name.charAt(0));
                        $('#modalUserName').text(user.name);
                        $('#modalUserRole').text(user.role.charAt(0).toUpperCase() + user.role.slice(1));
                        $('#modalUserRole').removeClass().addClass('badge-role ' + user.role);
                        $('#modalUserEmail').val(user.email);
                        $('#modalUserJoined').val(new Date(user.created_at).toLocaleString());
                        
                        // Show doctor stats if applicable
                        if (user.role === 'doctor') {
                            $('#modalDoctorPredictions').text(user.stats.total_predictions || 0);
                            $('#modalDoctorMalignant').text(user.stats.malignant_cases || 0);
                            $('#doctorStatsSection').show();
                        } else {
                            $('#doctorStatsSection').hide();
                        }
                        
                        // Set edit button data
                        $('#editUserBtn').data('id', userId);
                        
                        // Show modal
                        $('#viewUserModal').modal('show');
                    },
                    error: function() {
                        alert('Error fetching user details.');
                    }
                });
            });
            
            // Edit user button
            $('#editUserBtn').on('click', function() {
                const userId = $(this).data('id');
                loadPage('users-edit?id=' + userId);
                $('#viewUserModal').modal('hide');
            });
            
            // Delete user
            $(document).on('click', '.delete-user', function() {
                const userId = $(this).data('id');
                
                // Set delete button data
                $('#confirmDeleteUserBtn').data('id', userId);
                
                // Show confirmation modal
                $('#deleteUserModal').modal('show');
            });
            
            // Confirm delete user
            $('#confirmDeleteUserBtn').on('click', function() {
                const userId = $(this).data('id');
                
                // Delete user
                $.ajax({
                    url: 'delete_user.php',
                    type: 'POST',
                    data: { id: userId },
                    dataType: 'json',
                    success: function(response) {
                        if (response.status === 'success') {
                            // Close modal
                            $('#deleteUserModal').modal('hide');
                            
                            // Update dashboard data
                            updateDashboardData();
                        } else {
                            alert('Error: ' + response.message);
                        }
                    },
                    error: function() {
                        alert('Error deleting user.');
                    }
                });
            });
            
            // Check API status
            $('#checkApiStatusBtn').on('click', function() {
                $(this).prop('disabled', true);
                $(this).html('<i class="fas fa-spinner fa-spin me-1"></i> Checking...');
                
                $.ajax({
                    url: '<?php echo $api_url; ?>/health',
                    type: 'GET',
                    dataType: 'json',
                    success: function(response) {
                        // Update API status
                        $('#apiStatusBadge').removeClass('bg-danger bg-warning').addClass('bg-success').text('Online');
                        $('#apiStatusDetails').text('Last checked: ' + new Date().toLocaleString());
                        
                        // Update model status
                        if (response.models && response.models.lung === 'Loaded') {
                            $('#lungModelBadge').removeClass('bg-danger bg-warning').addClass('bg-success').text('Loaded');
                        } else {
                            $('#lungModelBadge').removeClass('bg-success bg-warning').addClass('bg-danger').text('Not Loaded');
                        }
                        
                        if (response.models && response.models.breast === 'Loaded') {
                            $('#breastModelBadge').removeClass('bg-danger bg-warning').addClass('bg-success').text('Loaded');
                        } else {
                            $('#breastModelBadge').removeClass('bg-success bg-warning').addClass('bg-danger').text('Not Loaded');
                        }
                        
                        // Reset button
                        $('#checkApiStatusBtn').prop('disabled', false);
                        $('#checkApiStatusBtn').html('<i class="fas fa-sync-alt me-1"></i> Check API Status');
                    },
                    error: function() {
                        // Update API status
                        $('#apiStatusBadge').removeClass('bg-success bg-warning').addClass('bg-danger').text('Offline');
                        $('#apiStatusDetails').text('Last checked: ' + new Date().toLocaleString());
                        
                        // Update model status
                        $('#lungModelBadge').removeClass('bg-success bg-warning').addClass('bg-danger').text('Not Available');
                        $('#breastModelBadge').removeClass('bg-success bg-warning').addClass('bg-danger').text('Not Available');
                        
                        // Reset button
                        $('#checkApiStatusBtn').prop('disabled', false);
                        $('#checkApiStatusBtn').html('<i class="fas fa-sync-alt me-1"></i> Check API Status');
                    }
                });
            });
        });
    </script>
</body>
</html>
