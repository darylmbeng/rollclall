<?php
header('Content-Type: application/json');
require_once '../config/database.php';
session_start();

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'supervisor') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$supervisor_id = $_SESSION['user']['id'];
$school_id = $_SESSION['user']['school_id'];

$action = $_GET['action'] ?? $_POST['action'] ?? 'stats';

switch ($action) {
    case 'stats':
        getStats();
        break;
    case 'assigned_classes':
        getAssignedClasses();
        break;
    case 'class_students':
        getClassStudents();
        break;
    case 'scan_qr':
        scanQR();
        break;
    case 'attendance_summary':
        getAttendanceSummary();
        break;
    case 'generate_report':
        generateReport();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}

function getStats() {
    global $conn, $supervisor_id, $school_id;
    
    $stats = [];
    
    // Assigned classes
    $result = $conn->query("SELECT COUNT(*) as count FROM supervisor_classes WHERE supervisor_id = $supervisor_id");
    $stats['assigned_classes'] = $result->fetch_assoc()['count'];
    
    // Total students in assigned classes
    $query = "SELECT COUNT(DISTINCT s.id) as count 
              FROM students s
              JOIN supervisor_classes sc ON s.class_id = sc.class_id
              WHERE sc.supervisor_id = $supervisor_id";
    $result = $conn->query($query);
    $stats['total_students'] = $result->fetch_assoc()['count'];
    
    // Today's attendance taken
    $today = date('Y-m-d');
    $query = "SELECT COUNT(DISTINCT a.student_id) as count
              FROM attendance a
              JOIN students s ON a.student_id = s.id
              JOIN supervisor_classes sc ON s.class_id = sc.class_id
              WHERE sc.supervisor_id = $supervisor_id 
              AND DATE(a.timestamp) = '$today'
              AND a.status = 'present'";
    $result = $conn->query($query);
    $stats['today_present'] = $result->fetch_assoc()['count'];
    
    echo json_encode(['success' => true, 'stats' => $stats]);
}

function getAssignedClasses() {
    global $conn, $supervisor_id;
    
    $query = "SELECT c.*, sec.name as section_name, COUNT(DISTINCT s.id) as student_count
              FROM classes c
              JOIN supervisor_classes sc ON c.id = sc.class_id
              LEFT JOIN sections sec ON c.section_id = sec.id
              LEFT JOIN students s ON c.id = s.class_id
              WHERE sc.supervisor_id = $supervisor_id
              GROUP BY c.id";
    
    $result = $conn->query($query);
    $classes = [];
    
    while ($row = $result->fetch_assoc()) {
        $classes[] = $row;
    }
    
    echo json_encode(['success' => true, 'classes' => $classes]);
}

function getClassStudents() {
    global $conn, $supervisor_id;
    
    $class_id = $_GET['class_id'] ?? null;
    
    if (!$class_id) {
        echo json_encode(['success' => false, 'message' => 'Class ID is required']);
        return;
    }
    
    // Verify supervisor has access to this class
    $check = $conn->query("SELECT id FROM supervisor_classes WHERE supervisor_id = $supervisor_id AND class_id = $class_id");
    if ($check->num_rows == 0) {
        echo json_encode(['success' => false, 'message' => 'Access denied to this class']);
        return;
    }
    
    $today = date('Y-m-d');
    $query = "SELECT s.*, 
              a.status as attendance_status,
              a.timestamp as scan_time
              FROM students s
              LEFT JOIN attendance a ON s.id = a.student_id AND DATE(a.timestamp) = '$today'
              WHERE s.class_id = $class_id
              ORDER BY s.last_name, s.first_name";
    
    $result = $conn->query($query);
    $students = [];
    
    while ($row = $result->fetch_assoc()) {
        $students[] = $row;
    }
    
    echo json_encode(['success' => true, 'students' => $students]);
}

