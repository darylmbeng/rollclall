<?php
session_start();
require_once 'config/database.php';
require_once 'config/otp_handler.php';
require_once 'vendor/autoload.php';

if (!isset($_SESSION['unverified_user_id'])) {
    header('Location: auth.php');
    exit;
}

$error = '';
$success = $_SESSION['auth_message'] ?? '';
unset($_SESSION['auth_message']);

$user_id = (int)$_SESSION['unverified_user_id'];
$otpHandler = new OTPHandler($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['resend'])) {
        $res = $otpHandler->generateAndSend($user_id);
        $success = $res['message'];
    } else {
        $code = trim($_POST['code'] ?? '');
        $res = $otpHandler->verify($user_id, $code);
        
        if ($res['success']) {
            $user = $res['user'];
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user'] = $user;
            unset($_SESSION['unverified_user_id']);
            unset($_SESSION['temp_otp']);
            
            if ($user['role'] === 'admin') {
                header('Location: dashboard.php');
            } else {
                header('Location: teacher_dashboard.php');
            }
            exit;
        } else {
            $error = $res['message'];
        }
    }
}

$dev_msg = isset($_SESSION['temp_otp']) ? "Code: <strong>" . $_SESSION['temp_otp'] . "</strong>" : "";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Access — RollCall</title>
    <link rel="icon" href="favicon.png" type="image/png">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="public/css/auth.css">
    <style>
        :root {
            --primary: #00ff88;
            --primary-dark: #00cc6a;
            --navy: #0a0a0f;
            --navy-light: #151520;
            --cyan: #00d4ff;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            background: var(--navy);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            position: relative;
            overflow: hidden;
        }
        /* Cyber security background */
        .bg-cyber {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                linear-gradient(180deg, rgba(0,255,136,0.03) 0%, transparent 50%),
                linear-gradient(90deg, rgba(0,212,255,0.02) 0%, transparent 50%),
                url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 600"><defs><pattern id="grid" width="40" height="40" patternUnits="userSpaceOnUse"><path d="M 40 0 L 0 0 0 40" fill="none" stroke="rgba(0,255,136,0.1)" stroke-width="0.5"/></pattern></defs><rect width="100%" height="100%" fill="%230a0a0f"/><rect width="100%" height="100%" fill="url(%23grid)"/><g fill="rgba(0,255,136,0.3)" font-family="monospace" font-size="10"><text x="10" y="20">10</text><text x="10" y="60">01</text><text x="10" y="100">11</text><text x="10" y="140">00</text><text x="10" y="180">10</text><text x="10" y="220">01</text><text x="10" y="260">11</text><text x="10" y="300">00</text><text x="10" y="340">10</text><text x="10" y="380">01</text><text x="10" y="420">11</text><text x="10" y="460">00</text><text x="10" y="500">10</text><text x="10" y="540">01</text><text x="10" y="580">11</text></g><g fill="rgba(0,212,255,0.3)" font-family="monospace" font-size="8"><text x="750" y="20">1010</text><text x="750" y="60">0101</text><text x="750" y="100">1100</text><text x="750" y="140">0011</text><text x="750" y="180">1010</text><text x="750" y="220">0101</text><text x="750" y="260">1100</text><text x="750" y="300">0011</text><text x="750" y="340">1010</text><text x="750" y="380">0101</text><text x="750" y="420">1100</text><text x="750" y="460">0011</text><text x="750" y="500">1010</text><text x="750" y="540">0101</text><text x="750" y="580">1100</text></g></svg>');
            background-size: 100% 100%, 100% 100%, cover;
            z-index: 0;
        }
        .bg-cyber::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(ellipse at center, transparent 0%, var(--navy) 70%);
        }
        .bg-cyber::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(0,255,136,0.08) 0%, transparent 70%);
            animation: pulse 4s ease-in-out infinite;
        }
        @keyframes pulse {
            0%, 100% { transform: translate(-50%, -50%) scale(1); opacity: 0.5; }
            50% { transform: translate(-50%, -50%) scale(1.2); opacity: 0.8; }
        }
        .verify-card {
            background: rgba(21, 21, 32, 0.95);
            border: 1px solid rgba(0, 255, 136, 0.2);
            border-radius: 16px;
            box-shadow: 0 0 40px rgba(0, 255, 136, 0.1), inset 0 0 60px rgba(0, 212, 255, 0.02);
            width: 100%;
            max-width: 700px;
            padding: 2rem 2.5rem;
            position: relative;
            z-index: 1;
            display: flex;
            gap: 2.5rem;
            align-items: center;
        }
        .verify-left {
            flex: 0 0 180px;
            text-align: center;
        }
        .verify-icon {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, rgba(0,255,136,0.2), rgba(0,212,255,0.2));
            border: 2px solid rgba(0, 255, 136, 0.3);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
        }
        .verify-icon i {
            font-size: 2.5rem;
            color: var(--primary);
        }
        .brand-name {
            color: white;
            font-size: 1.25rem;
            font-weight: 800;
            letter-spacing: 2px;
        }
        .brand-name span {
            color: var(--primary);
        }
        .verify-right {
            flex: 1;
        }
        .verify-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: white;
            margin-bottom: 0.5rem;
        }
        .verify-subtitle {
            color: rgba(255,255,255,0.6);
            font-size: 0.85rem;
            margin-bottom: 1.25rem;
        }
        .otp-input {
            background: rgba(0,0,0,0.3);
            border: 1px solid rgba(0, 255, 136, 0.3) !important;
            color: var(--primary) !important;
            font-size: 1.5rem !important;
            font-weight: 700;
            letter-spacing: 0.75rem;
            padding: 0.875rem !important;
            border-radius: 12px !important;
            text-align: center;
        }
        .otp-input::placeholder { color: rgba(0,255,136,0.4); }
        .otp-input:focus {
            border-color: var(--primary) !important;
            box-shadow: 0 0 0 3px rgba(0, 255, 136, 0.1) !important;
        }
        .btn-verify {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: var(--navy);
            border: none;
            padding: 0.875rem 1.5rem;
            border-radius: 12px;
            font-weight: 700;
            font-size: 0.95rem;
            width: 100%;
            transition: all 0.3s;
        }
        .btn-verify:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 255, 136, 0.3);
        }
        .btn-resend {
            background: rgba(255,255,255,0.05);
            color: rgba(255,255,255,0.7);
            border: 1px solid rgba(255,255,255,0.1);
            padding: 0.75rem;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.875rem;
            width: 100%;
            transition: all 0.3s;
        }
        .btn-resend:hover {
            background: rgba(255,255,255,0.1);
            color: white;
        }
        .back-link {
            display: block;
            text-align: center;
            margin-top: 1.25rem;
            color: rgba(255,255,255,0.5);
            text-decoration: none;
            font-size: 0.8rem;
            transition: color 0.3s;
        }
        .back-link:hover { color: var(--primary); }
        .alert {
            border-radius: 10px;
            padding: 0.75rem 1rem;
            font-size: 0.8rem;
            margin-bottom: 1rem;
        }
        .alert-success {
            background: rgba(0, 255, 136, 0.1);
            border: 1px solid rgba(0, 255, 136, 0.3);
            color: var(--primary);
        }
        .alert-danger {
            background: rgba(255, 59, 59, 0.1);
            border: 1px solid rgba(255, 59, 59, 0.3);
            color: #ff6b6b;
        }
        .alert-info {
            background: rgba(0, 212, 255, 0.1);
            border: 1px solid rgba(0, 212, 255, 0.3);
            color: var(--cyan);
        }
        
        /* Mobile Responsive */
        @media (max-width: 768px) {
            body { padding: 0.75rem; }
            .verify-card {
                flex-direction: column;
                padding: 1.5rem;
                gap: 1.5rem;
                max-width: 100%;
            }
            .verify-left {
                flex: none;
            }
            .verify-icon {
                width: 70px;
                height: 70px;
            }
            .verify-icon i {
                font-size: 1.75rem;
            }
            .brand-name {
                font-size: 1rem;
            }
            .otp-input {
                font-size: 1.25rem !important;
                letter-spacing: 0.5rem;
                padding: 0.75rem !important;
            }
            .btn-verify, .btn-resend {
                padding: 0.75rem;
                font-size: 0.875rem;
            }
        }
        
        @media (max-width: 480px) {
            .verify-card {
                padding: 1.25rem;
                border-radius: 12px;
            }
            .verify-title {
                font-size: 1.1rem;
            }
            .verify-subtitle {
                font-size: 0.8rem;
            }
            .otp-input {
                font-size: 1.1rem !important;
            }
        }
        
        @media (min-width: 1024px) and (orientation: landscape) {
            .verify-card {
                max-width: 650px;
            }
        }
    </style>
