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

$students = $conn->query("
    SELECT st.registration_number, st.first_name, st.last_name, st.photo_path,
           COALESCE(a.status, 'absent') as status
    FROM students st
    LEFT JOIN attendance a ON a.student_id = st.id AND a.period_id = $period_id
    WHERE st.class_id = $class_id
    ORDER BY st.last_name, st.first_name
");

$student_list = [];
while ($st = $students->fetch_assoc()) {
    $student_list[] = $st;
}

echo json_encode([
    'success' => true,
    'students' => $student_list
]);