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

$user = $conn->query("SELECT * FROM users WHERE id = $teacher_id")->fetch_assoc();
$school_id = (int)$user['school_id'];

$admin = $conn->query("SELECT id FROM users WHERE role = 'admin' AND school_id = $school_id LIMIT 1")->fetch_assoc();

if (!$admin) {
    echo json_encode(['success' => false, 'message' => 'Admin not found for this school']);
    exit;
}

$students = $conn->query("
    SELECT st.first_name, st.last_name, COALESCE(a.status, 'absent') as status
    FROM students st
    LEFT JOIN attendance a ON a.student_id = st.id AND a.period_id = $period_id
    WHERE st.class_id = " . (int)$period['class_id'] . "
    ORDER BY st.last_name, st.first_name
");

$present = 0;
$absent = 0;
$student_names = [];

while ($st = $students->fetch_assoc()) {
    $student_names[] = $st['first_name'] . ' ' . $st['last_name'] . ' - ' . strtoupper($st['status']);
    if ($st['status'] === 'present') $present++;
    else $absent++;
}

$total = $present + $absent;
$rate = $total > 0 ? round(($present / $total) * 100, 1) : 0;

$message_text = "ATTENDANCE REPORT\n\n" .
    "Class: " . $period['class_name'] . "\n" .
    "Subject: " . $period['subject_name'] . "\n" .
    "Date: " . date('d/m/Y', strtotime($period['date'])) . "\n\n" .
    "SUMMARY:\n" .
    "Total: $total | Present: $present | Absent: $absent | Rate: $rate%\n\n" .
    "STUDENT LIST:\n" .
    implode("\n", $student_names);

$_cols = [];
$cr = $conn->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'messages'");
if ($cr) { while ($c = $cr->fetch_row()) $_cols[] = $c[0]; }

$has_type = in_array('msg_type', $_cols);
$has_file = in_array('file_path', $_cols);

if ($has_type && $has_file) {
    $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message, msg_type, is_read, created_at) VALUES (?, ?, ?, 'text', 0, NOW())");
    $stmt->bind_param('iis', $teacher_id, $admin['id'], $message_text);
} else {
    $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message, created_at) VALUES (?, ?, ?, NOW())");
    $stmt->bind_param('iis', $teacher_id, $admin['id'], $message_text);
}

if ($stmt->execute()) {
    echo json_encode([
        'success' => true,
        'message' => 'Report sent to admin successfully',
        'admin_id' => $admin['id']
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to send message']);
}