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

// GET - List periods
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_GET['id'])) {
        $period_id = $_GET['id'];
        $stmt = $conn->prepare("SELECT p.*, c.name as class_name, s.name as subject_name 
            FROM periods p 
            JOIN classes c ON p.class_id = c.id 
            JOIN subjects s ON p.subject_id = s.id 
            WHERE p.id = ?");
        $stmt->bind_param("i", $period_id);
        $stmt->execute();
        $result = $stmt->get_result();
        echo json_encode($result->fetch_assoc());
    } else {
        $stmt = $conn->prepare("SELECT p.*, c.name as class_name, s.name as subject_name 
            FROM periods p 
            JOIN classes c ON p.class_id = c.id 
            JOIN subjects s ON p.subject_id = s.id 
            WHERE p.teacher_id = ? 
            ORDER BY p.created_at DESC LIMIT 20");
        $stmt->bind_param("i", $teacher_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $periods = [];
        while ($row = $result->fetch_assoc()) {
            $periods[] = $row;
        }
        echo json_encode(['success' => true, 'periods' => $periods]);
    }
    exit;
}

// POST - Start or end period
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if ($data['action'] === 'start') {
        $class_id = $data['class_id'];
        $subject_id = $data['subject_id'];
        
        // Check for active period
        $stmt = $conn->prepare("SELECT id FROM periods WHERE teacher_id = ? AND status = 'active'");
        $stmt->bind_param("i", $teacher_id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            echo json_encode(['success' => false, 'message' => 'You have an active period']);
            exit;
        }
        
        // Start new period
        $stmt = $conn->prepare("INSERT INTO periods (teacher_id, class_id, subject_id, school_id, status) VALUES (?, ?, ?, ?, 'active')");
        $stmt->bind_param("iiii", $teacher_id, $class_id, $subject_id, $school_id);
        
        if ($stmt->execute()) {
            $period_id = $conn->insert_id;
            
            // Create attendance records for all students
            $stmt = $conn->prepare("INSERT INTO attendance (period_id, student_id, status) 
                SELECT ?, id, 'absent' FROM students WHERE class_id = ?");
            $stmt->bind_param("ii", $period_id, $class_id);
            $stmt->execute();
            
            echo json_encode(['success' => true, 'period_id' => $period_id]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to start period']);
        }
    } 
    elseif ($data['action'] === 'end') {
        $period_id = $data['period_id'];
        
        $stmt = $conn->prepare("UPDATE periods SET status = 'completed', end_time = NOW() WHERE id = ? AND teacher_id = ?");
        $stmt->bind_param("ii", $period_id, $teacher_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to end period']);
        }
    }
}
?>
