<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user']['role'] !== 'teacher') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (!isset($_POST['period_id'])) {
    echo json_encode(['success' => false, 'message' => 'Period ID required']);
    exit;
}

$pid = (int)$_POST['period_id'];
$teacher_id = (int)$_SESSION['user_id'];

$period = $conn->query("SELECT id, class_id FROM periods WHERE id = $pid AND teacher_id = $teacher_id")->fetch_assoc();

if (!$period) {
    echo json_encode(['success' => false, 'message' => 'Period not found']);
    exit;
}

$end = date('H:i:s');
$stmt = $conn->prepare("UPDATE periods SET end_time = ?, status = 'completed' WHERE id = ?");
$stmt->bind_param('si', $end, $pid);

if ($stmt->execute()) {
    $cid = $period['class_id'];
    $conn->query("INSERT INTO attendance (period_id, student_id, status)
                  SELECT $pid, s.id, 'absent' FROM students s
                  WHERE s.class_id = $cid
                  AND s.id NOT IN (SELECT student_id FROM attendance WHERE period_id = $pid AND status = 'present')");
    
    unset($_SESSION['active_period_id']);
    echo json_encode(['success' => true, 'message' => 'Period ended successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to end period']);
}