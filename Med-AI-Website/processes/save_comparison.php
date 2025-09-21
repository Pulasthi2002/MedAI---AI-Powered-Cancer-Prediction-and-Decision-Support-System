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
    // Get form data
    $doctor_id = $_SESSION['user_id'];
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $prediction_ids = $_POST['prediction_ids'] ?? '';
    $comparison_notes = $_POST['comparison_notes'] ?? '';
    
    // Validate required fields
    if (empty($title) || empty($prediction_ids)) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Missing required fields']);
        exit;
    }
    
    // Insert comparison
    $stmt = $conn->prepare("
        INSERT INTO comparisons (
            doctor_id, title, description, prediction_ids, comparison_notes, created_at
        ) VALUES (?, ?, ?, ?, ?, NOW())
    ");
    
    $stmt->bind_param(
        "issss",
        $doctor_id, $title, $description, $prediction_ids, $comparison_notes
    );
    
    if ($stmt->execute()) {
        $comparison_id = $stmt->insert_id;
        
        // Log the comparison activity
        $activity_stmt = $conn->prepare("
            INSERT INTO activity_logs (
                user_id, activity_type, reference_id, description, created_at
            ) VALUES (?, 'comparison', ?, ?, NOW())
        ");
        
        $activity_description = "Created comparison analysis: " . $title;
        $activity_stmt->bind_param(
            "iis",
            $doctor_id, $comparison_id, $activity_description
        );
        $activity_stmt->execute();
        $activity_stmt->close();
        
        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'success',
            'message' => 'Comparison analysis saved successfully',
            'comparison_id' => $comparison_id
        ]);
    } else {
        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'error',
            'message' => 'Error saving comparison: ' . $stmt->error
        ]);
    }
    
    $stmt->close();
} else {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}

$conn->close();
