<?php
session_start();
require_once 'config/database.php';
require_once 'config/otp_handler.php';
require_once 'vendor/autoload.php';

$tab = $_GET['tab'] ?? 'login_admin';
if ($tab === 'login') $tab = 'login_admin';
$error = '';
$success = '';

// Handle logout FIRST to avoid session redirects
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_unset();
    session_destroy();
    header('Location: auth.php');
    exit;
}

// Check if already logged in - Only redirect if no specific tab is being requested
if (isset($_SESSION['user_id']) && !isset($_GET['tab'])) {
    $role = $_SESSION['user']['role'] ?? 'admin';
    header('Location: ' . ($role === 'admin' ? 'dashboard.php' : 'teacher_dashboard.php'));
    exit;
}
// Check if in 2FA flow
if (isset($_SESSION['unverified_user_id']) && !isset($_GET['action'])) {
    header('Location: verify_2fa.php');
    exit;
}

$otpHandler = new OTPHandler($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'login') {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role_target = $_POST['role_target'] ?? 'admin';
        
        if (!$email || !$password) {
            $error = 'All fields are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? AND role = ?");
            $stmt->bind_param('ss', $email, $role_target);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            
            if ($user && password_verify($password, $user['password_hash'])) {
                // CLEAR EXISTING SESSION for a fresh authentication flow
                session_unset();
                if (session_status() === PHP_SESSION_ACTIVE) session_regenerate_id(true);

                $_SESSION['unverified_user_id'] = $user['id'];
                $res = $otpHandler->generateAndSend((int)$user['id']);
                $_SESSION['auth_message'] = $res['message'] ?? '';
                
                header('Location: verify_2fa.php');
                exit;
            } else { 
                $error = 'Invalid institutional credentials for the requested role.'; 
            }
        }
        $tab = $role_target === 'admin' ? 'login_admin' : 'login_faculty';
    }

    if ($_POST['action'] === 'register') {
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $school_name = trim($_POST['school_name'] ?? '');
        $motto = trim($_POST['motto'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $system_type = $_POST['system_type'] ?? '';
        $region = $_POST['region'] ?? '';
        $logo_path = null;

        // Server-side email validation
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (isset($_FILES['school_logo']) && $_FILES['school_logo']['error'] == 0) {
            $ext = pathinfo($_FILES['school_logo']['name'], PATHINFO_EXTENSION);
            $logo_path = 'uploads/logos/' . uniqid() . '.' . $ext;
            if (!is_dir('uploads/logos')) mkdir('uploads/logos', 0777, true);
            move_uploaded_file($_FILES['school_logo']['tmp_name'], $logo_path);
        }

        if (!$first_name || !$email || !$password || !$school_name || !$motto || !$location || !$system_type || !$region || !$logo_path) {
            $error = 'All fields including school motto, location, and logo are required.';
        } elseif (!isset($_POST['terms_agree'])) {
            $error = 'You must agree to the Institutional Terms of Service to register.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be 8+ characters.';
        } else {
            $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $check->bind_param('s', $email);
            $check->execute();
            if ($check->get_result()->num_rows > 0) {
                $error = 'This email address is already registered to another institution.';
            } else {
                $conn->begin_transaction();
                try {
                    $stmt = $conn->prepare("INSERT INTO schools (name, motto, location, education_type, region, logo_path) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->bind_param('ssssss', $school_name, $motto, $location, $system_type, $region, $logo_path);
                    $stmt->execute();
                    $school_id = $conn->insert_id;
                    
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $us = $conn->prepare("INSERT INTO users (first_name, last_name, email, password_hash, role, school_id, created_at) VALUES (?, ?, ?, ?, 'admin', ?, NOW())");
                    $us->bind_param('ssssi', $first_name, $last_name, $email, $hash, $school_id);
                    $us->execute();
                    $user_id = $conn->insert_id;
                    
                    $conn->commit();

                    // CLEAR EXISTING SESSION for a fresh authentication flow
                    session_unset();
                    if (session_status() === PHP_SESSION_ACTIVE) session_regenerate_id(true);

                    $_SESSION['unverified_user_id'] = $user_id;
                    $res = $otpHandler->generateAndSend((int)$user_id);
                    $_SESSION['auth_message'] = $res['message'] ?? '';

                    header('Location: verify_2fa.php');
                    exit;
                } catch (Exception $e) {
                    $conn->rollback();
                    $error = 'Registration failed: ' . $e->getMessage();
                }
            }
        }
    }
    if ($_POST['action'] === 'request_reset') {
        $email = trim($_POST['email'] ?? '');
        $role_target = $_POST['role_target'] ?? 'admin';
        
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND role = ?");
        $stmt->bind_param('ss', $email, $role_target);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        
        if ($user) {
            $code = sprintf("%06d", mt_rand(1, 999999));
            $expiry = date('Y-m-d H:i:s', strtotime('+15 minutes'));
            
            $stmt = $conn->prepare("UPDATE users SET reset_token = ?, reset_token_expiry = ? WHERE id = ?");
            $stmt->bind_param('ssi', $code, $expiry, $user['id']);
            $stmt->execute();
            
            // High-Fidelity SMTP Dispatch via PHPMailer
            require_once 'vendor/autoload.php';
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host       = $_ENV['SMTP_HOST'] ?? 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = $_ENV['SMTP_USER'] ?? '';
                $mail->Password   = $_ENV['SMTP_PASS'] ?? '';
                $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = (int)($_ENV['SMTP_PORT'] ?? 587);

                $mail->setFrom($_ENV['SMTP_FROM'] ?? $_ENV['SMTP_USER'] ?? 'noreply@rollcall.cm', 'RollCall Security');
                $mail->addAddress($email, $user['first_name'] ?? 'Staff member');

                $mail->isHTML(true);
                $mail->Subject = 'RollCall Security - Recovery Code';
                $mail->Body    = "
                <div style='font-family: \"Segoe UI\", Tahoma, sans-serif; max-width: 600px; margin: 0 auto; padding: 40px; border: 1px solid #e2e8f0; border-radius: 16px; background-color: #ffffff;'>
                    <div style='text-align: center; margin-bottom: 30px;'>
                        <div style='display: inline-block; background-color: #3b82f6; color: white; padding: 12px; border-radius: 12px; font-weight: bold; font-size: 20px;'>RollCall</div>
                    </div>
                    <h2 style='color: #0f172a; text-align: center;'>Access Recovery</h2>
                    <p style='color: #475569; text-align: center;'>A password reset request requires a security code for verification.</p>
                    <div style='background-color: #f8fafc; padding: 30px; text-align: center; border-radius: 12px; margin: 30px 0; border: 1px dashed #cbd5e1;'>
                        <p style='color: #64748b; text-transform: uppercase; font-size: 11px; font-weight: bold; letter-spacing: 2px; margin-bottom: 15px;'>Your Recovery Code</p>
                        <h1 style='margin: 0; color: #1e40af; letter-spacing: 8px; font-size: 42px; font-family: monospace;'>$code</h1>
                    </div>
                    <p style='color: #94a3b8; text-align: center; font-size: 13px;'>Valid for 15 minutes. If you did not request this, please secure your institutional credentials immediately.</p>
                </div>";

                $mail->send();
                $_SESSION['recovery_email'] = $email;
                $_SESSION['recovery_role'] = $role_target;
                header('Location: auth.php?tab=verify_recovery');
                exit;
            } catch (Exception $e) {
                // Keep the security code active in the database, but allow manual verification in Dev if SMTP fails
                error_log("Recovery Mail Error: " . $mail->ErrorInfo);
                $_SESSION['temp_recovery_code'] = $code; // Dev fallback
                $_SESSION['recovery_email'] = $email;
                $_SESSION['recovery_role'] = $role_target;
                header('Location: auth.php?tab=verify_recovery&msg=dispatch_pending');
                exit;
            }
        } else {
            $error = "No active institution account found with that email.";
        }
        $tab = 'forgot_password';
    }

    if ($_POST['action'] === 'verify_recovery_code') {
        $code = trim($_POST['code'] ?? '');
        $email = $_SESSION['recovery_email'] ?? '';
        $role = $_SESSION['recovery_role'] ?? '';
        
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND role = ? AND reset_token = ? AND reset_token_expiry > NOW()");
        $stmt->bind_param('sss', $email, $role, $code);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        
        if ($user) {
            $_SESSION['recovery_verified_id'] = $user['id'];
            header('Location: auth.php?tab=reset_password');
            exit;
        } else {
            $error = "Invalid or expired security code.";
            $tab = 'verify_recovery';
        }
    }

    if ($_POST['action'] === 'reset_password') {
        $user_id = $_SESSION['recovery_verified_id'] ?? 0;
        $new_password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        if (!$user_id) {
            $error = "Session expired. Please request a new recovery code.";
            $tab = 'forgot_password';
        } elseif ($new_password !== $confirm_password) {
            $error = "Passwords do not match.";
            $tab = 'reset_password';
        } elseif (strlen($new_password) < 8) {
            $error = "Password must be at least 8 characters.";
            $tab = 'reset_password';
        } else {
            $hash = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password_hash = ?, reset_token = NULL, reset_token_expiry = NULL WHERE id = ?");
            $stmt->bind_param('si', $hash, $user_id);
            $stmt->execute();
            
            unset($_SESSION['recovery_email'], $_SESSION['recovery_role'], $_SESSION['recovery_verified_id']);
            $success = "Security credentials updated. You may now authenticate.";
            $tab = 'login_admin';
        }
    }
}

$regions = [
    "Adamaoua"   => "Adamawa (Adamaoua)",
    "Centre"     => "Centre",
    "East"       => "East",
    "Far North"  => "Far North",
    "Littoral"   => "Littoral",
    "North"      => "North",
    "North West" => "North West",
    "West"       => "West",
    "South"      => "South",
    "South West" => "South West"
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RollCall | Institutional Authentication Portal</title>
    <link rel="icon" href="favicon.png" type="image/png">
    <link rel="shortcut icon" href="favicon.png" type="image/png">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="public/css/auth.css">
    <style>
         /* Google Translate Widget Styling */
         #google_translate_element {
            margin-bottom: 2rem;
        }
        .goog-te-gadget-simple {
            background-color: rgba(255, 255, 255, 0.1) !important;
            border: 1px solid rgba(255,255,255,0.2) !important;
            padding: 8px 12px !important;
            border-radius: 10px !important;
            font-size: 0.8rem !important;
            font-family: inherit !important;
            display: flex !important;
            align-items: center !important;
            gap: 8px !important;
            width: fit-content;
        }
        .goog-te-gadget-simple span {
            color: rgba(255,255,255,0.85) !important;
        }
        .goog-te-gadget-simple img {
            display: none !important;
        }
    </style>
</head>
<body>
    <div class="auth-wrapper">
        <aside class="auth-sidebar">
            <div class="sidebar-logo">
                <img src="favicon.png" alt="RollCall Logo">
                RollCall
            </div>
            
            <div class="sidebar-content">
                <h2>Governance begins with precision.</h2>
                <p>Welcome to the RollCall Institutional Portal. Securely authenticate to manage your school's QR-based attendance ecosystem.</p>
                
                <div class="mt-5 d-flex flex-column gap-3">
                    <div class="d-flex align-items-center gap-3" style="opacity: 0.9;">
                        <i class="bi bi-check-circle-fill" style="color: #2563eb; font-size: 1.1rem;"></i>
                        <span style="font-weight: 500;">Secure Biometric Identity Sync</span>
                    </div>
                    <div class="d-flex align-items-center gap-3" style="opacity: 0.9;">
                        <i class="bi bi-check-circle-fill" style="color: #2563eb; font-size: 1.1rem;"></i>
                        <span style="font-weight: 500;">One-Click Academic Reporting</span>
                    </div>
                    <div class="d-flex align-items-center gap-3" style="opacity: 0.9;">
                        <i class="bi bi-check-circle-fill" style="color: #2563eb; font-size: 1.1rem;"></i>
                        <span style="font-weight: 500;">Institutional Attendance Hub</span>
                    </div>
                </div>
            </div>
        </aside>

        <main class="auth-main">
            <div class="auth-tabs d-flex">
                <a href="?tab=login_admin" class="auth-tab flex-fill text-center <?= $tab === 'login_admin' ? 'active' : '' ?>">Admin Login</a>
                <a href="?tab=login_faculty" class="auth-tab flex-fill text-center <?= $tab === 'login_faculty' ? 'active' : '' ?>">Teacher Login</a>
                <a href="?tab=register" class="auth-tab flex-fill text-center <?= $tab === 'register' ? 'active' : '' ?>">Register School</a>
            </div>

            <?php if ($success): ?>
                <div class="alert mb-4" style="background:#f0fdf4; border:1px solid #dcfce7; color:#166534; padding:1.25rem; border-radius:1rem; font-size:0.875rem; display:flex; align-items:center; gap:0.75rem;">
                    <i class="bi bi-check-circle-fill"></i>
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert mb-4" style="background:#fef2f2; border:1px solid #fee2e2; color:#b91c1c; padding:1.25rem; border-radius:1rem; font-size:0.875rem; display:flex; align-items:center; gap:0.75rem;">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if ($tab === 'login_admin' || $tab === 'login_faculty'): ?>
                <form action="auth.php" method="POST" style="max-width: 480px; margin: auto 0;">
                    <input type="hidden" name="action" value="login">
                    <input type="hidden" name="role_target" value="<?= $tab === 'login_admin' ? 'admin' : 'teacher' ?>">
                    
                    <div class="form-group mb-4">
                        <label class="form-label"><?= $tab === 'login_admin' ? 'Administrative' : 'Teacher' ?> Email Address</label>
                        <input type="email" name="email" class="form-control" required placeholder="name@school.cm">
                    </div>
                    <div class="form-group mb-5">
                        <label class="form-label">Secure Password</label>
                        <div class="password-input-wrapper">
                            <input type="password" name="password" id="login_pw" class="form-control" required placeholder="••••••••">
                            <button type="button" class="password-toggle-btn" data-target="login_pw">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <div class="text-end mt-2">
                            <a href="?tab=forgot_password&role=<?= $tab === 'login_admin' ? 'admin' : 'teacher' ?>" class="small text-primary text-decoration-none fw-bold">Forgot Password?</a>
                        </div>
                    </div>
                    <button type="submit" class="btn-submit w-100">
                        Launch Dashboard
                        <i class="bi bi-arrow-right"></i>
                    </button>

                    <div class="text-center small text-secondary mt-5 pt-3">
                        <i class="bi bi-shield-check text-success me-1"></i> Enterprise-Grade 256-bit Encryption Active
                    </div>
                </form>
            <?php elseif ($tab === 'forgot_password'): ?>
                <form action="auth.php" method="POST" style="max-width: 480px; margin: auto 0;">
                    <input type="hidden" name="action" value="request_reset">
                    <h3 class="fw-bold text-navy mb-3">Recover Access</h3>
                    <p class="text-secondary small mb-4">Enter your institutional email below. We'll send security instructions to reset your account credentials.</p>
                    
                    <div class="form-group mb-4">
                        <label class="form-label">Account Role</label>
                        <select name="role_target" class="form-select" required>
                            <option value="admin" <?= (isset($_GET['role']) && $_GET['role'] === 'admin') ? 'selected' : '' ?>>Institution Administrator</option>
                            <option value="teacher" <?= (isset($_GET['role']) && $_GET['role'] === 'teacher') ? 'selected' : '' ?>>Teacher / Faculty Staff</option>
                        </select>
                    </div>

                    <div class="form-group mb-4">
                        <label class="form-label">Registered Email Address</label>
                        <input type="email" name="email" class="form-control" required placeholder="name@school.cm">
                    </div>

                    <button type="submit" class="btn-submit w-100">
                        Dispatch Recovery Code
                        <i class="bi bi-shield-lock-fill"></i>
                    </button>
                    
                    <div class="text-center mt-4">
                        <a href="auth.php" class="text-secondary small text-decoration-none"><i class="bi bi-arrow-left"></i> Return to Login</a>
                    </div>
                </form>
            <?php elseif ($tab === 'verify_recovery'): ?>
                <form action="auth.php" method="POST" style="max-width: 480px; margin: auto 0;">
                    <input type="hidden" name="action" value="verify_recovery_code">
                    <h3 class="fw-bold text-navy mb-3">Security Verification</h3>
                    <p class="text-secondary small mb-4">A 6-digit security code was dispatched to **<?= htmlspecialchars($_SESSION['recovery_email'] ?? 'your email') ?>**. Please enter it below to proceed.</p>
                    
                    <div class="form-group mb-4">
                        <label class="form-label">6-Digit Recovery Code</label>
                        <input type="text" name="code" class="form-control text-center" style="font-size: 1.5rem; letter-spacing: 0.5rem; font-weight: 800;" maxlength="6" required placeholder="000000">
                    </div>

                    <button type="submit" class="btn-submit w-100">
                        Verify Code
                        <i class="bi bi-shield-check-fill"></i>
                    </button>
                    
                    <div class="text-center mt-4">
                        <a href="?tab=forgot_password" class="text-secondary small text-decoration-none"><i class="bi bi-arrow-left"></i> Request New Code</a>
                    </div>
                </form>
            <?php elseif ($tab === 'reset_password'): ?>
                <form action="auth.php" method="POST" style="max-width: 480px; margin: auto 0;">
                    <input type="hidden" name="action" value="reset_password">
                    
                    <h3 class="fw-bold text-navy mb-3">Set New Password</h3>
                    <p class="text-secondary small mb-4">Your identity has been verified. Please establish a new secure password for your institutional account.</p>
                    
                    <div class="form-group mb-4">
                        <label class="form-label">New Secure Password</label>
                        <input type="password" name="password" id="new_pw" class="form-control" required placeholder="••••••••">
                    </div>
                    <div class="form-group mb-5">
                        <label class="form-label">Confirm New Password</label>
                        <input type="password" name="confirm_password" id="conf_pw" class="form-control" required placeholder="••••••••">
                    </div>
                    <button type="submit" class="btn-submit w-100">
                        Update Credentials
                        <i class="bi bi-shield-lock-fill"></i>
                    </button>
                </form>
            <?php elseif ($tab === 'register'): ?>
                <form action="auth.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="register">
                    
                    <div class="auth-scroll-area">
                        <div class="form-grid">
                            <div class="form-section-title mt-0">Primary Administrator</div>
                        <div class="form-group">
                            <label class="form-label">First Name</label>
                            <input type="text" name="first_name" class="form-control" placeholder="John" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Last Name</label>
                            <input type="text" name="last_name" class="form-control" placeholder="Doe" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Institutional Email</label>
                            <input type="email" name="email" class="form-control" placeholder="admin@school.cm" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Access Password</label>
                            <div class="password-input-wrapper">
                                <input type="password" name="password" id="reg_pw" class="form-control" required>
                                <button type="button" class="password-toggle-btn" data-target="reg_pw">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="form-section-title mt-5">School Configuration</div>
                        <div class="form-group full">
                            <label class="form-label">Official School Name</label>
                            <input type="text" name="school_name" class="form-control" placeholder="Government Bilingual High School..." required>
                        </div>
                        <div class="form-group full">
                            <label class="form-label">Institutional Motto</label>
                            <input type="text" name="motto" class="form-control" placeholder="Discipline, Excellence, Success..." required>
                        </div>
                        <div class="form-group full">
                            <label class="form-label">Campus Physical Address</label>
                            <input type="text" name="location" class="form-control" placeholder="Street Address, City, Quarter..." required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Administrative Region</label>
                            <select name="region" class="form-select" required>
                                <option value="">Select Region...</option>
                                <?php foreach($regions as $value => $label): ?><option value="<?= $value ?>"><?= $label ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Academic Curriculum</label>
                            <select name="system_type" class="form-select" required>
                                <option value="">Select System...</option>
                                <option value="Anglophone">Anglophone (GCE System)</option>
                                <option value="Francophone">Francophone (BEPC/BACC System)</option>
                                <option value="Bilingual">Bilingual (Integrated)</option>
                            </select>
                        </div>
                        <div class="form-group full">
                            <label class="form-label">Official School Logo / Seal</label>
                            <input type="file" name="school_logo" class="form-control" accept="image/*" required>
                        </div>
                        
                        <div class="form-group full mt-4">
                            <label class="d-flex align-items-center gap-3 p-3 rounded-4 bg-light border" style="cursor: pointer;">
                                <input type="checkbox" name="terms_agree" required style="width: 20px; height: 20px;">
                                <span class="small">I agree to the <a href="terms.php" target="_blank" class="text-primary fw-bold">Institutional Terms of Service</a> and Data Processing Agreement.</span>
                            </label>
                            </div>
                        </div>
                    </div>
                    
                    <div style="margin-top: 3rem; padding-top: 2rem; border-top: 1px solid var(--border); text-align: right;">
                        <button type="submit" class="btn-submit px-5">
                            Complete Setup
                            <i class="bi bi-shield-check"></i>
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </main>
    </div>

    <!-- Google Translate Script -->
    <script type="text/javascript">
        function googleTranslateElementInit() {
            new google.translate.TranslateElement({
                pageLanguage: 'en',
                includedLanguages: 'en,fr',
                layout: google.translate.TranslateElement.InlineLayout.SIMPLE,
                autoDisplay: false
            }, 'google_translate_element');
        }
    </script>
    <script type="text/javascript" src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>

    <script>
        document.querySelectorAll('.password-toggle-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const targetId = this.getAttribute('data-target');
                const pswInput = document.getElementById(targetId);
                const eyeIcon = this.querySelector('i');

                if (pswInput.type === 'password') {
                    pswInput.type = 'text';
                    eyeIcon.classList.replace('bi-eye', 'bi-eye-slash');
                } else {
                    pswInput.type = 'password';
                    eyeIcon.classList.replace('bi-eye-slash', 'bi-eye');
                }
            });
        });
    </script>
</body>
</html>
