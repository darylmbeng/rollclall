<?php
$error = $_GET['error'] ?? '';
$errorMsg = '';
if ($error === 'no_id') $errorMsg = 'No identification token found in the scan.';
if ($error === 'invalid_staff_record') $errorMsg = 'Unrecognized credentials. Access denied.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Login | RollCall</title>
    <link rel="icon" href="favicon.png" type="image/png">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/html5-qrcode"></script>
    <style>
        :root {
            --primary: #00ff88;
            --primary-dark: #00cc6a;
            --navy: #0a0a0f;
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
        .login-card {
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
        .login-left {
            flex: 0 0 180px;
            text-align: center;
        }
        .login-icon {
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
        .login-icon i {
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
        .login-right {
            flex: 1;
        }
        .login-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: white;
            margin-bottom: 0.5rem;
        }
        .login-subtitle {
            color: rgba(255,255,255,0.6);
            font-size: 0.85rem;
            margin-bottom: 1.25rem;
        }
        #reader {
            width: 100%;
            border-radius: 12px;
            overflow: hidden;
            aspect-ratio: 1;
            background: #000;
            margin-bottom: 1rem;
            border: 2px solid rgba(0, 255, 136, 0.3);
        }
        .scanning-line {
            position: absolute;
            width: 80%;
            height: 2px;
            background: linear-gradient(90deg, transparent, var(--primary), transparent);
            left: 10%;
            box-shadow: 0 0 15px var(--primary);
            animation: scan 2s linear infinite;
            z-index: 10;
            display: none;
        }
        @keyframes scan {
            0% { top: 10%; }
            50% { top: 90%; }
            100% { top: 10%; }
        }
        .status-badge {
            font-size: 0.7rem;
            letter-spacing: 1px;
            font-weight: 700;
            text-transform: uppercase;
            color: var(--primary);
            margin-bottom: 1rem;
            text-align: center;
        }
        .alert-custom {
            background: rgba(255, 59, 59, 0.1);
            border: 1px solid rgba(255, 59, 59, 0.3);
            color: #ff6b6b;
            padding: 0.75rem 1rem;
            border-radius: 10px;
            font-size: 0.8rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .result-loading {
            text-align: center;
            padding: 1.5rem 0;
        }
        .result-loading .spinner-border {
            width: 2.5rem;
            height: 2.5rem;
            border-width: 3px;
            border-color: var(--primary);
            border-top-color: transparent;
        }
        .result-loading p {
            color: rgba(255,255,255,0.6);
            margin-top: 0.75rem;
            font-size: 0.85rem;
        }
        .alt-login {
            text-align: center;
            padding-top: 1rem;
            border-top: 1px solid rgba(255,255,255,0.1);
            margin-top: 1rem;
        }
        .alt-login a {
            color: rgba(255,255,255,0.5);
            text-decoration: none;
            font-size: 0.8rem;
            font-weight: 600;
            transition: color 0.3s;
        }
        .alt-login a:hover { color: var(--primary); }
        
        /* Mobile Responsive */
        @media (max-width: 768px) {
            body { padding: 0.75rem; }
            .login-card {
                flex-direction: column;
                padding: 1.5rem;
                gap: 1.25rem;
                max-width: 100%;
            }
            .login-left { flex: none; }
            .login-icon { width: 70px; height: 70px; }
            .login-icon i { font-size: 1.75rem; }
            .brand-name { font-size: 1rem; }
            #reader { max-width: 280px; margin: 0 auto 1rem; }
            .login-title { font-size: 1.1rem; }
            .login-subtitle { font-size: 0.8rem; }
        }
        
        @media (max-width: 480px) {
            .login-card { padding: 1.25rem; border-radius: 12px; }
        }
    </style>
</head>
<body>
    <div class="bg-cyber"></div>
    
    <div class="login-card">
        <div class="login-left">
            <div class="login-icon">
                <i class="bi bi-qr-code-scan"></i>
            </div>
            <div class="brand-name">ROLL<span>call</span></div>
        </div>
        
        <div class="login-right">
            <h1 class="login-title">Staff Portal</h1>
            <p class="login-subtitle">Scan your ID card to access the dashboard</p>

            <?php if ($errorMsg): ?>
            <div class="alert-custom">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <?= htmlspecialchars($errorMsg) ?>
            </div>
            <?php endif; ?>

            <div class="position-relative" style="max-width: 280px; margin: 0 auto 1rem;">
                <div class="scanning-line" id="scan-line" style="width: 80%; left: 10%;"></div>
                <div id="reader"></div>
            </div>

            <div id="result" class="d-none">
                <div class="result-loading">
                    <div class="spinner-border" role="status"></div>
                    <p>Verifying credentials...</p>
                </div>
            </div>

            <div id="instructions">
                <p class="status-badge">Position QR code in the camera</p>
            </div>

            <div class="alt-login">
                <a href="auth.php">
                    <i class="bi bi-person-lock me-1"></i>Use email/password instead
                </a>
            </div>
        </div>
    </div>

    <script>
        let html5QrCode;
        
        function onScanSuccess(decodedText) {
            let staffId = "";
            try {
                const url = new URL(decodedText);
                staffId = url.searchParams.get("id");
            } catch (e) {
                staffId = decodedText;
            }

            if (staffId) {
                document.getElementById('scan-line').style.display = 'none';
                document.getElementById('reader').classList.add('d-none');
                document.getElementById('instructions').classList.add('d-none');
                document.getElementById('result').classList.remove('d-none');
                
                window.location.href = `api/staff_login.php?staff_id=${staffId}`;
            }
        }

        function onScanFailure(error) {}

        html5QrCode = new Html5Qrcode("reader");
        
        // 1. Device Detection Utility
        const getDeviceInfo = () => {
            const ua = navigator.userAgent;
            if (/(tablet|ipad|playbook|silk)|(android(?!.*mobi))/i.test(ua)) return "Tablet";
            if (/Mobile|Android|iP(hone|od)|IEMobile|BlackBerry|Kindle|Silk-Accelerated|(hpw|web)OS|Opera M(obi|ini)/.test(ua)) return "Mobile (Phone)";
            return "Laptop/Desktop";
        };

        const deviceType = getDeviceInfo();
        const config = { fps: 20, aspectRatio: 1.0 };
        
        // Auto-select constraints based on detected device
        const constraints = (deviceType.includes("Mobile") || deviceType === "Tablet") 
            ? { facingMode: "environment" } 
            : { facingMode: "user" };

        console.log("Device Detected:", deviceType);
        
        html5QrCode.start(constraints, config, onScanSuccess, onScanFailure)
            .then(() => {
                document.getElementById('scan-line').style.display = 'block';
            })
            .catch(err => {
                console.warn("Primary camera fail, trying fallback...", err);
                html5QrCode.start({ facingMode: "user" }, config, onScanSuccess, onScanFailure)
                .then(() => {
                    document.getElementById('scan-line').style.display = 'block';
                })
                .catch(err2 => {
                    document.getElementById('reader').innerHTML = '<div class="d-flex align-items-center justify-content-center h-100 text-white-50 p-3"><div class="text-center"><i class="bi bi-camera-slash fs-2 mb-2 d-block"></i><p style="font-size:0.8rem">Camera access denied</p></div></div>';
                });
            });
    </script>
</body>
</html>