<?php
/**
 * AUTOMATED SETUP SCRIPT
 * This script will:
 * 1. Create all database tables
 * 2. Generate the super admin secret code
 * 3. Display everything you need
 */

require_once 'config/database.php';

$messages = [];
$errors = [];

// Step 1: Create all database tables
$sql = "
CREATE TABLE IF NOT EXISTS schools (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    code VARCHAR(50) UNIQUE,
    motto VARCHAR(255),
    education_type ENUM('Anglophone', 'Francophone', 'Bilingual') DEFAULT 'Anglophone',
    region VARCHAR(100),
    address TEXT,
    phone VARCHAR(20),
    email VARCHAR(100),
    logo_path VARCHAR(255),
    status ENUM('active', 'inactive', 'pending', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS sections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    type ENUM('English', 'French') NOT NULL,
    school_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id)
);

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'teacher', 'super_admin', 'supervisor') NOT NULL,
    photo_path VARCHAR(255),
    school_id INT,
    section_id INT NULL,
    status ENUM('active', 'inactive', 'pending', 'rejected') DEFAULT 'pending',
    approval_notes TEXT,
    rejection_reason TEXT,
    approved_by INT,
    approved_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id),
    FOREIGN KEY (section_id) REFERENCES sections(id),
    FOREIGN KEY (approved_by) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS school_years (
    id INT AUTO_INCREMENT PRIMARY KEY,
    year VARCHAR(20) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    is_active BOOLEAN DEFAULT FALSE,
    school_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id)
);

CREATE TABLE IF NOT EXISTS classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    level VARCHAR(20) NOT NULL,
    section_id INT,
    school_year_id INT NOT NULL,
    school_id INT,
    supervisor_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (section_id) REFERENCES sections(id),
    FOREIGN KEY (school_year_id) REFERENCES school_years(id),
    FOREIGN KEY (supervisor_id) REFERENCES users(id),
    FOREIGN KEY (school_id) REFERENCES schools(id)
);

CREATE TABLE IF NOT EXISTS subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    code VARCHAR(20),
    section_type ENUM('English', 'French', 'Both') DEFAULT 'Both',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS class_subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT NOT NULL,
    subject_id INT NOT NULL,
    teacher_id INT NOT NULL,
    FOREIGN KEY (class_id) REFERENCES classes(id),
    FOREIGN KEY (subject_id) REFERENCES subjects(id),
    FOREIGN KEY (teacher_id) REFERENCES users(id),
    UNIQUE KEY unique_class_subject (class_id, subject_id),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    class_id INT NOT NULL,
    section_id INT NOT NULL,
    photo_path VARCHAR(255),
    qr_code_data TEXT,
    date_of_birth DATE,
    registration_number VARCHAR(50) UNIQUE,
    school_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id) REFERENCES classes(id),
    FOREIGN KEY (section_id) REFERENCES sections(id),
    FOREIGN KEY (school_id) REFERENCES schools(id)
);

CREATE TABLE IF NOT EXISTS sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    school_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    date DATE NOT NULL,
    status ENUM('scheduled', 'active', 'completed') DEFAULT 'scheduled',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id)
);

CREATE TABLE IF NOT EXISTS attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id INT NOT NULL,
    class_id INT NOT NULL,
    student_id INT NOT NULL,
    school_id INT NOT NULL,
    status ENUM('present', 'absent', 'not_scanned') DEFAULT 'not_scanned',
    scanned_by INT,
    scan_time TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (session_id) REFERENCES sessions(id),
    FOREIGN KEY (class_id) REFERENCES classes(id),
    FOREIGN KEY (student_id) REFERENCES students(id),
    FOREIGN KEY (school_id) REFERENCES schools(id),
    FOREIGN KEY (scanned_by) REFERENCES users(id),
    UNIQUE KEY unique_session_student_class (session_id, student_id, class_id)
);

