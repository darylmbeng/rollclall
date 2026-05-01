<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    die("Unauthorized");
}

$user = $_SESSION['user'];
$school_id = $user['school_id'];
$action = $_POST['action'] ?? '';

if ($action === 'add_class') {
    $name = trim($_POST['name'] ?? '');
    $level = trim($_POST['level'] ?? '');
    
    if ($name && $level) {
        // Find an active school year for this school
        $sy_stmt = $conn->prepare("SELECT id FROM school_years WHERE school_id = ? AND is_active = 1 LIMIT 1");
        $sy_stmt->bind_param('i', $school_id);
        $sy_stmt->execute();
        $sy_res = $sy_stmt->get_result()->fetch_assoc();
        $sy_id = $sy_res ? $sy_res['id'] : 0;
        
        $stmt = $conn->prepare("INSERT INTO classes (name, level, school_year_id, school_id) VALUES (?, ?, ?, ?)");
        $stmt->bind_param('ssii', $name, $level, $sy_id, $school_id);
        $stmt->execute();
    }
    header('Location: ../dashboard.php?view=classes');
    exit;
}

if ($action === 'add_student') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $reg_num = trim($_POST['reg_num'] ?? '');
    $class_id = (int)($_POST['class_id'] ?? 0);
    $dob = $_POST['dob'] ?? null;
    $photo_path = null;
    
    if (isset($_FILES['student_photo'])) {
        $file = $_FILES['student_photo'];
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'uploads/students/' . uniqid() . '.' . $ext;
        
        if (!is_dir('../uploads/students')) {
            mkdir('../uploads/students', 0777, true);
        }
        
        if (move_uploaded_file($file['tmp_name'], '../' . $filename)) {
            $photo_path = $filename;
        }
    }
    
    if ($first_name && $last_name && $reg_num && $class_id) {
        $stmt = $conn->prepare("INSERT INTO students (first_name, last_name, registration_number, class_id, photo_path, date_of_birth, school_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('ssssssi', $first_name, $last_name, $reg_num, $class_id, $photo_path, $dob, $school_id);
        $stmt->execute();
    }
    header('Location: ../dashboard.php?view=students');
    exit;
}

if ($action === 'auto_populate_subjects') {
    // Get school system
    $sch = $conn->prepare("SELECT system_type FROM schools WHERE id = ?");
    $sch->bind_param('i', $school_id);
    $sch->execute();
    $system = $sch->get_result()->fetch_assoc()['system_type'];
    
    $subjects = [];
    if ($system === 'anglophone') {
        $subjects = [
            ['ENG', 'English Language'],
            ['MATH', 'Mathematics'],
            ['ICT', 'Information Technology'],
            ['BIO', 'Biology'],
            ['PHY', 'Physics'],
            ['CHE', 'Chemistry'],
            ['HIS', 'History'],
            ['GEO', 'Geography'],
            ['FRE', 'French Language'],
            ['ECO', 'Economics']
        ];
    } else if ($system === 'francophone') {
        $subjects = [
            ['MATH', 'Mathématiques'],
            ['FRA', 'Français'],
            ['ANG', 'Anglais'],
            ['INF', 'Informatique'],
            ['SVTEEHB', 'SVT-EEHB'],
            ['PCT', 'Physique-Chimie-Technologie'],
            ['HIST', 'Histoire'],
            ['GEO', 'Géographie'],
            ['ECM', 'ECM'],
            ['EPS', 'EPS']
        ];
    }
    
    foreach ($subjects as $sub) {
        $stmt = $conn->prepare("INSERT IGNORE INTO subjects (code, name, school_id) VALUES (?, ?, ?)");
        $stmt->bind_param('ssi', $sub[0], $sub[1], $school_id);
        $stmt->execute();
    }
    
    header('Location: ../dashboard.php?view=subjects');
    exit;
}
?>
