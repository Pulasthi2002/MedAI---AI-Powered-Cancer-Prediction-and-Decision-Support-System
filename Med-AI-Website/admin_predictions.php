<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

include 'config.php';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Search
$search = isset($_GET['search']) ? $_GET['search'] : '';
$searchCondition = '';
$searchParams = [];

if (!empty($search)) {
    $searchCondition = "WHERE (p.patient_name LIKE ? OR p.patient_id LIKE ? OR u.name LIKE ?)";
    $searchParams = ["%$search%", "%$search%", "%$search%"];
}

// Filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : '';
if (!empty($filter)) {
    if (empty($searchCondition)) {
        $searchCondition = "WHERE ";
    } else {
        $searchCondition .= " AND ";
    }
    
    if ($filter === 'lung' || $filter === 'breast') {
        $searchCondition .= "p.scan_type = ?";
        $searchParams[] = $filter;
    } else if ($filter === 'benign' || $filter === 'malignant' || $filter === 'normal') {
        $searchCondition .= "p.prediction_result = ?";
        $searchParams[] = $filter;
    }
}

// Get total predictions count
$countSql = "
    SELECT COUNT(*) as total 
    FROM predictions p
    JOIN users u ON p.doctor_id = u.id
    $searchCondition
";
$countStmt = $conn->prepare($countSql);

if (!empty($searchParams)) {
    $countStmt->bind_param(str_repeat('s', count($searchParams)), ...$searchParams);
}

$countStmt->execute();
$totalResult = $countStmt->get_result()->fetch_assoc();
$totalPredictions = $totalResult['total'];
$totalPages = ceil($totalPredictions / $limit);

// Get predictions with pagination
$predictionsSql = "
    SELECT p.*, u.name as doctor_name 
    FROM predictions p
    JOIN users u ON p.doctor_id = u.id
    $searchCondition
    ORDER BY p.created_at DESC 
    LIMIT ? OFFSET ?
";
$predictionsStmt = $conn->prepare($predictionsSql);

$bindTypes = str_repeat('s', count($searchParams)) . 'ii';
$bindParams = array_merge($searchParams, [$limit, $offset]);

$predictionsStmt->bind_param($bindTypes, ...$bindParams);
$predictionsStmt->execute();
$predictions = $predictionsStmt->get_result();
?>