CREATE TABLE IF NOT EXISTS attendance_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    report_id VARCHAR(50) UNIQUE NOT NULL,
    school_id INT NOT NULL,
    class_id INT NOT NULL,
    session_id INT NOT NULL,
    supervisor_id INT NOT NULL,
    pdf_path VARCHAR(255),
    total_students INT DEFAULT 0,
    present_count INT DEFAULT 0,
    absent_count INT DEFAULT 0,
    attendance_percentage DECIMAL(5,2) DEFAULT 0,
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id),
    FOREIGN KEY (class_id) REFERENCES classes(id),
    FOREIGN KEY (session_id) REFERENCES sessions(id),
    FOREIGN KEY (supervisor_id) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info', 'warning', 'error') DEFAULT 'info',
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    recipient_type ENUM('super_admin', 'admin') NOT NULL,
    recipient_id INT NULL,
    school_id INT NULL,
    subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('unread', 'read', 'replied') DEFAULT 'unread',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    replied_at TIMESTAMP NULL,
    reply_message TEXT NULL,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (recipient_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS super_admin_codes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) UNIQUE NOT NULL,
    is_used BOOLEAN DEFAULT FALSE,
    used_by INT NULL,
    used_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (used_by) REFERENCES users(id) ON DELETE SET NULL
);
";

// Execute all SQL statements
$statements = array_filter(array_map('trim', explode(';', $sql)));
foreach ($statements as $statement) {
    if (!empty($statement)) {
        if (!$conn->query($statement)) {
            $errors[] = "Error creating table: " . $conn->error;
        }
    }
}

if (empty($errors)) {
    $messages[] = "✅ All database tables created successfully!";
}

// Step 2: Generate secret code (numeric PIN)
$secretCode = str_pad(random_int(100000, 999999), 6, '0', STR_PAD_LEFT);

// Check if code already exists
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM super_admin_codes");
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

if ($row['count'] > 0) {
    $messages[] = "⚠️ Secret codes already exist in the system. Generating a new one...";
}

// Insert the secret code
$stmt = $conn->prepare("INSERT INTO super_admin_codes (code, is_used) VALUES (?, FALSE)");
$stmt->bind_param("s", $secretCode);

