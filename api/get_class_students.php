<?php
header('Content-Type: application/json');
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user']['role'] !== 'teacher') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized faculty access.']);
    exit;
}

$class_id = (int)($_GET['class_id'] ?? 0);
if (!$class_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid classroom identifier.']);
    exit;
}

$stmt = $conn->prepare("SELECT id, first_name, last_name, registration_number, photo_path FROM students WHERE class_id = ? ORDER BY last_name ASC");
$stmt->bind_param('i', $class_id);
$stmt->execute();
$res = $stmt->get_result();

$students = [];
while ($row = $res->fetch_assoc()) {
    $students[] = $row;
}

echo json_encode(['success' => true, 'students' => $students]);
