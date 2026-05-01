<?php
header('Content-Type: application/json');
require_once '../config/database.php';
session_start();

if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$school_id = $_SESSION['user']['school_id'] ?? null;
if (!$school_id) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'No school assigned']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? 'list';
    
    if ($action === 'assigned_classes') {
        // Get classes assigned to this supervisor
        $supervisor_id = $_SESSION['user']['id'];
        $stmt = $conn->prepare("
            SELECT DISTINCT c.id, c.name, c.level, s.name as section_name,
                   (SELECT COUNT(*) FROM students WHERE class_id = c.id) as total_students
            FROM classes c
            LEFT JOIN sections s ON c.section_id = s.id
            WHERE c.supervisor_id = ? AND c.school_id = ?
            ORDER BY c.name
        ");
        $stmt->bind_param("ii", $supervisor_id, $school_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $classes = [];
        while ($row = $result->fetch_assoc()) {
            $classes[] = $row;
        }
        $stmt->close();
        
        echo json_encode(['success' => true, 'classes' => $classes]);
    } elseif ($action === 'class_students') {
        // Get all students in a class
        $class_id = $_GET['class_id'] ?? 0;
        $session_id = $_GET['session_id'] ?? 0;
        
        if (!$class_id || !$session_id) {
            echo json_encode(['success' => false, 'message' => 'Class ID and Session ID are required']);
            exit;
        }
        
        // Verify class belongs to this school
        $stmt = $conn->prepare("SELECT id FROM classes WHERE id = ? AND school_id = ?");
        $stmt->bind_param("ii", $class_id, $school_id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid class']);
            exit;
        }
        $stmt->close();
        
        // Get students with their attendance status for this session
        $stmt = $conn->prepare("
            SELECT s.id, s.first_name, s.last_name, s.registration_number, s.photo_path,
                   COALESCE(a.status, 'not_scanned') as status,
                   a.scan_time
            FROM students s
            WHERE s.class_id = ? AND s.school_id = ?
            LEFT JOIN attendance a ON a.student_id = s.id AND a.session_id = ? AND a.class_id = ?
            ORDER BY s.last_name, s.first_name
        ");
        $stmt->bind_param("iiii", $class_id, $school_id, $session_id, $class_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $students = [];
        while ($row = $result->fetch_assoc()) {
            $students[] = $row;
        }
        $stmt->close();
        
        echo json_encode(['success' => true, 'students' => $students]);
    } elseif ($action === 'attendance_summary') {
        // Get attendance summary for a class in a session
        $class_id = $_GET['class_id'] ?? 0;
        $session_id = $_GET['session_id'] ?? 0;
        
        if (!$class_id || !$session_id) {
            echo json_encode(['success' => false, 'message' => 'Class ID and Session ID are required']);
            exit;
        }
        
        $stmt = $conn->prepare("
            SELECT 
                COUNT(DISTINCT s.id) as total_students,
                SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_count,
                SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent_count,
                SUM(CASE WHEN a.status = 'not_scanned' THEN 1 ELSE 0 END) as not_scanned_count
            FROM students s
            LEFT JOIN attendance a ON a.student_id = s.id AND a.session_id = ? AND a.class_id = ?
            WHERE s.class_id = ? AND s.school_id = ?
        ");
        $stmt->bind_param("iiii", $session_id, $class_id, $class_id, $school_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $summary = $result->fetch_assoc();
        $stmt->close();
        
        if ($summary['total_students'] > 0) {
            $summary['attendance_percentage'] = round(($summary['present_count'] / $summary['total_students']) * 100, 2);
        } else {
            $summary['attendance_percentage'] = 0;
        }
        
        echo json_encode(['success' => true, 'summary' => $summary]);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $action = $data['action'] ?? '';
    
    if ($action === 'scan_qr') {
        $qr_data = $data['qr_data'] ?? '';
        $session_id = $data['session_id'] ?? 0;
        $class_id = $data['class_id'] ?? 0;
        
        if (empty($qr_data) || !$session_id || !$class_id) {
            echo json_encode(['success' => false, 'message' => 'QR data, session ID, and class ID are required']);
            exit;
        }
        
        // Decode QR data
        $qrInfo = json_decode($qr_data, true);
        if (!$qrInfo || !isset($qrInfo['student_id'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid QR code']);
            exit;
        }
        
        $student_id = $qrInfo['student_id'];
        
        // Verify session belongs to this school and is active
        $stmt = $conn->prepare("
            SELECT * FROM sessions 
            WHERE id = ? AND school_id = ? AND status = 'active'
        ");
        $stmt->bind_param("ii", $session_id, $school_id);
        $stmt->execute();
        $session = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!$session) {
            echo json_encode(['success' => false, 'message' => 'Session not found or not active']);
            exit;
        }
        
        // Verify student belongs to this class and school
        $stmt = $conn->prepare("
            SELECT * FROM students 
            WHERE id = ? AND class_id = ? AND school_id = ?
        ");
        $stmt->bind_param("iii", $student_id, $class_id, $school_id);
        $stmt->execute();
        $student = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!$student) {
            echo json_encode(['success' => false, 'message' => 'Student not found in this class']);
            exit;
        }
        
        // Check if attendance already recorded
        $stmt = $conn->prepare("
            SELECT id FROM attendance 
            WHERE session_id = ? AND student_id = ? AND class_id = ?
        ");
        $stmt->bind_param("iii", $session_id, $student_id, $class_id);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if ($existing) {
            echo json_encode(['success' => false, 'message' => 'Attendance already recorded for this student']);
            exit;
        }
        
        // Record attendance
        $supervisor_id = $_SESSION['user']['id'];
        $status = 'present';
        $stmt = $conn->prepare("
            INSERT INTO attendance (session_id, class_id, student_id, school_id, status, scanned_by, scan_time)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->bind_param("iiiiis", $session_id, $class_id, $student_id, $school_id, $status, $supervisor_id);
        
        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'message' => "Attendance recorded for {$student['first_name']} {$student['last_name']}"
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error recording attendance']);
        }
        $stmt->close();
    } elseif ($action === 'mark_absent') {
        $student_id = $data['student_id'] ?? 0;
        $session_id = $data['session_id'] ?? 0;
        $class_id = $data['class_id'] ?? 0;
        
        if (!$student_id || !$session_id || !$class_id) {
            echo json_encode(['success' => false, 'message' => 'Student ID, session ID, and class ID are required']);
            exit;
        }
        
        // Verify student belongs to this class and school
        $stmt = $conn->prepare("
            SELECT id FROM students 
            WHERE id = ? AND class_id = ? AND school_id = ?
        ");
        $stmt->bind_param("iii", $student_id, $class_id, $school_id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid student']);
            exit;
        }
        $stmt->close();
        
        // Check if attendance already recorded
        $stmt = $conn->prepare("
            SELECT id FROM attendance 
            WHERE session_id = ? AND student_id = ? AND class_id = ?
        ");
        $stmt->bind_param("iii", $session_id, $student_id, $class_id);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if ($existing) {
            echo json_encode(['success' => false, 'message' => 'Attendance already recorded for this student']);
            exit;
        }
        
        // Record absent
        $supervisor_id = $_SESSION['user']['id'];
        $status = 'absent';
        $stmt = $conn->prepare("
            INSERT INTO attendance (session_id, class_id, student_id, school_id, status, scanned_by, scan_time)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->bind_param("iiiiis", $session_id, $class_id, $student_id, $school_id, $status, $supervisor_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Student marked as absent']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error marking student as absent']);
        }
        $stmt->close();
    }
}

$conn->close();
?>
