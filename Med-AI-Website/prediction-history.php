<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is a doctor
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
    header("Location: login.php");
    exit;
}

include 'config.php';

// Get doctor information
$doctor_id = $_SESSION['user_id'];

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Get total predictions count
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM predictions WHERE doctor_id = ?");
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$total_result = $stmt->get_result()->fetch_assoc();
$total_predictions = $total_result['total'];
$total_pages = ceil($total_predictions / $limit);

// Get predictions with pagination
$stmt = $conn->prepare("SELECT * FROM predictions WHERE doctor_id = ? ORDER BY created_at DESC LIMIT ? OFFSET ?");
$stmt->bind_param("iii", $doctor_id, $limit, $offset);
$stmt->execute();
$predictions = $stmt->get_result();
?>

<div class="page-header">
    <h1 class="page-title">Prediction History</h1>
    <div class="page-actions">
        <a href="#" class="btn btn-outline-primary" data-page="dashboard">
            <i class="fas fa-arrow-left me-2"></i> Back to Dashboard
        </a>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">All Predictions</h5>
        <div class="d-flex gap-2">
            <div class="input-group">
                <input type="text" class="form-control" id="searchPredictions" placeholder="Search...">
                <button class="btn btn-outline-secondary" type="button" id="searchButton">
                    <i class="fas fa-search"></i>
                </button>
            </div>
            <div class="dropdown">
                <button class="btn btn-outline-primary dropdown-toggle" type="button" id="filterDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fas fa-filter me-1"></i> Filter
                </button>
                <ul class="dropdown-menu" aria-labelledby="filterDropdown">
                    <li><a class="dropdown-item" href="#" data-filter="all">All Predictions</a></li>
                    <li><a class="dropdown-item" href="#" data-filter="lung">Lung Scans</a></li>
                    <li><a class="dropdown-item" href="#" data-filter="breast">Breast Scans</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="#" data-filter="benign">Benign Results</a></li>
                    <li><a class="dropdown-item" href="#" data-filter="malignant">Malignant Results</a></li>
                    <li><a class="dropdown-item" href="#" data-filter="normal">Normal Results</a></li>
                </ul>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Patient</th>
                        <th>Scan Type</th>
                        <th>Result</th>
                        <th>Confidence</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($predictions->num_rows > 0): ?>
                        <?php while ($prediction = $predictions->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $prediction['id']; ?></td>
                                <td><?php echo htmlspecialchars($prediction['patient_name']); ?> (<?php echo htmlspecialchars($prediction['patient_id']); ?>)</td>
                                <td><?php echo ucfirst($prediction['scan_type']); ?></td>
                                <td>
                                    <span class="badge <?php echo $prediction['prediction_result'] === 'malignant' ? 'bg-danger' : ($prediction['prediction_result'] === 'benign' ? 'bg-success' : 'bg-primary'); ?>">
                                        <?php echo ucfirst($prediction['prediction_result']); ?>
                                    </span>
                                </td>
                                <td><?php echo number_format($prediction['confidence_score'] * 100, 2); ?>%</td>
                                <td><?php echo date('M d, Y', strtotime($prediction['created_at'])); ?></td>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-sm btn-outline-primary view-prediction" data-id="<?php echo $prediction['id']; ?>">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger delete-prediction" data-id="<?php echo $prediction['id']; ?>">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center">No predictions found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <?php if ($total_pages > 1): ?>
            <nav aria-label="Prediction history pagination" class="mt-4">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="#" data-page="<?php echo $page - 1; ?>" aria-label="Previous">
                            <span aria-hidden="true">&laquo;</span>
                        </a>
                    </li>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                            <a class="page-link" href="#" data-page="<?php echo $i; ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                    
                    <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="#" data-page="<?php echo $page + 1; ?>" aria-label="Next">
                            <span aria-hidden="true">&raquo;</span>
                        </a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>

<!-- View Prediction Modal -->
<div class="modal fade" id="viewPredictionModal" tabindex="-1" aria-labelledby="viewPredictionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewPredictionModalLabel">Prediction Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6>Patient Information</h6>
                        <table class="table table-sm">
                            <tr>
                                <th>Patient ID:</th>
                                <td id="modalPatientId"></td>
                            </tr>
                            <tr>
                                <th>Patient Name:</th>
                                <td id="modalPatientName"></td>
                            </tr>
                            <tr>
                                <th>Age:</th>
                                <td id="modalPatientAge"></td>
                            </tr>
                            <tr>
                                <th>Gender:</th>
                                <td id="modalPatientGender"></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h6>Prediction Results</h6>
                        <table class="table table-sm">
                            <tr>
                                <th>Scan Type:</th>
                                <td id="modalScanType"></td>
                            </tr>
                            <tr>
                                <th>Result:</th>
                                <td id="modalResult"></td>
                            </tr>
                            <tr>
                                <th>Confidence:</th>
                                <td id="modalConfidence"></td>
                            </tr>
                            <tr>
                                <th>Date:</th>
                                <td id="modalDate"></td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                <div class="mt-3">
                    <h6>Clinical Notes</h6>
                    <div class="p-3 bg-light rounded" id="modalClinicalNotes"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="printPredictionButton">
                    <i class="fas fa-print me-2"></i> Print
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deletePredictionModal" tabindex="-1" aria-labelledby="deletePredictionModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deletePredictionModalLabel">Confirm Deletion</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Are you sure you want to delete this prediction? This action cannot be undone.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteButton">
                    <i class="fas fa-trash me-2"></i> Delete
                </button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // View prediction
    $('.view-prediction').on('click', function() {
        const id = $(this).data('id');
        
        // Fetch prediction details
        $.ajax({
            url: 'processes/get_prediction.php',
            type: 'GET',
            data: { id: id },
            dataType: 'json',
            success: function(prediction) {
                // Populate modal
                $('#modalPatientId').text(prediction.patient_id);
                $('#modalPatientName').text(prediction.patient_name);
                $('#modalPatientAge').text(prediction.patient_age || 'N/A');
                $('#modalPatientGender').text(prediction.patient_gender ? prediction.patient_gender.charAt(0).toUpperCase() + prediction.patient_gender.slice(1) : 'N/A');
                
                $('#modalScanType').text(prediction.scan_type === 'lung' ? 'Lung CT Scan' : 'Breast Ultrasound');
                $('#modalResult').html(`<span class="badge ${prediction.prediction_result === 'malignant' ? 'bg-danger' : (prediction.prediction_result === 'benign' ? 'bg-success' : 'bg-primary')}">${prediction.prediction_result.charAt(0).toUpperCase() + prediction.prediction_result.slice(1)}</span>`);
                $('#modalConfidence').text(`${(prediction.confidence_score * 100).toFixed(2)}%`);
                $('#modalDate').text(new Date(prediction.created_at).toLocaleString());
                
                $('#modalClinicalNotes').text(prediction.clinical_notes || 'No clinical notes provided.');
                
                // Show modal
                $('#viewPredictionModal').modal('show');
            },
            error: function() {
                alert('Error fetching prediction details.');
            }
        });
    });
    
    // Delete prediction
    $('.delete-prediction').on('click', function() {
        const id = $(this).data('id');
        
        // Set delete button data
        $('#confirmDeleteButton').data('id', id);
        
        // Show confirmation modal
        $('#deletePredictionModal').modal('show');
    });
    
    // Confirm delete
    $('#confirmDeleteButton').on('click', function() {
        const id = $(this).data('id');
        
        // Delete prediction
        $.ajax({
            url: 'processes/delete_prediction.php',
            type: 'POST',
            data: { id: id },
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    // Close modal
                    $('#deletePredictionModal').modal('hide');
                    
                    // Reload page
                    loadPage('prediction-history');
                } else {
                    alert('Error: ' + response.message);
                }
            },
            error: function() {
                alert('Error deleting prediction.');
            }
        });
    });
    
    // Print prediction
    $('#printPredictionButton').on('click', function() {
        window.print();
    });
    
    // Pagination
    $('.page-link').on('click', function(e) {
        e.preventDefault();
        
        const page = $(this).data('page');
        if (page < 1 || page > <?php echo $total_pages; ?>) {
            return;
        }
        
        loadPage('prediction-history.php?page=' + page);
    });
    
    // Search
    $('#searchButton').on('click', function() {
        const searchTerm = $('#searchPredictions').val().trim();
        if (searchTerm) {
            loadPage('prediction-history.php?search=' + encodeURIComponent(searchTerm));
        }
    });
    
    // Filter
    $('.dropdown-item').on('click', function(e) {
        e.preventDefault();
        
        const filter = $(this).data('filter');
        loadPage('prediction-history.php?filter=' + filter);
    });
});
</script>
