<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    switch ($_SESSION['role']) {
        case 'admin':
            header("Location: admin_dashboard.php");
            break;
        case 'doctor':
            header("Location: doctor_dashboard.php");
            break;
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Cancer Prediction System</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <style>
        :root {
            --primary-color: #4f8cff;
            --primary-dark: #3a75e0;
            --secondary-color: #6c757d;
            --success-color: #2ec4b6;
            --danger-color: #f87171;
            --warning-color: #fbbf24;
            --light-color: #f8fafc;
            --dark-color: #1e293b;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
            color: var(--dark-color);
        }
        
        .register-container {
            width: 100%;
            max-width: 1000px;
            display: flex;
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
            border-radius: 20px;
            overflow: hidden;
            background-color: white;
        }
        
        .register-image {
            flex: 1;
            background: linear-gradient(135deg, rgba(79,140,255,0.9), rgba(58,117,224,0.9)), url('assets/img/medical-bg.jpg');
            background-size: cover;
            background-position: center;
            padding: 3rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            color: white;
        }
        
        .register-image-content {
            max-width: 400px;
        }
        
        .register-form {
            flex: 1;
            padding: 3rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .register-logo {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: white;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .register-logo i {
            font-size: 1.75rem;
        }
        
        .register-tagline {
            font-size: 1.1rem;
            margin-bottom: 2rem;
            opacity: 0.9;
        }
        
        .register-features {
            margin-top: auto;
        }
        
        .register-feature {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .register-feature i {
            font-size: 1.25rem;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: rgba(255,255,255,0.2);
            border-radius: 50%;
        }
        
        .form-title {
            font-size: 1.75rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--dark-color);
        }
        
        .form-subtitle {
            color: var(--secondary-color);
            margin-bottom: 2rem;
        }
        
        .form-floating {
            margin-bottom: 1.5rem;
        }
        
        .form-floating label {
            color: var(--secondary-color);
        }
        
        .form-control {
            border-radius: 10px;
            padding: 0.75rem 1rem;
            height: calc(3.5rem + 2px);
            border: 1px solid #e2e8f0;
            font-size: 1rem;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(79,140,255,0.15);
        }
        
        .password-field {
            position: relative;
        }
        
        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: var(--secondary-color);
            z-index: 10;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            border-radius: 10px;
            padding: 0.75rem 1.5rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover, .btn-primary:focus {
            background-color: var(--primary-dark);
            border-color: var(--primary-dark);
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(79,140,255,0.2);
        }
        
        .alert {
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            display: none;
        }
        
        .alert-danger {
            background-color: rgba(248, 113, 113, 0.1);
            border-color: rgba(248, 113, 113, 0.2);
            color: var(--danger-color);
        }
        
        .login-link {
            text-align: center;
            margin-top: 2rem;
            color: var(--secondary-color);
            font-size: 0.95rem;
        }
        
        .login-link a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s ease;
        }
        
        .login-link a:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }
        
        .register-footer {
            text-align: center;
            margin-top: 2rem;
            font-size: 0.85rem;
            color: var(--secondary-color);
        }
        
        /* Animation */
        .register-container {
            animation: fadeIn 0.8s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Responsive */
        @media (max-width: 992px) {
            .register-container {
                flex-direction: column;
                max-width: 600px;
            }
            
            .register-image {
                padding: 2rem;
            }
            
            .register-form {
                padding: 2rem;
            }
        }
        
        @media (max-width: 576px) {
            .register-image {
                padding: 1.5rem;
            }
            
            .register-form {
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-image d-none d-lg-flex">
            <div>
                <div class="register-logo">
                    <i class="fas fa-microscope"></i> MedAI
                </div>
                <div class="register-tagline">
                    Advanced cancer prediction system for medical professionals
                </div>
            </div>
            <div class="register-features">
                <div class="register-feature">
                    <i class="fas fa-chart-line"></i>
                    <div>Accurate cancer prediction using AI</div>
                </div>
                <div class="register-feature">
                    <i class="fas fa-exchange-alt"></i>
                    <div>Compare and analyze scan results</div>
                </div>
                <div class="register-feature">
                    <i class="fas fa-lock"></i>
                    <div>Secure and confidential analysis</div>
                </div>
            </div>
        </div>
        <div class="register-form">
            <div class="d-flex d-lg-none align-items-center mb-4">
                <div class="register-logo" style="color: var(--primary-color);">
                    <i class="fas fa-microscope"></i> MedAI
                </div>
            </div>
            
            <h2 class="form-title">Create an Account</h2>
            <p class="form-subtitle">Register to access the cancer prediction system</p>
            
            <div class="alert alert-danger" id="registerError" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i>
                <span id="errorMessage"></span>
            </div>
            
            <form id="registerForm">
                <div class="form-floating">
                    <input type="text" class="form-control" id="name" name="name" placeholder="Full Name" required>
                    <label for="name">Full Name</label>
                </div>
                
                <div class="form-floating">
                    <input type="email" class="form-control" id="email" name="email" placeholder="name@example.com" required>
                    <label for="email">Email address</label>
                </div>
                
                <div class="form-floating password-field">
                    <input type="password" class="form-control" id="password" name="password" placeholder="Password" required minlength="8">
                    <label for="password">Password</label>
                    <span class="password-toggle" id="passwordToggle">
                        <i class="far fa-eye"></i>
                    </span>
                </div>
                
                <div class="form-floating password-field">
                    <input type="password" class="form-control" id="confirmPassword" name="confirmPassword" placeholder="Confirm Password" required minlength="8">
                    <label for="confirmPassword">Confirm Password</label>
                    <span class="password-toggle" id="confirmPasswordToggle">
                        <i class="far fa-eye"></i>
                    </span>
                </div>
                
                <div class="form-floating mb-3">
                    <select class="form-select" id="role" name="role" required>
                        <option value="" selected disabled>Select role</option>
                        <option value="doctor">Doctor</option>
                        <option value="admin">Administrator</option>
                    </select>
                    <label for="role">Role</label>
                </div>
                
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="termsCheck" name="termsCheck" required>
                    <label class="form-check-label" for="termsCheck">
                        I agree to the <a href="#" data-bs-toggle="modal" data-bs-target="#termsModal">Terms of Service</a> and <a href="#" data-bs-toggle="modal" data-bs-target="#privacyModal">Privacy Policy</a>
                    </label>
                </div>
                
                <button type="submit" class="btn btn-primary w-100 py-3">
                    <span id="registerBtnText">Create Account</span>
                    <span id="registerSpinner" class="spinner-border spinner-border-sm ms-2 d-none" role="status" aria-hidden="true"></span>
                </button>
                
                <div class="login-link">
                    Already have an account? <a href="login.php">Sign In</a>
                </div>
            </form>
            
            <div class="register-footer">
                &copy; <?php echo date('Y'); ?> MedAI Cancer Prediction System. All rights reserved.
            </div>
        </div>
    </div>
    
    <!-- Terms of Service Modal -->
    <div class="modal fade" id="termsModal" tabindex="-1" aria-labelledby="termsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="termsModalLabel">Terms of Service</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <h5>1. Acceptance of Terms</h5>
                    <p>By accessing and using the MedAI Cancer Prediction System, you agree to be bound by these Terms of Service.</p>
                    
                    <h5>2. Medical Disclaimer</h5>
                    <p>The MedAI Cancer Prediction System is designed to be used by qualified medical professionals only. The system provides analytical support but does not replace professional medical judgment. All medical decisions should be made by qualified healthcare providers.</p>
                    
                    <h5>3. User Accounts</h5>
                    <p>You are responsible for maintaining the confidentiality of your account credentials and for all activities that occur under your account. You agree to notify us immediately of any unauthorized use of your account.</p>
                    
                    <h5>4. Data Usage</h5>
                    <p>You agree to use the system in compliance with all applicable laws and regulations, including patient privacy laws. You are responsible for obtaining appropriate patient consent for using the system.</p>
                    
                    <h5>5. Limitation of Liability</h5>
                    <p>The MedAI Cancer Prediction System is provided "as is" without warranties of any kind. In no event shall we be liable for any damages arising out of the use or inability to use the system.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">I Understand</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Privacy Policy Modal -->
    <div class="modal fade" id="privacyModal" tabindex="-1" aria-labelledby="privacyModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="privacyModalLabel">Privacy Policy</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <h5>1. Information Collection</h5>
                    <p>We collect information you provide when registering for an account, including your name, email address, and professional role.</p>
                    
                    <h5>2. Patient Data</h5>
                    <p>The system does not store patient records. Any patient data uploaded for analysis is processed temporarily and not permanently stored in our databases.</p>
                    
                    <h5>3. Data Security</h5>
                    <p>We implement appropriate security measures to protect against unauthorized access to or unauthorized alteration, disclosure, or destruction of data.</p>
                    
                    <h5>4. Usage Data</h5>
                    <p>We may collect anonymous usage statistics to improve the system's performance and accuracy.</p>
                    
                    <h5>5. Cookies</h5>
                    <p>We use cookies to enhance your experience on our site. You can set your browser to refuse all or some browser cookies, but this may limit your ability to use the system.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">I Understand</button>
                </div>
            </div>
        </div>
    </div>

    <!-- jQuery and Bootstrap JS -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    $(document).ready(function() {
        // Password visibility toggle
        $('#passwordToggle').click(function() {
            const passwordField = $('#password');
            const passwordIcon = $(this).find('i');
            
            if (passwordField.attr('type') === 'password') {
                passwordField.attr('type', 'text');
                passwordIcon.removeClass('fa-eye').addClass('fa-eye-slash');
            } else {
                passwordField.attr('type', 'password');
                passwordIcon.removeClass('fa-eye-slash').addClass('fa-eye');
            }
        });
        
        $('#confirmPasswordToggle').click(function() {
            const confirmPasswordField = $('#confirmPassword');
            const confirmPasswordIcon = $(this).find('i');
            
            if (confirmPasswordField.attr('type') === 'password') {
                confirmPasswordField.attr('type', 'text');
                confirmPasswordIcon.removeClass('fa-eye').addClass('fa-eye-slash');
            } else {
                confirmPasswordField.attr('type', 'password');
                confirmPasswordIcon.removeClass('fa-eye-slash').addClass('fa-eye');
            }
        });
        
        // Form submission
        $('#registerForm').submit(function(e) {
            e.preventDefault();
            
            // Show loading state
            $('#registerBtnText').text('Creating Account...');
            $('#registerSpinner').removeClass('d-none');
            $('#registerError').hide();
            
            // Basic client-side validation
            var name = $('#name').val().trim();
            var email = $('#email').val().trim();
            var password = $('#password').val().trim();
            var confirmPassword = $('#confirmPassword').val().trim();
            var role = $('#role').val();
            var termsCheck = $('#termsCheck').is(':checked');

            if (name === '' || email === '' || password === '' || confirmPassword === '' || role === null) {
                showError('Please fill in all fields.');
                return;
            }

            if (!validateEmail(email)) {
                showError('Please enter a valid email address.');
                return;
            }

            if (password.length < 8) {
                showError('Password must be at least 8 characters long.');
                return;
            }

            if (password !== confirmPassword) {
                showError('Passwords do not match.');
                return;
            }

            if (!termsCheck) {
                showError('You must agree to the Terms of Service and Privacy Policy.');
                return;
            }

            $.ajax({
                url: 'processes/process_register.php',
                type: 'POST',
                data: $(this).serialize(),
                dataType: 'json',
                success: function(response) {
                    if (response.status === 'success') {
                        // Add success animation before redirect
                        $('#registerBtnText').text('Success!');
                        $('#registerSpinner').addClass('d-none');
                        $('.btn-primary').addClass('btn-success').removeClass('btn-primary');
                        
                        setTimeout(function() {
                            window.location.href = response.redirect;
                        }, 1000);
                    } else {
                        showError(response.message);
                    }
                },
                error: function(xhr) {
                    try {
                        const response = JSON.parse(xhr.responseText);
                        showError(response.message || 'An error occurred while processing your request.');
                    } catch (e) {
                        showError('An error occurred while processing your request.');
                    }
                }
            });
        });
        
        function showError(message) {
            $('#errorMessage').text(message);
            $('#registerError').fadeIn();
            $('#registerBtnText').text('Create Account');
            $('#registerSpinner').addClass('d-none');
        }

        function validateEmail(email) {
            var re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return re.test(email);
        }
    });
    </script>
</body>
</html>
