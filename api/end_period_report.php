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

$period = $conn->query("SELECT p.*, c.name as class_name, s.name as subject_name
    FROM periods p 
    JOIN classes c ON p.class_id = c.id 
    JOIN subjects s ON p.subject_id = s.id 
    WHERE p.id = $period_id AND p.teacher_id = $teacher_id")->fetch_assoc();

if (!$period) {
    echo json_encode(['success' => false, 'message' => 'Period not found']);
    exit;
}

$user = $conn->query("SELECT first_name, last_name, photo_path FROM users WHERE id = $teacher_id")->fetch_assoc();
$school = $conn->query("SELECT name, logo_path FROM schools WHERE id = " . (int)$user['school_id'])->fetch_assoc();

$students = $conn->query("
    SELECT st.first_name, st.last_name, st.registration_number,
           COALESCE(a.status, 'absent') as status
    FROM students st
    LEFT JOIN attendance a ON a.student_id = st.id AND a.period_id = $period_id
    WHERE st.class_id = " . (int)$period['class_id'] . "
    ORDER BY st.last_name, st.first_name
");

$student_list = [];
$present_count = 0;
$absent_count = 0;

while ($st = $students->fetch_assoc()) {
    $student_list[] = $st;
    if ($st['status'] === 'present') $present_count++;
    else $absent_count++;
}

$total_students = count($student_list);
$attendance_percentage = $total_students > 0 ? round(($present_count / $total_students) * 100, 1) : 0;

echo json_encode([
    'success' => true,
    'pdf_path' => null,
    'summary' => [
        'total' => $total_students,
        'present' => $present_count,
        'absent' => $absent_count,
        'rate' => $attendance_percentage
    ],
    'students' => $student_list,
    'period_info' => [
        'subject' => $period['subject_name'],
        'class' => $period['class_name'],
        'date' => $period['date'],
        'start_time' => $period['start_time'],
        'end_time' => $period['end_time']
    ],
    'teacher_info' => [
        'name' => $user['first_name'] . ' ' . $user['last_name']
    ],
    'school_info' => [
        'name' => $school['name'] ?? 'N/A'
    ]
]);