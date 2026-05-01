<?php
header('Content-Type: application/json');
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user']['role'] !== 'teacher') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized faculty access.']);
    exit;
}

$pid = (int)($_POST['period_id'] ?? 0);
if (!$pid) {
    echo json_encode(['success' => false, 'message' => 'Invalid session identifier.']);
    exit;
}

$stmt = $conn->prepare("DELETE FROM attendance WHERE period_id = ?");
$stmt->bind_param('i', $pid);
$stmt->execute();

$stmt = $conn->prepare("DELETE FROM periods WHERE id = ?");
$stmt->bind_param('i', $pid);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Institutional session record deleted.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Constraint error with administrative database.']);
}
