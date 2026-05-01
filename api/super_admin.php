<?php
header('Content-Type: application/json');
require_once '../config/database.php';
session_start();

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'super_admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? 'stats';
$postData = $_POST;

switch ($action) {
    case 'profile':
        getProfile();
        break;
    case 'stats':
        getStats();
        break;
    case 'schools':
        getSchools();
        break;
    case 'teachers':
        getAllTeachers();
        break;
    case 'admins':
        getAdmins();
        break;
    case 'create_school':
        createSchool($postData);
        break;
    case 'create_admin':
        createAdmin($postData);
        break;
    case 'delete_school':
        deleteSchool($postData);
        break;
    case 'update_school':
        updateSchool($postData);
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}

function getProfile() {
    global $conn;
    
    $userId = $_SESSION['user']['id'];
    
    $stmt = $conn->prepare("SELECT id, first_name, last_name, email, photo_path, created_at FROM users WHERE id = ? AND role = 'super_admin'");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        echo json_encode(['success' => true, 'user' => $row]);
    } else {
        echo json_encode(['success' => false, 'message' => 'User not found']);
    }
    $stmt->close();
}

function getStats() {
    global $conn;
    
    $stats = [];
    
    // Total schools
    $result = $conn->query("SELECT COUNT(*) as count FROM schools WHERE status = 'active'");
    $stats['total_schools'] = $result->fetch_assoc()['count'];
    
    // Total students
    $result = $conn->query("SELECT COUNT(*) as count FROM students");
    $stats['total_students'] = $result->fetch_assoc()['count'];
    
    // Total admins
    $result = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'");
    $stats['total_admins'] = $result->fetch_assoc()['count'];
    
    // Total supervisors
    $result = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'supervisor'");
    $stats['total_supervisors'] = $result->fetch_assoc()['count'];
    
    // Today's attendance
    $today = date('Y-m-d');
    $result = $conn->query("SELECT COUNT(DISTINCT student_id) as count FROM attendance WHERE DATE(timestamp) = '$today' AND status = 'present'");
    $stats['today_attendance'] = $result->fetch_assoc()['count'];
    
    echo json_encode(['success' => true, 'stats' => $stats]);
}

function getSchools() {
    global $conn;
    
    $query = "SELECT s.*, 
              COUNT(DISTINCT u.id) as admin_count,
              COUNT(DISTINCT c.id) as class_count,
              COUNT(DISTINCT st.id) as student_count
              FROM schools s
              LEFT JOIN users u ON s.id = u.school_id AND u.role = 'admin'
              LEFT JOIN classes c ON s.id = c.school_id
              LEFT JOIN students st ON s.id = st.school_id
              GROUP BY s.id
              ORDER BY s.created_at DESC";
    
    $result = $conn->query($query);
    $schools = [];
    
    while ($row = $result->fetch_assoc()) {
        $schools[] = $row;
    }
    
    echo json_encode(['success' => true, 'schools' => $schools]);
}

function getAllTeachers() {
    global $conn;
    
    $query = "SELECT u.id, u.first_name, u.last_name, u.email, u.status, u.created_at,
              s.school_name, s.code as school_code
              FROM users u
              LEFT JOIN schools s ON u.school_id = s.id
              WHERE u.role = 'teacher'
              ORDER BY u.created_at DESC
              LIMIT 100";
    
    $result = $conn->query($query);
    $teachers = [];
    
    while ($row = $result->fetch_assoc()) {
        $teachers[] = $row;
    }
    
    echo json_encode(['success' => true, 'teachers' => $teachers]);
}

function getAdmins() {
    global $conn;
    
    $query = "SELECT u.id, u.first_name, u.last_name, u.email, u.status,
              s.name as school_name, s.code as school_code, s.education_type
              FROM users u
              LEFT JOIN schools s ON u.school_id = s.id
              WHERE u.role = 'admin'
              ORDER BY s.name, u.first_name";
    
    $result = $conn->query($query);
    $admins = [];
    
    while ($row = $result->fetch_assoc()) {
        $admins[] = $row;
    }
    
    echo json_encode(['success' => true, 'admins' => $admins]);
}

