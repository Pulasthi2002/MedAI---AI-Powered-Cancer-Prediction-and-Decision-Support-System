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

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    $prediction_id = (int)$_GET['id'];
    $doctor_id = $_SESSION['user_id'];
    
    // Get prediction
    $stmt = $conn->prepare("
        SELECT * FROM predictions 
        WHERE id = ? AND doctor_id = ?
    ");
    
    $stmt->bind_param("ii", $prediction_id, $doctor_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $prediction = $result->fetch_assoc();
        header('Content-Type: application/json');
        echo json_encode($prediction);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Prediction not found']);
    }
    
    $stmt->close();
} else {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
}

$conn->close();
