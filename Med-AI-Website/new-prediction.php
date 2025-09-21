<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is a doctor
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
    header("Location: login.php");
    exit;
}

$doctor_id = $_SESSION['user_id'];
$api_url = "http://localhost:5000"; // Update with your actual API URL
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Prediction - Medical AI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #4A6FDC;
            --secondary: #6C757D;
            --success: #198754;
            --danger: #DC3545;
            --warning: #FFC107;
            --info: #0DCAF0;
            --light: #F8F9FA;
            --dark: #212529;
        }
        
        body {
            background-color: #F5F7FB;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .page-header {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            margin-bottom: 1.5rem;
        }
        
        .prediction-form, .prediction-result {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            margin-bottom: 2rem;
        }
        
        .prediction-form-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .prediction-form-title {
            color: var(--primary);
            font-weight: 700;
        }
        
        .prediction-form-description {
            color: var(--secondary);
            font-size: 1.1rem;
        }
        
        #imageUploadArea {
            border: 2px dashed #DEE2E6;
            border-radius: 8px;
            transition: all 0.3s;
        }
        
        #imageUploadArea:hover {
            border-color: var(--primary);
            background-color: #F8F9FF;
        }
        
        .prediction-result {
            display: none;
        }
        
        .prediction-result-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #DEE2E6;
        }
        
        .prediction-result-summary {
            display: flex;
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .prediction-result-image {
            width: 300px;
            height: 300px;
            object-fit: contain;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        
        .prediction-result-details {
            flex: 1;
        }
        
        .prediction-result-diagnosis {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 1rem;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            display: inline-block;
        }
        
        .prediction-result-diagnosis.benign {
            background-color: #D1E7DD;
            color: #0F5132;
        }
        
        .prediction-result-diagnosis.malignant {
            background-color: #F8D7DA;
            color: #842029;
        }
        
        .prediction-result-diagnosis.normal {
            background-color: #CFF4FC;
            color: #055160;
        }
        
        .prediction-result-confidence {
            display: flex;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        
        .prediction-result-confidence-bar {
            width: 200px;
            height: 10px;
            background-color: #E9ECEF;
            border-radius: 5px;
            overflow: hidden;
        }
        
        .prediction-result-confidence-fill {
            height: 100%;
            border-radius: 5px;
            transition: width 0.5s;
        }
        
        .prediction-result-confidence-fill.high {
            background-color: var(--success);
        }
        
        .prediction-result-confidence-fill.medium {
            background-color: var(--warning);
        }
        
        .prediction-result-confidence-fill.low {
            background-color: var(--danger);
        }
        
        .prediction-result-probabilities {
            margin-bottom: 1.5rem;
        }
        
        .probability-item {
            display: flex;
            align-items: center;
            margin-bottom: 0.5rem;
        }
        
        .probability-label {
            width: 80px;
            font-weight: 600;
        }
        
        .probability-bar {
            width: 200px;
            height: 8px;
            background-color: #E9ECEF;
            border-radius: 4px;
            overflow: hidden;
            margin: 0 1rem;
        }
        
        .probability-bar-fill {
            height: 100%;
            transition: width 0.5s;
        }
        
        .probability-bar-fill.benign {
            background-color: var(--success);
        }
        
        .probability-bar-fill.malignant {
            background-color: var(--danger);
        }
        
        .probability-bar-fill.normal {
            background-color: var(--info);
        }
        
        .probability-value {
            width: 60px;
            text-align: right;
            font-weight: 600;
        }
        
        .clinical-insights {
            border-top: 1px solid #DEE2E6;
            padding-top: 1.5rem;
        }
        
        .clinical-insights-title {
            color: var(--primary);
            margin-bottom: 1.5rem;
        }
        
        .clinical-insight-item {
            margin-bottom: 1.5rem;
        }
        
        .clinical-insight-label {
            font-weight: 600;
            color: var(--secondary);
            margin-bottom: 0.5rem;
        }
        
        .clinical-insight-value {
            color: var(--dark);
        }
        
        .clinical-insight-list {
            padding-left: 1.5rem;
            margin-bottom: 0;
        }
        
        .clinical-insight-list li {
            margin-bottom: 0.25rem;
        }
        
        .auto-fill-highlight {
            background-color: rgba(74, 111, 220, 0.1) !important;
            transition: background-color 0.5s;
        }
        
        @media (max-width: 992px) {
            .prediction-result-summary {
                flex-direction: column;
            }
            
            .prediction-result-image {
                width: 100%;
                height: auto;
                max-height: 300px;
            }
        }
    </style>
</head>
<body>
    <div class="container py-4">
        <div class="page-header">
            <h1 class="page-title">New Prediction</h1>
            <div class="page-actions">
                <a href="#" class="btn btn-outline-primary" data-page="dashboard">
                    <i class="fas fa-arrow-left me-2"></i> Back to Dashboard
                </a>
            </div>
        </div>

        <div class="prediction-form">
            <div class="prediction-form-header">
                <h2 class="prediction-form-title">Cancer Detection Analysis</h2>
                <p class="prediction-form-description">Upload a scan image to analyze for cancer detection using our advanced AI models.</p>
            </div>
            
            <form id="predictionForm" enctype="multipart/form-data">
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="scanType" class="form-label">Scan Type</label>
                            <select class="form-select" id="scanType" name="scanType" required>
                                <option value="" selected disabled>Select scan type</option>
                                <option value="lung">Lung Cancer</option>
                                <option value="breast">Breast Cancer</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="patientId" class="form-label">Patient ID</label>
                            <input type="text" class="form-control" id="patientId" name="patientId" placeholder="Enter patient ID" required>
                            <div id="patientIdHelp" class="form-text">If this patient exists in our system, we'll auto-fill their information.</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="patientName" class="form-label">Patient Name</label>
                            <input type="text" class="form-control" id="patientName" name="patientName" placeholder="Enter patient name" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="patientAge" class="form-label">Patient Age</label>
                                    <input type="number" class="form-control" id="patientAge" name="patientAge" placeholder="Age" min="1" max="120">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="patientGender" class="form-label">Patient Gender</label>
                                    <select class="form-select" id="patientGender" name="patientGender" required>
                                        <option value="" selected disabled>Select gender</option>
                                        <option value="male">Male</option>
                                        <option value="female">Female</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="scanImage" class="form-label">Upload Scan Image</label>
                            <div class="card">
                                <div class="card-body text-center p-4" id="imageUploadArea">
                                    <i class="fas fa-cloud-upload-alt fa-3x mb-3 text-muted"></i>
                                    <p class="mb-2">Drag and drop your image here or click to browse</p>
                                    <p class="small text-muted mb-3">Supported formats: JPG, PNG, DICOM</p>
                                    <input type="file" class="form-control d-none" id="scanImage" name="scanImage" accept="image/*" required>
                                    <button type="button" class="btn btn-outline-primary" id="browseButton">
                                        <i class="fas fa-folder-open me-2"></i> Browse Files
                                    </button>
                                </div>
                                <div class="card-body p-0 d-none" id="imagePreviewArea">
                                    <img src="" alt="Scan Preview" id="imagePreview" class="img-fluid w-100">
                                    <div class="d-flex justify-content-between p-3">
                                        <span id="imageFileName" class="text-muted small"></span>
                                        <button type="button" class="btn btn-sm btn-outline-danger" id="removeImage">
                                            <i class="fas fa-times me-1"></i> Remove
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="clinicalNotes" class="form-label">Clinical Notes</label>
                            <textarea class="form-control" id="clinicalNotes" name="clinicalNotes" rows="4" placeholder="Enter any relevant clinical information"></textarea>
                        </div>
                    </div>
                </div>
                
                <div class="d-flex justify-content-end">
                    <button type="button" class="btn btn-outline-secondary me-2" id="resetForm">
                        <i class="fas fa-undo me-2"></i> Reset
                    </button>
                    <button type="submit" class="btn btn-primary" id="analyzeButton">
                        <i class="fas fa-microscope me-2"></i> Analyze Image
                        <span class="spinner-border spinner-border-sm ms-2 d-none" id="analyzeSpinner" role="status" aria-hidden="true"></span>
                    </button>
                </div>
            </form>
        </div>

        <div class="prediction-result" id="predictionResult">
            <div class="prediction-result-header">
                <h2 class="prediction-result-title">Analysis Results</h2>
                <button type="button" class="btn btn-sm btn-outline-primary" id="saveResultButton">
                    <i class="fas fa-save me-1"></i> Save Results
                </button>
            </div>
            
            <div class="prediction-result-summary">
                <img src="" alt="Analyzed Scan" id="resultImage" class="prediction-result-image">
                
                <div class="prediction-result-details">
                    <div class="prediction-result-diagnosis" id="resultDiagnosis"></div>
                    
                    <div class="prediction-result-confidence mb-3">
                        <span>Confidence:</span>
                        <div class="prediction-result-confidence-bar ms-2">
                            <div class="prediction-result-confidence-fill" id="confidenceFill"></div>
                        </div>
                        <span id="confidenceValue" class="ms-2"></span>
                    </div>
                    
                    <div class="prediction-result-probabilities">
                        <div class="probability-item">
                            <span class="probability-label">Benign</span>
                            <div class="probability-bar">
                                <div class="probability-bar-fill benign" id="benignProbability"></div>
                            </div>
                            <span class="probability-value" id="benignValue"></span>
                        </div>
                        
                        <div class="probability-item">
                            <span class="probability-label">Malignant</span>
                            <div class="probability-bar">
                                <div class="probability-bar-fill malignant" id="malignantProbability"></div>
                            </div>
                            <span class="probability-value" id="malignantValue"></span>
                        </div>
                        
                        <div class="probability-item">
                            <span class="probability-label">Normal</span>
                            <div class="probability-bar">
                                <div class="probability-bar-fill normal" id="normalProbability"></div>
                            </div>
                            <span class="probability-value" id="normalValue"></span>
                        </div>
                    </div>
                    
                    <div class="alert alert-primary" id="processingTime">
                        <i class="fas fa-clock me-2"></i> Processing time: <span id="processingTimeValue"></span>
                    </div>
                </div>
            </div>
            
            <div class="clinical-insights">
                <h3 class="clinical-insights-title">Clinical Insights</h3>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="clinical-insight-item">
                            <div class="clinical-insight-label">Recommendation</div>
                            <div class="clinical-insight-value" id="recommendationValue"></div>
                        </div>
                        
                        <div class="clinical-insight-item">
                            <div class="clinical-insight-label">Follow-up</div>
                            <div class="clinical-insight-value" id="followUpValue"></div>
                        </div>
                        
                        <div class="clinical-insight-item">
                            <div class="clinical-insight-label">Confidence Assessment</div>
                            <div class="clinical-insight-value" id="confidenceAssessmentValue"></div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="clinical-insight-item">
                            <div class="clinical-insight-label">Risk Factors</div>
                            <ul class="clinical-insight-list" id="riskFactorsList"></ul>
                        </div>
                        
                        <div class="clinical-insight-item">
                            <div class="clinical-insight-label">Differential Considerations</div>
                            <ul class="clinical-insight-list" id="differentialList"></ul>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="d-flex justify-content-end mt-4">
                <button type="button" class="btn btn-outline-primary me-2" id="printResultButton">
                    <i class="fas fa-print me-2"></i> Print Report
                </button>
                <button type="button" class="btn btn-primary" id="newAnalysisButton">
                    <i class="fas fa-plus-circle me-2"></i> New Analysis
                </button>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    $(document).ready(function() {
        // Image upload handling
        $('#browseButton').on('click', function() {
            $('#scanImage').click();
        });
        
        $('#scanImage').on('change', function(e) {
            if (e.target.files.length > 0) {
                const file = e.target.files[0];
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    $('#imagePreview').attr('src', e.target.result);
                    $('#imageFileName').text(file.name);
                    $('#imageUploadArea').addClass('d-none');
                    $('#imagePreviewArea').removeClass('d-none');
                };
                
                reader.readAsDataURL(file);
            }
        });
        
        $('#removeImage').on('click', function() {
            $('#scanImage').val('');
            $('#imagePreview').attr('src', '');
            $('#imageFileName').text('');
            $('#imageUploadArea').removeClass('d-none');
            $('#imagePreviewArea').addClass('d-none');
        });
        
        // Reset form
        $('#resetForm').on('click', function() {
            $('#predictionForm')[0].reset();
            $('#removeImage').click();
            $('#predictionResult').hide();
            // Clear any patient existence notifications
            $('#patientExistsNotification').remove();
            // Clear auto-filled field styling
            $('.auto-fill-highlight').removeClass('auto-fill-highlight');
        });
        
        // Patient ID check with debounce
        let patientCheckTimeout;
        $('#patientId').on('input', function() {
            const patientId = $(this).val().trim();
            
            // Clear previous timeout
            clearTimeout(patientCheckTimeout);
            
            // Set new timeout with debounce (500ms)
            patientCheckTimeout = setTimeout(function() {
                if (patientId.length > 0) {
                    checkPatientExists(patientId);
                }
            }, 500);
        });
        
        function checkPatientExists(patientId) {
            $.ajax({
                url: 'processes/check_patient.php',
                type: 'POST',
                data: { patient_id: patientId },
                success: function(response) {
                    if (response.status === 'success' && response.exists) {
                        // Show notification that patient exists
                        showPatientExistsNotification();
                        
                        // Auto-fill form fields with existing data
                        $('#patientName').val(response.data.patient_name).addClass('auto-fill-highlight');
                        $('#patientAge').val(response.data.patient_age).addClass('auto-fill-highlight');
                        $('#patientGender').val(response.data.patient_gender).addClass('auto-fill-highlight');
                        $('#scanType').val(response.data.scan_type).addClass('auto-fill-highlight');
                        
                        // Remove highlight after 3 seconds
                        setTimeout(function() {
                            $('.auto-fill-highlight').removeClass('auto-fill-highlight');
                        }, 3000);
                    } else if (response.status === 'success' && !response.exists) {
                        // Patient doesn't exist, clear fields if they were previously auto-filled
                        clearAutoFilledFields();
                    }
                },
                error: function() {
                    console.error('Error checking patient existence');
                }
            });
        }
        
        function showPatientExistsNotification() {
            // Remove any existing notification
            $('#patientExistsNotification').remove();
            
            // Create and show notification
            const notification = $('<div class="alert alert-info mt-2" id="patientExistsNotification">' +
                '<i class="fas fa-info-circle me-2"></i>' +
                'Patient ID already exists in your records. Fields have been auto-filled.' +
                '</div>');
            
            $('#patientId').after(notification);
            
            // Auto-hide after 5 seconds
            setTimeout(function() {
                notification.fadeOut(500, function() {
                    $(this).remove();
                });
            }, 5000);
        }
        
        function clearAutoFilledFields() {
            // Clear fields if patient doesn't exist
            $('#patientName').val('');
            $('#patientAge').val('');
            $('#patientGender').val('');
            $('#scanType').val('');
        }
        
        // Form submission
        $('#predictionForm').on('submit', function(e) {
            e.preventDefault();
            
            // Validate form
            if (!this.checkValidity()) {
                e.stopPropagation();
                $(this).addClass('was-validated');
                return;
            }
            
            // Show loading state
            $('#analyzeButton').prop('disabled', true);
            $('#analyzeSpinner').removeClass('d-none');
            
            // Prepare form data
            const formData = new FormData();
            formData.append('image', $('#scanImage')[0].files[0]);
            formData.append('patient_age', $('#patientAge').val());
            formData.append('patient_gender', $('#patientGender').val());
            formData.append('clinical_notes', $('#clinicalNotes').val());
            
            // Get the model type
            const modelType = $('#scanType').val();
            
            // Call the API
            $.ajax({
                url: '<?php echo $api_url; ?>/predict?model=' + modelType,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    displayResults(response);
                },
                error: function(xhr) {
                    // Reset loading state
                    $('#analyzeButton').prop('disabled', false);
                    $('#analyzeSpinner').addClass('d-none');
                    
                    // Show error
                    alert('An error occurred while processing your request. Please try again.');
                    console.error(xhr);
                }
            });
        });
        
        // Display results
        function displayResults(response) {
            // Reset loading state
            $('#analyzeButton').prop('disabled', false);
            $('#analyzeSpinner').addClass('d-none');
            
            // Set result image
            $('#resultImage').attr('src', $('#imagePreview').attr('src'));
            
            // Set diagnosis
            $('#resultDiagnosis').text(response.prediction.toUpperCase());
            $('#resultDiagnosis').removeClass('benign malignant normal').addClass(response.prediction);
            
            // Set confidence
            const confidenceValue = parseFloat(response.raw_confidence) * 100;
            $('#confidenceValue').text(response.confidence);
            $('#confidenceFill').css('width', confidenceValue + '%');
            
            if (confidenceValue >= 90) {
                $('#confidenceFill').removeClass('medium low').addClass('high');
            } else if (confidenceValue >= 70) {
                $('#confidenceFill').removeClass('high low').addClass('medium');
            } else {
                $('#confidenceFill').removeClass('high medium').addClass('low');
            }
            
            // Set probabilities
            const benignProb = parseFloat(response.raw_probabilities.benign) * 100;
            const malignantProb = parseFloat(response.raw_probabilities.malignant) * 100;
            const normalProb = parseFloat(response.raw_probabilities.normal) * 100;
            
            $('#benignProbability').css('width', benignProb + '%');
            $('#malignantProbability').css('width', malignantProb + '%');
            $('#normalProbability').css('width', normalProb + '%');
            
            $('#benignValue').text(response.probabilities.benign);
            $('#malignantValue').text(response.probabilities.malignant);
            $('#normalValue').text(response.probabilities.normal);
            
            // Set processing time
            $('#processingTimeValue').text(response.processing_time_ms + ' ms');
            
            // Set clinical insights
            $('#recommendationValue').text(response.clinical_insights.recommendation);
            $('#followUpValue').text(response.clinical_insights.follow_up);
            $('#confidenceAssessmentValue').text(response.clinical_insights.confidence_assessment);
            
            // Set risk factors
            $('#riskFactorsList').empty();
            if (response.clinical_insights.risk_factors && response.clinical_insights.risk_factors.length > 0) {
                response.clinical_insights.risk_factors.forEach(factor => {
                    $('#riskFactorsList').append(`<li>${factor}</li>`);
                });
            } else {
                $('#riskFactorsList').append('<li>No specific risk factors identified</li>');
            }
            
            // Set differential considerations
            $('#differentialList').empty();
            if (response.clinical_insights.differential_considerations && response.clinical_insights.differential_considerations.length > 0) {
                response.clinical_insights.differential_considerations.forEach(item => {
                    $('#differentialList').append(`<li>${item}</li>`);
                });
            } else {
                $('#differentialList').append('<li>No specific differential considerations identified</li>');
            }
            
            // Show results
            $('#predictionResult').fadeIn();
            
            // Scroll to results
            $('html, body').animate({
                scrollTop: $('#predictionResult').offset().top - 20
            }, 500);
        }
        
        // Save results
        $('#saveResultButton').on('click', function() {
            // Show loading state
            $(this).prop('disabled', true);
            $(this).html('<i class="fas fa-spinner fa-spin me-1"></i> Saving...');
            
            // Get the image data from the preview
            const imageData = $('#imagePreview').attr('src');
            
            // Get form data
            const formData = {
                doctor_id: <?php echo $doctor_id; ?>,
                patient_id: $('#patientId').val(),
                patient_name: $('#patientName').val(),
                patient_age: $('#patientAge').val(),
                patient_gender: $('#patientGender').val(),
                scan_type: $('#scanType').val(),
                prediction_result: $('#resultDiagnosis').text().toLowerCase(),
                confidence_score: parseFloat($('#confidenceValue').text().replace('%', '')) / 100,
                clinical_notes: $('#clinicalNotes').val(),
                image_data: imageData // Send the base64 image data
            };
            
            // Save to database
            $.ajax({
                url: 'processes/save_prediction.php',
                type: 'POST',
                data: formData,
                success: function(response) {
                    // Reset button state
                    $('#saveResultButton').prop('disabled', false);
                    $('#saveResultButton').html('<i class="fas fa-save me-1"></i> Save Results');
                    
                    if (response.status === 'success') {
                        alert('Prediction saved successfully!');
                        
                        // Update the comparison tool to use the saved image path if available
                        if (response.image_path) {
                            console.log('Image saved at: ' + response.image_path);
                        }
                    } else {
                        alert('Error: ' + response.message);
                    }
                },
                error: function() {
                    // Reset button state
                    $('#saveResultButton').prop('disabled', false);
                    $('#saveResultButton').html('<i class="fas fa-save me-1"></i> Save Results');
                    
                    alert('An error occurred while saving the prediction.');
                }
            });
        });

        // Print results
        $('#printResultButton').on('click', function() {
            window.print();
        });
        
        // New analysis
        $('#newAnalysisButton').on('click', function() {
            $('#resetForm').click();
            $('html, body').animate({
                scrollTop: 0
            }, 500);
        });
    });
    </script>
</body>
</html>