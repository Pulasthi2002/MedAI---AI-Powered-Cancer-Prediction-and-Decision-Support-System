<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include '../config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = filter_var($_POST['name'], FILTER_SANITIZE_STRING);
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirmPassword'];
    $role = $_POST['role'];
    $termsCheck = isset($_POST['termsCheck']) ? true : false;

    // Additional server-side validation
    if (empty($name) || strlen($name) < 2) {
        echo json_encode(['status' => 'error', 'message' => 'Please enter a valid name (at least 2 characters)']);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid email format']);
        exit;
    }

    if (empty($password) || strlen($password) < 8) {
        echo json_encode(['status' => 'error', 'message' => 'Password must be at least 8 characters long']);
        exit;
    }

    if ($password !== $confirmPassword) {
        echo json_encode(['status' => 'error', 'message' => 'Passwords do not match']);
        exit;
    }

    if ($role !== 'doctor' && $role !== 'admin') {
        echo json_encode(['status' => 'error', 'message' => 'Invalid role selected']);
        exit;
    }

    if (!$termsCheck) {
        echo json_encode(['status' => 'error', 'message' => 'You must agree to the Terms of Service and Privacy Policy']);
        exit;
    }

    // Check if email already exists
    $checkSql = "SELECT * FROM users WHERE email = ?";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bind_param("s", $email);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();

    if ($checkResult->num_rows > 0) {
        echo json_encode(['status' => 'error', 'message' => 'Email address is already registered']);
        exit;
    }
    $checkStmt->close();

    // Hash password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // Insert new user
    $insertSql = "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)";
    $insertStmt = $conn->prepare($insertSql);
    $insertStmt->bind_param("ssss", $name, $email, $hashedPassword, $role);

    if ($insertStmt->execute()) {
        // Create user settings if needed
        if ($role === 'doctor') {
            $userId = $insertStmt->insert_id;
            $settingsSql = "INSERT INTO doctor_settings (doctor_id) VALUES (?)";
            $settingsStmt = $conn->prepare($settingsSql);
            $settingsStmt->bind_param("i", $userId);
            $settingsStmt->execute();
            $settingsStmt->close();
        }

        // Set session variables
        $_SESSION['user_id'] = $insertStmt->insert_id;
        $_SESSION['name'] = $name;
        $_SESSION['role'] = $role;

        // Redirect user based on their role
        switch ($role) {
            case 'admin':
                echo json_encode(['status' => 'success', 'redirect' => 'admin_dashboard.php']);
                break;
            case 'doctor':
                echo json_encode(['status' => 'success', 'redirect' => 'doctor_dashboard.php']);
                break;
            default:
                echo json_encode(['status' => 'success', 'redirect' => 'login.php']);
                break;
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Registration failed: ' . $insertStmt->error]);
    }
    $insertStmt->close();
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}
$conn->close();
?>
