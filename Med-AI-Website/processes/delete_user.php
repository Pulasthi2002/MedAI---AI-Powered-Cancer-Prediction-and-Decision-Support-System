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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $user_id = (int)$_POST['id'];
    
    // Don't allow deleting self
    if ($user_id === (int)$_SESSION['user_id']) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'You cannot delete your own account']);
        exit;
    }
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Delete user's predictions if they are a doctor
        $deletePredsStmt = $conn->prepare("DELETE FROM predictions WHERE doctor_id = ?");
        $deletePredsStmt->bind_param("i", $user_id);
        $deletePredsStmt->execute();
        $deletePredsStmt->close();
        
        // Delete doctor settings if they exist
        $deleteSettingsStmt = $conn->prepare("DELETE FROM doctor_settings WHERE doctor_id = ?");
        $deleteSettingsStmt->bind_param("i", $user_id);
        $deleteSettingsStmt->execute();
        $deleteSettingsStmt->close();
        
        // Delete user
        $deleteUserStmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $deleteUserStmt->bind_param("i", $user_id);
        $deleteUserStmt->execute();
        
        if ($deleteUserStmt->affected_rows === 0) {
            throw new Exception("User not found");
        }
        
        $deleteUserStmt->close();
        
        // Commit transaction
        $conn->commit();
        
        header('Content-Type: application/json');
        echo json_encode(['status' => 'success', 'message' => 'User deleted successfully']);
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Error deleting user: ' . $e->getMessage()]);
    }
} else {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
}

$conn->close();