if ($stmt->execute()) {
    $messages[] = "✅ Secret code generated successfully!";
    $stmt->close();
} else {
    $errors[] = "Error generating secret code: " . $conn->error;
    $stmt->close();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RollCall - Automated Setup</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        .setup-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            padding: 40px;
            max-width: 600px;
            width: 100%;
            margin: 20px;
        }
        .setup-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .setup-header h1 {
            color: #333;
            font-weight: 700;
            margin-bottom: 10px;
        }
        .setup-header p {
            color: #666;
            font-size: 16px;
        }
        .success-icon {
            font-size: 60px;
            color: #28a745;
            margin-bottom: 20px;
        }
        .error-icon {
            font-size: 60px;
            color: #dc3545;
            margin-bottom: 20px;
        }
        .code-box {
            background: #f8f9fa;
            border: 2px solid #667eea;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
            text-align: center;
        }
        .code-label {
            font-size: 12px;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 10px;
        }
        .secret-code {
            font-family: 'Courier New', monospace;
            font-size: 24px;
            font-weight: bold;
            color: #667eea;
            word-break: break-all;
            user-select: all;
        }
        .copy-btn {
            margin-top: 15px;
        }
        .instructions {
            background: #e7f3ff;
            border-left: 4px solid #2196F3;
            padding: 15px;
            border-radius: 4px;
            margin: 20px 0;
            font-size: 14px;
            line-height: 1.6;
        }
        .instructions h5 {
            color: #1976D2;
            margin-bottom: 10px;
        }
        .instructions ol {
            margin-bottom: 0;
            padding-left: 20px;
        }
        .instructions li {
            margin-bottom: 8px;
        }
        .warning {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 15px;
            border-radius: 4px;
            margin: 20px 0;
            font-size: 14px;
        }
        .warning strong {
            color: #856404;
        }
        .btn-primary {
            background: #667eea;
            border: none;
            padding: 12px 30px;
            font-weight: 600;
        }
        .btn-primary:hover {
            background: #5568d3;
        }
        .next-steps {
            margin-top: 30px;
            padding-top: 30px;
            border-top: 1px solid #eee;
        }
        .message-list {
            list-style: none;
            padding: 0;
            margin: 20px 0;
        }
        .message-list li {
            padding: 10px;
            margin-bottom: 10px;
            border-radius: 4px;
            background: #f0f0f0;
        }
        .message-list li.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .message-list li.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>
    <div class="setup-card">
        <div class="setup-header">
            <?php if (empty($errors)): ?>
                <div class="success-icon">
                    <i class="bi bi-check-circle"></i>
                </div>
                <h1>Setup Complete! ✅</h1>
                <p>Your RollCall system is ready</p>
            <?php else: ?>
                <div class="error-icon">
                    <i class="bi bi-exclamation-circle"></i>
                </div>
                <h1>Setup Error ❌</h1>
                <p>There were some issues during setup</p>
            <?php endif; ?>
        </div>

        <!-- Messages -->
        <?php if (!empty($messages) || !empty($errors)): ?>
            <ul class="message-list">
                <?php foreach ($messages as $msg): ?>
                    <li class="success"><?php echo $msg; ?></li>
                <?php endforeach; ?>
                <?php foreach ($errors as $err): ?>
                    <li class="error"><?php echo $err; ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if (empty($errors)): ?>
            <!-- Secret Code Box -->
            <div class="code-box">
                <div class="code-label">Your Super Admin Secret Code</div>
                <div class="secret-code" id="secretCode"><?php echo $secretCode; ?></div>
                <button class="btn btn-sm btn-outline-primary copy-btn" onclick="copyCode()">
                    <i class="bi bi-clipboard"></i> Copy Code
                </button>
            </div>

            <!-- Instructions -->
            <div class="instructions">
                <h5><i class="bi bi-info-circle"></i> What to Do Next</h5>
                <ol>
                    <li><strong>Save this code</strong> in a secure location (password manager, encrypted file, etc.)</li>
                    <li><strong>Delete this file</strong> (setup.php) for security</li>
                    <li>Go to <strong>auth.php</strong> and click "Register as Super Admin"</li>
                    <li>Fill in your details (First Name, Last Name, Email, Password)</li>
                    <li>Enter this secret code in Step 2</li>
                    <li>Your Super Admin account will be created!</li>
                </ol>
            </div>

            <!-- Warning -->
            <div class="warning">
                <strong><i class="bi bi-exclamation-triangle"></i> IMPORTANT:</strong>
                <ul style="margin-bottom: 0; padding-left: 20px;">
                    <li>This secret code can only be used ONCE</li>
                    <li>Keep this code confidential</li>
                    <li>Delete this setup file immediately after saving your code</li>
                    <li>If you lose this code, run setup again to generate a new one</li>
                </ul>
            </div>

            <!-- Next Steps -->
            <div class="next-steps">
                <a href="auth.php" class="btn btn-primary w-100">
                    <i class="bi bi-arrow-right"></i> Go to Registration
                </a>
            </div>
        <?php else: ?>
            <div class="alert alert-danger">
                <h5>Setup Failed</h5>
                <p>Please check your database connection and try again.</p>
                <p><strong>Error Details:</strong></p>
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?php echo $err; ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <a href="javascript:location.reload()" class="btn btn-primary w-100">
                <i class="bi bi-arrow-clockwise"></i> Retry
            </a>
        <?php endif; ?>
    </div>

    <script>
        function copyCode() {
            const code = document.getElementById('secretCode').textContent;
            navigator.clipboard.writeText(code).then(() => {
                const btn = event.target.closest('button');
                const originalText = btn.innerHTML;
                btn.innerHTML = '<i class="bi bi-check"></i> Copied!';
                setTimeout(() => {
                    btn.innerHTML = originalText;
                }, 2000);
            });
        }
    </script>
</body>
</html>
