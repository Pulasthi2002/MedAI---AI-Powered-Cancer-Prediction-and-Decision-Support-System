<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access']);
    exit;
}

include '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    $user_id = (int)$_GET['id'];
    
    // Get user details
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        // If user is a doctor, get their stats
        if ($user['role'] === 'doctor') {
            // Get total predictions
            $statsStmt = $conn->prepare("SELECT COUNT(*) as total_predictions FROM predictions WHERE doctor_id = ?");
            $statsStmt->bind_param("i", $user_id);
            $statsStmt->execute();
            $statsResult = $statsStmt->get_result();
            $totalPredictions = $statsResult->fetch_assoc()['total_predictions'];
            
            // Get malignant cases
            $malignantStmt = $conn->prepare("SELECT COUNT(*) as malignant_cases FROM predictions WHERE doctor_id = ? AND prediction_result = 'malignant'");
            $malignantStmt->bind_param("i", $user_id);
            $malignantStmt->execute();
            $malignantResult = $malignantStmt->get_result();
            $malignantCases = $malignantResult->fetch_assoc()['malignant_cases'];
            
            $user['stats'] = [
                'total_predictions' => $totalPredictions,
                'malignant_cases' => $malignantCases
            ];
            
            $malignantStmt->close();
            $statsStmt->close();
        }
        
        // Remove password from response
        unset($user['password']);
        
        header('Content-Type: application/json');
        echo json_encode($user);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'User not found']);
    }
    
    $stmt->close();
} else {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
}

$conn->close();
