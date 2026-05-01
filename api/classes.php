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
    // Check if getting single class by ID
    if (isset($_GET['id'])) {
        $id = $_GET['id'];
        $stmt = $conn->prepare("
            SELECT c.*, sy.year as school_year,
            (SELECT COUNT(*) FROM students WHERE class_id = c.id) as student_count
            FROM classes c 
            JOIN school_years sy ON c.school_year_id = sy.id 
            WHERE c.id = ? AND c.school_id = ?
        ");
        $stmt->bind_param("ii", $id, $school_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $class = $result->fetch_assoc();
        
        if ($class) {
            echo json_encode([
                'success' => true,
                'class' => $class
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Class not found'
            ]);
        }
        $stmt->close();
    } else {
        // Get all classes for this school
        $stmt = $conn->prepare("
            SELECT c.*, sy.year as school_year, sec.name as section_name
            FROM classes c 
            JOIN school_years sy ON c.school_year_id = sy.id 
            LEFT JOIN sections sec ON c.section_id = sec.id
            WHERE c.school_id = ?
            ORDER BY sec.name, c.name
        ");
        $stmt->bind_param("i", $school_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $classes = [];
        while ($row = $result->fetch_assoc()) {
            $classes[] = $row;
        }
        $stmt->close();
        
        echo json_encode([
            'success' => true,
            'classes' => $classes
        ]);
        exit;
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'delete') {
        $id = $_POST['id'] ?? '';
        
        if (empty($id)) {
            echo json_encode(['success' => false, 'message' => 'Invalid class ID']);
            exit;
        }
        
        // Check if class has students
        $checkStmt = $conn->prepare("SELECT COUNT(*) as count FROM students WHERE class_id = ? AND school_id = ?");
        $checkStmt->bind_param("ii", $id, $school_id);
        $checkStmt->execute();
        $result = $checkStmt->get_result();
        $row = $result->fetch_assoc();
        
        if ($row['count'] > 0) {
            echo json_encode(['success' => false, 'message' => 'Cannot delete class with existing students']);
            exit;
        }
        
        // Check if class has periods
        $checkStmt = $conn->prepare("SELECT COUNT(*) as count FROM periods WHERE class_id = ? AND school_id = ?");
        $checkStmt->bind_param("ii", $id, $school_id);
        $checkStmt->execute();
        $result = $checkStmt->get_result();
        $row = $result->fetch_assoc();
        
        if ($row['count'] > 0) {
            echo json_encode(['success' => false, 'message' => 'Cannot delete class with existing periods']);
            exit;
        }
        
        $stmt = $conn->prepare("DELETE FROM classes WHERE id = ? AND school_id = ?");
        $stmt->bind_param("ii", $id, $school_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Class deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error deleting class']);
        }
        
        $stmt->close();
    } else {
        // Add new class
        $name = $_POST['name'] ?? '';
        $level = $_POST['level'] ?? '';
        $schoolYearId = $_POST['school_year_id'] ?? '';
        
        if (empty($name) || empty($level) || empty($schoolYearId)) {
            echo json_encode(['success' => false, 'message' => 'Please fill in all fields']);
            exit;
        }
        
        $stmt = $conn->prepare("INSERT INTO classes (name, level, school_year_id, school_id) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssii", $name, $level, $schoolYearId, $school_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Class added successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error adding class']);
        }
        
        $stmt->close();
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

$conn->close();
?>