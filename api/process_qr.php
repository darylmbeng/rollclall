<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$period_id = $data['period_id'] ?? 0;
$qr_data = $data['qr_data'] ?? '';

// Verify period is active
$stmt = $conn->prepare("SELECT id FROM periods WHERE id = ? AND status = 'active'");
$stmt->bind_param("i", $period_id);
$stmt->execute();
if ($stmt->get_result()->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Period is not active']);
    exit;
}

// Find student by QR code
$stmt = $conn->prepare("SELECT id FROM students WHERE qr_code_data = ?");
$stmt->bind_param("s", $qr_data);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Student not found']);
    exit;
}

$student = $result->fetch_assoc();
$student_id = $student['id'];

// Update attendance
$stmt = $conn->prepare("UPDATE attendance SET status = 'present', scan_time = NOW() WHERE period_id = ? AND student_id = ?");
$stmt->bind_param("ii", $period_id, $student_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'student_id' => $student_id]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to mark attendance']);
}
?>
