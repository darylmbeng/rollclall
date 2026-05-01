<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$teacher_id = $_SESSION['user_id'];

// Get completed periods with reports
$stmt = $conn->prepare("SELECT p.id, p.start_time, p.created_at, c.name as class_name, s.name as subject_name 
    FROM periods p 
    JOIN classes c ON p.class_id = c.id 
    JOIN subjects s ON p.subject_id = s.id 
    WHERE p.teacher_id = ? AND p.status = 'completed' 
    ORDER BY p.created_at DESC LIMIT 50");
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$result = $stmt->get_result();

$reports = [];
while ($row = $result->fetch_assoc()) {
    $filename = strtolower($row['class_name']) . '_' . strtolower($row['subject_name']) . '_attendance.pdf';
    $row['pdf_path'] = 'uploads/reports/' . $filename;
    $reports[] = $row;
}

echo json_encode(['success' => true, 'reports' => $reports]);
?>
