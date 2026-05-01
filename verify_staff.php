<?php
require_once 'config/database.php';

$staff_id = $_GET['id'] ?? '';
$data = null;

if ($staff_id) {
    $stmt = $conn->prepare("SELECT u.*, sch.name as school_name, sch.motto, sch.logo_path as school_logo, sch.region, sch.location 
                            FROM users u 
                            JOIN schools sch ON u.school_id = sch.id 
                            WHERE u.registration_number = ? AND u.role = 'teacher'");
    $stmt->bind_param('s', $staff_id);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();
}

$assets = [];
if ($data) {
    $assets_res = $conn->query("SELECT c.name as class_name, s.name as subject_name 
                                FROM class_subjects cs 
                                JOIN classes c ON cs.class_id = c.id 
                                JOIN subjects s ON cs.subject_id = s.id 
                                WHERE cs.teacher_id = " . (int)$data['id']);
    while($a = $assets_res->fetch_assoc()) {
        $assets[] = $a;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty Verification | RollCall</title>
    <link rel="icon" href="favicon.png" type="image/png">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;800&display=swap" rel="stylesheet">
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
            padding: 1.5rem;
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
        .verification-card {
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
        .v-header {
            background: linear-gradient(135deg, rgba(0,255,136,0.1), rgba(0,212,255,0.1));
            border: 1px solid rgba(0, 255, 136, 0.2);
            border-radius: 12px;
            padding: 1.25rem;
            margin-bottom: 1.25rem;
            text-align: center;
        }
        .school-name {
            color: white;
            font-weight: 700;
            font-size: 1rem;
        }
        .school-motto {
            color: rgba(255,255,255,0.5);
            font-size: 0.75rem;
            font-style: italic;
        }
        .badge-verified {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            background: rgba(0, 255, 136, 0.15);
            border: 1px solid rgba(0, 255, 136, 0.3);
            color: var(--primary);
            font-size: 0.65rem;
            padding: 0.4rem 0.75rem;
            border-radius: 1rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-top: 0.75rem;
        }
        .staff-photo {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            border: 3px solid rgba(0, 255, 136, 0.3);
            object-fit: cover;
            margin-bottom: 0.75rem;
        }
        .staff-initial {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            border: 3px solid rgba(0, 255, 136, 0.3);
            background: linear-gradient(135deg, var(--primary), var(--cyan));
            color: var(--navy);
            font-size: 1.75rem;
            font-weight: 800;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 0.75rem;
        }
        .staff-name {
            font-size: 1.25rem;
            font-weight: 800;
            color: white;
            margin-bottom: 0.25rem;
        }
        .staff-id {
            color: rgba(255,255,255,0.5);
            font-size: 0.8rem;
        }
        .staff-id span {
            color: var(--primary);
            font-weight: 700;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.75rem;
            margin: 1rem 0;
        }
        .info-item {
            background: rgba(0,0,0,0.2);
            padding: 0.75rem;
            border-radius: 8px;
            border: 1px solid rgba(255,255,255,0.05);
        }
        .info-label {
            font-size: 0.6rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: rgba(255,255,255,0.4);
            font-weight: 700;
            margin-bottom: 0.2rem;
        }
        .info-value {
            font-size: 0.85rem;
            font-weight: 600;
            color: white;
        }
        .assets-section {
            border-top: 1px solid rgba(255,255,255,0.1);
            padding-top: 1rem;
            margin-top: 0.75rem;
        }
        .assets-title {
            font-size: 0.6rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: rgba(255,255,255,0.4);
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        .asset-tag {
            background: rgba(0, 255, 136, 0.1);
            border: 1px solid rgba(0, 255, 136, 0.2);
            padding: 0.4rem 0.65rem;
            border-radius: 6px;
            font-size: 0.7rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            margin: 0.2rem;
            color: rgba(255,255,255,0.7);
        }
        .asset-tag i { color: var(--primary); font-size: 0.65rem; }
        .no-assets {
            color: rgba(255,255,255,0.3);
            font-size: 0.8rem;
            font-style: italic;
        }
        .v-footer {
            text-align: center;
            padding-top: 1rem;
            border-top: 1px solid rgba(255,255,255,0.1);
            margin-top: 1rem;
        }
        .v-footer p {
            font-size: 0.65rem;
            color: rgba(255,255,255,0.3);
            margin: 0;
        }
        
        /* Error State */
        .error-state {
            text-align: center;
            padding: 2rem;
        }
        .error-icon {
            width: 70px;
            height: 70px;
            background: rgba(255, 59, 59, 0.1);
            border: 2px solid rgba(255, 59, 59, 0.3);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.25rem;
        }
        .error-icon i {
            font-size: 2rem;
            color: #ff6b6b;
        }
        .error-title {
            font-size: 1.25rem;
            font-weight: 800;
            color: white;
            margin-bottom: 0.5rem;
        }
        .error-msg {
            color: rgba(255,255,255,0.5);
            font-size: 0.85rem;
            margin-bottom: 1.5rem;
        }
        .btn-navy {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: var(--navy);
            padding: 0.75rem 1.5rem;
            border-radius: 10px;
            font-weight: 700;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }
        .btn-navy:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 255, 136, 0.3);
        }
        
        /* Mobile Responsive */
        @media (max-width: 768px) {
            body { padding: 1rem; }
            .verification-card {
                flex-direction: column;
                padding: 1.5rem;
                gap: 1.25rem;
                max-width: 100%;
            }
            .verify-left { flex: none; }
            .verify-icon { width: 70px; height: 70px; }
            .verify-icon i { font-size: 1.75rem; }
            .brand-name { font-size: 1rem; }
            .staff-photo, .staff-initial { width: 65px; height: 65px; }
            .staff-initial { font-size: 1.5rem; }
            .staff-name { font-size: 1.1rem; }
            .info-grid { gap: 0.5rem; }
            .info-item { padding: 0.5rem; }
        }
        
        @media (max-width: 480px) {
            .verification-card { padding: 1.25rem; border-radius: 12px; }
            .info-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="bg-cyber"></div>
    
    <div class="verification-card">
        <?php if ($data): ?>
            <div class="verify-left">
                <div class="verify-icon">
                    <i class="bi bi-person-badge-fill"></i>
                </div>
                <div class="brand-name">ROLL<span>call</span></div>
            </div>
            
            <div class="verify-right">
                <div class="v-header">
                    <?php if ($data['school_logo']): ?>
                        <img src="<?= htmlspecialchars($data['school_logo']) ?>" height="30" class="mb-1">
                    <?php endif; ?>
                    <div class="school-name"><?= htmlspecialchars($data['school_name']) ?></div>
                    <div class="school-motto"><?= htmlspecialchars($data['motto']) ?></div>
                    <div class="badge-verified">
                        <i class="bi bi-patch-check-fill"></i>
                        Verified Faculty
                    </div>
                </div>

                <div class="text-center">
                    <?php if ($data['photo_path']): ?>
                        <img src="<?= htmlspecialchars($data['photo_path']) ?>" class="staff-photo">
                    <?php else: ?>
                        <div class="staff-initial">
                            <?= strtoupper(substr($data['first_name'], 0, 1)) ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="text-center">
                    <h1 class="staff-name"><?= htmlspecialchars($data['first_name'] . ' ' . $data['last_name']) ?></h1>
                    <p class="staff-id">Staff ID: <span><?= htmlspecialchars($data['registration_number']) ?></span></p>

                    <div class="info-grid">
                        <div class="info-item">
                            <div class="info-label">Gender</div>
                            <div class="info-value"><?= htmlspecialchars($data['gender'] ?? 'N/A') ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Region</div>
                            <div class="info-value"><?= htmlspecialchars($data['region'] ?? 'Centre') ?></div>
                        </div>
                    </div>

                    <div class="assets-section">
                        <div class="assets-title">Assigned Classes</div>
                        <?php if (empty($assets)): ?>
                            <div class="no-assets">No classes assigned</div>
                        <?php else: ?>
                            <?php foreach($assets as $a): ?>
                                <span class="asset-tag">
                                    <i class="bi bi-journal-bookmark-fill"></i>
                                    <?= htmlspecialchars($a['subject_name']) ?> — <?= htmlspecialchars($a['class_name']) ?>
                                </span>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="v-footer">
                    <p>Regional Governance Verification Protocol</p>
                    <p>Authorized Digital Record • 2026</p>
                </div>
            </div>
        <?php else: ?>
            <div class="verify-left">
                <div class="verify-icon">
                    <i class="bi bi-shield-slash"></i>
                </div>
                <div class="brand-name">ROLL<span>call</span></div>
            </div>
            <div class="verify-right">
                <div class="error-state">
                    <div class="error-icon">
                        <i class="bi bi-exclamation-triangle"></i>
                    </div>
                    <h2 class="error-title">Verification Failed</h2>
                    <p class="error-msg">The provided identifier is invalid or the faculty record has been deactivated.</p>
                    <a href="index.php" class="btn-navy">Return to Portal</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>