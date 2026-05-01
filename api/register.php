<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';

error_reporting(E_ALL);
ini_set('display_errors', 0);

try {
    // Create pending_school_admin_requests table if it doesn't exist
    $conn->query("
        CREATE TABLE IF NOT EXISTS pending_school_admin_requests (
            id INT AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(100) NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            school_name VARCHAR(255) NOT NULL,
            school_motto VARCHAR(255),
            education_type VARCHAR(50) NOT NULL,
            region VARCHAR(100) NOT NULL,
            school_address TEXT,
            school_phone VARCHAR(20),
            school_email VARCHAR(100),
            school_logo VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_email (email)
        )
    ");
} catch (Exception $e) {
    error_log("Table creation error: " . $e->getMessage());
}

try {
    // Create pending_teacher_requests table if it doesn't exist
    $conn->query("
        CREATE TABLE IF NOT EXISTS pending_teacher_requests (
            id INT AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(100) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            teacher_name VARCHAR(255) NOT NULL,
            school_id INT NOT NULL,
            subject VARCHAR(255) NOT NULL,
            phone VARCHAR(20),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            status VARCHAR(20) DEFAULT 'pending' COMMENT 'pending, approved, rejected'
        )
    ");
} catch (Exception $e) {
    error_log("Table creation error: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = trim($_POST['role'] ?? 'admin');
    
    // School information (for admin role)
    $schoolName = trim($_POST['school_name'] ?? '');
    $schoolMotto = trim($_POST['school_motto'] ?? '');
    $educationType = trim($_POST['education_type'] ?? '');
    $region = trim($_POST['region'] ?? '');
    $schoolAddress = trim($_POST['school_address'] ?? '');
    $schoolPhone = trim($_POST['school_phone'] ?? '');
    $schoolEmail = trim($_POST['school_email'] ?? '');
    
    // Teacher information (for teacher role)
    $teacherName = trim($_POST['teacher_name'] ?? '');
    $teacherSchoolId = trim($_POST['school_id'] ?? '');
    $teacherSubject = trim($_POST['teacher_subject'] ?? '');
    $teacherPhone = trim($_POST['teacher_phone'] ?? '');
    
    // Validate basic fields
    if (empty($email) || empty($password) || empty($role)) {
        echo json_encode(['success' => false, 'message' => 'Email, password, and role are required']);
        exit;
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Please enter a valid email address']);
        exit;
    }
    
    if (strlen($password) < 6) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
        exit;
    }
    
    // Validate role-specific requirements
    if ($role === 'teacher') {
        if (empty($teacherName)) {
            echo json_encode(['success' => false, 'message' => 'Please enter your full name']);
            exit;
        }
        if (empty($teacherSchoolId)) {
            echo json_encode(['success' => false, 'message' => 'Please select a school']);
            exit;
        }
        if (empty($teacherSubject)) {
            echo json_encode(['success' => false, 'message' => 'Please enter your subject/specialization']);
            exit;
        }
        
        $stmt = $conn->prepare("SELECT id, school_name FROM schools WHERE id = ?");
        $stmt->bind_param("i", $teacherSchoolId);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'Selected school not found']);
            $stmt->close();
            exit;
        }
        $school = $result->fetch_assoc();
        $stmt->close();
    } elseif ($role === 'admin') {
        if (empty($schoolName) || empty($educationType) || empty($region)) {
            echo json_encode(['success' => false, 'message' => 'School name, education type, and region are required for admin registration']);
            exit;
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid role selected']);
        exit;
    }
    
    // Check if email already exists in pending requests
    $stmt = $conn->prepare("SELECT id FROM pending_school_admin_requests WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'A registration request with this email already exists']);
        $stmt->close();
        exit;
    }
    $stmt->close();
    
    // Also check in users table
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Email already registered']);
        $stmt->close();
        exit;
    }
    $stmt->close();
    
    // Hash password
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    
    // Handle teacher registration
    if ($role === 'teacher') {
        $stmt = $conn->prepare("SELECT id FROM pending_teacher_requests WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            echo json_encode(['success' => false, 'message' => 'A registration request with this email already exists']);
            $stmt->close();
            exit;
        }
        $stmt->close();
        
        $stmt = $conn->prepare("INSERT INTO pending_teacher_requests (email, password_hash, teacher_name, school_id, subject, phone) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssiss", $email, $passwordHash, $teacherName, $teacherSchoolId, $teacherSubject, $teacherPhone);
        
        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'message' => 'Teacher registration request submitted successfully! Please wait for school administrator approval.'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to submit teacher registration request']);
        }
        $stmt->close();
    } else {
        // Handle admin registration
        $logoPath = null;
        if (isset($_FILES['school_logo']) && $_FILES['school_logo']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../uploads/school_logos/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $fileInfo = pathinfo($_FILES['school_logo']['name']);
            $extension = strtolower($fileInfo['extension']);
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (in_array($extension, $allowedExtensions) && $_FILES['school_logo']['size'] <= 2 * 1024 * 1024) {
                $fileName = 'logo_' . time() . '_' . uniqid() . '.' . $extension;
                $logoPath = $uploadDir . $fileName;
                move_uploaded_file($_FILES['school_logo']['tmp_name'], $logoPath);
                $logoPath = 'uploads/school_logos/' . $fileName;
            }
        }
        
        $stmt = $conn->prepare("
            INSERT INTO pending_school_admin_requests 
            (email, password_hash, school_name, school_motto, education_type, region, school_address, school_phone, school_email, school_logo) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("ssssssssss", $email, $passwordHash, $schoolName, $schoolMotto, $educationType, $region, $schoolAddress, $schoolPhone, $schoolEmail, $logoPath);
        
        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'message' => 'Registration successful! Your account is now pending approval from the Super Admin. You will be able to login once approved.'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to submit registration request. Please try again.']);
        }
        
        $stmt->close();
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

$conn->close();
?>
