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
if (!$school_id && $_SESSION['user']['role'] !== 'super_admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'No school assigned']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Check if getting single student by ID
    if (isset($_GET['id'])) {
        $id = $_GET['id'];
        $stmt = $conn->prepare("
            SELECT s.*, c.name as class_name 
            FROM students s 
            JOIN classes c ON s.class_id = c.id 
            WHERE s.id = ? AND s.school_id = ?
        ");
        $stmt->bind_param("ii", $id, $school_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $student = $result->fetch_assoc();
        
        if ($student) {
            echo json_encode([
                'success' => true,
                'student' => $student
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Student not found'
            ]);
        }
        $stmt->close();
    } elseif (isset($_GET['class_id'])) {
        // Get students by class ID
        $class_id = $_GET['class_id'];
        $stmt = $conn->prepare("
            SELECT s.*, c.name as class_name 
            FROM students s 
            JOIN classes c ON s.class_id = c.id 
            WHERE s.class_id = ? AND s.school_id = ?
            ORDER BY s.last_name, s.first_name
        ");
        $stmt->bind_param("ii", $class_id, $school_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $students = [];
        while ($row = $result->fetch_assoc()) {
            $students[] = $row;
        }
        
        echo json_encode([
            'success' => true,
            'students' => $students
        ]);
        $stmt->close();
    } else {
        // Get all students for this school
        $stmt = $conn->prepare("
            SELECT s.*, c.name as class_name 
            FROM students s 
            JOIN classes c ON s.class_id = c.id 
            WHERE s.school_id = ?
            ORDER BY s.last_name, s.first_name
        ");
        $stmt->bind_param("i", $school_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $students = [];
        while ($row = $result->fetch_assoc()) {
            $students[] = $row;
        }
        $stmt->close();
        
        echo json_encode([
            'success' => true,
            'students' => $students
        ]);
        exit;
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'delete') {
        $id = $_POST['id'] ?? '';
        
        if (empty($id)) {
            echo json_encode(['success' => false, 'message' => 'Invalid student ID']);
            exit;
        }
        
        // Get student data to verify school_id and delete photo if exists
        $stmt = $conn->prepare("SELECT photo_path FROM students WHERE id = ? AND school_id = ?");
        $stmt->bind_param("ii", $id, $school_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $student = $result->fetch_assoc();
        
        if (!$student) {
            echo json_encode(['success' => false, 'message' => 'Student not found']);
            exit;
        }
        
        // Delete photo file if exists
        if (!empty($student['photo_path']) && file_exists('../' . $student['photo_path'])) {
            unlink('../' . $student['photo_path']);
        }
        
        // Delete student
        $stmt = $conn->prepare("DELETE FROM students WHERE id = ? AND school_id = ?");
        $stmt->bind_param("ii", $id, $school_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Student deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error deleting student']);
        }
        
        $stmt->close();
    } else {
        // Add new student
        $firstName = $_POST['first_name'] ?? '';
        $lastName = $_POST['last_name'] ?? '';
        $classId = $_POST['class_id'] ?? '';
        $dateOfBirth = $_POST['date_of_birth'] ?? '';
        $registrationNumber = $_POST['registration_number'] ?? '';
        
        if (empty($firstName) || empty($lastName) || empty($classId)) {
            echo json_encode(['success' => false, 'message' => 'Please fill in all required fields']);
            exit;
        }
        
        // Verify class belongs to this school
        $stmt = $conn->prepare("SELECT id FROM classes WHERE id = ? AND school_id = ?");
        $stmt->bind_param("ii", $classId, $school_id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid class']);
            exit;
        }
        $stmt->close();
        
        // Auto-generate registration number if not provided
        if (empty($registrationNumber)) {
            $registrationNumber = 'STU-' . time() . '-' . rand(1000, 9999);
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
        
        // Generate QR code data
        $qrData = json_encode([
            'student_id' => 0,
            'registration_number' => $registrationNumber,
            'name' => $firstName . ' ' . $lastName,
            'school_id' => $school_id
        ]);
        
        // Insert student
        $stmt = $conn->prepare("INSERT INTO students (first_name, last_name, class_id, photo_path, date_of_birth, registration_number, qr_code_data, school_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssissssi", $firstName, $lastName, $classId, $photoPath, $dateOfBirth, $registrationNumber, $qrData, $school_id);
        
        if ($stmt->execute()) {
            $studentId = $conn->insert_id;
            
            // Update QR code with student ID
            $qrData = json_encode([
                'student_id' => $studentId,
                'registration_number' => $registrationNumber,
                'name' => $firstName . ' ' . $lastName,
                'school_id' => $school_id
            ]);
            
            $updateStmt = $conn->prepare("UPDATE students SET qr_code_data = ? WHERE id = ?");
            $updateStmt->bind_param("si", $qrData, $studentId);
            $updateStmt->execute();
            
            echo json_encode(['success' => true, 'message' => 'Student added successfully', 'student_id' => $studentId]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error adding student']);
        }
        
        $stmt->close();
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

$conn->close();
?>