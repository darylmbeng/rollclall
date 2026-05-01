<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user']['role'] !== 'teacher') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized Access Attempt.']);
    exit;
}

if (!isset($_SESSION['active_period_id'])) {
    echo json_encode(['success' => false, 'message' => 'No Active Attendance Session Detected.']);
    exit;
}

$reg = trim($_POST['reg'] ?? '');
$pid = (int)$_SESSION['active_period_id'];

if (!$reg) {
    echo json_encode(['success' => false, 'message' => 'Invalid Identifier Scanned.']);
    exit;
}

// 1. Get Session Details
$period = $conn->query("SELECT * FROM periods WHERE id = $pid AND status = 'active'")->fetch_assoc();
if (!$period) {
    echo json_encode(['success' => false, 'message' => 'This session is no longer active and cannot accept scans.']);
    exit;
}

// 2. Find Student and Verify Class
$stmt = $conn->prepare("SELECT id, first_name, last_name, class_id FROM students WHERE registration_number = ?");
$stmt->bind_param('s', $reg);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

if (!$student) {
    echo json_encode(['success' => false, 'message' => 'Student Identifier Not Recognized.']);
    exit;
}

if ($student['class_id'] != $period['class_id']) {
    echo json_encode(['success' => false, 'message' => 'Student is not enrolled in this Classroom Asset.']);
    exit;
}

// 3. Prevent Duplicate Scans for the same period
$check = $conn->prepare("SELECT id FROM attendance WHERE period_id = ? AND student_id = ?");
$check->bind_param('ii', $pid, $student['id']);
$check->execute();
if ($check->get_result()->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Attendance already formally recorded for this student.']);
    exit;
}

// 4. Record Presence
$ins = $conn->prepare("INSERT INTO attendance (period_id, student_id, status, scanned_by) VALUES (?, ?, 'present', ?)");
$tid = $_SESSION['user_id'];
$ins->bind_param('iii', $pid, $student['id'], $tid);

if ($ins->execute()) {
    $fullName = $student['first_name'] . ' ' . $student['last_name'];
    echo json_encode(['success' => true, 'message' => "Presence Authorized: $fullName", 'student_name' => $fullName]);
} else {
    echo json_encode(['success' => false, 'message' => 'Institutional Ledger update failed.']);
}
