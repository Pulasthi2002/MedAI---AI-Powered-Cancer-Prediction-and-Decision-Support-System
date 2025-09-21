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

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id'])) {
    $scan_id = filter_var($_POST['id'], FILTER_SANITIZE_NUMBER_INT);
    $user_id = $_SESSION['user_id'];
    
    // Get scan image path before deleting
    $sql = "SELECT image_path FROM scan_history WHERE id = ? AND user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $scan_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $scan = $result->fetch_assoc();
        $image_path = '../uploads/' . $scan['image_path'];
        
        // Delete scan record from database
        $sql = "DELETE FROM scan_history WHERE id = ? AND user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $scan_id, $user_id);
        
        if ($stmt->execute()) {
            // Delete image file if it exists
            if (file_exists($image_path)) {
                unlink($image_path);
            }
            
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to delete scan record']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Scan not found or unauthorized access']);
    }
    
    $stmt->close();
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
}

$conn->close();
?>
