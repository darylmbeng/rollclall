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

// Get total classes
$stmt = $conn->prepare("SELECT COUNT(DISTINCT c.id) as total 
    FROM classes c 
    JOIN class_subjects cs ON c.id = cs.class_id 
    WHERE cs.teacher_id = ? AND c.school_id = ?");
$stmt->bind_param("ii", $teacher_id, $school_id);
$stmt->execute();
$total_classes = $stmt->get_result()->fetch_assoc()['total'];

// Get total students across all classes
$stmt = $conn->prepare("SELECT COUNT(DISTINCT s.id) as total 
    FROM students s 
    JOIN classes c ON s.class_id = c.id 
    JOIN class_subjects cs ON c.id = cs.class_id 
    WHERE cs.teacher_id = ? AND c.school_id = ?");
$stmt->bind_param("ii", $teacher_id, $school_id);
$stmt->execute();
$total_students = $stmt->get_result()->fetch_assoc()['total'];

// Get total subjects
$stmt = $conn->prepare("SELECT COUNT(DISTINCT s.id) as total 
    FROM subjects s 
    JOIN class_subjects cs ON s.id = cs.subject_id 
    WHERE cs.teacher_id = ?");
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$total_subjects = $stmt->get_result()->fetch_assoc()['total'];

// Get classes with details
$stmt = $conn->prepare("SELECT DISTINCT c.id, c.name, c.level,
    (SELECT COUNT(*) FROM students WHERE class_id = c.id) as student_count,
    (SELECT COUNT(*) FROM class_subjects WHERE class_id = c.id AND teacher_id = ?) as subject_count
    FROM classes c 
    JOIN class_subjects cs ON c.id = cs.class_id 
    WHERE cs.teacher_id = ? AND c.school_id = ?
    ORDER BY c.name");
$stmt->bind_param("iii", $teacher_id, $teacher_id, $school_id);
$stmt->execute();
$result = $stmt->get_result();

$classes = [];
while ($row = $result->fetch_assoc()) {
    $classes[] = $row;
}

// Get subjects with classes
$stmt = $conn->prepare("SELECT DISTINCT s.id, s.name, s.code
    FROM subjects s 
    JOIN class_subjects cs ON s.id = cs.subject_id 
    WHERE cs.teacher_id = ?
    ORDER BY s.name");
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$result = $stmt->get_result();

$subjects = [];
while ($row = $result->fetch_assoc()) {
    // Get classes for this subject
    $stmt2 = $conn->prepare("SELECT c.name 
        FROM classes c 
        JOIN class_subjects cs ON c.id = cs.class_id 
        WHERE cs.subject_id = ? AND cs.teacher_id = ?
        ORDER BY c.name");
    $stmt2->bind_param("ii", $row['id'], $teacher_id);
    $stmt2->execute();
    $classes_result = $stmt2->get_result();
    
    $class_names = [];
    while ($class = $classes_result->fetch_assoc()) {
        $class_names[] = $class['name'];
    }
    
    $row['classes'] = $class_names;
    $subjects[] = $row;
}

echo json_encode([
    'success' => true,
    'stats' => [
        'total_classes' => $total_classes,
        'total_students' => $total_students,
        'total_subjects' => $total_subjects
    ],
    'classes' => $classes,
    'subjects' => $subjects
]);
?>
