<?php
header('Content-Type: application/json');
require_once '../config/database.php';
session_start();

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$schoolId = $_SESSION['user']['school_id'];
if (!$schoolId) {
    echo json_encode(['success' => false, 'message' => 'No school assigned']);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? 'stats';

switch ($action) {
    case 'stats':
        getStats();
        break;
    case 'sections':
        getSections();
        break;
    case 'create_section':
        createSection();
        break;
    case 'supervisors':
        getSupervisors();
        break;
    case 'create_supervisor':
        createSupervisor();
        break;
    case 'assign_supervisor':
        assignSupervisor();
        break;
    case 'reports':
        getReports();
        break;
    case 'teacher_approvals':
        getTeacherApprovals();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}

function getStats() {
    global $conn, $schoolId;
    
    $stats = [];
    
    // Total students
    $result = $conn->query("SELECT COUNT(*) as count FROM students WHERE school_id = $schoolId");
    $stats['total_students'] = $result->fetch_assoc()['count'];
    
    // Total supervisors
    $result = $conn->query("SELECT COUNT(*) as count FROM users WHERE school_id = $schoolId AND role = 'supervisor'");
    $stats['total_supervisors'] = $result->fetch_assoc()['count'];
    
    // Total classes
    $result = $conn->query("SELECT COUNT(*) as count FROM classes WHERE school_id = $schoolId");
    $stats['total_classes'] = $result->fetch_assoc()['count'];
    
    // Today's attendance
    $today = date('Y-m-d');
    $result = $conn->query("SELECT COUNT(DISTINCT student_id) as count FROM attendance WHERE school_id = $schoolId AND DATE(timestamp) = '$today' AND status = 'present'");
    $stats['today_present'] = $result->fetch_assoc()['count'];
    
    echo json_encode(['success' => true, 'stats' => $stats]);
}

function getSections() {
    global $conn, $schoolId;
    
    $query = "SELECT s.*, COUNT(DISTINCT c.id) as class_count, COUNT(DISTINCT st.id) as student_count
              FROM sections s
              LEFT JOIN classes c ON s.id = c.section_id
              LEFT JOIN students st ON s.id = st.section_id
              WHERE s.school_id = $schoolId
              GROUP BY s.id";
    
    $result = $conn->query($query);
    $sections = [];
    
    while ($row = $result->fetch_assoc()) {
        $sections[] = $row;
    }
    
    echo json_encode(['success' => true, 'sections' => $sections]);
}

function createSection() {
    global $conn, $schoolId;
    
    $name = isset($_POST['name']) ? trim($_POST['name']) : null;
    
    if (!$name) {
        echo json_encode(['success' => false, 'message' => 'Section name is required']);
        return;
    }
    
    $stmt = $conn->prepare("INSERT INTO sections (school_id, name) VALUES (?, ?)");
    $stmt->bind_param("is", $schoolId, $name);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Section created successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error creating section: ' . $stmt->error]);
    }
    $stmt->close();
}

function getSupervisors() {
    global $conn, $schoolId;
    
    $query = "SELECT u.*, COUNT(DISTINCT sc.class_id) as assigned_classes
              FROM users u
              LEFT JOIN supervisor_classes sc ON u.id = sc.supervisor_id
              WHERE u.school_id = $schoolId AND u.role = 'supervisor'
              GROUP BY u.id";
    
    $result = $conn->query($query);
    $supervisors = [];
    
    while ($row = $result->fetch_assoc()) {
        $supervisors[] = $row;
    }
    
    echo json_encode(['success' => true, 'supervisors' => $supervisors]);
}

function createSupervisor() {
    global $conn, $schoolId;
    
    $first_name = isset($_POST['first_name']) ? trim($_POST['first_name']) : null;
    $last_name = isset($_POST['last_name']) ? trim($_POST['last_name']) : null;
    $email = isset($_POST['email']) ? trim($_POST['email']) : null;
    $password = isset($_POST['password']) ? $_POST['password'] : null;
    
    if (!$first_name || !$last_name || !$email || !$password) {
        echo json_encode(['success' => false, 'message' => 'All fields are required']);
        return;
    }
    
    $hashed_password = password_hash($password, PASSWORD_BCRYPT);
    $role = 'supervisor';
    
    $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, password_hash, role, school_id) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssi", $first_name, $last_name, $email, $hashed_password, $role, $schoolId);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Supervisor created successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error creating supervisor: ' . $stmt->error]);
    }
    $stmt->close();
}

function assignSupervisor() {
    global $conn, $schoolId;
    
    $supervisor_id = isset($_POST['supervisor_id']) ? (int)$_POST['supervisor_id'] : null;
    $class_id = isset($_POST['class_id']) ? (int)$_POST['class_id'] : null;
    
    if (!$supervisor_id || !$class_id) {
        echo json_encode(['success' => false, 'message' => 'Supervisor and class are required']);
        return;
    }
    
    $stmt = $conn->prepare("INSERT INTO supervisor_classes (supervisor_id, class_id, school_id) VALUES (?, ?, ?)");
    $stmt->bind_param("iii", $supervisor_id, $class_id, $schoolId);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Supervisor assigned successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error assigning supervisor: ' . $stmt->error]);
    }
    $stmt->close();
}

function getReports() {
    global $conn, $schoolId;
    
    $query = "SELECT ar.*, c.name as class_name, u.first_name, u.last_name
              FROM attendance_reports ar
              JOIN classes c ON ar.class_id = c.id
              JOIN users u ON ar.supervisor_id = u.id
              WHERE ar.school_id = $schoolId
              ORDER BY ar.created_at DESC
              LIMIT 50";
    
    $result = $conn->query($query);
    $reports = [];
    
    while ($row = $result->fetch_assoc()) {
        $reports[] = $row;
    }
    
    echo json_encode(['success' => true, 'reports' => $reports]);
}

function getTeacherApprovals() {
    global $conn, $schoolId;
    
    $action = $_GET['sub_action'] ?? 'list';
    
    if ($action === 'count') {
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM pending_teacher_requests WHERE school_id = ? AND status = 'pending'");
        $stmt->bind_param("i", $schoolId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        echo json_encode(['success' => true, 'count' => $row['count']]);
        $stmt->close();
        return;
    }
    
    $stmt = $conn->prepare("
        SELECT id, email, teacher_name, subject, phone, created_at, status 
        FROM pending_teacher_requests 
        WHERE school_id = ? AND status = 'pending'
        ORDER BY created_at DESC
    ");
    $stmt->bind_param("i", $schoolId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $requests = [];
    while ($row = $result->fetch_assoc()) {
        $requests[] = $row;
    }
    
    echo json_encode(['success' => true, 'requests' => $requests]);
    $stmt->close();
}
?>
