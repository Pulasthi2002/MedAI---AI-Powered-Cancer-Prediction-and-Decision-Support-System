<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

include '../config.php';

// Search
$search = isset($_GET['search']) ? $_GET['search'] : '';
$searchCondition = '';
$searchParams = [];

if (!empty($search)) {
    $searchCondition = "WHERE (p.patient_name LIKE ? OR p.patient_id LIKE ? OR u.name LIKE ?)";
    $searchParams = ["%$search%", "%$search%", "%$search%"];
}

// Filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : '';
if (!empty($filter)) {
    if (empty($searchCondition)) {
        $searchCondition = "WHERE ";
    } else {
        $searchCondition .= " AND ";
    }
    
    if ($filter === 'lung' || $filter === 'breast') {
        $searchCondition .= "p.scan_type = ?";
        $searchParams[] = $filter;
    } else if ($filter === 'benign' || $filter === 'malignant' || $filter === 'normal') {
        $searchCondition .= "p.prediction_result = ?";
        $searchParams[] = $filter;
    }
}

// Get predictions
$sql = "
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
        p.created_at,
        u.name as doctor_name
    FROM predictions p
    JOIN users u ON p.doctor_id = u.id
    $searchCondition
    ORDER BY p.created_at DESC
";

$stmt = $conn->prepare($sql);

if (!empty($searchParams)) {
    $stmt->bind_param(str_repeat('s', count($searchParams)), ...$searchParams);
}

$stmt->execute();
$result = $stmt->get_result();

// Set headers for CSV download
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="predictions_export_' . date('Y-m-d') . '.csv"');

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
    'Doctor',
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
        $row['doctor_name'],
        $row['clinical_notes'] ?? '',
        date('Y-m-d H:i:s', strtotime($row['created_at']))
    ]);
}

fclose($output);
exit;
