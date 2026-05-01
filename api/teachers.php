<?php
header('Content-Type: application/json');
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Check if getting single teacher by ID
    if (isset($_GET['id'])) {
        $id = $_GET['id'];
        $stmt = $conn->prepare("SELECT * FROM users WHERE id = ? AND role = 'teacher'");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $teacher = $result->fetch_assoc();
        
        if ($teacher) {
            echo json_encode([
                'success' => true,
                'teacher' => $teacher
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Teacher not found'
            ]);
        }
        $stmt->close();
    } else {
        // Get all teachers with their classes and subjects
        $result = $conn->query("
            SELECT u.id, u.first_name, u.last_name, u.email, u.photo_path,
                   GROUP_CONCAT(DISTINCT CONCAT(c.name, ' (', c.level, ')') SEPARATOR ', ') as classes,
                   GROUP_CONCAT(DISTINCT s.name SEPARATOR ', ') as subjects
            FROM users u
            LEFT JOIN classes c ON c.teacher_id = u.id
            LEFT JOIN class_subjects cs ON cs.teacher_id = u.id
            LEFT JOIN subjects s ON cs.subject_id = s.id
            WHERE u.role = 'teacher'
            GROUP BY u.id
            ORDER BY u.last_name, u.first_name
        ");
        $teachers = [];
        while ($row = $result->fetch_assoc()) {
            $teachers[] = $row;
        }
        
        echo json_encode([
            'success' => true,
            'teachers' => $teachers
        ]);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'delete') {
        $id = $_POST['id'] ?? '';
        
        if (empty($id)) {
            echo json_encode(['success' => false, 'message' => 'Invalid teacher ID']);
            exit;
        }
        
        // Check if teacher has classes assigned
        $checkStmt = $conn->prepare("SELECT COUNT(*) as count FROM classes WHERE teacher_id = ?");
        $checkStmt->bind_param("i", $id);
        $checkStmt->execute();
        $result = $checkStmt->get_result();
        $row = $result->fetch_assoc();
        
        if ($row['count'] > 0) {
            echo json_encode(['success' => false, 'message' => 'Cannot delete teacher with assigned classes']);
            exit;
        }
        
        // Check if teacher has periods
        $checkStmt = $conn->prepare("SELECT COUNT(*) as count FROM periods WHERE teacher_id = ?");
        $checkStmt->bind_param("i", $id);
        $checkStmt->execute();
        $result = $checkStmt->get_result();
        $row = $result->fetch_assoc();
        
        if ($row['count'] > 0) {
            echo json_encode(['success' => false, 'message' => 'Cannot delete teacher with existing periods']);
            exit;
        }
        
        // Get teacher data to delete photo if exists
        $stmt = $conn->prepare("SELECT photo_path FROM users WHERE id = ? AND role = 'teacher'");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $teacher = $result->fetch_assoc();
        
        // Delete photo file if exists
        if (!empty($teacher['photo_path']) && file_exists('../' . $teacher['photo_path'])) {
            unlink('../' . $teacher['photo_path']);
        }
        
        // Delete teacher
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'teacher'");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Teacher deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error deleting teacher']);
        }
        
        $stmt->close();
    } else {
        // Add new teacher
        $firstName = $_POST['first_name'] ?? '';
        $lastName = $_POST['last_name'] ?? '';
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        
        if (empty($firstName) || empty($lastName) || empty($email) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'Please fill in all required fields']);
            exit;
        }
        
        // Handle photo upload
        $photoPath = '';
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = '../uploads/photos/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $photoName = uniqid() . '_' . basename($_FILES['photo']['name']);
            $photoPath = 'uploads/photos/' . $photoName;
            
            if (!move_uploaded_file($_FILES['photo']['tmp_name'], $uploadDir . $photoName)) {
                echo json_encode(['success' => false, 'message' => 'Error uploading photo']);
                exit;
            }
        }
        
        // Hash password
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert teacher
        $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, password_hash, role, photo_path) VALUES (?, ?, ?, ?, 'teacher', ?)");
        $stmt->bind_param("sssss", $firstName, $lastName, $email, $passwordHash, $photoPath);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Teacher added successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error adding teacher']);
        }
        
        $stmt->close();
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

$conn->close();
?>