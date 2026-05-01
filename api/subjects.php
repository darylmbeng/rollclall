<?php
header('Content-Type: application/json');
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Get subjects with class and teacher info
    if (isset($_GET['id'])) {
        $id = $_GET['id'];
        $stmt = $conn->prepare("
            SELECT cs.*, s.name as subject_name, s.code as subject_code, 
                   c.name as class_name, c.level as class_level,
                   u.first_name as teacher_first_name, u.last_name as teacher_last_name
            FROM class_subjects cs
            JOIN subjects s ON cs.subject_id = s.id
            JOIN classes c ON cs.class_id = c.id
            JOIN users u ON cs.teacher_id = u.id
            WHERE cs.id = ?
        ");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $subject = $result->fetch_assoc();
        
        if ($subject) {
            echo json_encode(['success' => true, 'subject' => $subject]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Subject not found']);
        }
        $stmt->close();
    } else {
        // Get all subjects with class and teacher info
        $result = $conn->query("
            SELECT cs.id, s.name as subject_name, s.code as subject_code, 
                   c.name as class_name, c.level as class_level,
                   u.first_name as teacher_first_name, u.last_name as teacher_last_name,
                   sec.name as section_name
            FROM class_subjects cs
            JOIN subjects s ON cs.subject_id = s.id
            JOIN classes c ON cs.class_id = c.id
            JOIN users u ON cs.teacher_id = u.id
            LEFT JOIN sections sec ON c.section_id = sec.id
            ORDER BY sec.name, c.name, s.name
        ");
        $subjects = [];
        while ($row = $result->fetch_assoc()) {
            $subjects[] = $row;
        }
        
        echo json_encode([
            'success' => true,
            'subjects' => $subjects
        ]);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'delete') {
        $id = $_POST['id'] ?? '';
        
        if (empty($id)) {
            echo json_encode(['success' => false, 'message' => 'Invalid subject ID']);
            exit;
        }
        
        $stmt = $conn->prepare("DELETE FROM class_subjects WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Subject removed successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error removing subject']);
        }
        $stmt->close();
    } elseif ($action === 'add_class_subject') {
        // Add subject to a class with teacher
        $subjectName = trim($_POST['subject_name'] ?? '');
        $subjectCode = strtoupper(trim($_POST['subject_code'] ?? ''));
        $classId = $_POST['class_id'] ?? '';
        $teacherId = $_POST['teacher_id'] ?? '';
        
        if (empty($subjectName) || empty($classId) || empty($teacherId)) {
            echo json_encode(['success' => false, 'message' => 'Please fill in all required fields']);
            exit;
        }
        
        // Check if subject exists, if not create it
        $stmt = $conn->prepare("SELECT id FROM subjects WHERE name = ? OR code = ?");
        $stmt->bind_param("ss", $subjectName, $subjectCode);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $subject = $result->fetch_assoc();
            $subjectId = $subject['id'];
        } else {
            // Create new subject
            if (empty($subjectCode)) {
                $subjectCode = strtoupper(substr($subjectName, 0, 3)) . '-' . rand(100, 999);
            }
            $stmt = $conn->prepare("INSERT INTO subjects (name, code) VALUES (?, ?)");
            $stmt->bind_param("ss", $subjectName, $subjectCode);
            $stmt->execute();
            $subjectId = $conn->insert_id;
        }
        $stmt->close();
        
        // Check if class_subject already exists
        $stmt = $conn->prepare("SELECT id FROM class_subjects WHERE class_id = ? AND subject_id = ?");
        $stmt->bind_param("ii", $classId, $subjectId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            echo json_encode(['success' => false, 'message' => 'This subject is already assigned to this class']);
            $stmt->close();
            exit;
        }
        $stmt->close();
        
        // Add subject to class with teacher
        $stmt = $conn->prepare("INSERT INTO class_subjects (class_id, subject_id, teacher_id) VALUES (?, ?, ?)");
        $stmt->bind_param("iii", $classId, $subjectId, $teacherId);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Subject added successfully to class']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error adding subject']);
        }
        $stmt->close();
    } else {
        // Add new subject (basic)
        $name = trim($_POST['name'] ?? '');
        $code = strtoupper(trim($_POST['code'] ?? ''));
        
        if (empty($name)) {
            echo json_encode(['success' => false, 'message' => 'Please fill in all required fields']);
            exit;
        }
        
        if (empty($code)) {
            $code = strtoupper(substr($name, 0, 3)) . '-' . rand(100, 999);
        }
        
        $stmt = $conn->prepare("INSERT INTO subjects (name, code) VALUES (?, ?)");
        $stmt->bind_param("ss", $name, $code);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Subject created successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error creating subject']);
        }
        $stmt->close();
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

$conn->close();
?>