function createSchool($postData) {
    global $conn;
    
    $name = $postData['name'] ?? null;
    $motto = $postData['motto'] ?? null;
    $address = $postData['address'] ?? null;
    $phone = $postData['phone'] ?? null;
    $email = $postData['email'] ?? null;
    $educationType = $postData['education_type'] ?? null;
    $region = $postData['region'] ?? null;
    
    if (!$name || !$educationType || !$region) {
        echo json_encode(['success' => false, 'message' => 'School name, education type, and region are required']);
        return;
    }
    
    $stmt = $conn->prepare("INSERT INTO schools (name, motto, address, phone, email, education_type, region) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssss", $name, $motto, $address, $phone, $email, $educationType, $region);
    
    if (!$stmt->execute()) {
        echo json_encode(['success' => false, 'message' => 'Error creating school: ' . $stmt->error]);
        $stmt->close();
        return;
    }
    
    $schoolId = $conn->insert_id;
    
    // Auto-create sections based on education type
    if ($educationType === 'Anglophone') {
        $conn->query("INSERT INTO sections (school_id, name) VALUES ($schoolId, 'English Section')");
    } elseif ($educationType === 'Francophone') {
        $conn->query("INSERT INTO sections (school_id, name) VALUES ($schoolId, 'French Section')");
    } elseif ($educationType === 'Bilingual') {
        $conn->query("INSERT INTO sections (school_id, name) VALUES ($schoolId, 'English Section')");
        $conn->query("INSERT INTO sections (school_id, name) VALUES ($schoolId, 'French Section')");
    }
    
    echo json_encode(['success' => true, 'message' => 'School created successfully', 'school_id' => $schoolId]);
    $stmt->close();
}

function createAdmin($postData) {
    global $conn;
    
    $schoolId = $postData['school_id'] ?? null;
    $firstName = $postData['first_name'] ?? null;
    $lastName = $postData['last_name'] ?? null;
    $email = $postData['email'] ?? null;
    $password = $postData['password'] ?? null;
    
    if (!$schoolId || !$firstName || !$lastName || !$email || !$password) {
        echo json_encode(['success' => false, 'message' => 'All fields are required']);
        return;
    }
    
    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
    $role = 'admin';
    
    $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, password_hash, role, school_id) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssi", $firstName, $lastName, $email, $hashedPassword, $role, $schoolId);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Admin created successfully']);
        $stmt->close();
        return;
    }
    
    echo json_encode(['success' => false, 'message' => 'Error creating admin: ' . $stmt->error]);
    $stmt->close();
}

function deleteSchool($postData) {
    global $conn;
    
    $schoolId = $postData['school_id'] ?? null;
    
    if (!$schoolId) {
        echo json_encode(['success' => false, 'message' => 'School ID is required']);
        return;
    }
    
    $stmt = $conn->prepare("DELETE FROM schools WHERE id = ?");
    $stmt->bind_param("i", $schoolId);
    
    if (!$stmt->execute()) {
        echo json_encode(['success' => false, 'message' => 'Error deleting school']);
        $stmt->close();
        return;
    }
    
    echo json_encode(['success' => true, 'message' => 'School deleted successfully']);
    $stmt->close();
}

function updateSchool($postData) {
    global $conn;
    
    $schoolId = $postData['school_id'] ?? null;
    $name = $postData['name'] ?? null;
    $motto = $postData['motto'] ?? null;
    $region = $postData['region'] ?? null;
    $educationType = $postData['education_type'] ?? null;
    
    if (!$schoolId) {
        echo json_encode(['success' => false, 'message' => 'School ID is required']);
        return;
    }
    
    $stmt = $conn->prepare("UPDATE schools SET name = ?, motto = ?, region = ?, education_type = ? WHERE id = ?");
    $stmt->bind_param("ssssi", $name, $motto, $region, $educationType, $schoolId);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'School updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error updating school']);
    }
    $stmt->close();
}
?>
