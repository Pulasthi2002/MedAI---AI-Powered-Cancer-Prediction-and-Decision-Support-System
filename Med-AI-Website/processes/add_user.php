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
    $name = filter_var($_POST['name'], FILTER_SANITIZE_STRING);
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];
    $role = $_POST['role'];
    
    // Validate required fields
    if (empty($name) || empty($email) || empty($password) || empty($role)) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'All fields are required']);
        exit;
    }
    
    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Invalid email format']);
        exit;
    }
    
    // Validate password
    if (strlen($password) < 8) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Password must be at least 8 characters long']);
        exit;
    }
    
    // Validate role
    if ($role !== 'doctor' && $role !== 'admin') {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Invalid role']);
        exit;
    }
    
    // Check if email already exists
    $checkStmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $checkStmt->bind_param("s", $email);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows > 0) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Email already exists']);
        exit;
    }
    $checkStmt->close();
    
    // Hash password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    // Insert user
    $insertStmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
    $insertStmt->bind_param("ssss", $name, $email, $hashedPassword, $role);
    
    if ($insertStmt->execute()) {
        $userId = $insertStmt->insert_id;
        
        // Create doctor settings if role is doctor
        if ($role === 'doctor') {
            $settingsStmt = $conn->prepare("INSERT INTO doctor_settings (doctor_id) VALUES (?)");
            $settingsStmt->bind_param("i", $userId);
            $settingsStmt->execute();
            $settingsStmt->close();
        }
        
        header('Content-Type: application/json');
        echo json_encode(['status' => 'success', 'message' => 'User added successfully', 'user_id' => $userId]);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Error adding user: ' . $insertStmt->error]);
    }
    
    $insertStmt->close();
} else {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}

$conn->close();
