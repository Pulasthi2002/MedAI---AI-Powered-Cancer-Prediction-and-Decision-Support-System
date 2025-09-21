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

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    $prediction_id = (int)$_GET['id'];
    $user_id = $_SESSION['user_id'];
    $is_admin = ($_SESSION['role'] === 'admin');
    $is_admin_request = isset($_GET['admin']) && $_GET['admin'] === 'true';
    
    // Prepare SQL based on user role
    if ($is_admin) {
        $sql = "
            SELECT p.*, u.name as doctor_name
            FROM predictions p
            JOIN users u ON p.doctor_id = u.id
            WHERE p.id = ?
        ";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $prediction_id);
    } else {
        // Regular doctors can only view their own predictions
        $sql = "
            SELECT p.*, u.name as doctor_name
            FROM predictions p
            JOIN users u ON p.doctor_id = u.id
            WHERE p.id = ? AND p.doctor_id = ?
        ";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $prediction_id, $user_id);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $prediction = $result->fetch_assoc();
        
        // Add image path if exists
        if (!empty($prediction['image_path'])) {
            $prediction['image_path'] = $prediction['image_path'];
        }
        
        header('Content-Type: application/json');
        echo json_encode($prediction);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Prediction not found or you do not have permission to view it']);
    }
    
    $stmt->close();
} else {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
}

$conn->close();
