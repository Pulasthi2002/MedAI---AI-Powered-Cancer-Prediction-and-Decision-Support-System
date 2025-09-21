<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit;
}

include 'config.php';

// Get user ID from session
$user_id = $_SESSION['user_id'];

// Get form data
$scan_type = $_POST['scan_type'] ?? '';
$result = $_POST['result'] ?? '';
$confidence = $_POST['confidence'] ?? 0;
$patient_name = $_POST['patient_name'] ?? '';
$patient_age = $_POST['patient_age'] ?? null;
$patient_gender = $_POST['patient_gender'] ?? '';
$clinical_notes = $_POST['clinical_notes'] ?? '';
$notes = "AI-detected {$result} case";
$prediction_data = $_POST['prediction_data'] ?? null;

// Validate data
if (empty($scan_type) || empty($result)) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

// Validate scan type
if ($scan_type !== 'lung' && $scan_type !== 'breast') {
    echo json_encode(['success' => false, 'message' => 'Invalid scan type']);
    exit;
}

// Handle file upload if present
$image_path = null;
if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
    $upload_dir = 'uploads/' . $scan_type . '_scans/';
    
    // Create directory if it doesn't exist
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $file_name = time() . '_' . $_FILES['image']['name'];
    $upload_path = $upload_dir . $file_name;
    
    if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
        $image_path = $upload_path;
    }
}

// Save to database
$sql = "INSERT INTO scan_history 
        (user_id, scan_type, result, confidence, image_path, patient_name, patient_age, patient_gender, clinical_notes, notes, prediction_data) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = $conn->prepare($sql);
$stmt->bind_param(
    "issdssssss", 
    $user_id, 
    $scan_type, 
    $result, 
    $confidence, 
    $image_path, 
    $patient_name, 
    $patient_age, 
    $patient_gender, 
    $clinical_notes, 
    $notes, 
    $prediction_data
);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Scan result saved successfully', 'id' => $conn->insert_id]);
} else {
    echo json_encode(['success' => false, 'message' => 'Error saving scan result: ' . $stmt->error]);
}

$stmt->close();
$conn->close();
