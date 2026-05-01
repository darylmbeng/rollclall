<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$classId = $_GET['class_id'] ?? 0;
$month = $_GET['month'] ?? date('Y-m');

$sql = "SELECT 
    DATE(p.date) as date,
    COUNT(DISTINCT a.student_id) as present_count,
    (SELECT COUNT(*) FROM students WHERE class_id = ?) as total_students,
    ROUND((COUNT(DISTINCT a.student_id) / (SELECT COUNT(*) FROM students WHERE class_id = ?)) * 100, 1) as attendance_rate
FROM periods p
LEFT JOIN attendance a ON p.id = a.period_id AND a.status = 'present'
WHERE p.class_id = ? AND DATE_FORMAT(p.date, '%Y-%m') = ?
GROUP BY DATE(p.date)
ORDER BY date";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iiis", $classId, $classId, $classId, $month);
$stmt->execute();
$result = $stmt->get_result();

$heatmap = [];
while ($row = $result->fetch_assoc()) {
    $heatmap[] = $row;
}

echo json_encode(['success' => true, 'data' => $heatmap]);

$stmt->close();
$conn->close();
?>
