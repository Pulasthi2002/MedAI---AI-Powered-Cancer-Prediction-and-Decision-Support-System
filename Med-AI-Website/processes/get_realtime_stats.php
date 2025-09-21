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

// Daily statistics for the past 30 days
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

// Fill missing dates with zeros
$start_date = new DateTime('-30 days');
$end_date = new DateTime();

while ($start_date <= $end_date) {
    $date_str = $start_date->format('Y-m-d');
    if (!isset($daily_stats[$date_str])) {
        $daily_stats[$date_str] = 0;
    }
    $start_date->add(new DateInterval('P1D'));
}

ksort($daily_stats);

// Recent users
$stmt = $conn->prepare("SELECT * FROM users ORDER BY created_at DESC LIMIT 5");
$stmt->execute();
$recent_users_result = $stmt->get_result();

$recent_users = [];
while ($user = $recent_users_result->fetch_assoc()) {
    $recent_users[] = $user;
}

// Recent predictions
$stmt = $conn->prepare("
    SELECT p.*, u.name as doctor_name 
    FROM predictions p
    JOIN users u ON p.doctor_id = u.id
    ORDER BY p.created_at DESC LIMIT 5
");
$stmt->execute();
$recent_predictions_result = $stmt->get_result();
