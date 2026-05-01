<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$activities = [];

// Get recent students added (last 10)
$stmt = $conn->prepare("SELECT id, first_name, last_name, created_at FROM students ORDER BY created_at DESC LIMIT 5");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $activities[] = [
        'type' => 'student_added',
        'title' => 'New Student Registered',
        'description' => $row['first_name'] . ' ' . $row['last_name'] . ' was added to the system',
        'created_at' => $row['created_at']
    ];
}
$stmt->close();

// Get recent teachers added
$stmt = $conn->prepare("SELECT id, first_name, last_name, created_at FROM users WHERE role = 'teacher' ORDER BY created_at DESC LIMIT 3");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $activities[] = [
        'type' => 'teacher_added',
        'title' => 'New Teacher Added',
        'description' => $row['first_name'] . ' ' . $row['last_name'] . ' joined as a teacher',
        'created_at' => $row['created_at']
    ];
}
$stmt->close();

// Get recent periods completed
$stmt = $conn->prepare("SELECT p.id, c.name as class_name, s.name as subject_name, p.date, p.created_at 
                        FROM periods p 
                        JOIN classes c ON p.class_id = c.id 
                        JOIN subjects s ON p.subject_id = s.id 
                        WHERE p.status = 'completed' 
                        ORDER BY p.created_at DESC LIMIT 5");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $activities[] = [
        'type' => 'period_completed',
        'title' => 'Period Completed',
        'description' => $row['class_name'] . ' - ' . $row['subject_name'] . ' attendance taken',
        'created_at' => $row['created_at']
    ];
}
$stmt->close();

// Sort by created_at descending
usort($activities, function($a, $b) {
    return strtotime($b['created_at']) - strtotime($a['created_at']);
});

// Limit to 10 most recent
$activities = array_slice($activities, 0, 10);

echo json_encode(['success' => true, 'activities' => $activities]);
$conn->close();
?>
