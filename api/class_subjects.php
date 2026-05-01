<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$teacher_id = $_SESSION['user_id'];
$school_id = $_SESSION['school_id'];

// GET - List classes or subjects
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    
    // Get subjects for a specific class
    if (isset($_GET['class_id'])) {
        $class_id = $_GET['class_id'];
        
        $stmt = $conn->prepare("SELECT DISTINCT s.id, s.name, s.code 
            FROM subjects s 
            JOIN class_subjects cs ON s.id = cs.subject_id 
            WHERE cs.class_id = ? AND cs.teacher_id = ? 
            ORDER BY s.name");
        $stmt->bind_param("ii", $class_id, $teacher_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $subjects = [];
        while ($row = $result->fetch_assoc()) {
            $subjects[] = $row;
        }
        
        echo json_encode(['success' => true, 'subjects' => $subjects]);
    } 
    // Get all classes for teacher
    else {
        $stmt = $conn->prepare("SELECT DISTINCT c.id, c.name, c.level 
            FROM classes c 
            JOIN class_subjects cs ON c.id = cs.class_id 
            WHERE cs.teacher_id = ? AND c.school_id = ? 
            ORDER BY c.name");
        $stmt->bind_param("ii", $teacher_id, $school_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $classes = [];
        while ($row = $result->fetch_assoc()) {
            $classes[] = $row;
        }
        
        echo json_encode(['success' => true, 'classes' => $classes]);
    }
}
?>
