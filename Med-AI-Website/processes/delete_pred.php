<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access']);
    exit;
}

include '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $prediction_id = (int)$_POST['id'];
    $user_id = $_SESSION['user_id'];
    $is_admin = ($_SESSION['role'] === 'admin');
    $is_admin_request = isset($_POST['admin']) && $_POST['admin'] === 'true';
    
    // First, get the prediction to check permissions and get image path if exists
    if ($is_admin) {
        $checkSql = "SELECT * FROM predictions WHERE id = ?";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bind_param("i", $prediction_id);
    } else {
        // Regular doctors can only delete their own predictions
        $checkSql = "SELECT * FROM predictions WHERE id = ? AND doctor_id = ?";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bind_param("ii", $prediction_id, $user_id);
    }
    
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    
    if ($result->num_rows === 1) {
        $prediction = $result->fetch_assoc();
        $image_path = $prediction['image_path'];
        
        // Delete prediction from database
        $deleteStmt = $conn->prepare("DELETE FROM predictions WHERE id = ?");
        $deleteStmt->bind_param("i", $prediction_id);
        
        if ($deleteStmt->execute()) {
            // Delete image file if exists
            if (!empty($image_path) && file_exists($image_path)) {
                unlink($image_path);
            }
            
            header('Content-Type: application/json');
            echo json_encode(['status' => 'success', 'message' => 'Prediction deleted successfully']);
        } else {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Error deleting prediction: ' . $deleteStmt->error]);
        }
        
        $deleteStmt->close();
    } else {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Prediction not found or you do not have permission to delete it']);
    }
    
    $checkStmt->close();
} else {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
}

$conn->close();
