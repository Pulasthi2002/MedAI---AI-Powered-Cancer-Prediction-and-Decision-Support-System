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

if (isset($_GET['id'])) {
    $scan_id = filter_var($_GET['id'], FILTER_SANITIZE_NUMBER_INT);
    $user_id = $_SESSION['user_id'];
    
    // Get scan details
    $sql = "SELECT * FROM scan_history WHERE id = ? AND user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $scan_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $scan = $result->fetch_assoc();
        echo json_encode($scan);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Scan not found']);
    }
    
    $stmt->close();
} else {
    echo json_encode(['status' => 'error', 'message' => 'No scan ID provided']);
}

$conn->close();
?>
