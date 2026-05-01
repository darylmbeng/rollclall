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

$period_id = (int)$_POST['period_id'];
$teacher_id = (int)$_SESSION['user_id'];

$period = $conn->query("SELECT class_id FROM periods WHERE id = $period_id AND teacher_id = $teacher_id")->fetch_assoc();

if (!$period) {
    echo json_encode(['success' => false, 'message' => 'Period not found']);
    exit;
}

$class_id = (int)$period['class_id'];

$total = $conn->query("SELECT COUNT(*) FROM students WHERE class_id = $class_id")->fetch_row()[0];
$present = $conn->query("SELECT COUNT(*) FROM attendance a JOIN students s ON a.student_id = s.id WHERE a.period_id = $period_id AND a.status = 'present' AND s.class_id = $class_id")->fetch_row()[0];
$absent = max(0, $total - $present);
$rate = $total > 0 ? round(($present / $total) * 100, 1) : 0;

echo json_encode([
    'success' => true,
    'summary' => [
        'total' => $total,
        'present' => $present,
        'absent' => $absent,
        'rate' => $rate
    ]
]);