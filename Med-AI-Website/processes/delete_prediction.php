<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is a doctor
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access']);
    exit;
}

include '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $prediction_id = (int)$_POST['id'];
    $doctor_id = $_SESSION['user_id'];
    
    // Delete prediction
    $stmt = $conn->prepare("
        DELETE FROM predictions 
        WHERE id = ? AND doctor_id = ?
    ");
    
    $stmt->bind_param("ii", $prediction_id, $doctor_id);
    
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'success', 'message' => 'Prediction deleted successfully']);
        } else {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Prediction not found or you do not have permission to delete it']);
        }
    } else {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Error deleting prediction: ' . $stmt->error]);
    }
    
    $stmt->close();
} else {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
}

$conn->close();
