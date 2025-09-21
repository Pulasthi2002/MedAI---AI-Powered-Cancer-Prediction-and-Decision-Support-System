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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = (int)$_POST['id'];
    $name = filter_var($_POST['name'], FILTER_SANITIZE_STRING);
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];
    $role = $_POST['role'];
    
    // Validate required fields
    if (empty($user_id) || empty($name) || empty($email) || empty($role)) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Required fields are missing']);
        exit;
    }
    
    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Invalid email format']);
        exit;
    }
    
    // Validate role
    if ($role !== 'doctor' && $role !== 'admin') {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Invalid role']);
        exit;
    }
    
    // Check if email already exists for another user
    $checkStmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $checkStmt->bind_param("si", $email, $user_id);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows > 0) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Email already exists for another user']);
        exit;
    }
    $checkStmt->close();
    
    // Get current user role
    $roleStmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
    $roleStmt->bind_param("i", $user_id);
    $roleStmt->execute();
    $roleResult = $roleStmt->get_result();
    
    if ($roleResult->num_rows === 0) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'User not found']);
        exit;
    }
    
    $currentRole = $roleResult->fetch_assoc()['role'];
    $roleStmt->close();
    
    // Update user
    if (!empty($password)) {
        // Validate password
        if (strlen($password) < 8) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Password must be at least 8 characters long']);
            exit;
        }
        
        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        // Update with new password
        $updateStmt = $conn->prepare("UPDATE users SET name = ?, email = ?, password = ?, role = ? WHERE id = ?");
        $updateStmt->bind_param("ssssi", $name, $email, $hashedPassword, $role, $user_id);
    } else {
        // Update without changing password
        $updateStmt = $conn->prepare("UPDATE users SET name = ?, email = ?, role = ? WHERE id = ?");
        $updateStmt->bind_param("sssi", $name, $email, $role, $user_id);
    }
    
    if ($updateStmt->execute()) {
        // If role changed from non-doctor to doctor, create doctor settings
        if ($currentRole !== 'doctor' && $role === 'doctor') {
            $settingsStmt = $conn->prepare("INSERT IGNORE INTO doctor_settings (doctor_id) VALUES (?)");
            $settingsStmt->bind_param("i", $user_id);
            $settingsStmt->execute();
            $settingsStmt->close();
        }
        
        header('Content-Type: application/json');
        echo json_encode(['status' => 'success', 'message' => 'User updated successfully']);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Error updating user: ' . $updateStmt->error]);
    }
    
    $updateStmt->close();
} else {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}

$conn->close();
