<?php
require_once '../config/database.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$school_id = $_SESSION['school_id'];

switch ($method) {
    case 'GET':
        if (isset($_GET['action'])) {
            switch ($_GET['action']) {
                case 'get_sections':
                    $stmt = $conn->prepare("SELECT * FROM sections WHERE school_id = ? ORDER BY type, name");
                    $stmt->bind_param("i", $school_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $sections = $result->fetch_all(MYSQLI_ASSOC);
                    echo json_encode(['success' => true, 'sections' => $sections]);
                    break;
                    
                case 'get_classes_by_section':
                    $section_id = $_GET['section_id'];
                    $stmt = $conn->prepare("
                        SELECT c.*, s.name as section_name, sy.year as school_year,
                               CONCAT(u.first_name, ' ', u.last_name) as supervisor_name
                        FROM classes c 
                        LEFT JOIN sections s ON c.section_id = s.id
                        LEFT JOIN school_years sy ON c.school_year_id = sy.id
                        LEFT JOIN users u ON c.supervisor_id = u.id
                        WHERE c.section_id = ? AND c.school_id = ?
                        ORDER BY c.level, c.name
                    ");
                    $stmt->bind_param("ii", $section_id, $school_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $classes = $result->fetch_all(MYSQLI_ASSOC);
                    echo json_encode(['success' => true, 'classes' => $classes]);
                    break;
                    
                case 'get_students_by_class':
                    $class_id = $_GET['class_id'];
                    $stmt = $conn->prepare("
                        SELECT s.*, c.name as class_name, sec.name as section_name
                        FROM students s
                        JOIN classes c ON s.class_id = c.id
                        JOIN sections sec ON s.section_id = sec.id
                        WHERE s.class_id = ? AND s.school_id = ?
                        ORDER BY s.last_name, s.first_name
                    ");
                    $stmt->bind_param("ii", $class_id, $school_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $students = $result->fetch_all(MYSQLI_ASSOC);
                    echo json_encode(['success' => true, 'students' => $students]);
                    break;
                    
                case 'get_supervisors':
                    $stmt = $conn->prepare("
                        SELECT u.*, s.name as section_name
                        FROM users u
                        LEFT JOIN sections s ON u.section_id = s.id
                        WHERE u.role = 'supervisor' AND u.school_id = ? AND u.status = 'active'
                        ORDER BY u.first_name, u.last_name
                    ");
                    $stmt->bind_param("i", $school_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $supervisors = $result->fetch_all(MYSQLI_ASSOC);
                    echo json_encode(['success' => true, 'supervisors' => $supervisors]);
                    break;
                    
                case 'get_teachers':
                    $stmt = $conn->prepare("
                        SELECT u.*, s.name as section_name
                        FROM users u
                        LEFT JOIN sections s ON u.section_id = s.id
                        WHERE u.role = 'teacher' AND u.school_id = ? AND u.status = 'active'
                        ORDER BY u.first_name, u.last_name
                    ");
                    $stmt->bind_param("i", $school_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $teachers = $result->fetch_all(MYSQLI_ASSOC);
                    echo json_encode(['success' => true, 'teachers' => $teachers]);
                    break;
                    
                case 'get_subjects_by_section':
                    $section_type = $_GET['section_type'];
                    $stmt = $conn->prepare("
                        SELECT * FROM subjects 
                        WHERE section_type = ? OR section_type = 'Both'
                        ORDER BY name
                    ");
                    $stmt->bind_param("s", $section_type);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $subjects = $result->fetch_all(MYSQLI_ASSOC);
                    echo json_encode(['success' => true, 'subjects' => $subjects]);
                    break;
                    
                case 'get_attendance_reports':
                    $stmt = $conn->prepare("
                        SELECT sr.*, p.date, c.name as class_name, s.name as subject_name,
                               CONCAT(u.first_name, ' ', u.last_name) as supervisor_name,
                               sec.name as section_name
                        FROM submitted_reports sr
                        JOIN periods p ON sr.period_id = p.id
                        JOIN classes c ON sr.class_id = c.id
                        JOIN subjects s ON sr.subject_id = s.id
                        JOIN users u ON sr.supervisor_id = u.id
                        JOIN sections sec ON c.section_id = sec.id
                        WHERE sr.admin_id = ?
                        ORDER BY sr.submitted_at DESC
                    ");
                    $stmt->bind_param("i", $_SESSION['user_id']);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $reports = $result->fetch_all(MYSQLI_ASSOC);
                    echo json_encode(['success' => true, 'reports' => $reports]);
                    break;
            }
        }
        break;
        
    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (isset($data['action'])) {
            switch ($data['action']) {
                case 'create_class':
                    $name = $data['name'];
                    $level = $data['level'];
                    $section_id = $data['section_id'];
                    $school_year_id = $data['school_year_id'];
                    $supervisor_id = $data['supervisor_id'] ?? null;
                    
                    $stmt = $conn->prepare("
                        INSERT INTO classes (name, level, section_id, school_year_id, school_id, supervisor_id)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->bind_param("ssiiii", $name, $level, $section_id, $school_year_id, $school_id, $supervisor_id);
                    
                    if ($stmt->execute()) {
                        echo json_encode(['success' => true, 'message' => 'Class created successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to create class']);
                    }
                    break;
                    
                case 'assign_teacher_to_class':
                    $class_id = $data['class_id'];
                    $subject_id = $data['subject_id'];
                    $teacher_id = $data['teacher_id'];
                    
                    $stmt = $conn->prepare("
                        INSERT INTO class_subjects (class_id, subject_id, teacher_id)
                        VALUES (?, ?, ?)
                        ON DUPLICATE KEY UPDATE teacher_id = VALUES(teacher_id)
                    ");
                    $stmt->bind_param("iii", $class_id, $subject_id, $teacher_id);
                    
                    if ($stmt->execute()) {
                        echo json_encode(['success' => true, 'message' => 'Teacher assigned successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to assign teacher']);
                    }
                    break;
                    
                case 'create_supervisor':
                    $first_name = $data['first_name'];
                    $last_name = $data['last_name'];
                    $email = $data['email'];
                    $password = $data['password'];
                    $section_id = $data['section_id'];
                    
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);
                    
                    $stmt = $conn->prepare("
                        INSERT INTO users (first_name, last_name, email, password_hash, password, role, school_id, section_id, status)
                        VALUES (?, ?, ?, ?, ?, 'supervisor', ?, ?, 'active')
                    ");
                    $stmt->bind_param("sssssii", $first_name, $last_name, $email, $password_hash, $password, $school_id, $section_id);
                    
                    if ($stmt->execute()) {
                        echo json_encode(['success' => true, 'message' => 'Supervisor created successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to create supervisor']);
                    }
                    break;
                    
                case 'create_teacher':
                    $first_name = $data['first_name'];
                    $last_name = $data['last_name'];
                    $email = $data['email'];
                    $password = $data['password'];
                    $section_id = $data['section_id'];
                    
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);
                    
                    $stmt = $conn->prepare("
                        INSERT INTO users (first_name, last_name, email, password_hash, password, role, school_id, section_id, status)
                        VALUES (?, ?, ?, ?, ?, 'teacher', ?, ?, 'active')
                    ");
                    $stmt->bind_param("sssssii", $first_name, $last_name, $email, $password_hash, $password, $school_id, $section_id);
                    
                    if ($stmt->execute()) {
                        echo json_encode(['success' => true, 'message' => 'Teacher created successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to create teacher']);
                    }
                    break;
            }
        }
        break;
}
?>