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
    $dashboard_layout = $_POST['dashboardLayout'];
    $notification_preferences = $_POST['notificationPreferences'];
    
    // Validate dashboard layout
    $valid_layouts = ['default', 'compact', 'expanded'];
    if (!in_array($dashboard_layout, $valid_layouts)) {
        $dashboard_layout = 'default';
    }
    
    // Check if doctor settings exist
    $checkStmt = $conn->prepare("SELECT doctor_id FROM doctor_settings WHERE doctor_id = ?");
    $checkStmt->bind_param("i", $doctor_id);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    
    if ($result->num_rows > 0) {
        // Update existing settings
        $updateStmt = $conn->prepare("
            UPDATE doctor_settings 
            SET dashboard_layout = ?, notification_preferences = ?, updated_at = NOW() 
            WHERE doctor_id = ?
        ");
        $updateStmt->bind_param("ssi", $dashboard_layout, $notification_preferences, $doctor_id);
        
        if ($updateStmt->execute()) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'success', 'message' => 'Preferences updated successfully']);
        } else {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Error updating preferences: ' . $updateStmt->error]);
        }
        
        $updateStmt->close();
    } else {
        // Insert new settings
        $insertStmt = $conn->prepare("
            INSERT INTO doctor_settings (doctor_id, dashboard_layout, notification_preferences) 
            VALUES (?, ?, ?)
        ");
        $insertStmt->bind_param("iss", $doctor_id, $dashboard_layout, $notification_preferences);
        
        if ($insertStmt->execute()) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'success', 'message' => 'Preferences saved successfully']);
        } else {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Error saving preferences: ' . $insertStmt->error]);
        }
        
        $insertStmt->close();
    }
    
    $checkStmt->close();
} else {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}

$conn->close();