function scanQR() {
    global $conn, $supervisor_id, $school_id;
    
    $qr_data = $_POST['qr_data'] ?? null;
    $class_id = $_POST['class_id'] ?? null;
    
    if (!$qr_data || !$class_id) {
        echo json_encode(['success' => false, 'message' => 'QR data and class ID are required']);
        return;
    }
    
    // Verify supervisor has access to this class
    $check = $conn->query("SELECT id FROM supervisor_classes WHERE supervisor_id = $supervisor_id AND class_id = $class_id");
    if ($check->num_rows == 0) {
        echo json_encode(['success' => false, 'message' => 'Access denied to this class']);
        return;
    }
    
    // Parse QR data
    $data = json_decode($qr_data, true);
    $student_id = $data['student_id'] ?? null;
    
    if (!$student_id) {
        echo json_encode(['success' => false, 'message' => 'Invalid QR code']);
        return;
    }
    
    // Verify student belongs to this class and school
    $query = "SELECT id, first_name, last_name FROM students WHERE id = $student_id AND class_id = $class_id AND school_id = $school_id";
    $result = $conn->query($query);
    
    if ($result->num_rows == 0) {
        echo json_encode(['success' => false, 'message' => 'Student not found in this class']);
        return;
    }
    
    $student = $result->fetch_assoc();
    
    // Check if already marked present today
    $today = date('Y-m-d');
    $check = $conn->query("SELECT id FROM attendance WHERE student_id = $student_id AND DATE(timestamp) = '$today'");
    
    if ($check->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Student already marked present today']);
        return;
    }
    
    // Mark attendance
    $stmt = $conn->prepare("INSERT INTO attendance (student_id, status, scanned_by, school_id) VALUES (?, 'present', ?, ?)");
    $stmt->bind_param("iii", $student_id, $supervisor_id, $school_id);
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true, 
            'message' => $student['first_name'] . ' ' . $student['last_name'] . ' marked present',
            'student' => $student
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error recording attendance']);
    }
    $stmt->close();
}

function getAttendanceSummary() {
    global $conn, $supervisor_id;
    
    $class_id = $_GET['class_id'] ?? null;
    $date = $_GET['date'] ?? date('Y-m-d');
    
    if (!$class_id) {
        echo json_encode(['success' => false, 'message' => 'Class ID is required']);
        return;
    }
    
    // Total students
    $result = $conn->query("SELECT COUNT(*) as count FROM students WHERE class_id = $class_id");
    $total = $result->fetch_assoc()['count'];
    
    // Present students
    $query = "SELECT COUNT(*) as count FROM attendance a
              JOIN students s ON a.student_id = s.id
              WHERE s.class_id = $class_id 
              AND DATE(a.timestamp) = '$date'
              AND a.status = 'present'";
    $result = $conn->query($query);
    $present = $result->fetch_assoc()['count'];
    
    $absent = $total - $present;
    $rate = $total > 0 ? round(($present / $total) * 100, 2) : 0;
    
    echo json_encode([
        'success' => true,
        'summary' => [
            'total' => $total,
            'present' => $present,
            'absent' => $absent,
            'rate' => $rate
        ]
    ]);
}

function generateReport() {
    global $conn, $supervisor_id, $school_id;
    
    $class_id = $_POST['class_id'] ?? null;
    $date = $_POST['date'] ?? date('Y-m-d');
    
    if (!$class_id) {
        echo json_encode(['success' => false, 'message' => 'Class ID is required']);
        return;
    }
    
    // Get attendance summary
    $total_query = $conn->query("SELECT COUNT(*) as count FROM students WHERE class_id = $class_id");
    $total = $total_query->fetch_assoc()['count'];
    
    $present_query = $conn->query("SELECT COUNT(*) as count FROM attendance a
                                   JOIN students s ON a.student_id = s.id
                                   WHERE s.class_id = $class_id 
                                   AND DATE(a.timestamp) = '$date'
                                   AND a.status = 'present'");
    $present = $present_query->fetch_assoc()['count'];
    $absent = $total - $present;
    
    // Save report
    $pdf_path = "attendance_report_" . $class_id . "_" . $date . ".pdf";
    $stmt = $conn->prepare("INSERT INTO attendance_reports (school_id, class_id, supervisor_id, date, pdf_path, present_count, absent_count, total_students) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iiisisii", $school_id, $class_id, $supervisor_id, $date, $pdf_path, $present, $absent, $total);
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Report generated successfully',
            'pdf_path' => $pdf_path
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error generating report']);
    }
    $stmt->close();
}
?>
