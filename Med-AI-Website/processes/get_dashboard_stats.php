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

// Get total counts
$stats = [
    'total' => 0,
    'normal' => 0,
    'benign' => 0,
    'malignant' => 0,
    'recent_activity' => []
];

// Get total scans
$sql = "SELECT COUNT(*) as total FROM scan_history WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stats['total'] = $row['total'];
$stmt->close();

// Get counts by prediction
$sql = "SELECT prediction, COUNT(*) as count FROM scan_history WHERE user_id = ? GROUP BY prediction";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $prediction = strtolower($row['prediction']);
    $stats[$prediction] = $row['count'];
}
$stmt->close();

// Get recent activity
$sql = "SELECT id, prediction, scan_date FROM scan_history WHERE user_id = ? ORDER BY scan_date DESC LIMIT 5";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $time_ago = time_elapsed_string($row['scan_date']);
    $stats['recent_activity'][] = [
        'id' => $row['id'],
        'prediction' => $row['prediction'],
        'time_ago' => $time_ago
    ];
}
$stmt->close();

echo json_encode($stats);

// Helper function to format time elapsed
function time_elapsed_string($datetime) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    if ($diff->y > 0) {
        return $diff->y . ' year' . ($diff->y > 1 ? 's' : '') . ' ago';
    }
    if ($diff->m > 0) {
        return $diff->m . ' month' . ($diff->m > 1 ? 's' : '') . ' ago';
    }
    if ($diff->d > 0) {
        return $diff->d . ' day' . ($diff->d > 1 ? 's' : '') . ' ago';
    }
    if ($diff->h > 0) {
        return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
    }
    if ($diff->i > 0) {
        return $diff->i . ' minute' . ($diff->i > 1 ? 's' : '') . ' ago';
    }
    return 'just now';
}

$conn->close();
?>
