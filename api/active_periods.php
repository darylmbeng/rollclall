<?php
header('Content-Type: application/json');
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $teacherId = $_GET['teacher_id'] ?? null;
    
    if (!$teacherId) {
        echo json_encode(['success' => false, 'message' => 'Teacher ID is required']);
        exit;
    }
    
    $today = date('Y-m-d');
    $currentTime = date('H:i:s');
    
    // Debug logging
    error_log("Active periods request - Teacher: $teacherId, Date: $today, Time: $currentTime");
    
    $stmt = $conn->prepare("
        SELECT p.*, c.name as class_name, sub.name as subject_name 
        FROM periods p 
        JOIN classes c ON p.class_id = c.id 
        JOIN subjects sub ON p.subject_id = sub.id 
        WHERE p.teacher_id = ? 
        AND p.date = ? 
        AND p.status = 'active'
        AND p.start_time <= ? 
        AND p.end_time >= ?
        ORDER BY p.start_time
    ");
    $stmt->bind_param("isss", $teacherId, $today, $currentTime, $currentTime);
    $stmt->execute();
    $result = $stmt->get_result();
    $periods = [];
    while ($row = $result->fetch_assoc()) {
        $periods[] = $row;
    }
    
    error_log("Found " . count($periods) . " active periods");
    
    echo json_encode([
        'success' => true,
        'periods' => $periods,
        'debug' => ['today' => $today, 'time' => $currentTime]
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

$conn->close();
?>