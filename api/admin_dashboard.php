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
                // SCHOOL INFORMATION
                case 'get_school_info':
                    $stmt = $conn->prepare("SELECT * FROM schools WHERE id = ?");
                    $stmt->bind_param("i", $school_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $school = $result->fetch_assoc();
                    echo json_encode(['success' => true, 'school' => $school]);
                    break;
                
                // SECTIONS
                case 'get_sections':
                    $stmt = $conn->prepare("SELECT * FROM sections WHERE school_id = ? ORDER BY type, name");
                    $stmt->bind_param("i", $school_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $sections = $result->fetch_all(MYSQLI_ASSOC);
                    echo json_encode(['success' => true, 'sections' => $sections]);
                    break;
                
                // CLASSES BY SECTION
                case 'get_classes_by_section':
                    $section_id = $_GET['section_id'];
                    $stmt = $conn->prepare("
                        SELECT c.*, s.name as section_name, s.type as section_type,
                               CONCAT(sup.first_name, ' ', sup.last_name) as supervisor_name
                        FROM classes c
                        LEFT JOIN sections s ON c.section_id = s.id
                        LEFT JOIN users sup ON c.supervisor_id = sup.id
                        WHERE c.section_id = ? AND c.school_id = ?
                        ORDER BY c.name
                    ");
                    $stmt->bind_param("ii", $section_id, $school_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $classes = $result->fetch_all(MYSQLI_ASSOC);
                    echo json_encode(['success' => true, 'classes' => $classes]);
                    break;
                
                // STUDENTS BY CLASS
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
                
                // SUPERVISORS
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
                
                // TEACHERS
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
                
                // SUBJECTS BY SECTION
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
                
                // SCHOOL YEARS
                case 'get_school_years':
                    $stmt = $conn->prepare("
                        SELECT * FROM school_years 
                        WHERE school_id = ? 
                        ORDER BY year DESC
                    ");
                    $stmt->bind_param("i", $school_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $years = $result->fetch_all(MYSQLI_ASSOC);
                    echo json_encode(['success' => true, 'years' => $years]);
                    break;
                
                // ATTENDANCE REPORTS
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
                // CREATE CLASS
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
                        echo json_encode(['success' => true, 'message' => 'Class created successfully', 'class_id' => $stmt->insert_id]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to create class']);
                    }
                    break;
                
                // ASSIGN TEACHER TO CLASS
                case 'assign_teacher':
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
                
                // CREATE SUPERVISOR
                case 'create_supervisor':
                    $first_name = $data['first_name'];
                    $last_name = $data['last_name'];
                    $email = $data['email'];
                    $password = $data['password'];
                    $section_id = $data['section_id'];
                    
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);
                    
                    $stmt = $conn->prepare("
                        INSERT INTO users (first_name, last_name, email, password_hash, role, school_id, section_id, status)
                        VALUES (?, ?, ?, ?, 'supervisor', ?, ?, 'active')
                    ");
                    $stmt->bind_param("ssssii", $first_name, $last_name, $email, $password_hash, $school_id, $section_id);
                    
                    if ($stmt->execute()) {
                        echo json_encode(['success' => true, 'message' => 'Supervisor created successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to create supervisor']);
                    }
                    break;
                
                // CREATE TEACHER
                case 'create_teacher':
                    $first_name = $data['first_name'];
                    $last_name = $data['last_name'];
                    $email = $data['email'];
                    $password = $data['password'];
                    $section_id = $data['section_id'];
                    
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);
                    
                    $stmt = $conn->prepare("
                        INSERT INTO users (first_name, last_name, email, password_hash, role, school_id, section_id, status)
                        VALUES (?, ?, ?, ?, 'teacher', ?, ?, 'active')
                    ");
                    $stmt->bind_param("ssssii", $first_name, $last_name, $email, $password_hash, $school_id, $section_id);
                    
                    if ($stmt->execute()) {
                        echo json_encode(['success' => true, 'message' => 'Teacher created successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to create teacher']);
                    }
                    break;
                
                // REGISTER STUDENT
                case 'register_student':
                    $first_name = $data['first_name'];
                    $last_name = $data['last_name'];
                    $class_id = $data['class_id'];
                    $section_id = $data['section_id'];
                    $date_of_birth = $data['date_of_birth'] ?? null;
                    
                    // Generate registration number
                    $registration_number = 'STU-' . $school_id . '-' . date('Y') . '-' . rand(1000, 9999);
                    
                    // Handle photo upload
                    $photo_path = null;
                    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                        $upload_dir = '../uploads/student_photos/';
                        if (!is_dir($upload_dir)) {
                            mkdir($upload_dir, 0755, true);
                        }
                        
                        $file_extension = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
                        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
                        
                        if (in_array($file_extension, $allowed_extensions) && $_FILES['photo']['size'] <= 2 * 1024 * 1024) {
                            $filename = 'student_' . $school_id . '_' . time() . '.' . $file_extension;
                            $filepath = $upload_dir . $filename;
                            
                            if (move_uploaded_file($_FILES['photo']['tmp_name'], $filepath)) {
                                $photo_path = 'uploads/student_photos/' . $filename;
                            }
                        }
                    }
                    
                    // Generate QR code data
                    $qr_data = json_encode([
                        'student_id' => null,
                        'registration_number' => $registration_number,
                        'name' => $first_name . ' ' . $last_name,
                        'school_id' => $school_id
                    ]);
                    
                    $stmt = $conn->prepare("
                        INSERT INTO students (first_name, last_name, class_id, section_id, photo_path, qr_code_data, date_of_birth, registration_number, school_id)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->bind_param("ssiissssi", $first_name, $last_name, $class_id, $section_id, $photo_path, $qr_data, $date_of_birth, $registration_number, $school_id);
                    
                    if ($stmt->execute()) {
                        $student_id = $stmt->insert_id;
                        // Update QR code with student ID
                        $qr_data = json_encode([
                            'student_id' => $student_id,
                            'registration_number' => $registration_number,
                            'name' => $first_name . ' ' . $last_name,
                            'school_id' => $school_id
                        ]);
                        
                        $update_stmt = $conn->prepare("UPDATE students SET qr_code_data = ? WHERE id = ?");
                        $update_stmt->bind_param("si", $qr_data, $student_id);
                        $update_stmt->execute();
                        
                        echo json_encode(['success' => true, 'message' => 'Student registered successfully', 'student_id' => $student_id, 'registration_number' => $registration_number]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to register student']);
                    }
                    break;
                
                // CREATE SCHOOL YEAR
                case 'create_school_year':
                    $year = $data['year'];
                    $start_date = $data['start_date'];
                    $end_date = $data['end_date'];
                    
                    $stmt = $conn->prepare("
                        INSERT INTO school_years (year, start_date, end_date, school_id)
                        VALUES (?, ?, ?, ?)
                    ");
                    $stmt->bind_param("sssi", $year, $start_date, $end_date, $school_id);
                    
                    if ($stmt->execute()) {
                        echo json_encode(['success' => true, 'message' => 'School year created successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to create school year']);
                    }
                    break;
                
                // UPDATE SCHOOL INFO
                case 'update_school_info':
                    $name = $data['name'];
                    $motto = $data['motto'];
                    $address = $data['address'];
                    $phone = $data['phone'];
                    $email = $data['email'];
                    
                    $logo_path = null;
                    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
                        $upload_dir = '../uploads/school_logos/';
                        if (!is_dir($upload_dir)) {
                            mkdir($upload_dir, 0755, true);
                        }
                        
                        $file_extension = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
                        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
                        
                        if (in_array($file_extension, $allowed_extensions) && $_FILES['logo']['size'] <= 2 * 1024 * 1024) {
                            $filename = 'school_' . $school_id . '_' . time() . '.' . $file_extension;
                            $filepath = $upload_dir . $filename;
                            
                            if (move_uploaded_file($_FILES['logo']['tmp_name'], $filepath)) {
                                $logo_path = 'uploads/school_logos/' . $filename;
                            }
                        }
                    }
                    
                    if ($logo_path) {
                        $stmt = $conn->prepare("
                            UPDATE schools 
                            SET name = ?, motto = ?, address = ?, phone = ?, email = ?, logo_path = ?
                            WHERE id = ?
                        ");
                        $stmt->bind_param("ssssssi", $name, $motto, $address, $phone, $email, $logo_path, $school_id);
                    } else {
                        $stmt = $conn->prepare("
                            UPDATE schools 
                            SET name = ?, motto = ?, address = ?, phone = ?, email = ?
                            WHERE id = ?
                        ");
                        $stmt->bind_param("sssssi", $name, $motto, $address, $phone, $email, $school_id);
                    }
                    
                    if ($stmt->execute()) {
                        echo json_encode(['success' => true, 'message' => 'School information updated successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to update school information']);
                    }
                    break;
                
                // DELETE STUDENT
                case 'delete_student':
                    $student_id = $data['student_id'];
                    
                    $stmt = $conn->prepare("DELETE FROM students WHERE id = ? AND school_id = ?");
                    $stmt->bind_param("ii", $student_id, $school_id);
                    
                    if ($stmt->execute()) {
                        echo json_encode(['success' => true, 'message' => 'Student deleted successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to delete student']);
                    }
                    break;
                
                // DELETE SUPERVISOR
                case 'delete_supervisor':
                    $supervisor_id = $data['supervisor_id'];
                    
                    $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND school_id = ? AND role = 'supervisor'");
                    $stmt->bind_param("ii", $supervisor_id, $school_id);
                    
                    if ($stmt->execute()) {
                        echo json_encode(['success' => true, 'message' => 'Supervisor deleted successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to delete supervisor']);
                    }
                    break;
                
                // DELETE TEACHER
                case 'delete_teacher':
                    $teacher_id = $data['teacher_id'];
                    
                    $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND school_id = ? AND role = 'teacher'");
                    $stmt->bind_param("ii", $teacher_id, $school_id);
                    
                    if ($stmt->execute()) {
                        echo json_encode(['success' => true, 'message' => 'Teacher deleted successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to delete teacher']);
                    }
                    break;
            }
        }
        break;
}
?>