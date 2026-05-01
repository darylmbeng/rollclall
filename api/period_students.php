<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$period_id = $_GET['period_id'] ?? 0;

$stmt = $conn->prepare("SELECT s.id, s.first_name, s.last_name, s.qr_code_data, a.status 
    FROM students s 
    JOIN attendance a ON s.id = a.student_id 
    WHERE a.period_id = ? 
    ORDER BY s.last_name, s.first_name");
$stmt->bind_param("i", $period_id);
$stmt->execute();
$result = $stmt->get_result();

$students = [];
while ($row = $result->fetch_assoc()) {
    $students[] = $row;
}

echo json_encode(['success' => true, 'students' => $students]);
?>
