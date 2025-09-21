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
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
$doctor = $result->fetch_assoc();

// Get doctor settings
$stmt = $conn->prepare("SELECT * FROM doctor_settings WHERE doctor_id = ?");
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
$settings = $result->fetch_assoc();

// Get doctor statistics
$stmt = $conn->prepare("SELECT COUNT(*) as total_predictions FROM predictions WHERE doctor_id = ?");
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
$total_predictions = $result->fetch_assoc()['total_predictions'];

$stmt = $conn->prepare("SELECT COUNT(*) as malignant_cases FROM predictions WHERE doctor_id = ? AND prediction_result = 'malignant'");
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
$malignant_cases = $result->fetch_assoc()['malignant_cases'];

$stmt = $conn->prepare("SELECT COUNT(*) as benign_cases FROM predictions WHERE doctor_id = ? AND prediction_result = 'benign'");
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
$benign_cases = $result->fetch_assoc()['benign_cases'];

$stmt = $conn->prepare("SELECT COUNT(*) as normal_cases FROM predictions WHERE doctor_id = ? AND prediction_result = 'normal'");
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
$normal_cases = $result->fetch_assoc()['normal_cases'];

// Get recent activity
$stmt = $conn->prepare("
    SELECT * FROM predictions 
    WHERE doctor_id = ? 
    ORDER BY created_at DESC 
    LIMIT 5
");
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$recent_activity = $stmt->get_result();

// Calculate account age
$account_created = new DateTime($doctor['created_at']);
$now = new DateTime();
$account_age = $account_created->diff($now);
$account_age_text = '';

if ($account_age->y > 0) {
    $account_age_text .= $account_age->y . ' year' . ($account_age->y > 1 ? 's' : '') . ' ';
}
if ($account_age->m > 0) {
    $account_age_text .= $account_age->m . ' month' . ($account_age->m > 1 ? 's' : '') . ' ';
}
if ($account_age->d > 0) {
    $account_age_text .= $account_age->d . ' day' . ($account_age->d > 1 ? 's' : '');
}
?>

<div class="page-header">
    <h1 class="page-title">My Profile</h1>
</div>

<div class="row">
    <!-- Profile Overview -->
    <div class="col-lg-4 mb-4">
        <div class="card h-100">
            <div class="card-body text-center">
                <div class="mb-4">
                    <div class="avatar-circle mx-auto">
                        <?php echo strtoupper(substr($doctor['name'], 0, 1)); ?>
                    </div>
                </div>
                <h4 class="mb-1"><?php echo htmlspecialchars($doctor['name']); ?></h4>
                <p class="text-muted mb-3"><?php echo ucfirst($doctor['role']); ?></p>
                
                <div class="d-flex justify-content-center mb-4">
                    <button class="btn btn-primary me-2" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                        <i class="fas fa-edit me-2"></i> Edit Profile
                    </button>
                    <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#changePasswordModal">
                        <i class="fas fa-key me-2"></i> Change Password
                    </button>
                </div>
                
                <hr>
                
                <div class="text-start">
                    <div class="mb-3">
                        <label class="text-muted mb-1">Email</label>
                        <p class="mb-0"><?php echo htmlspecialchars($doctor['email']); ?></p>
                    </div>
                    <div class="mb-3">
                        <label class="text-muted mb-1">Account Created</label>
                        <p class="mb-0"><?php echo date('F d, Y', strtotime($doctor['created_at'])); ?></p>
                    </div>
                    <div class="mb-3">
                        <label class="text-muted mb-1">Account Age</label>
                        <p class="mb-0"><?php echo $account_age_text; ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Statistics -->
    <div class="col-lg-8 mb-4">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="mb-0">Your Statistics</h5>
            </div>
            <div class="card-body">
                <div class="row mb-4">
                    <div class="col-md-3 col-6 mb-3">
                        <div class="p-3 bg-light rounded text-center">
                            <h2 class="mb-1"><?php echo $total_predictions; ?></h2>
                            <p class="text-muted mb-0">Total Predictions</p>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-3">
                        <div class="p-3 bg-light rounded text-center">
                            <h2 class="mb-1"><?php echo $malignant_cases; ?></h2>
                            <p class="text-muted mb-0">Malignant</p>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-3">
                        <div class="p-3 bg-light rounded text-center">
                            <h2 class="mb-1"><?php echo $benign_cases; ?></h2>
                            <p class="text-muted mb-0">Benign</p>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-3">
                        <div class="p-3 bg-light rounded text-center">
                            <h2 class="mb-1"><?php echo $normal_cases; ?></h2>
                            <p class="text-muted mb-0">Normal</p>
                        </div>
                    </div>
                </div>
                
                <h6 class="mb-3">Prediction Distribution</h6>
                <div class="mb-4">
                    <canvas id="predictionDistributionChart" height="200"></canvas>
                </div>
                
                <h6 class="mb-3">Recent Activity</h6>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Patient</th>
                                <th>Scan Type</th>
                                <th>Result</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($recent_activity->num_rows > 0): ?>
                                <?php while ($activity = $recent_activity->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($activity['patient_name']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $activity['scan_type'] === 'lung' ? 'primary' : 'info'; ?>">
                                                <?php echo ucfirst($activity['scan_type']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge-result <?php echo $activity['prediction_result']; ?>">
                                                <?php echo ucfirst($activity['prediction_result']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($activity['created_at'])); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center">No recent activity</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Preferences -->
    <div class="col-12 mb-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Preferences</h5>
                <button class="btn btn-sm btn-outline-primary" id="savePreferencesBtn">
                    <i class="fas fa-save me-2"></i> Save Changes
                </button>
            </div>
            <div class="card-body">
                <form id="preferencesForm">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Dashboard Layout</label>
                            <select class="form-select" id="dashboardLayout" name="dashboardLayout">
                                <option value="default" <?php echo (!isset($settings['dashboard_layout']) || $settings['dashboard_layout'] === 'default') ? 'selected' : ''; ?>>Default</option>
                                <option value="compact" <?php echo (isset($settings['dashboard_layout']) && $settings['dashboard_layout'] === 'compact') ? 'selected' : ''; ?>>Compact</option>
                                <option value="expanded" <?php echo (isset($settings['dashboard_layout']) && $settings['dashboard_layout'] === 'expanded') ? 'selected' : ''; ?>>Expanded</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Notification Preferences</label>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="emailNotifications" name="emailNotifications" <?php echo (isset($settings['notification_preferences']) && strpos($settings['notification_preferences'], 'email') !== false) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="emailNotifications">
                                    Email Notifications
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="systemNotifications" name="systemNotifications" <?php echo (isset($settings['notification_preferences']) && strpos($settings['notification_preferences'], 'system') !== false) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="systemNotifications">
                                    System Notifications
                                </label>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Edit Profile Modal -->
<div class="modal fade" id="editProfileModal" tabindex="-1" aria-labelledby="editProfileModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editProfileModalLabel">Edit Profile</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="editProfileForm">
                    <div class="mb-3">
                        <label for="editName" class="form-label">Full Name</label>
                        <input type="text" class="form-control" id="editName" name="name" value="<?php echo htmlspecialchars($doctor['name']); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="editEmail" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="editEmail" name="email" value="<?php echo htmlspecialchars($doctor['email']); ?>" required>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveProfileBtn">
                    <i class="fas fa-save me-2"></i> Save Changes
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Change Password Modal -->
<div class="modal fade" id="changePasswordModal" tabindex="-1" aria-labelledby="changePasswordModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="changePasswordModalLabel">Change Password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="changePasswordForm">
                    <div class="mb-3">
                        <label for="currentPassword" class="form-label">Current Password</label>
                        <input type="password" class="form-control" id="currentPassword" name="currentPassword" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="newPassword" class="form-label">New Password</label>
                        <input type="password" class="form-control" id="newPassword" name="newPassword" required minlength="8">
                        <div class="form-text">Password must be at least 8 characters long.</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="confirmNewPassword" class="form-label">Confirm New Password</label>
                        <input type="password" class="form-control" id="confirmNewPassword" name="confirmNewPassword" required minlength="8">
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="changePasswordBtn">
                    <i class="fas fa-key me-2"></i> Change Password
                </button>
            </div>
        </div>
    </div>
</div>

<style>
.avatar-circle {
    width: 100px;
    height: 100px;
    background-color: var(--primary-color);
    border-radius: 50%;
    color: white;
    font-size: 2.5rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    justify-content: center;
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
</style>

<script>
$(document).ready(function() {
    // Initialize chart
    const ctx = document.getElementById('predictionDistributionChart').getContext('2d');
    const predictionDistributionChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Malignant', 'Benign', 'Normal'],
            datasets: [{
                data: [
                    <?php echo $malignant_cases; ?>,
                    <?php echo $benign_cases; ?>,
                    <?php echo $normal_cases; ?>
                ],
                backgroundColor: [
                    '#f87171',
                    '#2ec4b6',
                    '#4f8cff'
                ],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
    
    // Save profile changes
    $('#saveProfileBtn').on('click', function() {
        // Validate form
        if (!$('#editProfileForm')[0].checkValidity()) {
            $('#editProfileForm')[0].reportValidity();
            return;
        }
        
        // Show loading state
        $(this).prop('disabled', true);
        $(this).html('<i class="fas fa-spinner fa-spin me-2"></i> Saving...');
        
        // Get form data
        const formData = {
            name: $('#editName').val(),
            email: $('#editEmail').val()
        };
        
        // Submit form
        $.ajax({
            url: 'processes/update_profile.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    // Close modal
                    $('#editProfileModal').modal('hide');
                    
                    // Show success message
                    showAlert('success', 'Profile updated successfully!');
                    
                    // Reload page after a short delay
                    setTimeout(function() {
                        location.reload();
                    }, 1500);
                } else {
                    // Show error message
                    showAlert('danger', response.message);
                    
                    // Reset button
                    $('#saveProfileBtn').prop('disabled', false);
                    $('#saveProfileBtn').html('<i class="fas fa-save me-2"></i> Save Changes');
                }
            },
            error: function() {
                // Show error message
                showAlert('danger', 'An error occurred while updating your profile.');
                
                // Reset button
                $('#saveProfileBtn').prop('disabled', false);
                $('#saveProfileBtn').html('<i class="fas fa-save me-2"></i> Save Changes');
            }
        });
    });
    
    // Change password
    $('#changePasswordBtn').on('click', function() {
        // Validate form
        if (!$('#changePasswordForm')[0].checkValidity()) {
            $('#changePasswordForm')[0].reportValidity();
            return;
        }
        
        // Check if passwords match
        const newPassword = $('#newPassword').val();
        const confirmNewPassword = $('#confirmNewPassword').val();
        
        if (newPassword !== confirmNewPassword) {
            showAlert('danger', 'New passwords do not match.');
            return;
        }
        
        // Show loading state
        $(this).prop('disabled', true);
        $(this).html('<i class="fas fa-spinner fa-spin me-2"></i> Changing...');
        
        // Get form data
        const formData = {
            currentPassword: $('#currentPassword').val(),
            newPassword: newPassword
        };
        
        // Submit form
        $.ajax({
            url: 'processes/change_password.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    // Close modal
                    $('#changePasswordModal').modal('hide');
                    
                    // Show success message
                    showAlert('success', 'Password changed successfully!');
                    
                    // Reset form
                    $('#changePasswordForm')[0].reset();
                } else {
                    // Show error message
                    showAlert('danger', response.message);
                }
                
                // Reset button
                $('#changePasswordBtn').prop('disabled', false);
                $('#changePasswordBtn').html('<i class="fas fa-key me-2"></i> Change Password');
            },
            error: function() {
                // Show error message
                showAlert('danger', 'An error occurred while changing your password.');
                
                // Reset button
                $('#changePasswordBtn').prop('disabled', false);
                $('#changePasswordBtn').html('<i class="fas fa-key me-2"></i> Change Password');
            }
        });
    });
    
    // Save preferences
    $('#savePreferencesBtn').on('click', function() {
        // Show loading state
        $(this).prop('disabled', true);
        $(this).html('<i class="fas fa-spinner fa-spin me-2"></i> Saving...');
        
        // Get form data
        const dashboardLayout = $('#dashboardLayout').val();
        const emailNotifications = $('#emailNotifications').is(':checked');
        const systemNotifications = $('#systemNotifications').is(':checked');
        
        const notificationPreferences = [];
        if (emailNotifications) notificationPreferences.push('email');
        if (systemNotifications) notificationPreferences.push('system');
        
        const formData = {
            dashboardLayout: dashboardLayout,
            notificationPreferences: notificationPreferences.join(',')
        };
        
        // Submit form
        $.ajax({
            url: 'processes/update_preferences.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    // Show success message
                    showAlert('success', 'Preferences saved successfully!');
                } else {
                    // Show error message
                    showAlert('danger', response.message);
                }
                
                // Reset button
                $('#savePreferencesBtn').prop('disabled', false);
                $('#savePreferencesBtn').html('<i class="fas fa-save me-2"></i> Save Changes');
            },
            error: function() {
                // Show error message
                showAlert('danger', 'An error occurred while saving your preferences.');
                
                // Reset button
                $('#savePreferencesBtn').prop('disabled', false);
                $('#savePreferencesBtn').html('<i class="fas fa-save me-2"></i> Save Changes');
            }
        });
    });
    
    // Function to show alerts
    function showAlert(type, message) {
        const alertHtml = `
            <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        `;
        
        // Insert alert before the first element in the main content
        $('.page-header').after(alertHtml);
        
        // Auto-dismiss after 5 seconds
        setTimeout(function() {
            $('.alert').alert('close');
        }, 5000);
    }
});
</script>
