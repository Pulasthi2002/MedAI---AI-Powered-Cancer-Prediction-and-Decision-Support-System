<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and has staff role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access']);
    exit;
}

include '../config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_SESSION['user_id'];
    $prediction = filter_var($_POST['prediction'], FILTER_SANITIZE_STRING);
    $confidence = filter_var($_POST['confidence'], FILTER_SANITIZE_STRING);
    $notes = filter_var($_POST['notes'], FILTER_SANITIZE_STRING);
    
    // Process and save the image
    $image_data = $_POST['image'];
    
    // Extract the base64 encoded image data
    if (preg_match('/^data:image\/(\w+);base64,/', $image_data, $type)) {
        $image_data = substr($image_data, strpos($image_data, ',') + 1);
        $type = strtolower($type[1]); // jpg, png, gif
        
        if (!in_array($type, ['jpg', 'jpeg', 'png', 'gif'])) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid image type']);
            exit;
        }
        
        $image_data = base64_decode($image_data);
        
        if ($image_data === false) {
            echo json_encode(['status' => 'error', 'message' => 'Failed to decode image']);
            exit;
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid image format']);
        exit;
    }
    
    // Create uploads directory if it doesn't exist
    $upload_dir = '../uploads/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    // Generate a unique filename
    $image_filename = uniqid() . '.' . $type;
    $image_path = $upload_dir . $image_filename;
    
    // Save the image
    file_put_contents($image_path, $image_data);
    
    // Get probabilities
    $normal_prob = str_replace('%', '', $_POST['probabilities']['normal']);
    $benign_prob = str_replace('%', '', $_POST['probabilities']['benign']);
    $malignant_prob = str_replace('%', '', $_POST['probabilities']['malignant']);
    
    // Save to database
    $sql = "INSERT INTO scan_history (user_id, image_path, prediction, confidence, normal_prob, benign_prob, malignant_prob, notes) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isssssss", 
        $user_id, 
        $image_filename, 
        $prediction, 
        $confidence, 
        $normal_prob, 
        $benign_prob, 
        $malignant_prob, 
        $notes
    );
    
    if ($stmt->execute()) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => $stmt->error]);
    }
    
    $stmt->close();
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}

$conn->close();
?>
