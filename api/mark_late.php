<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $json = json_decode(file_get_contents('php://input'), true);
    $attendanceId = $json['attendance_id'] ?? 0;
    $arrivalStatus = $json['arrival_status'] ?? 'on_time';
    $notes = $json['notes'] ?? '';
    
    $stmt = $conn->prepare("UPDATE attendance SET arrival_status = ?, notes = ? WHERE id = ?");
    $stmt->bind_param("ssi", $arrivalStatus, $notes, $attendanceId);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Status updated']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Update failed']);
    }
    
    $stmt->close();
}

$conn->close();
?>
