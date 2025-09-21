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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $doctor_id = $_SESSION['user_id'];
    $patient_id = $_POST['patient_id'] ?? '';
    
    if (empty($patient_id)) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Patient ID is required']);
        exit;
    }
    
    // Check if patient exists for this doctor
    $stmt = $conn->prepare("
        SELECT patient_name, patient_age, patient_gender, scan_type 
        FROM predictions 
        WHERE doctor_id = ? AND patient_id = ? 
        ORDER BY created_at DESC 
        LIMIT 1
    ");
    
    $stmt->bind_param("is", $doctor_id, $patient_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $patient_data = $result->fetch_assoc();
        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'success', 
            'exists' => true,
            'data' => $patient_data
        ]);
    } else {
        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'success', 
            'exists' => false
        ]);
    }
    
    $stmt->close();
} else {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}

$conn->close();