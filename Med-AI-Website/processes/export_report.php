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

// Get predictions
$stmt = $conn->prepare("
    SELECT 
        p.id,
        p.patient_id,
        p.patient_name,
        p.patient_age,
        p.patient_gender,
        p.scan_type,
        p.prediction_result,
        p.confidence_score,
        p.clinical_notes,
        p.created_at
    FROM predictions p
    WHERE $where_clause
    ORDER BY p.created_at DESC
");
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

// Set headers for CSV download
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="cancer_predictions_report_' . date('Y-m-d') . '.csv"');

// Open output stream
$output = fopen('php://output', 'w');

// Add CSV header
fputcsv($output, [
    'ID',
    'Patient ID',
    'Patient Name',
    'Patient Age',
    'Patient Gender',
    'Scan Type',
    'Result',
    'Confidence',
    'Clinical Notes',
    'Date'
]);

// Add data rows
while ($row = $result->fetch_assoc()) {
    fputcsv($output, [
        $row['id'],
        $row['patient_id'],
        $row['patient_name'],
        $row['patient_age'] ?? 'N/A',
        $row['patient_gender'] ?? 'N/A',
        ucfirst($row['scan_type']),
        ucfirst($row['prediction_result']),
        number_format($row['confidence_score'] * 100, 2) . '%',
        $row['clinical_notes'] ?? '',
        date('Y-m-d H:i:s', strtotime($row['created_at']))
    ]);
}

fclose($output);
exit;
