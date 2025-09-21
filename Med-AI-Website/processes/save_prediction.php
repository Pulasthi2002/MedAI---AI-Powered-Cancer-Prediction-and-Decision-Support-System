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
    $patient_id = $_POST['patient_id'] ?? '';
    $patient_name = $_POST['patient_name'] ?? '';
    $patient_age = $_POST['patient_age'] ?? null;
    $patient_gender = $_POST['patient_gender'] ?? null;
    $scan_type = $_POST['scan_type'] ?? '';
    $prediction_result = $_POST['prediction_result'] ?? '';
    $confidence_score = $_POST['confidence_score'] ?? 0;
    $clinical_notes = $_POST['clinical_notes'] ?? '';
    $image_data = $_POST['image_data'] ?? null; // Base64 image data
    
    // Validate required fields
    if (empty($patient_id) || empty($patient_name) || empty($scan_type) || empty($prediction_result)) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Missing required fields']);
        exit;
    }
    
    // Validate scan type
    if ($scan_type !== 'lung' && $scan_type !== 'breast') {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Invalid scan type']);
        exit;
    }
    
    // Validate prediction result
    if ($prediction_result !== 'benign' && $prediction_result !== 'malignant' && $prediction_result !== 'normal') {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Invalid prediction result']);
        exit;
    }
    
    // Validate confidence score
    if (!is_numeric($confidence_score) || $confidence_score < 0 || $confidence_score > 1) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Invalid confidence score']);
        exit;
    }
    
    // Validate gender if provided
    if (!empty($patient_gender) && !in_array($patient_gender, ['male', 'female', 'other'])) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Invalid gender']);
        exit;
    }
    
    // Handle image upload
    $image_path = null;
    if (!empty($image_data)) {
        // Extract the base64 encoded image data
        if (preg_match('/^data:image\/(\w+);base64,/', $image_data, $matches)) {
            $image_type = $matches[1];
            $image_data = substr($image_data, strpos($image_data, ',') + 1);
            $image_data = base64_decode($image_data);
            
            if ($image_data === false) {
                header('Content-Type: application/json');
                echo json_encode(['status' => 'error', 'message' => 'Invalid image data']);
                exit;
            }
            
            // Create uploads directory if it doesn't exist
            $upload_dir = '../uploads/scans/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            // Generate a unique filename
            $filename = uniqid() . '_' . $patient_id . '_' . $scan_type . '.' . $image_type;
            $filepath = $upload_dir . $filename;
            
            // Save the image file
            if (file_put_contents($filepath, $image_data)) {
                $image_path = 'uploads/scans/' . $filename; // Store relative path in database
            } else {
                header('Content-Type: application/json');
                echo json_encode(['status' => 'error', 'message' => 'Failed to save image']);
                exit;
            }
        } else {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Invalid image format']);
            exit;
        }
    }
    
    // Insert prediction
    $stmt = $conn->prepare("
        INSERT INTO predictions (
            doctor_id, patient_id, patient_name, patient_age, patient_gender, 
            scan_type, prediction_result, confidence_score, clinical_notes, image_path
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $stmt->bind_param(
        "ississsdss", // Changed from "issiissdss" to "ississsdss" (added one more 's' for gender)
        $doctor_id, $patient_id, $patient_name, $patient_age, $patient_gender,
        $scan_type, $prediction_result, $confidence_score, $clinical_notes, $image_path
    );
    
    if ($stmt->execute()) {
        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'success',
            'message' => 'Prediction saved successfully',
            'prediction_id' => $conn->insert_id,
            'image_path' => $image_path
        ]);
    } else {
        // If image was saved but database insert failed, delete the image
        if ($image_path && file_exists('../' . $image_path)) {
            unlink('../' . $image_path);
        }
        
        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'error',
            'message' => 'Error saving prediction: ' . $stmt->error
        ]);
    }
    
    $stmt->close();
} else {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}
$conn->close();