<?php
// Ensure session is started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set header to return JSON content
header('Content-Type: application/json');

// --- Database Connection ---
// Replace with your actual database connection details or include your connection file
$host = 'localhost';
$dbname = 'med_ai';
$username = 'root'; // Use your database username
$password = '';     // Use your database password

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed.']);
    exit;
}

// Check if the user is a logged-in doctor
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit;
}

// Check if patient_id is provided via POST
if (isset($_POST['patient_id']) && !empty($_POST['patient_id'])) {
    $patientId = $_POST['patient_id'];
    $doctorId = $_SESSION['user_id'];

    try {
        // Prepare a statement to find the most recent prediction for the given Patient ID
        // associated with the current doctor.
        $stmt = $pdo->prepare(
            "SELECT scan_type, patient_name, patient_age, patient_gender 
             FROM predictions 
             WHERE patient_id = :patient_id AND doctor_id = :doctor_id 
             ORDER BY created_at DESC 
             LIMIT 1"
        );

        // Bind parameters and execute the query
        $stmt->execute(['patient_id' => $patientId, 'doctor_id' => $doctorId]);
        $patientDetails = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($patientDetails) {
            // If details are found, return them successfully
            echo json_encode(['status' => 'success', 'data' => $patientDetails]);
        } else {
            // If no record is found for that patient ID under the current doctor
            echo json_encode(['status' => 'not_found', 'message' => 'No previous records found for this Patient ID.']);
        }
    } catch (PDOException $e) {
        // Handle potential SQL errors
        echo json_encode(['status' => 'error', 'message' => 'An error occurred while fetching data.']);
    }
} else {
    // If patient_id is not provided in the request
    echo json_encode(['status' => 'error', 'message' => 'Patient ID not provided.']);
}
?>
