<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access']);
    exit;
}

include 'config.php';

// Get system statistics
$stmt = $conn->prepare("SELECT COUNT(*) as total_users FROM users");
$stmt->execute();
$result = $stmt->get_result();
$total_users = $result->fetch_assoc()['total_users'];

$stmt = $conn->prepare("SELECT COUNT(*) as total_doctors FROM users WHERE role = 'doctor'");
$stmt->execute();
$result = $stmt->get_result();
$total_doctors = $result->fetch_assoc()['total_doctors'];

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

$prediction_stats = [
    'lung' => ['benign' => 0, 'malignant' => 0, 'normal' => 0],
    'breast' => ['benign' => 0, 'malignant' => 0, 'normal' => 0]
];

$malignant_cases = 0;

while ($row = $stats_result->fetch_assoc()) {
    $prediction_stats[$row['scan_type']][$row['prediction_result']] = $row['count'];
    if ($row['prediction_result'] === 'malignant') {
        $malignant_cases += $row['count'];
    }
}

// Monthly statistics for the past 6 months
$stmt = $conn->prepare("
    SELECT 
        DATE_FORMAT(created_at, '%Y-%m') as month,
        COUNT(*) as count
    FROM predictions 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY month
    ORDER BY month
");
$stmt->execute();
$monthly_result = $stmt->get_result();

$monthly_stats = [];

while ($row = $monthly_result->fetch_assoc()) {
    $monthly_stats[$row['month']] = $row['count'];
}

// Return JSON response
header('Content-Type: application/json');
echo json_encode([
    'status' => 'success',
    'total_users' => $total_users,
    'total_doctors' => $total_doctors,
    'total_predictions' => $total_predictions,
    'malignant_cases' => $malignant_cases,
    'prediction_stats' => $prediction_stats,
    'monthly_stats' => $monthly_stats,
    'timestamp' => time()
]);

$conn->close();