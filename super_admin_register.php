<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RollCall - Super Admin Registration</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="icon" href="favicon.png" type="image/png">
    <link rel="stylesheet" href="public/css/super-admin-register.css">
</head>
<body>
    <div class="registration-wrapper">
        <div class="registration-card">
            <div class="registration-header">
                <h2><img src="favicon.png" alt="Logo" style="height: 32px; vertical-align: middle; margin-right: 10px; border-radius: 6px;"> Super Admin Setup</h2>
                <p>Create your administrator account</p>
            </div>

            <div class="registration-content">
                <!-- Welcome Message -->
                <div class="welcome-message">
                    <h4>Welcome to RollCall</h4>
                    <p>Enter your details below to create your Super Admin account. This account will have full access to manage all schools and users on the platform.</p>
                </div>

                <div id="mainError" class="alert alert-danger" style="display: none;"></div>
                <div id="mainSuccess" class="alert alert-success" style="display: none;"></div>

                <!-- Registration Form -->
                <form id="registrationForm" onsubmit="handleRegistration(event)">
                    <div class="form-row">
                        <div class="form-group">
                            <label>First Name</label>
                            <input type="text" name="first_name" class="form-control" placeholder="Your first name" required>
                        </div>
                        <div class="form-group">
                            <label>Last Name</label>
                            <input type="text" name="last_name" class="form-control" placeholder="Your last name" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" class="form-control" placeholder="you@example.com" required>
                        <small class="note-text">Only authorized emails can register as Super Admin</small>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Password</label>
                            <div class="input-group">
                                <input type="password" name="password" id="passwordField" class="form-control" placeholder="Create a strong password" required>
                                <i class="bi bi-eye password-toggle" onclick="togglePassword('passwordField', this)"></i>
                            </div>
                            <div class="password-requirements">
                                <p>At least 6 characters</p>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Confirm Password</label>
                            <div class="input-group">
                                <input type="password" name="confirm_password" id="confirmPassField" class="form-control" placeholder="Confirm your password" required>
                                <i class="bi bi-eye password-toggle" onclick="togglePassword('confirmPassField', this)"></i>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <div class="checkbox-group">
                            <input type="checkbox" id="termsCheck" required>
                            <label for="termsCheck">I agree to the platform terms and conditions</label>
                        </div>
                    </div>

                    <button type="submit" class="btn-primary" id="registerBtn">
                        <span id="btnText"><i class="bi bi-person-plus"></i> Create Account</span>
                        <span id="btnLoading" style="display: none;"><i class="bi bi-arrow-repeat spin"></i> Creating...</span>
                    </button>
                </form>

                <!-- Success Section -->
                <div id="successSection" style="display: none;">
                    <div class="alert alert-success">
                        <h5><i class="bi bi-check-circle-fill"></i> Account Created!</h5>
                        <p style="margin-bottom: 0; margin-top: 8px;">Your Super Admin account has been set up successfully. You can now log in to access the dashboard.</p>
                    </div>
                    <a href="auth.php" class="btn-primary" style="display: block; text-align: center; text-decoration: none;">
                        <i class="bi bi-box-arrow-in-right"></i> Proceed to Login
                    </a>
                </div>

                <div class="back-link">
                    <a href="auth.php"><i class="bi bi-arrow-left"></i> Already have an account? Sign in</a>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/super-admin-register.js"></script>
    <script>
        function togglePassword(fieldId, icon) {
            const field = document.getElementById(fieldId);
            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        }

        async function handleRegistration(e) {
            e.preventDefault();
            
            const form = e.target;
            const formData = new FormData(form);
            const submitBtn = document.getElementById('registerBtn');
            const btnText = document.getElementById('btnText');
            const btnLoading = document.getElementById('btnLoading');
            const mainError = document.getElementById('mainError');
            const mainSuccess = document.getElementById('mainSuccess');
            
            // Reset messages
            mainError.style.display = 'none';
            mainSuccess.style.display = 'none';
            
            // Validate passwords match
            const password = formData.get('password');
            const confirmPassword = formData.get('confirm_password');
            
            if (password !== confirmPassword) {
                mainError.textContent = 'Passwords do not match. Please try again.';
                mainError.style.display = 'block';
                return;
            }
            
            if (password.length < 6) {
                mainError.textContent = 'Password must be at least 6 characters long.';
                mainError.style.display = 'block';
                return;
            }
            
            // Disable button during submission
            submitBtn.disabled = true;
            btnText.style.display = 'none';
            btnLoading.style.display = 'inline';
            
            try {
                const response = await fetch('api/super_admin_register.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    mainSuccess.textContent = result.message || 'Registration successful!';
                    mainSuccess.style.display = 'block';
                    form.style.display = 'none';
                    document.getElementById('successSection').style.display = 'block';
                } else {
                    mainError.textContent = result.message || 'Registration failed. Please try again.';
                    mainError.style.display = 'block';
                }
            } catch (error) {
                mainError.textContent = 'An error occurred. Please check your connection and try again.';
                mainError.style.display = 'block';
            } finally {
                submitBtn.disabled = false;
                btnText.style.display = 'inline';
                btnLoading.style.display = 'none';
            }
        }
    </script>
    <style>
        .spin {
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            100% { transform: rotate(360deg); }
        }
    </style>
</body>
</html>
