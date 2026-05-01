<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user']['role'] !== 'teacher') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (!isset($_GET['period_id'])) {
    echo json_encode(['success' => false, 'message' => 'Period ID required']);
    exit;
}

$period_id = (int)$_GET['period_id'];
$teacher_id = (int)$_SESSION['user_id'];

$period = $conn->query("SELECT id FROM periods WHERE id = $period_id AND teacher_id = $teacher_id")->fetch_assoc();

if (!$period) {
    echo json_encode(['success' => false, 'message' => 'Period not found']);
    exit;
}

$students = $conn->query("
    SELECT st.first_name, st.last_name, st.registration_number
    FROM students st
    JOIN attendance a ON a.student_id = st.id
    WHERE a.period_id = $period_id AND a.status = 'present'
    ORDER BY st.last_name, st.first_name
");

$list = [];
while ($st = $students->fetch_assoc()) {
    $list[] = $st;
}

echo json_encode(['success' => true, 'students' => $list]);