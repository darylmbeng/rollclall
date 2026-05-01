<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$period_id = $data['period_id'] ?? 0;
$teacher_id = $_SESSION['user_id'];
$school_id = $_SESSION['school_id'];

// Get period details
$stmt = $conn->prepare("SELECT c.name as class_name, s.name as subject_name 
    FROM periods p 
    JOIN classes c ON p.class_id = c.id 
    JOIN subjects s ON p.subject_id = s.id 
    WHERE p.id = ?");
$stmt->bind_param("i", $period_id);
$stmt->execute();
$period = $stmt->get_result()->fetch_assoc();

// Get admin
$stmt = $conn->prepare("SELECT id FROM users WHERE school_id = ? AND role = 'admin' LIMIT 1");
$stmt->bind_param("i", $school_id);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();

if ($admin) {
    // Create notification
    $title = 'New Attendance Report';
    $message = 'Attendance report for ' . $period['class_name'] . ' - ' . $period['subject_name'] . ' has been submitted.';
    
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, 'info')");
    $stmt->bind_param("iss", $admin['id'], $title, $message);
    $stmt->execute();
    
    echo json_encode(['success' => true, 'message' => 'Attendance sent to admin']);
} else {
    echo json_encode(['success' => false, 'message' => 'Admin not found']);
}
?>
