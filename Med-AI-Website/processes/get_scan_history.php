<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and has staff role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access']);
    exit;
}

include '../config.php';

$user_id = $_SESSION['user_id'];

// Get filter parameters
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$date_filter = isset($_GET['date']) ? $_GET['date'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build query based on filters
$sql = "SELECT * FROM scan_history WHERE user_id = ?";
$params = [$user_id];
$types = "i";

// Apply prediction filter
if ($filter !== 'all') {
    $sql .= " AND prediction = ?";
    $params[] = $filter;
    $types .= "s";
}

// Apply date filter
if ($date_filter !== 'all') {
    switch ($date_filter) {
        case 'week':
            $sql .= " AND scan_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
            break;
        case 'month':
            $sql .= " AND scan_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
            break;
        case 'year':
            $sql .= " AND scan_date >= DATE_SUB(NOW(), INTERVAL 1 YEAR)";
            break;
    }
}

// Apply search filter
if (!empty($search)) {
    $sql .= " AND (prediction LIKE ? OR notes LIKE ?)";
    $search_param = "%" . $search . "%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

// Order by date
$sql .= " ORDER BY scan_date DESC";

// Prepare and execute query
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$history = [];
while ($row = $result->fetch_assoc()) {
    $history[] = [
        'id' => $row['id'],
        'prediction' => $row['prediction'],
        'confidence' => $row['confidence'],
        'normal_prob' => $row['normal_prob'],
        'benign_prob' => $row['benign_prob'],
        'malignant_prob' => $row['malignant_prob'],
        'notes' => $row['notes'],
        'scan_date' => date('M d, Y - h:i A', strtotime($row['scan_date'])),
        'image_path' => $row['image_path']
    ];
}

echo json_encode($history);

$stmt->close();
$conn->close();
?>