<div class="page-header">
    <h1 class="page-title">Predictions</h1>
    <div class="page-actions">
        <a href="#" class="btn btn-outline-primary" id="exportPredictionsBtn">
            <i class="fas fa-download me-2"></i> Export Data
        </a>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">All Predictions</h5>
        <div class="d-flex gap-2">
            <form class="d-flex" id="searchForm">
                <div class="input-group">
                    <input type="text" class="form-control" id="searchPredictions" name="search" placeholder="Search..." value="<?php echo htmlspecialchars($search); ?>">
                    <button class="btn btn-outline-secondary" type="submit">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </form>
            <div class="dropdown">
                <button class="btn btn-outline-primary dropdown-toggle" type="button" id="filterDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fas fa-filter me-1"></i> Filter
                </button>
                <ul class="dropdown-menu" aria-labelledby="filterDropdown">
                    <li><a class="dropdown-item <?php echo empty($filter) ? 'active' : ''; ?>" href="?<?php echo !empty($search) ? 'search=' . urlencode($search) . '&' : ''; ?>">All Predictions</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item <?php echo $filter === 'lung' ? 'active' : ''; ?>" href="?<?php echo !empty($search) ? 'search=' . urlencode($search) . '&' : ''; ?>filter=lung">Lung Scans</a></li>
                    <li><a class="dropdown-item <?php echo $filter === 'breast' ? 'active' : ''; ?>" href="?<?php echo !empty($search) ? 'search=' . urlencode($search) . '&' : ''; ?>filter=breast">Breast Scans</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item <?php echo $filter === 'benign' ? 'active' : ''; ?>" href="?<?php echo !empty($search) ? 'search=' . urlencode($search) . '&' : ''; ?>filter=benign">Benign Results</a></li>
                    <li><a class="dropdown-item <?php echo $filter === 'malignant' ? 'active' : ''; ?>" href="?<?php echo !empty($search) ? 'search=' . urlencode($search) . '&' : ''; ?>filter=malignant">Malignant Results</a></li>
                    <li><a class="dropdown-item <?php echo $filter === 'normal' ? 'active' : ''; ?>" href="?<?php echo !empty($search) ? 'search=' . urlencode($search) . '&' : ''; ?>filter=normal">Normal Results</a></li>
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
                        <th>Doctor</th>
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
                                <td>
                                    <div>
                                        <div class="fw-medium"><?php echo htmlspecialchars($prediction['patient_name']); ?></div>
                                        <div class="small text-muted"><?php echo htmlspecialchars($prediction['patient_id']); ?></div>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($prediction['doctor_name']); ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $prediction['scan_type'] === 'lung' ? 'primary' : 'info'; ?>">
                                        <?php echo ucfirst($prediction['scan_type']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge-result <?php echo $prediction['prediction_result']; ?>">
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
                            <td colspan="8" class="text-center">No predictions found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <?php if ($totalPages > 1): ?>
            <nav aria-label="Prediction pagination" class="mt-4">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($filter) ? '&filter=' . urlencode($filter) : ''; ?>" aria-label="Previous">
                            <span aria-hidden="true">&laquo;</span>
                        </a>
                    </li>
                    
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($filter) ? '&filter=' . urlencode($filter) : ''; ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                    
                    <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $page + 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($filter) ? '&filter=' . urlencode($filter) : ''; ?>" aria-label="Next">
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
                            <tr>
                                <th>Doctor:</th>
                                <td id="modalDoctor"></td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                <div class="mt-3">
                    <h6>Clinical Notes</h6>
                    <div class="p-3 bg-light rounded" id="modalClinicalNotes"></div>
                </div>
                
                <div class="mt-3" id="modalImageContainer">
                    <h6>Scan Image</h6>
                    <div class="text-center">
                        <img id="modalScanImage" src="" alt="Scan Image" class="img-fluid rounded" style="max-height: 300px;">
                    </div>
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

<!-- Delete Prediction Modal -->
<div class="modal fade" id="deletePredictionModal" tabindex="-1" aria-labelledby="deletePredictionModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deletePredictionModalLabel">Confirm Deletion</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this prediction? This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDeletePredictionBtn">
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
        const predictionId = $(this).data('id');
        
        // Fetch prediction details
        $.ajax({
            url: 'processes/get_pred.php',
            type: 'GET',
            data: { id: predictionId, admin: true },
            dataType: 'json',
            success: function(prediction) {
                // Populate modal
                $('#modalPatientId').text(prediction.patient_id);
                $('#modalPatientName').text(prediction.patient_name);
                $('#modalPatientAge').text(prediction.patient_age || 'N/A');
                $('#modalPatientGender').text(prediction.patient_gender ? prediction.patient_gender.charAt(0).toUpperCase() + prediction.patient_gender.slice(1) : 'N/A');
                
                $('#modalScanType').text(prediction.scan_type === 'lung' ? 'Lung CT Scan' : 'Breast Ultrasound');
                $('#modalResult').html(`<span class="badge-result ${prediction.prediction_result}">${prediction.prediction_result.charAt(0).toUpperCase() + prediction.prediction_result.slice(1)}</span>`);
                $('#modalConfidence').text(`${(prediction.confidence_score * 100).toFixed(2)}%`);
                $('#modalDate').text(new Date(prediction.created_at).toLocaleString());
                $('#modalDoctor').text(prediction.doctor_name);
                
                $('#modalClinicalNotes').text(prediction.clinical_notes || 'No clinical notes provided.');
                
                // Handle image
                if (prediction.image_path) {
                    $('#modalScanImage').attr('src', prediction.image_path);
                    $('#modalImageContainer').show();
                } else {
                    $('#modalImageContainer').hide();
                }
                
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
        const predictionId = $(this).data('id');
        
        // Set delete button data
        $('#confirmDeletePredictionBtn').data('id', predictionId);
        
        // Show confirmation modal
        $('#deletePredictionModal').modal('show');
    });
    
    // Confirm delete prediction
    $('#confirmDeletePredictionBtn').on('click', function() {
        const predictionId = $(this).data('id');
        
        // Show loading state
        $(this).prop('disabled', true);
        $(this).html('<i class="fas fa-spinner fa-spin me-2"></i> Deleting...');
        
        // Delete prediction
        $.ajax({
            url: 'processes/delete_pred.php',
            type: 'POST',
            data: { id: predictionId, admin: true },
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    // Close modal
                    $('#deletePredictionModal').modal('hide');
                    
                    // Reload page
                    loadPage('predictions');
                } else {
                    alert('Error: ' + response.message);
                    
                    // Reset button
                    $('#confirmDeletePredictionBtn').prop('disabled', false);
                    $('#confirmDeletePredictionBtn').html('<i class="fas fa-trash me-2"></i> Delete');
                }
            },
            error: function() {
                alert('Error deleting prediction.');
                
                // Reset button
                $('#confirmDeletePredictionBtn').prop('disabled', false);
                $('#confirmDeletePredictionBtn').html('<i class="fas fa-trash me-2"></i> Delete');
            }
        });
    });
    
    // Print prediction
    $('#printPredictionButton').on('click', function() {
        window.print();
    });
    
    // Search form submission
    $('#searchForm').on('submit', function(e) {
        e.preventDefault();
        
        const searchTerm = $('#searchPredictions').val().trim();
        const currentUrl = new URL(window.location.href);
        
        // Update search parameter
        if (searchTerm) {
            currentUrl.searchParams.set('search', searchTerm);
        } else {
            currentUrl.searchParams.delete('search');
        }
        
        // Reset to page 1
        currentUrl.searchParams.set('page', '1');
        
        // Navigate to new URL
        window.location.href = currentUrl.toString();
    });
    
    // Export predictions
    $('#exportPredictionsBtn').on('click', function() {
        // Get current filter and search parameters
        const currentUrl = new URL(window.location.href);
        const search = currentUrl.searchParams.get('search') || '';
        const filter = currentUrl.searchParams.get('filter') || '';
        
        // Redirect to export script with parameters
        window.location.href = `processes/export_predictions.php?search=${encodeURIComponent(search)}&filter=${encodeURIComponent(filter)}`;
    });
});
</script>
