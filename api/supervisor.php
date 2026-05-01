<?php
header('Content-Type: application/json');
require_once '../config/database.php';
session_start();

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'supervisor') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? null;
$supervisor_id = $_SESSION['user']['id'];
$school_id = $_SESSION['user']['school_id'];

switch ($action) {
    case 'dashboard':
        getDashboard();
        break;
    case 'assigned_classes':
        getAssignedClasses();
        break;
    case 'class_students':
        getClassStudents();
        break;
    case 'take_attendance':
        takeAttendance();
        break;
    case 'attendance_history':
        getAttendanceHistory();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}

function getDashboard() {
    global $conn, $supervisor_id, $school_id;
    
    $query = "SELECT 
              COUNT(DISTINCT sa.class_id) as assigned_classes,
              COUNT(DISTINCT st.id) as total_students,
              COUNT(DISTINCT CASE WHEN a.attendance_status = 'present' THEN a.id END) as today_present,
              COUNT(DISTINCT CASE WHEN DATE(a.created_at) = CURDATE() THEN a.id END) as today_attendance_records
              FROM supervisor_assignments sa
              LEFT JOIN classes c ON sa.class_id = c.id
              LEFT JOIN students st ON c.id = st.class_id
              LEFT JOIN attendance a ON st.id = a.student_id AND DATE(a.created_at) = CURDATE()
              WHERE sa.supervisor_id = ? AND sa.school_id = ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $supervisor_id, $school_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats = $result->fetch_assoc();
    
    echo json_encode(['success' => true, 'stats' => $stats]);
    $stmt->close();
}

function getAssignedClasses() {
    global $conn, $supervisor_id, $school_id;
    
    $query = "SELECT c.id, c.name, c.level, COUNT(st.id) as student_count
              FROM supervisor_assignments sa
              JOIN classes c ON sa.class_id = c.id
              LEFT JOIN students st ON c.id = st.class_id
              WHERE sa.supervisor_id = ? AND sa.school_id = ?
              GROUP BY c.id
              ORDER BY c.name";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $supervisor_id, $school_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $classes = [];
    
    while ($row = $result->fetch_assoc()) {
        $classes[] = $row;
    }
    
    echo json_encode(['success' => true, 'classes' => $classes]);
    $stmt->close();
}

function getClassStudents() {
    global $conn;
    
    $class_id = $_GET['class_id'] ?? null;
    
    if (!$class_id) {
        echo json_encode(['success' => false, 'message' => 'Class ID is required']);
        return;
    }
    
    $today = date('Y-m-d');
    
    $query = "SELECT s.id, s.first_name, s.last_name, s.registration_number, s.photo_path,
              a.attendance_status, a.created_at as attendance_time
              FROM students s
              LEFT JOIN attendance a ON s.id = a.student_id AND DATE(a.created_at) = ?
              WHERE s.class_id = ?
              ORDER BY s.first_name";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("si", $today, $class_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $students = [];
    
    while ($row = $result->fetch_assoc()) {
        $students[] = $row;
    }
    
    echo json_encode(['success' => true, 'students' => $students]);
    $stmt->close();
}

function takeAttendance() {
    global $conn;
    
    $student_id = $_POST['student_id'] ?? null;
    $status = $_POST['status'] ?? 'present';
    
    if (!$student_id) {
        echo json_encode(['success' => false, 'message' => 'Student ID is required']);
        return;
    }
    
    $today = date('Y-m-d');
    
    $checkQuery = "SELECT id FROM attendance WHERE student_id = ? AND DATE(created_at) = ?";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->bind_param("is", $student_id, $today);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows > 0) {
        $updateQuery = "UPDATE attendance SET attendance_status = ? WHERE student_id = ? AND DATE(created_at) = ?";
        $updateStmt = $conn->prepare($updateQuery);
        $updateStmt->bind_param("sis", $status, $student_id, $today);
        
        if ($updateStmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Attendance updated']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error updating attendance']);
        }
        $updateStmt->close();
    } else {
        $insertQuery = "INSERT INTO attendance (student_id, attendance_status, created_at) VALUES (?, ?, NOW())";
        $insertStmt = $conn->prepare($insertQuery);
        $insertStmt->bind_param("is", $student_id, $status);
        
        if ($insertStmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Attendance recorded']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error recording attendance']);
        }
        $insertStmt->close();
    }
    
    $checkStmt->close();
}

function getAttendanceHistory() {
    global $conn, $supervisor_id, $school_id;
    
    $class_id = $_GET['class_id'] ?? null;
    $limit = $_GET['limit'] ?? 30;
    
    $query = "SELECT DATE(a.created_at) as date, 
              COUNT(DISTINCT CASE WHEN a.attendance_status = 'present' THEN a.student_id END) as present,
              COUNT(DISTINCT CASE WHEN a.attendance_status != 'present' THEN a.student_id END) as absent,
              COUNT(DISTINCT a.student_id) as total
              FROM attendance a
              JOIN students s ON a.student_id = s.id
              WHERE s.class_id = ?
              GROUP BY DATE(a.created_at)
              ORDER BY DATE(a.created_at) DESC
              LIMIT ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $class_id, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    $history = [];
    
    while ($row = $result->fetch_assoc()) {
        $history[] = $row;
    }
    
    echo json_encode(['success' => true, 'history' => $history]);
    $stmt->close();
}
?>
