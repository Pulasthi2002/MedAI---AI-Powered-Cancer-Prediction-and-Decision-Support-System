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

// Get recent predictions for selection
$stmt = $conn->prepare("SELECT p.*, 
    CASE 
        WHEN p.image_path IS NOT NULL AND p.image_path != '' THEN p.image_path
        ELSE 'assets/img/no-image.png'
    END as display_image
    FROM predictions p 
    WHERE p.doctor_id = ? 
    ORDER BY p.created_at DESC 
    LIMIT 50");
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$recent_predictions = $stmt->get_result();

// API endpoint configuration
$api_url = "http://localhost:5000"; // Update with your actual API URL
?>

<div class="page-header">
    <h1 class="page-title">Advanced Scan Comparison Tool</h1>
    <div class="page-actions">
        <a href="#" class="btn btn-outline-primary" data-page="dashboard">
            <i class="fas fa-arrow-left me-2"></i> Back to Dashboard
        </a>
    </div>
</div>

<div class="comparison-tool">
    <div class="comparison-tool-header mb-4">
        <h2 class="comparison-tool-title">Clinical Decision Support Analysis</h2>
        <p class="comparison-tool-description">Compare multiple scan analyses side by side with advanced analytics to identify patterns, track progression, and support clinical decision making.</p>
    </div>
    
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="mb-3">
                <label for="comparisonTitle" class="form-label">Analysis Title</label>
                <input type="text" class="form-control" id="comparisonTitle" placeholder="Enter a title for this comparative analysis">
            </div>
        </div>
        <div class="col-md-6">
            <div class="mb-3">
                <label for="comparisonDescription" class="form-label">Clinical Context</label>
                <input type="text" class="form-control" id="comparisonDescription" placeholder="Brief description of clinical context or hypothesis">
            </div>
        </div>
    </div>
    
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">Selected Scans for Comparison</h5>
        </div>
        <div class="card-body">
            <div class="comparison-items" id="comparisonItems">
                <div class="row" id="selectedScansContainer">
                    <!-- Selected scans will be displayed here -->
                    <div class="col-md-12 text-center py-5" id="noScansMessage">
                        <i class="fas fa-images fa-3x mb-3 text-muted"></i>
                        <h5>No scans selected for comparison</h5>
                        <p class="text-muted">Select up to 3 scans to perform a comparative analysis</p>
                    </div>
                </div>
                
                <div class="d-flex justify-content-center mt-3">
                    <button class="btn btn-primary" id="addComparisonItem" data-bs-toggle="modal" data-bs-target="#selectScanModal">
                        <i class="fas fa-plus-circle me-2"></i> Add Scan to Compare
                    </button>
                </div>
            </div>
            
            <div class="d-flex justify-content-end mt-4">
                <button type="button" class="btn btn-danger me-2" id="clearAllBtn">
                    <i class="fas fa-trash me-2"></i> Clear All
                </button>
                <button type="button" class="btn btn-primary" id="compareButton" disabled>
                    <i class="fas fa-exchange-alt me-2"></i> Analyze Scans
                </button>
            </div>
        </div>
    </div>
    
    <div id="comparisonResultsContainer" style="display: none;">
        <!-- Basic Comparison Results -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Comparative Analysis Results</h5>
                <div>
                    <button class="btn btn-sm btn-outline-primary me-2" id="printComparisonBtn">
                        <i class="fas fa-print me-1"></i> Print Report
                    </button>
                    <button class="btn btn-sm btn-primary" id="saveComparisonBtn">
                        <i class="fas fa-save me-1"></i> Save Analysis
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive mb-4">
                    <table class="table table-bordered comparison-table">
                        <thead>
                            <tr>
                                <th style="width: 20%">Parameter</th>
                                <th id="scan1Header" style="width: 25%">Scan 1</th>
                                <th id="scan2Header" style="width: 25%">Scan 2</th>
                                <th id="scan3Header" style="width: 25%; display: none;">Scan 3</th>
                                <th style="width: 30%">Analysis</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="fw-medium">Patient</td>
                                <td id="patient1"></td>
                                <td id="patient2"></td>
                                <td id="patient3" style="display: none;"></td>
                                <td id="patientAnalysis"></td>
                            </tr>
                            <tr>
                                <td class="fw-medium">Scan Type</td>
                                <td id="scanType1"></td>
                                <td id="scanType2"></td>
                                <td id="scanType3" style="display: none;"></td>
                                <td id="scanTypeAnalysis"></td>
                            </tr>
                            <tr>
                                <td class="fw-medium">Scan Date</td>
                                <td id="scanDate1"></td>
                                <td id="scanDate2"></td>
                                <td id="scanDate3" style="display: none;"></td>
                                <td id="timeframeAnalysis"></td>
                            </tr>
                            <tr>
                                <td class="fw-medium">Prediction</td>
                                <td id="prediction1"></td>
                                <td id="prediction2"></td>
                                <td id="prediction3" style="display: none;"></td>
                                <td id="predictionAnalysis" class="analysis-cell"></td>
                            </tr>
                            <tr>
                                <td class="fw-medium">Confidence</td>
                                <td id="confidence1"></td>
                                <td id="confidence2"></td>
                                <td id="confidence3" style="display: none;"></td>
                                <td id="confidenceAnalysis" class="analysis-cell"></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                
                <!-- Probability Comparison -->
                <h5 class="mb-3">Probability Distribution Comparison</h5>
                <div class="row mb-4">
                    <div class="col-md-8">
                        <canvas id="probabilityComparisonChart" height="250"></canvas>
                    </div>
                    <div class="col-md-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <h6 class="card-title">Probability Analysis</h6>
                                <div id="probabilityAnalysisText" class="small">
                                    <!-- Probability analysis will be inserted here -->
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Clinical Insights Comparison -->
                <h5 class="mb-3">Clinical Insights Comparison</h5>
                <div class="table-responsive mb-4">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th style="width: 20%">Clinical Parameter</th>
                                <th id="clinicalScan1Header" style="width: 25%">Scan 1</th>
                                <th id="clinicalScan2Header" style="width: 25%">Scan 2</th>
                                <th id="clinicalScan3Header" style="width: 25%; display: none;">Scan 3</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="fw-medium">Recommendation</td>
                                <td id="recommendation1"></td>
                                <td id="recommendation2"></td>
                                <td id="recommendation3" style="display: none;"></td>
                            </tr>
                            <tr>
                                <td class="fw-medium">Follow-up</td>
                                <td id="followUp1"></td>
                                <td id="followUp2"></td>
                                <td id="followUp3" style="display: none;"></td>
                            </tr>
                            <tr>
                                <td class="fw-medium">Risk Factors</td>
                                <td id="riskFactors1"></td>
                                <td id="riskFactors2"></td>
                                <td id="riskFactors3" style="display: none;"></td>
                            </tr>
                            <tr>
                                <td class="fw-medium">Differential Considerations</td>
                                <td id="differential1"></td>
                                <td id="differential2"></td>
                                <td id="differential3" style="display: none;"></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Advanced Analytics -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Advanced Clinical Decision Support</h5>
            </div>
            <div class="card-body">
                <!-- Progression Analysis -->
                <div class="mb-4">
                    <h6 class="mb-3">Disease Progression Analysis</h6>
                    <div class="progress mb-3" style="height: 25px;">
                        <div class="progress-bar" id="progressionBar" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">0%</div>
                    </div>
                    <div class="alert" id="progressionAlert">
                        <!-- Progression alert will be inserted here -->
                    </div>
                </div>
                
                <!-- Treatment Response Prediction -->
                <div class="mb-4">
                    <h6 class="mb-3">Treatment Response Prediction</h6>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <div class="card h-100 border">
                                <div class="card-body text-center">
                                    <h6 class="card-title">Likelihood of Response</h6>
                                    <div class="display-4 mb-2" id="responseLikelihood">--</div>
                                    <div class="small text-muted">Based on comparative analysis</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-8 mb-3">
                            <div class="card h-100 border">
                                <div class="card-body">
                                    <h6 class="card-title">Treatment Considerations</h6>
                                    <div id="treatmentConsiderations">
                                        <!-- Treatment considerations will be inserted here -->
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Decision Support Summary -->
                <div>
                    <h6 class="mb-3">Clinical Decision Support Summary</h6>
                    <div class="alert alert-info" id="decisionSupportSummary">
                        <!-- Decision support summary will be inserted here -->
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Analysis Notes -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Clinical Notes</h5>
            </div>
            <div class="card-body">
                <textarea class="form-control" id="comparisonNotes" rows="5" placeholder="Enter your clinical notes and observations based on this comparative analysis..."></textarea>
            </div>
        </div>
    </div>
</div>

<!-- Select Scan Modal -->
<div class="modal fade" id="selectScanModal" tabindex="-1" aria-labelledby="selectScanModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="selectScanModalLabel">Select Scan for Comparison</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <div class="input-group">
                        <input type="text" class="form-control" id="searchScan" placeholder="Search by patient name, ID or scan type...">
                        <button class="btn btn-outline-secondary" type="button" id="searchScanBtn">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </div>
                
                <div class="mb-3">
                    <div class="btn-group" role="group">
                        <input type="radio" class="btn-check" name="scanTypeFilter" id="allScans" value="all" checked>
                        <label class="btn btn-outline-primary" for="allScans">All Scans</label>
                        
                        <input type="radio" class="btn-check" name="scanTypeFilter" id="lungScans" value="lung">
                        <label class="btn btn-outline-primary" for="lungScans">Lung Scans</label>
                        
                        <input type="radio" class="btn-check" name="scanTypeFilter" id="breastScans" value="breast">
                        <label class="btn btn-outline-primary" for="breastScans">Breast Scans</label>
                    </div>
                </div>
                
                <div class="row" id="scanGallery">
                    <?php if ($recent_predictions->num_rows > 0): ?>
                        <?php while ($prediction = $recent_predictions->fetch_assoc()): ?>
                            <div class="col-md-3 mb-4 scan-item" 
                                data-id="<?php echo $prediction['id']; ?>"
                                data-patient-name="<?php echo htmlspecialchars($prediction['patient_name']); ?>"
                                data-patient-id="<?php echo htmlspecialchars($prediction['patient_id']); ?>"
                                data-scan-type="<?php echo $prediction['scan_type']; ?>"
                                data-result="<?php echo $prediction['prediction_result']; ?>"
                                data-confidence="<?php echo $prediction['confidence_score']; ?>"
                                data-date="<?php echo date('M d, Y', strtotime($prediction['created_at'])); ?>"
                                data-timestamp="<?php echo strtotime($prediction['created_at']); ?>"
                                data-raw-date="<?php echo $prediction['created_at']; ?>"
                                data-image="<?php echo htmlspecialchars($prediction['display_image']); ?>"
                                data-patient-age="<?php echo $prediction['patient_age'] ?? 'N/A'; ?>"
                                data-patient-gender="<?php echo $prediction['patient_gender'] ?? 'N/A'; ?>"
                                data-clinical-notes="<?php echo htmlspecialchars($prediction['clinical_notes'] ?? ''); ?>">
                                
                                <div class="card h-100 scan-card">
                                    <div class="scan-image-container">
                                        <img src="<?php echo htmlspecialchars($prediction['display_image']); ?>" class="card-img-top scan-image" alt="Scan Image">
                                        <span class="scan-badge <?php echo $prediction['scan_type']; ?>">
                                            <?php echo ucfirst($prediction['scan_type']); ?>
                                        </span>
                                    </div>
                                    <div class="card-body">
                                        <h6 class="card-title"><?php echo htmlspecialchars($prediction['patient_name']); ?></h6>
                                        <p class="card-text small">
                                            ID: <?php echo htmlspecialchars($prediction['patient_id']); ?><br>
                                            Date: <?php echo date('M d, Y', strtotime($prediction['created_at'])); ?><br>
                                            Result: <span class="badge-result <?php echo $prediction['prediction_result']; ?>"><?php echo ucfirst($prediction['prediction_result']); ?></span>
                                        </p>
                                    </div>
                                    <div class="card-footer text-center">
                                        <button class="btn btn-sm btn-primary select-scan-btn">Select Scan</button>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="col-12 text-center py-5">
                            <i class="fas fa-exclamation-circle fa-3x mb-3 text-muted"></i>
                            <h5>No scan predictions found</h5>
                            <p class="text-muted">You need to perform predictions first</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            </div>
        </div>
    </div>
</div>

<style>
/* Scan Gallery Styles */
.scan-image-container {
    position: relative;
    height: 150px;
    overflow: hidden;
    background-color: #f8f9fa;
}

.scan-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.scan-badge {
    position: absolute;
    top: 10px;
    right: 10px;
    padding: 3px 8px;
    border-radius: 4px;
    font-size: 0.7rem;
    font-weight: 600;
}

.scan-badge.lung {
    background-color: rgba(79, 140, 255, 0.2);
    color: #4f8cff;
}

.scan-badge.breast {
    background-color: rgba(255, 159, 64, 0.2);
    color: #ff9f40;
}

.scan-card {
    transition: all 0.2s ease;
    border: 1px solid #dee2e6;
}

.scan-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.scan-card.selected {
    border: 2px solid #4f8cff;
    box-shadow: 0 5px 15px rgba(79, 140, 255, 0.3);
}

.badge-result {
    font-size: 0.75rem;
    font-weight: 500;
    padding: 0.35rem 0.65rem;
    border-radius: 50px;
}

.badge-result.benign {
    background: rgba(46, 196, 182, 0.1);
    color: #2ec4b6;
}

.badge-result.malignant {
    background: rgba(248, 113, 113, 0.1);
    color: #f87171;
}

.badge-result.normal {
    background: rgba(79, 140, 255, 0.1);
    color: #4f8cff;
}

/* Selected Scan Styles */
.selected-scan-card {
    position: relative;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    margin-bottom: 1rem;
}

.selected-scan-header {
    background-color: #f8f9fa;
    padding: 0.75rem 1rem;
    border-bottom: 1px solid #dee2e6;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.selected-scan-body {
    display: flex;
    padding: 1rem;
}

.selected-scan-image {
    width: 120px;
    height: 120px;
    object-fit: cover;
    border-radius: 4px;
    margin-right: 1rem;
}

.selected-scan-info {
    flex: 1;
}

.selected-scan-title {
    font-weight: 600;
    margin-bottom: 0.5rem;
}

.selected-scan-remove {
    position: absolute;
    top: 10px;
    right: 10px;
    width: 24px;
    height: 24px;
    background-color: rgba(255,255,255,0.8);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    color: #f87171;
    transition: all 0.2s ease;
}

.selected-scan-remove:hover {
    background-color: #f87171;
    color: white;
}

/* Comparison Table Styles */
.comparison-table th {
    background-color: #f8f9fa;
    vertical-align: middle;
}

.analysis-cell {
    background-color: #f8f9fa;
}

/* Progress Bar Styles */
.progress-bar {
    transition: width 1s ease;
}
</style>

<script>
$(document).ready(function() {
    let selectedScans = [];
    const maxScans = 3;
    
    // Select scan
    $(document).on('click', '.select-scan-btn', function() {
        const scanItem = $(this).closest('.scan-item');
        const scanId = scanItem.data('id');
        
        // Check if already selected
        if (selectedScans.some(scan => scan.id === scanId)) {
            alert('This scan is already selected.');
            return;
        }
        
        // Check if maximum scans reached
        if (selectedScans.length >= maxScans) {
            alert(`You can only select up to ${maxScans} scans for comparison.`);
            return;
        }
        
        // Get scan data
        const scanData = {
            id: scanId,
            patientName: scanItem.data('patient-name'),
            patientId: scanItem.data('patient-id'),
            scanType: scanItem.data('scan-type'),
            result: scanItem.data('result'),
            confidence: scanItem.data('confidence'),
            date: scanItem.data('date'),
            timestamp: scanItem.data('timestamp'),
            rawDate: scanItem.data('raw-date'),
            image: scanItem.data('image'),
            patientAge: scanItem.data('patient-age'),
            patientGender: scanItem.data('patient-gender'),
            clinicalNotes: scanItem.data('clinical-notes')
        };
        
        // Add to selected scans
        selectedScans.push(scanData);
        
        // Update UI
        updateSelectedScansUI();
        
        // Close modal
        $('#selectScanModal').modal('hide');
    });
    
    // Search scans
    $('#searchScanBtn').on('click', function() {
        const searchTerm = $('#searchScan').val().toLowerCase();
        filterScans(searchTerm);
    });
    
    $('#searchScan').on('keyup', function(e) {
        if (e.key === 'Enter') {
            const searchTerm = $(this).val().toLowerCase();
            filterScans(searchTerm);
        }
    });
    
    // Filter by scan type
    $('input[name="scanTypeFilter"]').on('change', function() {
        const scanType = $(this).val();
        const searchTerm = $('#searchScan').val().toLowerCase();
        filterScans(searchTerm, scanType);
    });
    
    // Function to filter scans
    function filterScans(searchTerm = '', scanType = 'all') {
        $('.scan-item').each(function() {
            const item = $(this);
            const patientName = item.data('patient-name').toLowerCase();
            const patientId = item.data('patient-id').toLowerCase();
            const itemScanType = item.data('scan-type').toLowerCase();
            const result = item.data('result').toLowerCase();
            
            const matchesSearch = !searchTerm || 
                patientName.includes(searchTerm) || 
                patientId.includes(searchTerm) || 
                itemScanType.includes(searchTerm) ||
                result.includes(searchTerm);
                
            const matchesScanType = scanType === 'all' || itemScanType === scanType;
            
            if (matchesSearch && matchesScanType) {
                item.show();
            } else {
                item.hide();
            }
        });
    }
    
    // Update selected scans UI
    function updateSelectedScansUI() {
        const container = $('#selectedScansContainer');
        
        // Clear container
        container.empty();
        
        if (selectedScans.length === 0) {
            // Show no scans message
            $('#noScansMessage').show();
            // Disable compare button
            $('#compareButton').prop('disabled', true);
        } else {
            // Hide no scans message
            $('#noScansMessage').hide();
            // Enable compare button if at least 2 scans
            $('#compareButton').prop('disabled', selectedScans.length < 2);
            
            // Add selected scans
            selectedScans.forEach((scan, index) => {
                const scanCard = `
                    <div class="col-md-${12 / Math.min(selectedScans.length, 3)} mb-3">
                        <div class="selected-scan-card">
                            <div class="selected-scan-header">
                                <span class="badge bg-primary">Scan ${index + 1}</span>
                                <span class="badge-result ${scan.result}">${scan.result.charAt(0).toUpperCase() + scan.result.slice(1)}</span>
                            </div>
                            <div class="selected-scan-body">
                                <img src="${scan.image}" class="selected-scan-image" alt="Scan Image">
                                <div class="selected-scan-info">
                                    <div class="selected-scan-title">${scan.patientName}</div>
                                    <div class="small">Patient ID: ${scan.patientId}</div>
                                    <div class="small">Scan Type: ${scan.scanType.charAt(0).toUpperCase() + scan.scanType.slice(1)}</div>
                                    <div class="small">Date: ${scan.date}</div>
                                    <div class="small">Confidence: ${(scan.confidence * 100).toFixed(2)}%</div>
                                </div>
                            </div>
                            <div class="selected-scan-remove" data-index="${index}">
                                <i class="fas fa-times"></i>
                            </div>
                        </div>
                    </div>
                `;
                
                container.append(scanCard);
            });
        }
    }
    
    // Remove selected scan
    $(document).on('click', '.selected-scan-remove', function() {
        const index = $(this).data('index');
        selectedScans.splice(index, 1);
        updateSelectedScansUI();
    });
    
    // Clear all selected scans
    $('#clearAllBtn').on('click', function() {
        selectedScans = [];
        updateSelectedScansUI();
        $('#comparisonResultsContainer').hide();
    });
    
    // Compare button click
    $('#compareButton').on('click', function() {
        if (selectedScans.length < 2) {
            alert('Please select at least 2 scans to compare.');
            return;
        }
        
        // Sort scans by date (oldest to newest)
        selectedScans.sort((a, b) => a.timestamp - b.timestamp);
        
        // Perform comparison
        performComparison();
        
        // Show results
        $('#comparisonResultsContainer').fadeIn();
        
        // Scroll to results
        $('html, body').animate({
            scrollTop: $('#comparisonResultsContainer').offset().top - 20
        }, 500);
    });
    
    // Perform comparison
    function performComparison() {
        // Update scan headers
        for (let i = 0; i < selectedScans.length; i++) {
            $(`#scan${i+1}Header`).text(`Scan ${i+1}: ${selectedScans[i].date}`);
            $(`#clinicalScan${i+1}Header`).text(`Scan ${i+1}: ${selectedScans[i].date}`);
            
            // Show/hide third scan column if needed
            if (i === 2) {
                $(`#scan3Header, #scan3, #clinicalScan3Header, #recommendation3, #followUp3, #riskFactors3, #differential3`).show();
            }
        }
        
        // Hide third scan column if only 2 scans
        if (selectedScans.length === 2) {
            $(`#scan3Header, #scan3, #clinicalScan3Header, #recommendation3, #followUp3, #riskFactors3, #differential3`).hide();
        }
        
        // Fill basic comparison data
        for (let i = 0; i < selectedScans.length; i++) {
            const scan = selectedScans[i];
            
            // Patient info
            $(`#patient${i+1}`).html(`
                <div>${scan.patientName}</div>
                <div class="small text-muted">ID: ${scan.patientId}</div>
                <div class="small text-muted">Age: ${scan.patientAge}, Gender: ${scan.patientGender}</div>
            `);
            
            // Scan type
            $(`#scanType${i+1}`).text(scan.scanType === 'lung' ? 'Lung CT Scan' : 'Breast Ultrasound');
            
            // Scan date
            $(`#scanDate${i+1}`).text(scan.date);
            
            // Prediction
            $(`#prediction${i+1}`).html(`
                <span class="badge-result ${scan.result}">${scan.result.charAt(0).toUpperCase() + scan.result.slice(1)}</span>
            `);
            
            // Confidence
            $(`#confidence${i+1}`).text(`${(scan.confidence * 100).toFixed(2)}%`);
        }
        
        // Analyze patient data
        if (selectedScans[0].patientId === selectedScans[1].patientId) {
            $('#patientAnalysis').html(`
                <span class="text-success"><i class="fas fa-check-circle me-1"></i> Same patient</span>
                <div class="small text-muted">Longitudinal analysis for patient ${selectedScans[0].patientName}</div>
            `);
        } else {
            $('#patientAnalysis').html(`
                <span class="text-warning"><i class="fas fa-exclamation-circle me-1"></i> Different patients</span>
                <div class="small text-muted">Cross-patient comparison</div>
            `);
        }
        
        // Analyze scan type
        if (selectedScans[0].scanType === selectedScans[1].scanType) {
            $('#scanTypeAnalysis').html(`
                <span class="text-success"><i class="fas fa-check-circle me-1"></i> Same scan type</span>
                <div class="small text-muted">Direct comparison possible</div>
            `);
        } else {
            $('#scanTypeAnalysis').html(`
                <span class="text-warning"><i class="fas fa-exclamation-circle me-1"></i> Different scan types</span>
                <div class="small text-muted">Limited comparison validity</div>
            `);
        }
        
        // Analyze timeframe
        if (selectedScans[0].patientId === selectedScans[1].patientId) {
            const timeDiff = selectedScans[1].timestamp - selectedScans[0].timestamp;
            const daysDiff = Math.floor(timeDiff / (60 * 60 * 24));
            
            $('#timeframeAnalysis').html(`
                <span class="text-info"><i class="fas fa-calendar-alt me-1"></i> ${daysDiff} days between scans</span>
                <div class="small text-muted">${daysDiff < 30 ? 'Short-term' : daysDiff < 180 ? 'Medium-term' : 'Long-term'} follow-up</div>
            `);
        } else {
            $('#timeframeAnalysis').text('N/A - Different patients');
        }
        
        // Analyze prediction changes
        if (selectedScans[0].patientId === selectedScans[1].patientId) {
            if (selectedScans[0].result === selectedScans[1].result) {
                $('#predictionAnalysis').html(`
                    <span class="text-info"><i class="fas fa-equals me-1"></i> No change in diagnosis</span>
                    <div class="small text-muted">Consistent ${selectedScans[0].result} finding</div>
                `);
            } else {
                let changeDirection = '';
                let alertClass = '';
                
                if (selectedScans[0].result === 'normal' && selectedScans[1].result === 'benign') {
                    changeDirection = 'Normal to Benign';
                    alertClass = 'text-warning';
                } else if (selectedScans[0].result === 'normal' && selectedScans[1].result === 'malignant') {
                    changeDirection = 'Normal to Malignant';
                    alertClass = 'text-danger';
                } else if (selectedScans[0].result === 'benign' && selectedScans[1].result === 'normal') {
                    changeDirection = 'Benign to Normal';
                    alertClass = 'text-success';
                } else if (selectedScans[0].result === 'benign' && selectedScans[1].result === 'malignant') {
                    changeDirection = 'Benign to Malignant';
                    alertClass = 'text-danger';
                } else if (selectedScans[0].result === 'malignant' && selectedScans[1].result === 'normal') {
                    changeDirection = 'Malignant to Normal';
                    alertClass = 'text-success';
                } else if (selectedScans[0].result === 'malignant' && selectedScans[1].result === 'benign') {
                    changeDirection = 'Malignant to Benign';
                    alertClass = 'text-success';
                }
                
                $('#predictionAnalysis').html(`
                    <span class="${alertClass}"><i class="fas fa-exchange-alt me-1"></i> Change in diagnosis</span>
                    <div class="small text-muted">${changeDirection}</div>
                `);
            }
        } else {
            if (selectedScans[0].result === selectedScans[1].result) {
                $('#predictionAnalysis').html(`
                    <span class="text-info"><i class="fas fa-equals me-1"></i> Same diagnosis for different patients</span>
                `);
            } else {
                $('#predictionAnalysis').html(`
                    <span class="text-info"><i class="fas fa-not-equal me-1"></i> Different diagnoses</span>
                `);
            }
        }
        
        // Analyze confidence changes
        if (selectedScans[0].patientId === selectedScans[1].patientId) {
            const confidenceDiff = (selectedScans[1].confidence - selectedScans[0].confidence) * 100;
            let confidenceText = '';
            let confidenceClass = '';
            
            if (Math.abs(confidenceDiff) < 5) {
                confidenceText = 'Minimal change in confidence';
                confidenceClass = 'text-info';
            } else if (confidenceDiff > 0) {
                confidenceText = `Increased confidence (+${confidenceDiff.toFixed(2)}%)`;
                confidenceClass = 'text-success';
            } else {
                confidenceText = `Decreased confidence (${confidenceDiff.toFixed(2)}%)`;
                confidenceClass = 'text-warning';
            }
            
            $('#confidenceAnalysis').html(`
                <span class="${confidenceClass}"><i class="fas fa-chart-line me-1"></i> ${confidenceText}</span>
                <div class="small text-muted">Model certainty ${Math.abs(confidenceDiff) < 5 ? 'stable' : confidenceDiff > 0 ? 'improved' : 'reduced'}</div>
            `);
        } else {
            const confidenceDiff = Math.abs((selectedScans[1].confidence - selectedScans[0].confidence) * 100);
            
            $('#confidenceAnalysis').html(`
                <span class="text-info"><i class="fas fa-percentage me-1"></i> ${confidenceDiff.toFixed(2)}% confidence difference</span>
                <div class="small text-muted">Between different patients</div>
            `);
        }
        
        // Generate simulated clinical insights
        for (let i = 0; i < selectedScans.length; i++) {
            const scan = selectedScans[i];
            
            // Generate simulated recommendations based on scan result
            let recommendation = '';
            let followUp = '';
            let riskFactors = '';
            let differential = '';
            
            if (scan.scanType === 'lung') {
                if (scan.result === 'malignant') {
                    recommendation = 'Urgent referral to pulmonology/thoracic surgery recommended';
                    followUp = 'Consider PET/CT for staging, biopsy for tissue diagnosis';
                    riskFactors = 'Smoking history, Family history, Age, Environmental exposures';
                    differential = 'Primary lung malignancy, Metastatic disease, Inflammatory process';
                } else if (scan.result === 'benign') {
                    recommendation = 'Follow-up imaging recommended';
                    followUp = 'Repeat CT scan in 3-6 months to assess stability';
                    riskFactors = 'Prior granulomatous disease, Occupational exposures';
                    differential = 'Granuloma, Hamartoma, Inflammatory nodule';
                } else {
                    recommendation = 'Routine screening as per guidelines';
                    followUp = 'Annual low-dose CT if high-risk patient';
                    riskFactors = 'N/A';
                    differential = 'N/A';
                }
            } else { // breast
                if (scan.result === 'malignant') {
                    recommendation = 'Urgent referral to breast surgery/oncology recommended';
                    followUp = 'Consider diagnostic mammogram, ultrasound-guided biopsy';
                    riskFactors = 'Family history, Age, Genetic factors (BRCA1/2), Hormone replacement therapy';
                    differential = 'Invasive ductal carcinoma, Invasive lobular carcinoma, DCIS';
                } else if (scan.result === 'benign') {
                    recommendation = 'Follow-up imaging recommended';
                    followUp = 'Follow-up ultrasound in 3-6 months';
                    riskFactors = 'Prior benign breast disease, Hormonal factors';
                    differential = 'Fibroadenoma, Cyst, Papilloma';
                } else {
                    recommendation = 'Routine screening as per guidelines';
                    followUp = 'Annual mammogram if age > 40';
                    riskFactors = 'N/A';
                    differential = 'N/A';
                }
            }
            
            $(`#recommendation${i+1}`).text(recommendation);
            $(`#followUp${i+1}`).text(followUp);
            $(`#riskFactors${i+1}`).text(riskFactors);
            $(`#differential${i+1}`).text(differential);
        }
        
        // Generate probability comparison chart
        generateProbabilityChart();
        
        // Generate advanced analytics
        generateAdvancedAnalytics();
    }
    
    // Generate probability comparison chart
    function generateProbabilityChart() {
        const ctx = document.getElementById('probabilityComparisonChart').getContext('2d');
        
        // Prepare data
        const labels = ['Benign', 'Malignant', 'Normal'];
        const datasets = [];
        
        // For each scan, create a dataset with simulated probabilities
        selectedScans.forEach((scan, index) => {
            // Generate simulated probabilities based on the result and confidence
            let benignProb = 0.1;
            let malignantProb = 0.1;
            let normalProb = 0.1;
            
            if (scan.result === 'benign') {
                benignProb = scan.confidence;
                malignantProb = (1 - scan.confidence) * 0.7;
                normalProb = (1 - scan.confidence) * 0.3;
            } else if (scan.result === 'malignant') {
                malignantProb = scan.confidence;
                benignProb = (1 - scan.confidence) * 0.8;
                normalProb = (1 - scan.confidence) * 0.2;
            } else { // normal
                normalProb = scan.confidence;
                benignProb = (1 - scan.confidence) * 0.6;
                malignantProb = (1 - scan.confidence) * 0.4;
            }
            
            // Create dataset
            datasets.push({
                label: `Scan ${index + 1} (${scan.date})`,
                data: [
                    (benignProb * 100).toFixed(2),
                    (malignantProb * 100).toFixed(2),
                    (normalProb * 100).toFixed(2)
                ],
                backgroundColor: index === 0 ? 'rgba(79, 140, 255, 0.5)' : 
                                index === 1 ? 'rgba(46, 196, 182, 0.5)' : 
                                'rgba(255, 159, 64, 0.5)',
                borderColor: index === 0 ? 'rgb(79, 140, 255)' : 
                            index === 1 ? 'rgb(46, 196, 182)' : 
                            'rgb(255, 159, 64)',
                borderWidth: 1
            });
        });
        
        // Create chart
        if (window.probabilityChart) {
            window.probabilityChart.destroy();
        }
        
        window.probabilityChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: datasets
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        title: {
                            display: true,
                            text: 'Probability (%)'
                        }
                    }
                },
                plugins: {
                    title: {
                        display: true,
                        text: 'Probability Distribution Comparison'
                    }
                }
            }
        });
        
        // Generate probability analysis text
        let analysisText = '';
        
        if (selectedScans[0].patientId === selectedScans[1].patientId) {
            // Same patient analysis
            const scan1 = selectedScans[0];
            const scan2 = selectedScans[1];
            
            if (scan1.result === scan2.result) {
                // Same result
                if (scan2.confidence > scan1.confidence) {
                    analysisText = `<p>The probability distribution shows increased confidence in the ${scan1.result} diagnosis over time, suggesting a more definitive classification.</p>`;
                } else if (scan2.confidence < scan1.confidence) {
                    analysisText = `<p>The probability distribution shows decreased confidence in the ${scan1.result} diagnosis over time, which may warrant additional testing or monitoring.</p>`;
                } else {
                    analysisText = `<p>The probability distribution remains consistent between scans, indicating stability in the ${scan1.result} diagnosis.</p>`;
                }
            } else {
                // Different result
                analysisText = `<p>The probability distribution shows a significant shift from ${scan1.result} to ${scan2.result}, indicating a change in the disease state or response to treatment.</p>`;
            }
            
            // Add additional context based on specific transitions
            if (scan1.result === 'normal' && scan2.result === 'benign') {
                analysisText += `<p>The transition from normal to benign suggests the development of a potentially non-cancerous lesion that requires monitoring.</p>`;
            } else if (scan1.result === 'normal' && scan2.result === 'malignant') {
                analysisText += `<p>The transition from normal to malignant indicates rapid disease progression that requires immediate attention.</p>`;
            } else if (scan1.result === 'benign' && scan2.result === 'malignant') {
                analysisText += `<p>The transition from benign to malignant suggests malignant transformation of a previously benign lesion.</p>`;
            } else if (scan1.result === 'malignant' && scan2.result === 'benign') {
                analysisText += `<p>The transition from malignant to benign may indicate positive response to treatment or regression of disease.</p>`;
            } else if (scan1.result === 'malignant' && scan2.result === 'normal') {
                analysisText += `<p>The transition from malignant to normal suggests complete response to treatment or resolution of disease.</p>`;
            }
        } else {
            // Different patients analysis
            analysisText = `<p>The probability distributions show different patterns between patients, which is expected given their distinct clinical contexts.</p>`;
            
            if (selectedScans[0].result === selectedScans[1].result) {
                analysisText += `<p>Despite being different patients, both show similar ${selectedScans[0].result} classification, which may indicate similar disease presentation.</p>`;
            } else {
                analysisText += `<p>The different classifications (${selectedScans[0].result} vs. ${selectedScans[1].result}) reflect distinct clinical scenarios between these patients.</p>`;
            }
        }
        
        $('#probabilityAnalysisText').html(analysisText);
    }
    
    // Generate advanced analytics
    function generateAdvancedAnalytics() {
        // Only generate for same patient
        if (selectedScans[0].patientId !== selectedScans[1].patientId) {
            // Set progression bar to N/A
            $('#progressionBar').css('width', '0%').text('N/A - Different patients');
            $('#progressionBar').removeClass('bg-success bg-warning bg-danger').addClass('bg-secondary');
            
            // Set progression alert
            $('#progressionAlert').removeClass('alert-success alert-warning alert-danger').addClass('alert-info');
            $('#progressionAlert').html(`
                <i class="fas fa-info-circle me-2"></i>
                <strong>Cross-patient comparison:</strong> Disease progression analysis is only available for longitudinal analysis of the same patient.
            `);
            
            // Set treatment response
            $('#responseLikelihood').text('N/A');
            
            // Set treatment considerations
            $('#treatmentConsiderations').html(`
                <p>Treatment response prediction requires longitudinal data from the same patient.</p>
                <p>Consider individual treatment plans based on each patient's specific diagnosis.</p>
            `);
            
            // Set decision support summary
            $('#decisionSupportSummary').html(`
                <i class="fas fa-info-circle me-2"></i>
                <strong>Cross-patient analysis:</strong> This comparison provides insight into different clinical presentations but does not support longitudinal decision-making.
            `);
            
            return;
        }
        
        // Disease progression analysis
        let progressionPercent = 0;
        let progressionClass = '';
        let progressionText = '';
        let progressionAlertClass = '';
        let progressionAlertText = '';
        
        // Calculate progression based on result changes
        if (selectedScans[0].result === 'normal' && selectedScans[1].result === 'normal') {
            progressionPercent = 0;
            progressionClass = 'bg-success';
            progressionText = 'No Progression (0%)';
            progressionAlertClass = 'alert-success';
            progressionAlertText = `
                <i class="fas fa-check-circle me-2"></i>
                <strong>Stable condition:</strong> No evidence of disease progression between scans. 
                Continue routine screening as recommended.
            `;
        } else if (selectedScans[0].result === 'normal' && selectedScans[1].result === 'benign') {
            progressionPercent = 30;
            progressionClass = 'bg-warning';
            progressionText = 'Mild Progression (30%)';
            progressionAlertClass = 'alert-warning';
            progressionAlertText = `
                <i class="fas fa-exclamation-circle me-2"></i>
                <strong>Early changes detected:</strong> Development of benign findings requires monitoring. 
                Recommend follow-up imaging in 3-6 months.
            `;
        } else if (selectedScans[0].result === 'normal' && selectedScans[1].result === 'malignant') {
            progressionPercent = 90;
            progressionClass = 'bg-danger';
            progressionText = 'Significant Progression (90%)';
            progressionAlertClass = 'alert-danger';
            progressionAlertText = `
                <i class="fas fa-exclamation-triangle me-2"></i>
                <strong>Rapid disease progression:</strong> Development of malignant findings from previously normal scan. 
                Urgent intervention recommended.
            `;
        } else if (selectedScans[0].result === 'benign' && selectedScans[1].result === 'benign') {
            // Check confidence change
            const confidenceDiff = selectedScans[1].confidence - selectedScans[0].confidence;
            
            if (confidenceDiff > 0.1) {
                progressionPercent = 40;
                progressionClass = 'bg-warning';
                progressionText = 'Mild Progression (40%)';
                progressionAlertClass = 'alert-warning';
                progressionAlertText = `
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <strong>Increasing confidence in benign finding:</strong> While still benign, the increasing confidence 
                    suggests growth or changes in the lesion. Continue monitoring.
                `;
            } else if (confidenceDiff < -0.1) {
                progressionPercent = 20;
                progressionClass = 'bg-success';
                progressionText = 'Possible Regression (20%)';
                progressionAlertClass = 'alert-success';
                progressionAlertText = `
                    <i class="fas fa-check-circle me-2"></i>
                    <strong>Decreasing confidence in benign finding:</strong> The lesion may be showing signs of regression. 
                    Continue monitoring but with positive outlook.
                `;
            } else {
                progressionPercent = 30;
                progressionClass = 'bg-warning';
                progressionText = 'Stable Disease (30%)';
                progressionAlertClass = 'alert-warning';
                progressionAlertText = `
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <strong>Stable benign finding:</strong> No significant change in the benign lesion. 
                    Continue regular monitoring.
                `;
            }
        } else if (selectedScans[0].result === 'benign' && selectedScans[1].result === 'malignant') {
            progressionPercent = 75;
            progressionClass = 'bg-danger';
            progressionText = 'Disease Progression (75%)';
            progressionAlertClass = 'alert-danger';
            progressionAlertText = `
                <i class="fas fa-exclamation-triangle me-2"></i>
                <strong>Malignant transformation:</strong> Previously benign finding now shows malignant characteristics. 
                Prompt intervention required.
            `;
        } else if (selectedScans[0].result === 'benign' && selectedScans[1].result === 'normal') {
            progressionPercent = 0;
            progressionClass = 'bg-success';
            progressionText = 'Complete Regression (0%)';
            progressionAlertClass = 'alert-success';
            progressionAlertText = `
                <i class="fas fa-check-circle me-2"></i>
                <strong>Resolution of benign finding:</strong> Previously identified benign lesion is no longer detectable. 
                Consider routine follow-up.
            `;
        } else if (selectedScans[0].result === 'malignant' && selectedScans[1].result === 'malignant') {
            // Check confidence change
            const confidenceDiff = selectedScans[1].confidence - selectedScans[0].confidence;
            
            if (confidenceDiff > 0.1) {
                progressionPercent = 85;
                progressionClass = 'bg-danger';
                progressionText = 'Disease Progression (85%)';
                progressionAlertClass = 'alert-danger';
                progressionAlertText = `
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Increasing confidence in malignancy:</strong> The malignant finding appears more definitive, 
                    suggesting possible disease progression. Aggressive treatment recommended.
                `;
            } else if (confidenceDiff < -0.1) {
                progressionPercent = 60;
                progressionClass = 'bg-warning';
                progressionText = 'Possible Response (60%)';
                progressionAlertClass = 'alert-warning';
                progressionAlertText = `
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <strong>Decreasing confidence in malignancy:</strong> While still classified as malignant, the decreasing 
                    confidence may indicate early response to treatment. Continue treatment and monitoring.
                `;
            } else {
                progressionPercent = 70;
                progressionClass = 'bg-danger';
                progressionText = 'Stable Disease (70%)';
                progressionAlertClass = 'alert-danger';
                progressionAlertText = `
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Stable malignant finding:</strong> No significant change in the malignant lesion. 
                    Continue treatment as planned.
                `;
            }
        } else if (selectedScans[0].result === 'malignant' && selectedScans[1].result === 'benign') {
            progressionPercent = 40;
            progressionClass = 'bg-warning';
            progressionText = 'Partial Response (40%)';
            progressionAlertClass = 'alert-warning';
            progressionAlertText = `
                <i class="fas fa-exclamation-circle me-2"></i>
                <strong>Downgrading from malignant to benign:</strong> Significant improvement, but not complete resolution. 
                Continue treatment and close monitoring.
            `;
        } else if (selectedScans[0].result === 'malignant' && selectedScans[1].result === 'normal') {
            progressionPercent = 0;
            progressionClass = 'bg-success';
            progressionText = 'Complete Response (0%)';
            progressionAlertClass = 'alert-success';
            progressionAlertText = `
                <i class="fas fa-check-circle me-2"></i>
                <strong>Complete response to treatment:</strong> Previously malignant finding is no longer detectable. 
                Continue follow-up monitoring per oncology guidelines.
            `;
        }
        
        // Update progression bar
        $('#progressionBar').css('width', `${progressionPercent}%`).text(progressionText);
        $('#progressionBar').removeClass('bg-success bg-warning bg-danger bg-secondary').addClass(progressionClass);
        
        // Update progression alert
        $('#progressionAlert').removeClass('alert-success alert-warning alert-danger alert-info').addClass(progressionAlertClass);
        $('#progressionAlert').html(progressionAlertText);
        
        // Treatment response prediction
        let responseLikelihood = '';
        let treatmentConsiderations = '';
        
        // Set response likelihood based on progression
        if (selectedScans[0].result === 'malignant') {
            if (selectedScans[1].result === 'normal') {
                responseLikelihood = '95%';
                treatmentConsiderations = `
                    <ul>
                        <li><strong>Current treatment appears highly effective.</strong> Consider completing the planned treatment course.</li>
                        <li>Implement standard post-treatment surveillance protocol.</li>
                        <li>Monitor for potential recurrence with regular follow-up imaging every 3-6 months for the first two years.</li>
                    </ul>
                `;
            } else if (selectedScans[1].result === 'benign') {
                responseLikelihood = '70%';
                treatmentConsiderations = `
                    <ul>
                        <li><strong>Partial response to current treatment.</strong> Consider continuing the current regimen.</li>
                        <li>Evaluate for potential adjuvant therapy to achieve complete response.</li>
                        <li>Schedule follow-up imaging in 2-3 months to assess further response.</li>
                    </ul>
                `;
            } else {
                // Still malignant
                if (selectedScans[1].confidence < selectedScans[0].confidence) {
                    responseLikelihood = '40%';
                    treatmentConsiderations = `
                        <ul>
                            <li><strong>Limited response to current treatment.</strong> Consider treatment modification.</li>
                            <li>Evaluate for potential resistance mechanisms.</li>
                            <li>Consider additional or alternative treatment modalities.</li>
                            <li>Schedule follow-up imaging in 4-6 weeks to assess response to modified treatment.</li>
                        </ul>
                    `;
                } else if (selectedScans[1].confidence > selectedScans[0].confidence) {
                    responseLikelihood = '10%';
                    treatmentConsiderations = `
                        <ul>
                            <li><strong>Poor response to current treatment.</strong> Significant treatment modification recommended.</li>
                            <li>Consider second-line therapy or clinical trial enrollment.</li>
                            <li>Evaluate for disease progression and potential complications.</li>
                            <li>Schedule urgent follow-up imaging in 2-4 weeks.</li>
                        </ul>
                    `;
                } else {
                    responseLikelihood = '25%';
                    treatmentConsiderations = `
                        <ul>
                            <li><strong>Stable disease with current treatment.</strong> Consider treatment intensification.</li>
                            <li>Evaluate for potential combination therapy approaches.</li>
                            <li>Schedule follow-up imaging in 6-8 weeks to assess response to modified treatment.</li>
                        </ul>
                    `;
                }
            }
        } else if (selectedScans[0].result === 'benign') {
            if (selectedScans[1].result === 'normal') {
                responseLikelihood = '90%';
                treatmentConsiderations = `
                    <ul>
                        <li><strong>Excellent response to current management.</strong> Continue monitoring.</li>
                        <li>Consider routine follow-up in 6-12 months.</li>
                    </ul>
                `;
            } else if (selectedScans[1].result === 'malignant') {
                responseLikelihood = '5%';
                treatmentConsiderations = `
                    <ul>
                        <li><strong>Disease progression despite management.</strong> Immediate intervention required.</li>
                        <li>Consider biopsy for definitive diagnosis if not already performed.</li>
                        <li>Develop comprehensive treatment plan based on staging and patient factors.</li>
                    </ul>
                `;
            } else {
                // Still benign
                if (selectedScans[1].confidence < selectedScans[0].confidence) {
                    responseLikelihood = '75%';
                    treatmentConsiderations = `
                        <ul>
                                                        <li><strong>Positive response to current management.</strong> Continue current approach.</li>
                            <li>Schedule follow-up imaging in 6 months to confirm continued improvement.</li>
                        </ul>
                    `;
                } else if (selectedScans[1].confidence > selectedScans[0].confidence) {
                    responseLikelihood = '60%';
                    treatmentConsiderations = `
                        <ul>
                            <li><strong>Stable benign finding with increased certainty.</strong> Continue monitoring.</li>
                            <li>Consider follow-up imaging in 3-6 months to ensure stability.</li>
                            <li>Evaluate for any changes in size or characteristics.</li>
                        </ul>
                    `;
                } else {
                    responseLikelihood = '65%';
                    treatmentConsiderations = `
                        <ul>
                            <li><strong>Stable benign finding.</strong> Continue current management approach.</li>
                            <li>Schedule routine follow-up imaging in 6 months.</li>
                        </ul>
                    `;
                }
            }
        } else {
            // Started as normal
            if (selectedScans[1].result === 'benign') {
                responseLikelihood = '80%';
                treatmentConsiderations = `
                    <ul>
                        <li><strong>Development of benign finding from normal baseline.</strong> Close monitoring recommended.</li>
                        <li>Consider follow-up imaging in 3-6 months to assess stability.</li>
                        <li>Evaluate risk factors for potential progression.</li>
                    </ul>
                `;
            } else if (selectedScans[1].result === 'malignant') {
                responseLikelihood = '10%';
                treatmentConsiderations = `
                    <ul>
                        <li><strong>Development of malignant finding from normal baseline.</strong> Urgent intervention required.</li>
                        <li>Consider biopsy for definitive diagnosis.</li>
                        <li>Develop comprehensive treatment plan based on staging and patient factors.</li>
                        <li>Evaluate for aggressive disease characteristics given rapid onset.</li>
                    </ul>
                `;
            } else {
                // Still normal
                responseLikelihood = '95%';
                treatmentConsiderations = `
                    <ul>
                        <li><strong>Maintained normal findings.</strong> Continue routine screening.</li>
                        <li>Follow age-appropriate screening guidelines for future imaging.</li>
                    </ul>
                `;
            }
        }
        
        // Update treatment response
        $('#responseLikelihood').text(responseLikelihood);
        $('#treatmentConsiderations').html(treatmentConsiderations);
        
        // Decision support summary
        let decisionSummary = '';
        
        // Generate decision support summary based on scan results
        const timeDiff = selectedScans[1].timestamp - selectedScans[0].timestamp;
        const daysDiff = Math.floor(timeDiff / (60 * 60 * 24));
        
        if (selectedScans[0].result === 'malignant') {
            if (selectedScans[1].result === 'normal') {
                decisionSummary = `
                    <strong>Complete Response to Treatment:</strong> The comparative analysis shows complete resolution of previously malignant findings over a ${daysDiff}-day period. This suggests excellent treatment efficacy.
                    <br><br>
                    <strong>Recommended Actions:</strong>
                    <ul>
                        <li>Complete planned treatment course</li>
                        <li>Implement standard post-treatment surveillance</li>
                        <li>Schedule follow-up imaging in 3 months</li>
                        <li>Consider quality of life assessment and survivorship planning</li>
                    </ul>
                `;
            } else if (selectedScans[1].result === 'benign') {
                decisionSummary = `
                    <strong>Partial Response to Treatment:</strong> The comparative analysis shows downgrading from malignant to benign findings over a ${daysDiff}-day period. This suggests positive but incomplete treatment response.
                    <br><br>
                    <strong>Recommended Actions:</strong>
                    <ul>
                        <li>Continue current treatment regimen</li>
                        <li>Consider adjuvant therapy options</li>
                        <li>Schedule follow-up imaging in 2-3 months</li>
                        <li>Evaluate for residual disease</li>
                    </ul>
                `;
            } else {
                // Still malignant
                if (selectedScans[1].confidence < selectedScans[0].confidence) {
                    decisionSummary = `
                        <strong>Limited Response to Treatment:</strong> The comparative analysis shows persistent malignant findings but with decreased confidence over a ${daysDiff}-day period. This suggests some treatment effect but insufficient response.
                        <br><br>
                        <strong>Recommended Actions:</strong>
                        <ul>
                            <li>Consider treatment modification or intensification</li>
                            <li>Evaluate for treatment resistance</li>
                            <li>Schedule follow-up imaging in 4-6 weeks</li>
                            <li>Consider additional diagnostic studies</li>
                        </ul>
                    `;
                } else if (selectedScans[1].confidence > selectedScans[0].confidence) {
                    decisionSummary = `
                        <strong>Disease Progression Despite Treatment:</strong> The comparative analysis shows persistent malignant findings with increased confidence over a ${daysDiff}-day period. This suggests disease progression despite intervention.
                        <br><br>
                        <strong>Recommended Actions:</strong>
                        <ul>
                            <li>Urgent treatment plan revision</li>
                            <li>Consider second-line therapy or clinical trials</li>
                            <li>Evaluate for complications</li>
                            <li>Schedule urgent follow-up imaging in 2-4 weeks</li>
                        </ul>
                    `;
                } else {
                    decisionSummary = `
                        <strong>Stable Disease:</strong> The comparative analysis shows persistent malignant findings with unchanged confidence over a ${daysDiff}-day period. This suggests stable disease.
                        <br><br>
                        <strong>Recommended Actions:</strong>
                        <ul>
                            <li>Continue monitoring with current treatment</li>
                            <li>Consider treatment intensification if clinically indicated</li>
                            <li>Schedule follow-up imaging in 6-8 weeks</li>
                        </ul>
                    `;
                }
            }
        } else if (selectedScans[0].result === 'benign') {
            if (selectedScans[1].result === 'normal') {
                decisionSummary = `
                    <strong>Resolution of Benign Finding:</strong> The comparative analysis shows resolution of previously benign findings over a ${daysDiff}-day period. This suggests natural regression or effective management.
                    <br><br>
                    <strong>Recommended Actions:</strong>
                    <ul>
                        <li>Return to routine screening schedule</li>
                        <li>Document resolution in patient records</li>
                        <li>No immediate follow-up required beyond standard screening</li>
                    </ul>
                `;
            } else if (selectedScans[1].result === 'malignant') {
                decisionSummary = `
                    <strong>Malignant Transformation:</strong> The comparative analysis shows progression from benign to malignant findings over a ${daysDiff}-day period. This suggests malignant transformation requiring urgent attention.
                    <br><br>
                    <strong>Recommended Actions:</strong>
                    <ul>
                        <li>Urgent referral to specialist</li>
                        <li>Consider biopsy for definitive diagnosis</li>
                        <li>Develop comprehensive treatment plan</li>
                        <li>Evaluate for aggressive disease characteristics</li>
                    </ul>
                `;
            } else {
                // Still benign
                if (selectedScans[1].confidence < selectedScans[0].confidence) {
                    decisionSummary = `
                        <strong>Improving Benign Finding:</strong> The comparative analysis shows persistent benign findings but with decreased confidence over a ${daysDiff}-day period. This suggests potential regression.
                        <br><br>
                        <strong>Recommended Actions:</strong>
                        <ul>
                            <li>Continue current management approach</li>
                            <li>Schedule follow-up imaging in 6 months</li>
                            <li>Document improvement in patient records</li>
                        </ul>
                    `;
                } else if (selectedScans[1].confidence > selectedScans[0].confidence) {
                    decisionSummary = `
                        <strong>Evolving Benign Finding:</strong> The comparative analysis shows persistent benign findings with increased confidence over a ${daysDiff}-day period. This suggests evolution of the benign lesion.
                        <br><br>
                        <strong>Recommended Actions:</strong>
                        <ul>
                            <li>Continue monitoring</li>
                            <li>Schedule follow-up imaging in 3-6 months</li>
                            <li>Consider additional characterization if clinically indicated</li>
                        </ul>
                    `;
                } else {
                    decisionSummary = `
                        <strong>Stable Benign Finding:</strong> The comparative analysis shows persistent benign findings with unchanged confidence over a ${daysDiff}-day period. This suggests stability.
                        <br><br>
                        <strong>Recommended Actions:</strong>
                        <ul>
                            <li>Continue routine monitoring</li>
                            <li>Schedule follow-up imaging in 6-12 months</li>
                        </ul>
                    `;
                }
            }
        } else {
            // Started as normal
            if (selectedScans[1].result === 'benign') {
                decisionSummary = `
                    <strong>Development of Benign Finding:</strong> The comparative analysis shows progression from normal to benign findings over a ${daysDiff}-day period. This suggests development of a non-malignant lesion.
                    <br><br>
                    <strong>Recommended Actions:</strong>
                    <ul>
                        <li>Implement monitoring protocol</li>
                        <li>Schedule follow-up imaging in 3-6 months</li>
                        <li>Evaluate risk factors for potential progression</li>
                    </ul>
                `;
            } else if (selectedScans[1].result === 'malignant') {
                decisionSummary = `
                    <strong>Development of Malignant Finding:</strong> The comparative analysis shows progression from normal to malignant findings over a ${daysDiff}-day period. This suggests rapid disease development requiring urgent attention.
                    <br><br>
                    <strong>Recommended Actions:</strong>
                    <ul>
                        <li>Urgent referral to specialist</li>
                        <li>Consider biopsy for definitive diagnosis</li>
                        <li>Develop comprehensive treatment plan</li>
                        <li>Evaluate for aggressive disease characteristics given rapid onset</li>
                    </ul>
                `;
            } else {
                // Still normal
                decisionSummary = `
                    <strong>Maintained Normal Findings:</strong> The comparative analysis shows persistent normal findings over a ${daysDiff}-day period. This suggests continued health.
                    <br><br>
                    <strong>Recommended Actions:</strong>
                    <ul>
                        <li>Continue routine screening per guidelines</li>
                        <li>No additional follow-up required beyond standard screening</li>
                    </ul>
                `;
            }
        }
        
        // Update decision support summary
        $('#decisionSupportSummary').html(decisionSummary);
    }
    
    // Print comparison
    $('#printComparisonBtn').on('click', function() {
        window.print();
    });
    
    // Save comparison
    $('#saveComparisonBtn').on('click', function() {
        const title = $('#comparisonTitle').val() || 'Comparative Analysis ' + new Date().toLocaleString();
        const description = $('#comparisonDescription').val() || '';
        const notes = $('#comparisonNotes').val() || '';
        const predictionIds = selectedScans.map(scan => scan.id).join(',');
        
        // Show loading state
        $(this).prop('disabled', true);
        $(this).html('<i class="fas fa-spinner fa-spin me-1"></i> Saving...');
        
        // Save comparison
        $.ajax({
            url: 'save_comparison.php',
            type: 'POST',
            data: {
                title: title,
                description: description,
                prediction_ids: predictionIds,
                comparison_notes: notes
            },
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    alert('Comparison analysis saved successfully!');
                } else {
                    alert('Error: ' + response.message);
                }
                
                // Reset button
                $('#saveComparisonBtn').prop('disabled', false);
                $('#saveComparisonBtn').html('<i class="fas fa-save me-1"></i> Save Analysis');
            },
            error: function() {
                alert('Error saving comparison analysis.');
                
                // Reset button
                $('#saveComparisonBtn').prop('disabled', false);
                $('#saveComparisonBtn').html('<i class="fas fa-save me-1"></i> Save Analysis');
            }
        });
    });
});
</script>