</head>
<body>
    <div class="bg-cyber"></div>
    
    <div class="verify-card">
        <div class="verify-left">
            <div class="verify-icon">
                <i class="bi bi-shield-lock-fill"></i>
            </div>
            <div class="brand-name">ROLL<span>call</span></div>
        </div>
        
        <div class="verify-right">
            <h1 class="verify-title">Verify Your Access</h1>
            <p class="verify-subtitle">Enter the 6-digit code sent to your email</p>

            <?php if ($dev_msg): ?>
                <div class="alert alert-info"><?= $dev_msg ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form action="verify_2fa.php" method="POST">
                <div class="mb-3">
                    <input type="text" name="code" class="form-control otp-input" required maxlength="6" autofocus placeholder="000000" autocomplete="one-time-code">
                </div>
                <button type="submit" class="btn-verify mb-2">
                    <i class="bi bi-check-lg me-2"></i>Verify Code
                </button>
            </form>
            
            <form action="verify_2fa.php" method="POST">
                <button type="submit" name="resend" value="1" class="btn-resend">
                    <i class="bi bi-arrow-repeat me-2"></i>Resend Code
                </button>
            </form>
            
            <a href="auth.php?action=logout" class="back-link">
                <i class="bi bi-arrow-left me-1"></i>Back to Login
            </a>
        </div>
    </div>
</body>
</html>