<?php
header('Content-Type: application/json');
require_once '../config/database.php';
session_start();

if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] !== 'admin' && $_SESSION['user']['role'] !== 'super_admin')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? null;
$school_id = $_SESSION['user']['school_id'] ?? null;

switch ($action) {
    case 'supervisors':
        getSupervisors();
        break;
    case 'create_supervisor':
        createSupervisor();
        break;
    case 'assign_supervisor':
        assignSupervisor();
        break;
    case 'remove_assignment':
        removeAssignment();
        break;
    case 'delete_supervisor':
        deleteSupervisor();
        break;
    case 'supervisor_classes':
        getSupervisorClasses();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}

function getSupervisors() {
    global $conn, $school_id;
    
    $query = "SELECT u.id, u.first_name, u.last_name, u.email, COUNT(sa.id) as assigned_classes
              FROM users u
              LEFT JOIN supervisor_assignments sa ON u.id = sa.supervisor_id
              WHERE u.role = 'supervisor' AND u.school_id = ?
              GROUP BY u.id
              ORDER BY u.first_name";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $school_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $supervisors = [];
    
    while ($row = $result->fetch_assoc()) {
        $supervisors[] = $row;
    }
    
    echo json_encode(['success' => true, 'supervisors' => $supervisors]);
    $stmt->close();
}

function createSupervisor() {
    global $conn, $school_id;
    
    $first_name = $_POST['first_name'] ?? null;
    $last_name = $_POST['last_name'] ?? null;
    $email = $_POST['email'] ?? null;
    $password = $_POST['password'] ?? null;
    
    if (!$first_name || !$last_name || !$email || !$password) {
        echo json_encode(['success' => false, 'message' => 'All fields are required']);
        return;
    }
    
    $hashed_password = password_hash($password, PASSWORD_BCRYPT);
    $role = 'supervisor';
    
    $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, password_hash, role, school_id, status) VALUES (?, ?, ?, ?, ?, ?, 'active')");
    $stmt->bind_param("sssssi", $first_name, $last_name, $email, $hashed_password, $role, $school_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Supervisor created successfully', 'supervisor_id' => $conn->insert_id]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error creating supervisor: ' . $stmt->error]);
    }
    $stmt->close();
}

function assignSupervisor() {
    global $conn, $school_id;
    
    $supervisor_id = $_POST['supervisor_id'] ?? null;
    $class_id = $_POST['class_id'] ?? null;
    
    if (!$supervisor_id || !$class_id) {
        echo json_encode(['success' => false, 'message' => 'Supervisor ID and Class ID are required']);
        return;
    }
    
    // Verify supervisor and class belong to this school
    $stmt = $conn->prepare("SELECT id FROM users WHERE id = ? AND school_id = ? AND role = 'supervisor'");
    $stmt->bind_param("ii", $supervisor_id, $school_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid supervisor']);
        return;
    }
    $stmt->close();
    
    $stmt = $conn->prepare("SELECT id FROM classes WHERE id = ? AND school_id = ?");
    $stmt->bind_param("ii", $class_id, $school_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid class']);
        return;
    }
    $stmt->close();
    
    $stmt = $conn->prepare("INSERT INTO supervisor_assignments (supervisor_id, class_id, school_id) VALUES (?, ?, ?)");
    $stmt->bind_param("iii", $supervisor_id, $class_id, $school_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Supervisor assigned to class successfully']);
    } else {
        if (strpos($stmt->error, 'Duplicate') !== false) {
            echo json_encode(['success' => false, 'message' => 'Supervisor is already assigned to this class']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error assigning supervisor: ' . $stmt->error]);
        }
    }
    $stmt->close();
}

function removeAssignment() {
    global $conn, $school_id;
    
    $assignment_id = $_POST['assignment_id'] ?? null;
    
    if (!$assignment_id) {
        echo json_encode(['success' => false, 'message' => 'Assignment ID is required']);
        return;
    }
    
    $stmt = $conn->prepare("DELETE FROM supervisor_assignments WHERE id = ? AND school_id = ?");
    $stmt->bind_param("ii", $assignment_id, $school_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Assignment removed successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error removing assignment']);
    }
    $stmt->close();
}

function deleteSupervisor() {
    global $conn, $school_id;
    
    $supervisor_id = $_POST['supervisor_id'] ?? null;
    
    if (!$supervisor_id) {
        echo json_encode(['success' => false, 'message' => 'Supervisor ID is required']);
        return;
    }
    
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND school_id = ? AND role = 'supervisor'");
    $stmt->bind_param("ii", $supervisor_id, $school_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Supervisor deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error deleting supervisor']);
    }
    $stmt->close();
}

function getSupervisorClasses() {
    global $conn, $school_id;
    
    $supervisor_id = $_GET['supervisor_id'] ?? null;
    
    if (!$supervisor_id) {
        echo json_encode(['success' => false, 'message' => 'Supervisor ID is required']);
        return;
    }
    
    // Verify supervisor belongs to this school
    $stmt = $conn->prepare("SELECT id FROM users WHERE id = ? AND school_id = ? AND role = 'supervisor'");
    $stmt->bind_param("ii", $supervisor_id, $school_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Supervisor not found']);
        return;
    }
    $stmt->close();
    
    $query = "SELECT c.id, c.name, c.level, s.name as school_name, COUNT(st.id) as student_count
              FROM supervisor_assignments sa
              JOIN classes c ON sa.class_id = c.id
              JOIN schools s ON sa.school_id = s.id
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
?>
